<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Package;
use App\Models\Router;
use App\Models\User;
use App\Services\Dashboard\DashboardService;
use App\Services\MikroTik\PPPoEService;
use App\Services\MikroTik\RouterConnectionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService,
        protected RouterConnectionService $connectionService,
        protected PPPoEService $pppoeService
    ) {}

    /**
     * Display the Admin Core dashboard with verified live metrics and real analytics.
     */
    public function index(Request $request): View
    {
        $now = Carbon::now('Asia/Dhaka');

        // 1. Real Customer Statistics
        $customerStats = $this->dashboardService->getCustomerMetrics($now);

        // 2. Real Billing & Financial Statistics
        $billingStats = $this->dashboardService->getBillingMetrics($now);

        // 3. Real Network & Hardware Infrastructure Statistics
        $networkStats = $this->dashboardService->getNetworkSummary();

        // 4. Real Visual Analytics Datasets
        $chartData = $this->dashboardService->getChartData($now);

        // 5. Recent Multi-Dimensional Activity Feeds
        $recentActivities = $this->dashboardService->getRecentActivities();

        // System entity totals
        $totalPackages = Package::where('is_active', true)->count();
        $totalAreas = Area::where('is_active', true)->count();
        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $totalStaff = User::whereIn('user_type', ['super_admin', 'admin', 'staff', 'technician', 'tenant_owner', 'isp_owner'])
            ->where('tenant_id', $tenantId)
            ->count();

        // Router status array format for backward compatibility
        $routerStatus = [
            'configured' => $networkStats['total_routers'] > 0,
            'status' => $networkStats['router_status_label'],
            'message' => $networkStats['router_message'],
            'active_sessions' => $networkStats['total_online'],
            'total_routers' => $networkStats['total_routers'],
            'online_routers' => $networkStats['online_routers'],
            'offline_routers' => $networkStats['offline_routers'],
        ];

        // Legacy compatibility variables to preserve existing Blade templates & tests
        $totalCustomers = $customerStats['total'];
        $activeCustomers = $customerStats['active'];
        $expiredCustomers = $customerStats['expired'];
        $suspendedCustomers = $customerStats['suspended'];
        $pendingCustomers = $customerStats['pending'];
        $newCustomersThisMonth = $customerStats['new_this_month'];

        $todayCollections = $billingStats['today_collection'];
        $monthCollections = $billingStats['monthly_collection'];
        $totalOutstandingDue = $billingStats['total_due'];
        $pendingPaymentsCount = $billingStats['pending_payments'];

        $areaStats = $chartData['areas'];
        $packageStats = $chartData['packages'];
        $recentCustomers = $recentActivities['new_customers'];
        $recentPayments = $recentActivities['recent_payments'];
        $recentAudits = $recentActivities['staff_activities'];
        $openComplaintsCount = $customerStats['open_complaints'];
        $dueCustomersCount = $customerStats['due_customers'];

        // 6. Real System & Automation Health Statuses
        $systemHealth = $this->dashboardService->getSystemHealth();

        // 7. Comprehensive Actionable Attention Metrics
        $attentionMetrics = $this->dashboardService->getAttentionMetrics();
        $pendingInstallationsCount = $attentionMetrics['pending_installations'];
        $lowStockCount = $attentionMetrics['low_stock_items'];
        $failedBackupsCount = $attentionMetrics['failed_backups'];

        // 8. Real MikroTik Hardware Telemetry & PPPoE Subscribers Interface
        $routers = Router::active()->get();
        $selectedRouterId = $request->get('router_id');
        $selectedRouter = $selectedRouterId
            ? $routers->firstWhere('id', (int) $selectedRouterId)
            : $routers->first();

        // 4 Real MikroTik Hardware Telemetry Cards (CPU, Memory, Uptime, Temperature)
        $hardwareTelemetry = $this->connectionService->getHardwareTelemetry($selectedRouter);

        // PPPoE Subscribers Management Data (Zero backend logic duplication)
        $search = $request->get('search');
        $statusFilter = $request->get('status');
        $secrets = [];
        $apiError = null;
        $activeCount = 0;
        $disabledCount = 0;
        $onlineCount = 0;

        if ($selectedRouter) {
            $res = $this->pppoeService->getSecrets($selectedRouter, $search);
            if ($res['success']) {
                $rawList = $res['data'];
                foreach ($rawList as $item) {
                    if ($item['is_online']) {
                        $onlineCount++;
                    }
                    if ($item['disabled']) {
                        $disabledCount++;
                    } else {
                        $activeCount++;
                    }

                    if ($statusFilter === 'online' && ! $item['is_online']) {
                        continue;
                    }
                    if ($statusFilter === 'offline' && $item['is_online']) {
                        continue;
                    }
                    if ($statusFilter === 'disabled' && ! $item['disabled']) {
                        continue;
                    }
                    if ($statusFilter === 'active' && $item['disabled']) {
                        continue;
                    }

                    $secrets[] = $item;
                }
            } else {
                $apiError = $res['error'] ?? 'Unable to connect to router';
            }
        }

        return view('admin.dashboard', compact(
            'customerStats',
            'billingStats',
            'networkStats',
            'chartData',
            'recentActivities',
            'systemHealth',
            'attentionMetrics',
            'pendingInstallationsCount',
            'lowStockCount',
            'failedBackupsCount',
            'totalCustomers',
            'activeCustomers',
            'expiredCustomers',
            'suspendedCustomers',
            'pendingCustomers',
            'newCustomersThisMonth',
            'totalPackages',
            'totalAreas',
            'totalStaff',
            'areaStats',
            'packageStats',
            'recentCustomers',
            'recentAudits',
            'routerStatus',
            'todayCollections',
            'monthCollections',
            'totalOutstandingDue',
            'pendingPaymentsCount',
            'recentPayments',
            'openComplaintsCount',
            'dueCustomersCount',
            'routers',
            'selectedRouter',
            'hardwareTelemetry',
            'secrets',
            'apiError',
            'search',
            'statusFilter',
            'activeCount',
            'disabledCount',
            'onlineCount'
        ));
    }

    /**
     * Transition from Rongdhonu.net ISP Admin to Platform Owner portal.
     * Enforces strict authorization and keeps authentication separate.
     */
    public function switchToPlatform(Request $request): RedirectResponse
    {
        $user = auth()->user();

        if (! $user || (int) ($user->tenant_id ?? 0) !== 1 || $user->user_type !== 'super_admin') {
            abort(403, 'Unauthorized access to SaaS Master Platform.');
        }

        // Cleanly terminate active sessions so fresh explicit authentication is required
        auth('web')->logout();
        auth('platform')->logout();

        return redirect()->route('platform.login')
            ->with('info', __('navigation.platform_login_notice') ?: 'Please sign in with your Platform Owner credentials to access SaaS Master.');
    }
}
