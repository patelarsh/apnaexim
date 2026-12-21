import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const MAILPIT_URL = process.env.MAILPIT_URL ?? 'http://127.0.0.1:8025';
const VIDEO_DIR = path.resolve('docs/videos');
const RAW_DIR = path.join(VIDEO_DIR, 'raw');
const FINAL_VIDEO = path.join(VIDEO_DIR, 'apnaexim-company-and-shipment-document-demo.webm');
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

fs.mkdirSync(RAW_DIR, { recursive: true });

function sleep(ms) {
  return new Promise((r) => setTimeout(r, ms));
}

async function setupCameraAndCursor(page) {
  await page.evaluate(() => {
    if (document.getElementById('ae-demo-cursor')) return;

    const style = document.createElement('style');
    style.textContent = `
      html { transition: transform 480ms cubic-bezier(0.22, 1, 0.36, 1); will-change: transform; }
      #ae-demo-cursor {
        position: fixed; left: 0; top: 0; width: 22px; height: 22px;
        border-radius: 9999px; border: 3px solid #FF6A00;
        background: rgba(255, 106, 0, 0.22);
        box-shadow: 0 0 0 4px rgba(10, 45, 92, 0.25);
        pointer-events: none; z-index: 2147483647;
        transform: translate(-50%, -50%);
        transition: left 360ms cubic-bezier(0.22, 1, 0.36, 1), top 360ms cubic-bezier(0.22, 1, 0.36, 1), transform 140ms ease;
      }
      #ae-demo-cursor.clicking { transform: translate(-50%, -50%) scale(0.75); background: rgba(255, 106, 0, 0.55); }
      #ae-demo-caption {
        position: fixed; bottom: 18px; left: 50%; transform: translateX(-50%);
        background: rgba(10, 45, 92, 0.92); color: #ffffff;
        padding: 8px 18px; border-radius: 9999px; font-family: Arial, sans-serif;
        font-size: 13px; font-weight: 600; z-index: 2147483646;
        box-shadow: 0 6px 20px rgba(0,0,0,0.28); pointer-events: none;
        border: 1px solid rgba(255, 106, 0, 0.65);
      }
    `;
    document.head.appendChild(style);

    const cursor = document.createElement('div');
    cursor.id = 'ae-demo-cursor';
    cursor.style.left = '640px';
    cursor.style.top = '360px';
    document.body.appendChild(cursor);

    const caption = document.createElement('div');
    caption.id = 'ae-demo-caption';
    caption.textContent = 'ApnaExim — Company & Shipment Document Walkthrough';
    document.body.appendChild(caption);
  });
}

async function setCaption(page, text) {
  await setupCameraAndCursor(page);
  await page.evaluate((t) => {
    const el = document.getElementById('ae-demo-caption');
    if (el) el.textContent = t;
  }, text);
}

async function zoomToElement(page, selector, scale = 1.42) {
  await setupCameraAndCursor(page);
  const loc = page.locator(selector).first();
  await loc.scrollIntoViewIfNeeded();
  const box = await loc.boundingBox();
  if (!box) return;

  const cx = Math.round(box.x + box.width / 2);
  const cy = Math.round(box.y + box.height / 2);

  await page.mouse.move(cx, cy, { steps: 10 });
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
  await sleep(520);
}

async function zoomReset(page) {
  await page.evaluate(() => {
    document.documentElement.style.transform = 'scale(1)';
  });
  await sleep(450);
}

async function focusFill(page, selector, value, scale = 1.45) {
  await zoomToElement(page, selector, scale);
  await page.evaluate(() => document.getElementById('ae-demo-cursor')?.classList.add('clicking'));
  await sleep(140);
  await page.evaluate(() => document.getElementById('ae-demo-cursor')?.classList.remove('clicking'));
  await page.locator(selector).first().fill(value);
  await sleep(280);
}

async function focusClick(page, selector, scale = 1.45) {
  await zoomToElement(page, selector, scale);
  await page.evaluate(() => document.getElementById('ae-demo-cursor')?.classList.add('clicking'));
  await sleep(180);
  await page.evaluate(() => document.getElementById('ae-demo-cursor')?.classList.remove('clicking'));
  await page.locator(selector).first().evaluate((el) => el.click());
}

