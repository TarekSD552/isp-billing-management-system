<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Customers
            ['name' => 'View Customers', 'slug' => 'customers.view', 'group' => 'customers', 'description' => 'Can view customer directory and details'],
            ['name' => 'Create Customers', 'slug' => 'customers.create', 'group' => 'customers', 'description' => 'Can register new customers'],
            ['name' => 'Edit Customers', 'slug' => 'customers.edit', 'group' => 'customers', 'description' => 'Can modify customer information'],
            ['name' => 'Delete Customers', 'slug' => 'customers.delete', 'group' => 'customers', 'description' => 'Can delete customer accounts'],

            // Billing & Payments
            ['name' => 'View Billing', 'slug' => 'billing.view', 'group' => 'billing', 'description' => 'Can view invoices and billing summary'],
            ['name' => 'Generate Bills', 'slug' => 'billing.create', 'group' => 'billing', 'description' => 'Can generate monthly subscriber bills'],
            ['name' => 'Verify Payments', 'slug' => 'billing.verify_payment', 'group' => 'billing', 'description' => 'Can approve or reject manual payments'],
            ['name' => 'Delete Bills', 'slug' => 'billing.delete', 'group' => 'billing', 'description' => 'Can void bills or payments'],
            ['name' => 'View Recharges', 'slug' => 'recharge.view', 'group' => 'billing', 'description' => 'Can view recharge history and recharge screen'],
            ['name' => 'Create Recharge', 'slug' => 'recharge.create', 'group' => 'billing', 'description' => 'Can recharge and renew subscriber validity'],
            ['name' => 'Override Recharge Amount', 'slug' => 'recharge.override_amount', 'group' => 'billing', 'description' => 'Can override calculated recharge charge amount'],
            ['name' => 'Send Recharge SMS', 'slug' => 'recharge.send_sms', 'group' => 'billing', 'description' => 'Can dispatch recharge confirmation SMS'],
            ['name' => 'View Finance', 'slug' => 'finance.view', 'group' => 'finance', 'description' => 'Can view income, expense ledgers and financial summary'],
            ['name' => 'Manage Finance', 'slug' => 'finance.manage', 'group' => 'finance', 'description' => 'Can record expenses and non-subscription income'],

            // Packages & Areas
            ['name' => 'Manage Packages', 'slug' => 'packages.manage', 'group' => 'packages', 'description' => 'Can create and edit internet packages'],
            ['name' => 'Manage Areas', 'slug' => 'areas.manage', 'group' => 'areas', 'description' => 'Can manage network coverage zones'],

            // Network & MikroTik
            ['name' => 'View Network', 'slug' => 'network.view', 'group' => 'network', 'description' => 'Can view MikroTik routers and traffic'],
            ['name' => 'Control Network', 'slug' => 'network.manage', 'group' => 'network', 'description' => 'Can disconnect, enable, or disable PPPoE users'],
            ['name' => 'Reboot Router', 'slug' => 'network.reboot', 'group' => 'network', 'description' => 'Can trigger router reboots'],

            // OLT & Fiber
            ['name' => 'Manage OLT/ONU', 'slug' => 'olt.manage', 'group' => 'olt', 'description' => 'Can manage OLT, PON, and optical signal status'],

            // Inventory & Operations
            ['name' => 'Manage Inventory', 'slug' => 'inventory.manage', 'group' => 'inventory', 'description' => 'Can track equipment and stock'],
            ['name' => 'Manage Complaints', 'slug' => 'tickets.manage', 'group' => 'tickets', 'description' => 'Can assign and resolve customer complaints'],
            ['name' => 'Manage Installations', 'slug' => 'installations.manage', 'group' => 'installations', 'description' => 'Can schedule, assign, and complete installations'],
            ['name' => 'Manage Technicians', 'slug' => 'technicians.manage', 'group' => 'technicians', 'description' => 'Can manage field technician accounts and workload'],

            // System & Reports
            ['name' => 'Manage Settings', 'slug' => 'settings.manage', 'group' => 'settings', 'description' => 'Can alter ISP settings and branding'],
            ['name' => 'View Banners', 'slug' => 'banners.view', 'group' => 'settings', 'description' => 'Can view promotional banners'],
            ['name' => 'Manage Banners', 'slug' => 'banners.manage', 'group' => 'settings', 'description' => 'Can create, edit, activate and delete promotional banners'],
            ['name' => 'Manage Backups', 'slug' => 'backup.manage', 'group' => 'settings', 'description' => 'Can trigger and download system backups'],
            ['name' => 'View Reports', 'slug' => 'reports.view', 'group' => 'reports', 'description' => 'Can export accounting, financial, and network reports'],
            ['name' => 'View Audit Logs', 'slug' => 'audit.view', 'group' => 'staff', 'description' => 'Can review security and activity audit trails'],
            ['name' => 'Manage Staff & Roles', 'slug' => 'staff.manage', 'group' => 'staff', 'description' => 'Can manage staff users and access permissions'],
        ];

        $permissionInstances = [];
        foreach ($permissions as $perm) {
            $permissionInstances[$perm['slug']] = Permission::updateOrCreate(
                ['slug' => $perm['slug']],
                $perm
            );
        }

        // Roles
        $roles = [
            'super-admin' => [
                'name' => 'Super Administrator',
                'description' => 'Full unrestricted control over system and network operations',
                'permissions' => array_keys($permissionInstances),
            ],
            'admin' => [
                'name' => 'Administrator',
                'description' => 'ISP back-office manager with operational access',
                'permissions' => [
                    'customers.view', 'customers.create', 'customers.edit',
                    'billing.view', 'billing.create', 'billing.verify_payment',
                    'recharge.view', 'recharge.create', 'recharge.override_amount', 'recharge.send_sms',
                    'finance.view', 'finance.manage',
                    'packages.manage', 'areas.manage',
                    'network.view', 'network.manage',
                    'olt.manage', 'inventory.manage', 'tickets.manage',
                    'installations.manage', 'technicians.manage',
                    'reports.view', 'audit.view',
                ],
            ],
            'accountant' => [
                'name' => 'Accountant',
                'description' => 'Manages accounting, invoices, offline collections, financial ledgers and reports',
                'permissions' => [
                    'customers.view',
                    'billing.view', 'billing.create', 'billing.verify_payment',
                    'recharge.view',
                    'finance.view', 'finance.manage',
                    'reports.view',
                ],
            ],
            'support' => [
                'name' => 'Customer Support',
                'description' => 'Handles subscriber inquiries, complaints, trouble tickets, and installations',
                'permissions' => [
                    'customers.view', 'customers.create', 'customers.edit',
                    'tickets.manage',
                    'installations.manage',
                ],
            ],
            'billing-officer' => [
                'name' => 'Billing Officer',
                'description' => 'Manages invoices, offline collections, and manual payment verification',
                'permissions' => [
                    'customers.view',
                    'billing.view', 'billing.create', 'billing.verify_payment',
                    'recharge.view', 'recharge.create', 'recharge.send_sms',
                    'finance.view', 'finance.manage',
                    'reports.view',
                ],
            ],
            'network-engineer' => [
                'name' => 'Network Engineer',
                'description' => 'Manages MikroTik routers, PPPoE sessions, and OLT optical health',
                'permissions' => [
                    'customers.view',
                    'network.view', 'network.manage', 'network.reboot',
                    'olt.manage', 'tickets.manage', 'installations.manage',
                ],
            ],
            'staff' => [
                'name' => 'Staff',
                'description' => 'Read-only access to core operational modules (View Only). Cannot perform create, edit, delete, approve, reject, or network control actions.',
                'permissions' => [
                    'customers.view',
                    'billing.view',
                    'recharge.view',
                    'finance.view',
                    'network.view',
                    'reports.view',
                ],
            ],
            'technician' => [
                'name' => 'Field Technician',
                'description' => 'Handles on-ground installation, fiber cuts, and support tickets',
                'permissions' => [
                    'customers.view',
                    'tickets.manage',
                    'installations.manage',
                    'inventory.manage',
                ],
            ],
        ];

        foreach ($roles as $slug => $roleData) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                ]
            );

            $permIds = collect($roleData['permissions'])
                ->map(fn ($pSlug) => $permissionInstances[$pSlug]->id ?? null)
                ->filter()
                ->toArray();

            $role->permissions()->sync($permIds);
        }
    }
}
