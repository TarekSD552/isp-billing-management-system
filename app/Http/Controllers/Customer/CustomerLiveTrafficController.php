<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\MikroTik\NetworkMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class CustomerLiveTrafficController extends Controller
{
    public function __construct(
        protected NetworkMonitoringService $monitoringService
    ) {}

    /**
     * Return live download/upload speed for the authenticated customer ONLY.
     *
     * Route: GET /customer/live-traffic
     * Auth: customer middleware — only the logged-in subscriber can fetch their own data.
     *
     * Security: Never accepts a customer_id param from the request.
     * The customer is always resolved from the authenticated session.
     * MikroTik credentials are NEVER returned to the frontend.
     */
    public function show(): JsonResponse
    {
        $user = Auth::user();
        $customer = $user?->customer;

        if (! $customer) {
            return response()->json([
                'success' => false,
                'status' => 'not_configured',
                'label' => 'MikroTik Not Configured',
                'details' => 'No subscriber profile is linked to this account.',
                'download_bps' => 0,
                'upload_bps' => 0,
                'download_human' => '0 bps',
                'upload_human' => '0 bps',
                'session' => null,
            ]);
        }

        $data = $this->monitoringService->getSubscriberLiveTraffic($customer);

        // NEVER expose credentials or router internal data
        unset($data['pppoe_password'], $data['router_password']);

        return response()->json([
            'success' => true,
            'status' => $data['status'],
            'label' => $data['label'],
            'details' => $data['details'],
            'router_name' => $data['router_name'] ?? ($customer->router?->name ?? null),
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
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
