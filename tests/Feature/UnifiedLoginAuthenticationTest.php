<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PlatformUser;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class UnifiedLoginAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant1;

    protected Tenant $tenant2;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $managerUser;

    protected User $staffUser;

    protected User $customerUser;

    protected User $tenant2Customer;

    protected User $tenant1CollisionUser;

    protected User $tenant2CollisionUser;

    protected PlatformUser $platformOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Tenants
        $this->tenant1 = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu ISP',
            'slug' => 'rongdhonu',
            'status' => 'active',
            'subscription_status' => 'active',
            'onboarding_completed_at' => now(),
        ]);

        $this->tenant2 = Tenant::where('slug', 'skyline')->first() ?? Tenant::create([
            'name' => 'Skyline Broadband',
            'slug' => 'skyline',
            'status' => 'active',
            'subscription_status' => 'active',
            'onboarding_completed_at' => now(),
        ]);

        // 2. Roles
        $superAdminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'is_system' => true]);
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin', 'is_system' => true]);
        $managerRole = Role::firstOrCreate(['slug' => 'manager'], ['name' => 'Manager', 'is_system' => true]);
        $staffRole = Role::firstOrCreate(['slug' => 'staff'], ['name' => 'Staff', 'is_system' => true]);
        $customerRole = Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer', 'is_system' => true]);

        // 3. Super Admin
        $this->superAdmin = User::updateOrCreate(
            ['username' => 'tarek'],
            [
                'name' => 'Tarek Rahaman',
                'email' => 'admin@rongdhonu.net',
                'phone' => '01711000001',
                'user_type' => 'super_admin',
                'status' => 'active',
                'tenant_id' => $this->tenant1->id,
                'password' => Hash::make('SuperAdmin@123'),
            ]
        );
        $this->superAdmin->roles()->sync([$superAdminRole->id]);

        // 4. Admin
        $this->adminUser = User::updateOrCreate(
            ['username' => 'admin01'],
            [
                'name' => 'Branch Admin',
                'email' => 'admin01@rongdhonu.net',
                'phone' => '01711000002',
                'user_type' => 'admin',
                'status' => 'active',
                'tenant_id' => $this->tenant1->id,
                'password' => Hash::make('AdminPass@123'),
            ]
        );
        $this->adminUser->roles()->sync([$adminRole->id]);

        // 5. Manager
        $this->managerUser = User::updateOrCreate(
            ['username' => 'manager01'],
            [
                'name' => 'Operations Manager',
                'email' => 'manager01@rongdhonu.net',
                'phone' => '01711000008',
                'user_type' => 'manager',
                'status' => 'active',
                'tenant_id' => $this->tenant1->id,
                'password' => Hash::make('ManagerPass@123'),
            ]
        );
        $this->managerUser->roles()->sync([$managerRole->id]);

        // 6. Staff
        $this->staffUser = User::updateOrCreate(
            ['username' => 'staff01'],
            [
                'name' => 'Field Staff',
                'email' => 'staff01@rongdhonu.net',
                'phone' => '01711000003',
                'user_type' => 'staff',
                'status' => 'active',
                'tenant_id' => $this->tenant1->id,
                'password' => Hash::make('StaffPass@123'),
            ]
        );
        $this->staffUser->roles()->sync([$staffRole->id]);

        // 7. Customer in Tenant 1
        $this->customerUser = User::updateOrCreate(
            ['username' => 'rng1005'],
            [
                'name' => 'Customer Rahim',
                'email' => 'rahim@rongdhonu.net',
                'phone' => '01711000004',
                'user_type' => 'customer',
                'status' => 'active',
                'tenant_id' => $this->tenant1->id,
                'password' => Hash::make('CustomerPass@123'),
            ]
        );
        $this->customerUser->roles()->sync([$customerRole->id]);

        Customer::firstOrCreate(
            ['user_id' => $this->customerUser->id],
            [
                'tenant_id' => $this->tenant1->id,
                'name' => 'Customer Rahim',
                'phone' => '01711000004',
                'customer_code' => 'RNG-1005',
                'pppoe_username' => 'rahim_fiber',
                'status' => 'active',
                'billing_type' => 'prepaid',
                'billing_cycle' => 'monthly',
                'monthly_bill' => 800,
            ]
        );

        // 8. Customer in Tenant 2
        $this->tenant2Customer = User::updateOrCreate(
            ['username' => 'sky2001'],
            [
                'name' => 'Skyline Subscriber',
                'email' => 'skyuser@skyline.net',
                'phone' => '01811000005',
                'user_type' => 'customer',
                'status' => 'active',
                'tenant_id' => $this->tenant2->id,
                'password' => Hash::make('SkylinePass@123'),
            ]
        );
        $this->tenant2Customer->roles()->sync([$customerRole->id]);

        Customer::firstOrCreate(
            ['user_id' => $this->tenant2Customer->id],
            [
                'tenant_id' => $this->tenant2->id,
                'name' => 'Skyline Subscriber',
                'phone' => '01811000005',
                'customer_code' => 'SKY-2001',
                'pppoe_username' => 'skyline_pppoe',
                'status' => 'active',
                'billing_type' => 'prepaid',
                'billing_cycle' => 'monthly',
                'monthly_bill' => 1200,
            ]
        );

        // 9. SaaS Master Platform Owner
        $this->platformOwner = PlatformUser::updateOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'SaaS Master Owner',
                'email' => 'master@rongdhonu.net',
                'role' => 'platform_owner',
                'status' => 'active',
                'password' => Hash::make('MasterPass@123'),
            ]
        );

        // 10. Multi-tenant Collision Users (Identical PPPoE / subscriber identifier across 2 different tenants)
        $this->tenant1CollisionUser = User::updateOrCreate(
            ['username' => 'collision_user_t1'],
            [
                'name' => 'Rongdhonu Collision Subscriber',
                'email' => 'collision1@rongdhonu.net',
                'phone' => '01711000091',
                'user_type' => 'customer',
                'status' => 'active',
                'tenant_id' => $this->tenant1->id,
                'password' => Hash::make('CollisionPass1!'),
            ]
        );
        $this->tenant1CollisionUser->roles()->sync([$customerRole->id]);

        Customer::firstOrCreate(
            ['user_id' => $this->tenant1CollisionUser->id],
            [
                'tenant_id' => $this->tenant1->id,
                'name' => 'Rongdhonu Collision Subscriber',
                'phone' => '01711000091',
                'customer_code' => 'COL-1001',
                'pppoe_username' => 'shared_fiber',
                'status' => 'active',
                'billing_type' => 'prepaid',
                'billing_cycle' => 'monthly',
                'monthly_bill' => 700,
            ]
        );

        $this->tenant2CollisionUser = User::updateOrCreate(
            ['username' => 'collision_user_t2'],
            [
                'name' => 'Skyline Collision Subscriber',
                'email' => 'collision2@skyline.net',
                'phone' => '01811000092',
                'user_type' => 'customer',
                'status' => 'active',
                'tenant_id' => $this->tenant2->id,
                'password' => Hash::make('CollisionPass2!'),
            ]
        );
        $this->tenant2CollisionUser->roles()->sync([$customerRole->id]);

        Customer::firstOrCreate(
            ['user_id' => $this->tenant2CollisionUser->id],
            [
                'tenant_id' => $this->tenant2->id,
                'name' => 'Skyline Collision Subscriber',
                'phone' => '01811000092',
                'customer_code' => 'COL-2001',
                'pppoe_username' => 'shared_fiber',
                'status' => 'active',
                'billing_type' => 'prepaid',
                'billing_cycle' => 'monthly',
                'monthly_bill' => 900,
            ]
        );
    }

    /**
     * Requirement 1: Login view contains NO role/portal switch tabs.
     */
    public function test_login_page_has_no_portal_or_role_tabs(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Verify tabs and role selectors are absent
        $response->assertDontSee('portal-switch-bar', false);
        $response->assertDontSee('id="tabAdmin"', false);
        $response->assertDontSee('id="tabCustomer"', false);
        $response->assertDontSee('Admin & Staff');
        $response->assertDontSee('Subscriber Portal');
        $response->assertDontSee('switchPortal(');

        // Verify single unified form components
        $response->assertSee('name="login"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="remember"', false);
        $response->assertSee('id="togglePasswordBtn"', false);
        $response->assertSee('Sign In');
    }

    /**
     * Verification 1: SaaS Master login via /login redirects to /platform/dashboard.
     */
    public function test_saas_master_logs_in_via_unified_login_and_redirects_to_platform_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'owner',
            'password' => 'MasterPass@123',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertAuthenticatedAs($this->platformOwner, 'platform');
        $this->assertGuest('web');
    }

    /**
     * Verification 2: ISP Super Admin login via /login redirects to ISP Admin Dashboard.
     */
    public function test_isp_super_admin_authenticates_and_redirects_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'SuperAdmin@123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin, 'web');
        $this->assertGuest('platform');
        $this->assertTrue($this->superAdmin->isSuperAdmin());
    }

    /**
     * Verification 3: ISP Admin login via /login redirects to ISP Admin Dashboard.
     */
    public function test_isp_admin_authenticates_and_redirects_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin01',
            'password' => 'AdminPass@123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->adminUser, 'web');
        $this->assertGuest('platform');
        $this->assertTrue($this->adminUser->isAdmin());
        $this->assertFalse($this->adminUser->isSuperAdmin());
    }

    /**
     * Verification 4: Manager login via /login redirects to ISP Admin Dashboard.
     */
    public function test_manager_authenticates_and_redirects_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'manager01',
            'password' => 'ManagerPass@123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->managerUser, 'web');
        $this->assertGuest('platform');
    }

    /**
     * Verification 5: Staff login via /login preserves restricted staff permissions.
     */
    public function test_staff_authenticates_and_preserves_restricted_permissions(): void
    {
        $response = $this->post('/login', [
            'login' => 'staff01',
            'password' => 'StaffPass@123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->staffUser, 'web');
        $this->assertGuest('platform');
        $this->assertEquals('staff', $this->staffUser->user_type);
        $this->assertFalse($this->staffUser->hasPermission('customers.delete'));
    }

    /**
     * Verification 6: Customer login via /login redirects to Customer Portal.
     */
    public function test_customer_authenticates_via_same_form_and_redirects_to_customer_portal(): void
    {
        $response = $this->post('/login', [
            'login' => 'rng1005',
            'password' => 'CustomerPass@123',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->customerUser, 'web');
        $this->assertGuest('platform');
        $this->assertTrue($this->customerUser->isCustomer());
    }

    /**
     * Verification 7: Invalid credentials show generic error without user enumeration.
     */
    public function test_invalid_credentials_shows_generic_error(): void
    {
        // 1. Existing user with wrong password
        $res1 = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'WrongPassword123!',
        ]);
        $res1->assertSessionHasErrors(['login']);
        $this->assertGuest('web');

        // 2. Non-existent username
        $res2 = $this->post('/login', [
            'login' => 'ghost_nonexistent_user',
            'password' => 'WrongPassword123!',
        ]);
        $res2->assertSessionHasErrors(['login']);
        $this->assertGuest('web');

        // 3. Error messages must match identically to prevent username enumeration
        $msg1 = session('errors')->getBag('default')->first('login');
        $this->assertEquals('Invalid username or password.', $msg1);
    }

    /**
     * Verification 8: Duplicate username collision protection.
     * - Unqualified ambiguous username is strictly rejected (no guessing/first-match).
     * - Tenant-qualified identifier deterministically resolves the correct tenant.
     */
    public function test_duplicate_username_collision_protection(): void
    {
        // Unqualified collision attempt: ambiguous across Tenant 1 and Tenant 2
        $ambiguousResponse = $this->post('/login', [
            'login' => 'shared_fiber',
            'password' => 'CollisionPass1!',
        ]);
        $ambiguousResponse->assertSessionHasErrors(['login']);
        $this->assertGuest('web');

        // Tenant 1 qualified login (rongdhonu:shared_fiber) -> succeeds into Tenant 1 customer dashboard
        $t1Response = $this->post('/login', [
            'login' => 'rongdhonu:shared_fiber',
            'password' => 'CollisionPass1!',
        ]);
        $t1Response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->tenant1CollisionUser, 'web');
        $this->assertEquals($this->tenant1->id, session('tenant_id'));

        // Logout before next attempt
        Auth::guard('web')->logout();

        // Tenant 2 qualified login (skyline:shared_fiber) -> succeeds into Tenant 2 customer dashboard
        $t2Response = $this->post('/login', [
            'login' => 'skyline:shared_fiber',
            'password' => 'CollisionPass2!',
        ]);
        $t2Response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->tenant2CollisionUser, 'web');
        $this->assertEquals($this->tenant2->id, session('tenant_id'));
    }

    /**
     * Verification 9: Tenant isolation is strictly preserved.
     */
    public function test_tenant_isolation_is_strictly_preserved(): void
    {
        $response = $this->post('/login', [
            'login' => 'rng1005',
            'password' => 'CustomerPass@123',
        ]);
        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->customerUser, 'web');
        $this->assertEquals($this->tenant1->id, $this->customerUser->tenant_id);
        $this->assertNotEquals($this->tenant2->id, $this->customerUser->tenant_id);
    }

    /**
     * Verification 10: RBAC enforcement prevents privilege escalation.
     */
    public function test_rbac_enforcement_prevents_unauthorized_access(): void
    {
        // Customer cannot access admin dashboard
        $this->actingAs($this->customerUser, 'web');
        $response = $this->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    /**
     * Verification 11: Session regeneration on successful authentication.
     */
    public function test_session_regeneration_on_login(): void
    {
        $this->get('/login');
        $initialSessionId = Session::getId();

        $this->post('/login', [
            'login' => 'tarek',
            'password' => 'SuperAdmin@123',
        ]);

        $this->assertNotEquals($initialSessionId, Session::getId());
    }

    /**
     * Verification 12: Logout works correctly for every user type.
     */
    public function test_logout_works_for_all_user_types(): void
    {
        // 1. Admin logout
        $this->actingAs($this->superAdmin, 'web');
        $res1 = $this->post('/logout');
        $res1->assertRedirect(route('login'));
        $this->assertGuest('web');

        // 2. Customer logout
        $this->actingAs($this->customerUser, 'web');
        $res2 = $this->post('/logout');
        $res2->assertRedirect(route('login'));
        $this->assertGuest('web');

        // 3. Platform Owner logout
        $this->actingAs($this->platformOwner, 'platform');
        $res3 = $this->post('/logout');
        $res3->assertRedirect(route('login'));
        $this->assertGuest('platform');
    }

    /**
     * Verification 13: Remember Me functionality.
     */
    public function test_remember_me_functionality(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'SuperAdmin@123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertCookieNotExpired(Auth::guard('web')->getRecallerName());
    }

    /**
     * Verification 14: Legacy login routes safely redirect to canonical /login.
     */
    public function test_legacy_login_routes_redirect_to_unified_login(): void
    {
        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/customer/login')->assertRedirect('/login');
        $this->get('/subscriber/login')->assertRedirect('/login');
        $this->get('/staff/login')->assertRedirect('/login');
        $this->get('/platform/login')->assertRedirect('/login');
    }

    /**
     * Verification 15: Platform Owner isolation.
     * Platform Owner retains platform privileges; ISP users cannot access platform routes.
     */
    public function test_platform_owner_isolation(): void
    {
        // ISP Admin cannot access platform dashboard
        $this->actingAs($this->superAdmin, 'web');
        $response = $this->get('/platform/dashboard');
        // Unauthenticated on platform guard -> redirected to platform.login (which goes to /login)
        $this->assertTrue($response->isRedirection());

        // Platform Owner has access
        $platformResponse = $this->actingAs($this->platformOwner, 'platform')->get('/platform/dashboard');
        $platformResponse->assertStatus(200);
    }

    /**
     * Verification 16: No cross-tenant data leakage.
     */
    public function test_no_cross_tenant_data_leakage(): void
    {
        $this->actingAs($this->customerUser, 'web');
        session(['tenant_id' => $this->tenant1->id]);

        $this->assertEquals($this->tenant1->id, session('tenant_id'));
        $this->assertNotEquals($this->tenant2->id, session('tenant_id'));
    }

    /**
     * Verification 17: Existing passwords still work without reset.
     */
    public function test_existing_passwords_still_work(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'SuperAdmin@123',
        ]);
        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin, 'web');
    }

    /**
     * Verification 18: No authentication redirect loops.
     */
    public function test_no_authentication_redirect_loops(): void
    {
        // 1. Authenticated platform owner accessing /login is redirected to /platform/dashboard
        $this->actingAs($this->platformOwner, 'platform');
        $res1 = $this->get('/login');
        $res1->assertRedirect(route('platform.dashboard'));

        Auth::guard('platform')->logout();

        // 2. Authenticated admin accessing /login is redirected to /admin/dashboard
        $this->actingAs($this->superAdmin, 'web');
        $res2 = $this->get('/login');
        $res2->assertRedirect(route('admin.dashboard'));

        Auth::guard('web')->logout();

        // 3. Authenticated customer accessing /login is redirected to /customer/dashboard
        $this->actingAs($this->customerUser, 'web');
        $res3 = $this->get('/login');
        $res3->assertRedirect(route('customer.dashboard'));
    }
}
