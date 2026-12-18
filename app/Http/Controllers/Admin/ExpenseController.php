<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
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

        abort(403, 'Unauthorized access to financial expense ledger.');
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

        abort(403, 'Unauthorized access to manage financial expense records.');
    }

    /**
     * Display the Expense Ledger.
     */
    public function index(Request $request)
    {
        $this->authorizeFinanceView();

        $query = FinancialTransaction::expense()->with(['category', 'creator'])->orderByDesc('transaction_date')->orderByDesc('id');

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
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $totalFiltered = (float) (clone $query)->sum('amount');
        $expenses = $query->paginate(20)->withQueryString();
        $categories = FinancialCategory::expense()->get();

        // Real calculations
        $todayExpense = (float) FinancialTransaction::expense()->whereDate('transaction_date', today())->sum('amount');
        $monthExpense = (float) FinancialTransaction::expense()->whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year)->sum('amount');
        $yearExpense = (float) FinancialTransaction::expense()->whereYear('transaction_date', now()->year)->sum('amount');

        return view('admin.finance.expense', compact(
            'expenses',
            'categories',
            'todayExpense',
            'monthExpense',
            'yearExpense',
            'totalFiltered'
        ));
    }

    /**
     * Store a new expense transaction.
     */
    public function store(Request $request)
    {
        $this->authorizeFinanceManage();

        $validated = $request->validate([
            'category_id' => ['required', 'exists:financial_categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:bkash,nagad,rocket,bank,cash'],
            'reference' => ['nullable', 'string', 'max:100'],
            'vendor' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $description = $validated['description'] ?? null;
        if ($request->filled('vendor')) {
            $vendor = trim($request->vendor);
            $description = $description ? "Payee: {$vendor} | {$description}" : "Payee: {$vendor}";
        }

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('receipts/expenses', 'public');
        }

        $txn = FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('expense'),
            'category_id' => $validated['category_id'],
            'type' => 'expense',
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'description' => $description,
            'receipt_path' => $receiptPath,
            'created_by' => auth()->id(),
        ]);

        AuditLog::log(
            'create_expense',
            'FinancialTransaction',
            $txn->id,
            null,
            ['transaction_number' => $txn->transaction_number, 'amount' => $txn->amount],
            "Recorded expense #{$txn->transaction_number} of ৳{$txn->amount}",
            auth()->id()
        );

        return back()->with('success', "Expense #{$txn->transaction_number} recorded successfully.");
    }

    /**
     * Update an existing expense transaction.
     */
    public function update(Request $request, FinancialTransaction $expense)
    {
        $this->authorizeFinanceManage();

        $validated = $request->validate([
            'category_id' => ['required', 'exists:financial_categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:bkash,nagad,rocket,bank,cash'],
            'reference' => ['nullable', 'string', 'max:100'],
            'vendor' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $description = $validated['description'] ?? null;
        if ($request->filled('vendor')) {
            $vendor = trim($request->vendor);
            $description = $description ? "Payee: {$vendor} | {$description}" : "Payee: {$vendor}";
        }

        $updateData = [
            'category_id' => $validated['category_id'],
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'payment_method' => $validated['payment_method'],
            'reference' => $validated['reference'] ?? null,
            'description' => $description,
        ];

        if ($request->hasFile('receipt')) {
            if ($expense->receipt_path && Storage::disk('public')->exists($expense->receipt_path)) {
                Storage::disk('public')->delete($expense->receipt_path);
            }
            $updateData['receipt_path'] = $request->file('receipt')->store('receipts/expenses', 'public');
        }

        $oldAmount = $expense->amount;
        $expense->update($updateData);

        AuditLog::log(
            'update_expense',
            'FinancialTransaction',
            $expense->id,
            ['amount' => $oldAmount],
            ['amount' => $expense->amount],
            "Updated expense #{$expense->transaction_number}",
            auth()->id()
        );

        return back()->with('success', "Expense #{$expense->transaction_number} updated.");
    }

    /**
     * View or download an expense attachment proof.
     */
    public function receipt(FinancialTransaction $expense)
    {
        $this->authorizeFinanceView();

        if (! $expense->receipt_path || ! Storage::disk('public')->exists($expense->receipt_path)) {
            abort(404, 'Receipt document not found.');
        }

        return response()->file(Storage::disk('public')->path($expense->receipt_path));
    }

    /**
     * Delete an expense transaction.
     */
    public function destroy(FinancialTransaction $expense)
    {
        $this->authorizeFinanceManage();

        $num = $expense->transaction_number;
        $expense->delete();

        AuditLog::log(
            'delete_expense',
            'FinancialTransaction',
            null,
            ['transaction_number' => $num],
            null,
            "Deleted expense transaction #{$num}",
            auth()->id()
        );

        return back()->with('success', "Expense entry #{$num} removed.");
    }
}
