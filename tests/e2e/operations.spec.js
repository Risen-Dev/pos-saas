import { test, expect } from "@playwright/test";

async function signIn(page, email = "qa.owner@growpos.test") {
    if (!process.env.GROWPOS_QA_PASSWORD)
        throw new Error("Fixture password required");
    await page.goto("/login");
    await page
        .getByRole("textbox", { name: "Alamat email", exact: true })
        .fill(email);
    await page
        .getByLabel("Kata sandi", { exact: true })
        .fill(process.env.GROWPOS_QA_PASSWORD);
    await page
        .getByRole("button", { name: "Masuk ke GrowPOS", exact: true })
        .click();
    await expect(page).not.toHaveURL(/\/login$/);
}

// The till opens a shift from the Shift workspace (or when paying); there is no standalone
// "Mulai jualan" button on the catalog any more.
async function ensureShift(page) {
    await page.goto("/pos?panel=shift");
    const dialog = page.getByRole("dialog");
    await expect(dialog).toBeVisible();
    const openingCash = dialog.getByRole("textbox", {
        name: "Modal awal (Rp)",
        exact: true,
    });
    if (await openingCash.isVisible()) {
        await openingCash.fill("0");
        await dialog
            .getByRole("button", { name: "Mulai jualan", exact: true })
            .click();
        await expect(dialog).not.toBeVisible();
        return;
    }
    // A shift is already open: the panel shows the close-shift form; leave it.
    await page.goto("/pos");
}

// The recent-orders list also contains INV- text; read the number from the receipt itself.
async function receiptInvoice(dialog) {
    return dialog
        .getByRole("heading", { name: "Transaksi berhasil.", exact: true })
        .locator("xpath=following-sibling::p[2]")
        .innerText();
}

async function choosePayment(dialog, label) {
    await dialog.getByText(label, { exact: true }).click();
}

test("catalog search, pagination and customer detail stay usable", async ({
    page,
}) => {
    await signIn(page);
    await page.goto("/products");
    await expect(
        page.getByRole("navigation", { name: /Pagination/ }),
    ).toBeVisible();
    await page
        .getByRole("searchbox", { name: "Cari produk", exact: true })
        .fill("Beras Premium QA");
    await page.getByRole("button", { name: "Cari", exact: true }).click();
    await expect(
        page.getByText("Beras Premium QA", { exact: true }),
    ).toBeVisible();
    await expect(
        page.getByText("Air Mineral QA", { exact: true }),
    ).not.toBeVisible();
    await page.goto("/customers");
    await page
        .getByRole("link", { name: "Customer Testing QA", exact: true })
        .click();
    await expect(
        page.getByRole("heading", { name: "Customer Testing QA", exact: true }),
    ).toBeVisible();
});

test("catalog required errors are localized, linked to fields, and focused", async ({
    page,
}) => {
    await signIn(page);
    await page.goto("/products/create");
    await page
        .getByRole("button", { name: "Simpan katalog", exact: true })
        .click();

    await expect(page.locator("#form-error-summary")).toBeVisible();
    await expect(
        page.getByText("nama katalog wajib diisi.", { exact: true }).first(),
    ).toBeVisible();
    const name = page.locator("#product-name");
    await expect(name).toHaveAttribute("aria-invalid", "true");
    await expect(name).toBeFocused();
    const describedBy = await name.getAttribute("aria-describedby");
    await expect(page.locator("#" + describedBy)).toHaveText(
        "nama katalog wajib diisi.",
    );
    await expect(page.locator('form[action$="/products"]')).toHaveJSProperty(
        "noValidate",
        true,
    );
});

test("single-select arrows stay visible and clear of text across application pages", async ({
    page,
}) => {
    await signIn(page);
    for (const path of [
        "/pos",
        "/products",
        "/products/create",
        "/inventory",
        "/materials",
        "/purchases/create",
        "/employees",
        "/settings",
        "/billing",
        "/tenants/create",
        "/discounts/create",
    ]) {
        await page.goto(path);
        const selects = page.locator(
            'select:not([multiple]):not([size]), select[size="1"]',
        );
        const count = await selects.count();
        for (let index = 0; index < count; index += 1) {
            const style = await selects.nth(index).evaluate((element) => {
                const computed = getComputedStyle(element);
                return {
                    appearance: computed.appearance,
                    backgroundImage: computed.backgroundImage,
                    paddingRight: parseFloat(computed.paddingRight),
                };
            });
            expect(style.appearance, `${path} select ${index}`).toBe("none");
            expect(style.backgroundImage, `${path} select ${index}`).not.toBe(
                "none",
            );
            expect(
                style.paddingRight,
                `${path} select ${index}`,
            ).toBeGreaterThanOrEqual(40);
        }
    }
});

