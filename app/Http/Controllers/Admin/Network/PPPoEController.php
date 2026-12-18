<?php

namespace App\Http\Controllers\Admin\Network;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Services\MikroTik\PPPoEService;
use App\Services\Network\SubscriberFiberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PPPoEController extends Controller
{
    public function __construct(protected PPPoEService $pppoeService) {}

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('network.view') || $user->hasPermission('network.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Network view permission required.');
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('network.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Network management permission required.');
    }

    /**
     * Display a listing of PPPoE secrets/users.
     */
    public function index(Request $request): View
    {
        $this->authorizeView();
        $routers = Router::active()->get();
        $selectedRouterId = $request->get('router_id', $routers->first()?->id);
        $selectedRouter = $selectedRouterId ? Router::find($selectedRouterId) : null;
        $search = $request->get('search');
        $statusFilter = $request->get('status');

        $secrets = [];
        $apiError = null;
        $activeCount = 0;
        $disabledCount = 0;
        $onlineCount = 0;

        if ($selectedRouter) {
            $res = $this->pppoeService->getSecrets($selectedRouter, $search);
            if ($res['success']) {
                $rawList = $res['data'];
                foreach ($rawList as $item) {
                    if ($item['is_online']) {
                        $onlineCount++;
                    }
                    if ($item['disabled']) {
                        $disabledCount++;
                    } else {
                        $activeCount++;
                    }

                    if ($statusFilter === 'online' && ! $item['is_online']) {
                        continue;
                    }
                    if ($statusFilter === 'offline' && $item['is_online']) {
                        continue;
                    }
                    if ($statusFilter === 'disabled' && ! $item['disabled']) {
                        continue;
                    }
                    if ($statusFilter === 'active' && $item['disabled']) {
                        continue;
                    }

                    $secrets[] = $item;
                }
            } else {
                $apiError = $res['error'] ?? 'Unable to connect to router';
            }
        }

        return view('admin.network.pppoe.index', compact(
            'routers',
            'selectedRouter',
            'secrets',
            'apiError',
            'search',
            'statusFilter',
            'activeCount',
            'disabledCount',
            'onlineCount'
        ));
    }

    /**
     * Show the form for creating a new PPPoE user on router.
     */
    public function create(Request $request): View
    {
        $this->authorizeManage();

        $routers = Router::active()->get();
        $selectedRouterId = $request->get('router_id', $routers->first()?->id);
        $selectedRouter = $selectedRouterId ? Router::find($selectedRouterId) : null;
        $customers = Customer::orderBy('full_name')->get();
        $packages = Package::active()->get();

        $profiles = ['default', 'default-encryption'];
        if ($selectedRouter) {
            $fetched = $this->pppoeService->getProfiles($selectedRouter);
            if (! empty($fetched)) {
                $profiles = $fetched;
            }
        }

        return view('admin.network.pppoe.create', compact('routers', 'selectedRouter', 'customers', 'packages', 'profiles'));
    }

    /**
     * Store a newly created PPPoE user on router.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'router_id' => 'required|exists:routers,id',
            'username' => 'required|string|max:100',
            'password' => 'required|string|min:4|max:100',
            'profile' => 'nullable|string|max:100',
            'service' => 'nullable|string|in:any,pppoe,pptp,l2tp,ovpn',
            'remote_address' => 'nullable|ip',
            'comment' => 'nullable|string|max:255',
            'disabled' => 'nullable|boolean',
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        $router = Router::findOrFail($validated['router_id']);
        $res = $this->pppoeService->createSecret($router, $validated);

        if (! $res['success']) {
            return back()->withInput()->with('error', 'RouterOS Error: '.$res['error']);
        }

        // Link with customer if requested
        if (! empty($validated['customer_id'])) {
            $customer = Customer::find($validated['customer_id']);
            if ($customer) {
                $customer->update([
                    'pppoe_username' => $validated['username'],
                    'pppoe_password' => $validated['password'],
                    'router_id' => $router->id,
                ]);
            }
        }

        return redirect()->route('admin.network.pppoe.index', ['router_id' => $router->id])
            ->with('success', "PPPoE user '{$validated['username']}' provisioned successfully on {$router->name}.");
    }

    /**
     * Show form for editing PPPoE secret.
     */
    public function edit(Router $router, string $username): View
    {
        $this->authorizeManage();
        $username = urldecode($username);

        $profiles = ['default', 'default-encryption'];
        $fetched = $this->pppoeService->getProfiles($router);
        if (! empty($fetched)) {
            $profiles = $fetched;
        }

        $customer = Customer::where('pppoe_username', $username)->first();

        return view('admin.network.pppoe.edit', compact('router', 'username', 'profiles', 'customer'));
    }

    /**
     * Update existing PPPoE secret on router.
     */
    public function update(Request $request, Router $router, string $username): RedirectResponse
    {
        $this->authorizeManage();
        $username = urldecode($username);

        $validated = $request->validate([
            'password' => 'nullable|string|min:4|max:100',
            'profile' => 'nullable|string|max:100',
            'comment' => 'nullable|string|max:255',
            'disabled' => 'nullable|boolean',
        ]);

        $res = $this->pppoeService->updateSecret($router, $username, $validated);

        if (! $res['success']) {
            return back()->withInput()->with('error', 'RouterOS Error: '.$res['error']);
        }

        if (! empty($validated['password'])) {
            $customer = Customer::where('pppoe_username', $username)->first();
            if ($customer) {
                $customer->update(['pppoe_password' => $validated['password']]);
            }
        }

        return redirect()->route('admin.network.pppoe.index', ['router_id' => $router->id])
            ->with('success', "PPPoE secret for '{$username}' updated successfully.");
    }

    /**
     * Toggle enabled/disabled status of PPPoE user.
     */
    public function toggle(Request $request, Router $router, string $username): RedirectResponse
    {
        $this->authorizeManage();
        $username = urldecode($username);

        $enable = $request->boolean('enable', true);
        $res = $this->pppoeService->toggleSecret($router, $username, $enable);

        if (! $res['success']) {
            return back()->with('error', 'RouterOS Error: '.$res['error']);
        }

        $action = $enable ? 'enabled' : 'disabled';

        return back()->with('success', "User '{$username}' has been {$action}.");
    }

    /**
     * Terminate active PPPoE session.
     */
    public function disconnect(Router $router, string $username): RedirectResponse
    {
        $this->authorizeManage();
        $username = urldecode($username);

        $res = $this->pppoeService->disconnectSession($router, $username);

        if (! $res['success']) {
            return back()->with('error', 'Failed to disconnect session: '.$res['error']);
        }

        return back()->with('success', "Active session for '{$username}' terminated.");
    }

    /**
     * Dedicated PPPoE Subscriber Monitoring & Details page.
     */
    public function show(Request $request, Router $router, string $username): View
    {
        $this->authorizeView();
        $username = urldecode($username);

        $data = $this->pppoeService->getSecretDetails($router, $username);

        // Resolve authoritative Customer Eloquent model with router and tenant scoping
        $customerModel = null;
        if (isset($data['customer'])) {
            if ($data['customer'] instanceof Customer) {
                $customerModel = $data['customer'];
            } elseif (is_array($data['customer']) && ! empty($data['customer']['id'])) {
                $customerModel = $router->customers()->find($data['customer']['id'])
                    ?: Customer::find($data['customer']['id']);
            }
        }

        if (! $customerModel) {
            $customerModel = $router->customers()->where('pppoe_username', $username)->first();
            if (! $customerModel) {
                $customerQuery = Customer::where('pppoe_username', $username);
                if ($router->tenant_id) {
                    $customerQuery->where('tenant_id', $router->tenant_id);
                }
                $customerModel = $customerQuery->first();
            }
        }

        // Enforce strict tenant isolation: never associate across different tenants
        if ($customerModel && $router->tenant_id && $customerModel->tenant_id !== $router->tenant_id) {
            $customerModel = null;
        }

        // Normalize view data for the Customer Account Relationship card
        if ($customerModel) {
            $data['customer'] = [
                'id' => $customerModel->id,
                'customer_code' => $customerModel->customer_code,
                'full_name' => $customerModel->full_name,
                'phone' => $customerModel->phone,
                'email' => $customerModel->email,
                'status' => $customerModel->status,
                'package' => $customerModel->package?->name,
                'monthly_bill' => $customerModel->effective_monthly_bill,
            ];
        } else {
            $data['customer'] = null;
        }

        /** @var SubscriberFiberService $fiberService */
        $fiberService = app(SubscriberFiberService::class);
        $fiberInfo = $fiberService->getFiberDetails($customerModel, $router, $username, $data['session'] ?? null);

        // Fetch active customers for the Link Customer modal
        $customers = Customer::orderBy('full_name')
            ->select('id', 'customer_code', 'full_name', 'phone', 'email', 'package_id', 'pppoe_username')
            ->with('package:id,name,speed_mbps')
            ->get();

        return view('admin.network.pppoe.show', compact('router', 'username', 'data', 'customers', 'fiberInfo'));
    }

    /**
     * Real-time live bandwidth & session polling API endpoint.
     */
    public function traffic(Request $request, Router $router, string $username): JsonResponse
    {
        $this->authorizeView();
        $username = urldecode($username);

        $traffic = $this->pppoeService->getUserLiveTraffic($router, $username);

        // Strip any sensitive credentials
        unset($traffic['password'], $traffic['api_password']);

        return response()->json($traffic);
    }

    /**
     * Link an existing MikroTik PPPoE secret to a local customer model.
     * Does NOT recreate or alter the PPPoE secret on RouterOS.
     */
    public function linkCustomer(Request $request, Router $router, string $username): RedirectResponse
    {
        $this->authorizeManage();
        $username = urldecode($username);

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);

        // Clear any other customer bound to this username
        Customer::where('pppoe_username', $username)
            ->where('id', '!=', $customer->id)
            ->update(['pppoe_username' => null]);

        $customer->update([
            'router_id' => $router->id,
            'pppoe_username' => $username,
        ]);

        AuditLog::log(
            'link_customer_pppoe',
            'Customer',
            $customer->id,
            null,
            ['username' => $username, 'router_id' => $router->id, 'customer_id' => $customer->id],
            "Linked subscriber {$customer->full_name} ({$customer->customer_code}) to MikroTik PPPoE secret '{$username}' on router {$router->name}",
            auth()->id()
        );

        return redirect()->route('admin.network.pppoe.show', ['router' => $router->id, 'username' => rawurlencode($username)])
            ->with('success', "Subscriber {$customer->full_name} ({$customer->customer_code}) successfully linked to PPPoE secret '{$username}'.");
    }

    /**
     * Unlink a local customer from this PPPoE secret.
     */
    public function unlinkCustomer(Request $request, Router $router, string $username): RedirectResponse
    {
        $this->authorizeManage();
        $username = urldecode($username);

        $customer = $router->customers()->where('pppoe_username', $username)->first();
        if (! $customer) {
            $customerQuery = Customer::where('pppoe_username', $username);
            if ($router->tenant_id) {
                $customerQuery->where('tenant_id', $router->tenant_id);
            }
            $customer = $customerQuery->first();
        }

        if ($customer && $router->tenant_id && $customer->tenant_id !== $router->tenant_id) {
            $customer = null;
        }

        if ($customer) {
            $customer->update([
                'pppoe_username' => null,
            ]);

            AuditLog::log(
                'unlink_customer_pppoe',
                'Customer',
                $customer->id,
                null,
                ['username' => $username, 'router_id' => $router->id, 'customer_id' => $customer->id],
                "Unlinked subscriber {$customer->full_name} ({$customer->customer_code}) from PPPoE secret '{$username}' on router {$router->name}",
                auth()->id()
            );
        }

        return redirect()->route('admin.network.pppoe.show', ['router' => $router->id, 'username' => rawurlencode($username)])
            ->with('success', "Customer unlinked from PPPoE secret '{$username}'.");
    }
}
