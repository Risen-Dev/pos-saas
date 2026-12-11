<?php

// app/Models/Tenant.php

namespace App\Models;

use App\Support\BusinessProfile;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'business_type',
        'business_modules',
        'slug',
        'email',
        'phone',
        'address',
        'img_logo',
        'status',
    ];

    protected $casts = ['business_modules' => 'array'];

    public function businessType(): string
    {
        return BusinessProfile::normalize($this->business_type);
    }

    public function businessModules(): array
    {
        return $this->business_modules ?? BusinessProfile::defaults($this->businessType());
    }

    /** True when the tenant has any of the given modules switched on. The single place module checks go through. */
    public function hasModule(string ...$modules): bool
    {
        return array_intersect($modules, $this->businessModules()) !== [];
    }

    /** @deprecated Use hasModule(). Kept so older call sites keep working. */
    public function hasBusinessModule(string $module): bool
    {
        return $this->hasModule($module);
    }

    public function catalogLabel(): string
    {
        return BusinessProfile::catalog($this->businessType());
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function suppliers()
    {
        return $this->hasMany(Supplier::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function getSetting($key, $default = null)
    {
        $setting = $this->settings()->where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    // =========================================================================
    // HELPER SUBSCRIPTION & PAKET
    // =========================================================================

    /**
     * Mendapatkan objek Plan yang sedang aktif digunakan tenant
     */
    public function currentPlan(): ?Plan
    {
        $activeSubscription = $this->subscriptions()
            ->where('status', 'active')->whereDate('start_date', '<=', today())
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->latest()
            ->first();

        return $activeSubscription ? $activeSubscription->plan : null;
    }

    /** Active packages allow daily operation without transaction quotas. */
    public function isTransactionLimitReached(): bool
    {
        return $this->currentPlan() === null;
    }
}
