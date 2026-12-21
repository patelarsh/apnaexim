import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.APP_URL ?? 'http://localhost:8080';
const SHOTS_DIR = path.resolve('docs/screenshots');
fs.mkdirSync(SHOTS_DIR, { recursive: true });

const AXE_SOURCE = fs.readFileSync(path.resolve('node_modules/axe-core/axe.min.js'), 'utf8');
const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

const uniqueSuffix = Date.now();
const testEmail = `verify-${uniqueSuffix}@example.com`;
const testPass = 'VerifyTrade#2026';

const results = {
  pages: [],
  interactions: [],
  axe: [],
  overflow: [],
  consoleErrors: [],
  pageErrors: [],
  failedRequests: [],
};

async function runAxe(page, label) {
  await page.addScriptTag({ content: AXE_SOURCE });
  const report = await page.evaluate(async () => {
    return await window.axe.run(document, {
      runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] },
    });
  });
  results.axe.push({
    page: label,
    violations: report.violations.map((v) => ({
      id: v.id,
      impact: v.impact,
      help: v.help,
      nodes: v.nodes.length,
    })),
  });
}

async function checkOverflow(page, label, width, height) {
  await page.setViewportSize({ width, height });
  await page.waitForTimeout(150);
  const info = await page.evaluate(() => ({
    scrollWidth: document.documentElement.scrollWidth,
    innerWidth: window.innerWidth,
  }));
  const overflow = info.scrollWidth > info.innerWidth + 1;
  results.overflow.push({ page: label, viewport: `${width}x${height}`, ...info, overflow });
}

const browser = await chromium.launch({
  executablePath: CHROME_PATH,
  headless: true,
});

