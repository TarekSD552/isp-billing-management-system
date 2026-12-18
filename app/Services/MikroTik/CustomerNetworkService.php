<?php

namespace App\Services\MikroTik;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CustomerNetworkService
{
    /**
     * In-memory request cache for router sessions to prevent duplicate API requests within a single HTTP request lifecycle.
     *
     * @var array<int, array{success: bool, reachable: bool, error: ?string, sessions: array<string, array>}>
     */
    protected array $requestRouterSessionsCache = [];

    /**
     * In-memory request cache for router PPPoE secrets set to prevent duplicate API requests within a single HTTP request lifecycle.
     *
     * @var array<int, array{loaded: bool, secrets: array<string, array{name: string, disabled: bool, profile: string}>}>
     */
    protected array $requestRouterSecretsCache = [];

    /**
     * Session cache TTL in seconds. Short duration protects MikroTik CPU while preserving near real-time fidelity.
     */
    public const SESSION_CACHE_TTL = 15;

    /**
     * Secrets cache TTL in seconds.
     */
    public const SECRETS_CACHE_TTL = 30;

    public function __construct(
        protected PPPoEService $pppoeService,
        protected RouterConnectionService $connectionService
    ) {}

    /**
     * Resolve real network connectivity status for a subscriber.
     * Zero Fake Data Rule: Never guesses or invents an IP/uptime.
     */
    public function getCustomerNetworkStatus(Customer $customer): array
    {
        // 1. If subscriber is administratively suspended in local system
        if ($customer->status === 'suspended') {
            return [
                'status' => 'suspended',
                'label' => 'Suspended',
                'badge' => 'badge-danger',
                'details' => 'Subscriber line is administratively disconnected.',
                'ip' => null,
                'uptime' => null,
            ];
        }

        // 2. Identify target router
        $router = $customer->router ?: Router::where('area_id', $customer->area_id)->first() ?: Router::active()->first();

        if (! $router) {
            return [
                'status' => 'not_configured',
                'label' => 'Not Configured',
                'badge' => 'badge-secondary',
                'details' => 'No core router is mapped to this subscriber or zone.',
                'ip' => null,
                'uptime' => null,
            ];
        }

        if (! $router->isOnline()) {
            return [
                'status' => 'not_connected',
                'label' => 'Not Connected',
                'badge' => 'badge-warning',
                'details' => "Target router '{$router->name}' is offline or unreachable.",
                'ip' => null,
                'uptime' => null,
            ];
        }

        // 3. Query router active sessions
        $activeSessions = $this->pppoeService->getActiveSessions($router)['data'] ?? [];
        foreach ($activeSessions as $session) {
            if (($session['name'] ?? '') === $customer->pppoe_username) {
                return [
                    'status' => 'online',
                    'label' => 'Online',
                    'badge' => 'badge-success',
                    'details' => 'Live session established on '.$router->name,
                    'ip' => $session['address'] ?? null,
                    'mac' => $session['caller-id'] ?? null,
                    'uptime' => $session['uptime'] ?? null,
                    'router_name' => $router->name,
                ];
            }
        }

        // 4. If secret exists on router but session is inactive
        return [
            'status' => 'offline',
            'label' => 'Offline',
            'badge' => 'badge-secondary',
            'details' => 'PPPoE credentials registered on router, but subscriber is not connected.',
            'ip' => null,
            'uptime' => null,
            'router_name' => $router->name,
        ];
    }

