<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformUser;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformAuditLogController extends Controller
{
    /**
     * Display Platform Audit Logs with filtering and search.
     */
    public function index(Request $request): View
    {
        $platformUserIds = PlatformUser::pluck('id')->toArray();

        $query = AuditLog::withoutGlobalScopes()
            ->with(['user'])
            ->where(function ($q) use ($platformUserIds) {
                // Platform user actions OR platform-level events
                $q->whereNull('tenant_id')
                    ->orWhereIn('user_id', $platformUserIds)
                    ->orWhere('event', 'like', 'platform%')
                    ->orWhere('event', 'like', 'tenant%')
                    ->orWhere('event', 'like', 'subscription%');
            });

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('event', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('new_values', 'like', "%{$search}%")
                    ->orWhere('old_values', 'like', "%{$search}%");
            });
        }

        if ($event = $request->input('event')) {
            $query->where('event', $event);
        }

        if ($tenantId = $request->input('tenant_id')) {
            $query->where('tenant_id', $tenantId);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->latest('id')->paginate(20)->withQueryString();

        $events = AuditLog::withoutGlobalScopes()
            ->where(function ($q) use ($platformUserIds) {
                $q->whereNull('tenant_id')
                    ->orWhereIn('user_id', $platformUserIds)
                    ->orWhere('event', 'like', 'platform%')
                    ->orWhere('event', 'like', 'tenant%')
                    ->orWhere('event', 'like', 'subscription%');
            })
            ->distinct()
            ->pluck('event')
            ->filter()
            ->values();

        $tenants = Tenant::orderBy('name')->get();

        return view('platform.audit-logs.index', compact('logs', 'events', 'tenants'));
    }
}
