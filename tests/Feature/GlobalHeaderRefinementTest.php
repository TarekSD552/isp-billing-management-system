<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalHeaderRefinementTest extends TestCase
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

    public function test_header_structure_is_clean_compact_and_icon_based(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $content = $response->getContent();

        // Extract header HTML specifically
        preg_match('/<header class="app-header">.*?<\/header>/s', $content, $matches);
        $headerHtml = $matches[0] ?? '';

        $this->assertNotEmpty($headerHtml, 'app-header must be present');

        // 1. Header must NOT have statistic chips
        $this->assertStringNotContainsString('Today\'s Collection', $headerHtml);
        $this->assertStringNotContainsString('Total Subscribers', $headerHtml);
        $this->assertStringNotContainsString('Active Subscribers', $headerHtml);

        // 2. Header-left must NOT contain duplicate Rongdhonu.net text
        // (Sidebar brand has it, but header-left only has sidebarToggle)
        $this->assertStringNotContainsString('<span class="header-brand-text">', $headerHtml);
        $this->assertStringNotContainsString('Rongdhonu.net', $headerHtml);

        // 3. MikroTik router status: Text must NOT be in a visible span or text node in the header
        $this->assertStringNotContainsString('<span class="mikrotik-status-text">', $headerHtml);
        $this->assertStringContainsString('class="mikrotik-status-dot"', $headerHtml);

        // 4. MikroTik status label is present in title attribute (for tooltips and accessibility)
        $this->assertStringContainsString('title="MikroTik:', $headerHtml);

        // 5. Must contain the 7 uniform action controls
        $this->assertStringContainsString('id="headerSearchToggleBtn"', $headerHtml);
        $this->assertStringContainsString('class="header-search-form"', $headerHtml);
        $this->assertStringContainsString('header-add-customer-btn', $headerHtml);
        $this->assertStringContainsString('header-mikrotik-btn', $headerHtml);
        $this->assertStringContainsString('header-notifications-btn', $headerHtml);
        $this->assertStringContainsString('lang-switcher-btn', $headerHtml);
        $this->assertStringContainsString('id="themeToggleBtn"', $headerHtml);
        $this->assertStringContainsString('id="headerProfileToggleBtn"', $headerHtml);

        // 6. User Profile shows avatar initial, not permanent name/role block in the topbar
        $this->assertStringContainsString('class="user-avatar-circle"', $headerHtml);
        $this->assertStringContainsString('id="headerProfileDropdown"', $headerHtml);

        // 7. Right-side toolbar flex container
        $this->assertStringContainsString('class="header-right header-action-group"', $headerHtml);
    }
}