    /**
     * Disable subscriber on router and terminate active session (Safe Billing Cutoff).
     */
    public function suspendSubscriber(Customer $customer, ?int $userId = null, bool $force = false): array
    {
        if ($customer->status === 'suspended' && ! $force) {
            return [
                'success' => true,
                'already_suspended' => true,
                'message' => 'Subscriber is already suspended.',
            ];
        }

        $router = $customer->router ?: Router::where('area_id', $customer->area_id)->first() ?: Router::active()->first();
        if (! $router) {
            AuditLog::log(
                'suspend_network_access_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => 'No router mapped for subscriber'],
                "Suspension attempt failed for {$customer->full_name}: No router mapped",
                $userId
            );

            return ['success' => false, 'message' => 'No router mapped for subscriber.', 'error' => 'No router mapped for subscriber.'];
        }

        if (! $router->isOnline()) {
            AuditLog::log(
                'suspend_network_access_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => "Router '{$router->name}' is offline"],
                "Suspension attempt failed for {$customer->full_name}: Router offline",
                $userId
            );

            return ['success' => false, 'message' => 'Router is offline.', 'error' => "Router '{$router->name}' is offline."];
        }

        $result = $this->pppoeService->toggleSecret($router, $customer->pppoe_username, false);

        if ($result['success']) {
            $customer->update(['status' => 'suspended']);

            AuditLog::log(
                'suspend_network_access',
                'Customer',
                $customer->id,
                ['status' => 'active'],
                ['status' => 'suspended'],
                "Suspended network access for {$customer->full_name} on router {$router->name}",
                $userId
            );
        } else {
            AuditLog::log(
                'suspend_network_access_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => $result['error'] ?? 'API call failed'],
                "Suspension attempt failed for {$customer->full_name}: ".($result['error'] ?? 'API error'),
                $userId
            );
        }

        return $result;
    }

    /**
     * Restore subscriber on router.
     */
    public function restoreSubscriber(Customer $customer, ?int $userId = null): array
    {
        $router = $customer->router ?: Router::where('area_id', $customer->area_id)->first() ?: Router::active()->first();
        if (! $router) {
            AuditLog::log(
                'restore_network_access_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => 'No router mapped for subscriber'],
                "Restoration attempt deferred for {$customer->full_name}: No router mapped",
                $userId
            );

            return ['success' => false, 'message' => 'No router mapped for subscriber.'];
        }

        if (! $router->isOnline()) {
            AuditLog::log(
                'restore_network_access_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => "Router '{$router->name}' is offline"],
                "Restoration attempt deferred for {$customer->full_name}: Router offline",
                $userId
            );

            return ['success' => false, 'message' => 'Router is offline.'];
        }

        $result = $this->pppoeService->toggleSecret($router, $customer->pppoe_username, true);

        if ($result['success']) {
            $customer->update(['status' => 'active']);

            AuditLog::log(
                'restore_network_access',
                'Customer',
                $customer->id,
                ['status' => 'suspended'],
                ['status' => 'active'],
                "Restored network access for {$customer->full_name} on router {$router->name}",
                $userId
            );
        } else {
            AuditLog::log(
                'restore_network_access_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => $result['error'] ?? 'API call failed'],
                "Restoration attempt failed for {$customer->full_name}: ".($result['error'] ?? 'API error'),
                $userId
            );
        }

        return $result;
    }

    /**
     * Alias for getCustomerNetworkStatus.
     */
    public function getCustomerInternetStatus(Customer $customer): array
    {
        $status = $this->getCustomerNetworkStatus($customer);
        $status['is_online'] = ($status['status'] === 'online');

        return $status;
    }

    /**
     * Alias for suspendSubscriber.
     */
    public function suspendCustomerInternet(Customer $customer, ?string $reason = null, ?int $userId = null): array
    {
        return $this->suspendSubscriber($customer, $userId);
    }

