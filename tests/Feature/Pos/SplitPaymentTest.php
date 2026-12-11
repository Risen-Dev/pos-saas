<?php

namespace Tests\Feature\Pos;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Str;

class SplitPaymentTest extends PosTestCase
{
    private function splitCheckout($product, array $splits, array $overrides = []): array
    {
        $paid = array_sum(array_column($splits, 'amount'));

        return $this->checkout($product, array_replace([
            'items' => [['id' => $product->id, 'quantity' => 2]], 'grand_total' => 100000,
            'payment_method' => 'split', 'paid_amount' => $paid, 'splits' => $splits, 'manual_confirmed' => true,
        ], $overrides));
    }

    public function test_one_invoice_paid_with_cash_and_store_qris_records_each_part_and_only_cash_in_drawer(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['sell_price' => 50000, 'manage_stock' => true]);
        $this->shift($user);

        $this->actingAs($user)->postJson('/pos', $this->splitCheckout($product, [
            ['method' => 'cash', 'amount' => 60000], ['method' => 'qris_manual', 'amount' => 50000],
        ], ['payment_reference' => 'QR-123']))->assertOk()
            ->assertJsonPath('payment_method', 'split')
            ->assertJsonPath('payment_parts.0.method', 'cash')
            ->assertJsonPath('payment_parts.0.amount', 50000)
            ->assertJsonPath('payment_parts.1.method', 'qris_manual');

        $order = Order::firstOrFail();
        $this->assertSame('split', $order->payment_method);
        $this->assertSame('paid', $order->payment_status);
        $this->assertEquals(110000, $order->paid_amount);
        $this->assertEquals(10000, $order->change_amount);
        $this->assertNotNull($order->payment_verified_at);
        $this->assertEquals(['cash' => 50000, 'qris_manual' => 50000], Payment::withoutGlobalScopes()->pluck('amount', 'payment_method')->map(fn ($v) => (float) $v)->all());
        $this->assertSame('QR-123', Payment::withoutGlobalScopes()->where('payment_method', 'qris_manual')->value('reference_number'));
        $this->assertDatabaseHas('cash_entries', ['order_id' => $order->id, 'kind' => 'sale', 'amount' => 50000]);
        // Kas laci: modal 100.000 + bagian tunai 50.000 saja.
        $this->getJson('/shifts/summary')->assertJsonPath('cash_expected', 150000);
        $this->assertEquals(8, $product->fresh()->stock);

        $this->get('/reports')->assertOk()->assertViewHas('paymentMethods', function ($methods) {
            $byMethod = $methods->pluck('total_amount', 'payment_method')->all();

            return $byMethod == ['cash' => 50000.0, 'qris_manual' => 50000.0];
        });
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('Tunai Rp 50.000 + QRIS toko (manual) Rp 50.000');
    }

    public function test_partial_return_on_split_invoice_refunds_cash_proportionally(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['sell_price' => 50000, 'manage_stock' => true]);
        $this->shift($user);
        $this->actingAs($user)->postJson('/pos', $this->splitCheckout($product, [
            ['method' => 'cash', 'amount' => 30000], ['method' => 'transfer', 'amount' => 70000],
        ]))->assertOk();
        $order = Order::firstOrFail();
        $this->getJson('/shifts/summary')->assertJsonPath('cash_expected', 130000);

        $this->post('/orders/'.$order->id.'/returns', ['operation_key' => (string) Str::uuid(), 'item_id' => $order->items->first()->id, 'quantity' => 1, 'restock' => 1, 'reason' => 'Rusak'])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('order_returns', ['order_id' => $order->id, 'amount' => 50000]);
        $this->getJson('/shifts/summary')->assertJsonPath('cash_expected', 80000);
        $this->assertEquals(9, $product->fresh()->stock);
        $this->assertDatabaseHas('activity_logs', ['action' => 'order.return']);
    }

    public function test_split_rules_are_enforced_on_the_server(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['sell_price' => 50000, 'manage_stock' => true]);
        $this->shift($user);
        $this->actingAs($user);

        // Non-tunai melebihi total: kembalian tidak bisa dari transfer.
        $this->postJson('/pos', $this->splitCheckout($product, [['method' => 'cash', 'amount' => 10000], ['method' => 'transfer', 'amount' => 110000]]))
            ->assertUnprocessable()->assertJsonValidationErrors('splits');
        // Kurang bayar.
        $this->postJson('/pos', $this->splitCheckout($product, [['method' => 'cash', 'amount' => 10000], ['method' => 'transfer', 'amount' => 50000]]))
            ->assertUnprocessable()->assertJsonValidationErrors('splits');
        // QRIS otomatis tidak bisa digabung.
        $this->postJson('/pos', $this->splitCheckout($product, [['method' => 'cash', 'amount' => 50000], ['method' => 'midtrans', 'amount' => 50000]]))
            ->assertUnprocessable()->assertJsonValidationErrors('splits.1.method');
        // Metode yang sama dua kali.
        $this->postJson('/pos', $this->splitCheckout($product, [['method' => 'cash', 'amount' => 50000], ['method' => 'cash', 'amount' => 50000]]))
            ->assertUnprocessable()->assertJsonValidationErrors('splits.0.method');
        // Bagian non-tunai wajib dikonfirmasi kasir.
        $this->postJson('/pos', $this->splitCheckout($product, [['method' => 'cash', 'amount' => 50000], ['method' => 'qris_manual', 'amount' => 50000]], ['manual_confirmed' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors('manual_confirmed');
        // Bagian tunai yang seluruhnya jadi kembalian.
        $this->postJson('/pos', $this->splitCheckout($product, [['method' => 'cash', 'amount' => 20000], ['method' => 'transfer', 'amount' => 100000]]))
            ->assertUnprocessable()->assertJsonValidationErrors('splits');
        // Hanya satu bagian.
        $this->postJson('/pos', $this->splitCheckout($product, [['method' => 'cash', 'amount' => 100000]]))
            ->assertUnprocessable()->assertJsonValidationErrors('splits');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertEquals(10, $product->fresh()->stock);
    }
}
