<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Services\Subscription\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class PlatformRevenueController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    /**
     * Display SaaS Revenue Summary based strictly on real rental payment records.
     */
    public function index(Request $request): View
    {
        $now = Carbon::now('Asia/Dhaka');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // Base revenue query
        $query = SubscriptionPayment::query();
        if ($dateFrom) {
            $query->whereDate('payment_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('payment_date', '<=', $dateTo);
        }

        $filteredRevenue = (float) (clone $query)->sum('amount');
        $totalRevenue = (float) SubscriptionPayment::sum('amount');
        $thisMonthRevenue = (float) SubscriptionPayment::whereYear('payment_date', $now->year)
            ->whereMonth('payment_date', $now->month)
            ->sum('amount');
        $thisYearRevenue = (float) SubscriptionPayment::whereYear('payment_date', $now->year)
            ->sum('amount');

        // Revenue by Payment Method
        $revenueByMethod = SubscriptionPayment::selectRaw('payment_method, sum(amount) as total, count(*) as count')
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get();

        // Revenue by Month for current year
        $monthlyRevenue = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthDate = Carbon::create($now->year, $m, 1);
            $sum = (float) SubscriptionPayment::whereYear('payment_date', $now->year)
                ->whereMonth('payment_date', $m)
                ->sum('amount');
            $monthlyRevenue[] = [
                'month_name' => $monthDate->format('M'),
                'full_name' => $monthDate->format('F Y'),
                'amount' => $sum,
                'is_current' => $m === $now->month,
            ];
        }

        $recentPayments = SubscriptionPayment::with(['tenant', 'recordedBy'])
            ->latest('payment_date')
            ->take(10)
            ->get();

        return view('platform.revenue.index', compact(
            'totalRevenue',
            'thisMonthRevenue',
            'thisYearRevenue',
            'filteredRevenue',
            'dateFrom',
            'dateTo',
            'revenueByMethod',
            'monthlyRevenue',
            'recentPayments'
        ));
    }

    /**
     * List all SaaS rental payments with filtering and pagination.
     */
    public function payments(Request $request): View
    {
        $query = SubscriptionPayment::with(['tenant', 'subscription', 'recordedBy']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function ($tq) use ($search) {
                        $tq->where('name', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%");
                    });
            });
        }

        if ($tenantId = $request->input('tenant_id')) {
            $query->where('tenant_id', $tenantId);
        }

        if ($method = $request->input('payment_method')) {
            $query->where('payment_method', $method);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('payment_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('payment_date', '<=', $dateTo);
        }

        $payments = $query->latest('payment_date')->paginate(15)->withQueryString();
        $tenants = Tenant::orderBy('name')->get();
        $totalCollected = (float) SubscriptionPayment::sum('amount');

        return view('platform.revenue.payments', compact('payments', 'tenants', 'totalCollected'));
    }

    /**
     * Record a new manual SaaS rental payment received by Platform Owner.
     */
    public function storePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'subscription_id' => ['nullable', 'exists:saas_subscriptions,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'in:cash,bkash,nagad,rocket,bank,other'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);

        $this->subscriptionService->recordPayment($tenant, [
            'subscription_id' => $validated['subscription_id'] ?? null,
            'amount' => (float) $validated['amount'],
            'payment_date' => $validated['payment_date'],
            'payment_method' => $validated['payment_method'],
            'transaction_reference' => $validated['transaction_reference'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => auth('platform')->id(),
        ]);

        return back()->with('success', "SaaS rental payment of {$tenant->currency} {$validated['amount']} recorded successfully for {$tenant->name}.");
    }

    /**
     * Display SaaS subscriptions and tenants with outstanding / overdue payment balances.
     */
    public function due(Request $request): View
    {
        $query = Subscription::with(['tenant', 'plan', 'payments']);

        if ($search = $request->input('search')) {
            $query->whereHas('tenant', function ($tq) use ($search) {
                $tq->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        $allSubscriptions = $query->latest('id')->get();

        $dueSubscriptions = $allSubscriptions->map(function ($sub) {
            $paid = (float) $sub->payments->sum('amount');
            $amount = (float) ($sub->amount ?: ($sub->plan?->price ?: 0));
            $due = max(0, $amount - $paid);
            $isOverdue = $sub->isExpired() && $due > 0;
            $status = $due <= 0 ? 'paid' : ($paid > 0 ? 'partial' : ($sub->isExpired() ? 'overdue' : 'unpaid'));

            return (object) [
                'subscription' => $sub,
                'tenant' => $sub->tenant,
                'plan_name' => $sub->plan_name ?: $sub->plan?->name,
                'amount' => $amount,
                'paid' => $paid,
                'due' => $due,
                'currency' => $sub->currency ?? 'BDT',
                'status' => $status,
                'is_overdue' => $isOverdue,
                'due_date' => $sub->expires_at ?? $sub->starts_at,
                'payments' => $sub->payments,
            ];
        });

        if ($filterStatus = $request->input('status')) {
            $dueSubscriptions = $dueSubscriptions->filter(fn ($item) => $item->status === $filterStatus);
        } else {
            $dueSubscriptions = $dueSubscriptions->filter(fn ($item) => $item->due > 0 || $item->status === 'overdue');
        }

        $totalOutstanding = (float) $allSubscriptions->sum(fn ($s) => max(0, (float) ($s->amount ?: ($s->plan?->price ?: 0)) - (float) $s->payments->sum('amount')));
        $overdueCount = $allSubscriptions->filter(fn ($s) => $s->isExpired() && ((float) ($s->amount ?: ($s->plan?->price ?: 0)) - (float) $s->payments->sum('amount')) > 0)->count();
        $partialCount = $allSubscriptions->filter(function ($s) {
            $amount = (float) ($s->amount ?: ($s->plan?->price ?: 0));
            $paid = (float) $s->payments->sum('amount');
            $due = max(0, $amount - $paid);

            return $paid > 0 && $due > 0;
        })->count();

        $perPage = 15;
        $page = (int) $request->input('page', 1);
        $offset = ($page * $perPage) - $perPage;
        $paginatedItems = new LengthAwarePaginator(
            $dueSubscriptions->slice($offset, $perPage)->values(),
            $dueSubscriptions->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('platform.revenue.due', [
            'subscriptions' => $paginatedItems,
            'totalOutstanding' => $totalOutstanding,
            'overdueCount' => $overdueCount,
            'partialCount' => $partialCount,
        ]);
    }
}
