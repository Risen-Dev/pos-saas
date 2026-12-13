<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Berjalan di environment apa pun.
     */
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            GrowPosDemoSeeder::class,
            GrowPosQaSeeder::class,
        ]);

        // Butuh password eksplisit; dilewati bila belum di-set.
        if (env('GROWPOS_SUBSCRIPTION_TEST_PASSWORD')) {
            $this->call(SubscriptionTestSeeder::class);
        }
    }
}
