<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Olt;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Recharge;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\Dashboard\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardIntegrationPhase6Test extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected User $customerUser;

    protected Package $package;

    protected Area $area;

    protected DashboardService $dashboardService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->dashboardService = app(DashboardService::class);

        // 1. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin_p6@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->superAdmin->roles()->syncWithoutDetaching([$superRole->id]);
        }

        // 2. Staff user (view-only)
        $this->staffUser = User::factory()->create([
            'name' => 'Support Staff',
            'email' => 'staff_p6@rongdhonu.net',
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        // 3. Customer user
        $this->customerUser = User::factory()->create([
            'name' => 'Customer Portal User',
            'email' => 'customer_p6@rongdhonu.net',
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->package = Package::first() ?? Package::create([
            'name' => 'Ultra 50M',
            'speed_mbps' => 50,
            'price' => 1000.00,
            'is_active' => true,
        ]);

        $this->area = Area::first() ?? Area::create([
            'name' => 'Uttara Sector 3',
            'code' => 'UTT-03',
        ]);
    }

    protected function createCustomer(array $attrs = []): Customer
    {
        static $counter = 5000;
        $counter++;

        $createdAt = $attrs['created_at'] ?? null;
        unset($attrs['created_at']);

        $customer = Customer::create(array_merge([
            'customer_code' => 'RNG-P6-'.$counter,
            'full_name' => 'Phase6 Customer '.$counter,
            'email' => 'p6cust'.$counter.'@example.com',
            'phone' => '018'.str_pad((string) $counter, 8, '0', STR_PAD_LEFT),
            'pppoe_username' => 'user_p6_'.$counter,
            'pppoe_password' => 'secret123',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 1000.00,
            'status' => 'active',
            'connection_date' => now()->toDateString(),
        ], $attrs));

        if ($createdAt) {
            $customer->timestamps = false;
            $customer->created_at = $createdAt;
            $customer->save();
            $customer->timestamps = true;
        }

        return $customer;
    }

    protected function createRecharge(Customer $customer, array $attrs = []): Recharge
    {
        $createdAt = $attrs['created_at'] ?? null;
        unset($attrs['created_at']);

        $recharge = Recharge::create(array_merge([
            'customer_id' => $customer->id,
            'package_id' => $this->package->id,
            'duration_days' => 30,
            'package_price' => 1000.00,
            'daily_rate' => 33.33,
            'calculated_charge' => 1000.00,
            'actual_charge' => 1000.00,
            'amount_received' => 1000.00,
            'previous_expiry' => now()->toDateString(),
            'new_expiry' => now()->addDays(30)->toDateString(),
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ], $attrs));

        if ($createdAt) {
            $recharge->timestamps = false;
            $recharge->created_at = $createdAt;
            $recharge->save();
            $recharge->timestamps = true;
        }

        return $recharge;
    }

    /**
     * Requirement 1: New Customers Today count is correct.
     */
    public function test_01_new_customers_today_count_is_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');
        $initial = $this->dashboardService->getCustomerMetrics()['new_today'];

        // Created today
        $this->createCustomer(['created_at' => $today->copy()->addHours(2)]);
        $this->createCustomer(['created_at' => $today->copy()->addHours(5)]);

        // Created yesterday
        $this->createCustomer(['created_at' => $today->copy()->subDay()]);

        $metrics = $this->dashboardService->getCustomerMetrics();
        $this->assertEquals($initial + 2, $metrics['new_today']);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('New Customers Today');
    }

    /**
     * Requirement 2: Expired Customers count is correct.
     */
    public function test_02_expired_customers_count_is_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');

        $this->createCustomer(['status' => 'expired', 'expiry_date' => $today->copy()->subDays(5)]);
        $this->createCustomer(['status' => 'expired', 'expiry_date' => $today->copy()->subDays(10)]);
        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(15)]);

        $metrics = $this->dashboardService->getCustomerMetrics();
        $this->assertEquals(2, $metrics['expired']);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee(route('admin.customers.index', ['status' => 'expired']));
    }

    /**
     * Requirement 3: Expiring Today count is correct.
     */
    public function test_03_expiring_today_count_is_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');

        $this->createCustomer(['status' => 'active', 'expiry_date' => $today]);
        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(5)]);

        $metrics = $this->dashboardService->getCustomerMetrics();
        $this->assertEquals(1, $metrics['expiring_today']);
    }

    /**
     * Requirement 4: 1-day expiry count is correct.
     */
    public function test_04_one_day_expiry_count_is_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');

        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(1)]);
        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(1)]);
        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(2)]);

        $metrics = $this->dashboardService->getCustomerMetrics();
        $this->assertEquals(2, $metrics['expiring_1_day']);
        $this->assertEquals(2, $metrics['expiring_tomorrow']);
    }

    /**
     * Requirement 5: 2-day expiry count is correct.
     */
    public function test_05_two_day_expiry_count_is_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');

        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(2)]);

        $metrics = $this->dashboardService->getCustomerMetrics();
        $this->assertEquals(1, $metrics['expiring_2_days']);
    }

    /**
     * Requirement 6: 3-day expiry count is correct.
     */
    public function test_06_three_day_expiry_count_is_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');

        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(3)]);
        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(3)]);

        $metrics = $this->dashboardService->getCustomerMetrics();
        $this->assertEquals(2, $metrics['expiring_3_days']);
    }

    /**
     * Requirement 7: 7-day expiry count is correct.
     */
    public function test_07_seven_day_expiry_count_is_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');

        $this->createCustomer(['status' => 'active', 'expiry_date' => $today->copy()->addDays(7)]);

        $metrics = $this->dashboardService->getCustomerMetrics();
        $this->assertEquals(1, $metrics['expiring_7_days']);
    }

    /**
     * Requirement 8: Today's Recharged Customers count is correct.
     */
    public function test_08_today_recharged_customers_count_is_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');
        $cust1 = $this->createCustomer();
        $cust2 = $this->createCustomer();

        // 2 recharges for cust1, 1 for cust2 today
        $this->createRecharge($cust1, [
            'amount_received' => 1000.00,
            'payment_method' => 'cash',
            'created_at' => $today->copy()->addHours(1),
        ]);
        $this->createRecharge($cust1, [
            'amount_received' => 250.00,
            'duration_days' => 7,
            'payment_method' => 'cash',
            'created_at' => $today->copy()->addHours(2),
        ]);
        $this->createRecharge($cust2, [
            'amount_received' => 1000.00,
            'payment_method' => 'bkash',
            'created_at' => $today->copy()->addHours(3),
        ]);

        // Yesterday's recharge should not count
        $this->createRecharge($cust1, [
            'amount_received' => 1000.00,
            'created_at' => $today->copy()->subDay(),
        ]);

        $billing = $this->dashboardService->getBillingMetrics();
        // Unique customer count should be 2
        $this->assertEquals(2, $billing['today_recharged_customers']);
        $this->assertEquals(3, $billing['today_total_recharges']);
        $this->assertEquals(2250.00, $billing['today_recharge_amount']);
    }

    /**
     * Requirement 9: Total Router count is correct.
     */
    public function test_09_total_router_count_is_correct(): void
    {
        Router::create([
            'name' => 'Gateway 1',
            'ip_address' => '10.0.0.1',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);
        Router::create([
            'name' => 'Gateway 2',
            'ip_address' => '10.0.0.2',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);

        $net = $this->dashboardService->getNetworkSummary();
        $this->assertEquals(2, $net['total_routers']);
    }

    /**
     * Requirement 10: Online Router count is correct.
     */
    public function test_10_online_router_count_is_correct(): void
    {
        Router::create([
            'name' => 'Gateway Online',
            'ip_address' => '10.0.0.10',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);
        Router::create([
            'name' => 'Gateway Offline',
            'ip_address' => '10.0.0.11',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);

        $net = $this->dashboardService->getNetworkSummary();
        $this->assertEquals(1, $net['online_routers']);
    }

    /**
     * Requirement 11: Offline Router count is correct.
     */
    public function test_11_offline_router_count_is_correct(): void
    {
        Router::create([
            'name' => 'Gateway 1',
            'ip_address' => '10.0.0.20',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);
        Router::create([
            'name' => 'Gateway 2',
            'ip_address' => '10.0.0.21',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);
        Router::create([
            'name' => 'Gateway 3',
            'ip_address' => '10.0.0.22',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $net = $this->dashboardService->getNetworkSummary();
        $this->assertEquals(2, $net['offline_routers']);
    }

    /**
     * Requirement 12: Total OLT count is correct.
     */
    public function test_12_total_olt_count_is_correct(): void
    {
        Olt::create([
            'name' => 'OLT Alpha',
            'ip_address' => '10.20.0.1',
            'status' => 'online',
        ]);
        Olt::create([
            'name' => 'OLT Beta',
            'ip_address' => '10.20.0.2',
            'status' => 'offline',
        ]);

        $net = $this->dashboardService->getNetworkSummary();
        $this->assertEquals(2, $net['total_olts']);
        $this->assertEquals(1, $net['online_olts']);
        $this->assertEquals(1, $net['offline_olts']);
    }

    /**
     * Requirement 13: OLT status handling is truthful.
     */
    public function test_13_olt_status_handling_is_truthful(): void
    {
        // When zero OLTs exist
        $netEmpty = $this->dashboardService->getNetworkSummary();
        $this->assertEquals(0, $netEmpty['total_olts']);
        $this->assertEquals('Not Configured', $netEmpty['olt_status_label']);

        // When OLT exists but offline
        Olt::create([
            'name' => 'Unreachable OLT',
            'ip_address' => '192.168.100.1',
            'status' => 'offline',
        ]);

        $netOffline = $this->dashboardService->getNetworkSummary();
        $this->assertEquals('Not Connected', $netOffline['olt_status_label']);
    }

    /**
     * Requirement 14: Cash payment statistics are correct.
     */
    public function test_14_cash_payment_statistics_are_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');
        $cust = $this->createCustomer();

        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);
        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 300.00,
            'payment_method' => 'cash',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);

        $billing = $this->dashboardService->getBillingMetrics();
        $this->assertEquals(2, $billing['payment_methods_today']['cash']['count']);
        $this->assertEquals(800.00, $billing['payment_methods_today']['cash']['amount']);
    }

    /**
     * Requirement 15: bKash payment statistics are correct.
     */
    public function test_15_bkash_payment_statistics_are_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');
        $cust = $this->createCustomer();

        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 1200.00,
            'payment_method' => 'bkash',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);

        $billing = $this->dashboardService->getBillingMetrics();
        $this->assertEquals(1, $billing['payment_methods_today']['bkash']['count']);
        $this->assertEquals(1200.00, $billing['payment_methods_today']['bkash']['amount']);
    }

    /**
     * Requirement 16: Nagad payment statistics are correct.
     */
    public function test_16_nagad_payment_statistics_are_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');
        $cust = $this->createCustomer();

        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 750.00,
            'payment_method' => 'nagad',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);

        $billing = $this->dashboardService->getBillingMetrics();
        $this->assertEquals(1, $billing['payment_methods_today']['nagad']['count']);
        $this->assertEquals(750.00, $billing['payment_methods_today']['nagad']['amount']);
    }

    /**
     * Requirement 17: Rocket payment statistics are correct.
     */
    public function test_17_rocket_payment_statistics_are_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');
        $cust = $this->createCustomer();

        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 450.00,
            'payment_method' => 'rocket',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);

        $billing = $this->dashboardService->getBillingMetrics();
        $this->assertEquals(1, $billing['payment_methods_today']['rocket']['count']);
        $this->assertEquals(450.00, $billing['payment_methods_today']['rocket']['amount']);
    }

    /**
     * Requirement 18: Card payment statistics are correct.
     */
    public function test_18_card_payment_statistics_are_correct(): void
    {
        $today = Carbon::today('Asia/Dhaka');
        $cust = $this->createCustomer();

        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 2000.00,
            'payment_method' => 'card',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);

        $billing = $this->dashboardService->getBillingMetrics();
        $this->assertEquals(1, $billing['payment_methods_today']['card']['count']);
        $this->assertEquals(2000.00, $billing['payment_methods_today']['card']['amount']);
    }

    /**
     * Requirement 19: Pending/rejected payments are excluded from collected totals.
     */
    public function test_19_pending_rejected_payments_are_excluded_from_totals(): void
    {
        $today = Carbon::today('Asia/Dhaka');
        $cust = $this->createCustomer();

        // 1 approved
        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'status' => 'approved',
            'payment_date' => $today->toDateString(),
        ]);
        // 1 pending
        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 5000.00,
            'payment_method' => 'cash',
            'status' => 'pending',
            'payment_date' => $today->toDateString(),
        ]);
        // 1 rejected
        Payment::create([
            'customer_id' => $cust->id,
            'amount' => 9000.00,
            'payment_method' => 'bkash',
            'status' => 'rejected',
            'payment_date' => $today->toDateString(),
        ]);

        $billing = $this->dashboardService->getBillingMetrics();

        // Only approved 1000 should be in today_collection
        $this->assertEquals(1000.00, $billing['today_collection']);
        $this->assertEquals(1, $billing['payment_methods_today']['cash']['count']);
        $this->assertEquals(1000.00, $billing['payment_methods_today']['cash']['amount']);
        $this->assertEquals(0, $billing['payment_methods_today']['bkash']['count']);
        $this->assertEquals(0.00, $billing['payment_methods_today']['bkash']['amount']);
    }

    /**
     * Requirement 20: Dashboard contains no hardcoded/fake statistics (truthful 0 values).
     */
    public function test_20_dashboard_contains_no_hardcoded_or_fake_statistics(): void
    {
        // Brand new state with 0 records
        $metrics = $this->dashboardService->getCustomerMetrics();
        $billing = $this->dashboardService->getBillingMetrics();
        $net = $this->dashboardService->getNetworkSummary();

        $this->assertEquals(0, $metrics['total']);
        $this->assertEquals(0, $metrics['new_today']);
        $this->assertEquals(0.00, $billing['today_collection']);
        $this->assertEquals(0, $billing['today_recharged_customers']);
        $this->assertEquals(0, $net['total_routers']);
        $this->assertEquals(0, $net['total_olts']);
    }

    /**
     * Requirement 21: English labels render correctly.
     */
    public function test_21_english_labels_render_correctly(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('New Customers Today');
        $response->assertSee('Total Routers');
        $response->assertSee('Online Routers');
        $response->assertSee('Offline Routers');
        $response->assertSee('Total OLT');
        $response->assertSee('Online OLT');
        $response->assertSee('Offline OLT');
        $response->assertSee("Today's Recharged Customers");
    }

    /**
     * Requirement 22: Bangla labels render correctly.
     */
    public function test_22_bangla_labels_render_correctly(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('আজকের নতুন গ্রাহক');
        $response->assertSee('মোট রাউটার');
        $response->assertSee('অনলাইন রাউটার');
        $response->assertSee('অফলাইন রাউটার');
        $response->assertSee('মোট ওএলটি');
        $response->assertSee('অনলাইন ওএলটি');
        $response->assertSee('অফলাইন ওএলটি');
        $response->assertSee('আজকের রিচার্জকৃত গ্রাহক');
    }

    /**
     * Requirement 23: Dark/Light theme remains functional.
     */
    public function test_23_dark_light_theme_remains_functional(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertOk();
        // Verify CSS theme container and variables exist
        $response->assertSee('rd-stat-card');
        $response->assertSee('stat-grid');
    }

    /**
     * Requirement 24: RBAC remains enforced.
     */
    public function test_24_rbac_remains_enforced(): void
    {
        // Unauthenticated -> redirected to login
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        // Customer user -> Forbidden (403)
        $this->actingAs($this->customerUser)->get(route('admin.dashboard'))->assertStatus(403);

        // Super Admin -> 200 OK
        $this->actingAs($this->superAdmin)->get(route('admin.dashboard'))->assertStatus(200);

        // Staff user -> 200 OK
        $this->actingAs($this->staffUser)->get(route('admin.dashboard'))->assertStatus(200);
    }
}
