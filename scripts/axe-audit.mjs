import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

const BASE_URL = process.env.BASE_URL ?? 'http://localhost:8080';
const CHROME_PATH =
  process.env.CHROME_PATH ?? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const ROUTES = ['/', '/features', '/solutions', '/pricing', '/resources', '/about', '/contact'];

const axeSource = fs.readFileSync(
  path.resolve('node_modules/axe-core/axe.min.js'),
  'utf8',
);

const browser = await chromium.launch({
  executablePath: fs.existsSync(CHROME_PATH) ? CHROME_PATH : undefined,
  headless: true,
});

let blockingCount = 0;

let context;
try {
  // Allow injecting axe-core into our local pages during audit without weakening app CSP headers.
  context = await browser.newContext({ bypassCSP: true });
  const page = await context.newPage();

  for (const route of ROUTES) {
    const url = `${BASE_URL}${route}`;
    await page.goto(url, { waitUntil: 'networkidle' });
    await page.addScriptTag({ content: axeSource });

    const results = await page.evaluate(async () => {
      // @ts-expect-error injected by axe-core script tag
      return window.axe.run(document, {
        runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa'] },
      });
    });

    const severe = results.violations.filter(
      (v) => v.impact === 'critical' || v.impact === 'serious',
    );
    blockingCount += severe.length;

    console.log(
      `${route} — ${results.violations.length} violation(s) (${severe.length} critical/serious)`,
    );
    for (const v of results.violations) {
      console.log(`  [${v.impact}] ${v.id}: ${v.help} (${v.nodes.length} node(s))`);
    }
  }
} finally {
  if (context) await context.close();
  await browser.close();
}

if (blockingCount > 0) {
  console.error(`\nFailed: ${blockingCount} critical/serious violation(s) found.`);
  process.exit(1);
}

console.log('\nPassed: 0 critical/serious WCAG 2A/2AA violations.');
