<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;

/**
 * Aktifkan paket gratis (harga 0) untuk bisnis pertama pemilik baru,
 * agar onboarding langsung masuk ke aplikasi tanpa memilih paket manual.
 */
class FreePlanActivator
{
    public function freePlan(): ?Plan
    {
        return Plan::where('is_active', true)
            ->where('is_public', true)
            ->where('price', 0)
            ->orderBy('id')
            ->first();
    }

    public function activate(Tenant $tenant): ?Subscription
    {
        $hasActive = $tenant->subscriptions()
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->exists();
        if ($hasActive) {
            return null;
        }

        $plan = $this->freePlan();
        if (! $plan) {
            return null;
        }

        return Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'start_date' => today(),
            'end_date' => $plan->duration_days ? today()->addDays($plan->duration_days) : null,
        ]);
    }
}
