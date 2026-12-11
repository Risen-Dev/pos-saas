<?php

namespace Tests\Feature\Pos;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;

class TenantScopedCodesTest extends PosTestCase
{
    private function productPayload(string $sku, array $overrides = []): array
    {
        return array_merge(['product_name' => 'Kopi Susu', 'sku' => $sku, 'type' => 'product', 'sell_price' => 15000, 'category_name' => 'Minuman'], $overrides);
    }

    public function test_two_businesses_can_use_the_same_sku_and_barcode(): void
    {
        $first = $this->shop();
        $this->product($first, ['sku' => 'KOPI-01', 'barcode' => '8991234567890']);
        $second = $this->shop();

        $this->actingAs($second)->post('/products', $this->productPayload('KOPI-01', ['barcode' => '8991234567890']))->assertSessionHasNoErrors();

        $this->assertSame(2, Product::withoutGlobalScopes()->where('sku', 'KOPI-01')->count());
    }

    public function test_sku_stays_unique_within_one_business(): void
    {
        $owner = $this->shop();
        $this->product($owner, ['sku' => 'KOPI-01']);

        $this->actingAs($owner)->post('/products', $this->productPayload('KOPI-01'))->assertSessionHasErrors('sku');
        $this->assertSame(1, Product::withoutGlobalScopes()->where('tenant_id', $owner->tenant_id)->where('sku', 'KOPI-01')->count());
    }

    public function test_database_enforces_per_business_uniqueness(): void
    {
        $owner = $this->shop();
        $this->product($owner, ['sku' => 'DUP']);
        $this->expectException(QueryException::class);
        $this->product($owner, ['sku' => 'DUP']);
    }

    public function test_variant_sku_is_scoped_to_the_business(): void
    {
        $first = $this->shop();
        $firstProduct = $this->product($first);
        ProductVariant::create(['product_id' => $firstProduct->id, 'name' => 'Large', 'sku' => 'VAR-L', 'price' => 18000, 'stock' => 5]);

        $second = $this->shop();
        $secondProduct = $this->product($second);
        $this->actingAs($second)->post('/products/'.$secondProduct->id.'/variants', ['name' => 'Large', 'sku' => 'VAR-L', 'price' => 18000, 'stock' => 5])->assertSessionHasNoErrors();

        $otherProduct = $this->product($second, ['product_name' => 'Teh']);
        $this->post('/products/'.$otherProduct->id.'/variants', ['name' => 'Large', 'sku' => 'VAR-L', 'price' => 9000, 'stock' => 5])->assertSessionHasErrors('sku');
    }

    public function test_category_slug_is_unique_per_business_only(): void
    {
        $first = $this->shop();
        $second = $this->shop();
        Category::withoutGlobalScopes()->create(['tenant_id' => $first->tenant_id, 'name' => 'Minuman', 'slug' => 'minuman']);
        Category::withoutGlobalScopes()->create(['tenant_id' => $second->tenant_id, 'name' => 'Minuman', 'slug' => 'minuman']);

        $this->expectException(QueryException::class);
        Category::withoutGlobalScopes()->create(['tenant_id' => $first->tenant_id, 'name' => 'Minuman lagi', 'slug' => 'minuman']);
    }
}
