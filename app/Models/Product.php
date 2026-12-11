<?php

// app/Models/Product.php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'base_unit', 'allow_fraction', 'price_tiers', 'group_prices',
        'requires_preparation',
        'tenant_id',
        'category_id',
        'sku',
        'barcode',
        'product_name',
        'type',
        'duration_minutes',
        'commission_percent',
        'package_service_id',
        'package_sessions',
        'image',
        'cost_price',
        'sell_price',
        'stock',
        'manage_stock',
        'min_stock',
        'desc',
        'is_active',
    ];

    protected $casts = [
        'allow_fraction' => 'boolean',
        'price_tiers' => 'array',
        'group_prices' => 'array',
        'is_active' => 'boolean',
        'requires_preparation' => 'boolean',
        'manage_stock' => 'boolean',
    ];

    // protected static function booted()
    // {
    //     static::addGlobalScope('tenant', function ($builder) {
    //         if (auth()->check()) {
    //             // Hanya ambil produk milik tenant yang sedang aktif login
    //             $builder->where('tenant_id', auth()->user()->tenant_id);
    //         }
    //     });

    //     // Otomatis isi tenant_id saat membuat produk baru
    //     static::creating(function ($product) {
    //         if (auth()->check()) {
    //             $product->tenant_id = auth()->user()->tenant_id;
    //         }
    //     });
    // }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function units()
    {
        return $this->hasMany(ProductUnit::class);
    }

    /** Harga khusus untuk grup pelanggan (mis. Reseller); null bila tidak ada. */
    public function groupPrice(?string $group): ?int
    {
        if (! $group) {
            return null;
        }
        $row = collect($this->group_prices ?? [])->first(fn ($row) => is_array($row) && isset($row['group'], $row['price']) && mb_strtolower(trim($row['group'])) === mb_strtolower(trim($group)));

        return $row ? (int) $row['price'] : null;
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    // app/Models/Product.php

    public function inventory()
    {
        return $this->hasOne(Inventory::class);
    }

    public function discounts(): BelongsToMany
    {
        // Parameter kedua adalah nama tabel pivot yang kita buat di migration
        return $this->belongsToMany(Discount::class, 'discount_product');
    }

    public function addons()
    {
        return $this->hasMany(ProductAddon::class);
    }

    public function materials()
    {
        return $this->belongsToMany(Material::class, 'product_material')->withPivot('quantity');
    }
}
