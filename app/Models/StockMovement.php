<?php

// app/Models/StockMovement.php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'operation_key', 'request_hash',
        'tenant_id',
        'product_id',
        'material_id',
        'user_id',
        'supplier_id', // new
        'purchase_price', // new
        'type',
        'quantity',
        'before_stock',
        'after_stock',
        'note',
        'reference_type',
        'reference_id',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    // Helper untuk label warna di view nanti
    public function getTypeLabelAttribute()
    {
        return [
            'stock_in' => 'Masuk',
            'stock_out' => 'Keluar',
            'sales' => 'Penjualan',
            'adjustment' => 'Penyesuaian',
            'return' => 'Retur',
        ][$this->type];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function getItemNameAttribute()
    {
        return $this->product_id ? $this->product->product_name : $this->material->name;
    }
}
