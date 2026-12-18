<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenancy\TenantControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    protected function authorizeStaff(): void
    {
        if (! auth()->user()->hasPermission('staff.manage') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Staff management requires staff.manage permission.');
        }
    }

    /**
     * Display a listing of staff and administrative users.
     */
    public function index(Request $request): View
    {
        $this->authorizeStaff();

        $query = User::with('roles')
            ->where('user_type', '!=', 'customer')
            ->when(tenant('id'), function ($q, $tid) {
                $q->where('tenant_id', $tid);
            });

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($userType = $request->input('user_type')) {
            $query->where('user_type', $userType);
        }

        $staffMembers = $query->latest('id')->paginate(15)->withQueryString();
        $adminRole = Role::where('slug', 'admin')->first();

        return view('admin.staff.index', compact('staffMembers', 'adminRole'));
    }

    /**
     * Show the form for creating a new staff member.
     */
    public function create(): View
    {
        $this->authorizeStaff();

        return view('admin.staff.create');
    }

    /**
     * Store a newly created staff member in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeStaff();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'user_type' => ['required', 'string', 'in:super_admin,admin,staff'],
            'status' => ['required', 'string', 'in:active,suspended'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        if (! app(TenantControlService::class)->canCreateResource('staff')) {
            return back()->withInput()->with('error', 'You have reached your subscription staff limit. Please upgrade your SaaS plan to add more staff members.');
        }

        if ($validated['user_type'] === 'super_admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Administrator can assign the Super Administrator role.');
        }

        $user = User::create([
            'tenant_id' => tenant('id'),
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'user_type' => $validated['user_type'],
            'status' => $validated['status'],
            'password' => Hash::make($validated['password']),
        ]);

        // Auto-assign normalized role based on 3-tier user_type
        $roleSlug = match ($validated['user_type']) {
            'super_admin' => 'super-admin',
            'admin' => 'admin',
            default => 'staff',
        };

        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->sync([$role->id]);
        }

        AuditLog::record('staff_created', $user, null, [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->user_type,
        ]);

        return redirect()->route('admin.staff.index')
            ->with('success', "Staff member '{$user->name}' registered successfully!");
    }

    /**
     * Show the form for editing the specified staff member.
     */
    public function edit(User $staff): View
    {
        $this->authorizeStaff();

        if (tenant('id')) {
            $currentTenantId = (int) tenant('id');
            $staffTenantId = (int) $staff->tenant_id;
            if ($staffTenantId !== $currentTenantId) {
                abort(404);
            }
        }

        if ($staff->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Administrator can edit a Super Administrator account.');
        }

        return view('admin.staff.edit', compact('staff'));
    }

    /**
     * Update the specified staff member in storage.
     */
    public function update(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeStaff();

        if (tenant('id')) {
            $currentTenantId = (int) tenant('id');
            $staffTenantId = (int) $staff->tenant_id;
            if ($staffTenantId !== $currentTenantId) {
                abort(404);
            }
        }

        if ($staff->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Administrator can modify a Super Administrator account.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($staff->id)],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'user_type' => ['required', 'string', 'in:super_admin,admin,staff'],
            'status' => ['required', 'string', 'in:active,suspended'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($validated['user_type'] === 'super_admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Administrator can promote an account to Super Administrator.');
        }

        // Self status-lockout prevention
        if ($staff->id === auth()->id() && $validated['status'] === 'suspended') {
            return back()->with('error', 'You cannot suspend your own active administrator account.');
        }

        // Accidental lockout prevention: protect the final Super Admin from demotion or suspension
        if ($staff->isSuperAdmin()) {
            $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
            $superAdminCount = User::where('tenant_id', $tenantId)
                ->whereIn('user_type', ['super_admin', 'tenant_owner', 'isp_owner'])
                ->count();
            if ($validated['user_type'] !== 'super_admin' && $superAdminCount <= 1) {
                return back()->with('error', 'Cannot demote the only remaining Super Administrator account.');
            }
            $activeSuperAdminCount = User::where('tenant_id', $tenantId)
                ->whereIn('user_type', ['super_admin', 'tenant_owner', 'isp_owner'])
                ->where('status', 'active')
                ->count();
            if ($validated['status'] === 'suspended' && $activeSuperAdminCount <= 1) {
                return back()->with('error', 'Cannot suspend the only active Super Administrator account.');
            }
        }

        $old = $staff->only(['name', 'username', 'email', 'user_type', 'status']);

        $staff->name = $validated['name'];
        $staff->username = strtolower(trim($validated['username']));
        $staff->email = $validated['email'] ?? null;
        $staff->phone = $validated['phone'] ?? null;
        $staff->user_type = $validated['user_type'];
        $staff->status = $validated['status'];

        if (! empty($validated['password'])) {
            $staff->password = Hash::make($validated['password']);
        }

        $staff->save();

        // Auto-assign normalized role based on 3-tier user_type
        $roleSlug = match ($validated['user_type']) {
            'super_admin' => 'super-admin',
            'admin' => 'admin',
            default => 'staff',
        };

        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $staff->roles()->sync([$role->id]);
        }

        AuditLog::record('staff_updated', $staff, $old, $staff->only(array_keys($old)));

        return redirect()->route('admin.staff.index')
            ->with('success', "Staff member '{$staff->name}' updated successfully!");
    }

    /**
     * Remove the specified staff member with protection checks.
     */
    public function destroy(User $staff): RedirectResponse
    {
        $this->authorizeStaff();

        if (tenant('id')) {
            $currentTenantId = (int) tenant('id');
            $staffTenantId = (int) $staff->tenant_id;
            if ($staffTenantId !== $currentTenantId) {
                abort(404);
            }
        }

        if ($staff->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account while logged in.');
        }

        if ($staff->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Administrator can delete a Super Administrator account.');
        }

        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $superAdminCount = User::where('tenant_id', $tenantId)
            ->whereIn('user_type', ['super_admin', 'tenant_owner', 'isp_owner'])
            ->count();
        if ($staff->isSuperAdmin() && $superAdminCount <= 1) {
            return back()->with('error', 'Cannot delete the only remaining Super Administrator account.');
        }

        $staffName = $staff->name;
        $staff->roles()->detach();
        $staff->delete();

        AuditLog::record('staff_deleted', null, ['name' => $staffName], null);

        return redirect()->route('admin.staff.index')
            ->with('success', "Staff account for '{$staffName}' was removed.");
    }
}