test("manual modals animate on open and close unless reduced motion is requested", async ({
    page,
}) => {
    await signIn(page);
    await page.goto("/customers");
    const modal = page.locator("#addCustomerModal");

    await page.evaluate(() => window.openGrowposDialog("addCustomerModal"));
    await expect(modal).toBeVisible();
    await expect
        .poll(() => modal.evaluate((element) => element.getAnimations().length))
        .toBeGreaterThan(0);

    await page.evaluate(() => window.closeGrowposDialog("addCustomerModal"));
    expect(
        await modal.evaluate((element) => element.classList.contains("hidden")),
    ).toBe(false);
    await expect(modal).toBeHidden();

    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.evaluate(() => window.openGrowposDialog("addCustomerModal"));
    await expect(modal).toBeVisible();
    expect(
        await modal.evaluate((element) => element.getAnimations().length),
    ).toBe(0);
    await page.evaluate(() => window.closeGrowposDialog("addCustomerModal"));
    await expect(modal).toBeHidden();
});

test("returning from another workspace restores every POS catalog card", async ({
    page,
}) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await signIn(page);
    await page.goto("/pos");

    const catalogCards = page.locator("main article");
    await expect(catalogCards.first()).toBeVisible();
    const cardCount = await catalogCards.count();
    expect(cardCount).toBeGreaterThan(0);

    await page
        .getByRole("navigation", { name: "Navigasi kasir" })
        .getByRole("link", { name: "Pengerjaan jasa", exact: true })
        .click();
    // Cashier workspaces swap inside the frame and keep the /pos address on purpose.
    await expect(
        page.getByRole("heading", { name: "Pengerjaan Jasa", exact: true }),
    ).toBeVisible();
    await page
        .getByRole("navigation", { name: "Navigasi kasir" })
        .getByRole("link", { name: "Jual", exact: true })
        .click();
    await expect(page).toHaveURL(/\/pos/);
    await expect(catalogCards).toHaveCount(cardCount);
    await expect
        .poll(() =>
            catalogCards.evaluateAll(
                (cards) =>
                    cards.filter((card) => card.textContent?.includes("Rp"))
                        .length,
            ),
        )
        .toBe(cardCount);
});

test("cash checkout records fractional quantity and a receipt", async ({
    page,
}) => {
    await signIn(page, "qa.cashier@growpos.test");
    await expect(
        page.getByRole("heading", { name: "Ada pesanan apa?", exact: true }),
    ).toBeVisible();
    await ensureShift(page);
    const dialog = page.getByRole("dialog");
    await page.getByRole("button", { name: /BE Beras Premium QA/ }).click();
    await dialog
        .getByRole("spinbutton", { name: "Jumlah", exact: true })
        .fill("1.5");
    await dialog.getByRole("button", { name: /^Tambahkan/ }).click();
    await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
    await dialog.getByRole("button", { name: "Uang pas", exact: true }).click();
    await dialog.getByRole("button", { name: /^Konfirmasi / }).click();
    await expect(
        dialog.getByRole("heading", {
            name: "Transaksi berhasil.",
            exact: true,
        }),
    ).toBeVisible();
    await expect(
        dialog.getByRole("link", { name: "Cetak struk ↗", exact: true }),
    ).toBeVisible();
});

