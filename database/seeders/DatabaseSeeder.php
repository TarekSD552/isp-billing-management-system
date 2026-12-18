<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PlatformTenantSeeder::class,
        ]);

        $tenant = Tenant::where('slug', 'rongdhonu')->first() ?? 1;

        app(TenantContext::class)->runInTenantContext($tenant, function () {
            $this->call([
                SettingSeeder::class,
                RolePermissionSeeder::class,
                AdminUserSeeder::class,
                AreaPackageSeeder::class,
                FinancialCategorySeeder::class,
                ComplaintCategorySeeder::class,
            ]);
        });
    }
}
