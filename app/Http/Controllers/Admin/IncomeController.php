<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;

class IncomeController extends Controller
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

        abort(403, 'Unauthorized access to financial income ledger.');
    }

    /**
     * Authorize finance management permission.
     */
    protected function authorizeFinanceManage(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('finance.manage'))) {
            return;
        }

        abort(403, 'Unauthorized access to manage financial income records.');
    }

    /**
     * Display the Income Ledger.
     */
    public function index(Request $request)
    {
        $this->authorizeFinanceView();

        $query = FinancialTransaction::income()->with(['category', 'customer', 'creator'])->orderByDesc('transaction_date')->orderByDesc('id');

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by payment method
        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        // Search reference or description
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

        $totalFiltered = (float) (clone $query)->sum('amount');
        $incomes = $query->paginate(20)->withQueryString();
        $categories = FinancialCategory::income()->get();

        // Real calculations
        $todayIncome = (float) FinancialTransaction::income()->whereDate('transaction_date', today())->sum('amount');
        $monthIncome = (float) FinancialTransaction::income()->whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year)->sum('amount');
        $yearIncome = (float) FinancialTransaction::income()->whereYear('transaction_date', now()->year)->sum('amount');

        return view('admin.finance.income', compact(
            'incomes',
            'categories',
            'todayIncome',
            'monthIncome',
            'yearIncome',
            'totalFiltered'
        ));
    }

    /**
     * Store a manual non-subscription income (e.g. installation fee, equipment sale).
     */
    public function store(Request $request)
    {
        $this->authorizeFinanceManage();

        $validated = $request->validate([
            'category_id' => ['required', 'exists:financial_categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:bkash,nagad,rocket,bank,cash'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $txn = FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
            'category_id' => $validated['category_id'],
            'type' => 'income',
            'customer_id' => $validated['customer_id'] ?? null,
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'description' => $validated['description'] ?? null,
            'created_by' => auth()->id(),
        ]);

        AuditLog::log(
            'create_income',
            'FinancialTransaction',
            $txn->id,
            null,
            ['transaction_number' => $txn->transaction_number, 'amount' => $txn->amount],
            "Recorded income #{$txn->transaction_number} of ৳{$txn->amount}",
            auth()->id()
        );

        return back()->with('success', "Income #{$txn->transaction_number} recorded successfully.");
    }

    /**
     * Delete an income entry (if not system-linked to a payment).
     */
    public function destroy(FinancialTransaction $income)
    {
        $this->authorizeFinanceManage();

        if ($income->payment_id !== null) {
            return back()->with('error', 'Subscriber payment income records cannot be deleted directly. Void the payment instead.');
        }

        $num = $income->transaction_number;
        $income->delete();

        AuditLog::log(
            'delete_income',
            'FinancialTransaction',
            null,
            ['transaction_number' => $num],
            null,
            "Deleted income transaction #{$num}",
            auth()->id()
        );

        return back()->with('success', "Income entry #{$num} removed.");
    }
}
