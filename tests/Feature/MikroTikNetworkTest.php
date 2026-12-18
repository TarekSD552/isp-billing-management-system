<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\RouterTrafficSnapshot;
use App\Models\User;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\MikroTik\HotspotService;
use App\Services\MikroTik\PPPoEService;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\MikroTik\RouterOSClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class MikroTikNetworkTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->adminUser = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->adminUser->roles()->sync([$superAdminRole->id]);
        }

        $this->area = Area::first();
        $this->package = Package::first();

        $this->customerUser = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
            'email' => 'subscriber@test.com',
        ]);
        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RD-9001',
            'full_name' => 'Tanvir Ahmed',
            'phone' => '01711998877',
            'email' => 'subscriber@test.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'tanvir_net',
            'pppoe_password' => 'pass1234',
            'status' => 'active',
            'billing_day' => 1,
            'current_due' => 0,
        ]);
    }

    /**
     * 1. Router list and empty state verification (Zero Fake Data rule).
     */
    public function test_admin_can_view_routers_list_and_empty_state(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.routers.index'));

        $response->assertStatus(200);
        $response->assertSee('No MikroTik routers configured');
    }

    /**
     * 2. Router creation with server-side credential encryption.
     */
    public function test_admin_can_create_router_with_encrypted_credentials(): void
    {
        $routerData = [
            'name' => 'Core-CCR2004-Uttara',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'use_ssl' => 0,
            'username' => 'mikro_api_user',
            'password' => 'SuperSecretPass#99!',
            'area_id' => $this->area->id,
            'description' => 'Main Distribution Gateway',
            'is_active' => 1,
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.routers.store'), $routerData);

        $router = Router::where('name', 'Core-CCR2004-Uttara')->first();
        $this->assertNotNull($router);
        $response->assertRedirect(route('admin.routers.show', $router));
        $this->assertEquals('10.0.0.1', $router->ip_address);
        $this->assertEquals('mikro_api_user', $router->username);

        // Verify password is NOT stored as plain text in the raw database column
        $rawPassword = DB::table('routers')->where('id', $router->id)->value('password');
        $this->assertNotEquals('SuperSecretPass#99!', $rawPassword);

        // Verify model decrypts it on server side
        $this->assertEquals('SuperSecretPass#99!', $router->password);

        // Verify password is hidden from JSON/array representation
        $arrayData = $router->toArray();
        $this->assertArrayNotHasKey('password', $arrayData);
        $this->assertStringNotContainsString('SuperSecretPass#99!', json_encode($arrayData));
    }

    /**
     * 3. Router configuration update.
     */
    public function test_admin_can_update_router(): void
    {
        $router = Router::create([
            'name' => 'Router-Alpha',
            'ip_address' => '192.168.1.1',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'admin_test',
            'password' => 'initial_password',
            'area_id' => $this->area->id,
            'status' => 'offline',
        ]);

        $updateData = [
            'name' => 'Router-Alpha-Renamed',
            'ip_address' => '192.168.1.254',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'admin_test_updated',
            'area_id' => $this->area->id,
            'is_active' => 1,
        ];

        $response = $this->actingAs($this->adminUser)->put(route('admin.routers.update', $router), $updateData);

        $response->assertRedirect(route('admin.routers.show', $router));
        $router->refresh();
        $this->assertEquals('Router-Alpha-Renamed', $router->name);
        $this->assertEquals('192.168.1.254', $router->ip_address);
        // Password retained when not provided
        $this->assertEquals('initial_password', $router->password);
    }

    /**
     * 4. Router deletion.
     */
    public function test_admin_can_delete_router(): void
    {
        $router = Router::create([
            'name' => 'To-Delete-Router',
            'ip_address' => '10.20.30.40',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'user_del',
            'password' => 'secret',
            'status' => 'offline',
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('admin.routers.destroy', $router));

        $response->assertRedirect(route('admin.routers.index'));
        $this->assertDatabaseMissing('routers', ['id' => $router->id]);
    }

    /**
     * 5. Customer/Guest authorization protection.
     */
    public function test_non_admin_cannot_access_network_routes(): void
    {
        // Unauthenticated
        $this->get(route('admin.routers.index'))->assertRedirect(route('login'));
        $this->get(route('admin.network.pppoe.index'))->assertRedirect(route('login'));
        $this->get(route('admin.network.monitoring.index'))->assertRedirect(route('login'));

        // Customer forbidden
        $this->actingAs($this->customerUser)
            ->get(route('admin.routers.index'))
            ->assertStatus(403);
    }

    /**
     * 6. Graceful connection failure handling without crash (Zero Fake Data).
     */
    public function test_connection_failure_handling_does_not_crash_app(): void
    {
        // Target an unroutable documentation IP (RFC 5737 TEST-NET-1)
        $router = Router::create([
            'name' => 'Offline-Gateway',
            'ip_address' => '192.0.2.1',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'offline_user',
            'password' => 'offline_pass',
            'status' => 'offline',
            'last_error' => 'Connection timed out',
        ]);

        // Detail page must render smoothly without 500 error
        $response = $this->actingAs($this->adminUser)->get(route('admin.routers.show', $router));
        $response->assertStatus(200);
        $response->assertSee('Offline-Gateway');
        $response->assertSee('No Data Available');
        $response->assertSee('Not Connected');
        $this->assertFalse($router->isOnline());
    }

    /**
     * 7. Zero Fake Data rule on live monitoring dashboard and historical graph.
     */
    public function test_zero_fake_data_rule_on_live_dashboard(): void
    {
        // No routers configured
        $resNoRouters = $this->actingAs($this->adminUser)->get(route('admin.network.monitoring.index'));
        $resNoRouters->assertStatus(200);
        $resNoRouters->assertSee('No MikroTik routers configured.');

        // Add offline router
        $router = Router::create([
            'name' => 'Unreachable-Router',
            'ip_address' => '192.0.2.2',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'test_user',
            'password' => 'test_pass',
            'status' => 'offline',
        ]);

        $resOffline = $this->actingAs($this->adminUser)->get(route('admin.network.monitoring.index'));
        $resOffline->assertStatus(200);
        $resOffline->assertSee('Router Not Connected');

        // Historical graph endpoint with zero snapshots
        $graphRes = $this->actingAs($this->adminUser)->get(route('admin.network.monitoring.graph', ['router_id' => $router->id]));
        $graphRes->assertStatus(200);
        $graphRes->assertJson(['has_data' => false, 'labels' => [], 'rx_mbps' => [], 'tx_mbps' => []]);

        // Add real snapshot and verify real point returned
        RouterTrafficSnapshot::create([
            'router_id' => $router->id,
            'interface_name' => 'ether1',
            'rx_bps' => 15500000, // 15.5 Mbps
            'tx_bps' => 5200000,  // 5.2 Mbps
            'rx_bytes' => 1000000,
            'tx_bytes' => 500000,
            'active_pppoe' => 12,
            'active_hotspot' => 3,
            'recorded_at' => now(),
        ]);

        $graphResWithData = $this->actingAs($this->adminUser)->get(route('admin.network.monitoring.graph', ['router_id' => $router->id]));
        $graphResWithData->assertStatus(200);
        $graphResWithData->assertJson(['has_data' => true]);
        $this->assertCount(1, $graphResWithData->json('rx_mbps'));
        $this->assertEquals(15.5, $graphResWithData->json('rx_mbps')[0]);
    }

    /**
     * 8. PPPoE service with mocked RouterOS socket client.
     */
    public function test_pppoe_service_with_mocked_client(): void
    {
        $router = Router::create([
            'name' => 'Mock-CCR',
            'ip_address' => '10.50.0.1',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'mock_user',
            'password' => 'mock_pass',
            'status' => 'online',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);

        // Mock secrets listing
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print')
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*1',
                        'name' => 'tanvir_net',
                        'service' => 'pppoe',
                        'profile' => 'default',
                        'disabled' => 'false',
                        'remote-address' => '10.10.10.5',
                    ],
                ],
            ]);

        // Mock active sessions listing
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print')
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*A1',
                        'name' => 'tanvir_net',
                        'service' => 'pppoe',
                        'caller-id' => '00:11:22:33:44:55',
                        'address' => '10.10.10.5',
                        'uptime' => '2h15m',
                    ],
                ],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->with($router)->andReturn($mockClient);

        $pppoeService = new PPPoEService($connService);
        $res = $pppoeService->getSecrets($router);

        $this->assertTrue($res['success']);
        $this->assertCount(1, $res['data']);
        $secret = $res['data'][0];
        $this->assertEquals('tanvir_net', $secret['username']);
        $this->assertTrue($secret['is_online']);
        $this->assertEquals('00:11:22:33:44:55', $secret['mac_address']);
        $this->assertEquals($this->customer->full_name, $secret['customer']['full_name']);
    }

    /**
     * 9. PPPoE session disconnect functionality.
     */
    public function test_pppoe_session_disconnect(): void
    {
        $router = Router::create([
            'name' => 'Mock-Router-Kick',
            'ip_address' => '10.50.0.2',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'mock_user',
            'password' => 'mock_pass',
            'status' => 'online',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=tanvir_net'])
            ->andReturn([
                'success' => true,
                'data' => [
                    ['.id' => '*A1', 'name' => 'tanvir_net'],
                ],
            ]);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/remove', ['=.id=*A1'])
            ->once()
            ->andReturn(['success' => true]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->with($router)->andReturn($mockClient);

        $pppoeService = new PPPoEService($connService);
        $res = $pppoeService->disconnectSession($router, 'tanvir_net');

        $this->assertTrue($res['success']);
        $this->assertStringContainsString('Disconnected active PPPoE session', $res['message']);
    }

    /**
     * 10. Hotspot service operations.
     */
    public function test_hotspot_service_operations(): void
    {
        $router = Router::create([
            'name' => 'Mock-Hotspot-Router',
            'ip_address' => '10.50.0.3',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'mock_user',
            'password' => 'mock_pass',
            'status' => 'online',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ip/hotspot/user/add', Mockery::any())
            ->once()
            ->andReturn(['success' => true]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->with($router)->andReturn($mockClient);

        $hotspotService = new HotspotService($connService);
        $res = $hotspotService->createUser($router, [
            'username' => 'guest_771',
            'password' => '1234',
            'profile' => 'default',
        ]);

        $this->assertTrue($res['success']);
    }

    /**
     * 11. Customer network status safety rule: Router unreachable != Offline!
     */
    public function test_customer_network_status_handles_unreachable_router_safely(): void
    {
        $router = Router::create([
            'name' => 'Temporarily-Unreachable',
            'ip_address' => '10.50.0.99',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'mock_user',
            'password' => 'mock_pass',
            'status' => 'offline',
            'last_error' => 'Connection timed out',
        ]);

        $this->customer->update(['router_id' => $router->id]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->with($router)->andReturn(null);

        $pppoeService = new PPPoEService($connService);
        $networkService = new CustomerNetworkService($pppoeService, $connService);

        $status = $networkService->getCustomerInternetStatus($this->customer);

        // CRITICAL SPEC REQUIREMENT: Unreachable router must show 'Not Connected'
        $this->assertEquals('Not Connected', $status['label']);
        $this->assertFalse($status['is_online']);
    }

    /**
     * 12. Billing safety: Do NOT suspend customer internet if router is offline.
     */
    public function test_billing_cutoff_does_not_break_when_router_is_offline(): void
    {
        $router = Router::create([
            'name' => 'Offline-Cutoff-Router',
            'ip_address' => '10.50.0.100',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'user',
            'password' => 'pass',
            'status' => 'offline',
        ]);

        $this->customer->update(['router_id' => $router->id]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->with($router)->andReturn(null);

        $pppoeService = new PPPoEService($connService);
        $networkService = new CustomerNetworkService($pppoeService, $connService);

        $res = $networkService->suspendCustomerInternet($this->customer, 'Overdue bill');

        $this->assertFalse($res['success']);
        $this->assertStringContainsString('offline', strtolower($res['error']));
    }
}
