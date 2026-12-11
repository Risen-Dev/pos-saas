<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Support\PlanCatalog;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Starter gratis selamanya, Growth Rp99.000, Scale Rp399.000 per bulan (belum termasuk PPN).
     */
    public function run(): void
    {
        foreach (PlanCatalog::definitions() as $slug => $attributes) {
            Plan::updateOrCreate(['slug' => $slug], $attributes);
        }
    }
}
