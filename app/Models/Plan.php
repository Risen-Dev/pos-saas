<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'duration_days',
        'max_users',
        'max_products',
        'max_outlets',
        'features',
        'is_active',
        'is_public',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_days' => 'integer',
        'max_users' => 'integer',
        'max_products' => 'integer',
        'max_outlets' => 'integer',
        'features' => 'array',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
    ];

    /** Feature names from older seeds that no longer describe a real difference between plans. */
    private const RETIRED_FEATURES = [
        'Support 24/7 Chat', 'Account Manager Pribadi', 'Integrasi API Terbuka', '100 Transaksi / Bulan', 'CRM & Loyalitas',
        'Hingga 10 Outlet', 'Ekspor Laporan', 'Manajemen Kas dan Shift', 'Analitik AI Eksklusif', 'Analitik AI',
    ];

    /** The feature list shown on the landing and billing pages, driven by the plan row itself. */
    public function advertisedFeatures(): array
    {
        return array_diff_key($this->features ?? [], array_flip(self::RETIRED_FEATURES));
    }

    public function hasUnlimitedProducts(): bool
    {
        return $this->max_products === null;
    }

    /** Whether a catalog of $total items fits this plan. A null max_products means no limit. */
    public function allowsProducts(int $total): bool
    {
        return $this->hasUnlimitedProducts() || $total <= $this->max_products;
    }

    public function productLimitLabel(): string
    {
        return $this->hasUnlimitedProducts() ? 'Produk tanpa batas' : number_format($this->max_products, 0, ',', '.').' produk';
    }

    public function yearlyPrice(): int
    {
        return (int) round((float) $this->price * 10);
    }

    public function getDescriptionAttribute(?string $value): ?string
    {
        return $this->slug === 'scale' ? 'Untuk pemilik beberapa bisnis dengan tim yang lebih besar.' : $value;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
