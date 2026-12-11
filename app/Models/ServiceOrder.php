<?php

// app/Models/ServiceOrder.php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceOrder extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'order_id',
        'service_status',
        'estimated_finish',
        'finished_at',
        'notes',
    ];

    protected $casts = [
        'estimated_finish' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function getServiceStatusAttribute($value): string
    {
        return match ($this->order?->service_status) {
            'queued' => 'received',
            'working' => $value === 'drying' ? 'drying' : 'washing',
            'ready' => 'finished',
            'completed' => 'picked_up',
            default => $value ?? 'received',
        };
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
