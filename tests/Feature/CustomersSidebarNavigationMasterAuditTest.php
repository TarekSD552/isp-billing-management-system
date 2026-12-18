<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomersSidebarNavigationMasterAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->staffUser = User::where('email', 'staff@rongdhonu.net')->first()
            ?? User::factory()->create([
                'name' => 'ViewOnly Staff Member',
                'email' => 'viewonly_staff_nav@rongdhonu.net',
                'phone' => '01719999999',
                'user_type' => 'staff',
                'status' => 'active',
            ]);

        $this->area = Area::first() ?? Area::create(['name' => 'Dhanmondi Zone', 'code' => 'DHN-01', 'status' => 'active']);
        $this->package = Package::first() ?? Package::create([
            'name' => 'Fiber Max 50M',
            'speed' => '50 Mbps',
            'price' => 1200.00,
            'validity_days' => 30,
            'is_active' => true,
        ]);
    }

    public function test_customers_submenu_renders_all_17_items_in_exact_target_order(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        $content = $response->getContent();

        // Locate the group-customers submenu
        $this->assertStringContainsString('id="group-customers"', $content);
        $submenuStart = strpos($content, 'id="group-customers"');
        $this->assertNotFalse($submenuStart);

        $nextGroup = strpos($content, 'id="group-support"', $submenuStart);
        $customersHtml = substr($content, $submenuStart, $nextGroup ? ($nextGroup - $submenuStart) : 5000);

        // Expected ordered routes (17 clean customer items)
        $expectedOrderedRoutes = [
            route('admin.customers.search'),
            route('admin.customers.index'),
            route('admin.customers.index', ['filter' => 'active']),
            route('admin.customers.index', ['filter' => 'online']),
            route('admin.customers.index', ['filter' => 'offline']),
            route('admin.customers.index', ['filter' => 'pending']),
            route('admin.customers.index', ['filter' => 'recent']),
            route('admin.customers.index', ['filter' => 'expired']),
            route('admin.customers.index', ['filter' => 'free']),
            route('admin.customers.index', ['filter' => 'left']),
            route('admin.customers.index', ['filter' => 'closed']),
            route('admin.customers.index', ['filter' => 'inactive']),
            route('admin.customers.index', ['filter' => 'suspended']),
            route('admin.customers.create'),
            route('admin.customers.import-mikrotik.index'),
            route('admin.customers.billing-cycle-change'),
            route('admin.customers.bulk-date-extend'),
        ];

        $lastPos = 0;
        foreach ($expectedOrderedRoutes as $index => $expectedRoute) {
            $searchNeedle = 'href="'.$expectedRoute.'"';
            $pos = strpos($customersHtml, $searchNeedle, $lastPos);
            $this->assertNotFalse(
                $pos,
                "Submenu item [{$index}] ({$expectedRoute}) was not found in Customers accordion after position {$lastPos}."
            );
            $lastPos = $pos + strlen($searchNeedle);
        }
    }

    public function test_customers_submenu_renders_exact_clean_english_labels_in_order(): void
    {
        app()->setLocale('en');

        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $content = $response->getContent();
        $submenuStart = strpos($content, 'id="group-customers"');
        $nextGroup = strpos($content, 'id="group-support"', $submenuStart);
        $customersHtml = substr($content, $submenuStart, $nextGroup ? ($nextGroup - $submenuStart) : 5000);

        $expectedLabels = [
            'Search Customers',
            'All Customers',
            'Active Customers',
            'Online Customers',
            'Offline Customers',
            'Pending Customers',
            'Recent Customers',
            'Expired Customers',
            'Free Customers',
            'Former Customers',
            'Closed Customers',
            'Deactivated Customers',
            'Disabled Customers',
            'Add Customer',
            'Import Customers',
            'Change Billing Cycle',
            'Bulk Expiry Extension',
        ];

        $lastPos = 0;
        foreach ($expectedLabels as $index => $label) {
            $pos = strpos($customersHtml, $label);
            $this->assertNotFalse(
                $pos,
                "Expected label '{$label}' at index {$index} was not found in Customers accordion."
            );
            $this->assertGreaterThan(
                $lastPos,
                $pos,
                "Label '{$label}' at index {$index} appeared out of order. Expected after position {$lastPos}, found at {$pos}."
            );
            $lastPos = $pos;
        }
    }

    public function test_customers_submenu_renders_exact_clean_bangla_labels_in_order(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);

        $content = $response->getContent();
        $submenuStart = strpos($content, 'id="group-customers"');
        $nextGroup = strpos($content, 'id="group-support"', $submenuStart);
        $customersHtml = substr($content, $submenuStart, $nextGroup ? ($nextGroup - $submenuStart) : 6000);

        $expectedBanglaLabels = [
            'গ্রাহক অনুসন্ধান',
            'সকল গ্রাহক',
            'সক্রিয় গ্রাহক',
            'অনলাইন গ্রাহক',
            'অফলাইন গ্রাহক',
            'অপেক্ষমাণ গ্রাহক',
            'সাম্প্রতিক গ্রাহক',
            'মেয়াদোত্তীর্ণ গ্রাহক',
            'ফ্রি গ্রাহক',
            'সাবেক গ্রাহক',
            'বন্ধ গ্রাহক',
            'নিষ্ক্রিয় গ্রাহক',
            'স্থগিত গ্রাহক',
            'গ্রাহক যোগ করুন',
            'গ্রাহক ইম্পোর্ট',
            'বিলিং সাইকেল পরিবর্তন',
            'একসাথে মেয়াদ বৃদ্ধি',
        ];

        $lastPos = 0;
        foreach ($expectedBanglaLabels as $index => $label) {
            $pos = strpos($customersHtml, $label);
            $this->assertNotFalse(
                $pos,
                "Expected Bangla label '{$label}' at index {$index} was not found in Customers accordion."
            );
            $this->assertGreaterThan(
                $lastPos,
                $pos,
                "Bangla label '{$label}' at index {$index} appeared out of order."
            );
            $lastPos = $pos;
        }
    }

    public function test_active_highlight_is_correct_for_each_customer_filter(): void
    {
        // 1. Search Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.search'));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 2. All Customers (no filter)
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 3. Active Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'active']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 4. Online Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'online']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 5. Offline Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'offline']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 6. Pending Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'pending']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 7. Recent Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'recent']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 8. Expired Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'expired']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 9. Free Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'free']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 10. Former Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'left']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 11. Closed Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'closed']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 12. Deactivated Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'inactive']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 13. Disabled Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'suspended']));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 14. Add Customer
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.create'));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 15. Import Customers
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.import-mikrotik.index'));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 16. Change Billing Cycle
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.billing-cycle-change'));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);

        // 17. Bulk Expiry Extension
        $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.bulk-date-extend'));
        $res->assertStatus(200);
        $res->assertSee('class="nav-sub-link active"', false);
    }

    public function test_rbac_hides_action_buttons_for_view_only_staff(): void
    {
        $response = $this->actingAs($this->staffUser)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $content = $response->getContent();
        $submenuStart = strpos($content, 'id="group-customers"');
        $nextGroup = strpos($content, 'id="group-support"', $submenuStart);
        $customersHtml = substr($content, $submenuStart, $nextGroup ? ($nextGroup - $submenuStart) : 5000);

        // View-only staff has customers.view, so view items appear in sidebar
        $this->assertStringContainsString(route('admin.customers.search'), $customersHtml);
        $this->assertStringContainsString(route('admin.customers.index'), $customersHtml);
        $this->assertStringContainsString(route('admin.customers.index', ['filter' => 'active']), $customersHtml);

        // Action items requiring customers.create or customers.edit are hidden in sidebar
        $this->assertStringNotContainsString(route('admin.customers.create'), $customersHtml);
        $this->assertStringNotContainsString(route('admin.customers.billing-cycle-change'), $customersHtml);
        $this->assertStringNotContainsString(route('admin.customers.bulk-date-extend'), $customersHtml);
    }

    public function test_dashboard_shortcuts_continue_to_function_properly(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Header shortcuts
        $response->assertSee(route('admin.customers.create'), false);
        $response->assertSee(route('admin.customers.index'), false);

        // KPI card links
        $response->assertSee(route('admin.customers.index', ['status' => 'active']), false);
        $response->assertSee(route('admin.customers.index', ['status' => 'suspended']), false);
        $response->assertSee(route('admin.customers.index', ['status' => 'expired']), false);
        $response->assertSee(route('admin.customers.index', ['status' => 'pending']), false);
    }

    public function test_mikrotik_sync_customers_removed_and_customers_import_exclusively_active(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $content = $response->getContent();

        // 1. Isolate the group-mikrotik submenu
        $mikrotikStart = strpos($content, 'id="group-mikrotik"');
        $this->assertNotFalse($mikrotikStart);
        $mikrotikEnd = strpos($content, 'id="group-manager"', $mikrotikStart);
        $mikrotikHtml = substr($content, $mikrotikStart, $mikrotikEnd ? ($mikrotikEnd - $mikrotikStart) : 5000);

        // MikroTik submenu MUST NOT contain import-mikrotik or Sync Customers
        $this->assertStringNotContainsString(route('admin.customers.import-mikrotik.index'), $mikrotikHtml);
        $this->assertStringNotContainsString('Sync Customers', $mikrotikHtml);
        $this->assertStringNotContainsString('গ্রাহক সিঙ্ক', $mikrotikHtml);

        // 2. Customers submenu MUST contain Import Customers
        $custStart = strpos($content, 'id="group-customers"');
        $this->assertNotFalse($custStart);
        $custEnd = strpos($content, 'id="group-support"', $custStart);
        $custHtml = substr($content, $custStart, $custEnd ? ($custEnd - $custStart) : 5000);
        $this->assertStringContainsString(route('admin.customers.import-mikrotik.index'), $custHtml);
        $this->assertStringContainsString('Import Customers', $custHtml);

        // 3. Count occurrences across entire sidebar: must appear EXACTLY ONCE
        $appSidebarStart = strpos($content, 'id="appSidebar"');
        $appSidebarEnd = strpos($content, '</aside>', $appSidebarStart);
        $sidebarHtml = substr($content, $appSidebarStart, $appSidebarEnd ? ($appSidebarEnd - $appSidebarStart) : strlen($content));
        $importRouteOccurrences = substr_count($sidebarHtml, route('admin.customers.import-mikrotik.index'));
        $this->assertEquals(1, $importRouteOccurrences, 'The customer import route should appear exactly once in the entire sidebar.');

        // 4. When visiting import-mikrotik page, Customers group is open & active, MikroTik is collapsed
        $importResponse = $this->actingAs($this->superAdmin)->get(route('admin.customers.import-mikrotik.index'));
        $importResponse->assertStatus(200);
        $importContent = $importResponse->getContent();

        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-customers"/i', $importContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-mikrotik"/i', $importContent);
    }

    public function test_package_requests_removed_from_customers_and_exclusively_in_packages(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $content = $response->getContent();

        // 1. Customers submenu MUST NOT contain Package Requests link or Change Package label
        $custStart = strpos($content, 'id="group-customers"');
        $this->assertNotFalse($custStart);
        $custEnd = strpos($content, 'id="group-support"', $custStart);
        $custHtml = substr($content, $custStart, $custEnd ? ($custEnd - $custStart) : 5000);

        $this->assertStringNotContainsString(route('admin.package-requests.index'), $custHtml);
        $this->assertStringNotContainsString('Change Package', $custHtml);
        $this->assertStringNotContainsString('প্যাকেজ পরিবর্তন', $custHtml);

        // 2. Packages submenu MUST contain Package Requests link
        $pkgStart = strpos($content, 'id="group-packages"');
        $this->assertNotFalse($pkgStart);
        $pkgEnd = strpos($content, 'id="group-customers"', $pkgStart);
        $pkgHtml = substr($content, $pkgStart, $pkgEnd ? ($pkgEnd - $pkgStart) : 5000);

        $this->assertStringContainsString(route('admin.package-requests.index'), $pkgHtml);
        $this->assertStringContainsString('Package Requests', $pkgHtml);

        // 3. Across the entire sidebar, package-requests.index must appear EXACTLY ONCE
        $appSidebarStart = strpos($content, 'id="appSidebar"');
        $appSidebarEnd = strpos($content, '</aside>', $appSidebarStart);
        $sidebarHtml = substr($content, $appSidebarStart, $appSidebarEnd ? ($appSidebarEnd - $appSidebarStart) : strlen($content));
        $pkgReqOccurrences = substr_count($sidebarHtml, route('admin.package-requests.index'));
        $this->assertEquals(1, $pkgReqOccurrences, 'The package requests route should appear exactly once in the entire sidebar.');

        // 4. Visiting package-requests page auto-expands Packages and leaves Customers collapsed
        $pkgReqResponse = $this->actingAs($this->superAdmin)->get(route('admin.package-requests.index'));
        $pkgReqResponse->assertStatus(200);
        $pkgReqContent = $pkgReqResponse->getContent();

        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-packages"/i', $pkgReqContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-customers"/i', $pkgReqContent);
    }
}
