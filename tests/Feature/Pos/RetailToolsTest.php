<?php

namespace Tests\Feature\Pos;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RetailToolsTest extends PosTestCase
{
    public function test_size_colour_matrix_creates_variants_once_and_saves_stock_per_cell(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['product_name' => 'Kaos Polos', 'sku' => 'KAOS', 'sell_price' => 75000, 'manage_stock' => true]);

        $this->actingAs($user)->get('/products/'.$product->id.'/edit')->assertOk()->assertSee('data-testid="variant-matrix-link"', false);
        $this->post('/products/'.$product->id.'/variant-matrix', ['sizes' => 'S, M, L', 'colors' => 'Hitam, Putih', 'stock' => 5])->assertSessionHasNoErrors();
        $this->post('/products/'.$product->id.'/variant-matrix', ['sizes' => 'M, XL', 'colors' => 'Hitam'])->assertSessionHasNoErrors();
        $this->post('/products/'.$product->id.'/variant-matrix', ['sizes' => ' , '])->assertSessionHasErrors('sizes');

        $this->assertSame(7, $product->variants()->count());
        $mBlack = ProductVariant::where('size', 'M')->where('color', 'Hitam')->firstOrFail();
        $this->assertSame('M / Hitam', $mBlack->name);
        $this->assertEquals(75000, $mBlack->price);
        $this->assertSame('KAOS-M-HITAM', $mBlack->sku);

        $this->get('/products/'.$product->id.'/variant-matrix')->assertOk()->assertSee('data-testid="variant-matrix"', false)->assertSee('XL');
        $this->patch('/products/'.$product->id.'/variant-matrix', ['stock' => [$mBlack->id => 12], 'price' => [$mBlack->id => 80000]])->assertSessionHasNoErrors();
        $this->assertEquals(12, $mBlack->fresh()->stock);
        $this->assertEquals(80000, $mBlack->fresh()->price);
        $this->assertSame(1, StockMovement::where('reference_type', 'product_variant')->where('reference_id', $mBlack->id)->count());

        // Kasir menjual per varian: stok varian itu saja yang berkurang.
        $this->shift($user);
        $this->postJson('/pos', $this->checkout($product, ['items' => [['id' => $product->id, 'variant_id' => $mBlack->id, 'quantity' => 2]], 'grand_total' => 160000, 'paid_amount' => 160000]))->assertOk();
        $this->assertEquals(10, $mBlack->fresh()->stock);
        $this->assertSame('Kaos Polos · M / Hitam', Order::firstOrFail()->items->first()->product_name);

        $this->delete('/products/'.$product->id.'/variant-matrix/'.$mBlack->id)->assertSessionHasErrors('variant');
        $xl = ProductVariant::where('size', 'XL')->firstOrFail();
        $this->delete('/products/'.$product->id.'/variant-matrix/'.$xl->id)->assertSessionHasNoErrors();
        $this->assertSame(6, $product->variants()->count());
    }

    public function test_variant_matrix_needs_a_manager_and_the_goods_module(): void
    {
        $owner = $this->shop();
        $product = $this->product($owner);
        $cashier = $this->shop('kasir');
        $cashier->update(['tenant_id' => $owner->tenant_id]);
        $this->actingAs($cashier->fresh())->get('/products/'.$product->id.'/variant-matrix')->assertRedirect();

        $owner->tenant->update(['business_type' => 'services', 'business_modules' => ['services']]);
        $this->actingAs($owner->fresh())->get('/products/'.$product->id.'/variant-matrix')->assertForbidden();

        $other = $this->shop();
        $this->actingAs($other)->get('/products/'.$product->id.'/variant-matrix')->assertNotFound();
    }

    public function test_exchange_links_the_return_to_the_replacement_sale_and_uses_the_refund_as_payment(): void
    {
        $user = $this->shop();
        $product = $this->product($user, ['manage_stock' => true, 'sell_price' => 50000]);
        $replacement = $this->product($user, ['product_name' => 'Kemeja', 'manage_stock' => true, 'sell_price' => 70000]);
        $this->shift($user);
        $this->actingAs($user)->postJson('/pos', $this->checkout($product, ['grand_total' => 50000, 'paid_amount' => 50000]))->assertOk();
        $original = Order::firstOrFail();

        $this->post('/orders/'.$original->id.'/returns', ['operation_key' => (string) Str::uuid(), 'item_id' => $original->items->first()->id, 'quantity' => 1, 'restock' => 1, 'reason' => 'Ukuran kekecilan', 'exchange' => 1])
            ->assertRedirect('/pos?exchange='.$original->id);
        $this->get('/pos?exchange='.$original->id)->assertOk()->assertSee('"credit":50000', false)->assertSee('data-testid="pos-exchange"', false);

        // Pelanggan cukup menambah selisih Rp20.000: uang retur Rp50.000 ikut dihitung sebagai pembayaran.
        $this->postJson('/pos', $this->checkout($replacement, ['grand_total' => 70000, 'paid_amount' => 70000, 'exchange_from_order_id' => $original->id]))->assertOk();
        $new = Order::latest('id')->firstOrFail();
        $this->assertSame($original->id, $new->exchange_from_order_id);
        $this->assertSame($new->id, DB::table('order_returns')->value('exchange_order_id'));
        $this->getJson('/shifts/summary')->assertJsonPath('cash_expected', 170000);
        $this->get('/pos?exchange='.$original->id)->assertOk()->assertSee('"exchange":null', false);
        $this->get('/orders/'.$original->id)->assertOk()->assertSee('data-testid="exchange-note"', false)->assertSee('nota pengganti');
        $this->get('/orders/'.$new->id)->assertOk()->assertSee('nota asal');

        $other = $this->shop();
        $this->shift($other);
        $this->actingAs($other)->postJson('/pos', $this->checkout($this->product($other), ['exchange_from_order_id' => $original->id]))->assertUnprocessable();
    }
}
