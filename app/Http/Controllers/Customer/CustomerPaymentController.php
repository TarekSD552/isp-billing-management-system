<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Payment;
use App\Services\Notification\NotificationService;
use App\Services\Sms\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CustomerPaymentController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService,
        protected SmsService $smsService
    ) {}

    /**
     * Display customer payment history.
     */
    public function index()
    {
        $customer = Auth::user()->customer;
        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $payments = $customer->payments()
            ->with(['bill', 'verifier'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('customer.payments.index', compact('customer', 'payments'));
    }

    /**
     * Show payment submission form with payment instructions.
     */
    public function create(Request $request)
    {
        $customer = Auth::user()->customer;
        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $unpaidBills = $customer->bills()->unpaid()->orderBy('billing_month')->get();
        $totalDue = $customer->calculateTotalDue();
        $suggestedAmount = $totalDue > 0 ? $totalDue : $customer->effective_monthly_bill;

        return view('customer.payments.create', compact('customer', 'unpaidBills', 'totalDue', 'suggestedAmount'));
    }

    /**
     * Submit manual payment verification request.
     */
    public function store(Request $request)
    {
        $customer = Auth::user()->customer;
        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $validated = $request->validate([
            'bill_id' => ['nullable', 'exists:bills,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:bkash,nagad,rocket,bank,cash'],
            'transaction_id' => ['required_unless:payment_method,cash', 'nullable', 'string', 'max:100'],
            'sender_number' => ['nullable', 'string', 'max:50'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'], // 5MB max
        ]);

        // Ensure bill belongs to this customer if selected
        if (! empty($validated['bill_id'])) {
            $bill = Bill::where('id', $validated['bill_id'])
                ->where('customer_id', $customer->id)
                ->first();
            if (! $bill) {
                return back()->withInput()->with('error', 'Selected bill does not belong to your account.');
            }
        }

        // Duplicate payment prevention
        if (! empty($validated['transaction_id'])) {
            $existing = Payment::where('transaction_id', $validated['transaction_id'])
                ->whereIn('status', ['pending', 'approved'])
                ->exists();
            if ($existing) {
                return back()->withInput()->with('error', 'This transaction ID has already been recorded for an existing payment. Please check your transaction details or contact support.');
            }
        }

        $screenshotPath = null;
        if ($request->hasFile('screenshot')) {
            $file = $request->file('screenshot');
            $content = @file_get_contents($file->getRealPath());
            if ($content !== false && preg_match('/<\?php|<\?=|<script/i', $content)) {
                return back()->withInput()->with('error', 'The uploaded payment slip contains invalid or unsafe file contents.');
            }
            $tenantId = tenant('id') ?: 'default';
            $screenshotPath = $file->store("tenants/{$tenantId}/payments/screenshots", 'local');
        }

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $customer->id,
            'bill_id' => $validated['bill_id'] ?? null,
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'transaction_id' => $validated['transaction_id'] ?? null,
            'sender_number' => $validated['sender_number'] ?? null,
            'screenshot_path' => $screenshotPath,
            'payment_date' => $validated['payment_date'],
            'billing_month' => date('Y-m', strtotime($validated['payment_date'])),
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        AuditLog::log(
            'submit_payment',
            'Payment',
            $payment->id,
            null,
            ['payment_number' => $payment->payment_number, 'amount' => $payment->amount, 'method' => $payment->payment_method],
            "Subscriber submitted payment #{$payment->payment_number} of ৳{$payment->amount} via {$payment->payment_method}",
            Auth::id()
        );

        // Notify billing staff
        $this->notificationService->notifyStaffWithPermission(
            'billing.manage',
            'New Payment Submission',
            "Subscriber {$customer->full_name} ({$customer->customer_code}) submitted payment #{$payment->payment_number} of ৳".number_format($payment->amount, 2)." via {$payment->payment_method}.",
            'billing',
            route('admin.payments.show', $payment)
        );

        // Send payment_received SMS safely
        $this->smsService->sendEvent('payment_received', $customer, [
            'payment_amount' => $payment->amount,
        ]);

        return redirect()->route('customer.payments.index')
            ->with('success', "Payment #{$payment->payment_number} submitted successfully. Our billing department will verify and approve your payment shortly.");
    }

    /**
     * Printable receipt for subscriber.
     */
    public function receipt(Payment $payment)
    {
        $customer = Auth::user()->customer;
        if (! $customer || $payment->customer_id !== $customer->id) {
            abort(403, 'Unauthorized access to payment receipt.');
        }

        if (! $payment->isApproved()) {
            return redirect()->route('customer.payments.index')
                ->with('warning', 'Receipt is only available once the payment has been verified and approved.');
        }

        $payment->load(['customer.area', 'bill', 'verifier']);

        return view('admin.payments.receipt', compact('payment'));
    }

    /**
     * Securely stream customer's own uploaded slip.
     */
    public function screenshot(Payment $payment)
    {
        $customer = Auth::user()->customer;
        if (! $customer || $payment->customer_id !== $customer->id) {
            abort(403, 'Unauthorized access to payment slip.');
        }

        if (! $payment->screenshot_path || ! Storage::disk('local')->exists($payment->screenshot_path)) {
            abort(404, 'Payment slip attachment not found.');
        }

        return Storage::disk('local')->response($payment->screenshot_path);
    }
}
