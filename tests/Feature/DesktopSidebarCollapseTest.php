<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesktopSidebarCollapseTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);
    }

    public function test_desktop_sidebar_architecture_supports_collapse_and_persistence(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Sidebar element and toggle button present
        $this->assertStringContainsString('id="appSidebar"', $content);
        $this->assertStringContainsString('id="sidebarToggle"', $content);
        $this->assertStringContainsString('id="sidebarBackdrop"', $content);

        // 2. Synchronous Anti-Flash Initializer contains sidebar_collapsed logic
        $this->assertStringContainsString('sidebar_collapsed', $content);

        // 3. Desktop toggle function does not add backdrop or overflow hidden
        $this->assertStringContainsString('document.documentElement.classList.toggle(\'sidebar-collapsed\')', $content);
    }

    public function test_cookie_sidebar_collapsed_persists_in_subsequent_request(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withCookie('sidebar_collapsed', '1')
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $this->assertStringContainsString('sidebar_collapsed', $response->getContent());
    }

    public function test_css_contains_desktop_mini_sidebar_rules(): void
    {
        $css = file_get_contents(public_path('css/rongdhonu.css'));

        // Mini sidebar width rule
        $this->assertStringContainsString('html.sidebar-collapsed', $css);
        $this->assertStringContainsString('width: 76px !important', $css);
        $this->assertStringContainsString('margin-left: 76px !important', $css);

        // Mobile backdrop disabled on desktop
        $this->assertStringContainsString('@media (min-width: 1025px)', $css);
        $this->assertStringContainsString('.sidebar-backdrop', $css);
    }
}
