<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissions = [
            [
                'name' => 'View Recharges',
                'slug' => 'recharge.view',
                'group' => 'billing',
                'description' => 'Can view recharge history and recharge screen',
            ],
            [
                'name' => 'Create Recharge',
                'slug' => 'recharge.create',
                'group' => 'billing',
                'description' => 'Can recharge and renew subscriber validity',
            ],
            [
                'name' => 'Override Recharge Amount',
                'slug' => 'recharge.override_amount',
                'group' => 'billing',
                'description' => 'Can override calculated recharge charge amount',
            ],
            [
                'name' => 'Send Recharge SMS',
                'slug' => 'recharge.send_sms',
                'group' => 'billing',
                'description' => 'Can dispatch recharge confirmation SMS',
            ],
        ];

        foreach ($permissions as $permData) {
            $permission = Permission::firstOrCreate(['slug' => $permData['slug']], $permData);

            // Assign to Super Admin
            $superAdmin = Role::where('slug', 'super-admin')->first();
            if ($superAdmin && ! $superAdmin->permissions()->where('permissions.id', $permission->id)->exists()) {
                $superAdmin->permissions()->attach($permission->id);
            }

            // Assign to Admin
            $admin = Role::where('slug', 'admin')->first();
            if ($admin && ! $admin->permissions()->where('permissions.id', $permission->id)->exists()) {
                $admin->permissions()->attach($permission->id);
            }

            // Assign to Billing Officer
            if (in_array($permData['slug'], ['recharge.view', 'recharge.create', 'recharge.send_sms'])) {
                $billingOfficer = Role::where('slug', 'billing-officer')->first();
                if ($billingOfficer && ! $billingOfficer->permissions()->where('permissions.id', $permission->id)->exists()) {
                    $billingOfficer->permissions()->attach($permission->id);
                }
            }

            // Assign to Staff (View Only)
            if ($permData['slug'] === 'recharge.view') {
                $staff = Role::where('slug', 'staff')->first();
                if ($staff && ! $staff->permissions()->where('permissions.id', $permission->id)->exists()) {
                    $staff->permissions()->attach($permission->id);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $slugs = ['recharge.view', 'recharge.create', 'recharge.override_amount', 'recharge.send_sms'];
        Permission::whereIn('slug', $slugs)->delete();
    }
};
