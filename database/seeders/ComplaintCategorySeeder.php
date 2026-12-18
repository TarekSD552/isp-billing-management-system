<?php

namespace Database\Seeders;

use App\Models\ComplaintCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ComplaintCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Internet Down', 'description' => 'Complete loss of internet connectivity or optical signal loss'],
            ['name' => 'Slow Speed', 'description' => 'Bandwidth degradation, high latency, or packet drop'],
            ['name' => 'PPPoE Problem', 'description' => 'Authentication failed, invalid credentials, or session loop'],
            ['name' => 'Hotspot Problem', 'description' => 'Login portal not appearing or voucher authentication issues'],
            ['name' => 'ONU Problem', 'description' => 'LOS red light blinking, power outage, or device failure'],
            ['name' => 'Router Problem', 'description' => 'Wi-Fi drop, local gateway unreachable, or reboot loop'],
            ['name' => 'Billing', 'description' => 'Invoice discrepancy, bill generation query, or plan cost'],
            ['name' => 'Payment', 'description' => 'Manual payment pending verification or transaction mismatch'],
            ['name' => 'Installation', 'description' => 'New fiber drop query, relocation, or scheduled setup'],
            ['name' => 'Package', 'description' => 'Bandwidth package upgrade, downgrade, or bandwidth inquiry'],
            ['name' => 'Other', 'description' => 'General technical inquiries or miscellaneous feedback'],
        ];

        foreach ($categories as $cat) {
            ComplaintCategory::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
