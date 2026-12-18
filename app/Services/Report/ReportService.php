<?php

namespace App\Services\Report;

use App\Models\Area;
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
use App\Models\Router;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * Resolve date range based on preset or custom dates.
     */
    public function resolveDateRange(?string $preset = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $now = Carbon::now();

        switch ($preset) {
            case 'today':
                $start = Carbon::today();
                $end = Carbon::today()->endOfDay();
                $label = 'Today ('.$start->format('M d, Y').')';
                break;

            case 'yesterday':
                $start = Carbon::yesterday();
                $end = Carbon::yesterday()->endOfDay();
                $label = 'Yesterday ('.$start->format('M d, Y').')';
                break;

            case 'this_week':
                $start = Carbon::now()->startOfWeek();
                $end = Carbon::now()->endOfWeek();
                $label = 'This Week ('.$start->format('M d').' - '.$end->format('M d, Y').')';
                break;

            case 'this_month':
                $start = Carbon::now()->startOfMonth();
                $end = Carbon::now()->endOfMonth();
                $label = 'This Month ('.$start->format('F Y').')';
                break;

            case 'last_month':
                $start = Carbon::now()->subMonth()->startOfMonth();
                $end = Carbon::now()->subMonth()->endOfMonth();
                $label = 'Last Month ('.$start->format('F Y').')';
                break;

            case 'this_year':
                $start = Carbon::now()->startOfYear();
                $end = Carbon::now()->endOfYear();
                $label = 'This Year ('.$start->format('Y').')';
                break;

            case 'custom':
                $start = $startDate ? Carbon::parse($startDate)->startOfDay() : Carbon::now()->startOfMonth();
                $end = $endDate ? Carbon::parse($endDate)->endOfDay() : Carbon::now()->endOfDay();
                $label = 'Custom: '.$start->format('M d, Y').' - '.$end->format('M d, Y');
                break;

            default:
                $preset = 'this_month';
                $start = Carbon::now()->startOfMonth();
                $end = Carbon::now()->endOfMonth();
                $label = 'This Month ('.$start->format('F Y').')';
                break;
        }

        return [
            'preset' => $preset,
            'start' => $start,
            'end' => $end,
            'start_formatted' => $start->toDateString(),
            'end_formatted' => $end->toDateString(),
            'label' => $label,
        ];
    }

    /**
     * Compile Customer Summary & Segmentation Report.
     */
    public function getCustomerReport(array $filters): array
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);

        $query = Customer::with(['package:id,name,price', 'area:id,name', 'router:id,name']);

        if (! empty($filters['area_id'])) {
            $query->where('area_id', $filters['area_id']);
        }
        if (! empty($filters['package_id'])) {
            $query->where('package_id', $filters['package_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $totalCustomers = Customer::count();
        $activeCustomers = Customer::where('status', 'active')->count();
        $suspendedCustomers = Customer::where('status', 'suspended')->count();
        $expiredCustomers = Customer::where('status', 'expired')->count();
        $pendingCustomers = Customer::where('status', 'pending')->count();

        // Customers added within the selected date range
        $newCustomersInRange = Customer::whereBetween('created_at', [$range['start'], $range['end']])->count();

        // Area distribution
        $areaDistribution = Area::withCount('customers')->orderByDesc('customers_count')->take(10)->get();

        // Package distribution
        $packageDistribution = Package::withCount('customers')->orderByDesc('customers_count')->take(10)->get();

        // Records list for table (paginated or limited)
        $customers = $query->latest('id')->paginate(20)->withQueryString();

        return [
            'range' => $range,
            'metrics' => [
                'total' => $totalCustomers,
                'active' => $activeCustomers,
                'suspended' => $suspendedCustomers,
                'expired' => $expiredCustomers,
                'pending' => $pendingCustomers,
                'new_in_range' => $newCustomersInRange,
            ],
            'area_distribution' => $areaDistribution,
            'package_distribution' => $packageDistribution,
            'customers' => $customers,
        ];
    }

    /**
     * Compile Billing & Due Performance Report.
     */
    public function getBillingReport(array $filters): array
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);

        $query = Bill::with(['customer:id,customer_code,full_name,phone', 'package:id,name'])
            ->whereDate('billing_date', '>=', $range['start']->toDateString())
            ->whereDate('billing_date', '<=', $range['end']->toDateString());

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        $totalGeneratedCount = (clone $query)->count();
        $totalPayable = (float) (clone $query)->sum('payable_amount');
        $totalCollected = (float) (clone $query)->sum('paid_amount');
        $totalOutstandingDue = (float) (clone $query)->sum('due_amount');

        $paidCount = (clone $query)->where('status', 'paid')->count();
        $unpaidCount = (clone $query)->where('status', 'unpaid')->count();
        $partialCount = (clone $query)->where('status', 'partial')->count();
        $overdueCount = (clone $query)->where('status', 'overdue')->count();

        $bills = $query->latest('id')->paginate(20)->withQueryString();

        return [
            'range' => $range,
            'metrics' => [
                'total_count' => $totalGeneratedCount,
                'total_payable' => $totalPayable,
                'total_collected' => $totalCollected,
                'total_due' => $totalOutstandingDue,
                'paid_count' => $paidCount,
                'unpaid_count' => $unpaidCount,
                'partial_count' => $partialCount,
                'overdue_count' => $overdueCount,
            ],
            'bills' => $bills,
        ];
    }

    /**
     * Compile Payment Collection & Channel Breakdown Report.
     */
    public function getPaymentReport(array $filters): array
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);

        $query = Payment::with(['customer:id,customer_code,full_name,phone', 'verifier:id,name'])
            ->whereDate('payment_date', '>=', $range['start']->toDateString())
            ->whereDate('payment_date', '<=', $range['end']->toDateString());

        if (! empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $totalPaymentsCount = (clone $query)->count();
        $approvedQuery = (clone $query)->where('status', 'approved');
        if (empty($filters['payment_method'])) {
            $approvedQuery->where('payment_method', '!=', 'account_credit');
        }
        $totalApprovedAmount = (float) $approvedQuery->sum('amount');
        $totalPendingAmount = (float) (clone $query)->where('status', 'pending')->sum('amount');
        $totalRejectedAmount = (float) (clone $query)->where('status', 'rejected')->sum('amount');

        // Channel breakdown
        $channels = ['bkash', 'nagad', 'rocket', 'bank', 'cash'];
        $channelStats = [];
        foreach ($channels as $channel) {
            $cQuery = (clone $query)->where('payment_method', $channel)->where('status', 'approved');
            $channelStats[$channel] = [
                'count' => $cQuery->count(),
                'total' => (float) $cQuery->sum('amount'),
            ];
        }

        $payments = $query->latest('id')->paginate(20)->withQueryString();

        return [
            'range' => $range,
            'metrics' => [
                'total_count' => $totalPaymentsCount,
                'approved_amount' => $totalApprovedAmount,
                'pending_amount' => $totalPendingAmount,
                'rejected_amount' => $totalRejectedAmount,
            ],
            'channel_stats' => $channelStats,
            'payments' => $payments,
        ];
    }

    /**
     * Compile Financial Income, Expense & Net Profit Report.
     */
    public function getFinanceReport(array $filters): array
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);

        $query = FinancialTransaction::with(['category:id,name,type', 'customer:id,customer_code,full_name'])
            ->whereDate('transaction_date', '>=', $range['start']->toDateString())
            ->whereDate('transaction_date', '<=', $range['end']->toDateString());

        // 'finance_type' is the dedicated key to avoid collision with the report-tab 'type' param
        $financeType = $filters['finance_type'] ?? $filters['txn_type'] ?? null;
        if (! empty($financeType)) {
            $query->where('type', $financeType);
        }
        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        $totalIncome = (float) (clone $query)->where('type', 'income')->sum('amount');
        $totalExpense = (float) (clone $query)->where('type', 'expense')->sum('amount');
        $netProfit = $totalIncome - $totalExpense;

        $transactions = $query->latest('transaction_date')->latest('id')->paginate(20)->withQueryString();

        return [
            'range' => $range,
            'metrics' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'net_profit' => $netProfit,
            ],
            'transactions' => $transactions,
        ];
    }

    /**
     * Compile Network Infrastructure & Router Status Report.
     */
    public function getNetworkReport(): array
    {
        $routers = Router::withCount('customers')->latest('id')->get();
        $totalRouters = $routers->count();
        $activeRouters = $routers->where('status', 'active')->count();

        return [
            'total_routers' => $totalRouters,
            'active_routers' => $activeRouters,
            'routers' => $routers,
        ];
    }

    /**
     * Compile Package Performance & Revenue Report.
     */
    public function getPackageReport(): array
    {
        $packages = Package::withCount(['customers', 'customers as active_customers_count' => function ($q) {
            $q->where('status', 'active');
        }])->get()->map(function ($pkg) {
            $pkg->estimated_monthly_revenue = (float) ($pkg->active_customers_count * $pkg->price);

            return $pkg;
        });

        return [
            'total_packages' => $packages->count(),
            'packages' => $packages,
        ];
    }

    /**
     * Compile Area Demographics & Coverage Report.
     */
    public function getAreaReport(): array
    {
        $areas = Area::withCount(['customers', 'customers as active_customers_count' => function ($q) {
            $q->where('status', 'active');
        }, 'customers as suspended_customers_count' => function ($q) {
            $q->where('status', 'suspended');
        }, 'customers as expired_customers_count' => function ($q) {
            $q->where('status', 'expired');
        }])->get();

        return [
            'total_areas' => $areas->count(),
            'areas' => $areas,
        ];
    }

    /**
     * Compile Customer Support & Complaint SLA Report.
     */
    public function getComplaintReport(array $filters): array
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);

        $query = Complaint::with(['customer:id,customer_code,full_name', 'category:id,name'])
            ->whereBetween('created_at', [$range['start'], $range['end']]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }
        if (! empty($filters['technician_id'])) {
            $query->where('technician_id', $filters['technician_id']);
        }

        $totalCount = (clone $query)->count();
        $pendingCount = (clone $query)->where('status', 'pending')->count();
        $inProgressCount = (clone $query)->where('status', 'in_progress')->count();
        $resolvedCount = (clone $query)->where('status', 'resolved')->count();
        $closedCount = (clone $query)->where('status', 'closed')->count();

        $complaints = $query->latest('id')->paginate(20)->withQueryString();

        return [
            'range' => $range,
            'metrics' => [
                'total' => $totalCount,
                'pending' => $pendingCount,
                'in_progress' => $inProgressCount,
                'resolved' => $resolvedCount,
                'closed' => $closedCount,
            ],
            'complaints' => $complaints,
        ];
    }

    /**
     * Compile Field Operations & Installation Report.
     */
    public function getInstallationReport(array $filters): array
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);

        $query = Installation::with(['customer:id,customer_code,full_name', 'area:id,name', 'package:id,name'])
            ->whereBetween('created_at', [$range['start'], $range['end']]);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['technician_id'])) {
            $query->where('technician_id', $filters['technician_id']);
        }

        $totalCount = (clone $query)->count();
        $pendingCount = (clone $query)->where('status', 'pending')->count();
        $completedCount = (clone $query)->where('status', 'completed')->count();
        $totalChargesCollected = (float) (clone $query)->where('is_charge_collected', true)->sum('installation_charge');

        $installations = $query->latest('id')->paginate(20)->withQueryString();

        return [
            'range' => $range,
            'metrics' => [
                'total' => $totalCount,
                'pending' => $pendingCount,
                'completed' => $completedCount,
                'charges_collected' => $totalChargesCollected,
            ],
            'installations' => $installations,
        ];
    }

    /**
     * Compile Hardware Inventory & Stock Valuation Report.
     */
    public function getInventoryReport(): array
    {
        $items = InventoryItem::latest('id')->get();
        $totalItems = $items->count();
        $totalQuantity = (int) $items->sum('quantity');
        $availableQuantity = (int) $items->sum('available_quantity');
        $assignedQuantity = (int) $items->sum('assigned_quantity');
        $damagedQuantity = (int) $items->sum('damaged_quantity');

        $stockValuation = 0.0;
        foreach ($items as $item) {
            $stockValuation += ($item->available_quantity * (float) $item->purchase_price);
        }

        $lowStockItems = $items->filter(fn ($item) => $item->available_quantity <= 5);

        return [
            'metrics' => [
                'total_items' => $totalItems,
                'total_quantity' => $totalQuantity,
                'available_quantity' => $availableQuantity,
                'assigned_quantity' => $assignedQuantity,
                'damaged_quantity' => $damagedQuantity,
                'stock_valuation' => $stockValuation,
            ],
            'low_stock_count' => $lowStockItems->count(),
            'items' => $items,
        ];
    }

    /**
     * Compile OLT & ONU Deployment Report.
     */
    public function getOltReport(): array
    {
        $olts = Olt::withCount('onus')->latest('id')->get();
        $onus = Onu::with(['customer:id,customer_code,full_name', 'olt:id,name'])->latest('id')->get();

        $totalOlts = $olts->count();
        $activeOlts = $olts->where('status', 'active')->count();

        $totalOnus = $onus->count();
        $onlineOnus = $onus->where('status', 'online')->count();
        $offlineOnus = $onus->where('status', 'offline')->count();

        return [
            'metrics' => [
                'total_olts' => $totalOlts,
                'active_olts' => $activeOlts,
                'total_onus' => $totalOnus,
                'online_onus' => $onlineOnus,
                'offline_onus' => $offlineOnus,
            ],
            'olts' => $olts,
            'onus' => $onus,
        ];
    }

    /**
     * Stream CSV Export for Customers.
     */
    public function streamCustomersCsv(array $filters): StreamedResponse
    {
        $filename = 'customers_report_'.date('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($filters) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
            fputcsv($handle, ['Customer Code', 'Name', 'Phone', 'Email', 'Area', 'Package', 'Monthly Bill', 'Status', 'Expiry Date', 'Joined Date']);

            Customer::with(['area:id,name', 'package:id,name'])
                ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->when(! empty($filters['area_id']), fn ($q) => $q->where('area_id', $filters['area_id']))
                ->when(! empty($filters['package_id']), fn ($q) => $q->where('package_id', $filters['package_id']))
                ->chunk(200, function ($customers) use ($handle) {
                    foreach ($customers as $c) {
                        fputcsv($handle, [
                            $c->customer_code,
                            $c->full_name,
                            $c->phone,
                            $c->email,
                            $c->area?->name ?? 'N/A',
                            $c->package?->name ?? 'N/A',
                            number_format($c->effective_monthly_bill, 2, '.', ''),
                            ucfirst($c->status),
                            $c->expiry_date?->toDateString() ?? 'N/A',
                            $c->created_at->toDateString(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Stream CSV Export for Billing.
     */
    public function streamBillingCsv(array $filters): StreamedResponse
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);
        $filename = 'billing_report_'.date('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($range, $filters) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
            fputcsv($handle, ['Bill Number', 'Customer Code', 'Customer Name', 'Billing Month', 'Payable Amount', 'Paid Amount', 'Due Amount', 'Status', 'Due Date']);

            Bill::with('customer:id,customer_code,full_name')
                ->whereDate('billing_date', '>=', $range['start']->toDateString())
                ->whereDate('billing_date', '<=', $range['end']->toDateString())
                ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->chunk(200, function ($bills) use ($handle) {
                    foreach ($bills as $b) {
                        fputcsv($handle, [
                            $b->bill_number,
                            $b->customer?->customer_code ?? 'N/A',
                            $b->customer?->full_name ?? 'N/A',
                            $b->billing_month,
                            number_format($b->payable_amount, 2, '.', ''),
                            number_format($b->paid_amount, 2, '.', ''),
                            number_format($b->due_amount, 2, '.', ''),
                            ucfirst($b->status),
                            $b->due_date?->toDateString() ?? 'N/A',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Stream CSV Export for Payments.
     */
    public function streamPaymentsCsv(array $filters): StreamedResponse
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);
        $filename = 'payments_report_'.date('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($range, $filters) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
            fputcsv($handle, ['Payment Number', 'Customer Code', 'Customer Name', 'Amount (BDT)', 'Method', 'Transaction ID', 'Status', 'Payment Date']);

            Payment::with('customer:id,customer_code,full_name')
                ->whereDate('payment_date', '>=', $range['start']->toDateString())
                ->whereDate('payment_date', '<=', $range['end']->toDateString())
                ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->when(! empty($filters['payment_method']), fn ($q) => $q->where('payment_method', $filters['payment_method']))
                ->chunk(200, function ($payments) use ($handle) {
                    foreach ($payments as $p) {
                        fputcsv($handle, [
                            $p->payment_number,
                            $p->customer?->customer_code ?? 'N/A',
                            $p->customer?->full_name ?? 'N/A',
                            number_format($p->amount, 2, '.', ''),
                            strtoupper($p->payment_method),
                            $p->transaction_id ?? 'N/A',
                            ucfirst($p->status),
                            $p->payment_date?->toDateString() ?? $p->created_at->toDateString(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Stream CSV Export for Finance.
     */
    public function streamFinanceCsv(array $filters): StreamedResponse
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);
        $filename = 'finance_report_'.date('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($range, $filters) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
            fputcsv($handle, ['Transaction #', 'Type', 'Category', 'Amount (BDT)', 'Payment Method', 'Reference', 'Date', 'Description']);

            $financeType = $filters['finance_type'] ?? $filters['txn_type'] ?? null;

            FinancialTransaction::with('category:id,name')
                ->whereDate('transaction_date', '>=', $range['start']->toDateString())
                ->whereDate('transaction_date', '<=', $range['end']->toDateString())
                ->when(! empty($financeType) && in_array($financeType, ['income', 'expense']), fn ($q) => $q->where('type', $financeType))
                ->chunk(200, function ($txns) use ($handle) {
                    foreach ($txns as $t) {
                        fputcsv($handle, [
                            $t->transaction_number,
                            strtoupper($t->type),
                            $t->category?->name ?? 'General',
                            number_format($t->amount, 2, '.', ''),
                            strtoupper($t->payment_method ?? 'CASH'),
                            $t->reference ?? 'N/A',
                            $t->transaction_date?->toDateString() ?? $t->created_at->toDateString(),
                            $t->description ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Compile Expiry & Suspension Alert Report.
     */
    public function getExpiryReport(array $filters): array
    {
        $now = Carbon::today();

        $preset = $filters['expiry_preset'] ?? 'today';

        switch ($preset) {
            case 'today':
                $label = 'Expired Today';
                $query = Customer::whereDate('expiry_date', $now);
                break;
            case '1day':
                $label = 'Expired Yesterday or Today (1 Day)';
                $query = Customer::whereBetween('expiry_date', [$now->copy()->subDay()->toDateString(), $now->toDateString()]);
                break;
            case '3days':
                $label = 'Expired in Last 3 Days';
                $query = Customer::whereBetween('expiry_date', [$now->copy()->subDays(3)->toDateString(), $now->toDateString()]);
                break;
            case '7days':
                $label = 'Expired in Last 7 Days';
                $query = Customer::whereBetween('expiry_date', [$now->copy()->subDays(7)->toDateString(), $now->toDateString()]);
                break;
            case 'upcoming_3':
                $label = 'Expiring in Next 3 Days';
                $query = Customer::whereBetween('expiry_date', [$now->toDateString(), $now->copy()->addDays(3)->toDateString()]);
                break;
            case 'upcoming_7':
                $label = 'Expiring in Next 7 Days';
                $query = Customer::whereBetween('expiry_date', [$now->toDateString(), $now->copy()->addDays(7)->toDateString()]);
                break;
            case 'suspended':
                $label = 'Currently Suspended';
                $query = Customer::where('status', 'suspended');
                break;
            default:
                $label = 'Expired Today';
                $query = Customer::whereDate('expiry_date', $now);
                break;
        }

        $query->with(['package:id,name', 'area:id,name']);

        if (! empty($filters['area_id'])) {
            $query->where('area_id', $filters['area_id']);
        }
        if (! empty($filters['package_id'])) {
            $query->where('package_id', $filters['package_id']);
        }

        $customers = $query->orderBy('expiry_date')->paginate(20)->withQueryString();

        // Global expiry overview metrics (not filtered — for the top KPI cards)
        $expiredToday = Customer::whereDate('expiry_date', $now)->count();
        $expired7Days = Customer::whereDate('expiry_date', '>=', $now->copy()->subDays(7)->toDateString())
            ->whereDate('expiry_date', '<', $now->toDateString())->count();
        $expiring3Days = Customer::whereBetween('expiry_date', [$now->toDateString(), $now->copy()->addDays(3)->toDateString()])->count();
        $expiring7Days = Customer::whereBetween('expiry_date', [$now->toDateString(), $now->copy()->addDays(7)->toDateString()])->count();
        $suspended = Customer::where('status', 'suspended')->count();

        return [
            'preset' => $preset,
            'label' => $label,
            'customers' => $customers,
            'metrics' => [
                'expired_today' => $expiredToday,
                'expired_7days' => $expired7Days,
                'expiring_3days' => $expiring3Days,
                'expiring_7days' => $expiring7Days,
                'suspended' => $suspended,
            ],
        ];
    }

    /**
     * Stream CSV Export for Expiry Report.
     */
    public function streamExpiryCsv(array $filters): StreamedResponse
    {
        $filename = 'expiry_report_'.date('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($filters) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
            fputcsv($handle, ['Customer Code', 'Name', 'Phone', 'Area', 'Package', 'Status', 'Expiry Date']);

            $preset = $filters['expiry_preset'] ?? 'today';
            $now = Carbon::today();

            $query = match ($preset) {
                '1day' => Customer::whereBetween('expiry_date', [$now->copy()->subDay()->toDateString(), $now->toDateString()]),
                '3days' => Customer::whereBetween('expiry_date', [$now->copy()->subDays(3)->toDateString(), $now->toDateString()]),
                '7days' => Customer::whereBetween('expiry_date', [$now->copy()->subDays(7)->toDateString(), $now->toDateString()]),
                'upcoming_3' => Customer::whereBetween('expiry_date', [$now->toDateString(), $now->copy()->addDays(3)->toDateString()]),
                'upcoming_7' => Customer::whereBetween('expiry_date', [$now->toDateString(), $now->copy()->addDays(7)->toDateString()]),
                'suspended' => Customer::where('status', 'suspended'),
                default => Customer::whereDate('expiry_date', $now),
            };

            $query->with(['area:id,name', 'package:id,name'])
                ->when(! empty($filters['area_id']), fn ($q) => $q->where('area_id', $filters['area_id']))
                ->when(! empty($filters['package_id']), fn ($q) => $q->where('package_id', $filters['package_id']))
                ->chunk(200, function ($customers) use ($handle) {
                    foreach ($customers as $c) {
                        fputcsv($handle, [
                            $c->customer_code,
                            $c->full_name,
                            $c->phone,
                            $c->area?->name ?? 'N/A',
                            $c->package?->name ?? 'N/A',
                            ucfirst($c->status),
                            $c->expiry_date?->toDateString() ?? 'N/A',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Stream CSV Export for Complaints / Support Tickets.
     */
    public function streamComplaintsCsv(array $filters): StreamedResponse
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);
        $filename = 'complaints_report_'.date('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($range, $filters) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
            fputcsv($handle, ['Ticket #', 'Customer', 'Category', 'Subject', 'Priority', 'Status', 'Created']);

            Complaint::with(['customer:id,customer_code,full_name', 'category:id,name'])
                ->whereBetween('created_at', [$range['start'], $range['end']])
                ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->when(! empty($filters['priority']), fn ($q) => $q->where('priority', $filters['priority']))
                ->when(! empty($filters['technician_id']), fn ($q) => $q->where('technician_id', $filters['technician_id']))
                ->chunk(200, function ($complaints) use ($handle) {
                    foreach ($complaints as $c) {
                        fputcsv($handle, [
                            $c->ticket_number,
                            $c->customer?->full_name ?? 'N/A',
                            $c->category?->name ?? 'General',
                            $c->subject,
                            ucfirst($c->priority),
                            ucfirst($c->status),
                            $c->created_at->toDateString(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Stream CSV Export for Installation Work Orders.
     */
    public function streamInstallationsCsv(array $filters): StreamedResponse
    {
        $range = $this->resolveDateRange($filters['preset'] ?? null, $filters['start_date'] ?? null, $filters['end_date'] ?? null);
        $filename = 'installations_report_'.date('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($range, $filters) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel compatibility
            fputcsv($handle, ['Installation Code', 'Customer', 'Area', 'Package', 'Charge (BDT)', 'Charge Collected', 'Status', 'Date']);

            Installation::with(['customer:id,customer_code,full_name', 'area:id,name', 'package:id,name'])
                ->whereBetween('created_at', [$range['start'], $range['end']])
                ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->when(! empty($filters['technician_id']), fn ($q) => $q->where('technician_id', $filters['technician_id']))
                ->chunk(200, function ($installations) use ($handle) {
                    foreach ($installations as $inst) {
                        fputcsv($handle, [
                            $inst->installation_code,
                            $inst->customer?->full_name ?? 'N/A',
                            $inst->area?->name ?? 'N/A',
                            $inst->package?->name ?? 'N/A',
                            number_format($inst->installation_charge, 2, '.', ''),
                            $inst->is_charge_collected ? 'Yes' : 'No',
                            ucfirst($inst->status),
                            $inst->created_at->toDateString(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
