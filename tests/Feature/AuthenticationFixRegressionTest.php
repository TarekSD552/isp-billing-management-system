<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PlatformUser;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationFixRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant1;

    protected Tenant $tenant2;

    protected User $superAdmin;

    protected User $tenant1CustomerUser;

    protected Customer $tenant1Customer;

    protected User $tenant2CustomerUser;

    protected Customer $tenant2Customer;

    protected PlatformUser $platformOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->tenant1 = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu.net',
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

        $superAdminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin', 'is_system' => true]);
        $customerRole = Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer', 'is_system' => true]);

        // 1. Super Admin (tenant 1, username tarek)
        $this->superAdmin = User::updateOrCreate(
            ['username' => 'tarek'],
            [
                'name' => 'Tarek Rahaman',
                'email' => 'admin@rongdhonu.net',
                'phone' => '01711000001',
                'user_type' => 'super_admin',
                'status' => 'active',
                'tenant_id' => $this->tenant1->id,
                'password' => Hash::make('password123'),
            ]
        );
        $this->superAdmin->roles()->sync([$superAdminRole->id]);

        // 2. Tenant 1 Customer
        $this->tenant1CustomerUser = User::updateOrCreate(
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
        $this->tenant1CustomerUser->roles()->sync([$customerRole->id]);

        $this->tenant1Customer = Customer::firstOrCreate(
            ['user_id' => $this->tenant1CustomerUser->id],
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

        // 3. Tenant 2 Customer (Cross-Tenant Subscriber)
        $this->tenant2CustomerUser = User::updateOrCreate(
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
        $this->tenant2CustomerUser->roles()->sync([$customerRole->id]);

        $this->tenant2Customer = Customer::firstOrCreate(
            ['user_id' => $this->tenant2CustomerUser->id],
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

        // 4. Platform User (SaaS Master)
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
    }

    /**
     * Test 1: Super Admin can log in with exact username tarek.
     */
    public function test_super_admin_tarek_can_login_successfully(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin, 'web');
    }

    /**
     * Test 2: Super Admin login is case-insensitive and trims whitespace.
     */
    public function test_super_admin_login_case_insensitivity_and_whitespace(): void
    {
        // Uppercase
        $resUpper = $this->post('/login', [
            'login' => 'TAREK',
            'password' => 'password123',
        ]);
        $resUpper->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin, 'web');

        $this->post('/logout');

        // Mixed case with spaces
        $resSpace = $this->post('/login', [
            'login' => '  Tarek  ',
            'password' => 'password123',
        ]);
        $resSpace->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin, 'web');
    }

    /**
     * Test 3: Cross-tenant subscriber can log in using customer_code across tenant boundaries.
     */
    public function test_cross_tenant_subscriber_can_login_using_customer_code(): void
    {
        $response = $this->post('/login', [
            'login' => 'SKY-2001',
            'password' => 'SkylinePass@123',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->tenant2CustomerUser, 'web');
        $this->assertEquals($this->tenant2->id, session('tenant_id'));
    }

    /**
     * Test 4: Cross-tenant subscriber can log in using pppoe_username.
     */
    public function test_cross_tenant_subscriber_can_login_using_pppoe_username(): void
    {
        $response = $this->post('/login', [
            'login' => 'skyline_pppoe',
            'password' => 'SkylinePass@123',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->tenant2CustomerUser, 'web');
    }

    /**
     * Test 5: Subscriber can log in using phone number in different formatting styles.
     */
    public function test_subscriber_can_login_using_formatted_phone(): void
    {
        // Standard phone
        $res1 = $this->post('/login', [
            'login' => '01811000005',
            'password' => 'SkylinePass@123',
        ]);
        $res1->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->tenant2CustomerUser, 'web');

        $this->post('/logout');

        // +880 international format
        $res2 = $this->post('/login', [
            'login' => '+8801811000005',
            'password' => 'SkylinePass@123',
        ]);
        $res2->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->tenant2CustomerUser, 'web');
    }

    /**
     * Test 6: Username collision fallback allows subscriber with matching pppoe_username to log in.
     */
    public function test_username_collision_fallback_authenticates_customer(): void
    {
        // Create another customer whose pppoe_username is tarek
        $customerRole = Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer', 'is_system' => true]);

        $tarekCustomerUser = User::create([
            'username' => 'cust_tarek_sub',
            'name' => 'Tarek Customer',
            'email' => 'tarek.cust@test.net',
            'phone' => '01799881122',
            'user_type' => 'customer',
            'status' => 'active',
            'tenant_id' => $this->tenant1->id,
            'password' => Hash::make('SubscriberSecretPass!'),
        ]);
        $tarekCustomerUser->roles()->sync([$customerRole->id]);

        Customer::create([
            'tenant_id' => $this->tenant1->id,
            'user_id' => $tarekCustomerUser->id,
            'name' => 'Tarek Customer',
            'phone' => '01799881122',
            'customer_code' => 'RDN-9999',
            'pppoe_username' => 'tarek',
            'status' => 'active',
            'billing_type' => 'prepaid',
            'billing_cycle' => 'monthly',
            'monthly_bill' => 500,
        ]);

        // Attempt login with 'tarek' and the subscriber's password
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'SubscriberSecretPass!',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($tarekCustomerUser, 'web');
    }

    /**
     * Test 7: Email address cannot be used as the login identifier.
     */
    public function test_email_cannot_be_used_as_login_identifier(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin@rongdhonu.net',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
    }

    /**
     * Test 8: Platform Owner (SaaS Master) cannot authenticate via unified ISP login.
     */
    public function test_saas_master_owner_cannot_login_via_unified_isp_route(): void
    {
        $response = $this->post('/login', [
            'login' => 'owner',
            'password' => 'MasterPass@123',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
        $this->assertGuest('platform');
    }

    /**
     * Test 9: Inactive user cannot authenticate.
     */
    public function test_inactive_user_cannot_login(): void
    {
        $this->superAdmin->status = 'suspended';
        $this->superAdmin->save();

        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
    }

    /**
     * Test 10: Wrong password returns generic Invalid username or password error.
     */
    public function test_wrong_password_returns_generic_error(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'IncorrectPassword!',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
        $this->assertEquals('Invalid username or password.', session('errors')->getBag('default')->first('login'));
    }
}
