<?php

namespace App\Services\MikroTik;

use App\Models\Customer;
use App\Models\Router;
use App\Models\RouterTrafficSnapshot;
use Carbon\Carbon;

class NetworkMonitoringService
{
    public function __construct(
        protected RouterConnectionService $connectionService,
        protected PPPoEService $pppoeService,
        protected HotspotService $hotspotService
    ) {}

    /**
     * Generate initials avatar string from a full name.
     * "Tanvir Ahmed" → "TA", "Rongdhonu Net" → "RN", "Kamal" → "KA"
     */
    public static function generateInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }
        if (mb_strlen($parts[0]) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 2));
        }

        return strtoupper(mb_substr($parts[0], 0, 1));
    }

    /**
     * Generate a deterministic HSL background color for an initials avatar.
     */
    public static function generateAvatarColor(string $name): string
    {
        $hash = crc32($name);
        $hue = abs($hash) % 360;

        return "hsl({$hue}, 65%, 35%)";
    }

    /**
     * Get LIVE real download/upload speed for a specific subscriber.
     *
     * Security: ONLY reads live PPPoE session data for the given subscriber's
     * pppoe_username. Never exposes another subscriber's traffic.
     *
     * Zero Fake Data: All states (not_configured, router_offline, no_binding,
     * offline, online) return real data or explicit status strings.
     *
     * Returns:
     *   status: online|offline|suspended|not_configured|router_offline|no_binding|data_unavailable
     *   download_bps / upload_bps: real integer bps from router, or 0
     *   download_human / upload_human: formatted string
     *   session: full session info if online, null otherwise
     */
    public function getSubscriberLiveTraffic(Customer $customer): array
    {
        $base = [
            'download_bps' => 0,
            'upload_bps' => 0,
            'download_human' => '0 bps',
            'upload_human' => '0 bps',
            'session' => null,
        ];

        // 1. Administratively suspended — do NOT change status, just report
        if ($customer->status === 'suspended') {
            return array_merge($base, [
                'status' => 'suspended',
                'label' => 'Suspended',
                'details' => 'Subscriber line is administratively disconnected.',
            ]);
        }

        // 2. Resolve target router (direct binding → area → tenant active router)
        $router = $customer->router;
        if (! $router && $customer->area_id) {
            $router = Router::where('area_id', $customer->area_id)
                ->when($customer->tenant_id, fn ($q) => $q->where('tenant_id', $customer->tenant_id))
                ->first();
        }
        if (! $router) {
            $router = Router::active()
                ->when($customer->tenant_id, fn ($q) => $q->where('tenant_id', $customer->tenant_id))
                ->first();
        }

        if (! $router) {
            return array_merge($base, [
                'status' => 'not_configured',
                'label' => 'MikroTik Not Configured',
                'details' => 'No MikroTik router is mapped to this subscriber or zone.',
            ]);
        }

        // Check non-PPPoE connection types
        if ($customer->connection_type && $customer->connection_type !== 'pppoe') {
            return array_merge($base, [
                'status' => 'no_binding',
                'label' => 'No Network Binding Available',
                'details' => 'Subscriber connection type is '.strtoupper($customer->connection_type).'. Real-time PPPoE interface telemetry is not applicable.',
                'router_name' => $router->name,
            ]);
        }

        // 3. Must have PPPoE username
        if (empty($customer->pppoe_username)) {
            return array_merge($base, [
                'status' => 'no_binding',
                'label' => 'No Network Binding Available',
                'details' => 'No PPPoE username is configured for this subscriber.',
                'router_name' => $router->name,
            ]);
        }

        // 4. Connect to router to fetch live session data (will probe router even if previously stored as offline)
        try {
            $client = $this->connectionService->getClient($router, false, 3);
            if (! $client) {
                return array_merge($base, [
                    'status' => 'router_offline',
                    'label' => 'Router Offline / Unable to Fetch Live Data',
                    'details' => $router->last_error ?: "Router '{$router->name}' is unreachable. Unable to fetch live data.",
                    'router_name' => $router->name,
                ]);
            }

            // Query active PPPoE session by username
            $find = $client->comm('/ppp/active/print', ['?name='.$customer->pppoe_username]);
            $sessions = $find['data'] ?? [];

            if (empty($sessions)) {
                // Check if secret exists
                $secretFind = $client->comm('/ppp/secret/print', ['?name='.$customer->pppoe_username]);
                $hasSecret = ! empty($secretFind['data'] ?? []);

                if ($hasSecret) {
                    return array_merge($base, [
                        'status' => 'offline',
                        'label' => 'Offline',
                        'details' => 'PPPoE account exists on router but subscriber is not connected.',
                        'router_name' => $router->name,
                    ]);
                }

                return array_merge($base, [
                    'status' => 'no_binding',
                    'label' => 'No Network Binding Available',
                    'details' => 'No PPPoE secret found for this subscriber on the router.',
                    'router_name' => $router->name,
                ]);
            }

            $session = $sessions[0];

            // 6. Resolve actual dynamic interface for the active PPPoE session
            $ifaceData = $this->pppoeService->findDynamicInterface($client, $customer->pppoe_username);
            $pppoeIface = $ifaceData['name'] ?? null;
            $downloadBps = 0;
            $uploadBps = 0;

            if ($pppoeIface) {
                try {
                    $trafficRes = $client->comm('/interface/monitor-traffic', [
                        '=interface='.$pppoeIface,
                        '=once=',
                    ]);
                    $tData = $trafficRes['data'][0] ?? [];
                    // RouterOS subscriber interface telemetry direction:
                    // tx-bits-per-second = transmitted BY router TO subscriber = Download rate
                    // rx-bits-per-second = received BY router FROM subscriber = Upload rate
                    $downloadBps = isset($tData['tx-bits-per-second']) ? (int) $tData['tx-bits-per-second'] : 0;
                    $uploadBps = isset($tData['rx-bits-per-second']) ? (int) $tData['rx-bits-per-second'] : 0;
                } catch (\Throwable) {
                    // Interface monitor failed — keep 0 bps but preserve online session state
                }
            }

            // Interface byte counters (download / upload totals for current active session)
            $rxBytes = $ifaceData['rx_byte'] ?? 0;
            $txBytes = $ifaceData['tx_byte'] ?? 0;
            $hasBytes = ($rxBytes > 0 || $txBytes > 0);

            return [
                'status' => 'online',
                'label' => 'Online',
                'details' => 'Live session on '.$router->name,
                'router_name' => $router->name,
                'download_bps' => $downloadBps,
                'upload_bps' => $uploadBps,
                'download_human' => $this->formatBps($downloadBps),
                'upload_human' => $this->formatBps($uploadBps),
                'download_bytes' => $txBytes,
                'upload_bytes' => $rxBytes,
                'total_bytes' => $txBytes + $rxBytes,
                'download_bytes_human' => $hasBytes ? $this->formatBytes($txBytes) : null,
                'upload_bytes_human' => $hasBytes ? $this->formatBytes($rxBytes) : null,
                'total_bytes_human' => $hasBytes ? $this->formatBytes($txBytes + $rxBytes) : null,
                'session' => [
                    'ip' => $session['address'] ?? null,
                    'mac' => $session['caller-id'] ?? null,
                    'uptime' => $session['uptime'] ?? null,
                    'service' => $session['service'] ?? 'pppoe',
                    'interface' => $pppoeIface,
                ],
            ];

        } catch (\Throwable $e) {
            return array_merge($base, [
                'status' => 'data_unavailable',
                'label' => 'Data Unavailable',
                'details' => 'Error fetching live data: '.$e->getMessage(),
                'router_name' => $router->name ?? null,
            ]);
        }
    }

    /**
     * Get aggregate live traffic across ALL online routers for Admin Dashboard.
     * Uses /interface/monitor-traffic on each router's WAN interface.
     * Zero Fake Data: Returns only real data, or structured empty/offline responses.
     */
    public function getAggregateRouterLiveTraffic(): array
    {
        $activeRouters = Router::active()->get();

        if ($activeRouters->isEmpty()) {
            return [
                'status' => 'no_routers',
                'total_download_bps' => 0,
                'total_upload_bps' => 0,
                'total_download_human' => '0 bps',
                'total_upload_human' => '0 bps',
                'routers' => [],
            ];
        }

        $totalDownload = 0;
        $totalUpload = 0;
        $routerData = [];

        foreach ($activeRouters as $router) {
            try {
                $client = $this->connectionService->getClient($router);
                if (! $client) {
                    $routerData[] = [
                        'id' => $router->id,
                        'name' => $router->name,
                        'status' => 'offline',
                        'download_bps' => 0,
                        'upload_bps' => 0,
                        'download_human' => 'Offline',
                        'upload_human' => 'Offline',
                    ];

                    continue;
                }

                // Determine the first active WAN interface (prefer ether1 or first running)
                $ifaceList = $client->comm('/interface/print');
                $interfaces = $ifaceList['data'] ?? [];
                $wanIface = 'ether1';
                foreach ($interfaces as $iface) {
                    if (($iface['running'] ?? 'false') === 'true' && ! str_starts_with($iface['name'] ?? '', 'lo')) {
                        $wanIface = $iface['name'];
                        break;
                    }
                }

                $trafficRes = $client->comm('/interface/monitor-traffic', [
                    '=interface='.$wanIface,
                    '=once=',
                ]);
                $tData = $trafficRes['data'][0] ?? [];
                $rxBps = isset($tData['rx-bits-per-second']) ? (int) $tData['rx-bits-per-second'] : 0;
                $txBps = isset($tData['tx-bits-per-second']) ? (int) $tData['tx-bits-per-second'] : 0;

                $totalDownload += $rxBps;
                $totalUpload += $txBps;

                $routerData[] = [
                    'id' => $router->id,
                    'name' => $router->name,
                    'status' => 'online',
                    'interface' => $wanIface,
                    'download_bps' => $rxBps,
                    'upload_bps' => $txBps,
                    'download_human' => $this->formatBps($rxBps),
                    'upload_human' => $this->formatBps($txBps),
                ];

            } catch (\Throwable $e) {
                $routerData[] = [
                    'id' => $router->id,
                    'name' => $router->name,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                    'download_bps' => 0,
                    'upload_bps' => 0,
                    'download_human' => 'Error',
                    'upload_human' => 'Error',
                ];
            }
        }

        return [
            'status' => 'ok',
            'total_download_bps' => $totalDownload,
            'total_upload_bps' => $totalUpload,
            'total_download_human' => $this->formatBps($totalDownload),
            'total_upload_human' => $this->formatBps($totalUpload),
            'routers' => $routerData,
        ];
    }

    /**
     * Get all physical and virtual interfaces for a router.
     */
    public function getInterfaces(Router $router): array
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
            $res = $client->comm('/interface/print');
            $raw = $res['data'] ?? [];

            $interfaces = [];
            foreach ($raw as $item) {
                $interfaces[] = [
                    'id' => $item['.id'] ?? null,
                    'name' => $item['name'] ?? '',
                    'type' => $item['type'] ?? 'ether',
                    'running' => ($item['running'] ?? 'false') === 'true',
                    'disabled' => ($item['disabled'] ?? 'false') === 'true',
                    'rx_byte' => isset($item['rx-byte']) ? (int) $item['rx-byte'] : 0,
                    'tx_byte' => isset($item['tx-byte']) ? (int) $item['tx-byte'] : 0,
                    'comment' => $item['comment'] ?? '',
                ];
            }

            return ['success' => true, 'data' => $interfaces];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Monitor real-time traffic rate on a specific interface.
     */
    public function monitorInterfaceTraffic(Router $router, string $interfaceName): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return [
                'success' => false,
                'error' => $router->last_error ?: 'Router is offline',
                'rx_bps' => 0,
                'tx_bps' => 0,
            ];
        }

        try {
            $res = $client->comm('/interface/monitor-traffic', [
                '=interface='.$interfaceName,
                '=once=',
            ]);

            $data = $res['data'][0] ?? [];
            $rxBps = isset($data['rx-bits-per-second']) ? (int) $data['rx-bits-per-second'] : 0;
            $txBps = isset($data['tx-bits-per-second']) ? (int) $data['tx-bits-per-second'] : 0;

            return [
                'success' => true,
                'interface' => $interfaceName,
                'rx_bps' => $rxBps,
                'tx_bps' => $txBps,
                'rx_human' => $this->formatBps($rxBps),
                'tx_human' => $this->formatBps($txBps),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'rx_bps' => 0,
                'tx_bps' => 0,
            ];
        }
    }

    /**
     * Record a snapshot of network traffic and active sessions into database.
     */
    public function collectSnapshot(Router $router, string $interfaceName = 'ether1'): ?RouterTrafficSnapshot
    {
        $traffic = $this->monitorInterfaceTraffic($router, $interfaceName);
        $pppoeSessions = count($this->pppoeService->getActiveSessions($router)['data'] ?? []);
        $hotspotSessions = count($this->hotspotService->getActiveUsers($router)['data'] ?? []);

        return RouterTrafficSnapshot::create([
            'router_id' => $router->id,
            'interface_name' => $interfaceName,
            'rx_bps' => $traffic['rx_bps'] ?? 0,
            'tx_bps' => $traffic['tx_bps'] ?? 0,
            'rx_bytes' => 0,
            'tx_bytes' => 0,
            'active_pppoe' => $pppoeSessions,
            'active_hotspot' => $hotspotSessions,
            'recorded_at' => now(),
        ]);
    }

    /**
     * Aggregate live metrics across all configured routers.
     * Zero Fake Data Rule: If no routers exist or routers are offline, returns real zeros/nulls.
     */
    public function getNetworkDashboardSummary(): array
    {
        $totalRouters = Router::count();
        $onlineRouters = Router::online()->count();
        $offlineRouters = Router::where('status', 'offline')->count();

        $activePPPoECount = 0;
        $activeHotspotCount = 0;
        $allActiveSessions = [];

        // Poll online routers for real live sessions
        $activeRouters = Router::active()->get();
        foreach ($activeRouters as $router) {
            if ($router->isOnline()) {
                $pppoe = $this->pppoeService->getActiveSessions($router);
                if ($pppoe['success']) {
                    $activePPPoECount += count($pppoe['data']);
                    foreach ($pppoe['data'] as $s) {
                        $s['type'] = 'pppoe';
                        $s['router_name'] = $router->name;
                        $s['router_id'] = $router->id;
                        $allActiveSessions[] = $s;
                    }
                }

                $hotspot = $this->hotspotService->getActiveUsers($router);
                if ($hotspot['success']) {
                    $activeHotspotCount += count($hotspot['data']);
                    foreach ($hotspot['data'] as $h) {
                        $h['name'] = $h['user'] ?? '';
                        $h['type'] = 'hotspot';
                        $h['router_name'] = $router->name;
                        $h['router_id'] = $router->id;
                        $allActiveSessions[] = $h;
                    }
                }
            }
        }

        $totalOnlineCustomers = $activePPPoECount + $activeHotspotCount;

        return [
            'total_routers' => $totalRouters,
            'online_routers' => $onlineRouters,
            'offline_routers' => $offlineRouters,
            'active_pppoe' => $activePPPoECount,
            'active_hotspot' => $activeHotspotCount,
            'total_online' => $totalOnlineCustomers,
            'active_sessions' => $allActiveSessions,
            'has_routers' => $totalRouters > 0,
        ];
    }

    /**
     * Get real historical traffic points for graph rendering.
     * Zero Fake Data: Returns empty data array if no points are collected yet.
     */
    public function getHistoricalTrafficData(?int $routerId = null, string $range = 'today'): array
    {
        $query = RouterTrafficSnapshot::query()->orderBy('recorded_at', 'asc');

        if ($routerId) {
            $query->where('router_id', $routerId);
        }

        if ($range === 'hour') {
            $query->where('recorded_at', '>=', now()->subHour());
        } elseif ($range === '24h') {
            $query->where('recorded_at', '>=', now()->subDay());
        } elseif ($range === '7d') {
            $query->where('recorded_at', '>=', now()->subDays(7));
        } else {
            // today
            $query->whereDate('recorded_at', Carbon::today());
        }

        $snapshots = $query->limit(100)->get();

        if ($snapshots->isEmpty()) {
            return [
                'has_data' => false,
                'labels' => [],
                'rx_mbps' => [],
                'tx_mbps' => [],
            ];
        }

        $labels = [];
        $rxMbps = [];
        $txMbps = [];

        foreach ($snapshots as $snap) {
            $labels[] = $snap->recorded_at->format('H:i');
            $rxMbps[] = round($snap->rx_bps / 1000000, 2);
            $txMbps[] = round($snap->tx_bps / 1000000, 2);
        }

        return [
            'has_data' => true,
            'labels' => $labels,
            'rx_mbps' => $rxMbps,
            'tx_mbps' => $txMbps,
        ];
    }

    protected function formatBps(int $bps): string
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
