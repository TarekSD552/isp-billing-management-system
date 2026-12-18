<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Package;
use App\Models\User;
use App\Services\Installation\InstallationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstallationController extends Controller
{
    public function __construct(
        protected InstallationService $installationService
    ) {}

    /**
     * Authorize viewing installations (admins, support, technicians, staff with permission).
     */
    protected function authorizeInstallationView(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if (
            $user->isSuperAdmin()
            || $user->hasPermission('installations.manage')
            || $user->isTechnician()
        ) {
            return;
        }

        abort(403, 'Unauthorized. Access requires installations.manage permission.');
    }

    /**
     * Authorize administrative actions (create, edit, destroy).
     */
    protected function authorizeInstallationManage(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        // Technicians can only view and update status of their assigned orders, not configure or delete
        if ($user->isTechnician() && ! $user->isSuperAdmin() && ! $user->hasRole(['admin', 'administrator'])) {
            abort(403, 'Unauthorized. Only administrators can configure, edit, or delete installation orders.');
        }

        if (
            $user->isSuperAdmin()
            || $user->hasPermission('installations.manage')
        ) {
            return;
        }

        abort(403, 'Unauthorized. Field installation management requires installations.manage permission.');
    }

    /**
     * Display a listing of field installation orders.
     */
    public function index(Request $request): View
    {
        $this->authorizeInstallationView();

        $query = Installation::with(['customer', 'technician', 'area', 'package']);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('technician_id')) {
            $query->where('technician_id', $request->technician_id);
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('installation_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%");
                    });
            });
        }

        // If logged in as technician, show only their assigned installations unless admin/superAdmin
        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            $query->where('technician_id', auth()->id());
        }

        $installations = $query->latest('id')->paginate(15)->withQueryString();

        $technicians = User::where('status', 'active')
            ->where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->where('slug', 'technician');
                })->orWhereHas('technicianProfile', function ($tq) {
                    $tq->where('status', '!=', 'inactive');
                });
            })->orderBy('name')->get();

        $areas = Area::orderBy('name')->get();

        $baseCountQuery = Installation::query();
        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            $baseCountQuery->where('technician_id', auth()->id());
        }

        $counts = [
            'all' => (clone $baseCountQuery)->count(),
            'pending' => (clone $baseCountQuery)->where('status', 'pending')->count(),
            'scheduled' => (clone $baseCountQuery)->where('status', 'scheduled')->count(),
            'assigned' => (clone $baseCountQuery)->where('status', 'assigned')->count(),
            'in_progress' => (clone $baseCountQuery)->where('status', 'in_progress')->count(),
            'completed' => (clone $baseCountQuery)->where('status', 'completed')->count(),
            'cancelled' => (clone $baseCountQuery)->where('status', 'cancelled')->count(),
        ];

        return view('admin.installations.index', compact('installations', 'technicians', 'areas', 'counts'));
    }

    /**
     * Show form for booking a new field installation.
     */
    public function create(Request $request): View
    {
        $this->authorizeInstallationManage();

        $customers = Customer::orderBy('full_name')->get();
        $packages = Package::where('is_active', true)->orderBy('name')->get();
        $areas = Area::orderBy('name')->get();

        $technicians = User::where('status', 'active')
            ->where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->where('slug', 'technician');
                })->orWhereHas('technicianProfile', function ($tq) {
                    $tq->where('status', '!=', 'inactive');
                });
            })->orderBy('name')->get();

        $selectedCustomer = $request->filled('customer_id') ? Customer::find($request->customer_id) : null;

        return view('admin.installations.create', compact('customers', 'packages', 'areas', 'technicians', 'selectedCustomer'));
    }

    /**
     * Store newly created installation order.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeInstallationManage();

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'area_id' => 'nullable|exists:areas,id',
            'package_id' => 'nullable|exists:packages,id',
            'technician_id' => 'nullable|exists:users,id',
            'scheduled_date' => 'nullable|date',
            'installation_date' => 'nullable|date',
            'installation_charge' => 'nullable|numeric|min:0',
            'is_charge_collected' => 'nullable|boolean',
            'materials_used' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $installation = $this->installationService->createInstallation($validated, auth()->user());

        return redirect()->route('admin.installations.show', $installation)
            ->with('success', "Installation order {$installation->installation_code} created successfully.");
    }

    /**
     * Display installation order details.
     */
    public function show(Installation $installation): View
    {
        $this->authorizeInstallationView();

        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            if ($installation->technician_id !== auth()->id()) {
                abort(403, 'Unauthorized. This installation order is not assigned to you.');
            }
        }

        $installation->load(['customer.package', 'customer.area', 'technician', 'assigner', 'package', 'area', 'equipmentAssignments.item']);

        $technicians = User::where('status', 'active')
            ->where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->where('slug', 'technician');
                })->orWhereHas('technicianProfile', function ($tq) {
                    $tq->where('status', '!=', 'inactive');
                });
            })->orderBy('name')->get();

        return view('admin.installations.show', compact('installation', 'technicians'));
    }

    /**
     * Show form for editing installation order parameters.
     */
    public function edit(Installation $installation): View
    {
        $this->authorizeInstallationManage();

        $customers = Customer::orderBy('full_name')->get();
        $packages = Package::where('is_active', true)->orderBy('name')->get();
        $areas = Area::orderBy('name')->get();

        $technicians = User::where('status', 'active')
            ->where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->where('slug', 'technician');
                })->orWhereHas('technicianProfile', function ($tq) {
                    $tq->where('status', '!=', 'inactive');
                });
            })->orderBy('name')->get();

        return view('admin.installations.edit', compact('installation', 'customers', 'packages', 'areas', 'technicians'));
    }

    /**
     * Update installation order parameters.
     */
    public function update(Request $request, Installation $installation): RedirectResponse
    {
        $this->authorizeInstallationManage();

        $validated = $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'package_id' => 'nullable|exists:packages,id',
            'technician_id' => 'nullable|exists:users,id',
            'scheduled_date' => 'nullable|date',
            'installation_date' => 'nullable|date',
            'installation_charge' => 'nullable|numeric|min:0',
            'is_charge_collected' => 'nullable|boolean',
            'materials_used' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $installation->update($validated);

        AuditLog::record('installation.updated', "Updated installation order {$installation->installation_code}", $installation);

        return redirect()->route('admin.installations.show', $installation)
            ->with('success', "Installation order {$installation->installation_code} updated successfully.");
    }

    /**
     * Update installation status with state machine verification.
     */
    public function updateStatus(Request $request, Installation $installation): RedirectResponse
    {
        $this->authorizeInstallationView();

        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            if ($installation->technician_id !== auth()->id()) {
                abort(403, 'Unauthorized. This installation order is not assigned to you.');
            }
        }

        $request->validate([
            'status' => 'required|string|in:pending,scheduled,assigned,in_progress,completed,cancelled',
            'cancel_reason' => 'nullable|string',
            'materials_used' => 'nullable|string',
            'is_charge_collected' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        try {
            $this->installationService->updateStatus(
                $installation,
                $request->status,
                $request->only(['cancel_reason', 'materials_used', 'is_charge_collected', 'notes']),
                auth()->user()
            );

            return back()->with('success', 'Status updated to '.strtoupper($request->status));
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Safely delete an installation order with multi-layer data integrity guards.
     */
    public function destroy(Installation $installation): RedirectResponse
    {
        $this->authorizeInstallationManage();

        // 1. Guard against deleting completed installations (preserves historical ledger & records)
        if ($installation->status === 'completed') {
            return back()->with('error', 'Cannot delete a completed installation order. Completed records are permanently retained for subscriber history and accounting records.');
        }

        // 2. Guard against deleting installations with active equipment assignments
        if ($installation->equipmentAssignments()->where('status', 'active')->exists()) {
            return back()->with('error', 'Cannot delete installation order because active equipment is currently assigned to it. Unassign or return all equipment first.');
        }

        $code = $installation->installation_code;
        $installation->delete();

        AuditLog::record('installation.deleted', "Deleted installation order {$code}");

        return redirect()->route('admin.installations.index')
            ->with('success', "Installation order {$code} deleted.");
    }
}
