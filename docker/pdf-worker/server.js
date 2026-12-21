'use strict';

const http = require('node:http');
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');

const PORT = Number(process.env.PORT || 3000);
const CHROME_BIN = process.env.CHROME_BIN || '/usr/bin/chromium';
const MAX_CONCURRENT = Math.max(1, Math.min(4, Number(process.env.PDF_MAX_CONCURRENT || 2)));
const MAX_BODY_BYTES = 5 * 1024 * 1024;
const RENDER_TIMEOUT_MS = 30000;
const WORKER_TOKEN = process.env.PDF_WORKER_TOKEN || '';

let activeRenders = 0;
const waitQueue = [];

function acquireSlot() {
  if (activeRenders < MAX_CONCURRENT) {
    activeRenders += 1;
    return Promise.resolve();
  }
  if (waitQueue.length >= 16) {
    return Promise.reject(new Error('pdf_worker_overloaded'));
  }
  return new Promise((resolve) => waitQueue.push(resolve));
}

function releaseSlot() {
  const next = waitQueue.shift();
  if (next) {
    next();
  } else {
    activeRenders = Math.max(0, activeRenders - 1);
  }
}

function sendJson(res, status, payload) {
  const body = JSON.stringify(payload);
  res.writeHead(status, {
    'Content-Type': 'application/json',
    'Content-Length': Buffer.byteLength(body),
  });
  res.end(body);
}

function waitForDevToolsPort(proc, timeoutMs) {
  return new Promise((resolve, reject) => {
    let stderrBuf = '';
    const timer = setTimeout(() => {
      reject(new Error(`chromium_start_timeout: ${stderrBuf.slice(0, 240)}`));
    }, timeoutMs);

    const onData = (chunk) => {
      stderrBuf += chunk.toString('utf8');
      const match = stderrBuf.match(/DevTools listening on (ws:\/\/[^\s]+)/);
      if (match) {
        clearTimeout(timer);
        proc.stderr.off('data', onData);
        resolve(match[1]);
      }
    };

    proc.stderr.on('data', onData);
    proc.once('exit', (code) => {
      clearTimeout(timer);
      reject(new Error(`chromium_exited_early_${code}: ${stderrBuf.slice(0, 240)}`));
    });
  });
}

async function createCdpPageSession(browserWsUrl) {
  const parsed = new URL(browserWsUrl);
  const targetsRes = await fetch(`http://127.0.0.1:${parsed.port}/json/list`);
  const targets = await targetsRes.json();
  const pageTarget = targets.find((t) => t.type === 'page') || targets[0];
  if (!pageTarget || !pageTarget.webSocketDebuggerUrl) {
    throw new Error('no_page_target');
  }

  const ws = new WebSocket(pageTarget.webSocketDebuggerUrl);
  await new Promise((resolve, reject) => {
    ws.addEventListener('open', resolve, { once: true });
    ws.addEventListener('error', reject, { once: true });
  });

  let nextId = 1;
  const pending = new Map();

  ws.addEventListener('message', (event) => {
    let msg;
    try {
      msg = JSON.parse(String(event.data));
    } catch {
      return;
    }

    // Strict SSRF & local-file guard: block every sub-resource that is not an inline data: URI or about:blank.
    if (msg.method === 'Fetch.requestPaused' && msg.params && msg.params.requestId) {
      const reqUrl = String(msg.params.request?.url || '');
      const allowed = reqUrl === 'about:blank' || reqUrl.startsWith('data:');
      const replyId = nextId++;
      ws.send(
        JSON.stringify({
          id: replyId,
          method: allowed ? 'Fetch.continueRequest' : 'Fetch.failRequest',
          params: allowed
            ? { requestId: msg.params.requestId }
            : { requestId: msg.params.requestId, errorReason: 'BlockedByClient' },
        }),
      );
      return;
    }

    if (msg.id && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id);
      pending.delete(msg.id);
      if (msg.error) {
        reject(new Error(msg.error.message || 'cdp_error'));
      } else {
        resolve(msg.result || {});
      }
    }
  });

  const send = (method, params = {}) =>
    new Promise((resolve, reject) => {
      const id = nextId++;
      pending.set(id, { resolve, reject });
      ws.send(JSON.stringify({ id, method, params }));
    });

  return { ws, send };
}

