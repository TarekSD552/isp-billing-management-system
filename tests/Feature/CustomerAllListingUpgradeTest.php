<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Recharge;
use App\Models\Role;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\MikroTik\PPPoEService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class CustomerAllListingUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $superAdmin;

    protected User $staffUser;

    protected Area $area;

    protected Package $package;

    protected Router $router;

    protected Customer $activeCustomer;

    protected Customer $suspendedCustomer;

    protected Customer $expiredCustomer;

    protected Customer $minimalCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu.net',
            'slug' => 'rongdhonu',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $this->superAdmin = User::where('user_type', 'super_admin')->first() ?? User::create([
            'name' => 'Super Administrator',
            'username' => 'SuperAdminUser',
            'email' => 'superadmin.test@rongdhonu.net',
            'password' => Hash::make('SecretPass123'),
            'user_type' => 'super_admin',
            'status' => 'active',
            'tenant_id' => $this->tenant->id,
        ]);

        $staffRole = Role::where('slug', 'staff')->first() ?? Role::create([
            'name' => 'Staff Member',
            'slug' => 'staff',
            'permissions' => ['customers.view', 'customers.edit'],
            'tenant_id' => $this->tenant->id,
        ]);

        $mockPPPoE = Mockery::mock(PPPoEService::class);
        $mockPPPoE->shouldReceive('getActiveSessions')
            ->byDefault()
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        'name' => 'tanvir_fiber',
                        'service' => 'pppoe',
                        'address' => '172.16.10.45',
                        'uptime' => '2h15m',
                        'caller-id' => 'AA:BB:CC:11:22:33',
                    ],
                ],
            ]);
        $this->app->instance(PPPoEService::class, $mockPPPoE);

        $this->staffUser = User::create([
            'name' => 'Staff Operator',
            'username' => 'StaffOperator',
            'email' => 'staff.test@rongdhonu.net',
            'password' => Hash::make('SecretPass123'),
            'user_type' => 'staff',
            'status' => 'active',
            'tenant_id' => $this->tenant->id,
        ]);
        $this->staffUser->roles()->attach($staffRole->id);

        $this->area = Area::create([
            'name' => 'Sector 7 Uttara',
            'code' => 'SEC-07',
            'status' => 'active',
            'tenant_id' => $this->tenant->id,
        ]);

        $this->package = Package::create([
            'name' => 'Fiber 20Mbps Super',
            'speed_mbps' => 20,
            'price' => 800.00,
            'billing_type' => 'monthly',
            'is_active' => true,
            'tenant_id' => $this->tenant->id,
        ]);

        $this->router = Router::create([
            'name' => 'Uttara-Core-01',
            'ip_address' => '10.200.0.1',
            'username' => 'api_user',
            'password' => 'api_pass',
            'api_port' => 8728,
            'status' => 'online',
            'is_active' => true,
            'tenant_id' => $this->tenant->id,
        ]);

        $today = Carbon::now('Asia/Dhaka')->startOfDay();

        // 1. Active Customer with Full Network & Recharge History
        $this->activeCustomer = Customer::create([
            'customer_code' => 'RNG-5001',
            'full_name' => 'Tanvir Ahmed',
            'phone' => '01711000001',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tanvir_fiber',
            'pppoe_password' => 'secret123',
            'ip_address' => '172.16.10.45',
            'mac_address' => 'AA:BB:CC:11:22:33',
            'monthly_bill' => 800.00,
            'balance' => 0.00,
            'connection_date' => $today->copy()->subMonths(3),
            'expiry_date' => $today->copy()->addDays(15),
            'status' => 'active',
            'tenant_id' => $this->tenant->id,
        ]);

        // Add a real recharge record for active customer
        Recharge::create([
            'recharge_number' => 'RCH-TEST-001',
            'customer_id' => $this->activeCustomer->id,
            'package_id' => $this->package->id,
            'duration_days' => 30,
            'package_price' => 800.00,
            'daily_rate' => 26.67,
            'calculated_charge' => 800.00,
            'actual_charge' => 800.00,
            'amount_received' => 800.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'previous_expiry' => $today->copy()->subDays(15)->toDateString(),
            'new_expiry' => $today->copy()->addDays(15)->toDateString(),
            'created_at' => $today->copy()->subDays(15)->setHour(14)->setMinute(30),
            'tenant_id' => $this->tenant->id,
        ]);

        // 2. Suspended Customer (Connection OFF)
        $this->suspendedCustomer = Customer::create([
            'customer_code' => 'RNG-5002',
            'full_name' => 'Monirul Islam',
            'phone' => '01811000002',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'monir_fiber',
            'monthly_bill' => 800.00,
            'balance' => 800.00,
            'expiry_date' => $today->copy()->subDays(5),
            'status' => 'suspended',
            'tenant_id' => $this->tenant->id,
        ]);

        // 3. Expired Customer
        $this->expiredCustomer = Customer::create([
            'customer_code' => 'RNG-5003',
            'full_name' => 'Fahim Rahman',
            'phone' => '01911000003',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'fahim_fiber',
            'monthly_bill' => 800.00,
            'balance' => 450.00,
            'expiry_date' => $today->copy()->subDays(2),
            'status' => 'expired',
            'tenant_id' => $this->tenant->id,
        ]);

        // 4. Minimal Customer (No Router, No IP, No MAC, No Recharge)
        $this->minimalCustomer = Customer::create([
            'customer_code' => 'RNG-5004',
            'full_name' => 'New Unconfigured User',
            'phone' => '01611000004',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => null,
            'connection_type' => 'pppoe',
            'pppoe_username' => null,
            'ip_address' => null,
            'mac_address' => null,
            'monthly_bill' => 800.00,
            'balance' => 0.00,
            'connection_date' => null,
            'expiry_date' => null,
            'status' => 'pending',
            'tenant_id' => $this->tenant->id,
        ]);
    }

    /**
     * Test 1: All Customers page loads successfully for authorized user.
     */
    public function test_all_customers_page_loads_with_http_200(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.customers.index');
        $response->assertSee('RNG-5001');
        $response->assertSee('Tanvir Ahmed');
    }

    /**
     * Test 2: Delete action and button are completely removed from the listing table.
     */
    public function test_delete_action_is_completely_absent_from_listing(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);

        // Verify there is no DELETE form or delete button in the table
        $response->assertDontSee('value="DELETE"');
        $response->assertDontSee(__('common.delete'));
        $response->assertDontSee('rd-btn-danger');
    }

    /**
     * Test 3: View and Edit action buttons are present and working.
     */
    public function test_view_and_edit_buttons_are_present(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        $response->assertSee(route('admin.customers.show', $this->activeCustomer));
        $response->assertSee(route('admin.customers.edit', $this->activeCustomer));
    }

    /**
     * Test 4: All 14 required columns are rendered in the table header, including the single Client Connection column.
     */
    public function test_all_required_columns_are_rendered(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        $response->assertSee(__('customers.customer_id'));
        $response->assertSee(__('customers.subscriber_details'));
        $response->assertSee(__('customers.pppoe_account'));
        $response->assertSee(__('customers.mac_address'));
        $response->assertSee(__('customers.router_ip'));
        $response->assertSee(__('customers.bandwidth_plan'));
        $response->assertSee(__('customers.coverage_zone'));
        $response->assertSee(__('customers.recharge_date'));
        $response->assertSee(__('customers.recharge_expiry'));
        $response->assertSee(__('customers.remaining_days'));
        $response->assertSee(__('customers.due_balance'));
        $response->assertSee(__('customers.online_offline'));
        $response->assertSee(__('customers.client_connection') ?: 'Client Connection');
        $response->assertDontSee('CLIENT OFF');
        $response->assertDontSee('CLIENT ON');
        $response->assertSee(__('customers.actions'));
    }

    /**
     * Test 5: MAC address and Router IP display actual network values when configured.
     */
    public function test_mac_and_router_ip_display_real_values(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        // Active customer has AA:BB:CC:11:22:33, subscriber IP 172.16.10.45, router IP 10.200.0.1
        $response->assertSee('AA:BB:CC:11:22:33');
        $response->assertSee('172.16.10.45');
        $response->assertSee('10.200.0.1');
        $response->assertSee('Uttara-Core-01');
    }

    /**
     * Test 6: Missing MAC, IP, and Router display honest unavailable states (no fabricated data).
     */
    public function test_missing_network_data_displays_honest_unavailable_state(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        // Minimal customer has null MAC, null IP, null router
        $response->assertSee('Not Available');
        $response->assertSee('Subscriber: Not Configured');
        $response->assertSee('Router: Not Configured');
    }

    /**
     * Test 7: Recharge date reflects actual latest recharge record date in Asia/Dhaka.
     */
    public function test_recharge_date_reflects_latest_recharge_record(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        $this->activeCustomer->load('latestRecharge');
        $expectedDate = $this->activeCustomer->latestRecharge->created_at->timezone('Asia/Dhaka')->format('d M, Y');
        $response->assertSee($expectedDate);
    }

    /**
     * Test 8: Remaining days calculation shows days remaining and Expired when passed.
     */
    public function test_remaining_days_calculates_accurately_and_shows_expired(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        // Active customer has 15 days left
        $response->assertSee('15 Days');
        // Expired and Suspended customers show Expired
        $response->assertSee('Expired');
    }

    /**
     * Test 9: Super Admin can toggle connection OFF and state changes without mutating account lifecycle status.
     */
    public function test_super_admin_can_toggle_connection_off(): void
    {
        $mockNetwork = Mockery::mock(CustomerNetworkService::class);
        $mockNetwork->shouldReceive('toggleCustomerConnection')
            ->once()
            ->with(Mockery::on(fn ($c) => $c->id === $this->activeCustomer->id), false, $this->superAdmin->id)
            ->andReturnUsing(function ($cust) {
                $cust->update(['is_connection_enabled' => false]);

                return ['success' => true, 'message' => 'PPPoE secret disabled and session terminated on router.'];
            });
        $this->app->instance(CustomerNetworkService::class, $mockNetwork);

        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['action' => 'off']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->activeCustomer->refresh();
        // Crucial requirement: Account lifecycle status remains active, never changed to suspended/deleted
        $this->assertEquals('active', $this->activeCustomer->status);
        $this->assertFalse($this->activeCustomer->isConnectionEnabled());
        // Verify billing dates and balance did not change
        $this->assertEquals(0.00, (float) $this->activeCustomer->balance);
        $this->assertNotNull($this->activeCustomer->expiry_date);
    }

    /**
     * Test 10: Super Admin can toggle connection ON and customer remains visible.
     */
    public function test_super_admin_can_toggle_connection_on(): void
    {
        $this->activeCustomer->update(['is_connection_enabled' => false]);

        $mockNetwork = Mockery::mock(CustomerNetworkService::class);
        $mockNetwork->shouldReceive('toggleCustomerConnection')
            ->once()
            ->with(Mockery::on(fn ($c) => $c->id === $this->activeCustomer->id), true, $this->superAdmin->id)
            ->andReturnUsing(function ($cust) {
                $cust->update(['is_connection_enabled' => true]);

                return ['success' => true, 'message' => 'PPPoE secret enabled on router.'];
            });
        $this->app->instance(CustomerNetworkService::class, $mockNetwork);

        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['action' => 'on']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->activeCustomer->refresh();
        $this->assertEquals('active', $this->activeCustomer->status);
        $this->assertTrue($this->activeCustomer->isConnectionEnabled());
    }

    /**
     * Test 11: Non-Super Admin staff user is forbidden from operating connection toggle.
     */
    public function test_non_super_admin_cannot_operate_connection_control(): void
    {
        $response = $this->actingAs($this->staffUser)->post(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['action' => 'off']
        );

        $response->assertStatus(403);
    }

    /**
     * Test 12: Router offline or timeout error is handled safely without false success.
     */
    public function test_router_failure_handled_safely_without_displaying_success(): void
    {
        $mockNetwork = Mockery::mock(CustomerNetworkService::class);
        $mockNetwork->shouldReceive('toggleCustomerConnection')
            ->once()
            ->andReturn([
                'success' => false,
                'error' => "Router 'Uttara-Core-01' is offline or unreachable.",
            ]);
        $this->app->instance(CustomerNetworkService::class, $mockNetwork);

        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['action' => 'off']
        );

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Customer state remains untouched
        $this->activeCustomer->refresh();
        $this->assertEquals('active', $this->activeCustomer->status);
    }

    /**
     * Test 12b: Customer remains in All Customers and Active filter when connection is OFF.
     */
    public function test_customer_remains_visible_in_all_customers_and_active_filter_after_connection_off(): void
    {
        $this->activeCustomer->update(['is_connection_enabled' => false]);

        // All Customers view
        $allResponse = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $allResponse->assertStatus(200);
        $allResponse->assertSee($this->activeCustomer->customer_code);
        $allResponse->assertSee($this->activeCustomer->full_name);
        $allResponse->assertSee(__('customers.client_connection') ?: 'Client Connection');
        $allResponse->assertDontSee('CLIENT OFF');
        $allResponse->assertDontSee('CLIENT ON');
        $allResponse->assertSee('col-client-connection');
        $allResponse->assertDontSee('col-client-off');
        $allResponse->assertDontSee('col-client-on');

        // Active Customers filter view (lifecycle status remains 'active')
        $activeFilterResponse = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'active']));
        $activeFilterResponse->assertStatus(200);
        $activeFilterResponse->assertSee($this->activeCustomer->customer_code);
        $activeFilterResponse->assertSee($this->activeCustomer->full_name);
        $activeFilterResponse->assertSee('col-client-connection');
    }

    /**
     * Test 13: UI renders single Client Connection column with modern SaaS toggle switch and NO confirm popup.
     */
    public function test_ui_renders_single_client_connection_toggle_switch_column_without_confirm_popup(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $response->assertStatus(200);

        // 1. Single Client Connection column header (no separate CLIENT OFF / ON headers)
        $response->assertSee(__('customers.client_connection') ?: 'Client Connection');
        $response->assertDontSee('CLIENT OFF');
        $response->assertDontSee('CLIENT ON');

        // 2. Client Connection cell in table row
        $response->assertSee('col-client-connection');
        $response->assertDontSee('col-client-off');
        $response->assertDontSee('col-client-on');

        // 3. Premium toggle switch structure
        $response->assertSee('rd-switch');
        $response->assertSee('rd-switch-track');
        $response->assertSee('rd-switch-thumb');

        // 4. No JavaScript confirm() popup
        $response->assertDontSee('confirm(');

        // 5. Active customer (Connection ON):
        // Toggle thumb right, is-enabled class, and displays Connection ON
        $content = $response->getContent();
        $this->assertStringContainsString('is-enabled', $content);
        $this->assertStringContainsString('Connection ON', $content);

        // 6. Suspended/Disabled customer (Connection OFF):
        // Toggle thumb left, is-disabled class, and displays Connection OFF
        $this->activeCustomer->update(['is_connection_enabled' => false]);
        $responseOff = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $responseOff->assertStatus(200);
        $responseOff->assertDontSee('confirm(');
        $responseOff->assertSee('is-disabled');
        $responseOff->assertSee('Connection OFF');

        // 7. Verify Online / Offline session status column remains separate
        $responseOff->assertSee('Online / Offline');
    }

    /**
     * Test 14: AJAX request immediately toggles connection and returns JSON.
     */
    public function test_ajax_client_toggle_returns_json_immediately(): void
    {
        $mockNetwork = Mockery::mock(CustomerNetworkService::class);
        $mockNetwork->shouldReceive('toggleCustomerConnection')
            ->once()
            ->with(Mockery::on(fn ($c) => $c->id === $this->activeCustomer->id), false, $this->superAdmin->id)
            ->andReturnUsing(function ($cust) {
                $cust->update(['is_connection_enabled' => false]);

                return ['success' => true, 'message' => 'PPPoE secret disabled and session terminated on router.'];
            });
        $this->app->instance(CustomerNetworkService::class, $mockNetwork);

        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['action' => 'off']
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_connection_enabled' => false,
            'status_label' => 'Client OFF',
            'next_action' => 'on',
        ]);

        $this->activeCustomer->refresh();
        $this->assertFalse($this->activeCustomer->isConnectionEnabled());
        $this->assertEquals('active', $this->activeCustomer->status);
    }

    /**
     * Test 15: Missing secret or router error returns descriptive error and does not mutate database.
     */
    public function test_missing_secret_returns_descriptive_error_without_database_mutation(): void
    {
        $mockNetwork = Mockery::mock(CustomerNetworkService::class);
        $mockNetwork->shouldReceive('toggleCustomerConnection')
            ->once()
            ->andReturn([
                'success' => false,
                'error' => "PPPoE secret 'manual_test_1004' was not found on router 'Uttara-Core-01'. Please ensure the subscriber is configured or linked to the correct PPPoE secret on this router.",
            ]);
        $this->app->instance(CustomerNetworkService::class, $mockNetwork);

        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['action' => 'off']
        );

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $response->assertJsonFragment([
            'error' => "PPPoE secret 'manual_test_1004' was not found on router 'Uttara-Core-01'. Please ensure the subscriber is configured or linked to the correct PPPoE secret on this router.",
        ]);

        // State remains untouched
        $this->activeCustomer->refresh();
        $this->assertTrue($this->activeCustomer->isConnectionEnabled());
        $this->assertEquals('active', $this->activeCustomer->status);
    }

    /**
     * Test 16: Tenant isolation prevents cross-tenant connection control.
     */
    public function test_tenant_isolation_on_connection_toggle(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Other ISP',
            'slug' => 'other-isp',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        $otherCustomer = Customer::create([
            'customer_code' => 'OTH-9001',
            'full_name' => 'Other Tenant Subscriber',
            'phone' => '01799000001',
            'status' => 'active',
            'is_connection_enabled' => true,
            'tenant_id' => $otherTenant->id,
        ]);

        // Super Admin belonging to Rongdhonu cannot operate on Other Tenant customer
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.customers.toggle-connection', $otherCustomer),
            ['action' => 'off']
        );

        $response->assertStatus(404);
    }

    /**
     * Test 17: Search by customer code and phone filters results accurately.
     */
    public function test_search_filtering_works_accurately(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', [
            'search' => 'RNG-5001',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Tanvir Ahmed');
        $response->assertDontSee('Monirul Islam');
        $response->assertDontSee('Fahim Rahman');
    }

    /**
     * Test 18: Filter by area and package functions properly.
     */
    public function test_area_and_package_filtering(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', [
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Tanvir Ahmed');
        $response->assertSee('Fiber 20Mbps Super');
    }

    /**
     * Test 19: Real CustomerNetworkService toggles MikroTik PPPoE secret and preserves customer lifecycle status.
     */
    public function test_real_customer_network_service_toggles_secret_and_preserves_lifecycle_status(): void
    {
        $mockPPPoE = Mockery::mock(PPPoEService::class);
        $mockPPPoE->shouldReceive('toggleSecret')
            ->once()
            ->with(Mockery::on(fn ($r) => $r->id === $this->router->id), 'tanvir_fiber', false)
            ->andReturn(['success' => true, 'message' => 'PPPoE secret disabled.']);
        $mockPPPoE->shouldReceive('toggleSecret')
            ->once()
            ->with(Mockery::on(fn ($r) => $r->id === $this->router->id), 'tanvir_fiber', true)
            ->andReturn(['success' => true, 'message' => 'PPPoE secret enabled.']);
        $this->app->instance(PPPoEService::class, $mockPPPoE);

        $networkService = app(CustomerNetworkService::class);

        // Turn OFF
        $resultOff = $networkService->toggleCustomerConnection($this->activeCustomer, false, $this->superAdmin->id);
        $this->assertTrue($resultOff['success']);

        $this->activeCustomer->refresh();
        $this->assertFalse($this->activeCustomer->isConnectionEnabled());
        $this->assertEquals('active', $this->activeCustomer->status);

        // Turn ON
        $resultOn = $networkService->toggleCustomerConnection($this->activeCustomer, true, $this->superAdmin->id);
        $this->assertTrue($resultOn['success']);

        $this->activeCustomer->refresh();
        $this->assertTrue($this->activeCustomer->isConnectionEnabled());
        $this->assertEquals('active', $this->activeCustomer->status);
    }

    /**
     * Test 20: Rendered table contains customer-specific endpoints without malformed object strings.
     */
    public function test_rendered_table_contains_customer_specific_endpoints_without_malformed_object_strings(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $response->assertStatus(200);

        $expectedUrl = route('admin.customers.toggle-connection', $this->activeCustomer);
        $this->assertStringContainsString("/customers/{$this->activeCustomer->id}/toggle-connection", $expectedUrl);

        $response->assertSee($expectedUrl);
        $response->assertSee("data-endpoint=\"{$expectedUrl}\"", false);
        $response->assertDontSee('[object HTMLInputElement]');
        $response->assertDontSee('admin/[object');
        $response->assertDontSee('action="[object');
    }

    /**
     * Test 21: Toggle connection endpoint supports connection_action as well as action.
     */
    public function test_toggle_connection_supports_connection_action_parameter(): void
    {
        $mockNetwork = Mockery::mock(CustomerNetworkService::class);
        $mockNetwork->shouldReceive('toggleCustomerConnection')
            ->once()
            ->with(Mockery::on(fn ($c) => $c->id === $this->activeCustomer->id), false, $this->superAdmin->id)
            ->andReturnUsing(function ($cust) {
                $cust->update(['is_connection_enabled' => false]);

                return ['success' => true, 'message' => 'PPPoE secret disabled.'];
            });
        $this->app->instance(CustomerNetworkService::class, $mockNetwork);

        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['connection_action' => 'off']
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_connection_enabled' => false,
        ]);
    }

    /**
     * Test 22: Accessing malformed [object HTMLInputElement] route returns 404 and does not mutate database.
     */
    public function test_malformed_object_url_returns_404_and_preserves_state(): void
    {
        $initialState = $this->activeCustomer->isConnectionEnabled();

        $response = $this->actingAs($this->superAdmin)->postJson('/admin/[object%20HTMLInputElement]', [
            'action' => 'off',
        ]);

        $response->assertStatus(404);

        $this->activeCustomer->refresh();
        $this->assertEquals($initialState, $this->activeCustomer->isConnectionEnabled());
    }

    /**
     * Test 23: When customer PPPoE secret is not configured on router, UI displays PPPoE Not Configured and renders buttons in disabled state.
     */
    public function test_unconfigured_pppoe_displays_not_configured_badge_and_disabled_buttons(): void
    {
        $unmappedCustomer = Customer::create([
            'customer_code' => 'RNG-UNMAPPED',
            'full_name' => 'Unmapped Customer',
            'phone' => '01799998888',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'missing_secret_user',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        $response->assertSee('PPPoE Not Configured');
        $response->assertSee('is-unconfigured');
    }

    /**
     * Test 24: Customer edit screen allows updating router assignment and PPPoE username with audit logging.
     */
    public function test_customer_edit_supports_updating_router_mapping(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.edit', $this->activeCustomer));

        $response->assertStatus(200);
        $response->assertSee('Assigned MikroTik Router');

        $updateResponse = $this->actingAs($this->superAdmin)->put(route('admin.customers.update', $this->activeCustomer), [
            'customer_code' => $this->activeCustomer->customer_code,
            'full_name' => $this->activeCustomer->full_name,
            'phone' => $this->activeCustomer->phone,
            'area_id' => $this->area->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'updated_pppoe_user',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        $updateResponse->assertRedirect(route('admin.customers.show', $this->activeCustomer));
        $this->activeCustomer->refresh();
        $this->assertEquals($this->router->id, $this->activeCustomer->router_id);
        $this->assertEquals('updated_pppoe_user', $this->activeCustomer->pppoe_username);
    }

    /**
     * Test 25: Toggle connection followed by Customer Directory reload does NOT crash with missing pppoe_configured column error.
     */
    public function test_toggle_connection_followed_by_directory_reload_does_not_fail_with_missing_column_error(): void
    {
        $mockPPPoE = Mockery::mock(PPPoEService::class);
        $mockPPPoE->shouldReceive('toggleSecret')
            ->andReturn(['success' => true, 'message' => 'PPPoE secret toggled.']);
        $mockPPPoE->shouldReceive('disconnectSession')
            ->andReturn(['success' => true, 'message' => 'Session terminated.']);
        $mockPPPoE->shouldReceive('getActiveSessions')
            ->andReturn(['success' => true, 'data' => []]);
        $mockPPPoE->shouldReceive('getSecrets')
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        'name' => 'tanvir_fiber',
                        'disabled' => 'true',
                    ],
                ],
            ]);
        $this->app->instance(PPPoEService::class, $mockPPPoE);

        // 1. Super Admin toggles connection OFF via AJAX
        $toggleOffResponse = $this->actingAs($this->superAdmin)->postJson(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['action' => 'off']
        );

        $toggleOffResponse->assertStatus(200);
        $toggleOffResponse->assertJson([
            'success' => true,
            'is_connection_enabled' => false,
        ]);

        // 2. Subsequent Customer Directory reload must return HTTP 200 (not 500!)
        $indexResponse = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('col-client-connection');
        $indexResponse->assertSee('Connection OFF');

        // 3. Super Admin toggles connection ON
        $mockPPPoE->shouldReceive('getSecrets')
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        'name' => 'tanvir_fiber',
                        'disabled' => 'false',
                    ],
                ],
            ]);

        $toggleOnResponse = $this->actingAs($this->superAdmin)->postJson(
            route('admin.customers.toggle-connection', $this->activeCustomer),
            ['action' => 'on']
        );

        $toggleOnResponse->assertStatus(200);
        $toggleOnResponse->assertJson([
            'success' => true,
            'is_connection_enabled' => true,
        ]);

        // 4. Subsequent reload succeeds with HTTP 200
        $indexResponseOn = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $indexResponseOn->assertStatus(200);
        $indexResponseOn->assertSee('col-client-connection');
        $indexResponseOn->assertSee('Connection ON');
    }

    /**
     * Test 26: Dynamic runtime properties (pppoe_configured, pppoe_secret, internet_status) are isolated from Eloquent dirty attributes.
     */
    public function test_dynamic_runtime_properties_are_isolated_from_database_writes(): void
    {
        $customer = $this->activeCustomer;

        $this->assertEmpty($customer->getDirty());

        // Assign dynamic runtime properties
        $customer->pppoe_configured = true;
        $customer->pppoe_secret = ['name' => 'tanvir_fiber', 'disabled' => false];
        $customer->internet_status = ['state' => 'online', 'label' => 'Online'];

        // Must remain empty - never marked dirty as database columns
        $this->assertEmpty($customer->getDirty());
        $this->assertArrayNotHasKey('pppoe_configured', $customer->getAttributes());
        $this->assertArrayNotHasKey('pppoe_secret', $customer->getAttributes());
        $this->assertArrayNotHasKey('internet_status', $customer->getAttributes());

        // Calling saveQuietly() or save() must succeed without any SQL exception
        $customer->saveQuietly();
        $customer->save();

        $this->assertTrue(true);
    }

    /**
     * Test 27: Safe reconciliation updates is_connection_enabled without column mismatch errors.
     */
    public function test_reconciliation_safely_updates_is_connection_enabled_when_router_state_differs(): void
    {
        $this->activeCustomer->update(['is_connection_enabled' => false]);
        $this->assertFalse($this->activeCustomer->fresh()->is_connection_enabled);

        $mockPPPoE = Mockery::mock(PPPoEService::class);
        $mockPPPoE->shouldReceive('getActiveSessions')
            ->andReturn(['success' => true, 'data' => []]);
        $mockPPPoE->shouldReceive('getSecrets')
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        'name' => 'tanvir_fiber',
                        'disabled' => 'false',
                    ],
                ],
            ]);
        $this->app->instance(PPPoEService::class, $mockPPPoE);

        $networkService = app(CustomerNetworkService::class);
        $networkService->resolveBatchConnectionStatuses([$this->activeCustomer]);

        // Reconciles database state to match live router secret state
        $this->assertTrue($this->activeCustomer->fresh()->is_connection_enabled);
    }
}
