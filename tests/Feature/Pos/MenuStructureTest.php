<?php

namespace Tests\Feature\Pos;

use App\Models\Order;
use App\Services\MidtransGateway;
use App\Support\BusinessProfile;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Gate;

class MenuStructureTest extends PosTestCase
{
    private function nav(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML($html);

        return new DOMXPath($dom);
    }

    private function sectionText(DOMXPath $xpath, string $label): string
    {
        $node = $xpath->query('//nav[@aria-label="Navigasi usaha"]//section[@aria-label="'.$label.'"]')->item(0);

        return $node?->textContent ?? '';
    }

    public function test_owner_sees_shift_under_money_and_downloads_on_the_report_page(): void
    {
        $xpath = $this->nav($this->actingAs($this->shop())->get('/dashboard')->assertOk()->getContent());

        $money = $this->sectionText($xpath, 'Uang');
        $this->assertStringContainsString('Shift kasir', $money);
        $this->assertStringContainsString('Kas & pengeluaran', $money);
        $this->assertStringContainsString('Saldo & tarik dana', $money);
        $this->assertStringNotContainsString('Shift kasir', $this->sectionText($xpath, 'Jualan'));
        // Payment checks are an alert, not a standing menu item.
        $this->assertStringNotContainsString('Cek pembayaran QRIS', $this->sectionText($xpath, 'Jualan'));

        $customers = $this->sectionText($xpath, 'Pelanggan & promo');
        $this->assertStringContainsString('Pelanggan & bon', $customers);
        $this->assertStringContainsString('Promo', $customers);

        $reports = $this->sectionText($xpath, 'Laporan');
        $this->assertStringContainsString('Laporan penjualan', $reports);
        $this->assertStringNotContainsString('File unduhan', $reports);
        // The report group is a flat list, not one collapsible "Laporan" inside a "Laporan" heading.
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Navigasi usaha"]//section[@aria-label="Laporan"]//button')->length);

        $this->get('/reports')->assertOk()->assertSee('File unduhan')->assertSee('Ekspor Excel');
        $exports = $this->nav($this->get('/reports/exports')->assertOk()->getContent());
        $this->assertSame(1, $exports->query('//nav[@aria-label="Navigasi usaha"]//a[contains(@href, "/reports")][@aria-current="page"]')->length);
    }

    public function test_manager_sees_only_shift_in_money_group(): void
    {
        $xpath = $this->nav($this->actingAs($this->shop('manager'))->get('/dashboard')->assertOk()->getContent());

        $money = $this->sectionText($xpath, 'Uang');
        $this->assertStringContainsString('Shift kasir', $money);
        $this->assertStringNotContainsString('Kas & pengeluaran', $money);
        $this->assertStringNotContainsString('Saldo & tarik dana', $money);
        $this->assertStringNotContainsString('Cek pembayaran QRIS', $this->sectionText($xpath, 'Jualan'));
    }

    public function test_cashier_navigation_has_no_money_group(): void
    {
        $html = $this->actingAs($this->shop('kasir'))->get('/pos')->assertOk()->getContent();

        $this->assertStringNotContainsString('Kas & pengeluaran', $html);
        $this->assertStringNotContainsString('Saldo & tarik dana', $html);
        $this->assertStringNotContainsString('Cek pembayaran QRIS', $html);
    }

    public function test_pending_qris_payments_show_as_badge_and_dashboard_alert(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);
        $user = $this->shop();
        $product = $this->product($user, ['manage_stock' => true]);
        $this->shift($user);
        $this->mock(MidtransGateway::class, fn ($mock) => $mock->shouldReceive('charge')->andReturn('https://example.test/qr'));
        $this->actingAs($user)->postJson('/pos', $this->checkout($product, ['payment_method' => 'midtrans']))->assertOk();
        $this->assertSame(1, Order::needsPaymentReview()->count());

