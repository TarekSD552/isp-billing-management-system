<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\MikroTik\PPPoEService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class CustomerLiveConnectionStatusTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected Router $reachableRouter;

    protected Router $unreachableRouter;

    protected Customer $onlineCustomer;

    protected Customer $offlineCustomer;

    protected Customer $unreachableCustomer;

    protected Customer $noRouterCustomer;

    protected Customer $secondOnlineCustomer;

    protected Customer $suspendedOfflineCustomer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        Cache::flush();

        $this->superAdmin = User::where('user_type', 'super_admin')->first();

        // Setup View-Only Staff User
        $staffRole = Role::where('slug', 'staff')->first();
        $this->staffUser = User::create([
            'name' => 'View Only Staff',
            'email' => 'staff.viewonly@test.com',
            'password' => bcrypt('password123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        if ($staffRole) {
            $this->staffUser->roles()->attach($staffRole->id);
        }

        $area = Area::firstOrCreate(['code' => 'TEST-AREA'], ['name' => 'Main Test Area', 'status' => 'active']);
        $package = Package::firstOrCreate(
            ['name' => 'Pro Fiber 50M'],
            ['speed_mbps' => 50, 'upload_speed_mbps' => 50, 'price' => 1200, 'billing_type' => 'monthly', 'is_active' => 1]
        );

        $this->reachableRouter = Router::create([
            'name' => 'Core Gateway Reachable',
            'ip_address' => '192.168.88.10',
            'username' => 'admin',
            'password' => 'secret',
            'api_port' => 8728,
            'status' => 'online',
            'is_active' => true,
        ]);

        $this->unreachableRouter = Router::create([
            'name' => 'Core Gateway Unreachable',
            'ip_address' => '192.168.88.20',
            'username' => 'admin',
            'password' => 'secret',
            'api_port' => 8728,
            'status' => 'offline',
            'is_active' => true,
        ]);

        // Customer 1: Active + PPPoE on reachable router (will be Online)
        $this->onlineCustomer = Customer::create([
            'customer_code' => 'CUST-ON-01',
            'full_name' => 'Rahim Online',
            'phone' => '01711111111',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => $this->reachableRouter->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rahim_live',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Customer 2: Active + PPPoE on reachable router (will be Offline)
        $this->offlineCustomer = Customer::create([
            'customer_code' => 'CUST-OFF-01',
            'full_name' => 'Karim Offline',
            'phone' => '01722222222',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => $this->reachableRouter->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'karim_disconnected',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Customer 3: Active + PPPoE on unreachable router (must be Unknown, NOT Offline)
        $this->unreachableCustomer = Customer::create([
            'customer_code' => 'CUST-UNK-01',
            'full_name' => 'Jamal Unreachable',
            'phone' => '01733333333',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => $this->unreachableRouter->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'jamal_router_down',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Customer 4: Customer without configured router (must be Unknown, NOT Offline)
        $this->noRouterCustomer = Customer::create([
            'customer_code' => 'CUST-NORTR-01',
            'full_name' => 'Salam No Router',
            'phone' => '01744444444',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => null,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'salam_no_rtr',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Customer 5: Second active customer on reachable router (for N+1 batch test)
        $this->secondOnlineCustomer = Customer::create([
            'customer_code' => 'CUST-ON-02',
            'full_name' => 'Fatima Second Online',
            'phone' => '01755555555',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => $this->reachableRouter->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'fatima_live',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Customer 6: Administratively suspended customer (Account Status = Suspended, Session = Offline)
        $this->suspendedOfflineCustomer = Customer::create([
            'customer_code' => 'CUST-SUSP-01',
            'full_name' => 'Anwar Suspended',
            'phone' => '01766666666',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => $this->reachableRouter->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'anwar_cut',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'suspended',
        ]);
    }

    protected function setupMikrotikMocks(): Mockery\MockInterface
    {
        $mockPPPoE = Mockery::mock(PPPoEService::class);

        // Reachable router returns active sessions for rahim_live and fatima_live
        $mockPPPoE->shouldReceive('getActiveSessions')
            ->with(Mockery::on(fn ($r) => $r->id === $this->reachableRouter->id))
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        'name' => 'rahim_live',
                        'service' => 'pppoe',
                        'address' => '10.20.30.40',
                        'uptime' => '3h20m',
                        'caller-id' => 'AA:BB:CC:11:22:33',
                    ],
                    [
                        'name' => 'fatima_live',
                        'service' => 'pppoe',
                        'address' => '10.20.30.41',
                        'uptime' => '1h10m',
                        'caller-id' => 'AA:BB:CC:44:55:66',
                    ],
                ],
            ]);

        // Unreachable router returns API failure
        $mockPPPoE->shouldReceive('getActiveSessions')
            ->with(Mockery::on(fn ($r) => $r->id === $this->unreachableRouter->id))
            ->andReturn([
                'success' => false,
                'error' => 'Connection timed out after 4 seconds',
                'data' => [],
            ]);

        $this->app->instance(PPPoEService::class, $mockPPPoE);

        return $mockPPPoE;
    }

    public function test_active_customer_with_active_session_renders_active_and_online(): void
    {
        $this->setupMikrotikMocks();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $response->assertStatus(200);

        // Assert Account Status remains Active
        $response->assertSee('Active');
        // Assert Live Internet Status is Online with green badge and tooltip
        $response->assertSee('conn-badge-online', false);
        $response->assertSee('Online');
        $response->assertSee('Customer currently has an active MikroTik session.');
    }

    public function test_active_customer_with_reachable_router_and_no_session_renders_active_and_offline(): void
    {
        $this->setupMikrotikMocks();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $response->assertStatus(200);

        // Assert Live Internet Status is Offline with red badge and tooltip
        $response->assertSee('conn-badge-offline', false);
        $response->assertSee('Offline');
        $response->assertSee('No active MikroTik session detected.');
    }

    public function test_active_customer_with_unreachable_router_renders_active_and_unknown(): void
    {
        $this->setupMikrotikMocks();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $response->assertStatus(200);

        // Assert Live Internet Status is Unknown with neutral badge and tooltip
        $response->assertSee('conn-badge-unknown', false);
        $response->assertSee('Unknown');
        $response->assertSee('Live network status is currently unavailable.');
    }

    public function test_customer_without_configured_router_renders_unknown(): void
    {
        $this->setupMikrotikMocks();

        $service = app(CustomerNetworkService::class);
        $status = $service->getSubscriberSessionStatus($this->noRouterCustomer);

        $this->assertEquals('unknown', $status['state']);
        $this->assertEquals('Unknown', $status['label']);
        $this->assertStringContainsString('Live network status is currently unavailable', $status['tooltip']);
    }

    public function test_multiple_customers_on_same_router_does_not_cause_n_plus_one_api_calls(): void
    {
        $mockPPPoE = Mockery::mock(PPPoEService::class);

        // The reachable router should be queried AT MOST ONCE for the entire batch
        $mockPPPoE->shouldReceive('getActiveSessions')
            ->once()
            ->with(Mockery::on(fn ($r) => $r->id === $this->reachableRouter->id))
            ->andReturn([
                'success' => true,
                'data' => [
                    ['name' => 'rahim_live', 'address' => '10.20.30.40', 'uptime' => '3h20m'],
                    ['name' => 'fatima_live', 'address' => '10.20.30.41', 'uptime' => '1h10m'],
                ],
            ]);

        $mockPPPoE->shouldReceive('getActiveSessions')
            ->atMost()->once()
            ->with(Mockery::on(fn ($r) => $r->id === $this->unreachableRouter->id))
            ->andReturn([
                'success' => false,
                'error' => 'Router unreachable',
                'data' => [],
            ]);

        $this->app->instance(PPPoEService::class, $mockPPPoE);

        $service = app(CustomerNetworkService::class);
        $customers = Customer::whereIn('id', [
            $this->onlineCustomer->id,
            $this->offlineCustomer->id,
            $this->secondOnlineCustomer->id,
            $this->suspendedOfflineCustomer->id,
        ])->get();

        $results = $service->resolveBatchConnectionStatuses($customers);

        $this->assertCount(4, $results);
        $this->assertEquals('online', $results[$this->onlineCustomer->id]['state']);
        $this->assertEquals('offline', $results[$this->offlineCustomer->id]['state']);
        $this->assertEquals('online', $results[$this->secondOnlineCustomer->id]['state']);
        $this->assertEquals('offline', $results[$this->suspendedOfflineCustomer->id]['state']);
    }

    public function test_online_customers_filter_returns_only_confirmed_online_subscribers(): void
    {
        $this->setupMikrotikMocks();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'online']));
        $response->assertStatus(200);

        // Online subscribers must be present
        $response->assertSee($this->onlineCustomer->customer_code);
        $response->assertSee($this->secondOnlineCustomer->customer_code);

        // Offline, Unreachable and No-Router subscribers must NOT be present
        $response->assertDontSee($this->offlineCustomer->customer_code);
        $response->assertDontSee($this->unreachableCustomer->customer_code);
        $response->assertDontSee($this->noRouterCustomer->customer_code);
    }

    public function test_offline_customers_filter_returns_only_confirmed_offline_subscribers_on_reachable_routers(): void
    {
        $this->setupMikrotikMocks();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'offline']));
        $response->assertStatus(200);

        // Offline subscribers on reachable router must be present
        $response->assertSee($this->offlineCustomer->customer_code);
        $response->assertSee($this->suspendedOfflineCustomer->customer_code);

        // Online subscribers must NOT be present
        $response->assertDontSee($this->onlineCustomer->customer_code);
        $response->assertDontSee($this->secondOnlineCustomer->customer_code);

        // CRITICAL REQUIREMENT 8: Unreachable and No-Router customers must NOT be in Offline list
        $response->assertDontSee($this->unreachableCustomer->customer_code);
        $response->assertDontSee($this->noRouterCustomer->customer_code);
    }

    public function test_api_failure_does_not_falsely_classify_unknown_customers_as_offline(): void
    {
        // When all routers are unreachable
        $mockPPPoE = Mockery::mock(PPPoEService::class);
        $mockPPPoE->shouldReceive('getActiveSessions')
            ->andReturn([
                'success' => false,
                'error' => 'Network down',
                'data' => [],
            ]);
        $this->app->instance(PPPoEService::class, $mockPPPoE);

        $service = app(CustomerNetworkService::class);
        $status = $service->getSubscriberSessionStatus($this->onlineCustomer);

        // Must degrade gracefully to Unknown, NEVER Offline
        $this->assertEquals('unknown', $status['state']);
        $this->assertEquals('Unknown', $status['label']);
    }

    public function test_staff_view_only_user_can_view_connection_status_without_mutation_permissions(): void
    {
        $this->setupMikrotikMocks();

        // Staff can view customer listing with live connection indicators
        $response = $this->actingAs($this->staffUser)->get(route('admin.customers.index'));
        $response->assertStatus(200);
        $response->assertSee('Online');
        $response->assertSee('Offline');
        $response->assertSee('Unknown');

        // Staff CANNOT mutate or control network sessions (Strict View-Only RBAC preserved)
        $toggleResponse = $this->actingAs($this->staffUser)->post(
            route('admin.network.pppoe.toggle', ['router' => $this->reachableRouter->id, 'username' => 'rahim_live']),
            ['enable' => false]
        );
        $toggleResponse->assertStatus(403);

        $disconnectResponse = $this->actingAs($this->staffUser)->post(
            route('admin.network.pppoe.disconnect', ['router' => $this->reachableRouter->id, 'username' => 'rahim_live'])
        );
        $disconnectResponse->assertStatus(403);
    }

    public function test_super_admin_functionality_remains_unchanged(): void
    {
        $this->setupMikrotikMocks();

        $indexRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $indexRes->assertStatus(200);

        $showRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->onlineCustomer));
        $showRes->assertStatus(200);
        $showRes->assertSee('Online');

        $searchRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.search', ['search' => 'Rahim']));
        $searchRes->assertStatus(200);
        $searchRes->assertSee('Online');
    }
}
