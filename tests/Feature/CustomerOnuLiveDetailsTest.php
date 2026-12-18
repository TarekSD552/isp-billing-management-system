<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Olt;
use App\Models\OltPonPort;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\PPPoEService;
use App\Services\Olt\Contracts\OltDriverInterface;
use App\Services\Olt\OltConnectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class CustomerOnuLiveDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $customerUser;

    protected User $staffUser;

    protected Olt $oltOnline;

    protected Olt $oltOffline;

    protected Olt $oltUnconfigured;

    protected OltPonPort $ponPort;

    protected Onu $onuOnline;

    protected Onu $onuOffline;

    protected Onu $onuNoOlt;

    protected Customer $customerWithOnu;

    protected Customer $customerWithoutOnu;

    protected Customer $customerOfflineOlt;

    protected Customer $customerNoOlt;

    protected Package $package;

    protected Area $area;

    protected Router $router;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // Mock PPPoEService to avoid MikroTik socket delays during customer show
        $mockPPPoE = Mockery::mock(PPPoEService::class)->shouldIgnoreMissing();
        $mockPPPoE->shouldReceive('getSecretDetails')->byDefault()->andReturn(['success' => false, 'error' => 'Simulated test offline']);
        $mockPPPoE->shouldReceive('getActiveSessions')->byDefault()->andReturn([]);
        $this->app->instance(PPPoEService::class, $mockPPPoE);

        $this->area = Area::first();

        // Super Admin user
        $this->superAdmin = User::create([
            'name' => 'Super Admin Test',
            'email' => 'superadmin_onu@rongdhonu.net',
            'phone' => '01700000010',
            'user_type' => 'super_admin',
            'status' => 'active',
            'password' => Hash::make('AdminPass123!'),
        ]);

        // Staff user
        $this->staffUser = User::create([
            'name' => 'Staff Test',
            'email' => 'staff_onu@rongdhonu.net',
            'phone' => '01700000011',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('StaffPass123!'),
        ]);
        $supportRole = Role::where('slug', 'support')->first();
        if ($supportRole) {
            $this->staffUser->roles()->sync([$supportRole->id]);
        }

        // Customer user
        $this->customerUser = User::create([
            'name' => 'Subscriber Test',
            'email' => 'subscriber_onu@rongdhonu.net',
            'phone' => '01700000012',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('CustPass123!'),
        ]);

        $this->package = Package::create([
            'name' => 'FTTH 20 Mbps',
            'slug' => 'ftth-20-mbps',
            'speed_mbps' => 20,
            'price' => 900.00,
            'is_active' => true,
        ]);

        $this->router = Router::create([
            'name' => 'Gateway 1',
            'ip_address' => '10.0.0.1',
            'username' => 'api_user',
            'password' => 'api_pass',
            'api_port' => 8728,
            'area_id' => $this->area->id,
            'is_active' => true,
            'remote_management_url' => 'https://router.rongdhonu.net:8443',
        ]);

        // Online OLT with sensitive credentials to verify they are never leaked
        $this->oltOnline = Olt::create([
            'name' => 'Mirpur Huawei SmartAX',
            'vendor' => 'Huawei',
            'model' => 'SmartAX MA5608T',
            'ip_address' => '172.16.1.10',
            'management_port' => 23,
            'protocol' => 'snmp',
            'snmp_community' => 'UltraConfidentialCommunity999!',
            'snmp_port' => 161,
            'username' => 'olt_secret_admin',
            'password' => 'SuperOltSecretPassword888!',
            'area_id' => $this->area->id,
            'status' => 'online',
            'is_active' => true,
            'total_pons' => 8,
        ]);

        // Offline OLT
        $this->oltOffline = Olt::create([
            'name' => 'Dhanmondi ZTE C320',
            'vendor' => 'ZTE',
            'model' => 'ZXA10 C320',
            'ip_address' => '192.0.2.1', // Non-routable TEST-NET-1 IP
            'management_port' => 23,
            'protocol' => 'snmp',
            'snmp_community' => 'zte_secret_snmp',
            'username' => 'zte_admin',
            'password' => 'zte_pass',
            'area_id' => $this->area->id,
            'status' => 'offline',
            'is_active' => true,
            'total_pons' => 16,
        ]);

        $this->ponPort = OltPonPort::create([
            'olt_id' => $this->oltOnline->id,
            'port_name' => 'GPON 0/1/1',
            'port_index' => 1,
            'status' => 'up',
            'max_onus' => 128,
        ]);

        // ONU 1: Online ONU
        $this->onuOnline = Onu::create([
            'name' => 'Kamal Home Fiber ONU',
            'serial_number' => 'HWTC11223344',
            'mac_address' => '00:1A:2B:3C:4D:5E',
            'onu_index' => 3,
            'olt_id' => $this->oltOnline->id,
            'olt_pon_port_id' => $this->ponPort->id,
            'pon_port_name' => 'GPON 0/1/1',
            'brand' => 'Huawei',
            'model' => 'EchoLife HG8310M',
            'status' => 'online',
            'rx_power' => -19.40,
            'tx_power' => 2.30,
            'temperature' => 42.50,
            'voltage' => 3.28,
            'distance_meters' => 650,
            'uptime' => '5d 12h 30m',
            'last_seen_at' => now(),
            'notes' => 'Customer premises drop cable length approx 70m.',
        ]);

        // ONU 2: Offline ONU
        $this->onuOffline = Onu::create([
            'name' => 'Offline Drop ONU',
            'serial_number' => 'ZTEG99887766',
            'mac_address' => '00:2B:3C:4D:5E:6F',
            'onu_index' => 5,
            'olt_id' => $this->oltOffline->id,
            'pon_port_name' => 'gpon-olt_1/1/2',
            'brand' => 'ZTE',
            'model' => 'F601',
            'status' => 'offline',
            'rx_power' => null,
            'distance_meters' => null,
            'uptime' => null,
            'last_seen_at' => now()->subDays(2),
        ]);

        // ONU 3: ONU without OLT
        $this->onuNoOlt = Onu::create([
            'name' => 'Unconfigured Standalone ONU',
            'serial_number' => 'VSOL55443322',
            'mac_address' => '00:3C:4D:5E:6F:70',
            'olt_id' => null,
            'status' => 'pending',
            'brand' => 'VSOL',
            'model' => 'V2801SG',
        ]);

        // Customer with bound Online ONU
        $this->customerWithOnu = Customer::create([
            'customer_code' => 'RD-8001',
            'full_name' => 'Kamal Hossain',
            'phone' => '01700000021',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'olt_id' => $this->oltOnline->id,
            'onu_id' => $this->onuOnline->id,
            'pon_port' => 'GPON 0/1/1',
            'pppoe_username' => 'kamal.ftth',
            'pppoe_password' => 'secret_pppoe',
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 900.00,
            'billing_day' => 1,
            'connection_date' => now()->subMonths(6),
            'expiry_date' => now()->addDays(20),
        ]);
        $this->onuOnline->update(['customer_id' => $this->customerWithOnu->id]);

        // Customer without ONU
        $this->customerWithoutOnu = Customer::create([
            'customer_code' => 'RD-8002',
            'full_name' => 'Faruk Ahmed',
            'phone' => '01700000022',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'olt_id' => null,
            'onu_id' => null,
            'pon_port' => null,
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 900.00,
            'billing_day' => 1,
            'connection_date' => now()->subMonth(),
            'expiry_date' => now()->addDays(15),
        ]);

        // Customer with Offline OLT
        $this->customerOfflineOlt = Customer::create([
            'customer_code' => 'RD-8003',
            'full_name' => 'Moniruzzaman',
            'phone' => '01700000023',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'olt_id' => $this->oltOffline->id,
            'onu_id' => $this->onuOffline->id,
            'pon_port' => 'gpon-olt_1/1/2',
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 900.00,
            'billing_day' => 1,
            'connection_date' => now()->subMonths(2),
            'expiry_date' => now()->addDays(10),
        ]);
        $this->onuOffline->update(['customer_id' => $this->customerOfflineOlt->id]);

        // Customer with unconfigured OLT
        $this->customerNoOlt = Customer::create([
            'customer_code' => 'RD-8004',
            'full_name' => 'Zubair Khan',
            'phone' => '01700000024',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'olt_id' => null,
            'onu_id' => $this->onuNoOlt->id,
            'pon_port' => null,
            'billing_type' => 'prepaid',
            'billing_status' => 'paid',
            'service_status' => 'active',
            'monthly_bill' => 900.00,
            'billing_day' => 1,
            'connection_date' => now()->subMonth(),
            'expiry_date' => now()->addDays(5),
        ]);
        $this->onuNoOlt->update(['customer_id' => $this->customerNoOlt->id]);
    }

    /**
     * 1. Subscriber with assigned ONU displays ONU details tab, hardware, serial number, and metrics.
     */
    public function test_subscriber_with_assigned_onu_displays_onu_details(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithOnu));

        $response->assertOk();
        $response->assertSee('ONU Details');
        $response->assertSee('HWTC11223344');
        $response->assertSee('00:1A:2B:3C:4D:5E');
        $response->assertSee('Mirpur Huawei SmartAX');
        $response->assertSee('GPON 0/1/1');
        $response->assertSee('650 m');
        $response->assertSee('-19.40 dBm');
        $response->assertSee('Connection Diagnosis');
        $response->assertSee('id="customer-quick-action-onu-btn"', false);
    }

    /**
     * 2. Subscriber without ONU truthfully shows no ONU hardware assigned.
     */
    public function test_subscriber_without_onu_truthfully_shows_no_onu_assigned(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithoutOnu));

        $response->assertOk();
        $response->assertSee('No ONU Hardware Assigned');
        $response->assertSee('This subscriber line does not currently have an Optical Line Terminal (OLT) port or client ONU modem bound to their profile.');
        // Should not invent fake optical power or fake serial numbers
        $response->assertDontSee('HWTC11223344');
        $response->assertDontSee('-19.40 dBm');
        $response->assertDontSee('RX Optical Power');
    }

    /**
     * 3. OLT offline shows truthful OLT Unreachable diagnosis and does not crash the page.
     */
    public function test_olt_offline_shows_truthful_diagnosis_and_renders_safely(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerOfflineOlt));

        $response->assertOk();
        $response->assertSee('ZTEG99887766');
        $response->assertSee('OLT Unreachable');
        $response->assertSee('No Signal Data');
    }

    /**
     * 4. OLT not configured shows truthful unconfigured diagnosis.
     */
    public function test_olt_not_configured_shows_truthful_unconfigured_diagnosis(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerNoOlt));

        $response->assertOk();
        $response->assertSee('VSOL55443322');
        $response->assertSee('OLT Not Configured');
    }

    /**
     * 5. Real driver normalized telemetry handles unsupported vendor models truthfully.
     */
    public function test_unsupported_telemetry_shows_truthful_unsupported_state(): void
    {
        // Mock driver returning unsupported telemetry
        $mockDriver = Mockery::mock(OltDriverInterface::class);
        $mockDriver->shouldReceive('setOlt')->andReturnSelf();
        $mockDriver->shouldReceive('getOnuTelemetry')->with('HWTC11223344')->andReturn([
            'status' => 'unknown',
            'fiber_status' => 'unknown',
            'rx_power' => null,
            'tx_power' => null,
            'voltage' => null,
            'temperature' => null,
            'distance' => null,
            'uptime' => null,
            'last_seen' => null,
            'failure_reason' => 'Telemetry not configured or unsupported for this OLT model (Huawei).',
            'supported' => false,
        ]);

        $mockConn = Mockery::mock(OltConnectionService::class);
        $mockConn->shouldReceive('getDriver')->andReturn($mockDriver);
        $this->app->instance(OltConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithOnu));

        $response->assertOk();
        $response->assertSee('Unsupported Telemetry');
        $response->assertSee('Telemetry not configured or unsupported for this OLT model (Huawei).');
    }

    /**
     * 6. Real driver returning Online state updates optical power and diagnosis.
     */
    public function test_onu_online_state_displays_optical_power_and_diagnosis(): void
    {
        $mockDriver = Mockery::mock(OltDriverInterface::class);
        $mockDriver->shouldReceive('setOlt')->andReturnSelf();
        $mockDriver->shouldReceive('getOnuTelemetry')->with('HWTC11223344')->andReturn([
            'status' => 'online',
            'fiber_status' => 'connected',
            'rx_power' => -18.75,
            'tx_power' => 2.45,
            'voltage' => 3.30,
            'temperature' => 41.20,
            'distance' => 720,
            'uptime' => '10d 4h 12m',
            'last_seen' => now()->toDateTimeString(),
            'failure_reason' => null,
            'supported' => true,
        ]);

        $mockConn = Mockery::mock(OltConnectionService::class);
        $mockConn->shouldReceive('getDriver')->andReturn($mockDriver);
        $this->app->instance(OltConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithOnu));

        $response->assertOk();
        $response->assertSee('-18.75 dBm');
        $response->assertSee('2.45 dBm');
        $response->assertSee('3.3 V');
        $response->assertSee('41.2 °C');
        $response->assertSee('720 m');
        $response->assertSee('Online');
        $response->assertSee('Optical link established and ONU is operational.');
    }

    /**
     * 7. Real driver returning LOS state displays optical signal lost diagnosis.
     */
    public function test_los_state_displays_optical_signal_lost_diagnosis(): void
    {
        $mockDriver = Mockery::mock(OltDriverInterface::class);
        $mockDriver->shouldReceive('setOlt')->andReturnSelf();
        $mockDriver->shouldReceive('getOnuTelemetry')->with('HWTC11223344')->andReturn([
            'status' => 'los',
            'fiber_status' => 'los',
            'rx_power' => null,
            'tx_power' => null,
            'voltage' => 3.25,
            'temperature' => 45.00,
            'distance' => null,
            'uptime' => null,
            'last_seen' => now()->subMinutes(15)->toDateTimeString(),
            'failure_reason' => 'Loss of optical signal detected on client fiber port.',
            'supported' => true,
        ]);

        $mockConn = Mockery::mock(OltConnectionService::class);
        $mockConn->shouldReceive('getDriver')->andReturn($mockDriver);
        $this->app->instance(OltConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithOnu));

        $response->assertOk();
        $response->assertSee('LOS / Optical Signal Lost');
        $response->assertSee('Loss of optical signal detected on client fiber port.');
    }

    /**
     * 8. Customer user cannot access admin subscriber ONU details or refresh endpoint.
     */
    public function test_customer_user_cannot_access_admin_onu_telemetry(): void
    {
        // Customer portal cannot access admin show
        $response = $this->actingAs($this->customerUser)
            ->get(route('admin.customers.show', $this->customerWithOnu));
        $response->assertForbidden();

        // Customer portal cannot trigger refresh
        $responseRefresh = $this->actingAs($this->customerUser)
            ->post(route('admin.customers.refresh-onu', $this->customerWithOnu));
        $responseRefresh->assertForbidden();
    }

    /**
     * 9. OLT management credentials are never exposed in HTML, JS, or attributes.
     */
    public function test_olt_credentials_are_never_exposed(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithOnu));

        $response->assertOk();
        $response->assertDontSee('UltraConfidentialCommunity999!');
        $response->assertDontSee('SuperOltSecretPassword888!');
        $response->assertDontSee('olt_secret_admin');
        $response->assertDontSee('zte_secret_snmp');
    }

    /**
     * 10. Refresh ONU endpoint returns JSON for AJAX requests and updates data.
     */
    public function test_refresh_onu_endpoint_returns_json_for_ajax(): void
    {
        $mockDriver = Mockery::mock(OltDriverInterface::class);
        $mockDriver->shouldReceive('setOlt')->andReturnSelf();
        $mockDriver->shouldReceive('getOnuTelemetry')->with('HWTC11223344')->andReturn([
            'status' => 'online',
            'fiber_status' => 'connected',
            'rx_power' => -20.15,
            'tx_power' => 2.10,
            'voltage' => 3.29,
            'temperature' => 43.10,
            'distance' => 640,
            'uptime' => '5d 14h 10m',
            'last_seen' => now()->toDateTimeString(),
            'failure_reason' => null,
            'supported' => true,
        ]);

        $mockConn = Mockery::mock(OltConnectionService::class);
        $mockConn->shouldReceive('getDriver')->andReturn($mockDriver);
        $this->app->instance(OltConnectionService::class, $mockConn);

        $response = $this->actingAs($this->superAdmin)
            ->postJson(route('admin.customers.refresh-onu', $this->customerWithOnu));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Optical telemetry updated successfully.',
            'telemetry' => [
                'status' => 'online',
                'rx_power' => -20.15,
                'tx_power' => 2.10,
            ],
        ]);

        $this->onuOnline->refresh();
        $this->assertEquals(-20.15, (float) $this->onuOnline->rx_power);
    }

    /**
     * 11. Refresh ONU endpoint on customer without ONU returns truthful 404 message.
     */
    public function test_refresh_onu_endpoint_on_customer_without_onu_returns_truthful_error(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->postJson(route('admin.customers.refresh-onu', $this->customerWithoutOnu));

        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
            'message' => 'No ONU is assigned to this customer.',
        ]);
    }

    /**
     * 12. English and Bangla translations render without raw keys.
     */
    public function test_english_and_bangla_labels_render_without_raw_keys(): void
    {
        App::setLocale('en');
        $this->assertEquals('ONU Details', __('customers.onu_details'));
        $this->assertEquals('Refresh ONU Data', __('customers.refresh_onu_data'));
        $this->assertEquals('Connection Diagnosis', __('customers.connection_diagnosis'));
        $this->assertEquals('RX Optical Power', __('customers.rx_optical_power'));
        $this->assertEquals('No ONU Hardware Assigned', __('customers.no_onu_assigned'));
        $this->assertStringNotContainsString('customers.', __('customers.onu_details'));

        App::setLocale('bn');
        $this->assertEquals('ONU বিবরণ', __('customers.onu_details'));
        $this->assertEquals('ONU ডেটা রিফ্রেশ করুন', __('customers.refresh_onu_data'));
        $this->assertEquals('সংযোগ ডায়াগনোসিস', __('customers.connection_diagnosis'));
        $this->assertEquals('RX অপটিক্যাল পাওয়ার', __('customers.rx_optical_power'));
        $this->assertEquals('কোনো ONU হার্ডওয়্যার বরাদ্দ নেই', __('customers.no_onu_assigned'));
        $this->assertStringNotContainsString('customers.', __('customers.onu_details'));

        App::setLocale('en');
    }

    /**
     * 13. Existing subscriber profile workflows remain intact.
     */
    public function test_existing_subscriber_profile_workflows_remain_intact(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customerWithOnu));

        $response->assertOk();
        $response->assertSee('Recharge / Renew');
        $response->assertSee('Collect Payment');
        $response->assertSee('Edit Subscriber Profile');
        $response->assertSee('Open Live Monitor');
        $response->assertSee('Remote Router Access');
        $response->assertSee('kamal.ftth');
        $response->assertSee('RD-8001');
    }
}
