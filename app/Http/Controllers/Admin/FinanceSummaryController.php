<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use Carbon\Carbon;

class FinanceSummaryController extends Controller
{
    /**
     * Authorize finance view permission.
     */
    protected function authorizeFinanceView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('finance.view'))) {
            return;
        }

        abort(403, 'Unauthorized access to financial summary.');
    }

    /**
     * Display real financial summary metrics and P&L breakdown.
     */
    public function index()
    {
        $this->authorizeFinanceView();

        $today = Carbon::today();
        $thisMonth = Carbon::now()->month;
        $thisYear = Carbon::now()->year;

        // Incomes
        $todayIncome = (float) FinancialTransaction::income()->whereDate('transaction_date', $today)->sum('amount');
        $monthIncome = (float) FinancialTransaction::income()->whereMonth('transaction_date', $thisMonth)->whereYear('transaction_date', $thisYear)->sum('amount');
        $yearIncome = (float) FinancialTransaction::income()->whereYear('transaction_date', $thisYear)->sum('amount');
        $totalIncome = (float) FinancialTransaction::income()->sum('amount');

        // Expenses
        $todayExpense = (float) FinancialTransaction::expense()->whereDate('transaction_date', $today)->sum('amount');
        $monthExpense = (float) FinancialTransaction::expense()->whereMonth('transaction_date', $thisMonth)->whereYear('transaction_date', $thisYear)->sum('amount');
        $yearExpense = (float) FinancialTransaction::expense()->whereYear('transaction_date', $thisYear)->sum('amount');
        $totalExpense = (float) FinancialTransaction::expense()->sum('amount');

        // Net Profits (Profit = Income - Expense)
        $todayNetProfit = $todayIncome - $todayExpense;
        $monthNetProfit = $monthIncome - $monthExpense;
        $yearNetProfit = $yearIncome - $yearExpense;
        $totalNetProfit = $totalIncome - $totalExpense;

        // Customer Collections & Dues (Actual external payments collected, excluding account_credit)
        $totalCollectedPayments = (float) Payment::collections()->sum('amount');
        $totalOutstandingDue = (float) Bill::unpaid()->sum('due_amount');
        $totalOverdueAmount = (float) Bill::overdue()->sum('due_amount');

        // Monthly P&L Breakdown Table (Jan - Dec of current year)
        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $mIncome = (float) FinancialTransaction::income()
                ->whereMonth('transaction_date', $m)
                ->whereYear('transaction_date', $thisYear)
                ->sum('amount');

            $mExpense = (float) FinancialTransaction::expense()
                ->whereMonth('transaction_date', $m)
                ->whereYear('transaction_date', $thisYear)
                ->sum('amount');

            $monthlyData[] = [
                'month' => Carbon::createFromDate($thisYear, $m, 1)->format('F'),
                'income' => $mIncome,
                'expense' => $mExpense,
            ];
        }

        // Income by Category (Current Month)
        $incomeByCategory = FinancialTransaction::income()
            ->whereMonth('transaction_date', $thisMonth)
            ->whereYear('transaction_date', $thisYear)
            ->join('financial_categories', 'financial_transactions.category_id', '=', 'financial_categories.id')
            ->selectRaw('financial_categories.name as category_name, sum(financial_transactions.amount) as total')
            ->groupBy('financial_categories.id', 'financial_categories.name')
            ->get();

        // Expense by Category (Current Year)
        $expenseByCategory = FinancialCategory::expense()
            ->withSum(['transactions' => function ($q) use ($thisYear) {
                $q->whereYear('transaction_date', $thisYear);
            }], 'amount')
            ->get()
            ->filter(fn ($cat) => ($cat->transactions_sum_amount ?? 0) > 0);

        // Income by Method (Current Year)
        $incomeByMethod = FinancialTransaction::income()
            ->whereYear('transaction_date', $thisYear)
            ->selectRaw('payment_method, sum(amount) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');

        // 14-Day Daily Trend for Visual Analytics
        $dailyTrend = [];
        $hasDailyData = false;
        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dInc = (float) FinancialTransaction::income()->whereDate('transaction_date', $date)->sum('amount');
            $dExp = (float) FinancialTransaction::expense()->whereDate('transaction_date', $date)->sum('amount');
            if ($dInc > 0 || $dExp > 0) {
                $hasDailyData = true;
            }
            $dailyTrend[] = [
                'date' => $date->format('d M'),
                'income' => $dInc,
                'expense' => $dExp,
                'profit' => $dInc - $dExp,
            ];
        }

        // Recent Financial Transactions (last 10)
        $recentTransactions = FinancialTransaction::with(['category', 'customer', 'creator'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('admin.finance.summary', compact(
            'todayIncome',
            'monthIncome',
            'yearIncome',
            'totalIncome',
            'todayExpense',
            'monthExpense',
            'yearExpense',
            'totalExpense',
            'todayNetProfit',
            'monthNetProfit',
            'yearNetProfit',
            'totalNetProfit',
            'totalCollectedPayments',
            'totalOutstandingDue',
            'totalOverdueAmount',
            'monthlyData',
            'incomeByCategory',
            'expenseByCategory',
            'incomeByMethod',
            'dailyTrend',
            'hasDailyData',
            'recentTransactions'
        ));
    }
}
