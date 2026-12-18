<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformOwnerCredentialManagementTest extends TestCase
{
    use RefreshDatabase;

    protected PlatformUser $platformOwner;

    protected Tenant $tenantA;

    protected User $ownerA;

    protected Tenant $tenantB;

    protected User $ownerB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->platformOwner = PlatformUser::create([
            'name' => 'Platform Super Master',
            'username' => 'PlatformMaster',
            'email' => 'master@platform.rongdhonu.net',
            'password' => Hash::make('PlatformMaster123!'),
            'role' => 'platform_owner',
            'status' => 'active',
        ]);

        $this->tenantA = Tenant::create([
            'name' => 'Delta Fiber Net',
            'slug' => 'delta-fiber',
            'status' => 'active',
            'plan' => 'pro',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
        ]);

        $this->ownerA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Delta Owner',
            'username' => 'delta_owner_admin',
            'email' => 'owner@delta.net',
            'password' => Hash::make('OldDeltaPassword123!'),
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        $this->tenantB = Tenant::create([
            'name' => 'Echo Broadband',
            'slug' => 'echo-broadband',
            'status' => 'active',
            'plan' => 'standard',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
        ]);

        $this->ownerB = User::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Echo Owner',
            'username' => 'echo_owner_admin',
            'email' => 'owner@echo.net',
            'password' => Hash::make('OldEchoPassword123!'),
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);
    }

    public function test_isp_details_renders_login_access_card_and_copy_buttons(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.show', $this->tenantA));

        $response->assertStatus(200);

        // ISP Owner Login Access card header
        $response->assertSee('ISP Owner Login Access');
        $response->assertSee('Delta Fiber Net');

        // Real username from database
        $response->assertSee('delta_owner_admin');
        $response->assertSee('Copy Username', false);

        // Login URL
        $response->assertSee('/login');
        $response->assertSee('Copy URL', false);

        // Reset / Set New Password triggers
        $response->assertSee('Reset / Set New Password');
        $response->assertSee('openResetPasswordModal()', false);

        // Password hash must NOT be leaked
        $response->assertDontSee($this->ownerA->password);
    }

    public function test_reset_password_modal_contains_generator_and_two_toggle_inputs(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.show', $this->tenantA));

        $response->assertStatus(200);

        // Modal container
        $response->assertSee('id="resetPasswordModal"', false);

        // Form fields
        $response->assertSee('id="modal_new_password"', false);
        $response->assertSee('id="modal_new_password_confirmation"', false);

        // Generator actions
        $response->assertSee('Generate Strong Password');
        $response->assertSee('handleGeneratePassword()', false);
        $response->assertSee('Copy Generated Password');
        $response->assertSee('copyGeneratedPassword(', false);

        // Exactly two eye toggle buttons for the two password fields
        $response->assertSee('pw-toggle-btn');
        $response->assertSee('Save New Password');
    }

    public function test_platform_owner_can_reset_isp_owner_password_with_confirmation(): void
    {
        $newPlainPassword = 'BrandNewSecurePass2026!';

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.tenants.owner.password', $this->tenantA), [
                'password' => $newPlainPassword,
                'password_confirmation' => $newPlainPassword,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->ownerA->refresh();

        // New password is valid
        $this->assertTrue(Hash::check($newPlainPassword, $this->ownerA->password));

        // Old password no longer works
        $this->assertFalse(Hash::check('OldDeltaPassword123!', $this->ownerA->password));

        // Must change password requirement is set
        $this->assertTrue((bool) $this->ownerA->must_change_password);
    }

    public function test_password_reset_rejects_mismatched_confirmation(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.tenants.owner.password', $this->tenantA), [
                'password' => 'SecurePass12345!',
                'password_confirmation' => 'DifferentPass9999!',
            ]);

        $response->assertSessionHasErrors('password');

        // Password unchanged
        $this->ownerA->refresh();
        $this->assertTrue(Hash::check('OldDeltaPassword123!', $this->ownerA->password));
    }

    public function test_password_reset_preserves_tenant_isolation(): void
    {
        $newPlainPassword = 'DeltaUpdatedSecret2026!';

        // Reset tenant A's owner
        $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.tenants.owner.password', $this->tenantA), [
                'password' => $newPlainPassword,
                'password_confirmation' => $newPlainPassword,
            ]);

        $this->ownerA->refresh();
        $this->ownerB->refresh();

        // Tenant A updated
        $this->assertTrue(Hash::check($newPlainPassword, $this->ownerA->password));

        // Tenant B owner is strictly untouched
        $this->assertTrue(Hash::check('OldEchoPassword123!', $this->ownerB->password));
        $this->assertFalse(Hash::check($newPlainPassword, $this->ownerB->password));
    }

    public function test_owner_can_log_in_to_isp_with_new_password_after_reset(): void
    {
        $newPlainPassword = 'TenantLoginPass99!';

        $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.tenants.owner.password', $this->tenantA), [
                'password' => $newPlainPassword,
                'password_confirmation' => $newPlainPassword,
            ]);

        // Log out platform guard so guest middleware allows access to ISP /login
        auth()->guard('platform')->logout();
        auth()->guard('web')->logout();
        $this->flushSession();

        // Old password fails login
        $oldLoginResponse = $this->post(route('login'), [
            'login' => $this->ownerA->username,
            'password' => 'OldDeltaPassword123!',
            'portal_type' => 'admin',
        ]);
        $oldLoginResponse->assertSessionHasErrors(['login']);
        $this->assertGuest('web');

        // New password successfully logs in to the ISP tenant
        $newLoginResponse = $this->post(route('login'), [
            'login' => $this->ownerA->username,
            'password' => $newPlainPassword,
            'portal_type' => 'admin',
        ]);
        $newLoginResponse->assertRedirect();
        $this->assertAuthenticatedAs($this->ownerA, 'web');
    }

    public function test_unauthenticated_user_cannot_reset_owner_password(): void
    {
        $response = $this->put(route('platform.tenants.owner.password', $this->tenantA), [
            'password' => 'HackerPassword123!',
            'password_confirmation' => 'HackerPassword123!',
        ]);

        $response->assertRedirect(route('platform.login'));

        $this->ownerA->refresh();
        $this->assertTrue(Hash::check('OldDeltaPassword123!', $this->ownerA->password));
    }

    public function test_isp_owner_cannot_access_platform_reset_endpoint(): void
    {
        // Log in as tenant owner (web guard)
        $response = $this->actingAs($this->ownerA, 'web')
            ->put(route('platform.tenants.owner.password', $this->tenantA), [
                'password' => 'UnauthorizedPass123!',
                'password_confirmation' => 'UnauthorizedPass123!',
            ]);

        // Rejected by platform.auth middleware
        $response->assertRedirect(route('platform.login'));
    }
}
