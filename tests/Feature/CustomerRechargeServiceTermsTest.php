<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\CustomerDailyUsage;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Recharge;
use App\Models\Router;
use App\Models\User;
use App\Services\Dashboard\DashboardService;
use App\Services\RechargeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CustomerRechargeServiceTermsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $packageA;

    protected Package $packageB;

    protected Area $area;

    protected Router $router;

    protected RechargeService $rechargeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();

        // Setup two packages for switching tests
        $this->packageA = Package::create([
            'name' => 'Home Basic 10M',
            'speed_mbps' => 10,
            'price' => 600.00,
            'billing_cycle_days' => 30,
            'is_active' => true,
        ]);

        $this->packageB = Package::create([
            'name' => 'Super Fast 25M',
            'speed_mbps' => 25,
            'price' => 1200.00,
            'billing_cycle_days' => 30,
            'is_active' => true,
        ]);

        $this->router = Router::create([
            'name' => 'Core-MikroTik-Phase5',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
            'status' => 'online',
        ]);

        $this->customerUser = User::create([
            'name' => 'Phase5 Test Customer',
            'email' => 'phase5.subscriber@test.local',
            'phone' => '01811223344',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => bcrypt('Secret@Pass123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-P5-001',
            'full_name' => 'Phase5 Test Customer',
            'phone' => '01811223344',
            'area_id' => $this->area->id,
            'router_id' => $this->router->id,
            'package_id' => $this->packageA->id,
            'monthly_bill' => 600.00,
            'custom_monthly_bill' => null,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'p5_pppoe_user',
            'pppoe_password' => 'pppoePass123',
            'billing_cycle_day' => 1,
            'connection_date' => Carbon::now('Asia/Dhaka')->subMonth()->startOfDay(),
            'expiry_date' => Carbon::now('Asia/Dhaka')->addDays(5)->startOfDay(),
            'status' => 'active',
            'balance' => 0.00,
            'credit_balance' => 0.00,
        ]);

        $this->rechargeService = app(RechargeService::class);
    }

    /**
     * Requirement 1: Recharge page renders editable permitted fields.
     */
    public function test_01_recharge_page_renders_editable_permitted_fields(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get(route('admin.recharges.create', ['customer_id' => $this->customer->id]));
        $response->assertOk();

        // Assert presence of the dedicated section and fields
        $response->assertSee('Recharge &amp; Service Configuration', false);
        $response->assertSee('name="pppoe_username"', false);
        $response->assertSee('name="package_id"', false);
        $response->assertSee('name="monthly_bill"', false);
        $response->assertSee('name="custom_expiry"', false);
        $response->assertSee('name="duration_days"', false);
        $response->assertSee('name="payment_status"', false);
        $response->assertSee('name="payment_method"', false);

        // Security check: Stored plaintext password MUST NOT be exposed
        $response->assertDontSee($this->customer->pppoe_password);
    }

    /**
     * Requirement 2: 1/2/3/7/10/15/30 day durations calculate correctly.
     */
    public function test_02_standard_durations_calculate_correctly(): void
    {
        $dailyRate = 600.00 / 30; // 20.00 / day
        $durations = [1, 2, 3, 7, 10, 15, 30];

        foreach ($durations as $days) {
            $calc = $this->rechargeService->calculateRecharge($this->customer, $days);
            $expectedCharge = ($days === 30) ? 600.00 : round($dailyRate * $days, 2);

            $this->assertEquals($expectedCharge, $calc['actual_charge'], "Failed calculation for {$days} days");
            $this->assertEquals($days, $calc['duration_days']);
        }
    }

    /**
     * Requirement 3: Custom duration calculates correctly.
     */
    public function test_03_custom_duration_calculates_correctly(): void
    {
        // Custom 45 days
        $calc45 = $this->rechargeService->calculateRecharge($this->customer, 45);
        $this->assertEquals(900.00, $calc45['actual_charge']); // 20.00 * 45 = 900.00
        $this->assertEquals(45, $calc45['duration_days']);

        // Custom 12 days
        $calc12 = $this->rechargeService->calculateRecharge($this->customer, 12);
        $this->assertEquals(240.00, $calc12['actual_charge']); // 20.00 * 12 = 240.00
        $this->assertEquals(12, $calc12['duration_days']);
    }

    /**
     * Requirement 4: Package change persists correctly.
     */
    public function test_04_package_change_persists_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'package_id' => $this->packageB->id,
            'duration_days' => 30,
            'amount_received' => 1200.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $this->assertEquals($this->packageB->id, $this->customer->package_id);
        $this->assertEquals(1200.00, $this->customer->effective_monthly_bill);

        // Audit log recorded
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'customer_service_term_update',
            'auditable_id' => $this->customer->id,
        ]);
    }

    /**
     * Requirement 5: Custom monthly bill persists correctly.
     */
    public function test_05_custom_monthly_bill_persists_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'monthly_bill' => 750.00, // Custom negotiated rate (base package is 600.00)
            'duration_days' => 30,
            'amount_received' => 750.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $this->assertEquals(750.00, (float) $this->customer->custom_monthly_bill);
        $this->assertEquals(750.00, (float) $this->customer->effective_monthly_bill);
    }

    /**
     * Requirement 6: Expiry date is correctly calculated/persisted.
     */
    public function test_06_expiry_date_calculated_and_persisted(): void
    {
        $this->actingAs($this->superAdmin);

        $initialExpiry = Carbon::now('Asia/Dhaka')->addDays(4)->startOfDay();
        $this->customer->update(['expiry_date' => $initialExpiry]);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 10,
            'amount_received' => 200.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $expectedExpiry = $initialExpiry->copy()->addDays(10)->toDateString();
        $this->assertEquals($expectedExpiry, $this->customer->expiry_date->toDateString());
    }

    /**
     * Requirement 7: PPPoE username uniqueness is validated.
     */
    public function test_07_pppoe_username_uniqueness_is_validated(): void
    {
        // Create another customer with distinct PPPoE username
        Customer::create([
            'customer_code' => 'RNG-OTHER-99',
            'full_name' => 'Existing PPPoE User',
            'phone' => '01700998877',
            'area_id' => $this->area->id,
            'package_id' => $this->packageA->id,
            'monthly_bill' => 600.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'taken_pppoe_user',
            'status' => 'active',
        ]);

        $this->actingAs($this->superAdmin);

        // Attempt to recharge while setting PPPoE username to existing taken_pppoe_user
        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'pppoe_username' => 'taken_pppoe_user',
            'duration_days' => 7,
            'amount_received' => 140.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $response->assertSessionHasErrors('pppoe_username');
    }

    /**
     * Requirement 8: Cash payment is stored correctly.
     */
    public function test_08_cash_payment_is_stored_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 30,
            'amount_received' => 600.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $recharge = Recharge::latest('id')->first();

        $this->assertEquals('cash', $recharge->payment_method);
        $this->assertEquals('paid', $recharge->payment_status);
        $this->assertNotNull($recharge->payment_id);

        $payment = Payment::find($recharge->payment_id);
        $this->assertEquals('cash', $payment->payment_method);
        $this->assertEquals(600.00, (float) $payment->amount);
        $this->assertEquals('approved', $payment->status);
    }

    /**
     * Requirement 9: bKash payment is stored correctly.
     */
    public function test_09_bkash_payment_is_stored_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 15,
            'amount_received' => 300.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKASH-TX-9988',
            'sender_number' => '01711998877',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $recharge = Recharge::latest('id')->first();

        $this->assertEquals('bkash', $recharge->payment_method);
        $payment = Payment::find($recharge->payment_id);
        $this->assertEquals('bkash', $payment->payment_method);
        $this->assertEquals('BKASH-TX-9988', $payment->transaction_id);
        $this->assertEquals('approved', $payment->status);
    }

    /**
     * Requirement 10: Nagad payment is stored correctly.
     */
    public function test_10_nagad_payment_is_stored_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 140.00,
            'payment_method' => 'nagad',
            'transaction_id' => 'NAGAD-TX-4455',
            'sender_number' => '01611223344',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $recharge = Recharge::latest('id')->first();

        $this->assertEquals('nagad', $recharge->payment_method);
        $payment = Payment::find($recharge->payment_id);
        $this->assertEquals('nagad', $payment->payment_method);
        $this->assertEquals('NAGAD-TX-4455', $payment->transaction_id);
    }

    /**
     * Requirement 11: Rocket payment is stored correctly.
     */
    public function test_11_rocket_payment_is_stored_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 3,
            'amount_received' => 60.00,
            'payment_method' => 'rocket',
            'transaction_id' => 'ROCKET-TX-1122',
            'sender_number' => '019112233449',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $recharge = Recharge::latest('id')->first();

        $this->assertEquals('rocket', $recharge->payment_method);
        $payment = Payment::find($recharge->payment_id);
        $this->assertEquals('rocket', $payment->payment_method);
        $this->assertEquals('ROCKET-TX-1122', $payment->transaction_id);
    }

    /**
     * Requirement 12: Card payment is stored correctly.
     */
    public function test_12_card_payment_is_stored_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 30,
            'amount_received' => 600.00,
            'payment_method' => 'card',
            'transaction_id' => 'CARD-AUTH-5544',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $recharge = Recharge::latest('id')->first();

        $this->assertEquals('card', $recharge->payment_method);
        $payment = Payment::find($recharge->payment_id);
        $this->assertEquals('card', $payment->payment_method);
        $this->assertEquals('CARD-AUTH-5544', $payment->transaction_id);
        $this->assertEquals('approved', $payment->status);
    }

    /**
     * Requirement 13: Fully paid recharge updates accounting correctly.
     */
    public function test_13_fully_paid_recharge_updates_accounting_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 30,
            'amount_received' => 600.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $recharge = Recharge::latest('id')->first();
        $this->assertEquals('paid', $recharge->payment_status);
        $this->assertTrue($recharge->is_paid);
        $this->assertEquals(0.00, (float) $recharge->remaining_due);

        // Bill created and settled
        $bill = Bill::where('customer_id', $this->customer->id)->latest('id')->first();
        $this->assertEquals('paid', $bill->status);
        $this->assertEquals(0.00, (float) $bill->due_amount);
    }

    /**
     * Requirement 14: Partial payment preserves correct remaining due.
     */
    public function test_14_partial_payment_preserves_correct_remaining_due(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 30,
            'amount_received' => 200.00, // Only 200 paid out of 600
            'payment_method' => 'cash',
            'payment_status' => 'partial',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $recharge = Recharge::latest('id')->first();
        $this->assertEquals('partial', $recharge->payment_status);
        $this->assertFalse($recharge->is_paid);
        $this->assertEquals(400.00, (float) $recharge->remaining_due);

        // Bill has partial status with 400.00 due
        $bill = Bill::where('customer_id', $this->customer->id)->latest('id')->first();
        $this->assertEquals('partial', $bill->status);
        $this->assertEquals(400.00, (float) $bill->due_amount);
    }

    /**
     * Requirement 15: Due/unpaid recharge does not create fake collected income.
     */
    public function test_15_due_unpaid_recharge_does_not_create_fake_collected_income(): void
    {
        $this->actingAs($this->superAdmin);

        $initialPaymentCount = Payment::count();

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 15,
            'amount_received' => 0.00,
            'payment_method' => 'cash',
            'payment_status' => 'due',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $recharge = Recharge::latest('id')->first();
        $this->assertEquals('due', $recharge->payment_status);
        $this->assertNull($recharge->payment_id);
        $this->assertEquals(0.00, (float) $recharge->amount_received);
        $this->assertEquals(300.00, (float) $recharge->remaining_due);

        // ZERO fake payment record was created
        $this->assertEquals($initialPaymentCount, Payment::count());

        // Full charge remains recorded as outstanding due on invoice
        $bill = Bill::where('customer_id', $this->customer->id)->latest('id')->first();
        $this->assertEquals('unpaid', $bill->status);
        $this->assertEquals(300.00, (float) $bill->due_amount);
    }

    /**
     * Requirement 16: Historical completed financial records cannot be silently overwritten.
     */
    public function test_16_historical_completed_financial_records_immutable(): void
    {
        $this->actingAs($this->superAdmin);

        // Commit a completed recharge
        $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 30,
            'amount_received' => 600.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        $recharge = Recharge::latest('id')->first();
        $payment = Payment::find($recharge->payment_id);

        $originalRechargeAmount = $recharge->actual_charge;
        $originalPaymentAmount = $payment->amount;

        // Verify there is NO direct update route for historical transactions
        $this->assertFalse(Route::has('admin.recharges.update'));
        $this->assertFalse(Route::has('admin.recharges.edit'));

        // Values remain immutable
        $this->assertEquals($originalRechargeAmount, $recharge->fresh()->actual_charge);
        $this->assertEquals($originalPaymentAmount, $payment->fresh()->amount);
    }

    /**
     * Requirement 17: Dashboard payment-method counts use real records.
     */
    public function test_17_dashboard_payment_method_counts_use_real_records(): void
    {
        $today = Carbon::now('Asia/Dhaka')->startOfDay();

        // Create genuine payment collections for today
        Payment::create([
            'payment_number' => 'PAY-REAL-BKASH-01',
            'customer_id' => $this->customer->id,
            'amount' => 500.00,
            'payment_method' => 'bkash',
            'payment_date' => $today,
            'status' => 'approved',
            'created_by' => $this->superAdmin->id,
        ]);

        Payment::create([
            'payment_number' => 'PAY-REAL-CARD-01',
            'customer_id' => $this->customer->id,
            'amount' => 1500.00,
            'payment_method' => 'card',
            'payment_date' => $today,
            'status' => 'approved',
            'created_by' => $this->superAdmin->id,
        ]);

        /** @var DashboardService $dashboardService */
        $dashboardService = app(DashboardService::class);
        $metrics = $dashboardService->getBillingMetrics();

        $pmToday = $metrics['payment_methods_today'];

        $this->assertEquals(1, $pmToday['bkash']['count']);
        $this->assertEquals(500.00, $pmToday['bkash']['amount']);
        $this->assertEquals(1, $pmToday['card']['count']);
        $this->assertEquals(1500.00, $pmToday['card']['amount']);
        $this->assertEquals(0, $pmToday['nagad']['count']);
        $this->assertEquals(0.00, $pmToday['nagad']['amount']);
    }

    /**
     * Requirement 18: Pending/rejected payments are not counted as collected income.
     */
    public function test_18_pending_and_rejected_payments_not_counted_as_income(): void
    {
        $today = Carbon::now('Asia/Dhaka')->startOfDay();

        // Rejected payment
        Payment::create([
            'payment_number' => 'PAY-REJ-01',
            'customer_id' => $this->customer->id,
            'amount' => 5000.00,
            'payment_method' => 'bkash',
            'payment_date' => $today,
            'status' => 'rejected',
            'created_by' => $this->superAdmin->id,
        ]);

        // Pending payment slip
        Payment::create([
            'payment_number' => 'PAY-PEND-01',
            'customer_id' => $this->customer->id,
            'amount' => 3000.00,
            'payment_method' => 'nagad',
            'payment_date' => $today,
            'status' => 'pending',
            'created_by' => $this->superAdmin->id,
        ]);

        /** @var DashboardService $dashboardService */
        $dashboardService = app(DashboardService::class);
        $metrics = $dashboardService->getBillingMetrics();

        $pmToday = $metrics['payment_methods_today'];

        // Must be zero collected income for both rejected and pending
        $this->assertEquals(0, $pmToday['bkash']['count']);
        $this->assertEquals(0.00, $pmToday['bkash']['amount']);
        $this->assertEquals(0, $pmToday['nagad']['count']);
        $this->assertEquals(0.00, $pmToday['nagad']['amount']);
    }

    /**
     * Requirement 19: Today's recharged customer count is correct.
     */
    public function test_19_today_recharged_customer_count_is_correct(): void
    {
        $this->actingAs($this->superAdmin);

        // Perform recharge for customer
        $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 15,
            'amount_received' => 300.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
        ]);

        /** @var DashboardService $dashboardService */
        $dashboardService = app(DashboardService::class);
        $metrics = $dashboardService->getBillingMetrics();

        $this->assertEquals(1, $metrics['today_recharged_customers']);
        $this->assertEquals(1, $metrics['today_total_recharges']);
        $this->assertEquals(300.00, $metrics['today_recharge_amount']);
    }

    /**
     * Requirement 20: Existing customer portal login still works.
     */
    public function test_20_customer_portal_login_still_works(): void
    {
        $response = $this->post(route('login'), [
            'login' => $this->customer->phone,
            'password' => 'Secret@Pass123',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($this->customerUser);
    }

    /**
     * Requirement 21: Existing live traffic graph still works.
     */
    public function test_21_existing_live_traffic_graph_still_works(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get(route('admin.network.subscriber-traffic.show', $this->customer));
        $response->assertOk();
        $response->assertJsonStructure(['success', 'download_bps', 'upload_bps']);
    }

    /**
     * Requirement 22: Existing monthly usage accounting still works.
     */
    public function test_22_existing_monthly_usage_accounting_still_works(): void
    {
        $today = Carbon::now('Asia/Dhaka')->startOfDay();

        CustomerDailyUsage::create([
            'customer_id' => $this->customer->id,
            'router_id' => $this->router->id,
            'usage_date' => $today,
            'download_bytes' => 1024 * 1024 * 500, // 500 MB
            'upload_bytes' => 1024 * 1024 * 100,   // 100 MB
            'total_bytes' => 1024 * 1024 * 600,
        ]);

        $this->actingAs($this->customerUser);
        $response = $this->get(route('customer.usage.index'));
        $response->assertOk();
    }

    /**
     * Requirement 23: Existing Remote Router Access still works.
     */
    public function test_23_existing_remote_router_access_still_works(): void
    {
        $this->router->update([
            'remote_management_url' => 'https://router.rongdhonu.net:8443',
        ]);

        $this->actingAs($this->superAdmin);
        $response = $this->get(route('admin.customers.show', $this->customer));
        $response->assertOk();
        $response->assertSee('Remote Router Access');
        $response->assertSee('https://router.rongdhonu.net:8443', false);
    }

    /**
     * Requirement 24: Existing ONU/OLT details still work.
     */
    public function test_24_existing_onu_olt_details_still_work(): void
    {
        $olt = Olt::create([
            'name' => 'Core-EPON-OLT',
            'ip_address' => '10.10.10.1',
            'management_port' => 23,
            'protocol' => 'snmp',
            'status' => 'online',
        ]);

        $onu = Onu::create([
            'name' => 'Test ONU',
            'olt_id' => $olt->id,
            'serial_number' => 'HWTC11223344',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'pon_port_name' => 'EPON0/1',
            'onu_index' => 1,
            'status' => 'online',
        ]);

        $this->customer->update([
            'olt_id' => $olt->id,
            'onu_id' => $onu->id,
        ]);

        $this->actingAs($this->superAdmin);
        $response = $this->get(route('admin.customers.show', $this->customer));
        $response->assertOk();
        $response->assertSee('HWTC11223344');
    }

    /**
     * Requirement 25: EN/Bangla labels render correctly without raw translation keys.
     */
    public function test_25_en_and_bangla_labels_render_correctly(): void
    {
        $this->actingAs($this->superAdmin);

        // English recharge page
        app()->setLocale('en');
        $resEn = $this->get(route('admin.recharges.create'));
        $resEn->assertOk();
        $resEn->assertDontSee('recharge.recharge_service_config');
        $resEn->assertDontSee('recharge.payment_status');

        // Bangla recharge page
        app()->setLocale('bn');
        $resBn = $this->get(route('admin.recharges.create'));
        $resBn->assertOk();
        $resBn->assertDontSee('recharge.recharge_service_config');
        $resBn->assertDontSee('recharge.payment_status');

        // Reset to en
        app()->setLocale('en');
    }

    /**
     * Requirement 26: Dark/Light theme remains functional.
     */
    public function test_26_dark_light_theme_remains_functional(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get(route('admin.recharges.create'));
        $response->assertOk();

        // Check CSS variables for theme resilience
        $response->assertSee('var(--text-main)', false);
        $response->assertSee('var(--border-subtle)', false);
    }
}
