import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const origin = 'http://127.0.0.1:8088';
const root = path.dirname(new URL(import.meta.url).pathname);
const password = process.env.GROWPOS_QA_PASSWORD || 'GrowPOS-QA-2026!';
const browser = await chromium.launch({ headless: true });
const output = { date: new Date().toISOString(), targets: [], focus: {}, sidebar: {}, pos: {} };
const context = await browser.newContext({ viewport: { width: 390, height: 844 }, locale: 'id-ID', timezoneId: 'Asia/Jakarta', hasTouch: true });
const page = await context.newPage();
await page.goto(origin + '/login');
await page.getByRole('textbox', { name: 'Alamat email', exact: true }).fill('qa.owner@growpos.test');
await page.getByLabel('Kata sandi', { exact: true }).fill(password);
await page.getByRole('button', { name: 'Masuk ke GrowPOS', exact: true }).click();
await page.waitForURL(url => !url.pathname.endsWith('/login'));

for (const route of ['/dashboard', '/pos', '/products', '/reports', '/orders', '/products/create']) {
  await page.goto(origin + route);
  const data = await page.evaluate(() => {
    const elements = [...document.querySelectorAll('a[href],button,input,select,textarea')].filter(e => {
      const r = e.getBoundingClientRect(); const s = getComputedStyle(e);
      return r.width > 0 && r.height > 0 && r.right > 0 && r.left < innerWidth && r.bottom > 0 && r.top < innerHeight && s.visibility !== 'hidden' && s.display !== 'none' && !e.closest('[inert]');
    });
    const small = elements.map(e => {
      const r = e.getBoundingClientRect();
      return { tag: e.tagName, label: (e.getAttribute('aria-label') || e.innerText || e.getAttribute('placeholder') || '').trim().slice(0, 60), width: Math.round(r.width), height: Math.round(r.height) };
    }).filter(x => x.width < 44 || x.height < 44);
    return { count: elements.length, under44: small.length, examples: small.slice(0, 20) };
  });
  output.targets.push({ route, width: 390, ...data });
}

await page.goto(origin + '/dashboard');
await page.setViewportSize({ width: 1440, height: 900 });
const side = page.locator('#business-sidebar').locator('..');
const toggle = page.getByRole('button', { name: 'Ubah lebar navigasi' });
output.sidebar.before = await side.evaluate(e => Math.round(e.getBoundingClientRect().width));
await toggle.click();
await page.waitForTimeout(200);
output.sidebar.after = await side.evaluate(e => Math.round(e.getBoundingClientRect().width));
output.sidebar.visibleLabels = await page.locator('#business-sidebar a').evaluateAll(els => els.filter(e => e.getBoundingClientRect().width > 0).slice(0, 8).map(e => ({ text: e.innerText.trim(), title: e.title, aria: e.getAttribute('aria-label') })));
await page.screenshot({ path: path.join(root, 'screenshots/owner-sidebar-compact-confirmed.png') });

await page.goto(origin + '/pos');
await page.keyboard.press('F6');
await page.waitForTimeout(100);
output.pos.f6 = await page.locator('[role=dialog]').evaluate(e => ({ label: e.getAttribute('aria-label'), visible: getComputedStyle(e).display !== 'none' }));
output.pos.focusInsideDialog = await page.evaluate(() => document.activeElement?.closest('[role=dialog]') !== null);
await page.keyboard.press('Escape');
await page.waitForTimeout(250);
output.pos.afterEscapeDialogVisible = await page.locator('[role=dialog]').evaluate(e => getComputedStyle(e).display !== 'none');
await page.keyboard.press('F8');
await page.waitForTimeout(100);
output.pos.f8 = await page.locator('[role=dialog]').evaluate(e => ({ label: e.getAttribute('aria-label'), visible: getComputedStyle(e).display !== 'none' }));

await context.close(); await browser.close();
fs.writeFileSync(path.join(root, 'runtime-interactions.json'), JSON.stringify(output, null, 2));
console.log(JSON.stringify({ sidebar: output.sidebar, pos: output.pos, targets: output.targets.map(x => [x.route, x.count, x.under44]) }));
