<?php

namespace Database\Seeders;

use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PlatformTenantSeeder extends Seeder
{
    /**
     * Seed initial Tenant and Platform Owner records.
     */
    public function run(): void
    {
        // 1. Initial canonical Tenant: Rongdhonu.net
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'rongdhonu'],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'Rongdhonu.net',
                'owner_name' => 'Tarek Rahaman',
                'email' => 'info@rongdhonu.net',
                'phone' => '+880 1700-000000',
                'address' => 'Dhaka, Bangladesh',
                'status' => 'active',
                'timezone' => 'Asia/Dhaka',
                'currency' => 'BDT',
                'plan' => 'enterprise',
                'subscription_price' => 0.00,
                'billing_interval' => 'lifetime',
                'subscription_starts_at' => now(),
                'notes' => 'Canonical default tenant preserving original Rongdhonu.net system',
            ]
        );

        // 2. Default Platform Owner
        PlatformUser::firstOrCreate(
            ['email' => 'owner@platform.rongdhonu.net'],
            [
                'name' => 'Platform Super Owner',
                'password' => Hash::make('PlatformOwner2026!'),
                'role' => 'platform_owner',
                'status' => 'active',
            ]
        );

        // 3. Link existing unassigned users to initial tenant
        User::whereNull('tenant_id')->update(['tenant_id' => $tenant->id]);
    }
}
