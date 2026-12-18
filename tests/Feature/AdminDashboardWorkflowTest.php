<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\Dashboard\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $accountant;

    protected User $technician;

    protected User $customerUser;

    protected DashboardService $dashboardService;

    protected Package $defaultPackage;

    protected Area $defaultArea;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->dashboardService = app(DashboardService::class);

        // 1. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin_dash@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->superAdmin->roles()->syncWithoutDetaching([$superRole->id]);
        }

        // 2. Accountant
        $this->accountant = User::factory()->create([
            'name' => 'Accountant Staff',
            'email' => 'accountant_dash@rongdhonu.net',
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $accRole = Role::firstOrCreate(['slug' => 'accountant'], ['name' => 'Accountant']);
        $accPerms = Permission::whereIn('slug', ['billing.view', 'finance.view', 'customers.view'])->pluck('id');
        $accRole->permissions()->sync($accPerms);
        $this->accountant->roles()->sync([$accRole->id]);

        // 3. Technician
        $this->technician = User::factory()->create([
            'name' => 'Field Technician',
            'email' => 'tech_dash@rongdhonu.net',
            'user_type' => 'technician',
            'status' => 'active',
        ]);
        $techRole = Role::firstOrCreate(['slug' => 'technician'], ['name' => 'Technician']);
        $techPerms = Permission::whereIn('slug', ['tickets.manage', 'installations.manage', 'customers.view'])->pluck('id');
        $techRole->permissions()->sync($techPerms);
        $this->technician->roles()->sync([$techRole->id]);

        // 4. Customer User
        $this->customerUser = User::factory()->create([
            'name' => 'Portal Customer',
            'email' => 'customer_dash@rongdhonu.net',
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->defaultPackage = Package::first() ?? Package::create([
            'name' => 'Starter 20M',
            'speed_mbps' => 20,
            'price' => 800.00,
            'is_active' => true,
        ]);

        $this->defaultArea = Area::first() ?? Area::create([
            'name' => 'Mirpur Zone 1',
            'code' => 'MIR-01',
            'city' => 'Dhaka',
        ]);
    }

    protected function createCustomer(array $attributes = []): Customer
    {
        static $counter = 1000;
        $counter++;

        return Customer::create(array_merge([
            'customer_code' => 'RNG-TEST-'.$counter,
            'full_name' => 'Test Customer '.$counter,
            'email' => 'customer'.$counter.'@example.com',
            'phone' => '0171'.str_pad((string) $counter, 7, '0', STR_PAD_LEFT),
            'pppoe_username' => 'user_'.$counter,
            'pppoe_password' => 'secret123',
            'package_id' => $this->defaultPackage->id,
            'area_id' => $this->defaultArea->id,
            'monthly_bill' => 800.00,
            'status' => 'active',
            'connection_date' => now()->toDateString(),
        ], $attributes));
    }

    /**
     * 1. Authorization: Only administrative staff can view admin dashboard.
     */
    public function test_dashboard_access_control(): void
    {
        // Guests redirected to login
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        // Customer redirected away / 403
        $this->actingAs($this->customerUser)->get(route('admin.dashboard'))->assertStatus(403);

        // Super Admin gets 200
        $this->actingAs($this->superAdmin)->get(route('admin.dashboard'))->assertStatus(200);

        // Accountant gets 200
        $this->actingAs($this->accountant)->get(route('admin.dashboard'))->assertStatus(200);

        // Technician gets 200
        $this->actingAs($this->technician)->get(route('admin.dashboard'))->assertStatus(200);
    }

    /**
     * 2. Customer Statistics Accuracy: Real DB metrics, zero fake data.
     */
    public function test_customer_statistics_accurate_calculations(): void
    {
        $today = Carbon::today('Asia/Dhaka');

        $this->createCustomer([
            'status' => 'active',
            'expiry_date' => $today->copy()->addDays(20),
            'created_at' => $today,
        ]);
        $this->createCustomer([
            'status' => 'active',
            'expiry_date' => $today->copy()->addDays(15),
            'created_at' => $today,
        ]);
        $this->createCustomer([
            'status' => 'suspended',
            'expiry_date' => $today->copy()->subDays(2),
            'created_at' => $today->copy()->subMonth(),
        ]);
        $this->createCustomer([
            'status' => 'expired',
            'expiry_date' => $today, // Expired today
            'created_at' => $today->copy()->subMonths(2),
        ]);
        $this->createCustomer([
            'status' => 'expired',
            'expiry_date' => $today->copy()->subDay(), // Expired 1 day ago
            'created_at' => $today->copy()->subMonths(2),
        ]);
        $this->createCustomer([
            'status' => 'pending',
            'expiry_date' => null,
            'created_at' => $today,
        ]);

        $metrics = $this->dashboardService->getCustomerMetrics();

        $this->assertEquals(6, $metrics['total']);
        $this->assertEquals(2, $metrics['active']);
        $this->assertEquals(1, $metrics['suspended']);
        $this->assertEquals(2, $metrics['expired']);
        $this->assertEquals(1, $metrics['pending']);
        $this->assertEquals(1, $metrics['expired_today']);
        $this->assertEquals(1, $metrics['expired_1_day']);
        $this->assertEquals(6, $metrics['new_today']);

        // Test rendering in dashboard view
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Active Subscribers');
        $response->assertSee('Suspended Lines');
        $response->assertSee('Expired Lines');
    }

    /**
     * 3. Billing & Revenue Statistics Accuracy.
     */
    public function test_billing_and_payment_statistics_accuracy(): void
    {
        $today = Carbon::today('Asia/Dhaka');

        $customer1 = $this->createCustomer();
        $customer2 = $this->createCustomer();

        // 1. Unpaid Bills -> Total Outstanding Due
        Bill::create([
            'customer_id' => $customer1->id,
            'package_id' => $this->defaultPackage->id,
            'billing_month' => $today->format('Y-m'),
            'billing_date' => $today->toDateString(),
            'due_date' => $today->copy()->addDays(7)->toDateString(),
            'payable_amount' => 1200.00,
            'due_amount' => 1200.00,
            'status' => 'unpaid',
        ]);
        Bill::create([
            'customer_id' => $customer2->id,
            'package_id' => $this->defaultPackage->id,
            'billing_month' => $today->format('Y-m'),
            'billing_date' => $today->toDateString(),
            'due_date' => $today->copy()->addDays(7)->toDateString(),
            'payable_amount' => 1000.00,
            'paid_amount' => 550.00,
            'due_amount' => 450.00,
            'status' => 'partial',
        ]);
        Bill::create([
            'customer_id' => $customer1->id,
            'package_id' => $this->defaultPackage->id,
            'billing_month' => $today->copy()->subMonth()->format('Y-m'),
            'billing_date' => $today->copy()->subMonth()->toDateString(),
            'due_date' => $today->copy()->subMonth()->addDays(7)->toDateString(),
            'payable_amount' => 800.00,
            'paid_amount' => 800.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        // 2. Payments
        Payment::create([
            'customer_id' => $customer1->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);
        Payment::create([
            'customer_id' => $customer2->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);
        Payment::create([
            'customer_id' => $customer1->id,
            'amount' => 750.00,
            'payment_method' => 'nagad',
            'status' => 'pending',
            'payment_date' => $today->toDateString(),
        ]);
        Payment::create([
            'customer_id' => $customer2->id,
            'amount' => 300.00,
            'payment_method' => 'rocket',
            'status' => 'rejected',
            'payment_date' => $today->toDateString(),
        ]);

        $billing = $this->dashboardService->getBillingMetrics();

        $this->assertEquals(1650.00, $billing['total_due']);
        $this->assertEquals(1500.00, $billing['today_collection']);
        $this->assertEquals(1500.00, $billing['monthly_collection']);
        $this->assertEquals(2, $billing['today_payment_customers']);
        $this->assertEquals(1, $billing['pending_payments']);
        $this->assertEquals(2, $billing['approved_payments']);
        $this->assertEquals(1, $billing['rejected_payments']);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('1,650.00');
        $response->assertSee('1,500.00');
    }

    /**
     * 4. Truthful Network State: No fake telemetry or fake connectivity.
     */
    public function test_network_statistics_truthful_unconfigured_state(): void
    {
        // When no routers exist
        $net = $this->dashboardService->getNetworkSummary();
        $this->assertEquals(0, $net['total_routers']);
        $this->assertEquals('Not Configured', $net['router_status_label']);
        $this->assertFalse($net['has_traffic_data']);
        $this->assertEquals(0, $net['current_download_mbps']);
        $this->assertEquals(0, $net['current_upload_mbps']);

        // When router exists but offline
        Router::create([
            'name' => 'Core Gateway MikroTik',
            'ip_address' => '192.168.88.1',
            'username' => 'admin',
            'password' => 'secret',
            'api_port' => 8728,
            'status' => 'offline',
        ]);
        $netOffline = $this->dashboardService->getNetworkSummary();
        $this->assertEquals(1, $netOffline['total_routers']);
        $this->assertEquals('Not Connected', $netOffline['router_status_label']);

        // When no OLTs exist
        $this->assertEquals('Not Configured', $netOffline['olt_status_label']);

        // When OLT exists
        $olt = Olt::create([
            'name' => 'Main Headend OLT',
            'ip_address' => '10.10.10.1',
            'model' => 'ZTE-C320',
            'status' => 'online',
        ]);
        Onu::create([
            'olt_id' => $olt->id,
            'serial_number' => 'ZTEGC1234567',
            'pon_port' => 'gpon-olt_1/1/1',
            'onu_id' => 1,
            'mac_address' => 'E0:67:B3:01:02:03',
            'status' => 'online',
        ]);
        $netWithOlt = $this->dashboardService->getNetworkSummary();
        $this->assertEquals(1, $netWithOlt['online_olts']);
        $this->assertEquals(1, $netWithOlt['online_onus']);
        $this->assertStringStartsWith('Online', $netWithOlt['olt_status_label']);
    }

    /**
     * 5. Chart Datasets: Daily collections, growth, packages, and zones.
     */
    public function test_chart_data_structure_and_values(): void
    {
        $pkg1 = Package::create(['name' => 'Basic Plan 10M', 'speed_mbps' => 10, 'price' => 500, 'is_active' => true]);
        $pkg2 = Package::create(['name' => 'Pro Plan 25M', 'speed_mbps' => 25, 'price' => 1000, 'is_active' => true]);
        $area = Area::create(['name' => 'Mirpur DOHS Area', 'code' => 'DOHS-99']);

        $this->createCustomer(['package_id' => $pkg1->id, 'area_id' => $area->id]);
        $this->createCustomer(['package_id' => $pkg1->id, 'area_id' => $area->id]);
        $this->createCustomer(['package_id' => $pkg2->id, 'area_id' => $area->id]);

        $charts = $this->dashboardService->getChartData();

        $this->assertCount(14, $charts['payment_trend']['labels']);
        $this->assertCount(14, $charts['payment_trend']['values']);
        $this->assertCount(6, $charts['customer_growth']['labels']);
        $this->assertCount(6, $charts['customer_growth']['values']);
        $this->assertArrayHasKey('bills_breakdown', $charts);
        $this->assertArrayHasKey('financial_trend', $charts);

        $pkgList = $charts['packages'];
        $this->assertTrue($pkgList->contains('name', 'Basic Plan 10M'));
        $this->assertTrue($pkgList->contains('name', 'Pro Plan 25M'));
    }

    /**
     * 6. Recent Activities Feed: Eager loaded and strictly real data.
     */
    public function test_recent_activities_feeds(): void
    {
        $cust = $this->createCustomer(['full_name' => 'Jamal Hossain']);
        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 850.00,
            'payment_method' => 'bkash',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
        ]);
        Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $cust->id,
            'subject' => 'Slow Fiber Speed Issue',
            'priority' => 'high',
            'status' => 'open',
            'description' => 'Speed dropped below package limit',
        ]);
        AuditLog::record('customer_status_updated', 'Updated Jamal customer profile');

        $activities = $this->dashboardService->getRecentActivities();

        $this->assertNotEmpty($activities['new_customers']);
        $this->assertNotEmpty($activities['recent_payments']);
        $this->assertNotEmpty($activities['complaints']);
        $this->assertNotEmpty($activities['staff_activities']);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Jamal Hossain');
        $response->assertSee('Slow Fiber Speed Issue');
    }
}
