<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SubscriptionTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('SubscriptionTestSeeder hanya boleh dijalankan pada environment local/testing.');
        }

        $password = (string) env('GROWPOS_SUBSCRIPTION_TEST_PASSWORD', '');
        if ($password === '') {
            throw new \RuntimeException('Set GROWPOS_SUBSCRIPTION_TEST_PASSWORD untuk akun uji paket.');
        }

        $this->call(PlanSeeder::class);

        foreach (
            [
                ['starter', 'starter', 'Pemilik Starter', 'starter@growpos.test', 'Toko Kelontong Starter', 'Kategori Starter', 'Produk Starter', 5],
                ['growth', 'growth', 'Pemilik Growth', 'growth@growpos.test', 'Kafe Kopi Growth', 'Kategori Growth', 'Espresso Base', 10],
                ['scale', 'scale', 'Pemilik Scale', 'scale@growpos.test', 'Resto Steak Scale Utama', 'Kategori Scale', 'Sirloin Premium', 15],
            ] as [$planSlug, $key, $ownerName, $email, $tenantName, $categoryName, $productNamePrefix, $count]
        ) {
            $plan = Plan::where('slug', $planSlug)->firstOrFail();
            $this->seedTenant($key, $ownerName, $email, $tenantName, $categoryName, $productNamePrefix, $count, $password, $plan);
        }

        $growthTenant = Tenant::where('slug', 'subscription-test-growth')->firstOrFail();
        Customer::updateOrCreate(
            ['tenant_id' => $growthTenant->id, 'name' => 'Budi Member Growth'],
            ['phone' => '081234567890', 'is_member' => true, 'points' => 150],
        );

        $this->command?->info('Seeder Uji Coba Paket Langganan Berhasil Dijalankan!');
    }

    private function seedTenant(
        string $key,
        string $ownerName,
        string $email,
        string $tenantName,
        string $categoryName,
        string $productNamePrefix,
        int $productCount,
        string $password,
        Plan $plan,
    ): void {
        $owner = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $ownerName,
                'password' => Hash::make($password),
                'role' => 'admin',
                'email_verified_at' => now(),
            ],
        );

        $tenant = Tenant::updateOrCreate(
            ['slug' => 'subscription-test-' . $key],
            [
                'user_id' => $owner->id,
                'name' => $tenantName,
                'email' => $email,
                'business_type' => $key === 'starter' ? 'Retail & Toko Kelontong' : ($key === 'growth' ? 'F&B Coffee Shop' : 'Restoran & Franchise Multi-Outlet'),
                'phone' => match ($key) {
                    'starter' => '081111111111',
                    'growth' => '082222222222',
                    default => '083333333333',
                },
                'address' => match ($key) {
                    'starter' => 'Jl. Starter No. 1, Jakarta',
                    'growth' => 'Jl. Growth No. 88, Bandung',
                    default => 'Jl. Scale Raya No. 99, Surabaya',
                },
            ],
        );

        $owner->update(['tenant_id' => $tenant->id]);

        Subscription::updateOrCreate(
            ['tenant_id' => $tenant->id, 'plan_id' => $plan->id],
            [
                'status' => 'active',
                'start_date' => today(),
                'end_date' => $plan->duration_days === null ? null : today()->addDays($plan->duration_days),
            ],
        );

        $this->seedTenantData($tenant->id, $categoryName, $productNamePrefix, $productCount);
    }

    private function seedTenantData(int $tenantId, string $categoryName, string $productNamePrefix, int $count): void
    {
        $category = Category::updateOrCreate(
            ['tenant_id' => $tenantId, 'name' => $categoryName],
            ['slug' => strtolower(str_replace(' ', '-', $categoryName)) . '-' . $tenantId],
        );

        for ($index = 1; $index <= $count; $index++) {
            Product::updateOrCreate(
                ['sku' => 'SUBTEST-' . $tenantId . '-' . str_pad((string) $index, 3, '0', STR_PAD_LEFT)],
                [
                    'tenant_id' => $tenantId,
                    'category_id' => $category->id,
                    'product_name' => "{$productNamePrefix} #{$index}",
                    'cost_price' => 10000 * $index,
                    'sell_price' => 15000 * $index,
                    'stock' => 50,
                ],
            );
        }
    }
}
