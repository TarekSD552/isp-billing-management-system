<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenancy\TenantControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('staff.manage'))) {
            return;
        }

        abort(403, 'Unauthorized access to User Management.');
    }

    /**
     * Display a listing of system users across all roles and user types.
     */
    public function index(Request $request): View
    {
        $this->authorizeManage();

        $tenantId = tenant('id') ?? auth()->user()->tenant_id;
        // Internal staff directory MUST never display customer/subscriber accounts
        $query = User::with('roles')->where('user_type', '!=', 'customer')->orderByDesc('id');

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('user_type')) {
            if ($type !== 'customer') {
                $query->where('user_type', $type);
            }
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $users = $query->paginate(20)->withQueryString();

        $statsQuery = User::where('user_type', '!=', 'customer');
        if ($tenantId) {
            $statsQuery->where('tenant_id', $tenantId);
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'admins' => (clone $statsQuery)->whereIn('user_type', ['super_admin', 'admin', 'isp_owner', 'tenant_owner'])->count(),
            'staff' => (clone $statsQuery)->where('user_type', 'staff')->count(),
            'customers' => 0,
            'marketing' => (clone $statsQuery)->where('user_type', 'marketing')->count(),
        ];

        return view('admin.users.index', compact('users', 'stats'));
    }

    /**
     * Show form to create a new user.
     */
    public function create(): View
    {
        $this->authorizeManage();

        $roles = Role::orderBy('name')->get();

        return view('admin.users.create', compact('roles'));
    }

    /**
     * Store newly created user.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        if (! $request->filled('username')) {
            $base = Str::slug(explode('@', (string) $request->input('email', ''))[0] ?: $request->input('name', 'user'), '_');
            $request->merge(['username' => $base]);
        }

        if (! $request->filled('user_type')) {
            $userType = 'staff';
            if ($request->filled('role_id')) {
                $role = Role::find($request->input('role_id'));
                if ($role && str_contains(strtolower($role->name), 'admin')) {
                    $userType = 'admin';
                } elseif ($role && str_contains(strtolower($role->name), 'marketing')) {
                    $userType = 'marketing';
                }
            }
            $request->merge(['user_type' => $userType]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'user_type' => ['required', 'string', 'in:super_admin,admin,staff,technician,marketing'],
            'role_id' => ['nullable', 'exists:roles,id'],
            'status' => ['required', 'string', 'in:active,suspended,inactive'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        if (! app(TenantControlService::class)->canCreateResource('staff')) {
            return back()->withInput()->with('error', 'You have reached your subscription staff limit. Please upgrade your SaaS plan to add more staff members.');
        }

        if ($validated['user_type'] === 'super_admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Administrator can assign the Super Administrator role.');
        }

        $tenantId = tenant('id') ?? auth()->user()->tenant_id;

        $user = User::create([
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'user_type' => $validated['user_type'],
            'status' => $validated['status'],
            'password' => Hash::make($validated['password']),
        ]);

        if (! empty($validated['role_id'])) {
            $user->roles()->sync([$validated['role_id']]);
        }

        AuditLog::record('user_account_created', "Created {$user->user_type} account for {$user->name} ({$user->email})", $user);

        return redirect()->route('admin.users.index')
            ->with('success', "User account {$user->name} created successfully.");
    }

    /**
     * Show dedicated Marketing Users & Campaign Promoters view.
     */
    public function marketingUsers(Request $request): View
    {
        $this->authorizeManage();

        $tenantId = tenant('id') ?? auth()->user()->tenant_id;
        $query = User::where('user_type', 'marketing')->orderBy('name');

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $marketingUsers = $query->paginate(15)->withQueryString();

        $marketersBase = User::where('user_type', 'marketing');
        if ($tenantId) {
            $marketersBase->where('tenant_id', $tenantId);
        }

        $stats = [
            'total_marketers' => (clone $marketersBase)->count(),
            'active_marketers' => (clone $marketersBase)->where('status', 'active')->count(),
            'total_promoters' => (clone $marketersBase)->count(),
            'active_promoters' => (clone $marketersBase)->where('status', 'active')->count(),
            'total_subscribers' => Customer::count(),
        ];

        return view('admin.users.marketing', compact('marketingUsers', 'stats'));
    }
}
