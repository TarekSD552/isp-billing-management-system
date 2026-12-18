<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModuleAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->tenant = Tenant::firstOrCreate(
            ['slug' => 'rongdhonu'],
            [
                'name' => 'Rongdhonu ISP',
                'domain' => 'rongdhonu.net',
                'status' => 'active',
            ]
        );

        $this->superAdmin = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Super Administrator',
            'username' => 'superadmin',
            'email' => 'admin@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->superAdmin->roles()->sync([$superAdminRole->id]);
        }

        $this->staffUser = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Support Staff',
            'username' => 'support_staff',
            'email' => 'support@rongdhonu.net',
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $staffRole = Role::where('slug', 'staff')->first();
        if ($staffRole) {
            $this->staffUser->roles()->sync([$staffRole->id]);
        }
    }

    public function test_branding_logo_fallback_never_shows_broken_image(): void
    {
        // 1. When no custom logo exists, isp_logo() returns null, monogram letter badge is rendered directly
        $this->assertNull(isp_logo());

        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('brand-icon-box', false);
        $response->assertDontSee('brand-logo-img', false);

        // 2. When a custom logo is configured, img is rendered with resilient onerror fallback
        app(SettingService::class)->set('logo_url', 'tenants/1/branding/logo.png', 'branding');
        app(SettingService::class)->clearCache();

        $responseWithLogo = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $responseWithLogo->assertStatus(200);
        // If file missing on disk, resolveAssetUrl returns null and renders monogram fallback
        $this->assertTrue(
            str_contains($responseWithLogo->getContent(), 'brand-icon-box') ||
            str_contains($responseWithLogo->getContent(), 'brand-logo-img')
        );
    }

    public function test_admin_users_and_staff_directory_never_lists_subscribers(): void
    {
        // Create an internal user
        $internalStaff = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Internal NOC Engineer',
            'username' => 'noc.engineer',
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        // Create a customer/subscriber with a unified portal login User account
        $customerUser = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Tanvir Ahmed Subscriber',
            'username' => 'tanvir.subscriber',
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        // Check Admin Users index
        $usersResponse = $this->actingAs($this->superAdmin)->get(route('admin.users.index'));
        $usersResponse->assertStatus(200);
        $usersResponse->assertSee('Internal NOC Engineer');
        $usersResponse->assertDontSee('Tanvir Ahmed Subscriber');

        // Check Admin Staff index
        $staffResponse = $this->actingAs($this->superAdmin)->get(route('admin.staff.index'));
        $staffResponse->assertStatus(200);
        $staffResponse->assertSee('Internal NOC Engineer');
        $staffResponse->assertDontSee('Tanvir Ahmed Subscriber');
    }

    public function test_add_role_view_does_not_render_raw_json_model_dumps(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.create'));
        $response->assertStatus(200);

        // Prove no serialized JSON Eloquent models are output
        $response->assertDontSee('{"id":', false);
        $response->assertDontSee('"created_at":', false);
        $response->assertDontSee('"updated_at":', false);

        // Prove clean permission labels and group cards are rendered
        $response->assertSee('Privileges &amp; Capabilities', false);
        $response->assertSee('Select All');
        $response->assertSee('Deselect All');
        $response->assertSee('name="permissions[]"', false);
    }

    public function test_permissions_matrix_does_not_render_raw_json_model_dumps(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.permissions'));
        $response->assertStatus(200);

        // Prove no serialized JSON Eloquent models are output
        $response->assertDontSee('{"id":', false);
        $response->assertDontSee('"created_at":', false);
        $response->assertDontSee('"updated_at":', false);

        // Prove clean columns and badges are rendered
        $response->assertSee('Permission Scope &amp; Capability', false);
        $response->assertSee('Full Access');
    }

    public function test_database_backup_view_does_not_expose_absolute_server_paths(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.backup'));
        $response->assertStatus(200);

        // Absolute path components should never be rendered in UI
        $response->assertDontSee('C:\\Users\\', false);
        $response->assertDontSee('/home/', false);
        $response->assertDontSee(storage_path('app/backups'), false);

        // Sanitized label should be rendered
        $response->assertSee('storage/app/backups', false);
        $response->assertSee('Storage Ready');
    }

    public function test_file_export_downloads_succeed_for_all_supported_types(): void
    {
        $types = ['customers', 'bills', 'invoices', 'payments', 'bandwidth_purchases', 'bandwidth_procurement', 'bandwidth_sales', 'general_ledger'];

        foreach ($types as $type) {
            $response = $this->actingAs($this->superAdmin)->get(route('admin.exports.download', ['type' => $type]));
            $response->assertStatus(200);
            $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
            $this->assertStringContainsString('attachment; filename=', $response->headers->get('content-disposition'));
        }
    }

    public function test_sidebar_contains_consolidated_admin_navigation_without_olt_audit_duplication(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Category headers
        $response->assertSee('Staff &amp; Access', false);
        $response->assertSee('Administration');

        // Submenus
        $response->assertSee(route('admin.staff.index'));
        $response->assertSee(route('admin.roles.index'));
        $response->assertSee(route('admin.roles.permissions'));
        $response->assertSee(route('admin.settings.index'));
        $response->assertSee(route('admin.exports.index'));
        $response->assertSee(route('admin.audit-logs.index'));
        $response->assertSee(route('admin.settings.backup'));

        // OLT section check: audit log should only point to canonical admin audit log
        $this->assertStringNotContainsString('admin.olt.audit', $response->getContent());
    }

    public function test_staff_view_only_cannot_modify_protected_resources(): void
    {
        // Staff cannot access backup run
        $backupResponse = $this->actingAs($this->staffUser)->post(route('admin.settings.backup.run'));
        $backupResponse->assertStatus(403);

        // Staff cannot access settings update
        $settingsResponse = $this->actingAs($this->staffUser)->post(route('admin.settings.update'), []);
        $settingsResponse->assertStatus(403);
    }
}
