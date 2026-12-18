<?php

namespace App\Services\Olt\Contracts;

use App\Models\Olt;

interface OltDriverInterface
{
    /**
     * Set OLT context.
     */
    public function setOlt(Olt $olt): self;

    /**
     * Establish connection to OLT.
     */
    public function connect(): bool;

    /**
     * Disconnect from OLT.
     */
    public function disconnect(): void;

    /**
     * Test connection and retrieve system summary.
     * Returns: ['success' => bool, 'message' => string, 'details' => ?array]
     */
    public function testConnection(): array;

    /**
     * Retrieve active PON ports.
     * Returns: array of ['port_name' => string, 'port_index' => int, 'status' => string, 'max_onus' => int]
     */
    public function getPonPorts(): array;

    /**
     * Retrieve discovered ONUs.
     */
    public function getOnuList(): array;

    /**
     * Retrieve optical power and telemetry for specific ONU.
     * Returns: ?array ['rx_power' => ?float, 'tx_power' => ?float, 'temperature' => ?float, 'voltage' => ?float, 'distance' => ?int, 'status' => string]
     */
    public function getOnuOpticalInfo(string $onuIdentifier): ?array;

    /**
     * Retrieve normalized live telemetry for an ONU.
     * Returns normalized structure:
     * [
     *     'status' => string, // online, offline, los, disabled, unknown
     *     'fiber_status' => string, // connected, disconnected, los, unknown
     *     'rx_power' => ?float,
     *     'tx_power' => ?float,
     *     'voltage' => ?float,
     *     'temperature' => ?float,
     *     'distance' => ?int,
     *     'uptime' => ?string,
     *     'last_seen' => ?string,
     *     'failure_reason' => ?string,
     *     'supported' => bool,
     * ]
     */
    public function getOnuTelemetry(string $onuIdentifier): array;

    /**
     * Reboot or reset specific ONU if supported.
     */
    public function rebootOnu(string $onuIdentifier): bool;

    /**
     * Retrieve last error string.
     */
    public function getLastError(): ?string;
}
