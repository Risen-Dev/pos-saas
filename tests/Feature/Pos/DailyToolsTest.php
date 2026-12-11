<?php

namespace Tests\Feature\Pos;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\URL;

class DailyToolsTest extends PosTestCase
{
    private function setting(int $tenantId, string $key, string $value): void
    {
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $tenantId, 'key' => $key], ['value' => $value]);
    }

    public function test_food_business_charges_service_before_tax_and_shows_it_on_receipts(): void
    {
        $user = $this->shop();
        $user->tenant->update(['business_type' => 'food', 'business_modules' => ['goods', 'food']]);
        $this->setting($user->tenant_id, 'service_charge_active', '1');
        $this->setting($user->tenant_id, 'service_charge_percentage', '5');
        $this->setting($user->tenant_id, 'tax_active', '1');
        $this->setting($user->tenant_id, 'tax_percentage', '10');
        $product = $this->product($user, ['sell_price' => 50000]);
        $this->shift($user);

        $response = $this->actingAs($user->fresh())->postJson('/pos', $this->checkout($product, [
            'items' => [['id' => $product->id, 'quantity' => 2]], 'grand_total' => 115500, 'paid_amount' => 115500,
        ]))->assertOk();

        $order = Order::firstOrFail();
        $this->assertEquals(5000, $order->service_charge);
        $this->assertEquals(10500, $order->tax);
        $this->assertEquals(115500, $order->grand_total);
        $this->assertStringContainsString('Service charge: Rp 5.000', $response->json('receipt_text'));
        $this->get('/orders/'.$order->id.'/print')->assertOk()->assertSee('Service charge');
    }

    public function test_service_charge_is_ignored_for_businesses_without_the_food_module(): void
    {
        $user = $this->shop();
        $this->setting($user->tenant_id, 'service_charge_active', '1');
        $this->setting($user->tenant_id, 'service_charge_percentage', '5');
        $product = $this->product($user);
        $this->shift($user);

        $this->actingAs($user)->postJson('/pos', $this->checkout($product))->assertOk();
        $this->assertEquals(0, Order::firstOrFail()->service_charge);
        $this->get('/settings')->assertOk()->assertDontSee('data-testid="service-charge-settings"', false);
    }

    public function test_settings_save_service_charge_only_for_food_businesses(): void
    {
        $user = $this->shop();
        $user->tenant->update(['business_modules' => ['goods', 'food']]);
        $this->actingAs($user->fresh())->get('/settings')->assertOk()->assertSee('data-testid="service-charge-settings"', false);
        $this->post('/settings', ['tax_percentage' => 10, 'service_charge_active' => '1', 'service_charge_percentage' => 7.5])->assertSessionHasNoErrors();
        $this->assertSame('1', Setting::where('key', 'service_charge_active')->value('value'));
        $this->assertSame('7.5', Setting::where('key', 'service_charge_percentage')->value('value'));
        $this->post('/settings', ['tax_percentage' => 10, 'service_charge_percentage' => 45])->assertSessionHasErrors('service_charge_percentage');
    }

    public function test_receipt_has_whatsapp_text_and_a_signed_public_link(): void
    {
        $user = $this->shop();
        $customer = Customer::create(['tenant_id' => $user->tenant_id, 'name' => 'Bu Rina', 'phone' => '0812-3456-7890']);
        $product = $this->product($user);
        $this->shift($user);

        $response = $this->actingAs($user)->postJson('/pos', $this->checkout($product, ['customer_id' => $customer->id]))->assertOk();
        $this->assertSame('6281234567890', $response->json('customer_phone'));
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $response->json('receipt_whatsapp_url'));
        $text = $response->json('receipt_text');
        $this->assertStringContainsString('1 x Kopi = Rp 10.000', $text);
        $this->assertStringContainsString('*Total: Rp 10.000*', $text);

        $url = $response->json('receipt_url');
        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Toko')->assertSee('Kopi')->assertDontSee('CETAK')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(URL::route('receipts.public', ['order' => Order::firstOrFail()->id]))->assertForbidden();
        $this->get($url.'x')->assertForbidden();
    }

    public function test_bon_due_date_is_saved_and_reminders_list_overdue_first_with_whatsapp_links(): void
    {
        $user = $this->shop();
        $late = Customer::create(['tenant_id' => $user->tenant_id, 'name' => 'Pak Budi', 'phone' => '081111111111']);
        $later = Customer::create(['tenant_id' => $user->tenant_id, 'name' => 'Bu Sari', 'phone' => '']);
        $product = $this->product($user, ['sell_price' => 20000]);
        $this->shift($user);
        $this->actingAs($user);
        $credit = fn (Customer $customer, ?string $due) => $this->postJson('/pos', $this->checkout($product, [
            'customer_id' => $customer->id, 'payment_status' => 'unpaid', 'paid_amount' => 0, 'grand_total' => 20000, 'debt_due_date' => $due,
        ]))->assertOk();

        $credit($later, now()->addDays(5)->toDateString());
        $credit($late, now()->subDays(3)->toDateString());
        $this->assertSame(now()->addDays(5)->toDateString(), Order::where('customer_id', $later->id)->first()->debt_due_date->toDateString());

        $html = $this->get('/customers/debts')->assertOk()
            ->assertSee('Lewat 3 hari')
            ->assertSee('Belum ada nomor WhatsApp')
            ->assertSee('https://wa.me/6281111111111?text=', false)
            ->getContent();
        $this->assertLessThan(strpos($html, 'Bu Sari'), strpos($html, 'Pak Budi'), 'Overdue customers come first.');
        $this->assertStringContainsString(rawurlencode('sisa bon Anda Rp 20.000'), $html);

        $this->get('/customers')->assertOk()->assertSee(route('customers.debts'), false);
    }

    public function test_paid_orders_never_store_a_due_date(): void
    {
        $user = $this->shop();
        $product = $this->product($user);
        $this->shift($user);
        $this->actingAs($user)->postJson('/pos', $this->checkout($product, ['debt_due_date' => now()->addDay()->toDateString()]))->assertOk();
        $this->assertNull(Order::firstOrFail()->debt_due_date);
    }
}
