<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\MikroTik\RouterOSClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CustomerLiveTelemetryTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected User $staffUserNoPerms;

    protected Router $router;

    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first();

        // Staff user with customers.view & network.view
        $staffRole = Role::firstOrCreate(['slug' => 'staff-network-viewer'], [
            'name' => 'Staff Network Viewer',
        ]);
        $netViewPerm = Permission::firstOrCreate(['slug' => 'network.view'], ['name' => 'View Network']);
        $custViewPerm = Permission::firstOrCreate(['slug' => 'customers.view'], ['name' => 'View Customers']);
        $staffRole->permissions()->sync([$netViewPerm->id, $custViewPerm->id]);

        $this->staffUser = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $this->staffUser->roles()->sync([$staffRole->id]);

        // Staff user without network or customer view permissions
        $reportRole = Role::firstOrCreate(['slug' => 'report-only'], [
            'name' => 'Report Only',
        ]);
        $reportPerm = Permission::firstOrCreate(['slug' => 'reports.view'], ['name' => 'View Reports']);
        $reportRole->permissions()->sync([$reportPerm->id]);

        $this->staffUserNoPerms = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $this->staffUserNoPerms->roles()->sync([$reportRole->id]);

        $area = Area::firstOrCreate(['code' => 'AREA-TEST'], ['name' => 'Test Area']);
        $package = Package::firstOrCreate(
            ['name' => 'Test 20M'],
            ['speed_mbps' => 20, 'upload_speed_mbps' => 20, 'price' => 800, 'billing_type' => 'monthly']
        );

        $this->router = Router::create([
            'name' => 'Rongdhonu Main MikroTik',
            'ip_address' => '10.20.30.1',
            'username' => 'admin',
            'password' => 'secret123',
            'api_port' => 8728,
            'status' => 'online',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'customer_code' => 'RNG-1005',
            'full_name' => 'Test PPPoE Customer',
            'phone' => '01700000000',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => $this->router->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'RDN-1',
            'pppoe_password' => 'secret_pass',
            'status' => 'active',
        ]);
    }

    /**
     * Test active PPPoE session and dynamic interface resolution with real live traffic.
     */
    public function test_active_pppoe_session_and_dynamic_interface_resolution_with_traffic(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);

        // 1. /ppp/active/print finds session for RDN-1
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn([
                '!done' => true,
                'data' => [
                    [
                        '.id' => '*80000000',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'caller-id' => '44:D1:FA:97:FA:BF',
                        'address' => '10.10.10.240',
                        'uptime' => '1h45m10s',
                        'session-id' => '0x81C00000',
                    ],
                ],
            ]);

        // 2. Dynamic interface lookup finds <pppoe-RDN-1>
        $mockClient->shouldReceive('comm')
            ->with('/interface/print', ['?name=<pppoe-RDN-1>'])
            ->andReturn([
                '!done' => true,
                'data' => [
                    [
                        '.id' => '*F00000',
                        'name' => '<pppoe-RDN-1>',
                        'type' => 'pppoe-in',
                        'running' => 'true',
                        'dynamic' => 'true',
                        'rx-byte' => '150000000',
                        'tx-byte' => '1200000000',
                    ],
                ],
            ]);

        // 3. /interface/monitor-traffic on <pppoe-RDN-1>
        // Router tx = customer download; Router rx = customer upload
        $mockClient->shouldReceive('comm')
            ->with('/interface/monitor-traffic', ['=interface=<pppoe-RDN-1>', '=once='])
            ->andReturn([
                '!done' => true,
                'data' => [
                    [
                        'name' => '<pppoe-RDN-1>',
                        'tx-bits-per-second' => '15000000', // 15 Mbps download
                        'rx-bits-per-second' => '250000',   // 250 Kbps upload
                    ],
                ],
            ]);

        $mockConn = Mockery::mock(RouterConnectionService::class)->makePartial();
        $mockConn->shouldReceive('getClient')
            ->with(Mockery::any(), false, Mockery::any())
            ->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'customer_id' => $this->customer->id,
                'status' => 'online',
                'label' => 'Online',
                'download_bps' => 15000000,
                'upload_bps' => 250000,
                'download_human' => '15 Mbps',
                'upload_human' => '250 Kbps',
                'download_bytes' => 1200000000,
                'upload_bytes' => 150000000,
                'router_name' => 'Rongdhonu Main MikroTik',
            ]);

        $session = $response->json('session');
        $this->assertEquals('10.10.10.240', $session['ip']);
        $this->assertEquals('44:D1:FA:97:FA:BF', $session['mac']);
        $this->assertEquals('1h45m10s', $session['uptime']);
        $this->assertEquals('<pppoe-RDN-1>', $session['interface']);
    }

    /**
     * Test online subscriber with genuine zero traffic (never shows fake non-zero values).
     */
    public function test_online_customer_with_genuine_zero_traffic(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn([
                '!done' => true,
                'data' => [
                    [
                        'name' => 'RDN-1',
                        'caller-id' => '44:D1:FA:97:FA:BF',
                        'address' => '10.10.10.240',
                        'uptime' => '10m',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/interface/print', ['?name=<pppoe-RDN-1>'])
            ->andReturn([
                '!done' => true,
                'data' => [
                    [
                        'name' => '<pppoe-RDN-1>',
                        'running' => 'true',
                        'rx-byte' => '0',
                        'tx-byte' => '0',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/interface/monitor-traffic', ['=interface=<pppoe-RDN-1>', '=once='])
            ->andReturn([
                '!done' => true,
                'data' => [
                    [
                        'tx-bits-per-second' => '0',
                        'rx-bits-per-second' => '0',
                    ],
                ],
            ]);

        $mockConn = Mockery::mock(RouterConnectionService::class)->makePartial();
        $mockConn->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'online',
                'download_bps' => 0,
                'upload_bps' => 0,
                'download_human' => '0 bps',
                'upload_human' => '0 bps',
            ]);
    }

    /**
     * Test offline subscriber with secret on router.
     */
    public function test_offline_subscriber_with_secret_on_router(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);

        // No active session
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn(['!done' => true, 'data' => []]);

        // Secret exists
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->andReturn(['!done' => true, 'data' => [['name' => 'RDN-1']]]);

        $mockConn = Mockery::mock(RouterConnectionService::class)->makePartial();
        $mockConn->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'offline',
                'label' => 'Offline',
                'download_bps' => 0,
                'upload_bps' => 0,
            ]);
    }

    /**
     * Test subscriber without secret or active session returns no_binding.
     */
    public function test_subscriber_with_no_secret_returns_no_binding(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn(['!done' => true, 'data' => []]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->andReturn(['!done' => true, 'data' => []]);

        $mockConn = Mockery::mock(RouterConnectionService::class)->makePartial();
        $mockConn->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk()
            ->assertJson([
                'status' => 'no_binding',
                'label' => 'No Network Binding Available',
            ]);
    }

    /**
     * Test router unreachable does not falsely label subscriber offline.
     */
    public function test_router_unavailable_returns_router_offline(): void
    {
        $mockConn = Mockery::mock(RouterConnectionService::class)->makePartial();
        $mockConn->shouldReceive('getClient')->andReturn(null);
        $this->app->instance(RouterConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk()
            ->assertJson([
                'status' => 'router_offline',
                'label' => 'Router Offline / Unable to Fetch Live Data',
            ]);

        $this->assertNotEquals('offline', $response->json('status'));
    }

    /**
     * Test router exception returns data_unavailable (not falsely offline).
     */
    public function test_telemetry_unavailable_when_router_throws_exception(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);
        $mockClient->shouldReceive('comm')
            ->andThrow(new \RuntimeException('Connection dropped unexpectedly'));

        $mockConn = Mockery::mock(RouterConnectionService::class)->makePartial();
        $mockConn->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk()
            ->assertJson([
                'status' => 'data_unavailable',
                'label' => 'Data Unavailable',
            ]);

        $this->assertNotEquals('offline', $response->json('status'));
    }

    /**
     * Test customer without router mapping returns not_configured.
     */
    public function test_customer_without_router_mapping(): void
    {
        // Detach router and remove all active routers
        $this->customer->update(['router_id' => null, 'area_id' => null]);
        Router::query()->delete();

        $response = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk()
            ->assertJson([
                'status' => 'not_configured',
                'label' => 'MikroTik Not Configured',
            ]);
    }

    /**
     * Test non-PPPoE customer returns no_binding.
     */
    public function test_non_pppoe_customer_returns_no_binding(): void
    {
        $this->customer->update(['connection_type' => 'static', 'pppoe_username' => null]);

        $response = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk()
            ->assertJson([
                'status' => 'no_binding',
                'label' => 'No Network Binding Available',
            ]);
    }

    /**
     * Test tenant isolation prevents cross-tenant access.
     */
    public function test_tenant_isolation_prevents_cross_tenant_access(): void
    {
        $tenant2 = Tenant::create([
            'name' => 'Second Tenant ISP',
            'slug' => 'tenant-two',
            'status' => 'active',
        ]);

        $otherAdmin = User::factory()->create([
            'user_type' => 'super_admin',
            'tenant_id' => $tenant2->id,
            'status' => 'active',
        ]);

        // Customer belongs to Tenant 1 (or default tenant)
        $this->customer->update(['tenant_id' => 1]);

        $response = $this->actingAs($otherAdmin)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertNotFound();
    }

    /**
     * Test staff with view permission can view live telemetry (strict view-only).
     */
    public function test_staff_with_view_permission_can_view_telemetry(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn(['!done' => true, 'data' => []]);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->andReturn(['!done' => true, 'data' => [['name' => 'RDN-1']]]);

        $mockConn = Mockery::mock(RouterConnectionService::class)->makePartial();
        $mockConn->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $mockConn);

        $response = $this->actingAs($this->staffUser)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertOk();
        $response->assertJsonMissing(['password', 'pppoe_password', 'router_password']);
    }

    /**
     * Test staff without view permission is forbidden.
     */
    public function test_staff_without_view_permission_is_forbidden(): void
    {
        $response = $this->actingAs($this->staffUserNoPerms)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customer));

        $response->assertForbidden();
    }

    /**
     * Test mutation endpoints remain forbidden for staff with view-only permissions.
     */
    public function test_mutation_endpoints_remain_forbidden_for_view_only_staff(): void
    {
        // 1. Session disconnect
        $resDisc = $this->actingAs($this->staffUser)
            ->post("/admin/network/pppoe/{$this->router->id}/RDN-1/disconnect");
        $resDisc->assertForbidden();

        // 2. Monitoring disconnect
        $resMonDisc = $this->actingAs($this->staffUser)
            ->post(route('admin.network.monitoring.disconnect'), [
                'router_id' => $this->router->id,
                'interface' => '<pppoe-RDN-1>',
            ]);
        $resMonDisc->assertForbidden();

        // 3. Customer status change
        $resStatus = $this->actingAs($this->staffUser)
            ->post(route('admin.customers.status', $this->customer), [
                'status' => 'suspended',
            ]);
        $resStatus->assertForbidden();
    }

    /**
     * Test customer portal live traffic endpoint works for authenticated customer.
     */
    public function test_customer_portal_live_traffic_endpoint(): void
    {
        $customerUser = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
        ]);
        $this->customer->update(['user_id' => $customerUser->id]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn(['!done' => true, 'data' => []]);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->andReturn(['!done' => true, 'data' => [['name' => 'RDN-1']]]);

        $mockConn = Mockery::mock(RouterConnectionService::class)->makePartial();
        $mockConn->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $mockConn);

        $response = $this->actingAs($customerUser)
            ->getJson(route('customer.live-traffic'));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'offline',
            ]);
        $response->assertJsonMissing(['pppoe_password', 'router_password']);
    }
}
