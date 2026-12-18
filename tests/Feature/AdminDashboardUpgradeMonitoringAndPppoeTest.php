<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardUpgradeMonitoringAndPppoeTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Router $router;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin_dash_test@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->superAdmin->roles()->syncWithoutDetaching([$superRole->id]);
        }

        $this->area = Area::first() ?? Area::create(['name' => 'Core Zone', 'code' => 'CZ1']);
        $this->package = Package::first() ?? Package::create([
            'name' => 'Fiber 20M',
            'speed_mbps' => 20,
            'price' => 1000,
            'billing_cycle' => 'monthly',
        ]);

        $this->router = Router::create([
            'name' => 'Primary Core Router',
            'ip_address' => '10.0.0.1',
            'username' => 'api_admin',
            'password' => 'secret123',
            'api_port' => 8728,
            'is_active' => true,
            'status' => 'online',
            'ros_version' => '7.20.4',
            'board_name' => 'RB951Ui-2HnD',
        ]);
    }

    public function test_admin_dashboard_renders_four_mikrotik_monitoring_cards(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // Header
        $response->assertSee('MikroTik Hardware Health');

        // Four distinct monitoring cards
        $response->assertSee('CPU Usage');
        $response->assertSee('Router Memory');
        $response->assertSee('Router Uptime');
        $response->assertSee('Router Temperature');

        // Telemetry DOM elements for live polling
        $response->assertSee('id="telemetry-cpu-val"', false);
        $response->assertSee('id="telemetry-mem-val"', false);
        $response->assertSee('id="telemetry-uptime-val"', false);
        $response->assertSee('id="telemetry-temp-val"', false);
    }

    public function test_admin_dashboard_embeds_pppoe_subscribers_management_section(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // Section header and ID
        $response->assertSee('id="pppoe-subscribers-section"', false);
        $response->assertSee('PPPoE Subscriber Management');
        $response->assertSee('Live RouterOS PPP');

        // Control buttons
        $response->assertSee('Active Sessions');
        $response->assertSee('Add PPPoE User');
    }

    public function test_router_hardware_telemetry_endpoint_returns_json(): void
    {
        $response = $this->actingAs($this->superAdmin)->getJson(route('admin.network.telemetry', [
            'router_id' => $this->router->id,
        ]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'telemetry' => [
                'is_online',
                'router_id',
                'router_name',
                'identity',
                'version',
                'board_name',
                'cpu_load',
                'cpu_count',
                'cpu_frequency',
                'used_memory',
                'total_memory',
                'memory_usage_percent',
                'uptime',
                'temperature',
                'temperature_status',
                'temperature_label',
                'temperature_supported',
            ],
        ]);
    }

    public function test_customer_profile_preserves_today_usage_chart_and_sync_while_omitting_this_month_card(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-001',
            'full_name' => 'Profile Test Subscriber',
            'phone' => '01799887766',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'pppoe_username' => 'test_sub_01',
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $customer));

        $response->assertStatus(200);

        // Today's Usage is preserved
        $response->assertSee("Today's Usage");

        // Daily Usage Trend Chart is preserved
        $response->assertSee('customerDailyUsageChart');

        // Sync script and function is preserved
        $response->assertSee('syncSubscriberUsage()', false);

        // Removed "This Month" summary card
        $response->assertDontSee("This Month's Usage");
    }
}
