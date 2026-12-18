<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformAuthenticationFixRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $superAdmin;

    protected PlatformUser $platformOwner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu.net',
            'slug' => 'rongdhonu',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $admin = User::where('username', 'Rongdhonu')->first() ?? User::where('user_type', 'super_admin')->first();
        if (! $admin) {
            $admin = User::create([
                'name' => 'Rongdhonu Super Admin',
                'username' => 'Rongdhonu',
                'email' => 'superadmin@rongdhonu.net',
                'password' => Hash::make('Rongdhonu123'),
                'user_type' => 'super_admin',
                'status' => 'active',
                'tenant_id' => $this->tenant->id,
            ]);
        } else {
            $admin->update([
                'username' => 'Rongdhonu',
                'password' => Hash::make('Rongdhonu123'),
                'status' => 'active',
            ]);
        }
        $this->superAdmin = $admin;

        $owner = PlatformUser::where('username', 'RongdhonuSaas')->first() ?? PlatformUser::where('role', 'platform_owner')->first();
        if (! $owner) {
            $owner = PlatformUser::create([
                'name' => 'SaaS Master Owner',
                'username' => 'RongdhonuSaas',
                'email' => 'owner@platform.rongdhonu.net',
                'password' => Hash::make('RongdhonuSaas123'),
                'role' => 'platform_owner',
                'status' => 'active',
            ]);
        } else {
            $owner->update([
                'username' => 'RongdhonuSaas',
                'password' => Hash::make('RongdhonuSaas123'),
                'status' => 'active',
            ]);
        }
        $this->platformOwner = $owner;
    }

    /**
     * Test 1: Platform owner can successfully log in via exact username and is redirected to dashboard.
     */
    public function test_platform_owner_can_login_with_exact_username_and_redirect_to_dashboard(): void
    {
        $response = $this->post(route('platform.login.submit'), [
            'username' => 'RongdhonuSaas',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertTrue(Auth::guard('platform')->check());
        $this->assertSame($this->platformOwner->id, Auth::guard('platform')->id());
    }

    /**
     * Test 2: Platform owner can log in case-insensitively (lowercase).
     */
    public function test_platform_owner_can_login_case_insensitively(): void
    {
        $response = $this->post(route('platform.login.submit'), [
            'username' => 'rongdhonusaas',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertTrue(Auth::guard('platform')->check());
        $this->assertSame($this->platformOwner->id, Auth::guard('platform')->id());
    }

    /**
     * Test 3: Platform owner login accepts 'login' field as fallback for 'username'.
     */
    public function test_platform_owner_login_accepts_login_field(): void
    {
        $response = $this->post(route('platform.login.submit'), [
            'login' => 'RongdhonuSaas',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertTrue(Auth::guard('platform')->check());
    }

    /**
     * Test 4: Stale ISP intended URL in session is cleared and redirects to platform dashboard.
     */
    public function test_stale_isp_intended_url_is_cleared_on_platform_login(): void
    {
        $response = $this->withSession([
            'url.intended' => 'http://localhost/admin/dashboard',
        ])->post(route('platform.login.submit'), [
            'username' => 'RongdhonuSaas',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertFalse(session()->has('url.intended'));
    }

    /**
     * Test 5: Platform intended URL is preserved and redirects to requested platform route.
     */
    public function test_platform_intended_url_is_preserved_when_logging_in(): void
    {
        $response = $this->withSession([
            'url.intended' => 'http://localhost/platform/tenants',
        ])->post(route('platform.login.submit'), [
            'username' => 'RongdhonuSaas',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect('http://localhost/platform/tenants');
    }

    /**
     * Test 6: Invalid password returns validation error.
     */
    public function test_invalid_password_returns_generic_error(): void
    {
        $response = $this->from(route('platform.login'))->post(route('platform.login.submit'), [
            'username' => 'RongdhonuSaas',
            'password' => 'WrongPassword999',
        ]);

        $response->assertRedirect(route('platform.login'));
        $response->assertSessionHasErrors(['username']);
        $this->assertFalse(Auth::guard('platform')->check());
    }

    /**
     * Test 7: Empty credentials return validation error.
     */
    public function test_empty_credentials_return_validation_error(): void
    {
        $response = $this->from(route('platform.login'))->post(route('platform.login.submit'), [
            'username' => '',
            'password' => '',
        ]);

        $response->assertRedirect(route('platform.login'));
        $response->assertSessionHasErrors(['username']);
    }

    /**
     * Test 8: Inactive platform user cannot log in.
     */
    public function test_inactive_platform_user_cannot_login(): void
    {
        $this->platformOwner->update(['status' => 'suspended']);

        $response = $this->from(route('platform.login'))->post(route('platform.login.submit'), [
            'username' => 'RongdhonuSaas',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect(route('platform.login'));
        $response->assertSessionHasErrors(['username']);
        $this->assertFalse(Auth::guard('platform')->check());
    }

    /**
     * Test 9: Platform owner credentials submitted to unified /login authenticate on platform guard.
     */
    public function test_platform_owner_credentials_on_unified_login_authenticate_platform_guard(): void
    {
        $response = $this->from(route('login'))->post('/login', [
            'login' => 'RongdhonuSaas',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertFalse(Auth::guard('web')->check());
        $this->assertTrue(Auth::guard('platform')->check());
    }

    /**
     * Test 10: Super admin credentials submitted to /platform/login fail.
     */
    public function test_super_admin_credentials_fail_on_platform_login(): void
    {
        $response = $this->from(route('platform.login'))->post(route('platform.login.submit'), [
            'username' => 'Rongdhonu',
            'password' => 'Rongdhonu123',
        ]);

        $response->assertRedirect(route('platform.login'));
        $response->assertSessionHasErrors(['username']);
        $this->assertFalse(Auth::guard('platform')->check());
    }

    /**
     * Test 11: Unauthenticated access to /platform/dashboard redirects to /platform/login.
     */
    public function test_unauthenticated_platform_dashboard_redirects_to_login(): void
    {
        $response = $this->get(route('platform.dashboard'));

        $response->assertRedirect(route('platform.login'));
    }

    /**
     * Test 12: Authenticated platform owner can access /platform/dashboard.
     */
    public function test_authenticated_platform_owner_can_access_dashboard(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')->get(route('platform.dashboard'));

        $response->assertStatus(200);
    }

    /**
     * Test 13: Platform owner can log out.
     */
    public function test_platform_owner_can_logout(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')->post(route('platform.logout'));

        $response->assertRedirect(route('platform.login'));
        $this->assertFalse(Auth::guard('platform')->check());
    }

    /**
     * Test 14: Guest accessing /platform/login redirects to unified /login.
     */
    public function test_guest_accessing_platform_login_redirects_to_unified_login(): void
    {
        $response = $this->get(route('platform.login'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Test 15: Platform owner can log in using their email address.
     */
    public function test_platform_owner_can_login_with_email_address(): void
    {
        $response = $this->post(route('platform.login.submit'), [
            'username' => 'owner@platform.rongdhonu.net',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertTrue(Auth::guard('platform')->check());
        $this->assertSame($this->platformOwner->id, Auth::guard('platform')->id());
    }

    /**
     * Test 16: Platform owner can log in using case-insensitive email address.
     */
    public function test_platform_owner_can_login_with_case_insensitive_email(): void
    {
        $response = $this->post(route('platform.login.submit'), [
            'username' => 'OWNER@PLATFORM.RONGDHONU.NET',
            'password' => 'RongdhonuSaas123',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertTrue(Auth::guard('platform')->check());
        $this->assertSame($this->platformOwner->id, Auth::guard('platform')->id());
    }

    /**
     * Test 17: Platform owner password can be securely reset via Artisan command.
     */
    public function test_platform_owner_password_can_be_reset_via_command(): void
    {
        $this->artisan('platform:reset-password', [
            'username' => 'RongdhonuSaas',
            '--password' => 'NewStrongPass987!',
        ])->assertExitCode(0);

        // Verify old password fails
        $failResponse = $this->from(route('platform.login'))->post(route('platform.login.submit'), [
            'username' => 'RongdhonuSaas',
            'password' => 'RongdhonuSaas123',
        ]);
        $failResponse->assertRedirect(route('platform.login'));

        // Verify new password succeeds
        $successResponse = $this->post(route('platform.login.submit'), [
            'username' => 'RongdhonuSaas',
            'password' => 'NewStrongPass987!',
        ]);
        $successResponse->assertRedirect(route('platform.dashboard'));
        $this->assertTrue(Auth::guard('platform')->check());
    }
}
