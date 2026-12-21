import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const SHOTS_DIR = path.resolve('docs/screenshots/before-6-2');
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
fs.mkdirSync(SHOTS_DIR, { recursive: true });

async function main() {
  const browser = await chromium.launch({ executablePath: CHROME_PATH, headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();

  // Login as Origintra Pilot Owner
  await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[type="email"]', 'pilot-owner@origintra.example.test');
  await page.fill('input[type="password"]', 'PilotDemo!2026');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');

  const pages = [
    ['Dashboard', '/dashboard', 'before-dashboard.png'],
    ['Commercial', '/commercial', 'before-commercial.png'],
    ['Documents', '/documents', 'before-documents.png'],
    ['Partners', '/partners', 'before-partners.png'],
    ['Shipments', '/shipments', 'before-shipments.png'],
    ['Finance', '/finance', 'before-finance.png'],
  ];

  const metrics = [];
  for (const [name, p, shot] of pages) {
    const t0 = performance.now();
    await page.goto(`${BASE_URL}${p}`, { waitUntil: 'networkidle' });
    const ms = Math.round(performance.now() - t0);
    const navCount = await page.locator('aside nav a').count();
    await page.screenshot({ path: path.join(SHOTS_DIR, shot), fullPage: true });
    metrics.push({ name, path: p, loadMs: ms, sidebarLinks: navCount });
    console.log(`[BASELINE] ${name} (${p}): loadMs=${ms}, sidebarLinks=${navCount}`);
  }

  fs.writeFileSync(path.join(SHOTS_DIR, 'baseline-metrics.json'), JSON.stringify(metrics, null, 2));
  await browser.close();
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
