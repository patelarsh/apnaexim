import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const MAILPIT_URL = process.env.MAILPIT_URL ?? 'http://127.0.0.1:8025';
const VIDEO_DIR = path.resolve('docs/videos');
const RAW_DIR = path.join(VIDEO_DIR, 'raw');
const MANIFEST = JSON.parse(fs.readFileSync(path.join(RAW_DIR, 'narration-manifest.json'), 'utf8').replace(/^\uFEFF/, ''));
const FFMPEG = 'C:\\Users\\Arsh\\AppData\\Local\\ms-playwright\\ffmpeg-1013\\ffmpeg-win64.exe';
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const FINAL_VIDEO = path.join(VIDEO_DIR, 'apnaexim-full-practical-walkthrough-with-voice.webm');

function sleep(ms) {
  return new Promise((r) => setTimeout(r, ms));
}

async function setupOverlay(page) {
  await page.evaluate(() => {
    if (document.getElementById('ae-demo-cursor')) return;
    const style = document.createElement('style');
    style.textContent = `
      html { transition: transform 500ms cubic-bezier(0.22, 1, 0.36, 1); will-change: transform; }
      #ae-demo-cursor {
        position: fixed; left: 640px; top: 360px; width: 22px; height: 22px;
        border-radius: 9999px; border: 3px solid #FF6A00;
        background: rgba(255, 106, 0, 0.22);
        box-shadow: 0 0 0 4px rgba(10, 45, 92, 0.25);
        pointer-events: none; z-index: 2147483647;
        transform: translate(-50%, -50%);
        transition: left 360ms cubic-bezier(0.22, 1, 0.36, 1), top 360ms cubic-bezier(0.22, 1, 0.36, 1), transform 140ms ease;
      }
      #ae-demo-cursor.clicking { transform: translate(-50%, -50%) scale(0.75); background: rgba(255, 106, 0, 0.6); }
      #ae-demo-subtitle {
        position: fixed; bottom: 16px; left: 50%; transform: translateX(-50%);
        max-width: 88%; text-align: center;
        background: rgba(10, 45, 92, 0.94); color: #ffffff;
        padding: 10px 20px; border-radius: 10px; font-family: Arial, sans-serif;
        font-size: 13px; line-height: 1.4; font-weight: 500; z-index: 2147483646;
        box-shadow: 0 8px 24px rgba(0,0,0,0.32); pointer-events: none;
        border: 1px solid rgba(255, 106, 0, 0.75);
      }
    `;
    document.head.appendChild(style);

    const cursor = document.createElement('div');
    cursor.id = 'ae-demo-cursor';
    document.body.appendChild(cursor);

    const sub = document.createElement('div');
    sub.id = 'ae-demo-subtitle';
    document.body.appendChild(sub);
  });
}

async function setSubtitle(page, text) {
  await setupOverlay(page);
  await page.evaluate((t) => {
    const el = document.getElementById('ae-demo-subtitle');
    if (el) el.textContent = t;
  }, text);
}

async function zoomTo(page, selector, scale = 1.38) {
  await setupOverlay(page);
  const loc = page.locator(selector).first();
  await loc.scrollIntoViewIfNeeded();
  const box = await loc.boundingBox();
  if (!box) return;
  const cx = Math.round(box.x + box.width / 2);
  const cy = Math.round(box.y + box.height / 2);
  await page.evaluate(
    ({ x, y, s }) => {
      const cur = document.getElementById('ae-demo-cursor');
      if (cur) {
        cur.style.left = `${x}px`;
        cur.style.top = `${y}px`;
      }
      document.documentElement.style.transformOrigin = `${x}px ${y}px`;
      document.documentElement.style.transform = `scale(${s})`;
    },
    { x: cx, y: cy, s: scale },
  );
  await sleep(480);
}

async function zoomReset(page) {
  await page.evaluate(() => {
    document.documentElement.style.transform = 'scale(1)';
  });
  await sleep(420);
}

async function slowFill(page, selector, value, scale = 1.38) {
  await zoomTo(page, selector, scale);
  await page.evaluate(() => document.getElementById('ae-demo-cursor')?.classList.add('clicking'));
  await sleep(160);
  await page.evaluate(() => document.getElementById('ae-demo-cursor')?.classList.remove('clicking'));
  await page.locator(selector).first().fill(value);
  await sleep(360);
}

