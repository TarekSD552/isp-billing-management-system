<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Services\MikroTik\CustomerUsageService;
use App\Services\MikroTik\PPPoEService;
use App\Services\MikroTik\RouterConnectionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerUsageController extends Controller
{
    public function __construct(
        protected PPPoEService $pppoeService,
        protected RouterConnectionService $connectionService,
        protected CustomerUsageService $usageService
    ) {}

    /**
     * Show subscriber's actual bandwidth, active session, and persistent historical usage metrics.
     * Strictly protected against IDOR: always scoped to the authenticated customer.
     * ZERO FAKE DATA: Returns real database aggregates and live telemetry from MikroTik.
     */
    public function index(Request $request): View
    {
        $customer = Auth::user()->customer;
        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $customer->load(['package', 'router']);

        // 1. Month Filter Selection (defaults to current month YYYY-MM)
        $selectedMonth = $request->query('month', Carbon::now(CustomerUsageService::TIMEZONE)->format('Y-m'));
        $parts = explode('-', $selectedMonth);
        if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            $year = (int) $parts[0];
            $month = (int) $parts[1];
        } else {
            $year = (int) Carbon::now(CustomerUsageService::TIMEZONE)->year;
            $month = (int) Carbon::now(CustomerUsageService::TIMEZONE)->month;
            $selectedMonth = sprintf('%04d-%02d', $year, $month);
        }

        // 2. Persistent Usage Metrics
        $todayUsage = $this->usageService->getTodayUsage($customer);
        $currentMonthUsage = $this->usageService->getCurrentMonthUsage($customer);
        $selectedMonthUsage = ($selectedMonth === Carbon::now(CustomerUsageService::TIMEZONE)->format('Y-m'))
            ? $currentMonthUsage
            : $this->usageService->getMonthlyUsage($customer, $year, $month);

        $dailyUsages = $this->usageService->getDailyUsageForMonth($customer, $year, $month);
        $dailyChartData = $this->usageService->getDailyUsageChartData($customer, $year, $month);
        $availableMonths = $this->usageService->getAvailableMonths($customer);

        // 3. Live Active Session Telemetry (Existing RouterOS query)
        $usageData = null;
        $isLive = false;

        $router = $customer->router;
        if (! $router && $customer->area_id) {
            $router = Router::where('area_id', $customer->area_id)
                ->when($customer->tenant_id, fn ($q) => $q->where('tenant_id', $customer->tenant_id))
                ->first();
        }
        if (! $router && $customer->tenant_id) {
            $router = Router::active()
                ->where('tenant_id', $customer->tenant_id)
                ->first();
        }

        if ($router && ! empty($customer->pppoe_username)) {
            $sessions = $this->pppoeService->getActiveSessions($router)['data'] ?? [];
            foreach ($sessions as $session) {
                if (($session['name'] ?? '') === $customer->pppoe_username) {
                    $isLive = true;
                    $client = $this->connectionService->getClient($router);

                    $rxBytes = null;
                    $txBytes = null;

                    if ($client) {
                        try {
                            $interfaceName = "<pppoe-{$customer->pppoe_username}>";
                            $intResp = $client->comm('/interface/print', [
                                '?name' => $interfaceName,
                            ]);
                            if (! empty($intResp['data'][0])) {
                                $rxBytes = $intResp['data'][0]['rx-byte'] ?? null;
                                $txBytes = $intResp['data'][0]['tx-byte'] ?? null;
                            }
                        } catch (\Exception $e) {
                            // Suppress interface lookup error gracefully
                        }
                    }

                    $usageData = [
                        'ip_address' => $session['address'] ?? 'N/A',
                        'mac_address' => $session['caller-id'] ?? 'N/A',
                        'uptime' => $session['uptime'] ?? 'N/A',
                        'service' => $session['service'] ?? 'pppoe',
                        'rx_bytes' => $rxBytes ? (int) $rxBytes : null,
                        'tx_bytes' => $txBytes ? (int) $txBytes : null,
                        'router_name' => $router->name,
                    ];
                    break;
                }
            }
        }

        return view('customer.usage.index', compact(
            'customer',
            'usageData',
            'isLive',
            'todayUsage',
            'currentMonthUsage',
            'selectedMonthUsage',
            'dailyUsages',
            'dailyChartData',
            'availableMonths',
            'selectedMonth'
        ));
    }
}