test("member checkout redeems points and exposes the updated loyalty card", async ({
    page,
}) => {
    await signIn(page);
    await ensureShift(page);

    await page.getByRole("button", { name: /BE Beras Premium QA/ }).click();
    const productDialog = page.getByRole("dialog");
    await productDialog
        .getByRole("spinbutton", { name: "Jumlah", exact: true })
        .fill("2");
    await productDialog.getByRole("button", { name: /^Tambahkan/ }).click();
    await page
        .getByLabel("Pelanggan / member")
        .selectOption({ label: "Customer Testing QA · Member · 100 poin" });
    await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
    const paymentDialog = page.getByRole("dialog");
    await expect(paymentDialog.getByText("Poin member:")).toBeVisible();
    await paymentDialog.getByLabel("Gunakan poin").fill("100");
    await expect(paymentDialog.getByText("Rp 20.000").first()).toBeVisible();
    await paymentDialog
        .getByRole("button", { name: "Uang pas", exact: true })
        .click();
    await paymentDialog.getByRole("button", { name: /^Konfirmasi / }).click();

    await expect(
        paymentDialog.getByRole("heading", {
            name: "Transaksi berhasil.",
            exact: true,
        }),
    ).toBeVisible();
    await expect(paymentDialog.getByText(/poin digunakan/)).toBeVisible();
    await expect(paymentDialog.getByText(/Poin didapat:/)).toContainText("2");
    const cardLink = paymentDialog.getByRole("link", {
        name: "Lihat kartu",
        exact: true,
    });
    const href = await cardLink.getAttribute("href");
    expect(href).toMatch(/\/loyalty\/card\/[A-Za-z0-9]{64}$/);
    await page.goto(href);
    await expect(
        page.getByRole("heading", { name: "Toko Maju Jaya QA" }),
    ).toBeVisible();
    await expect(
        page.getByText("Customer Testing QA", { exact: false }),
    ).toBeVisible();
    await expect(page.locator(".balance-value")).toContainText("2 poin");
});

test("first business setup stays separate from adding another business", async ({
    page,
}, testInfo) => {
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await signIn(page, "qa.new@growpos.test");
    await expect(
        page.getByRole("heading", { name: "Siapkan tokomu." }),
    ).toBeVisible();
    await expect(
        page.getByText("Langkah 2 dari 2 · Bisnis pertama", { exact: true }),
    ).toBeVisible();
    await page.screenshot({
        path: testInfo.outputPath("setup-first-390.png"),
        fullPage: true,
        animations: "disabled",
    });
    await page
        .getByRole("button", { name: "Bukan akunmu? Keluar", exact: true })
        .click();
    await signIn(page);
    await page.goto("/setup-business");
    await expect(page).toHaveURL(/\/tenants\/create$/);
    await expect(
        page.getByRole("heading", { name: "Tambah bisnis", exact: true }),
    ).toBeVisible();
    await expect(page.getByText(/LANGKAH 2/)).toHaveCount(0);
    await expect(page.getByText("Sudah punya akun")).toHaveCount(0);
    await page.screenshot({
        path: testInfo.outputPath("add-business-390.png"),
        fullPage: true,
        animations: "disabled",
    });
    await page.getByRole("link", { name: "Batal", exact: true }).click();
    await expect(page).toHaveURL(/\/tenants$/);
    expect(errors).toEqual([]);
});

test("minimal catalog and verified manual payment work in the browser", async ({
    page,
}, testInfo) => {
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await signIn(page);
    await page.goto("/products/create");
    await page.locator("#product-name").fill("Teh sederhana QA");
    await page.locator("#sell-price").fill("5000");
    await page.getByLabel("Gunakan stok", { exact: true }).uncheck();
    await page.screenshot({
        path: testInfo.outputPath("catalog-create-390.png"),
        fullPage: true,
        animations: "disabled",
    });
    await page
        .getByRole("button", { name: "Simpan katalog", exact: true })
        .click();
    await expect(page).toHaveURL(/\/products$/);
    await ensureShift(page);
    const dialog = page.getByRole("dialog");
    await page
        .getByRole("searchbox", {
            name: "Cari produk, layanan, atau barcode",
            exact: true,
        })
        .fill("Teh sederhana QA");
    await page.getByRole("button", { name: /^TE Teh sederhana QA/ }).click();
    await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
    await choosePayment(dialog, "Transfer bank");
    await dialog.getByRole("button", { name: /^Konfirmasi / }).click();
    await expect(
        dialog
            .getByRole("alert")
            .filter({ hasText: /Periksa dana masuk pada rekening/ }),
    ).toBeVisible();
    await dialog
        .getByRole("checkbox", { name: /Saya sudah memeriksa dana masuk/ })
        .check();
    await dialog
        .getByLabel("Referensi pembayaran (opsional)")
        .fill("BANK-QA-123");
    await page.screenshot({
        path: testInfo.outputPath("manual-payment-390.png"),
        fullPage: true,
        animations: "disabled",
    });
    await dialog.getByRole("button", { name: /^Konfirmasi / }).click();
    await expect(
        dialog.getByRole("heading", {
            name: "Transaksi berhasil.",
            exact: true,
        }),
    ).toBeVisible();
    expect(errors).toEqual([]);
});

