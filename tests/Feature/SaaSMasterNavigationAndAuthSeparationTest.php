<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SaaSMasterNavigationAndAuthSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $rongdhonuTenant;

    protected Tenant $otherTenant;

    protected User $superAdmin;

    protected User $otherTenantAdmin;

    protected User $staffUser;

    protected PlatformUser $platformOwner;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Foundation Rongdhonu Tenant (Tenant 1)
        $this->rongdhonuTenant = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu.net',
            'slug' => 'rongdhonu',
            'status' => 'active',
            'plan' => 'standard',
            'onboarding_completed' => true,
        ]);

        // 2. Separate Tenant (Tenant 2)
        $this->otherTenant = Tenant::where('slug', 'city-link')->first() ?? Tenant::create([
            'name' => 'City Link Broadband',
            'slug' => 'city-link',
            'status' => 'active',
            'plan' => 'standard',
            'onboarding_completed' => true,
        ]);

        // 3. Platform-owning Super Admin (Tenant 1)
        $this->superAdmin = User::where('email', 'superadmin@rongdhonu.net')->first() ?? User::create([
            'name' => 'Rongdhonu Super Admin',
            'username' => 'tarek',
            'email' => 'superadmin@rongdhonu.net',
            'password' => Hash::make('password123'),
            'user_type' => 'super_admin',
            'status' => 'active',
            'tenant_id' => $this->rongdhonuTenant->id,
        ]);
        $this->superAdmin->password = Hash::make('password123');
        $this->superAdmin->username = 'tarek';
        $this->superAdmin->status = 'active';
        $this->superAdmin->save();

        // 4. Other Tenant Admin (Tenant 2)
        $this->otherTenantAdmin = User::where('email', 'owner@citylink.local')->first() ?? User::create([
            'name' => 'City Link Owner',
            'username' => 'citylink_owner',
            'email' => 'owner@citylink.local',
            'password' => Hash::make('password123'),
            'user_type' => 'isp_owner',
            'status' => 'active',
            'tenant_id' => $this->otherTenant->id,
        ]);

        // 5. Staff User (Tenant 1)
        $this->staffUser = User::where('email', 'staff@rongdhonu.net')->first() ?? User::create([
            'name' => 'Field Operator',
            'username' => 'field_operator',
            'email' => 'staff@rongdhonu.net',
            'password' => Hash::make('password123'),
            'user_type' => 'staff',
            'status' => 'active',
            'tenant_id' => $this->rongdhonuTenant->id,
        ]);

        // 6. Platform Owner (Platform Guard)
        $this->platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first() ?? PlatformUser::create([
            'name' => 'Master Platform Owner',
            'username' => 'owner',
            'email' => 'owner@platform.rongdhonu.net',
            'password' => Hash::make('Admin@12345'),
            'role' => 'platform_owner',
            'status' => 'active',
        ]);
        $this->platformOwner->password = Hash::make('Admin@12345');
        $this->platformOwner->username = 'owner';
        $this->platformOwner->save();
    }

    /**
     * TEST 1: Super Admin sees the SaaS Master link on the Rongdhonu.net dashboard sidebar.
     */
    public function test_super_admin_sees_saas_master_sidebar_link_on_rongdhonu_admin_dashboard(): void
    {
        $response = $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('id="nav-saas-master"', false);
        $response->assertSee(route('admin.switch-to-platform'), false);
        $response->assertSee(__('navigation.saas_master'));
    }

    /**
     * TEST 2: Ordinary Tenant Admin and Staff do NOT see the SaaS Master link.
     */
    public function test_ordinary_tenant_admin_and_staff_do_not_see_saas_master_link(): void
    {
        // Tenant 2 ISP Owner
        $responseTenant = $this->actingAs($this->otherTenantAdmin, 'web')
            ->get(route('admin.dashboard'));

        $responseTenant->assertOk();
        $responseTenant->assertDontSee('id="nav-saas-master"', false);
        $responseTenant->assertDontSee(route('admin.switch-to-platform'), false);

        // Tenant 1 Staff User
        $responseStaff = $this->actingAs($this->staffUser, 'web')
            ->get(route('admin.dashboard'));

        $responseStaff->assertOk();
        $responseStaff->assertDontSee('id="nav-saas-master"', false);
        $responseStaff->assertDontSee(route('admin.switch-to-platform'), false);
    }

    /**
     * TEST 3: Unauthorized tenant users cannot access /admin/switch-to-platform directly.
     */
    public function test_unauthorized_tenant_user_cannot_access_switch_to_platform_url(): void
    {
        // Tenant 2 ISP Owner gets 403
        $responseTenant = $this->actingAs($this->otherTenantAdmin, 'web')
            ->get(route('admin.switch-to-platform'));

        $responseTenant->assertForbidden();

        // Staff user gets 403
        $responseStaff = $this->actingAs($this->staffUser, 'web')
            ->get(route('admin.switch-to-platform'));

        $responseStaff->assertForbidden();
    }

    /**
     * TEST A: Super Admin clicks SaaS Master -> redirected to SaaS Master login page
     * requiring fresh SaaS credentials (no auto-login, separate sessions).
     */
    public function test_scenario_a_super_admin_clicks_saas_master_requires_platform_credentials(): void
    {
        // 1. Super Admin is logged in to Rongdhonu.net
        $this->actingAs($this->superAdmin, 'web');
        $this->assertTrue(auth('web')->check());
        $this->assertFalse(auth('platform')->check());

        // 2. Click SaaS Master
        $response = $this->get(route('admin.switch-to-platform'));

        // 3. Must redirect to platform login
        $response->assertRedirect(route('platform.login'));

        // 4. Both guards are clean - no auto-login or session bleed
        $this->assertFalse(auth('web')->check());
        $this->assertFalse(auth('platform')->check());

        // 5. Open platform login page
        $loginPageResponse = $this->get(route('platform.login'));
        $loginPageResponse->assertOk();
        $loginPageResponse->assertSee('Platform Owner Portal');
        $loginPageResponse->assertSee(route('platform.login.submit'), false);

        // 6. Attempt login with Platform Owner credentials
        $loginSubmitResponse = $this->post(route('platform.login.submit'), [
            'username' => 'owner',
            'password' => 'Admin@12345',
        ]);

        $loginSubmitResponse->assertRedirect(route('platform.dashboard'));
        $this->assertAuthenticated('platform');
        $this->assertGuest('web');

        // 7. Verify Platform Control Plane opens
        $dashboardResponse = $this->get(route('platform.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('SaaS Master');
    }

    /**
     * TEST B: From Platform Control Plane, clicking "Back to Rongdhonu.net" redirects
     * to Rongdhonu.net login page, requiring normal ISP credentials again.
     */
    public function test_scenario_b_platform_owner_clicks_back_to_rongdhonu_requires_isp_credentials(): void
    {
        // 1. Platform Owner is logged into Platform Control Plane
        $this->actingAs($this->platformOwner, 'platform');
        $this->assertTrue(auth('platform')->check());
        $this->assertFalse(auth('web')->check());

        // 2. Platform dashboard shows "Back to Rongdhonu.net" link
        $dashboardResponse = $this->get(route('platform.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('id="nav-back-to-isp"', false);
        $dashboardResponse->assertSee(route('platform.back-to-isp'), false);
        $dashboardResponse->assertSee(__('navigation.back_to_isp'));

        // 3. Click "Back to Rongdhonu.net"
        $backResponse = $this->get(route('platform.back-to-isp'));

        // 4. Must redirect to normal Rongdhonu.net login page
        $backResponse->assertRedirect(route('login'));

        // 5. Both guards must be unauthenticated - no lingering or auto-login
        $this->assertFalse(auth('platform')->check());
        $this->assertFalse(auth('web')->check());

        // 6. Open Rongdhonu.net login page
        $loginPageResponse = $this->get(route('login'));
        $loginPageResponse->assertOk();
        $loginPageResponse->assertSee(route('login'), false);

        // 7. Re-authenticate with Rongdhonu.net credentials
        auth()->shouldUse('web');
        $loginSubmitResponse = $this->post(route('login'), [
            'login' => 'tarek',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $loginSubmitResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('web');
        $this->assertGuest('platform');

        // 8. Re-enters Rongdhonu.net Dashboard
        $adminDashboardResponse = $this->get(route('admin.dashboard'));
        $adminDashboardResponse->assertOk();
        $adminDashboardResponse->assertSee('Rongdhonu.net');
    }

    /**
     * TEST C: English & Bangla Localization for SaaS Master and Back links.
     */
    public function test_localization_for_saas_navigation_labels(): void
    {
        // English test
        app()->setLocale('en');
        $this->assertEquals('SaaS Master', __('navigation.saas_master'));
        $this->assertEquals('Back to Rongdhonu.net', __('navigation.back_to_isp'));

        // Bangla test
        app()->setLocale('bn');
        $this->assertEquals('SaaS মাস্টার', __('navigation.saas_master'));
        $this->assertEquals('Rongdhonu.net-এ ফিরে যান', __('navigation.back_to_isp'));
    }

    /**
     * TEST D: Normal tenant user cannot access Platform Control Plane via URL manipulation.
     */
    public function test_normal_tenant_user_cannot_access_platform_control_plane_urls(): void
    {
        $this->actingAs($this->otherTenantAdmin, 'web');

        // Trying to access platform dashboard redirects to platform login
        $response = $this->get(route('platform.dashboard'));
        $response->assertRedirect(route('platform.login'));

        // Trying to access platform tenants list redirects to platform login
        $responseTenants = $this->get(route('platform.tenants.index'));
        $responseTenants->assertRedirect(route('platform.login'));
    }
}
