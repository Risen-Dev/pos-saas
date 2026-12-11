<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

/**
 * One place that writes the tenant activity log. Records the signed-in user when there is one,
 * and the system (user_id null) for webhooks and scheduled jobs.
 */
class AuditTrail
{
    public function record(string $action, string $description, ?int $tenantId = null, ?int $userId = null): void
    {
        $user = Auth::user();
        $tenantId ??= $user?->tenant_id;
        if (! $tenantId) {
            return;
        }

        ActivityLog::withoutGlobalScopes()->create([
            'tenant_id' => $tenantId,
            'user_id' => $userId ?? $user?->id,
            'action' => $action,
            'description' => mb_substr($description, 0, 2000),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    public static function rupiah(mixed $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
