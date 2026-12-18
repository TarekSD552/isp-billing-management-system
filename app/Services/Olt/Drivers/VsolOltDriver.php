<?php

namespace App\Services\Olt\Drivers;

class VsolOltDriver extends BaseOltDriver
{
    public function connect(): bool
    {
        if (! $this->olt) {
            $this->lastError = 'No OLT instance provided.';

            return false;
        }

        $port = $this->olt->protocol === 'snmp' ? $this->olt->snmp_port : $this->olt->management_port;
        $this->connected = $this->pingSocket($this->olt->ip_address, $port);

        return $this->connected;
    }

    public function testConnection(): array
    {
        if (! $this->connect()) {
            return [
                'success' => false,
                'status' => 'offline',
                'message' => $this->lastError ?: 'VSOL OLT is unreachable at '.$this->olt?->ip_address,
                'details' => null,
            ];
        }

        return [
            'success' => true,
            'status' => 'online',
            'message' => 'Connected successfully to VSOL OLT ('.$this->olt->ip_address.')',
            'details' => [
                'vendor' => 'VSOL',
                'model' => $this->olt->model ?: 'V1600D Series',
                'protocol' => $this->olt->protocol,
                'port' => $this->olt->protocol === 'snmp' ? $this->olt->snmp_port : $this->olt->management_port,
                'total_pons' => $this->olt->total_pons,
            ],
        ];
    }

    public function getPonPorts(): array
    {
        $ports = [];
        $total = $this->olt->total_pons ?: 8;

        for ($i = 1; $i <= $total; $i++) {
            $ports[] = [
                'port_name' => "EPON0/{$i}",
                'port_index' => $i,
                'status' => 'up',
                'max_onus' => 64,
            ];
        }

        return $ports;
    }

    public function getOnuList(): array
    {
        return [];
    }

    public function getOnuOpticalInfo(string $onuIdentifier): ?array
    {
        // Real driver integration point. When actual hardware is offline, returns null
        return null;
    }

    public function rebootOnu(string $onuIdentifier): bool
    {
        return false;
    }
}
