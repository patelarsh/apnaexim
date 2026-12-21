import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { chromium } from 'playwright-core';

const RAW_DIR = path.resolve('docs/videos/raw');
const OUT_FILE = path.resolve('docs/videos/apnaexim-full-practical-walkthrough-with-voice.webm');
const VIDEO_FILE = 'page@9b76621cbaf7214764aeae6df073f1a2.webm';
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

// Exact scene video durations observed from task-2712
const SCENES = [
  { wav: 'scene01.wav', videoMs: 18251 },
  { wav: 'scene02.wav', videoMs: 19485 },
  { wav: 'scene03.wav', videoMs: 14207 },
  { wav: 'scene04.wav', videoMs: 13773 },
  { wav: 'scene05.wav', videoMs: 13468 },
  { wav: 'scene06.wav', videoMs: 19699 },
  { wav: 'scene07.wav', videoMs: 19233 },
  { wav: 'scene08.wav', videoMs: 20743 },
];

async function main() {
  const server = http.createServer((req, res) => {
    if (req.url === '/' || req.url === '/index.html') {
      res.writeHead(200, { 'Content-Type': 'text/html' });
      res.end(`<!doctype html><html><body>
        <canvas id="c" width="1280" height="720"></canvas>
        <video id="v" src="/${VIDEO_FILE}" muted playsinline></video>
        <script>
          window.muxAll = async (scenes) => {
            const video = document.getElementById('v');
            const canvas = document.getElementById('c');
            const ctx = canvas.getContext('2d');
            await new Promise((r) => { video.onloadedmetadata = r; video.load(); });

            const ac = new AudioContext({ sampleRate: 44100 });
            const dest = ac.createMediaStreamDestination();

            let offsetSec = 0;
            for (const sc of scenes) {
              const buf = await (await fetch('/' + sc.wav)).arrayBuffer();
              const audioBuf = await ac.decodeAudioData(buf);
              const src = ac.createBufferSource();
              src.buffer = audioBuf;
              src.connect(dest);
              src.start(ac.currentTime + offsetSec);
              offsetSec += sc.videoMs / 1000;
            }

            const stream = new MediaStream([
              ...canvas.captureStream(25).getVideoTracks(),
              ...dest.stream.getAudioTracks(),
            ]);

            const chunks = [];
            const rec = new MediaRecorder(stream, { mimeType: 'video/webm;codecs=vp8,opus', videoBitsPerSecond: 1800000, audioBitsPerSecond: 96000 });
            rec.ondataavailable = (e) => { if (e.data.size > 0) chunks.push(e.data); };

            const done = new Promise((resolve) => {
              rec.onstop = async () => {
                const blob = new Blob(chunks, { type: 'video/webm' });
                const ab = await blob.arrayBuffer();
                const bytes = new Uint8Array(ab);
                let bin = '';
                const chunkSize = 0x8000;
                for (let i = 0; i < bytes.length; i += chunkSize) {
                  bin += String.fromCharCode.apply(null, bytes.subarray(i, i + chunkSize));
                }
                resolve(btoa(bin));
              };
            });

            rec.start(1000);
            await video.play();

            const draw = () => {
              if (!video.paused && !video.ended) {
                ctx.drawImage(video, 0, 0, 1280, 720);
                requestAnimationFrame(draw);
              }
            };
            draw();

            await new Promise((r) => { video.onended = r; });
            ctx.drawImage(video, 0, 0, 1280, 720);
            rec.stop();
            await ac.close();
            return await done;
          };
        </script>
      </body></html>`);
      return;
    }

    const filePath = path.join(RAW_DIR, req.url.replace(/^\//, ''));
    if (!fs.existsSync(filePath)) {
      res.writeHead(404);
      res.end('Not found');
      return;
    }
    const ext = path.extname(filePath);
    res.writeHead(200, { 'Content-Type': ext === '.webm' ? 'video/webm' : 'audio/wav' });
    fs.createReadStream(filePath).pipe(res);
  });

  await new Promise((r) => server.listen(0, '127.0.0.1', r));
  const port = server.address().port;

  const browser = await chromium.launch({
    executablePath: CHROME_PATH,
    headless: true,
    args: ['--autoplay-policy=no-user-gesture-required'],
  });
  const page = await browser.newPage();
  await page.goto(`http://127.0.0.1:${port}/`);
  const b64 = await page.evaluate(async (scenes) => await window.muxAll(scenes), SCENES);
  fs.writeFileSync(OUT_FILE, Buffer.from(b64, 'base64'));

  await browser.close();
  server.close();

  const stats = fs.statSync(OUT_FILE);
  console.log(`MUXED_VIDEO_READY path=${OUT_FILE} bytes=${stats.size}`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
