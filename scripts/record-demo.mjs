// Rekam video demo landing: kasir -> stok -> laporan, dari data GrowPosDemoSeeder (Kedai Senja Demo).
// WAJIB pakai SQLite sekali pakai. Jangan `artisan serve`: ia membuang env yang juga ada di .env
// sehingga server diam-diam memakai DB asli. Pakai `php -S` agar env proses yang menang.
//   export DB_CONNECTION=sqlite DB_DATABASE="$(mktemp -d)/growpos-demo.sqlite" && touch "$DB_DATABASE"
//   php artisan migrate:fresh --seed --seeder=GrowPosDemoSeeder --force
//   (cd public && php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php) &
//   sebelum merekam pastikan port 8000 kosong; sesudahnya cek `orders` di SQLite bertambah.
//   node scripts/record-demo.mjs        # DEMO_OUT=... untuk tujuan lain
import { chromium } from "@playwright/test";
import { execFileSync } from "node:child_process";
import { mkdtempSync, readdirSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

if (process.env.DB_CONNECTION !== "sqlite" || !/^\/.*growpos-demo\.sqlite$/.test(process.env.DB_DATABASE || "")) {
    throw new Error("Tolak: set DB_CONNECTION=sqlite dan DB_DATABASE=<tmp>/growpos-demo.sqlite (lihat header skrip).");
}
const base = process.env.DEMO_URL || "http://127.0.0.1:8000";
const password = process.env.GROWPOS_DEMO_PASSWORD || "GrowPOS-Demo-2026!";
const out = process.env.DEMO_OUT || "public/video/growpos-demo.mp4";
const dir = mkdtempSync(join(tmpdir(), "growpos-rec-"));
const W = 1280, H = 720;

const browser = await chromium.launch({ channel: process.env.GROWPOS_BROWSER_CHANNEL || undefined });
const ctx = await browser.newContext({
    viewport: { width: W, height: H },
    recordVideo: { dir, size: { width: W, height: H } },
});
const page = await ctx.newPage();
if (process.env.DBG) {
    page.on("pageerror", (e) => console.log("PAGEERR", e.message));
    page.on("requestfailed", (r) => console.log("REQFAIL", r.url()));
}

// Kursor besar + ripple klik + zoom halus; dipasang ulang di tiap navigasi.
await page.addInitScript(() => {
    addEventListener("DOMContentLoaded", () => {
        const c = document.createElement("div");
        c.style.cssText = "position:fixed;z-index:99999;left:0;top:0;width:22px;height:22px;margin:-11px 0 0 -11px;border-radius:50%;background:rgba(20,40,32,.85);border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.35);pointer-events:none;transition:transform .12s";
        document.body.append(c);
        addEventListener("mousemove", (e) => { c.style.left = e.clientX + "px"; c.style.top = e.clientY + "px"; }, true);
        addEventListener("mousedown", (e) => {
            c.style.transform = "scale(.7)";
            const r = document.createElement("div");
            r.style.cssText = `position:fixed;z-index:99998;left:${e.clientX}px;top:${e.clientY}px;width:16px;height:16px;margin:-8px;border-radius:50%;border:3px solid #84cc16;pointer-events:none;transition:all .6s ease-out`;
            document.body.append(r);
            requestAnimationFrame(() => { r.style.transform = "scale(4)"; r.style.opacity = "0"; });
            setTimeout(() => r.remove(), 700);
        }, true);
        addEventListener("mouseup", () => (c.style.transform = ""), true);
    });
});

const wait = (ms) => page.waitForTimeout(ms);
async function click(locator) {
    const b = await locator.boundingBox();
    await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 28 });
    await wait(250);
    await locator.click({ force: true, delay: 80 });
    await wait(500);
}
// Zoom ke titik (x,y) lewat transform pada <html>; zoom(1) untuk reset.
const zoom = (x = W / 2, y = H / 2, s = 1) =>
    page.evaluate(([x, y, s]) => {
        const d = document.documentElement.style;
        d.transition = "transform 1.1s cubic-bezier(.65,0,.35,1)";
        d.transformOrigin = `${x}px ${y}px`;
        d.transform = s === 1 ? "" : `scale(${s})`;
    }, [x, y, s]);
async function center(locator) {
    const b = await locator.boundingBox();
    return [b.x + b.width / 2, b.y + b.height / 2];
}

// Login
await page.goto(base + "/login");
await page.getByRole("textbox", { name: "Alamat email", exact: true }).fill("owner.kedai@growpos.test");
await page.getByLabel("Kata sandi", { exact: true }).fill(password);
await page.getByRole("button", { name: "Masuk ke GrowPOS", exact: true }).click();
await page.waitForURL((u) => !u.pathname.endsWith("/login"));

// Shift (jika belum buka)
await page.goto(base + "/pos?panel=shift");
const dlg = page.getByRole("dialog");
const cash = dlg.getByRole("textbox", { name: "Modal awal (Rp)", exact: true });
if (await cash.isVisible().catch(() => false)) {
    await cash.fill("0");
    await dlg.getByRole("button", { name: "Mulai jualan", exact: true }).click();
}
await page.goto(base + "/pos");
await wait(1200);

// Adegan 1: Kasir
for (const name of [/^KO Kopi Susu/, /^MA Matcha/]) {
    const card = page.getByRole("button", { name }).first();
    await click(card);
    if (process.env.DBG) await page.screenshot({ path: "/tmp/dbg-" + name.source.slice(0, 4) + ".png" });
    const add = page.getByRole("dialog").getByRole("button", { name: /^Tambahkan/ });
    if (await add.isVisible().catch(() => false)) await click(add);
}
const pay = page.getByRole("button", { name: /^Lanjut pembayaran/ });
await zoom(...(await center(pay)), 1.5); await wait(1200);
await click(pay);
await zoom();
await wait(1000);
if (process.env.DBG) await page.screenshot({ path: "/tmp/dbg.png" });
await click(page.getByRole("dialog").getByRole("button", { name: "Uang pas", exact: true }));
await click(page.getByRole("dialog").getByRole("button", { name: /^Konfirmasi / }));
await wait(2200);

// Adegan 2: Stok berkurang (48 -> 47, 25 -> 24)
await page.goto(base + "/inventory");
await wait(800);
const row = page.getByText("Kopi Susu Gula Aren").first();
await zoom(W / 2, (await center(row))[1], 1.3); await wait(2200); await zoom(); await wait(800);

// Adegan 3: Laporan
await page.goto(base + "/reports");
await wait(1500);
await zoom(W / 2, 250, 1.2); await wait(2500); await zoom(); await wait(1000);

await ctx.close(); await browser.close();
const webm = join(dir, readdirSync(dir).find((f) => f.endsWith(".webm")));
// 1600x900, faststart agar langsung jalan; tanpa audio.
execFileSync("ffmpeg", ["-y", "-i", webm, "-vf", "scale=1600:900:flags=lanczos,fps=30", "-c:v", "libx264", "-crf", "20", "-pix_fmt", "yuv420p", "-movflags", "+faststart", "-an", out], { stdio: "inherit" });
console.log("Selesai:", out);
