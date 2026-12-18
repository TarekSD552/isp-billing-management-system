<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Services\Tenancy\TenantControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformTenantControlController extends Controller
{
    public function __construct(
        protected TenantControlService $tenantControlService
    ) {}

    /**
     * Display Module & Feature Access control panel across ISP tenants.
     */
    public function modules(Request $request): View
    {
        $query = Tenant::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        $tenants = $query->orderBy('name')->paginate(15)->withQueryString();
        $supportedModules = $this->tenantControlService->getSupportedModules();

        // Attach enabled modules map
        $tenantsData = $tenants->through(function ($tenant) {
            $enabled = $this->tenantControlService->getTenantModules($tenant);

            return [
                'tenant' => $tenant,
                'enabled_modules' => $enabled,
            ];
        });

        return view('platform.tenant-control.modules', compact('tenants', 'tenantsData', 'supportedModules'));
    }

    /**
     * Update supported modules enabled for a specific ISP tenant.
     */
    public function updateModules(Request $request, Tenant $tenant): RedirectResponse
    {
        $rawModules = $request->input('modules', []);
        if (! is_array($rawModules)) {
            $rawModules = [];
        }

        $modules = [];
        if (array_is_list($rawModules)) {
            $modules = $rawModules;
        } else {
            foreach ($rawModules as $key => $val) {
                if ($val) {
                    $modules[] = $key;
                }
            }
        }

        $this->tenantControlService->setTenantModules($tenant, $modules);

        AuditLog::create([
            'user_id' => auth('platform')->id(),
            'event' => 'tenant_module_access_updated',
            'auditable_type' => Tenant::class,
            'auditable_id' => $tenant->id,
            'new_values' => [
                'tenant_name' => $tenant->name,
                'enabled_modules' => $modules,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'tenant_id' => $tenant->id,
        ]);

        return redirect()->route('platform.tenant-control.modules')->with('success', "Module access permissions updated successfully for {$tenant->name}.");
    }

    /**
     * Display Tenant Resource Limits and current live usage.
     */
    public function limits(Request $request): View
    {
        $query = Tenant::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        $tenants = $query->orderBy('name')->paginate(15)->withQueryString();

        $tenantsData = $tenants->through(function ($tenant) {
            return [
                'tenant' => $tenant,
                'limits' => $this->tenantControlService->getTenantLimits($tenant),
                'usage' => $this->tenantControlService->getTenantUsage($tenant),
            ];
        });

        return view('platform.tenant-control.limits', compact('tenants', 'tenantsData'));
    }

    /**
     * Update configured resource limits for a specific ISP tenant.
     */
    public function updateLimits(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'max_subscribers' => ['nullable', 'integer', 'min:0'],
            'max_staff' => ['nullable', 'integer', 'min:0'],
            'max_routers' => ['nullable', 'integer', 'min:0'],
            'max_areas' => ['nullable', 'integer', 'min:0'],
            'max_coverage_areas' => ['nullable', 'integer', 'min:0'],
        ]);

        if (isset($validated['max_coverage_areas']) && ! isset($validated['max_areas'])) {
            $validated['max_areas'] = $validated['max_coverage_areas'];
        }

        $this->tenantControlService->setTenantLimits($tenant, $validated);

        AuditLog::create([
            'user_id' => auth('platform')->id(),
            'event' => 'tenant_resource_limits_updated',
            'auditable_type' => Tenant::class,
            'auditable_id' => $tenant->id,
            'new_values' => [
                'tenant_name' => $tenant->name,
                'limits' => $validated,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'tenant_id' => $tenant->id,
        ]);

        return redirect()->route('platform.tenant-control.limits')->with('success', "Resource limits updated successfully for {$tenant->name}.");
    }
}
