<?php

namespace App\Services\MikroTik;

use App\Models\AuditLog;
use App\Models\Router;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\Cache;

class RouterConnectionService
{
    /**
     * Map of active client instances.
     *
     * @var array<int, RouterOSClient>
     */
    protected array $clients = [];

    /**
     * Get or create a connected RouterOS client for the given Router model.
     *
     * @param  bool  $persistStatus  Whether connection failure should update database status to offline (reserved for explicit health checks / testConnection)
     * @param  int  $timeout  Connection and query timeout in seconds (default 8s)
     */
    public function getClient(Router $router, bool $persistStatus = false, int $timeout = 2): ?RouterOSClient
    {
        if (isset($this->clients[$router->id]) && $this->clients[$router->id]->isConnected()) {
            return $this->clients[$router->id];
        }

        // Circuit Breaker: If router previously failed to connect, skip repeated blocking TCP attempts for 30s
        $circuitBreakerKey = "mikrotik_unreachable_circuit_breaker_{$router->id}";
        if (! $persistStatus && Cache::has($circuitBreakerKey)) {
            return null;
        }

        $client = new RouterOSClient($timeout);
        $port = $router->effective_port;
        $password = $router->decrypted_password;

        $connected = $client->connect($router->ip_address, $port, (bool) ($router->use_ssl ?? false));
        if (! $connected) {
            Cache::put($circuitBreakerKey, true, now()->addSeconds(30));
            if ($persistStatus) {
                $router->update([
                    'status' => 'offline',
                    'last_checked_at' => now(),
                    'last_error' => $client->getLastError(),
                ]);
            }

            return null;
        }

        $authenticated = $client->login($router->username, $password);
        if (! $authenticated) {
            Cache::put($circuitBreakerKey, true, now()->addSeconds(30));
            if ($persistStatus) {
                $router->update([
                    'status' => 'error',
                    'last_checked_at' => now(),
                    'last_error' => $client->getLastError(),
                ]);
            }
            $client->disconnect();

            return null;
        }

        // Success: Clear circuit breaker
        Cache::forget($circuitBreakerKey);

        // Auto-heal: If router was previously offline or error, restore status to online on successful connection
        if ($router->status !== 'online') {
            $router->update([
                'status' => 'online',
                'last_checked_at' => now(),
                'last_connected_at' => now(),
                'last_error' => null,
            ]);
        }

        $this->clients[$router->id] = $client;

        return $client;
    }

    /**
     * Test connection to a router and update its hardware metrics in the database.
     *
     * @param  bool  $persistOnFail  Whether to write Offline/Error status to the database on failure.
     *                               Set false on intermediate retry attempts so a transient blip does not latch the router as Offline.
     */
    public function testConnection(Router $router, bool $persistOnFail = true): array
    {
        $client = $this->getClient($router, $persistOnFail);

        if (! $client) {
            AuditLog::log(
                'test_router_connection',
                'Router',
                $router->id,
                null,
                ['status' => $router->status, 'error' => $router->last_error],
                "Connection test failed for router {$router->name}: Could not connect"
            );

            return [
                'success' => false,
                'status' => $router->status,
                'message' => $router->last_error ?: 'Could not reach router or API authentication failed.',
                'details' => null,
            ];
        }

        try {
            // Identity
            $identityRes = $client->comm('/system/identity/print');
            $identity = $identityRes['data'][0]['name'] ?? $router->name;

            // System Resource
            $resourceRes = $client->comm('/system/resource/print');
            $resData = $resourceRes['data'][0] ?? [];

            $uptime = $resData['uptime'] ?? null;
            $rosVersion = $resData['version'] ?? null;
            $boardName = $resData['board-name'] ?? ($resData['platform'] ?? null);
            $cpuLoad = isset($resData['cpu-load']) ? (int) $resData['cpu-load'] : null;
            $freeMemory = isset($resData['free-memory']) ? (int) $resData['free-memory'] : null;
            $totalMemory = isset($resData['total-memory']) ? (int) $resData['total-memory'] : null;

            $router->update([
                'status' => 'online',
                'identity' => $identity,
                'ros_version' => $rosVersion,
                'board_name' => $boardName,
                'cpu_load' => $cpuLoad,
                'free_memory' => $freeMemory,
                'total_memory' => $totalMemory,
                'uptime' => $uptime,
                'last_checked_at' => now(),
                'last_connected_at' => now(),
                'last_error' => null,
            ]);

            AuditLog::log(
                'test_router_connection',
                'Router',
                $router->id,
                null,
                ['status' => 'online', 'identity' => $identity, 'version' => $rosVersion],
                "Connection test succeeded for router {$router->name} ({$identity})"
            );

            return [
                'success' => true,
                'status' => 'online',
                'message' => "Successfully connected to {$identity} (RouterOS {$rosVersion})",
                'details' => [
                    'identity' => $identity,
                    'version' => $rosVersion,
                    'board_name' => $boardName,
                    'cpu_load' => $cpuLoad,
                    'free_memory' => $freeMemory ? round($freeMemory / 1048576, 1).' MB' : null,
                    'total_memory' => $totalMemory ? round($totalMemory / 1048576, 1).' MB' : null,
                    'uptime' => $uptime,
                ],
            ];
        } catch (\Throwable $e) {
            $router->update([
                'status' => 'offline',
                'last_checked_at' => now(),
                'last_error' => $e->getMessage(),
            ]);

            AuditLog::log(
                'test_router_connection',
                'Router',
                $router->id,
                null,
                ['status' => 'offline', 'error' => $e->getMessage()],
                "Connection test failed for router {$router->name}: {$e->getMessage()}"
            );

            return [
                'success' => false,
                'status' => 'offline',
                'message' => 'Connected but query failed: '.$e->getMessage(),
                'details' => null,
            ];
        }
    }

