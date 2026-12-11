<?php

namespace Tests\Feature\Pos;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Str;

class GroceryToolsTest extends PosTestCase
{
    private function grocery(string $role = 'admin'): User
    {
        $user = $this->shop($role);
        $user->tenant->update(['business_type' => 'grocery', 'business_modules' => ['goods', 'wholesale']]);

        return $user->fresh();
    }

    public function test_expiry_batches_are_recorded_on_stock_in_and_warned_by_estimated_remaining(): void
    {
        $user = $this->grocery();
        $milk = $this->product($user, ['product_name' => 'Susu UHT', 'manage_stock' => true, 'stock' => 0]);
        $this->actingAs($user);
        $key = (string) Str::uuid();
        $this->post('/inventory/quick', ['product_id' => $milk->id, 'operation_key' => $key, 'quantity' => 10, 'expires_at' => now()->addDays(10)->toDateString(), 'batch_code' => 'A1'])->assertSessionHasNoErrors();
        $this->post('/inventory/quick', ['product_id' => $milk->id, 'operation_key' => $key, 'quantity' => 10, 'expires_at' => now()->addDays(10)->toDateString(), 'batch_code' => 'A1']);
        $this->travel(1)->minutes();
        $this->post('/inventory/quick', ['product_id' => $milk->id, 'operation_key' => (string) Str::uuid(), 'quantity' => 6, 'expires_at' => now()->addDays(90)->toDateString(), 'batch_code' => 'B2'])->assertSessionHasNoErrors();
        $this->assertSame(2, ProductBatch::count());

        // 16 di stok. Jual 3 → sisa 13: batch baru B2 penuh (6), batch lama A1 tinggal 7.
        $this->shift($user);
        $this->postJson('/pos', $this->checkout($milk, ['items' => [['id' => $milk->id, 'quantity' => 3]], 'grand_total' => 30000, 'paid_amount' => 30000]))->assertOk();
        $this->get('/inventory')->assertOk()->assertSee('data-testid="expiry-alert"', false)->assertSee('1 batch');
        $this->get('/inventory/expiry')->assertOk()->assertSee('A1')->assertSee('B2')->assertSee('10 hari lagi')
            ->assertViewHas('batches', fn ($batches) => $batches->firstWhere('batch_code', 'A1')->remaining == 7 && $batches->firstWhere('batch_code', 'B2')->remaining == 6);

        $b2 = ProductBatch::where('batch_code', 'B2')->firstOrFail();
        $this->patch('/inventory/batches/'.$b2->id.'/clear', ['discard' => 1])->assertRedirect();
        $this->assertEquals(7, $milk->fresh()->stock);
        $this->assertNotNull($b2->fresh()->cleared_at);
        $this->assertSame('Barang kedaluwarsa dibuang (batch B2)', StockMovement::latest('id')->value('note'));
    }

    public function test_reseller_group_gets_special_price_without_promo_and_tier_wins_when_cheaper(): void
    {
        $user = $this->grocery();
        $this->actingAs($user);
        $category = $this->product($user)->category_id;
        $this->post('/products', ['product_name' => 'Gula 1kg', 'sku' => 'GULA', 'type' => 'product', 'category_id' => $category, 'sell_price' => 18000, 'stock' => 50, 'manage_stock' => 1, 'is_active' => 1, 'base_unit' => 'pcs', 'units_present' => 1,
            'price_tiers' => [['min_quantity' => 20, 'price' => 15000]], 'group_prices' => [['group' => 'Reseller', 'price' => 16000]]])->assertSessionHasNoErrors();
        $sugar = Product::where('sku', 'GULA')->firstOrFail();
        $this->assertSame(16000, $sugar->groupPrice('reseller'));
        $this->get('/products/'.$sugar->id.'/edit')->assertOk()->assertSee('data-testid="group-prices"', false);

        $reseller = Customer::create(['tenant_id' => $user->tenant_id, 'name' => 'Warung Bu Sri']);
        $this->patch('/customers/'.$reseller->id.'/terms', ['price_group' => 'Reseller', 'credit_limit' => 50000])->assertSessionHasNoErrors();
        $this->get('/customers/'.$reseller->id)->assertOk()->assertSee('data-testid="customer-terms"', false)->assertSee('Rp 50.000');

        $this->shift($user);
        $this->postJson('/pos', $this->checkout($sugar, ['customer_id' => $reseller->id, 'items' => [['id' => $sugar->id, 'quantity' => 2]], 'grand_total' => 32000, 'paid_amount' => 32000]))->assertOk();
        $this->assertEquals(32000, Order::latest('id')->first()->grand_total);
        $this->postJson('/pos', $this->checkout($sugar, ['customer_id' => $reseller->id, 'items' => [['id' => $sugar->id, 'quantity' => 20]], 'grand_total' => 300000, 'paid_amount' => 300000]))->assertOk();
        $this->assertEquals(300000, Order::latest('id')->first()->grand_total);
        $this->postJson('/pos', $this->checkout($sugar, ['items' => [['id' => $sugar->id, 'quantity' => 1]], 'grand_total' => 18000, 'paid_amount' => 18000]))->assertOk();
        $this->assertEquals(18000, Order::latest('id')->first()->grand_total);
    }

    public function test_credit_limit_blocks_new_bon_above_the_limit(): void
    {
        $user = $this->grocery();
        $product = $this->product($user, ['sell_price' => 20000]);
        $customer = Customer::create(['tenant_id' => $user->tenant_id, 'name' => 'Pak Budi', 'credit_limit' => 50000, 'total_debt' => 40000]);
        $this->shift($user);
        $bon = ['customer_id' => $customer->id, 'payment_status' => 'unpaid', 'paid_amount' => 0, 'grand_total' => 20000];
        $this->actingAs($user)->postJson('/pos', $this->checkout($product, $bon))->assertUnprocessable()->assertJsonValidationErrors('customer_id');
        $customer->update(['total_debt' => 30000]);
        $this->postJson('/pos', $this->checkout($product, $bon))->assertOk();
        $this->assertEquals(50000, $customer->fresh()->total_debt);

        $cashier = $this->grocery('kasir');
        $cashier->update(['tenant_id' => $user->tenant_id]);
        $this->actingAs($cashier->fresh())->patch('/customers/'.$customer->id.'/terms', ['credit_limit' => 0])->assertRedirect();
        $this->assertEquals(50000, $customer->fresh()->credit_limit);
    }
}
