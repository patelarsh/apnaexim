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

  // 1. Login as Origintra Pilot Owner
  await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  await page.fill('input[type="email"]', 'pilot-owner@origintra.example.test');
  await page.fill('input[type="password"]', 'PilotDemo!2026');
  await Promise.all([
    page.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 15000 }),
    page.click('button[type="submit"]'),
  ]);
  await page.waitForLoadState('networkidle');
  console.log('[LOGIN] redirected to:', page.url());

  // 2. Measure after-redesign load times & capture desktop screenshots
  const pages = [
    ['Dashboard', '/dashboard', 'after-dashboard.png'],
    ['Commercial', '/commercial', 'after-commercial.png'],
    ['Documents', '/documents', 'after-documents.png'],
    ['Partners', '/partners', 'after-partners.png'],
    ['Shipments', '/shipments', 'after-shipments.png'],
    ['Finance', '/finance', 'after-finance.png'],
    ['DirectCreate', '/documents/create', 'after-direct-create.png'],
  ];

  const metrics = [];
  for (const [name, p, shot] of pages) {
    const t0 = performance.now();
    await page.goto(`${BASE_URL}${p}`, { waitUntil: 'networkidle' });
    const ms = Math.round(performance.now() - t0);
    const navCount = await page.locator('aside nav a').count();
    await page.screenshot({ path: path.join(SHOTS_DIR, shot), fullPage: true });
    metrics.push({ name, path: p, loadMs: ms, sidebarLinks: navCount });
    console.log(`[AFTER] ${name} (${p}): loadMs=${ms}, sidebarLinks=${navCount}`);
  }

  // 3. Test Global Search (Ctrl+K)
  await page.goto(`${BASE_URL}/dashboard`, { waitUntil: 'networkidle' });
  await page.keyboard.press('Control+k');
  await page.waitForSelector('input[placeholder*="Search"]', { timeout: 5000 });
  await page.fill('input[placeholder*="Search"]', 'invoice');
  await page.waitForSelector('text=Create Commercial Invoice', { timeout: 5000 });
  await page.screenshot({ path: path.join(SHOTS_DIR, 'after-global-search.png') });
  await page.keyboard.press('Escape');

  // 4. Test Quick Create (+ Create New)
  const createNewBtn = page.locator('button:has-text("Create New")');
  if ((await createNewBtn.count()) > 0) {
    await createNewBtn.first().click();
    await page.waitForTimeout(200);
    await page.screenshot({ path: path.join(SHOTS_DIR, 'after-quick-create.png') });
    await page.keyboard.press('Escape');
  }

  // 5. Test Direct Commercial Invoice Creation end-to-end (< 60s)
  const flowStart = performance.now();
  await page.goto(`${BASE_URL}/documents/create?type=commercial_invoice`, { waitUntil: 'networkidle' });
  const partnerSelect = page.locator('select').first();
  const optionValues = await partnerSelect.locator('option').evaluateAll((opts) =>
    opts.map((o) => o.value).filter((v) => v && v.length > 0),
  );
  if (optionValues.length > 0) {
    await partnerSelect.selectOption(optionValues[0]);
  }
  const rateInput = page.locator('input[value="0.0000"], input[value="0"]').first();
  if ((await rateInput.count()) > 0) {
    await rateInput.fill('3.50');
  }
  await page.click('button:has-text("Save Draft")');
  await page.waitForLoadState('networkidle');
  const flowMs = Math.round(performance.now() - flowStart);
  console.log(`[DIRECT_INVOICE_FLOW] completed in ${flowMs}ms, url=${page.url()}`);

  // 6. Accessibility check via @axe-core/playwright if available
  let axeSummary = { available: false, violations: [] };
  try {
    const { default: AxeBuilder } = await import('@axe-core/playwright');
    await page.goto(`${BASE_URL}/dashboard`, { waitUntil: 'networkidle' });
    const dashAxe = await new AxeBuilder({ page }).analyze();
    await page.goto(`${BASE_URL}/documents/create`, { waitUntil: 'networkidle' });
    const createAxe = await new AxeBuilder({ page }).analyze();
    axeSummary = {
      available: true,
      dashboardViolations: dashAxe.violations.map((v) => ({ id: v.id, impact: v.impact, nodes: v.nodes.length })),
      createViolations: createAxe.violations.map((v) => ({ id: v.id, impact: v.impact, nodes: v.nodes.length })),
    };
    console.log('[AXE]', JSON.stringify(axeSummary));
  } catch (err) {
    console.log('[AXE] skipped or unavailable:', err.message);
  }

  // 7. Mobile responsiveness check (375x812)
  const mobileCtx = await browser.newContext({ viewport: { width: 375, height: 812 } });
  const mPage = await mobileCtx.newPage();
  await mPage.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  await mPage.fill('input[type="email"]', 'pilot-owner@origintra.example.test');
  await mPage.fill('input[type="password"]', 'PilotDemo!2026');
  await Promise.all([
    mPage.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 15000 }),
    mPage.click('button[type="submit"]'),
  ]);
  await mPage.waitForLoadState('networkidle');

  await mPage.goto(`${BASE_URL}/dashboard`, { waitUntil: 'networkidle' });
  const dashOverflow = await mPage.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
  await mPage.screenshot({ path: path.join(SHOTS_DIR, 'after-mobile-dashboard.png'), fullPage: true });

  await mPage.goto(`${BASE_URL}/documents/create`, { waitUntil: 'networkidle' });
  const createOverflow = await mPage.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
  await mPage.screenshot({ path: path.join(SHOTS_DIR, 'after-mobile-create.png'), fullPage: true });

  console.log(`[MOBILE_OVERFLOW] dashboard=${dashOverflow}, create=${createOverflow}`);
  console.log(`[ERRORS] consoleErrors=${consoleErrors.length}, pageErrors=${pageErrors.length}, httpErrors=${JSON.stringify(httpErrors)}`);

  fs.writeFileSync(
    path.join(SHOTS_DIR, 'after-metrics.json'),
    JSON.stringify(
      {
        metrics,
        directInvoiceFlowMs: flowMs,
        mobileOverflow: { dashboard: dashOverflow, create: createOverflow },
        axeSummary,
        consoleErrors,
        pageErrors,
      },
      null,
      2,
    ),
  );

  await browser.close();

  if (consoleErrors.length > 0 || pageErrors.length > 0) {
    console.error('Console or page errors detected:', { consoleErrors, pageErrors });
    process.exit(1);
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
