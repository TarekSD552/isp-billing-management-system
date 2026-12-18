<?php

namespace App\Services\Olt\Drivers;

class ZteOltDriver extends BaseOltDriver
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
                'message' => $this->lastError ?: 'ZTE C300/C320 OLT unreachable at '.$this->olt?->ip_address,
                'details' => null,
            ];
        }

        return [
            'success' => true,
            'status' => 'online',
            'message' => 'Connected successfully to ZTE C300/C320 OLT ('.$this->olt->ip_address.')',
            'details' => [
                'vendor' => 'ZTE',
                'model' => $this->olt->model ?: 'ZXA10 C320',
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
                'port_name' => "gpon-olt_1/1/{$i}",
                'port_index' => $i,
                'status' => 'up',
                'max_onus' => 128,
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
        return null;
    }

    public function rebootOnu(string $onuIdentifier): bool
    {
        return false;
    }
}
