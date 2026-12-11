<?php

namespace Tests\Feature\Pos;

use App\Models\Category;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;

class OutletReportTest extends PosTestCase
{
    private function secondOutlet(User $owner, string $name = 'Cabang Dua'): Tenant
    {
        $tenant = Tenant::create(['user_id' => $owner->id, 'name' => $name, 'business_type' => 'retail', 'slug' => 'cabang-'.uniqid(), 'email' => $owner->email, 'phone' => '0800', 'address' => 'Bandung']);
        Subscription::withoutGlobalScopes()->create(['tenant_id' => $tenant->id, 'plan_id' => Plan::firstOrFail()->id, 'start_date' => now(), 'end_date' => now()->addMonth(), 'status' => 'active']);

        return $tenant;
    }

    public function test_owner_sees_sales_and_stock_per_outlet_and_combined(): void
    {
        $owner = $this->shop();
        $first = $owner->tenant;
        $coffee = $this->product($owner, ['product_name' => 'Kopi Susu', 'sku' => 'KOPI', 'manage_stock' => true, 'stock' => 10, 'min_stock' => 2]);
        $this->shift($owner);
        $this->actingAs($owner)->postJson('/pos', $this->checkout($coffee, ['items' => [['id' => $coffee->id, 'quantity' => 2]], 'grand_total' => 20000, 'paid_amount' => 20000]))->assertOk();

        $second = $this->secondOutlet($owner);
        $owner->update(['tenant_id' => $second->id]);
        $owner = $owner->fresh();
        $branchCoffee = $this->product($owner, ['product_name' => 'Kopi Susu', 'sku' => 'KOPI', 'manage_stock' => true, 'stock' => 1, 'min_stock' => 2]);
        $this->shift($owner);
        $this->actingAs($owner)->postJson('/pos', $this->checkout($branchCoffee))->assertOk();

        $this->get('/dashboard')->assertOk();
        $this->get('/outlets?q=kopi')->assertOk()
            ->assertSee('data-testid="outlet-table"', false)->assertSee($first->name)->assertSee('Cabang Dua')
            ->assertSee('Rp 30.000')->assertSee('data-testid="outlet-stock"', false)
            ->assertViewHas('totals', fn ($totals) => $totals['transactions'] === 2 && $totals['low_stock'] === 1)
            ->assertViewHas('stockRows', fn ($rows) => $rows->count() === 1 && $rows->first()['by_outlet']->count() === 2);
    }

    public function test_catalog_copies_to_another_owned_outlet_without_stock_and_skips_existing_skus(): void
    {
        $owner = $this->shop();
        $this->product($owner, ['product_name' => 'Teh', 'sku' => 'TEH', 'stock' => 9]);
        $this->product($owner, ['product_name' => 'Roti', 'sku' => 'ROTI', 'stock' => 4]);
        $second = $this->secondOutlet($owner);
        $category = Category::withoutGlobalScopes()->create(['tenant_id' => $second->id, 'name' => 'Lain', 'slug' => 'lain-'.uniqid()]);
        Product::withoutGlobalScopes()->create(['tenant_id' => $second->id, 'category_id' => $category->id, 'sku' => 'TEH', 'product_name' => 'Teh Cabang', 'sell_price' => 5000, 'stock' => 3, 'type' => 'product', 'is_active' => true]);

        $this->actingAs($owner)->post('/outlets/copy-catalog', ['target_id' => $second->id])->assertSessionHasNoErrors();
        $copied = Product::withoutGlobalScopes()->where('tenant_id', $second->id)->where('sku', 'ROTI')->firstOrFail();
        $this->assertEquals(0, $copied->stock);
        $this->assertNotNull($copied->category_id);
        $this->assertSame('Teh Cabang', Product::withoutGlobalScopes()->where('tenant_id', $second->id)->where('sku', 'TEH')->value('product_name'));

        $stranger = $this->shop();
        $this->actingAs($stranger)->post('/outlets/copy-catalog', ['target_id' => $second->id])->assertNotFound();
        $cashier = $this->shop('kasir');
        $cashier->update(['tenant_id' => $owner->tenant_id]);
        $this->actingAs($cashier->fresh())->get('/outlets')->assertRedirect();
    }
}
