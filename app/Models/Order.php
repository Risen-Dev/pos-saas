<?php

// app/Models/Order.php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'payment_reference', 'payment_verified_at', 'payment_verified_by',
        'payment_attention', 'service_due_at',
        'points_awarded', 'points_redeemed', 'loyalty_discount', 'loyalty_program_type', 'stamp_minimum_purchase', 'stamps_awarded', 'stamps_redeemed', 'cash_tracked', 'cancellation_reason', 'cancelled_by', 'cancelled_at',
        'tenant_id',
        'shift_id',
        'checkout_key', 'request_hash', 'qr_url', 'kitchen_status', 'sold_at', 'offline_synced_at', 'price_adjustment',
        'withdrawal_status',
        'service_status', 'assigned_user_id', 'exchange_from_order_id',
        'customer_id',
        'user_id',
        'order_type',
        'invoice_number',
        'table_number',
        'subtotal',
        'discount',
        'tax',
        'service_charge',
        'debt_due_date',
        'grand_total',
        'payment_status',
        'payment_method',
        'paid_amount',
        'change_amount',
        'order_status',
        'note',
    ];

    protected $casts = ['debt_due_date' => 'date', 'sold_at' => 'datetime', 'service_due_at' => 'datetime', 'offline_synced_at' => 'datetime'];

    /** QRIS payments that are still unpaid and need a manual status check. */
    public function scopeNeedsPaymentReview($query)
    {
        return $query->where('payment_method', 'midtrans')->where('payment_status', 'unpaid')
            ->where(fn ($q) => $q->where('payment_attention', true)->orWhere('order_status', 'pending'));
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function loyaltyStampTransactions()
    {
        return $this->hasMany(LoyaltyStampTransaction::class);
    }
}
