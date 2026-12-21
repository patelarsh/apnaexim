import crypto from 'node:crypto';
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

function base32Decode(str) {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  const clean = str.toUpperCase().replace(/=+$/, '').replace(/\s+/g, '');
  let bits = '';
  for (const ch of clean) {
    const val = alphabet.indexOf(ch);
    if (val >= 0) bits += val.toString(2).padStart(5, '0');
  }
  const bytes = [];
  for (let i = 0; i + 8 <= bits.length; i += 8) {
    bytes.push(parseInt(bits.slice(i, i + 8), 2));
  }
  return Buffer.from(bytes);
}

function totpCode(base32Secret) {
  const key = base32Decode(base32Secret);
  const counter = Math.floor(Date.now() / 1000 / 30);
  const buf = Buffer.alloc(8);
  buf.writeBigUInt64BE(BigInt(counter));
  const hmac = crypto.createHmac('sha1', key).update(buf).digest();
  const offset = hmac[hmac.length - 1] & 0x0f;
  const bin = ((hmac[offset] & 0x7f) << 24) | (hmac[offset + 1] << 16) | (hmac[offset + 2] << 8) | hmac[offset + 3];
  return String(bin % 1_000_000).padStart(6, '0');
}

function artisanPhp(code) {
  return execFileSync(
    'docker',
    ['compose', '-f', COMPOSE_FILE, 'exec', '-T', '-e', 'DB_USERNAME=apnaexim_migrator', '-e', 'DB_PASSWORD=local_migrator_change_me', 'app', 'php'],
    { input: code, encoding: 'utf8' },
  ).trim();
}

const results = {
  axe: [],
  overflow: [],
  interactions: [],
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
    violations: report.violations.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.length })),
  });
}

async function checkOverflow(page, label, width, height) {
  await page.setViewportSize({ width, height });
  await page.waitForTimeout(120);
  const info = await page.evaluate(() => ({
    scrollWidth: document.documentElement.scrollWidth,
    innerWidth: window.innerWidth,
  }));
  results.overflow.push({ page: label, viewport: `${width}x${height}`, ...info, overflow: info.scrollWidth > info.innerWidth + 1 });
}

// Create temporary MFA-enabled platform staff user for Admin E2E verification.
const adminEmail = `e2e-admin-${Date.now()}@apnaexim.local`;
const adminPass = 'AdminVerify#2026';
const adminSetupRaw = artisanPhp(`<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
$totp = app(App\\Modules\\Identity\\Services\\TotpService::class);
$secret = $totp->generateSecret();
$userId = (string) Illuminate\\Support\\Str::uuid7();
Illuminate\\Support\\Facades\\DB::table('users')->insert([
  'id' => $userId,
  'name' => 'E2E Platform Admin',
  'email' => '${adminEmail}',
  'password' => Illuminate\\Support\\Facades\\Hash::make('${adminPass}'),
  'email_verified_at' => now('UTC'),
  'is_platform_staff' => true,
  'totp_secret_encrypted' => Illuminate\\Support\\Facades\\Crypt::encryptString($secret),
  'totp_confirmed_at' => now('UTC'),
  'created_at' => now('UTC'),
  'updated_at' => now('UTC'),
]);
echo json_encode(['id' => $userId, 'secret' => $secret]);
`);
const adminInfo = JSON.parse(adminSetupRaw);

const browser = await chromium.launch({ executablePath: CHROME_PATH, headless: true });

