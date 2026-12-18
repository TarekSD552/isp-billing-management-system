<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\MikroTik\CustomerUsageService;
use App\Services\MikroTik\NetworkMonitoringService;
use App\Services\MikroTik\PPPoEService;
use App\Services\MikroTik\ProfileMappingService;
use App\Services\Network\SubscriberFiberService;
use App\Services\Notification\NotificationService;
use App\Services\Olt\OnuService;
use App\Services\Sms\SmsService;
use App\Services\Tenancy\TenantControlService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public function __construct(
        protected ?SmsService $smsService = null,
        protected ?NotificationService $notificationService = null
    ) {
        $this->smsService = $smsService ?? app(SmsService::class);
        $this->notificationService = $notificationService ?? app(NotificationService::class);
    }

    protected function authorizePermission(string $permission): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission($permission))) {
            return;
        }

        abort(403, "Unauthorized. You do not have the [{$permission}] permission to perform this action.");
    }

    /**
     * Display a listing of customers with filtering, search, and pagination.
     */
    public function index(Request $request): View
    {
        $this->authorizePermission('customers.view');

        $query = Customer::with(['area', 'package', 'user', 'router', 'latestRecharge', 'onu']);

        // Search
        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('alt_phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%");
            });
        }

        $now = Carbon::now('Asia/Dhaka');
        $today = $now->copy()->startOfDay();

        // Batch 2 Dedicated Filter Scopes (Real database relationships, zero fake data)
        $filter = $request->input('filter');
        $filterTitle = null;

        if ($filter) {
            match ($filter) {
                'active' => $query->where('status', 'active'),
                'closed' => $query->where('status', 'closed'),
                'inactive', 'deactivated' => $query->whereIn('status', ['inactive', 'deactivated']),
                'suspended', 'disabled' => $query->whereIn('status', ['suspended', 'disabled']),
                'left' => $query->whereIn('status', ['left', 'closed']),
                'pending' => $query->where('status', 'pending'),
                'free' => $query->where(function ($q) {
                    $q->where('monthly_bill', 0)
                        ->orWhereHas('package', function ($pq) {
                            $pq->where('price', 0);
                        });
                }),
                'expired' => $query->where(function ($q) use ($today) {
                    $q->where('status', 'expired')->orWhere('expiry_date', '<', $today);
                }),
                'recent' => $query->where('created_at', '>=', $today->copy()->subDays(30)),
                'online' => (function () use ($query) {
                    $networkInfo = app(CustomerNetworkService::class)->getReachableRoutersAndOnlineUsernames();
                    $onlineUsernames = $networkInfo['online_usernames'];
                    if (! empty($onlineUsernames)) {
                        $query->whereIn('pppoe_username', $onlineUsernames);
                    } else {
                        // Real empty result if no live online sessions on routers, zero fake data
                        $query->whereRaw('0 = 1');
                    }
                })(),
                'offline' => (function () use ($query) {
                    $networkInfo = app(CustomerNetworkService::class)->getReachableRoutersAndOnlineUsernames();
                    $reachableRouterIds = $networkInfo['reachable_router_ids'];
                    $onlineUsernames = $networkInfo['online_usernames'];
                    if (! empty($reachableRouterIds)) {
                        $query->whereIn('router_id', $reachableRouterIds)
                            ->whereNotNull('pppoe_username')
                            ->where('pppoe_username', '!=', '')
                            ->whereNotIn('pppoe_username', $onlineUsernames);
                    } else {
                        $query->whereRaw('0 = 1');
                    }
                })(),
                default => null,
            };

            $filterTitles = [
                'active' => __('navigation.active_customers'),
                'closed' => __('navigation.close_customers'),
                'inactive' => __('navigation.deactivated_customers'),
                'deactivated' => __('navigation.deactivated_customers'),
                'suspended' => __('navigation.disable_customers'),
                'disabled' => __('navigation.disable_customers'),
                'left' => __('navigation.left_clients'),
                'pending' => __('navigation.pending_customers'),
                'free' => __('navigation.free_client'),
                'expired' => __('navigation.expired_customers'),
                'recent' => __('navigation.recent_customers'),
                'online' => __('navigation.online_customers'),
                'offline' => __('navigation.offline_customers'),
            ];

            $filterTitle = $filterTitles[$filter] ?? ucfirst(str_replace('_', ' ', $filter));
        }

        // Standard dropdown filters (Preserved from Batch 1)
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($created = $request->input('created')) {
            if ($created === 'today') {
                $query->whereDate('created_at', $today);
            } elseif ($created === 'this_month') {
                $query->where('created_at', '>=', $today->copy()->startOfMonth());
            }
        }

        if ($connection = $request->input('connection')) {
            $networkInfo = app(CustomerNetworkService::class)->getReachableRoutersAndOnlineUsernames();
            if ($connection === 'online') {
                if (! empty($networkInfo['online_usernames'])) {
                    $query->whereIn('pppoe_username', $networkInfo['online_usernames']);
                } else {
                    $query->whereRaw('0 = 1');
                }
            } elseif ($connection === 'offline') {
                if (! empty($networkInfo['reachable_router_ids'])) {
                    $query->whereIn('router_id', $networkInfo['reachable_router_ids'])
                        ->whereNotNull('pppoe_username')
                        ->where('pppoe_username', '!=', '')
                        ->whereNotIn('pppoe_username', $networkInfo['online_usernames']);
                } else {
                    $query->whereRaw('0 = 1');
                }
            } elseif ($connection === 'on') {
                $query->where('is_connection_enabled', true);
            } elseif ($connection === 'off') {
                $query->where('is_connection_enabled', false);
            }
        }

        if ($expiry = $request->input('expiry')) {
            match ($expiry) {
                'expired_today' => $query->whereDate('expiry_date', $today)->where(function ($q) use ($today) {
                    $q->where('status', 'expired')->orWhere('expiry_date', '<=', $today);
                }),
                'expired_1_day' => $query->whereDate('expiry_date', $today->copy()->subDays(1)),
                'expired_2_days' => $query->whereDate('expiry_date', $today->copy()->subDays(2)),
                'expired_3_days' => $query->whereDate('expiry_date', $today->copy()->subDays(3)),
                'expired_7_days' => $query->whereDate('expiry_date', $today->copy()->subDays(7)),
                'expired_this_month' => $query->whereMonth('expiry_date', $today->month)
                    ->whereYear('expiry_date', $today->year)
                    ->where('expiry_date', '<', $today),
                'total_expired' => $query->where(function ($q) use ($today) {
                    $q->where('status', 'expired')->orWhere('expiry_date', '<', $today);
                }),
                'expiring_today' => $query->whereDate('expiry_date', $today)->where('status', 'active'),
                'expiring_tomorrow', 'expiring_1_day' => $query->whereDate('expiry_date', $today->copy()->addDays(1)),
                'expiring_2_days' => $query->whereDate('expiry_date', $today->copy()->addDays(2)),
                'expiring_3_days' => $query->whereDate('expiry_date', $today->copy()->addDays(3)),
                'expiring_7_days' => $query->whereDate('expiry_date', $today->copy()->addDays(7)),
                default => null,
            };
        }

        if ($areaId = $request->input('area_id')) {
            $query->where('area_id', $areaId);
        }

        if ($packageId = $request->input('package_id')) {
            $query->where('package_id', $packageId);
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'id');
        $sortOrder = $request->input('sort_order', 'desc');
        if (in_array($sortBy, ['id', 'customer_code', 'full_name', 'expiry_date', 'balance', 'created_at'])) {
            $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
        } else {
            $query->latest('id');
        }

        $customers = $query->paginate(15)->withQueryString();
        app(CustomerNetworkService::class)->resolveBatchConnectionStatuses($customers);

        $areas = Area::orderBy('name')->get();
        $packages = Package::where('is_active', true)->orderBy('name')->get();
        $totalDatabaseCustomers = Customer::count();

        return view('admin.customers.index', compact('customers', 'areas', 'packages', 'filter', 'filterTitle', 'totalDatabaseCustomers'));
    }

    /**
     * Show the form for creating a new customer.
     */
    public function create(): View
    {
        $this->authorizePermission('customers.create');

        $areas = Area::where('status', 'active')->orderBy('name')->get();
        $packages = Package::where('is_active', true)->orderBy('price')->get();
        $routers = Router::where('is_active', true)->orderBy('name')->get();
        $suggestedCode = Customer::generateCustomerCode();

        return view('admin.customers.create', compact('areas', 'packages', 'routers', 'suggestedCode'));
    }

    /**
     * Store a newly created customer in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizePermission('customers.create');

        if (! app(TenantControlService::class)->canCreateResource('subscriber')) {
            return back()->withInput()->with('error', 'You have reached your subscription subscriber limit. Please upgrade your SaaS plan to add more subscribers.');
        }

        $validated = $request->validate([
            'customer_code' => ['required', 'string', 'max:50', Rule::unique('customers', 'customer_code')->where(fn ($q) => $q->when(tenant('id'), fn ($q2, $tid) => $q2->where('tenant_id', $tid)))],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area_id' => ['required', 'exists:areas,id'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'package_id' => ['required', 'exists:packages,id'],
            'monthly_bill' => ['nullable', 'numeric', 'min:0'],
            'connection_type' => ['required', 'string', 'in:pppoe,hotspot,static'],
            'pppoe_username' => ['required', 'string', 'max:100', Rule::unique('customers', 'pppoe_username')->where(fn ($q) => $q->when(tenant('id'), fn ($q2, $tid) => $q2->where('tenant_id', $tid)))],
            'pppoe_password' => ['required', 'string', 'min:4'],
            'ip_address' => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'string', 'max:50'],
            'installation_address' => ['nullable', 'string', 'max:500'],
            'billing_cycle_day' => ['required', 'integer', 'min:1', 'max:28'],
            'connection_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:active,suspended,expired,pending,inactive,closed,left'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'create_portal_account' => ['nullable', 'boolean'],
        ]);

        // Auto-create subscriber User account if requested or by default
        $user = null;
        if ($request->boolean('create_portal_account', true)) {
            $userEmail = ! empty($validated['email']) ? $validated['email'] : ($validated['pppoe_username'].'@portal.local');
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

            $user = User::create([
                'tenant_id' => tenant('id'),
                'name' => $validated['full_name'],
                'username' => $portalUsername,
                'email' => $userEmail,
                'phone' => $validated['phone'],
                'user_type' => 'customer',
                'status' => $validated['status'] === 'suspended' ? 'suspended' : 'active',
                'password' => Hash::make($validated['pppoe_password']),
            ]);
        }

        // Set default connection and expiry dates if not provided
        $connectionDate = ! empty($validated['connection_date']) ? Carbon::parse($validated['connection_date'], 'Asia/Dhaka') : Carbon::now('Asia/Dhaka');
        $package = ! empty($validated['package_id']) ? Package::find($validated['package_id']) : null;
        $validityDays = (int) ($package?->validity_days ?: 30);
        $expiryDate = ! empty($validated['expiry_date'])
            ? Carbon::parse($validated['expiry_date'], 'Asia/Dhaka')
            : $connectionDate->copy()->addDays($validityDays);

        $customer = Customer::create([
            'user_id' => $user?->id,
            'customer_code' => $validated['customer_code'],
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'],
            'alt_phone' => $validated['alt_phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'nid_number' => $validated['nid_number'] ?? null,
            'area_id' => $validated['area_id'],
            'router_id' => $validated['router_id'] ?? null,
            'package_id' => $validated['package_id'],
            'monthly_bill' => $validated['monthly_bill'] ?? null,
            'connection_type' => $validated['connection_type'],
            'pppoe_username' => $validated['pppoe_username'],
            'pppoe_password' => $validated['pppoe_password'], // Automatically encrypted by model mutator
            'ip_address' => $validated['ip_address'] ?? null,
            'mac_address' => $validated['mac_address'] ?? null,
            'installation_address' => $validated['installation_address'] ?? null,
            'billing_cycle_day' => $validated['billing_cycle_day'],
            'connection_date' => $connectionDate,
            'expiry_date' => $expiryDate,
            'status' => $validated['status'],
            'balance' => 0.00,
            'created_by' => auth()->id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        // Audit Log
        AuditLog::record('customer_created', $customer, null, [
            'code' => $customer->customer_code,
            'name' => $customer->full_name,
            'pppoe' => $customer->pppoe_username,
        ]);

        // Automated SMS & In-App Notification (Safe Fault-Isolated)
        try {
            if ($this->smsService) {
                $this->smsService->sendEvent('registration', $customer, [
                    'package_name' => $customer->package?->name ?? 'Internet Plan',
                ]);

                if (! empty($validated['pppoe_password'])) {
                    $this->smsService->sendEvent('account_credentials', $customer, [
                        'username' => $customer->pppoe_username,
                        'password' => $validated['pppoe_password'],
                    ]);
                }
            }

            if ($this->notificationService && $customer->user) {
                $this->notificationService->notifyCustomer(
                    $customer->user,
                    'Welcome to '.setting('isp_name', 'Rongdhonu.net'),
                    "Welcome {$customer->full_name}! Your subscriber account ({$customer->customer_code}) has been created.",
                    'general',
                    route('customer.dashboard')
                );
            }
        } catch (\Throwable $e) {
            Log::warning("Customer registration notification/SMS failed: {$e->getMessage()}");
        }

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', "Subscriber {$customer->full_name} ({$customer->customer_code}) registered successfully!");
    }

    /**
     * Display the specified customer.
     */
    public function show(Customer $customer): View
    {
        $this->authorizePermission('customers.view');

        $customer->load([
            'area',
            'package',
            'user',
            'creator',
            'olt',
            'onu',
            'router',
            'latestRecharge.package',
            'latestRecharge.payment',
            'bills' => function ($q) {
                $q->latest('id')->take(10);
            },
            'payments' => function ($q) {
                $q->latest('id')->take(10);
            },
            'recharges' => function ($q) {
                $q->with(['package', 'creator', 'payment'])->latest('id')->take(10);
            },
            'complaints' => function ($q) {
                $q->with(['category', 'technician'])->latest('id')->take(5);
            },
            'installations' => function ($q) {
                $q->with(['technician'])->latest('id')->take(5);
            },
            'equipmentAssignments' => function ($q) {
                $q->with(['item', 'device'])->latest('id')->take(10);
            },
        ]);

        $audits = AuditLog::where('auditable_type', Customer::class)
            ->where('auditable_id', $customer->id)
            ->latest('id')
            ->take(10)
            ->get();

        // Safely fetch live MikroTik telemetry if subscriber is linked to a router
        $mikrotikLiveState = null;
        if ($customer->router && ! empty($customer->pppoe_username)) {
            try {
                /** @var PPPoEService $pppoeService */
                $pppoeService = app(PPPoEService::class);
                $mikrotikLiveState = $pppoeService->getSecretDetails($customer->router, $customer->pppoe_username);
            } catch (\Throwable $e) {
                $mikrotikLiveState = ['success' => false, 'error' => $e->getMessage()];
            }
        }

        // Profile mapping detection for subscriber
        $recommendedPackage = null;
        $profileMapping = null;
        $isGloballyMapped = false;
        if ($customer->router_id && ! empty($customer->mikrotik_profile)) {
            /** @var ProfileMappingService $mappingService */
            $mappingService = app(ProfileMappingService::class);
            $profileMapping = $mappingService->findMapping($customer->router_id, $customer->mikrotik_profile);
            if ($profileMapping && $profileMapping->package && $profileMapping->package->is_active) {
                if ($customer->package_id === null) {
                    $recommendedPackage = $profileMapping->package;
                } elseif ($customer->package_id === $profileMapping->package_id) {
                    $isGloballyMapped = true;
                }
            }
        }

        // Generate subscriber avatar initials + deterministic color
        $subscriberInitials = NetworkMonitoringService::generateInitials($customer->full_name);
        $subscriberAvatarColor = NetworkMonitoringService::generateAvatarColor($customer->full_name);

        // Persistent Internet Usage Accounting (Zero live RouterOS dependency for historical data)
        /** @var CustomerUsageService $usageService */
        $usageService = app(CustomerUsageService::class);
        $todayUsage = $usageService->getTodayUsage($customer);
        $thisMonthUsage = $usageService->getCurrentMonthUsage($customer);
        $dailyUsageChartData = $usageService->getDailyUsageChartData($customer, (int) now()->year, (int) now()->month);
        $accountingStatus = $usageService->getAccountingStatus($customer);

        // Unified production-grade ONU / Fiber & Customer CPE Details
        /** @var SubscriberFiberService $fiberService */
        $fiberService = app(SubscriberFiberService::class);
        $fiberInfo = $fiberService->getFiberDetails($customer);
        $onu = $fiberInfo['onu']['configured'] ? $fiberInfo['onu']['instance'] : null;
        $onuTelemetry = $onu ? [
            'success' => $fiberInfo['onu']['is_live'],
            'has_onu' => true,
            'has_olt' => $fiberInfo['olt']['configured'],
            'status' => $fiberInfo['onu']['status'],
            'fiber_status' => $fiberInfo['onu']['status'] === 'online' ? 'connected' : 'unknown',
            'rx_power' => $fiberInfo['onu']['rx_power'],
            'tx_power' => $fiberInfo['onu']['tx_power'],
            'voltage' => $fiberInfo['onu']['voltage'],
            'temperature' => $fiberInfo['onu']['temperature'],
            'distance_meters' => $fiberInfo['onu']['distance_meters'],
            'formatted_distance' => $fiberInfo['onu']['formatted_distance'],
            'uptime' => $fiberInfo['onu']['uptime'],
            'last_seen_at' => $fiberInfo['onu']['last_seen_at'],
            'failure_reason' => $fiberInfo['onu']['telemetry_error'],
            'diagnosis' => $fiberInfo['onu']['diagnosis'],
            'is_live' => $fiberInfo['onu']['is_live'],
            'supported' => $fiberInfo['onu']['telemetry_supported'],
            'olt_name' => $fiberInfo['olt']['name'],
            'olt_vendor' => $fiberInfo['olt']['vendor'],
            'olt_model' => $fiberInfo['olt']['model'],
            'olt_status' => $fiberInfo['olt']['status'],
            'pon_port' => $fiberInfo['olt']['pon_port'],
            'onu_name' => $fiberInfo['onu']['name'],
            'serial_number' => $fiberInfo['onu']['serial_number'],
            'mac_address' => $fiberInfo['onu']['mac_address'],
            'onu_index' => $fiberInfo['onu']['onu_index'],
            'signal_quality' => $fiberInfo['onu']['signal_quality'],
        ] : null;

        return view('admin.customers.show', compact(
            'customer',
            'audits',
            'subscriberInitials',
            'subscriberAvatarColor',
            'mikrotikLiveState',
            'recommendedPackage',
            'profileMapping',
            'isGloballyMapped',
            'todayUsage',
            'thisMonthUsage',
            'dailyUsageChartData',
            'accountingStatus',
            'onu',
            'onuTelemetry',
            'fiberInfo'
        ));
    }

    /**
     * Refresh / sync persistent internet usage accounting on-demand for a subscriber.
     */
    public function syncUsage(Customer $customer): JsonResponse|RedirectResponse
    {
        $this->authorizePermission('customers.edit');

        /** @var CustomerUsageService $usageService */
        $usageService = app(CustomerUsageService::class);
        $result = $usageService->collectForCustomer($customer);

        $todayUsage = $usageService->getTodayUsage($customer);
        $thisMonthUsage = $usageService->getCurrentMonthUsage($customer);
        $accountingStatus = $usageService->getAccountingStatus($customer);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'today' => $todayUsage,
                'this_month' => $thisMonthUsage,
                'status' => $accountingStatus,
            ]);
        }

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('warning', $result['message']);
    }

    /**
     * Export a single customer profile summary as CSV (zero credential exposure).
     */
    public function exportProfile(Customer $customer): StreamedResponse
    {
        $this->authorizePermission('customers.view');

        $customer->load(['area', 'package', 'router']);

        $filename = 'customer_'.($customer->customer_code ?: $customer->id).'_profile_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($customer) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, ['Customer Profile Report', config('app.name')]);
            fputcsv($handle, ['Generated At', Carbon::now()->format('Y-m-d H:i:s')]);
            fputcsv($handle, []);

            fputcsv($handle, ['Field', 'Value']);
            fputcsv($handle, ['Customer Code', $customer->customer_code]);
            fputcsv($handle, ['Full Name', $customer->full_name]);
            fputcsv($handle, ['Primary Mobile', $customer->phone]);
            fputcsv($handle, ['Alternative Phone', $customer->alt_phone ?: 'N/A']);
            fputcsv($handle, ['Email Address', $customer->email ?: 'N/A']);
            fputcsv($handle, ['Physical Address', $customer->installation_address ?: 'N/A']);
            fputcsv($handle, ['Coverage Area', $customer->area?->name ?: 'N/A']);
            fputcsv($handle, ['Current Status', ucfirst($customer->status)]);
            fputcsv($handle, ['Bandwidth Package', $customer->package?->name ?: 'Unassigned']);
            fputcsv($handle, ['Package Speed', ($customer->package?->speed_mbps ?? 0).' Mbps']);
            fputcsv($handle, ['Monthly Bill', number_format((float) $customer->monthly_bill, 2)]);
            fputcsv($handle, ['Billing Cycle Day', $customer->billing_cycle_day ?: 'Not Set']);
            fputcsv($handle, ['Expiry Date', $customer->expiry_date?->format('Y-m-d') ?: 'Not Set']);
            fputcsv($handle, ['Due Balance', number_format((float) $customer->balance, 2)]);
            fputcsv($handle, ['Advance Credit', number_format((float) ($customer->credit_balance ?? 0), 2)]);
            fputcsv($handle, ['Connection Type', strtoupper($customer->connection_type)]);
            fputcsv($handle, ['PPPoE Username', $customer->pppoe_username ?: 'None']);
            fputcsv($handle, ['Assigned Router', $customer->router?->name ?: 'None']);
            fputcsv($handle, ['Static IP', $customer->ip_address ?: 'Dynamic / Auto']);
            fputcsv($handle, ['MAC Address', $customer->mac_address ?: 'None']);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Refresh live ONU telemetry for a subscriber.
     */
    public function refreshOnu(Customer $customer): JsonResponse|RedirectResponse
    {
        $this->authorizePermission('customers.view');

        $onu = $customer->assigned_onu;
        if (! $onu) {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No ONU is assigned to this customer.',
                ], 404);
            }

            return back()->with('warning', 'No ONU is assigned to this subscriber.');
        }

        /** @var OnuService $onuService */
        $onuService = app(OnuService::class);
        $result = $onuService->refreshOpticalInfo($onu);
        $telemetry = $onuService->getLiveTelemetry($onu);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
                'telemetry' => $telemetry,
            ]);
        }

        return back()->with(
            $result['success'] ? 'success' : 'info',
            $result['message']
        );
    }

    /**
     * Show the form for editing the specified customer.
     */
    public function edit(Customer $customer): View
    {
        $this->authorizePermission('customers.edit');

        $areas = Area::orderBy('name')->get();
        $packages = Package::orderBy('price')->get();
        $routers = Router::where('is_active', true)->orderBy('name')->get();

        return view('admin.customers.edit', compact('customer', 'areas', 'packages', 'routers'));
    }

    /**
     * Update the specified customer in storage.
     */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizePermission('customers.edit');

        $validated = $request->validate([
            'customer_code' => ['required', 'string', 'max:50', Rule::unique('customers', 'customer_code')->where(fn ($q) => $q->when(tenant('id'), fn ($q2, $tid) => $q2->where('tenant_id', $tid)))->ignore($customer->id)],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($customer->user_id)],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'area_id' => ['required', 'exists:areas,id'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'package_id' => [$customer->package_id ? 'required' : 'nullable', 'exists:packages,id'],
            'monthly_bill' => ['nullable', 'numeric', 'min:0'],
            'connection_type' => ['required', 'string', 'in:pppoe,hotspot,static'],
            'pppoe_username' => ['required', 'string', 'max:100', Rule::unique('customers', 'pppoe_username')->where(fn ($q) => $q->when(tenant('id'), fn ($q2, $tid) => $q2->where('tenant_id', $tid)))->ignore($customer->id)],
            'pppoe_password' => ['nullable', 'string', 'min:4'],
            'portal_password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'ip_address' => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'string', 'max:50'],
            'installation_address' => ['nullable', 'string', 'max:500'],
            'billing_cycle_day' => ['required', 'integer', 'min:1', 'max:28'],
            'connection_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:active,suspended,expired,pending,inactive,closed,left'],
            'balance' => ['required', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldValues = $customer->only([
            'full_name', 'phone', 'area_id', 'package_id', 'status', 'balance', 'expiry_date',
        ]);
        $oldRouterId = $customer->router_id;
        $oldPppoeUsername = $customer->pppoe_username;

        $customer->customer_code = $validated['customer_code'];
        $customer->full_name = $validated['full_name'];
        $customer->phone = $validated['phone'];
        $customer->alt_phone = $validated['alt_phone'] ?? null;
        $customer->email = $validated['email'] ?? null;
        $customer->nid_number = $validated['nid_number'] ?? null;
        $customer->area_id = $validated['area_id'];
        $customer->router_id = $validated['router_id'] ?? null;
        $customer->package_id = $validated['package_id'] ?? null;
        $customer->monthly_bill = $validated['monthly_bill'] ?? null;
        $customer->connection_type = $validated['connection_type'];
        $customer->pppoe_username = $validated['pppoe_username'];

        if (! empty($validated['pppoe_password'])) {
            $customer->pppoe_password = $validated['pppoe_password'];
        }

        $customer->ip_address = $validated['ip_address'] ?? null;
        $customer->mac_address = $validated['mac_address'] ?? null;
        $customer->installation_address = $validated['installation_address'] ?? null;
        $customer->billing_cycle_day = $validated['billing_cycle_day'];
        if (! empty($validated['connection_date'])) {
            $customer->connection_date = $validated['connection_date'];
        }
        if (! empty($validated['expiry_date'])) {
            $customer->expiry_date = $validated['expiry_date'];
        }
        $customer->status = $validated['status'];
        $customer->balance = $validated['balance'];
        $customer->notes = $validated['notes'] ?? null;
        $customer->save();

        if ($oldRouterId != $customer->router_id || $oldPppoeUsername !== $customer->pppoe_username) {
            AuditLog::log(
                'update_customer_pppoe_mapping',
                'Customer',
                $customer->id,
                ['router_id' => $oldRouterId, 'pppoe_username' => $oldPppoeUsername],
                ['router_id' => $customer->router_id, 'pppoe_username' => $customer->pppoe_username],
                "Updated router and PPPoE mapping for subscriber {$customer->full_name} ({$customer->customer_code}): Router ID [{$oldRouterId} -> {$customer->router_id}], PPPoE [{$oldPppoeUsername} -> {$customer->pppoe_username}]",
                auth()->id()
            );
        }

        // Sync linked portal user account basic details if present
        if ($customer->user) {
            $userUpdate = [
                'name' => $customer->full_name,
                'phone' => $customer->phone,
                'status' => $customer->status === 'suspended' ? 'suspended' : 'active',
            ];

            if (! empty($validated['email'])) {
                $userUpdate['email'] = $validated['email'];
            }

            $customer->user->update($userUpdate);
        }

        // Handle Customer Portal Password Reset / Creation (Completely Decoupled from PPPoE Password)
        if (! empty($validated['portal_password'])) {
            if ($customer->user) {
                $customer->user->update([
                    'password' => Hash::make($validated['portal_password']),
                ]);
            } else {
                // Determine portal email ensuring uniqueness
                $portalEmail = ! empty($customer->email) ? $customer->email : ($customer->pppoe_username.'@portal.local');
                if (User::where('email', $portalEmail)->exists()) {
                    $portalEmail = $customer->customer_code.'@portal.local';
                }

                // Check if a matching unlinked user exists for this phone or email
                $existingUser = User::where('phone', $customer->phone)
                    ->orWhere('email', $portalEmail)
                    ->first();

                if ($existingUser && ! Customer::where('user_id', $existingUser->id)->where('id', '!=', $customer->id)->exists()) {
                    $existingUser->update([
                        'name' => $customer->full_name,
                        'phone' => $customer->phone,
                        'email' => $portalEmail,
                        'user_type' => 'customer',
                        'status' => $customer->status === 'suspended' ? 'suspended' : 'active',
                        'password' => Hash::make($validated['portal_password']),
                    ]);
                    $customer->user_id = $existingUser->id;
                    $customer->save();
                } else {
                    $portalUsername = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $customer->customer_code ?? ''));
                    if (empty($portalUsername)) {
                        $portalUsername = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $customer->pppoe_username ?? 'sub'));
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

                    $newUser = User::create([
                        'name' => $customer->full_name,
                        'username' => $portalUsername,
                        'email' => $portalEmail,
                        'phone' => $customer->phone,
                        'user_type' => 'customer',
                        'status' => $customer->status === 'suspended' ? 'suspended' : 'active',
                        'password' => Hash::make($validated['portal_password']),
                    ]);
                    $customer->user_id = $newUser->id;
                    $customer->save();
                }
            }

            AuditLog::record('customer_portal_password_reset', $customer, null, [
                'customer_code' => $customer->customer_code,
                'user_id' => $customer->user_id,
                'action' => 'Customer portal password reset by admin',
            ]);
        }

        AuditLog::record('customer_updated', $customer, $oldValues, $customer->only(array_keys($oldValues)));

        // Automated SMS & Notification on Status / Package change
        try {
            if ($oldValues['status'] !== $customer->status) {
                if ($customer->status === 'suspended') {
                    $this->smsService?->sendEvent('service_suspended', $customer, ['due_amount' => $customer->balance]);
                    if ($customer->user) {
                        $this->notificationService?->notifyCustomer(
                            $customer->user,
                            'Service Suspended',
                            'Your internet service has been suspended due to overdue balance.',
                            'general',
                            route('customer.bills.index')
                        );
                    }
                } elseif ($customer->status === 'active' && in_array($oldValues['status'], ['suspended', 'expired'])) {
                    $this->smsService?->sendEvent('service_restored', $customer);
                    if ($customer->user) {
                        $this->notificationService?->notifyCustomer(
                            $customer->user,
                            'Service Restored',
                            'Your internet connection has been reactivated. Enjoy ultra fast fiber!',
                            'general',
                            route('customer.dashboard')
                        );
                    }
                }
            }

            if ((int) $oldValues['package_id'] !== (int) $customer->package_id) {
                $this->smsService?->sendEvent('package_changed', $customer, ['package_name' => $customer->package?->name ?? 'New Plan']);
                if ($customer->user) {
                    $this->notificationService?->notifyCustomer(
                        $customer->user,
                        'Internet Package Changed',
                        "Your subscription package has been changed to {$customer->package?->name}.",
                        'general',
                        route('customer.packages.index')
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Customer update SMS/Notification failed: {$e->getMessage()}");
        }

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', "Customer {$customer->full_name} updated successfully!");
    }

    /**
     * Safely apply recommended/mapped package to an existing customer.
     * ZERO RouterOS commands are executed.
     */
    public function applyMappedPackage(Customer $customer): RedirectResponse
    {
        $this->authorizePermission('customers.edit');

        /** @var ProfileMappingService $mappingService */
        $mappingService = app(ProfileMappingService::class);
        $result = $mappingService->applyMappingToCustomer($customer, auth()->id());

        if ($result['success']) {
            return redirect()->route('admin.customers.show', $customer)
                ->with('success', $result['message']);
        }

        return redirect()->route('admin.customers.show', $customer)
            ->with('error', $result['error']);
    }

    /**
     * Remove the specified customer from storage.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorizePermission('customers.delete');

        $customerName = $customer->full_name;
        $customerCode = $customer->customer_code;

        AuditLog::record('customer_deleted', $customer, [
            'code' => $customerCode,
            'name' => $customerName,
        ], null);

        // Unbind foreign key to onu if present
        if ($customer->onu_id) {
            $customer->update(['onu_id' => null]);
        }

        // Remove linked portal user
        if ($customer->user) {
            $customer->user->delete();
        }

        $customer->delete();

        return redirect()->route('admin.customers.index')
            ->with('success', "Subscriber {$customerName} ({$customerCode}) was successfully deleted.");
    }

    /**
     * Quick status toggle (Active, Suspended, Expired, Pending).
     */
    public function updateStatus(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizePermission('customers.edit');

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,suspended,expired,pending,inactive,closed,left'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $oldStatus = $customer->status;
        $newStatus = $validated['status'];

        $customer->update(['status' => $newStatus]);

        if ($customer->user) {
            $customer->user->update([
                'status' => $newStatus === 'suspended' ? 'suspended' : 'active',
            ]);
        }

        AuditLog::record('customer_status_changed', $customer, ['status' => $oldStatus], [
            'status' => $newStatus,
            'reason' => $validated['reason'] ?? 'Manual status change',
        ]);

        // Automated SMS & In-App Notification on quick status change
        try {
            if ($newStatus === 'suspended') {
                $this->smsService?->sendEvent('service_suspended', $customer, ['due_amount' => $customer->balance]);
                if ($customer->user) {
                    $this->notificationService?->notifyCustomer(
                        $customer->user,
                        'Service Suspended',
                        'Your internet service has been suspended due to overdue balance.',
                        'general',
                        route('customer.bills.index')
                    );
                }
            } elseif ($newStatus === 'active' && in_array($oldStatus, ['suspended', 'expired'])) {
                $this->smsService?->sendEvent('service_restored', $customer);
                if ($customer->user) {
                    $this->notificationService?->notifyCustomer(
                        $customer->user,
                        'Service Restored',
                        'Your internet connection has been reactivated. Enjoy ultra fast fiber!',
                        'general',
                        route('customer.dashboard')
                    );
                }
            } elseif ($newStatus === 'expired') {
                $this->smsService?->sendEvent('upcoming_expiry', $customer, [
                    'due_amount' => $customer->balance,
                    'expiry_date' => $customer->expiry_date?->format('d M, Y') ?? date('d M, Y'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("Customer status change SMS/Notification failed: {$e->getMessage()}");
        }

        return back()->with('success', "Status for {$customer->full_name} updated to ".ucfirst($newStatus));
    }

    /**
     * Toggle subscriber internet connection ON / OFF via MikroTik network control.
     * Restricted strictly to authorized Super Admin users.
     * Keeps customer CRM lifecycle status (e.g. active, expired, pending) completely unchanged.
     */
    public function toggleConnection(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->isSuperAdmin()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only Super Admin users can operate the internet connection control.',
                ], 403);
            }

            abort(403, 'Unauthorized. Only Super Admin users can operate the internet connection control.');
        }

        $request->validate([
            'action' => ['nullable', 'string', 'in:on,off'],
            'connection_action' => ['nullable', 'string', 'in:on,off'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $action = $request->input('action') ?? $request->input('connection_action');
        if (! $action) {
            $isCurrentlyOn = $customer->isConnectionEnabled();
            $action = $isCurrentlyOn ? 'off' : 'on';
        }

        $enable = ($action === 'on');

        /** @var CustomerNetworkService $networkService */
        $networkService = app(CustomerNetworkService::class);

        $result = $networkService->toggleCustomerConnection($customer, $enable, $user->id);

        if (! $result['success']) {
            $errorMsg = $result['error'] ?? ($result['message'] ?? 'Failed to update subscriber connection on router.');
            $fullErrorMsg = 'Could not turn '.($enable ? 'ON' : 'OFF')." connection for {$customer->full_name}: {$errorMsg}";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $fullErrorMsg,
                    'error' => $errorMsg,
                ], 422);
            }

            return back()->with('error', $fullErrorMsg);
        }

        $msg = $enable
            ? "Client ON: Internet connection turned ON for {$customer->full_name}. PPPoE secret enabled on router."
            : "Client OFF: Internet connection turned OFF for {$customer->full_name}. PPPoE secret disabled and active session terminated on router.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'customer_id' => $customer->id,
                'is_connection_enabled' => $enable,
                'status_label' => $enable ? 'Client ON' : 'Client OFF',
                'next_action' => $enable ? 'off' : 'on',
                'next_button_text' => $enable ? 'Client OFF' : 'Client ON',
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Send direct notice SMS and in-app message to a subscriber.
     */
    public function sendSms(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizePermission('customers.edit');

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        $log = $this->smsService ? $this->smsService->send($customer->phone, $validated['message'], 'general_notice', $customer) : null;

        if ($customer->user && $this->notificationService) {
            $this->notificationService->notifyCustomer(
                $customer->user,
                'Notice from '.setting('isp_name', 'Rongdhonu.net'),
                $validated['message'],
                'general'
            );
        }

        if ($log && $log->status === 'sent') {
            return back()->with('success', 'SMS message successfully delivered to customer.');
        } elseif ($log && $log->status === 'not_configured') {
            return back()->with('warning', 'SMS Gateway is not configured. Logged with status "Not Configured".');
        } elseif ($log && $log->status === 'disabled') {
            return back()->with('warning', 'SMS notifications are disabled in settings.');
        } else {
            return back()->with('info', 'SMS dispatched with status: '.ucfirst($log?->status ?? 'processed'));
        }
    }

    /**
     * Retrieve list of currently online PPPoE usernames across active MikroTik routers.
     * Real database & router relationships, ZERO fake/mock data.
     */
    protected function getLiveOnlinePppoeUsernames(): array
    {
        return app(CustomerNetworkService::class)->getReachableRoutersAndOnlineUsernames()['online_usernames'];
    }

    /**
     * Dedicated Customer Search view with real-time field filters and zero credential exposure.
     */
    public function searchPage(Request $request): View
    {
        $this->authorizePermission('customers.view');

        $query = Customer::with(['area', 'package', 'router']);
        $hasSearch = false;

        if ($search = trim($request->input('search', ''))) {
            $hasSearch = true;
            $query->where(function ($q) use ($search) {
                $q->where('customer_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('alt_phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('mac_address', 'like', "%{$search}%");
            });
        }

        if ($areaId = $request->input('area_id')) {
            $hasSearch = true;
            $query->where('area_id', $areaId);
        }

        if ($packageId = $request->input('package_id')) {
            $hasSearch = true;
            $query->where('package_id', $packageId);
        }

        if ($status = $request->input('status')) {
            $hasSearch = true;
            $query->where('status', $status);
        }

        $customers = $hasSearch ? $query->latest('id')->paginate(20)->withQueryString() : null;
        if ($customers) {
            app(CustomerNetworkService::class)->resolveBatchConnectionStatuses($customers);
        }
        $areas = Area::orderBy('name')->get();
        $packages = Package::where('is_active', true)->orderBy('name')->get();

        return view('admin.customers.search', compact('customers', 'areas', 'packages', 'hasSearch'));
    }

    /**
     * Dedicated billing cycle modification interface.
     */
    public function billingCycleChange(Request $request): View
    {
        $this->authorizePermission('customers.edit');

        $query = Customer::with(['area', 'package'])->orderBy('full_name');

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%");
            });
        }

        if ($areaId = $request->input('area_id')) {
            $query->where('area_id', $areaId);
        }

        if ($cycleDay = $request->input('cycle_day')) {
            $query->where('billing_cycle_day', (int) $cycleDay);
        }

        $customers = $query->paginate(25)->withQueryString();
        $areas = Area::orderBy('name')->get();

        return view('admin.customers.billing-cycle-change', compact('customers', 'areas'));
    }

    /**
     * Safely update billing cycle day for chosen customers without breaking existing invoices.
     */
    public function updateBillingCycleChange(Request $request): RedirectResponse
    {
        $this->authorizePermission('customers.edit');

        $validated = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1'],
            'customer_ids.*' => ['exists:customers,id'],
            'billing_cycle_day' => ['required', 'integer', 'between:1,28'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $newDay = (int) $validated['billing_cycle_day'];
        $customerIds = $validated['customer_ids'];

        $updated = Customer::whereIn('id', $customerIds)->update([
            'billing_cycle_day' => $newDay,
        ]);

        AuditLog::record(
            'customer_billing_cycle_changed',
            "Updated billing cycle day to {$newDay} for {$updated} subscriber(s).",
            null,
            [
                'new_cycle_day' => $newDay,
                'affected_count' => $updated,
                'customer_ids' => $customerIds,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->route('admin.customers.billing-cycle-change')
            ->with('success', "Successfully changed billing cycle day to {$newDay} for {$updated} subscriber(s).");
    }

    /**
     * Dedicated bulk expiration date extension interface.
     */
    public function bulkDateExtend(Request $request): View
    {
        $this->authorizePermission('customers.edit');

        $today = Carbon::now('Asia/Dhaka')->startOfDay();
        $query = Customer::with(['area', 'package'])->orderBy('expiry_date');

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%");
            });
        }

        if ($areaId = $request->input('area_id')) {
            $query->where('area_id', $areaId);
        }

        if ($packageId = $request->input('package_id')) {
            $query->where('package_id', $packageId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($expiryFilter = $request->input('expiry_state')) {
            if ($expiryFilter === 'expired') {
                $query->where(function ($q) use ($today) {
                    $q->where('status', 'expired')->orWhere('expiry_date', '<', $today);
                });
            } elseif ($expiryFilter === 'expiring_7_days') {
                $query->whereBetween('expiry_date', [$today, $today->copy()->addDays(7)]);
            }
        }

        $customers = $query->paginate(25)->withQueryString();
        $areas = Area::orderBy('name')->get();
        $packages = Package::where('is_active', true)->orderBy('name')->get();

        return view('admin.customers.bulk-date-extend', compact('customers', 'areas', 'packages'));
    }

    /**
     * Process bulk expiration date extension with transaction, validation, and audit trail.
     */
    public function processBulkDateExtend(Request $request): RedirectResponse
    {
        $this->authorizePermission('customers.edit');

        $validated = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1'],
            'customer_ids.*' => ['exists:customers,id'],
            'extend_type' => ['required', 'string', 'in:add_days,fixed_date'],
            'days' => ['required_if:extend_type,add_days', 'nullable', 'integer', 'min:1', 'max:365'],
            'fixed_date' => ['required_if:extend_type,fixed_date', 'nullable', 'date', 'after_or_equal:today'],
            'reactivate' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $today = Carbon::now('Asia/Dhaka')->startOfDay();
        $extendType = $validated['extend_type'];
        $days = (int) ($validated['days'] ?? 0);
        $fixedDate = ! empty($validated['fixed_date']) ? Carbon::parse($validated['fixed_date'], 'Asia/Dhaka') : null;
        $reactivate = $request->boolean('reactivate', true);
        $reason = $validated['reason'];

        $count = 0;
        $auditDetails = [];

        DB::transaction(function () use ($validated, $extendType, $days, $fixedDate, $reactivate, $today, &$count, &$auditDetails) {
            $customers = Customer::whereIn('id', $validated['customer_ids'])->get();

            foreach ($customers as $customer) {
                $oldExpiry = $customer->expiry_date ? $customer->expiry_date->toDateString() : null;
                $oldStatus = $customer->status;

                if ($extendType === 'add_days') {
                    $baseDate = ($customer->expiry_date && $customer->expiry_date->greaterThan($today))
                        ? $customer->expiry_date->copy()
                        : $today->copy();
                    $newExpiry = $baseDate->addDays($days);
                } else {
                    $newExpiry = $fixedDate->copy();
                }

                $customer->expiry_date = $newExpiry;

                if ($reactivate && in_array($customer->status, ['expired', 'suspended'])) {
                    $customer->status = 'active';
                }

                $customer->save();
                $count++;

                $auditDetails[] = [
                    'id' => $customer->id,
                    'code' => $customer->customer_code,
                    'old_expiry' => $oldExpiry,
                    'new_expiry' => $newExpiry->toDateString(),
                    'old_status' => $oldStatus,
                    'new_status' => $customer->status,
                ];
            }
        });

        AuditLog::record(
            'customers_bulk_date_extended',
            "Extended validity for {$count} subscriber(s). Reason: {$reason}",
            null,
            [
                'extend_type' => $extendType,
                'days' => $days,
                'fixed_date' => $fixedDate?->toDateString(),
                'reactivate' => $reactivate,
                'reason' => $reason,
                'affected_count' => $count,
                'customers' => $auditDetails,
            ]
        );

        return redirect()->route('admin.customers.bulk-date-extend')
            ->with('success', "Successfully extended validity date for {$count} subscriber(s).");
    }
}
