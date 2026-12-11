<?php

namespace Tests\Feature\Pos;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Plan;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;

class StockTransferTest extends PosTestCase
{
    private function branch(User $owner): Tenant
    {
        $tenant = Tenant::create(['user_id' => $owner->id, 'name' => 'Cabang Dua', 'business_type' => 'retail', 'slug' => 'cabang-'.uniqid(), 'email' => $owner->email, 'phone' => '0800', 'address' => 'Bandung']);
        Subscription::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'plan_id' => Plan::firstOrFail()->id, 'start_date' => now(), 'end_date' => now()->addMonth(), 'status' => 'active']);

        return $tenant;
    }

    private function branchProduct(Tenant $tenant, array $attributes): Product
    {
        $category = Category::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'name' => 'Minuman', 'slug' => uniqid('m-')]);

        return Product::withoutGlobalScopes()->create(array_merge(['tenant_id' => $tenant->id, 'category_id' => $category->id, 'product_name' => 'Kopi', 'sell_price' => 10000, 'type' => 'product', 'is_active' => true, 'manage_stock' => true], $attributes));
    }

    public function test_stock_moves_between_owned_outlets_with_history_and_activity_on_both_sides(): void
    {
        $owner = $this->shop();
        $beans = $this->product($owner, ['product_name' => 'Biji kopi', 'sku' => 'BIJI-1', 'stock' => 20, 'manage_stock' => true, 'cost_price' => 5000]);
        $branch = $this->branch($owner);
        $branchBeans = $this->branchProduct($branch, ['product_name' => 'Biji kopi', 'sku' => 'biji-1', 'stock' => 2, 'cost_price' => 6000]);
        $payload = ['target_id' => $branch->id, 'operation_key' => (string) Str::uuid(), 'note' => 'Kiriman pagi', 'lines' => [['item' => (string) $beans->id, 'quantity' => 8]]];

        $this->actingAs($owner)->get('/outlets')->assertOk()->assertSee('data-testid="stock-transfer"', false)->assertSee('Biji kopi (BIJI-1)');
        $this->post('/outlets/stock-transfers', $payload)->assertRedirect('/outlets')->assertSessionHasNoErrors();
        $this->post('/outlets/stock-transfers', $payload)->assertRedirect('/outlets');

        $this->assertEquals(12, $beans->fresh()->stock);
        $this->assertEquals(10, $branchBeans->fresh()->stock);
        $this->assertEquals(5200, (float) $branchBeans->fresh()->cost_price);
        $this->assertDatabaseCount('stock_transfers', 1);
        $out = StockMovement::withoutGlobalScopes()->where('tenant_id', $owner->tenant_id)->where('reference_type', 'stock_transfer_item')->firstOrFail();
        $in = StockMovement::withoutGlobalScopes()->where('tenant_id', $branch->id)->where('reference_type', 'stock_transfer_item')->firstOrFail();
        $this->assertSame(['stock_out', 20.0, 12.0], [$out->type, (float) $out->before_stock, (float) $out->after_stock]);
        $this->assertSame(['stock_in', 2.0, 10.0], [$in->type, (float) $in->before_stock, (float) $in->after_stock]);
        $this->assertStringContainsString('Transfer ke Cabang Dua', $out->note);
        $this->assertSame(1, ActivityLog::withoutGlobalScopes()->where('tenant_id', $owner->tenant_id)->where('action', 'stock.transfer_out')->count());
        $this->assertSame(1, ActivityLog::withoutGlobalScopes()->where('tenant_id', $branch->id)->where('action', 'stock.transfer_in')->count());
        $this->get('/outlets')->assertSee('data-testid="stock-transfer-history"', false)->assertSee('Ke Cabang Dua');
        $this->get('/inventory/history')->assertOk()->assertSee('Transfer ke Cabang Dua');
    }

    public function test_variants_transfer_by_name_and_invalid_transfers_change_nothing(): void
    {
        $owner = $this->shop();
        $shirt = $this->product($owner, ['product_name' => 'Kaos', 'sku' => 'KAOS', 'stock' => 0, 'manage_stock' => true]);
        $medium = $shirt->variants()->create(['name' => 'M', 'sku' => 'KAOS-M', 'price' => 50000, 'stock' => 5]);
        $tea = $this->product($owner, ['product_name' => 'Teh', 'sku' => 'TEH', 'stock' => 3, 'manage_stock' => true]);
        $branch = $this->branch($owner);
        $branchShirt = $this->branchProduct($branch, ['product_name' => 'Kaos', 'sku' => 'KAOS', 'stock' => 0]);
        $branchMedium = $branchShirt->variants()->create(['name' => 'm', 'sku' => 'KAOS-M-CABANG', 'price' => 50000, 'stock' => 1]);
        $this->actingAs($owner);

        $this->post('/outlets/stock-transfers', ['target_id' => $branch->id, 'operation_key' => (string) Str::uuid(), 'lines' => [['item' => $shirt->id.'-'.$medium->id, 'quantity' => 2]]])->assertSessionHasNoErrors();
        $this->assertEquals(3, $medium->fresh()->stock);
        $this->assertEquals(3, $branchMedium->fresh()->stock);

        // Stok kurang, barang belum ada di tujuan, dan outlet milik orang lain: semuanya ditolak tanpa perubahan.
        $this->post('/outlets/stock-transfers', ['target_id' => $branch->id, 'operation_key' => (string) Str::uuid(), 'lines' => [['item' => $shirt->id.'-'.$medium->id, 'quantity' => 1], ['item' => (string) $tea->id, 'quantity' => 1]]])
            ->assertSessionHasErrors('lines.1.product_id');
        $this->post('/outlets/stock-transfers', ['target_id' => $branch->id, 'operation_key' => (string) Str::uuid(), 'lines' => [['item' => $shirt->id.'-'.$medium->id, 'quantity' => 9]]])
            ->assertSessionHasErrors('lines.0.quantity');
        $stranger = $this->shop();
        $this->post('/outlets/stock-transfers', ['target_id' => $stranger->tenant_id, 'operation_key' => (string) Str::uuid(), 'lines' => [['item' => (string) $tea->id, 'quantity' => 1]]])->assertNotFound();
        $this->assertEquals(3, $medium->fresh()->stock);
        $this->assertEquals(3, $tea->fresh()->stock);
        $this->assertDatabaseCount('stock_transfers', 1);

        $manager = User::factory()->create(['tenant_id' => $owner->tenant_id, 'role' => 'manager', 'status' => 'active']);
        $this->actingAs($manager)->post('/outlets/stock-transfers', ['target_id' => $branch->id, 'operation_key' => (string) Str::uuid(), 'lines' => [['item' => (string) $tea->id, 'quantity' => 1]]]);
        $this->assertEquals(3, $tea->fresh()->stock);
    }
}
