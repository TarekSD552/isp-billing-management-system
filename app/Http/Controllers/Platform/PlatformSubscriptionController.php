<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Services\Subscription\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformSubscriptionController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    /**
     * Display all subscriptions with search and status filtering.
     */
    public function index(Request $request): View
    {
        $query = Subscription::with(['tenant', 'plan', 'latestPayment']);

        if ($search = $request->input('search')) {
            $query->whereHas('tenant', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($durationType = $request->input('duration_type')) {
            $query->where('duration_type', $durationType);
        }

        if ($expiring = $request->input('expiring')) {
            $now = Carbon::now('Asia/Dhaka');
            if ($expiring === '7') {
                $query->where('status', 'active')
                    ->whereNotNull('expires_at')
                    ->whereBetween('expires_at', [$now, $now->copy()->addDays(7)]);
            } elseif ($expiring === '15') {
                $query->where('status', 'active')
                    ->whereNotNull('expires_at')
                    ->whereBetween('expires_at', [$now, $now->copy()->addDays(15)]);
            } elseif ($expiring === '30') {
                $query->where('status', 'active')
                    ->whereNotNull('expires_at')
                    ->whereBetween('expires_at', [$now, $now->copy()->addDays(30)]);
            }
        }

        $subscriptions = $query->latest()->paginate(15)->withQueryString();
        $metrics = $this->subscriptionService->getPlatformMetrics();

        return view('platform.subscriptions.index', compact('subscriptions', 'metrics'));
    }

    /**
     * Dedicated filtered view for subscriptions expiring soon.
     * Lifetime tenants must NEVER appear here.
     */
    public function expiring(Request $request): View
    {
        $days = (int) $request->input('days', 30);
        if (! in_array($days, [7, 15, 30])) {
            $days = 30;
        }

        $now = Carbon::now('Asia/Dhaka');
        $query = Subscription::with(['tenant', 'plan', 'latestPayment'])
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('duration_type', '!=', 'lifetime')
            ->whereBetween('expires_at', [$now, $now->copy()->addDays($days)]);

        if ($search = $request->input('search')) {
            $query->whereHas('tenant', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        $subscriptions = $query->orderBy('expires_at')->paginate(15)->withQueryString();
        $metrics = $this->subscriptionService->getPlatformMetrics();

        return view('platform.subscriptions.expiring', compact('subscriptions', 'days', 'metrics'));
    }

    /**
     * Centralized audit history of all subscription events across the SaaS platform.
     */
    public function history(Request $request): View
    {
        $query = SubscriptionHistory::with(['tenant', 'subscription', 'performedBy']);

        if ($tenantId = $request->input('tenant_id')) {
            $query->where('tenant_id', $tenantId);
        }

        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search = $request->input('search')) {
            $query->whereHas('tenant', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $histories = $query->latest('id')->paginate(20)->withQueryString();
        $tenants = Tenant::orderBy('name')->get();

        return view('platform.subscriptions.history', compact('histories', 'tenants'));
    }

    /**
     * Show form to create a new subscription.
     */
    public function create(Request $request): View
    {
        $tenants = Tenant::orderBy('name')->get();
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('price')->get();
        $selectedTenantId = $request->input('tenant_id');

        return view('platform.subscriptions.create', compact('tenants', 'plans', 'selectedTenantId'));
    }

    /**
     * Store a newly created subscription.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'duration_type' => ['required', 'string', 'in:months,years,lifetime'],
            'duration_value' => ['nullable', 'required_unless:duration_type,lifetime', 'integer', 'min:1'],
            'start_mode' => ['required', 'string', 'in:now,custom'],
            'custom_start_date' => ['nullable', 'required_if:start_mode,custom', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'record_payment' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'string', 'in:cash,bkash,nagad,rocket,bank,other'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);

        $startsAt = null;
        if ($validated['start_mode'] === 'custom' && ! empty($validated['custom_start_date'])) {
            $startsAt = Carbon::parse($validated['custom_start_date'], 'Asia/Dhaka')->startOfDay();
        }

        $subscription = $this->subscriptionService->createSubscription($tenant, [
            'plan_id' => $validated['plan_id'] ?? null,
            'duration_type' => $validated['duration_type'],
            'duration_value' => $validated['duration_type'] === 'lifetime' ? null : (int) $validated['duration_value'],
            'starts_at' => $startsAt,
            'amount' => (float) $validated['amount'],
            'currency' => $validated['currency'] ?? 'BDT',
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth('platform')->id(),
            'record_payment' => ! empty($validated['record_payment']),
            'payment_method' => $validated['payment_method'] ?? 'cash',
            'payment_reference' => $validated['payment_reference'] ?? null,
        ]);

        return redirect()->route('platform.subscriptions.show', $subscription)
            ->with('success', "Subscription created successfully for ISP Tenant \"{$tenant->name}\".");
    }

    /**
     * Show subscription details with history and payments.
     */
    public function show(Subscription $subscription): View
    {
        $subscription->load(['tenant', 'plan', 'histories.performedBy', 'payments.recordedBy']);

        return view('platform.subscriptions.show', compact('subscription'));
    }

    /**
     * Renew or extend subscription by custom months/years.
     */
    public function renew(Request $request, Subscription $subscription): RedirectResponse
    {
        $validated = $request->validate([
            'duration_type' => ['required', 'string', 'in:months,years'],
            'duration_value' => ['required', 'integer', 'min:1'],
            'start_mode' => ['required', 'string', 'in:auto,now,custom'],
            'custom_start_date' => ['nullable', 'required_if:start_mode,custom', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'record_payment' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'string', 'in:cash,bkash,nagad,rocket,bank,other'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $customStartDate = null;
        if ($validated['start_mode'] === 'custom' && ! empty($validated['custom_start_date'])) {
            $customStartDate = Carbon::parse($validated['custom_start_date'], 'Asia/Dhaka')->startOfDay();
        }

        $this->subscriptionService->renewOrExtendSubscription($subscription, [
            'duration_type' => $validated['duration_type'],
            'duration_value' => (int) $validated['duration_value'],
            'start_mode' => $validated['start_mode'],
            'custom_start_date' => $customStartDate,
            'amount' => (float) $validated['amount'],
            'notes' => $validated['notes'] ?? null,
            'performed_by' => auth('platform')->id(),
            'record_payment' => ! empty($validated['record_payment']),
            'payment_method' => $validated['payment_method'] ?? 'cash',
            'payment_reference' => $validated['payment_reference'] ?? null,
        ]);

        return back()->with('success', 'Subscription renewed/extended successfully.');
    }

    /**
     * Suspend subscription.
     */
    public function suspend(Request $request, Subscription $subscription): RedirectResponse
    {
        $notes = $request->input('notes', 'Suspended by Platform Owner');
        $this->subscriptionService->suspendSubscription($subscription, auth('platform')->id(), $notes);

        return back()->with('warning', 'Subscription suspended.');
    }

    /**
     * Resume suspended subscription.
     */
    public function resume(Request $request, Subscription $subscription): RedirectResponse
    {
        $notes = $request->input('notes', 'Resumed by Platform Owner');
        $this->subscriptionService->resumeSubscription($subscription, auth('platform')->id(), $notes);

        return back()->with('success', 'Subscription resumed successfully.');
    }

    /**
     * Cancel subscription.
     */
    public function cancel(Request $request, Subscription $subscription): RedirectResponse
    {
        $notes = $request->input('notes', 'Cancelled by Platform Owner');
        $this->subscriptionService->cancelSubscription($subscription, auth('platform')->id(), $notes);

        return back()->with('info', 'Subscription cancelled.');
    }

    /**
     * Convert subscription to Lifetime.
     */
    public function lifetime(Request $request, Subscription $subscription): RedirectResponse
    {
        $amount = $request->has('amount') ? (float) $request->input('amount') : null;
        $notes = $request->input('notes', 'Converted to Lifetime Access by Platform Owner');

        $this->subscriptionService->convertToLifetime($subscription, auth('platform')->id(), $amount, $notes);

        return back()->with('success', 'Subscription converted to Lifetime access successfully.');
    }

    /**
     * Manually record a rental payment for this subscription.
     */
    public function recordPayment(Request $request, Subscription $subscription): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'in:cash,bkash,nagad,rocket,bank,other'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->subscriptionService->recordPayment($subscription, [
            'amount' => (float) $validated['amount'],
            'payment_date' => $validated['payment_date'],
            'payment_method' => $validated['payment_method'],
            'transaction_reference' => $validated['transaction_reference'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => auth('platform')->id(),
        ]);

        return back()->with('success', 'SaaS rental payment recorded successfully.');
    }
}
