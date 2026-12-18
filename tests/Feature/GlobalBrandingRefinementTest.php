<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GlobalBrandingRefinementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first() ?? User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);

        $this->regularUser = User::factory()->create([
            'user_type' => 'support',
            'status' => 'active',
        ]);
    }

    public function test_header_and_sidebar_branding_displays_only_logo_and_system_name_without_tagline(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Verify dynamic brand title is present
        $this->assertStringContainsString('class="brand-title"', $content);
        $this->assertStringContainsString(isp_name(), $content);

        // 2. Verify sidebar-brand header does NOT contain tagline or subtitle
        $this->assertStringNotContainsString('ULTRA FAST OPTICAL FIBER INTERNET SERVICE', $content);
        $this->assertStringNotContainsString('ISP Admin Panel', $content);
        $this->assertDoesNotMatchRegularExpression('/<a[^>]*class="sidebar-brand"[^>]*>[\s\S]*?<span class="brand-subtitle"[\s\S]*?<\/a>/', $content);
    }

    public function test_dynamic_logo_upload_preview_replace_and_reset(): void
    {
        Storage::fake('public');
        $service = app(SettingService::class);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $logoFile1 = UploadedFile::fake()->createWithContent('custom_logo.png', $pngBytes, 'image/png');

        // 1. Upload new logo via admin settings route
        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.update'), [
            'system_name' => 'Rongdhonu System',
            'isp_name' => 'Rongdhonu.net',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => '© 2026 Rongdhonu.net',
            'phone' => '01700000000',
            'email' => 'admin@rongdhonu.net',
            'currency_symbol' => '৳',
            'billing_grace_days' => 3,
            'logo' => $logoFile1,
        ]);

        $response->assertRedirect();
        $this->assertNotNull(isp_logo());
        $logoUrl1 = setting('logo_url');
        Storage::disk('public')->assertExists($logoUrl1);

        // 2. Verify logo is rendered in admin sidebar
        $dashResponse = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $dashResponse->assertSee(isp_logo());

        // 3. Replace with second logo
        $logoFile2 = UploadedFile::fake()->createWithContent('second_logo.png', $pngBytes, 'image/png');
        $response2 = $this->actingAs($this->superAdmin)->post(route('admin.settings.update'), [
            'system_name' => 'Rongdhonu System',
            'isp_name' => 'Rongdhonu.net',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => '© 2026 Rongdhonu.net',
            'phone' => '01700000000',
            'email' => 'admin@rongdhonu.net',
            'currency_symbol' => '৳',
            'billing_grace_days' => 3,
            'logo' => $logoFile2,
        ]);

        $response2->assertRedirect();
        $logoUrl2 = setting('logo_url');
        Storage::disk('public')->assertExists($logoUrl2);
        Storage::disk('public')->assertMissing($logoUrl1);

        // 4. Remove / Reset custom logo
        $responseReset = $this->actingAs($this->superAdmin)->post(route('admin.settings.update'), [
            'system_name' => 'Rongdhonu System',
            'isp_name' => 'Rongdhonu.net',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => '© 2026 Rongdhonu.net',
            'phone' => '01700000000',
            'email' => 'admin@rongdhonu.net',
            'currency_symbol' => '৳',
            'billing_grace_days' => 3,
            'remove_logo' => 1,
        ]);

        $responseReset->assertRedirect();
        $this->assertNull(isp_logo());
        Storage::disk('public')->assertMissing($logoUrl2);

        // Admin dashboard should now render default fallback brand icon box
        $resetDash = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $resetDash->assertSee('brand-icon-box');
    }

    public function test_dynamic_favicon_upload_reflection_across_layouts_and_reset(): void
    {
        Storage::fake('public');

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $favFile = UploadedFile::fake()->createWithContent('custom_fav.png', $pngBytes, 'image/png');

        // 1. Upload custom favicon
        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.update'), [
            'system_name' => 'Rongdhonu System',
            'isp_name' => 'Rongdhonu.net',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => '© 2026 Rongdhonu.net',
            'phone' => '01700000000',
            'email' => 'admin@rongdhonu.net',
            'currency_symbol' => '৳',
            'billing_grace_days' => 3,
            'favicon' => $favFile,
        ]);

        $response->assertRedirect();
        $this->assertNotNull(isp_favicon());
        $favUrl = isp_favicon();

        // 2. Check reflection in Admin portal layout
        $adminView = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $adminView->assertSee('<link rel="icon" href="'.$favUrl.'">', false);

        // 3. Check reflection in Login/Guest layout (as unauthenticated guest)
        auth()->logout();
        $loginView = $this->get('/login');
        $loginView->assertSee('<link rel="icon" href="'.$favUrl.'">', false);

        // 4. Reset Favicon
        $resetFav = $this->actingAs($this->superAdmin)->post(route('admin.settings.update'), [
            'system_name' => 'Rongdhonu System',
            'isp_name' => 'Rongdhonu.net',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => '© 2026 Rongdhonu.net',
            'phone' => '01700000000',
            'email' => 'admin@rongdhonu.net',
            'currency_symbol' => '৳',
            'billing_grace_days' => 3,
            'remove_favicon' => 1,
        ]);

        $resetFav->assertRedirect();
        $this->assertNull(isp_favicon());

        // Admin dashboard should now fallback to favicon.ico
        $dashFallback = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $dashFallback->assertSee('favicon.ico');
    }

    public function test_safe_upload_validation_rejects_malicious_files(): void
    {
        Storage::fake('public');

        $phpPayload = "<?php echo 'malicious'; ?>";
        $maliciousFile = UploadedFile::fake()->createWithContent('exploit.svg', $phpPayload, 'image/svg+xml');

        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.update'), [
            'system_name' => 'Rongdhonu System',
            'isp_name' => 'Rongdhonu.net',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => '© 2026 Rongdhonu.net',
            'phone' => '01700000000',
            'email' => 'admin@rongdhonu.net',
            'currency_symbol' => '৳',
            'billing_grace_days' => 3,
            'logo' => $maliciousFile,
        ]);

        // Malicious SVG with PHP tags must be rejected
        $this->assertNull(isp_logo());
    }

    public function test_unauthorized_users_cannot_modify_branding_settings(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('admin.settings.index'));
        $response->assertStatus(403);

        $updateResponse = $this->actingAs($this->regularUser)->post(route('admin.settings.update'), [
            'isp_name' => 'Hacked ISP',
        ]);
        $updateResponse->assertStatus(403);
    }
}
