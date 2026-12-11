<?php

namespace Tests\Feature;

use App\Models\Plan;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_plans_match_the_december_2026_pricing(): void
    {
        $this->seed(PlanSeeder::class);

        $plans = Plan::orderBy('price')->get()->keyBy('slug');
        $this->assertSame(['starter', 'growth', 'scale'], $plans->keys()->all());
        $this->assertEquals([0, 2, 300, 1], [(float) $plans['starter']->price, $plans['starter']->max_users, $plans['starter']->max_products, $plans['starter']->max_outlets]);
        $this->assertNull($plans['starter']->duration_days);
        $this->assertEquals([99000, 5, null, 2], [(float) $plans['growth']->price, $plans['growth']->max_users, $plans['growth']->max_products, $plans['growth']->max_outlets]);
        $this->assertEquals([399000, 15, null, 5], [(float) $plans['scale']->price, $plans['scale']->max_users, $plans['scale']->max_products, $plans['scale']->max_outlets]);
        $this->assertSame(990000, $plans['growth']->yearlyPrice());
        $this->assertSame(3990000, $plans['scale']->yearlyPrice());
    }

    public function test_product_limits_treat_null_as_unlimited(): void
    {
        $this->seed(PlanSeeder::class);

        $starter = Plan::where('slug', 'starter')->first();
        $this->assertTrue($starter->allowsProducts(300));
        $this->assertFalse($starter->allowsProducts(301));
        $this->assertSame('300 produk', $starter->productLimitLabel());

        $growth = Plan::where('slug', 'growth')->first();
        $this->assertTrue($growth->allowsProducts(1_000_000));
        $this->assertSame('Produk tanpa batas', $growth->productLimitLabel());
    }

    public function test_landing_shows_new_prices_yearly_price_and_tax_note_without_misleading_scale_claims(): void
    {
        $this->seed(PlanSeeder::class);

        $html = $this->get('/')->assertOk()
            ->assertSee('Rp 99.000')->assertSee('Rp 399.000')
            ->assertSee('Rp 990.000 per tahun')->assertSee('Rp 3.990.000 per tahun')
            ->assertSee('Harga belum termasuk PPN')
            ->assertSee('Produk tanpa batas')
            ->assertSee('Prioritas dukungan')
            ->getContent();

        foreach (['Ekspor Laporan', 'Manajemen Kas dan Shift', 'Rp 149.000', 'Rp 499.000'] as $stale) {
            $this->assertStringNotContainsString($stale, $html);
        }
    }

    public function test_retired_feature_names_from_old_rows_are_never_advertised(): void
    {
        $plan = Plan::make(['slug' => 'scale', 'features' => ['Ekspor Laporan' => true, 'Manajemen Kas dan Shift' => true, 'Tanya AI tentang penjualanmu' => true]]);

        $this->assertSame(['Tanya AI tentang penjualanmu' => true], $plan->advertisedFeatures());
    }
}
