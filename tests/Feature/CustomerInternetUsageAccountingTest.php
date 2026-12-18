<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\CustomerDailyUsage;
use App\Models\CustomerUsageRecord;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\CustomerUsageService;
use App\Services\RechargeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerInternetUsageAccountingTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $customerUserA;

    protected Customer $customerA;

    protected User $customerUserB;

    protected Customer $customerB;

    protected Router $router;

    protected Package $package;

    protected Area $area;

    protected CustomerUsageService $usageService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();

        $this->router = Router::create([
            'name' => 'Core Gateway 1',
            'ip_address' => '192.168.88.1',
            'username' => 'admin',
            'password' => 'secret123',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'use_ssl' => false,
            'status' => 'online',
            'area_id' => $this->area->id,
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'Diamond 25 Mbps',
            'slug' => 'diamond-25-mbps',
            'speed_mbps' => 25,
            'price' => 1000.00,
            'is_active' => true,
        ]);

        // Customer A
        $this->customerUserA = User::create([
            'name' => 'Zubair Al Mahmud',
            'email' => 'zubair@customer.test',
            'phone' => '01799990001',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('Password@123'),
        ]);

        $this->customerA = Customer::create([
            'user_id' => $this->customerUserA->id,
            'customer_code' => 'RNG-7001',
            'full_name' => 'Zubair Al Mahmud',
            'phone' => '01799990001',
            'area_id' => $this->area->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'zubair_pppoe',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
            'expiry_date' => now()->addDays(20),
        ]);

        // Customer B
        $this->customerUserB = User::create([
            'name' => 'Farhana Akter',
            'email' => 'farhana@customer.test',
            'phone' => '01799990002',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('Password@123'),
        ]);

        $this->customerB = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'RNG-7002',
            'full_name' => 'Farhana Akter',
            'phone' => '01799990002',
            'area_id' => $this->area->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'farhana_pppoe',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
            'expiry_date' => now()->addDays(20),
        ]);

        $this->usageService = app(CustomerUsageService::class);
    }

    /**
     * 1. Test first counter reading creates baseline without fake usage.
     */
    public function test_first_counter_reading_creates_baseline_without_fake_usage(): void
    {
        $rawTx = 10000000; // 10 MB download on router
        $rawRx = 5000000;  // 5 MB upload on router

        $record = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: $rawTx,
            rawRxBytes: $rawRx,
            interfaceName: '<pppoe-zubair_pppoe>',
            sessionUptime: '2h15m'
        );

        $this->assertNotNull($record);
        $this->assertEquals(0, $record->download_delta);
        $this->assertEquals(0, $record->upload_delta);
        $this->assertEquals($rawTx, $record->raw_tx_bytes);
        $this->assertEquals($rawRx, $record->raw_rx_bytes);

        // Daily aggregate should have 0 bytes added on baseline
        $daily = CustomerDailyUsage::where('customer_id', $this->customerA->id)->first();
        $this->assertNotNull($daily);
        $this->assertEquals(0, $daily->download_bytes);
        $this->assertEquals(0, $daily->upload_bytes);
        $this->assertEquals(0, $daily->total_bytes);
    }

    /**
     * 2. Test second reading stores correct RX/TX delta.
     */
    public function test_second_reading_stores_correct_rx_tx_delta(): void
    {
        $time1 = Carbon::parse('2026-09-30 10:00:00');
        $time2 = Carbon::parse('2026-09-30 10:05:00');

        // First poll (baseline): 10,000,000 TX, 5,000,000 RX
        $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 10000000,
            rawRxBytes: 5000000,
            recordedAt: $time1
        );

        // Second poll (+5 MB TX, +2 MB RX): 15,000,000 TX, 7,000,000 RX
        $record2 = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 15000000,
            rawRxBytes: 7000000,
            recordedAt: $time2
        );

        $this->assertEquals(5000000, $record2->download_delta);
        $this->assertEquals(2000000, $record2->upload_delta);

        $daily = CustomerDailyUsage::where('customer_id', $this->customerA->id)
            ->where('usage_date', '2026-09-30')
            ->first();

        $this->assertEquals(5000000, $daily->download_bytes);
        $this->assertEquals(2000000, $daily->upload_bytes);
        $this->assertEquals(7000000, $daily->total_bytes);
    }

    /**
     * 3. Test counter reset never produces negative/huge usage.
     */
    public function test_counter_reset_never_produces_negative_or_huge_usage(): void
    {
        $time1 = Carbon::parse('2026-09-30 10:00:00');
        $time2 = Carbon::parse('2026-09-30 10:05:00');
        $time3 = Carbon::parse('2026-09-30 10:10:00');

        // Poll 1: 50,000,000 TX
        $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 50000000,
            rawRxBytes: 20000000,
            recordedAt: $time1
        );

        // Router reboots or PPPoE reconnects -> counter resets to 200,000 TX
        $recordReset = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 200000,
            rawRxBytes: 100000,
            recordedAt: $time2
        );

        $this->assertEquals(0, $recordReset->download_delta);
        $this->assertEquals(0, $recordReset->upload_delta);
        $this->assertGreaterThanOrEqual(0, $recordReset->download_delta);

        // Poll 3 after reset: progress to 800,000 TX
        $record3 = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 800000,
            rawRxBytes: 400000,
            recordedAt: $time3
        );

        $this->assertEquals(600000, $record3->download_delta);
        $this->assertEquals(300000, $record3->upload_delta);

        $daily = CustomerDailyUsage::where('customer_id', $this->customerA->id)
            ->where('usage_date', '2026-09-30')
            ->first();

        $this->assertEquals(600000, $daily->download_bytes);
        $this->assertEquals(300000, $daily->upload_bytes);
    }

    /**
     * 4. Test router offline does not create fake usage.
     */
    public function test_router_offline_does_not_create_fake_usage(): void
    {
        $this->router->update(['status' => 'offline']);

        $beforeRecordsCount = CustomerUsageRecord::count();
        $beforeDailyCount = CustomerDailyUsage::count();

        $result = $this->usageService->collectFromRouter($this->router);

        $this->assertFalse($result['success']);
        $this->assertEquals(0, $result['processed']);
        $this->assertEquals($beforeRecordsCount, CustomerUsageRecord::count());
        $this->assertEquals($beforeDailyCount, CustomerDailyUsage::count());
    }

    /**
     * 5. Test duplicate poll does not double-count usage.
     */
    public function test_duplicate_poll_does_not_double_count_usage(): void
    {
        $time = Carbon::parse('2026-09-30 11:00:00');

        $rec1 = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 1000000,
            rawRxBytes: 500000,
            recordedAt: $time
        );

        // Immediate duplicate call within same minute with identical counters
        $rec2 = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 1000000,
            rawRxBytes: 500000,
            recordedAt: $time->copy()->addSeconds(10)
        );

        $this->assertEquals($rec1->id, $rec2->id);
        $this->assertEquals(1, CustomerUsageRecord::where('customer_id', $this->customerA->id)->count());
    }

    /**
     * 6. Test daily aggregation is correct.
     */
    public function test_daily_aggregation_is_correct(): void
    {
        $today = Carbon::today();

        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'router_id' => $this->router->id,
            'usage_date' => $today->toDateString(),
            'download_bytes' => 1073741824, // 1 GB
            'upload_bytes' => 536870912,    // 512 MB
            'total_bytes' => 1610612736,
        ]);

        $todayStats = $this->usageService->getTodayUsage($this->customerA, $today);

        $this->assertEquals(1073741824, $todayStats['download_bytes']);
        $this->assertEquals(536870912, $todayStats['upload_bytes']);
        $this->assertEquals(1610612736, $todayStats['total_bytes']);
        $this->assertStringContainsString('GB', $todayStats['download_human']);
        $this->assertStringContainsString('MB', $todayStats['upload_human']);
    }

    /**
     * 7. Test monthly aggregation is correct across multiple days.
     */
    public function test_monthly_aggregation_is_correct(): void
    {
        // Day 1
        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'usage_date' => '2026-09-01',
            'download_bytes' => 2000000000,
            'upload_bytes' => 1000000000,
            'total_bytes' => 3000000000,
        ]);

        // Day 2
        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'usage_date' => '2026-09-02',
            'download_bytes' => 3000000000,
            'upload_bytes' => 1500000000,
            'total_bytes' => 4500000000,
        ]);

        $monthUsage = $this->usageService->getMonthlyUsage($this->customerA, 2026, 9);

        $this->assertEquals(5000000000, $monthUsage['download_bytes']);
        $this->assertEquals(2500000000, $monthUsage['upload_bytes']);
        $this->assertEquals(7500000000, $monthUsage['total_bytes']);
    }

    /**
     * 8. Test customer cannot view another customer's usage.
     */
    public function test_customer_cannot_view_another_customers_usage(): void
    {
        CustomerDailyUsage::create([
            'customer_id' => $this->customerB->id,
            'usage_date' => now()->toDateString(),
            'download_bytes' => 999999999,
            'upload_bytes' => 888888888,
            'total_bytes' => 1888888887,
        ]);

        // Acting as Customer A
        $response = $this->actingAs($this->customerUserA)
            ->get(route('customer.usage.index'));

        $response->assertOk();
        // Customer A's page should not contain Customer B's unique byte totals
        $response->assertDontSee('999,999,999');
        $response->assertDontSee($this->customerB->customer_code);
    }

    /**
     * 9. Test admin customer profile renders historical usage.
     */
    public function test_admin_customer_profile_renders_historical_usage(): void
    {
        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'router_id' => $this->router->id,
            'usage_date' => now()->toDateString(),
            'download_bytes' => 524288000, // 500 MB
            'upload_bytes' => 104857600,  // 100 MB
            'total_bytes' => 629145600,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.customers.show', $this->customerA));

        $response->assertOk();
        $response->assertSee('Internet Usage');
        $response->assertSee('500.00 MB');
        $response->assertSee('100.00 MB');
        $response->assertSee('customerDailyUsageChart');
    }

    /**
     * 10. Test customer Usage page renders correctly.
     */
    public function test_customer_usage_page_renders_correctly(): void
    {
        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'usage_date' => now()->toDateString(),
            'download_bytes' => 1073741824,
            'upload_bytes' => 536870912,
            'total_bytes' => 1610612736,
        ]);

        $response = $this->actingAs($this->customerUserA)
            ->get(route('customer.usage.index'));

        $response->assertOk();
        $response->assertSee('Internet Usage');
        $response->assertSee('1.00 GB');
        $response->assertSee('customerPortalUsageChart');
        $response->assertSee('Daily Usage History');
    }

    /**
     * 11. Test EN and Bangla labels render without raw localization keys.
     */
    public function test_en_and_bangla_labels_render_without_raw_localization_keys(): void
    {
        // Test English
        app()->setLocale('en');
        $this->assertEquals('Internet Usage', __('portal.internet_usage'));
        $this->assertEquals("Today's Usage", __('portal.todays_usage'));
        $this->assertEquals('This Month', __('portal.this_month'));
        $this->assertEquals('Download', __('portal.download'));
        $this->assertEquals('Upload', __('portal.upload'));

        // Test Bangla
        app()->setLocale('bn');
        $this->assertEquals('ইন্টারনেট ব্যবহার', __('portal.internet_usage'));
        $this->assertEquals('আজকের ব্যবহার', __('portal.todays_usage'));
        $this->assertEquals('চলতি মাস', __('portal.this_month'));
        $this->assertEquals('ডাউনলোড', __('portal.download'));
        $this->assertEquals('আপলোড', __('portal.upload'));

        // Reset locale
        app()->setLocale('en');
    }

    /**
     * 12. Test existing live traffic graph endpoint remains functional.
     */
    public function test_existing_live_traffic_graph_endpoint_remains_functional(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->getJson(route('admin.network.subscriber-traffic.show', $this->customerA));

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'customer_id',
            'status',
            'label',
            'download_bps',
            'upload_bps',
            'download_human',
            'upload_human',
        ]);
        $this->assertEquals($this->customerA->id, $response->json('customer_id'));
    }

    /**
     * 13. Test existing recharge/billing logic remains unchanged.
     */
    public function test_existing_recharge_and_billing_logic_remains_unchanged(): void
    {
        /** @var RechargeService $rechargeService */
        $rechargeService = app(RechargeService::class);

        $calc = $rechargeService->calculateRecharge($this->customerA, 30);

        $this->assertEquals(1000.00, $calc['calculated_charge']);
        $this->assertEquals(30, $calc['duration_days']);
        $this->assertEquals(now()->addDays(50)->toDateString(), $calc['new_expiry']->toDateString());

        // Process recharge
        $recharge = $rechargeService->processRecharge(
            customer: $this->customerA,
            durationDays: 30,
            amountReceived: 1000.00,
            paymentMethod: 'cash',
            userId: $this->adminUser->id
        );

        $this->assertNotNull($recharge);
        $this->assertEquals(1000.00, $recharge->amount_received);
        $this->customerA->refresh();
        $this->assertEquals(now()->addDays(50)->toDateString(), $this->customerA->expiry_date->toDateString());
    }

    /**
     * 14. Test session reconnect / restart resets baseline without negative or double-counted usage.
     */
    public function test_session_reconnect_resets_baseline_without_negative_or_double_counting(): void
    {
        $time1 = Carbon::parse('2026-10-05 10:00:00');
        $time2 = Carbon::parse('2026-10-05 10:05:00');
        $time3 = Carbon::parse('2026-10-05 10:10:00');

        // Poll 1: 100 MB TX, 2h uptime
        $rec1 = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 104857600,
            rawRxBytes: 52428800,
            sessionUptime: '2h0m',
            recordedAt: $time1
        );
        $this->assertEquals(0, $rec1->download_delta);

        // PPPoE reconnects: session uptime drops to 3 minutes, new session counter starts
        // RouterOS counter underflow / reset detected
        $rec2 = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 10485760, // 10 MB in new session
            rawRxBytes: 5242880,
            sessionUptime: '3m0s',
            recordedAt: $time2
        );

        $this->assertEquals(0, $rec2->download_delta);
        $this->assertEquals(0, $rec2->upload_delta);

        // Poll 3: new session progresses to 25 MB
        $rec3 = $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 26214400,
            rawRxBytes: 10485760,
            sessionUptime: '8m0s',
            recordedAt: $time3
        );

        $this->assertEquals(15728640, $rec3->download_delta); // 25 MB - 10 MB = 15 MB
        $this->assertEquals(5242880, $rec3->upload_delta);
        $this->assertGreaterThanOrEqual(0, $rec3->download_delta);
    }

    /**
     * 15. Test subscriber without router mapping reports Not Configured status.
     */
    public function test_subscriber_without_router_mapping_reports_not_configured_status(): void
    {
        $unmappedCustomer = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'RNG-7099',
            'full_name' => 'Unmapped User',
            'phone' => '01799990099',
            'area_id' => $this->area->id,
            'router_id' => null,
            'package_id' => $this->package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => null,
            'status' => 'active',
        ]);

        $status = $this->usageService->getAccountingStatus($unmappedCustomer);

        $this->assertEquals('not_configured', $status['state']);
        $this->assertFalse($status['can_sync']);
        $this->assertStringContainsString('Not Configured', $status['label']);
    }

    /**
     * 16. Test offline router reports router_offline status.
     */
    public function test_offline_router_reports_router_offline_status(): void
    {
        $this->router->update(['status' => 'offline']);

        $status = $this->usageService->getAccountingStatus($this->customerA);

        $this->assertEquals('router_offline', $status['state']);
        $this->assertFalse($status['can_sync']);
        $this->assertStringContainsString('Offline', $status['label']);
    }

    /**
     * 17. Test Staff can view usage on customer profile but cannot mutate/sync usage.
     */
    public function test_staff_can_view_usage_but_cannot_sync_usage(): void
    {
        $staffUser = User::where('email', 'staff@rongdhonu.net')->first();
        if (! $staffUser) {
            $staffUser = User::create([
                'name' => 'Staff Member',
                'email' => 'staff@rongdhonu.net',
                'user_type' => 'staff',
                'status' => 'active',
                'password' => Hash::make('Password@123'),
            ]);
            $staffRole = Role::where('slug', 'staff')->first();
            if ($staffRole) {
                $staffUser->roles()->sync([$staffRole->id]);
            }
        }

        // 1. Staff can view customer profile (read-only)
        $viewResponse = $this->actingAs($staffUser)
            ->get(route('admin.customers.show', $this->customerA));
        $viewResponse->assertOk();
        $viewResponse->assertSee('Internet Usage');

        // 2. Staff cannot mutate / trigger usage sync -> 403 Forbidden
        $syncResponse = $this->actingAs($staffUser)
            ->post(route('admin.customers.sync-usage', $this->customerA));
        $syncResponse->assertForbidden();

        // 3. Admin can trigger sync
        $adminSyncResponse = $this->actingAs($this->adminUser)
            ->post(route('admin.customers.sync-usage', $this->customerA));
        $this->assertNotEquals(403, $adminSyncResponse->getStatusCode());
    }

    /**
     * 18. Test Admin Dashboard aggregate traffic remains functional.
     */
    public function test_admin_dashboard_aggregate_traffic_remains_functional(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->getJson('/admin/network/aggregate-traffic');

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'status',
            'total_download_bps',
            'total_upload_bps',
        ]);
    }

    /**
     * 19. Test RouterOS uptime parser handles various formats.
     */
    public function test_routeros_uptime_parser_handles_various_formats(): void
    {
        $this->assertEquals(6846, CustomerUsageService::parseRouterOSUptime('1h54m6s'));
        $this->assertEquals(2276, CustomerUsageService::parseRouterOSUptime('37m56s'));
        $this->assertEquals(45, CustomerUsageService::parseRouterOSUptime('45s'));
        $this->assertEquals(777600, CustomerUsageService::parseRouterOSUptime('1w2d'));
        $this->assertNull(CustomerUsageService::parseRouterOSUptime(null));
        $this->assertNull(CustomerUsageService::parseRouterOSUptime(''));
    }

    /**
     * 20. Regression 12.A: Usage recorded today reflects in Today's Usage and equals DL + UL.
     */
    public function test_usage_recorded_today_reflects_in_todays_usage_and_equals_dl_plus_ul(): void
    {
        $today = Carbon::now(CustomerUsageService::TIMEZONE)->toDateString();

        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'router_id' => $this->router->id,
            'usage_date' => $today,
            'download_bytes' => 1250000000,
            'upload_bytes' => 250000000,
            'total_bytes' => 1500000000,
        ]);

        $todayUsage = $this->usageService->getTodayUsage($this->customerA);

        $this->assertGreaterThan(0, $todayUsage['total_bytes']);
        $this->assertEquals(1250000000, $todayUsage['download_bytes']);
        $this->assertEquals(250000000, $todayUsage['upload_bytes']);
        $this->assertEquals(1500000000, $todayUsage['total_bytes']);
        $this->assertEquals($todayUsage['download_bytes'] + $todayUsage['upload_bytes'], $todayUsage['total_bytes']);
        $this->assertTrue($todayUsage['has_data']);
    }

    /**
     * 21. Regression 12.B: Usage from previous days contributes to This Month but NOT Today's Usage.
     */
    public function test_usage_from_previous_days_contributes_to_this_month_but_not_today(): void
    {
        $yesterday = Carbon::now(CustomerUsageService::TIMEZONE)->subDays(1);
        $month = (int) $yesterday->month;
        $year = (int) $yesterday->year;

        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'router_id' => $this->router->id,
            'usage_date' => $yesterday->toDateString(),
            'download_bytes' => 2000000000,
            'upload_bytes' => 500000000,
            'total_bytes' => 2500000000,
        ]);

        // Today's usage should be strictly 0 B
        $todayUsage = $this->usageService->getTodayUsage($this->customerA);
        $this->assertEquals(0, $todayUsage['download_bytes']);
        $this->assertEquals(0, $todayUsage['upload_bytes']);
        $this->assertEquals(0, $todayUsage['total_bytes']);
        $this->assertFalse($todayUsage['has_data']);

        // Monthly usage for that month MUST include yesterday's 2.5 GB
        $monthlyUsage = $this->usageService->getMonthlyUsage($this->customerA, $year, $month);
        $this->assertGreaterThanOrEqual(2500000000, $monthlyUsage['total_bytes']);
    }

    /**
     * 22. Regression 12.C: Multiple records on the same day aggregate correctly.
     */
    public function test_multiple_daily_records_today_aggregate_correctly(): void
    {
        $today = Carbon::now(CustomerUsageService::TIMEZONE)->toDateString();

        $timeBase = Carbon::now(CustomerUsageService::TIMEZONE)->startOfDay()->addHours(2);

        // 1. Initial baseline: 10,000,000 TX, 5,000,000 RX
        $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 10000000,
            rawRxBytes: 5000000,
            recordedAt: $timeBase
        );

        // 2. Poll 1 later today: +3 MB TX, +1 MB RX
        $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 13000000,
            rawRxBytes: 6000000,
            recordedAt: $timeBase->copy()->addMinutes(15)
        );

        // 3. Poll 2 later today: +5 MB TX, +2 MB RX
        $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 18000000,
            rawRxBytes: 8000000,
            recordedAt: $timeBase->copy()->addMinutes(30)
        );

        // 4. Poll 3 later today: +2 MB TX, +1 MB RX
        $this->usageService->recordCustomerUsage(
            $this->customerA,
            $this->router,
            rawTxBytes: 20000000,
            rawRxBytes: 9000000,
            recordedAt: $timeBase->copy()->addMinutes(45)
        );

        $todayUsage = $this->usageService->getTodayUsage($this->customerA);

        // Total download delta: 3M + 5M + 2M = 10M bytes
        // Total upload delta: 1M + 2M + 1M = 4M bytes
        // Total = 14M bytes
        $this->assertEquals(10000000, $todayUsage['download_bytes']);
        $this->assertEquals(4000000, $todayUsage['upload_bytes']);
        $this->assertEquals(14000000, $todayUsage['total_bytes']);
    }

    /**
     * 23. Regression 12.D: Timezone boundary in Asia/Dhaka is strictly respected.
     */
    public function test_timezone_boundary_in_asia_dhaka_is_respected(): void
    {
        // 23:59:59 on Oct 5 in Dhaka
        $lateNightDhaka = Carbon::parse('2026-10-05 23:59:59', 'Asia/Dhaka');
        // 00:00:01 on Oct 6 in Dhaka (1 minute later, rolls into new day)
        $earlyMorningDhaka = Carbon::parse('2026-10-06 00:00:01', 'Asia/Dhaka');

        // Record traffic at 23:59 on Oct 5
        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'router_id' => $this->router->id,
            'usage_date' => '2026-10-05',
            'download_bytes' => 5000000,
            'upload_bytes' => 1000000,
            'total_bytes' => 6000000,
        ]);

        // When queried for Oct 5 Dhaka time -> returns 6 MB
        $oct5Usage = $this->usageService->getTodayUsage($this->customerA, $lateNightDhaka);
        $this->assertEquals(6000000, $oct5Usage['total_bytes']);

        // When queried for Oct 6 Dhaka time -> strictly 0 B (boundary crossed)
        $oct6Usage = $this->usageService->getTodayUsage($this->customerA, $earlyMorningDhaka);
        $this->assertEquals(0, $oct6Usage['total_bytes']);
        $this->assertFalse($oct6Usage['has_data']);
    }

    /**
     * 24. Regression 12.E: No usage recorded today legitimately displays 0 B.
     */
    public function test_no_usage_today_legitimately_displays_zero_bytes(): void
    {
        $todayUsage = $this->usageService->getTodayUsage($this->customerA);

        $this->assertEquals(0, $todayUsage['download_bytes']);
        $this->assertEquals(0, $todayUsage['upload_bytes']);
        $this->assertEquals(0, $todayUsage['total_bytes']);
        $this->assertEquals('0 B', $todayUsage['download_human']);
        $this->assertEquals('0 B', $todayUsage['upload_human']);
        $this->assertEquals('0 B', $todayUsage['total_human']);
        $this->assertFalse($todayUsage['has_data']);
    }

    /**
     * 25. Regression 12.F: Monthly aggregation equals sum of current month's persisted daily accounting.
     */
    public function test_monthly_aggregation_equals_sum_of_persisted_daily_records(): void
    {
        $dl1 = 1500000000;
        $ul1 = 300000000;
        $dl2 = 2500000000;
        $ul2 = 700000000;

        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'usage_date' => '2026-10-02',
            'download_bytes' => $dl1,
            'upload_bytes' => $ul1,
            'total_bytes' => $dl1 + $ul1,
        ]);

        CustomerDailyUsage::create([
            'customer_id' => $this->customerA->id,
            'usage_date' => '2026-10-04',
            'download_bytes' => $dl2,
            'upload_bytes' => $ul2,
            'total_bytes' => $dl2 + $ul2,
        ]);

        $monthStats = $this->usageService->getMonthlyUsage($this->customerA, 2026, 10);

        $expectedDl = $dl1 + $dl2;
        $expectedUl = $ul1 + $ul2;
        $expectedTotal = $expectedDl + $expectedUl;

        $this->assertEquals($expectedDl, $monthStats['download_bytes']);
        $this->assertEquals($expectedUl, $monthStats['upload_bytes']);
        $this->assertEquals($expectedTotal, $monthStats['total_bytes']);
    }
}
