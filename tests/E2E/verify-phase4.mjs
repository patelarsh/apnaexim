import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const MAILPIT_URL = process.env.MAILPIT_URL ?? 'http://127.0.0.1:8025';
const COMPOSE_FILE = path.resolve('docker-compose.yml');
const SHOTS_DIR = path.resolve('docs/screenshots');
fs.mkdirSync(SHOTS_DIR, { recursive: true });

const AXE_SOURCE = fs.readFileSync(path.resolve('node_modules/axe-core/axe.min.js'), 'utf8');
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

function sleep(ms) {
  return new Promise((r) => setTimeout(r, ms));
}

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
    for (const v of critical) {
      console.error(`  - ${v.id} (${v.impact}): ${v.help} [${v.nodes.length} nodes]`);
    }
    throw new Error(`Accessibility violation on ${label}`);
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

  const email = `p4-e2e-${Date.now()}@example.test`;
  const pass = 'StrongTrade#2026';

  await page.goto(`${BASE_URL}/register`, { waitUntil: 'networkidle' });
  await page.fill('input[name="name"], #name', 'Phase4 E2E Admin');
  await page.fill('input[name="company_name"], #company_name', 'ApnaExim Finance Demo');
  await page.fill('input[name="email"], #email', email);
  await page.fill('input[name="password"], #password', pass);
  await page.fill('input[name="password_confirmation"], #password_confirmation', pass);
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');

  await sleep(1200);
  const mpRes = await fetch(`${MAILPIT_URL}/api/v1/messages?limit=10`);
  const mpData = await mpRes.json();
  const msg = (mpData.messages || []).find((m) => (m.To || []).some((t) => t.Address === email));
  if (msg) {
    const detail = await (await fetch(`${MAILPIT_URL}/api/v1/message/${msg.ID}`)).json();
    const match = (detail.Text || detail.HTML || '').match(/https?:\/\/[^\s"'<>]+email\/verify[^\s"'<>]+/);
    if (match) {
      await page.goto(match[0].replace(/&amp;/g, '&'), { waitUntil: 'networkidle' });
    }
  }

  execFileSync('docker', ['compose', '-f', COMPOSE_FILE, 'exec', '-T', '-e', 'DB_USERNAME=apnaexim_migrator', '-e', 'DB_PASSWORD=local_migrator_change_me', 'app', 'php', 'artisan', 'db:seed', '--class=Database\\Seeders\\Phase4DemoSeeder'], { stdio: 'inherit' });

  const routes = [
    ['/finance', 'phase4-finance.png', 'Operational Finance'],
    ['/finance/banking', 'phase4-banking-lc.png', 'Banking, FX & LC'],
    ['/finance/profitability', 'phase4-profitability.png', 'Profitability & Realization'],
    ['/compliance', 'phase4-compliance.png', 'Indian EXIM Compliance'],
    ['/reports/center', 'phase4-reporting-center.png', 'Executive Reporting Center'],
  ];

  for (const [url, shot, label] of routes) {
    await page.goto(`${BASE_URL}${url}`, { waitUntil: 'networkidle' });
    await page.screenshot({ path: path.join(SHOTS_DIR, shot), fullPage: true });
    await runAxe(page, label);
  }

  // Mobile + Dark theme verification on Reporting Center
  await page.setViewportSize({ width: 375, height: 812 });
  await page.click('button[aria-label*="dark theme"], button[title*="Dark theme"]');
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase4-mobile-dark.png') });

  await browser.close();

  console.log(`Console errors: ${consoleErrors.length}, Page errors: ${pageErrors.length}`);
  if (consoleErrors.length > 0 || pageErrors.length > 0) {
    console.error({ consoleErrors, pageErrors });
    process.exit(1);
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
