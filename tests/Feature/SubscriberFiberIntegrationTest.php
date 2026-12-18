<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\EquipmentAssignment;
use App\Models\InventoryDevice;
use App\Models\InventoryItem;
use App\Models\Olt;
use App\Models\OltPonPort;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MikroTik\PPPoEService;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\Network\SubscriberFiberService;
use App\Services\Olt\Contracts\OltDriverInterface;
use App\Services\Olt\OltConnectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SubscriberFiberIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected Area $area;

    protected Package $package;

    protected Router $coreRouter;

    protected Pop $pop;

    protected Olt $olt;

    protected OltPonPort $ponPort;

    protected Onu $onu;

    protected Customer $customerWithFullFiber;

    protected Customer $customerWithoutFiber;

    protected InventoryDevice $cpeDevice;

    protected EquipmentAssignment $cpeAssignment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // Mock PPPoEService and RouterConnectionService to prevent real MikroTik socket connections
        $mockPPPoE = Mockery::mock(PPPoEService::class)->shouldIgnoreMissing();
        $mockPPPoE->shouldReceive('getSecretDetails')->byDefault()->andReturnUsing(function ($router, $username) {
            $customer = $this->customerWithFullFiber ?? null;

            return [
                'success' => true,
                'customer' => $customer ? [
                    'id' => $customer->id,
                    'customer_code' => $customer->customer_code,
                    'full_name' => $customer->full_name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'status' => $customer->status,
                    'package' => $customer->package?->name,
                    'monthly_bill' => $customer->effective_monthly_bill,
                ] : null,
                'secret' => [
                    'name' => $username,
                    'service' => 'pppoe',
                    'profile' => 'default',
                    'remote-address' => '10.10.10.50',
                    'comment' => 'Test fiber subscriber',
                    'disabled' => 'false',
                ],
            ];
        });
        $mockPPPoE->shouldReceive('getActiveSessions')->byDefault()->andReturn([
            [
                'user' => 'sub.fiber.test',
                'address' => '10.10.10.50',
                'uptime' => '1d 04:12:30',
                'caller-id' => '00:11:22:33:44:55',
                'service' => 'pppoe',
            ],
        ]);
        $mockPPPoE->shouldReceive('getUserTrafficStats')->byDefault()->andReturn([
            'success' => true,
            'bytes_in' => 500000000,
            'bytes_out' => 1200000000,
            'rate_in' => 1500000,
            'rate_out' => 8500000,
        ]);
        $mockPPPoE->shouldReceive('getBandwidthMonitorData')->byDefault()->andReturn([
            'session' => [
                'user' => 'sub.fiber.test',
                'address' => '10.10.10.50',
                'uptime' => '1d 04:12:30',
                'caller-id' => '00:11:22:33:44:55',
            ],
            'interface' => '<pppoe-sub.fiber.test>',
            'rates' => [
                'tx_bps' => 1500000,
                'rx_bps' => 8500000,
                'tx_human' => '1.5 Mbps',
                'rx_human' => '8.5 Mbps',
            ],
        ]);
        $this->app->instance(PPPoEService::class, $mockPPPoE);

        $mockRouterConn = Mockery::mock(RouterConnectionService::class)->shouldIgnoreMissing();
        $mockRouterConn->shouldReceive('isConnected')->byDefault()->andReturn(true);
        $mockRouterConn->shouldReceive('getIdentity')->byDefault()->andReturn('Rongdhonu Main MikroTik');
        $this->app->instance(RouterConnectionService::class, $mockRouterConn);

        // Super Admin
        $this->superAdmin = User::create([
            'name' => 'Super Admin Fiber',
            'email' => 'superadmin.fiber@rongdhonu.net',
            'phone' => '01700009991',
            'user_type' => 'super_admin',
            'status' => 'active',
            'password' => bcrypt('Password123!'),
        ]);

        // Staff (Strict View Only)
        $this->staffUser = User::create([
            'name' => 'Staff Fiber Viewer',
            'email' => 'staff.fiber@rongdhonu.net',
            'phone' => '01700009992',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => bcrypt('Password123!'),
        ]);
        $supportRole = Role::where('slug', 'support')->first();
        if ($supportRole) {
            $this->staffUser->roles()->sync([$supportRole->id]);
        }

        $this->area = Area::first() ?? Area::create(['name' => 'Uttara Sector 4', 'code' => 'UTT-04']);

        $this->package = Package::create([
            'name' => 'Fiber Premium 50M',
            'slug' => 'fiber-premium-50m',
            'speed_mbps' => 50,
            'price' => 1500.00,
            'is_active' => true,
        ]);

        // ISP / Core MikroTik
        $this->coreRouter = Router::create([
            'name' => 'Rongdhonu Main MikroTik',
            'ip_address' => '103.150.10.1',
            'username' => 'api_core',
            'password' => 'secret_core_pass',
            'api_port' => 8728,
            'area_id' => $this->area->id,
            'is_active' => true,
        ]);

        // POP
        $this->pop = Pop::create([
            'name' => 'Uttara Hub POP-1',
            'code' => 'POP-UTT-01',
            'location' => 'Uttara Sector 4 Main Hub',
            'area_id' => $this->area->id,
            'status' => 'active',
        ]);

        // OLT
        $this->olt = Olt::create([
            'name' => 'Uttara BDCOM GP3600',
            'vendor' => 'BDCOM',
            'model' => 'GP3600-08',
            'ip_address' => '172.20.10.2',
            'management_port' => 23,
            'protocol' => 'snmp',
            'snmp_community' => 'snmp_community_pass',
            'snmp_port' => 161,
            'username' => 'admin_olt',
            'password' => 'pass_olt',
            'area_id' => $this->area->id,
            'pop_id' => $this->pop->id,
            'status' => 'online',
            'is_active' => true,
            'total_pons' => 8,
        ]);

        // PON Port
        $this->ponPort = OltPonPort::create([
            'olt_id' => $this->olt->id,
            'port_name' => 'EPON0/2',
            'port_index' => 2,
            'status' => 'up',
            'max_onus' => 64,
        ]);

        // ONU
        $this->onu = Onu::create([
            'name' => 'Tariq Optical Terminal',
            'serial_number' => 'BDCM12345678',
            'loid' => 'TARIQ-LOID-99',
            'onu_id' => '15',
            'mac_address' => '00:E0:4C:68:01:AA',
            'onu_index' => 15,
            'olt_id' => $this->olt->id,
            'olt_pon_port_id' => $this->ponPort->id,
            'pon_port_name' => 'EPON0/2',
            'brand' => 'BDCOM',
            'model' => 'P1501C1',
            'firmware_version' => 'V2.1.0',
            'status' => 'online',
            'rx_power' => -20.50,
            'tx_power' => 2.15,
            'temperature' => 41.2,
            'voltage' => 3.3,
            'distance_meters' => 1250,
            'uptime' => '14d 06h 20m',
            'last_seen_at' => now(),
            'notes' => 'LOID: TARIQ-LOID-99; Customer premises drop fiber.',
        ]);

        // Customer CPE (WiFi Router in Inventory)
        $invItem = InventoryItem::create([
            'item_code' => 'ROUTER-TPL-01',
            'name' => 'Archer C6 Gigabit WiFi Router',
            'category' => 'router',
            'brand' => 'TP-Link',
            'model' => 'Archer C6 AC1200',
            'unit' => 'piece',
            'status' => 'active',
        ]);

        $this->cpeDevice = InventoryDevice::create([
            'inventory_item_id' => $invItem->id,
            'serial_number' => 'TPLK88990011',
            'mac_address' => 'C4:6E:1F:9A:88:01',
            'status' => 'deployed',
            'specs' => [
                'device_name' => 'Living Room TP-Link Router',
                'device_type' => 'Dual-Band Gigabit Router',
                'brand' => 'TP-Link',
                'model' => 'Archer C6 v3',
                'wan_mac' => 'C4:6E:1F:9A:88:01',
                'lan_mac' => 'C4:6E:1F:9A:88:02',
                'wan_ip' => '10.10.10.50',
                'lan_ip' => '192.168.0.1',
                'management_ip' => '192.168.0.1',
                'wifi_ssid' => 'Tariq_5G_Home',
                'connection_type' => 'PPPoE',
                'location' => 'Customer Living Room Shelf',
            ],
        ]);

        // Customer with full fiber mappings
        $this->customerWithFullFiber = Customer::create([
            'customer_code' => 'RD-9001',
            'full_name' => 'Tariqul Islam',
            'phone' => '01711223344',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->coreRouter->id,
            'olt_id' => $this->olt->id,
            'onu_id' => $this->onu->id,
            'pon_port' => 'EPON0/2',
            'pppoe_username' => 'sub.fiber.test',
            'pppoe_password' => 'secret_fiber_pass',
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 1500.00,
            'billing_day' => 1,
            'connection_date' => now()->subMonths(3),
            'expiry_date' => now()->addDays(25),
        ]);
        $this->onu->update(['customer_id' => $this->customerWithFullFiber->id]);

        // Assign CPE device to customer
        $this->cpeAssignment = EquipmentAssignment::create([
            'inventory_item_id' => $invItem->id,
            'inventory_device_id' => $this->cpeDevice->id,
            'serial_number' => $this->cpeDevice->serial_number,
            'mac_address' => $this->cpeDevice->mac_address,
            'assignee_type' => Customer::class,
            'assignee_id' => $this->customerWithFullFiber->id,
            'assigned_by' => $this->superAdmin->id,
            'assigned_at' => now()->subMonths(3),
            'status' => 'assigned',
            'notes' => 'SSID: Tariq_5G_Home; IP: 192.168.0.1; Installed in Living Room',
        ]);

        // Customer without fiber mappings
        $this->customerWithoutFiber = Customer::create([
            'customer_code' => 'RD-9002',
            'full_name' => 'Nasir Uddin',
            'phone' => '01722334455',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->coreRouter->id,
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 1500.00,
            'billing_day' => 1,
        ]);
    }

    /**
     * Test 1 & 4: Both pages use the same shared SubscriberFiberService data source.
     */
    public function test_shared_fiber_service_resolves_consistent_data(): void
    {
        /** @var SubscriberFiberService $service */
        $service = app(SubscriberFiberService::class);

        $overview = $service->getCustomerFiberOverview($this->customerWithFullFiber);

        $this->assertTrue($overview['has_olt']);
        $this->assertTrue($overview['has_onu']);
        $this->assertTrue($overview['has_cpe']);
        $this->assertEquals('Uttara BDCOM GP3600', $overview['olt']['name']);
        $this->assertEquals('BDCM12345678', $overview['onu']['serial_number']);
        $this->assertEquals('TPLK88990011', $overview['cpe']['serial_number']);
        $this->assertEquals('Rongdhonu Main MikroTik', $overview['core_router']['name']);

        // Check topology nodes
        $nodes = $overview['topology'];
        $this->assertCount(6, $nodes);
        $this->assertEquals('olt', $nodes[0]['type']);
        $this->assertEquals('pon', $nodes[1]['type']);
        $this->assertEquals('onu', $nodes[2]['type']);
        $this->assertEquals('cpe', $nodes[3]['type']);
        $this->assertEquals('pppoe', $nodes[4]['type']);
        $this->assertEquals('core_mikrotik', $nodes[5]['type']);
    }

    /**
     * Test 2, 5, 6, 7, 8: Customer Profile shows correct ONU summary, OLT, PON, ONU, CPE.
     */
    public function test_customer_profile_renders_complete_fiber_summary(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithFullFiber));

        $response->assertStatus(200);

        // OLT details
        $response->assertSee('Uttara BDCOM GP3600');
        $response->assertSee('BDCOM');
        $response->assertSee('GP3600-08');

        // PON Port
        $response->assertSee('EPON0/2');

        // ONU details
        $response->assertSee('BDCM12345678');
        $response->assertSee('TARIQ-LOID-99');
        $response->assertSee('00:E0:4C:68:01:AA');
        $response->assertSee('P1501C1');

        // Optical power
        $response->assertSee('-20.50 dBm');
        $response->assertSee('2.15 dBm');

        // Customer CPE details
        $response->assertSee('TPLK88990011');
        $response->assertSee('TP-Link');
        $response->assertSee('Tariq_5G_Home');
        $response->assertSee('Archer C6 Gigabit WiFi Router');

        // ISP MikroTik distinction
        $response->assertSee('Rongdhonu Main MikroTik');
        $response->assertSee('ISP / Core MikroTik');

        // Visual topology component present
        $response->assertSee('connection-topology-bar');
    }

    /**
     * Test 3: PPPoE Details page shows full technical ONU/Fiber information card.
     */
    public function test_pppoe_subscriber_details_shows_technical_fiber_card(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.network.pppoe.show', [
                'router' => $this->coreRouter->id,
                'username' => 'sub.fiber.test',
            ]));

        $response->assertStatus(200);

        // Technical card header
        $response->assertSee('ONU / Fiber &amp; Customer CPE Details', false);

        // Technical OLT parameters
        $response->assertSee('Uttara BDCOM GP3600');
        $response->assertSee('172.20.10.2');
        $response->assertSee('EPON0/2');

        // Technical ONU parameters
        $response->assertSee('BDCM12345678');
        $response->assertSee('TARIQ-LOID-99');
        $response->assertSee('V2.1.0'); // Firmware version

        // Customer CPE technical fields
        $response->assertSee('TPLK88990011');
        $response->assertSee('C4:6E:1F:9A:88:01'); // WAN MAC
        $response->assertSee('192.168.0.1'); // LAN/Mgmt IP
        $response->assertSee('Tariq_5G_Home');

        // ISP Core MikroTik clearly labeled
        $response->assertSee('ISP / Core MikroTik');
        $response->assertSee('Rongdhonu Main MikroTik');
    }

    /**
     * Test 9: ISP MikroTik is NOT confused with Customer CPE.
     */
    public function test_isp_mikrotik_not_treated_as_customer_cpe(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithFullFiber));

        $response->assertStatus(200);

        // Core router is shown in its proper role
        $response->assertSee('ISP / Core MikroTik');
        $response->assertSee('Rongdhonu Main MikroTik');

        // Customer CPE has its own distinct block and brand
        $response->assertSee('TP-Link');
        $response->assertSee('Archer C6');
    }

    /**
     * Test 10 & 11: Customer without ONU and without CPE displays clean Not Configured empty states.
     */
    public function test_customer_without_fiber_displays_graceful_not_configured_state(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithoutFiber));

        $response->assertStatus(200);

        // Empty state headers
        $response->assertSee('No ONU Hardware Assigned');
        $response->assertSee('Not Configured');
        $response->assertDontSee('TPLK88990011');
        $response->assertDontSee('BDCM12345678');
    }

    /**
     * Test 12: OLT unreachable handles gracefully without 500 error.
     */
    public function test_olt_unreachable_displays_graceful_offline_state(): void
    {
        // Mock OLT driver to throw connection exception
        $mockDriver = Mockery::mock(OltDriverInterface::class);
        $mockDriver->shouldReceive('testConnection')->andReturn(false);
        $mockDriver->shouldReceive('getOnuTelemetry')->andReturn(['error' => 'OLT connection timed out']);

        $mockConnService = Mockery::mock(OltConnectionService::class);
        $mockConnService->shouldReceive('getDriver')->andReturn($mockDriver);
        $mockConnService->shouldReceive('testConnection')->andReturn(false);
        $this->app->instance(OltConnectionService::class, $mockConnService);

        // Set OLT status offline
        $this->olt->update(['status' => 'offline']);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithFullFiber));

        $response->assertStatus(200);
        // Stored ONU data still displays safely
        $response->assertSee('BDCM12345678');
        $response->assertSee('Uttara BDCOM GP3600');
    }

    /**
     * Test 17: Staff user has STRICT VIEW ONLY access (cannot mutate or see destructive buttons).
     */
    public function test_staff_user_has_strict_view_only_access(): void
    {
        $response = $this->actingAs($this->staffUser)
            ->get(route('admin.customers.show', $this->customerWithFullFiber));

        $response->assertStatus(200);

        // Staff can see the read-only data
        $response->assertSee('BDCM12345678');
        $response->assertSee('Uttara BDCOM GP3600');
        $response->assertSee('Archer C6 Gigabit WiFi Router');

        // Staff CANNOT see mutation buttons
        $response->assertDontSee('id="btn-edit-customer"');
        $response->assertDontSee('id="refresh-onu-telemetry-btn"');
    }

    /**
     * Test 19: Tenant isolation ensures other tenant cannot access or view fiber information.
     */
    public function test_tenant_isolation_protects_fiber_assets(): void
    {
        $tenantA = Tenant::create(['name' => 'ISP Alpha', 'slug' => 'isp-alpha']);
        $tenantB = Tenant::create(['name' => 'ISP Beta', 'slug' => 'isp-beta']);

        // Customer in Tenant A
        $customerA = Customer::create([
            'tenant_id' => $tenantA->id,
            'customer_code' => 'TENA-001',
            'full_name' => 'Alpha Subscriber',
            'phone' => '01811111111',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->coreRouter->id,
            'olt_id' => $this->olt->id,
            'onu_id' => $this->onu->id,
            'pppoe_username' => 'alpha.user',
            'pppoe_password' => 'alpha_pass',
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 1000.00,
            'billing_day' => 1,
        ]);

        // User belonging to Tenant B
        $userTenantB = User::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Tenant B Admin',
            'email' => 'admin@ispbeta.net',
            'phone' => '01899999999',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => bcrypt('BetaPass123!'),
        ]);

        // Attempting to access Tenant A's customer should fail (404/403) due to BelongsToTenant scope
        $response = $this->actingAs($userTenantB)
            ->get(route('admin.customers.show', $customerA));

        $this->assertTrue(in_array($response->status(), [403, 404]));
    }
}