test("simplified workspaces render at phone and desktop widths without script errors or document overflow", async ({
    page,
}, testInfo) => {
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await signIn(page);
    for (const width of [320, 390, 1440]) {
        await page.setViewportSize({ width, height: 960 });
        for (const [path, name] of [
            ["/dashboard", "summary"],
            ["/inventory", "stock"],
            ["/reports", "reports"],
            ["/workspace/settings", "settings"],
            ["/tenants/create", "add"],
            ["/products/create", "catalog"],
        ]) {
            const response = await page.goto(path);
            expect(response.status()).toBe(200);
            await expect(page.locator("h1").first()).toBeVisible();
            await page.screenshot({
                path: testInfo.outputPath(`${name}-${width}.png`),
                fullPage: true,
                animations: "disabled",
            });
            const dimensions = await page.evaluate(() => ({
                viewport: window.innerWidth,
                document: document.documentElement.scrollWidth,
            }));
            expect(
                dimensions.document,
                `${path} at ${width}`,
            ).toBeLessThanOrEqual(dimensions.viewport);
        }
    }
    expect(errors).toEqual([]);
});

test("business navigation stays below the header and out of floating notifications", async ({
    page,
}, testInfo) => {
    await signIn(page);
    for (const width of [390, 1440]) {
        await page.setViewportSize({ width, height: 960 });
        for (const path of [
            "/orders",
            "/customers",
            "/products",
            "/inventory",
            "/reports",
        ]) {
            await page.goto(path);
            const navigation = page.getByRole("navigation", {
                name: "Navigasi usaha",
                exact: true,
            });
            await expect(navigation).toHaveCount(1);
            await expect(navigation).toBeVisible();
            await expect(page.locator("[data-toast-region] nav")).toHaveCount(
                0,
            );
            const navBox = await navigation.boundingBox();
            const headerBox = await page
                .locator("header")
                .first()
                .boundingBox();
            expect(navBox.y).toBeGreaterThanOrEqual(
                headerBox.y + headerBox.height - 1,
            );
            if (path === "/orders")
                await page.screenshot({
                    path: testInfo.outputPath(`orders-navigation-${width}.png`),
                    fullPage: true,
                    animations: "disabled",
                });
        }
    }
});

test("a checkout appears in history, updates stock, and rolls into reports", async ({
    page,
}, testInfo) => {
    await signIn(page);

    await page.goto("/inventory?search=Beras%20Premium%20QA");
    const stockRow = page.getByRole("row").filter({
        hasText: "Beras Premium QA",
    });
    const stockCell = stockRow.getByRole("cell").nth(1);
    // The stock cell reads like "20 kg": keep only the number.
    const stockBefore = Number(
        (await stockCell.innerText())
            .trim()
            .split(/\s+/)[0]
            .replace(/\./g, "")
            .replace(",", "."),
    );
    expect(stockBefore).toBeGreaterThan(0);

    await page.goto("/reports");
    const salesSummary = page.getByRole("region", {
        name: "Ringkasan penjualan",
    });
    const revenueCard = salesSummary.locator("div").nth(0);
    const transactionCard = salesSummary.locator("div").nth(1);
    // textContent, not innerText: cards still fading in (GSAP) report empty innerText.
    const readAmount = async (locator) =>
        Number(((await locator.textContent()) || "").replace(/\D/g, ""));
    const revenueBefore = await readAmount(revenueCard.locator("p").nth(0));
    const transactionCountBefore = await readAmount(
        transactionCard.locator("p").nth(0),
    );

    await ensureShift(page);
    const shiftDialog = page.getByRole("dialog");

    await page.getByRole("button", { name: /BE Beras Premium QA/ }).click();
    await shiftDialog.getByRole("button", { name: /^Tambahkan/ }).click();
    await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
    const checkoutDialog = page.getByRole("dialog");
    await checkoutDialog
        .getByRole("button", { name: "Uang pas", exact: true })
        .click();
    await checkoutDialog.getByRole("button", { name: /^Konfirmasi / }).click();
    await expect(
        checkoutDialog.getByRole("heading", {
            name: "Transaksi berhasil.",
            exact: true,
        }),
    ).toBeVisible();
    const invoice = await receiptInvoice(checkoutDialog);

    await page.goto("/orders");
    await expect(page.getByText(invoice, { exact: true })).toBeVisible();
    await expect(
        page.getByRole("row").filter({ hasText: invoice }),
    ).toContainText("Lunas");

    await page.goto("/inventory?search=Beras%20Premium%20QA");
    await expect(stockCell).toHaveText(
        new RegExp(
            `^\\s*${new Intl.NumberFormat("id-ID", { maximumFractionDigits: 3 }).format(stockBefore - 1)}\\b`,
        ),
    );

    await page.goto("/reports");
    await expect(revenueCard.locator("p").nth(0)).toHaveText(
        `Rp ${new Intl.NumberFormat("id-ID").format(revenueBefore + 15000)}`,
    );
    await expect(transactionCard.locator("p").nth(0)).toHaveText(
        String(transactionCountBefore + 1),
    );
    await page.screenshot({
        path: testInfo.outputPath("integrated-sales-report.png"),
        fullPage: true,
        animations: "disabled",
    });
});

