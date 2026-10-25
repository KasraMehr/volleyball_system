const { chromium } = require('playwright');
const path = require('path');

const baseUrl = 'http://127.0.0.1:8000';
const outputDir = path.join(__dirname, 'screenshots-v0.12');

async function login(page, email) {
  await page.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded' });
  await page.locator('input[type="email"]').fill(email);
  await page.locator('input[type="password"]').fill('password');
  await Promise.all([
    page.waitForURL((url) => !url.pathname.endsWith('/login')),
    page.getByRole('button', { name: /ورود/ }).click(),
  ]);
}

async function captureRole(browser, email, pages) {
  const context = await browser.newContext({ viewport: { width: 1440, height: 980 }, deviceScaleFactor: 1 });
  const page = await context.newPage();
  await login(page, email);

  for (const item of pages) {
    await page.goto(`${baseUrl}${item.path}`, { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(500);
    await page.screenshot({ path: path.join(outputDir, item.file), fullPage: false });
  }

  await context.close();
}

(async () => {
  const browser = await chromium.launch({
    executablePath: 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    headless: true,
  });

  await captureRole(browser, 'admin@volleyball.ir', [
    { path: '/dashboard', file: '01-admin-dashboard.png' },
    { path: '/athletes', file: '02-athletes.png' },
    { path: '/finance', file: '03-finance.png' },
    { path: '/reports', file: '04-reports.png' },
  ]);

  await captureRole(browser, 'coach@volleyball.ir', [
    { path: '/attendance', file: '05-attendance.png' },
    { path: '/training-plans', file: '06-training-plans.png' },
  ]);

  await captureRole(browser, 'athlete@volleyball.ir', [
    { path: '/dashboard', file: '07-athlete-dashboard.png' },
    { path: '/my-training', file: '08-athlete-training.png' },
    { path: '/my-performance', file: '09-athlete-performance.png' },
  ]);

  await browser.close();
})();
