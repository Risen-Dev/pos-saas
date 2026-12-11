<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['scheduled' => 'Terjadwal', 'done' => 'Selesai', 'cancelled' => 'Batal', 'no_show' => 'Tidak datang'];

    protected $fillable = ['tenant_id', 'customer_id', 'customer_name', 'customer_phone', 'product_id', 'staff_id', 'starts_at', 'status', 'notes', 'order_id'];

    protected $casts = ['starts_at' => 'datetime'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function endsAt()
    {
        return $this->starts_at->copy()->addMinutes($this->product?->duration_minutes ?: 30);
    }
}