    /**
     * Toggle subscriber internet connection ON / OFF via MikroTik without mutating CRM account lifecycle status.
     *
     * @return array{success: bool, message?: string, error?: string}
     */
    public function toggleCustomerConnection(Customer $customer, bool $enable, ?int $userId = null): array
    {
        $username = trim((string) ($customer->pppoe_username ?? ''));
        if ($username === '') {
            return [
                'success' => false,
                'message' => 'Customer does not have a PPPoE username configured.',
                'error' => 'Customer does not have a PPPoE username configured.',
            ];
        }

        $router = $customer->router ?: Router::where('area_id', $customer->area_id)->first() ?: Router::active()->first();
        if (! $router) {
            AuditLog::log(
                $enable ? 'enable_connection_failed' : 'disable_connection_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => 'No router mapped for subscriber'],
                "Connection toggle attempt failed for {$customer->full_name}: No router mapped",
                $userId
            );

            return [
                'success' => false,
                'message' => 'No router mapped for subscriber.',
                'error' => 'No router mapped for subscriber.',
            ];
        }

        if (! $router->isOnline()) {
            AuditLog::log(
                $enable ? 'enable_connection_failed' : 'disable_connection_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => "Router '{$router->name}' is offline"],
                "Connection toggle attempt failed for {$customer->full_name}: Router offline",
                $userId
            );

            return [
                'success' => false,
                'message' => "Router '{$router->name}' is offline.",
                'error' => "Router '{$router->name}' is offline.",
            ];
        }

        $result = $this->pppoeService->toggleSecret($router, $username, $enable);

        if ($result['success']) {
            // Update connection state ONLY - never alter account lifecycle status (e.g. active, expired, pending)
            $customer->update(['is_connection_enabled' => $enable]);

            AuditLog::log(
                $enable ? 'customer_connection_enabled' : 'customer_connection_disabled',
                'Customer',
                $customer->id,
                ['is_connection_enabled' => ! $enable],
                ['is_connection_enabled' => $enable],
                ($enable ? 'Turned ON' : 'Turned OFF')." internet connection for {$customer->full_name} ({$username}) on router {$router->name}",
                $userId
            );
        } else {
            AuditLog::log(
                $enable ? 'enable_connection_failed' : 'disable_connection_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => $result['error'] ?? 'MikroTik API call failed'],
                "Connection toggle failed for {$customer->full_name}: ".($result['error'] ?? 'API error'),
                $userId
            );
        }

        return $result;
    }

    /**
     * Synchronize subscriber's PPPoE profile on the MikroTik router when their package changes.
     */
    public function syncSubscriberPackage(Customer $customer, Package $newPackage, ?int $userId = null): array
    {
        $router = $customer->router ?: Router::where('area_id', $customer->area_id)->first() ?: Router::active()->first();

        if (! $router) {
            AuditLog::log(
                'sync_package_router_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => 'No router mapped for subscriber', 'package' => $newPackage->name],
                "Package sync deferred for {$customer->full_name}: No router mapped",
                $userId
            );

            return [
                'success' => false,
                'status' => 'not_configured',
                'message' => 'No router mapped for subscriber.',
            ];
        }

        if (! $router->isOnline()) {
            AuditLog::log(
                'sync_package_router_failed',
                'Customer',
                $customer->id,
                null,
                ['reason' => "Router '{$router->name}' is offline", 'package' => $newPackage->name],
                "Package sync deferred for {$customer->full_name}: Router '{$router->name}' offline",
                $userId
            );

            return [
                'success' => false,
                'status' => 'not_connected',
                'message' => "Router '{$router->name}' is offline.",
            ];
        }

        if (empty($customer->pppoe_username)) {
            return [
                'success' => false,
                'status' => 'missing_credentials',
                'message' => 'Subscriber has no PPPoE username on record.',
            ];
        }

        if (empty($newPackage->mikrotik_profile)) {
            return [
                'success' => false,
                'status' => 'no_profile',
                'message' => "Package '{$newPackage->name}' does not specify a MikroTik profile name.",
            ];
        }

        $result = $this->pppoeService->updateSecret($router, $customer->pppoe_username, [
            'profile' => $newPackage->mikrotik_profile,
        ]);

        if ($result['success']) {
            // Drop active session so subscriber reconnects with new speed queue
            $this->pppoeService->disconnectSession($router, $customer->pppoe_username);

            AuditLog::log(
                'sync_package_router',
                'Customer',
                $customer->id,
                null,
                ['package' => $newPackage->name, 'profile' => $newPackage->mikrotik_profile, 'router' => $router->name],
                "Synchronized PPPoE profile '{$newPackage->mikrotik_profile}' on router {$router->name} for {$customer->full_name}",
                $userId
            );

            return [
                'success' => true,
                'status' => 'synced',
                'message' => "Profile '{$newPackage->mikrotik_profile}' synchronized on router {$router->name}.",
            ];
        }

        AuditLog::log(
            'sync_package_router_failed',
            'Customer',
            $customer->id,
            null,
            ['reason' => $result['error'] ?? 'API call failed', 'package' => $newPackage->name],
            "Package sync failed on router for {$customer->full_name}: ".($result['error'] ?? 'API error'),
            $userId
        );

        return [
            'success' => false,
            'status' => 'api_error',
            'message' => $result['error'] ?? 'Failed to update PPPoE profile on router.',
        ];
    }

