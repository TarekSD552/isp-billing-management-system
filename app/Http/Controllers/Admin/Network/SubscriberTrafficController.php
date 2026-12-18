<?php

namespace App\Http\Controllers\Admin\Network;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\MikroTik\NetworkMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriberTrafficController extends Controller
{
    public function __construct(
        protected NetworkMonitoringService $monitoringService
    ) {}

    protected function authorizeCustomerTraffic(Customer $customer): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if ($user->tenant_id && $customer->tenant_id && (int) $user->tenant_id !== (int) $customer->tenant_id) {
            abort(404, 'Customer not found.');
        }

        if ($user->isSuperAdmin() || $user->hasPermission('network.view') || $user->hasPermission('network.manage') || $user->hasPermission('customers.view')) {
            return;
        }

        abort(403, 'Unauthorized. Customer or Network view permission required.');
    }

    protected function authorizeNetworkView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('network.view') || $user->hasPermission('network.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Network view permission required.');
    }

    /**
     * Return live download/upload bps for a specific subscriber.
     *
     * Route: GET /admin/network/subscriber-traffic/{customer}
     * Auth: admin middleware (defined in routes)
     *
     * Security: Uses Laravel model binding — customer must exist in database.
     * Never exposes another customer's data via username query params.
     * MikroTik credentials are NEVER included in the response.
     */
    public function show(Customer $customer): JsonResponse
    {
        $this->authorizeCustomerTraffic($customer);
        $data = $this->monitoringService->getSubscriberLiveTraffic($customer);

        // Strip any fields that could expose credentials
        unset($data['pppoe_password'], $data['router_password']);

        return response()->json([
            'success' => true,
            'customer_id' => $customer->id,
            'status' => $data['status'],
            'label' => $data['label'],
            'details' => $data['details'],
            'download_bps' => $data['download_bps'],
            'upload_bps' => $data['upload_bps'],
            'download_human' => $data['download_human'],
            'upload_human' => $data['upload_human'],
            'download_bytes' => $data['download_bytes'] ?? 0,
            'upload_bytes' => $data['upload_bytes'] ?? 0,
            'total_bytes' => $data['total_bytes'] ?? 0,
            'download_bytes_human' => $data['download_bytes_human'] ?? null,
            'upload_bytes_human' => $data['upload_bytes_human'] ?? null,
            'total_bytes_human' => $data['total_bytes_human'] ?? null,
            'session' => $data['session'],
            'router_name' => $data['router_name'] ?? null,
        ]);
    }

    /**
     * Return aggregate live traffic across all active routers for the dashboard.
     *
     * Route: GET /admin/network/aggregate-traffic
     * Auth: admin middleware
     *
     * Zero Fake Data: Returns real data from online routers only.
     * If no routers are online, returns structured zero/offline data.
     * MikroTik credentials are NEVER included in the response.
     */
    public function aggregate(Request $request): JsonResponse
    {
        $this->authorizeNetworkView();
        $data = $this->monitoringService->getAggregateRouterLiveTraffic();

        // Strip any sensitive fields from router items
        $routers = collect($data['routers'] ?? [])->map(function ($r) {
            unset($r['password'], $r['api_password']);

            return $r;
        })->values()->all();

        return response()->json([
            'success' => true,
            'status' => $data['status'],
            'total_download_bps' => $data['total_download_bps'],
            'total_upload_bps' => $data['total_upload_bps'],
            'total_download_human' => $data['total_download_human'],
            'total_upload_human' => $data['total_upload_human'],
            'routers' => $routers,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
