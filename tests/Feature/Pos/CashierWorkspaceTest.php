<?php

namespace Tests\Feature\Pos;

use App\Models\Order;
use DOMDocument;
use DOMXPath;

class CashierWorkspaceTest extends PosTestCase
{
    public function test_cashier_navigation_stays_the_same_across_pos_kitchen_and_services(): void
    {
        $cashier = $this->shop('kasir');
        $cashier->tenant->update(['business_type' => 'cafe', 'business_modules' => ['goods', 'food', 'services']]);
        $this->actingAs($cashier);

        $expectedLabels = ['Jual', 'Riwayat', 'Shift', 'Dapur', 'Meja', 'Pengerjaan jasa', 'Booking'];
        foreach (['/pos' => 'Jual', '/kitchen' => 'Dapur', '/tables' => 'Meja', '/services' => 'Pengerjaan jasa', '/bookings' => 'Booking'] as $url => $activeLabel) {
            $response = $this->get($url)->assertOk();
            $dom = new DOMDocument;
            @$dom->loadHTML($response->getContent());
            $xpath = new DOMXPath($dom);
            $navigation = $xpath->query('//nav[@aria-label="Navigasi kasir"]');

            $this->assertSame(1, $navigation->length, $url);
            $nav = $navigation->item(0);
            $cashierGroup = $xpath->query('.//*[@role="group" and @aria-label="Penjualan dan shift"]', $nav);
            $operationsGroup = $xpath->query('.//*[@role="group" and @aria-label="Pesanan berjalan"]', $nav);
            $this->assertSame(1, $cashierGroup->length, $url);
            $this->assertSame(1, $operationsGroup->length, $url);
            $this->assertSame(['Jual', 'Riwayat', 'Shift'], array_map(static fn ($item) => trim($item->textContent), iterator_to_array($xpath->query('.//a | .//span[@aria-disabled="true"]', $cashierGroup->item(0)))), $url);
            $this->assertSame(['Dapur', 'Meja', 'Pengerjaan jasa', 'Booking'], array_map(static fn ($item) => trim($item->textContent), iterator_to_array($xpath->query('.//a | .//span[@aria-disabled="true"]', $operationsGroup->item(0)))), $url);
            $labels = [];
            foreach ($xpath->query('.//a | .//span[@aria-disabled="true"]', $nav) as $item) {
                $labels[] = trim($item->textContent);
            }
            $this->assertSame($expectedLabels, $labels, $url);
            $active = $xpath->query('.//*[@aria-current="page"]', $nav);
            $this->assertSame(1, $active->length, $url);
            $this->assertSame($activeLabel, trim($active->item(0)->textContent), $url);
            $this->assertStringContainsString('/pos?panel=history', $nav->textContent.$response->getContent());
            $this->assertStringContainsString('/pos?panel=shift', $response->getContent());
        }
    }

    public function test_cashier_navigation_leaves_out_modules_the_business_does_not_use(): void
    {
        $cashier = $this->shop('kasir');
        $cashier->tenant->update(['business_modules' => ['goods']]);
        $this->actingAs($cashier);

        $expectedLabels = ['Jual', 'Riwayat', 'Shift'];
        foreach (['/pos', '/kitchen', '/services'] as $url) {
            $response = $this->get($url)->assertOk();
            $dom = new DOMDocument;
            @$dom->loadHTML($response->getContent());
            $xpath = new DOMXPath($dom);
            $navigation = $xpath->query('//nav[@aria-label="Navigasi kasir"]');

            $this->assertSame(1, $navigation->length, $url);
            $nav = $navigation->item(0);
            $labels = [];
            foreach ($xpath->query('.//a | .//span[@aria-disabled="true"]', $nav) as $item) {
                $labels[] = trim($item->textContent);
            }
            $this->assertSame($expectedLabels, $labels, $url);
            $this->assertSame(0, $xpath->query('.//span[@aria-disabled="true"]', $nav)->length, $url);
            $this->assertSame(0, $xpath->query('.//a[contains(@href, "/kitchen") or contains(@href, "/services")]', $nav)->length, $url);
        }
    }

    public function test_cashier_operational_pages_never_render_backoffice_navigation(): void
    {
        $cashier = $this->shop('kasir');
        $cashier->tenant->update(['business_type' => 'service', 'business_modules' => ['services']]);
        $service = $this->product($cashier, ['type' => 'service', 'manage_stock' => false, 'stock' => 0]);
        $this->shift($cashier);

        $this->actingAs($cashier)->postJson('/pos', $this->checkout($service))->assertOk();
        $order = Order::firstOrFail();

        $this->get('/services')
            ->assertOk()
            ->assertSee('Pengerjaan Jasa')
            ->assertSee('Navigasi kasir')
            ->assertSee('Jual')
            ->assertSee('Pengerjaan jasa')
            ->assertSee('Riwayat')
            ->assertSee('Shift')
            ->assertSee('/pos?panel=history')
            ->assertSee('/pos?panel=shift')
            ->assertSee($order->invoice_number)
            ->assertDontSee('SaaS Management')
            ->assertDontSee('Produk & Stok')
            ->assertDontSee('Laporan Penjualan');

        $this->get('/help')
            ->assertOk()
            ->assertSee('Mode Kasir')
            ->assertDontSee('SaaS Management');
    }

    public function test_cashier_is_blocked_from_business_billing_and_legacy_management_pages(): void
    {
        $cashier = $this->shop('kasir');
        $this->actingAs($cashier);

        foreach (['/dashboard', '/getting-started', '/billing', '/tenants', '/setup-business', '/products', '/inventory', '/reports', '/settings', '/employees', '/cash'] as $url) {
            $this->get($url)->assertRedirect('/pos');
        }

        $this->get('/shifts')->assertRedirect('/pos');
        $this->getJson('/service-orders')->assertForbidden();
        $this->deleteJson('/profile', ['password' => 'password'])->assertForbidden();
    }

    public function test_cashier_shift_shortcut_opens_the_shift_control_in_pos(): void
    {
        $cashier = $this->shop('kasir');

        $this->actingAs($cashier)->get('/pos?panel=shift')
            ->assertOk()
            ->assertSee("shift ? prepareClose() : modal = 'openShift'", false);
    }

    public function test_cashier_can_still_advance_service_workflow_without_payment_side_effects(): void
    {
        $cashier = $this->shop('kasir');
        $cashier->tenant->update(['business_type' => 'service', 'business_modules' => ['services']]);
        $service = $this->product($cashier, ['type' => 'service', 'manage_stock' => false, 'stock' => 0]);
        $this->shift($cashier);
        $this->actingAs($cashier)->postJson('/pos', $this->checkout($service))->assertOk();
        $order = Order::firstOrFail();

        $this->patch('/services/'.$order->id, ['status' => 'working'])->assertRedirect();
        $this->patch('/services/'.$order->id, ['status' => 'ready'])->assertRedirect();
        $this->patch('/services/'.$order->id, ['status' => 'completed'])->assertRedirect();

        $order->refresh();
        $this->assertSame('completed', $order->service_status);
        $this->assertSame('paid', $order->payment_status);
    }
}
