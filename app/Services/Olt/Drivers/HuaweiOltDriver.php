<?php

namespace App\Services\Olt\Drivers;

class HuaweiOltDriver extends BaseOltDriver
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
                'message' => $this->lastError ?: 'Huawei SmartAX OLT unreachable at '.$this->olt?->ip_address,
                'details' => null,
            ];
        }

        return [
            'success' => true,
            'status' => 'online',
            'message' => 'Connected successfully to Huawei SmartAX OLT ('.$this->olt->ip_address.')',
            'details' => [
                'vendor' => 'Huawei',
                'model' => $this->olt->model ?: 'SmartAX MA5608T / MA5800',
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

        for ($i = 0; $i < $total; $i++) {
            $ports[] = [
                'port_name' => "GPON 0/1/{$i}",
                'port_index' => $i + 1,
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
