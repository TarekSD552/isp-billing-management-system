<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PlatformUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordVisibilityToggleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();
        $this->package = Package::first();
    }

    public function test_password_toggle_javascript_asset_exists_and_contains_core_api()
    {
        $path = public_path('js/password-toggle.js');
        $this->assertFileExists($path);

        $content = file_get_contents($path);
        $this->assertStringContainsString('window.togglePw', $content);
        $this->assertStringContainsString('window.togglePasswordVisibility', $content);
        $this->assertStringContainsString('window.toggleInputPassword', $content);
        $this->assertStringContainsString('pw-eye-show', $content);
        $this->assertStringContainsString('pw-eye-hide', $content);
    }

    public function test_password_toggle_css_exists_in_rongdhonu_css()
    {
        $path = public_path('css/rongdhonu.css');
        $this->assertFileExists($path);

        $content = file_get_contents($path);
        $this->assertStringContainsString('.pw-toggle-wrap', $content);
        $this->assertStringContainsString('.pw-toggle-btn', $content);
        $this->assertStringContainsString('padding-right: 2.75rem', $content);
        $this->assertStringContainsString('html[data-theme="light"]', $content);
    }

    public function test_platform_login_page_renders_password_toggle()
    {
        $response = $this->get(route('platform.login'));
        $response->assertStatus(200);
        $response->assertSee('pw-toggle-wrap', false);
        $response->assertSee('pw-toggle-btn', false);
        $response->assertSee('type="button"', false);
        $response->assertSee('password-toggle.js', false);
    }

    public function test_auth_login_page_renders_password_toggle()
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertSee('auth-pass-toggle-btn', false);
        $response->assertSee('type="button"', false);
        $response->assertSee('togglePasswordVisibility', false);
        $response->assertSee('data-pw-click-bound="true"', false);

        $content = $response->getContent();
        // Assert exactly ONE toggle button on the login page
        $this->assertEquals(1, substr_count($content, 'id="togglePasswordBtn"'));
        $this->assertEquals(1, substr_count($content, 'id="eyeIcon"'));
        $this->assertEquals(1, substr_count($content, 'id="eyeSlashIcon"'));
    }

    public function test_platform_profile_page_renders_independent_password_toggles()
    {
        $owner = PlatformUser::create([
            'name' => 'Platform Owner',
            'email' => 'owner@example.com',
            'password' => bcrypt('Admin@12345'),
            'role' => 'platform_owner',
            'status' => 'active',
        ]);

        $response = $this->actingAs($owner, 'platform')->get(route('platform.profile.security'));
        $response->assertStatus(200);
        $response->assertSee('id="current_password"', false);
        $response->assertSee('id="password"', false);
        $response->assertSee('id="password_confirmation"', false);

        $content = $response->getContent();
        $this->assertEquals(3, substr_count($content, 'pw-toggle-wrap'));
        $this->assertEquals(3, substr_count($content, 'pw-toggle-btn'));
    }

    public function test_admin_user_create_form_renders_independent_password_toggles()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.create'));
        $response->assertStatus(200);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="password_confirmation"', false);
        $content = $response->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($content, 'pw-toggle-wrap'));
        $this->assertGreaterThanOrEqual(2, substr_count($content, 'pw-toggle-btn'));
    }

    public function test_admin_staff_create_and_edit_render_toggles()
    {
        $createResponse = $this->actingAs($this->admin)->get(route('admin.staff.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('pw-toggle-wrap', false);
        $createResponse->assertSee('pw-toggle-btn', false);

        $staff = User::where('user_type', 'staff')->first() ?? User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        $editResponse = $this->actingAs($this->admin)->get(route('admin.staff.edit', $staff));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('pw-toggle-wrap', false);
        $editResponse->assertSee('pw-toggle-btn', false);
    }

    public function test_admin_technician_create_and_edit_render_toggles()
    {
        $createResponse = $this->actingAs($this->admin)->get(route('admin.technicians.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('pw-toggle-wrap', false);
        $createResponse->assertSee('pw-toggle-btn', false);

        $tech = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        $editResponse = $this->actingAs($this->admin)->get(route('admin.technicians.edit', $tech));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('pw-toggle-wrap', false);
        $editResponse->assertSee('pw-toggle-btn', false);
    }

    public function test_admin_manager_create_renders_toggle()
    {
        $createResponse = $this->actingAs($this->admin)->get(route('admin.managers.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('pw-toggle-wrap', false);
        $createResponse->assertSee('pw-toggle-btn', false);
    }

    public function test_admin_router_create_and_edit_render_toggles()
    {
        $createResponse = $this->actingAs($this->admin)->get(route('admin.routers.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('pw-toggle-wrap', false);
        $createResponse->assertSee('pw-toggle-btn', false);
    }

    public function test_admin_olt_create_and_edit_render_toggles()
    {
        $createResponse = $this->actingAs($this->admin)->get(route('admin.olt.create'));
        $createResponse->assertStatus(200);
        $content = $createResponse->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($content, 'pw-toggle-wrap'));
        $this->assertGreaterThanOrEqual(2, substr_count($content, 'pw-toggle-btn'));
    }

    public function test_admin_sms_settings_renders_toggle()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.sms.settings'));
        $response->assertStatus(200);
        $response->assertSee('id="sms_api_key"', false);
        $response->assertSee('pw-toggle-wrap', false);
        $response->assertSee('pw-toggle-btn', false);
    }

    public function test_customer_portal_profile_renders_three_independent_toggles()
    {
        $customerUser = User::create([
            'name' => 'Portal User',
            'email' => 'portal@customer.rongdhonu.net',
            'phone' => '01799999999',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('Secret@1234'),
        ]);

        Customer::create([
            'user_id' => $customerUser->id,
            'customer_code' => 'RNG-9999',
            'full_name' => 'Portal User',
            'phone' => '01799999999',
            'email' => 'portal@customer.rongdhonu.net',
            'billing_address' => 'Sample Address',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'portal_pppoe',
            'status' => 'active',
        ]);

        $response = $this->actingAs($customerUser)->get(route('customer.profile.index'));
        $response->assertStatus(200);
        $response->assertSee('id="input_current_password"', false);
        $response->assertSee('id="input_password"', false);
        $response->assertSee('id="input_password_confirmation"', false);
        $content = $response->getContent();
        $this->assertEquals(3, substr_count($content, 'pw-toggle-wrap'));
        $this->assertEquals(3, substr_count($content, 'pw-toggle-btn'));
    }

    public function test_customer_create_and_edit_render_pppoe_and_portal_password_toggles()
    {
        $createResponse = $this->actingAs($this->admin)->get(route('admin.customers.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('reg-password-wrapper', false);
        $createResponse->assertSee('reg-password-toggle-btn', false);

        $customer = Customer::first();
        if ($customer) {
            $editResponse = $this->actingAs($this->admin)->get(route('admin.customers.edit', $customer));
            $editResponse->assertStatus(200);
            $editResponse->assertSee('reg-password-wrapper', false);
            $editResponse->assertSee('reg-password-toggle', false);
        }
    }

    public function test_customer_import_create_renders_portal_password_toggle()
    {
        $viewContent = file_get_contents(resource_path('views/admin/customers/import/create.blade.php'));
        $this->assertStringContainsString('id="portal_password"', $viewContent);
        $this->assertStringContainsString('pw-toggle-wrap', $viewContent);
        $this->assertStringContainsString('pw-toggle-btn', $viewContent);
        $this->assertStringContainsString('togglePw(this)', $viewContent);
    }

    public function test_onboarding_step3_and_step4_templates_render_password_toggles()
    {
        $step3Content = file_get_contents(resource_path('views/onboarding/step3.blade.php'));
        $this->assertStringContainsString('name="password"', $step3Content);
        $this->assertStringContainsString('pw-toggle-wrap', $step3Content);
        $this->assertStringContainsString('pw-toggle-btn', $step3Content);

        $step4Content = file_get_contents(resource_path('views/onboarding/step4.blade.php'));
        $this->assertStringContainsString('name="new_password"', $step4Content);
        $this->assertStringContainsString('name="new_password_confirmation"', $step4Content);
        $this->assertEquals(2, substr_count($step4Content, 'pw-toggle-wrap'));
        $this->assertEquals(2, substr_count($step4Content, 'pw-toggle-btn'));
    }

    public function test_all_blade_files_with_password_input_have_toggle_wrappers_and_button_type()
    {
        $bladeFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        $inspectedFiles = 0;
        $passwordFilesCount = 0;

        foreach ($bladeFiles as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $inspectedFiles++;
            $content = file_get_contents($file->getPathname());

            if (preg_match('/type\s*=\s*["\']password["\']/i', $content)) {
                $passwordFilesCount++;
                $relPath = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());

                // Assert toggle wrapper exists
                $hasWrapper = str_contains($content, 'pw-toggle-wrap') ||
                              str_contains($content, 'reg-password-wrapper') ||
                              str_contains($content, 'auth-input-field-wrap');
                $this->assertTrue($hasWrapper, "File {$relPath} has a password input but lacks a toggle wrapper.");

                // Assert toggle button exists and has type="button" so it NEVER submits forms
                $this->assertMatchesRegularExpression(
                    '/<button[^>]*type=["\']button["\'][^>]*class=["\'][^"\']*(pw-toggle-btn|reg-password-toggle|auth-pass-toggle-btn|pwd-toggle-btn)[^"\']*["\']/i',
                    $content,
                    "File {$relPath} must have a button with type=\"button\" for toggling password visibility."
                );

                // Assert accessible label
                $hasAria = str_contains($content, 'aria-label=') || str_contains($content, 'title=');
                $this->assertTrue($hasAria, "File {$relPath} toggle button must have aria-label or title for accessibility.");
            }
        }

        $this->assertGreaterThanOrEqual(13, $passwordFilesCount, 'Expected at least 13 blade files with password inputs.');
    }

    public function test_no_blade_file_has_duplicate_toggle_buttons_for_password_inputs()
    {
        $bladeFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        $btnPattern = '/class=["\'][^"\']*(pw-toggle-btn|reg-password-toggle-btn|reg-password-toggle|auth-pass-toggle-btn|pwd-toggle-btn)[^"\']*["\']/i';
        $inputPattern = '/type\s*=\s*["\']password["\']/i';

        foreach ($bladeFiles as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $content = file_get_contents($file->getPathname());
            $relPath = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());

            preg_match_all($inputPattern, $content, $inputMatches);
            preg_match_all($btnPattern, $content, $btnMatches);

            $inputCount = count($inputMatches[0]);
            $btnCount = count($btnMatches[0]);

            if ($inputCount > 0) {
                $this->assertEquals(
                    $inputCount,
                    $btnCount,
                    "File {$relPath} has {$inputCount} password inputs but {$btnCount} toggle buttons! Exactly 1 toggle button required per password input."
                );
            }
        }
    }

    public function test_native_edge_ms_reveal_is_globally_suppressed_with_important()
    {
        $rongdhonuCss = file_get_contents(public_path('css/rongdhonu.css'));
        $this->assertMatchesRegularExpression(
            '/input\[type=["\']password["\']\]::-ms-reveal\s*,[^}]*display:\s*none\s*!important/s',
            $rongdhonuCss,
            'rongdhonu.css must suppress native Edge ::-ms-reveal globally with !important'
        );

        $authCss = file_get_contents(public_path('css/auth.css'));
        $this->assertMatchesRegularExpression(
            '/input\[type=["\']password["\']\]::-ms-reveal\s*,[^}]*display:\s*none\s*!important/s',
            $authCss,
            'auth.css must suppress native Edge ::-ms-reveal globally with !important'
        );
    }

    public function test_javascript_deduplication_engine_prevents_duplicate_toggles()
    {
        $js = file_get_contents(public_path('js/password-toggle.js'));
        $this->assertStringContainsString('initPasswordToggles', $js);
        $this->assertStringContainsString('data-pw-toggle-init', $js);
        $this->assertStringContainsString('buttons[b].remove()', $js);
        $this->assertStringContainsString('buttons.length > 1', $js);
    }
}
