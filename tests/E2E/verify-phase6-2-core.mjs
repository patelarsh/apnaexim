import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const SHOTS_DIR = path.resolve('docs/screenshots/after-6-2');
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
fs.mkdirSync(SHOTS_DIR, { recursive: true });

async function main() {
  const browser = await chromium.launch({ executablePath: CHROME_PATH, headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();

  const consoleErrors = [];
  const pageErrors = [];
  const httpErrors = [];
  page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text());
  });
  page.on('response', (res) => {
    if (res.status() >= 400) httpErrors.push(`${res.status()} ${res.url()}`);
  });
  page.on('pageerror', (err) => pageErrors.push(String(err)));

  await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[type="email"]', 'pilot-owner@origintra.example.test');
  await page.fill('input[type="password"]', 'PilotDemo!2026');
  await Promise.all([
    page.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 15000 }),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForLoadState('networkidle');

  // 1. Shortcuts overlay (?)
  await page.keyboard.press('?');
  await page.waitForSelector('text=Keyboard Shortcuts (Tally-Inspired Mode)', { timeout: 5000 });
  await page.screenshot({ path: path.join(SHOTS_DIR, 'core-shortcuts.png') });
  await page.keyboard.press('Escape');

  // 2. Centralized Shipment Document Pack (/documents/shipment-pack)
  const tPack = performance.now();
  await page.goto(`${BASE_URL}/documents/shipment-pack`, { waitUntil: 'networkidle' });
  const packMs = Math.round(performance.now() - tPack);
  await page.screenshot({ path: path.join(SHOTS_DIR, 'core-shipment-pack.png'), fullPage: true });
  console.log(`[CORE] ShipmentPack (/documents/shipment-pack): loadMs=${packMs}`);

  // 3. Simplified CRM List & Pipeline (/partners)
  const tCrm = performance.now();
  await page.goto(`${BASE_URL}/partners`, { waitUntil: 'networkidle' });
  const crmMs = Math.round(performance.now() - tCrm);
  await page.click('button:has-text("Pipeline")');
  await page.waitForTimeout(200);
  await page.screenshot({ path: path.join(SHOTS_DIR, 'core-crm-pipeline.png'), fullPage: true });
  console.log(`[CORE] CRM Pipeline (/partners): loadMs=${crmMs}`);

  // 4. Document Branding Settings (/settings/document-branding)
  const tBrand = performance.now();
  await page.goto(`${BASE_URL}/settings/document-branding`, { waitUntil: 'networkidle' });
  const brandMs = Math.round(performance.now() - tBrand);
  await page.screenshot({ path: path.join(SHOTS_DIR, 'core-document-branding.png'), fullPage: true });
  console.log(`[CORE] DocumentBranding (/settings/document-branding): loadMs=${brandMs}`);

  // 5. Keyboard-only Alt+I navigation to Direct Invoice Editor + Enter-to-next-field
  await page.goto(`${BASE_URL}/dashboard`, { waitUntil: 'networkidle' });
  const tKb = performance.now();
  await Promise.all([
    page.waitForURL((u) => u.pathname.includes('/documents/create'), { timeout: 10000 }),
    page.keyboard.press('Alt+i'),
  ]);
  await page.waitForLoadState('networkidle');
  await page.focus('#doc_partner');
  await page.keyboard.press('Enter');
  const focusedTag = await page.evaluate(() => document.activeElement?.tagName ?? '');
  const kbMs = Math.round(performance.now() - tKb);
  console.log(`[CORE] Keyboard Alt+I + Enter-next-field: ms=${kbMs}, nextFocusedTag=${focusedTag}`);

  console.log(`[ERRORS] consoleErrors=${JSON.stringify(consoleErrors)}, pageErrors=${pageErrors.length}, httpErrors=${JSON.stringify(httpErrors)}`);

  await browser.close();
  if (consoleErrors.length > 0 || pageErrors.length > 0 || httpErrors.length > 0) {
    process.exit(1);
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