async function renderHtmlToPdf(payload) {
  const html = String(payload.html || '');
  if (!html.trim()) {
    throw new Error('empty_html');
  }

  const profileDir = path.join('/tmp', `apx-pdf-${crypto.randomUUID()}`);
  fs.mkdirSync(profileDir, { recursive: true });

  const args = [
    '--headless=new',
    '--no-sandbox',
    '--disable-setuid-sandbox',
    '--disable-dev-shm-usage',
    '--disable-gpu',
    '--disable-software-rasterizer',
    '--disable-extensions',
    '--disable-background-networking',
    '--disable-sync',
    '--disable-translate',
    '--disable-default-apps',
    '--mute-audio',
    '--no-first-run',
    '--host-resolver-rules=MAP * ~NOTFOUND',
    '--remote-debugging-port=0',
    `--user-data-dir=${profileDir}`,
    'about:blank',
  ];

  const proc = spawn(CHROME_BIN, args, {
    stdio: ['ignore', 'ignore', 'pipe'],
    env: { HOME: '/tmp', TMPDIR: '/tmp', PATH: process.env.PATH || '/usr/bin:/bin' },
  });

  let ws = null;
  let timeoutHandle = null;

  try {
    const renderPromise = (async () => {
      const wsUrl = await waitForDevToolsPort(proc, 12000);
      const session = await createCdpPageSession(wsUrl);
      ws = session.ws;

      await session.send('Page.enable');
      await session.send('Fetch.enable', { patterns: [{ urlPattern: '*' }] });
      await session.send('Emulation.setScriptExecutionDisabled', { value: true });

      const frameTree = await session.send('Page.getFrameTree');
      const frameId = frameTree.frameTree.frame.id;
      await session.send('Page.setDocumentContent', { frameId, html });

      const paper = payload.paper_format === 'Letter' ? { width: 8.5, height: 11 } : { width: 8.27, height: 11.69 };
      const headerTemplate = String(payload.header_html || '<span></span>');
      const footerTemplate = String(
        payload.footer_html ||
          '<div style="font-size:8px;color:#64748b;width:100%;padding:0 12mm;display:flex;justify-content:space-between;font-family:sans-serif;"><span>ApnaExim Document</span><span>Page <span class="pageNumber"></span> of <span class="totalPages"></span></span></div>',
      );

      const pdfResult = await session.send('Page.printToPDF', {
        landscape: Boolean(payload.landscape),
        displayHeaderFooter: payload.display_header_footer !== false,
        printBackground: true,
        paperWidth: paper.width,
        paperHeight: paper.height,
        marginTop: Number(payload.margin_top_in ?? 0.55),
        marginBottom: Number(payload.margin_bottom_in ?? 0.55),
        marginLeft: Number(payload.margin_left_in ?? 0.45),
        marginRight: Number(payload.margin_right_in ?? 0.45),
        headerTemplate,
        footerTemplate,
        preferCSSPageSize: false,
      });

      return Buffer.from(pdfResult.data, 'base64');
    })();

    const timeoutPromise = new Promise((_, reject) => {
      timeoutHandle = setTimeout(() => reject(new Error('render_timeout')), RENDER_TIMEOUT_MS);
    });

    return await Promise.race([renderPromise, timeoutPromise]);
  } finally {
    if (timeoutHandle) clearTimeout(timeoutHandle);
    if (ws) {
      try {
        ws.close();
      } catch {
        // ignore
      }
    }
    if (!proc.killed) {
      try {
        proc.kill('SIGKILL');
      } catch {
        // ignore
      }
    }
    try {
      fs.rmSync(profileDir, { recursive: true, force: true });
    } catch {
      // ignore
    }
  }
}

const server = http.createServer(async (req, res) => {
  if (req.method === 'GET' && req.url === '/health') {
    return sendJson(res, 200, {
      status: 'ok',
      active_renders: activeRenders,
      max_concurrent: MAX_CONCURRENT,
      queued: waitQueue.length,
    });
  }

  if (req.method === 'POST' && req.url === '/render') {
    if (WORKER_TOKEN) {
      const provided = String(req.headers['x-pdf-worker-token'] || '');
      const a = Buffer.from(WORKER_TOKEN);
      const b = Buffer.from(provided);
      if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) {
        return sendJson(res, 401, { error: 'unauthorized' });
      }
    }

    let size = 0;
    const chunks = [];
    req.on('data', (chunk) => {
      size += chunk.length;
      if (size > MAX_BODY_BYTES) {
        req.destroy();
        return;
      }
      chunks.push(chunk);
    });

    req.on('end', async () => {
      if (size > MAX_BODY_BYTES) {
        return sendJson(res, 413, { error: 'payload_too_large' });
      }

      let payload;
      try {
        payload = JSON.parse(Buffer.concat(chunks).toString('utf8'));
      } catch {
        return sendJson(res, 400, { error: 'invalid_json' });
      }

      try {
        await acquireSlot();
      } catch {
        return sendJson(res, 503, { error: 'worker_busy' });
      }

      try {
        const pdf = await renderHtmlToPdf(payload);
        res.writeHead(200, {
          'Content-Type': 'application/pdf',
          'Content-Length': pdf.length,
          'X-Content-Type-Options': 'nosniff',
        });
        res.end(pdf);
      } catch (err) {
        sendJson(res, 500, { error: 'render_failed', message: String(err && err.message ? err.message : err) });
      } finally {
        releaseSlot();
      }
    });
    return;
  }

  sendJson(res, 404, { error: 'not_found' });
});

server.listen(PORT, '0.0.0.0', () => {
  process.stdout.write(`apnaexim-pdf-worker listening on :${PORT} (max_concurrent=${MAX_CONCURRENT})\n`);
});
