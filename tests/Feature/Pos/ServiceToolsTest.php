<?php

namespace Tests\Feature\Pos;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

class ServiceToolsTest extends PosTestCase
{
    private function serviceShop(): User
    {
        $user = $this->shop();
        $user->tenant->update(['business_type' => 'service', 'business_modules' => ['services']]);

        return $user->fresh();
    }

    private function staff(User $owner, array $attributes = []): User
    {
        return User::factory()->create(array_merge(['tenant_id' => $owner->tenant_id, 'role' => 'kasir', 'name' => 'Dewi', 'status' => 'active'], $attributes));
    }

    private function service(User $user, array $attributes = []): Product
    {
        return $this->product($user, array_merge(['product_name' => 'Potong rambut', 'type' => 'service', 'sell_price' => 50000, 'stock' => 0, 'duration_minutes' => 45], $attributes));
    }

    public function test_staff_chosen_at_checkout_is_assigned_and_earns_commission(): void
    {
        $user = $this->serviceShop();
        $dewi = $this->staff($user, ['commission_percent' => 10]);
        $cut = $this->service($user);
        $color = $this->service($user, ['product_name' => 'Cat rambut', 'sell_price' => 100000, 'commission_percent' => 20]);
        $this->shift($user);

        $this->actingAs($user)->postJson('/pos', $this->checkout($cut, [
            'items' => [['id' => $cut->id, 'quantity' => 1], ['id' => $color->id, 'quantity' => 1]],
            'grand_total' => 150000, 'paid_amount' => 150000, 'assigned_user_id' => $dewi->id,
        ]))->assertOk();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame($dewi->id, $order->assigned_user_id);
        $this->assertSame('queued', $order->service_status);
        // Cut follows Dewi's 10%, colouring has its own 20%.
        $this->assertEquals([5000, 20000], $order->items->sortBy('id')->pluck('commission_amount')->map(fn ($v) => (float) $v)->values()->all());

        $this->get('/service-commissions')->assertOk()->assertSee('Dewi')->assertSee('Rp 25.000')->assertSee('Rp 150.000');
    }

    public function test_reassigning_staff_moves_the_commission(): void
    {
        $user = $this->serviceShop();
        $dewi = $this->staff($user, ['commission_percent' => 10]);
        $andi = $this->staff($user, ['name' => 'Andi', 'commission_percent' => 30]);
        $cut = $this->service($user);
        $this->shift($user);
        $this->actingAs($user)->postJson('/pos', $this->checkout($cut, ['grand_total' => 50000, 'paid_amount' => 50000, 'assigned_user_id' => $dewi->id]))->assertOk();
        $order = Order::firstOrFail();

        $this->patch('/services/'.$order->id, ['status' => 'queued', 'assigned_user_id' => $andi->id])->assertRedirect();

        $this->assertEquals(15000, (float) $order->items()->first()->commission_amount);
    }

    public function test_staff_from_another_business_is_rejected_and_goods_earn_no_commission(): void
    {
        $user = $this->serviceShop();
        $stranger = $this->staff($this->shop());
        $goods = $this->product($user);
        $this->shift($user);

        $this->actingAs($user)->postJson('/pos', $this->checkout($goods, ['assigned_user_id' => $stranger->id]))->assertUnprocessable();

        $dewi = $this->staff($user, ['commission_percent' => 50]);
        $this->postJson('/pos', $this->checkout($goods, ['assigned_user_id' => $dewi->id]))->assertOk();
        $order = Order::firstOrFail();
        $this->assertNull($order->assigned_user_id);
        $this->assertEquals(0, (float) $order->items()->first()->commission_amount);
    }

    public function test_booking_becomes_a_transaction_once(): void
    {
        $user = $this->serviceShop();
        $dewi = $this->staff($user);
        $cut = $this->service($user);
        $customer = Customer::create(['tenant_id' => $user->tenant_id, 'name' => 'Bu Rina', 'phone' => '0812']);
        $this->shift($user);

        $this->actingAs($user)->post('/bookings', [
            'date' => today()->toDateString(), 'time' => '10:00', 'customer_name' => 'Bu Rina', 'customer_phone' => '0812',
            'product_id' => $cut->id, 'staff_id' => $dewi->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->assertSame($customer->id, $booking->customer_id);
        $this->get('/bookings')->assertOk()->assertSee('Bu Rina')->assertSee('10:00')->assertSee('10:45')->assertSee('Jadikan transaksi');

        $pos = $this->get('/pos?booking='.$booking->id)->assertOk();
        $this->assertStringContainsString('"booking_id":'.$booking->id, $pos->getContent());

        $payload = $this->checkout($cut, ['grand_total' => 50000, 'paid_amount' => 50000, 'booking_id' => $booking->id, 'assigned_user_id' => $dewi->id, 'customer_id' => $customer->id]);
        $this->postJson('/pos', $payload)->assertOk();
        $order = Order::firstOrFail();
        $this->assertSame(['done', $order->id], [$booking->fresh()->status, $booking->fresh()->order_id]);

        $this->postJson('/pos', array_replace($payload, ['checkout_key' => (string) Str::uuid()]))->assertUnprocessable()->assertJsonValidationErrors('booking_id');
        $this->patch('/bookings/'.$booking->id, ['status' => 'cancelled'])->assertStatus(422);
    }

    public function test_bookings_flag_overlapping_times_for_the_same_staff(): void
    {
        $user = $this->serviceShop();
        $dewi = $this->staff($user);
        $cut = $this->service($user);
        foreach (['10:00', '10:30', '12:00'] as $time) {
            Booking::create(['tenant_id' => $user->tenant_id, 'customer_name' => 'Tamu '.$time, 'product_id' => $cut->id, 'staff_id' => $dewi->id, 'starts_at' => today()->setTimeFromTimeString($time)]);
        }

        $html = $this->actingAs($user)->get('/bookings')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'Jadwal petugas bentrok'));
    }

    public function test_service_tools_need_the_services_module_and_commission_needs_a_manager(): void
    {
        $retail = $this->shop();
        $this->actingAs($retail)->get('/bookings')->assertForbidden();
        $this->get('/service-commissions')->assertForbidden();

        $user = $this->serviceShop();
        $cashier = $this->staff($user);
        $this->actingAs($cashier)->get('/bookings')->assertOk();
        $this->get('/service-commissions')->assertRedirect();
    }

    public function test_service_catalog_saves_duration_and_commission_and_staff_rates_are_editable(): void
    {
        $user = $this->serviceShop();
        $dewi = $this->staff($user);
        $this->actingAs($user)->post('/products', ['product_name' => 'Creambath', 'sell_price' => 75000, 'type' => 'service', 'duration_minutes' => 60, 'commission_percent' => 15, 'is_active' => 1])->assertSessionHasNoErrors();
        $product = Product::where('product_name', 'Creambath')->firstOrFail();
        $this->assertSame([60, 15.0], [$product->duration_minutes, (float) $product->commission_percent]);

        $this->patch('/service-commissions/rates', ['rates' => [$dewi->id => 12.5, $user->id => '']])->assertRedirect();
        $this->assertEquals(12.5, (float) $dewi->fresh()->commission_percent);
        $this->assertNull($user->fresh()->commission_percent);
    }
}