async function main() {
  const browser = await chromium.launch({ executablePath: CHROME_PATH, headless: true });
  const context = await browser.newContext({
    viewport: { width: 1280, height: 720 },
    recordVideo: { dir: RAW_DIR, size: { width: 1280, height: 720 } },
  });
  const page = await context.newPage();

  // 1. Register & Create One Company
  const email = `video-company-${Date.now()}@example.test`;
  const pass = 'StrongTrade#2026';

  await page.goto(`${BASE_URL}/register`, { waitUntil: 'networkidle' });
  await setCaption(page, 'Step 1: Create New Company Workspace');
  await sleep(700);

  await focusFill(page, '#name', 'Arjun Mehta', 1.38);
  await focusFill(page, '#company_name', 'Origintra Spices Export Pvt Ltd', 1.38);
  await focusFill(page, '#email', email, 1.38);
  await focusFill(page, '#password', pass, 1.38);
  await focusFill(page, '#password_confirmation', pass, 1.38);
  await focusClick(page, 'button[type="submit"]', 1.42);
  await page.waitForURL(/onboarding|dashboard/, { waitUntil: 'commit', timeout: 15000 });
  await page.waitForLoadState('networkidle');
  await zoomReset(page);

  // Verify email silently via Mailpit so session is verified
  let msg = null;
  for (let i = 0; i < 8; i++) {
    await sleep(1000);
    const mpRes = await fetch(`${MAILPIT_URL}/api/v1/messages?limit=25`);
    const mpData = await mpRes.json();
    msg = (mpData.messages || []).find((m) => (m.To || []).some((t) => t.Address === email));
    if (msg) break;
  }
  if (!msg) throw new Error('Verification email not found in Mailpit');
  const detail = await (await fetch(`${MAILPIT_URL}/api/v1/message/${msg.ID}`)).json();
  const match = (detail.Text || detail.HTML || '').match(/https?:\/\/[^\s"'<>]+email\/verify[^\s"'<>]+/);
  if (match) {
    await page.goto(match[0].replace(/&amp;/g, '&'), { waitUntil: 'networkidle' });
  }

  // 2. Complete Company Onboarding (GSTIN, IEC, Currency)
  await page.goto(`${BASE_URL}/onboarding`, { waitUntil: 'networkidle' });
  await setCaption(page, 'Step 2: Configure Company Legal & EXIM Registrations');
  await sleep(700);

  await focusFill(page, '#trade_name', 'Origintra Exim', 1.42);
  await focusFill(page, '#gstin', '24AABCU9603R1ZM', 1.42);
  await focusFill(page, '#iec', 'AABCU9603R', 1.42);
  await focusClick(page, 'button[type="submit"]', 1.45);
  await page.waitForLoadState('networkidle');
  await zoomReset(page);
  await sleep(600);

  // 3. Create One Export Shipment
  await page.goto(`${BASE_URL}/shipments`, { waitUntil: 'networkidle' });
  await setCaption(page, 'Step 3: Create Export Shipment (Mundra -> Jebel Ali)');
  await sleep(700);

  await focusFill(page, '#pol_code', 'INMUN', 1.45);
  await focusFill(page, '#pod_code', 'AEJEA', 1.45);
  await focusFill(page, '#vessel_name', 'MSC Anna', 1.45);
  await focusClick(page, 'button:has-text("Create shipment")', 1.45);
  await Promise.race([
    page.waitForURL(/\/shipments\/[0-9a-f-]+/i, { waitUntil: 'commit', timeout: 15000 }),
    page.waitForSelector('a[href*="/shipments/"]', { timeout: 15000 }),
  ]).catch(() => {});
  console.log('After Create shipment URL:', page.url());
  await zoomReset(page);
  await sleep(700);

  // Open the newly created shipment if still on /shipments index
  await setCaption(page, 'Step 4: Open Shipment & Generate Shipment Document PDF');
  if (!page.url().match(/\/shipments\/[0-9a-f-]+/i)) {
    const errText = await page.evaluate(() => document.body.innerText.slice(0, 500));
    console.log('Shipments page text:', errText);
    await page.waitForSelector('a[href*="/shipments/"]', { timeout: 10000 });
    await focusClick(page, 'a[href*="/shipments/"]', 1.45);
    await page.waitForLoadState('networkidle');
    await zoomReset(page);
  }
  await sleep(600);

  // 4. Generate Shipment Document PDF
  await focusClick(page, 'button:has-text("Generate PDF")', 1.5);
  await page.waitForLoadState('networkidle');
  await zoomReset(page);
  await setCaption(page, 'Step 5: Shipment Document PDF Generated & Linked to Checklist');
  await sleep(1800);

  const video = page.video();
  await context.close();
  await browser.close();

  if (video) {
    const rawPath = await video.path();
    fs.copyFileSync(rawPath, FINAL_VIDEO);
    fs.rmSync(RAW_DIR, { recursive: true, force: true });
    const stats = fs.statSync(FINAL_VIDEO);
    console.log(`VIDEO_GENERATED path=${FINAL_VIDEO} bytes=${stats.size}`);
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
