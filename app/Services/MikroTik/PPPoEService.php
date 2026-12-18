<?php

namespace App\Services\MikroTik;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Router;
use Illuminate\Support\Facades\Cache;

class PPPoEService
{
    public function __construct(protected RouterConnectionService $connectionService) {}

    /**
     * Get all PPPoE secrets from router, merged with local subscriber data.
     */
    public function getSecrets(Router $router, ?string $search = null): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return [
                'success' => false,
                'error' => $router->last_error ?: 'Router is offline',
                'data' => [],
            ];
        }

        try {
            $response = $client->comm('/ppp/secret/print');
            $rawSecrets = $response['data'] ?? [];

            // Fetch active sessions to determine real-time online status
            $activeSessions = $this->getActiveSessions($router)['data'] ?? [];
            $activeUsernames = [];
            foreach ($activeSessions as $session) {
                $activeUsernames[$session['name']] = $session;
            }

            // Map and enrich with Customer database models
            $secrets = [];
            foreach ($rawSecrets as $item) {
                $username = $item['name'] ?? '';
                if ($search && ! str_contains(strtolower($username), strtolower($search))) {
                    continue;
                }

                $isActiveOnline = isset($activeUsernames[$username]);
                $sessionInfo = $activeUsernames[$username] ?? null;

                $customer = Customer::where('pppoe_username', $username)->first();

                $secrets[] = [
                    'id' => $item['.id'] ?? null,
                    'username' => $username,
                    'service' => $item['service'] ?? 'pppoe',
                    'profile' => $item['profile'] ?? 'default',
                    'disabled' => ($item['disabled'] ?? 'false') === 'true',
                    'comment' => $item['comment'] ?? '',
                    'remote_address' => $sessionInfo['address'] ?? ($item['remote-address'] ?? null),
                    'mac_address' => $sessionInfo['caller-id'] ?? null,
                    'is_online' => $isActiveOnline,
                    'uptime' => $sessionInfo['uptime'] ?? null,
                    'customer' => $customer ? [
                        'id' => $customer->id,
                        'customer_code' => $customer->customer_code,
                        'full_name' => $customer->full_name,
                        'phone' => $customer->phone,
                        'status' => $customer->status,
                    ] : null,
                ];
            }

            return [
                'success' => true,
                'data' => $secrets,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => [],
            ];
        }
    }

    /**
     * Get active live PPPoE sessions from router.
     */
    public function getActiveSessions(Router $router): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return [
                'success' => false,
                'error' => $router->last_error ?: 'Router is offline',
                'data' => [],
            ];
        }

        try {
            $response = $client->comm('/ppp/active/print');
            $sessions = $response['data'] ?? [];

            return [
                'success' => true,
                'data' => $sessions,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => [],
            ];
        }
    }

    /**
     * Create PPPoE secret on router.
     */
    public function createSecret(Router $router, array $data): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return ['success' => false, 'error' => $router->last_error ?: 'Router is offline'];
        }

        try {
            $params = [
                '=name='.$data['username'],
                '=password='.$data['password'],
                '=profile='.($data['profile'] ?? 'default'),
                '=service='.($data['service'] ?? 'pppoe'),
                '=disabled='.(! empty($data['disabled']) ? 'yes' : 'no'),
            ];

            if (! empty($data['comment'])) {
                $params[] = '=comment='.$data['comment'];
            }
            if (! empty($data['remote_address'])) {
                $params[] = '=remote-address='.$data['remote_address'];
            }

            $res = $client->comm('/ppp/secret/add', $params);
            if (isset($res['!trap'])) {
                $err = $res['!trap'][0]['message'] ?? 'Failed to create secret.';

                return ['success' => false, 'error' => $err];
            }

            AuditLog::log(
                'create_pppoe_secret',
                'Router',
                $router->id,
                null,
                ['username' => $data['username'], 'profile' => $data['profile'] ?? 'default'],
                "Provisioned PPPoE secret for {$data['username']} on router {$router->name}"
            );

            return ['success' => true, 'message' => "Secret for {$data['username']} created."];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Update an existing PPPoE secret on router.
     */
    public function updateSecret(Router $router, string $username, array $data): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return ['success' => false, 'error' => $router->last_error ?: 'Router is offline'];
        }

        try {
            // Find secret ID - exact query
            $find = $client->comm('/ppp/secret/print', ['?name='.$username]);
            $id = $find['data'][0]['.id'] ?? null;

            // If not found with exact query, check case-insensitive match across existing secrets
            if (! $id) {
                $allSecrets = $client->comm('/ppp/secret/print');
                if (! empty($allSecrets['data'])) {
                    foreach ($allSecrets['data'] as $sec) {
                        if (isset($sec['name']) && strcasecmp(trim($sec['name']), trim($username)) === 0) {
                            $id = $sec['.id'] ?? null;
                            break;
                        }
                    }
                }
            }

            if (! $id) {
                $routerName = $router->name ?: 'Assigned Router';

                return [
                    'success' => false,
                    'error' => "PPPoE secret '{$username}' was not found on router '{$routerName}'. Please ensure the subscriber is configured or linked to the correct PPPoE secret on this router.",
                ];
            }

            $params = ['=.id='.$id];
            if (! empty($data['name'])) {
                $params[] = '=name='.$data['name'];
            }
            if (! empty($data['password'])) {
                $params[] = '=password='.$data['password'];
            }
            if (! empty($data['profile'])) {
                $params[] = '=profile='.$data['profile'];
            }
            if (isset($data['disabled'])) {
                $params[] = '=disabled='.($data['disabled'] ? 'yes' : 'no');
            }
            if (isset($data['comment'])) {
                $params[] = '=comment='.$data['comment'];
            }

            $res = $client->comm('/ppp/secret/set', $params);
            if (isset($res['!trap'])) {
                $err = $res['!trap'][0]['message'] ?? 'Failed to update secret.';

                return ['success' => false, 'error' => $err];
            }

            // If username was renamed, disconnect old session so client reconnects with new credentials
            if (! empty($data['name']) && $data['name'] !== $username) {
                $this->disconnectSession($router, $username);
            }

            // If user was disabled, disconnect active session so change takes effect immediately
            if (! empty($data['disabled'])) {
                $this->disconnectSession($router, ! empty($data['name']) ? $data['name'] : $username);
            }

            AuditLog::log(
                'update_pppoe_secret',
                'Router',
                $router->id,
                null,
                ['username' => $username, 'profile' => $data['profile'] ?? null, 'disabled' => $data['disabled'] ?? null],
                "Updated PPPoE secret for {$username} on router {$router->name}"
            );

            return ['success' => true, 'message' => "PPPoE secret for {$username} updated."];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Enable or disable a PPPoE secret on router.
     */
    public function toggleSecret(Router $router, string $username, bool $enable): array
    {
        $res = $this->updateSecret($router, $username, ['disabled' => ! $enable]);
        if ($res['success']) {
            AuditLog::log(
                $enable ? 'enable_pppoe_secret' : 'disable_pppoe_secret',
                'Router',
                $router->id,
                null,
                ['username' => $username, 'enabled' => $enable],
                ($enable ? 'Enabled' : 'Disabled')." PPPoE secret for {$username} on router {$router->name}"
            );
        }

        return $res;
    }

    /**
     * Disconnect active PPPoE session for a user.
     */
    public function disconnectSession(Router $router, string $username): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return ['success' => false, 'error' => $router->last_error ?: 'Router is offline'];
        }

        try {
            $find = $client->comm('/ppp/active/print', ['?name='.$username]);
            $sessions = $find['data'] ?? [];

            if (empty($sessions)) {
                return ['success' => true, 'message' => "User {$username} has no active session."];
            }

            foreach ($sessions as $session) {
                if (isset($session['.id'])) {
                    $client->comm('/ppp/active/remove', ['=.id='.$session['.id']]);
                }
            }

            AuditLog::log(
                'disconnect_pppoe_session',
                'Router',
                $router->id,
                null,
                ['username' => $username],
                "Terminated active PPPoE session for {$username} on router {$router->name}"
            );

            return ['success' => true, 'message' => "Disconnected active PPPoE session for {$username}."];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get all PPP profiles from router.
     */
    public function getProfiles(Router $router): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return ['default', 'default-encryption'];
        }

        try {
            $res = $client->comm('/ppp/profile/print');
            $data = $res['data'] ?? [];
            $profiles = [];
            foreach ($data as $item) {
                if (! empty($item['name'])) {
                    $profiles[] = $item['name'];
                }
            }

            return ! empty($profiles) ? $profiles : ['default', 'default-encryption'];
        } catch (\Throwable $e) {
            return ['default', 'default-encryption'];
        }
    }

    /**
     * Get comprehensive details for a specific PPPoE subscriber.
     * Merges RouterOS secret, active session, dynamic interface, and local customer binding.
     */
    public function getSecretDetails(Router $router, string $username): array
    {
        $customer = Customer::where('pppoe_username', $username)->first();

        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return [
                'success' => false,
                'error' => $router->last_error ?: 'MikroTik Unreachable',
                'router' => $router,
                'username' => $username,
                'secret' => null,
                'session' => null,
                'interface' => null,
                'customer' => $customer,
            ];
        }

        try {
            // 1. Fetch secret
            $secretRes = $client->comm('/ppp/secret/print', ['?name='.$username]);
            $rawSecret = $secretRes['data'][0] ?? null;

            if (! $rawSecret) {
                return [
                    'success' => false,
                    'error' => "PPPoE secret '{$username}' not found on router {$router->name}.",
                    'router' => $router,
                    'username' => $username,
                    'secret' => null,
                    'session' => null,
                    'interface' => null,
                    'customer' => $customer,
                ];
            }

            // 2. Fetch active session
            $activeRes = $client->comm('/ppp/active/print', ['?name='.$username]);
            $rawSession = $activeRes['data'][0] ?? null;

            // 3. Locate dynamic interface if active
            $interfaceData = null;
            if ($rawSession) {
                $interfaceData = $this->findDynamicInterface($client, $username);
            }

            return [
                'success' => true,
                'router' => $router,
                'username' => $username,
                'secret' => [
                    'id' => $rawSecret['.id'] ?? null,
                    'name' => $rawSecret['name'] ?? $username,
                    'service' => $rawSecret['service'] ?? 'pppoe',
                    'profile' => $rawSecret['profile'] ?? 'default',
                    'disabled' => ($rawSecret['disabled'] ?? 'false') === 'true',
                    'comment' => $rawSecret['comment'] ?? '',
                    'caller_id' => ! empty($rawSecret['caller-id']) ? $rawSecret['caller-id'] : null,
                    'remote_address' => ! empty($rawSecret['remote-address']) ? $rawSecret['remote-address'] : null,
                    'last_logged_out' => ! empty($rawSecret['last-logged-out']) && $rawSecret['last-logged-out'] !== '1970-01-01 00:00:00' ? $rawSecret['last-logged-out'] : null,
                ],
                'session' => $rawSession ? [
                    'id' => $rawSession['.id'] ?? null,
                    'session_id' => $rawSession['session-id'] ?? null,
                    'service' => $rawSession['service'] ?? 'pppoe',
                    'address' => $rawSession['address'] ?? null,
                    'caller_id' => $rawSession['caller-id'] ?? null,
                    'uptime' => $rawSession['uptime'] ?? null,
                    'encoding' => ! empty($rawSession['encoding']) ? $rawSession['encoding'] : null,
                    'radius' => ($rawSession['radius'] ?? 'false') === 'true',
                ] : null,
                'interface' => $interfaceData,
                'customer' => $customer ? [
                    'id' => $customer->id,
                    'customer_code' => $customer->customer_code,
                    'full_name' => $customer->full_name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'status' => $customer->status,
                    'package' => $customer->package?->name,
                    'monthly_bill' => $customer->effective_monthly_bill,
                ] : null,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'router' => $router,
                'username' => $username,
                'secret' => null,
                'session' => null,
                'interface' => null,
                'customer' => $customer,
            ];
        }
    }

    /**
     * Retrieve real-time live traffic metrics for a specific PPPoE subscriber interface.
     */
    public function getUserLiveTraffic(Router $router, string $username): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return [
                'success' => false,
                'status' => 'unreachable',
                'is_online' => false,
                'error' => $router->last_error ?: 'MikroTik Unreachable',
                'message' => 'MikroTik Unreachable',
                'download_bps' => 0,
                'upload_bps' => 0,
                'download_human' => '0 bps',
                'upload_human' => '0 bps',
                'rx_rate_bps' => 0,
                'tx_rate_bps' => 0,
                'rx_rate_human' => '0 bps',
                'tx_rate_human' => '0 bps',
                'rx_bytes' => 0,
                'tx_bytes' => 0,
                'rx_bytes_human' => '0 B',
                'tx_bytes_human' => '0 B',
                'interface_name' => null,
                'interface_running' => false,
                'session' => null,
                'timestamp' => now()->format('H:i:s'),
            ];
        }

        try {
            // Check active session
            $activeRes = $client->comm('/ppp/active/print', ['?name='.$username]);
            $activeSession = $activeRes['data'][0] ?? null;

            if (! $activeSession) {
                return [
                    'success' => true,
                    'status' => 'offline',
                    'is_online' => false,
                    'message' => 'Subscriber Offline — No Live Traffic',
                    'download_bps' => 0,
                    'upload_bps' => 0,
                    'download_human' => '0 bps',
                    'upload_human' => '0 bps',
                    'rx_rate_bps' => 0,
                    'tx_rate_bps' => 0,
                    'rx_rate_human' => '0 bps',
                    'tx_rate_human' => '0 bps',
                    'rx_bytes' => 0,
                    'tx_bytes' => 0,
                    'rx_bytes_human' => '0 B',
                    'tx_bytes_human' => '0 B',
                    'interface_name' => null,
                    'interface_running' => false,
                    'session' => null,
                    'timestamp' => now()->format('H:i:s'),
                ];
            }

            // Locate dynamic interface
            $iface = $this->findDynamicInterface($client, $username);
            $ifaceName = $iface['name'] ?? null;
            $downloadBps = 0;
            $uploadBps = 0;
            $rxRateBps = 0;
            $txRateBps = 0;
            $rxBytes = $iface['rx_byte'] ?? 0;
            $txBytes = $iface['tx_byte'] ?? 0;

            if ($ifaceName) {
                try {
                    $monRes = $client->comm('/interface/monitor-traffic', [
                        '=interface='.$ifaceName,
                        '=once=',
                    ]);
                    $mData = $monRes['data'][0] ?? [];

                    // Direction analysis:
                    // rx-bits-per-second = received by router from subscriber = Subscriber Upload Rate
                    // tx-bits-per-second = transmitted by router to subscriber = Subscriber Download Rate
                    $rxRateBps = isset($mData['rx-bits-per-second']) ? (int) $mData['rx-bits-per-second'] : 0;
                    $txRateBps = isset($mData['tx-bits-per-second']) ? (int) $mData['tx-bits-per-second'] : 0;
                } catch (\Throwable) {
                    $rxRateBps = 0;
                    $txRateBps = 0;
                }

                // Rate calculation from cumulative byte counter deltas as secondary/fallback mechanism
                $cacheKey = "pppoe_live_traffic_sample_{$router->id}_{$username}";
                $now = microtime(true);
                $prev = Cache::get($cacheKey);
                $currentSessionId = $activeSession['.id'] ?? ($activeSession['session-id'] ?? null);

                $deltaDlBps = null;
                $deltaUlBps = null;

                if ($prev && is_array($prev)) {
                    $elapsed = $now - ($prev['time'] ?? $now);
                    $prevSessionId = $prev['session_id'] ?? null;
                    $prevIface = $prev['interface'] ?? null;

                    // Handle: session change, interface replacement, stale sample (>60s), minimum interval (>=0.5s)
                    if ($prevSessionId === $currentSessionId && $prevIface === $ifaceName && $elapsed >= 0.5 && $elapsed <= 60) {
                        $deltaTx = $txBytes - ($prev['tx_bytes'] ?? 0);
                        $deltaRx = $rxBytes - ($prev['rx_bytes'] ?? 0);

                        // Handle: counter reset, reconnect, negative delta
                        if ($deltaTx >= 0 && $deltaRx >= 0) {
                            $deltaDlBps = (int) round(($deltaTx * 8) / $elapsed);
                            $deltaUlBps = (int) round(($deltaRx * 8) / $elapsed);
                        }
                    }
                }

                // Update sample cache (TTL 120 seconds)
                Cache::put($cacheKey, [
                    'tx_bytes' => $txBytes,
                    'rx_bytes' => $rxBytes,
                    'time' => $now,
                    'session_id' => $currentSessionId,
                    'interface' => $ifaceName,
                ], 120);

                // Prefer instantaneous monitor-traffic if > 0; fallback to calculated counter delta if available
                $downloadBps = $txRateBps > 0 ? $txRateBps : ($deltaDlBps ?? $txRateBps);
                $uploadBps = $rxRateBps > 0 ? $rxRateBps : ($deltaUlBps ?? $rxRateBps);
            }

            return [
                'success' => true,
                'status' => 'online',
                'is_online' => true,
                'interface_name' => $ifaceName,
                'interface_running' => $iface['running'] ?? true,
                'download_bps' => $downloadBps,
                'upload_bps' => $uploadBps,
                'download_human' => $this->formatBps($downloadBps),
                'upload_human' => $this->formatBps($uploadBps),
                'rx_rate_bps' => $rxRateBps,
                'tx_rate_bps' => $txRateBps,
                'rx_rate_human' => $this->formatBps($rxRateBps),
                'tx_rate_human' => $this->formatBps($txRateBps),
                'rx_bytes' => $rxBytes,
                'tx_bytes' => $txBytes,
                'rx_bytes_human' => $this->formatBytes($rxBytes),
                'tx_bytes_human' => $this->formatBytes($txBytes),
                'session' => [
                    'id' => $activeSession['.id'] ?? null,
                    'session_id' => $activeSession['session-id'] ?? null,
                    'address' => $activeSession['address'] ?? null,
                    'caller_id' => $activeSession['caller-id'] ?? null,
                    'uptime' => $activeSession['uptime'] ?? null,
                    'service' => $activeSession['service'] ?? 'pppoe',
                    'encoding' => ! empty($activeSession['encoding']) ? $activeSession['encoding'] : null,
                    'radius' => ($activeSession['radius'] ?? 'false') === 'true',
                ],
                'timestamp' => now()->format('H:i:s'),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => 'error',
                'is_online' => false,
                'error' => $e->getMessage(),
                'message' => 'Error querying router: '.$e->getMessage(),
                'download_bps' => 0,
                'upload_bps' => 0,
                'download_human' => '0 bps',
                'upload_human' => '0 bps',
                'rx_rate_bps' => 0,
                'tx_rate_bps' => 0,
                'rx_rate_human' => '0 bps',
                'tx_rate_human' => '0 bps',
                'rx_bytes' => 0,
                'tx_bytes' => 0,
                'rx_bytes_human' => '0 B',
                'tx_bytes_human' => '0 B',
                'interface_name' => null,
                'interface_running' => false,
                'session' => null,
                'timestamp' => now()->format('H:i:s'),
            ];
        }
    }

    /**
     * Locate the dynamic PPPoE server binding interface for a subscriber.
     */
    public function findDynamicInterface(RouterOSClient $client, string $username): ?array
    {
        try {
            // 1. Query exact dynamic interface by standard RouterOS naming <pppoe-username>
            $res = $client->comm('/interface/print', ['?name=<pppoe-'.$username.'>']);
            if (! empty($res['data'][0])) {
                return $this->formatInterfaceData($res['data'][0]);
            }

            // 2. Query /interface/pppoe-server/print for this user (fast & direct dynamic binding in RouterOS)
            $pppoeServer = $client->comm('/interface/pppoe-server/print', ['?user='.$username]);
            if (! empty($pppoeServer['data'][0]['name'])) {
                $ifaceName = $pppoeServer['data'][0]['name'];
                $res = $client->comm('/interface/print', ['?name='.$ifaceName]);
                if (! empty($res['data'][0])) {
                    return $this->formatInterfaceData($res['data'][0]);
                }

                return $this->formatInterfaceData($pppoeServer['data'][0]);
            }

            // 3. Try without angle brackets
            $res = $client->comm('/interface/print', ['?name=pppoe-'.$username]);
            if (! empty($res['data'][0])) {
                return $this->formatInterfaceData($res['data'][0]);
            }

            // 4. Try exact username
            $res = $client->comm('/interface/print', ['?name='.$username]);
            if (! empty($res['data'][0])) {
                return $this->formatInterfaceData($res['data'][0]);
            }

            // 5. Fallback: search all interfaces for matching pppoe-in
            $all = $client->comm('/interface/print');
            foreach ($all['data'] ?? [] as $iface) {
                $name = $iface['name'] ?? '';
                $type = $iface['type'] ?? '';
                if ($type === 'pppoe-in' && stripos($name, $username) !== false) {
                    return $this->formatInterfaceData($iface);
                }
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Format raw interface telemetry.
     */
    protected function formatInterfaceData(array $raw): array
    {
        return [
            'id' => $raw['.id'] ?? null,
            'name' => $raw['name'] ?? '',
            'type' => $raw['type'] ?? 'pppoe-in',
            'running' => ($raw['running'] ?? 'false') === 'true',
            'disabled' => ($raw['disabled'] ?? 'false') === 'true',
            'dynamic' => ($raw['dynamic'] ?? 'false') === 'true',
            'actual_mtu' => $raw['actual-mtu'] ?? ($raw['mtu'] ?? null),
            'last_link_up' => $raw['last-link-up-time'] ?? null,
            'rx_byte' => isset($raw['rx-byte']) ? (int) $raw['rx-byte'] : 0,
            'tx_byte' => isset($raw['tx-byte']) ? (int) $raw['tx-byte'] : 0,
            'rx_packet' => isset($raw['rx-packet']) ? (int) $raw['rx-packet'] : 0,
            'tx_packet' => isset($raw['tx-packet']) ? (int) $raw['tx-packet'] : 0,
            'rx_drop' => isset($raw['rx-drop']) ? (int) $raw['rx-drop'] : 0,
            'tx_drop' => isset($raw['tx-drop']) ? (int) $raw['tx-drop'] : 0,
            'rx_error' => isset($raw['rx-error']) ? (int) $raw['rx-error'] : 0,
            'tx_error' => isset($raw['tx-error']) ? (int) $raw['tx-error'] : 0,
        ];
    }

    /**
     * Format bits per second to human readable string.
     */
    public function formatBps(int $bps): string
    {
        if ($bps >= 1000000000) {
            return round($bps / 1000000000, 2).' Gbps';
        }
        if ($bps >= 1000000) {
            return round($bps / 1000000, 2).' Mbps';
        }
        if ($bps >= 1000) {
            return round($bps / 1000, 2).' Kbps';
        }

        return $bps.' bps';
    }

    /**
     * Format bytes to human readable string.
     */
    public function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    }
}
