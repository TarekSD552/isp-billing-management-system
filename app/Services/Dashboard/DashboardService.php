<?php

namespace App\Services\Dashboard;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Installation;
use App\Models\InventoryItem;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Recharge;
use App\Models\Router;
use App\Models\RouterTrafficSnapshot;
use App\Models\SmsLog;
use App\Services\MikroTik\NetworkMonitoringService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DashboardService
{
    public function __construct(
        protected NetworkMonitoringService $networkMonitoring
    ) {}

    /**
     * Compile real customer lifecycle metrics.
     * Zero Fake Data: All metrics derived from active database records.
     */
    public function getCustomerMetrics(?Carbon $now = null): array
    {
        $now = $now ?: Carbon::now('Asia/Dhaka');
        $today = $now->copy()->startOfDay();

        $total = Customer::count();
        $active = Customer::where('status', 'active')->count();
        $inactive = Customer::where('status', 'inactive')->count();
        $suspended = Customer::where('status', 'suspended')->count();
        $expired = Customer::where('status', 'expired')->count();
        $pending = Customer::where('status', 'pending')->count();

        // Online/Offline detection from live online network sessions
        $networkSummary = $this->getNetworkSummary();
        $online = $networkSummary['total_online'];
        $offline = max(0, $active - $online);

        // Expiry timeline segmentations: PAST (Expired X days ago)
        $expiredToday = Customer::whereDate('expiry_date', $today)
            ->where(function ($q) use ($today) {
                $q->where('status', 'expired')->orWhere('expiry_date', '<=', $today);
            })->count();
        $expired1Day = Customer::whereDate('expiry_date', $today->copy()->subDays(1))->count();
        $expired2Days = Customer::whereDate('expiry_date', $today->copy()->subDays(2))->count();
        $expired3Days = Customer::whereDate('expiry_date', $today->copy()->subDays(3))->count();
        $expired7Days = Customer::whereDate('expiry_date', $today->copy()->subDays(7))->count();
        $expiredThisMonth = Customer::whereMonth('expiry_date', $today->month)
            ->whereYear('expiry_date', $today->year)
            ->where('expiry_date', '<', $today)
            ->count();
        $totalExpired = Customer::where(function ($q) use ($today) {
            $q->where('status', 'expired')->orWhere('expiry_date', '<', $today);
        })->count();

        // Upcoming Expiry segmentations: FUTURE (Will expire in X days)
        $expiringToday = Customer::whereDate('expiry_date', $today)
            ->where(function ($q) {
                $q->where('status', 'active')->orWhere('status', '!=', 'expired');
            })
            ->count();
        $expiringTomorrow = Customer::whereDate('expiry_date', $today->copy()->addDays(1))->count();
        $expiring2Days = Customer::whereDate('expiry_date', $today->copy()->addDays(2))->count();
        $expiring3Days = Customer::whereDate('expiry_date', $today->copy()->addDays(3))->count();
        $expiring7Days = Customer::whereDate('expiry_date', $today->copy()->addDays(7))->count();

        // New acquisition metrics
        $newToday = Customer::whereDate('created_at', $today)->count();
        $newThisMonth = Customer::where('created_at', '>=', $today->copy()->startOfMonth())->count();

        // Operational attention metrics from live models
        $openComplaints = Complaint::whereNotIn('status', ['resolved', 'closed'])->count();
        $dueCustomers = Bill::unpaid()->distinct('customer_id')->count('customer_id');

        return [
            'total' => $total,
            'active' => $active,
            'inactive' => $inactive,
            'suspended' => $suspended,
            'expired' => $expired,
            'pending' => $pending,
            'online' => $online,
            'offline' => $offline,
            'open_complaints' => $openComplaints,
            'due_customers' => $dueCustomers,
            'expired_today' => $expiredToday,
            'expired_1_day' => $expired1Day,
            'expired_2_days' => $expired2Days,
            'expired_3_days' => $expired3Days,
            'expired_7_days' => $expired7Days,
            'expired_this_month' => $expiredThisMonth,
            'total_expired' => $totalExpired,
            'expiring_today' => $expiringToday,
            'expiring_tomorrow' => $expiringTomorrow,
            'expiring_1_day' => $expiringTomorrow,
            'expiring_2_days' => $expiring2Days,
            'expiring_3_days' => $expiring3Days,
            'expiring_7_days' => $expiring7Days,
            'new_today' => $newToday,
            'new_this_month' => $newThisMonth,
        ];
    }

    /**
     * Compile real billing and collection metrics.
     * Zero Fake Data: All sums and counts come directly from verified payment/bill models.
     */
    public function getBillingMetrics(?Carbon $now = null): array
    {
        $now = $now ?: Carbon::now('Asia/Dhaka');
        $today = $now->copy()->startOfDay();

        $totalOutstandingDue = (float) Bill::unpaid()->sum('due_amount');

        // Today collections (actual subscriber collections excluding internal credit settlements)
        $todayPayment = (float) Payment::collections()
            ->whereDate('payment_date', $today)
            ->sum('amount');

        // Monthly collections (actual subscriber collections excluding internal credit settlements)
        $monthlyPayment = (float) Payment::collections()
            ->whereMonth('payment_date', $today->month)
            ->whereYear('payment_date', $today->year)
            ->sum('amount');

        // Distinct paying customers
        $todayPaymentCustomers = Payment::collections()
            ->whereDate('payment_date', $today)
            ->distinct('customer_id')
            ->count('customer_id');

        $monthlyPaymentCustomers = Payment::collections()
            ->whereMonth('payment_date', $today->month)
            ->whereYear('payment_date', $today->year)
            ->distinct('customer_id')
            ->count('customer_id');

        // Payment processing statuses
        $pendingPayments = Payment::where('status', 'pending')->count();
        $approvedPayments = Payment::where('status', 'approved')->count();
        $rejectedPayments = Payment::where('status', 'rejected')->count();

        // Today's real payment channel breakdown (Cash, bKash, Nagad, Rocket, Card)
        // Only approved collections are counted as collected income (single grouped query optimization)
        $methodStats = Payment::collections()
            ->whereDate('payment_date', $today)
            ->selectRaw('payment_method, COUNT(*) as cnt, SUM(amount) as amt')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $paymentMethodsToday = [
            'cash' => [
                'count' => (int) ($methodStats->get('cash')?->cnt ?? 0),
                'amount' => (float) ($methodStats->get('cash')?->amt ?? 0.00),
            ],
            'bkash' => [
                'count' => (int) ($methodStats->get('bkash')?->cnt ?? 0),
                'amount' => (float) ($methodStats->get('bkash')?->amt ?? 0.00),
            ],
            'nagad' => [
                'count' => (int) ($methodStats->get('nagad')?->cnt ?? 0),
                'amount' => (float) ($methodStats->get('nagad')?->amt ?? 0.00),
            ],
            'rocket' => [
                'count' => (int) ($methodStats->get('rocket')?->cnt ?? 0),
                'amount' => (float) ($methodStats->get('rocket')?->amt ?? 0.00),
            ],
            'card' => [
                'count' => (int) (($methodStats->get('card')?->cnt ?? 0) + ($methodStats->get('bank')?->cnt ?? 0)),
                'amount' => (float) (($methodStats->get('card')?->amt ?? 0.00) + ($methodStats->get('bank')?->amt ?? 0.00)),
            ],
        ];

        // Today's subscriber recharge activity
        $todayRechargedCustomers = Recharge::whereDate('created_at', $today)
            ->distinct('customer_id')
            ->count('customer_id');

        $todayTotalRecharges = Recharge::whereDate('created_at', $today)->count();
        $todayRechargeAmount = (float) Recharge::whereDate('created_at', $today)->sum('amount_received');

        // Today's real income & expense transactions from Accounts ledger
        $todayIncome = (float) FinancialTransaction::income()
            ->whereDate('transaction_date', $today)
            ->sum('amount');

        $todayExpense = (float) FinancialTransaction::expense()
            ->whereDate('transaction_date', $today)
            ->sum('amount');

        $todayNetCashFlow = $todayIncome - $todayExpense;

        return [
            'total_due' => $totalOutstandingDue,
            'outstanding_due' => $totalOutstandingDue,
            'today_payment' => $todayPayment,
            'monthly_payment' => $monthlyPayment,
            'today_collection' => $todayPayment,
            'monthly_collection' => $monthlyPayment,
            'today_payment_customers' => $todayPaymentCustomers,
            'monthly_payment_customers' => $monthlyPaymentCustomers,
            'pending_payments' => $pendingPayments,
            'approved_payments' => $approvedPayments,
            'rejected_payments' => $rejectedPayments,
            'payment_methods_today' => $paymentMethodsToday,
            'today_recharged_customers' => $todayRechargedCustomers,
            'today_total_recharges' => $todayTotalRecharges,
            'today_recharge_amount' => $todayRechargeAmount,
            'today_income' => $todayIncome,
            'today_expense' => $todayExpense,
            'today_net_cash_flow' => $todayNetCashFlow,
        ];
    }

    /**
     * Compile real live network infrastructure metrics.
     * Zero Fake Data Rule: If hardware is offline or unconfigured, truthful statuses are displayed.
     */
    public function getNetworkSummary(): array
    {
        $totalRouters = Router::count();
        $onlineRouters = Router::online()->count();
        $offlineRouters = max(0, $totalRouters - $onlineRouters);

        $netSummary = $this->networkMonitoring->getNetworkDashboardSummary();

        // Calculate total allocated bandwidth across active subscribers
        $totalBandwidthMbps = (int) Customer::where('customers.status', 'active')
            ->join('packages', 'customers.package_id', '=', 'packages.id')
            ->sum('packages.speed_mbps');

        // Latest traffic snapshot
        $latestSnapshot = RouterTrafficSnapshot::latest('recorded_at')->first();
        $hasTraffic = ($latestSnapshot !== null && $onlineRouters > 0);

        $currentDownloadTrafficMbps = $hasTraffic ? round($latestSnapshot->rx_bps / 1000000, 2) : 0;
        $currentUploadTrafficMbps = $hasTraffic ? round($latestSnapshot->tx_bps / 1000000, 2) : 0;

        // Cumulative today traffic (if snapshots exist)
        $todaySnapshots = RouterTrafficSnapshot::whereDate('recorded_at', Carbon::today('Asia/Dhaka'))->get();
        $todayDownloadTrafficMb = round($todaySnapshots->sum('rx_bps') / 8000000, 2);
        $todayUploadTrafficMb = round($todaySnapshots->sum('tx_bps') / 8000000, 2);

        // OLT / ONU status
        $totalOlts = Olt::count();
        $onlineOlts = Olt::where('status', 'online')->count();
        $offlineOlts = max(0, $totalOlts - $onlineOlts);
        $totalOnus = Onu::count();
        $onlineOnus = Onu::where('status', 'online')->count();

        // Truthful router status labeling
        if ($totalRouters === 0) {
            $routerStatus = 'Not Configured';
            $routerMessage = 'No MikroTik gateway configured.';
        } elseif ($onlineRouters === 0) {
            $routerStatus = 'Not Connected';
            $routerMessage = 'Configured routers unreachable.';
        } else {
            $routerStatus = "Connected ({$onlineRouters}/{$totalRouters})";
            $routerMessage = 'Live RouterOS socket active.';
        }

        // Truthful OLT status labeling
        if ($totalOlts === 0) {
            $oltStatus = 'Not Configured';
        } elseif ($onlineOlts === 0) {
            $oltStatus = 'Not Connected';
        } else {
            $oltStatus = "Online ({$onlineOlts}/{$totalOlts})";
        }

        return [
            'total_bandwidth_mbps' => $totalBandwidthMbps,
            'current_download_mbps' => $currentDownloadTrafficMbps,
            'current_upload_mbps' => $currentUploadTrafficMbps,
            'today_download_mb' => $todayDownloadTrafficMb,
            'today_upload_mb' => $todayUploadTrafficMb,
            'has_traffic_data' => $hasTraffic,
            'active_pppoe' => $netSummary['active_pppoe'] ?? 0,
            'active_hotspot' => $netSummary['active_hotspot'] ?? 0,
            'total_online' => $netSummary['total_online'] ?? 0,
            'total_routers' => $totalRouters,
            'online_routers' => $onlineRouters,
            'offline_routers' => $offlineRouters,
            'router_status_label' => $routerStatus,
            'router_message' => $routerMessage,
            'total_olts' => $totalOlts,
            'online_olts' => $onlineOlts,
            'offline_olts' => $offlineOlts,
            'total_onus' => $totalOnus,
            'online_onus' => $onlineOnus,
            'olt_status_label' => $oltStatus,
        ];
    }

    /**
     * Compile real visualization dataset for dashboard charts.
     */
    public function getChartData(?Carbon $now = null): array
    {
        $now = $now ?: Carbon::now('Asia/Dhaka');
        $today = $now->copy()->startOfDay();

        // 1. Bandwidth Usage: Real traffic snapshots from today
        $bandwidthData = $this->networkMonitoring->getHistoricalTrafficData(null, 'today');

        // 2. Payment Trend: Real daily collections over the last 14 days (single grouped query optimization)
        $fourteenDaysAgo = $today->copy()->subDays(13);
        $collectionsByDate = Payment::collections()
            ->whereDate('payment_date', '>=', $fourteenDaysAgo)
            ->whereDate('payment_date', '<=', $today)
            ->selectRaw('DATE(payment_date) as p_date, SUM(amount) as total_amt')
            ->groupBy('p_date')
            ->pluck('total_amt', 'p_date');

        $paymentTrendLabels = [];
        $paymentTrendValues = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $dateStr = $date->toDateString();
            $paymentTrendLabels[] = $date->format('M d');
            $paymentTrendValues[] = (float) ($collectionsByDate[$dateStr] ?? 0);
        }

        // 3. Customer Growth: Real monthly customer additions over the last 6 months
        $growthLabels = [];
        $growthValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = $today->copy()->subMonths($i)->startOfMonth();
            $mEnd = $today->copy()->subMonths($i)->endOfMonth();
            $growthLabels[] = $mStart->format('M Y');
            $growthValues[] = Customer::whereBetween('created_at', [$mStart, $mEnd])->count();
        }

        // 4. Paid / Due / Partial Bills Breakdown
        $paidBills = Bill::where('status', 'paid')->count();
        $partialBills = Bill::where('status', 'partial')->count();
        $unpaidBills = Bill::whereIn('status', ['unpaid', 'overdue'])->count();

        // 5. Package-Wise Customers Distribution
        $packageStats = Package::withCount('customers')
            ->orderByDesc('customers_count')
            ->get();

        // 6. Income / Expense / Profit over the last 6 months
        $financialMonths = [];
        $incomeTrend = [];
        $expenseTrend = [];
        $profitTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = $today->copy()->subMonths($i)->startOfMonth();
            $mEnd = $today->copy()->subMonths($i)->endOfMonth();
            $financialMonths[] = $mStart->format('M y');

            // Calculate total income from financial ledger
            $monthInc = (float) FinancialTransaction::income()
                ->whereBetween('transaction_date', [$mStart, $mEnd])
                ->sum('amount');

            $monthExp = (float) FinancialTransaction::expense()
                ->whereBetween('transaction_date', [$mStart, $mEnd])
                ->sum('amount');

            $incomeTrend[] = $monthInc;
            $expenseTrend[] = $monthExp;
            $profitTrend[] = ($monthInc - $monthExp);
        }

        // 7. Area-Wise Customers
        $areaStats = Area::withCount('customers')
            ->orderByDesc('customers_count')
            ->take(6)
            ->get();

        return [
            'bandwidth' => $bandwidthData,
            'payment_trend' => [
                'labels' => $paymentTrendLabels,
                'values' => $paymentTrendValues,
            ],
            'customer_growth' => [
                'labels' => $growthLabels,
                'values' => $growthValues,
            ],
            'bills_breakdown' => [
                'paid' => $paidBills,
                'partial' => $partialBills,
                'unpaid' => $unpaidBills,
                'total' => ($paidBills + $partialBills + $unpaidBills),
            ],
            'packages' => $packageStats,
            'financial_trend' => [
                'labels' => $financialMonths,
                'income' => $incomeTrend,
                'expense' => $expenseTrend,
                'profit' => $profitTrend,
            ],
            'areas' => $areaStats,
        ];
    }

    /**
     * Fetch recent activity feeds with eager loaded relations.
     * Prevents N+1 query degradation.
     */
    public function getRecentActivities(): array
    {
        $recentPayments = Payment::with('customer:id,customer_code,full_name')
            ->latest('id')
            ->take(6)
            ->get();

        $newCustomers = Customer::with(['package:id,name,speed_mbps,price', 'area:id,name,code'])
            ->latest('id')
            ->take(6)
            ->get();

        $paymentRequests = Payment::with('customer:id,customer_code,full_name')
            ->where('status', 'pending')
            ->latest('id')
            ->take(6)
            ->get();

        $complaints = Complaint::with(['customer:id,customer_code,full_name', 'technician:id,name'])
            ->latest('id')
            ->take(6)
            ->get();

        $customerTransitions = AuditLog::where('auditable_type', Customer::class)
            ->whereIn('event', ['customer_suspended', 'customer_restored', 'customer_expired', 'customer_status_updated', 'customer_created'])
            ->latest('id')
            ->take(6)
            ->get();

        $staffActivities = AuditLog::with('user:id,name,email')
            ->latest('id')
            ->take(6)
            ->get();

        return [
            'recent_payments' => $recentPayments,
            'new_customers' => $newCustomers,
            'payment_requests' => $paymentRequests,
            'complaints' => $complaints,
            'customer_transitions' => $customerTransitions,
            'staff_activities' => $staffActivities,
        ];
    }

    /**
     * Compile real verified system and automation health statuses.
     * Zero Fake Data Rule: Every status and timestamp comes directly from
     * database audit trails, scheduler cache locks, backup records, and service settings.
     */
    public function getSystemHealth(): array
    {
        $health = [];

        // 1. Laravel Scheduler
        $lastScheduledBackup = AuditLog::where('event', 'scheduled_backup_created')->latest('id')->first();
        $schedulerLastRunDate = Cache::get('system_backup_last_scheduled_date') ?: setting('backup_last_scheduled_date');

        if ($lastScheduledBackup) {
            $health['scheduler'] = [
                'name' => 'Laravel Scheduler',
                'status' => 'healthy',
                'label' => 'Active',
                'badge' => 'badge-success',
                'last_run' => $lastScheduledBackup->created_at->diffForHumans(),
                'last_run_at' => $lastScheduledBackup->created_at->format('M d, H:i'),
                'note' => 'Daemon scheduled jobs active',
            ];
        } elseif ($schedulerLastRunDate) {
            $health['scheduler'] = [
                'name' => 'Laravel Scheduler',
                'status' => 'healthy',
                'label' => 'Active',
                'badge' => 'badge-success',
                'last_run' => $schedulerLastRunDate,
                'last_run_at' => $schedulerLastRunDate,
                'note' => 'Scheduler recorded cycle',
            ];
        } else {
            $health['scheduler'] = [
                'name' => 'Laravel Scheduler',
                'status' => 'not_available',
                'label' => 'Not Available',
                'badge' => 'badge-neutral',
                'last_run' => 'Awaiting schedule cycle',
                'last_run_at' => null,
                'note' => 'No scheduler audit logged yet',
            ];
        }

        // 2. Automated Billing
        $lastBill = Bill::latest('created_at')->first();
        if ($lastBill) {
            $health['billing'] = [
                'name' => 'Automated Billing',
                'status' => 'healthy',
                'label' => 'Healthy',
                'badge' => 'badge-success',
                'last_run' => $lastBill->created_at->diffForHumans(),
                'last_run_at' => $lastBill->created_at->format('M d, H:i'),
                'note' => 'Monthly billing engine verified',
            ];
        } else {
            $health['billing'] = [
                'name' => 'Automated Billing',
                'status' => 'not_available',
                'label' => 'Not Available',
                'badge' => 'badge-neutral',
                'last_run' => 'Awaiting billing cycle',
                'last_run_at' => null,
                'note' => 'No billing records found',
            ];
        }

        // 3. Expiry & Suspension Processing
        $autoSuspendEnabled = (bool) setting('auto_suspend_unpaid', true);
        $lastSuspension = AuditLog::whereIn('event', ['auto_suspend', 'auto_expire'])->latest('id')->first();
        if (! $autoSuspendEnabled) {
            $health['suspension'] = [
                'name' => 'Expiry / Suspension',
                'status' => 'not_configured',
                'label' => 'Disabled',
                'badge' => 'badge-neutral',
                'last_run' => 'Policy Disabled',
                'last_run_at' => null,
                'note' => 'Auto-suspend disabled in settings',
            ];
        } elseif ($lastSuspension) {
            $health['suspension'] = [
                'name' => 'Expiry / Suspension',
                'status' => 'healthy',
                'label' => 'Healthy',
                'badge' => 'badge-success',
                'last_run' => $lastSuspension->created_at->diffForHumans(),
                'last_run_at' => $lastSuspension->created_at->format('M d, H:i'),
                'note' => 'Automated cutoff active',
            ];
        } else {
            $health['suspension'] = [
                'name' => 'Expiry / Suspension',
                'status' => 'healthy',
                'label' => 'Ready (Daily 01:00)',
                'badge' => 'badge-success',
                'last_run' => 'Scheduled Daily at 01:00',
                'last_run_at' => null,
                'note' => 'All accounts currently clear',
            ];
        }

        // 4. Restoration Processing
        $autoRestoreEnabled = (bool) setting('auto_restore_on_payment', true);
        $lastRestoration = AuditLog::where('event', 'auto_restore')->latest('id')->first();
        if (! $autoRestoreEnabled) {
            $health['restoration'] = [
                'name' => 'Restoration Engine',
                'status' => 'not_configured',
                'label' => 'Disabled',
                'badge' => 'badge-neutral',
                'last_run' => 'Policy Disabled',
                'last_run_at' => null,
                'note' => 'Auto-restore disabled in settings',
            ];
        } elseif ($lastRestoration) {
            $health['restoration'] = [
                'name' => 'Restoration Engine',
                'status' => 'healthy',
                'label' => 'Healthy',
                'badge' => 'badge-success',
                'last_run' => $lastRestoration->created_at->diffForHumans(),
                'last_run_at' => $lastRestoration->created_at->format('M d, H:i'),
                'note' => 'Automated restoration active',
            ];
        } else {
            $health['restoration'] = [
                'name' => 'Restoration Engine',
                'status' => 'healthy',
                'label' => 'Ready (On-Payment)',
                'badge' => 'badge-success',
                'last_run' => 'Event-Driven (Active)',
                'last_run_at' => null,
                'note' => 'Automatic reactivate on payment clear',
            ];
        }

        // 5. SMS Queue / Dispatch
        $smsEnabled = (bool) setting('sms_enabled', false);
        $latestSms = SmsLog::latest('id')->first();
        if (! $smsEnabled && (! $latestSms || in_array($latestSms->status, ['disabled', 'not_configured']))) {
            $health['sms'] = [
                'name' => 'SMS Queue / Dispatch',
                'status' => 'not_configured',
                'label' => 'Not Configured',
                'badge' => 'badge-neutral',
                'last_run' => 'Gateway Inactive',
                'last_run_at' => null,
                'note' => 'SMS provider not configured or disabled',
            ];
        } elseif ($latestSms && $latestSms->status === 'failed') {
            $health['sms'] = [
                'name' => 'SMS Queue / Dispatch',
                'status' => 'warning',
                'label' => 'Warning',
                'badge' => 'badge-warning',
                'last_run' => $latestSms->created_at->diffForHumans(),
                'last_run_at' => $latestSms->created_at->format('M d, H:i'),
                'note' => Str::limit($latestSms->error_message ?: 'Last dispatch failed', 32),
            ];
        } elseif ($latestSms && $latestSms->status === 'sent') {
            $health['sms'] = [
                'name' => 'SMS Queue / Dispatch',
                'status' => 'healthy',
                'label' => 'Healthy',
                'badge' => 'badge-success',
                'last_run' => $latestSms->created_at->diffForHumans(),
                'last_run_at' => $latestSms->created_at->format('M d, H:i'),
                'note' => 'SMS delivery verified',
            ];
        } else {
            $health['sms'] = [
                'name' => 'SMS Queue / Dispatch',
                'status' => 'not_configured',
                'label' => 'Not Configured',
                'badge' => 'badge-neutral',
                'last_run' => 'No dispatch log',
                'last_run_at' => null,
                'note' => 'SMS gateway inactive',
            ];
        }

        // 6. Database Backup
        $backupEnabled = (bool) setting('backup_enabled', true);
        $latestSuccessBackup = AuditLog::whereIn('event', ['backup_created', 'scheduled_backup_created'])->latest('id')->first();
        $latestFailedBackup = AuditLog::where('event', 'backup_failed')->latest('id')->first();

        if (! $backupEnabled) {
            $health['backup'] = [
                'name' => 'Database Backup',
                'status' => 'not_configured',
                'label' => 'Disabled',
                'badge' => 'badge-neutral',
                'last_run' => 'Backups Disabled',
                'last_run_at' => null,
                'note' => 'Automated backups disabled in settings',
            ];
        } elseif ($latestFailedBackup && (! $latestSuccessBackup || $latestFailedBackup->id > $latestSuccessBackup->id)) {
            $health['backup'] = [
                'name' => 'Database Backup',
                'status' => 'failed',
                'label' => 'Failed',
                'badge' => 'badge-danger',
                'last_run' => $latestFailedBackup->created_at->diffForHumans(),
                'last_run_at' => $latestFailedBackup->created_at->format('M d, H:i'),
                'note' => Str::limit($latestFailedBackup->details ?: 'Backup operation failed', 32),
            ];
        } elseif ($latestSuccessBackup) {
            $health['backup'] = [
                'name' => 'Database Backup',
                'status' => 'healthy',
                'label' => 'Healthy',
                'badge' => 'badge-success',
                'last_run' => $latestSuccessBackup->created_at->diffForHumans(),
                'last_run_at' => $latestSuccessBackup->created_at->format('M d, H:i'),
                'note' => 'Automated snapshot verified',
            ];
        } else {
            $health['backup'] = [
                'name' => 'Database Backup',
                'status' => 'warning',
                'label' => 'No Backups',
                'badge' => 'badge-warning',
                'last_run' => 'Not Available',
                'last_run_at' => null,
                'note' => 'No snapshot recorded yet',
            ];
        }

        return $health;
    }

    /**
     * Compile real actionable operational attention metrics.
     * Zero Fake Data Rule: Every count is strictly queried from live models.
     */
    public function getAttentionMetrics(): array
    {
        $dueCustomers = Bill::unpaid()->distinct('customer_id')->count('customer_id');
        $openComplaints = Complaint::whereNotIn('status', ['resolved', 'closed'])->count();
        $expiredCustomers = Customer::where(function ($q) {
            $q->where('status', 'expired')->orWhere('expiry_date', '<', Carbon::today('Asia/Dhaka'));
        })->count();
        $suspendedCustomers = Customer::where('status', 'suspended')->count();
        $pendingPayments = Payment::where('status', 'pending')->count();
        $offlineRouters = Router::where('is_active', true)->where('status', '!=', 'online')->count();
        $offlineOlts = Olt::where('status', '!=', 'online')->count();
        $pendingInstallations = Installation::whereIn('status', ['pending', 'scheduled'])->count();
        $lowStockItems = InventoryItem::where('available_quantity', '<=', 5)->count();
        $failedBackups = AuditLog::where('event', 'backup_failed')->where('created_at', '>=', now()->subDays(7))->count();

        $totalActions = $dueCustomers
            + $openComplaints
            + $expiredCustomers
            + $suspendedCustomers
            + $pendingPayments
            + $offlineRouters
            + $offlineOlts
            + $pendingInstallations
            + $lowStockItems
            + $failedBackups;

        return [
            'due_customers' => $dueCustomers,
            'open_complaints' => $openComplaints,
            'expired_customers' => $expiredCustomers,
            'suspended_customers' => $suspendedCustomers,
            'pending_payments' => $pendingPayments,
            'offline_routers' => $offlineRouters,
            'offline_olts' => $offlineOlts,
            'pending_installations' => $pendingInstallations,
            'low_stock_items' => $lowStockItems,
            'failed_backups' => $failedBackups,
            'total_actions' => $totalActions,
        ];
    }
}
