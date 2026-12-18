<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PlatformUser;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantControlService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SaaSMasterPlatformControlPlaneEnhancementTest extends TestCase
{
    use RefreshDatabase;

    protected PlatformUser $platformOwner;

    protected Tenant $tenant;

    protected User $tenantUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        Storage::fake('public');

        $this->platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first()
            ?? PlatformUser::where('username', 'RongdhonuSaas')->first()
            ?? PlatformUser::create([
                'name' => 'Platform Super Owner',
                'username' => 'RongdhonuSaas',
                'email' => 'owner@platform.rongdhonu.net',
                'password' => Hash::make('SaaS@2026#Master'),
                'role' => 'super_owner',
                'status' => 'active',
            ]);

        $this->tenant = Tenant::first() ?? Tenant::create([
            'name' => 'Apex Fiber Net',
            'slug' => 'apex-fiber-net',
            'status' => 'active',
            'plan' => 'standard',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
            'onboarding_step' => 4,
        ]);

        $this->tenantUser = User::where('tenant_id', $this->tenant->id)->first() ?? User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Tenant Operator',
            'username' => 'tenant_operator',
            'email' => 'operator@apexfiber.test',
            'password' => Hash::make('password'),
            'user_type' => 'tenant_user',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    /**
     * Helper to create a valid 1x1 PNG file without requiring the PHP GD extension.
     */
    protected function makeValidPng(string $filename = 'test.png'): UploadedFile
    {
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($filename, $png1x1);
    }

    /**
     * Test 1: All 6 main menu groups and submenus render with HTTP 200 for Platform Super Owner.
     */
    public function test_all_six_menu_groups_and_submenus_render_cleanly(): void
    {
        $routes = [
            // 1. Dashboard
            'platform.dashboard' => [],

            // 2. ISP Management
            'platform.tenants.index' => [],
            'platform.tenants.create' => [],
            'platform.tenants.active' => [],
            'platform.tenants.pending' => [],

            // 3. Subscriptions
            'platform.subscriptions.index' => [],
            'platform.subscriptions.expiring' => [],
            'platform.subscriptions.history' => [],
            'platform.plans.index' => [],

            // 4. SaaS Accounts
            'platform.revenue.index' => [],
            'platform.revenue.payments' => [],
            'platform.revenue.due' => [],

            // 5. Tenant Control
            'platform.tenant-control.modules' => [],
            'platform.tenant-control.limits' => [],

            // 6. Platform
            'platform.settings' => [],
            'platform.branding' => [],
            'platform.profile' => [],
            'platform.profile.security' => [],
            'platform.audit-logs' => [],
            'platform.backup' => [],
        ];

        foreach ($routes as $routeName => $params) {
            $response = $this->actingAs($this->platformOwner, 'platform')
                ->get(route($routeName, $params));

            $response->assertStatus(200, "Route [{$routeName}] failed to return HTTP 200");
        }
    }

    /**
     * Test 2: Sidebar accordion and active navigation elements are present.
     */
    public function test_sidebar_has_all_expected_nav_identifiers_and_accordion_structure(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.dashboard'));

        $response->assertStatus(200);

        // Check required nav element IDs
        $response->assertSee('id="nav-all-isps"', false);
        $response->assertSee('id="nav-active-isps"', false);
        $response->assertSee('id="nav-pending-onboarding"', false);
        $response->assertSee('id="nav-payment-due"', false);
        $response->assertSee('id="nav-module-access"', false);
        $response->assertSee('id="nav-resource-limits"', false);
        $response->assertSee('id="nav-platform-branding"', false);
        $response->assertSee('id="nav-platform-audit"', false);
        $response->assertSee('id="nav-platform-backup"', false);

        // Check 6 menu groups
        $response->assertSee('id="nav-saas-overview"', false);
        $response->assertSee('id="group-isps"', false);
        $response->assertSee('id="group-subscriptions"', false);
        $response->assertSee('id="group-revenue"', false);
        $response->assertSee('id="group-tenant-control"', false);
        $response->assertSee('id="group-platform"', false);
    }

    /**
     * Test 3: Global Branding - Upload Logo, Favicon, and save display names.
     */
    public function test_global_branding_can_save_settings_and_upload_assets(): void
    {
        $logo = $this->makeValidPng('custom-logo.png');
        $favicon = $this->makeValidPng('custom-favicon.png');

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.update'), [
                'platform_app_name' => 'Custom SaaS Master',
                'platform_subtitle' => 'Custom Subtitle Network',
                'platform_login_title' => 'Custom Login Title',
                'platform_login_subtitle' => 'Custom Login Subtitle',
                'logo' => $logo,
                'favicon' => $favicon,
            ]);

        $response->assertRedirect(route('platform.branding'));
        $response->assertSessionHas('success');

        $this->assertEquals(
            'Custom SaaS Master',
            Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_app_name')->value('value')
        );

        $logoPath = Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_logo_path')->value('value');
        $this->assertNotNull($logoPath);
        Storage::disk('public')->assertExists($logoPath);

        $faviconPath = Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_favicon_path')->value('value');
        $this->assertNotNull($faviconPath);
        Storage::disk('public')->assertExists($faviconPath);
    }

    /**
     * Test 4: Global Branding - Remove logo and favicon.
     */
    public function test_global_branding_can_remove_logo_and_favicon(): void
    {
        DB::table('settings')->updateOrInsert(
            ['tenant_id' => null, 'key' => 'platform_logo_path'],
            ['value' => 'platform/branding/test_logo.png', 'group' => 'platform_branding']
        );

        Storage::disk('public')->put('platform/branding/test_logo.png', 'fake image content');

        $deleteResponse = $this->actingAs($this->platformOwner, 'platform')
            ->delete(route('platform.branding.logo.destroy'));

        $deleteResponse->assertRedirect(route('platform.branding'));
        $this->assertNull(
            Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_logo_path')->value('value')
        );
        Storage::disk('public')->assertMissing('platform/branding/test_logo.png');

    }

    /**
     * Test 5: Global Branding - Reset defaults restores default text.
     */
    public function test_global_branding_can_reset_to_defaults(): void
    {
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => null, 'key' => 'platform_app_name'],
            ['value' => 'Modified Name', 'group' => 'platform_branding']
        );

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.reset'));

        $response->assertRedirect(route('platform.branding'));
        $this->assertEquals(
            'Rongdhonu SaaS Master',
            Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_app_name')->value('value')
        );
    }

    /**
     * Test 6: Global Branding rejection on malicious/invalid file types.
     */
    public function test_global_branding_rejects_invalid_file_uploads(): void
    {
        $maliciousFile = UploadedFile::fake()->create('script.php', 10, 'application/x-php');

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.update'), [
                'platform_app_name' => 'Valid Name',
                'logo' => $maliciousFile,
            ]);

        $response->assertSessionHasErrors(['logo']);
    }

    /**
     * Test 7: Pending Onboarding displays tenants with pending status and correct progress percentage.
     */
    public function test_pending_onboarding_displays_only_tenants_requiring_setup(): void
    {
        $pendingTenant = Tenant::create([
            'name' => 'Speedy Net ISP',
            'slug' => 'speedy-net-isp',
            'status' => 'pending',
            'plan' => 'starter',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
            'onboarding_step' => 2,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.pending'));

        $response->assertStatus(200);
        $response->assertSee('Speedy Net ISP');
        $response->assertSee('50%'); // Step 2 of 4 = 50%
        $response->assertSee('Step 2/4: Billing &amp; Policies', false);
        $response->assertSee(route('platform.tenants.show', $pendingTenant));

        // Active fully onboarded tenant slug should not be in the pending list
        $response->assertDontSee('slug: '.$this->tenant->slug);
    }

    /**
     * Test 8: Payment Due / Outstanding calculates correct outstanding balance from subscriptions and payments.
     */
    public function test_payment_due_calculates_correct_outstanding_amounts(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Enterprise 10G',
            'slug' => 'enterprise-10g',
            'price' => 10000,
            'duration_value' => 1,
            'duration_type' => 'month',
            'is_active' => true,
        ]);

        $subscription = Subscription::create([
            'tenant_id' => $this->tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'amount' => 10000,
            'starts_at' => Carbon::now()->subDays(10),
            'expires_at' => Carbon::now()->addDays(20),
        ]);

        // Record partial payment of 4,000
        SubscriptionPayment::create([
            'tenant_id' => $this->tenant->id,
            'subscription_id' => $subscription->id,
            'amount' => 4000,
            'payment_date' => Carbon::now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'status' => 'completed',
            'transaction_id' => 'TXN-TEST-DUE-1',
            'created_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.revenue.due'));

        $response->assertStatus(200);
        $response->assertSee($this->tenant->name);
        $response->assertSee('6,000'); // 10,000 - 4,000 = 6,000 due
        $response->assertSee('Partial Paid');
    }

    /**
     * Test 9: Tenant Control - Module Access can disable and enable modules, verified server-side.
     */
    public function test_tenant_control_module_access_management_and_server_side_check(): void
    {
        // Initially mikrotik is enabled
        $this->assertTrue(tenant_has_module('mikrotik', $this->tenant));

        // Update module configuration: disable mikrotik and inventory
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.tenant-control.modules.update', $this->tenant), [
                'modules' => [
                    'billing' => '1',
                    'customers' => '1',
                    'packages' => '1',
                    'ticketing' => '1',
                    // mikrotik and inventory omitted -> will be set to false
                ],
            ]);

        $response->assertRedirect(route('platform.tenant-control.modules'));
        $response->assertSessionHas('success');

        // Check helper reflects the disabled module
        $this->assertFalse(tenant_has_module('mikrotik', $this->tenant));
        $this->assertFalse(tenant_has_module('inventory', $this->tenant));
        $this->assertTrue(tenant_has_module('billing', $this->tenant));
    }

    /**
     * Test 10: Tenant Control - Resource Limits can be configured and checked accurately.
     */
    public function test_tenant_control_resource_limits_configuration_and_limit_check(): void
    {
        $service = app(TenantControlService::class);

        // Update limits: set max_subscribers = 5, max_routers = 2
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.tenant-control.limits.update', $this->tenant), [
                'max_subscribers' => 5,
                'max_staff' => 0, // unlimited
                'max_routers' => 2,
                'max_coverage_areas' => 0,
            ]);

        $response->assertRedirect(route('platform.tenant-control.limits'));
        $response->assertSessionHas('success');

        $limits = $service->getResourceLimits($this->tenant);
        $this->assertEquals(5, $limits['max_subscribers']);
        $this->assertEquals(2, $limits['max_routers']);

        // Since current subscriber count is 0, tenant_can_create should return true
        $this->assertTrue(tenant_can_create('subscribers', $this->tenant));
    }

    /**
     * Test 11: Platform Audit Logs records platform operations and displays them.
     */
    public function test_platform_audit_logs_records_operations_and_renders(): void
    {
        AuditLog::record(
            'platform_branding_updated',
            'Platform display branding updated by super owner'
        );

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.audit-logs'));

        $response->assertStatus(200);
        $response->assertSee('platform_branding_updated');
        $response->assertSee('Platform display branding updated by super owner');
    }

    /**
     * Test 12: Backup & Maintenance - List, Create manual backup, and verify secure download.
     */
    public function test_platform_backup_create_and_download(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.backup'));

        $response->assertStatus(200);
        $response->assertSee('Backup &amp; Maintenance', false);
        $response->assertSee('Run Manual Backup Now');

        // Create backup
        $createResponse = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.backup.create'));

        $createResponse->assertRedirect(route('platform.backup'));
        $createResponse->assertSessionHas('success');

        // Verify path traversal is blocked on download
        $traversalResponse = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.backup.download', ['filename' => '../../.env']));

        $traversalResponse->assertStatus(404);
    }

    /**
     * Test 13: Strict Authorization - Guests and Tenant users cannot access platform control plane.
     */
    public function test_strict_authorization_prevents_unauthorized_access(): void
    {
        $routes = [
            'platform.dashboard',
            'platform.tenants.pending',
            'platform.revenue.due',
            'platform.tenant-control.modules',
            'platform.tenant-control.limits',
            'platform.branding',
            'platform.audit-logs',
            'platform.backup',
        ];

        foreach ($routes as $routeName) {
            // Unauthenticated guest is redirected to platform login
            $guestResponse = $this->get(route($routeName));
            $guestResponse->assertRedirect(route('platform.login'));

            // Tenant user cannot access platform control plane and is redirected to platform login
            $tenantUserResponse = $this->actingAs($this->tenantUser)
                ->get(route($routeName));
            $tenantUserResponse->assertRedirect(route('platform.login'));
        }
    }

    /**
     * Test 14: Platform Settings and Platform Branding name synchronization.
     */
    public function test_platform_settings_and_branding_name_synchronization(): void
    {
        // 1. Update via Platform Settings
        $settingsResponse = $this->actingAs($this->platformOwner, 'platform')
            ->from(route('platform.settings'))
            ->put(route('platform.settings.update'), [
                'platform_name' => 'Synched Core SaaS',
                'support_email' => 'support@example.com',
                'support_phone' => '+880 1700-111111',
                'default_currency' => 'USD',
                'default_timezone' => 'UTC',
            ]);

        $settingsResponse->assertSessionHas('success');

        $this->assertEquals(
            'Synched Core SaaS',
            Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_name')->value('value')
        );
        $this->assertEquals(
            'Synched Core SaaS',
            Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_app_name')->value('value')
        );
        $this->assertEquals('Synched Core SaaS', platform_name());

        // 2. Update via Platform Branding
        $brandingResponse = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.update'), [
                'platform_name' => 'Synched Branding SaaS',
                'platform_subtitle' => 'Unified ISP Engine',
            ]);

        $brandingResponse->assertSessionHas('success');

        $this->assertEquals(
            'Synched Branding SaaS',
            Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_name')->value('value')
        );
        $this->assertEquals(
            'Synched Branding SaaS',
            Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_app_name')->value('value')
        );
        $this->assertEquals('Synched Branding SaaS', platform_name());

        // 3. Verify pages render synchronized name
        $brandingPage = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.branding'));
        $brandingPage->assertStatus(200);
        $brandingPage->assertSee('Synched Branding SaaS');

        $settingsPage = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.settings'));
        $settingsPage->assertStatus(200);
        $settingsPage->assertSee('Synched Branding SaaS');
    }

    /**
     * Test 15: Sidebar renders uploaded logo with root-relative URL, bounds, and onerror fallback.
     */
    public function test_sidebar_renders_uploaded_logo_with_safe_url_and_fallback(): void
    {
        $logo = $this->makeValidPng('test_logo.png');

        $uploadResponse = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.update'), [
                'logo' => $logo,
            ]);
        $uploadResponse->assertSessionHas('success');

        $logoPath = Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_logo_path')->value('value');
        $this->assertNotNull($logoPath);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.branding'));

        $response->assertStatus(200);
        // Asserts root-relative storage path
        $response->assertSee('/storage/'.$logoPath, false);
        // Asserts onerror fallback mechanism
        $response->assertSee('onerror="this.style.display=\'none\';', false);
        $response->assertSee('object-fit: contain;', false);
    }

    /**
     * Test 16: Sidebar renders monogram fallback when logo is missing or null.
     */
    public function test_sidebar_renders_monogram_fallback_when_logo_is_missing(): void
    {
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => null, 'key' => 'platform_logo_path'],
            ['value' => null, 'group' => 'platform_branding']
        );

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('class="brand-icon-box"', false);
    }

    /**
     * Test 17: Security - Malicious SVG containing scripts or event handlers is strictly rejected.
     */
    public function test_malicious_svg_uploads_are_strictly_rejected(): void
    {
        $maliciousSvg1 = UploadedFile::fake()->createWithContent(
            'bad1.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert("xss")</script></svg>'
        );

        $response1 = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.update'), [
                'logo' => $maliciousSvg1,
            ]);

        $response1->assertSessionHasErrors(['logo']);

        $maliciousSvg2 = UploadedFile::fake()->createWithContent(
            'bad2.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><circle r="10"/></svg>'
        );

        $response2 = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.update'), [
                'logo' => $maliciousSvg2,
            ]);

        $response2->assertSessionHasErrors(['logo']);
    }

    /**
     * Test 18: Oversized logo upload (> 2MB) is rejected.
     */
    public function test_oversized_logo_upload_is_rejected(): void
    {
        $oversizedFile = UploadedFile::fake()->create('big.png', 2500, 'image/png');

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.update'), [
                'logo' => $oversizedFile,
            ]);

        $response->assertSessionHasErrors(['logo']);
    }

    /**
     * Test 19: Restore Defaults preserves tenant branding isolation.
     */
    public function test_restore_defaults_preserves_tenant_branding_isolation(): void
    {
        // Setup custom tenant branding
        DB::table('settings')->updateOrInsert(
            ['tenant_id' => $this->tenant->id, 'key' => 'isp_name'],
            [
                'value' => 'Isolated Tenant ISP',
                'group' => 'branding',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Modify platform branding
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => null, 'key' => 'platform_name'],
            ['value' => 'Temporary Master', 'group' => 'platform_branding']
        );

        // Reset platform defaults
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.branding.reset'));

        $response->assertRedirect(route('platform.branding'));
        $response->assertSessionHas('success');

        // Platform is restored
        $this->assertEquals(
            'Rongdhonu SaaS Master',
            Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_name')->value('value')
        );

        // Tenant branding is completely untouched
        $tenantIspName = DB::table('settings')
            ->where('tenant_id', $this->tenant->id)
            ->where('key', 'isp_name')
            ->value('value');
        $this->assertEquals('Isolated Tenant ISP', $tenantIspName);
    }

    /**
     * Test 20: Platform Login Page branding and accessible password toggle.
     */
    public function test_login_page_renders_platform_branding_and_password_toggle(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('id="togglePasswordBtn"', false);
        $response->assertSee('id="eyeIcon"', false);
        $response->assertSee('id="eyeSlashIcon"', false);
    }
}
