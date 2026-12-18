<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenantId = Tenant::where('slug', 'rongdhonu')->value('id');

        // Super Admin
        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@rongdhonu.net'],
            [
                'name' => 'Tarek Rahaman (Super Admin)',
                'username' => 'tarek',
                'phone' => '+880 1711-000001',
                'user_type' => 'super_admin',
                'status' => 'active',
                'tenant_id' => $tenantId,
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $superAdmin->roles()->sync([$superAdminRole->id]);
        }

        // Operational Billing Admin
        $billingStaff = User::updateOrCreate(
            ['email' => 'billing@rongdhonu.net'],
            [
                'name' => 'Billing Accounts Officer',
                'username' => 'billing',
                'phone' => '+880 1711-000002',
                'user_type' => 'staff',
                'status' => 'active',
                'tenant_id' => $tenantId,
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        $staffRole = Role::where('slug', 'staff')->first();
        if ($staffRole) {
            $billingStaff->roles()->sync([$staffRole->id]);
        }

        // Demo Admin (user_type = admin)
        $adminUser = User::updateOrCreate(
            ['email' => 'manager@rongdhonu.net'],
            [
                'name' => 'Operations Manager (Admin)',
                'username' => 'manager',
                'phone' => '+880 1711-000003',
                'user_type' => 'admin',
                'status' => 'active',
                'tenant_id' => $tenantId,
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $adminUser->roles()->sync([$adminRole->id]);
        }

        // Demo Staff (user_type = staff, view-only role)
        $staffUser = User::updateOrCreate(
            ['email' => 'staff@rongdhonu.net'],
            [
                'name' => 'Field Staff (View Only)',
                'username' => 'staff',
                'phone' => '+880 1711-000004',
                'user_type' => 'staff',
                'status' => 'active',
                'tenant_id' => $tenantId,
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        $staffRole = Role::where('slug', 'staff')->first();
        if ($staffRole) {
            $staffUser->roles()->sync([$staffRole->id]);
        }
    }
}
