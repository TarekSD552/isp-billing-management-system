<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MikroTik\PPPoEService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerProfileMoreActionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $staffUser;

    protected Customer $customer;

    protected Router $router;

    protected Package $package;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::where('user_type', 'super_admin')->first();
        if (! $superAdmin) {
            $superAdmin = User::factory()->create([
                'user_type' => 'super_admin',
                'status' => 'active',
            ]);
            $superAdminRole = Role::where('slug', 'super-admin')->first();
            if ($superAdminRole) {
                $superAdmin->roles()->sync([$superAdminRole->id]);
            }
        }
        $this->superAdmin = $superAdmin;

        // Mock PPPoEService to avoid real network socket timeouts
        $mockPppoe = \Mockery::mock(PPPoEService::class);
        $mockPppoe->shouldReceive('getSecretDetails')->byDefault()->andReturn([
            'success' => true,
            'session' => [
                'uptime' => '2h 15m',
                'address' => '10.10.10.100',
            ],
        ]);
        $this->app->instance(PPPoEService::class, $mockPppoe);

        // Admin User with customers.view, customers.edit, billing.view, billing.create, recharge.create (no customers.delete)
        $adminRole = Role::firstOrCreate(['slug' => 'ops-admin'], ['name' => 'Operations Admin']);
        $perms = Permission::whereIn('slug', [
            'customers.view',
            'customers.edit',
            'billing.view',
            'billing.create',
            'recharge.create',
            'network.view',
        ])->pluck('id')->toArray();
        $adminRole->permissions()->sync($perms);

        $this->adminUser = User::factory()->create([
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $this->adminUser->roles()->sync([$adminRole->id]);

        // Staff User: Strict View Only (customers.view, billing.view, network.view, reports.view)
        $staffRole = Role::firstOrCreate(['slug' => 'view-only-staff'], ['name' => 'View Only Staff']);
        $staffPerms = Permission::whereIn('slug', [
            'customers.view',
            'billing.view',
            'network.view',
            'reports.view',
        ])->pluck('id')->toArray();
        $staffRole->permissions()->sync($staffPerms);

        $this->staffUser = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $this->staffUser->roles()->sync([$staffRole->id]);

        $this->router = Router::first() ?? Router::create([
            'name' => 'Main Gateway',
            'ip_address' => '10.20.30.1',
            'username' => 'admin',
            'password' => 'secret123',
            'api_port' => 8728,
            'status' => 'online',
            'is_active' => true,
        ]);
        $this->package = Package::first() ?? Package::create([
            'name' => 'Standard Plan',
            'speed_mbps' => 20,
            'upload_speed_mbps' => 20,
            'price' => 800,
            'billing_type' => 'monthly',
            'is_active' => true,
        ]);
        $this->area = Area::first() ?? Area::create([
            'name' => 'Central Zone',
            'code' => 'ZONE-C',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'customer_code' => 'RNG-TEST01',
            'full_name' => 'Shahidul Alam',
            'phone' => '01711000999',
            'email' => 'shahidul@example.com',
            'address' => 'House 42, Road 7, Sector 3',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'pppoe_username' => 'test_shahidul',
            'connection_type' => 'pppoe',
            'status' => 'active',
            'billing_cycle_day' => 1,
            'expiry_date' => now()->addDays(20),
            'balance' => 0,
        ]);
    }

    public function test_three_dot_button_renders_on_customer_profile_with_accessibility_attributes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);
        $response->assertSee('id="customer-more-actions-btn"', false);
        $response->assertSee('aria-label="More Actions"', false);
        $response->assertSee('aria-haspopup="true"', false);
        $response->assertSee('id="customer-more-actions-dropdown"', false);
        $response->assertSee('role="menu"', false);
    }

    public function test_super_admin_sees_all_permission_groups_and_actions(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);

        // Group Titles
        $response->assertSee(__('customers.group_customer'));
        $response->assertSee(__('customers.group_network'));
        $response->assertSee(__('customers.group_portal_security'));
        $response->assertSee(__('customers.group_documents'));
        $response->assertSee(__('customers.group_danger'));

        // All Items
        $response->assertSee(__('customers.recharge_renew'));
        $response->assertSee(__('customers.change_package'));
        $response->assertSee(__('customers.change_billing_cycle'));
        $response->assertSee(__('customers.collect_payment'));
        $response->assertSee(__('customers.view_billing_payments'));
        $response->assertSee(__('customers.edit_customer_profile'));
        $response->assertSee(__('customers.change_customer_status'));
        $response->assertSee(__('customers.send_sms_notice'));
        $response->assertSee(__('customers.open_live_monitor'));
        $response->assertSee(__('customers.network_pppoe_details'));
        $response->assertSee(__('customers.onu_details'));
        $response->assertSee(__('customers.manage_portal_password'));
        $response->assertSee(__('customers.print_customer_profile'));
        $response->assertSee(__('customers.export_customer_profile'));
        $response->assertSee(__('customers.delete_customer'));
    }

    public function test_permission_configured_admin_sees_only_allowed_actions(): void
    {
        // AdminUser has customers.edit & recharge.create & billing.create, but NOT customers.delete
        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);
        $response->assertSee(__('customers.recharge_renew'));
        $response->assertSee(__('customers.collect_payment'));
        $response->assertSee(__('customers.edit_customer_profile'));

        // Danger group and Delete Customer MUST NOT be visible for this admin
        $content = $response->getContent();
        $this->assertStringNotContainsString('confirmDeleteCustomer()', $content);
        $this->assertStringNotContainsString(__('customers.delete_customer'), $content);
    }

    public function test_staff_strict_view_only_menu_displays_only_safe_navigation_and_print_export(): void
    {
        $response = $this->actingAs($this->staffUser)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);

        // Permitted read-only navigation and documents items
        $response->assertSee(__('customers.view_billing_payments'));
        $response->assertSee(__('customers.network_pppoe_details'));
        $response->assertSee(__('customers.open_live_monitor'));
        $response->assertSee(__('customers.onu_details'));
        $response->assertSee(__('customers.print_customer_profile'));
        $response->assertSee(__('customers.export_customer_profile'));

        // Mutation items MUST BE ABSENT
        $content = $response->getContent();

        // Extract dropdown HTML only
        preg_match('/<div id="customer-more-actions-dropdown"[^>]*>(.*?)<\/div>\s*<\/div>\s*<\/div>/s', $content, $matches);
        $dropdownHtml = $matches[1] ?? '';

        $this->assertStringNotContainsString('/admin/recharges/create', $dropdownHtml);
        $this->assertStringNotContainsString('/admin/payments/create', $dropdownHtml);
        $this->assertStringNotContainsString('#package_id', $dropdownHtml);
        $this->assertStringNotContainsString('billing-cycle-change', $dropdownHtml);
        $this->assertStringNotContainsString('/edit', $dropdownHtml);
        $this->assertStringNotContainsString('focusStatusSwitch', $dropdownHtml);
        $this->assertStringNotContainsString('focusSmsCard', $dropdownHtml);
        $this->assertStringNotContainsString('#portal-credentials-card', $dropdownHtml);
        $this->assertStringNotContainsString('confirmDeleteCustomer', $dropdownHtml);
        $this->assertStringNotContainsString(__('customers.delete_customer'), $dropdownHtml);
    }

    public function test_staff_direct_unauthorized_mutation_requests_return_403_forbidden(): void
    {
        // 1. Direct status update
        $resStatus = $this->actingAs($this->staffUser)->post(route('admin.customers.status', $this->customer), [
            'status' => 'suspended',
            'reason' => 'Unauthorized attempt',
        ]);
        $resStatus->assertStatus(403);

        // 2. Direct SMS dispatch
        $resSms = $this->actingAs($this->staffUser)->post(route('admin.customers.send-sms', $this->customer), [
            'message' => 'Unauthorized message',
        ]);
        $resSms->assertStatus(403);

        // 3. Direct customer delete
        $resDelete = $this->actingAs($this->staffUser)->delete(route('admin.customers.destroy', $this->customer));
        $resDelete->assertStatus(403);

        // 4. Direct edit page access
        $resEdit = $this->actingAs($this->staffUser)->get(route('admin.customers.edit', $this->customer));
        $resEdit->assertStatus(403);

        // 5. Direct recharge page access
        $resRecharge = $this->actingAs($this->staffUser)->get(route('admin.recharges.create', ['customer_id' => $this->customer->id]));
        $resRecharge->assertStatus(403);

        // 6. Direct payment page access
        $resPayment = $this->actingAs($this->staffUser)->get(route('admin.payments.create', ['customer_id' => $this->customer->id]));
        $resPayment->assertStatus(403);
    }

    public function test_onu_details_shows_not_configured_when_no_onu_assigned(): void
    {
        $this->customer->update(['onu_id' => null]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);
        $response->assertSee('cma-item-disabled', false);
        $response->assertSee(__('customers.not_configured'));
    }

    public function test_onu_details_shows_active_state_when_onu_is_assigned(): void
    {
        $onu = Onu::create([
            'name' => 'HG8245H5 Client ONU',
            'serial_number' => '48575443ABCDEF01',
            'onu_index' => 1,
            'status' => 'online',
            'rx_power' => -19.45,
            'tx_power' => 2.15,
        ]);
        $this->customer->update(['onu_id' => $onu->id]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);
        $response->assertSee("switchProfileTab('tab-infrastructure')", false);
    }

    public function test_export_customer_profile_returns_safe_csv_stream(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.export', $this->customer));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('customer_'.$this->customer->customer_code.'_profile', $disposition);

        $stream = $response->streamedContent();

        // Must contain safe identity and contact information
        $this->assertStringContainsString($this->customer->customer_code, $stream);
        $this->assertStringContainsString($this->customer->full_name, $stream);
        $this->assertStringContainsString($this->customer->phone, $stream);
        $this->assertStringContainsString($this->customer->pppoe_username, $stream);

        // Must NEVER contain passwords or secret credentials
        $this->assertStringNotContainsString('password', strtolower($stream));
        $this->assertStringNotContainsString('secret', strtolower($stream));
    }

    public function test_export_customer_profile_respects_tenant_isolation(): void
    {
        $tenant1 = Tenant::create(['name' => 'ISP Alpha', 'domain' => 'alpha.isp.test']);
        $tenant2 = Tenant::create(['name' => 'ISP Beta', 'domain' => 'beta.isp.test']);

        $customerTenant1 = Customer::create([
            'tenant_id' => $tenant1->id,
            'customer_code' => 'ALPHA-001',
            'full_name' => 'Alpha Customer',
            'phone' => '01888000111',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'pppoe_username' => 'alpha_user',
            'connection_type' => 'pppoe',
            'status' => 'active',
            'billing_cycle_day' => 1,
            'expiry_date' => now()->addDays(20),
            'balance' => 0,
        ]);

        $adminTenant2 = User::factory()->create([
            'tenant_id' => $tenant2->id,
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $role = Role::firstOrCreate(['slug' => 'scoped-admin'], ['name' => 'Scoped Admin']);
        $perm = Permission::firstOrCreate(['slug' => 'customers.view'], ['name' => 'View Customers']);
        $role->permissions()->sync([$perm->id]);
        $adminTenant2->roles()->sync([$role->id]);

        // Tenant 2 user attempting to access Tenant 1 customer profile
        $response = $this->actingAs($adminTenant2)->get(route('admin.customers.export', $customerTenant1));
        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_quick_actions_card_preserves_recharge_and_collect_payment_while_omitting_duplicate_edit_button(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);

        $content = $response->getContent();

        // 1. Recharge / Renew button exists in Quick Actions
        $this->assertStringContainsString('id="customer-profile-recharge-btn"', $content);

        // 2. Collect Payment exists in Quick Actions
        $this->assertStringContainsString('/admin/payments/create?customer_id='.$this->customer->id, $content);

        // 3. Redundant repeated "Edit Customer Profile" inside the Quick Actions card has been removed
        // Only the top-header "Edit Customer" exists
        $this->assertStringNotContainsString('<span>Edit Customer Profile</span>', $content);
        $this->assertStringContainsString('<span>Edit Customer</span>', $content);
    }

    public function test_customer_live_network_telemetry_and_internet_usage_remain_intact(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);

        // Live Network Telemetry panel
        $response->assertSee('id="live-bandwidth-card"', false);
        $response->assertSee('Live Network Telemetry');
        $response->assertSee('id="lbw-download-human"', false);
        $response->assertSee('id="lbw-upload-human"', false);

        // Internet Usage panel
        $response->assertSee(__('customers.internet_usage'));
        $response->assertSee(__('customers.todays_usage'));
        $response->assertSee(__('customers.this_month'));
    }

    public function test_dropdown_has_viewport_aware_styles_thin_scrollbars_and_light_dark_themes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);
        $content = $response->getContent();

        // 1. Right-side flyout panel header & backdrop
        $this->assertStringContainsString('customer-more-actions-backdrop', $content);
        $this->assertStringContainsString('customer-more-actions-panel', $content);
        $this->assertStringContainsString('cma-panel-header', $content);
        $this->assertStringContainsString('cma-panel-close-btn', $content);
        $this->assertStringContainsString('cma-panel-body', $content);
        $this->assertStringContainsString("event.key === 'Escape'", $content);

        // 2. CSS scrollbar, flex layout and viewport containment
        $this->assertStringContainsString('overflow-y: auto;', $content);
        $this->assertStringContainsString('min-height: 0;', $content);
        $this->assertStringContainsString('flex: 0 0 auto;', $content);
        $this->assertStringContainsString('overscroll-behavior: contain;', $content);
        $this->assertStringContainsString('-webkit-overflow-scrolling: touch;', $content);
        $this->assertStringContainsString('.cma-panel-body::-webkit-scrollbar', $content);
        $this->assertStringContainsString('width: 5px;', $content);

        // 3. Light and Dark mode styles
        $this->assertStringContainsString('html[data-theme="light"] .customer-more-actions-panel', $content);
        $this->assertStringContainsString('html[data-theme="dark"] .customer-more-actions-panel', $content);
        $this->assertStringContainsString('html[data-theme="light"] .cma-panel-body::-webkit-scrollbar-thumb', $content);
        $this->assertStringContainsString('html[data-theme="dark"] .cma-panel-body::-webkit-scrollbar-thumb', $content);

        // 4. Responsive mobile drawer breakpoint
        $this->assertStringContainsString('@media (max-width: 640px)', $content);
        $this->assertStringContainsString('width: min(340px, 86vw) !important;', $content);
    }

    public function test_first_and_last_menu_items_are_properly_nested_and_accessible_inside_scroll_container(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));

        $response->assertStatus(200);
        $content = $response->getContent();

        // Extract the panel body element
        preg_match('/<div class="cma-panel-body"[^>]*>(.*?)<\/div>\s*<\/div>\s*<\/div>/s', $content, $matches);
        $dropdownHtml = $matches[1] ?? '';
        $this->assertNotEmpty($dropdownHtml);

        // Extract all menu items in order
        preg_match_all('/<(?:a|button)[^>]*class="cma-item[^"]*"[^>]*>.*?<\/(?:a|button)>/s', $dropdownHtml, $itemMatches);
        $items = $itemMatches[0];

        $this->assertGreaterThanOrEqual(10, count($items));

        // First item: Recharge / Renew
        $firstItem = $items[0];
        $this->assertStringContainsString(__('customers.recharge_renew'), $firstItem);
        $this->assertStringContainsString(route('admin.recharges.create', ['customer_id' => $this->customer->id]), $firstItem);

        // Last item: Delete Customer
        $lastItem = end($items);
        $this->assertStringContainsString(__('customers.delete_customer'), $lastItem);
        $this->assertStringContainsString('confirmDeleteCustomer()', $lastItem);
        $this->assertStringContainsString('cma-item-danger', $lastItem);
    }
}
