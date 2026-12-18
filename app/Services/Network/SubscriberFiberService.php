<?php

namespace App\Services\Network;

use App\Models\Customer;
use App\Models\EquipmentAssignment;
use App\Models\Installation;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Pop;
use App\Models\Router;
use App\Services\Olt\OnuService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SubscriberFiberService
{
    public function __construct(
        protected OnuService $onuService
    ) {}

    /**
     * Resolve unified, production-grade ONU / OLT / Customer Router-CPE details.
     *
     * @return array<string, mixed>
     */
    public function getFiberDetails(
        ?Customer $customer,
        ?Router $coreRouter = null,
        ?string $pppoeUsername = null,
        ?array $pppoeSession = null
    ): array {
        // 1. Resolve Subscriber Identity
        $pppoeUsername = $pppoeUsername ?: $customer?->pppoe_username;
        $coreRouter = $coreRouter ?: $customer?->router;

        // 2. Resolve ONU Model
        $onu = $customer ? $customer->assigned_onu : null;
        if (! $onu && $pppoeUsername) {
            $customerQuery = Customer::query();
            if ($coreRouter && $coreRouter->tenant_id) {
                $customerQuery->where('tenant_id', $coreRouter->tenant_id);
            }
            $matchedCustomer = ($coreRouter ? $coreRouter->customers()->where('pppoe_username', $pppoeUsername)->first() : null)
                ?: $customerQuery->where('pppoe_username', $pppoeUsername)->first();
            if ($matchedCustomer) {
                if (! $coreRouter || ! $coreRouter->tenant_id || $matchedCustomer->tenant_id === $coreRouter->tenant_id) {
                    $customer = $matchedCustomer;
                    $onu = $customer->assigned_onu;
                    $coreRouter = $coreRouter ?: $customer->router;
                }
            }
        }

        // 3. Resolve OLT Model & PON Port
        $olt = $onu?->olt ?: $customer?->olt;
        $ponPortName = $onu?->pon_port_name ?: ($onu?->ponPort?->port_name ?: ($customer?->pon_port ?: null));
        $pop = $olt?->pop ?: ($olt ? Pop::where('olt_id', $olt->id)->first() : null);

        // 4. Resolve Live ONU Telemetry
        $onuTelemetry = null;
        if ($onu) {
            try {
                $onuTelemetry = $this->onuService->getLiveTelemetry($onu);
            } catch (\Throwable $e) {
                Log::warning("SubscriberFiberService: Live ONU telemetry failed for [{$onu->serial_number}]: {$e->getMessage()}");
                $onuTelemetry = [
                    'success' => false,
                    'has_onu' => true,
                    'has_olt' => (bool) $olt,
                    'status' => $onu->status ?: 'offline',
                    'fiber_status' => 'unknown',
                    'rx_power' => $onu->rx_power,
                    'tx_power' => $onu->tx_power,
                    'voltage' => $onu->voltage,
                    'temperature' => $onu->temperature,
                    'distance_meters' => $onu->distance_meters,
                    'formatted_distance' => $onu->formatted_distance,
                    'uptime' => $onu->uptime,
                    'last_seen_at' => $onu->last_seen_at,
                    'failure_reason' => $e->getMessage(),
                    'diagnosis' => [
                        'condition' => 'OLT Unreachable',
                        'severity' => 'danger',
                        'detail' => 'Unable to establish communication with OLT: '.$e->getMessage(),
                    ],
                    'is_live' => false,
                    'supported' => false,
                    'olt_name' => $olt?->name ?? 'Not Assigned',
                    'olt_vendor' => $olt?->vendor ?? 'Generic',
                    'olt_model' => $olt?->model ?? 'Unknown',
                    'olt_status' => $olt?->status ?? 'unknown',
                    'pon_port' => $ponPortName ?: 'Not Assigned',
                    'onu_name' => $onu->name ?: 'Client Optical Modem',
                    'serial_number' => $onu->serial_number,
                    'mac_address' => $onu->mac_address ?: 'Not Available',
                    'onu_index' => $onu->onu_index,
                    'signal_quality' => $onu->signal_quality,
                ];
            }
        }

        // 5. Resolve Customer Router / CPE Assignment
        $cpeAssignment = $customer ? $this->resolveCustomerRouterAssignment($customer) : null;

        // 6. Parse Hardware Board / Slot / Port from PON interface name
        $boardSlotPort = $this->parseBoardSlotPort($ponPortName);

        // 7. Normalize Sub-Objects
        $oltData = $this->normalizeOltData($olt, $pop, $ponPortName, $boardSlotPort, $onuTelemetry);
        $onuData = $this->normalizeOnuData($onu, $olt, $ponPortName, $boardSlotPort, $onuTelemetry);
        $cpeData = $this->normalizeCpeData($cpeAssignment, $customer);
        $coreRouterData = $this->normalizeCoreRouterData($coreRouter);
        $pppoeData = $this->normalizePppoeData($pppoeUsername, $pppoeSession, $customer);

        // 8. Build Truthful Visual Topology
        $topology = $this->buildTopology($oltData, $onuData, $cpeData, $pppoeData, $coreRouterData);

        return [
            'has_customer' => $customer !== null,
            'customer' => $customer,
            'is_configured' => ($olt !== null || $onu !== null || $cpeAssignment !== null),
            'has_olt' => $oltData['configured'],
            'has_onu' => $onuData['configured'],
            'has_cpe' => $cpeData['configured'],
            'olt' => $oltData,
            'onu' => $onuData,
            'cpe' => $cpeData,
            'core_router' => $coreRouterData,
            'pppoe' => $pppoeData,
            'topology' => $topology,
            'quick_summary' => $this->buildQuickSummary($oltData, $onuData, $cpeData),
        ];
    }

    /**
     * Alias for getFiberDetails to support convenient customer overview calls.
     */
    public function getCustomerFiberOverview(Customer $customer): array
    {
        return $this->getFiberDetails($customer);
    }

    /**
     * Resolve Customer Router / CPE equipment assignment from inventory records.
     */
    protected function resolveCustomerRouterAssignment(Customer $customer): ?EquipmentAssignment
    {
        // Direct assignment on Customer model
        $directAssignment = $customer->equipmentAssignments()
            ->whereIn('status', ['active', 'assigned'])
            ->whereHas('item', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereRaw('LOWER(category) LIKE ?', ['%router%'])
                        ->orWhereRaw('LOWER(category) LIKE ?', ['%cpe%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%router%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%cpe%']);
                });
            })
            ->with(['item', 'device'])
            ->latest('id')
            ->first();

        if ($directAssignment) {
            return $directAssignment;
        }

        // Assignment via customer's field installation orders
        $installationIds = $customer->installations()->pluck('id');
        if ($installationIds->isEmpty()) {
            return null;
        }

        return EquipmentAssignment::where('assignee_type', Installation::class)
            ->whereIn('assignee_id', $installationIds)
            ->whereIn('status', ['active', 'assigned'])
            ->whereHas('item', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereRaw('LOWER(category) LIKE ?', ['%router%'])
                        ->orWhereRaw('LOWER(category) LIKE ?', ['%cpe%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%router%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%cpe%']);
                });
            })
            ->with(['item', 'device'])
            ->latest('id')
            ->first();
    }

    /**
     * Parse Board, Slot, and Port components from a PON interface identifier.
     *
     * @return array{board: ?string, slot: ?string, port: ?string, interface: ?string}
     */
    protected function parseBoardSlotPort(?string $ponPortName): array
    {
        if (empty($ponPortName)) {
            return ['board' => null, 'slot' => null, 'port' => null, 'interface' => null];
        }

        // Format: GPON 0/1/2 or EPON0/1/2 or 0/1/2
        if (preg_match('/(\d+)\/(\d+)\/(\d+)/', $ponPortName, $matches)) {
            return [
                'board' => $matches[1],
                'slot' => $matches[2],
                'port' => $matches[3],
                'interface' => $ponPortName,
            ];
        }

        // Format: 0/1 or PON 1 or EPON0/1
        if (preg_match('/(\d+)\/(\d+)/', $ponPortName, $matches)) {
            return [
                'board' => null,
                'slot' => $matches[1],
                'port' => $matches[2],
                'interface' => $ponPortName,
            ];
        }

        if (preg_match('/(\d+)/', $ponPortName, $matches)) {
            return [
                'board' => null,
                'slot' => null,
                'port' => $matches[1],
                'interface' => $ponPortName,
            ];
        }

        return [
            'board' => null,
            'slot' => null,
            'port' => null,
            'interface' => $ponPortName,
        ];
    }

    /**
     * Normalize OLT technical and summary data.
     *
     * @return array<string, mixed>
     */
    protected function normalizeOltData(
        ?Olt $olt,
        ?Pop $pop,
        ?string $ponPortName,
        array $boardSlotPort,
        ?array $onuTelemetry
    ): array {
        if (! $olt) {
            return [
                'configured' => false,
                'instance' => null,
                'id' => null,
                'name' => 'Not Configured',
                'vendor' => 'Not Configured',
                'model' => 'Not Configured',
                'ip_address' => 'Not Configured',
                'management_port' => null,
                'protocol' => null,
                'location' => 'Not Configured',
                'pop' => 'Not Configured',
                'pop_name' => 'Not Configured',
                'pop_code' => '—',
                'status' => 'not_configured',
                'status_label' => 'Not Configured',
                'status_badge' => 'badge-neutral',
                'board' => '—',
                'slot' => '—',
                'pon_port' => 'Not Configured',
                'port_number' => '—',
                'interface' => '—',
                'board_slot_port' => ['board' => null, 'slot' => null, 'port' => null, 'interface' => null],
                'total_pons' => 0,
            ];
        }

        // Status determination
        $status = strtolower($olt->status ?: ($olt->is_active ? 'online' : 'offline'));
        if (! empty($onuTelemetry['failure_reason']) && str_contains(strtolower($onuTelemetry['failure_reason']), 'unreachable')) {
            $status = 'unreachable';
        }

        $badge = match ($status) {
            'online' => 'badge-success',
            'unreachable' => 'badge-danger',
            'offline', 'down' => 'badge-danger',
            'maintenance' => 'badge-warning',
            default => 'badge-neutral',
        };

        $statusLabel = match ($status) {
            'online' => 'Online',
            'unreachable' => 'OLT Unreachable',
            'offline', 'down' => 'Offline',
            'maintenance' => 'Maintenance',
            default => ucfirst($status),
        };

        $location = $olt->location ?: ($pop?->location ?: ($olt->area?->name ?: 'No Location Recorded'));
        $popName = $pop?->name ?: ($olt->location ?: 'No POP Assigned');

        return [
            'configured' => true,
            'instance' => $olt,
            'id' => $olt->id,
            'name' => $olt->name,
            'vendor' => $olt->vendor ?: 'Generic',
            'model' => $olt->model ?: 'Generic OLT',
            'ip_address' => $olt->ip_address,
            'management_port' => $olt->management_port ?: 23,
            'protocol' => strtoupper((string) ($olt->protocol ?: 'SNMP')),
            'location' => $location,
            'pop' => $popName,
            'pop_name' => $popName,
            'pop_code' => $pop?->code ?: '—',
            'status' => $status,
            'status_label' => $statusLabel,
            'status_badge' => $badge,
            'board' => $boardSlotPort['board'] ?: '—',
            'slot' => $boardSlotPort['slot'] ?: '—',
            'pon_port' => $ponPortName ?: 'Not Assigned',
            'port_number' => $boardSlotPort['port'] ?: '—',
            'interface' => $ponPortName ?: '—',
            'board_slot_port' => $boardSlotPort,
            'total_pons' => $olt->total_pons ?: 8,
        ];
    }

    /**
     * Normalize ONU / ONT technical and summary data.
     *
     * @return array<string, mixed>
     */
    protected function normalizeOnuData(
        ?Onu $onu,
        ?Olt $olt,
        ?string $ponPortName,
        array $boardSlotPort,
        ?array $onuTelemetry
    ): array {
        if (! $onu) {
            return [
                'configured' => false,
                'instance' => null,
                'id' => null,
                'name' => 'Not Configured',
                'serial_number' => 'Not Configured',
                'onu_index' => null,
                'loid' => 'Not Configured',
                'mac_address' => 'Not Configured',
                'vendor' => 'Not Configured',
                'model' => 'Not Configured',
                'firmware_version' => '—',
                'pon_interface' => 'Not Configured',
                'board_slot_port' => '—',
                'status' => 'not_configured',
                'status_label' => 'Not Configured',
                'status_badge' => 'badge-neutral',
                'registration_status' => 'Not Registered',
                'operational_status' => 'Not Configured',
                'last_seen_at' => null,
                'last_seen_formatted' => 'Never',
                'uptime' => 'No Data Available',
                'distance_meters' => null,
                'formatted_distance' => 'No Data Available',
                'rx_power' => null,
                'tx_power' => null,
                'temperature' => null,
                'voltage' => null,
                'bias_current' => null,
                'signal_quality' => 'No Data',
                'is_live' => false,
                'telemetry_supported' => false,
                'telemetry_error' => 'No ONU hardware assigned to this subscriber.',
                'diagnosis' => [
                    'condition' => 'Not Configured',
                    'severity' => 'neutral',
                    'detail' => 'No Optical Network Unit (ONU/ONT) is bound to this subscriber line.',
                ],
                'notes' => null,
            ];
        }

        $status = strtolower($onuTelemetry['status'] ?? $onu->status ?? 'offline');
        $diag = $onuTelemetry['diagnosis'] ?? [
            'condition' => ucfirst($status),
            'severity' => ($status === 'online' ? 'success' : 'danger'),
            'detail' => 'Status derived from stored database profile.',
        ];

        $statusBadge = match ($status) {
            'online' => 'badge-success',
            'los', 'offline' => 'badge-danger',
            'disabled', 'warning' => 'badge-warning',
            default => 'badge-neutral',
        };

        $statusLabel = match ($status) {
            'online' => 'Online',
            'los' => 'LOS (Optical Loss)',
            'offline' => 'Offline',
            'disabled' => 'Disabled',
            'unreachable' => 'OLT Unreachable',
            default => ucfirst($status),
        };

        $registrationStatus = match ($status) {
            'online' => 'Registered & Active',
            'disabled' => 'Administratively Disabled',
            'los' => 'Link Down (Optical Loss)',
            'deregistered' => 'Deregistered from PON',
            'offline' => 'Unregistered / Offline',
            default => ucfirst($status),
        };

        $lastSeen = $onu->last_seen_at;
        $lastSeenFormatted = $lastSeen ? Carbon::parse($lastSeen)->format('d M Y, h:i A') : 'Never';

        $rxPower = $onuTelemetry['rx_power'] ?? $onu->rx_power;
        $txPower = $onuTelemetry['tx_power'] ?? $onu->tx_power;
        $voltage = $onuTelemetry['voltage'] ?? $onu->voltage;
        $temp = $onuTelemetry['temperature'] ?? $onu->temperature;
        $distance = $onuTelemetry['formatted_distance'] ?? ($onu->formatted_distance ?: 'No Data Available');

        $bsp = ($boardSlotPort['board'] !== null && $boardSlotPort['slot'] !== null && $boardSlotPort['port'] !== null)
            ? "{$boardSlotPort['board']}/{$boardSlotPort['slot']}/{$boardSlotPort['port']}"
            : ($ponPortName ?: '—');

        $parsedLoid = null;
        if (! empty($onu->notes) && preg_match('/LOID:\s*([^\r\n,;]+)/i', $onu->notes, $loidMatches)) {
            $parsedLoid = trim($loidMatches[1]);
        }
        $resolvedLoid = $parsedLoid ?: ($onu->onu_index ? ('ID: '.$onu->onu_index) : ($onu->serial_number ?: '—'));

        return [
            'configured' => true,
            'instance' => $onu,
            'id' => $onu->id,
            'name' => $onu->name ?: 'Client Optical Modem',
            'serial_number' => $onu->serial_number,
            'onu_index' => $onu->onu_index,
            'onu_id' => $onu->onu_index,
            'loid' => $resolvedLoid,
            'mac_address' => $onu->mac_address ?: 'Not Available',
            'vendor' => $onu->brand ?: ($onuTelemetry['olt_vendor'] ?? 'Generic'),
            'model' => $onu->model ?: 'Generic ONT',
            'firmware_version' => $onu->firmware_version ?: '—',
            'pon_interface' => $ponPortName ?: 'Not Assigned',
            'board_slot_port' => $bsp,
            'status' => $status,
            'status_label' => $statusLabel,
            'status_badge' => $statusBadge,
            'registration_status' => $registrationStatus,
            'operational_status' => ucfirst($status),
            'last_seen_at' => $lastSeen,
            'last_seen_formatted' => $lastSeenFormatted,
            'uptime' => $onuTelemetry['uptime'] ?? ($onu->uptime ?: 'No Data Available'),
            'distance_meters' => $onuTelemetry['distance_meters'] ?? $onu->distance_meters,
            'formatted_distance' => $distance,
            'rx_power' => $rxPower !== null ? (float) $rxPower : null,
            'tx_power' => $txPower !== null ? (float) $txPower : null,
            'temperature' => $temp !== null ? (float) $temp : null,
            'voltage' => $voltage !== null ? (float) $voltage : null,
            'bias_current' => null, // Only show if real integration driver provides it
            'signal_quality' => $onu->signal_quality,
            'is_live' => (bool) ($onuTelemetry['is_live'] ?? false),
            'telemetry_supported' => (bool) ($onuTelemetry['supported'] ?? false),
            'telemetry_error' => $onuTelemetry['failure_reason'] ?? null,
            'diagnosis' => $diag,
            'notes' => $onu->notes,
        ];
    }

    /**
     * Normalize Customer Router / CPE data.
     * Ensures ISP Core MikroTik is NEVER mixed or confused with Customer CPE.
     *
     * @return array<string, mixed>
     */
    protected function normalizeCpeData(?EquipmentAssignment $assignment, ?Customer $customer): array
    {
        if (! $assignment) {
            return [
                'configured' => false,
                'instance' => null,
                'device_name' => 'Not Configured',
                'device_type' => 'Not Configured',
                'brand' => 'Not Configured',
                'model' => 'Not Configured',
                'serial_number' => 'Not Configured',
                'wan_mac' => '—',
                'lan_mac' => '—',
                'wan_ip' => '—',
                'lan_ip' => '—',
                'management_ip' => '—',
                'wifi_ssid' => '—',
                'connection_type' => $customer?->connection_type ? strtoupper($customer->connection_type) : 'PPPoE',
                'installation_location' => $customer?->installation_address ?: ($customer?->area?->name ?: '—'),
                'status' => 'not_configured',
                'status_label' => 'Not Configured',
                'status_badge' => 'badge-neutral',
                'notes' => null,
            ];
        }

        $item = $assignment->item;
        $device = $assignment->device;

        // Parse possible WiFi SSID from assignment notes
        $wifiSsid = '—';
        if (! empty($assignment->notes) && preg_match('/SSID:\s*([^\r\n,;]+)/i', $assignment->notes, $matches)) {
            $wifiSsid = trim($matches[1]);
        } elseif (! empty($customer?->notes) && preg_match('/SSID:\s*([^\r\n,;]+)/i', $customer->notes, $matches)) {
            $wifiSsid = trim($matches[1]);
        }

        $wanMac = $assignment->mac_address
            ?: ($device?->mac_address ?: ($customer?->mac_address ?: '—'));

        $wanIp = $customer?->ip_address ?: '—';
        $managementIp = $customer?->ip_address ?: '—';
        $lanIp = '—';
        if (! empty($assignment->notes) && preg_match('/(?:LAN\s*IP|Mgmt\s*IP|IP):\s*([0-9a-f.:]+)/i', $assignment->notes, $ipMatches)) {
            $managementIp = trim($ipMatches[1]);
            $lanIp = trim($ipMatches[1]);
        } elseif (! empty($customer?->notes) && preg_match('/(?:LAN\s*IP|Mgmt\s*IP|IP):\s*([0-9a-f.:]+)/i', $customer->notes, $ipMatches)) {
            $managementIp = trim($ipMatches[1]);
            $lanIp = trim($ipMatches[1]);
        }

        $status = strtolower($assignment->status ?: 'active');
        $statusBadge = match ($status) {
            'active' => 'badge-success',
            'damaged' => 'badge-danger',
            'returned' => 'badge-warning',
            default => 'badge-neutral',
        };

        return [
            'configured' => true,
            'instance' => $assignment,
            'device_name' => $item?->name ?: 'Customer WiFi Router',
            'device_type' => $item?->category ?: 'Customer Router / CPE',
            'brand' => $item?->brand ?: '—',
            'model' => $item?->model ?: '—',
            'serial_number' => $assignment->serial_number ?: ($device?->serial_number ?: '—'),
            'wan_mac' => $wanMac,
            'lan_mac' => $lanIp !== '—' ? '—' : '—',
            'wan_ip' => $wanIp,
            'lan_ip' => $lanIp,
            'management_ip' => $managementIp,
            'wifi_ssid' => $wifiSsid,
            'connection_type' => $customer?->connection_type ? strtoupper($customer->connection_type) : 'PPPoE',
            'installation_location' => $customer?->installation_address ?: ($customer?->area?->name ?: '—'),
            'status' => $status,
            'status_label' => ucfirst($status),
            'status_badge' => $statusBadge,
            'notes' => $assignment->notes,
        ];
    }

    /**
     * Normalize ISP / Core MikroTik router data.
     *
     * @return array<string, mixed>
     */
    protected function normalizeCoreRouterData(?Router $router): array
    {
        if (! $router) {
            return [
                'configured' => false,
                'instance' => null,
                'id' => null,
                'name' => 'Not Configured',
                'label' => 'ISP / Core MikroTik',
                'ip_address' => 'Not Configured',
                'board_name' => '—',
                'ros_version' => '—',
                'status' => 'not_configured',
                'status_label' => 'Not Configured',
                'status_badge' => 'badge-neutral',
                'is_core' => true,
            ];
        }

        $isOnline = $router->isOnline();
        $status = $isOnline ? 'online' : ($router->status ?: 'offline');

        return [
            'configured' => true,
            'instance' => $router,
            'id' => $router->id,
            'name' => $router->name,
            'label' => 'ISP / Core MikroTik',
            'ip_address' => $router->ip_address,
            'board_name' => $router->board_name ?: 'RouterOS Gateway',
            'ros_version' => $router->ros_version ?: '—',
            'status' => $status,
            'status_label' => $isOnline ? 'Online' : ucfirst($status),
            'status_badge' => $isOnline ? 'badge-success' : 'badge-danger',
            'is_core' => true,
        ];
    }

    /**
     * Normalize PPPoE subscriber and session data.
     *
     * @return array<string, mixed>
     */
    protected function normalizePppoeData(?string $username, ?array $session, ?Customer $customer): array
    {
        $hasUsername = ! empty($username);
        $isOnline = ! empty($session);

        return [
            'configured' => $hasUsername,
            'username' => $username ?: 'Not Configured',
            'is_online' => $isOnline,
            'status' => $isOnline ? 'online' : ($hasUsername ? 'offline' : 'not_configured'),
            'status_label' => $isOnline ? 'Active Session' : ($hasUsername ? 'Offline Secret' : 'Not Configured'),
            'status_badge' => $isOnline ? 'badge-success' : ($hasUsername ? 'badge-neutral' : 'badge-neutral'),
            'uptime' => $session['uptime'] ?? null,
            'ip' => $session['address'] ?? ($customer?->ip_address ?? null),
            'mac' => $session['caller_id'] ?? ($customer?->mac_address ?? null),
        ];
    }

    /**
     * Build the end-to-end visual network topology nodes.
     *
     * [ OLT ] → [ PON ] → [ ONU ] → [ CPE Router ] → [ PPPoE ] → [ ISP Core MikroTik ]
     *
     * @return array<int, array{type: string, label: string, name: string, identifier: string, status: string, status_color: string, link: ?string}>
     */
    protected function buildTopology(
        array $olt,
        array $onu,
        array $cpe,
        array $pppoe,
        array $coreRouter
    ): array {
        // Node 1: OLT
        $oltColor = match ($olt['status']) {
            'online' => 'green',
            'offline', 'down', 'unreachable' => 'red',
            default => 'gray',
        };
        $oltLink = ($olt['configured'] && $olt['instance']) ? route('admin.olt.show', $olt['instance']) : null;

        // Node 2: PON Port
        $ponColor = match ($olt['status']) {
            'online' => ($olt['pon_port'] !== 'Not Configured' && $olt['pon_port'] !== 'Not Assigned') ? 'green' : 'gray',
            'offline', 'down', 'unreachable' => 'red',
            default => 'gray',
        };

        // Node 3: ONU / ONT
        $onuColor = match ($onu['status']) {
            'online' => 'green',
            'los', 'offline' => 'red',
            'disabled', 'warning' => 'red',
            default => 'gray',
        };
        $onuLink = ($onu['configured'] && $onu['instance']) ? route('admin.onus.show', $onu['instance']) : null;

        // Node 4: Customer CPE Router
        $cpeColor = match ($cpe['status']) {
            'active' => 'green',
            'damaged', 'returned' => 'red',
            default => 'gray',
        };

        // Node 5: PPPoE Subscriber
        $pppoeColor = match ($pppoe['status']) {
            'online' => 'green',
            'offline' => 'red',
            default => 'gray',
        };

        // Node 6: ISP Core MikroTik
        $coreColor = match ($coreRouter['status']) {
            'online' => 'green',
            'offline' => 'red',
            default => 'gray',
        };
        $coreLink = ($coreRouter['configured'] && $coreRouter['instance']) ? route('admin.routers.show', $coreRouter['instance']) : null;

        return [
            [
                'type' => 'olt',
                'label' => 'OLT',
                'name' => $olt['name'],
                'identifier' => $olt['configured'] ? ($olt['vendor'].' '.$olt['name']) : 'Not Configured',
                'status' => $olt['status_label'],
                'status_color' => $oltColor,
                'link' => $oltLink,
            ],
            [
                'type' => 'pon',
                'label' => 'PON Port',
                'name' => $olt['pon_port'],
                'identifier' => $olt['pon_port'],
                'status' => ($olt['pon_port'] !== 'Not Configured' && $olt['pon_port'] !== 'Not Assigned') ? 'Configured' : 'Not Configured',
                'status_color' => $ponColor,
                'link' => null,
            ],
            [
                'type' => 'onu',
                'label' => 'ONU / ONT',
                'name' => $onu['name'],
                'identifier' => $onu['configured'] ? ($onu['serial_number'].($onu['onu_index'] ? ' #'.$onu['onu_index'] : '')) : 'Not Configured',
                'status' => $onu['status_label'],
                'status_color' => $onuColor,
                'link' => $onuLink,
            ],
            [
                'type' => 'cpe',
                'label' => 'Customer CPE',
                'name' => $cpe['device_name'],
                'identifier' => $cpe['configured'] ? ($cpe['brand'].' '.$cpe['model']) : 'Not Configured',
                'status' => $cpe['status_label'],
                'status_color' => $cpeColor,
                'link' => null,
            ],
            [
                'type' => 'pppoe',
                'label' => 'PPPoE Subscriber',
                'name' => $pppoe['username'],
                'identifier' => $pppoe['username'],
                'status' => $pppoe['status_label'],
                'status_color' => $pppoeColor,
                'link' => null,
            ],
            [
                'type' => 'core_mikrotik',
                'label' => 'ISP / Core MikroTik',
                'name' => $coreRouter['name'],
                'identifier' => $coreRouter['name'],
                'status' => $coreRouter['status_label'],
                'status_color' => $coreColor,
                'link' => $coreLink,
            ],
        ];
    }

    /**
     * Compact 3-item quick summary for Overview or Network sections.
     *
     * @return array{onu_status: string, onu_badge: string, olt_name: string, cpe_name: string}
     */
    protected function buildQuickSummary(array $olt, array $onu, array $cpe): array
    {
        return [
            'onu_status' => $onu['configured'] ? $onu['status_label'] : 'Not Configured',
            'onu_badge' => $onu['configured'] ? $onu['status_badge'] : 'badge-neutral',
            'olt_name' => $olt['configured'] ? $olt['name'] : 'Not Configured',
            'cpe_name' => $cpe['configured'] ? ($cpe['brand'].' '.$cpe['model']) : 'Not Configured',
        ];
    }
}
