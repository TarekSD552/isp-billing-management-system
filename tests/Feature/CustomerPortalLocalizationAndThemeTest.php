<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CustomerPortalLocalizationAndThemeTest extends TestCase
{
    use RefreshDatabase;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer']);

        $area = Area::create([
            'name' => 'Uttara Sector 1',
            'code' => 'UTT-01',
        ]);

        $this->package = Package::create([
            'name' => 'Fiber Premium Streamer',
            'speed_mbps' => 50,
            'price' => 1500.00,
            'status' => 'active',
        ]);

        $this->customerUser = User::factory()->create([
            'name' => 'Test Customer',
            'email' => 'customer.test@example.com',
            'user_type' => 'customer',
        ]);
        $this->customerUser->roles()->sync([$role->id]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-1003',
            'full_name' => 'Test Customer',
            'phone' => '01700112233',
            'area_id' => $area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1500.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'test_pppoe_1003',
            'pppoe_password' => 'secret123',
            'ip_address' => '10.10.10.15',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'billing_due_date' => 10,
            'status' => 'active',
            'billing_status' => 'paid',
        ]);
    }

    /**
     * Test English mode displays English interface text and preserves actual stored customer data.
     */
    public function test_customer_portal_english_mode(): void
    {
        $response = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.dashboard'));

        $response->assertOk();

        // English interface strings
        $response->assertSee('Customer Portal');
        $response->assertSee('Dashboard');
        $response->assertSee('Internet Status');
        $response->assertSee('My Profile');
        $response->assertSee('My Package');
        $response->assertSee('Invoices & Bills');
        $response->assertSee('Payment');
        $response->assertSee('Payment History');
        $response->assertSee('Live Internet Usage');
        $response->assertSee('Subscribed Plan');
        $response->assertSee('Billing Balance');
        $response->assertSee('Billing Cycle');
        $response->assertSee('Pay Bill');

        // Official Payment Channels removed from Dashboard (centralized on Payment page)
        $response->assertDontSee('Official Payment Channels');

        // Preserves actual business data without mutation
        $response->assertSee('Test Customer');
        $response->assertSee('RNG-1003');
        $response->assertSee('Fiber Premium Streamer');

        // No literal &mdash; HTML entity bug
        $response->assertDontSee('&mdash;');
    }

    /**
     * Test Bangla mode displays natural Bangla interface text and preserves actual stored customer data.
     */
    public function test_customer_portal_bangla_mode(): void
    {
        $response = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'bn'])
            ->get(route('customer.dashboard'));

        $response->assertOk();

        // Bangla interface strings
        $response->assertSee('গ্রাহক পোর্টাল');
        $response->assertSee('ড্যাশবোর্ড');
        $response->assertSee('ইন্টারনেট স্ট্যাটাস');
        $response->assertSee('আমার প্রোফাইল');
        $response->assertSee('আমার প্যাকেজ');
        $response->assertSee('ইনভয়েস ও বিল');
        $response->assertSee('পেমেন্ট');
        $response->assertSee('পেমেন্ট ইতিহাস');
        $response->assertSee('লাইভ ইন্টারনেট ব্যবহার');
        $response->assertSee('বর্তমান প্যাকেজ');
        $response->assertSee('বিলিং ব্যালেন্স');
        $response->assertSee('বিলিং সাইকেল');

        // Official Payment Channels removed from Dashboard (centralized on Payment page)
        $response->assertDontSee('অফিসিয়াল পেমেন্ট মাধ্যম');

        // Preserves actual business data without translating stored records
        $response->assertSee('Test Customer');
        $response->assertSee('RNG-1003');
        $response->assertSee('Fiber Premium Streamer');

        // No literal &mdash; HTML entity bug
        $response->assertDontSee('&mdash;');
    }

    /**
     * Test language switcher route toggles locale and persists via session and cookie.
     */
    public function test_customer_portal_language_switcher_persistence(): void
    {
        // Switch to Bangla
        $switchBn = $this->actingAs($this->customerUser)
            ->post(route('locale.switch'), ['locale' => 'bn']);

        $switchBn->assertRedirect();
        $switchBn->assertSessionHas('locale', 'bn');
        $switchBn->assertCookie('app_locale', 'bn');

        // Next request in Bangla
        $respBn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'bn'])
            ->get(route('customer.dashboard'));
        $respBn->assertSee('গ্রাহক পোর্টাল');

        // Switch to English
        $switchEn = $this->actingAs($this->customerUser)
            ->post(route('locale.switch'), ['locale' => 'en']);

        $switchEn->assertRedirect();
        $switchEn->assertSessionHas('locale', 'en');
        $switchEn->assertCookie('app_locale', 'en');

        // Next request in English
        $respEn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.dashboard'));
        $respEn->assertSee('Customer Portal');
    }

    /**
     * Test all customer portal pages render cleanly in both English and Bangla without missing translation keys.
     */
    public function test_all_customer_portal_pages_render_in_both_locales(): void
    {
        $routes = [
            'customer.dashboard',
            'customer.internet.status',
            'customer.packages.index',
            'customer.bills.index',
            'customer.payments.index',
            'customer.payments.create',
            'customer.usage.index',
            'customer.tickets.index',
            'customer.tickets.create',
            'customer.notifications.index',
            'customer.profile.index',
        ];

        foreach ($routes as $route) {
            // English
            $respEn = $this->actingAs($this->customerUser)
                ->withSession(['locale' => 'en'])
                ->get(route($route));
            $respEn->assertOk();
            $respEn->assertDontSee('&mdash;');

            // Bangla
            $respBn = $this->actingAs($this->customerUser)
                ->withSession(['locale' => 'bn'])
                ->get(route($route));
            $respBn->assertOk();
            $respBn->assertDontSee('&mdash;');
        }
    }

    /**
     * Test light mode and dark mode theme attributes and tokens.
     */
    public function test_customer_portal_theme_integration(): void
    {
        // Dark Mode
        $darkResp = $this->actingAs($this->customerUser)
            ->withCookie('theme', 'dark')
            ->get(route('customer.dashboard'));

        $darkResp->assertOk();
        $darkResp->assertSee('data-theme="dark"', false);
        $darkResp->assertSee('theme-toggle-btn');
        $darkResp->assertSee('theme.js');

        // Light Mode
        $lightResp = $this->actingAs($this->customerUser)
            ->withCookie('theme', 'light')
            ->get(route('customer.dashboard'));

        $lightResp->assertOk();
        $lightResp->assertSee('data-theme="light"', false);
        $lightResp->assertSee('theme-toggle-btn');
    }

    /**
     * Test Customer Portal navigation ordering:
     * 1. Dashboard
     * 2. Internet Status
     * 3. My Profile
     * 4. My Package
     * And verify single profile link and localized naming.
     */
    public function test_customer_portal_navigation_order_and_single_profile_link(): void
    {
        // 1. English
        $respEn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.profile.index'));

        $respEn->assertOk();
        $htmlEn = $respEn->getContent();

        // Extract the customer sidebar content
        $this->assertStringContainsString('id="customerSidebar"', $htmlEn);
        $sidebarStartEn = strpos($htmlEn, 'id="customerSidebar"');
        $sidebarEndEn = strpos($htmlEn, '</aside>', $sidebarStartEn);
        $sidebarEn = substr($htmlEn, $sidebarStartEn, $sidebarEndEn - $sidebarStartEn);

        // Check relative positions of navigation items specifically in sidebar
        $posDashboard = strpos($sidebarEn, 'route(\'customer.dashboard\')') ?: strpos($sidebarEn, route('customer.dashboard'));
        $posInternet = strpos($sidebarEn, route('customer.internet.status'));
        $posProfile = strpos($sidebarEn, route('customer.profile.index'));
        $posPackage = strpos($sidebarEn, route('customer.packages.index'));

        $this->assertNotFalse($posDashboard, 'Dashboard not found in sidebar');
        $this->assertNotFalse($posInternet, 'Internet Status not found in sidebar');
        $this->assertNotFalse($posProfile, 'My Profile not found in sidebar');
        $this->assertNotFalse($posPackage, 'My Package not found in sidebar');

        // Order MUST be Dashboard (1) < Internet Status (2) < My Profile (3) < My Package (4)
        $this->assertTrue($posDashboard < $posInternet, 'Dashboard must precede Internet Status in sidebar');
        $this->assertTrue($posInternet < $posProfile, 'Internet Status must precede My Profile in sidebar');
        $this->assertTrue($posProfile < $posPackage, 'My Profile must precede My Package in sidebar');

        // Label check
        $this->assertStringContainsString('My Profile', $sidebarEn);

        // Only ONE profile link in customer sidebar
        $profileRouteUrl = route('customer.profile.index');
        $profileLinkCount = substr_count($sidebarEn, $profileRouteUrl);
        $this->assertEquals(1, $profileLinkCount, 'There must be exactly one profile link in the customer portal navigation.');

        // Old "Profile & Security" navigation name must not appear in sidebar
        $this->assertStringNotContainsString('Profile & Security', $sidebarEn);

        // 2. Bangla
        $respBn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'bn'])
            ->get(route('customer.profile.index'));

        $respBn->assertOk();
        $htmlBn = $respBn->getContent();

        $sidebarStartBn = strpos($htmlBn, 'id="customerSidebar"');
        $sidebarEndBn = strpos($htmlBn, '</aside>', $sidebarStartBn);
        $sidebarBn = substr($htmlBn, $sidebarStartBn, $sidebarEndBn - $sidebarStartBn);

        $posBnDashboard = strpos($sidebarBn, route('customer.dashboard'));
        $posBnInternet = strpos($sidebarBn, route('customer.internet.status'));
        $posBnProfile = strpos($sidebarBn, route('customer.profile.index'));
        $posBnPackage = strpos($sidebarBn, route('customer.packages.index'));

        $this->assertNotFalse($posBnDashboard);
        $this->assertNotFalse($posBnInternet);
        $this->assertNotFalse($posBnProfile);
        $this->assertNotFalse($posBnPackage);

        $this->assertTrue($posBnDashboard < $posBnInternet);
        $this->assertTrue($posBnInternet < $posBnProfile);
        $this->assertTrue($posBnProfile < $posBnPackage);

        // Bangla label check
        $this->assertStringContainsString('আমার প্রোফাইল', $sidebarBn);
        $this->assertStringNotContainsString('প্রোফাইল ও নিরাপত্তা', $sidebarBn);
    }

    /**
     * Test Customer Profile premium redesign in English and Bangla with real data.
     */
    public function test_customer_profile_premium_redesign_with_real_data(): void
    {
        // 1. English Profile
        $respEn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.profile.index'));

        $respEn->assertOk();

        // Hero identity & badges
        $respEn->assertSee('Test Customer');
        $respEn->assertSee('RNG-1003');
        $respEn->assertSee('Fiber Premium Streamer');
        $respEn->assertSee('Active Line');
        $respEn->assertSee('Self-Service');

        // 5 KPI Summary Cards
        $respEn->assertSee('Active Bandwidth Plan');
        $respEn->assertSee('50 Mbps');
        $respEn->assertSee('Monthly Rate');
        $respEn->assertSee('Current Due Balance');
        $respEn->assertSee('Account Credit');
        $respEn->assertSee('Billing Cycle &amp; Expiry', false);

        // Technical Network Info
        $respEn->assertSee('Internet &amp; Network Connection', false);
        $respEn->assertSee('PPPoE Username');
        $respEn->assertSee('test_pppoe_1003');
        $respEn->assertSee('Assigned IP Address');
        $respEn->assertSee('10.10.10.15');
        $respEn->assertSee('MAC Address');
        $respEn->assertSee('AA:BB:CC:DD:EE:FF');

        // Personal Contact Info & Protected Data
        $respEn->assertSee('Personal &amp; Contact Information', false);
        $respEn->assertSee('Registered Primary Mobile');
        $respEn->assertSee('01700112233');

        // Security / Change Password & Toggle Button
        $respEn->assertSee('Account Security');
        $respEn->assertSee('Current Password');
        $respEn->assertSee('New Password');
        $respEn->assertSee('Confirm New Password');
        $respEn->assertSee('togglePasswordVisibility');

        // 2. Bangla Profile
        $respBn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'bn'])
            ->get(route('customer.profile.index'));

        $respBn->assertOk();

        // Hero & Badges in Bangla
        $respBn->assertSee('আমার প্রোফাইল');
        $respBn->assertSee('সক্রিয় লাইন');
        $respBn->assertSee('স্ব-সেবা');

        // Summary Cards in Bangla
        $respBn->assertSee('সক্রিয় ব্যান্ডউইথ প্যাকেজ');
        $respBn->assertSee('মাসিক বিলের হার');
        $respBn->assertSee('বর্তমান বকেয়া বিল');
        $respBn->assertSee('অ্যাকাউন্ট ক্রেডিট');
        $respBn->assertSee('বিলিং চক্র ও মেয়াদ');

        // Technical Network Info in Bangla
        $respBn->assertSee('ইন্টারনেট ও নেটওয়ার্ক সংযোগ তথ্য');
        $respBn->assertSee('PPPoE ব্যবহারকারী নাম');
        $respBn->assertSee('বরাদ্দকৃত আইপি অ্যাড্রেস');
        $respBn->assertSee('ব্যক্তিগত ও যোগাযোগের তথ্য');
        $respBn->assertSee('অ্যাকাউন্টের নিরাপত্তা');

        // Real data preserved without transliteration
        $respBn->assertSee('Test Customer');
        $respBn->assertSee('RNG-1003');
        $respBn->assertSee('Fiber Premium Streamer');
        $respBn->assertSee('10.10.10.15');
        $respBn->assertSee('AA:BB:CC:DD:EE:FF');
    }

    /**
     * Test Strict Customer Permission Boundary.
     * Customers MUST NOT access admin routes or see administrative controls.
     */
    public function test_customer_strict_permission_boundary(): void
    {
        // Customer cannot access Admin Dashboard
        $adminDashResp = $this->actingAs($this->customerUser)
            ->get(route('admin.dashboard'));
        $this->assertTrue(in_array($adminDashResp->status(), [403, 302]));

        // Customer cannot access Admin Subscriber Directory
        $adminCustResp = $this->actingAs($this->customerUser)
            ->get(route('admin.customers.index'));
        $this->assertTrue(in_array($adminCustResp->status(), [403, 302]));

        // Customer cannot access Admin Subscriber Show
        $adminShowResp = $this->actingAs($this->customerUser)
            ->get(route('admin.customers.show', $this->customer));
        $this->assertTrue(in_array($adminShowResp->status(), [403, 302]));

        // Customer profile page MUST NOT expose administrative tools
        $profileResp = $this->actingAs($this->customerUser)
            ->get(route('customer.profile.index'));

        $profileResp->assertOk();
        $profileResp->assertDontSee('Delete Subscriber');
        $profileResp->assertDontSee('Danger Zone');
        $profileResp->assertDontSee('Quick Status Switch');
        $profileResp->assertDontSee('Collect Payment as Admin');
        $profileResp->assertDontSee('MikroTik API');
        $profileResp->assertDontSee('admin.customers.destroy');
        $profileResp->assertDontSee('admin.network.pppoe.disconnect');
    }

    /**
     * Test Live Internet Usage Section on Customer My Profile in English and Bangla.
     */
    public function test_customer_profile_live_internet_usage_section_rendered_in_english_and_bangla(): void
    {
        // 1. English Verification
        $respEn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.profile.index'));

        $respEn->assertOk();
        $respEn->assertSee('Live Internet Usage');
        $respEn->assertSee('Download Speed');
        $respEn->assertSee('Upload Speed');
        $respEn->assertSee('Session Data Usage');
        $respEn->assertSee('Downloaded This Session');
        $respEn->assertSee('Uploaded This Session');
        $respEn->assertSee('Live Bandwidth Graph');
        $respEn->assertSee('profLbwChart');
        $respEn->assertSee('Edge Router');
        $respEn->assertSee('Session Uptime');
        $respEn->assertSee('Bandwidth Limit');
        $respEn->assertSee('Last Updated');
        $respEn->assertSee('chart.umd.min.js');

        // 2. Bangla Verification
        $respBn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'bn'])
            ->get(route('customer.profile.index'));

        $respBn->assertOk();
        $respBn->assertSee('লাইভ ইন্টারনেট ব্যবহার');
        $respBn->assertSee('ডাউনলোড স্পিড');
        $respBn->assertSee('আপলোড স্পিড');
        $respBn->assertSee('সেশনের ডেটা ব্যবহার');
        $respBn->assertSee('এই সেশনে ডাউনলোড');
        $respBn->assertSee('এই সেশনে আপলোড');
        $respBn->assertSee('লাইভ ব্যান্ডউইথ গ্রাফ');
        $respBn->assertSee('রাউটার সরঞ্জাম');
        $respBn->assertSee('সংযোগের সময়কাল');
        $respBn->assertSee('ব্যান্ডউইথ সীমা');
        $respBn->assertSee('সর্বশেষ আপডেট');
    }

    /**
     * Test Live Traffic endpoint security, byte totals, and customer isolation.
     */
    public function test_customer_live_traffic_security_and_byte_totals(): void
    {
        // Request as authenticated customer
        $response = $this->actingAs($this->customerUser)
            ->getJson(route('customer.live-traffic'));

        $response->assertOk();
        $data = $response->json();

        // Must have structure
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('status', $data);
        $this->assertArrayHasKey('download_bps', $data);
        $this->assertArrayHasKey('upload_bps', $data);
        $this->assertArrayHasKey('download_bytes', $data);
        $this->assertArrayHasKey('upload_bytes', $data);
        $this->assertArrayHasKey('total_bytes', $data);

        // Security: Router credentials and PPPoE password must NEVER be exposed
        $this->assertArrayNotHasKey('pppoe_password', $data);
        $this->assertArrayNotHasKey('router_password', $data);
        $this->assertArrayNotHasKey('password', $data);

        // Unauthenticated access must be blocked
        Auth::logout();
        $guestResp = $this->getJson(route('customer.live-traffic'));
        $this->assertTrue(in_array($guestResp->status(), [401, 302]));
    }

    /**
     * Test Centralized Payment Page with Section A (Submission Form) and Section B (Official Channels).
     */
    public function test_customer_centralized_payment_page_and_channels_in_english_and_bangla(): void
    {
        // 1. English Mode Verification
        $respEn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.payments.create'));

        $respEn->assertOk();
        $respEn->assertSee('Payment');
        $respEn->assertSee('Payment History');

        // Personal badges required; NO Merchant label
        $respEn->assertSee('Personal');
        $respEn->assertDontSee('Merchant');
        $respEn->assertDontSee('merchant number');
        $respEn->assertSee('Send money to our bKash personal number');
        $respEn->assertSee('Send money to our Nagad personal number');
        $respEn->assertSee('Send money to our Rocket personal number');
        $this->assertGreaterThanOrEqual(3, substr_count($respEn->getContent(), 'Personal'));

        // Official Payment Channels must appear BEFORE Submit Payment for Verification
        $htmlEn = $respEn->getContent();
        $posChannelsEn = strpos($htmlEn, 'Official Payment Channels');
        $posFormEn = strpos($htmlEn, 'Submit Payment for Verification');
        $this->assertNotFalse($posChannelsEn);
        $this->assertNotFalse($posFormEn);
        $this->assertTrue($posChannelsEn < $posFormEn, 'Official Payment Channels must appear before the payment form');

        // Form Fields
        $respEn->assertSee('Amount Sent');
        $respEn->assertSee('Payment Channel');
        $respEn->assertSee('Transaction ID (TrxID)');
        $respEn->assertSee('Payment Date');
        $respEn->assertSee('Payment Screenshot / Slip');

        // Payment Channels
        $respEn->assertSee('bKash');
        $respEn->assertSee('Nagad');
        $respEn->assertSee('Rocket');
        $respEn->assertSee('Bank Transfer');
        $respEn->assertSee('Cash Payment');
        $respEn->assertSee('Copy');

        // 2. Bangla Mode Verification
        $respBn = $this->actingAs($this->customerUser)
            ->withSession(['locale' => 'bn'])
            ->get(route('customer.payments.create'));

        $respBn->assertOk();
        $respBn->assertSee('পেমেন্ট');
        $respBn->assertSee('পেমেন্ট ইতিহাস');
        $respBn->assertSee('পার্সোনাল');
        $respBn->assertDontSee('মার্চেন্ট');
        $respBn->assertSee('বিকাশ পার্সোনাল নম্বরে সেন্ড মানি করুন');
        $respBn->assertSee('নগদ পার্সোনাল নম্বরে সেন্ড মানি করুন');
        $respBn->assertSee('রকেট পার্সোনাল নম্বরে সেন্ড মানি করুন');
        $this->assertGreaterThanOrEqual(3, substr_count($respBn->getContent(), 'পার্সোনাল'));

        // Section ordering in Bangla
        $htmlBn = $respBn->getContent();
        $posChannelsBn = strpos($htmlBn, 'অফিসিয়াল পেমেন্ট মাধ্যম');
        $posFormBn = strpos($htmlBn, 'যাচাইয়ের জন্য পেমেন্ট জমা দিন');
        $this->assertNotFalse($posChannelsBn);
        $this->assertNotFalse($posFormBn);
        $this->assertTrue($posChannelsBn < $posFormBn, 'অফিসিয়াল পেমেন্ট মাধ্যম must appear before the form in Bangla');

        // Form Fields
        $respBn->assertSee('প্রেরিত পরিমাণ');
        $respBn->assertSee('পেমেন্ট মাধ্যম');
        $respBn->assertSee('ট্রানজেকশন আইডি (TrxID)');
        $respBn->assertSee('পেমেন্টের তারিখ');
        $respBn->assertSee('পেমেন্ট স্ক্রিনশট / স্লিপ');

        // Channels
        $respBn->assertSee('ব্যাংক ট্রান্সফার');
        $respBn->assertSee('ক্যাশ পেমেন্ট');
        $respBn->assertSee('কপি');
    }
}
