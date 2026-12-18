<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\MikroTik\RouterOSClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MikroTikHeaderAndPPPoEMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $staffUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Router $onlineRouter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        // 1. Super Admin
        $this->adminUser = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->adminUser->roles()->sync([$superAdminRole->id]);
        }

        // 2. Staff user without network permissions
        $this->staffUser = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        // 3. Customer User & Model
        $this->customerUser = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $area = Area::first();
        $package = Package::first();

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-8001',
            'full_name' => 'Kazi Nazrul',
            'phone' => '01712345678',
            'area_id' => $area?->id,
            'package_id' => $package?->id,
            'status' => 'active',
        ]);
    }

    /**
     * 1. Header: No router => "MikroTik: Not Configured" (amber/yellow indicator).
     */
    public function test_header_shows_not_configured_when_no_routers_exist(): void
    {
        Router::query()->delete();

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('MikroTik: Not Configured');
    }

    /**
     * 2. Header: Single online router => "MikroTik: Connected" (green indicator).
     */
    public function test_header_shows_connected_when_single_router_is_online(): void
    {
        Router::query()->delete();
        $router = Router::create([
            'name' => 'Main-Core-Router',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'secret123',
            'status' => 'online',
            'is_active' => true,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);
        $mockClient->shouldReceive('comm')->andReturn(['success' => true, 'data' => []]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('MikroTik: Connected');
    }

    /**
     * 3. Header: Single router offline => "MikroTik: Offline" (red indicator).
     */
    public function test_header_shows_offline_when_router_is_offline(): void
    {
        Router::query()->delete();
        Router::create([
            'name' => 'Offline-Router',
            'ip_address' => '10.0.0.2',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'secret123',
            'status' => 'offline',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('MikroTik: Offline');
    }

    /**
     * 4. Header: Multiple routers => Intelligent summary label.
     */
    public function test_header_shows_intelligent_counts_for_multiple_routers(): void
    {
        Router::query()->delete();

        // 2 Online routers
        Router::create([
            'name' => 'Router-1',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'secret123',
            'status' => 'online',
            'is_active' => true,
        ]);
        Router::create([
            'name' => 'Router-2',
            'ip_address' => '10.0.0.2',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'secret123',
            'status' => 'online',
            'is_active' => true,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);
        $mockClient->shouldReceive('comm')->andReturn(['success' => true, 'data' => []]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $res1 = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $res1->assertStatus(200);
        $res1->assertSee('2 Routers Connected');

        // Add 1 offline router => 2/3 Routers Online
        Router::create([
            'name' => 'Router-3',
            'ip_address' => '10.0.0.3',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'secret123',
            'status' => 'offline',
            'is_active' => true,
        ]);

        $res2 = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $res2->assertStatus(200);
        $res2->assertSee('2/3 Routers Online');
    }

    /**
     * 5. PPPoE Details page authorization: Guests & unauthorized staff blocked.
     */
    public function test_pppoe_details_page_authorization(): void
    {
        $router = Router::create([
            'name' => 'Test-Router',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        // Guest redirected
        $guestRes = $this->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'RDN-1']));
        $guestRes->assertRedirect(route('login'));

        // Staff without network permissions gets 403
        $staffRes = $this->actingAs($this->staffUser)->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'RDN-1']));
        $staffRes->assertStatus(403);
    }

    /**
     * 6. Existing PPPoE secret can be displayed with real RouterOS data.
     */
    public function test_existing_pppoe_secret_displayed_on_details_page(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*190',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'profile' => '100mbps',
                        'disabled' => 'false',
                        'comment' => 'VIP Line',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn([
                'success' => true,
                'data' => [],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $router->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'RDN-1']));

        $response->assertStatus(200);
        $response->assertSee('RDN-1');
        $response->assertSee('CCR-Main');
        $response->assertSee('100mbps');
        $response->assertSee('VIP Line');
        $response->assertSee('Offline');
    }

    /**
     * 7. Online PPPoE active session mapping to dynamic interface.
     */
    public function test_online_pppoe_active_session_mapping(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*190',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'profile' => '100mbps',
                        'disabled' => 'false',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*800000DF',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'caller-id' => '44:D1:FA:97:FA:BF',
                        'address' => '10.10.10.240',
                        'uptime' => '45m10s',
                        'session-id' => '0x817000DF',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/interface/print', ['?name=<pppoe-RDN-1>'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*F000DF',
                        'name' => '<pppoe-RDN-1>',
                        'type' => 'pppoe-in',
                        'running' => 'true',
                        'rx-byte' => 87000000,
                        'tx-byte' => 580000000,
                    ],
                ],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $router->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'RDN-1']));

        $response->assertStatus(200);
        $response->assertSee('Online');
        $response->assertSee('10.10.10.240');
        $response->assertSee('44:D1:FA:97:FA:BF');
        $response->assertSee('45m10s');
        $response->assertSee('&lt;pppoe-RDN-1&gt;', false);
    }

    /**
     * 8. Offline subscriber behavior handled gracefully without fabricating data.
     */
    public function test_offline_subscriber_behavior(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-Offline'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*200',
                        'name' => 'RDN-Offline',
                        'service' => 'pppoe',
                        'profile' => 'default',
                        'disabled' => 'false',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-Offline'])
            ->andReturn([
                'success' => true,
                'data' => [],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $router->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'RDN-Offline']));

        $response->assertStatus(200);
        $response->assertSee('Offline');
        $response->assertSee('Subscriber Offline — No Live Traffic');
    }

    /**
     * 9. Live traffic endpoint returns valid real RX/TX bps and NEVER leaks credentials.
     */
    public function test_live_traffic_endpoint_and_credential_protection(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'super_secret_router_pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*800000DF',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'caller-id' => '44:D1:FA:97:FA:BF',
                        'address' => '10.10.10.240',
                        'uptime' => '50m',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/interface/print', ['?name=<pppoe-RDN-1>'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*F000DF',
                        'name' => '<pppoe-RDN-1>',
                        'type' => 'pppoe-in',
                        'running' => 'true',
                        'rx-byte' => 100000000,
                        'tx-byte' => 500000000,
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/interface/monitor-traffic', [
                '=interface=<pppoe-RDN-1>',
                '=once=',
            ])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        'name' => '<pppoe-RDN-1>',
                        'rx-bits-per-second' => '250000', // 250 Kbps upload
                        'tx-bits-per-second' => '1500000', // 1.5 Mbps download
                    ],
                ],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $router->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.traffic', ['router' => $router->id, 'username' => 'RDN-1']));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_online' => true,
            'download_bps' => 1500000,
            'upload_bps' => 250000,
            'download_human' => '1.5 Mbps',
            'upload_human' => '250 Kbps',
            'interface_name' => '<pppoe-RDN-1>',
        ]);

        // Security check: passwords never present in response JSON
        $content = $response->getContent();
        $this->assertStringNotContainsString('super_secret_router_pass', $content);
        $this->assertStringNotContainsString('"password"', $content);
    }

    /**
     * 10. Customer linking & unlinking updates local database relationship without touching MikroTik.
     */
    public function test_link_and_unlink_customer_to_pppoe_secret(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        $this->assertNull($this->customer->pppoe_username);

        // Link customer to RDN-1
        $linkRes = $this->actingAs($this->adminUser)
            ->post(route('admin.network.pppoe.link-customer', ['router' => $router->id, 'username' => 'RDN-1']), [
                'customer_id' => $this->customer->id,
            ]);

        $linkRes->assertRedirect();
        $this->customer->refresh();
        $this->assertEquals('RDN-1', $this->customer->pppoe_username);
        $this->assertEquals($router->id, $this->customer->router_id);

        // Unlink customer
        $unlinkRes = $this->actingAs($this->adminUser)
            ->post(route('admin.network.pppoe.unlink-customer', ['router' => $router->id, 'username' => 'RDN-1']));

        $unlinkRes->assertRedirect();
        $this->customer->refresh();
        $this->assertNull($this->customer->pppoe_username);
    }

    /**
     * 11. Unauthorized users cannot execute actions (Toggle, Disconnect, Link).
     */
    public function test_unauthorized_users_cannot_execute_actions(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        // Staff without manage permission
        $disconnectRes = $this->actingAs($this->staffUser)
            ->post(route('admin.network.pppoe.disconnect', ['router' => $router->id, 'username' => 'RDN-1']));
        $disconnectRes->assertStatus(403);

        $toggleRes = $this->actingAs($this->staffUser)
            ->post(route('admin.network.pppoe.toggle', ['router' => $router->id, 'username' => 'RDN-1']));
        $toggleRes->assertStatus(403);

        $linkRes = $this->actingAs($this->staffUser)
            ->post(route('admin.network.pppoe.link-customer', ['router' => $router->id, 'username' => 'RDN-1']), [
                'customer_id' => $this->customer->id,
            ]);
        $linkRes->assertStatus(403);
    }

    /**
     * 12. Router API unreachable failure does NOT cause HTTP 500 error.
     */
    public function test_router_unreachable_does_not_cause_http_500(): void
    {
        $router = Router::create([
            'name' => 'Unreachable-Router',
            'ip_address' => '192.168.254.254',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'wrong_pass',
            'status' => 'offline',
            'last_error' => 'Connection timed out',
            'is_active' => true,
        ]);

        // Details page returns 200 with clear warning
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'RDN-1']));

        $response->assertStatus(200);
        $response->assertSee('MikroTik Notice');

        // Traffic endpoint returns 200 JSON with status = unreachable
        $trafficRes = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.traffic', ['router' => $router->id, 'username' => 'RDN-1']));

        $trafficRes->assertStatus(200);
        $trafficRes->assertJson([
            'status' => 'unreachable',
            'is_online' => false,
        ]);
    }

    /**
     * 13. Linked Customer + PPPoE Secret returns HTTP 200 without TypeError.
     */
    public function test_linked_customer_with_pppoe_secret_returns_200_without_type_error(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        $this->customer->update([
            'router_id' => $router->id,
            'pppoe_username' => 'RDN-LINKED',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-LINKED'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*190',
                        'name' => 'RDN-LINKED',
                        'service' => 'pppoe',
                        'profile' => 'default',
                        'disabled' => 'false',
                        'comment' => 'Active Customer Secret',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-LINKED'])
            ->andReturn([
                'success' => true,
                'data' => [],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $router->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'RDN-LINKED']));

        $response->assertStatus(200);
        $response->assertSee($this->customer->full_name);
        $response->assertSee('Linked');
        $response->assertSee('RDN-LINKED');
        $response->assertSee('ONU / Fiber &amp; Customer CPE Details', false);
    }

    /**
     * 14. Linked Customer with active session returns HTTP 200 with live telemetry.
     */
    public function test_linked_customer_with_active_session_returns_200(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        $this->customer->update([
            'router_id' => $router->id,
            'pppoe_username' => 'RDN-ACTIVE',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-ACTIVE'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*191',
                        'name' => 'RDN-ACTIVE',
                        'service' => 'pppoe',
                        'profile' => 'default',
                        'disabled' => 'false',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-ACTIVE'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*800000DF',
                        'name' => 'RDN-ACTIVE',
                        'service' => 'pppoe',
                        'caller-id' => 'AA:BB:CC:DD:EE:FF',
                        'address' => '10.10.10.222',
                        'uptime' => '2h30m',
                        'session-id' => '0x817000E0',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/interface/print', ['?name=<pppoe-RDN-ACTIVE>'])
            ->andReturn([
                'success' => true,
                'data' => [],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $router->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'RDN-ACTIVE']));

        $response->assertStatus(200);
        $response->assertSee('Active Session');
        $response->assertSee('10.10.10.222');
        $response->assertSee('AA:BB:CC:DD:EE:FF');
        $response->assertSee('2h30m');
        $response->assertSee($this->customer->full_name);
    }

    /**
     * 15. PPPoE secret without linked customer loads safely as Standalone with HTTP 200.
     */
    public function test_unlinked_pppoe_secret_loads_safely_as_standalone(): void
    {
        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=UNLINKED-USER'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*192',
                        'name' => 'UNLINKED-USER',
                        'service' => 'pppoe',
                        'profile' => 'default',
                        'disabled' => 'false',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=UNLINKED-USER'])
            ->andReturn([
                'success' => true,
                'data' => [],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $router->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'UNLINKED-USER']));

        $response->assertStatus(200);
        $response->assertSee('Standalone');
        $response->assertSee('Link to Existing Customer');
        $response->assertSee('ONU / Fiber &amp; Customer CPE Details', false);
    }

    /**
     * 16. Tenant isolation: Customer from another tenant is never resolved for this router.
     */
    public function test_tenant_isolation_does_not_resolve_cross_tenant_customer(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Other ISP',
            'slug' => 'other-isp',
            'domain' => 'other.test',
            'status' => 'active',
        ]);

        $router = Router::create([
            'name' => 'CCR-Main',
            'ip_address' => '10.10.10.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'status' => 'online',
            'is_active' => true,
        ]);

        // Customer in other tenant with same PPPoE username
        $crossCustomer = Customer::withoutTenant()->create([
            'tenant_id' => $otherTenant->id,
            'customer_code' => 'OTHER-001',
            'full_name' => 'Cross Tenant User',
            'phone' => '01999999999',
            'pppoe_username' => 'SHARED-USERNAME',
            'status' => 'active',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=SHARED-USERNAME'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*193',
                        'name' => 'SHARED-USERNAME',
                        'service' => 'pppoe',
                        'profile' => 'default',
                        'disabled' => 'false',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=SHARED-USERNAME'])
            ->andReturn([
                'success' => true,
                'data' => [],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class)->makePartial();
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $router->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.network.pppoe.show', ['router' => $router->id, 'username' => 'SHARED-USERNAME']));

        $response->assertStatus(200);
        // Must show Standalone, must NOT link cross tenant user
        $response->assertSee('Standalone');
        $response->assertDontSee('Cross Tenant User');
    }
}
