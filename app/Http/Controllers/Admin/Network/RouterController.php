<?php

namespace App\Http\Controllers\Admin\Network;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Router;
use App\Services\MikroTik\NetworkMonitoringService;
use App\Services\MikroTik\ProfileMappingService;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\Tenancy\TenantControlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RouterController extends Controller
{
    public function __construct(
        protected RouterConnectionService $connectionService,
        protected NetworkMonitoringService $monitoringService,
        protected ProfileMappingService $mappingService
    ) {}

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isSuperAdmin() && ! $user->hasPermission('network.manage')) {
            abort(403, 'Unauthorized. Network management permission required.');
        }
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isSuperAdmin() && ! $user->hasPermission('network.view') && ! $user->hasPermission('network.manage')) {
            abort(403, 'Unauthorized. Network view permission required.');
        }
    }

    /**
     * Display a listing of configured MikroTik routers.
     */
    public function index(Request $request)
    {
        $this->authorizeView();

        $query = Router::with(['area'])->withCount('customers')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('identity', 'like', "%{$search}%");
            });
        }

        $routers = $query->paginate(15)->withQueryString();

        $totalCount = Router::count();
        $onlineCount = Router::online()->count();
        $offlineCount = Router::where('status', 'offline')->count();

        return view('admin.network.routers.index', compact(
            'routers',
            'totalCount',
            'onlineCount',
            'offlineCount'
        ));
    }

    /**
     * Show form for adding a new router.
     */
    public function create()
    {
        $this->authorizeManage();

        $areas = Area::where('is_active', true)->orderBy('name')->get();

        return view('admin.network.routers.create', compact('areas'));
    }

    /**
     * Store a new router.
     */
    public function store(Request $request)
    {
        $this->authorizeManage();

        if (! app(TenantControlService::class)->canCreateResource('router')) {
            return back()->withInput()->with('error', 'You have reached your subscription router limit. Please upgrade your SaaS plan to add more routers.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('routers', 'name')->where(fn ($q) => $q->when(tenant('id'), fn ($q2, $tid) => $q2->where('tenant_id', $tid)))],
            'ip_address' => ['required', 'string', 'max:100'],
            'api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'api_ssl_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'remote_management_url' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (empty($value)) {
                        return;
                    }
                    $parsed = parse_url($value);
                    if (! $parsed || empty($parsed['scheme']) || ! in_array(strtolower($parsed['scheme']), ['http', 'https'], true) || empty($parsed['host'])) {
                        $fail('The '.$attribute.' must be a valid HTTP or HTTPS URL (e.g. https://router.example.com:8443).');
                    }
                },
            ],
            'use_ssl' => ['nullable', 'boolean'],
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:1'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['use_ssl'] = $request->boolean('use_ssl');
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['api_ssl_port'] = $validated['api_ssl_port'] ?? 8729;

        $router = Router::create($validated);

        // Attempt initial connection test
        $test = $this->connectionService->testConnection($router);

        AuditLog::log(
            'create_router',
            'Router',
            $router->id,
            null,
            ['name' => $router->name, 'ip' => $router->ip_address],
            "Configured MikroTik router {$router->name} ({$router->ip_address})",
            auth()->id()
        );

        $msg = "Router '{$router->name}' added successfully.";
        if ($test['success']) {
            $msg .= " Connection established to {$test['details']['identity']} (RouterOS {$test['details']['version']}).";
        } else {
            $msg .= " Warning: Initial connection test failed: {$test['message']}";
        }

        return redirect()->route('admin.routers.show', $router)
            ->with($test['success'] ? 'success' : 'warning', $msg);
    }

    /**
     * Display router hardware telemetry, interfaces, and status.
     */
    public function show(Router $router)
    {
        $this->authorizeView();

        $router->load(['area', 'customers']);

        $telemetry = $this->connectionService->getHardwareTelemetry($router);

        // Fetch real interfaces from router
        $interfaces = $this->monitoringService->getInterfaces($router)['data'] ?? [];

        $profilesWithMappings = $this->mappingService->getProfilesWithMappings($router);
        $availablePackages = Package::where('is_active', true)->orderBy('price')->get();

        return view('admin.network.routers.show', compact('router', 'interfaces', 'telemetry', 'profilesWithMappings', 'availablePackages'));
    }

    /**
     * Real-time hardware telemetry JSON endpoint.
     */
    public function telemetry(Request $request, ?Router $router = null): JsonResponse
    {
        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $targetRouter = $router;
        if ($targetRouter && $tenantId && (int) $targetRouter->tenant_id !== (int) $tenantId) {
            $targetRouter = null;
        }

        if (! $targetRouter && $request->filled('router_id')) {
            $targetRouter = Router::active()->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->find($request->get('router_id'));
        }

        if (! $targetRouter) {
            $targetRouter = Router::active()->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->first();
        }
        if (! $targetRouter) {
            return response()->json([
                'success' => false,
                'message' => 'No active router configured.',
                'telemetry' => null,
            ]);
        }

        $force = $request->boolean('refresh', false);
        $telemetry = $this->connectionService->getHardwareTelemetry($targetRouter, $force);

        return response()->json([
            'success' => true,
            'router' => [
                'id' => $targetRouter->id,
                'name' => $targetRouter->name,
                'status' => $targetRouter->status,
            ],
            'telemetry' => $telemetry,
        ]);
    }

    /**
     * Show form for editing router configuration.
     */
    public function edit(Router $router)
    {
        $this->authorizeManage();

        $areas = Area::where('is_active', true)->orderBy('name')->get();

        return view('admin.network.routers.edit', compact('router', 'areas'));
    }

    /**
     * Update router configuration.
     */
    public function update(Request $request, Router $router)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('routers', 'name')->ignore($router->id)->where(fn ($q) => $q->when(tenant('id'), fn ($q2, $tid) => $q2->where('tenant_id', $tid)))],
            'ip_address' => ['required', 'string', 'max:100'],
            'api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'api_ssl_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'remote_management_url' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (empty($value)) {
                        return;
                    }
                    $parsed = parse_url($value);
                    if (! $parsed || empty($parsed['scheme']) || ! in_array(strtolower($parsed['scheme']), ['http', 'https'], true) || empty($parsed['host'])) {
                        $fail('The '.$attribute.' must be a valid HTTP or HTTPS URL (e.g. https://router.example.com:8443).');
                    }
                },
            ],
            'use_ssl' => ['nullable', 'boolean'],
            'username' => ['required', 'string', 'max:100'],
            'password' => ['nullable', 'string', 'min:1'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['use_ssl'] = $request->boolean('use_ssl');
        $validated['is_active'] = $request->boolean('is_active');

        // Only update password if provided
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $router->update($validated);

        // Test connection with updated credentials
        $test = $this->connectionService->testConnection($router);

        AuditLog::log(
            'update_router',
            'Router',
            $router->id,
            null,
            ['name' => $router->name, 'ip' => $router->ip_address],
            "Updated configuration for router {$router->name}",
            auth()->id()
        );

        return redirect()->route('admin.routers.show', $router)
            ->with('success', "Router '{$router->name}' updated successfully.");
    }

    /**
     * Test connection to a router.
     */
    public function testConnection(Router $router)
    {
        $this->authorizeManage();

        $result = $this->connectionService->testConnection($router);

        if (request()->wantsJson()) {
            return response()->json($result);
        }

        return back()->with(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );
    }

    /**
     * Reboot router remotely.
     */
    public function reboot(Router $router)
    {
        if (! auth()->user()->hasPermission('network.reboot')) {
            abort(403, 'Unauthorized to execute router reboots.');
        }

        $result = $this->connectionService->rebootRouter($router, auth()->id());

        return back()->with(
            $result['success'] ? 'warning' : 'error',
            $result['message']
        );
    }

    /**
     * Delete router.
     */
    public function destroy(Router $router)
    {
        $this->authorizeManage();

        if ($router->customers()->count() > 0) {
            return back()->with('error', "Cannot delete router '{$router->name}' because it has active subscribers mapped to it.");
        }

        $name = $router->name;
        $router->delete();

        AuditLog::log(
            'delete_router',
            'Router',
            null,
            ['name' => $name],
            null,
            "Deleted router {$name}",
            auth()->id()
        );

        return redirect()->route('admin.routers.index')
            ->with('success', "Router '{$name}' was deleted successfully.");
    }
}
