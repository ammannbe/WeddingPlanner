import fs from 'node:fs';
import { chromium } from 'playwright';

const baseUrl = process.env.TEST_BASE_URL;
const guestLogin = process.env.TEST_GUEST_LOGIN;
const passwordFile = process.env.TEST_COUPLE_PASSWORD_FILE;
if (!baseUrl || !guestLogin || !passwordFile) throw new Error('Testkonfiguration fehlt');
const couplePassword = fs.readFileSync(passwordFile, 'utf8').trim();
const output = process.env.TEST_SCREENSHOT_DIR || '/tmp/weddingplanner-visual';
fs.mkdirSync(output, { recursive: true, mode: 0o700 });

const browser = await chromium.launch({ headless: true });
const errors = [];
const attachDiagnostics = (page, name) => {
  page.on('console', (message) => { if (message.type() === 'error') errors.push(`${name}:console:${message.text()}`); });
  page.on('pageerror', (error) => errors.push(`${name}:page:${error.message}`));
  page.on('requestfailed', (request) => errors.push(`${name}:request:${request.url()}:${request.failure()?.errorText}`));
};

const desktop = await browser.newContext({ viewport: { width: 1440, height: 1000 }, deviceScaleFactor: 1 });
const page = await desktop.newPage();
attachDiagnostics(page, 'desktop');
await page.goto(baseUrl, { waitUntil: 'networkidle' });
await page.screenshot({ path: `${output}/landing-desktop.png`, fullPage: true });
const desktopOverflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
await page.getByLabel(/Name auf eurer Einladung/i).fill(guestLogin);
await Promise.all([page.waitForURL('**/willkommen'), page.getByRole('button', { name: 'Eintreten' }).click()]);
await page.screenshot({ path: `${output}/guest-desktop.png`, fullPage: true });
await page.goto(`${baseUrl}/anmeldung`, { waitUntil: 'networkidle' });
const firstYes = page.getByLabel('Ja, ich bin dabei').first();
await firstYes.check();
const detailsVisible = await page.locator('[data-attendance-details]').first().isVisible();
await page.screenshot({ path: `${output}/rsvp-desktop.png`, fullPage: true });

const mobile = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1 });
const mobilePage = await mobile.newPage();
attachDiagnostics(mobilePage, 'mobile');
await mobilePage.goto(baseUrl, { waitUntil: 'networkidle' });
await mobilePage.screenshot({ path: `${output}/landing-mobile.png`, fullPage: true });
const mobileOverflowLanding = await mobilePage.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
await mobilePage.getByLabel(/Name auf eurer Einladung/i).fill(guestLogin);
await Promise.all([mobilePage.waitForURL('**/willkommen'), mobilePage.getByRole('button', { name: 'Eintreten' }).click()]);
await mobilePage.getByRole('button', { name: /Navigation öffnen/i }).click();
const mobileNavVisible = await mobilePage.locator('#site-nav').isVisible();
await mobilePage.screenshot({ path: `${output}/guest-mobile.png`, fullPage: true });
const mobileOverflowGuest = await mobilePage.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);

const admin = await browser.newContext({ viewport: { width: 1365, height: 900 }, deviceScaleFactor: 1 });
const adminPage = await admin.newPage();
attachDiagnostics(adminPage, 'admin');
await adminPage.goto(`${baseUrl}/brautpaar`, { waitUntil: 'networkidle' });
await adminPage.getByLabel('Passwort').fill(couplePassword);
await Promise.all([adminPage.waitForURL('**/brautpaar/dashboard'), adminPage.getByRole('button', { name: 'Anmelden' }).click()]);
await adminPage.screenshot({ path: `${output}/admin-desktop.png`, fullPage: true });

await browser.close();

const summary = {
  desktopOverflow,
  mobileOverflowLanding,
  mobileOverflowGuest,
  mobileNavVisible,
  rsvpDetailsVisible: detailsVisible,
  consoleErrors: errors,
  screenshots: output,
};
console.log(JSON.stringify(summary));
if (desktopOverflow || mobileOverflowLanding || mobileOverflowGuest || !mobileNavVisible || !detailsVisible || errors.length) process.exit(1);
