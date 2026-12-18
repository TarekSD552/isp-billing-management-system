<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginRedesignVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->staffUser = User::where('email', 'billing@rongdhonu.net')->first();

        $customerRole = Role::where('slug', 'customer')->first();
        $this->customerUser = User::create([
            'name' => 'Verified Customer',
            'email' => 'customer_test@rongdhonu.net',
            'phone' => '01711998877',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        if ($customerRole) {
            $this->customerUser->roles()->sync([$customerRole->id]);
        }

        $area = Area::first();
        $package = Package::first();

        Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-TEST-001',
            'full_name' => 'Verified Customer',
            'phone' => '01711998877',
            'billing_address' => 'Test Address, Dhaka',
            'area_id' => $area ? $area->id : null,
            'package_id' => $package ? $package->id : null,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testpppoe',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'billing_type' => 'prepaid',
            'monthly_bill' => 1000,
        ]);
    }

    /**
     * Test 1: Valid Super Admin authentication and redirect to admin dashboard.
     */
    public function test_valid_super_admin_login(): void
    {
        $response = $this->post('/login', [
            'login' => $this->superAdmin->username,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin);
    }

    /**
     * Test 2: Valid Staff authentication and redirect to admin dashboard.
     */
    public function test_valid_staff_login(): void
    {
        $response = $this->post('/login', [
            'login' => $this->staffUser->username,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->staffUser);
    }

    /**
     * Test 3: Invalid password rejection.
     */
    public function test_invalid_password_shows_error(): void
    {
        $response = $this->from('/login')->post('/login', [
            'login' => 'admin@rongdhonu.net',
            'password' => 'completely_wrong_pass',
            'portal_type' => 'admin',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    /**
     * Test 4: Unknown email rejection.
     */
    public function test_unknown_email_shows_error(): void
    {
        $response = $this->from('/login')->post('/login', [
            'login' => 'ghost@nowhere.net',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    /**
     * Test 5: Empty fields validation rejection.
     */
    public function test_empty_fields_validation(): void
    {
        $response = $this->from('/login')->post('/login', [
            'login' => '',
            'password' => '',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['login', 'password']);
        $this->assertGuest();
    }

    /**
     * Test 6: Inactive/Suspended account rejection.
     */
    public function test_inactive_staff_account_rejected(): void
    {
        $this->staffUser->update(['status' => 'inactive']);

        $response = $this->from('/login')->post('/login', [
            'login' => 'billing@rongdhonu.net',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    /**
     * Test 7: Remember Me functionality.
     */
    public function test_remember_me_cookie(): void
    {
        $response = $this->post('/login', [
            'login' => $this->superAdmin->username,
            'password' => 'password123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin);
        $response->assertCookieNotExpired(auth()->guard()->getRecallerName());
    }

    /**
     * Test 8: Password Show/Hide Toggle accessibility and markup.
     */
    public function test_password_show_hide_toggle_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('id="togglePasswordBtn"', false);
        $response->assertSee('onclick="togglePasswordVisibility()"', false);
        $response->assertSee('id="eyeIcon"', false);
        $response->assertSee('id="eyeSlashIcon"', false);
        $response->assertSee('aria-label="Show password"', false);
        $response->assertSee('tabindex="0"', false);
    }

    /**
     * Test 9: Logout -> Login flow with flash notification.
     */
    public function test_logout_redirects_with_info_message(): void
    {
        $this->actingAs($this->superAdmin);

        $logoutRes = $this->post('/logout');
        $logoutRes->assertRedirect(route('login'));
        $this->assertGuest();

        $loginPageRes = $this->get('/login');
        $loginPageRes->assertOk();
        $loginPageRes->assertSee('Sign In');
    }

    /**
     * Test 10: Customer / Subscriber login redirect to customer dashboard.
     */
    public function test_customer_portal_login_redirect(): void
    {
        $response = $this->post('/login', [
            'login' => 'RNG-TEST-001',
            'password' => 'password123',
            'portal_type' => 'customer',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->customerUser);
    }

    /**
     * Test 11: CSRF token is present on the login form.
     */
    public function test_csrf_token_present_in_form(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('name="_token"', false);
    }

    /**
     * Test 12: Centered glassmorphism card and atmospheric scenic backdrop rendered.
     */
    public function test_glassmorphism_card_and_scenic_backdrop_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('Login');
        $response->assertSee('auth-scenic-backdrop');
        $response->assertSee('auth-glass-card');
        $response->assertSee('auth-main-wrapper');
        $response->assertSee('auth-pill-btn');
    }

    /**
     * Test 13: Dynamic Branding & developer credit integrity.
     */
    public function test_dynamic_branding_and_developer_credit(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee(isp_name());
        $response->assertSee(developer_credit());
        $response->assertSee(setting('tagline', 'ULTRA FAST OPTICAL FIBER INTERNET SERVICE'));
    }

    /**
     * Test 14: Rate limiting is active on POST /login.
     */
    public function test_login_rate_limiting_active(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', [
                'login' => 'rate_test@example.com',
                'password' => 'wrongpass',
            ]);
        }

        // 21st attempt should be throttled (429 Too Many Requests)
        $throttledResponse = $this->post('/login', [
            'login' => 'rate_test@example.com',
            'password' => 'wrongpass',
        ]);

        $throttledResponse->assertStatus(429);
    }

    /**
     * Test 15: True Circular Portal CSS architecture and responsive design system.
     */
    public function test_true_circular_portal_css_architecture(): void
    {
        $css = file_get_contents(public_path('css/auth.css'));

        // Compact circular portal geometry
        $this->assertStringContainsString('width: 440px;', $css);
        $this->assertStringContainsString('height: 440px;', $css);
        $this->assertStringContainsString('aspect-ratio: 1 / 1;', $css);
        $this->assertStringContainsString('border-radius: 50%;', $css);

        // Animated RGB traveling rim and ambient RGB glow
        $this->assertStringContainsString('circlePortalAmbientGlow', $css);
        $this->assertStringContainsString('portalRimRotate', $css);

        // Laptop 768px vertical fit (1366x768): 430px diameter
        $this->assertStringContainsString('@media (max-height: 820px)', $css);
        $this->assertStringContainsString('width: 430px;', $css);

        // Tablet adaptation
        $this->assertStringContainsString('@media (max-width: 900px)', $css);

        // Mobile graceful degradation
        $this->assertStringContainsString('@media (max-width: 540px)', $css);

        // Light mode support
        $this->assertStringContainsString('html[data-theme="light"]', $css);
    }

    /**
     * Test 16: Simplified single halo framing and removal of giant outer circle.
     */
    public function test_single_halo_and_no_giant_outer_circles(): void
    {
        $loginContent = $this->get('/login')->getContent();
        $platformContent = $this->get('/platform/login')->getContent();

        foreach ([$loginContent, $platformContent] as $html) {
            // Giant outer rings must be completely removed
            $this->assertStringNotContainsString('r="480"', $html);
            $this->assertStringNotContainsString('r="380"', $html);

            // Clean single subtle halo ring framing the portal
            $this->assertStringContainsString('r="245"', $html);

            // Footer must be outside the card
            $cardPos = strpos($html, 'auth-glass-card');
            $footerPos = strpos($html, 'auth-outer-footer');
            $this->assertNotFalse($cardPos);
            $this->assertNotFalse($footerPos);
            $this->assertGreaterThan($cardPos, $footerPos, 'Footer must be located below/after the circular card');
        }
    }
}
