<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\PackageChangeRequest;
use App\Models\Router;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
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
     * Display a listing of packages.
     */
    public function index(Request $request): View
    {
        $this->authorizePermission('packages.manage');

        $query = Package::withCount('customers');

        if ($search = trim($request->input('search', ''))) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('mikrotik_profile', 'like', "%{$search}%");
        }

        if ($request->has('status') && $request->input('status') !== '') {
            $query->where('is_active', (bool) $request->input('status'));
        }

        $packages = $query->orderBy('price')->paginate(15)->withQueryString();

        return view('admin.packages.index', compact('packages'));
    }

    /**
     * Show the form for creating a new package.
     */
    public function create(): View
    {
        $this->authorizePermission('packages.manage');

        return view('admin.packages.create');
    }

    /**
     * Store a newly created package in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizePermission('packages.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:packages,name'],
            'speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'upload_speed_mbps' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0'],
            'mikrotik_profile' => ['nullable', 'string', 'max:100'],
            'billing_type' => ['required', 'string', 'in:monthly,daily'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $package = Package::create([
            'name' => $validated['name'],
            'speed_mbps' => $validated['speed_mbps'],
            'upload_speed_mbps' => $validated['upload_speed_mbps'] ?? $validated['speed_mbps'],
            'price' => $validated['price'],
            'mikrotik_profile' => $validated['mikrotik_profile'] ?? null,
            'billing_type' => $validated['billing_type'],
            'validity_days' => $validated['validity_days'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('package_created', $package, null, [
            'name' => $package->name,
            'speed' => $package->speed_mbps,
            'price' => $package->price,
        ]);

        return redirect()->route('admin.packages.index')
            ->with('success', "Package '{$package->name}' created successfully!");
    }

    /**
     * Display the specified package details and assigned subscriber roster.
     */
    public function show(Package $package): View
    {
        $this->authorizePermission('packages.manage');

        $package->loadCount('customers');
        $customers = $package->customers()
            ->with(['area', 'user', 'router'])
            ->orderBy('full_name')
            ->paginate(15);

        $pendingRequestsCount = PackageChangeRequest::where('requested_package_id', $package->id)
            ->where('status', 'pending')
            ->count();

        $onlineRoutersCount = Router::online()->count();

        return view('admin.packages.show', compact('package', 'customers', 'pendingRequestsCount', 'onlineRoutersCount'));
    }

    /**
     * Show the form for editing the specified package.
     */
    public function edit(Package $package): View
    {
        $this->authorizePermission('packages.manage');

        $package->loadCount('customers');

        return view('admin.packages.edit', compact('package'));
    }

    /**
     * Update the specified package in storage.
     */
    public function update(Request $request, Package $package): RedirectResponse
    {
        $this->authorizePermission('packages.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('packages', 'name')->ignore($package->id)],
            'speed_mbps' => ['required', 'integer', 'min:1', 'max:10000'],
            'upload_speed_mbps' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0'],
            'mikrotik_profile' => ['nullable', 'string', 'max:100'],
            'billing_type' => ['required', 'string', 'in:monthly,daily'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $package->only(['name', 'speed_mbps', 'price', 'is_active']);

        $package->update([
            'name' => $validated['name'],
            'speed_mbps' => $validated['speed_mbps'],
            'upload_speed_mbps' => $validated['upload_speed_mbps'] ?? $validated['speed_mbps'],
            'price' => $validated['price'],
            'mikrotik_profile' => $validated['mikrotik_profile'] ?? null,
            'billing_type' => $validated['billing_type'],
            'validity_days' => $validated['validity_days'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('package_updated', $package, $old, $package->only(array_keys($old)));

        return redirect()->route('admin.packages.index')
            ->with('success', "Package '{$package->name}' updated successfully!");
    }

    /**
     * Remove the specified package from storage with safety check.
     */
    public function destroy(Package $package): RedirectResponse
    {
        $this->authorizePermission('packages.manage');

        $customerCount = $package->customers()->count();
        if ($customerCount > 0) {
            return back()->with('error', "Cannot delete package '{$package->name}': {$customerCount} subscriber(s) are currently assigned to this package. Please reassign them first.");
        }

        $pendingRequestCount = PackageChangeRequest::where('requested_package_id', $package->id)
            ->where('status', 'pending')
            ->count();
        if ($pendingRequestCount > 0) {
            return back()->with('error', "Cannot delete package '{$package->name}': {$pendingRequestCount} pending subscriber change request(s) are targeting this package. Please review those requests first.");
        }

        $packageName = $package->name;
        $package->delete();

        AuditLog::record('package_deleted', null, ['name' => $packageName], null);

        return redirect()->route('admin.packages.index')
            ->with('success', "Package '{$packageName}' was successfully removed.");
    }
}
