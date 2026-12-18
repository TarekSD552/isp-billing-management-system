<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');

        $adminResponse = $this->get('/admin/dashboard');
        $adminResponse->assertRedirect('/login');
    }

    public function test_login_page_renders_with_dynamic_branding(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Rongdhonu.net');
        $response->assertSee('Tarek Rahaman');
        $response->assertSee('https://www.facebook.com/profile.php?id=100062564562333');
    }

    public function test_login_page_renders_password_show_hide_toggle(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('id="togglePasswordBtn"', false);
        $response->assertSee('aria-label="Show password"', false);
        $response->assertSee('id="eyeIcon"', false);
        $response->assertSee('id="eyeSlashIcon"', false);
        $response->assertSee('togglePasswordVisibility()', false);
    }

    public function test_admin_can_authenticate_and_access_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'tarek',
            'password' => 'password123',
            'portal_type' => 'admin',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();

        $dashboardResponse = $this->get('/admin/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Command Center');
        $dashboardResponse->assertSee('MikroTik: Not Configured');
    }

    public function test_customer_can_authenticate_and_access_customer_dashboard(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        $customerUser = User::create([
            'name' => 'Test Customer',
            'username' => 'testcustomer',
            'email' => 'customer@rongdhonu.net',
            'phone' => '01700000099',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);
        if ($customerRole) {
            $customerUser->roles()->sync([$customerRole->id]);
        }

        $response = $this->post('/login', [
            'login' => 'testcustomer',
            'password' => 'password123',
            'portal_type' => 'customer',
        ]);

        $response->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($customerUser);
    }

    public function test_admin_can_update_isp_branding_and_see_it_reflected(): void
    {
        $admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->actingAs($admin);

        $settingsPage = $this->get('/admin/settings');
        $settingsPage->assertStatus(200);
        $settingsPage->assertSee('Global ISP Settings');

        $updateResponse = $this->post('/admin/settings', [
            'system_name' => 'Rongdhonu Fiber Ltd',
            'isp_name' => 'Rongdhonu Fiber Ltd',
            'tagline' => 'Next Generation Broadband Network',
            'developer_credit' => '© Tarek Rahaman',
            'phone' => '+880 1900-112233',
            'email' => 'noc@rongdhonufiber.com',
            'currency_symbol' => '৳',
            'footer_text' => '© 2026 Rongdhonu Fiber Ltd. Designed by Tarek Rahaman',
            'billing_grace_days' => 5,
        ]);

        $updateResponse->assertRedirect('/admin/settings');
        $updateResponse->assertSessionHas('success');

        // Check that settings are updated in the database and displayed
        $this->assertEquals('Rongdhonu Fiber Ltd', setting('isp_name'));

        $dashboardResponse = $this->get('/admin/dashboard');
        $dashboardResponse->assertSee('Rongdhonu Fiber Ltd');
    }
}
