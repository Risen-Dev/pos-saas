<?php

namespace Tests\Feature\Pos;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\MidtransGateway;
use Illuminate\Support\Facades\DB;

class AuditAndSettlementTest extends PosTestCase
{
    private function payload(Order $order, string $status = 'settlement'): array
    {
        $amount = number_format((float) $order->grand_total, 2, '.', '');

        return ['order_id' => $order->invoice_number, 'transaction_status' => $status, 'status_code' => '200', 'gross_amount' => $amount, 'signature_key' => hash('sha512', $order->invoice_number.'200'.$amount.'test-key')];
    }

    private function pendingQris(): array
    {
        config(['services.midtrans.server_key' => 'test-key']);
        $user = $this->shop();
        $product = $this->product($user, ['manage_stock' => true, 'stock' => 1]);
        $this->shift($user);
        $this->mock(MidtransGateway::class, fn ($mock) => $mock->shouldReceive('charge')->andReturn('https://example.test/qr'));
        $this->actingAs($user)->postJson('/pos', $this->checkout($product, ['payment_method' => 'midtrans']))->assertOk();

        return [$user, $product, Order::firstOrFail()];
    }

    public function test_late_settlement_is_recorded_even_when_stock_already_ran_out(): void
    {
        [$user, $product, $order] = $this->pendingQris();
        $this->postJson('/api/midtrans/callback', $this->payload($order, 'expire'))->assertOk();
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertEquals(1, $product->fresh()->stock);

        // The last unit is sold to someone else before the late payment lands.
        Product::withoutGlobalScopes()->whereKey($product->id)->update(['stock' => 0]);

        $this->app['auth']->forgetGuards(); // webhooks arrive without a signed-in user
        $this->postJson('/api/midtrans/callback', $this->payload($order))->assertOk();
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('completed', $order->order_status);
        $this->assertEquals(-1, $product->fresh()->stock);
        $this->assertEquals(10000, DB::table('tenant_wallets')->value('balance'));

        $log = ActivityLog::withoutGlobalScopes()->where('action', 'payment.late_settlement')->first();
        $this->assertNotNull($log);
        $this->assertNull($log->user_id);
        $this->assertStringContainsString('cek fisik: Kopi', $log->description);

        // A repeated webhook neither credits twice nor logs twice.
        $this->postJson('/api/midtrans/callback', $this->payload($order))->assertOk();
        $this->assertEquals(10000, DB::table('tenant_wallets')->value('balance'));
        $this->assertSame(1, ActivityLog::withoutGlobalScopes()->where('action', 'payment.late_settlement')->count());
    }

    public function test_reconcile_skips_references_older_than_three_days(): void
    {
        [, , $order] = $this->pendingQris();
        Order::withoutGlobalScopes()->whereKey($order->id)->update(['created_at' => now()->subDays(4), 'payment_attention' => true]);
        $this->mock(MidtransGateway::class, fn ($mock) => $mock->shouldNotReceive('status'));

        $this->artisan('growpos:reconcile-payments')->assertSuccessful();
        $this->assertTrue((bool) $order->fresh()->payment_attention, 'Old references stay on the manual review page.');
    }

    public function test_price_change_role_change_and_deletes_are_logged_with_before_and_after(): void
    {
        $owner = $this->shop();
        $product = $this->product($owner, ['sell_price' => 10000, 'cost_price' => 6000]);
        $this->actingAs($owner);

        $product->update(['sell_price' => 12000]);
        $log = ActivityLog::where('action', 'product.price_changed')->latest('id')->first();
        $this->assertStringContainsString('harga jual Rp 10.000 → Rp 12.000', $log->description);
        $this->assertSame($owner->id, $log->user_id);

        $product->update(['product_name' => 'Kopi susu']);
        $this->assertSame(1, ActivityLog::where('action', 'product.price_changed')->count(), 'Renames are not price changes.');

        $staff = User::factory()->create(['tenant_id' => $owner->tenant_id, 'role' => 'kasir']);
        $staff->update(['role' => 'manager']);
        $this->assertStringContainsString('peran kasir → manager', ActivityLog::where('action', 'user.access_changed')->latest('id')->value('description'));

        $product->delete();
        $this->assertDatabaseHas('activity_logs', ['action' => 'product.deleted']);
    }

    public function test_manual_stock_adjustment_is_logged_but_sales_are_not(): void
    {
        $owner = $this->shop();
        $product = $this->product($owner, ['manage_stock' => true, 'stock' => 10]);
        $this->shift($owner);
        $this->actingAs($owner)->post('/inventory/adjust', ['product_id' => $product->id, 'type' => 'stock_out', 'quantity' => 2, 'note' => 'Rusak'])->assertRedirect();
        $this->assertStringContainsString('10 → 8', ActivityLog::where('action', 'stock.stock_out')->value('description'));

        $this->postJson('/pos', $this->checkout($product))->assertOk();
        $this->assertSame(0, ActivityLog::where('action', 'like', 'stock.%')->where('action', '!=', 'stock.stock_out')->count());
        $this->assertSame(0, ActivityLog::where('action', 'product.price_changed')->count());
    }

    public function test_activity_log_survives_user_removal(): void
    {
        $owner = $this->shop();
        $staff = User::factory()->create(['tenant_id' => $owner->tenant_id, 'role' => 'manager']);
        ActivityLog::create(['tenant_id' => $owner->tenant_id, 'user_id' => $staff->id, 'action' => 'test.action', 'description' => 'x']);
        $staff->delete();

        $this->assertDatabaseHas('activity_logs', ['action' => 'test.action', 'user_id' => null]);
    }
}
