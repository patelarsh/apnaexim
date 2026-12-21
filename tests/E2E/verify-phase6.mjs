import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const SHOTS_DIR = path.resolve('docs/screenshots');
fs.mkdirSync(SHOTS_DIR, { recursive: true });

const AXE_SOURCE = fs.readFileSync(path.resolve('node_modules/axe-core/axe.min.js'), 'utf8');
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

async function runAxe(page, label) {
  await page.addScriptTag({ content: AXE_SOURCE });
  const results = await page.evaluate(async () => {
    return await window.axe.run(document, {
      runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] },
    });
  });
  const critical = results.violations.filter((v) => v.impact === 'critical' || v.impact === 'serious');
  console.log(`[AXE] ${label}: total=${results.violations.length}, serious/critical=${critical.length}`);
  if (critical.length > 0) {
    throw new Error(`Accessibility violation on ${label}`);
  }
}

async function checkNoHorizontalOverflow(page, label) {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
  if (overflow) {
    throw new Error(`Horizontal overflow detected on ${label}`);
  }
}

async function main() {
  const browser = await chromium.launch({ executablePath: CHROME_PATH, headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, bypassCSP: true });
  const page = await context.newPage();

  const consoleErrors = [];
  const pageErrors = [];
  page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text());
  });
  page.on('pageerror', (err) => pageErrors.push(err.message));

  const publicRoutes = [
    { name: 'Public Home', path: '/', shot: 'phase6-home.png' },
    { name: 'Public Features', path: '/features', shot: 'phase6-features.png' },
    { name: 'Public Solutions', path: '/solutions', shot: 'phase6-solutions.png' },
    { name: 'Public Pricing', path: '/pricing', shot: 'phase6-pricing.png' },
    { name: 'Public About', path: '/about', shot: 'phase6-about.png' },
    { name: 'Public Contact', path: '/contact', shot: 'phase6-contact.png' },
    { name: 'Public Resources', path: '/resources', shot: 'phase6-resources.png' },
    { name: 'Public Legal', path: '/legal/terms-of-service', shot: 'phase6-legal.png' },
  ];

  for (const r of publicRoutes) {
    await page.goto(`${BASE_URL}${r.path}`, { waitUntil: 'networkidle' });
    await runAxe(page, r.name);
    await checkNoHorizontalOverflow(page, `${r.name} (1440px)`);
    await page.screenshot({ path: path.join(SHOTS_DIR, r.shot), fullPage: true });
  }

  for (const vp of [
    { width: 360, height: 800, label: '360px' },
    { width: 768, height: 1024, label: '768px' },
    { width: 1920, height: 1080, label: '1920px' },
  ]) {
    await page.setViewportSize({ width: vp.width, height: vp.height });
    await page.goto(`${BASE_URL}/`, { waitUntil: 'networkidle' });
    await checkNoHorizontalOverflow(page, `Public Home (${vp.label})`);
  }

  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto(`${BASE_URL}/`, { waitUntil: 'networkidle' });
  await page.evaluate(() => document.documentElement.classList.add('dark'));
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase6-mobile-dark.png'), fullPage: true });

  console.log(`Console errors: ${consoleErrors.length}, Page errors: ${pageErrors.length}`);
  if (consoleErrors.length > 0 || pageErrors.length > 0) {
    console.error({ consoleErrors, pageErrors });
    process.exitCode = 1;
  }

  await browser.close();
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
