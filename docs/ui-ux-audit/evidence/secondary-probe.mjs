import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const origin = 'http://127.0.0.1:8088';
const root = path.dirname(new URL(import.meta.url).pathname);
const browser = await chromium.launch({ headless: true });
const output = [];
const password = process.env.GROWPOS_QA_PASSWORD || 'GrowPOS-QA-2026!';
const cases = [
  ['owner', '/orders/9', 1440], ['owner', '/orders/9', 390],
  ['owner', '/orders/9/print', 1440], ['owner', '/products/3/edit', 1440],
  ['owner', '/products/3/label', 1440], ['owner', '/stocktakes/2', 1440],
  ['owner', '/tenants/1/edit', 1440], ['owner', '/customers/1', 1440],
  ['owner', '/discounts/create', 1440], ['owner', '/discounts/create', 390],
  ['owner', '/pos', 320], ['owner', '/pos', 768],
  ['owner', '/dashboard', 320], ['owner', '/dashboard', 768],
  ['owner', '/products', 320], ['owner', '/products', 768],
  ['owner', '/reports', 320], ['owner', '/reports', 768],
  ['guest', '/login', 1440], ['guest', '/login', 390],
  ['guest', '/register', 390], ['guest', '/forgot-password', 390],
  ['guest', '/', 390],
];
const contexts = new Map();
for (const [role, route, width] of cases) {
  let pair = contexts.get(role);
  if (!pair) {
    const context = await browser.newContext({ viewport: { width, height: 900 }, locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
    const page = await context.newPage();
    if (role === 'owner') {
      await page.goto(origin + '/login');
      await page.getByRole('textbox', { name: 'Alamat email', exact: true }).fill('qa.owner@growpos.test');
      await page.getByLabel('Kata sandi', { exact: true }).fill(password);
      await page.getByRole('button', { name: 'Masuk ke GrowPOS', exact: true }).click();
      await page.waitForURL(url => !url.pathname.endsWith('/login'));
    }
    pair = { context, page }; contexts.set(role, pair);
  }
  const { page } = pair;
  await page.setViewportSize({ width, height: width < 500 ? 844 : 900 });
  let response, error;
  try { response = await page.goto(origin + route, { waitUntil: 'domcontentloaded', timeout: 12000 }); await page.waitForTimeout(200); }
  catch (e) { error = e.message; }
  const safe = route === '/' ? 'landing' : route.slice(1).replaceAll('/', '-');
  const file = `screenshots/${role}-${safe}-${width}.png`;
  try { await page.screenshot({ path: path.join(root, file), animations: 'disabled' }); }
  catch (e) { error = `${error || ''} screenshot: ${e.message}`; }
  const dom = await page.evaluate(() => ({
    title: document.title,
    h1: [...document.querySelectorAll('h1')].map(x => x.innerText.trim()),
    overflowX: document.documentElement.scrollWidth - innerWidth,
    mainScrollWidth: document.querySelector('main')?.scrollWidth,
    mainClientWidth: document.querySelector('main')?.clientWidth,
    links: [...document.querySelectorAll('main a[href]')].map(x => ({ text: x.innerText.trim().slice(0,50), href: x.getAttribute('href') })).slice(0, 20),
  })).catch(() => ({}));
  output.push({ role, route, width, status: response?.status(), finalUrl: page.url(), screenshot: file, error, ...dom });
  console.log(`${role} ${width} ${route} ${response?.status() || 'ERR'} ${new URL(page.url()).pathname}`);
}
for (const { context } of contexts.values()) await context.close();
await browser.close();
fs.writeFileSync(path.join(root, 'runtime-secondary.json'), JSON.stringify(output, null, 2));
