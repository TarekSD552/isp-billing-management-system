<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Recharge;
use App\Models\User;
use App\Services\RechargeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RechargeController extends Controller
{
    public function __construct(
        protected RechargeService $rechargeService
    ) {}

    protected function authorizePermission(string $permission): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission($permission))) {
            return;
        }

        abort(403, "Unauthorized. You do not have the [{$permission}] permission to perform this action.");
    }

    /**
     * Display a listing of all subscriber recharges with real metrics and filters.
     */
    public function index(Request $request): View
    {
        $this->authorizePermission('recharge.view');

        $query = Recharge::with(['customer', 'package', 'creator', 'payment'])->orderByDesc('id');

        // Search: Customer ID, Code, Name, Phone, Recharge Number, Transaction ID
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('recharge_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by Date
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        // Filter by Package
        if ($request->filled('package_id')) {
            $query->where('package_id', $request->package_id);
        }

        // Filter by Payment Method
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        // Filter by Staff / Performed By
        if ($request->filled('created_by')) {
            $query->where('created_by', $request->created_by);
        }

        $recharges = $query->paginate(20)->withQueryString();

        // Real Database Summary Cards — ZERO FAKE DATA
        $todayRecharges = Recharge::whereDate('created_at', today())->count();
        $todayCollection = (float) Recharge::whereDate('created_at', today())->sum('amount_received');
        $monthRecharges = Recharge::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();
        $monthCollection = (float) Recharge::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('amount_received');

        $packages = Package::where('is_active', true)->orderBy('name')->get();
        $staffUsers = User::whereIn('user_type', ['admin', 'super-admin', 'staff'])->orderBy('name')->get();

        return view('admin.recharges.index', compact(
            'recharges',
            'todayRecharges',
            'todayCollection',
            'monthRecharges',
            'monthCollection',
            'packages',
            'staffUsers'
        ));
    }

    /**
     * Show form for recharging a subscriber.
     */
    public function create(Request $request): View
    {
        $this->authorizePermission('recharge.create');

        $selectedCustomer = null;
        $customers = Customer::whereIn('status', ['active', 'suspended', 'expired', 'pending'])
            ->with(['package', 'area', 'router'])
            ->orderBy('full_name')
            ->get();

        if ($request->filled('customer_id')) {
            $selectedCustomer = Customer::with(['package', 'area', 'router'])->find($request->customer_id);
        }

        $packages = Package::where('is_active', true)->orderBy('name')->get();
        $canOverride = auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('recharge.override_amount');

        return view('admin.recharges.create', compact('customers', 'selectedCustomer', 'packages', 'canOverride'));
    }

    /**
     * Live Ajax calculation endpoint for dynamic updates in the UI.
     */
    public function calculate(Request $request): JsonResponse
    {
        $this->authorizePermission('recharge.view');

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'actual_charge' => ['nullable', 'numeric', 'min:0'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'monthly_bill' => ['nullable', 'numeric', 'min:0'],
            'custom_expiry' => ['nullable', 'date'],
        ]);

        $customer = Customer::with('package')->findOrFail($validated['customer_id']);
        $durationDays = (int) $validated['duration_days'];

        $package = ! empty($validated['package_id']) ? Package::find($validated['package_id']) : null;
        $customMonthlyBill = isset($validated['monthly_bill']) && $validated['monthly_bill'] !== '' ? (float) $validated['monthly_bill'] : null;

        $overriddenAmount = null;
        if (! empty($validated['actual_charge'])) {
            $overriddenAmount = (float) $validated['actual_charge'];
        }

        $calc = $this->rechargeService->calculateRecharge($customer, $durationDays, $overriddenAmount, $package, $customMonthlyBill);

        if (! empty($validated['custom_expiry'])) {
            $calc['new_expiry'] = Carbon::parse($validated['custom_expiry'], RechargeService::TIMEZONE)->startOfDay();
        }

        return response()->json([
            'success' => true,
            'customer_name' => $customer->full_name,
            'customer_code' => $customer->customer_code,
            'package_name' => $calc['package_name'],
            'package_price' => $calc['package_price'],
            'daily_rate' => $calc['daily_rate'],
            'duration_days' => $calc['duration_days'],
            'calculated_charge' => $calc['calculated_charge'],
            'actual_charge' => $calc['actual_charge'],
            'is_overridden' => $calc['is_overridden'],
            'previous_due' => $calc['previous_due'],
            'available_credit' => $calc['available_credit'],
            'total_payable' => $calc['total_payable'],
            'current_expiry' => $calc['current_expiry'] ? $calc['current_expiry']->format('M d, Y') : null,
            'new_expiry' => $calc['new_expiry']->format('M d, Y'),
            'new_expiry_raw' => $calc['new_expiry']->toDateString(),
        ]);
    }

    /**
     * Store and commit a subscriber recharge.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizePermission('recharge.create');

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'amount_received' => ['required', 'numeric', 'min:0'],
            'credit_used' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,bkash,nagad,rocket,card,bank,account_credit'],
            'payment_status' => ['nullable', 'in:paid,partial,due'],
            'pppoe_username' => ['nullable', 'string', 'max:100'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'monthly_bill' => ['nullable', 'numeric', 'min:0'],
            'custom_expiry' => ['nullable', 'date'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'sender_number' => ['nullable', 'string', 'max:50'],
            'send_sms' => ['nullable', 'boolean'],
            'actual_charge' => ['nullable', 'numeric', 'min:0'],
            'override_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);

        // Validate PPPoE username uniqueness if provided and changed
        if (! empty($validated['pppoe_username']) && $validated['pppoe_username'] !== $customer->pppoe_username) {
            $request->validate([
                'pppoe_username' => ['string', 'max:100', Rule::unique('customers', 'pppoe_username')->ignore($customer->id)],
            ]);
        }

        $durationDays = (int) $validated['duration_days'];
        $paymentStatus = $validated['payment_status'] ?? null;
        $amountReceived = ($paymentStatus === 'due') ? 0.00 : (float) $validated['amount_received'];
        $creditUsed = (float) ($validated['credit_used'] ?? 0.00);
        $paymentMethod = $validated['payment_method'];
        $sendSms = (bool) ($request->input('send_sms', false));

        $selectedPackage = ! empty($validated['package_id']) ? Package::find($validated['package_id']) : null;
        $customMonthlyBill = isset($validated['monthly_bill']) && $validated['monthly_bill'] !== '' ? (float) $validated['monthly_bill'] : null;

        // Override authorization check
        $overriddenAmount = null;
        if (isset($validated['actual_charge']) && $validated['actual_charge'] !== '') {
            $checkCalc = $this->rechargeService->calculateRecharge($customer, $durationDays, null, $selectedPackage, $customMonthlyBill);
            if (abs((float) $validated['actual_charge'] - $checkCalc['calculated_charge']) > 0.001) {
                $user = auth()->user();
                if (! ($user->isSuperAdmin() || $user->hasPermission('recharge.override_amount'))) {
                    abort(403, 'Unauthorized. You do not have permission to override calculated recharge amounts.');
                }
                $overriddenAmount = (float) $validated['actual_charge'];
            }
        }

        // Idempotency Guard: prevent rapid double-clicks within 10 seconds
        $recentDuplicate = Recharge::where('customer_id', $customer->id)
            ->where('duration_days', $durationDays)
            ->where('amount_received', $amountReceived)
            ->where('created_at', '>=', now()->subSeconds(10))
            ->first();

        if ($recentDuplicate) {
            return redirect()->route('admin.recharges.show', $recentDuplicate)
                ->with('warning', 'A matching recharge was just submitted. Prevented duplicate transaction.');
        }

        try {
            $recharge = $this->rechargeService->processRecharge(
                customer: $customer,
                durationDays: $durationDays,
                amountReceived: $amountReceived,
                creditUsed: $creditUsed,
                paymentMethod: $paymentMethod,
                transactionId: $validated['transaction_id'] ?? null,
                senderNumber: $validated['sender_number'] ?? null,
                sendSms: $sendSms,
                overriddenAmount: $overriddenAmount,
                overrideReason: $validated['override_reason'] ?? null,
                notes: $validated['notes'] ?? null,
                userId: auth()->id(),
                newPppoeUsername: $validated['pppoe_username'] ?? null,
                newPackageId: ! empty($validated['package_id']) ? (int) $validated['package_id'] : null,
                newMonthlyBill: $customMonthlyBill,
                customExpiryDate: $validated['custom_expiry'] ?? null,
                paymentStatus: $paymentStatus
            );

            return redirect()->route('admin.recharges.show', $recharge)
                ->with('success', "Subscriber {$customer->full_name} successfully recharged for {$durationDays} days. New expiry: {$recharge->new_expiry->format('d M, Y')}.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Recharge failed: '.$e->getMessage());
        }
    }

    /**
     * Display full details of an individual recharge transaction.
     */
    public function show(Recharge $recharge): View
    {
        $this->authorizePermission('recharge.view');

        $recharge->load(['customer.area', 'customer.router', 'package', 'bill', 'payment', 'smsLog', 'creator']);

        return view('admin.recharges.show', compact('recharge'));
    }
}
