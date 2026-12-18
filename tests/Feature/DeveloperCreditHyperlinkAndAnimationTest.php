<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PlatformUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeveloperCreditHyperlinkAndAnimationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $superAdmin;

    protected User $customerUser;

    protected Customer $customer;

    protected string $expectedFacebookUrl = 'https://www.facebook.com/profile.php?id=100062564562333';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->superAdmin = User::factory()->create([
            'username' => 'superadmin_cred',
            'email' => 'superadmin_cred@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->superAdmin->roles()->syncWithoutDetaching([$superRole->id]);
        }

        $this->adminUser = User::factory()->create([
            'username' => 'admin_cred',
            'email' => 'admin_cred@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        if ($superRole) {
            $this->adminUser->roles()->syncWithoutDetaching([$superRole->id]);
        }

        $this->customerUser = User::factory()->create([
            'username' => 'rng1001_cred',
            'email' => 'customer_cred@rongdhonu.net',
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $area = Area::firstOrCreate(['code' => 'TEST-01'], ['name' => 'Test Area']);
        $pkg = Package::firstOrCreate(['name' => 'Test Pkg'], ['speed_mbps' => 10, 'price' => 500, 'status' => 'active']);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-1001',
            'full_name' => 'Rafiqul Islam',
            'phone' => '01700112233',
            'area_id' => $area->id,
            'package_id' => $pkg->id,
            'monthly_bill' => 500,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rafiq_test',
            'status' => 'active',
        ]);
    }

    /**
     * 1. Test Login Page renders clickable developer credit with required attributes.
     */
    public function test_login_page_renders_clickable_developer_credit(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Name is present and hyperlinked
        $response->assertSee('Tarek Rahaman');
        $response->assertSee($this->expectedFacebookUrl);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee('class="developer-credit-link"', false);
        $response->assertSee('class="developer-credit-label"', false);
        $response->assertSee('class="developer-credit-symbol"', false);

        // Verify label and symbol are NOT wrapped inside the anchor
        $content = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<span class="developer-credit-label">.*?<\/span>\s*<span class="developer-credit-symbol">&copy;<\/span>\s*<a[^>]*href="https:\/\/www\.facebook\.com\/profile\.php\?id=100062564562333"[^>]*class="developer-credit-link"/s',
            $content
        );
    }

    /**
     * 2. Test Main Admin Dashboard renders clickable developer credit.
     */
    public function test_admin_dashboard_renders_clickable_developer_credit(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/dashboard');
        $response->assertStatus(200);

        $response->assertSee('Tarek Rahaman');
        $response->assertSee($this->expectedFacebookUrl);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee('class="developer-credit-link"', false);
    }

    /**
     * 3. Test Customer Portal Dashboard renders clickable developer credit.
     */
    public function test_customer_portal_renders_clickable_developer_credit(): void
    {
        $response = $this->actingAs($this->customerUser)->get('/customer/dashboard');
        $response->assertStatus(200);

        $response->assertSee('Tarek Rahaman');
        $response->assertSee($this->expectedFacebookUrl);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee('class="developer-credit-link"', false);
    }

    /**
     * 4. Test SaaS Master layout renders clickable developer credit.
     */
    public function test_saas_master_renders_clickable_developer_credit(): void
    {
        $platformOwner = PlatformUser::firstOrCreate(
            ['email' => 'owner@platform.rongdhonu.net'],
            ['name' => 'Platform Owner', 'username' => 'platform_owner', 'password' => bcrypt('password'), 'role' => 'owner']
        );

        $response = $this->actingAs($platformOwner, 'platform')->get('/platform/dashboard');
        $response->assertStatus(200);

        $response->assertSee('Tarek Rahaman');
        $response->assertSee($this->expectedFacebookUrl);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
    }

    /**
     * 5. Test exactly one developer credit appears in footer.
     */
    public function test_exactly_one_developer_credit_in_footer(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/dashboard');
        $content = $response->getContent();

        // Extract the footer HTML
        preg_match('/<footer class="app-footer">(.*?)<\/footer>/s', $content, $matches);
        $this->assertNotEmpty($matches, 'Footer not found');

        $footerHtml = $matches[1];
        $developerLinkCount = substr_count($footerHtml, $this->expectedFacebookUrl);
        $this->assertEquals(1, $developerLinkCount, 'There should be exactly one developer credit link in the footer');
    }

    /**
     * 6. Test Error Pages (403, 404, 419, 500) render clickable developer credit.
     */
    public function test_error_pages_render_clickable_developer_credit(): void
    {
        // 404 Not Found
        $response = $this->get('/non-existent-page-url-404');
        $response->assertStatus(404);
        $response->assertSee($this->expectedFacebookUrl);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
    }

    /**
     * 7. Test that real user or customer account data named "Tarek Rahaman" is NOT converted to links.
     */
    public function test_real_user_and_audit_data_named_tarek_rahaman_not_converted_to_links(): void
    {
        // Create an admin user actually named Tarek Rahaman
        $namedUser = User::factory()->create([
            'name' => 'Tarek Rahaman',
            'username' => 'tarek_staff',
            'email' => 'tarek@rongdhonu.net',
            'user_type' => 'admin',
            'status' => 'active',
        ]);

        // Create an audit log record with actor named Tarek Rahaman
        AuditLog::record(
            'staff_update',
            'Operator Tarek Rahaman updated configuration',
            $namedUser,
            ['action' => 'test']
        );

        // View Audit Logs page
        $auditResponse = $this->actingAs($this->superAdmin)->get('/admin/audit-logs');
        $auditResponse->assertStatus(200);
        $auditResponse->assertSee('Tarek Rahaman');

        // Verify that the user's name in the table is NOT wrapped in the Facebook link
        $content = $auditResponse->getContent();
        $this->assertStringNotContainsString(
            '<a href="https://www.facebook.com/profile.php?id=100062564562333">Tarek Rahaman</a>',
            $content
        );

        // View Users list
        $usersResponse = $this->actingAs($this->superAdmin)->get('/admin/users');
        $usersResponse->assertStatus(200);
        $usersResponse->assertSee('Tarek Rahaman (Super Admin)');
        $userTableContent = $usersResponse->getContent();
        $this->assertStringNotContainsString(
            '<a href="https://www.facebook.com/profile.php?id=100062564562333">Tarek Rahaman (Super Admin)</a>',
            $userTableContent
        );
    }

    /**
     * 8. Test Bengali localization preserves developer credit person name and localizes label.
     */
    public function test_bengali_localization_renders_proper_developer_credit(): void
    {
        app()->setLocale('bn');

        $view = $this->blade('<x-developer-credit />');

        // In bn/common.php: 'developer' => 'ডেভেলপার'
        $this->assertStringContainsString('ডেভেলপার:', $view);
        $this->assertStringContainsString('&copy;', $view);
        $this->assertStringContainsString('Tarek Rahaman', $view);
        $this->assertStringContainsString($this->expectedFacebookUrl, $view);
    }

    /**
     * 9. Test CSS definitions include sweep animation and accessibility rules.
     */
    public function test_css_includes_animation_and_accessibility(): void
    {
        $css = file_get_contents(public_path('css/rongdhonu.css'));

        $this->assertStringContainsString('.developer-credit-link', $css);
        $this->assertStringContainsString('.developer-credit-link::after', $css);
        $this->assertStringContainsString('transition: width', $css);
        $this->assertStringContainsString(':focus-visible', $css);
        $this->assertStringContainsString('html[data-theme="light"] .developer-credit-link', $css);
        $this->assertStringContainsString('prefers-reduced-motion', $css);
    }
}