        $response = $this->get('/dashboard')->assertOk();
        $xpath = $this->nav($response->getContent());
        $this->assertSame(0, $xpath->query('//nav[@aria-label="Navigasi usaha"]//a[contains(@href, "/payments/review")]')->length);
        $badge = $xpath->query('//nav[@aria-label="Navigasi usaha"]//a[contains(@href, "/orders")]//*[@data-testid="sidebar-badge"]');
        $this->assertSame(1, $badge->length);
        $this->assertStringContainsString('1', $badge->item(0)->textContent);
        $response->assertSee('1 pembayaran QRIS belum masuk', false);
        $this->get('/orders')->assertOk()->assertSee('data-testid="payment-review-alert"', false)->assertSee('1 pembayaran QRIS belum masuk', false);

        $review = $this->nav($this->get('/payments/review')->assertOk()->getContent());
        $this->assertSame(1, $review->query('//nav[@aria-label="Navigasi usaha"]//a[contains(@href, "/orders")][@aria-current="page"]')->length);
    }

    public function test_no_badge_when_nothing_needs_review(): void
    {
        $this->actingAs($this->shop())->get('/dashboard')->assertOk()
            ->assertDontSee('data-testid="sidebar-badge"', false)
            ->assertDontSee('pembayaran QRIS belum masuk');
        $this->get('/orders')->assertOk()->assertDontSee('data-testid="payment-review-alert"', false);
    }

    public function test_new_business_sees_first_step_add_product_then_open_cashier(): void
    {
        $user = $this->shop();
        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('Tambah produk, lalu buka kasir.')
            ->assertSee(route('products.create'), false);
        $this->get('/getting-started')->assertOk()->assertSee('Tambah produk, lalu buka kasir.');

        $this->product($user);
        $this->get('/dashboard')->assertOk()->assertSee('Produk sudah ada di kasir.');
    }

    public function test_grocery_and_retail_get_different_default_modules(): void
    {
        $this->assertSame(['goods'], BusinessProfile::defaults('retail'));
        $this->assertSame(['goods', 'wholesale'], BusinessProfile::defaults('grocery'));
        $this->assertNotEquals(BusinessProfile::defaults('retail'), BusinessProfile::defaults('grocery'));
    }

    public function test_grocery_shows_units_and_wholesale_up_front_on_new_product(): void
    {
        $user = $this->shop();
        $user->tenant->update(['business_type' => 'grocery', 'business_modules' => ['goods', 'wholesale']]);
        $grocery = $this->actingAs($user->fresh())->get('/products/create')->assertOk()->getContent();
        $this->assertStringContainsString('Pengaturan lanjutan · modal, kode, foto</summary>', $grocery);
        $this->assertSame(1, substr_count($grocery, 'Satuan, kemasan & harga grosir'));

        $user->tenant->update(['business_type' => 'retail', 'business_modules' => ['goods']]);
        $retail = $this->actingAs($user->fresh())->get('/products/create')->assertOk()->getContent();
        $this->assertStringContainsString('Pengaturan lanjutan · modal, kode, foto &amp; satuan</summary>', $retail);
        $this->assertSame(1, substr_count($retail, 'Satuan, kemasan & harga grosir'));
    }

    public function test_has_module_is_the_single_check_and_validation_uses_the_module_list(): void
    {
        $user = $this->shop();
        $user->tenant->update(['business_modules' => ['goods', 'wholesale']]);
        $tenant = $user->fresh()->tenant;
        $this->assertTrue($tenant->hasModule('wholesale'));
        $this->assertTrue($tenant->hasModule('food', 'goods'));
        $this->assertFalse($tenant->hasModule('food', 'services'));
        $this->assertTrue($tenant->hasBusinessModule('goods'));

        $this->actingAs($user->fresh());
        $this->assertTrue(Gate::allows('use-module', 'wholesale'));
        $this->assertFalse(Gate::allows('use-module', 'food'));

        $this->put('/business', ['business_type' => 'grocery', 'business_modules' => ['goods', 'wholesale']])->assertSessionHasNoErrors();
        $this->assertSame(['goods', 'wholesale'], $tenant->fresh()->business_modules);
        $this->put('/business', ['business_type' => 'grocery', 'business_modules' => ['wholesale']])->assertSessionHasErrors('business_modules');
        $this->put('/business', ['business_type' => 'grocery', 'business_modules' => ['goods', 'bogus']])->assertSessionHasErrors('business_modules.1');
    }
}
