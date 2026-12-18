<?php

namespace App\Services\Olt;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Onu;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OnuService
{
    public function __construct(
        protected OltConnectionService $oltConnectionService
    ) {}

    /**
     * Assign an ONU to a Customer.
     */
    public function assignToCustomer(Onu $onu, Customer $customer, ?string $ponPort = null): bool
    {
        return DB::transaction(function () use ($onu, $customer, $ponPort) {
            // If this ONU was previously assigned to another customer, clear that customer's link
            if ($onu->customer_id && $onu->customer_id !== $customer->id) {
                Customer::where('id', $onu->customer_id)->update([
                    'onu_id' => null,
                ]);
            }

            // If customer previously had another ONU, clear that ONU's customer_id
            if ($customer->onu_id && $customer->onu_id !== $onu->id) {
                Onu::where('id', $customer->onu_id)->update([
                    'customer_id' => null,
                ]);
            }

            $effectivePon = $ponPort ?: $onu->pon_port_name;

            $onu->update([
                'customer_id' => $customer->id,
                'pon_port_name' => $effectivePon,
                'area_id' => $customer->area_id,
            ]);

            $customer->update([
                'onu_id' => $onu->id,
                'olt_id' => $onu->olt_id,
                'pon_port' => $effectivePon,
            ]);

            AuditLog::record(
                'onu.assigned',
                "Assigned ONU {$onu->serial_number} to customer {$customer->full_name} ({$customer->customer_code})",
                $onu,
                ['customer_id' => $customer->id, 'pon_port' => $effectivePon]
            );

            return true;
        });
    }

    /**
     * Unassign an ONU from its current customer.
     */
    public function unassign(Onu $onu): bool
    {
        return DB::transaction(function () use ($onu) {
            if ($onu->customer_id) {
                Customer::where('id', $onu->customer_id)->update([
                    'onu_id' => null,
                ]);
            }

            $prevCustomerId = $onu->customer_id;

            $onu->update([
                'customer_id' => null,
            ]);

            AuditLog::record(
                'onu.unassigned',
                "Unassigned ONU {$onu->serial_number}",
                $onu,
                ['previous_customer_id' => $prevCustomerId]
            );

            return true;
        });
    }

