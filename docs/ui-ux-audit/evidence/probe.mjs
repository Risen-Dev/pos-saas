import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const origin = 'http://127.0.0.1:8088';
const root = path.dirname(new URL(import.meta.url).pathname);
const password = process.env.GROWPOS_QA_PASSWORD || 'GrowPOS-QA-2026!';
const routes = [
  '/', '/dashboard', '/pos', '/orders', '/customers', '/discounts',
  '/shifts', '/payments/review', '/products', '/products/create',
  '/categories', '/menu/configure', '/inventory', '/inventory/history',
  '/stock-movements', '/materials', '/suppliers', '/purchases',
  '/purchases/create', '/stocktakes', '/services', '/kitchen', '/cash',
  '/finance', '/reports', '/reports/exports', '/reports/ai-analysis',
  '/settings', '/workspace/settings', '/employees', '/activity-logs',
  '/business', '/tenants', '/tenants/create', '/getting-started',
  '/billing', '/help', '/profile', '/profile/edit', '/login', '/register',
  '/forgot-password',
];
const mobileRoutes = new Set([
  '/', '/dashboard', '/pos', '/orders', '/products', '/products/create',
  '/inventory', '/reports', '/settings', '/customers', '/shifts',
  '/kitchen', '/billing', '/login', '/getting-started',
]);
const cashierRoutes = [
  '/dashboard', '/pos', '/orders', '/customers', '/shifts', '/kitchen',
  '/services', '/products', '/inventory', '/reports', '/profile', '/help',
];

fs.mkdirSync(path.join(root, 'screenshots'), { recursive: true });
const browser = await chromium.launch({ headless: true });
const result = { environment: { origin, date: new Date().toISOString(), browser: 'Playwright Chromium' }, pages: [] };

async function signIn(page, email) {
  await page.goto(origin + '/login');
  await page.getByRole('textbox', { name: 'Alamat email', exact: true }).fill(email);
  await page.getByLabel('Kata sandi', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Masuk ke GrowPOS', exact: true }).click();
  await page.waitForURL(url => !url.pathname.endsWith('/login'), { timeout: 15000 });
}

async function inspect(role, page, route, width, height) {
  await page.setViewportSize({ width, height });
  const errors = [];
  const onError = error => errors.push(error.message);
  page.on('pageerror', onError);
  let response;
  let failure;
  try {
    response = await page.goto(origin + route, { waitUntil: 'domcontentloaded', timeout: 15000 });
    await page.waitForTimeout(250);
  } catch (error) { failure = error.message; }
  const data = await page.evaluate(() => {
    const text = el => el?.textContent?.trim().replace(/\s+/g, ' ').slice(0, 180) || '';
    const items = selector => [...document.querySelectorAll(selector)].filter(el => {
      const s = getComputedStyle(el);
      return s.visibility !== 'hidden' && s.display !== 'none';
    });
    return {
      title: document.title,
      h1: items('h1').map(text),
      headings: items('h2,h3').map(text).slice(0, 35),
      buttons: items('button').map(el => ({ text: text(el), aria: el.getAttribute('aria-label'), title: el.title, disabled: el.disabled })).slice(0, 80),
      inputs: items('input,select,textarea').map(el => ({ tag: el.tagName.toLowerCase(), type: el.getAttribute('type'), name: el.getAttribute('name'), aria: el.getAttribute('aria-label'), placeholder: el.getAttribute('placeholder') })).slice(0, 70),
      nav: items('nav a').map(el => ({ text: text(el), href: el.getAttribute('href'), current: el.getAttribute('aria-current') })).slice(0, 80),
      alerts: items('[role=alert]').map(text),
      bodyText: text(document.body).slice(0, 800),
      overflowX: document.documentElement.scrollWidth - innerWidth,
      viewport: { width: innerWidth, height: innerHeight },
      focusables: items('a[href],button,input,select,textarea,[tabindex]:not([tabindex="-1"])').length,
    };
  }).catch(() => ({}));
  const safe = route === '/' ? 'landing' : route.slice(1).replaceAll('/', '-');
  const file = `screenshots/${role}-${safe}-${width}.png`;
  try { await page.screenshot({ path: path.join(root, file), fullPage: true, animations: 'disabled', timeout: 10000 }); }
  catch (error) { failure = `${failure || ''} screenshot: ${error.message}`; }
  page.off('pageerror', onError);
  result.pages.push({ role, route, width, status: response?.status(), finalUrl: page.url(), screenshot: file, errors, failure, ...data });
  console.log(`${role} ${width} ${route} ${response?.status() || 'ERR'} ${new URL(page.url()).pathname}`);
}

for (const role of ['owner', 'cashier']) {
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
  const page = await context.newPage();
  await signIn(page, role === 'owner' ? 'qa.owner@growpos.test' : 'qa.cashier@growpos.test');
  for (const route of role === 'owner' ? routes : cashierRoutes) {
    await inspect(role, page, route, 1440, 900);
    if (role === 'owner' && mobileRoutes.has(route)) await inspect(role, page, route, 390, 844);
    if (role === 'cashier' && ['/pos', '/orders', '/shifts'].includes(route)) await inspect(role, page, route, 390, 844);
  }
  await context.close();
}
await browser.close();
fs.writeFileSync(path.join(root, 'runtime-pages.json'), JSON.stringify(result, null, 2));