    /**
     * Get real-time hardware telemetry from an online router.
     */
    public function getHardwareTelemetry(?Router $router, bool $forceRefresh = false): array
    {
        if (! $router) {
            return [
                'is_online' => false,
                'router_id' => null,
                'router_name' => 'No Router Configured',
                'identity' => '—',
                'version' => null,
                'board_name' => null,
                'cpu_load' => null,
                'cpu_count' => null,
                'cpu_frequency' => null,
                'cpu_model' => null,
                'free_memory' => null,
                'total_memory' => null,
                'used_memory' => null,
                'memory_usage_percent' => null,
                'uptime' => null,
                'temperature' => null,
                'temperature_status' => 'unavailable',
                'temperature_label' => 'No Router Configured',
                'temperature_supported' => false,
            ];
        }

        $cacheKey = "router_hardware_telemetry_{$router->id}";
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 15, function () use ($router) {
            $client = $this->getClient($router);
            if (! $client) {
                return [
                    'is_online' => false,
                    'router_id' => $router->id,
                    'router_name' => $router->name,
                    'identity' => $router->identity ?? $router->name,
                    'version' => $router->ros_version ?? null,
                    'board_name' => $router->board_name ?? null,
                    'cpu_load' => null,
                    'cpu_count' => null,
                    'cpu_frequency' => null,
                    'cpu_model' => null,
                    'free_memory' => null,
                    'total_memory' => null,
                    'used_memory' => null,
                    'memory_usage_percent' => null,
                    'uptime' => null,
                    'temperature' => null,
                    'temperature_status' => 'unavailable',
                    'temperature_label' => 'Unavailable (Router Offline)',
                    'temperature_supported' => false,
                ];
            }

            try {
                $identityRes = $client->comm('/system/identity/print');
                $identity = $identityRes['data'][0]['name'] ?? $router->identity ?? $router->name;

                $resourceRes = $client->comm('/system/resource/print');
                $resData = $resourceRes['data'][0] ?? [];

                $uptime = $resData['uptime'] ?? null;
                $rosVersion = $resData['version'] ?? null;
                $boardName = $resData['board-name'] ?? ($resData['platform'] ?? null);
                $cpuLoad = isset($resData['cpu-load']) ? (int) $resData['cpu-load'] : null;
                $cpuCount = isset($resData['cpu-count']) ? (int) $resData['cpu-count'] : 1;
                $cpuFrequency = isset($resData['cpu-frequency']) ? (int) $resData['cpu-frequency'] : null;
                $cpuModel = $resData['cpu'] ?? null;
                $freeMemory = isset($resData['free-memory']) ? (int) $resData['free-memory'] : null;
                $totalMemory = isset($resData['total-memory']) ? (int) $resData['total-memory'] : null;

                $usedMemoryBytes = ($totalMemory !== null && $freeMemory !== null) ? max(0, $totalMemory - $freeMemory) : null;
                $memoryUsagePercent = ($totalMemory && $usedMemoryBytes !== null) ? round(($usedMemoryBytes / $totalMemory) * 100, 1) : null;

                // Truthful temperature sensing via /system/health/print
                $temperature = null;
                $temperatureStatus = 'unsupported';
                $temperatureLabel = 'Not Supported on Hardware';
                $temperatureSupported = false;

                try {
                    $healthRes = $client->comm('/system/health/print');
                    if (! empty($healthRes['data'])) {
                        foreach ($healthRes['data'] as $item) {
                            if (isset($item['temperature']) && is_numeric($item['temperature'])) {
                                $temperature = (float) $item['temperature'];
                                $temperatureStatus = 'available';
                                $temperatureLabel = $temperature.'°C';
                                $temperatureSupported = true;
                                break;
                            }
                            if (isset($item['cpu-temperature']) && is_numeric($item['cpu-temperature'])) {
                                $temperature = (float) $item['cpu-temperature'];
                                $temperatureStatus = 'available';
                                $temperatureLabel = $temperature.'°C';
                                $temperatureSupported = true;
                                break;
                            }
                            if (isset($item['name'], $item['value']) && in_array(strtolower($item['name']), ['temperature', 'cpu-temperature', 'board-temperature']) && is_numeric($item['value'])) {
                                $temperature = (float) $item['value'];
                                $temperatureStatus = 'available';
                                $temperatureLabel = $temperature.'°C';
                                $temperatureSupported = true;
                                break;
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    // Command not supported on this board architecture (e.g. RB951Ui-2HnD)
                    $temperature = null;
                    $temperatureStatus = 'unsupported';
                    $temperatureLabel = 'Not Supported on Hardware';
                    $temperatureSupported = false;
                }

                $router->update([
                    'identity' => $identity,
                    'ros_version' => $rosVersion,
                    'board_name' => $boardName,
                    'cpu_load' => $cpuLoad,
                    'free_memory' => $freeMemory,
                    'total_memory' => $totalMemory,
                    'uptime' => $uptime,
                    'last_checked_at' => now(),
                ]);

                return [
                    'is_online' => true,
                    'router_id' => $router->id,
                    'router_name' => $router->name,
                    'identity' => $identity,
                    'version' => $rosVersion,
                    'board_name' => $boardName,
                    'cpu_load' => $cpuLoad,
                    'cpu_count' => $cpuCount,
                    'cpu_frequency' => $cpuFrequency,
                    'cpu_model' => $cpuModel,
                    'free_memory' => $freeMemory ? round($freeMemory / 1048576, 1).' MB' : null,
                    'free_memory_bytes' => $freeMemory,
                    'total_memory' => $totalMemory ? round($totalMemory / 1048576, 1).' MB' : null,
                    'total_memory_bytes' => $totalMemory,
                    'used_memory' => $usedMemoryBytes ? round($usedMemoryBytes / 1048576, 1).' MB' : null,
                    'used_memory_bytes' => $usedMemoryBytes,
                    'memory_usage_percent' => $memoryUsagePercent,
                    'uptime' => $uptime,
                    'temperature' => $temperature,
                    'temperature_status' => $temperatureStatus,
                    'temperature_label' => $temperatureLabel,
                    'temperature_supported' => $temperatureSupported,
                ];
            } catch (\Throwable $e) {
                return [
                    'is_online' => false,
                    'router_id' => $router->id,
                    'router_name' => $router->name,
                    'identity' => $router->identity ?? $router->name,
                    'version' => $router->ros_version ?? null,
                    'board_name' => $router->board_name ?? null,
                    'cpu_load' => null,
                    'cpu_count' => null,
                    'cpu_frequency' => null,
                    'cpu_model' => null,
                    'free_memory' => null,
                    'total_memory' => null,
                    'used_memory' => null,
                    'memory_usage_percent' => null,
                    'uptime' => null,
                    'temperature' => null,
                    'temperature_status' => 'unavailable',
                    'temperature_label' => 'Unavailable (Query Error)',
                    'temperature_supported' => false,
                ];
            }
        });
    }

    /**
     * Reboot router remotely (Permission-protected action).
     */
    public function rebootRouter(Router $router, int $userId): array
    {
        $client = $this->getClient($router);
        if (! $client) {
            return [
                'success' => false,
                'message' => $router->last_error ?: 'Router is unreachable.',
            ];
        }

        try {
            $client->comm('/system/reboot');

            AuditLog::log(
                'reboot_router',
                'Router',
                $router->id,
                null,
                ['name' => $router->name, 'ip' => $router->ip_address],
                "Initiated remote reboot of router {$router->name} ({$router->ip_address})",
                $userId
            );

            return [
                'success' => true,
                'message' => "Reboot signal sent successfully to {$router->name}.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Failed to trigger reboot: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Get aggregate health and global connection status across configured MikroTik routers.
     * Uses stored database status without making real-time network calls on every Blade render.
     */
    public function getGlobalStatus(): array
    {
        $tenantId = app(TenantContext::class)->id() ?? 0;
        $cacheKey = "mikrotik_global_status_tenant_{$tenantId}";

        return Cache::remember($cacheKey, 10, function () {
            $total = Router::count();

            if ($total === 0) {
                return [
                    'state' => 'not_configured',
                    'label' => 'MikroTik: Not Configured',
                    'badge_class' => 'badge-neutral',
                    'dot_color' => 'var(--warning, #f59e0b)',
                    'dot_shadow' => 'rgba(245, 158, 11, 0.4)',
                    'tooltip' => 'No MikroTik router configured',
                    'total' => 0,
                    'online' => 0,
                ];
            }

            $activeRouters = Router::active()->get();
            $onlineRouters = $activeRouters->where('status', 'online');
            $onlineCount = $onlineRouters->count();

            if ($total === 1) {
                $router = $activeRouters->first() ?: Router::first();
                if ($router && $router->isOnline() && $router->is_active) {
                    return [
                        'state' => 'connected',
                        'label' => 'MikroTik: Connected',
                        'badge_class' => 'badge-success',
                        'dot_color' => '#10b981',
                        'dot_shadow' => 'rgba(16, 185, 129, 0.5)',
                        'tooltip' => "{$router->name} is Online and Connected",
                        'total' => 1,
                        'online' => 1,
                    ];
                }

                return [
                    'state' => 'offline',
                    'label' => 'MikroTik: Offline',
                    'badge_class' => 'badge-danger',
                    'dot_color' => '#ef4444',
                    'dot_shadow' => 'rgba(239, 68, 68, 0.5)',
                    'tooltip' => ($router ? $router->name : 'Configured router').' is Offline / Unreachable',
                    'total' => 1,
                    'online' => 0,
                ];
            }

            // Multiple routers
            if ($onlineCount === $total) {
                return [
                    'state' => 'connected',
                    'label' => "{$total} Routers Connected",
                    'badge_class' => 'badge-success',
                    'dot_color' => '#10b981',
                    'dot_shadow' => 'rgba(16, 185, 129, 0.5)',
                    'tooltip' => "All {$total} configured MikroTik routers are Online",
                    'total' => $total,
                    'online' => $onlineCount,
                ];
            }

            if ($onlineCount > 0) {
                return [
                    'state' => 'partially_connected',
                    'label' => "{$onlineCount}/{$total} Routers Online",
                    'badge_class' => 'badge-warning',
                    'dot_color' => '#fbbf24',
                    'dot_shadow' => 'rgba(251, 191, 36, 0.5)',
                    'tooltip' => "{$onlineCount} of {$total} routers are Online",
                    'total' => $total,
                    'online' => $onlineCount,
                ];
            }

            return [
                'state' => 'offline',
                'label' => 'MikroTik: Offline',
                'badge_class' => 'badge-danger',
                'dot_color' => '#ef4444',
                'dot_shadow' => 'rgba(239, 68, 68, 0.5)',
                'tooltip' => "All {$total} configured MikroTik routers are Offline",
                'total' => $total,
                'online' => 0,
            ];
        });
    }

    /**
     * Remove a cached client instance so the next getClient() call opens a fresh connection.
     * Use before health-check retries to guarantee a new TCP handshake.
     */
    public function forgetClient(int $routerId): void
    {
        if (isset($this->clients[$routerId])) {
            try {
                $this->clients[$routerId]->disconnect();
            } catch (\Throwable) {
                // Suppress disconnect errors on stale socket teardown
            }
            unset($this->clients[$routerId]);
        }
    }

    /**
     * Disconnect client instances on tear down.
     */
    public function __destruct()
    {
        foreach ($this->clients as $client) {
            $client->disconnect();
        }
    }
}
