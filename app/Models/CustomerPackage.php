<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CustomerPackage extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'customer_id', 'package_product_id', 'service_product_id', 'order_id', 'order_item_id', 'name', 'sessions_total', 'sessions_left', 'session_value', 'status'];

    protected $casts = ['sessions_total' => 'integer', 'sessions_left' => 'integer', 'session_value' => 'float'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function service()
    {
        return $this->belongsTo(Product::class, 'service_product_id');
    }
}