    /**
     * Resolve target router model for a customer using explicit binding, area, or single active fallback.
     */
    public function resolveRouterForCustomer(Customer $customer, $availableRouters = null): ?Router
    {
        if ($customer->router_id && $customer->relationLoaded('router') && $customer->router) {
            return $customer->router;
        }

        if ($customer->router_id) {
            if ($availableRouters) {
                $r = $availableRouters->firstWhere('id', $customer->router_id);
                if ($r) {
                    return $r;
                }
            }

            return Router::find($customer->router_id);
        }

        if ($customer->area_id) {
            if ($availableRouters) {
                $r = $availableRouters->firstWhere('area_id', $customer->area_id);
                if ($r) {
                    return $r;
                }
            }
            $r = Router::where('area_id', $customer->area_id)->where('is_active', true)->first();
            if ($r) {
                return $r;
            }
        }

        // Single active router fallback
        if ($availableRouters && $availableRouters->count() === 1) {
            return $availableRouters->first();
        }

        $activeRouters = $availableRouters ?: Router::where('is_active', true)->get();
        if ($activeRouters->count() === 1) {
            return $activeRouters->first();
        }

        return null;
    }

    /**
     * Fetch active sessions for a router, utilizing request-level in-memory cache and short Cache TTL.
     *
     * @return array{success: bool, reachable: bool, error: ?string, sessions: array<string, array>}
     */
    public function getRouterActiveSessionsMap(Router $router, bool $forceFresh = false): array
    {
        if (! $forceFresh && isset($this->requestRouterSessionsCache[$router->id])) {
            return $this->requestRouterSessionsCache[$router->id];
        }

        $cacheKey = "mikrotik_sessions_map_router_{$router->id}";

        if ($forceFresh) {
            Cache::forget($cacheKey);
        }

        $result = Cache::remember($cacheKey, self::SESSION_CACHE_TTL, function () use ($router) {
            if (! $router->is_active || $router->status === 'offline') {
                return [
                    'success' => false,
                    'reachable' => false,
                    'error' => "Router '{$router->name}' is inactive or offline.",
                    'sessions' => [],
                ];
            }

            try {
                $res = $this->pppoeService->getActiveSessions($router);

                if (! empty($res['success']) && isset($res['data']) && is_array($res['data'])) {
                    $sessionsMap = [];
                    foreach ($res['data'] as $session) {
                        $rawName = $session['name'] ?? null;
                        if (! empty($rawName)) {
                            $entry = [
                                'name' => (string) $rawName,
                                'service' => (string) ($session['service'] ?? 'pppoe'),
                                'caller_id' => ! empty($session['caller-id']) ? (string) $session['caller-id'] : null,
                                'address' => ! empty($session['address']) ? (string) $session['address'] : null,
                                'uptime' => ! empty($session['uptime']) ? (string) $session['uptime'] : null,
                                'router_id' => $router->id,
                                'router_name' => $router->name,
                            ];
                            $sessionsMap[$rawName] = $entry;
                            $sessionsMap[strtolower(trim($rawName))] = $entry;
                        }
                    }

                    return [
                        'success' => true,
                        'reachable' => true,
                        'error' => null,
                        'sessions' => $sessionsMap,
                    ];
                }

                return [
                    'success' => false,
                    'reachable' => false,
                    'error' => $res['error'] ?? "Failed to retrieve sessions from router '{$router->name}'.",
                    'sessions' => [],
                ];
            } catch (\Throwable $e) {
                Log::warning("CustomerNetworkService: Error fetching active sessions from router {$router->id} ({$router->name}): {$e->getMessage()}");

                return [
                    'success' => false,
                    'reachable' => false,
                    'error' => $e->getMessage(),
                    'sessions' => [],
                ];
            }
        });

        $this->requestRouterSessionsCache[$router->id] = $result;

        return $result;
    }

