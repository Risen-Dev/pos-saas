<?php

namespace Tests\Feature\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Tenant;
use App\Support\BusinessProfile;
use Database\Seeders\GrowPosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GrowPosDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_business_profile_has_a_usable_demo_tenant(): void
    {
        $this->seed(GrowPosDemoSeeder::class);

        $tenants = Tenant::where('slug', 'like', '%-demo')->get()->keyBy('business_type');
        $this->assertEqualsCanonicalizing(array_keys(BusinessProfile::TYPES), $tenants->keys()->all());

        foreach (BusinessProfile::TYPES as $type => $label) {
            $tenant = $tenants[$type];
            $this->assertSame(BusinessProfile::defaults($type), $tenant->businessModules(), $label);
            $this->assertSame(2, $tenant->users()->count(), $label);
            $this->assertNotNull($tenant->currentPlan(), $label);
            $this->assertGreaterThanOrEqual(4, $tenant->products()->count(), $label);
            $this->assertGreaterThanOrEqual(3, $tenant->orders()->count(), $label);
            $this->assertTrue($tenant->orders()->where('payment_status', 'unpaid')->exists(), $label);
        }

        $this->assertTrue(Product::where('tenant_id', $tenants['grocery']->id)->where('allow_fraction', true)->exists());
        $this->assertTrue(Product::where('tenant_id', $tenants['grocery']->id)->whereNotNull('price_tiers')->exists());
        $this->assertEquals(1.5, Order::where('tenant_id', $tenants['grocery']->id)->where('invoice_number', 'KELO-DEMO-002')->firstOrFail()->items->firstOrFail()->quantity);
        $this->assertTrue(Product::where('tenant_id', $tenants['mixed']->id)->where('type', 'product')->exists());
        $this->assertTrue(Product::where('tenant_id', $tenants['mixed']->id)->where('type', 'service')->exists());
        $mixedOrder = Order::where('tenant_id', $tenants['mixed']->id)->whereNotNull('service_status')->firstOrFail();
        $this->assertEqualsCanonicalizing(['product', 'service'], $mixedOrder->items->map(fn ($item) => $item->product->type)->all());
        $this->assertTrue(Product::where('tenant_id', $tenants['food']->id)->whereHas('variants')->exists());
        $this->assertTrue(Order::where('tenant_id', $tenants['food']->id)->where('kitchen_status', 'queued')->exists());
        $this->assertTrue(Order::where('tenant_id', $tenants['service']->id)->where('service_status', 'working')->exists());
        $this->assertSame('product', PurchaseOrder::where('tenant_id', $tenants['service']->id)->firstOrFail()->items->firstOrFail()->product->type);
    }

    public function test_running_demo_seeder_twice_does_not_duplicate_demo_data(): void
    {
        $this->seed(GrowPosDemoSeeder::class);
        $tables = ['tenants', 'users', 'categories', 'products', 'product_units', 'product_variants', 'product_addons', 'customers', 'suppliers', 'shifts', 'orders', 'order_items', 'payments', 'purchase_orders', 'purchase_order_items', 'stocktakes', 'stocktake_items'];
        $counts = collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all();

        $this->seed(GrowPosDemoSeeder::class);

        $this->assertSame($counts, collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all());
    }
}
