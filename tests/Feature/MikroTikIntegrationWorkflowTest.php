<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\User;
use App\Services\BillingService;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\MikroTik\HotspotService;
use App\Services\MikroTik\NetworkMonitoringService;
use App\Services\MikroTik\PPPoEService;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\MikroTik\RouterOSClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class MikroTikIntegrationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $operatorUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();

        // Operator user without network permissions
        $this->operatorUser = User::create([
            'name' => 'General Operator',
            'email' => 'operator@rongdhonu.net',
            'phone' => '01711223344',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->package = Package::where('is_active', true)->first();
        $this->area = Area::first();

        $this->customerUser = User::create([
            'name' => 'Fahim Rahman',
            'email' => 'fahim@customer.rongdhonu.net',
            'phone' => '01799887766',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-9101',
            'full_name' => 'Fahim Rahman',
            'phone' => '01799887766',
            'email' => 'fahim@customer.rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'fahim9101',
            'pppoe_password' => 'pass9101',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);
    }

    // =========================================================================
    // 1. ROUTER MANAGEMENT & CRUD
    // =========================================================================

    public function test_super_admin_can_view_create_router_page_with_active_areas(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.routers.create'));

        $response->assertOk();
        $response->assertViewIs('admin.network.routers.create');
        $response->assertViewHas('areas');
        $areas = $response->viewData('areas');
        $this->assertGreaterThan(0, $areas->count());
        $this->assertTrue($areas->contains('id', $this->area->id));
        foreach ($areas as $area) {
            $this->assertTrue((bool) $area->is_active);
        }
    }

    public function test_super_admin_can_view_edit_router_page_with_active_areas(): void
    {
        $router = Router::create([
            'name' => 'Edge-Router-01',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'area_id' => $this->area->id,
            'is_active' => true,
            'status' => 'offline',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.routers.edit', $router));

        $response->assertOk();
        $response->assertViewIs('admin.network.routers.edit');
        $response->assertViewHas('areas');
        $response->assertViewHas('router');
        $areas = $response->viewData('areas');
        $this->assertGreaterThan(0, $areas->count());
        $this->assertTrue($areas->contains('id', $this->area->id));
    }

    public function test_super_admin_can_add_router_with_full_validation(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.routers.store'), [
                'name' => 'Uttara-Sector-3-CCR',
                'ip_address' => '10.10.10.1',
                'api_port' => 8728,
                'api_ssl_port' => 8729,
                'use_ssl' => 0,
                'username' => 'admin_api',
                'password' => 'VaultSecure#2026',
                'area_id' => $this->area->id,
                'description' => 'Core edge concentrator',
                'is_active' => 1,
            ]);

        $router = Router::where('name', 'Uttara-Sector-3-CCR')->first();
        $this->assertNotNull($router);
        $response->assertRedirect(route('admin.routers.show', $router));

        // Verify database persistence
        $this->assertEquals('10.10.10.1', $router->ip_address);
        $this->assertEquals(8728, $router->api_port);
        $this->assertEquals(8729, $router->api_ssl_port);
        $this->assertEquals(8728, $router->effective_port);
        $this->assertEquals('admin_api', $router->username);
        $this->assertEquals($this->area->id, $router->area_id);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'create_router',
            'auditable_type' => 'Router',
            'auditable_id' => $router->id,
        ]);
    }

    public function test_super_admin_can_edit_router_without_overwriting_password_if_blank(): void
    {
        $router = Router::create([
            'name' => 'Initial-Router',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'ExistingSecret#1',
            'status' => 'offline',
        ]);

        $originalEncryptedPassword = DB::table('routers')->where('id', $router->id)->value('password');

        $response = $this->actingAs($this->superAdmin)
            ->put(route('admin.routers.update', $router), [
                'name' => 'Renamed-Router',
                'ip_address' => '192.168.88.2',
                'api_port' => 8728,
                'username' => 'admin',
                'password' => '', // blank = preserve existing
                'is_active' => 1,
            ]);

        $response->assertRedirect(route('admin.routers.show', $router));
        $router->refresh();

        $this->assertEquals('Renamed-Router', $router->name);
        $this->assertEquals('192.168.88.2', $router->ip_address);
        // Password must remain intact
        $this->assertEquals('ExistingSecret#1', $router->password);
        $this->assertEquals($originalEncryptedPassword, DB::table('routers')->where('id', $router->id)->value('password'));
    }

    public function test_cannot_delete_router_when_subscribers_are_mapped_to_it(): void
    {
        $router = Router::create([
            'name' => 'Mapped-Router',
            'ip_address' => '10.20.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        // Map subscriber to router
        $this->customer->update(['router_id' => $router->id]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.routers.destroy', $router));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('routers', ['id' => $router->id]);
    }

    public function test_can_safely_delete_router_without_mapped_subscribers(): void
    {
        $router = Router::create([
            'name' => 'Empty-Router',
            'ip_address' => '10.30.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.routers.destroy', $router));

        $response->assertRedirect(route('admin.routers.index'));
        $this->assertDatabaseMissing('routers', ['id' => $router->id]);

        // Audit log verified
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'delete_router',
        ]);
    }

    // =========================================================================
    // 2. SECURITY, ENCRYPTION & RBAC
    // =========================================================================

    public function test_router_passwords_are_encrypted_at_rest_and_hidden_from_serialization(): void
    {
        $plainPass = 'TopSecret!@#4981';
        $router = Router::create([
            'name' => 'Security-Test-CCR',
            'ip_address' => '172.16.0.1',
            'api_port' => 8728,
            'username' => 'secadmin',
            'password' => $plainPass,
        ]);

        // 1. Raw database value is encrypted
        $rawDb = DB::table('routers')->where('id', $router->id)->value('password');
        $this->assertNotEquals($plainPass, $rawDb);
        $this->assertEquals($plainPass, Crypt::decryptString($rawDb));

        // 2. Hidden from array/JSON serialization
        $array = $router->toArray();
        $this->assertArrayNotHasKey('password', $array);
        $this->assertStringNotContainsString($plainPass, json_encode($array));

        // 3. Not exposed in show or edit HTML view
        $showRes = $this->actingAs($this->superAdmin)->get(route('admin.routers.show', $router));
        $showRes->assertDontSee($plainPass);

        $editRes = $this->actingAs($this->superAdmin)->get(route('admin.routers.edit', $router));
        $editRes->assertDontSee($plainPass);
    }

    public function test_unauthorized_staff_cannot_manage_routers(): void
    {
        $responseCreate = $this->actingAs($this->operatorUser)
            ->get(route('admin.routers.create'));
        $responseCreate->assertForbidden();

        $responseStore = $this->actingAs($this->operatorUser)
            ->post(route('admin.routers.store'), [
                'name' => 'Unauthorized-Router',
                'ip_address' => '1.1.1.1',
                'api_port' => 8728,
                'username' => 'admin',
                'password' => 'secret',
            ]);
        $responseStore->assertForbidden();
    }

    // =========================================================================
    // 3. CONNECTION STATES & ZERO FAKE DATA
    // =========================================================================

    public function test_unconfigured_and_unreachable_routers_display_genuine_states_without_fake_data(): void
    {
        $networkService = app(CustomerNetworkService::class);

        // 1. No router mapped anywhere -> Not Configured
        $this->customer->update(['router_id' => null, 'area_id' => null]);
        $statusNoRouter = $networkService->getCustomerNetworkStatus($this->customer);
        $this->assertEquals('not_configured', $statusNoRouter['status']);
        $this->assertEquals('Not Configured', $statusNoRouter['label']);
        $this->assertNull($statusNoRouter['ip']);
        $this->assertNull($statusNoRouter['uptime']);

        // 2. Router mapped but offline -> Not Connected
        $offlineRouter = Router::create([
            'name' => 'Offline-Router-99',
            'ip_address' => '192.0.2.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);
        $this->customer->update(['router_id' => $offlineRouter->id]);

        $statusOffline = $networkService->getCustomerNetworkStatus($this->customer);
        $this->assertEquals('not_connected', $statusOffline['status']);
        $this->assertEquals('Not Connected', $statusOffline['label']);
        $this->assertNull($statusOffline['ip']);
        $this->assertNull($statusOffline['uptime']);
    }

    public function test_get_hardware_telemetry_returns_null_when_router_is_offline(): void
    {
        $offlineRouter = Router::create([
            'name' => 'Offline-Gateway',
            'ip_address' => '192.0.2.55',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);

        $connService = app(RouterConnectionService::class);
        $telemetry = $connService->getHardwareTelemetry($offlineRouter);

        // Zero fake data: must return null when router is unreachable
        $this->assertNull($telemetry);
    }

    // =========================================================================
    // 4. PPPOE WORKFLOW & AUDIT LOGGING
    // =========================================================================

    public function test_pppoe_service_workflows_and_audit_logging(): void
    {
        $router = Router::create([
            'name' => 'PPPoE-Test-Router',
            'ip_address' => '10.40.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);

        // Mock RouterOSClient for unit testing PPPoE commands safely without live hardware
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/add', Mockery::any())
            ->andReturn(['!done' => []]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=test_sub_01'])
            ->andReturn(['data' => [['.id' => '*1', 'name' => 'test_sub_01']]]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/set', Mockery::any())
            ->andReturn(['!done' => []]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=test_sub_01'])
            ->andReturn(['data' => [['.id' => '*A1', 'name' => 'test_sub_01']]]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/remove', ['=.id=*A1'])
            ->andReturn(['!done' => []]);

        $mockConn = Mockery::mock(RouterConnectionService::class);
        $mockConn->shouldReceive('getClient')->with($router)->andReturn($mockClient);

        $pppoeService = new PPPoEService($mockConn);

        // 1. Create Secret
        $createRes = $pppoeService->createSecret($router, [
            'username' => 'test_sub_01',
            'password' => 'Pass@1234',
            'profile' => '10Mbps',
        ]);
        $this->assertTrue($createRes['success']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'create_pppoe_secret',
            'auditable_type' => 'Router',
            'auditable_id' => $router->id,
        ]);

        // 2. Update Secret (Profile change)
        $updateRes = $pppoeService->updateSecret($router, 'test_sub_01', [
            'profile' => '20Mbps',
        ]);
        $this->assertTrue($updateRes['success']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'update_pppoe_secret',
            'auditable_type' => 'Router',
            'auditable_id' => $router->id,
        ]);

        // 3. Toggle Secret (Enable/Disable)
        $toggleRes = $pppoeService->toggleSecret($router, 'test_sub_01', false);
        $this->assertTrue($toggleRes['success']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'disable_pppoe_secret',
            'auditable_type' => 'Router',
            'auditable_id' => $router->id,
        ]);

        // 4. Disconnect active session
        $discRes = $pppoeService->disconnectSession($router, 'test_sub_01');
        $this->assertTrue($discRes['success']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'disconnect_pppoe_session',
            'auditable_type' => 'Router',
            'auditable_id' => $router->id,
        ]);
    }

    // =========================================================================
    // 5. HOTSPOT WORKFLOW & AUDIT LOGGING
    // =========================================================================

    public function test_hotspot_service_workflows_and_audit_logging(): void
    {
        $router = Router::create([
            'name' => 'Hotspot-Test-Router',
            'ip_address' => '10.50.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ip/hotspot/user/add', Mockery::any())
            ->andReturn(['!done' => []]);

        $mockClient->shouldReceive('comm')
            ->with('/ip/hotspot/user/print', ['?name=guest_01'])
            ->andReturn(['data' => [['.id' => '*H1', 'name' => 'guest_01']]]);

        $mockClient->shouldReceive('comm')
            ->with('/ip/hotspot/user/set', Mockery::any())
            ->andReturn(['!done' => []]);

        $mockClient->shouldReceive('comm')
            ->with('/ip/hotspot/active/print', ['?user=guest_01'])
            ->andReturn(['data' => [['.id' => '*HA1', 'user' => 'guest_01']]]);

        $mockClient->shouldReceive('comm')
            ->with('/ip/hotspot/active/remove', ['=.id=*HA1'])
            ->andReturn(['!done' => []]);

        $mockConn = Mockery::mock(RouterConnectionService::class);
        $mockConn->shouldReceive('getClient')->with($router)->andReturn($mockClient);

        $hotspotService = new HotspotService($mockConn);

        // 1. Create Hotspot User
        $createRes = $hotspotService->createUser($router, [
            'username' => 'guest_01',
            'password' => 'GuestPass#1',
            'profile' => 'default',
        ]);
        $this->assertTrue($createRes['success']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'create_hotspot_user',
            'auditable_type' => 'Router',
            'auditable_id' => $router->id,
        ]);

        // 2. Update Hotspot User
        $updateRes = $hotspotService->updateUser($router, 'guest_01', [
            'comment' => 'VIP Lounge Guest',
        ]);
        $this->assertTrue($updateRes['success']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'update_hotspot_user',
        ]);

        // 3. Toggle Hotspot User
        $toggleRes = $hotspotService->toggleUser($router, 'guest_01', false);
        $this->assertTrue($toggleRes['success']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'disable_hotspot_user',
        ]);

        // 4. Disconnect Hotspot Session
        $discRes = $hotspotService->disconnectUser($router, 'guest_01');
        $this->assertTrue($discRes['success']);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'disconnect_hotspot_session',
        ]);
    }

    // =========================================================================
    // 6. LIVE MONITORING ARCHITECTURE
    // =========================================================================

    public function test_live_monitoring_accurately_counts_only_online_routers_and_sessions(): void
    {
        // One online router and one offline router
        $onlineRouter = Router::create([
            'name' => 'Live-Concentrator',
            'ip_address' => '10.60.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $offlineRouter = Router::create([
            'name' => 'Offline-Branch',
            'ip_address' => '10.60.0.2',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);

        $mockConn = Mockery::mock(RouterConnectionService::class);
        $mockPPPoE = Mockery::mock(PPPoEService::class);
        $mockPPPoE->shouldReceive('getActiveSessions')->with(Mockery::type(Router::class))->andReturn([
            'success' => true,
            'data' => [
                ['name' => 'user1', 'address' => '10.0.0.10', 'uptime' => '1h20m'],
                ['name' => 'user2', 'address' => '10.0.0.11', 'uptime' => '45m'],
            ],
        ]);

        $mockHotspot = Mockery::mock(HotspotService::class);
        $mockHotspot->shouldReceive('getActiveUsers')->with(Mockery::type(Router::class))->andReturn([
            'success' => true,
            'data' => [
                ['user' => 'guest1', 'address' => '192.168.1.5', 'uptime' => '10m'],
            ],
        ]);

        $monitoringService = new NetworkMonitoringService($mockConn, $mockPPPoE, $mockHotspot);
        $summary = $monitoringService->getNetworkDashboardSummary();

        $this->assertEquals(2, $summary['total_routers']);
        $this->assertEquals(1, $summary['online_routers']);
        $this->assertEquals(1, $summary['offline_routers']);
        $this->assertEquals(2, $summary['active_pppoe']);
        $this->assertEquals(1, $summary['active_hotspot']);
        $this->assertEquals(3, $summary['total_online']);
    }

    // =========================================================================
    // 7. BILLING SUSPENSION & RESTORATION SAFETY
    // =========================================================================

    public function test_suspension_fails_safely_when_router_is_offline_and_preserves_customer_state(): void
    {
        $offlineRouter = Router::create([
            'name' => 'Suspension-Offline-Router',
            'ip_address' => '10.70.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);

        $this->customer->update(['router_id' => $offlineRouter->id, 'status' => 'active']);

        $networkService = app(CustomerNetworkService::class);
        $result = $networkService->suspendSubscriber($this->customer, $this->superAdmin->id);

        $this->assertFalse($result['success']);
        // Customer status MUST NOT be set to suspended if router operation failed
        $this->assertEquals('active', $this->customer->fresh()->status);

        // Audit log of failure is recorded
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'suspend_network_access_failed',
            'auditable_type' => 'Customer',
            'auditable_id' => $this->customer->id,
        ]);
    }

    public function test_duplicate_suspension_is_safely_skipped_when_already_suspended(): void
    {
        $this->customer->update(['status' => 'suspended']);

        $networkService = app(CustomerNetworkService::class);
        $result = $networkService->suspendSubscriber($this->customer, $this->superAdmin->id);

        $this->assertTrue($result['success']);
        $this->assertTrue($result['already_suspended']);
        $this->assertEquals('suspended', $this->customer->fresh()->status);
    }

    public function test_financial_payment_approval_succeeds_even_when_mikrotik_is_not_configured(): void
    {
        // No router mapped to customer
        $this->customer->update(['router_id' => null, 'status' => 'suspended']);
        $this->customerUser->update(['status' => 'suspended']);

        $bill = Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-04'),
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-04',
            'billing_period_start' => '2026-04-01',
            'billing_period_end' => '2026-04-30',
            'billing_date' => '2026-04-01',
            'due_date' => '2026-04-10',
            'package_amount' => 1000.00,
            'payable_amount' => 1000.00,
            'paid_amount' => 0.00,
            'due_amount' => 1000.00,
            'previous_due' => 0.00,
            'status' => 'unpaid',
        ]);
        $this->customer->syncBalance();

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX-RESTORE-UNCONFIG',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $billingService = app(BillingService::class);
        $success = $billingService->approvePayment($payment, $this->superAdmin);

        $this->assertTrue($success);
        $this->assertEquals('paid', $bill->fresh()->status);
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());
        $this->assertEquals('active', $this->customer->fresh()->status);

        // Network status remains "not_configured" without faking router success
        $networkService = app(CustomerNetworkService::class);
        $netStatus = $networkService->getCustomerNetworkStatus($this->customer->fresh());
        $this->assertEquals('not_configured', $netStatus['status']);
    }
}