    /**
     * Retrieve associative map of secrets on the router indexed by lower-cased username.
     *
     * @return array{loaded: bool, secrets: array<string, array{name: string, disabled: bool, profile: string}>}
     */
    public function getRouterSecretsMap(Router $router, bool $forceFresh = false): array
    {
        if (! $forceFresh && isset($this->requestRouterSecretsCache[$router->id])) {
            return $this->requestRouterSecretsCache[$router->id];
        }

        $cacheKey = "mikrotik_secrets_map_router_{$router->id}";

        if ($forceFresh) {
            Cache::forget($cacheKey);
        }

        $result = Cache::remember($cacheKey, self::SECRETS_CACHE_TTL, function () use ($router) {
            if (! $router->is_active || $router->status === 'offline') {
                return ['loaded' => false, 'secrets' => []];
            }

            try {
                $res = $this->pppoeService->getSecrets($router);
                if (! empty($res['success']) && isset($res['data']) && is_array($res['data'])) {
                    $secretsMap = [];
                    foreach ($res['data'] as $sec) {
                        $u = $sec['username'] ?? ($sec['name'] ?? null);
                        if (! empty($u)) {
                            $entry = [
                                'name' => (string) $u,
                                'disabled' => is_string($sec['disabled'] ?? null)
                                    ? in_array(strtolower((string) $sec['disabled']), ['true', 'yes', '1'], true)
                                    : ! empty($sec['disabled']),
                                'profile' => (string) ($sec['profile'] ?? 'default'),
                            ];
                            $secretsMap[$u] = $entry;
                            $secretsMap[strtolower(trim($u))] = $entry;
                        }
                    }

                    return ['loaded' => true, 'secrets' => $secretsMap];
                }
            } catch (\Throwable $e) {
                Log::warning("CustomerNetworkService: Could not retrieve secrets from router {$router->id}: {$e->getMessage()}");
            }

            return ['loaded' => false, 'secrets' => []];
        });

        $this->requestRouterSecretsCache[$router->id] = $result;

        return $result;
    }

    /**
     * Resolve the live session status for a single customer.
     *
     * @return array{state: string, label: string, tooltip: string, ip: ?string, uptime: ?string, mac: ?string, router_name: ?string, pppoe_username: ?string}
     */
    public function getSubscriberSessionStatus(Customer $customer): array
    {
        $username = trim((string) ($customer->pppoe_username ?? ''));
        if ($username === '' || ($customer->connection_type && $customer->connection_type !== 'pppoe')) {
            return [
                'state' => 'not_configured',
                'label' => 'PPPoE Not Configured',
                'tooltip' => 'Live network status is currently unavailable (no PPPoE configured).',
                'ip' => null,
                'uptime' => null,
                'mac' => null,
                'router_name' => null,
                'pppoe_username' => null,
            ];
        }

        $router = $this->resolveRouterForCustomer($customer);
        if (! $router) {
            return [
                'state' => 'unknown',
                'label' => 'Unknown',
                'tooltip' => 'Live network status is currently unavailable.',
                'ip' => null,
                'uptime' => null,
                'mac' => null,
                'router_name' => null,
                'pppoe_username' => $username,
            ];
        }

        $routerData = $this->getRouterActiveSessionsMap($router);
        $secretsData = $this->getRouterSecretsMap($router);
        $matchedSecret = $secretsData['secrets'][$username] ?? ($secretsData['secrets'][strtolower($username)] ?? null);

        if ($secretsData['loaded'] && $matchedSecret !== null && isset($matchedSecret['disabled'])) {
            $liveEnabled = ! (bool) $matchedSecret['disabled'];
            if ($customer->is_connection_enabled !== $liveEnabled) {
                $customer->is_connection_enabled = $liveEnabled;
                if ($customer->exists) {
                    $customer->newQuery()->whereKey($customer->getKey())->update([
                        'is_connection_enabled' => $liveEnabled,
                    ]);
                    $customer->syncOriginalAttribute('is_connection_enabled');
                }
            }
        }

        return $this->resolveCustomerStatusFromRouterData($customer, $router, $routerData, $matchedSecret, $secretsData['loaded']);
    }

