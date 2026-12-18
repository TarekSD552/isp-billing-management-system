<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use App\Services\Backup\BackupService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Super Admin User
        $this->adminUser = User::where('email', 'admin@rongdhonu.net')->first() ?? User::factory()->create([
            'name' => 'ISP Super Admin',
            'email' => 'admin@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->adminUser->roles()->syncWithoutDetaching([$superRole->id]);
        }

        // 2. Package & Area
        $this->package = Package::firstOrCreate(
            ['slug' => 'test-pro-50m'],
            ['name' => 'Pro Fiber 50M', 'speed' => '50 Mbps', 'price' => 1500.00, 'billing_type' => 'prepaid', 'status' => 'active']
        );

        $this->area = Area::firstOrCreate(
            ['name' => 'Banani Central'],
            ['code' => 'BAN-01', 'city' => 'Dhaka']
        );

        // 3. Customer User
        $this->customerUser = User::factory()->create([
            'name' => 'Shakib Al Hasan',
            'email' => 'shakib@rongdhonu.test',
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-7001',
            'full_name' => 'Shakib Al Hasan',
            'phone' => '01711223344',
            'email' => 'shakib@rongdhonu.test',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1500.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'shakib_pppoe',
            'pppoe_password' => 'secret123',
            'installation_address' => 'House 12, Road 4, Banani',
            'billing_address' => 'House 12, Road 4, Banani',
            'billing_cycle_day' => 1,
            'connection_date' => now()->subMonths(2),
            'status' => 'active',
            'balance' => 0.00,
            'expiry_date' => now()->addMonth(),
        ]);
    }

    /**
     * Test admin can access reports dashboard and switch across all 11 tabs.
     */
    public function test_admin_can_access_reports_dashboard_and_tabs(): void
    {
        $tabs = [
            'customers', 'billing', 'payments', 'finance',
            'network', 'packages', 'areas', 'complaints',
            'installations', 'inventory', 'olt',
        ];

        foreach ($tabs as $tab) {
            $response = $this->actingAs($this->adminUser)->get(route('admin.reports.index', ['type' => $tab]));
            $response->assertStatus(200);
            $response->assertSee('ISP Analytics');
        }
    }

    /**
     * Test reports date presets and custom date filtering.
     */
    public function test_reports_date_presets_and_custom_filtering(): void
    {
        $presets = ['today', 'yesterday', 'this_week', 'this_month', 'last_month', 'this_year'];

        foreach ($presets as $preset) {
            $response = $this->actingAs($this->adminUser)->get(route('admin.reports.index', [
                'type' => 'billing',
                'preset' => $preset,
            ]));
            $response->assertStatus(200);
        }

        // Custom date range
        $customResponse = $this->actingAs($this->adminUser)->get(route('admin.reports.index', [
            'type' => 'billing',
            'preset' => 'custom',
            'start_date' => Carbon::now()->subDays(15)->toDateString(),
            'end_date' => Carbon::now()->toDateString(),
        ]));
        $customResponse->assertStatus(200);
    }

    /**
     * Test CSV exports stream valid CSV data.
     */
    public function test_csv_exports_stream_valid_data(): void
    {
        $exportTypes = ['customers', 'billing', 'payments', 'finance'];

        foreach ($exportTypes as $type) {
            $response = $this->actingAs($this->adminUser)->get(route('admin.reports.export', ['type' => $type]));
            $response->assertStatus(200);
            $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        }
    }

    /**
     * Test print layout renders cleanly with centralized ISP branding.
     */
    public function test_print_view_renders_clean_branding_and_data(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.reports.print', ['type' => 'customers']));

        $response->assertStatus(200);
        $response->assertSee(setting('isp_name', 'Rongdhonu.net'));
        $response->assertSee(setting('developer_credit', '© Tarek Rahaman'));
        $response->assertSee('RNG-7001');
        $response->assertSee('Shakib Al Hasan');
    }

    /**
     * Test audit log system records events and displays in admin panel.
     */
    public function test_audit_log_system_records_and_displays_events(): void
    {
        AuditLog::record('test_phase7_event', 'Production readiness test audit log entry', null, ['key' => 'val']);

        // Check index
        $indexResponse = $this->actingAs($this->adminUser)->get(route('admin.audit-logs.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('test_phase7_event');

        // Check show details
        $latestLog = AuditLog::where('event', 'test_phase7_event')->latest('id')->first();
        $this->assertNotNull($latestLog);

        $showResponse = $this->actingAs($this->adminUser)->get(route('admin.audit-logs.show', $latestLog));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('test_phase7_event');
        $showResponse->assertSee('val');
    }

    /**
     * Test database backup management and manual snapshot.
     */
    public function test_backup_management_settings_and_manual_backup(): void
    {
        // 1. Access backup index
        $indexResponse = $this->actingAs($this->adminUser)->get(route('admin.settings.backup'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Database Backup');

        // 2. Run manual backup
        $runResponse = $this->actingAs($this->adminUser)->post(route('admin.settings.backup.run'));
        $runResponse->assertRedirect(route('admin.settings.backup'));
        $runResponse->assertSessionHas('success');

        // 3. Check backup files exist in list
        $backupService = app(BackupService::class);
        $backups = $backupService->listBackups();
        $this->assertNotEmpty($backups);

        $latestFile = $backups[0]['filename'];

        // 4. Download backup
        $downloadResponse = $this->actingAs($this->adminUser)->get(route('admin.settings.backup.download', $latestFile));
        $downloadResponse->assertStatus(200);

        // 5. Update retention settings
        $settingsResponse = $this->actingAs($this->adminUser)->post(route('admin.settings.backup.update'), [
            'backup_enabled' => 1,
            'backup_frequency' => 'weekly',
            'backup_retention_days' => 30,
        ]);
        $settingsResponse->assertRedirect(route('admin.settings.backup'));

        // 6. Delete backup
        $deleteResponse = $this->actingAs($this->adminUser)->delete(route('admin.settings.backup.destroy', $latestFile));
        $deleteResponse->assertRedirect(route('admin.settings.backup'));
        $deleteResponse->assertSessionHas('success');
    }

    /**
     * Test scheduled console commands run cleanly and are idempotent.
     */
    public function test_scheduler_console_commands_are_idempotent(): void
    {
        $this->artisan('billing:check-overdue')->assertExitCode(0);
        $this->artisan('billing:check-overdue')->assertExitCode(0);

        $this->artisan('system:backup')->assertExitCode(0);
        $this->artisan('system:backup')->assertExitCode(0);
    }

    /**
     * Test customer data isolation: Customer cannot access administrative reports, audit logs, or backups.
     */
    public function test_customer_cannot_access_admin_reports_audits_or_backups(): void
    {
        $restrictedUrls = [
            route('admin.reports.index'),
            route('admin.reports.export', ['type' => 'customers']),
            route('admin.reports.print', ['type' => 'customers']),
            route('admin.audit-logs.index'),
            route('admin.settings.backup'),
        ];

        foreach ($restrictedUrls as $url) {
            $response = $this->actingAs($this->customerUser)->get($url);
            // Must be forbidden (403) or redirected away to customer area
            $this->assertTrue(in_array($response->status(), [302, 403]));
        }
    }
}
