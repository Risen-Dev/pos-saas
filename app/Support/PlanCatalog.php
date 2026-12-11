<?php

namespace App\Support;

/** The public plans GrowPOS sells. Prices are monthly, in rupiah, before PPN; yearly = 10x monthly. */
final class PlanCatalog
{
    public static function definitions(): array
    {
        return [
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
                    'QRIS toko sendiri (gratis) & transfer manual' => true,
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
    }
}