    /**
     * Resolve status given pre-fetched router active session data and secret verification.
     */
    protected function resolveCustomerStatusFromRouterData(
        Customer $customer,
        Router $router,
        array $routerData,
        ?array $matchedSecret = null,
        bool $secretsLoaded = false
    ): array {
        $username = trim((string) ($customer->pppoe_username ?? ''));
        $lowerUsername = strtolower($username);

        if (! ($routerData['reachable'] ?? false)) {
            return [
                'state' => 'unknown',
                'label' => 'Unknown',
                'tooltip' => 'Live network status is currently unavailable.',
                'ip' => null,
                'uptime' => null,
                'mac' => null,
                'router_name' => $router->name,
                'pppoe_username' => $username,
            ];
        }

        // If the secrets list was successfully fetched and this username does not exist on the router
        if ($secretsLoaded && $matchedSecret === null) {
            return [
                'state' => 'not_configured',
                'label' => 'PPPoE Not Configured',
                'tooltip' => "PPPoE secret '{$username}' was not found on router '{$router->name}'.",
                'ip' => null,
                'uptime' => null,
                'mac' => null,
                'router_name' => $router->name,
                'pppoe_username' => $username,
            ];
        }

        $sessions = $routerData['sessions'] ?? [];
        $session = $sessions[$username] ?? ($sessions[$lowerUsername] ?? null);

        if ($session) {
            $details = [];
            if (! empty($router->name)) {
                $details[] = "Router: {$router->name}";
            }
            if (! empty($session['address'])) {
                $details[] = "IP: {$session['address']}";
            }
            if (! empty($session['uptime'])) {
                $details[] = "Uptime: {$session['uptime']}";
            }

            $tooltip = 'Customer currently has an active MikroTik session.';
            if (! empty($details)) {
                $tooltip .= ' ('.implode(' | ', $details).')';
            }

            return [
                'state' => 'online',
                'label' => 'Online',
                'tooltip' => $tooltip,
                'ip' => $session['address'] ?? null,
                'uptime' => $session['uptime'] ?? null,
                'mac' => $session['caller_id'] ?? null,
                'router_name' => $router->name,
                'pppoe_username' => $username,
            ];
        }

        return [
            'state' => 'offline',
            'label' => 'Offline',
            'tooltip' => 'No active MikroTik session detected.',
            'ip' => null,
            'uptime' => null,
            'mac' => null,
            'router_name' => $router->name,
            'pppoe_username' => $username,
        ];
    }

