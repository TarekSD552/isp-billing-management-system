<?php

namespace App\Services\Olt;

use App\Models\Olt;
use App\Models\OltPonPort;
use App\Models\Onu;

class OltMonitoringService
{
    /**
     * Get real OLT & ONU dashboard statistics.
     */
    public function getDashboardStats(): array
    {
        $totalOlts = Olt::count();
        if ($totalOlts === 0) {
            return [
                'has_olts' => false,
                'message' => 'No OLT configured.',
                'total_olts' => 0,
                'online_olts' => 0,
                'offline_olts' => 0,
                'total_onus' => 0,
                'online_onus' => 0,
                'offline_onus' => 0,
                'warning_onus' => 0,
                'critical_onus' => 0,
                'total_pons' => 0,
            ];
        }

        $onlineOlts = Olt::where('status', 'online')->count();
        $offlineOlts = Olt::whereIn('status', ['offline', 'error'])->count();

        $totalOnus = Onu::count();
        $onlineOnus = Onu::where('status', 'online')->count();
        $offlineOnus = Onu::where('status', 'offline')->count();

        // Optical power health distributions (real DB-driven)
        $warningOnus = Onu::where('status', 'online')
            ->whereNotNull('rx_power')
            ->where('rx_power', '<=', -27.0)
            ->where('rx_power', '>=', -30.0)
            ->count();

        $criticalOnus = Onu::where('status', 'online')
            ->whereNotNull('rx_power')
            ->where(function ($query) {
                $query->where('rx_power', '<', -30.0)
                    ->orWhere('rx_power', '>', -10.0);
            })
            ->count();

        $totalPons = OltPonPort::count();

        return [
            'has_olts' => true,
            'is_connected' => $onlineOlts > 0,
            'message' => $onlineOlts > 0 ? 'OLT monitoring active' : 'OLT monitoring is not connected.',
            'total_olts' => $totalOlts,
            'online_olts' => $onlineOlts,
            'offline_olts' => $offlineOlts,
            'total_onus' => $totalOnus,
            'online_onus' => $onlineOnus,
            'offline_onus' => $offlineOnus,
            'warning_onus' => $warningOnus,
            'critical_onus' => $criticalOnus,
            'total_pons' => $totalPons,
        ];
    }
}
