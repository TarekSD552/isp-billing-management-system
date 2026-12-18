<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Services\BillingService;
use App\Services\Notification\NotificationService;
use App\Services\Sms\SmsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class BillController extends Controller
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
     * Display a listing of subscriber bills.
     */
    public function index(Request $request)
    {
        $this->authorizePermission('billing.view');

        $query = Bill::with(['customer.area', 'package', 'payments'])->orderByDesc('id');

        // Filter by billing month
        if ($request->filled('month')) {
            $query->where('billing_month', $request->month);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search by customer name, code, phone, or bill number
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('pppoe_username', 'like', "%{$search}%");
                    });
            });
        }

        $bills = $query->paginate(20)->withQueryString();

        // Calculate summary metrics for current view/month
        $currentMonth = $request->month ?: date('Y-m');
        $totalBilledMonth = Bill::where('billing_month', $currentMonth)->sum('payable_amount');
        $totalCollectedMonth = Bill::where('billing_month', $currentMonth)->sum('paid_amount');
        $totalDueMonth = Bill::where('billing_month', $currentMonth)->sum('due_amount');
        $unpaidCount = Bill::where('billing_month', $currentMonth)->whereIn('status', ['unpaid', 'overdue'])->count();

        return view('admin.bills.index', compact(
            'bills',
            'currentMonth',
            'totalBilledMonth',
            'totalCollectedMonth',
            'totalDueMonth',
            'unpaidCount'
        ));
    }

    /**
     * Trigger mass monthly bill generation.
     */
    public function generate(Request $request)
    {
        $this->authorizePermission('billing.create');

        $request->validate([
            'billing_month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $result = $this->billingService->generateMonthlyBills(
            $request->billing_month,
            auth()->id()
        );

        return redirect()->route('admin.bills.index', ['month' => $request->billing_month])
            ->with('success', "Billing generated for {$result['month']}: {$result['created']} created, {$result['skipped']} skipped (already generated), Total: ৳".number_format($result['total_billed'], 2));
    }

    /**
     * Show form for creating a single bill manually.
     */
    public function create()
    {
        $this->authorizePermission('billing.create');

        $customers = Customer::whereIn('status', ['active', 'pending', 'suspended'])
            ->orderBy('full_name')
            ->get();
        $packages = Package::where('is_active', true)->get();

        return view('admin.bills.create', compact('customers', 'packages'));
    }

    /**
     * Store a manually created bill.
     */
    public function store(Request $request)
    {
        $this->authorizePermission('billing.create');

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'billing_month' => [
                'required',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
                Rule::unique('bills')->where(fn ($query) => $query->where('customer_id', $request->customer_id)),
            ],
            'billing_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:billing_date'],
            'current_bill' => ['required', 'numeric', 'min:0'],
            'previous_due' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'billing_month.unique' => 'A bill already exists for this subscriber in the specified billing month.',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $previousDue = (float) ($validated['previous_due'] ?? 0.00);
        $currentBill = (float) $validated['current_bill'];
        $discount = (float) ($validated['discount'] ?? 0.00);
        $payableAmount = max(0.00, $previousDue + $currentBill - $discount);

        $graceDays = (int) setting('billing_grace_days', 3);
        $expiryDate = Carbon::parse($validated['due_date'])->addDays($graceDays)->toDateString();

        $bill = Bill::create([
            'bill_number' => Bill::generateBillNumber($validated['billing_month']),
            'customer_id' => $customer->id,
            'package_id' => $customer->package_id,
            'billing_month' => $validated['billing_month'],
            'billing_date' => $validated['billing_date'],
            'due_date' => $validated['due_date'],
            'expiry_date' => $expiryDate,
            'previous_due' => $previousDue,
            'current_bill' => $currentBill,
            'discount' => $discount,
            'payable_amount' => $payableAmount,
            'paid_amount' => 0.00,
            'due_amount' => $payableAmount,
            'status' => 'unpaid',
            'notes' => $validated['notes'] ?? null,
            'generated_by' => auth()->id(),
        ]);

        $this->billingService->applyCustomerCreditToBill($bill, auth()->id());

        $customer->syncBalance();

        AuditLog::log(
            'create_bill_manual',
            'Bill',
            $bill->id,
            null,
            ['bill_number' => $bill->bill_number, 'amount' => $payableAmount, 'customer' => $customer->full_name],
            "Created manual bill #{$bill->bill_number} for {$customer->full_name}",
            auth()->id()
        );

        // Automated SMS & In-App Notification (Safe Fault-Isolated)
        try {
            $smsService = app(SmsService::class);
            $notificationService = app(NotificationService::class);

            $smsService->sendEvent('bill_generated', $customer, [
                'bill_amount' => $payableAmount,
                'due_date' => Carbon::parse($validated['due_date'])->format('d M, Y'),
                'billing_date' => Carbon::parse($validated['billing_date'])->format('d M, Y'),
                'due_amount' => $customer->balance,
            ]);

            if ($customer->user) {
                $notificationService->notifyCustomer(
                    $customer->user,
                    'New Bill Generated',
                    "Your monthly internet bill #{$bill->bill_number} of ৳".number_format($payableAmount, 2).' has been generated.',
                    'billing',
                    route('customer.bills.show', $bill)
                );
            }
        } catch (\Throwable $e) {
            Log::warning("Manual bill generation notification/SMS failed: {$e->getMessage()}");
        }

        return redirect()->route('admin.bills.show', $bill)
            ->with('success', "Bill #{$bill->bill_number} generated successfully.");
    }

    /**
     * Show bill details and payment records.
     */
    public function show(Bill $bill)
    {
        $this->authorizePermission('billing.view');

        $bill->load(['customer.area', 'package', 'payments.verifier', 'generator']);

        return view('admin.bills.show', compact('bill'));
    }

    /**
     * Display printable / downloadable invoice view.
     */
    public function print(Bill $bill)
    {
        $this->authorizePermission('billing.view');

        $bill->load(['customer.area', 'package', 'payments.verifier']);

        return view('admin.bills.invoice', compact('bill'));
    }
}