test("store QRIS is uploaded in settings and confirmed at the till with Sudah dibayar", async ({
    page,
}, testInfo) => {
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await signIn(page);
    await page.goto("/settings#qris-toko");
    const section = page.getByTestId("store-qris-settings");
    await section
        .locator('input[type="file"][name="qris_image"]')
        .setInputFiles(
            new URL("./fixtures/store-qris-sample.png", import.meta.url)
                .pathname,
        );
    await section
        .getByRole("button", { name: "Simpan QRIS", exact: true })
        .click();
    await expect(page.getByTestId("store-qris-preview")).toBeVisible();

    await ensureShift(page);
    const dialog = page.getByRole("dialog");
    await page
        .getByRole("searchbox", {
            name: "Cari produk, layanan, atau barcode",
            exact: true,
        })
        .fill("Browser fixture 1");
    await page
        .getByRole("button", { name: /^BR Browser fixture 1 Rp/ })
        .click();
    await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
    await choosePayment(dialog, "QRIS toko (manual)");
    const qris = dialog.getByRole("img", {
        name: "QRIS toko untuk dipindai pelanggan",
    });
    await expect(qris).toBeVisible();
    await expect
        .poll(() => qris.evaluate((img) => img.naturalWidth))
        .toBeGreaterThan(0);
    await page.screenshot({
        path: testInfo.outputPath("store-qris-pay-390.png"),
        fullPage: true,
        animations: "disabled",
    });
    await dialog
        .getByRole("button", { name: "Sudah dibayar", exact: true })
        .click();
    await expect(
        dialog.getByRole("heading", {
            name: "Transaksi berhasil.",
            exact: true,
        }),
    ).toBeVisible();
    expect(errors).toEqual([]);
});

test("one invoice can be paid with cash and store QRIS together", async ({
    page,
}) => {
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await signIn(page);
    await page.goto("/products/create");
    await page.locator("#product-name").fill("Kopi bayar gabungan QA");
    await page.locator("#sell-price").fill("10000");
    await page.getByLabel("Gunakan stok", { exact: true }).uncheck();
    await page
        .getByRole("button", { name: "Simpan katalog", exact: true })
        .click();
    await expect(page).toHaveURL(/\/products$/);
    await ensureShift(page);
    const dialog = page.getByRole("dialog");
    await page
        .getByRole("searchbox", {
            name: "Cari produk, layanan, atau barcode",
            exact: true,
        })
        .fill("Kopi bayar gabungan QA");
    await page
        .getByRole("button", { name: /^KO Kopi bayar gabungan QA/ })
        .click();
    await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
    await choosePayment(dialog, "Beberapa metode");
    const split = dialog.getByTestId("split-payment");
    await split.getByLabel("Nominal bagian 1").fill("4000");
    await split.getByRole("button", { name: "Sisa" }).nth(1).click();
    await expect(split.getByLabel("Nominal bagian 2")).toHaveValue("Rp 6.000");
    await expect(dialog.getByTestId("store-qris-pay")).toContainText("6.000");
    const confirm = dialog.getByRole("button", {
        name: "Konfirmasi pembayaran",
        exact: true,
    });
    await expect(confirm).toBeDisabled();
    await dialog.getByTestId("split-confirm").check();
    await confirm.click();
    await expect(
        dialog.getByRole("heading", {
            name: "Transaksi berhasil.",
            exact: true,
        }),
    ).toBeVisible();
    const parts = dialog.getByTestId("receipt-payment-parts");
    await expect(parts).toContainText("Tunai");
    await expect(parts).toContainText("QRIS toko (manual)");
    expect(errors).toEqual([]);
});

