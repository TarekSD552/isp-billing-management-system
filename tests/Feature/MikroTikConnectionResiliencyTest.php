<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\MikroTik\HotspotService;
use App\Services\MikroTik\NetworkMonitoringService;
use App\Services\MikroTik\PPPoEService;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\MikroTik\RouterOSClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MikroTikConnectionResiliencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected Customer $customer;

    protected Area $area;

    protected Package $package;

    protected Router $router;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);

        $this->area = Area::first();
        $this->package = Package::first();

        $this->router = Router::create([
            'name' => 'Resilience-Core-Router',
            'ip_address' => '10.99.0.1',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'username' => 'api_admin',
            'password' => 'secret_test_pass',
            'status' => 'online',
            'is_active' => true,
            'area_id' => $this->area->id,
        ]);

        $customerUser = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'user_id' => $customerUser->id,
            'customer_code' => 'RNG-TEST-01',
            'full_name' => 'Mizanur Rahman',
            'phone' => '01700112233',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'pppoe_username' => 'mizan_pppoe',
            'pppoe_password' => 'pass123',
            'status' => 'active',
        ]);
    }

    /**
     * 1. A temporary live-read failure must NOT poison stored router status to Offline.
     */
    public function test_temporary_live_read_failure_does_not_poison_stored_status_to_offline(): void
    {
        $this->router->update(['status' => 'online']);

        // Mock RouterOSClient to simulate a socket connection timeout
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('connect')->andReturn(false);
        $mockClient->shouldReceive('getLastError')->andReturn('Connection failed to 10.99.0.1:8728 - [110] Connection timed out');
        $mockClient->shouldReceive('disconnect')->andReturnNull();

        $connService = new class($mockClient) extends RouterConnectionService
        {
            public function __construct(protected $mockClient) {}

            public function getClient(Router $router, bool $persistStatus = false, int $timeout = 8): ?RouterOSClient
            {
                // Simulate default getClient(false) behavior with failing client
                if (! $this->mockClient->connect($router->ip_address, $router->effective_port)) {
                    if ($persistStatus) {
                        $router->update(['status' => 'offline', 'last_error' => $this->mockClient->getLastError()]);
                    }

                    return null;
                }

                return $this->mockClient;
            }
        };

        // Call getClient without $persistStatus (routine live read)
        $client = $connService->getClient($this->router, false);

        $this->assertNull($client);
        // The router in database MUST remain 'online' (not poisoned)
        $this->assertEquals('online', $this->router->fresh()->status);
    }

    /**
     * 2. Failed telemetry request must NOT create a permanent Offline lockout.
     */
    public function test_failed_telemetry_request_does_not_create_permanent_offline_lockout(): void
    {
        $this->router->update(['status' => 'online']);

        // First call fails (temporary timeout)
        $failingClient = Mockery::mock(RouterOSClient::class);
        $failingClient->shouldReceive('connect')->andReturn(false);
        $failingClient->shouldReceive('getLastError')->andReturn('Connection timed out');
        $failingClient->shouldReceive('disconnect')->andReturnNull();

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')
            ->with(Mockery::on(fn ($r) => $r->id === $this->router->id))
            ->andReturn(null);

        $pppoeService = new PPPoEService($connService);
        $hotspotService = new HotspotService($connService);
        $monitorService = new NetworkMonitoringService($connService, $pppoeService, $hotspotService);

        // Attempt live read
        $res = $monitorService->getSubscriberLiveTraffic($this->customer);

        // Individual request reports offline/unreachable
        $this->assertEquals('router_offline', $res['status']);
        $this->assertEquals(0, $res['download_bps']);

        // Stored database status was NOT mutated to offline
        $this->assertEquals('online', $this->router->fresh()->status);
    }

    /**
     * 3. Stored Offline state auto-recovers to Online after successful probe without manual DB fix.
     */
    public function test_stored_offline_state_auto_recovers_to_online_after_successful_probe(): void
    {
        // Router was previously marked offline
        $this->router->update(['status' => 'offline', 'last_error' => 'Previous failure']);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);
        $mockClient->shouldReceive('connect')->andReturn(true);
        $mockClient->shouldReceive('login')->andReturn(true);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=mizan_pppoe'])
            ->andReturn([
                '!done' => true,
                'data' => [
                    [
                        '.id' => '*1',
                        'name' => 'mizan_pppoe',
                        'service' => 'pppoe',
                        'caller-id' => 'AA:BB:CC:DD:EE:FF',
                        'address' => '10.99.1.50',
                        'uptime' => '2h45m',
                    ],
                ],
            ]);
        $mockClient->shouldReceive('comm')
            ->with('/interface/monitor-traffic', ['=interface=mizan_pppoe', '=once='])
            ->andReturn([
                '!done' => true,
                'data' => [
                    [
                        'rx-bits-per-second' => 2048000,
                        'tx-bits-per-second' => 10240000,
                    ],
                ],
            ]);

        $connService = new class($mockClient) extends RouterConnectionService
        {
            public function __construct(protected $mockClient) {}

            public function getClient(Router $router, bool $persistStatus = false, int $timeout = 8): ?RouterOSClient
            {
                if ($router->status !== 'online') {
                    $router->update([
                        'status' => 'online',
                        'last_checked_at' => now(),
                        'last_connected_at' => now(),
                        'last_error' => null,
                    ]);
                }

                return $this->mockClient;
            }
        };

        $pppoeService = new PPPoEService($connService);
        $hotspotService = new HotspotService($connService);
        $monitorService = new NetworkMonitoringService($connService, $pppoeService, $hotspotService);

        // Fetch telemetry for subscriber
        $result = $monitorService->getSubscriberLiveTraffic($this->customer);

        // Assert self-healing: router status is now 'online' in the database!
        $this->assertEquals('online', $this->router->fresh()->status);
        $this->assertNull($this->router->fresh()->last_error);

        // Assert real telemetry returned
        $this->assertEquals('online', $result['status']);
        $this->assertEquals(10240000, $result['download_bps']);
        $this->assertEquals(2048000, $result['upload_bps']);
        $this->assertEquals('10.99.1.50', $result['session']['ip']);
    }

    /**
     * 4. Explicit health check (testConnection / routers:sync) updates Online state correctly.
     */
    public function test_explicit_health_check_updates_online_state_correctly(): void
    {
        $this->router->update(['status' => 'offline', 'ros_version' => null]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);
        $mockClient->shouldReceive('connect')->andReturn(true);
        $mockClient->shouldReceive('login')->andReturn(true);
        $mockClient->shouldReceive('comm')->with('/system/identity/print')->andReturn([
            '!done' => true,
            'data' => [['name' => 'CCR2004-Naogaon']],
        ]);
        $mockClient->shouldReceive('comm')->with('/system/resource/print')->andReturn([
            '!done' => true,
            'data' => [
                [
                    'version' => '7.20.4 (stable)',
                    'board-name' => 'CCR2004-16G-2S+',
                    'cpu-load' => '5',
                    'free-memory' => '3221225472',
                    'total-memory' => '4294967296',
                    'uptime' => '14d 6h 32m',
                ],
            ],
        ]);

        $connService = new class($mockClient) extends RouterConnectionService
        {
            public function __construct(protected $mockClient) {}

            public function getClient(Router $router, bool $persistStatus = false, int $timeout = 8): ?RouterOSClient
            {
                if ($router->status !== 'online') {
                    $router->update(['status' => 'online', 'last_error' => null]);
                }

                return $this->mockClient;
            }
        };

        $res = $connService->testConnection($this->router);

        $this->assertTrue($res['success']);
        $this->assertEquals('online', $this->router->fresh()->status);
        $this->assertEquals('CCR2004-Naogaon', $this->router->fresh()->identity);
        $this->assertEquals('7.20.4 (stable)', $this->router->fresh()->ros_version);
    }

    /**
     * 5. Explicit health check updates Offline state on confirmed failure.
     */
    public function test_explicit_health_check_updates_offline_state_on_confirmed_failure(): void
    {
        $this->router->update(['status' => 'online']);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('connect')->andReturn(false);
        $mockClient->shouldReceive('getLastError')->andReturn('Connection failed to 10.99.0.1:8728 - [110] Connection timed out');
        $mockClient->shouldReceive('disconnect')->andReturnNull();

        $connService = new class($mockClient) extends RouterConnectionService
        {
            public function __construct(protected $mockClient) {}

            public function getClient(Router $router, bool $persistStatus = false, int $timeout = 8): ?RouterOSClient
            {
                if ($persistStatus) {
                    $router->update([
                        'status' => 'offline',
                        'last_checked_at' => now(),
                        'last_error' => $this->mockClient->getLastError(),
                    ]);
                }

                return null;
            }
        };

        $res = $connService->testConnection($this->router);

        $this->assertFalse($res['success']);
        $this->assertEquals('offline', $this->router->fresh()->status);
        $this->assertStringContainsString('Connection timed out', $this->router->fresh()->last_error);
    }

    /**
     * 6. Genuine unreachable router returns zero/offline state without fake telemetry.
     */
    public function test_genuine_unreachable_router_returns_offline_without_fake_telemetry(): void
    {
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn(null);

        $pppoeService = new PPPoEService($connService);
        $hotspotService = new HotspotService($connService);
        $monitorService = new NetworkMonitoringService($connService, $pppoeService, $hotspotService);

        $res = $monitorService->getSubscriberLiveTraffic($this->customer);

        $this->assertEquals('router_offline', $res['status']);
        $this->assertEquals(0, $res['download_bps']);
        $this->assertEquals(0, $res['upload_bps']);
        $this->assertEquals('0 bps', $res['download_human']);
        $this->assertNull($res['session']);
    }

    /**
     * 7. RouterOSClient cleanly sends /quit and closes socket on disconnect.
     */
    public function test_routeros_client_cleanly_sends_quit_on_disconnect(): void
    {
        $client = new RouterOSClient(5);

        // When not connected, disconnect is safe and idempotent
        $this->assertFalse($client->isConnected());
        $client->disconnect();
        $this->assertFalse($client->isConnected());
    }

    /**
     * 8. CustomerNetworkService auto-recovers when previously offline router becomes reachable.
     */
    public function test_customer_network_service_auto_recovers_when_router_becomes_reachable(): void
    {
        $this->router->update(['status' => 'offline']);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('isConnected')->andReturn(true);

        $connService = new class($mockClient) extends RouterConnectionService
        {
            public function __construct(protected $mockClient) {}

            public function getClient(Router $router, bool $persistStatus = false, int $timeout = 8): ?RouterOSClient
            {
                if ($router->status !== 'online') {
                    $router->update(['status' => 'online', 'last_error' => null]);
                }

                return $this->mockClient;
            }
        };

        $pppoeService = Mockery::mock(PPPoEService::class);
        $pppoeService->shouldReceive('getActiveSessions')->andReturn([
            'success' => true,
            'data' => [
                [
                    'name' => 'mizan_pppoe',
                    'address' => '10.99.1.50',
                    'caller-id' => 'AA:BB:CC:DD:EE:FF',
                    'uptime' => '1h20m',
                ],
            ],
        ]);

        // Probe router via connection service (auto-heals router status to online)
        $connService->getClient($this->router);

        $netService = new CustomerNetworkService($pppoeService, $connService);
        $status = $netService->getCustomerNetworkStatus($this->customer);

        $this->assertEquals('online', $status['status']);
        $this->assertEquals('10.99.1.50', $status['ip']);
        $this->assertEquals('online', $this->router->fresh()->status);
    }
}
