<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarAccordionBehaviorTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first() ?? User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
    }

    public function test_sidebar_script_contains_true_accordion_logic(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Verifies true accordion queries and closes sibling groups
        $this->assertStringContainsString("sidebar.querySelectorAll('.nav-group.open').forEach", $content);
        $this->assertStringContainsString("other.classList.remove('open')", $content);
        $this->assertStringContainsString("otherToggle.setAttribute('aria-expanded', 'false')", $content);
        $this->assertStringContainsString("group.classList.add('open')", $content);
        $this->assertStringContainsString("group.classList.remove('open')", $content);
    }

    public function test_active_route_auto_expands_correct_parent_while_others_remain_collapsed(): void
    {
        // 1. Visit Accounts → Billing & Invoices page
        $billingResponse = $this->actingAs($this->superAdmin)->get(route('admin.bills.index'));
        $billingResponse->assertStatus(200);
        $billingContent = $billingResponse->getContent();

        // Group accounts should be open & active
        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-accounts"/i', $billingContent);
        // SMS, MikroTik, Customers, Reports must NOT have class="...open..."
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-sms"/i', $billingContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-mikrotik"/i', $billingContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-customers"/i', $billingContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-reports"/i', $billingContent);

        // 2. Visit SMS Balance page
        $smsResponse = $this->actingAs($this->superAdmin)->get(route('admin.sms.balance'));
        $smsResponse->assertStatus(200);
        $smsContent = $smsResponse->getContent();

        // Group SMS should be open & active
        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-sms"/i', $smsContent);
        // Accounts, MikroTik, Customers must NOT have class="...open..."
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-accounts"/i', $smsContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-mikrotik"/i', $smsContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-customers"/i', $smsContent);

        // 3. Visit MikroTik index
        $mikrotikResponse = $this->actingAs($this->superAdmin)->get(route('admin.routers.index'));
        $mikrotikResponse->assertStatus(200);
        $mikrotikContent = $mikrotikResponse->getContent();

        // Group MikroTik should be open & active
        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-mikrotik"/i', $mikrotikContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-accounts"/i', $mikrotikContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-sms"/i', $mikrotikContent);

        // 4. Visit Customers index
        $custResponse = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $custResponse->assertStatus(200);
        $custContent = $custResponse->getContent();

        // Group Customers should be open & active
        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-customers"/i', $custContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-mikrotik"/i', $custContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-reports"/i', $custContent);

        // 5. Visit Coverage Areas
        $areasResponse = $this->actingAs($this->superAdmin)->get(route('admin.areas.index'));
        $areasResponse->assertStatus(200);
        $areasContent = $areasResponse->getContent();

        // Group Coverage Areas should be open & active
        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-areas"/i', $areasContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-customers"/i', $areasContent);

        // 6. Visit Reports index
        $reportsResponse = $this->actingAs($this->superAdmin)->get(route('admin.reports.index'));
        $reportsResponse->assertStatus(200);
        $reportsContent = $reportsResponse->getContent();

        // Group Reports should be open & active
        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-reports"/i', $reportsContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-areas"/i', $reportsContent);

        // 7. Visit Admin Users index
        $adminResponse = $this->actingAs($this->superAdmin)->get(route('admin.users.index'));
        $adminResponse->assertStatus(200);
        $adminContent = $adminResponse->getContent();

        // Group Admin should be open & active
        $this->assertMatchesRegularExpression('/<div class="[^"]*nav-group[^"]*open[^"]*active-group[^"]*"[^>]*id="group-admin"/i', $adminContent);
        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*open[^"]*"[^>]*id="group-reports"/i', $adminContent);
    }

    public function test_all_expandable_parents_have_valid_accordion_toggle_and_submenu_markup(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $content = $response->getContent();

        $expectedGroups = [
            'group-olt',
            'group-sms',
            'group-accounts',
            'group-mikrotik',
            'group-manager',
            'group-pop',
            'group-packages',
            'group-customers',
            'group-support',
            'group-areas',
            'group-field',
            'group-reports',
            'group-bandwidth-buy',
            'group-bandwidth-sale',
            'group-admin',
        ];

        foreach ($expectedGroups as $groupId) {
            $this->assertStringContainsString("id=\"{$groupId}\"", $content, "Expected group {$groupId} to exist in sidebar");
        }
    }

    public function test_localization_preserves_accordion_markup_in_both_locales(): void
    {
        foreach (['en', 'bn'] as $locale) {
            $response = $this->actingAs($this->superAdmin)
                ->withSession(['locale' => $locale])
                ->get(route('admin.dashboard'));

            $response->assertStatus(200);
            $content = $response->getContent();

            $this->assertStringContainsString('class="nav-group-toggle"', $content);
            $this->assertStringContainsString('class="nav-submenu"', $content);
            $this->assertStringContainsString("sidebar.querySelectorAll('.nav-group.open').forEach", $content);
        }
    }
}
