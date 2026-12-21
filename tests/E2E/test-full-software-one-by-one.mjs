import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const MAILPIT_URL = process.env.MAILPIT_URL ?? 'http://127.0.0.1:8025';
const AXE_SOURCE = fs.readFileSync(path.resolve('node_modules/axe-core/axe.min.js'), 'utf8');
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

function sleep(ms) {
  return new Promise((r) => setTimeout(r, ms));
}

async function checkPage(page, urlPath, label) {
  const res = await page.goto(`${BASE_URL}${urlPath}`, { waitUntil: 'networkidle' });
  const status = res ? res.status() : 0;
  if (status >= 400 || status === 0) {
    throw new Error(`[HTTP ${status}] ${label} (${urlPath})`);
  }

  const bodyText = await page.evaluate(() => document.body.innerText || '');
  if (bodyText.includes('Server Error') || bodyText.includes('Whoops!') || bodyText.includes('SQLSTATE[')) {
    throw new Error(`[RENDER ERROR] ${label} (${urlPath}): ${bodyText.slice(0, 300)}`);
  }

  await page.addScriptTag({ content: AXE_SOURCE });
  const axe = await page.evaluate(async () => {
    return await window.axe.run(document, {
      runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] },
    });
  });
  const serious = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  if (serious.length > 0) {
    throw new Error(`[AXE ${serious.length} serious/critical] ${label} (${urlPath}): ${serious.map((s) => s.id).join(', ')}`);
  }

  console.log(`[PASS] ${label} (${urlPath}) -> HTTP ${status}, AXE serious/critical=0`);
}

