<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalThemeSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);
    }

    public function test_admin_dashboard_renders_theme_architecture_default_light(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('data-theme="light"', false);
        $response->assertSee('id="themeToggleBtn"', false);
        $response->assertSee('class="theme-icon-sun"', false);
        $response->assertSee('class="theme-icon-moon"', false);
        $response->assertSee('theme.js', false);
        $response->assertSee('Anti-Flash Theme Initializer', false);
    }

    public function test_admin_dashboard_respects_dark_theme_cookie_and_attribute(): void
    {
        $response = $this->actingAs($this->admin)
            ->withCookie('theme', 'dark')
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('data-theme="dark"', false);
        $response->assertSee('id="themeToggleBtn"', false);
    }

    public function test_representative_pages_render_successfully_with_theme_support(): void
    {
        $pages = [
            'admin.dashboard',
            'admin.routers.index',
            'admin.network.monitoring.index',
            'admin.customers.index',
            'admin.bills.index',
            'admin.reports.index',
            'admin.settings.index',
        ];

        foreach ($pages as $routeName) {
            $respDark = $this->actingAs($this->admin)->get(route($routeName));
            $respDark->assertStatus(200);
            $respDark->assertSee('id="themeToggleBtn"', false);
            $respDark->assertSee('theme.js', false);

            $respLight = $this->actingAs($this->admin)
                ->withCookie('theme', 'light')
                ->get(route($routeName));
            $respLight->assertStatus(200);
            $respLight->assertSee('data-theme="light"', false);
        }
    }

    public function test_customer_portal_has_theme_toggle_and_anti_flash_script(): void
    {
        $customerUser = User::where('user_type', 'customer')->first();
        if ($customerUser) {
            $response = $this->actingAs($customerUser)->get(route('customer.dashboard'));
            $response->assertStatus(200);
            $response->assertSee('theme-toggle-btn', false);
            $response->assertSee('theme.js', false);
            $response->assertSee('Anti-Flash Theme Initializer', false);
        } else {
            $this->assertTrue(true);
        }
    }

    public function test_light_mode_refined_components_and_mobile_drawer_elements_render(): void
    {
        // 1. Dashboard: Telemetry radar card and responsive sidebar drawer elements
        $dashResp = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $dashResp->assertStatus(200);
        $dashResp->assertSee('telemetry-radar-card', false);
        $dashResp->assertSee('id="sidebarBackdrop"', false);
        $dashResp->assertSee('id="sidebarCloseBtn"', false);

        // 2. Reports: Filter bar class
        $reportResp = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $reportResp->assertStatus(200);
        $reportResp->assertSee('report-filter-bar', false);

        // 3. Database Backup: Backup info card
        $backupResp = $this->actingAs($this->admin)->get(route('admin.settings.backup'));
        $backupResp->assertStatus(200);
        $backupResp->assertSee('backup-info-card', false);

        // 4. Global Settings: Clean upload container and preview box
        $settingsResp = $this->actingAs($this->admin)->get(route('admin.settings.index'));
        $settingsResp->assertStatus(200);
        $settingsResp->assertSee('settings-upload-container', false);
        $settingsResp->assertSee('settings-preview-box', false);

        // 5. Expense Ledger: Expense form footer
        $expenseResp = $this->actingAs($this->admin)->get(route('admin.expense.index'));
        $expenseResp->assertStatus(200);
        $expenseResp->assertSee('exp-form-footer', false);
    }
}
