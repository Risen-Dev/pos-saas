<?php

namespace Tests\Feature\Pos;

use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

class ServicePackagesTest extends PosTestCase
{
    private function setup5(): array
    {
        $user = $this->shop();
        $user->tenant->update(['business_type' => 'service', 'business_modules' => ['services']]);
        $user = $user->fresh();
        $service = $this->product($user, ['product_name' => 'Creambath', 'type' => 'service', 'sell_price' => 60000, 'stock' => 0]);
        $package = $this->product($user, ['product_name' => 'Paket 5x Creambath', 'type' => 'package', 'sell_price' => 250000, 'stock' => 0, 'package_service_id' => $service->id, 'package_sessions' => 5]);
        $customer = Customer::create(['tenant_id' => $user->tenant_id, 'name' => 'Bu Rina', 'phone' => '0812']);
        $this->shift($user);

        return [$user, $service, $package, $customer];
    }

    private function buy(Product $package, Customer $customer, array $overrides = []): void
    {
        $this->postJson('/pos', $this->checkout($package, array_replace([
            'items' => [['id' => $package->id, 'quantity' => 1]], 'customer_id' => $customer->id,
            'grand_total' => 250000, 'paid_amount' => 250000,
        ], $overrides)))->assertOk();
    }

    public function test_selling_a_package_gives_the_customer_sessions_that_are_used_at_zero_price(): void
    {
        [$user, $service, $package, $customer] = $this->setup5();
        $this->actingAs($user);
        $this->buy($package, $customer);
        $owned = CustomerPackage::firstOrFail();
        $this->assertSame([5, 5, 50000.0], [$owned->sessions_total, $owned->sessions_left, $owned->session_value]);
        $this->getJson('/pos/customers/'.$customer->id.'/packages')->assertOk()->assertJsonPath('packages.0.sessions_left', 5);

        $this->postJson('/pos', $this->checkout($service, [
            'items' => [['id' => $service->id, 'quantity' => 2, 'package_id' => $owned->id]], 'customer_id' => $customer->id,
            'grand_total' => 0, 'paid_amount' => 0,
        ]))->assertOk();
        $order = Order::with('items')->latest('id')->firstOrFail();
        $this->assertEquals(0, $order->grand_total);
        $this->assertSame('queued', $order->service_status);
        $this->assertStringContainsString('sesi paket', $order->items->first()->product_name);
        $this->assertSame(3, $owned->fresh()->sessions_left);
        $this->get('/customers/'.$customer->id)->assertOk()->assertSee('3 / 5 sesi');
    }

    public function test_sessions_cannot_be_overdrawn_or_used_by_another_customer(): void
    {
        [$user, $service, $package, $customer] = $this->setup5();
        $other = Customer::create(['tenant_id' => $user->tenant_id, 'name' => 'Pak Joko', 'phone' => '0813']);
        $this->actingAs($user);
        $this->buy($package, $customer);
        $owned = CustomerPackage::firstOrFail();

        $use = fn (int $qty, int $customerId) => $this->postJson('/pos', $this->checkout($service, [
            'items' => [['id' => $service->id, 'quantity' => $qty, 'package_id' => $owned->id]], 'customer_id' => $customerId,
            'grand_total' => 0, 'paid_amount' => 0,
        ]));
        $use(6, $customer->id)->assertUnprocessable();
        $use(1, $other->id)->assertUnprocessable();
        $this->assertSame(5, $owned->fresh()->sessions_left);
    }

    public function test_package_needs_a_customer_and_an_immediate_payment(): void
    {
        [$user, , $package, $customer] = $this->setup5();
        $this->actingAs($user);
        $this->postJson('/pos', $this->checkout($package, ['grand_total' => 250000, 'paid_amount' => 250000]))->assertUnprocessable()->assertJsonValidationErrors('customer_id');
        $this->postJson('/pos', $this->checkout($package, ['customer_id' => $customer->id, 'grand_total' => 250000, 'paid_amount' => 0, 'payment_status' => 'unpaid']))->assertUnprocessable();
        $this->assertSame(0, CustomerPackage::count());
    }

    public function test_returning_a_used_session_gives_it_back_and_unused_packages_can_be_refunded(): void
    {
        [$user, $service, $package, $customer] = $this->setup5();
        $this->actingAs($user);
        $this->buy($package, $customer);
        $owned = CustomerPackage::firstOrFail();
        $buyOrder = Order::latest('id')->firstOrFail();
        $this->postJson('/pos', $this->checkout($service, [
            'items' => [['id' => $service->id, 'quantity' => 1, 'package_id' => $owned->id]], 'customer_id' => $customer->id,
            'grand_total' => 0, 'paid_amount' => 0,
        ]))->assertOk();
        $useOrder = Order::latest('id')->firstOrFail();

        // Used package: refund blocked.
        $this->post('/orders/'.$buyOrder->id.'/returns', ['operation_key' => (string) Str::uuid(), 'item_id' => $buyOrder->items()->first()->id, 'quantity' => 1, 'reason' => 'batal'])
            ->assertSessionHasErrors('quantity');

        $this->post('/orders/'.$useOrder->id.'/returns', ['operation_key' => (string) Str::uuid(), 'item_id' => $useOrder->items()->first()->id, 'quantity' => 1, 'reason' => 'salah input'])
            ->assertSessionHasNoErrors();
        $this->assertSame(5, $owned->fresh()->sessions_left);

        $this->post('/orders/'.$buyOrder->id.'/returns', ['operation_key' => (string) Str::uuid(), 'item_id' => $buyOrder->items()->first()->id, 'quantity' => 1, 'reason' => 'batal'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['refunded', 0], [$owned->fresh()->status, $owned->fresh()->sessions_left]);
    }

    public function test_staff_commission_on_a_session_uses_the_session_value(): void
    {
        [$user, $service, $package, $customer] = $this->setup5();
        $dewi = User::factory()->create(['tenant_id' => $user->tenant_id, 'role' => 'kasir', 'commission_percent' => 10, 'status' => 'active']);
        $this->actingAs($user);
        $this->buy($package, $customer);
        $owned = CustomerPackage::firstOrFail();
        $this->postJson('/pos', $this->checkout($service, [
            'items' => [['id' => $service->id, 'quantity' => 1, 'package_id' => $owned->id]], 'customer_id' => $customer->id,
            'grand_total' => 0, 'paid_amount' => 0, 'assigned_user_id' => $dewi->id,
        ]))->assertOk();
        $this->assertEquals(5000, (float) Order::latest('id')->firstOrFail()->items()->first()->commission_amount);
    }

    public function test_package_type_needs_the_services_module(): void
    {
        $user = $this->shop();
        $service = $this->product($user, ['type' => 'service']);
        $this->actingAs($user)->post('/products', ['product_name' => 'Paket', 'sell_price' => 100000, 'type' => 'package', 'package_service_id' => $service->id, 'package_sessions' => 5])
            ->assertSessionHasErrors('type');
        $user->tenant->update(['business_modules' => ['goods', 'services']]);
        $this->actingAs($user->fresh())->post('/products', ['product_name' => 'Paket', 'sell_price' => 100000, 'type' => 'package', 'package_service_id' => $service->id, 'package_sessions' => 5, 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame(5, Product::where('type', 'package')->firstOrFail()->package_sessions);
    }
}