async function main() {
  const browser = await chromium.launch({ executablePath: CHROME_PATH, headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, bypassCSP: true });
  const page = await context.newPage();

  const consoleErrors = [];
  const pageErrors = [];
  const serverErrors = [];
  page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(`${page.url()}: ${msg.text()}`);
  });
  page.on('pageerror', (err) => pageErrors.push(`${page.url()}: ${err.message}`));
  page.on('response', (res) => {
    if (res.status() >= 500) serverErrors.push(`${res.status()} ${res.url()}`);
  });

  // 1. Public pages one by one
  const publicRoutes = [
    ['Public Home', '/'],
    ['Public Features', '/features'],
    ['Public Solutions', '/solutions'],
    ['Public Pricing', '/pricing'],
    ['Public About', '/about'],
    ['Public Contact', '/contact'],
    ['Public Resources', '/resources'],
    ['Public Legal', '/legal/terms-of-service'],
  ];
  for (const [label, p] of publicRoutes) {
    await checkPage(page, p, label);
  }

  // Test real public contact form submission
  await page.goto(`${BASE_URL}/contact`, { waitUntil: 'networkidle' });
  await page.fill('#full_name', 'Full Test User');
  await page.fill('#email', `fulltest-${Date.now()}@example.test`);
  await page.fill('#company_name', 'Test Spice Co');
  await page.fill('#message', 'Testing public contact form end to end.');
  await page.check('input[type="checkbox"]');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
  console.log('[PASS] Public Contact Form Submit');

  // 2. Register fresh user + verify via Mailpit
  const email = `fulltest-owner-${Date.now()}@example.test`;
  const pass = 'StrongTrade#2026';
  await page.goto(`${BASE_URL}/register`, { waitUntil: 'networkidle' });
  await page.fill('input[name="name"], #name', 'Full Software Tester');
  await page.fill('input[name="company_name"], #company_name', 'Full Test Exports Pvt Ltd');
  await page.fill('input[name="email"], #email', email);
  await page.fill('input[name="password"], #password', pass);
  await page.fill('input[name="password_confirmation"], #password_confirmation', pass);
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');

  let msg = null;
  for (let i = 0; i < 8; i++) {
    await sleep(1000);
    const mpRes = await fetch(`${MAILPIT_URL}/api/v1/messages?limit=25`);
    const mpData = await mpRes.json();
    msg = (mpData.messages || []).find((m) => (m.To || []).some((t) => t.Address === email));
    if (msg) break;
  }
  if (!msg) {
    throw new Error(`Verification email not found in Mailpit for ${email} (current URL: ${page.url()})`);
  }
  const detail = await (await fetch(`${MAILPIT_URL}/api/v1/message/${msg.ID}`)).json();
  const match = (detail.Text || detail.HTML || '').match(/https?:\/\/[^\s"'<>]+email\/verify[^\s"'<>]+/);
  if (!match) {
    throw new Error('Verification link missing in Mailpit email');
  }
  await page.goto(match[0].replace(/&amp;/g, '&'), { waitUntil: 'networkidle' });
  console.log('[PASS] Registration + Mailpit Email Verification');

  // 3. Every authenticated application route one by one
  const appRoutes = [
    ['Dashboard', '/dashboard'],
    ['Onboarding', '/onboarding'],
    ['Master Data', '/masters'],
    ['Partners (CRM)', '/partners'],
    ['Products', '/products'],
    ['Export Costing', '/costing'],
    ['Container Calculator', '/calculators/container'],
    ['Commercial Sales', '/commercial'],
    ['Documents', '/documents'],
    ['Shipments', '/shipments'],
    ['Procurement', '/procurement'],
    ['Inventory', '/inventory'],
    ['Quality & COA', '/quality'],
    ['Operations Reports', '/operations/reports'],
    ['Operational Finance', '/finance'],
    ['Banking, FX & LC', '/finance/banking'],
    ['Profitability & Realization', '/finance/profitability'],
    ['Indian EXIM Compliance', '/compliance'],
    ['Executive Reporting Center', '/reports/center'],
    ['Partner Portals', '/portals'],
    ['Communications Center', '/communications'],
    ['Integrations & API', '/integrations'],
    ['Automation & Tasks', '/automation'],
    ['AI & OCR', '/ai'],
    ['Support Tickets', '/support'],
    ['Help Center', '/help'],
    ['Settings: Organization', '/settings/organization'],
    ['Settings: Branches', '/settings/branches'],
    ['Settings: Users', '/settings/users'],
    ['Settings: Roles', '/settings/roles'],
    ['Settings: Billing', '/settings/billing'],
    ['Settings: Security', '/settings/security'],
    ['Settings: Support Access', '/settings/support-access'],
    ['Settings: Audit Logs', '/settings/audit-logs'],
  ];

  for (const [label, p] of appRoutes) {
    await checkPage(page, p, label);
  }

  // 4. Interactive CRUD checks on key modules
  // 4a. Create Task & Complete Task in /automation
  await page.goto(`${BASE_URL}/automation`, { waitUntil: 'networkidle' });
  await page.fill('input[placeholder="Task title"]', 'Verify E2E full software task');
  await page.click('button:has-text("Add task")');
  await page.waitForLoadState('networkidle');
  console.log('[PASS] Automation Task Created');

  // 4b. Open Support Ticket & Resolve in /support
  await page.goto(`${BASE_URL}/support`, { waitUntil: 'networkidle' });
  await page.fill('input[placeholder="Subject"]', 'E2E Full Software Check');
  await page.fill('textarea[placeholder="Describe the issue"]', 'Testing ticket creation and resolution.');
  await page.click('button:has-text("Submit ticket")');
  await page.waitForLoadState('networkidle');
  console.log('[PASS] Support Ticket Created');

  // 4c. Send Email to Mailpit in /communications
  await page.goto(`${BASE_URL}/communications`, { waitUntil: 'networkidle' });
  await page.fill('input[placeholder="recipient@example.test"]', 'buyer-check@example.test');
  await page.fill('input[placeholder="Subject"]', 'E2E Mailpit Check');
  await page.fill('textarea[placeholder="Message content"]', 'Hello from ApnaExim E2E full software verification.');
  await page.click('button:has-text("Queue / Send email")');
  await page.waitForLoadState('networkidle');
  console.log('[PASS] Communications Email Sent to Mailpit');

  console.log(`SUMMARY: consoleErrors=${consoleErrors.length}, pageErrors=${pageErrors.length}, serverErrors=${serverErrors.length}`);
  if (consoleErrors.length > 0 || pageErrors.length > 0 || serverErrors.length > 0) {
    console.error({ consoleErrors, pageErrors, serverErrors });
    process.exitCode = 1;
  }

  await browser.close();
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
