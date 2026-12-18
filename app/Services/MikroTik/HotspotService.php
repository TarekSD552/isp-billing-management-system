<?php

namespace App\Services\MikroTik;

use App\Models\AuditLog;
use App\Models\Router;

class HotspotService
{
    public function __construct(protected RouterConnectionService $connectionService) {}

    /**
     * Get Hotspot users from router.
     */
    public function getUsers(Router $router, ?string $search = null): array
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
            $response = $client->comm('/ip/hotspot/user/print');
            $rawUsers = $response['data'] ?? [];

            // Active sessions
            $activeSessions = $this->getActiveUsers($router)['data'] ?? [];
            $activeMap = [];
            foreach ($activeSessions as $active) {
                $activeMap[$active['user']] = $active;
            }

            $users = [];
            foreach ($rawUsers as $item) {
                $name = $item['name'] ?? '';
                if ($search && ! str_contains(strtolower($name), strtolower($search))) {
                    continue;
                }

                $activeSession = $activeMap[$name] ?? null;

                $users[] = [
                    'id' => $item['.id'] ?? null,
                    'username' => $name,
                    'profile' => $item['profile'] ?? 'default',
                    'disabled' => ($item['disabled'] ?? 'false') === 'true',
                    'comment' => $item['comment'] ?? '',
                    'bytes_in' => $item['bytes-in'] ?? 0,
                    'bytes_out' => $item['bytes-out'] ?? 0,
                    'uptime' => $activeSession['uptime'] ?? ($item['uptime'] ?? null),
                    'is_online' => $activeSession !== null,
                    'ip_address' => $activeSession['address'] ?? null,
                    'mac_address' => $activeSession['mac-address'] ?? null,
                ];
            }

            return ['success' => true, 'data' => $users];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Get active live Hotspot sessions from router.
     */
    public function getActiveUsers(Router $router): array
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
            $response = $client->comm('/ip/hotspot/active/print');

            return ['success' => true, 'data' => $response['data'] ?? []];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Create Hotspot user on router.
     */
    public function createUser(Router $router, array $data): array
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
                '=disabled='.(! empty($data['disabled']) ? 'yes' : 'no'),
            ];

            if (! empty($data['comment'])) {
                $params[] = '=comment='.$data['comment'];
            }
            if (! empty($data['time_limit'])) {
                $params[] = '=limit-uptime='.$data['time_limit'];
            }

            $res = $client->comm('/ip/hotspot/user/add', $params);
            if (isset($res['!trap'])) {
                $err = $res['!trap'][0]['message'] ?? 'Failed to create hotspot user.';

                return ['success' => false, 'error' => $err];
            }

            AuditLog::log(
                'create_hotspot_user',
                'Router',
                $router->id,
                null,
                ['username' => $data['username']],
                "Created Hotspot user {$data['username']} on router {$router->name}"
            );

            return ['success' => true, 'message' => "Hotspot user {$data['username']} created."];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Update an existing Hotspot user on router.
     */
    public function updateUser(Router $router, string $username, array $data): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return ['success' => false, 'error' => $router->last_error ?: 'Router is offline'];
        }

        try {
            $find = $client->comm('/ip/hotspot/user/print', ['?name='.$username]);
            $id = $find['data'][0]['.id'] ?? null;

            if (! $id) {
                return ['success' => false, 'error' => "Hotspot user '{$username}' not found on router."];
            }

            $params = ['=.id='.$id];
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

            $res = $client->comm('/ip/hotspot/user/set', $params);
            if (isset($res['!trap'])) {
                $err = $res['!trap'][0]['message'] ?? 'Failed to update hotspot user.';

                return ['success' => false, 'error' => $err];
            }

            if (! empty($data['disabled'])) {
                $this->disconnectUser($router, $username);
            }

            AuditLog::log(
                'update_hotspot_user',
                'Router',
                $router->id,
                null,
                ['username' => $username, 'profile' => $data['profile'] ?? null, 'disabled' => $data['disabled'] ?? null],
                "Updated Hotspot user {$username} on router {$router->name}"
            );

            return ['success' => true, 'message' => "Hotspot user {$username} updated."];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Enable/disable Hotspot user.
     */
    public function toggleUser(Router $router, string $username, bool $enable): array
    {
        $res = $this->updateUser($router, $username, ['disabled' => ! $enable]);
        if ($res['success']) {
            AuditLog::log(
                $enable ? 'enable_hotspot_user' : 'disable_hotspot_user',
                'Router',
                $router->id,
                null,
                ['username' => $username, 'enabled' => $enable],
                ($enable ? 'Enabled' : 'Disabled')." Hotspot user for {$username} on router {$router->name}"
            );
        }

        return $res;
    }

    /**
     * Disconnect active Hotspot session.
     */
    public function disconnectUser(Router $router, string $username): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return ['success' => false, 'error' => $router->last_error ?: 'Router is offline'];
        }

        try {
            $find = $client->comm('/ip/hotspot/active/print', ['?user='.$username]);
            $sessions = $find['data'] ?? [];

            if (empty($sessions)) {
                return ['success' => true, 'message' => "No active hotspot session found for {$username}."];
            }

            foreach ($sessions as $session) {
                if (isset($session['.id'])) {
                    $client->comm('/ip/hotspot/active/remove', ['=.id='.$session['.id']]);
                }
            }

            AuditLog::log(
                'disconnect_hotspot_session',
                'Router',
                $router->id,
                null,
                ['username' => $username],
                "Disconnected active Hotspot session for {$username} on router {$router->name}"
            );

            return ['success' => true, 'message' => "Disconnected active session for {$username}."];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get Hotspot user profiles from router.
     */
    public function getProfiles(Router $router): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return ['default'];
        }

        try {
            $res = $client->comm('/ip/hotspot/user/profile/print');
            $data = $res['data'] ?? [];
            $profiles = [];
            foreach ($data as $item) {
                if (! empty($item['name'])) {
                    $profiles[] = $item['name'];
                }
            }

            return ! empty($profiles) ? $profiles : ['default'];
        } catch (\Throwable $e) {
            return ['default'];
        }
    }
}
