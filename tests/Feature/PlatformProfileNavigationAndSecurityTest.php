<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformProfileNavigationAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected PlatformUser $platformOwner;

    protected Tenant $tenant;

    protected User $tenantUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $owner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first()
            ?? PlatformUser::where('username', 'RongdhonuSaas')->first()
            ?? new PlatformUser;

        $owner->fill([
            'name' => 'Root Platform Owner',
            'username' => 'RongdhonuSaas',
            'email' => 'owner@platform.rongdhonu.net',
            'password' => Hash::make('SaaS@2026#Master'),
            'role' => 'super_owner',
            'status' => 'active',
        ])->save();

        $this->platformOwner = $owner;

        $this->tenant = Tenant::first() ?? Tenant::create([
            'name' => 'Apex Broadband',
            'slug' => 'apex-broadband',
            'status' => 'active',
            'plan' => 'standard',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
        ]);

        $this->tenantUser = User::where('tenant_id', $this->tenant->id)->first() ?? User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Tenant Operator',
            'username' => 'tenant_operator',
            'email' => 'operator@apexbroadband.test',
            'password' => Hash::make('password'),
            'user_type' => 'tenant_user',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    /**
     * Test 1: Platform profile route renders only account details and highlights My Profile nav.
     */
    public function test_platform_profile_page_renders_only_account_details_and_highlights_profile_nav(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.profile'));

        $response->assertStatus(200);
        $response->assertViewIs('platform.profile.index');

        // Shows Platform Owner account details
        $response->assertSee('Platform Super Owner');
        $response->assertSee('Account Details');
        $response->assertSee('Display Name');
        $response->assertSee('name="name"', false);
        $response->assertSee('Username');
        $response->assertSee('name="username"', false);
        $response->assertSee('Email');
        $response->assertSee('name="email"', false);
        $response->assertSee('Save Profile Details');

        // Does NOT show the password update form
        $response->assertDontSee('id="current_password"', false);
        $response->assertDontSee('id="password_confirmation"', false);
        $response->assertDontSee('Change Password');

        // Assert sidebar active states: nav-platform-profile is active, nav-platform-security is inactive
        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/id="nav-platform-profile"[^>]*class="[^"]*\bactive\b[^"]*"/',
            $content,
            'My Profile sidebar item should have active class'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/id="nav-platform-security"[^>]*class="[^"]*\bactive\b[^"]*"/',
            $content,
            'Security sidebar item should NOT have active class on profile page'
        );
    }

    /**
     * Test 2: Platform security route renders dedicated password form and highlights Security nav.
     */
    public function test_platform_security_page_renders_dedicated_security_form_and_highlights_security_nav(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.profile.security'));

        $response->assertStatus(200);
        $response->assertViewIs('platform.profile.security');

        // Shows Security / Password fields
        $response->assertSee('Security / Password');
        $response->assertSee('Update Password');
        $response->assertSee('Current Password');
        $response->assertSee('name="current_password"', false);
        $response->assertSee('New Password');
        $response->assertSee('name="password"', false);
        $response->assertSee('Confirm New Password');
        $response->assertSee('name="password_confirmation"', false);
        $response->assertSee('Change Password');

        // Does NOT show the account details form
        $response->assertDontSee('Save Profile Details');
        $response->assertDontSee('name="name"', false);

        // Exactly one functional show/hide toggle per password field (3 fields -> 3 toggles)
        $content = $response->getContent();
        $this->assertSame(3, substr_count($content, 'pw-toggle-wrap'));
        $this->assertSame(3, substr_count($content, 'pw-toggle-btn'));
        $this->assertSame(3, substr_count($content, 'pw-eye-show'));
        $this->assertSame(3, substr_count($content, 'pw-eye-hide'));

        // Assert sidebar active states: nav-platform-security is active, nav-platform-profile is inactive
        $this->assertMatchesRegularExpression(
            '/id="nav-platform-security"[^>]*class="[^"]*\bactive\b[^"]*"/',
            $content,
            'Security sidebar item should have active class'
        );
        $this->assertDoesNotMatchRegularExpression(
            '/id="nav-platform-profile"[^>]*class="[^"]*\bactive\b[^"]*"/',
            $content,
            'My Profile sidebar item should NOT have active class on security page'
        );
    }

    /**
     * Test 3: Platform profile update succeeds with valid data.
     */
    public function test_platform_owner_can_update_profile_details(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.profile.update'), [
                'name' => 'Updated Master Admin',
                'username' => 'RongdhonuSaas',
                'email' => 'updated_owner@platform.rongdhonu.net',
            ]);

        $response->assertRedirect(route('platform.profile'));
        $response->assertSessionHas('success');

        $this->platformOwner->refresh();
        $this->assertSame('Updated Master Admin', $this->platformOwner->name);
        $this->assertSame('updated_owner@platform.rongdhonu.net', $this->platformOwner->email);
    }

    /**
     * Test 4: Platform profile update fails when validation rules are violated.
     */
    public function test_platform_owner_profile_update_validation_errors(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.profile.update'), [
                'name' => '',
                'username' => '',
                'email' => 'invalid-email-format',
            ]);

        $response->assertSessionHasErrors(['name', 'username', 'email']);
    }

    /**
     * Test 5: Password change succeeds with correct current password and redirects to security page.
     */
    public function test_platform_owner_can_update_password(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.profile.password'), [
                'current_password' => 'SaaS@2026#Master',
                'password' => 'NewSecurePassword@2026!',
                'password_confirmation' => 'NewSecurePassword@2026!',
            ]);

        $response->assertRedirect(route('platform.profile.security'));
        $response->assertSessionHas('success');

        $this->platformOwner->refresh();
        $this->assertTrue(Hash::check('NewSecurePassword@2026!', $this->platformOwner->password));
    }

    /**
     * Test 6: Password change fails when current password is wrong.
     */
    public function test_platform_owner_password_update_fails_with_incorrect_current_password(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.profile.password'), [
                'current_password' => 'WrongCurrentPassword123!',
                'password' => 'NewSecurePassword@2026!',
                'password_confirmation' => 'NewSecurePassword@2026!',
            ]);

        $response->assertSessionHasErrors(['current_password']);
    }

    /**
     * Test 7: Password change fails when confirmation does not match.
     */
    public function test_platform_owner_password_update_fails_with_mismatched_confirmation(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.profile.password'), [
                'current_password' => 'SaaS@2026#Master',
                'password' => 'NewSecurePassword@2026!',
                'password_confirmation' => 'DifferentPassword@2026!',
            ]);

        $response->assertSessionHasErrors(['password']);
    }

    /**
     * Test 8: Password change fails when new password is too short.
     */
    public function test_platform_owner_password_update_fails_when_new_password_too_short(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.profile.password'), [
                'current_password' => 'SaaS@2026#Master',
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);

        $response->assertSessionHasErrors(['password']);
    }

    /**
     * Test 9: Unauthorized guest cannot access platform profile or security pages.
     */
    public function test_unauthorized_guest_cannot_access_platform_profile_or_security(): void
    {
        $this->get(route('platform.profile'))
            ->assertRedirect(route('platform.login'));

        $this->get(route('platform.profile.security'))
            ->assertRedirect(route('platform.login'));
    }

    /**
     * Test 10: Tenant user cannot access platform profile or security pages.
     */
    public function test_tenant_user_cannot_access_platform_profile_or_security(): void
    {
        $this->actingAs($this->tenantUser)
            ->get(route('platform.profile'))
            ->assertRedirect(route('platform.login'));

        $this->actingAs($this->tenantUser)
            ->get(route('platform.profile.security'))
            ->assertRedirect(route('platform.login'));
    }
}