    /**
     * Batch resolve connection statuses for a collection of customers, preventing N+1 API calls.
     *
     * @param  iterable<Customer>  $customers
     * @return array<int, array>
     */
    public function resolveBatchConnectionStatuses(iterable $customers): array
    {
        $customerList = [];
        foreach ($customers as $c) {
            $customerList[] = $c;
        }

        if (empty($customerList)) {
            return [];
        }

        // Query active sessions and secrets map for all active routers ONCE per batch
        $availableRouters = Router::where('is_active', true)->get();
        $routerDataMap = [];
        $routerSecretsMap = [];
        foreach ($availableRouters as $r) {
            $routerDataMap[$r->id] = $this->getRouterActiveSessionsMap($r);
            $routerSecretsMap[$r->id] = $this->getRouterSecretsMap($r);
        }

        $results = [];
        foreach ($customerList as $customer) {
            $username = trim((string) ($customer->pppoe_username ?? ''));
            if ($username === '' || ($customer->connection_type && $customer->connection_type !== 'pppoe')) {
                $status = [
                    'state' => 'not_configured',
                    'label' => 'PPPoE Not Configured',
                    'tooltip' => $username === '' ? 'PPPoE username is not configured.' : 'Non-PPPoE connection type.',
                    'ip' => null,
                    'uptime' => null,
                    'mac' => null,
                    'router_name' => null,
                    'pppoe_username' => null,
                ];
                $customer->pppoe_configured = false;
                $customer->pppoe_secret = null;
            } else {
                $router = $this->resolveRouterForCustomer($customer, $availableRouters);
                if (! $router) {
                    $status = [
                        'state' => 'not_configured',
                        'label' => 'PPPoE Not Configured',
                        'tooltip' => 'No router mapped for this subscriber.',
                        'ip' => null,
                        'uptime' => null,
                        'mac' => null,
                        'router_name' => null,
                        'pppoe_username' => $username,
                    ];
                    $customer->pppoe_configured = false;
                    $customer->pppoe_secret = null;
                } else {
                    $rData = $routerDataMap[$router->id] ?? [
                        'success' => false,
                        'reachable' => false,
                        'error' => 'Router data unavailable',
                        'sessions' => [],
                    ];
                    $sData = $routerSecretsMap[$router->id] ?? [
                        'loaded' => false,
                        'secrets' => [],
                    ];
                    $matchedSecret = $sData['secrets'][$username] ?? ($sData['secrets'][strtolower($username)] ?? null);
                    $status = $this->resolveCustomerStatusFromRouterData($customer, $router, $rData, $matchedSecret, $sData['loaded']);

                    // If secrets list was successfully loaded, strictly verify account exists
                    if ($sData['loaded']) {
                        $customer->pppoe_configured = ($matchedSecret !== null);
                        if ($matchedSecret !== null && isset($matchedSecret['disabled'])) {
                            $liveEnabled = ! (bool) $matchedSecret['disabled'];
                            if ($customer->is_connection_enabled !== $liveEnabled) {
                                $customer->is_connection_enabled = $liveEnabled;
                                if ($customer->exists) {
                                    $customer->newQuery()->whereKey($customer->getKey())->update([
                                        'is_connection_enabled' => $liveEnabled,
                                    ]);
                                    $customer->syncOriginalAttribute('is_connection_enabled');
                                }
                            }
                        }
                    } else {
                        // Fallback when secrets could not be loaded from router:
                        // Safely preserve existing database state without overwriting with assumptions.
                        $customer->pppoe_configured = ! empty($username);
                    }
                    $customer->pppoe_secret = $matchedSecret;
                }
            }

            $customer->internet_status = $status;
            if ($customer->id) {
                $results[$customer->id] = $status;
            }
        }

        return $results;
    }

    /**
     * Get reachable routers and aggregated online PPPoE usernames for filtering.
     *
     * @return array{reachable_router_ids: array<int>, online_usernames: array<string>}
     */
    public function getReachableRoutersAndOnlineUsernames(): array
    {
        $routers = Router::where('is_active', true)->get();
        $reachableRouterIds = [];
        $onlineUsernames = [];

        foreach ($routers as $router) {
            $data = $this->getRouterActiveSessionsMap($router);
            if (! empty($data['reachable'])) {
                $reachableRouterIds[] = $router->id;
                foreach ($data['sessions'] as $session) {
                    if (! empty($session['name'])) {
                        $onlineUsernames[] = $session['name'];
                    }
                }
            }
        }

        return [
            'reachable_router_ids' => array_values(array_unique($reachableRouterIds)),
            'online_usernames' => array_values(array_unique($onlineUsernames)),
        ];
    }
}