try {
  // ── A. Commercial Demo User + Phase 2 Pages + Live PDF Generation ──
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, bypassCSP: true });
  const page = await ctx.newPage();
  page.on('console', (m) => { if (m.type() === 'error') results.consoleErrors.push(m.text()); });
  page.on('pageerror', (e) => results.pageErrors.push(String(e)));
  page.on('response', (r) => {
    if (r.status() >= 400 && !r.url().includes('/favicon.ico')) {
      results.failedRequests.push(`${r.status()} ${r.url()}`);
    }
  });

  await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  await page.getByLabel(/work email/i).fill('owner@demo.apnaexim.local');
  await page.getByLabel(/^password/i).fill('DemoLocalOnly!2026');
  await page.getByRole('button', { name: /sign in to workspace/i }).click();
  try {
    await page.waitForURL('**/dashboard', { timeout: 15000 });
  } catch (err) {
    console.error('LOGIN_DEBUG url=', page.url(), 'text=', (await page.locator('body').innerText()).slice(0, 500));
    throw err;
  }
  await page.waitForLoadState('networkidle');
  results.interactions.push({ action: 'Demo spice owner login -> /dashboard', pass: page.url().includes('/dashboard') });

  const phase2Routes = [
    { url: '/masters', shot: 'phase2-masters-light.png' },
    { url: '/partners', shot: 'phase2-partners-light.png' },
    { url: '/products', shot: 'phase2-products-light.png' },
    { url: '/costing', shot: 'phase2-costing-light.png' },
    { url: '/calculators/container', shot: 'phase2-container-calc-light.png' },
    { url: '/commercial?tab=quotations', shot: 'phase2-commercial-quotations-light.png' },
    { url: '/commercial?tab=export_orders', shot: 'phase2-commercial-orders-light.png' },
    { url: '/commercial?tab=commercial_invoices', shot: 'phase2-commercial-invoices-light.png' },
    { url: '/documents', shot: 'phase2-documents-light.png' },
    { url: '/settings/billing', shot: 'phase2-billing-light.png' },
  ];

  for (const r of phase2Routes) {
    const res = await page.goto(`${BASE_URL}${r.url}`, { waitUntil: 'networkidle' });
    await runAxe(page, `${r.url} (light)`);
    await page.screenshot({ path: path.join(SHOTS_DIR, r.shot), fullPage: true });
    await checkOverflow(page, r.url, 375, 812);
    await page.setViewportSize({ width: 1440, height: 900 });
    results.interactions.push({ action: `Load ${r.url} HTTP 200`, pass: (res?.status() ?? 0) === 200 });
  }

  // Open first commercial invoice and click "Generate Commercial Invoice PDF" via real Chromium worker!
  await page.goto(`${BASE_URL}/commercial?tab=commercial_invoices`, { waitUntil: 'networkidle' });
  await page.getByRole('link', { name: /^INV-/i }).first().click();
  await page.waitForLoadState('networkidle');
  await runAxe(page, '/commercial/commercial_invoices/:id (light)');
  await page.getByRole('button', { name: /generate commercial invoice pdf/i }).click();
  await page.getByRole('link', { name: /download pdf/i }).first().waitFor({ timeout: 35000 });
  const dlHref = await page.getByRole('link', { name: /download pdf/i }).first().getAttribute('href');
  const dlRes = await page.request.get(`${BASE_URL}${dlHref}`);
  const pdfBuf = await dlRes.body();
  const isRealPdf = dlRes.status() === 200 && pdfBuf.subarray(0, 5).toString('ascii') === '%PDF-';
  results.interactions.push({ action: 'UI click generates & downloads real PDF from MinIO', pass: isRealPdf, status: dlRes.status(), bytes: pdfBuf.length });
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase2-invoice-detail-with-pdf.png'), fullPage: true });

  // Invitation acceptance via Mailpit API + multi-org switcher E2E (outstanding Phase 1.1 item!)
  const inviteeEmail = `invitee-${Date.now()}@example.com`;
  await page.goto(`${BASE_URL}/settings/users`, { waitUntil: 'networkidle' });
  await page.getByLabel(/email/i).fill(inviteeEmail);
  await page.getByRole('button', { name: /send invitation/i }).click();

  let inviteLink = null;
  for (let attempt = 0; attempt < 8; attempt += 1) {
    await page.waitForTimeout(1000);
    const mailRes = await fetch(`${MAILPIT_URL}/api/v1/messages?limit=20`);
    const mailJson = await mailRes.json();
    const msgMeta = (mailJson.messages || []).find((m) => (m.To || []).some((t) => t.Address === inviteeEmail));
    if (msgMeta) {
      const fullMailRes = await fetch(`${MAILPIT_URL}/api/v1/message/${msgMeta.ID}`);
      const fullMail = await fullMailRes.json();
      const match = String(fullMail.Text || fullMail.HTML || '').match(/https?:\/\/[^\s"'<>]+\/invitations\/[A-Za-z0-9_-]+/);
      if (match) {
        inviteLink = match[0];
        break;
      }
    }
  }
  results.interactions.push({ action: 'Invitation email delivered to Mailpit with valid link', pass: Boolean(inviteLink) });

  // Switch to dark mode on /commercial for visual parity screenshot
  await page.goto(`${BASE_URL}/commercial?tab=quotations`, { waitUntil: 'networkidle' });
  await page.getByRole('button', { name: /switch to dark theme/i }).click();
  await page.waitForTimeout(150);
  await runAxe(page, '/commercial?tab=quotations (dark)');
  await page.screenshot({ path: path.join(SHOTS_DIR, 'phase2-commercial-dark.png'), fullPage: true });
  await ctx.close();

  // Accept invitation in a fresh guest context (verifies public acceptance flow end-to-end!)
  if (inviteLink) {
    const invCtx = await browser.newContext({ viewport: { width: 1440, height: 900 }, bypassCSP: true });
    const invPage = await invCtx.newPage();
    await invPage.goto(inviteLink, { waitUntil: 'networkidle' });
    await invPage.getByLabel(/full name/i).fill('Invited Staff User');
    await invPage.getByLabel(/^password/i).fill('InvitedPass#2026');
    await invPage.getByLabel(/confirm password/i).fill('InvitedPass#2026');
    await invPage.getByRole('button', { name: /accept invitation/i }).click();
    await invPage.waitForURL('**/dashboard', { timeout: 15000 });
    results.interactions.push({ action: 'Invitee accepts Mailpit invitation -> /dashboard', pass: invPage.url().includes('/dashboard') });
    await invCtx.close();
  }

  // ── B. MFA-Verified Platform Admin Screenshots (outstanding Phase 1.1 item!) ──
  const adminCtx = await browser.newContext({ viewport: { width: 1440, height: 900 }, bypassCSP: true });
  const adminPage = await adminCtx.newPage();
  await adminPage.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle' });
  await adminPage.getByLabel(/work email/i).fill(adminEmail);
  await adminPage.getByLabel(/^password/i).fill(adminPass);
  await adminPage.getByRole('button', { name: /sign in to workspace/i }).click();
  await adminPage.waitForURL('**/mfa/challenge', { timeout: 15000 });
  await adminPage.getByLabel(/code/i).fill(totpCode(adminInfo.secret));
  await adminPage.getByRole('button', { name: /verify/i }).click();
  await adminPage.waitForURL((u) => !u.pathname.startsWith('/mfa/challenge'), { timeout: 15000 });
  await adminPage.waitForLoadState('networkidle');

  const adminRoutes = [
    { url: '/admin', shot: 'phase11-admin-overview-mfa.png' },
    { url: '/admin/organizations', shot: 'phase11-admin-organizations-mfa.png' },
    { url: '/admin/subscriptions', shot: 'phase11-admin-subscriptions-mfa.png' },
    { url: '/admin/audit-logs', shot: 'phase11-admin-audit-logs-mfa.png' },
  ];
  for (const ar of adminRoutes) {
    const res = await adminPage.goto(`${BASE_URL}${ar.url}`, { waitUntil: 'networkidle' });
    const actualPath = new URL(adminPage.url()).pathname;
    await runAxe(adminPage, `${ar.url} (MFA admin)`);
    await adminPage.screenshot({ path: path.join(SHOTS_DIR, ar.shot), fullPage: true });
    results.interactions.push({
      action: `MFA Admin loads ${ar.url} HTTP 200`,
      pass: (res?.status() ?? 0) === 200 && actualPath === ar.url,
      actualPath,
    });
  }
  await adminCtx.close();
} finally {
  await browser.close();
  // Clean up temporary E2E platform admin account.
  artisanPhp(`<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
Illuminate\\Support\\Facades\\DB::table('users')->where('id', '${adminInfo.id}')->delete();
`);
}

fs.writeFileSync(path.join(SHOTS_DIR, 'verify-phase2-results.json'), JSON.stringify(results, null, 2));
console.log(JSON.stringify(results, null, 2));
