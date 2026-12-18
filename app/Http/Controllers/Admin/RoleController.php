<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    protected function authorizeRoles(): void
    {
        if (! auth()->user()->hasPermission('staff.manage') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Role and permission management requires staff.manage permission.');
        }
    }

    /**
     * Display a listing of roles.
     */
    public function index(): View
    {
        $this->authorizeRoles();

        $roles = Role::whereIn('slug', ['super-admin', 'admin', 'staff'])
            ->withCount(['users', 'permissions'])
            ->orderByRaw("CASE slug WHEN 'super-admin' THEN 1 WHEN 'admin' THEN 2 WHEN 'staff' THEN 3 ELSE 4 END")
            ->get();

        return view('admin.roles.index', compact('roles'));
    }

    /**
     * Show the form for editing role permissions.
     */
    public function edit(Role $role): View
    {
        $this->authorizeRoles();

        if ($role->slug === 'super-admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Administrator can view or modify the Super Administrator role.');
        }

        if ($role->slug === 'staff') {
            abort(403, 'The Staff role is fixed as View Only and its permissions cannot be modified.');
        }

        $role->load('permissions');
        $allPermissions = Permission::all()->groupBy('group');

        return view('admin.roles.edit', compact('role', 'allPermissions'));
    }

    /**
     * Update permissions assigned to the role.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeRoles();

        if ($role->slug === 'super-admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Administrator can modify the Super Administrator role.');
        }

        if ($role->slug === 'staff') {
            abort(403, 'The Staff role is fixed as View Only and its permissions cannot be modified.');
        }

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $role->update([
            'description' => $validated['description'] ?? $role->description,
        ]);

        // Super-admin role always retains all system permissions
        if ($role->slug === 'super-admin') {
            $role->permissions()->sync(Permission::all()->pluck('id')->toArray());
        } elseif ($role->slug === 'staff') {
            // Staff role is strictly View Only (cannot assign create, edit, delete, or manage permissions)
            $viewPermIds = Permission::whereIn('id', $validated['permissions'] ?? [])
                ->where('slug', 'like', '%.view')
                ->pluck('id')
                ->toArray();
            $role->permissions()->sync($viewPermIds);
        } else {
            $role->permissions()->sync($validated['permissions'] ?? []);
        }

        AuditLog::record('role_permissions_updated', $role, null, [
            'role' => $role->name,
            'permissions_count' => count($validated['permissions'] ?? []),
        ]);

        return redirect()->route('admin.roles.index')
            ->with('success', "Permissions for role '{$role->name}' updated successfully!");
    }

    /**
     * Show form to create a new administrative role.
     */
    public function create(): View
    {
        $this->authorizeRoles();

        $allPermissions = Permission::all()->groupBy('group');

        return view('admin.roles.create', compact('allPermissions'));
    }

    /**
     * Store a newly created role.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRoles();

        if ($request->has('permissions') && is_array($request->input('permissions'))) {
            $mappedIds = [];
            foreach ($request->input('permissions') as $perm) {
                if (is_numeric($perm)) {
                    $mappedIds[] = (int) $perm;
                } else {
                    $pModel = Permission::where('name', $perm)->orWhere('slug', $perm)->first();
                    if ($pModel) {
                        $mappedIds[] = $pModel->id;
                    }
                }
            }
            $request->merge(['permissions' => array_values(array_unique($mappedIds))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $slug = Str::slug($validated['name']);

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        if (! empty($validated['permissions'])) {
            $role->permissions()->sync($validated['permissions']);
        }

        AuditLog::record('role_created', "Created role {$role->name}", $role);

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$role->name}' created successfully.");
    }

    /**
     * Comprehensive system permissions catalog and assignment matrix.
     */
    public function permissions(): View
    {
        $this->authorizeRoles();

        $allPermissions = Permission::all()->groupBy('group');
        $roles = Role::with('permissions')->get();

        return view('admin.roles.permissions', compact('allPermissions', 'roles'));
    }
}
