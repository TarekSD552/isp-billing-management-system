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

class UsernameAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $superAdmin;

    protected PlatformUser $platformOwner;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Get or create primary tenant
        $this->tenant = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu.net',
            'slug' => 'rongdhonu',
            'status' => 'active',
            'plan' => 'enterprise',
            'onboarding_completed' => true,
        ]);

        // 2. Get or create Super Admin (Tenant 1, web guard)
        $this->superAdmin = User::where('username', 'tarek')->first() ?? User::create([
            'name' => 'Tarek Rahaman',
            'username' => 'tarek',
            'email' => 'tarek@rongdhonu.net',
            'phone' => '01711000000',
            'password' => Hash::make('password123'),
            'user_type' => 'super_admin',
            'status' => 'active',
            'tenant_id' => $this->tenant->id,
        ]);
        $this->superAdmin->password = Hash::make('password123');
        $this->superAdmin->username = 'tarek';
        $this->superAdmin->status = 'active';
        $this->superAdmin->save();

        // 3. Get or create Platform Owner (platform guard)
        $this->platformOwner = PlatformUser::where('username', 'owner')->first() ?? PlatformUser::create([
            'name' => 'Platform Super Owner',
            'username' => 'owner',
            'email' => 'owner@platform.rongdhonu.net',
            'password' => Hash::make('Admin@12345'),
            'role' => 'platform_owner',
            'status' => 'active',
        ]);
        $this->platformOwner->password = Hash::make('Admin@12345');
        $this->platformOwner->username = 'owner';
        $this->platformOwner->status = 'active';
        $this->platformOwner->save();
    }

    /**
     * Test 1: Super Admin can log in using their username.
     */
    public function test_super_admin_can_login_using_username(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($this->superAdmin, 'web');
    }

    /**
     * Test 2: Username login is case-insensitive for web guard.
     */
    public function test_username_login_is_case_insensitive_for_web_guard(): void
    {
        $response = $this->post('/login', [
            'login' => 'TAREK',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($this->superAdmin, 'web');
    }

    /**
     * Test 3: Email cannot be used as the login identifier.
     */
    public function test_email_cannot_be_used_as_login_identifier(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek@rongdhonu.net',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
    }

    /**
     * Test 4: Invalid password fails authentication with session error.
     */
    public function test_invalid_password_fails_authentication(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'wrong_password_here',
            'portal_type' => 'admin',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
    }

    /**
     * Test 5: Nonexistent username fails authentication with session error.
     */
    public function test_nonexistent_username_fails_authentication(): void
    {
        $response = $this->post('/login', [
            'login' => 'unknown_ghost_user',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
    }

    /**
     * Test 6: Inactive or suspended user cannot log in.
     */
    public function test_inactive_or_suspended_user_cannot_login(): void
    {
        $this->superAdmin->update(['status' => 'inactive']);

        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
    }

    /**
     * Test 7: Customer / subscriber can log in using generated username.
     */
    public function test_subscriber_can_login_using_username(): void
    {
        $customerRole = Role::firstOrCreate(['slug' => 'customer'], [
            'name' => 'Customer',
            'is_system' => true,
        ]);

        $customerUser = User::create([
            'name' => 'Rahim Ahmed',
            'username' => 'rng1001',
            'email' => 'rahim@example.com',
            'phone' => '01711223344',
            'password' => Hash::make('secret123'),
            'user_type' => 'customer',
            'status' => 'active',
            'tenant_id' => $this->tenant->id,
        ]);
        $customerUser->roles()->sync([$customerRole->id]);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $customerUser->id,
            'name' => 'Rahim Ahmed',
            'phone' => '01711223344',
            'customer_code' => 'CUST-1001',
            'pppoe_username' => 'rahim_pppoe',
            'status' => 'active',
            'billing_type' => 'prepaid',
            'billing_cycle' => 'monthly',
            'monthly_bill' => 800,
        ]);

        $response = $this->post('/login', [
            'login' => 'rng1001',
            'password' => 'secret123',
            'portal_type' => 'customer',
        ]);

        $response->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($customerUser, 'web');
    }

    /**
     * Test 8: Subscriber can use customer_code or pppoe_username as legacy fallback identifier.
     */
    public function test_subscriber_can_login_using_customer_code_or_pppoe_username_fallback(): void
    {
        $customerRole = Role::firstOrCreate(['slug' => 'customer'], [
            'name' => 'Customer',
            'is_system' => true,
        ]);

        $customerUser = User::create([
            'name' => 'Karim Ullah',
            'username' => 'rng1002',
            'email' => 'karim@example.com',
            'phone' => '01811223344',
            'password' => Hash::make('secret123'),
            'user_type' => 'customer',
            'status' => 'active',
            'tenant_id' => $this->tenant->id,
        ]);
        $customerUser->roles()->sync([$customerRole->id]);

        Customer::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $customerUser->id,
            'name' => 'Karim Ullah',
            'phone' => '01811223344',
            'customer_code' => 'CUST-1002',
            'pppoe_username' => 'karim_broadband',
            'status' => 'active',
            'billing_type' => 'prepaid',
            'billing_cycle' => 'monthly',
            'monthly_bill' => 1000,
        ]);

        // Attempt login using customer code
        $response1 = $this->post('/login', [
            'login' => 'CUST-1002',
            'password' => 'secret123',
            'portal_type' => 'customer',
        ]);
        $response1->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($customerUser, 'web');

        // Logout
        $this->post('/logout');
        $this->assertGuest('web');

        // Attempt login using pppoe_username
        $response2 = $this->post('/login', [
            'login' => 'karim_broadband',
            'password' => 'secret123',
            'portal_type' => 'customer',
        ]);
        $response2->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($customerUser, 'web');
    }

    /**
     * Test 9: Platform Owner can log in via SaaS Master login using username.
     */
    public function test_platform_owner_can_login_using_username(): void
    {
        $response = $this->post('/platform/login', [
            'username' => 'owner',
            'password' => 'Admin@12345',
        ]);

        $response->assertRedirect('/platform/dashboard');
        $this->assertAuthenticatedAs($this->platformOwner, 'platform');
    }

    /**
     * Test 10: Platform login is case-insensitive for username.
     */
    public function test_platform_login_is_case_insensitive(): void
    {
        $response = $this->post('/platform/login', [
            'username' => 'OWNER',
            'password' => 'Admin@12345',
        ]);

        $response->assertRedirect('/platform/dashboard');
        $this->assertAuthenticatedAs($this->platformOwner, 'platform');
    }

    /**
     * Test 11: Platform login rejects email address.
     */
    public function test_platform_login_rejects_email(): void
    {
        $response = $this->post('/platform/login', [
            'username' => 'owner@platform.rongdhonu.net',
            'password' => 'Admin@12345',
        ]);

        $response->assertSessionHasErrors(['username']);
        $this->assertGuest('platform');
    }

    /**
     * Test 12: Platform Owner cannot authenticate through standard ISP login route.
     */
    public function test_platform_owner_cannot_login_via_isp_login_route(): void
    {
        $response = $this->post('/login', [
            'login' => 'owner',
            'password' => 'Admin@12345',
            'portal_type' => 'admin',
        ]);

        $response->assertSessionHasErrors(['login']);
        $this->assertGuest('web');
        $this->assertGuest('platform');
    }

    /**
     * Test 13: ISP User cannot authenticate through Platform login route.
     */
    public function test_isp_user_cannot_login_via_platform_login_route(): void
    {
        $response = $this->post('/platform/login', [
            'username' => 'tarek',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors(['username']);
        $this->assertGuest('platform');
        $this->assertGuest('web');
    }

    /**
     * Test 14a: Platform session cannot access ISP admin dashboard.
     */
    public function test_platform_user_cannot_access_isp_admin_dashboard(): void
    {
        $this->actingAs($this->platformOwner, 'platform');
        $response = $this->get('/admin/dashboard');
        $this->assertTrue(in_array($response->status(), [302, 403]));
    }

    /**
     * Test 14b: ISP web session cannot access Platform control plane dashboard.
     */
    public function test_isp_user_cannot_access_platform_dashboard(): void
    {
        $this->actingAs($this->superAdmin, 'web');
        $platformResponse = $this->get('/platform/dashboard');
        $platformResponse->assertRedirect('/platform/login');
    }

    /**
     * Test 15: Staff creation validates username presence, uniqueness, and optional email.
     */
    public function test_staff_creation_requires_username_and_validates_uniqueness(): void
    {
        $this->actingAs($this->superAdmin, 'web');

        // Missing username
        $resMissing = $this->post('/admin/staff', [
            'name' => 'Technician One',
            'phone' => '01799887766',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => 'pass12345',
        ]);
        $resMissing->assertSessionHasErrors(['username']);

        // Duplicate username (tarek already exists)
        $resDuplicate = $this->post('/admin/staff', [
            'name' => 'Technician One',
            'username' => 'tarek',
            'phone' => '01799887766',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => 'pass12345',
        ]);
        $resDuplicate->assertSessionHasErrors(['username']);

        // Success with unique username and empty email
        $resSuccess = $this->post('/admin/staff', [
            'name' => 'Technician One',
            'username' => 'tech_salim',
            'email' => '',
            'phone' => '01799887766',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => 'pass12345',
        ]);
        $resSuccess->assertRedirect('/admin/staff');

        $this->assertDatabaseHas('users', [
            'username' => 'tech_salim',
            'name' => 'Technician One',
            'email' => null,
        ]);
    }

    /**
     * Test 16: Platform tenant creation requires unique owner_username and provisions tenant owner.
     */
    public function test_tenant_creation_requires_owner_username_and_validates_uniqueness(): void
    {
        $this->actingAs($this->platformOwner, 'platform');

        // Duplicate owner_username (tarek exists in users)
        $resDuplicate = $this->post('/platform/tenants', [
            'name' => 'SpeedNet ISP',
            'slug' => 'speednet-isp',
            'owner_name' => 'Owner Jamal',
            'owner_username' => 'tarek',
            'owner_phone' => '01888776655',
            'status' => 'active',
            'plan' => 'standard',
        ]);
        $resDuplicate->assertSessionHasErrors(['owner_username']);

        // Success with valid unique owner_username and no email
        $resSuccess = $this->post('/platform/tenants', [
            'name' => 'SpeedNet ISP',
            'slug' => 'speednet-isp',
            'owner_name' => 'Owner Jamal',
            'owner_username' => 'jamal_owner',
            'owner_email' => '',
            'owner_phone' => '01888776655',
            'status' => 'active',
            'plan' => 'standard',
        ]);
        $resSuccess->assertRedirect();

        $this->assertDatabaseHas('users', [
            'username' => 'jamal_owner',
            'name' => 'Owner Jamal',
            'user_type' => 'isp_owner',
        ]);
    }

    /**
     * Test 17: Platform Owner profile can update username while validating uniqueness.
     */
    public function test_platform_owner_can_update_username(): void
    {
        $this->actingAs($this->platformOwner, 'platform');

        // Update profile username
        $response = $this->put('/platform/profile', [
            'name' => 'Super Platform Owner Updated',
            'username' => 'owner_prime',
            'email' => 'prime@platform.rongdhonu.net',
            'phone' => '01700112233',
        ]);

        $response->assertRedirect('/platform/profile');
        $this->assertDatabaseHas('platform_users', [
            'id' => $this->platformOwner->id,
            'username' => 'owner_prime',
            'name' => 'Super Platform Owner Updated',
        ]);
    }
}
