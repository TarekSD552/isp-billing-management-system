<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminPackagesUILayoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Package $pkgStarter;

    protected Package $pkgStreamer;

    protected Package $pkgHome10M;

    protected Package $pkgGaming;

    protected Package $pkgCorporate;

    protected Package $pkg100M;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();

        // Ensure all 6 test packages exist with expected attributes
        $this->pkgStarter = Package::firstOrCreate(
            ['name' => 'Fiber Home Starter'],
            [
                'speed_mbps' => 15,
                'upload_speed_mbps' => 15,
                'price' => 500.00,
                'mikrotik_profile' => '15M-Profile',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => 'Reliable 15 Mbps unlimited optical fiber connection with standard BDIX buffer.',
                'is_active' => true,
            ]
        );

        $this->pkgStreamer = Package::firstOrCreate(
            ['name' => 'Fiber Premium Streamer'],
            [
                'speed_mbps' => 25,
                'upload_speed_mbps' => 25,
                'price' => 800.00,
                'mikrotik_profile' => '25M-Profile',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => '25 Mbps high-speed internet, ideal for 4K streaming and work-from-home.',
                'is_active' => true,
            ]
        );

        $this->pkgHome10M = Package::firstOrCreate(
            ['name' => 'Home Starter 10M'],
            [
                'speed_mbps' => 10,
                'upload_speed_mbps' => 10,
                'price' => 800.00,
                'mikrotik_profile' => '10M-Profile',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => '', // Empty description test case
                'is_active' => true,
            ]
        );

        $this->pkgGaming = Package::firstOrCreate(
            ['name' => 'Fiber Gaming Pro'],
            [
                'speed_mbps' => 40,
                'upload_speed_mbps' => 40,
                'price' => 1200.00,
                'mikrotik_profile' => '40M-Profile',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => '40 Mbps low latency gaming line with dedicated routing paths.',
                'is_active' => true,
            ]
        );

        $this->pkgCorporate = Package::firstOrCreate(
            ['name' => 'Corporate Dedicated Fiber'],
            [
                'speed_mbps' => 80,
                'upload_speed_mbps' => 80,
                'price' => 2500.00,
                'mikrotik_profile' => '80M-Profile',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => '80 Mbps symmetrical duplex with priority support SLA and static IP.',
                'is_active' => true,
            ]
        );

        $this->pkg100M = Package::firstOrCreate(
            ['name' => '100 Mbps Package'],
            [
                'speed_mbps' => 100, // Peak speed tier
                'upload_speed_mbps' => 100,
                'price' => 3000.00,
                'mikrotik_profile' => '100M-Profile',
                'billing_type' => 'monthly',
                'validity_days' => 30,
                'description' => '100 Mbps high-speed internet package',
                'is_active' => true,
            ]
        );
    }

    /**
     * Test all 6 target packages render cleanly with proper header structure and badges.
     */
    public function test_all_target_packages_render_with_contained_badges(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.packages.index'));

        $response->assertOk();

        // 1. All 6 packages visible
        $response->assertSee('Fiber Home Starter');
        $response->assertSee('Fiber Premium Streamer');
        $response->assertSee('Home Starter 10M');
        $response->assertSee('Fiber Gaming Pro');
        $response->assertSee('Corporate Dedicated Fiber');
        $response->assertSee('100 Mbps Package');

        // 2. Badges and structural classes
        $content = $response->getContent();

        $this->assertStringContainsString('pkg-card-top', $content);
        $this->assertStringContainsString('pkg-card-header-left', $content);
        $this->assertStringContainsString('pkg-card-title-group', $content);
        $this->assertStringContainsString('pkg-card-badge-row', $content);
        $this->assertStringContainsString('pkg-badge-status', $content);

        // 3. Peak Speed Tier badge is present on 100 Mbps Package
        $this->assertStringContainsString('pkg-badge-peak', $content);

        // 4. Empty description placeholder rendered for Home Starter 10M
        $this->assertStringContainsString('pkg-card-desc-empty', $content);

        // 5. Actions footer present with view, edit, delete
        $this->assertStringContainsString('pkg-card-footer', $content);
    }

    /**
     * Test responsive controls and toolbar structure.
     */
    public function test_search_and_filter_toolbar_responsive_wrappers(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.packages.index'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('pkg-search-wrap', $content);
        $this->assertStringContainsString('pkg-status-select-wrap', $content);
        $this->assertStringContainsString('pkg-filter-actions', $content);
        $this->assertStringContainsString('pkg-view-switcher', $content);
    }

    /**
     * Test stylesheet contains responsive grid rules for desktop (3 col), tablet (2 col), and mobile (1 col).
     */
    public function test_rongdhonu_css_contains_responsive_grid_and_alignment_rules(): void
    {
        $cssPath = public_path('css/rongdhonu.css');
        $this->assertFileExists($cssPath);
        $css = File::get($cssPath);

        // Desktop 3 columns
        $this->assertStringContainsString('grid-template-columns: repeat(3, minmax(0, 1fr));', $css);

        // Tablet 2 columns
        $this->assertStringContainsString('@media (max-width: 1100px)', $css);
        $this->assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr));', $css);

        // Mobile 1 column
        $this->assertStringContainsString('@media (max-width: 768px)', $css);
        $this->assertStringContainsString('grid-template-columns: 1fr;', $css);

        // Header min-height consistency and footer margin-top: auto
        $this->assertStringContainsString('min-height: 104px;', $css);
        $this->assertStringContainsString('margin-top: auto;', $css);

        // Badge column stacking & mobile wrap
        $this->assertStringContainsString('flex-direction: column;', $css);
        $this->assertStringContainsString('pkg-badge-popular', $css);
        $this->assertStringContainsString('pkg-badge-peak', $css);

        // Light theme badge overrides
        $this->assertStringContainsString('html[data-theme="light"] .pkg-badge-popular', $css);
        $this->assertStringContainsString('html[data-theme="light"] .pkg-badge-peak', $css);
    }
}
