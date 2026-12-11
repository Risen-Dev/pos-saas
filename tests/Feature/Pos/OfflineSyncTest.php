<?php

namespace Tests\Feature\Pos;

use App\Models\Order;
use App\Models\Shift;

class OfflineSyncTest extends PosTestCase
{
    private function oldShift($user, string $status = 'open'): Shift
    {
        return Shift::withoutGlobalScopes()->create(['tenant_id' => $user->tenant_id, 'user_id' => $user->id, 'start_time' => now()->subHours(3), 'end_time' => $status === 'closed' ? now()->subHour() : null, 'cash_start' => 100000, 'cash_expected' => $status === 'closed' ? 100000 : 0, 'cash_actual' => $status === 'closed' ? 110000 : null, 'cash_difference' => $status === 'closed' ? 10000 : null, 'status' => $status]);
    }

    public function test_offline_sale_is_accepted_after_price_change_within_tolerance(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['sell_price' => 10500]);
        $shift = $this->oldShift($user);
        $payload = $this->checkout($product, ['shift_id' => $shift->id, 'sold_at' => now()->subHours(2)->toIso8601String()]);

        $this->actingAs($user)->postJson('/pos', $payload)->assertOk()->assertJsonPath('grand_total', 10000);

        $order = Order::firstOrFail();
        $this->assertEquals(10000, $order->grand_total);
        $this->assertEquals(-500, $order->price_adjustment);
        $this->assertNotNull($order->offline_synced_at);
    }

    public function test_offline_sale_rejected_when_price_changed_too_much(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['sell_price' => 20000]);
        $shift = $this->oldShift($user);
        $payload = $this->checkout($product, ['shift_id' => $shift->id, 'sold_at' => now()->subHours(2)->toIso8601String()]);

        $this->actingAs($user)->postJson('/pos', $payload)->assertUnprocessable()->assertJsonValidationErrors('grand_total');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_online_sale_still_rejects_any_price_change(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['sell_price' => 10500]);
        $this->shift($user);

        $this->actingAs($user)->postJson('/pos', $this->checkout($product, ['sold_at' => now()->toIso8601String()]))->assertUnprocessable();
    }

    public function test_offline_sale_lands_in_closed_origin_shift_and_updates_cash_recap(): void
    {
        $user = $this->shop();
        $product = $this->product($user);
        $closed = $this->oldShift($user, 'closed');
        $this->shift($user); // shift baru sudah dibuka
        $payload = $this->checkout($product, ['shift_id' => $closed->id, 'sold_at' => now()->subHours(2)->toIso8601String()]);

        $this->actingAs($user)->postJson('/pos', $payload)->assertOk();

        $this->assertEquals($closed->id, Order::firstOrFail()->shift_id);
        $closed->refresh();
        $this->assertEquals(110000, $closed->cash_expected);
        $this->assertEquals(0, $closed->cash_difference);
    }

    public function test_offline_sale_outside_origin_shift_window_is_rejected(): void
    {
        $user = $this->shop();
        $product = $this->product($user);
        $closed = $this->oldShift($user, 'closed');
        $payload = $this->checkout($product, ['shift_id' => $closed->id, 'sold_at' => now()->subMinutes(30)->toIso8601String()]);

        $this->actingAs($user)->postJson('/pos', $payload)->assertUnprocessable()->assertJsonValidationErrors('shift');
    }

    public function test_offline_sale_is_kept_even_when_stock_ran_out(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['manage_stock' => true, 'stock' => 0]);
        $shift = $this->oldShift($user);
        $payload = $this->checkout($product, ['shift_id' => $shift->id, 'sold_at' => now()->subHours(2)->toIso8601String()]);

        $this->actingAs($user)->postJson('/pos', $payload)->assertOk();
        $this->assertEquals(-1, $product->fresh()->stock);
    }

    public function test_device_clock_slightly_ahead_is_tolerated(): void
    {
        $user = $this->shop();
        $product = $this->product($user);
        $this->shift($user);

        $this->actingAs($user)->postJson('/pos', $this->checkout($product, ['sold_at' => now()->addMinutes(3)->toIso8601String()]))->assertOk();
        $this->postJson('/pos', $this->checkout($product, ['sold_at' => now()->addHour()->toIso8601String()]))->assertUnprocessable();
    }

    public function test_replaying_the_same_offline_sale_is_idempotent(): void
    {
        $user = $this->shop();
        $product = $this->product($user);
        $shift = $this->oldShift($user);
        $payload = $this->checkout($product, ['shift_id' => $shift->id, 'sold_at' => now()->subHours(2)->toIso8601String()]);

        $this->actingAs($user)->postJson('/pos', $payload)->assertOk();
        $this->postJson('/pos', $payload)->assertOk();
        $this->assertDatabaseCount('orders', 1);
    }
}
