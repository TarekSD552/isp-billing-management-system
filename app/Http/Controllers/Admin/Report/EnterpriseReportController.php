<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\FundTransfer;
use App\Models\ManagerBalanceTransaction;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnterpriseReportController extends Controller
{
    /**
     * Authorize report viewing permissions.
     */
    protected function authorizeReportView(?string $type = null): void
    {
        $user = auth()->user();
        if (! $user || (! $user->isSuperAdmin() && ! $user->hasPermission('reports.view') && ! $user->hasPermission('finance.view'))) {
            abort(403, 'Unauthorized access to reporting center.');
        }

        // Sensitive financial reports strictly require finance.view if not super admin
        if (in_array($type, ['advanced-balance', 'cash-in-hand', 'expenses', 'incomes']) &&
            ! $user->isSuperAdmin() &&
            ! $user->hasPermission('finance.view')) {
            abort(403, 'Insufficient permissions to view financial balance reports.');
        }
    }

    /**
     * A. Advanced Financial / Balance Report
     */
    public function advancedBalance(Request $request): View
    {
        $this->authorizeReportView('advanced-balance');

        $startDate = $request->filled('start_date') ? Carbon::parse($request->start_date)->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? Carbon::parse($request->end_date)->endOfDay() : now()->endOfMonth();

        // 1. Incomes in range
        $totalIncome = (float) FinancialTransaction::income()
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        // 2. Expenses in range
        $totalExpense = (float) FinancialTransaction::expense()
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $netResult = $totalIncome - $totalExpense;

        // 3. Invoices in range
        $totalInvoiced = (float) Bill::whereBetween('billing_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('payable_amount');

        $totalCollected = (float) Payment::where('status', 'approved')
            ->whereBetween('payment_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $totalOutstandingDue = (float) Bill::whereBetween('billing_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('due_amount');

        // 4. Channel Balances Breakdown (All-time net per channel)
        $channels = ['cash', 'bank', 'bkash', 'nagad', 'rocket'];
        $channelBalances = [];

        foreach ($channels as $ch) {
            $chIncome = (float) FinancialTransaction::income()->where('payment_method', $ch)->sum('amount');
            $chExpense = (float) FinancialTransaction::expense()->where('payment_method', $ch)->sum('amount');
            $chTransferIn = (float) FundTransfer::where('to_account', $ch)->sum('amount');
            $chTransferOut = (float) FundTransfer::where('from_account', $ch)->sum('amount');

            $channelBalances[$ch] = ($chIncome + $chTransferIn) - ($chExpense + $chTransferOut);
        }

        // Category breakdown of incomes
        $incomeCategories = FinancialTransaction::income()
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select('category_id', DB::raw('SUM(amount) as total_amount'))
            ->groupBy('category_id')
            ->with('category')
            ->get();

        // Category breakdown of expenses
        $expenseCategories = FinancialTransaction::expense()
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select('category_id', DB::raw('SUM(amount) as total_amount'))
            ->groupBy('category_id')
            ->with('category')
            ->get();

        return view('admin.reports.advanced_balance', compact(
            'startDate',
            'endDate',
            'totalIncome',
            'totalExpense',
            'netResult',
            'totalInvoiced',
            'totalCollected',
            'totalOutstandingDue',
            'channelBalances',
            'incomeCategories',
            'expenseCategories'
        ));
    }

    /**
     * B. Bill Generation Management Interface
     */
    public function billGenerate(Request $request): View
    {
        $this->authorizeReportView();

        $selectedMonth = $request->query('billing_month', date('Y-m'));

        $totalSubscribers = Customer::whereIn('status', ['active', 'pending', 'suspended'])->count();
        $alreadyBilledCount = Bill::where('billing_month', $selectedMonth)->count();
        $unbilledCount = max(0, $totalSubscribers - $alreadyBilledCount);

        $totalBilledAmount = (float) Bill::where('billing_month', $selectedMonth)->sum('payable_amount');
        $estimatedUnbilledAmount = 0.00;

        if ($unbilledCount > 0) {
            $billedCustomerIds = Bill::where('billing_month', $selectedMonth)->pluck('customer_id');
            $unbilledCustomers = Customer::whereIn('status', ['active', 'pending', 'suspended'])
                ->whereNotIn('id', $billedCustomerIds)
                ->with('package')
                ->get();

            $estimatedUnbilledAmount = (float) $unbilledCustomers->sum(fn ($c) => $c->effective_monthly_bill);
        }

        $recentGeneratedBills = Bill::with(['customer', 'package'])
            ->where('billing_month', $selectedMonth)
            ->orderByDesc('id')
            ->take(15)
            ->get();

        return view('admin.reports.bill_generate', compact(
            'selectedMonth',
            'totalSubscribers',
            'alreadyBilledCount',
            'unbilledCount',
            'totalBilledAmount',
            'estimatedUnbilledAmount',
            'recentGeneratedBills'
        ));
    }

    /**
     * C. BTRC Customer Export Preview & Download
     */
    public function btrcExport(Request $request): View
    {
        $this->authorizeReportView();

        $query = Customer::with(['package', 'area'])->orderBy('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%")
                    ->orWhere('nid_number', 'like', "%{$search}%");
            });
        }

        $customers = $query->paginate(20)->withQueryString();
        $totalCustomers = Customer::count();

        return view('admin.reports.btrc_export', compact('customers', 'totalCustomers'));
    }

    /**
     * C2. Download Official BTRC Customer Compliance CSV
     */
    public function btrcDownloadCsv(Request $request): StreamedResponse
    {
        $this->authorizeReportView();

        $query = Customer::with(['package', 'area'])->orderBy('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%")
                    ->orWhere('nid_number', 'like', "%{$search}%");
            });
        }

        $filename = 'btrc_subscriber_export_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // BTRC Official Regulatory Header
            fputcsv($handle, [
                'SL',
                'Client ID / Code',
                'Client Name',
                'PPPoE / User ID',
                'Connectivity Type',
                'Assigned IP',
                'MAC Address',
                'National ID (NID) / Passport',
                'Mobile Number',
                'Email Address',
                'Installation / Connection Address',
                'District / Area',
                'Package Name',
                'Allocated Bandwidth',
                'Monthly Bill (BDT)',
                'Connection Date',
                'Expiry Date',
                'Current Status',
            ]);

            $index = 1;
            $query->chunk(200, function ($customers) use ($handle, &$index) {
                foreach ($customers as $c) {
                    $bandwidth = ($c->package && $c->package->speed_mbps)
                        ? "{$c->package->speed_mbps} Mbps"
                        : 'N/A';

                    fputcsv($handle, [
                        $index++,
                        $c->customer_code ?: 'N/A',
                        $c->full_name ?: 'N/A',
                        $c->pppoe_username ?: 'N/A',
                        strtoupper($c->connection_type ?: 'PPPoE'),
                        $c->ip_address ?: 'Dynamic',
                        $c->mac_address ?: 'N/A',
                        $c->nid_number ?: 'N/A',
                        $c->phone ?: 'N/A',
                        $c->email ?: 'N/A',
                        $c->installation_address ?: ($c->address ?: 'N/A'),
                        $c->area?->name ?? 'N/A',
                        $c->package?->name ?? 'N/A',
                        $bandwidth,
                        number_format($c->effective_monthly_bill, 2, '.', ''),
                        $c->created_at ? $c->created_at->format('Y-m-d') : 'N/A',
                        $c->expiry_date ? (is_string($c->expiry_date) ? $c->expiry_date : $c->expiry_date->format('Y-m-d')) : 'N/A',
                        strtoupper($c->status),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * D. Cash In Hand (Strictly Real Cash Transactions)
     */
    public function cashInHand(Request $request): View
    {
        $this->authorizeReportView('cash-in-hand');

        $startDate = $request->filled('start_date') ? Carbon::parse($request->start_date)->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? Carbon::parse($request->end_date)->endOfDay() : now()->endOfMonth();

        // 1. Calculate Prior Cash Opening Balance before $startDate
        $priorCashIncome = (float) FinancialTransaction::income()
            ->where('payment_method', 'cash')
            ->where('transaction_date', '<', $startDate->toDateString())
            ->sum('amount');

        $priorCashExpense = (float) FinancialTransaction::expense()
            ->where('payment_method', 'cash')
            ->where('transaction_date', '<', $startDate->toDateString())
            ->sum('amount');

        $priorCashTransferIn = (float) FundTransfer::where('to_account', 'cash')
            ->where('transfer_date', '<', $startDate->toDateString())
            ->sum('amount');

        $priorCashTransferOut = (float) FundTransfer::where('from_account', 'cash')
            ->where('transfer_date', '<', $startDate->toDateString())
            ->sum('amount');

        $openingCashBalance = round(($priorCashIncome + $priorCashTransferIn) - ($priorCashExpense + $priorCashTransferOut), 2);

        // 2. Fetch Cash Inflows in Period
        $cashReceived = (float) FinancialTransaction::income()
            ->where('payment_method', 'cash')
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        // 3. Fetch Cash Outflows in Period
        $cashPaid = (float) FinancialTransaction::expense()
            ->where('payment_method', 'cash')
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        // 4. Fund Transfers in Period
        $cashTransfersIn = (float) FundTransfer::where('to_account', 'cash')
            ->whereBetween('transfer_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $cashTransfersOut = (float) FundTransfer::where('from_account', 'cash')
            ->whereBetween('transfer_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('amount');

        $currentCashBalance = round($openingCashBalance + $cashReceived + $cashTransfersIn - $cashPaid - $cashTransfersOut, 2);

        // Fetch chronological ledger of cash events
        $cashTxns = collect();

        $incomes = FinancialTransaction::income()
            ->with(['customer', 'category', 'creator'])
            ->where('payment_method', 'cash')
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        foreach ($incomes as $inc) {
            $cashTxns->push([
                'date' => $inc->transaction_date->format('Y-m-d'),
                'raw_date' => $inc->transaction_date->timestamp,
                'txn_number' => $inc->transaction_number,
                'type' => 'inflow',
                'category' => $inc->category?->name ?? 'Income',
                'description' => $inc->customer ? "From {$inc->customer->full_name} ({$inc->customer->customer_code})" : ($inc->description ?: 'Cash Collection'),
                'inflow' => (float) $inc->amount,
                'outflow' => 0.00,
                'operator' => $inc->creator?->name ?? 'System',
            ]);
        }

        $expenses = FinancialTransaction::expense()
            ->with(['category', 'creator'])
            ->where('payment_method', 'cash')
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        foreach ($expenses as $exp) {
            $cashTxns->push([
                'date' => $exp->transaction_date->format('Y-m-d'),
                'raw_date' => $exp->transaction_date->timestamp,
                'txn_number' => $exp->transaction_number,
                'type' => 'outflow',
                'category' => $exp->category?->name ?? 'Expense',
                'description' => $exp->description ?: 'Cash Expense',
                'inflow' => 0.00,
                'outflow' => (float) $exp->amount,
                'operator' => $exp->creator?->name ?? 'System',
            ]);
        }

        $transfers = FundTransfer::with(['creator'])
            ->where(function ($q) {
                $q->where('from_account', 'cash')->orWhere('to_account', 'cash');
            })
            ->whereBetween('transfer_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        foreach ($transfers as $trf) {
            $isOut = ($trf->from_account === 'cash');
            $cashTxns->push([
                'date' => $trf->transfer_date->format('Y-m-d'),
                'raw_date' => $trf->transfer_date->timestamp,
                'txn_number' => $trf->transfer_number,
                'type' => $isOut ? 'transfer_out' : 'transfer_in',
                'category' => 'Internal Transfer',
                'description' => $isOut ? "Transfer Cash -> {$trf->to_account} ({$trf->notes})" : "Transfer {$trf->from_account} -> Cash ({$trf->notes})",
                'inflow' => $isOut ? 0.00 : (float) $trf->amount,
                'outflow' => $isOut ? (float) $trf->amount : 0.00,
                'operator' => $trf->creator?->name ?? 'System',
            ]);
        }

        $sortedTxns = $cashTxns->sortBy('raw_date')->values();
        $runningBal = $openingCashBalance;
        $ledgerEntries = $sortedTxns->map(function ($item) use (&$runningBal) {
            $runningBal = round($runningBal + $item['inflow'] - $item['outflow'], 2);
            $item['balance'] = $runningBal;

            return $item;
        })->reverse()->values();

        return view('admin.reports.cash_in_hand', compact(
            'startDate',
            'endDate',
            'openingCashBalance',
            'cashReceived',
            'cashPaid',
            'cashTransfersIn',
            'cashTransfersOut',
            'currentCashBalance',
            'ledgerEntries'
        ));
    }

    /**
     * E. Due Amount Check by Month
     */
    public function dueByMonth(Request $request): View
    {
        $this->authorizeReportView();

        $selectedMonth = $request->query('month', date('Y-m'));

        $query = Bill::with(['customer.package', 'customer.area'])
            ->where('billing_month', $selectedMonth)
            ->where('due_amount', '>', 0)
            ->orderByDesc('due_amount');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $totalMonthBilled = (float) Bill::where('billing_month', $selectedMonth)->sum('payable_amount');
        $totalMonthCollected = (float) Bill::where('billing_month', $selectedMonth)->sum('paid_amount');
        $totalMonthDue = (float) Bill::where('billing_month', $selectedMonth)->sum('due_amount');

        $dueBills = $query->paginate(25)->withQueryString();

        return view('admin.reports.due_by_month', compact(
            'selectedMonth',
            'totalMonthBilled',
            'totalMonthCollected',
            'totalMonthDue',
            'dueBills'
        ));
    }

    /**
     * F. Expired / Extended Customers
     */
    public function expiredExtended(Request $request): View
    {
        $this->authorizeReportView();

        $filter = $request->query('filter', 'all'); // all, expired, extended

        $query = Customer::with(['package', 'area']);

        if ($filter === 'expired') {
            $query->where(function ($q) {
                $q->where('status', 'expired')
                    ->orWhereDate('expiry_date', '<', today());
            });
        } elseif ($filter === 'extended') {
            // Extended customers are identified by having notes/audit trails or valid expiry while past regular cycle
            $query->whereNotNull('expiry_date')
                ->where('notes', 'like', '%Extended%')
                ->orWhere('status', 'active')->whereDate('expiry_date', '>=', today());
        } else {
            $query->where(function ($q) {
                $q->whereIn('status', ['expired', 'suspended'])
                    ->orWhereDate('expiry_date', '<=', today()->addDays(5));
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('expiry_date', 'asc')->paginate(20)->withQueryString();

        $expiredCount = Customer::where('status', 'expired')->orWhereDate('expiry_date', '<', today())->count();
        $expiringIn3Days = Customer::whereDate('expiry_date', '>=', today())
            ->whereDate('expiry_date', '<=', today()->addDays(3))
            ->count();

        return view('admin.reports.expired_extended', compact(
            'customers',
            'filter',
            'expiredCount',
            'expiringIn3Days'
        ));
    }

    /**
     * G. Expense Report
     */
    public function expenseReport(Request $request): View
    {
        $this->authorizeReportView('expenses');

        $startDate = $request->filled('start_date') ? Carbon::parse($request->start_date)->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? Carbon::parse($request->end_date)->endOfDay() : now()->endOfMonth();

        $query = FinancialTransaction::expense()
            ->with(['category', 'creator'])
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderByDesc('transaction_date');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $totalExpense = (float) (clone $query)->sum('amount');
        $expenses = $query->paginate(20)->withQueryString();
        $categories = FinancialCategory::expense()->get();

        return view('admin.reports.expense_report', compact(
            'startDate',
            'endDate',
            'totalExpense',
            'expenses',
            'categories'
        ));
    }

    /**
     * H. Income Report
     */
    public function incomeReport(Request $request): View
    {
        $this->authorizeReportView('incomes');

        $startDate = $request->filled('start_date') ? Carbon::parse($request->start_date)->startOfDay() : now()->startOfMonth();
        $endDate = $request->filled('end_date') ? Carbon::parse($request->end_date)->endOfDay() : now()->endOfMonth();

        $query = FinancialTransaction::income()
            ->with(['category', 'customer', 'creator'])
            ->whereBetween('transaction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderByDesc('transaction_date');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%");
                    });
            });
        }

        $totalIncome = (float) (clone $query)->sum('amount');
        $incomes = $query->paginate(20)->withQueryString();
        $categories = FinancialCategory::income()->get();

        return view('admin.reports.income_report', compact(
            'startDate',
            'endDate',
            'totalIncome',
            'incomes',
            'categories'
        ));
    }

    /**
     * I. Payment History
     */
    public function paymentHistory(Request $request): View
    {
        $this->authorizeReportView();

        $query = Payment::with(['customer.package', 'bill', 'verifier', 'creator'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('payment_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('payment_date', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhere('sender_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $totalAmount = (float) (clone $query)->sum('amount');
        $payments = $query->paginate(20)->withQueryString();

        return view('admin.reports.payment_history', compact('payments', 'totalAmount'));
    }

    /**
     * J. Running Month Due
     */
    public function runningMonthDue(Request $request): View
    {
        $this->authorizeReportView();

        $currentMonth = date('Y-m');

        $totalBilled = (float) Bill::where('billing_month', $currentMonth)->sum('payable_amount');
        $totalCollected = (float) Bill::where('billing_month', $currentMonth)->sum('paid_amount');
        $totalDue = (float) Bill::where('billing_month', $currentMonth)->sum('due_amount');
        $collectionRate = $totalBilled > 0 ? round(($totalCollected / $totalBilled) * 100, 1) : 0;

        $query = Bill::with(['customer.package', 'customer.area'])
            ->where('billing_month', $currentMonth)
            ->where('due_amount', '>', 0)
            ->orderByDesc('due_amount');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $overdueBills = $query->paginate(20)->withQueryString();

        return view('admin.reports.running_month_due', compact(
            'currentMonth',
            'totalBilled',
            'totalCollected',
            'totalDue',
            'collectionRate',
            'overdueBills'
        ));
    }

    /**
     * K. Search Money Receipt
     */
    public function receiptSearch(Request $request): View
    {
        $this->authorizeReportView();

        $search = trim($request->query('query', ''));
        $receipts = collect();

        if ($search !== '') {
            $receipts = Payment::with(['customer.package', 'bill', 'verifier'])
                ->where(function ($q) use ($search) {
                    $q->where('payment_number', 'like', "%{$search}%")
                        ->orWhere('transaction_id', 'like', "%{$search}%")
                        ->orWhere('sender_number', 'like', "%{$search}%")
                        ->orWhereHas('bill', function ($bq) use ($search) {
                            $bq->where('bill_number', 'like', "%{$search}%");
                        })
                        ->orWhereHas('customer', function ($cq) use ($search) {
                            $cq->where('customer_code', 'like', "%{$search}%")
                                ->orWhere('full_name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('pppoe_username', 'like', "%{$search}%");
                        });
                })
                ->orderByDesc('id')
                ->take(30)
                ->get();
        }

        return view('admin.reports.receipt_search', compact('search', 'receipts'));
    }

    /**
     * L. Manager Balance Log
     */
    public function managerBalanceLog(Request $request): View
    {
        $this->authorizeReportView();

        $query = ManagerBalanceTransaction::with(['manager', 'creator'])->orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('manager_id')) {
            $query->where('manager_id', $request->manager_id);
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.reports.manager_balance_log', compact('logs'));
    }
}
