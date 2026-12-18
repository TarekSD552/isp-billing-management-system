<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Package;
use Illuminate\Database\Seeder;

class AreaPackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Areas
        $areas = [
            ['name' => 'Uttara Sector 3 & 4', 'code' => 'UTR-01', 'description' => 'Main fiber POP at Road 5'],
            ['name' => 'Uttara Sector 7 & 9', 'code' => 'UTR-02', 'description' => 'Secondary distribution ring'],
            ['name' => 'Mirpur DOHS', 'code' => 'DOHS-01', 'description' => 'Secure gated optical link'],
            ['name' => 'Gulshan 1 & 2', 'code' => 'GLS-01', 'description' => 'High-bandwidth corporate and residential zone'],
        ];

        foreach ($areas as $area) {
            Area::updateOrCreate(
                ['code' => $area['code']],
                $area
            );
        }

        // Packages
        $packages = [
            [
                'name' => 'Fiber Home Starter',
                'speed_mbps' => 15,
                'price' => 500.00,
                'mikrotik_profile' => '15M-Standard',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => 'Reliable 15 Mbps unlimited optical fiber connection with standard BDIX buffer.',
                'is_active' => true,
            ],
            [
                'name' => 'Fiber Premium Streamer',
                'speed_mbps' => 25,
                'price' => 800.00,
                'mikrotik_profile' => '25M-HighSpeed',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => '25 Mbps high-speed internet, ideal for 4K streaming and work-from-home.',
                'is_active' => true,
            ],
            [
                'name' => 'Fiber Gaming Pro',
                'speed_mbps' => 40,
                'price' => 1200.00,
                'mikrotik_profile' => '40M-Pro',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => '40 Mbps low latency gaming line with dedicated routing paths.',
                'is_active' => true,
            ],
            [
                'name' => 'Corporate Dedicated Fiber',
                'speed_mbps' => 80,
                'price' => 2500.00,
                'mikrotik_profile' => '80M-Corporate',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => '80 Mbps symmetrical duplex with priority support SLA and static IP.',
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            Package::updateOrCreate(
                ['name' => $pkg['name']],
                $pkg
            );
        }
    }
}
