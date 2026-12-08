<?php

// app/Http/Controllers/ActivityLogController.php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:120',
            'action' => 'nullable|string|max:120',
        ]);
        $query = ActivityLog::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->with('user:id,name')
            ->latest('created_at')
            ->latest('id');

        if ($search = trim((string) ($filters['search'] ?? ''))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('action', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'));
            });
        }

        if ($action = trim((string) ($filters['action'] ?? ''))) {
            $query->where('action', $action);
        }

        $actions = ActivityLog::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereNotNull('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $logs = $query->paginate(30)->withQueryString();

        return view('activity-logs.index', compact('logs', 'actions'));
    }
}
