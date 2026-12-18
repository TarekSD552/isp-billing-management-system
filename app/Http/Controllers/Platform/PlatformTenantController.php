<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlatformTenantController extends Controller
{
    public function __construct(
        protected TenantProvisioningService $provisioningService
    ) {}

    /**
     * List all ISP Tenants with search, filter, and pagination.
     */
    public function index(Request $request): View
    {
        $query = Tenant::withCount('users')->with(['subscriptions' => function ($q) {
            $q->latest('id');
        }]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($plan = $request->input('plan')) {
            $query->where('plan', $plan);
        }

        if ($onboarding = $request->input('onboarding')) {
            if ($onboarding === 'completed') {
                $query->whereNotNull('onboarding_completed_at');
            } elseif ($onboarding === 'pending') {
                $query->whereNull('onboarding_completed_at');
            }
        }

        if ($subStatus = $request->input('subscription_status')) {
            if ($subStatus === 'lifetime') {
                $query->where(function ($q) {
                    $q->where('plan', 'lifetime')
                        ->orWhereHas('subscriptions', function ($sq) {
                            $sq->where('status', 'active')
                                ->where(function ($lq) {
                                    $lq->where('duration_type', 'lifetime')->orWhereNull('expires_at');
                                });
                        });
                });
            } else {
                $query->whereHas('subscriptions', function ($sq) use ($subStatus) {
                    $sq->where('status', $subStatus);
                });
            }
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('platform.tenants.index', compact('tenants'));
    }

    /**
     * Dedicated filtered view for expired ISP subscriptions.
     */
    public function expired(Request $request): View
    {
        $query = Tenant::with(['subscriptions' => function ($q) {
            $q->latest('id');
        }, 'subscriptionPayments' => function ($q) {
            $q->latest('payment_date');
        }])
            ->where(function ($q) {
                $q->where('status', 'expired')
                    ->orWhereHas('subscriptions', function ($sq) {
                        $sq->where('status', 'expired');
                    });
            });

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('platform.tenants.expired', compact('tenants'));
    }

    /**
     * Dedicated filtered view for suspended ISP tenants.
     */
    public function suspended(Request $request): View
    {
        $query = Tenant::with(['subscriptions' => function ($q) {
            $q->latest('id');
        }, 'subscriptionHistories' => function ($q) {
            $q->where('action', 'suspended')->latest('id');
        }])
            ->where('status', 'suspended');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('platform.tenants.suspended', compact('tenants'));
    }

    /**
     * Dedicated filtered view for active ISP tenants.
     */
    public function active(Request $request): View
    {
        $query = Tenant::withCount('users')->with(['subscriptions' => function ($q) {
            $q->latest('id');
        }])->where('status', 'active');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('platform.tenants.active', compact('tenants'));
    }

    /**
     * Dedicated view for tenants currently pending onboarding.
     */
    public function pending(Request $request): View
    {
        $query = Tenant::with(['users'])->where(function ($q) {
            $q->whereNull('onboarding_completed_at')
                ->orWhere('onboarding_step', '<', 4)
                ->orWhere('status', 'pending');
        });

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $tenants = $query->latest()->paginate(15)->withQueryString();

        return view('platform.tenants.pending', compact('tenants'));
    }

    /**
     * Show the create tenant form.
     */
    public function create(): View
    {
        $plans = SubscriptionPlan::where('is_active', true)->get();

        return view('platform.tenants.create', compact('plans'));
    }

    /**
     * Store a newly created tenant.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', 'unique:tenants,slug'],
            'owner_name' => ['nullable', 'string', 'max:100'],
            'owner_username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'owner_email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'owner_phone' => ['nullable', 'string', 'max:50'],
            'owner_password' => ['nullable', 'string', 'min:8'],
            'must_change_password' => ['nullable', 'boolean'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'max:10'],
            'status' => ['required', 'string', 'in:active,suspended,pending,expired'],
            'plan' => ['nullable', 'string', 'in:standard,pro,enterprise,lifetime'],
            'subscription_price' => ['nullable', 'numeric', 'min:0'],
            'billing_interval' => ['nullable', 'string', 'in:monthly,yearly,lifetime'],
            'notes' => ['nullable', 'string', 'max:1000'],

            // Phase 3 Subscription Assignment fields
            'assign_subscription' => ['nullable', 'boolean'],
            'subscription_plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'subscription_duration_type' => ['nullable', 'in:months,years,lifetime'],
            'subscription_duration_value' => ['nullable', 'integer', 'min:1', 'max:120'],
            'subscription_amount' => ['nullable', 'numeric', 'min:0'],
            'subscription_starts_at' => ['nullable', 'date'],
            'subscription_record_payment' => ['nullable', 'boolean'],
            'subscription_payment_method' => ['nullable', 'string', 'max:50'],
            'subscription_payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['timezone'] = $validated['timezone'] ?? 'Asia/Dhaka';
        $validated['currency'] = $validated['currency'] ?? 'BDT';
        $validated['owner_name'] = ! empty($validated['owner_name']) ? $validated['owner_name'] : $validated['name'].' Administrator';
        $validated['owner_email'] = ! empty($validated['owner_email']) ? $validated['owner_email'] : ($validated['email'] ?? null);
        $rawPassword = ! empty($validated['owner_password']) ? $validated['owner_password'] : Str::random(12);
        $validated['owner_password'] = $rawPassword;

        $actor = auth('platform')->user();
        $result = $this->provisioningService->provision($validated, $actor);
        $tenant = $result['tenant'];
        $owner = $result['owner'];

        $flashMessage = "ISP Tenant \"{$tenant->name}\" provisioned successfully. Owner account: {$owner->username} (Temporary Password: {$rawPassword})";

        return redirect()->route('platform.tenants.show', $tenant)
            ->with('success', $flashMessage)
            ->with('owner_credentials', [
                'username' => $owner->username,
                'email' => $owner->email,
                'password' => $rawPassword,
                'name' => $owner->name,
            ]);
    }

    /**
     * Display tenant profile and comprehensive master overview.
     */
    public function show(Tenant $tenant): View
    {
        $tenant->loadCount(['users', 'customers', 'routers', 'olts']);
        $tenant->load(['subscriptions.plan', 'subscriptions.payments', 'subscriptions.histories']);

        // Safe operational oversight metrics (strictly tenant isolated, zero raw secrets)
        $operationalCounts = [
            'total_customers' => $tenant->customers_count ?? $tenant->customers()->count(),
            'active_customers' => Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('status', 'active')->count(),
            'staff' => $tenant->users_count ?? $tenant->users()->count(),
            'routers' => $tenant->routers_count ?? $tenant->routers()->count(),
            'olts' => $tenant->olts_count ?? $tenant->olts()->count(),
        ];

        $owner = $tenant->owner();
        $users = $tenant->users()->latest()->take(20)->get();
        $currentSubscription = $tenant->currentSubscription();
        $subscriptions = $tenant->subscriptions()->latest()->get();
        $histories = $tenant->subscriptionHistories()->with('performedBy')->latest()->take(20)->get();
        $payments = $tenant->subscriptionPayments()->with('recordedBy')->latest()->take(20)->get();
        $availablePlans = SubscriptionPlan::where('is_active', true)->orderBy('price')->get();

        return view('platform.tenants.show', compact(
            'tenant',
            'owner',
            'operationalCounts',
            'users',
            'currentSubscription',
            'subscriptions',
            'histories',
            'payments',
            'availablePlans'
        ));
    }

    /**
     * Show the edit tenant form.
     */
    public function edit(Tenant $tenant): View
    {
        return view('platform.tenants.edit', compact('tenant'));
    }

    /**
     * Update tenant information.
     */
    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('tenants', 'slug')->ignore($tenant->id)],
            'owner_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'max:10'],
            'status' => ['required', 'string', 'in:active,suspended,pending,expired'],
            'plan' => ['nullable', 'string', 'in:standard,pro,enterprise,lifetime'],
            'subscription_price' => ['nullable', 'numeric', 'min:0'],
            'billing_interval' => ['nullable', 'string', 'in:monthly,yearly,lifetime'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['timezone'] = $validated['timezone'] ?? $tenant->timezone ?? 'Asia/Dhaka';
        $validated['currency'] = $validated['currency'] ?? $tenant->currency ?? 'BDT';

        $tenant->update($validated);

        return redirect()->route('platform.tenants.show', $tenant)
            ->with('success', "Tenant \"{$tenant->name}\" updated successfully.");
    }

    /**
     * Safely activate a suspended or pending tenant.
     */
    public function activate(Tenant $tenant): RedirectResponse
    {
        $tenant->activate();

        return back()->with('success', "Tenant \"{$tenant->name}\" has been activated.");
    }

    /**
     * Safely suspend an active tenant.
     */
    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->suspend();

        return back()->with('warning', "Tenant \"{$tenant->name}\" has been suspended.");
    }

    /**
     * Safely update the primary ISP Owner user information.
     */
    public function updateOwner(Request $request, Tenant $tenant): RedirectResponse
    {
        $owner = $tenant->owner();

        if (! $owner) {
            return back()->with('error', 'No owner account found for this tenant.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($owner->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($owner->id)],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $owner->update($validated);

        // Synchronize tenant display fields
        $tenant->update([
            'owner_name' => $validated['name'],
            'email' => $validated['email'] ?? $tenant->email,
            'phone' => $validated['phone'] ?? $tenant->phone,
        ]);

        return back()->with('success', "Primary ISP Owner \"{$owner->name}\" updated successfully.");
    }

    /**
     * Safely toggle the primary ISP Owner user account status.
     */
    public function toggleOwnerStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $owner = $tenant->owner();

        if (! $owner) {
            return back()->with('error', 'No owner account found for this tenant.');
        }

        $newStatus = ($owner->status === 'active') ? 'suspended' : 'active';
        $owner->update(['status' => $newStatus]);

        $statusLabel = $newStatus === 'active' ? 'activated' : 'deactivated';

        return back()->with('success', "Owner account for \"{$tenant->name}\" has been {$statusLabel}.");
    }

    /**
     * Securely reset primary ISP Owner password.
     * Password is typed or generated by Platform Owner, validated, securely hashed, and cannot be viewed afterwards.
     */
    public function resetOwnerPassword(Request $request, Tenant $tenant): RedirectResponse
    {
        $platformUser = auth('platform')->user();
        if (! $platformUser || ! $platformUser->isActive() || ! in_array($platformUser->role, ['super_owner', 'platform_owner', 'platform_admin'])) {
            abort(403, 'Unauthorized access to platform credential management.');
        }

        $owner = $tenant->owner();

        if (! $owner) {
            return back()->with('error', 'No owner account found for this tenant.');
        }

        // Strict tenant isolation verification
        if ($owner->tenant_id && (int) $owner->tenant_id !== (int) $tenant->id) {
            abort(403, 'Tenant isolation violation: owner account does not belong to this ISP tenant.');
        }

        $rules = [
            'password' => ['required', 'string', 'min:8'],
        ];

        if ($request->has('password_confirmation')) {
            $rules['password'][] = 'confirmed';
        }

        $validated = $request->validate($rules);

        // Securely hash and update the owner's password
        $owner->update([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
            'must_change_password' => true,
        ]);

        // Invalidate existing sessions where supported (database driver)
        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')
                    ->where('user_id', $owner->id)
                    ->delete();
            }
        } catch (\Throwable $e) {
            // Graceful fallback for non-database session drivers
        }

        // Cleanly erase password variable from memory (never store or log plaintext passwords)
        unset($validated);

        return back()->with('success', "Owner password for {$owner->username} has been securely reset. (The owner will be prompted to change it upon next login).");
    }
}