async function slowClick(page, selector, scale = 1.4) {
  await zoomTo(page, selector, scale);
  await page.evaluate(() => document.getElementById('ae-demo-cursor')?.classList.add('clicking'));
  await sleep(180);
  await page.evaluate(() => document.getElementById('ae-demo-cursor')?.classList.remove('clicking'));
  await page.locator(selector).first().evaluate((el) => el.click());
}

async function slowSelect(page, selector, value, scale = 1.38) {
  await zoomTo(page, selector, scale);
  await page.locator(selector).first().selectOption(value);
  await sleep(320);
}

async function runScene(page, sceneMeta, fn) {
  const start = Date.now();
  await fn();
  const elapsed = Date.now() - start;
  const remaining = sceneMeta.durationMs - elapsed + 400;
  if (remaining > 0) {
    await sleep(remaining);
  }
  const actualMs = Date.now() - start;
  console.log(`[SCENE] ${sceneMeta.id}: speech=${sceneMeta.durationMs}ms, video=${actualMs}ms`);
  return { ...sceneMeta, actualMs };
}

async function main() {
  const browser = await chromium.launch({ executablePath: CHROME_PATH, headless: true });
  const context = await browser.newContext({
    viewport: { width: 1280, height: 720 },
    recordVideo: { dir: RAW_DIR, size: { width: 1280, height: 720 } },
  });
  const page = await context.newPage();

  const timings = [];
  const email = `practical-${Date.now()}@example.test`;
  const pass = 'StrongTrade#2026';

  // Scene 1: Public Homepage & Overview
  timings.push(
    await runScene(page, MANIFEST[0], async () => {
      await page.goto(`${BASE_URL}/`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[0].text);
      await sleep(3500);
      await page.evaluate(() => window.scrollTo({ top: 520, behavior: 'smooth' }));
      await sleep(4000);
      await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }),
  );

  // Scene 2: Register New Company
  timings.push(
    await runScene(page, MANIFEST[1], async () => {
      await page.goto(`${BASE_URL}/register`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[1].text);
      await slowFill(page, '#name', 'Arjun Mehta');
      await slowFill(page, '#company_name', 'Origintra Spices Export Pvt Ltd');
      await slowFill(page, '#email', email);
      await slowFill(page, '#password', pass);
      await slowFill(page, '#password_confirmation', pass);
      await slowClick(page, 'button[type="submit"]');
      await page.waitForURL(/onboarding|dashboard/, { waitUntil: 'commit', timeout: 15000 });
      await page.waitForLoadState('networkidle');
      await zoomReset(page);
    }),
  );

  // Verify email in Mailpit silently between scenes
  let msg = null;
  for (let i = 0; i < 8; i++) {
    await sleep(900);
    const mpRes = await fetch(`${MAILPIT_URL}/api/v1/messages?limit=25`);
    const mpData = await mpRes.json();
    msg = (mpData.messages || []).find((m) => (m.To || []).some((t) => t.Address === email));
    if (msg) break;
  }
  if (msg) {
    const detail = await (await fetch(`${MAILPIT_URL}/api/v1/message/${msg.ID}`)).json();
    const match = (detail.Text || detail.HTML || '').match(/https?:\/\/[^\s"'<>]+email\/verify[^\s"'<>]+/);
    if (match) await page.goto(match[0].replace(/&amp;/g, '&'), { waitUntil: 'networkidle' });
  }

  // Scene 3: Company Onboarding
  timings.push(
    await runScene(page, MANIFEST[2], async () => {
      await page.goto(`${BASE_URL}/onboarding`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[2].text);
      await slowFill(page, '#trade_name', 'Origintra Exim');
      await slowFill(page, '#gstin', '24AABCU9603R1ZM');
      await slowFill(page, '#iec', 'AABCU9603R');
      await slowClick(page, 'button[type="submit"]');
      await page.waitForLoadState('networkidle');
      await zoomReset(page);
    }),
  );

  // Scene 4: Add International Buyer in CRM
  timings.push(
    await runScene(page, MANIFEST[3], async () => {
      await page.goto(`${BASE_URL}/partners`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[3].text);
      await slowFill(page, '#bp_company', 'Al Noor Spice Trading LLC');
      await slowSelect(page, '#bp_country', 'AE');
      await slowSelect(page, '#bp_curr', 'USD');
      await slowClick(page, 'form:has(#bp_company) button[type="submit"]');
      await page.waitForLoadState('networkidle');
      await zoomReset(page);
    }),
  );

  // Scene 5: Add Spice Product
  timings.push(
    await runScene(page, MANIFEST[4], async () => {
      await page.goto(`${BASE_URL}/products`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[4].text);
      await slowFill(page, '#pr_sku', 'ORG-CUM-99');
      await slowFill(page, '#pr_name', 'Cumin Seeds Singapore 99% Purity');
      await slowFill(page, '#pr_hs', '09093129');
      await slowFill(page, '#pr_grade', 'Singapore 99% Machine Clean');
      await slowClick(page, 'form:has(#pr_sku) button[type="submit"]');
      await page.waitForLoadState('networkidle');
      await zoomReset(page);
    }),
  );

  // Scene 6: Inventory & Export Costing
  timings.push(
    await runScene(page, MANIFEST[5], async () => {
      await page.goto(`${BASE_URL}/inventory`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[5].text);
      await sleep(4000);
      await page.goto(`${BASE_URL}/costing`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[5].text);
      await sleep(4500);
    }),
  );

  // Scene 7: Create Shipment & Generate Shipment Document PDF
  timings.push(
    await runScene(page, MANIFEST[6], async () => {
      await page.goto(`${BASE_URL}/shipments`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[6].text);
      await slowFill(page, '#pol_code', 'INMUN');
      await slowFill(page, '#pod_code', 'AEJEA');
      await slowFill(page, '#vessel_name', 'MSC Anna');
      await slowClick(page, 'button:has-text("Create shipment")');
      await page.waitForURL(/\/shipments\/[0-9a-f-]+/i, { waitUntil: 'commit', timeout: 15000 }).catch(() => {});
      await page.waitForLoadState('networkidle');
      await zoomReset(page);
      await setSubtitle(page, MANIFEST[6].text);
      await slowClick(page, 'button:has-text("Generate PDF")', 1.45);
      await page.waitForLoadState('networkidle');
      await zoomReset(page);
    }),
  );

  // Scene 8: Finance, Compliance & Reporting Center
  timings.push(
    await runScene(page, MANIFEST[7], async () => {
      await page.goto(`${BASE_URL}/finance`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[7].text);
      await sleep(3500);
      await page.goto(`${BASE_URL}/compliance`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[7].text);
      await sleep(3500);
      await page.goto(`${BASE_URL}/reports/center`, { waitUntil: 'networkidle' });
      await setSubtitle(page, MANIFEST[7].text);
      await sleep(4000);
    }),
  );

  const videoObj = page.video();
  await context.close();
  await browser.close();

  const rawVideoPath = await videoObj.path();

  // Pad each WAV to its exact scene duration and concatenate audio
  const paddedWavs = [];
  for (const t of timings) {
    const padPath = path.join(RAW_DIR, `${t.id}_pad.wav`);
    const sec = (t.actualMs / 1000).toFixed(3);
    execFileSync(FFMPEG, ['-y', '-i', t.wav, '-af', `apad=whole_dur=${sec}`, padPath], { stdio: 'inherit' });
    paddedWavs.push(padPath);
  }

  const concatList = path.join(RAW_DIR, 'audio-list.txt');
  fs.writeFileSync(concatList, paddedWavs.map((p) => `file '${p.replace(/\\/g, '/')}'`).join('\n'));
  const fullAudio = path.join(RAW_DIR, 'full-voiceover.wav');
  execFileSync(FFMPEG, ['-y', '-f', 'concat', '-safe', '0', '-i', concatList, '-c', 'copy', fullAudio], { stdio: 'inherit' });

  // Mux video + voiceover audio into final WebM
  execFileSync(FFMPEG, ['-y', '-i', rawVideoPath, '-i', fullAudio, '-c:v', 'copy', '-c:a', 'libopus', '-b:a', '96k', '-shortest', FINAL_VIDEO], {
    stdio: 'inherit',
  });

  const stats = fs.statSync(FINAL_VIDEO);
  console.log(`FINAL_VIDEO_READY path=${FINAL_VIDEO} bytes=${stats.size}`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