    /**
     * Refresh optical power metrics from OLT driver.
     */
    public function refreshOpticalInfo(Onu $onu): array
    {
        $onu->loadMissing(['olt', 'ponPort', 'customer']);

        if (! $onu->olt) {
            return [
                'success' => false,
                'message' => 'ONU has no associated OLT.',
            ];
        }

        try {
            $driver = $this->oltConnectionService->getDriver($onu->olt);
            $telemetry = $driver->getOnuTelemetry($onu->serial_number);

            if (! $telemetry['supported'] && empty($telemetry['failure_reason'])) {
                return [
                    'success' => false,
                    'message' => 'No optical telemetry received or device is unreachable.',
                ];
            }

            if ($telemetry['supported']) {
                $onu->update(array_filter([
                    'rx_power' => $telemetry['rx_power'] ?? $onu->rx_power,
                    'tx_power' => $telemetry['tx_power'] ?? $onu->tx_power,
                    'temperature' => $telemetry['temperature'] ?? $onu->temperature,
                    'voltage' => $telemetry['voltage'] ?? $onu->voltage,
                    'distance_meters' => $telemetry['distance'] ?? $onu->distance_meters,
                    'status' => ($telemetry['status'] !== 'unknown') ? $telemetry['status'] : $onu->status,
                    'uptime' => $telemetry['uptime'] ?? $onu->uptime,
                    'last_seen_at' => $telemetry['last_seen'] ? Carbon::parse($telemetry['last_seen']) : ($telemetry['status'] === 'online' ? now() : $onu->last_seen_at),
                ], fn ($val) => $val !== null));
            }

            $diagnosis = $this->diagnoseConnection($telemetry, $onu);

            return [
                'success' => $telemetry['supported'],
                'message' => $telemetry['supported']
                    ? 'Optical telemetry updated successfully.'
                    : ($telemetry['failure_reason'] ?: 'Telemetry is not configured or unsupported for this OLT model.'),
                'data' => $telemetry,
                'diagnosis' => $diagnosis,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to refresh optical metrics: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Retrieve complete live telemetry and connection diagnosis for an ONU.
     */
    public function getLiveTelemetry(Onu $onu): array
    {
        $onu->loadMissing(['olt', 'ponPort', 'customer']);

        $olt = $onu->olt;
        $ponPort = $onu->pon_port_name ?: ($onu->ponPort?->port_name ?: 'Not Assigned');

        if (! $olt) {
            return [
                'success' => false,
                'has_onu' => true,
                'has_olt' => false,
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
                'failure_reason' => 'OLT is not assigned or configured for this ONU.',
                'diagnosis' => [
                    'condition' => 'OLT Not Configured',
                    'severity' => 'warning',
                    'detail' => 'This ONU does not have an active OLT assigned to it.',
                ],
                'is_live' => false,
                'supported' => false,
                'olt_name' => 'Not Configured',
                'olt_vendor' => 'Unknown',
                'olt_model' => 'Unknown',
                'olt_status' => 'unconfigured',
                'pon_port' => $ponPort,
                'onu_name' => $onu->name ?: 'Client Optical Modem',
                'serial_number' => $onu->serial_number,
                'mac_address' => $onu->mac_address ?: 'Not Available',
                'onu_index' => $onu->onu_index,
                'signal_quality' => $onu->signal_quality,
            ];
        }

        try {
            $driver = $this->oltConnectionService->getDriver($olt);
            $telemetry = $driver->getOnuTelemetry($onu->serial_number);

            // Update local ONU record when live data was retrieved
            if ($telemetry['supported'] && ($telemetry['rx_power'] !== null || $telemetry['status'] !== 'unknown')) {
                $onu->update(array_filter([
                    'rx_power' => $telemetry['rx_power'] ?? $onu->rx_power,
                    'tx_power' => $telemetry['tx_power'] ?? $onu->tx_power,
                    'voltage' => $telemetry['voltage'] ?? $onu->voltage,
                    'temperature' => $telemetry['temperature'] ?? $onu->temperature,
                    'distance_meters' => $telemetry['distance'] ?? $onu->distance_meters,
                    'status' => ($telemetry['status'] !== 'unknown') ? $telemetry['status'] : $onu->status,
                    'uptime' => $telemetry['uptime'] ?? $onu->uptime,
                    'last_seen_at' => $telemetry['last_seen'] ? Carbon::parse($telemetry['last_seen']) : ($telemetry['status'] === 'online' ? now() : $onu->last_seen_at),
                ], fn ($val) => $val !== null));
            }

            $diagnosis = $this->diagnoseConnection($telemetry, $onu);

            return [
                'success' => true,
                'has_onu' => true,
                'has_olt' => true,
                'status' => $telemetry['status'] ?? $onu->status ?? 'unknown',
                'fiber_status' => $telemetry['fiber_status'] ?? 'unknown',
                'rx_power' => $telemetry['rx_power'] ?? $onu->rx_power,
                'tx_power' => $telemetry['tx_power'] ?? $onu->tx_power,
                'voltage' => $telemetry['voltage'] ?? $onu->voltage,
                'temperature' => $telemetry['temperature'] ?? $onu->temperature,
                'distance_meters' => $telemetry['distance'] ?? $onu->distance_meters,
                'formatted_distance' => $onu->formatted_distance,
                'uptime' => $telemetry['uptime'] ?? $onu->uptime,
                'last_seen_at' => $onu->last_seen_at,
                'failure_reason' => $telemetry['failure_reason'],
                'diagnosis' => $diagnosis,
                'is_live' => $telemetry['supported'] && empty($telemetry['failure_reason']),
                'supported' => $telemetry['supported'],
                'olt_name' => $olt->name,
                'olt_vendor' => $olt->vendor ?: 'Generic',
                'olt_model' => $olt->model ?: 'Unknown Model',
                'olt_status' => $olt->status ?: 'unknown',
                'pon_port' => $ponPort,
                'onu_name' => $onu->name ?: 'Client Optical Modem',
                'serial_number' => $onu->serial_number,
                'mac_address' => $onu->mac_address ?: 'Not Available',
                'onu_index' => $onu->onu_index,
                'signal_quality' => $onu->signal_quality,
            ];
        } catch (\Throwable $e) {
            Log::warning("ONU telemetry retrieval failed for [{$onu->serial_number}]: ".$e->getMessage());

            return [
                'success' => false,
                'has_onu' => true,
                'has_olt' => true,
                'status' => $onu->status ?? 'offline',
                'fiber_status' => 'unknown',
                'rx_power' => $onu->rx_power,
                'tx_power' => $onu->tx_power,
                'voltage' => $onu->voltage,
                'temperature' => $onu->temperature,
                'distance_meters' => $onu->distance_meters,
                'formatted_distance' => $onu->formatted_distance,
                'uptime' => $onu->uptime,
                'last_seen_at' => $onu->last_seen_at,
                'failure_reason' => 'Communication error: '.$e->getMessage(),
                'diagnosis' => [
                    'condition' => 'OLT Unreachable',
                    'severity' => 'danger',
                    'detail' => 'Unable to establish communication with OLT: '.$e->getMessage(),
                ],
                'is_live' => false,
                'supported' => false,
                'olt_name' => $olt->name,
                'olt_vendor' => $olt->vendor ?: 'Generic',
                'olt_model' => $olt->model ?: 'Unknown Model',
                'olt_status' => $olt->status ?: 'offline',
                'pon_port' => $ponPort,
                'onu_name' => $onu->name ?: 'Client Optical Modem',
                'serial_number' => $onu->serial_number,
                'mac_address' => $onu->mac_address ?: 'Not Available',
                'onu_index' => $onu->onu_index,
                'signal_quality' => $onu->signal_quality,
            ];
        }
    }

    /**
     * Derive truthful connection diagnosis based on telemetry and hardware state.
     */
    public function diagnoseConnection(array $telemetry, Onu $onu): array
    {
        $status = strtolower($telemetry['status'] ?? $onu->status ?? 'unknown');
        $fiber = strtolower($telemetry['fiber_status'] ?? 'unknown');
        $failureReason = $telemetry['failure_reason'] ?? null;
        $supported = $telemetry['supported'] ?? true;

        if ($failureReason && (str_contains(strtolower($failureReason), 'unreachable') || str_contains(strtolower($failureReason), 'connection to') || str_contains(strtolower($failureReason), 'failed:') || str_contains(strtolower($failureReason), 'disabled') || str_contains(strtolower($failureReason), 'inactive'))) {
            return [
                'condition' => 'OLT Unreachable',
                'severity' => 'danger',
                'detail' => $failureReason,
            ];
        }

        if (! $supported) {
            return [
                'condition' => 'Unsupported Telemetry',
                'severity' => 'warning',
                'detail' => $failureReason ?: 'Telemetry is not configured or unsupported for this OLT model.',
            ];
        }

        if ($status === 'online' || $fiber === 'connected') {
            return [
                'condition' => 'Online',
                'severity' => 'success',
                'detail' => 'Optical link established and ONU is operational.',
            ];
        }

        if ($status === 'los' || $fiber === 'los') {
            return [
                'condition' => 'LOS / Optical Signal Lost',
                'severity' => 'danger',
                'detail' => $failureReason ?: 'Loss of optical signal detected on client fiber port.',
            ];
        }

        if ($status === 'disabled') {
            return [
                'condition' => 'ONU Disabled',
                'severity' => 'warning',
                'detail' => $failureReason ?: 'ONU administrative status is disabled on OLT.',
            ];
        }

        if ($status === 'deregistered') {
            return [
                'condition' => 'ONU Deregistered',
                'severity' => 'warning',
                'detail' => $failureReason ?: 'ONU has been deregistered from PON port.',
            ];
        }

        if ($fiber === 'disconnected') {
            return [
                'condition' => 'Fiber Disconnected',
                'severity' => 'danger',
                'detail' => $failureReason ?: 'Physical optical fiber link is disconnected.',
            ];
        }

        if ($status === 'offline') {
            return [
                'condition' => 'Offline',
                'severity' => 'danger',
                'detail' => $failureReason ?: 'No detailed failure reason reported by OLT.',
            ];
        }

        return [
            'condition' => 'Unknown',
            'severity' => 'neutral',
            'detail' => $failureReason ?: 'Status could not be determined.',
        ];
    }
}