test("tables are placed on a drawn floor plan and picked from it at the till", async ({
    page,
}, testInfo) => {
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await page.setViewportSize({ width: 1280, height: 900 });
    await signIn(page);
    await page.goto("/business");
    await page
        .locator('input[name="business_modules[]"][value="food"]')
        .check();
    await page
        .getByRole("button", { name: "Simpan pengaturan usaha", exact: true })
        .click();
    await page.goto("/tables");
    const bulk = page.getByTestId("table-bulk");
    await bulk.getByLabel("Jumlah", { exact: true }).fill("3");
    await bulk.getByRole("button", { name: "Tambah", exact: true }).click();
    await expect(page.getByTestId("floor-plan-table")).toHaveCount(3);

    await page.getByTestId("plan-edit").click();
    const first = page.getByRole("button", { name: /^Meja 01/ });
    const before = await first.boundingBox();
    await page.mouse.move(before.x + 10, before.y + 10);
    await page.mouse.down();
    await page.mouse.move(before.x + 260, before.y + 180, { steps: 8 });
    await page.mouse.up();
    const after = await first.boundingBox();
    expect(after.x - before.x).toBeGreaterThan(150);
    await page.getByTestId("plan-save").click();
    await expect(page.getByTestId("plan-edit")).toBeVisible();
    await page.screenshot({
        path: testInfo.outputPath("floor-plan-desktop.png"),
        animations: "disabled",
    });

    await page.reload();
    const saved = await page
        .getByRole("button", { name: /^Meja 01/ })
        .boundingBox();
    expect(Math.abs(saved.x - after.x)).toBeLessThan(4);

    await ensureShift(page);
    await page.getByRole("radio", { name: "Di tempat", exact: true }).click();
    await page.getByTestId("pos-table").click();
    const dialog = page.getByRole("dialog");
    await expect(dialog.getByTestId("floor-plan")).toBeVisible();
    await page.screenshot({
        path: testInfo.outputPath("floor-plan-pos.png"),
        animations: "disabled",
    });
    await dialog.getByRole("button", { name: /^Meja 02/ }).click();
    await expect(page.getByTestId("pos-table")).toContainText("Meja 02");
    expect(errors).toEqual([]);
});

test("a service booking is recorded then cancelled from the schedule", async ({
    page,
}) => {
    await signIn(page);
    await page.goto("/bookings");
    const form = page.getByTestId("booking-form");
    await form.getByLabel("Jam", { exact: true }).fill("10:00");
    await form.getByLabel("Nama pelanggan").fill("Pelanggan Booking QA");
    await form.getByRole("button", { name: "Simpan booking" }).click();

    const card = page
        .getByTestId("booking-list")
        .getByRole("listitem")
        .filter({ hasText: "Pelanggan Booking QA" });
    await expect(card).toContainText("Jasa Cuci Sepatu QA");
    await expect(card).toContainText("Terjadwal");

    await card.getByRole("button", { name: "Batal", exact: true }).click();
    await expect(
        page
            .getByTestId("booking-list")
            .getByRole("listitem")
            .filter({ hasText: "Pelanggan Booking QA" }),
    ).toContainText("Jadwalkan lagi");
});

