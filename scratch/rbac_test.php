<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$staff = User::where('email', 'staff@rongdhonu.net')->with('roles.permissions')->first();
echo "=== STAFF USER ===\n";
echo 'Name: '.$staff->name."\n";
echo 'Type: '.$staff->user_type."\n";
echo 'Role: '.$staff->roles->pluck('slug')->join(', ')."\n";
echo 'customers.view: '.($staff->hasPermission('customers.view') ? 'YES' : 'NO')."\n";
echo 'network.manage: '.($staff->hasPermission('network.manage') ? 'YES' : 'NO')."\n";
echo 'billing.create: '.($staff->hasPermission('billing.create') ? 'YES' : 'NO')."\n";
echo 'settings.manage: '.($staff->hasPermission('settings.manage') ? 'YES' : 'NO')."\n";
echo 'staff.manage: '.($staff->hasPermission('staff.manage') ? 'YES' : 'NO')."\n";
echo 'reports.view: '.($staff->hasPermission('reports.view') ? 'YES' : 'NO')."\n";

$super = User::where('email', 'admin@rongdhonu.net')->first();
echo "\n=== SUPER ADMIN ===\n";
echo 'isSuperAdmin: '.($super->isSuperAdmin() ? 'YES' : 'NO')."\n";
echo 'hasPermission(network.reboot): '.($super->hasPermission('network.reboot') ? 'YES (bypass)' : 'NO')."\n";

$admin = User::where('email', 'manager@rongdhonu.net')->with('roles.permissions')->first();
echo "\n=== ADMIN USER ===\n";
echo 'Name: '.$admin->name."\n";
echo 'customers.view: '.($admin->hasPermission('customers.view') ? 'YES' : 'NO')."\n";
echo 'network.manage: '.($admin->hasPermission('network.manage') ? 'YES' : 'NO')."\n";
echo 'billing.delete: '.($admin->hasPermission('billing.delete') ? 'YES' : 'NO')."\n";
echo 'staff.manage: '.($admin->hasPermission('staff.manage') ? 'YES' : 'NO')."\n";
echo 'backup.manage: '.($admin->hasPermission('backup.manage') ? 'YES' : 'NO')."\n";
