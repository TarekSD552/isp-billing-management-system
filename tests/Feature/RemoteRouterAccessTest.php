<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\PPPoEService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RemoteRouterAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $networkAdmin;

    protected User $staffUser;

    protected User $customerUser;

    protected Router $routerWithRemoteUrl;

    protected Router $routerWithoutRemoteUrl;

    protected Customer $customerWithConfiguredRouter;

    protected Customer $customerWithUnconfiguredRouter;

    protected Customer $customerWithoutRouter;

    protected Package $package;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $mockPPPoE = \Mockery::mock(PPPoEService::class)->shouldIgnoreMissing();
        $mockPPPoE->shouldReceive('getSecretDetails')->byDefault()->andReturn(['success' => false, 'error' => 'Test router offline']);
        $mockPPPoE->shouldReceive('getActiveSessions')->byDefault()->andReturn([]);
        $this->app->instance(PPPoEService::class, $mockPPPoE);

        $this->area = Area::first();

        // 1. Super Admin user
        $this->superAdmin = User::create([
            'name' => 'Super Administrator',
            'email' => 'superadmin_test@rongdhonu.net',
            'phone' => '01700000001',
            'user_type' => 'super_admin',
            'status' => 'active',
            'password' => Hash::make('SuperSecret123!'),
        ]);

        // 2. Network Admin user with network.manage permission
        $this->networkAdmin = User::create([
            'name' => 'Network Admin',
            'email' => 'netadmin_test@rongdhonu.net',
            'phone' => '01700000002',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('AdminSecret123!'),
        ]);

        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->networkAdmin->roles()->sync([$adminRole->id]);
        }

        // 3. Staff / View-only user (user_type = 'staff')
        $this->staffUser = User::create([
            'name' => 'View Only Staff',
            'email' => 'staff_test@rongdhonu.net',
            'phone' => '01700000003',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('StaffSecret123!'),
        ]);
        $supportRole = Role::where('slug', 'support')->first();
        if ($supportRole) {
            $this->staffUser->roles()->sync([$supportRole->id]);
        }

        // 4. Customer User for portal access
        $this->customerUser = User::create([
            'name' => 'Portal Customer',
            'email' => 'subscriber_test@customer.net',
            'phone' => '01700000004',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('CustomerPass123!'),
        ]);

        // Package
        $this->package = Package::create([
            'name' => 'Standard 10M',
            'slug' => 'standard-10m',
            'speed_mbps' => 10,
            'price' => 700.00,
            'is_active' => true,
        ]);

        // Router with Remote Management URL configured
        $this->routerWithRemoteUrl = Router::create([
            'name' => 'Core CCR-1036',
            'ip_address' => '10.10.10.1',
            'username' => 'api_admin_user',
            'password' => 'SuperApiSecret999!',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'use_ssl' => false,
            'status' => 'online',
            'area_id' => $this->area->id,
            'is_active' => true,
            'remote_management_url' => 'https://webfig.rongdhonu.net:8443',
        ]);

        // Router without Remote Management URL
        $this->routerWithoutRemoteUrl = Router::create([
            'name' => 'Branch RB-750Gr3',
            'ip_address' => '10.20.20.1',
            'username' => 'branch_api_admin',
            'password' => 'BranchSecret888!',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'use_ssl' => false,
            'status' => 'online',
            'area_id' => $this->area->id,
            'is_active' => true,
            'remote_management_url' => null,
        ]);

        // Customer with configured router
        $this->customerWithConfiguredRouter = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RD-0091',
            'full_name' => 'Tanvir Hasan',
            'phone' => '01700000004',
            'email' => 'tanvir@example.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->routerWithRemoteUrl->id,
            'pppoe_username' => 'tanvir.pppoe',
            'pppoe_password' => 'pppoe_pass_123',
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 700.00,
            'billing_day' => 1,
            'connection_date' => now()->subMonths(3),
            'expiry_date' => now()->addDays(15),
        ]);

        // Customer with unconfigured router
        $this->customerWithUnconfiguredRouter = Customer::create([
            'customer_code' => 'RD-0092',
            'full_name' => 'Rahim Uddin',
            'phone' => '01700000005',
            'email' => 'rahim@example.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->routerWithoutRemoteUrl->id,
            'pppoe_username' => 'rahim.pppoe',
            'pppoe_password' => 'pppoe_pass_456',
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 700.00,
            'billing_day' => 1,
            'connection_date' => now()->subMonths(2),
            'expiry_date' => now()->addDays(10),
        ]);

        // Customer without assigned router
        $this->customerWithoutRouter = Customer::create([
            'customer_code' => 'RD-0093',
            'full_name' => 'Karim Mia',
            'phone' => '01700000006',
            'email' => 'karim@example.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => null,
            'pppoe_username' => null,
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 700.00,
            'billing_day' => 1,
            'connection_date' => now()->subMonth(),
            'expiry_date' => now()->addDays(20),
        ]);
    }

    /**
     * 1. Super Admin can see Remote Router Access.
     */
    public function test_super_admin_can_see_remote_router_access(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithConfiguredRouter));

        $response->assertOk();
        $response->assertSee('Remote Router Access');
        $response->assertSee('id="customer-remote-router-access-btn"', false);
    }

    /**
     * 2. Valid configured management URL renders correctly.
     */
    public function test_valid_configured_management_url_renders_correctly(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithConfiguredRouter));

        $response->assertOk();
        $response->assertSee('https://webfig.rongdhonu.net:8443', false);
    }

    /**
     * 3. Link opens in a new tab.
     */
    public function test_link_opens_in_a_new_tab(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithConfiguredRouter));

        $response->assertOk();
        $response->assertSee('target="_blank"', false);
    }

    /**
     * 4. noopener/noreferrer protection exists.
     */
    public function test_noopener_noreferrer_protection_exists(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithConfiguredRouter));

        $response->assertOk();
        $response->assertSee('rel="noopener noreferrer"', false);
    }

    /**
     * 5. Router API credentials are never exposed in URL, HTML, JS, or attributes.
     */
    public function test_router_api_credentials_are_never_exposed(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithConfiguredRouter));

        $response->assertOk();
        $response->assertDontSee('SuperApiSecret999!');
        $response->assertDontSee('api_admin_user:SuperApiSecret999!');
        $response->assertDontSee('@webfig.rongdhonu.net');
    }

    /**
     * 6. API port is not automatically treated as WebFig URL.
     */
    public function test_api_port_is_not_automatically_treated_as_webfig_url(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithUnconfiguredRouter));

        $response->assertOk();
        // Should not guess an http://10.20.20.1:8728 link
        $response->assertDontSee('http://10.20.20.1:8728');
        $response->assertDontSee('https://10.20.20.1:8728');
        $response->assertDontSee('http://10.20.20.1:8729');
    }

    /**
     * 7. Missing management URL shows truthful Not Configured state.
     */
    public function test_missing_management_url_shows_truthful_not_configured_state(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithUnconfiguredRouter));

        $response->assertOk();
        $response->assertSee('Remote Access Not Configured');
        $response->assertSee('id="customer-remote-router-access-btn-disabled"', false);
        $response->assertSee('disabled', false);
    }

    /**
     * 8. Customer without router shows Router Not Assigned.
     */
    public function test_customer_without_router_shows_router_not_assigned(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithoutRouter));

        $response->assertOk();
        $response->assertSee('Router Not Assigned');
        $response->assertSee('id="customer-remote-router-access-btn-unassigned"', false);
        $response->assertSee('disabled', false);
    }

    /**
     * 9. Staff/view-only user cannot access remote router action.
     */
    public function test_staff_view_only_user_cannot_access_remote_router_action(): void
    {
        $response = $this->actingAs($this->staffUser)
            ->get(route('admin.customers.show', $this->customerWithConfiguredRouter));

        $response->assertOk();
        // Staff should not see remote router access button or the router URL
        $response->assertDontSee('id="customer-remote-router-access-btn"', false);
        $response->assertDontSee('https://webfig.rongdhonu.net:8443');
    }

    /**
     * 10. Customer Portal never exposes remote management URL.
     */
    public function test_customer_portal_never_exposes_remote_management_url(): void
    {
        $response = $this->actingAs($this->customerUser)
            ->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertDontSee('https://webfig.rongdhonu.net:8443');
        $response->assertDontSee('Remote Router Access');
        $response->assertDontSee('customer-remote-router-access-btn');
    }

    /**
     * 11. javascript:/data:/file: URLs are rejected.
     */
    public function test_dangerous_protocols_are_rejected(): void
    {
        // Model sanitization check
        $router = new Router([
            'remote_management_url' => 'javascript:alert(1)',
        ]);
        $this->assertNull($router->safe_remote_management_url);

        $router->remote_management_url = 'data:text/html,<script>alert(1)</script>';
        $this->assertNull($router->safe_remote_management_url);

        $router->remote_management_url = 'file:///etc/passwd';
        $this->assertNull($router->safe_remote_management_url);

        $router->remote_management_url = 'https://router.isp.net:8443';
        $this->assertEquals('https://router.isp.net:8443', $router->safe_remote_management_url);

        // Controller store validation check
        $responseStore = $this->actingAs($this->superAdmin)
            ->post(route('admin.routers.store'), [
                'name' => 'Bad URL Router',
                'ip_address' => '10.50.50.1',
                'username' => 'admin',
                'password' => 'pass123',
                'api_port' => 8728,
                'area_id' => $this->area->id,
                'remote_management_url' => 'javascript:alert(1)',
            ]);

        $responseStore->assertSessionHasErrors('remote_management_url');

        // Controller update validation check
        $responseUpdate = $this->actingAs($this->superAdmin)
            ->put(route('admin.routers.update', $this->routerWithRemoteUrl), [
                'name' => 'Updated Router',
                'ip_address' => '10.10.10.1',
                'username' => 'api_admin_user',
                'api_port' => 8728,
                'area_id' => $this->area->id,
                'remote_management_url' => 'data:text/html;base64,PHNjcmlwdD4=',
            ]);

        $responseUpdate->assertSessionHasErrors('remote_management_url');
    }

    /**
     * 12. Existing MikroTik API connection remains unchanged.
     */
    public function test_existing_mikrotik_api_connection_remains_unchanged(): void
    {
        $this->assertEquals('10.10.10.1', $this->routerWithRemoteUrl->ip_address);
        $this->assertEquals(8728, $this->routerWithRemoteUrl->api_port);
        $this->assertEquals(8729, $this->routerWithRemoteUrl->api_ssl_port);
        $this->assertFalse($this->routerWithRemoteUrl->use_ssl);
        $this->assertEquals('api_admin_user', $this->routerWithRemoteUrl->username);
        $this->assertEquals('SuperApiSecret999!', $this->routerWithRemoteUrl->password);

        // Check Router model helper methods if any exist
        $this->assertTrue($this->routerWithRemoteUrl->hasRemoteManagementUrl());
        $this->assertEquals('https://webfig.rongdhonu.net:8443', $this->routerWithRemoteUrl->safe_remote_management_url);
    }

    /**
     * 13. English/Bangla labels render without raw localization keys.
     */
    public function test_english_and_bangla_labels_render_without_raw_keys(): void
    {
        // English test
        App::setLocale('en');
        $this->assertEquals('Remote Router Access', __('customers.remote_router_access'));
        $this->assertEquals('Remote Access Not Configured', __('customers.remote_access_not_configured'));
        $this->assertEquals('Router Not Assigned', __('customers.router_not_assigned'));
        $this->assertEquals('Remote Management URL', __('customers.remote_management_url'));
        $this->assertStringNotContainsString('customers.', __('customers.remote_router_access'));

        // Bangla test
        App::setLocale('bn');
        $this->assertEquals('রিমোট রাউটার অ্যাক্সেস', __('customers.remote_router_access'));
        $this->assertEquals('রিমোট অ্যাক্সেস কনফিগার করা হয়নি', __('customers.remote_access_not_configured'));
        $this->assertEquals('রাউটার নির্ধারণ করা হয়নি', __('customers.router_not_assigned'));
        $this->assertEquals('রিমোট ম্যানেজমেন্ট URL', __('customers.remote_management_url'));
        $this->assertStringNotContainsString('customers.', __('customers.remote_router_access'));

        // Reset locale back to English for further tests
        App::setLocale('en');
    }
}
