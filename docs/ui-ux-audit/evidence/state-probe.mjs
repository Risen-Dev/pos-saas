import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const origin = 'http://127.0.0.1:8088';
const root = path.dirname(new URL(import.meta.url).pathname);
const browser = await chromium.launch({ headless: true });
const results = { date: new Date().toISOString(), actions: [], dynamicLinks: {}, focus: [] };
const password = process.env.GROWPOS_QA_PASSWORD || 'GrowPOS-QA-2026!';

async function login(email, width = 1440) {
  const context = await browser.newContext({ viewport: { width, height: 900 }, locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
  const page = await context.newPage();
  await page.goto(origin + '/login');
  await page.getByRole('textbox', { name: 'Alamat email', exact: true }).fill(email);
  await page.getByLabel('Kata sandi', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Masuk ke GrowPOS', exact: true }).click();
  await page.waitForURL(url => !url.pathname.endsWith('/login'));
  return { page, context };
}

async function capture(page, name) {
  await page.screenshot({ path: path.join(root, 'screenshots', name + '.png'), animations: 'disabled' });
  const data = await page.evaluate(() => ({
    url: location.pathname + location.search,
    visibleDialogs: [...document.querySelectorAll('[role=dialog]')].filter(e => getComputedStyle(e).display !== 'none').map(e => ({ label: e.getAttribute('aria-label'), text: e.innerText.slice(0, 1200) })),
    heading: [...document.querySelectorAll('h1,h2,h3')].filter(e => getComputedStyle(e).display !== 'none').map(e => e.innerText.trim()).slice(0, 20),
    buttons: [...document.querySelectorAll('button')].filter(e => getComputedStyle(e).display !== 'none').map(e => ({ text: e.innerText.trim(), aria: e.getAttribute('aria-label'), disabled: e.disabled })).slice(0, 70),
    active: document.activeElement?.outerHTML.slice(0, 300),
  }));
  results.actions.push({ name, screenshot: `screenshots/${name}.png`, ...data });
}

const { page: owner, context: ownerContext } = await login('qa.owner@growpos.test');
for (const route of ['/orders', '/customers', '/products', '/purchases', '/stocktakes', '/discounts', '/tenants', '/billing']) {
  await owner.goto(origin + route);
  results.dynamicLinks[route] = await owner.locator('main a[href]').evaluateAll(els => els.map(e => ({ text: e.innerText.trim().slice(0, 70), href: e.getAttribute('href') })).filter(x => x.href && !x.href.startsWith('#')).slice(0, 60));
}
await owner.goto(origin + '/dashboard');
await owner.getByRole('button', { name: /Ciutkan sidebar|Ringkas sidebar|Tutup sidebar/i }).first().click().catch(() => {});
await capture(owner, 'owner-sidebar-compact');
await owner.goto(origin + '/products/create');
await owner.getByRole('button', { name: 'Simpan katalog' }).click().catch(() => {});
await owner.waitForTimeout(400);
await capture(owner, 'owner-product-invalid');
await owner.goto(origin + '/pos');
await owner.getByText('Air Mineral QA', { exact: true }).first().click();
await owner.waitForTimeout(250);
await capture(owner, 'owner-pos-item-dialog');
const add = owner.getByRole('button', { name: /Tambahkan.*Rp/i }).last();
if (await add.count()) { await add.click(); await owner.waitForTimeout(200); await capture(owner, 'owner-pos-cart-one'); }
const pay = owner.getByRole('button', { name: /Lanjut pembayaran/i }).last();
if (await pay.count() && await pay.isEnabled()) { await pay.click(); await owner.waitForTimeout(200); await capture(owner, 'owner-pos-payment-dialog'); }
await ownerContext.close();

const { page: cashier, context: cashierContext } = await login('qa.cashier@growpos.test', 390);
await cashier.goto(origin + '/pos');
await cashier.getByText('Air Mineral QA', { exact: true }).first().click();
await cashier.waitForTimeout(200);
await capture(cashier, 'cashier-pos-item-dialog-390');
await cashier.keyboard.press('Escape');
await cashier.waitForTimeout(150);
await capture(cashier, 'cashier-pos-after-escape-390');
await cashier.getByRole('button', { name: /Riwayat/i }).first().click();
await cashier.waitForTimeout(200);
await capture(cashier, 'cashier-pos-history-dialog-390');
await cashierContext.close();
await browser.close();
fs.writeFileSync(path.join(root, 'runtime-states.json'), JSON.stringify(results, null, 2));
console.log(JSON.stringify({ actions: results.actions.map(x => x.name), dynamicLinks: Object.fromEntries(Object.entries(results.dynamicLinks).map(([k,v]) => [k,v.length])) }));
