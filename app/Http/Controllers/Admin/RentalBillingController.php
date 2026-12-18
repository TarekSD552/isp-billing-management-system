<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RentalBill;
use App\Models\RentalPartner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RentalBillingController extends Controller
{
    protected function authorizeBilling(): void
    {
        if (! auth()->user()->hasPermission('olt.manage') && ! auth()->user()->hasPermission('billing.view') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Rental Billing requires olt.manage or billing.view permission.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizeBilling();

        $query = RentalBill::with('partner')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('partner_id')) {
            $query->where('partner_id', $request->partner_id);
        }

        if ($request->filled('billing_period')) {
            $query->where('billing_period', $request->billing_period);
        }

        $bills = $query->paginate(20)->withQueryString();
        $partners = RentalPartner::where('status', 'active')->orderBy('name')->get();

        $stats = [
            'total_billed' => RentalBill::sum('amount'),
            'total_collected' => RentalBill::sum('paid_amount'),
            'total_due' => RentalBill::whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->sum('due_amount'),
            'unpaid_count' => RentalBill::where('status', 'unpaid')->count(),
        ];

        return view('admin.rentals.billing.index', compact('bills', 'partners', 'stats'));
    }

    public function create(): View
    {
        $this->authorizeBilling();

        $partners = RentalPartner::where('status', 'active')->orderBy('name')->get();

        return view('admin.rentals.billing.create', compact('partners'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeBilling();

        $validated = $request->validate([
            'partner_id' => ['required', 'exists:rental_partners,id'],
            'billing_period' => ['required', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $partner = RentalPartner::findOrFail($validated['partner_id']);

        $bill = RentalBill::create([
            'partner_id' => $partner->id,
            'bill_number' => RentalBill::generateBillNumber(),
            'billing_period' => $validated['billing_period'],
            'amount' => $validated['amount'],
            'paid_amount' => 0.00,
            'due_amount' => $validated['amount'],
            'status' => 'unpaid',
            'due_date' => $validated['due_date'],
            'notes' => $validated['notes'],
            'created_by' => auth()->id(),
        ]);

        AuditLog::record(
            'rental_bill_generated',
            "Generated rental invoice {$bill->bill_number} for partner {$partner->name} (Period: {$bill->billing_period}, Amount: {$bill->amount})",
            $bill,
            ['partner' => $partner->name, 'amount' => $bill->amount]
        );

        return redirect()->route('admin.rentals.billing.index')->with('success', "Rental Invoice {$bill->bill_number} generated successfully.");
    }

    public function recordPayment(Request $request, RentalBill $bill): RedirectResponse
    {
        $this->authorizeBilling();

        $validated = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:1', 'max:'.$bill->due_amount],
            'payment_method' => ['required', 'string', 'in:cash,bank,bkash,nagad,rocket'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $paidAmount = (float) $bill->paid_amount + (float) $validated['payment_amount'];
        $dueAmount = max(0, (float) $bill->amount - $paidAmount);
        $status = $dueAmount <= 0 ? 'paid' : 'partially_paid';

        $bill->update([
            'paid_amount' => $paidAmount,
            'due_amount' => $dueAmount,
            'status' => $status,
            'paid_at' => now(),
            'payment_method' => $validated['payment_method'],
            'transaction_reference' => $validated['transaction_reference'] ?? $bill->transaction_reference,
            'notes' => $validated['notes'] ?? $bill->notes,
        ]);

        AuditLog::record(
            'rental_payment_received',
            "Received rental payment of {$validated['payment_amount']} for bill {$bill->bill_number} (Method: {$validated['payment_method']})",
            $bill,
            $validated
        );

        return redirect()->route('admin.rentals.billing.index')->with('success', "Payment of {$validated['payment_amount']} recorded for invoice {$bill->bill_number}.");
    }

    public function show(RentalBill $bill): View
    {
        $this->authorizeBilling();
        $bill->load('partner', 'creator');

        return view('admin.rentals.billing.show', compact('bill'));
    }
}