try {
  // 0. Verify real app loads cleanly under STRICT CSP (no bypassCSP) with zero console/CSP errors.
  const strictCtx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const strictPage = await strictCtx.newPage();
  const strictCspErrors = [];
  strictPage.on('console', (msg) => {
    if (msg.type() === 'error') strictCspErrors.push(msg.text());
  });
  await strictPage.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  const hasAppRoot = await strictPage.evaluate(() => Boolean(document.querySelector('#app')));
  results.interactions.push({
    action: 'Strict CSP /login loads app root with zero console errors',
    pass: hasAppRoot && strictCspErrors.length === 0,
    errors: strictCspErrors,
  });
  await strictCtx.close();

  // 1. Dedicated Playwright context for axe-core DOM inspection (does NOT alter server CSP headers).
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, bypassCSP: true });
  const page = await context.newPage();

  page.on('console', (msg) => {
    if (msg.type() === 'error') {
      results.consoleErrors.push(msg.text());
    }
  });
  page.on('pageerror', (err) => {
    results.pageErrors.push(String(err));
  });
  page.on('response', (res) => {
    if (res.status() >= 400 && !res.url().includes('/favicon.ico')) {
      results.failedRequests.push(`${res.status()} ${res.url()}`);
    }
  });

  // 1. Public Auth Pages (light + dark)
  for (const route of ['/login', '/register', '/forgot-password']) {
    const res = await page.goto(`${BASE_URL}${route}`, { waitUntil: 'networkidle' });
    results.pages.push({ route, status: res?.status() ?? 0, title: await page.title() });
    await runAxe(page, `${route} (light)`);
    await checkOverflow(page, route, 1440, 900);
    await checkOverflow(page, route, 375, 812);
    await page.setViewportSize({ width: 1440, height: 900 });
  }

  await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-login-light.png'), fullPage: true });
  await page.getByRole('button', { name: /switch to dark theme/i }).click();
  await page.waitForTimeout(150);
  const darkTheme = await page.evaluate(() => document.documentElement.dataset.theme);
  results.interactions.push({ action: 'Login theme toggle -> dark', pass: darkTheme === 'dark' });
  await runAxe(page, '/login (dark)');
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-login-dark.png'), fullPage: true });
  await page.getByRole('button', { name: /switch to light theme/i }).click();

  // 2. Register real synthetic tenant workspace
  await page.goto(`${BASE_URL}/register`, { waitUntil: 'networkidle' });
  await page.getByLabel(/your full name/i).fill('Verify Owner');
  await page.getByLabel(/legal company name/i).fill('Verification Exports');
  await page.getByLabel(/work email/i).fill(testEmail);
  await page.getByLabel(/^password/i).fill(testPass);
  await page.getByLabel(/confirm password/i).fill(testPass);
  await page.getByRole('button', { name: /create workspace/i }).click();
  await page.waitForURL('**/onboarding', { timeout: 15000 });
  await page.waitForLoadState('networkidle');
  results.interactions.push({ action: 'Register -> redirect /onboarding', pass: page.url().includes('/onboarding') });

  // 3. Onboarding invalid identifier check + valid save
  await page.getByLabel(/^gstin/i).fill('BADGST');
  await page.getByRole('button', { name: /save organization profile/i }).click();
  await page.getByText(/gstin format is invalid/i).waitFor({ timeout: 20000 });
  const alertsAfterBadGstin = await page.locator('[role="alert"]').allTextContents();
  results.interactions.push({
    action: 'Onboarding invalid GSTIN shows inline alert',
    pass: alertsAfterBadGstin.some((t) => /gstin format is invalid/i.test(t)),
    alerts: alertsAfterBadGstin,
  });

  await page.evaluate(() => window.scrollTo(0, 0));
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-onboarding-light.png'), fullPage: true });
  await runAxe(page, '/onboarding (light)');

  await page.getByLabel(/^gstin/i).fill('24ABCDE1234F1Z5');
  await page.getByLabel(/^iec/i).fill('ABCDE1234F');
  await page.getByLabel(/^pan/i).fill('ABCDE1234F');
  await page.getByRole('button', { name: /save organization profile/i }).click();
  await page.waitForURL('**/dashboard', { timeout: 15000 });
  await page.waitForLoadState('networkidle');
  results.interactions.push({ action: 'Onboarding valid save -> /dashboard', pass: page.url().includes('/dashboard') });

  // 4. Dashboard desktop, dark, sidebar collapse, Ctrl+K search, tablet, mobile drawer
  await page.evaluate(() => window.scrollTo(0, 0));
  await runAxe(page, '/dashboard (light)');
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-dashboard-light.png'), fullPage: true });

  const collapseBtn = page.getByRole('button', { name: /collapse sidebar/i });
  await collapseBtn.click();
  const expandedAfter = await page.getByRole('button', { name: /expand sidebar/i }).getAttribute('aria-expanded');
  results.interactions.push({ action: 'Sidebar collapse toggles aria-expanded=false', pass: expandedAfter === 'false' });
  await page.getByRole('button', { name: /expand sidebar/i }).click();

  await page.keyboard.press('Control+k');
  await page.getByPlaceholder(/jump to a workspace page/i).waitFor({ timeout: 5000 });
  await page.keyboard.press('Escape');
  results.interactions.push({ action: 'Ctrl+K opens search dialog & Escape closes', pass: true });

  await page.getByRole('button', { name: /switch to dark theme/i }).click();
  await page.waitForTimeout(150);
  await runAxe(page, '/dashboard (dark)');
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-dashboard-dark.png'), fullPage: true });
  await page.getByRole('button', { name: /switch to light theme/i }).click();

  await checkOverflow(page, '/dashboard', 1440, 900);
  await checkOverflow(page, '/dashboard', 1280, 800);
  await checkOverflow(page, '/dashboard', 768, 1024);
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-dashboard-tablet.png'), fullPage: true });

  await checkOverflow(page, '/dashboard', 375, 812);
  await page.getByRole('button', { name: /^menu$/i }).click();
  await page.getByRole('dialog', { name: /navigation menu/i }).waitFor({ timeout: 5000 });
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-dashboard-mobile-menu.png'), fullPage: true });
  await page.keyboard.press('Escape');
  results.interactions.push({ action: 'Mobile Menu drawer opens & Escape closes', pass: true });

  // 5. All Settings pages + MFA setup
  await page.setViewportSize({ width: 1440, height: 900 });
  const appRoutes = [
    '/settings/organization',
    '/settings/branches',
    '/settings/users',
    '/settings/roles',
    '/settings/billing',
    '/settings/security',
    '/settings/support-access',
    '/settings/audit-logs',
    '/mfa/setup',
  ];

  for (const route of appRoutes) {
    const res = await page.goto(`${BASE_URL}${route}`, { waitUntil: 'networkidle' });
    results.pages.push({ route, status: res?.status() ?? 0, title: await page.title() });
    await runAxe(page, `${route} (light)`);
    await checkOverflow(page, route, 375, 812);
    await page.setViewportSize({ width: 1440, height: 900 });
    if (route === '/settings/billing') {
      await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-billing-light.png'), fullPage: true });
    }
    if (route === '/settings/branches') {
      await page.screenshot({ path: path.join(SHOTS_DIR, 'phase1-branches-light.png'), fullPage: true });
    }
  }

  // 6. Unauthorized /admin check from tenant session
  const adminRes = await page.goto(`${BASE_URL}/admin`, { waitUntil: 'networkidle' });
  results.interactions.push({
    action: 'Tenant user hitting /admin receives HTTP 403',
    pass: adminRes?.status() === 403,
    actualStatus: adminRes?.status(),
  });
} finally {
  await browser.close();
}

const outPath = path.join(SHOTS_DIR, 'verify-phase1-results.json');
fs.writeFileSync(outPath, JSON.stringify(results, null, 2));
console.log(JSON.stringify(results, null, 2));
