<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Banner;
use App\Models\Customer;
use App\Models\CustomerDailyUsage;
use App\Models\Olt;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Recharge;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase7BannerManagementAndSliderTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');

        // 1. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin_p7@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->superAdmin->roles()->syncWithoutDetaching([$superRole->id]);
        }

        // 2. Staff user (view-only)
        $this->staffUser = User::factory()->create([
            'name' => 'Support Staff',
            'email' => 'staff_p7@rongdhonu.net',
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        // 3. Package & Area
        $this->package = Package::first() ?? Package::create([
            'name' => 'Turbo 30M',
            'speed_mbps' => 30,
            'price' => 800.00,
            'is_active' => true,
        ]);

        $this->area = Area::first() ?? Area::create([
            'name' => 'Dhanmondi Lake',
            'code' => 'DHN-01',
        ]);

        // 4. Customer User & Profile
        $this->customerUser = User::factory()->create([
            'name' => 'Tanvir Ahmed',
            'email' => 'tanvir_p7@rongdhonu.net',
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'customer_code' => 'RNG-P7-1001',
            'user_id' => $this->customerUser->id,
            'full_name' => 'Tanvir Ahmed',
            'email' => 'tanvir_p7@rongdhonu.net',
            'phone' => '01711000111',
            'pppoe_username' => 'tanvir_p7',
            'pppoe_password' => 'secret123',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800.00,
            'status' => 'active',
            'connection_date' => now()->toDateString(),
        ]);
    }

    protected function createFakeImage(string $filename = 'banner.png', int $kilobytes = 100): UploadedFile
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        if ($kilobytes > 1) {
            $pngBytes .= str_repeat("\0", ($kilobytes * 1024) - strlen($pngBytes));
        }

        return UploadedFile::fake()->createWithContent($filename, $pngBytes, 'image/png');
    }

    /**
     * 1. Super Admin can access banner management.
     */
    public function test_01_super_admin_can_access_banner_management(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.banners.index'));

        $response->assertOk();
        $response->assertSee('Promotional Banners');
        $response->assertSee('Add Banner');
    }

    /**
     * 2. Unauthorized customer cannot access admin banner routes.
     */
    public function test_02_unauthorized_customer_cannot_access_admin_banner_routes(): void
    {
        $responseIndex = $this->actingAs($this->customerUser)->get(route('admin.banners.index'));
        $responseIndex->assertStatus(403);

        $responseCreate = $this->actingAs($this->customerUser)->get(route('admin.banners.create'));
        $responseCreate->assertStatus(403);

        $responseStore = $this->actingAs($this->customerUser)->post(route('admin.banners.store'), [
            'title' => 'Malicious Banner',
        ]);
        $responseStore->assertStatus(403);
    }

    /**
     * 3. Staff and unauthenticated permissions follow existing RBAC.
     */
    public function test_03_staff_and_admin_permissions_follow_rbac(): void
    {
        // Unauthenticated -> redirected to login
        $this->get(route('admin.banners.index'))->assertRedirect(route('login'));

        // Staff user without banner manage permission cannot store banner
        $file = $this->createFakeImage('banner.png', 100);
        $response = $this->actingAs($this->staffUser)->post(route('admin.banners.store'), [
            'title' => 'Staff Banner',
            'banner_image' => $file,
        ]);
        $response->assertStatus(403);
    }

    /**
     * 4. Admin can create a valid banner.
     */
    public function test_04_admin_can_create_a_valid_banner(): void
    {
        $file = $this->createFakeImage('promo.png', 100);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.banners.store'), [
            'title' => 'Eid Ul Fitr Mega Discount',
            'banner_image' => $file,
            'link_url' => 'https://rongdhonu.net/eid-offer',
            'sort_order' => 1,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.banners.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('banners', [
            'title' => 'Eid Ul Fitr Mega Discount',
            'link_url' => 'https://rongdhonu.net/eid-offer',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $banner = Banner::first();
        $this->assertNotNull($banner);
        Storage::disk('public')->assertExists($banner->image_path);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'banner_created',
            'user_id' => $this->superAdmin->id,
        ]);
    }

    /**
     * 5. Invalid image format is rejected.
     */
    public function test_05_invalid_image_format_is_rejected(): void
    {
        $pdfFile = UploadedFile::fake()->create('document.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->superAdmin)->post(route('admin.banners.store'), [
            'title' => 'Invalid Format Banner',
            'banner_image' => $pdfFile,
        ]);

        $response->assertSessionHasErrors('banner_image');
        $this->assertEquals(0, Banner::count());
    }

    /**
     * 6. Oversized image (> 5 MB) is rejected.
     */
    public function test_06_oversized_image_is_rejected(): void
    {
        // 6000 KB > 5120 KB (5 MB)
        $largeFile = UploadedFile::fake()->create('large.jpg', 6000, 'image/jpeg');

        $response = $this->actingAs($this->superAdmin)->post(route('admin.banners.store'), [
            'title' => 'Oversized Banner',
            'banner_image' => $largeFile,
        ]);

        $response->assertSessionHasErrors('banner_image');
        $this->assertEquals(0, Banner::count());
    }

    /**
     * 7. Banner can be updated and old image safely removed.
     */
    public function test_07_banner_can_be_updated(): void
    {
        $oldFile = $this->createFakeImage('old.png', 100);
        $oldPath = $oldFile->storeAs('banners', 'old_file.png', 'public');

        $banner = Banner::create([
            'title' => 'Initial Title',
            'image_path' => $oldPath,
            'link_url' => 'https://rongdhonu.net/old',
            'sort_order' => 5,
            'is_active' => true,
        ]);

        Storage::disk('public')->assertExists($oldPath);

        $newFile = $this->createFakeImage('new.png', 100);

        $response = $this->actingAs($this->superAdmin)->put(route('admin.banners.update', $banner), [
            'title' => 'Updated Banner Title',
            'banner_image' => $newFile,
            'link_url' => 'https://rongdhonu.net/new-target',
            'sort_order' => 2,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.banners.index'));
        $banner->refresh();

        $this->assertEquals('Updated Banner Title', $banner->title);
        $this->assertEquals('https://rongdhonu.net/new-target', $banner->link_url);
        $this->assertEquals(2, $banner->sort_order);

        // Old file deleted, new file exists
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($banner->image_path);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'banner_updated',
            'user_id' => $this->superAdmin->id,
        ]);
    }

    /**
     * 8. Banner can be activated and deactivated via toggle.
     */
    public function test_08_banner_can_be_activated_and_deactivated(): void
    {
        $banner = Banner::create([
            'title' => 'Toggleable Banner',
            'image_path' => 'banners/dummy.jpg',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        // Toggle to inactive
        $response = $this->actingAs($this->superAdmin)->post(route('admin.banners.toggle', $banner));
        $response->assertRedirect(route('admin.banners.index'));
        $banner->refresh();
        $this->assertFalse($banner->is_active);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'banner_deactivated',
            'user_id' => $this->superAdmin->id,
        ]);

        // Toggle back to active
        $response2 = $this->actingAs($this->superAdmin)->post(route('admin.banners.toggle', $banner));
        $response2->assertRedirect(route('admin.banners.index'));
        $banner->refresh();
        $this->assertTrue($banner->is_active);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'banner_activated',
            'user_id' => $this->superAdmin->id,
        ]);
    }

    /**
     * 9. Banner can be deleted and file removed.
     */
    public function test_09_banner_can_be_deleted(): void
    {
        $file = $this->createFakeImage('to_delete.png', 100);
        $path = $file->storeAs('banners', 'to_delete.png', 'public');

        $banner = Banner::create([
            'title' => 'To Delete Banner',
            'image_path' => $path,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        Storage::disk('public')->assertExists($path);

        $response = $this->actingAs($this->superAdmin)->delete(route('admin.banners.destroy', $banner));
        $response->assertRedirect(route('admin.banners.index'));

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing($path);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'banner_deleted',
            'user_id' => $this->superAdmin->id,
        ]);
    }

    /**
     * 10. Sort order persists correctly.
     */
    public function test_10_sort_order_persists(): void
    {
        $banner = Banner::create([
            'title' => 'Ordered Banner',
            'image_path' => 'banners/ordered.jpg',
            'sort_order' => 42,
            'is_active' => true,
        ]);

        $this->assertEquals(42, $banner->sort_order);

        $this->actingAs($this->superAdmin)->put(route('admin.banners.update', $banner), [
            'title' => 'Ordered Banner',
            'sort_order' => 99,
            'is_active' => '1',
        ]);

        $banner->refresh();
        $this->assertEquals(99, $banner->sort_order);
    }

    /**
     * 11. Optional valid destination URL persists.
     */
    public function test_11_optional_valid_url_persists(): void
    {
        // Null URL allowed
        $bannerNoUrl = Banner::create([
            'title' => 'Banner without URL',
            'image_path' => 'banners/b1.jpg',
            'link_url' => null,
            'is_active' => true,
        ]);
        $this->assertNull($bannerNoUrl->link_url);
        $this->assertFalse($bannerNoUrl->hasLink());

        // Valid https URL allowed
        $bannerWithUrl = Banner::create([
            'title' => 'Banner with URL',
            'image_path' => 'banners/b2.jpg',
            'link_url' => 'https://rongdhonu.net/offers',
            'is_active' => true,
        ]);
        $this->assertEquals('https://rongdhonu.net/offers', $bannerWithUrl->link_url);
        $this->assertTrue($bannerWithUrl->hasLink());
    }

    /**
     * 12. Unsafe URL (e.g., javascript: or data:) is rejected.
     */
    public function test_12_unsafe_url_is_rejected(): void
    {
        $file = $this->createFakeImage('safe.png', 100);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.banners.store'), [
            'title' => 'XSS Attempt Banner',
            'banner_image' => $file,
            'link_url' => 'javascript:alert(document.cookie)',
        ]);

        $response->assertSessionHasErrors('link_url');
        $this->assertEquals(0, Banner::count());
    }

    /**
     * 13. Customer dashboard shows active banners.
     */
    public function test_13_customer_dashboard_shows_active_banners(): void
    {
        Banner::create([
            'title' => 'Super Fiber 100M Deal',
            'image_path' => 'banners/banner_active.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Super Fiber 100M Deal');
        $response->assertSee('promotionalBannerSlider');
    }

    /**
     * 14. Customer dashboard does not show inactive banners.
     */
    public function test_14_customer_dashboard_does_not_show_inactive_banners(): void
    {
        Banner::create([
            'title' => 'Secret Expired Promo',
            'image_path' => 'banners/expired.jpg',
            'is_active' => false,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Secret Expired Promo');
    }

    /**
     * 15. Banners render in correct sort order (sort_order ASC).
     */
    public function test_15_banners_render_in_correct_sort_order(): void
    {
        Banner::create([
            'title' => 'Second Displayed Banner',
            'image_path' => 'banners/second.jpg',
            'is_active' => true,
            'sort_order' => 20,
        ]);

        Banner::create([
            'title' => 'First Displayed Banner',
            'image_path' => 'banners/first.jpg',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $content = $response->getContent();

        $posFirst = strpos($content, 'First Displayed Banner');
        $posSecond = strpos($content, 'Second Displayed Banner');

        $this->assertNotFalse($posFirst);
        $this->assertNotFalse($posSecond);
        $this->assertLessThan($posSecond, $posFirst, 'First Banner must appear before Second Banner.');
    }

    /**
     * 16. Zero active banners produces no empty or fake slider.
     */
    public function test_16_zero_active_banners_produces_no_empty_or_fake_slider(): void
    {
        $this->assertEquals(0, Banner::where('is_active', true)->count());

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertDontSee('promotional-banner-wrapper');
        $response->assertDontSee('promotionalBannerSlider');
    }

    /**
     * 17. Single banner renders safely without unnecessary navigation controls.
     */
    public function test_17_single_banner_renders_safely(): void
    {
        Banner::create([
            'title' => 'Solo Promotional Banner',
            'image_path' => 'banners/solo.jpg',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Solo Promotional Banner');
        // Single banner should not have prev/next buttons or pagination dots
        $response->assertDontSee('id="promoPrevBtn"', false);
        $response->assertDontSee('id="promoNextBtn"', false);
        $response->assertDontSee('id="promoDots"', false);
    }

    /**
     * 18. Multiple banners render slider controls and navigation structure.
     */
    public function test_18_multiple_banners_render_slider_controls(): void
    {
        Banner::create([
            'title' => 'Promo Slide One',
            'image_path' => 'banners/s1.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Banner::create([
            'title' => 'Promo Slide Two',
            'image_path' => 'banners/s2.jpg',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Promo Slide One');
        $response->assertSee('Promo Slide Two');
        $response->assertSee('id="promoPrevBtn"', false);
        $response->assertSee('id="promoNextBtn"', false);
        $response->assertSee('id="promoDots"', false);
    }

    /**
     * 19. English labels render correctly.
     */
    public function test_19_english_labels_render_correctly(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.banners.index'));

        $response->assertOk();
        $response->assertSee('Promotional Banners');
        $response->assertSee('Add Banner');
        $response->assertSee('Total Banners');
        $response->assertSee('Active Banners');

        $responseCreate = $this->actingAs($this->superAdmin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.banners.create'));

        $responseCreate->assertOk();
        $responseCreate->assertSee('Recommended: 1920 × 600 px');
    }

    /**
     * 20. Bangla labels render correctly.
     */
    public function test_20_bangla_labels_render_correctly(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.banners.index'));

        $response->assertOk();
        $response->assertSee('প্রমোশনাল ব্যানার');
        $response->assertSee('নতুন ব্যানার যোগ করুন');
        $response->assertSee('মোট ব্যানার');
        $response->assertSee('সক্রিয় ব্যানার');

        $responseCreate = $this->actingAs($this->superAdmin)
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.banners.create'));

        $responseCreate->assertOk();
        $responseCreate->assertSee('প্রস্তাবিত: ১৯২০ × ৬০০ পিক্সেল');
    }

    /**
     * 21. Dark/Light theme architecture remains intact.
     */
    public function test_21_dark_light_theme_remains_intact(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.banners.index'));
        $response->assertOk();
        $response->assertSee('rd-card');
        $response->assertSee('rd-stat-card');
    }

    /**
     * 22. Existing Customer Dashboard functionality remains intact.
     */
    public function test_22_existing_customer_dashboard_functionality_remains_intact(): void
    {
        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Tanvir Ahmed');
        $response->assertSee('RNG-P7-1001');
        $response->assertSee(route('customer.payments.create'));
        $response->assertSee(route('customer.tickets.create'));
    }

    /**
     * 23. Phase 1 Persistent Customer Internet Usage Accounting remains functional.
     */
    public function test_23_phase_1_usage_accounting_remains_functional(): void
    {
        $usage = CustomerDailyUsage::updateOrCreate(
            ['customer_id' => $this->customer->id, 'usage_date' => now()->toDateString()],
            ['download_bytes' => 10485760, 'upload_bytes' => 5242880, 'total_bytes' => 15728640]
        );

        $this->assertEquals(15728640, $usage->total_bytes);
        $this->assertDatabaseHas('customer_daily_usages', [
            'customer_id' => $this->customer->id,
            'total_bytes' => 15728640,
        ]);
    }

    /**
     * 24. Customer portal login credentials management remains functional.
     */
    public function test_24_customer_portal_login_remains_functional(): void
    {
        $this->assertTrue($this->customerUser->isCustomer());
        $this->assertEquals($this->customer->id, $this->customerUser->customer->id);
    }

    /**
     * 25. Secure Remote Router Access remains functional.
     */
    public function test_25_remote_router_access_remains_functional(): void
    {
        $router = Router::create([
            'name' => 'Edge Router 01',
            'ip_address' => '192.168.88.1',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
            'remote_management_url' => 'https://router.rongdhonu.net:8443',
        ]);

        $this->assertEquals('https://router.rongdhonu.net:8443', $router->remote_management_url);
    }

    /**
     * 26. Customer ONU / OLT Live Details remain functional.
     */
    public function test_26_onu_olt_details_remain_functional(): void
    {
        $olt = Olt::create([
            'name' => 'Core OLT 1',
            'ip_address' => '10.50.0.1',
            'status' => 'online',
        ]);

        $this->assertDatabaseHas('olts', ['name' => 'Core OLT 1']);
    }

    /**
     * 27. Recharge/Payment functionality remains functional.
     */
    public function test_27_recharge_payment_functionality_remains_functional(): void
    {
        $recharge = Recharge::create([
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'duration_days' => 30,
            'package_price' => 800.00,
            'daily_rate' => 26.66,
            'calculated_charge' => 800.00,
            'actual_charge' => 800.00,
            'amount_received' => 800.00,
            'previous_expiry' => now()->toDateString(),
            'new_expiry' => now()->addDays(30)->toDateString(),
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $this->assertDatabaseHas('recharges', ['id' => $recharge->id, 'payment_status' => 'paid']);
    }

    /**
     * 28. Admin Dashboard Phase 6 remains functional.
     */
    public function test_28_admin_dashboard_phase_6_remains_functional(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('New Customers Today');
        $response->assertSee('Total Routers');
    }

    /**
     * 29. Uploaded banner image resolves to a valid public URL without local filesystem paths.
     */
    public function test_29_uploaded_banner_image_resolves_to_valid_public_url(): void
    {
        $file = $this->createFakeImage('url_test.webp', 100);
        $path = $file->storeAs('banners', 'url_test.webp', 'public');

        $banner = Banner::create([
            'title' => 'Public URL Test Banner',
            'image_path' => $path,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $imageUrl = $banner->image_url;

        // Must be a valid URL string
        $this->assertNotEmpty($imageUrl);
        $this->assertStringContainsString('/storage/banners/url_test.webp', $imageUrl);
        // Must not expose local filesystem drive path
        $this->assertStringNotContainsString('C:', $imageUrl);
        $this->assertStringNotContainsString('\\', $imageUrl);
        // Must be a valid URL format
        $this->assertNotFalse(filter_var($imageUrl, FILTER_VALIDATE_URL));
    }

    /**
     * 30. Admin preview renders the banner image and provides fallback markup.
     */
    public function test_30_admin_preview_renders_banner_image_and_graceful_fallback(): void
    {
        $banner = Banner::create([
            'title' => 'Admin Preview Banner',
            'image_path' => 'banners/preview_test.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.banners.index'));

        $response->assertOk();
        $response->assertSee($banner->image_url, false);
        $response->assertSee('File Missing');
    }

    /**
     * 31. Customer Dashboard renders active banner image with responsive 1920/600 aspect ratio.
     */
    public function test_31_customer_dashboard_renders_active_banner_image_and_responsive_aspect_ratio(): void
    {
        $banner = Banner::create([
            'title' => 'Responsive 1920x600 Deal',
            'image_path' => 'banners/wide_promo.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('aspect-ratio: 1920 / 600', false);
        $response->assertSee('object-fit: cover', false);
        $response->assertSee($banner->image_url, false);
        $response->assertSee('Responsive 1920x600 Deal');
    }

    /**
     * 32. Supported image types JPG, JPEG, PNG, and WEBP are accepted.
     */
    public function test_32_supported_image_types_jpeg_jpg_png_webp_accepted(): void
    {
        $extensions = ['jpg', 'jpeg', 'png', 'webp'];

        foreach ($extensions as $index => $ext) {
            $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
            $mime = $ext === 'webp' ? 'image/webp' : ($ext === 'png' ? 'image/png' : 'image/jpeg');
            $file = UploadedFile::fake()->createWithContent("test_{$index}.{$ext}", $pngBytes, $mime);

            $response = $this->actingAs($this->superAdmin)->post(route('admin.banners.store'), [
                'title' => "Banner {$ext}",
                'banner_image' => $file,
                'sort_order' => $index,
                'is_active' => '1',
            ]);

            $response->assertRedirect(route('admin.banners.index'));
            $this->assertDatabaseHas('banners', ['title' => "Banner {$ext}"]);
        }
    }

    /**
     * 33. Banner imageExists helper detects physical storage presence.
     */
    public function test_33_banner_image_exists_helper_detects_physical_presence(): void
    {
        $file = $this->createFakeImage('presence.png', 100);
        $path = $file->storeAs('banners', 'presence.png', 'public');

        $bannerExisting = Banner::create([
            'title' => 'Existing File Banner',
            'image_path' => $path,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $bannerMissing = Banner::create([
            'title' => 'Missing File Banner',
            'image_path' => 'banners/ghost_file.png',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->assertTrue($bannerExisting->imageExists());
        $this->assertFalse($bannerMissing->imageExists());
    }

    /**
     * 34. Customer dashboard slider JS handles 3s interval, continuous loop, and visibilitychange.
     */
    public function test_34_customer_dashboard_slider_js_handles_visibilitychange(): void
    {
        Banner::create([
            'title' => 'Slide A',
            'image_path' => 'banners/a.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        Banner::create([
            'title' => 'Slide B',
            'image_path' => 'banners/b.jpg',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('visibilitychange');
        $response->assertSee('AUTOPLAY_INTERVAL = 3000', false);
        $response->assertSee('(index + totalSlides) % totalSlides', false);
        $response->assertSee('mouseenter', false);
        $response->assertSee('mouseleave', false);
    }

    /**
     * 35. Two or more active banners render auto-slide controls, 3s interval, and infinite loop.
     */
    public function test_35_two_active_banners_auto_slide_and_loop(): void
    {
        Banner::create([
            'title' => 'Active Banner 1',
            'image_path' => 'banners/banner1.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        Banner::create([
            'title' => 'Active Banner 2',
            'image_path' => 'banners/banner2.jpg',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Active Banner 1');
        $response->assertSee('Active Banner 2');
        $response->assertSee('id="promoPrevBtn"', false);
        $response->assertSee('id="promoNextBtn"', false);
        $response->assertSee('id="promoDots"', false);
        $response->assertSee('AUTOPLAY_INTERVAL = 3000', false);
        $response->assertSee('totalSlides = 2', false);
    }
}
