<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\PPPoEService;
use App\Services\MikroTik\ProfileMappingService;
use App\Services\MikroTik\RouterConnectionService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerImportController extends Controller
{
    public function __construct(
        protected PPPoEService $pppoeService,
        protected RouterConnectionService $routerConnectionService,
        protected ProfileMappingService $profileMappingService
    ) {}

    protected function authorizeAccess(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('customers.create') || $user->hasPermission('customers.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Customer creation permission required.');
    }

    /**
     * Display the list of configured routers and fetch PPPoE secrets for import.
     * All RouterOS interactions in this workflow are STRICTLY READ-ONLY.
     */
    public function index(Request $request): View
    {
        $this->authorizeAccess();

        // 1. Load all configured routers from database
        $routers = Router::orderBy('name')->get();

        $selectedRouterId = $request->get('router_id');
        $selectedRouter = $selectedRouterId
            ? $routers->firstWhere('id', $selectedRouterId)
            : ($routers->firstWhere('is_active', true) ?? $routers->first());

        $search = trim($request->get('search', ''));
        $statusFilter = $request->get('status', '');
        $linkFilter = $request->get('link_status', '');

        $secrets = [];
        $apiError = null;
        $totalSecrets = 0;
        $onlineCount = 0;
        $linkedCount = 0;
        $unlinkedCount = 0;

        if ($selectedRouter) {
            // Strictly READ-ONLY query: PPPoEService::getSecrets uses /ppp/secret/print and /ppp/active/print
            $res = $this->pppoeService->getSecrets($selectedRouter, $search ?: null);

            if ($res['success']) {
                $rawList = $res['data'];
                $totalSecrets = count($rawList);

                // Fetch all linked customer records for quick reference and duplicate check
                $linkedUsernames = Customer::whereNotNull('pppoe_username')
                    ->pluck('id', 'pppoe_username')
                    ->all();

                foreach ($rawList as $item) {
                    $username = $item['username'];
                    $isLinked = isset($linkedUsernames[$username]) || ! empty($item['customer']);

                    if ($item['is_online']) {
                        $onlineCount++;
                    }

                    if ($isLinked) {
                        $linkedCount++;
                    } else {
                        $unlinkedCount++;
                    }

                    // Apply filters
                    if ($statusFilter === 'online' && ! $item['is_online']) {
                        continue;
                    }
                    if ($statusFilter === 'offline' && $item['is_online']) {
                        continue;
                    }
                    if ($statusFilter === 'disabled' && ! $item['disabled']) {
                        continue;
                    }
                    if ($linkFilter === 'linked' && ! $isLinked) {
                        continue;
                    }
                    if ($linkFilter === 'unlinked' && $isLinked) {
                        continue;
                    }

                    $secrets[] = $item;
                }
            } else {
                $apiError = $res['error'] ?? 'Router unreachable';
            }
        }

        return view('admin.customers.import.index', compact(
            'routers',
            'selectedRouter',
            'secrets',
            'apiError',
            'search',
            'statusFilter',
            'linkFilter',
            'totalSecrets',
            'onlineCount',
            'linkedCount',
            'unlinkedCount'
        ));
    }

    /**
     * Show the Import / Link form pre-populated with live data from MikroTik.
     * Password is NOT requested or modified.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $this->authorizeAccess();

        $routerId = $request->get('router_id');
        $username = trim($request->get('username', ''));

        if (! $routerId || ! $username) {
            return redirect()->route('admin.customers.import-mikrotik.index')
                ->with('error', 'Please select a router and a PPPoE subscriber to import.');
        }

        $router = Router::findOrFail($routerId);

        // Duplicate Check: Check if PPPoE username is already linked
        $existingCustomer = Customer::where('pppoe_username', $username)->first();
        if ($existingCustomer) {
            return redirect()->route('admin.customers.show', $existingCustomer)
                ->with('warning', "PPPoE account '{$username}' is already linked to subscriber {$existingCustomer->full_name} ({$existingCustomer->customer_code}). Duplicate linking is blocked.");
        }

        // Fetch live secret & session data from MikroTik (READ-ONLY)
        $details = $this->pppoeService->getSecretDetails($router, $username);
        $secret = $details['secret'] ?? null;
        $session = $details['session'] ?? null;

        $mikrotikProfile = $secret['profile'] ?? 'default';
        $assignedIp = $session['address'] ?? ($secret['remote_address'] ?? null);
        $macAddress = $session['caller_id'] ?? ($secret['caller_id'] ?? null);
        $isOnline = ! empty($session);
        $sessionUptime = $session['uptime'] ?? null;

        // Fetch local billing packages
        $packages = Package::where('is_active', true)->orderBy('price')->get();

        // Detect database-backed profile mapping
        $profileMapping = $this->profileMappingService->findMapping($router, $mikrotikProfile);
        $matchedPackage = ($profileMapping && $profileMapping->package && $profileMapping->package->is_active)
            ? $profileMapping->package
            : null;
        $isAutoMatched = ($matchedPackage !== null);

        // Load active coverage areas
        $areas = Area::where('is_active', true)->orderBy('name')->get();
        if ($areas->isEmpty()) {
            $areas = Area::orderBy('name')->get();
        }

        $suggestedCode = Customer::generateCustomerCode();

        return view('admin.customers.import.create', compact(
            'router',
            'username',
            'secret',
            'session',
            'mikrotikProfile',
            'assignedIp',
            'macAddress',
            'isOnline',
            'sessionUptime',
            'packages',
            'matchedPackage',
            'profileMapping',
            'isAutoMatched',
            'areas',
            'suggestedCode',
            'details'
        ));
    }

    /**
     * Store the newly imported customer and create the relationship in the local database.
     * STRICT SAFETY: Zero write calls are made to RouterOS.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAccess();

        $tenantId = tenant('id');

        $validated = $request->validate([
            'router_id' => ['required', Rule::exists('routers', 'id')->where('tenant_id', $tenantId)],
            'pppoe_username' => ['required', 'string', 'max:100', Rule::unique('customers', 'pppoe_username')->where('tenant_id', $tenantId)],
            'customer_code' => ['required', 'string', 'max:50', Rule::unique('customers', 'customer_code')->where('tenant_id', $tenantId)],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area_id' => ['required', Rule::exists('areas', 'id')->where('tenant_id', $tenantId)],
            'package_id' => ['nullable', Rule::exists('packages', 'id')->where('tenant_id', $tenantId)],
            'monthly_bill' => ['nullable', 'numeric', 'min:0'],
            'billing_cycle_day' => ['required', 'integer', 'min:1', 'max:28'],
            'connection_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'mac_address' => ['nullable', 'string', 'max:50'],
            'installation_address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'mikrotik_profile' => ['nullable', 'string', 'max:100'],
            'create_portal_account' => ['nullable', 'boolean'],
            'portal_password' => ['nullable', 'string', 'min:6'],
            'save_future_mapping' => ['nullable', 'boolean'],
        ]);

        $router = Router::findOrFail($validated['router_id']);

        // Extra duplicate safety guard
        if (Customer::where('pppoe_username', $validated['pppoe_username'])->exists()) {
            return back()->withInput()->with('error', "A customer record for PPPoE user '{$validated['pppoe_username']}' already exists.");
        }

        // Determine monthly rate (use entered rate or package default price)
        $package = ! empty($validated['package_id']) ? Package::find($validated['package_id']) : null;
        $monthlyBill = isset($validated['monthly_bill']) && $validated['monthly_bill'] !== null && $validated['monthly_bill'] !== ''
            ? (float) $validated['monthly_bill']
            : ($package?->price ?? 0.00);

        // Dates
        $connectionDate = ! empty($validated['connection_date'])
            ? Carbon::parse($validated['connection_date'], 'Asia/Dhaka')
            : Carbon::now('Asia/Dhaka');

        $validityDays = (int) ($package?->validity_days ?: 30);
        $expiryDate = ! empty($validated['expiry_date'])
            ? Carbon::parse($validated['expiry_date'], 'Asia/Dhaka')
            : $connectionDate->copy()->addDays($validityDays);

        // Customer portal account creation if requested
        $user = null;
        if ($request->boolean('create_portal_account', false)) {
            $portalEmail = ! empty($validated['email'])
                ? $validated['email']
                : ($validated['pppoe_username'].'@portal.local');

            $portalPass = ! empty($validated['portal_password'])
                ? $validated['portal_password']
                : Str::random(10);

            // If a user with this email or username already exists, avoid crashing
            $portalUsername = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $validated['customer_code'] ?? ''));
            if (empty($portalUsername)) {
                $portalUsername = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $validated['pppoe_username'] ?? 'sub'));
            }
            if (strlen($portalUsername) < 3) {
                $portalUsername = 'sub_'.$portalUsername;
            }
            $baseUsername = $portalUsername;
            $uCount = 2;
            while (User::where('username', $portalUsername)->exists()) {
                $portalUsername = "{$baseUsername}{$uCount}";
                $uCount++;
            }

            $user = User::where('username', $portalUsername)->orWhere('email', $portalEmail)->first();
            if (! $user) {
                $user = User::create([
                    'tenant_id' => $tenantId,
                    'name' => $validated['full_name'],
                    'username' => $portalUsername,
                    'email' => $portalEmail,
                    'phone' => $validated['phone'],
                    'user_type' => 'customer',
                    'status' => 'active',
                    'password' => Hash::make($portalPass),
                ]);
            }
        }

        // Create the local customer record with link to router and PPPoE username
        // RouterOS PPPoE password is NOT overwritten or changed.
        $customer = Customer::create([
            'user_id' => $user?->id,
            'customer_code' => $validated['customer_code'],
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'alt_phone' => $validated['alt_phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'nid_number' => $validated['nid_number'] ?? null,
            'area_id' => $validated['area_id'],
            'router_id' => $router->id,
            'package_id' => $package?->id,
            'monthly_bill' => $monthlyBill,
            'connection_type' => 'pppoe',
            'pppoe_username' => $validated['pppoe_username'],
            'mikrotik_profile' => $validated['mikrotik_profile'] ?? null,
            'pppoe_password' => null, // Left null: RouterOS credential is not modified
            'ip_address' => $validated['ip_address'] ?? null,
            'mac_address' => $validated['mac_address'] ?? null,
            'installation_address' => $validated['installation_address'] ?? null,
            'billing_cycle_day' => (int) $validated['billing_cycle_day'],
            'connection_date' => $connectionDate,
            'expiry_date' => $expiryDate,
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => auth()->id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        // Optional "Save as future mapping"
        if ($request->boolean('save_future_mapping', false) && ! empty($validated['package_id']) && ! empty($validated['mikrotik_profile'])) {
            $this->profileMappingService->createOrUpdateMapping(
                $router,
                $validated['mikrotik_profile'],
                (int) $validated['package_id'],
                auth()->id(),
                "Saved during import of subscriber {$customer->customer_code}"
            );
        }

        // Audit Trail (Local ISP Audit)
        AuditLog::record(
            'import_mikrotik_subscriber',
            $customer,
            null,
            [
                'customer_code' => $customer->customer_code,
                'full_name' => $customer->full_name,
                'router_id' => $router->id,
                'router_name' => $router->name,
                'pppoe_username' => $customer->pppoe_username,
                'mikrotik_profile' => $customer->mikrotik_profile,
                'package_id' => $customer->package_id,
                'description' => "Imported and linked existing MikroTik PPPoE subscriber '{$customer->pppoe_username}' from router '{$router->name}' without modifying RouterOS",
            ]
        );

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', "Subscriber {$customer->full_name} ({$customer->pppoe_username}) imported & linked successfully! The existing MikroTik PPPoE secret was not altered.");
    }
}
