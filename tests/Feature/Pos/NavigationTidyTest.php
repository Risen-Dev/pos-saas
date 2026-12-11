<?php

namespace Tests\Feature\Pos;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use DOMDocument;
use DOMXPath;

class NavigationTidyTest extends PosTestCase
{
    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML($html);

        return new DOMXPath($dom);
    }

    private function cashierOf(User $owner): User
    {
        return User::factory()->create(['tenant_id' => $owner->tenant_id, 'role' => 'kasir', 'status' => 'active']);
    }

    public function test_cashier_header_leaves_out_modules_the_business_does_not_use(): void
    {
        $owner = $this->shop();
        $owner->tenant->update(['business_modules' => ['goods']]);

        $header = $this->xpath($this->actingAs($owner->fresh())->get('/pos')->assertOk()->getContent())
            ->query('//nav[@aria-label="Navigasi kasir"]')->item(0)->textContent;
        foreach (['Jual', 'Riwayat', 'Shift'] as $label) {
            $this->assertStringContainsString($label, $header);
        }
        foreach (['Dapur', 'Meja', 'Pengerjaan jasa', 'Booking', 'Jasa'] as $label) {
            $this->assertStringNotContainsString($label, $header);
        }
        $this->get('/pos')->assertDontSee('Modul belum tersedia untuk usaha ini');
    }

    public function test_cashier_header_and_cashier_sidebar_use_the_same_names(): void
    {
        $owner = $this->shop();
        $owner->tenant->update(['business_modules' => ['goods', 'services', 'food']]);
        $cashier = $this->cashierOf($owner);
        $expected = ['Jual', 'Riwayat', 'Shift', 'Dapur', 'Meja', 'Pengerjaan jasa', 'Booking'];

        // Kitchen, tables, services and bookings all render inside the cashier header shell.
        foreach (['/kitchen', '/tables', '/services', '/bookings'] as $url) {
            $xpath = $this->xpath($this->actingAs($cashier)->get($url)->assertOk()->getContent());
            $links = [];
            foreach ($xpath->query('//header[@id="cashier-workspace-header"]//nav[@aria-label="Navigasi kasir"]//a') as $link) {
                $links[] = trim($link->textContent);
            }
            $this->assertSame($expected, $links, $url);
            $this->assertSame(1, $xpath->query('//nav[@aria-label="Navigasi kasir"]//a[@aria-current="page"]')->length, $url);
        }

        // Other cashier pages keep the cashier sidebar, with the same list in the same order.
        $xpath = $this->xpath($this->actingAs($cashier)->get('/help')->assertOk()->getContent());
        $links = [];
        foreach ($xpath->query('//aside[@id="cashier-navigation"]//nav//a') as $link) {
            $links[] = trim($link->textContent);
        }
        $this->assertSame($expected, $links);
    }

    public function test_settings_are_admin_only_in_both_route_and_sidebar(): void
    {
        $manager = $this->shop('manager');
        $html = $this->actingAs($manager)->get('/dashboard')->assertOk()->getContent();
        $this->assertSame(0, $this->xpath($html)->query('//nav[@aria-label="Navigasi usaha"]//a[contains(@href, "/workspace/settings")]')->length);
        $this->get('/workspace/settings')->assertRedirect('/pos');

        $owner = $this->shop();
        $html = $this->actingAs($owner)->get('/dashboard')->assertOk()->getContent();
        $this->assertSame(1, $this->xpath($html)->query('//nav[@aria-label="Navigasi usaha"]//a[contains(@href, "/workspace/settings")]')->length);
        $this->get('/workspace/settings')->assertOk();
    }

    public function test_daily_work_sits_in_the_selling_group_and_collapsed_rail_has_dividers_without_arrows(): void
    {
        $owner = $this->shop();
        $owner->tenant->update(['business_modules' => ['goods', 'services', 'food']]);
        $xpath = $this->xpath($this->actingAs($owner->fresh())->get('/dashboard')->assertOk()->getContent());

        $selling = $xpath->query('//nav[@aria-label="Navigasi usaha"]//section[@aria-label="Jualan"]')->item(0)->textContent;
        foreach (['Riwayat transaksi', 'Dapur', 'Meja', 'Pengerjaan jasa', 'Booking'] as $label) {
            $this->assertStringContainsString($label, $selling);
        }
        $sections = [];
        foreach ($xpath->query('//nav[@aria-label="Navigasi usaha"]/section') as $section) {
            $sections[] = $section->getAttribute('aria-label');
        }
        $this->assertSame(['Jualan', 'Pelanggan & promo', 'Katalog & stok', 'Uang', 'Laporan', 'Pengaturan'], $sections);

        // The lone settings link has no heading of its own, only a divider.
        $settings = $xpath->query('//nav[@aria-label="Navigasi usaha"]/section[@aria-label="Pengaturan"]')->item(0);
        $this->assertSame(0, $xpath->query('.//h2', $settings)->length);
        $this->assertStringContainsString('border-t', $settings->getAttribute('class'));
        $this->assertStringContainsString('lg:border-t', $xpath->query('//nav[@aria-label="Navigasi usaha"]/section[@aria-label="Jualan"]')->item(0)->getAttribute(':class'));

        foreach ($xpath->query('//nav[@aria-label="Navigasi usaha"]//button[@aria-controls]') as $toggle) {
            $chevron = $xpath->query('.//*[local-name()="svg"][last()]', $toggle)->item(0);
            $this->assertStringContainsString("sidebarCollapsed ? ' lg:hidden'", $chevron->getAttribute(':class'));
        }
    }

    public function test_service_only_business_gets_catalog_pages_without_a_lone_submenu(): void
    {
        $owner = $this->shop();
        $owner->tenant->update(['business_type' => 'service', 'business_modules' => ['services']]);
        $xpath = $this->xpath($this->actingAs($owner->fresh())->get('/dashboard')->assertOk()->getContent());

        $catalog = $xpath->query('//nav[@aria-label="Navigasi usaha"]//section[@aria-label="Katalog"]')->item(0);
        $this->assertNotNull($catalog);
        $this->assertSame(0, $xpath->query('.//button', $catalog)->length);
        $this->assertSame(1, $xpath->query('.//a[contains(@href, "/products")]', $catalog)->length);
    }

    public function test_phone_bottom_bar_matches_role_and_main_module(): void
    {
        $owner = $this->shop();
        $bar = $this->xpath($this->actingAs($owner)->get('/dashboard')->assertOk()->getContent())->query('//nav[@aria-label="Menu cepat"]')->item(0);
        $this->assertStringContainsString('lg:hidden', $bar->getAttribute('class'));
        $this->assertSame(['Ringkasan', 'Kasir', 'Riwayat', 'Stok', 'Menu'], array_values(array_filter(array_map('trim', explode("\n", $bar->textContent)))));

        $owner->tenant->update(['business_type' => 'service', 'business_modules' => ['services']]);
        $bar = $this->xpath($this->actingAs($owner->fresh())->get('/dashboard')->assertOk()->getContent())->query('//nav[@aria-label="Menu cepat"]')->item(0);
        $this->assertSame(['Ringkasan', 'Kasir', 'Riwayat', 'Jasa', 'Menu'], array_values(array_filter(array_map('trim', explode("\n", $bar->textContent)))));

        $cashier = $this->cashierOf($owner);
        $bar = $this->xpath($this->actingAs($cashier)->get('/help')->assertOk()->getContent())->query('//nav[@aria-label="Menu cepat"]')->item(0);
        $this->assertSame(['Jual', 'Riwayat', 'Shift'], array_values(array_filter(array_map('trim', explode("\n", $bar->textContent)))));
    }

    public function test_reorder_opens_a_purchase_draft_per_last_supplier_with_low_stock_items(): void
    {
        $owner = $this->shop();
        $this->actingAs($owner);
        $supplier = Supplier::create(['tenant_id' => $owner->tenant_id, 'name' => 'Agen Beras', 'is_active' => true]);
        $rice = $this->product($owner, ['product_name' => 'Beras', 'manage_stock' => true, 'stock' => 2, 'min_stock' => 5, 'cost_price' => 9000]);
        $soap = $this->product($owner, ['product_name' => 'Sabun', 'manage_stock' => true, 'stock' => 0, 'min_stock' => 3, 'cost_price' => 4000]);
        $plenty = $this->product($owner, ['product_name' => 'Gula', 'manage_stock' => true, 'stock' => 50, 'min_stock' => 5]);
        $rice->stockMovements()->create(['tenant_id' => $owner->tenant_id, 'user_id' => $owner->id, 'supplier_id' => $supplier->id, 'purchase_price' => 9500, 'type' => 'stock_in', 'quantity' => 1, 'before_stock' => 1, 'after_stock' => 2]);

        $inventory = $this->get('/inventory')->assertOk();
        $inventory->assertSee('data-testid="reorder-panel"', false)->assertSee('2 barang stok menipis')
            ->assertSee(route('purchases.create', ['reorder' => $supplier->id]), false)
            ->assertSee(route('purchases.create', ['reorder' => 'none']), false);
        $this->get('/inventory/expiry')->assertOk()->assertSee('data-testid="reorder-panel"', false);

        $draft = $this->get('/purchases/create?reorder='.$supplier->id)->assertOk();
        $draft->assertSee('Draf pesan ulang: 1 barang stok menipis dari Agen Beras.')
            ->assertSee('<option value="'.$supplier->id.'" selected', false)
            ->assertSee('\u0022product_id\u0022:\u0022'.$rice->id.'\u0022,\u0022quantity\u0022:8,\u0022unit_cost\u0022:9500', false)
            ->assertDontSee('\u0022product_id\u0022:\u0022'.$soap->id.'\u0022', false)
            ->assertDontSee('\u0022product_id\u0022:\u0022'.$plenty->id.'\u0022', false);
        $this->assertSame(0, PurchaseOrder::count(), 'Opening a draft saves nothing.');

        $this->get('/purchases/create?reorder=none')->assertOk()
            ->assertSee('\u0022product_id\u0022:\u0022'.$soap->id.'\u0022,\u0022quantity\u0022:6,\u0022unit_cost\u0022:4000', false);
        $this->get('/purchases/create?reorder=abc')->assertSessionHasErrors('reorder');

        // Once an order is open for an item, it is not suggested again.
        $this->post('/purchases', ['supplier_id' => $supplier->id, 'items' => [['product_id' => $rice->id, 'quantity' => 8, 'unit_cost' => 9500]]])->assertRedirect();
        $this->get('/inventory')->assertOk()->assertSee('1 barang stok menipis')
            ->assertDontSee(route('purchases.create', ['reorder' => $supplier->id]), false);
    }
}
