<?php

namespace App\Services\Olt\Drivers;

use App\Models\Olt;
use App\Services\Olt\Contracts\OltDriverInterface;

abstract class BaseOltDriver implements OltDriverInterface
{
    protected ?Olt $olt = null;

    protected ?string $lastError = null;

    protected bool $connected = false;

    public function setOlt(Olt $olt): self
    {
        $this->olt = $olt;

        return $this;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function disconnect(): void
    {
        $this->connected = false;
    }

    /**
     * Check if host and port are reachable via socket.
     */
    protected function pingSocket(string $host, int $port, int $timeoutSec = 2): bool
    {
        $fp = @fsockopen($host, $port, $errno, $errstr, (float) $timeoutSec);
        if ($fp) {
            fclose($fp);

            return true;
        }

        $this->lastError = "Connection to {$host}:{$port} failed: {$errstr} ({$errno})";

        return false;
    }

    /**
     * Retrieve normalized live telemetry for an ONU.
     */
    public function getOnuTelemetry(string $onuIdentifier): array
    {
        if (! $this->olt) {
            return $this->buildTelemetryResponse(
                status: 'unknown',
                fiberStatus: 'unknown',
                failureReason: 'No OLT instance provided.',
                supported: false
            );
        }

        if (! $this->olt->is_active) {
            return $this->buildTelemetryResponse(
                status: 'offline',
                fiberStatus: 'unknown',
                failureReason: 'OLT is disabled or inactive.',
                supported: false
            );
        }

        // Test connectivity first
        if (! $this->connect()) {
            return $this->buildTelemetryResponse(
                status: 'offline',
                fiberStatus: 'unknown',
                failureReason: 'OLT unreachable: '.($this->lastError ?: 'Connection failed to '.$this->olt->ip_address),
                supported: false
            );
        }

        // Call driver-specific optical info
        $optical = $this->getOnuOpticalInfo($onuIdentifier);

        if ($optical === null) {
            return $this->buildTelemetryResponse(
                status: 'unknown',
                fiberStatus: 'unknown',
                failureReason: 'Telemetry not configured or unsupported for this OLT model ('.($this->olt->vendor ?: 'Generic').').',
                supported: false
            );
        }

        return $this->buildTelemetryResponse(
            status: $optical['status'] ?? 'unknown',
            fiberStatus: $optical['fiber_status'] ?? ($optical['status'] === 'online' ? 'connected' : 'unknown'),
            rxPower: isset($optical['rx_power']) ? (float) $optical['rx_power'] : null,
            txPower: isset($optical['tx_power']) ? (float) $optical['tx_power'] : null,
            voltage: isset($optical['voltage']) ? (float) $optical['voltage'] : null,
            temperature: isset($optical['temperature']) ? (float) $optical['temperature'] : null,
            distance: isset($optical['distance']) ? (int) $optical['distance'] : null,
            uptime: $optical['uptime'] ?? null,
            lastSeen: $optical['last_seen'] ?? null,
            failureReason: $optical['failure_reason'] ?? null,
            supported: true
        );
    }

    /**
     * Build standardized normalized telemetry payload.
     */
    protected function buildTelemetryResponse(
        string $status = 'unknown',
        string $fiberStatus = 'unknown',
        ?float $rxPower = null,
        ?float $txPower = null,
        ?float $voltage = null,
        ?float $temperature = null,
        ?int $distance = null,
        ?string $uptime = null,
        ?string $lastSeen = null,
        ?string $failureReason = null,
        bool $supported = true
    ): array {
        return [
            'status' => $status,
            'fiber_status' => $fiberStatus,
            'rx_power' => $rxPower,
            'tx_power' => $txPower,
            'voltage' => $voltage,
            'temperature' => $temperature,
            'distance' => $distance,
            'uptime' => $uptime,
            'last_seen' => $lastSeen,
            'failure_reason' => $failureReason,
            'supported' => $supported,
        ];
    }
}
