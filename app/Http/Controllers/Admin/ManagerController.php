<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ManagerBalance;
use App\Models\ManagerBalanceTransaction;
use App\Models\Role;
use App\Models\User;
use App\Services\Tenancy\TenantControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ManagerController extends Controller
{
    protected function authorizeManager(): void
    {
        if (! auth()->user()->hasPermission('staff.manage') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Manager operations require staff.manage permission.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizeManager();

        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $query = User::with(['roles', 'customer'])
            ->where('tenant_id', $tenantId)
            ->whereIn('user_type', ['admin', 'staff', 'manager', 'branch_manager']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $managers = $query->paginate(15)->withQueryString();

        $balances = ManagerBalance::whereIn('user_id', $managers->pluck('id'))->get()->keyBy('user_id');

        $stats = [
            'total_managers' => User::where('tenant_id', $tenantId)->whereIn('user_type', ['admin', 'staff', 'manager', 'branch_manager'])->count(),
            'active_managers' => User::where('tenant_id', $tenantId)->whereIn('user_type', ['admin', 'staff', 'manager', 'branch_manager'])->where('status', 'active')->count(),
            'total_allocated_balance' => ManagerBalance::sum('current_balance'),
        ];

        return view('admin.managers.index', compact('managers', 'balances', 'stats'));
    }

    public function create(): View
    {
        $this->authorizeManager();

        $roles = Role::orderBy('name')->get();

        return view('admin.managers.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', Password::defaults()],
            'user_type' => ['required', 'string', 'in:admin,staff,manager,branch_manager'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['exists:roles,id'],
            'initial_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (! app(TenantControlService::class)->canCreateResource('staff')) {
            return back()->withInput()->with('error', 'You have reached your subscription staff limit. Please upgrade your SaaS plan to add more staff members.');
        }

        $user = User::create([
            'tenant_id' => tenant('id') ?? auth()->user()?->tenant_id,
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'user_type' => $validated['user_type'],
            'status' => 'active',
        ]);

        if (! empty($validated['role_ids'])) {
            $user->roles()->sync($validated['role_ids']);
        }

        $initialBalance = (float) ($validated['initial_balance'] ?? 0);
        $balance = ManagerBalance::create([
            'user_id' => $user->id,
            'current_balance' => $initialBalance,
            'total_allocated' => $initialBalance,
            'total_collected' => 0.00,
        ]);

        if ($initialBalance > 0) {
            ManagerBalanceTransaction::create([
                'manager_id' => $user->id,
                'type' => 'credit_allocation',
                'amount' => $initialBalance,
                'balance_before' => 0.00,
                'balance_after' => $initialBalance,
                'reference_id' => 'INIT-'.strtoupper(substr(uniqid(), -6)),
                'notes' => 'Initial balance allocation upon creation',
                'created_by' => auth()->id(),
            ]);
        }

        AuditLog::record(
            'manager_created',
            "Created new manager account: {$user->name} ({$user->user_type})",
            $user,
            ['user_id' => $user->id, 'email' => $user->email, 'initial_balance' => $initialBalance]
        );

        return redirect()->route('admin.managers.index')->with('success', "Manager {$user->name} created successfully.");
    }

    public function balance(Request $request): View
    {
        $this->authorizeManager();

        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $managers = User::where('tenant_id', $tenantId)
            ->whereIn('user_type', ['admin', 'staff', 'manager', 'branch_manager'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $transactionsQuery = ManagerBalanceTransaction::with(['manager', 'creator'])->orderByDesc('id');

        if ($request->filled('manager_id')) {
            $transactionsQuery->where('manager_id', $request->manager_id);
        }

        if ($request->filled('type')) {
            $transactionsQuery->where('type', $request->type);
        }

        $transactions = $transactionsQuery->paginate(20)->withQueryString();

        $managerBalances = ManagerBalance::with('user')->get();

        $stats = [
            'total_balance' => ManagerBalance::sum('current_balance'),
            'total_allocated' => ManagerBalance::sum('total_allocated'),
            'total_collected' => ManagerBalance::sum('total_collected'),
        ];

        return view('admin.managers.balance', compact('managers', 'transactions', 'managerBalances', 'stats'));
    }

    public function updateBalance(Request $request): RedirectResponse
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'manager_id' => ['required', 'exists:users,id'],
            'type' => ['required', 'string', 'in:credit_allocation,collection_settlement,recharge_deduction,adjustment'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_id' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $manager = User::where('tenant_id', $tenantId)->findOrFail($validated['manager_id']);
        $balance = ManagerBalance::firstOrCreate(['user_id' => $manager->id], [
            'current_balance' => 0.00,
            'total_allocated' => 0.00,
            'total_collected' => 0.00,
        ]);

        $amount = (float) $validated['amount'];
        $before = (float) $balance->current_balance;

        if ($validated['type'] === 'credit_allocation') {
            $after = $before + $amount;
            $balance->total_allocated += $amount;
        } elseif ($validated['type'] === 'collection_settlement') {
            $after = max(0, $before - $amount);
            $balance->total_collected += $amount;
        } elseif ($validated['type'] === 'recharge_deduction') {
            $after = max(0, $before - $amount);
        } else {
            // adjustment
            $after = $before + $amount;
        }

        $balance->current_balance = $after;
        $balance->save();

        ManagerBalanceTransaction::create([
            'manager_id' => $manager->id,
            'type' => $validated['type'],
            'amount' => $amount,
            'balance_before' => $before,
            'balance_after' => $after,
            'reference_id' => $validated['reference_id'] ?? ('TXN-'.strtoupper(substr(uniqid(), -6))),
            'notes' => $validated['notes'],
            'created_by' => auth()->id(),
        ]);

        AuditLog::record(
            'manager_balance_adjusted',
            "Recorded balance {$validated['type']} of {$amount} for manager {$manager->name} (Balance: {$before} -> {$after})",
            $manager,
            $validated
        );

        return redirect()->route('admin.managers.balance')->with('success', "Balance transaction of {$amount} recorded successfully for {$manager->name}.");
    }

    public function subManagers(Request $request): View
    {
        $this->authorizeManager();

        $tenantId = tenant('id') ?? auth()->user()?->tenant_id;
        $subManagers = User::with('roles')
            ->where('tenant_id', $tenantId)
            ->where('user_type', 'staff')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.managers.sub-managers', compact('subManagers'));
    }
}
