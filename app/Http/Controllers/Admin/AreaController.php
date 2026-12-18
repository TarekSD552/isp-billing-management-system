<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Router;
use App\Services\Tenancy\TenantControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AreaController extends Controller
{
    protected function authorizePermission(string $permission): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission($permission))) {
            return;
        }

        abort(403, "Unauthorized. You do not have the [{$permission}] permission to perform this action.");
    }

    /**
     * Display a listing of coverage areas.
     */
    public function index(Request $request): View
    {
        $this->authorizePermission('areas.manage');

        $query = Area::with(['parent'])->withCount([
            'customers',
            'customers as active_customers_count' => fn ($q) => $q->where('status', 'active'),
            'customers as expired_customers_count' => fn ($q) => $q->where('status', 'expired'),
            'children',
            'routers',
            'olts',
        ]);

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if (in_array($status, ['active', 'inactive'], true)) {
                $query->where('status', $status);
            }
        }

        if ($parentId = $request->input('parent_id')) {
            if ($parentId === 'primary') {
                $query->whereNull('parent_id');
            } elseif (is_numeric($parentId)) {
                $query->where('parent_id', (int) $parentId);
            }
        }

        $areas = $query->orderBy('name')->paginate(15)->withQueryString();

        $stats = [
            'total_areas' => Area::count(),
            'active_areas' => Area::where('status', 'active')->count(),
            'total_subscribers' => Customer::whereNotNull('area_id')->count(),
            'assigned_routers' => Router::whereNotNull('area_id')->count(),
        ];

        $parentAreas = Area::whereNull('parent_id')->orderBy('name')->get();

        return view('admin.areas.index', compact('areas', 'stats', 'parentAreas'));
    }

    /**
     * Display detailed specifications, subscriber roster, and infrastructure for an area.
     */
    public function show(Area $area, Request $request): View
    {
        $this->authorizePermission('areas.manage');

        $area->load([
            'parent',
            'children' => fn ($q) => $q->withCount('customers'),
            'routers',
            'olts',
            'technicians.user',
        ]);

        $area->loadCount([
            'customers',
            'customers as active_customers_count' => fn ($q) => $q->where('status', 'active'),
            'customers as expired_customers_count' => fn ($q) => $q->where('status', 'expired'),
            'customers as suspended_customers_count' => fn ($q) => $q->where('status', 'suspended'),
            'routers',
            'olts',
            'technicians',
            'children',
        ]);

        $subscribersQuery = $area->customers()->with(['package'])->latest('id');

        if ($custSearch = trim($request->input('subscriber_search', ''))) {
            $subscribersQuery->where(function ($q) use ($custSearch) {
                $q->where('full_name', 'like', "%{$custSearch}%")
                    ->orWhere('name', 'like', "%{$custSearch}%")
                    ->orWhere('customer_code', 'like', "%{$custSearch}%")
                    ->orWhere('phone', 'like', "%{$custSearch}%")
                    ->orWhere('alt_phone', 'like', "%{$custSearch}%")
                    ->orWhere('pppoe_username', 'like', "%{$custSearch}%");
            });
        }

        if ($custStatus = $request->input('subscriber_status')) {
            if (in_array($custStatus, ['active', 'expired', 'suspended', 'inactive'], true)) {
                $subscribersQuery->where('status', $custStatus);
            }
        }

        $subscribers = $subscribersQuery->paginate(10, ['*'], 'subscribers_page')->withQueryString();

        return view('admin.areas.show', compact('area', 'subscribers'));
    }

    /**
     * Show the form for creating a new area.
     */
    public function create(): View
    {
        $this->authorizePermission('areas.manage');

        $parentAreas = Area::where('status', 'active')->orderBy('name')->get();

        return view('admin.areas.create', compact('parentAreas'));
    }

    /**
     * Store a newly created area in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizePermission('areas.manage');

        if (! app(TenantControlService::class)->canCreateResource('area')) {
            return back()->withInput()->with('error', 'You have reached your subscription area limit. Please upgrade your SaaS plan to add more coverage areas.');
        }

        if ($request->has('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }

        $tenantId = auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('areas', 'code')->where(fn ($q) => $tenantId ? $q->where('tenant_id', $tenantId) : $q->whereNull('tenant_id')),
            ],
            'parent_id' => [
                'nullable',
                Rule::exists('areas', 'id')->where(fn ($q) => $tenantId ? $q->where('tenant_id', $tenantId) : $q),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ]);

        $area = Area::create($validated);

        AuditLog::record('area_created', $area, null, [
            'name' => $area->name,
            'code' => $area->code,
            'status' => $area->status,
        ]);

        return redirect()->route('admin.areas.index')
            ->with('success', "Coverage area '{$area->name}' ({$area->code}) created successfully!");
    }

    /**
     * Show the form for editing the specified area.
     */
    public function edit(Area $area): View
    {
        $this->authorizePermission('areas.manage');

        $area->loadCount(['customers', 'children', 'routers', 'olts', 'pops']);

        // Exclude self and all descendants to prevent cyclic parent loops
        $disallowedIds = array_merge([$area->id], $area->allDescendantIds());
        $parentAreas = Area::whereNotIn('id', $disallowedIds)->orderBy('name')->get();

        return view('admin.areas.edit', compact('area', 'parentAreas'));
    }

    /**
     * Update the specified area in storage.
     */
    public function update(Request $request, Area $area): RedirectResponse
    {
        $this->authorizePermission('areas.manage');

        if ($request->has('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }

        $tenantId = auth()->user()?->tenant_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('areas', 'code')->ignore($area->id)->where(fn ($q) => $tenantId ? $q->where('tenant_id', $tenantId) : $q->whereNull('tenant_id')),
            ],
            'parent_id' => [
                'nullable',
                Rule::exists('areas', 'id')->where(fn ($q) => $tenantId ? $q->where('tenant_id', $tenantId) : $q),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ]);

        // Circular parent check
        if (! empty($validated['parent_id'])) {
            $disallowedIds = array_merge([$area->id], $area->allDescendantIds());
            if (in_array((int) $validated['parent_id'], $disallowedIds, true)) {
                return back()->withInput()->withErrors([
                    'parent_id' => 'Cannot assign self or a sub-area as the parent zone.',
                ]);
            }
        }

        $old = $area->only(['name', 'code', 'parent_id', 'status', 'description']);
        $area->update($validated);

        AuditLog::record('area_updated', $area, $old, $area->only(array_keys($old)));

        return redirect()->route('admin.areas.index')
            ->with('success', "Coverage area '{$area->name}' updated successfully!");
    }

    /**
     * Remove the specified area with comprehensive safety checks.
     */
    public function destroy(Area $area): RedirectResponse
    {
        $this->authorizePermission('areas.manage');

        $customerCount = $area->customers()->count();
        if ($customerCount > 0) {
            AuditLog::record('area_delete_blocked', "Attempted to delete coverage area {$area->name} but blocked due to {$customerCount} subscriber(s)", $area);

            return back()->with('error', "Cannot delete area '{$area->name}': {$customerCount} subscriber(s) are currently located in this zone. Please reassign them first.");
        }

        $childCount = $area->children()->count();
        if ($childCount > 0) {
            AuditLog::record('area_delete_blocked', "Attempted to delete coverage area {$area->name} but blocked due to {$childCount} sub-area(s)", $area);

            return back()->with('error', "Cannot delete area '{$area->name}': {$childCount} sub-area(s) are linked to this zone. Please reassign or delete them first.");
        }

        $routerCount = $area->routers()->count();
        if ($routerCount > 0) {
            AuditLog::record('area_delete_blocked', "Attempted to delete coverage area {$area->name} but blocked due to {$routerCount} network router(s)", $area);

            return back()->with('error', "Cannot delete area '{$area->name}': {$routerCount} network router(s) are assigned to this zone. Please reassign them first.");
        }

        $oltCount = $area->olts()->count();
        if ($oltCount > 0) {
            AuditLog::record('area_delete_blocked', "Attempted to delete coverage area {$area->name} but blocked due to {$oltCount} OLT device(s)", $area);

            return back()->with('error', "Cannot delete area '{$area->name}': {$oltCount} OLT device(s) are assigned to this zone. Please reassign them first.");
        }

        $popCount = $area->pops()->count();
        if ($popCount > 0) {
            AuditLog::record('area_delete_blocked', "Attempted to delete coverage area {$area->name} but blocked due to {$popCount} POP infrastructure node(s)", $area);

            return back()->with('error', "Cannot delete area '{$area->name}': {$popCount} Point of Presence (POP) infrastructure node(s) are linked to this zone. Please reassign them first.");
        }

        $onuCount = $area->onus()->count();
        if ($onuCount > 0) {
            AuditLog::record('area_delete_blocked', "Attempted to delete coverage area {$area->name} but blocked due to {$onuCount} ONU device(s)", $area);

            return back()->with('error', "Cannot delete area '{$area->name}': {$onuCount} active customer ONU device(s) are assigned to this zone. Please reassign them first.");
        }

        $technicianCount = $area->technicians()->count();
        if ($technicianCount > 0) {
            AuditLog::record('area_delete_blocked', "Attempted to delete coverage area {$area->name} but blocked due to {$technicianCount} field technician(s)", $area);

            return back()->with('error', "Cannot delete area '{$area->name}': {$technicianCount} field technician(s) are assigned to this zone. Please reassign them first.");
        }

        $activeInstallations = $area->installations()->whereIn('status', ['pending', 'scheduled', 'in_progress'])->count();
        if ($activeInstallations > 0) {
            AuditLog::record('area_delete_blocked', "Attempted to delete coverage area {$area->name} but blocked due to {$activeInstallations} active installation task(s)", $area);

            return back()->with('error', "Cannot delete area '{$area->name}': {$activeInstallations} active installation task(s) are scheduled in this zone.");
        }

        $areaName = $area->name;
        $areaCode = $area->code;
        $area->delete();

        AuditLog::record('area_deleted', null, [
            'name' => $areaName,
            'code' => $areaCode,
            'description' => "Deleted coverage area {$areaName} ({$areaCode})",
        ], null);

        return redirect()->route('admin.areas.index')
            ->with('success', "Coverage area '{$areaName}' ({$areaCode}) was successfully deleted.");
    }
}
