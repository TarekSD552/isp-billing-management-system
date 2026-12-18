<?php

namespace App\Services\Olt;

use App\Models\AuditLog;
use App\Models\Olt;
use App\Models\OltPonPort;
use App\Services\Olt\Contracts\OltDriverInterface;
use App\Services\Olt\Drivers\GenericSnmpOltDriver;
use App\Services\Olt\Drivers\HuaweiOltDriver;
use App\Services\Olt\Drivers\VsolOltDriver;
use App\Services\Olt\Drivers\ZteOltDriver;
use Exception;
use Illuminate\Support\Facades\Log;

class OltConnectionService
{
    /**
     * Resolve the corresponding driver for an OLT.
     */
    public function getDriver(Olt $olt): OltDriverInterface
    {
        $vendor = strtolower(trim($olt->vendor));

        $driver = match (true) {
            str_contains($vendor, 'huawei') => new HuaweiOltDriver,
            str_contains($vendor, 'zte') => new ZteOltDriver,
            str_contains($vendor, 'vsol') || str_contains($vendor, 'v-sol') => new VsolOltDriver,
            default => new GenericSnmpOltDriver,
        };

        return $driver->setOlt($olt);
    }

    /**
     * Test connection to OLT and update status.
     */
    public function testConnection(Olt $olt): array
    {
        if (! $olt->is_active) {
            $olt->update([
                'status' => 'unconfigured',
                'last_checked_at' => now(),
                'last_error' => 'OLT is marked inactive.',
            ]);

            return [
                'success' => false,
                'status' => 'unconfigured',
                'message' => 'OLT is disabled or inactive.',
                'details' => null,
            ];
        }

        try {
            $driver = $this->getDriver($olt);
            $result = $driver->testConnection();

            $olt->update([
                'status' => $result['status'],
                'last_checked_at' => now(),
                'last_error' => $result['success'] ? null : ($result['message'] ?? 'Connection failed'),
            ]);

            AuditLog::record(
                'olt.tested',
                "Tested connection to OLT {$olt->name}: ".($result['success'] ? 'SUCCESS' : 'FAILED'),
                $olt,
                ['status' => $result['status'], 'message' => $result['message']]
            );

            return $result;
        } catch (Exception $e) {
            Log::error("OLT connection test error [{$olt->name}]: ".$e->getMessage());

            $olt->update([
                'status' => 'error',
                'last_checked_at' => now(),
                'last_error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'status' => 'error',
                'message' => 'Connection test error: '.$e->getMessage(),
                'details' => null,
            ];
        }
    }

    /**
     * Synchronize PON ports from driver to database.
     */
    public function syncPonPorts(Olt $olt): int
    {
        $driver = $this->getDriver($olt);
        $ports = $driver->getPonPorts();
        $count = 0;

        foreach ($ports as $portData) {
            OltPonPort::updateOrCreate(
                [
                    'olt_id' => $olt->id,
                    'port_name' => $portData['port_name'],
                ],
                [
                    'port_index' => $portData['port_index'],
                    'status' => $portData['status'] ?? 'up',
                    'max_onus' => $portData['max_onus'] ?? 64,
                ]
            );
            $count++;
        }

        $olt->update(['last_synced_at' => now()]);

        return $count;
    }
}