test("a paid sale can be returned for a cash refund and restocked", async ({
    page,
}) => {
    await signIn(page);
    const stockCell = () =>
        page
            .getByRole("row")
            .filter({ hasText: "Beras Premium QA" })
            .getByRole("cell")
            .nth(1);
    const readStock = async () => {
        await page.goto("/inventory?search=Beras%20Premium%20QA");
        return Number(
            (await stockCell().innerText())
                .trim()
                .split(/\s+/)[0]
                .replace(/\./g, "")
                .replace(",", "."),
        );
    };
    const stockBefore = await readStock();

    await ensureShift(page);
    await page.getByRole("button", { name: /BE Beras Premium QA/ }).click();
    await page
        .getByRole("dialog")
        .getByRole("button", { name: /^Tambahkan/ })
        .click();
    await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
    const checkout = page.getByRole("dialog");
    await checkout
        .getByRole("button", { name: "Uang pas", exact: true })
        .click();
    await checkout.getByRole("button", { name: /^Konfirmasi / }).click();
    await expect(
        checkout.getByRole("heading", {
            name: "Transaksi berhasil.",
            exact: true,
        }),
    ).toBeVisible();
    const invoice = await receiptInvoice(checkout);
    expect(await readStock()).toBe(stockBefore - 1);

    await page.goto("/orders");
    await page
        .getByRole("row")
        .filter({ hasText: invoice })
        .getByRole("link")
        .first()
        .click();
    await page.getByText("Retur & Refund Tunai").click();
    await page.getByLabel("Jumlah Retur").fill("1");
    await page.getByLabel("Alasan Retur").fill("Kemasan rusak QA");
    await page.getByLabel("Kembalikan ke stok").check();
    await page.getByRole("button", { name: "Proses Retur" }).click();

    await expect(
        page.getByText("Retur dan pengembalian uang tunai tercatat."),
    ).toBeVisible();
    await expect(page.getByText("Riwayat Retur")).toBeVisible();
    expect(await readStock()).toBe(stockBefore);
});

async function bookFor(page, name, time) {
    await page.goto("/bookings");
    const form = page.getByTestId("booking-form");
    await form.getByLabel("Jam", { exact: true }).fill(time);
    await form.getByLabel("Nama pelanggan").fill(name);
    await form.getByRole("button", { name: "Simpan booking" }).click();
    return page
        .getByTestId("booking-list")
        .getByRole("listitem")
        .filter({ hasText: name });
}

test("a booking can be marked no-show and rescheduled", async ({ page }) => {
    await signIn(page);
    const card = await bookFor(page, "Pelanggan NoShow QA", "11:00");
    await card.getByRole("button", { name: "Tidak datang" }).click();
    await expect(card).toContainText("Tidak datang");
    await card.getByRole("button", { name: "Jadwalkan lagi" }).click();
    await expect(card).toContainText("Terjadwal");
});

test("a booking opens the till prefilled with the service", async ({
    page,
}) => {
    await signIn(page);
    const card = await bookFor(page, "Pelanggan Kasir QA", "12:00");
    await card.getByRole("link", { name: "Jadikan transaksi" }).click();
    await expect(page.getByTestId("pos-booking")).toContainText(
        "Pelanggan Kasir QA",
    );
});

test("an exchange refunds the return and pays the replacement sale", async ({
    page,
}) => {
    await signIn(page);
    const sell = async () => {
        await ensureShift(page);
        await page.getByRole("button", { name: /BE Beras Premium QA/ }).click();
        await page
            .getByRole("dialog")
            .getByRole("button", { name: /^Tambahkan/ })
            .click();
        await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
        return page.getByRole("dialog");
    };
    const first = await sell();
    await first.getByRole("button", { name: "Uang pas", exact: true }).click();
    await first.getByRole("button", { name: /^Konfirmasi / }).click();
    const invoice = await receiptInvoice(first);

    await page.goto("/orders");
    await page
        .getByRole("row")
        .filter({ hasText: invoice })
        .getByRole("link")
        .first()
        .click();
    await page.getByText("Retur & Refund Tunai").click();
    await page.getByLabel("Jumlah Retur").fill("1");
    await page.getByLabel("Alasan Retur").fill("Tukar QA");
    // Restock so the replacement item is back on the till.
    await page.getByLabel("Kembalikan ke stok").check();
    await page.getByTestId("return-exchange").check();
    await page.getByRole("button", { name: "Proses Retur" }).click();

    await expect(page.getByTestId("pos-exchange")).toContainText(
        "Tukar barang",
    );
    await page.getByRole("button", { name: /BE Beras Premium QA/ }).click();
    await page
        .getByRole("dialog")
        .getByRole("button", { name: /^Tambahkan/ })
        .click();
    await page.getByRole("button", { name: /^Lanjut pembayaran/ }).click();
    const second = page.getByRole("dialog");
    await expect(second.getByTestId("exchange-credit")).toBeVisible();
    await second.getByRole("button", { name: "Uang pas", exact: true }).click();
    await second.getByRole("button", { name: /^Konfirmasi / }).click();
    await expect(
        second.getByRole("heading", {
            name: "Transaksi berhasil.",
            exact: true,
        }),
    ).toBeVisible();
});
