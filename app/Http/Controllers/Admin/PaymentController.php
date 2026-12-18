<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\BillingService;
use App\Services\Sms\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function __construct(protected BillingService $billingService) {}

    protected function authorizePermission(string $permission): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission($permission))) {
            return;
        }

        abort(403, "Unauthorized. You do not have the [{$permission}] permission to perform this action.");
    }

    /**
     * Display a listing of payment transactions.
     */
    public function index(Request $request)
    {
        $this->authorizePermission('billing.view');

        $query = Payment::with(['customer', 'bill', 'verifier'])->orderByDesc('id');

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Method filter
        if ($request->filled('method')) {
            $query->where('payment_method', $request->method);
        }

        // Search by customer name, code, payment number, or transaction ID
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

        $payments = $query->paginate(20)->withQueryString();

        // Metrics for quick navigation (Approved subscriber collections only, excluding internal credit adjustments)
        $pendingCount = Payment::where('status', 'pending')->count();
        $approvedToday = (float) Payment::collections()->whereDate('payment_date', today())->sum('amount');
        $approvedMonth = (float) Payment::collections()->whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)->sum('amount');

        return view('admin.payments.index', compact('payments', 'pendingCount', 'approvedToday', 'approvedMonth'));
    }

    /**
     * Show form for recording an offline/manual payment.
     */
    public function create(Request $request)
    {
        $this->authorizePermission('billing.create');

        $customers = Customer::orderBy('full_name')->get();
        $selectedCustomer = null;
        $selectedBill = null;
        $unpaidBills = collect();

        if ($request->filled('bill_id')) {
            $selectedBill = Bill::find($request->bill_id);
            if ($selectedBill) {
                $selectedCustomer = $selectedBill->customer;
            }
        }

        if (! $selectedCustomer && $request->filled('customer_id')) {
            $selectedCustomer = Customer::find($request->customer_id);
        }

        if ($selectedCustomer) {
            $unpaidBills = $selectedCustomer->bills()->unpaid()->orderBy('billing_month')->get();
            if ($selectedBill && (int) $selectedBill->customer_id !== (int) $selectedCustomer->id) {
                $selectedBill = null;
            }
        }

        // Build mapping of unpaid bills for all customers so frontend can dynamically select
        $unpaidBillsByCustomer = Bill::unpaid()
            ->select('id', 'customer_id', 'bill_number', 'billing_month', 'due_amount', 'payable_amount')
            ->orderBy('billing_month')
            ->get()
            ->groupBy('customer_id');

        return view('admin.payments.create', compact('customers', 'selectedCustomer', 'selectedBill', 'unpaidBills', 'unpaidBillsByCustomer'));
    }

    /**
     * Store a manually created payment.
     */
    public function store(Request $request)
    {
        $this->authorizePermission('billing.create');

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'bill_id' => ['nullable', 'exists:bills,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:bkash,nagad,rocket,bank,cash'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'sender_number' => ['nullable', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'], // 5MB max
            'auto_approve' => ['nullable', 'boolean'],
        ]);

        $bill = null;
        if (! empty($validated['bill_id'])) {
            $bill = Bill::find($validated['bill_id']);
            if (! $bill || (int) $bill->customer_id !== (int) $validated['customer_id']) {
                return back()->withInput()->with('error', 'The selected invoice does not belong to the selected subscriber.');
            }
            if ($bill->status === 'paid' || (float) $bill->due_amount <= 0) {
                return back()->withInput()->with('error', "Invoice #{$bill->bill_number} is already paid in full.");
            }
        }

        if (! empty($validated['transaction_id'])) {
            $existing = Payment::where('transaction_id', $validated['transaction_id'])
                ->whereIn('status', ['pending', 'approved'])
                ->exists();
            if ($existing) {
                return back()->withInput()->with('error', 'A payment with this transaction ID has already been recorded.');
            }
        }

        $screenshotPath = null;
        if ($request->hasFile('screenshot')) {
            $file = $request->file('screenshot');
            $content = @file_get_contents($file->getRealPath());
            if ($content !== false && preg_match('/<\?php|<\?=|<script/i', $content)) {
                return back()->withInput()->with('error', 'The uploaded payment slip contains invalid or unsafe file contents.');
            }
            // Store privately in tenant directory on the local private disk
            $tenantId = tenant('id') ?: 'default';
            $screenshotPath = $file->store("tenants/{$tenantId}/payments/screenshots", 'local');
        }

        $billingMonth = $bill ? $bill->billing_month : date('Y-m', strtotime($validated['payment_date']));

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $validated['customer_id'],
            'bill_id' => $validated['bill_id'] ?? null,
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'transaction_id' => $validated['transaction_id'] ?? null,
            'sender_number' => $validated['sender_number'] ?? null,
            'screenshot_path' => $screenshotPath,
            'payment_date' => $validated['payment_date'],
            'billing_month' => $billingMonth,
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
            'created_by' => auth()->id(),
        ]);

        // If direct staff collection / auto_approve selected
        if ($request->boolean('auto_approve')) {
            if (! auth()->user()->hasPermission('billing.verify_payment') && ! auth()->user()->isSuperAdmin()) {
                abort(403, 'Unauthorized. Payment approval requires billing.verify_payment permission.');
            }

            $this->billingService->approvePayment($payment, auth()->user(), 'Auto-approved during administrative entry.');

            return redirect()->route('admin.payments.show', $payment)
                ->with('success', "Payment #{$payment->payment_number} recorded and approved successfully.");
        }

        AuditLog::log(
            'create_payment',
            'Payment',
            $payment->id,
            null,
            ['payment_number' => $payment->payment_number, 'amount' => $payment->amount],
            "Recorded manual payment #{$payment->payment_number} for customer ID {$payment->customer_id}",
            auth()->id()
        );

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', "Payment #{$payment->payment_number} submitted and awaiting verification.");
    }

    /**
     * Display payment verification details.
     */
    public function show(Payment $payment)
    {
        $this->authorizePermission('billing.view');

        $payment->load(['customer.area', 'bill', 'verifier', 'creator']);

        return view('admin.payments.show', compact('payment'));
    }

    /**
     * Approve a pending payment.
     */
    public function approve(Request $request, Payment $payment)
    {
        if (! auth()->user()->hasPermission('billing.verify_payment') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Payment approval requires billing.verify_payment permission.');
        }

        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $payment->isPending()) {
            return back()->with('error', 'This payment has already been processed and cannot be approved again.');
        }

        $this->billingService->approvePayment($payment, auth()->user(), $request->admin_notes);

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', "Payment #{$payment->payment_number} has been approved and customer billing balance updated.");
    }

    /**
     * Reject a pending payment.
     */
    public function reject(Request $request, Payment $payment)
    {
        if (! auth()->user()->hasPermission('billing.verify_payment') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Payment rejection requires billing.verify_payment permission.');
        }

        $request->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:500'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $payment->isPending()) {
            return back()->with('error', 'This payment has already been processed and cannot be rejected again.');
        }

        $this->billingService->rejectPayment(
            $payment,
            auth()->user(),
            $request->rejection_reason,
            $request->admin_notes
        );

        return redirect()->route('admin.payments.show', $payment)
            ->with('warning', "Payment #{$payment->payment_number} has been rejected.");
    }

    /**
     * Display printable payment receipt.
     */
    public function receipt(Payment $payment)
    {
        $this->authorizePermission('billing.view');

        if (! $payment->isApproved()) {
            return redirect()->route('admin.payments.show', $payment)
                ->with('error', 'Payment receipt is only available once the payment has been verified and approved.');
        }

        $payment->load(['customer.area', 'bill', 'verifier']);

        return view('admin.payments.receipt', compact('payment'));
    }

    /**
     * Securely serve payment screenshot (protected from unauthorized/public access).
     */
    public function screenshot(Payment $payment)
    {
        $this->authorizePermission('billing.view');

        if (! $payment->screenshot_path || ! Storage::disk('local')->exists($payment->screenshot_path)) {
            abort(404, 'Payment slip attachment not found.');
        }

        return Storage::disk('local')->response($payment->screenshot_path);
    }

    /**
     * Send payment receipt SMS to customer.
     */
    public function sendReceiptSms(Payment $payment)
    {
        $this->authorizePermission('billing.verify_payment');

        if (! $payment->isApproved()) {
            return back()->with('error', 'Only approved payments can generate receipt SMS.');
        }

        $customer = $payment->customer;
        $smsService = app(SmsService::class);
        $log = $smsService->sendEvent('payment_receipt', $customer, [
            'payment_amount' => $payment->amount,
            'trx_id' => $payment->transaction_id ?: $payment->payment_number,
            'due_amount' => $customer->balance,
        ]);

        if ($log && $log->status === 'sent') {
            return back()->with('success', 'Payment receipt SMS sent successfully.');
        } elseif ($log && $log->status === 'not_configured') {
            return back()->with('warning', 'SMS Gateway is not configured. Logged with status "Not Configured".');
        } elseif ($log && $log->status === 'disabled') {
            return back()->with('warning', 'Payment receipt SMS is disabled in settings.');
        } else {
            return back()->with('info', 'Payment receipt SMS logged: '.ucfirst($log?->status ?? 'processed'));
        }
    }
}
