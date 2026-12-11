<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * December 2026 pricing: Starter free (2 users, 300 products), Growth Rp99.000 (unlimited products),
 * Scale Rp399.000 (15 users, 5 businesses). Only the three public plan rows change. Subscriptions keep
 * their plan_id and dates, and paid invoices keep the amount that was charged.
 */
return new class extends Migration
{
    private array $plans = [
        'starter' => [
            'name' => 'Starter',
            'description' => 'Untuk warung dan UMKM yang baru mulai. Gratis selamanya.',
            'price' => 0,
            'duration_days' => null,
            'max_users' => 2,
            'max_products' => 300,
            'max_outlets' => 1,
            'features' => [
                'Kasir, termasuk saat offline' => true,
                'Stok, pelanggan & bon' => true,
                'Kas & shift kasir' => true,
                'Laporan penjualan, laba kotor & ekspor' => true,
                'QRIS & transfer manual' => true,
                'QRIS otomatis' => false,
                'Member & poin loyalitas' => false,
            ],
            'is_active' => true,
            'is_public' => true,
        ],
        'growth' => [
            'name' => 'Growth',
            'description' => 'Untuk toko yang mulai ramai dan butuh pembayaran QRIS otomatis.',
            'price' => 99000,
            'duration_days' => 30,
            'max_users' => 5,
            'max_products' => null,
            'max_outlets' => 2,
            'features' => [
                'Semua fitur Starter' => true,
                'QRIS otomatis, langsung tercatat lunas' => true,
                'Member & poin loyalitas' => true,
                'Tanya AI' => false,
            ],
            'is_active' => true,
            'is_public' => true,
        ],
        'scale' => [
            'name' => 'Scale',
            'description' => 'Untuk pemilik beberapa bisnis dengan tim yang lebih besar.',
            'price' => 399000,
            'duration_days' => 30,
            'max_users' => 15,
            'max_products' => null,
            'max_outlets' => 5,
            'features' => [
                'Semua fitur Growth' => true,
                'Tanya AI tentang penjualanmu' => true,
                'Prioritas dukungan' => true,
            ],
            'is_active' => true,
            'is_public' => true,
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }
        Schema::table('plans', fn (Blueprint $table) => $table->integer('max_products')->nullable()->default(100)->change());

        foreach ($this->plans as $slug => $attributes) {
            $attributes['features'] = json_encode($attributes['features']);
            DB::table('plans')->where('slug', $slug)->update($attributes + ['updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }
        $previous = [
            'starter' => ['price' => 0, 'max_users' => 1, 'max_products' => 100, 'max_outlets' => 1],
            'growth' => ['price' => 149000, 'max_users' => 5, 'max_products' => 1000, 'max_outlets' => 2],
            'scale' => ['price' => 499000, 'max_users' => 20, 'max_products' => 5000, 'max_outlets' => 10],
        ];
        foreach ($previous as $slug => $attributes) {
            DB::table('plans')->where('slug', $slug)->update($attributes);
        }
        DB::table('plans')->whereNull('max_products')->update(['max_products' => 5000]);
        Schema::table('plans', fn (Blueprint $table) => $table->integer('max_products')->nullable(false)->default(100)->change());
    }
};
