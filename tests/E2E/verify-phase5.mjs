import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const MAILPIT_URL = process.env.MAILPIT_URL ?? 'http://127.0.0.1:8025';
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

  const email = `p5-e2e-${Date.now()}@example.test`;
  const pass = 'StrongTrade#2026';

  await page.goto(`${BASE_URL}/register`, { waitUntil: 'networkidle' });
  await page.fill('input[name="name"], #name', 'Phase5 E2E Admin');
  await page.fill('input[name="company_name"], #company_name', 'ApnaExim SaaS Demo');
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

  const routes = [
    { name: 'Billing & Account Center', path: '/settings/billing', shot: 'phase5-billing.png' },
    { name: 'Partner Portals', path: '/portals', shot: 'phase5-portals.png' },
    { name: 'Communications Center', path: '/communications', shot: 'phase5-communications.png' },
    { name: 'Integrations & API', path: '/integrations', shot: 'phase5-integrations.png' },
    { name: 'Automation & Tasks', path: '/automation', shot: 'phase5-automation.png' },
    { name: 'AI & OCR', path: '/ai', shot: 'phase5-ai.png' },
    { name: 'Support Tickets', path: '/support', shot: 'phase5-support.png' },
    { name: 'Help Center', path: '/help', shot: 'phase5-help.png' },
  ];

  for (const r of routes) {
    await page.goto(`${BASE_URL}${r.path}`, { waitUntil: 'networkidle' });
    await runAxe(page, r.name);
    await page.screenshot({ path: path.join(SHOTS_DIR, r.shot), fullPage: true });
  }

  await page.setViewportSize({ width: 375, height: 812 });
  await page.goto(`${BASE_URL}/integrations`, { waitUntil: 'networkidle' });
  await page.evaluate(() => document.documentElement.classList.add('dark'));
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase5-mobile-dark.png'), fullPage: true });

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
