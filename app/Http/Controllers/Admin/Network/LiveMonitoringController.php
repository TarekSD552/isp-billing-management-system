<?php

namespace App\Http\Controllers\Admin\Network;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Services\MikroTik\HotspotService;
use App\Services\MikroTik\NetworkMonitoringService;
use App\Services\MikroTik\PPPoEService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LiveMonitoringController extends Controller
{
    public function __construct(
        protected NetworkMonitoringService $monitoringService,
        protected PPPoEService $pppoeService,
        protected HotspotService $hotspotService
    ) {}

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('network.view') || $user->hasPermission('network.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Network view permission required.');
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('network.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Network management permission required.');
    }

    /**
     * Display live network monitoring dashboard.
     */
    public function index(Request $request): View
    {
        $this->authorizeView();
        $summary = $this->monitoringService->getNetworkDashboardSummary();
        $routers = Router::active()->get();

        $selectedRouterId = $request->get('router_id', $routers->first()?->id);
        $selectedRouter = $selectedRouterId ? Router::find($selectedRouterId) : null;

        $interfaces = [];
        if ($selectedRouter) {
            $ifaceRes = $this->monitoringService->getInterfaces($selectedRouter);
            $interfaces = $ifaceRes['data'] ?? [];
        }

        $sessionTypeFilter = $request->get('type');
        $sessionSearch = $request->get('search');

        $filteredSessions = [];
        foreach ($summary['active_sessions'] as $session) {
            $name = $session['name'] ?? ($session['user'] ?? '');
            if ($sessionTypeFilter && ($session['type'] ?? '') !== $sessionTypeFilter) {
                continue;
            }
            if ($sessionSearch && ! str_contains(strtolower($name), strtolower($sessionSearch))) {
                continue;
            }
            $filteredSessions[] = $session;
        }

        return view('admin.network.monitoring.index', compact(
            'summary',
            'routers',
            'selectedRouter',
            'interfaces',
            'filteredSessions',
            'sessionTypeFilter',
            'sessionSearch'
        ));
    }

    /**
     * JSON endpoint for real-time interface traffic polling.
     */
    public function traffic(Request $request): JsonResponse
    {
        $this->authorizeView();
        $routerId = $request->get('router_id');
        $interface = $request->get('interface', 'ether1');

        if (! $routerId) {
            return response()->json(['success' => false, 'error' => 'Router ID is required.'], 400);
        }

        $router = Router::find($routerId);
        if (! $router) {
            return response()->json(['success' => false, 'error' => 'Router not found.'], 404);
        }

        $data = $this->monitoringService->monitorInterfaceTraffic($router, $interface);

        return response()->json($data);
    }

    /**
     * JSON endpoint for historical traffic graphs.
     */
    public function graph(Request $request): JsonResponse
    {
        $this->authorizeView();
        $routerId = $request->get('router_id') ? (int) $request->get('router_id') : null;
        $range = $request->get('range', 'today');

        $data = $this->monitoringService->getHistoricalTrafficData($routerId, $range);

        return response()->json($data);
    }

    /**
     * Disconnect an active session (PPPoE or Hotspot).
     */
    public function disconnectSession(Request $request): RedirectResponse
    {
        $this->authorizeManage();
        $validated = $request->validate([
            'router_id' => 'required|exists:routers,id',
            'username' => 'required|string',
            'type' => 'required|in:pppoe,hotspot',
        ]);

        $router = Router::findOrFail($validated['router_id']);

        if ($validated['type'] === 'pppoe') {
            $res = $this->pppoeService->disconnectSession($router, $validated['username']);
        } else {
            $res = $this->hotspotService->disconnectUser($router, $validated['username']);
        }

        if (! $res['success']) {
            return back()->with('error', 'Failed to disconnect: '.$res['error']);
        }

        return back()->with('success', "Session for '{$validated['username']}' disconnected.");
    }
}
