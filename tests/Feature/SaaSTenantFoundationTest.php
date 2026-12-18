<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SaaSTenantFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_initial_rongdhonu_tenant_is_preserved_in_database(): void
    {
        $tenant = Tenant::where('slug', 'rongdhonu')->first();

        $this->assertNotNull($tenant, 'Initial Rongdhonu tenant must exist');
        $this->assertEquals('Rongdhonu.net', $tenant->name);
        $this->assertEquals('active', $tenant->status);
        $this->assertEquals('Asia/Dhaka', $tenant->timezone);
        $this->assertEquals('BDT', $tenant->currency);
        $this->assertNotEmpty($tenant->uuid);
    }

    public function test_existing_users_are_associated_with_initial_tenant(): void
    {
        $tenant = Tenant::where('slug', 'rongdhonu')->first();
        $this->assertNotNull($tenant);

        $users = User::all();
        $this->assertGreaterThan(0, $users->count());

        foreach ($users as $user) {
            $this->assertEquals($tenant->id, $user->tenant_id, "User {$user->email} must belong to initial tenant");
            $this->assertInstanceOf(Tenant::class, $user->tenant);
            $this->assertEquals($tenant->id, $user->tenant->id);
        }
    }

    public function test_tenant_context_and_helper_resolves_current_tenant(): void
    {
        $context = app(TenantContext::class);
        $tenant = Tenant::where('slug', 'rongdhonu')->first();

        $context->set($tenant);
        $this->assertTrue($context->check());
        $this->assertEquals($tenant->id, $context->id());
        $this->assertEquals($tenant->id, tenant('id'));
        $this->assertEquals('Rongdhonu.net', tenant('name'));
        $this->assertEquals('Asia/Dhaka', tenant('timezone'));
        $this->assertEquals('BDT', tenant('currency'));

        $context->clear();
        $this->assertFalse($context->check());
    }

    public function test_tenant_model_helpers_and_status_transitions(): void
    {
        $tenant = Tenant::create([
            'name' => 'Apex Broadband',
            'owner_name' => 'Rahim Chowdhury',
            'email' => 'rahim@apexbroadband.net',
            'phone' => '01700000001',
            'status' => 'active',
        ]);

        $this->assertNotEmpty($tenant->uuid);
        $this->assertEquals('apex-broadband', $tenant->slug);
        $this->assertTrue($tenant->isActive());
        $this->assertFalse($tenant->isSuspended());

        // Suspend
        $tenant->suspend();
        $this->assertEquals('suspended', $tenant->status);
        $this->assertTrue($tenant->isSuspended());
        $this->assertFalse($tenant->isActive());

        // Activate
        $tenant->activate();
        $this->assertEquals('active', $tenant->status);
        $this->assertTrue($tenant->isActive());
    }

    public function test_guest_is_redirected_to_platform_login_when_accessing_platform_dashboard(): void
    {
        $response = $this->get('/platform/dashboard');
        $response->assertRedirect('/platform/login');

        $tenantResponse = $this->get('/platform/tenants');
        $tenantResponse->assertRedirect('/platform/login');
    }

    public function test_normal_isp_user_and_super_admin_cannot_access_platform_dashboard(): void
    {
        // Authenticate as ISP Super Admin on 'web' guard
        $ispUser = User::where('role', 'super_admin')->first();
        if (! $ispUser) {
            $ispUser = User::first();
        }

        $this->actingAs($ispUser, 'web');

        // Accessing platform routes with ISP auth must redirect to /platform/login or deny access
        $response = $this->get('/platform/dashboard');
        $response->assertRedirect('/platform/login');

        $responseTenants = $this->get('/platform/tenants');
        $responseTenants->assertRedirect('/platform/login');
    }

    public function test_platform_owner_can_login_via_platform_guard(): void
    {
        $response = $this->post('/platform/login', [
            'username' => 'owner',
            'password' => 'PlatformOwner2026!',
        ]);

        $response->assertRedirect('/platform/dashboard');
        $this->assertAuthenticated('platform');
    }

    public function test_platform_owner_login_fails_with_invalid_password(): void
    {
        $response = $this->post('/platform/login', [
            'username' => 'owner',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest('platform');
    }

    public function test_platform_owner_can_view_dashboard_with_real_metrics(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();

        $response = $this->actingAs($platformOwner, 'platform')->get('/platform/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Platform Owner Command Center');
        $response->assertSee('Total Tenants');
        $response->assertSee('Active Tenants');
        $response->assertSee('Suspended');
        $response->assertSee('Rongdhonu.net');
    }

    public function test_platform_owner_can_view_tenants_index(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();

        $response = $this->actingAs($platformOwner, 'platform')->get('/platform/tenants');

        $response->assertStatus(200);
        $response->assertSee('ISP Tenants Directory');
        $response->assertSee('Rongdhonu.net');
        $response->assertSee('rongdhonu');
    }

    public function test_platform_owner_can_provision_new_tenant(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();

        $response = $this->actingAs($platformOwner, 'platform')->post('/platform/tenants', [
            'name' => 'Metro Fiber Network',
            'slug' => 'metro-fiber',
            'owner_name' => 'Zubair Hossain',
            'email' => 'contact@metrofiber.bd',
            'phone' => '01811223344',
            'address' => 'Mirpur-10, Dhaka',
            'status' => 'active',
            'timezone' => 'Asia/Dhaka',
            'currency' => 'BDT',
            'plan' => 'standard',
            'billing_interval' => 'monthly',
            'subscription_price' => 5000,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tenants', [
            'name' => 'Metro Fiber Network',
            'slug' => 'metro-fiber',
            'email' => 'contact@metrofiber.bd',
            'status' => 'active',
        ]);
    }

    public function test_platform_owner_can_view_tenant_details(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();
        $tenant = Tenant::where('slug', 'rongdhonu')->first();

        $response = $this->actingAs($platformOwner, 'platform')->get("/platform/tenants/{$tenant->id}");

        $response->assertStatus(200);
        $response->assertSee($tenant->name);
        $response->assertSee($tenant->uuid);
        $response->assertSee('ISP Company Information');
    }

    public function test_platform_owner_can_edit_tenant(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();
        $tenant = Tenant::create([
            'name' => 'Old Name ISP',
            'slug' => 'old-name-isp',
            'status' => 'active',
        ]);

        $response = $this->actingAs($platformOwner, 'platform')->put("/platform/tenants/{$tenant->id}", [
            'name' => 'New Name ISP',
            'slug' => 'new-name-isp',
            'status' => 'active',
            'owner_name' => 'Updated Owner',
        ]);

        $response->assertRedirect("/platform/tenants/{$tenant->id}");
        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'name' => 'New Name ISP',
            'slug' => 'new-name-isp',
            'owner_name' => 'Updated Owner',
        ]);
    }

    public function test_platform_owner_can_suspend_and_activate_tenant(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();
        $tenant = Tenant::create([
            'name' => 'Test ISP To Suspend',
            'slug' => 'test-isp-to-suspend',
            'status' => 'active',
        ]);

        // Suspend
        $responseSuspend = $this->actingAs($platformOwner, 'platform')
            ->post("/platform/tenants/{$tenant->id}/suspend");

        $responseSuspend->assertRedirect();
        $this->assertEquals('suspended', $tenant->fresh()->status);

        // Activate
        $responseActivate = $this->actingAs($platformOwner, 'platform')
            ->post("/platform/tenants/{$tenant->id}/activate");

        $responseActivate->assertRedirect();
        $this->assertEquals('active', $tenant->fresh()->status);
    }

    public function test_platform_owner_can_logout(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();

        $response = $this->actingAs($platformOwner, 'platform')->post('/platform/logout');

        $response->assertRedirect('/platform/login');
        $this->assertGuest('platform');
    }

    public function test_platform_owner_can_filter_and_search_tenants(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();

        Tenant::create([
            'name' => 'Delta Broadband Network',
            'slug' => 'delta-broadband',
            'status' => 'suspended',
        ]);

        // Search matching Rongdhonu
        $response = $this->actingAs($platformOwner, 'platform')->get('/platform/tenants?search=Rongdhonu');
        $response->assertStatus(200);
        $response->assertSee('Rongdhonu.net');
        $response->assertDontSee('Delta Broadband Network');

        // Filter status = suspended
        $responseSuspended = $this->actingAs($platformOwner, 'platform')->get('/platform/tenants?status=suspended');
        $responseSuspended->assertStatus(200);
        $responseSuspended->assertSee('Delta Broadband Network');
    }

    public function test_platform_settings_and_profile_are_accessible_by_platform_owner(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();

        $settingsResponse = $this->actingAs($platformOwner, 'platform')->get('/platform/settings');
        $settingsResponse->assertStatus(200);
        $settingsResponse->assertSee('Platform Configuration');
        $settingsResponse->assertSee('Runtime Environment');
        $settingsResponse->assertSee('SaaS Tenancy Architecture');

        $profileResponse = $this->actingAs($platformOwner, 'platform')->get('/platform/profile');
        $profileResponse->assertStatus(200);
        $profileResponse->assertSee('Account Details');
        $profileResponse->assertSee($platformOwner->email);
    }

    public function test_platform_owner_can_update_profile_and_password(): void
    {
        $platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first();

        // Update profile
        $updateProfile = $this->actingAs($platformOwner, 'platform')->put('/platform/profile', [
            'name' => 'Updated Super Owner',
            'username' => 'owner',
            'email' => 'newowner@platform.rongdhonu.net',
        ]);
        $updateProfile->assertRedirect('/platform/profile');
        $this->assertDatabaseHas('platform_users', [
            'id' => $platformOwner->id,
            'name' => 'Updated Super Owner',
            'username' => 'owner',
            'email' => 'newowner@platform.rongdhonu.net',
        ]);

        // Update password
        $updatePassword = $this->actingAs($platformOwner->fresh(), 'platform')->put('/platform/profile/password', [
            'current_password' => 'PlatformOwner2026!',
            'password' => 'NewOwnerSecurePassword2026!',
            'password_confirmation' => 'NewOwnerSecurePassword2026!',
        ]);
        $updatePassword->assertRedirect(route('platform.profile.security'));
        $this->assertTrue(Hash::check('NewOwnerSecurePassword2026!', $platformOwner->fresh()->password));
    }
}
