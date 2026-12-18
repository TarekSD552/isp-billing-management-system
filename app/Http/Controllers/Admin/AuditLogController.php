<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    protected function authorizeAudit(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('staff.manage') || $user->hasPermission('audit.view'))) {
            return;
        }

        abort(403, 'Unauthorized. Access to audit trail requires administrative privileges.');
    }

    /**
     * Display a listing of system audit logs with filters and search.
     */
    public function index(Request $request): View
    {
        $this->authorizeAudit();

        $query = AuditLog::with(['user:id,name,email']);

        // Search
        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('event', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('auditable_type', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by event or action
        if ($event = ($request->input('event') ?? $request->input('action'))) {
            $query->where('event', $event);
        }

        // Filter by user
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        // Filter by entity type
        if ($auditableType = $request->input('auditable_type')) {
            $query->where('auditable_type', $auditableType);
        }

        // Filter by date range
        if ($from = $request->input('from')) {
            $query->where('created_at', '>=', $from.' 00:00:00');
        }
        if ($to = $request->input('to')) {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }

        $logs = $query->latest('id')->paginate(25)->withQueryString();

        $stats = [
            'total_events' => AuditLog::count(),
            'today_events' => AuditLog::where('created_at', '>=', now()->startOfDay())->count(),
            'active_actors' => AuditLog::whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            'security_events' => AuditLog::where(function ($q) {
                $q->where('event', 'like', '%delet%')
                    ->orWhere('event', 'like', '%reboot%')
                    ->orWhere('event', 'like', '%restore%')
                    ->orWhere('event', 'like', '%password%')
                    ->orWhere('event', 'like', '%settings%');
            })->count(),
        ];

        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $users = User::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->whereHas('roles')
                    ->orWhereIn('user_type', ['super_admin', 'admin', 'tenant_owner', 'isp_owner']);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        if ($users->isEmpty()) {
            $users = User::where('tenant_id', $tenantId)->orderBy('name')->get(['id', 'name', 'email']);
        }

        $events = AuditLog::select('event')->distinct()->pluck('event');
        $actions = $events;

        $auditableTypes = AuditLog::whereNotNull('auditable_type')
            ->select('auditable_type')
            ->distinct()
            ->pluck('auditable_type');

        return view('admin.audit-logs.index', compact('logs', 'users', 'events', 'actions', 'stats', 'auditableTypes'));
    }

    /**
     * Display detailed view of a single audit log entry.
     */
    public function show(AuditLog $auditLog): View
    {
        $this->authorizeAudit();

        $auditLog->load(['user.roles']);
        $log = $auditLog;

        return view('admin.audit-logs.show', compact('auditLog', 'log'));
    }
}
