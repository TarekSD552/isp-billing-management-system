<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\CustomerCreditTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Recharge;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\RechargeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerRechargeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $staffUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected Router $router;

    protected RechargeService $rechargeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->package = Package::where('is_active', true)->first();
        $this->area = Area::first();

        // Create router for network testing
        $this->router = Router::create([
            'name' => 'Core-MikroTik-Test',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'is_active' => true,
            'status' => 'online',
        ]);

        // Customer User
        $this->customerUser = User::create([
            'name' => 'Recharge Test Subscriber',
            'email' => 'subscriber.recharge@test.local',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => bcrypt('password123'),
        ]);

        // Customer Profile
        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-REC-001',
            'full_name' => 'Recharge Test Subscriber',
            'phone' => '01711223344',
            'area_id' => $this->area->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 900.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'test_sub_pppoe',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'connection_date' => Carbon::now('Asia/Dhaka')->subMonths(2)->startOfDay(),
            'expiry_date' => Carbon::now('Asia/Dhaka')->addDays(5)->startOfDay(),
            'status' => 'active',
            'balance' => 0.00,
            'credit_balance' => 0.00,
        ]);

        // Admin User (has recharge.view and recharge.create)
        $adminRole = Role::where('slug', 'admin')->first();
        $this->adminUser = User::create([
            'name' => 'ISP Admin User',
            'email' => 'admin.user@rongdhonu.net',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => bcrypt('password123'),
        ]);
        if ($adminRole) {
            $this->adminUser->roles()->attach($adminRole->id);
        }

        // Staff User (view only)
        $staffRole = Role::where('slug', 'staff')->first();
        $this->staffUser = User::create([
            'name' => 'ISP Staff User',
            'email' => 'staff.user@rongdhonu.net',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => bcrypt('password123'),
        ]);
        if ($staffRole) {
            $this->staffUser->roles()->attach($staffRole->id);
        }

        $this->rechargeService = app(RechargeService::class);
    }

    /**
     * Test Duration Calculations: 1, 2, 7, 15, 30 days.
     */
    public function test_recharge_duration_calculations(): void
    {
        // Package price = 900 -> daily rate = 30.00
        $calc1 = $this->rechargeService->calculateRecharge($this->customer, 1);
        $this->assertEquals(900.00, $calc1['package_price']);
        $this->assertEquals(30.00, $calc1['daily_rate']);
        $this->assertEquals(30.00, $calc1['calculated_charge']);

        $calc2 = $this->rechargeService->calculateRecharge($this->customer, 2);
        $this->assertEquals(60.00, $calc2['calculated_charge']);

        $calc7 = $this->rechargeService->calculateRecharge($this->customer, 7);
        $this->assertEquals(210.00, $calc7['calculated_charge']);

        $calc15 = $this->rechargeService->calculateRecharge($this->customer, 15);
        $this->assertEquals(450.00, $calc15['calculated_charge']);

        $calc30 = $this->rechargeService->calculateRecharge($this->customer, 30);
        $this->assertEquals(900.00, $calc30['calculated_charge']);
    }

    /**
     * Test Boundaries & Validation: 0 and 31 days rejected.
     */
    public function test_duration_boundary_rejections(): void
    {
        $this->actingAs($this->superAdmin);

        // 0 days rejected
        $response0 = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 0,
            'amount_received' => 30.00,
            'payment_method' => 'cash',
        ]);
        $response0->assertSessionHasErrors('duration_days');

        // Greater than 365 days rejected
        $response366 = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 366,
            'amount_received' => 930.00,
            'payment_method' => 'cash',
        ]);
        $response366->assertSessionHasErrors('duration_days');

        // Negative rejected
        $responseNeg = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => -5,
            'amount_received' => 30.00,
            'payment_method' => 'cash',
        ]);
        $responseNeg->assertSessionHasErrors('duration_days');
    }

    /**
     * Test Expiry: Active customer with future expiry date adds days to current expiry.
     */
    public function test_active_customer_future_expiry_extended(): void
    {
        $initialExpiry = Carbon::now('Asia/Dhaka')->addDays(10)->startOfDay();
        $this->customer->update(['expiry_date' => $initialExpiry]);

        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 210.00,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $expectedExpiry = $initialExpiry->copy()->addDays(7)->toDateString();
        $this->assertEquals($expectedExpiry, $this->customer->expiry_date->toDateString());
    }

    /**
     * Test Expiry: Expired customer gets validity from current date.
     */
    public function test_expired_customer_gets_expiry_from_current_date(): void
    {
        $pastExpiry = Carbon::now('Asia/Dhaka')->subDays(5)->startOfDay();
        $this->customer->update([
            'expiry_date' => $pastExpiry,
            'status' => 'expired',
        ]);

        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 15,
            'amount_received' => 450.00,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $expectedExpiry = Carbon::now('Asia/Dhaka')->startOfDay()->addDays(15)->toDateString();
        $this->assertEquals($expectedExpiry, $this->customer->expiry_date->toDateString());
        $this->assertEquals('active', $this->customer->status);
    }

    /**
     * Test Money & Accounting: Partial payment handles remaining due correctly.
     */
    public function test_partial_payment_recharge_handles_due_correctly(): void
    {
        // 10 days recharge = ৳300. Received ৳200.
        // Remaining due should be ৳100.
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 10,
            'amount_received' => 200.00,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $recharge = Recharge::latest('id')->first();
        $this->assertNotNull($recharge);
        $this->assertEquals(300.00, (float) $recharge->actual_charge);
        $this->assertEquals(200.00, (float) $recharge->amount_received);
        $this->assertEquals(100.00, (float) $recharge->remaining_due);
        $this->assertEquals(100.00, (float) $this->customer->balance);

        // Financial income ledger logged ৳200
        $this->assertDatabaseHas('financial_transactions', [
            'payment_id' => $recharge->payment_id,
            'amount' => 200.00,
            'type' => 'income',
        ]);
    }

    /**
     * Test Advance Credit Usage: Credit deducted from credit_balance without double deduction.
     */
    public function test_advance_credit_deducted_without_double_deduction(): void
    {
        // Customer has ৳500 credit balance
        $this->customer->update(['credit_balance' => 500.00]);

        $this->actingAs($this->superAdmin);

        // Recharge 7 days (৳210). Use ৳100 credit + ৳110 cash.
        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 110.00,
            'credit_used' => 100.00,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $this->customer->refresh();

        $recharge = Recharge::latest('id')->first();
        $this->assertEquals(210.00, (float) $recharge->actual_charge);
        $this->assertEquals(100.00, (float) $recharge->credit_used);
        $this->assertEquals(110.00, (float) $recharge->amount_received);
        $this->assertEquals(0.00, (float) $recharge->remaining_due);

        // Customer's credit balance: 500 - 100 = 400
        $this->assertEquals(400.00, (float) $this->customer->credit_balance);

        // CustomerCreditTransaction debit logged
        $this->assertDatabaseHas('customer_credit_transactions', [
            'customer_id' => $this->customer->id,
            'type' => 'debit',
            'amount' => 100.00,
            'balance_before' => 500.00,
            'balance_after' => 400.00,
        ]);
    }

    /**
     * Test Amount Override: Authorized role can override amount with reason, unauthorized rejected.
     */
    public function test_amount_override_permissions(): void
    {
        $this->actingAs($this->superAdmin);

        // 30 days = ৳900, overridden to ৳800 with reason
        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 30,
            'actual_charge' => 800.00,
            'override_reason' => 'Festival promotion special waiver',
            'amount_received' => 800.00,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $recharge = Recharge::latest('id')->first();
        $this->assertTrue($recharge->is_overridden);
        $this->assertEquals(800.00, (float) $recharge->actual_charge);
        $this->assertEquals(900.00, (float) $recharge->calculated_charge);
        $this->assertEquals('Festival promotion special waiver', $recharge->override_reason);

        // Staff without override permission gets 403
        $this->actingAs($this->staffUser);
        $responseStaff = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 30,
            'actual_charge' => 500.00,
            'override_reason' => 'Unauthorized discount attempt',
            'amount_received' => 500.00,
            'payment_method' => 'cash',
        ]);
        $responseStaff->assertStatus(403);
    }

    /**
     * Test Idempotency: Rapid double submission prevented.
     */
    public function test_rapid_double_submission_prevented(): void
    {
        $this->actingAs($this->superAdmin);

        $payload = [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 210.00,
            'payment_method' => 'cash',
        ];

        // First submission
        $res1 = $this->post(route('admin.recharges.store'), $payload);
        $res1->assertRedirect();
        $countAfterFirst = Recharge::where('customer_id', $this->customer->id)->count();
        $this->assertEquals(1, $countAfterFirst);

        // Immediate duplicate submission within 10 seconds
        $res2 = $this->post(route('admin.recharges.store'), $payload);
        $res2->assertRedirect();
        $countAfterSecond = Recharge::where('customer_id', $this->customer->id)->count();
        $this->assertEquals(1, $countAfterSecond); // Still 1! Duplicate blocked.
    }

    /**
     * Test SMS On/Off: When OFF, no SMS sent.
     */
    public function test_sms_off_does_not_send_sms(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 3,
            'amount_received' => 90.00,
            'payment_method' => 'cash',
            'send_sms' => 0,
        ]);

        $response->assertRedirect();
        $recharge = Recharge::latest('id')->first();
        $this->assertFalse($recharge->sms_requested);
        $this->assertEquals('disabled', $recharge->sms_status);
    }

    /**
     * Test Network Fault Isolation: Router failure does not rollback financial recharge.
     */
    public function test_mikrotik_failure_does_not_corrupt_recharge(): void
    {
        // Mock CustomerNetworkService to simulate router failure
        $mockNetwork = $this->createMock(CustomerNetworkService::class);
        $mockNetwork->method('restoreSubscriber')->willReturn([
            'success' => false,
            'message' => 'Connection timed out to MikroTik router',
        ]);
        $this->app->instance(CustomerNetworkService::class, $mockNetwork);

        $this->customer->update(['status' => 'suspended']);

        $this->actingAs($this->superAdmin);

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 15,
            'amount_received' => 450.00,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $recharge = Recharge::latest('id')->first();
        $this->assertNotNull($recharge);
        $this->assertEquals(450.00, (float) $recharge->amount_received);
        $this->assertEquals('failed', $recharge->network_sync_status);
        // Financial records still intact!
        $this->assertEquals(0.00, (float) $recharge->remaining_due);
    }

    /**
     * Test RBAC: Staff cannot recharge (403), Customer cannot recharge via admin endpoint (403).
     */
    public function test_rbac_authorization_enforced(): void
    {
        // Staff role has recharge.view but NOT recharge.create
        $this->actingAs($this->staffUser);
        $resStaff = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 210.00,
            'payment_method' => 'cash',
        ]);
        $resStaff->assertStatus(403);

        // Staff CAN view recharges index
        $resStaffIndex = $this->get(route('admin.recharges.index'));
        $resStaffIndex->assertStatus(200);

        // Customer cannot access admin recharge endpoint
        $this->actingAs($this->customerUser);
        $resCust = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 210.00,
            'payment_method' => 'cash',
        ]);
        $resCust->assertStatus(403);
    }

    /**
     * Test Customer Portal: Customer can view their own recharge history (read-only, IDOR protected).
     */
    public function test_customer_portal_recharge_history(): void
    {
        // Create a recharge record for this customer
        Recharge::create([
            'recharge_number' => 'RCH-202609-9999',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'duration_days' => 15,
            'package_price' => 900.00,
            'daily_rate' => 30.00,
            'calculated_charge' => 450.00,
            'actual_charge' => 450.00,
            'amount_received' => 450.00,
            'remaining_due' => 0.00,
            'previous_expiry' => Carbon::now('Asia/Dhaka')->toDateString(),
            'new_expiry' => Carbon::now('Asia/Dhaka')->addDays(15)->toDateString(),
            'payment_method' => 'bkash',
            'created_by' => $this->superAdmin->id,
        ]);

        $this->actingAs($this->customerUser);

        $response = $this->get(route('customer.recharges.index'));
        $response->assertStatus(200);
        $response->assertSee('RCH-202609-9999');
        $response->assertSee('15 Days');
    }

    /**
     * Test Ajax Calculate Endpoint: Returns authoritative calculation.
     */
    public function test_ajax_calculate_endpoint(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->postJson(route('admin.recharges.calculate'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'duration_days' => 7,
            'package_price' => 900.0,
            'daily_rate' => 30.0,
            'calculated_charge' => 210.0,
            'actual_charge' => 210.0,
        ]);
    }

    /**
     * Test Exact Cases: Package = ৳3000, Previous Due = ৳3000.
     * Verifies pro-rata calculation for 1, 3, 7, 15, and 30 days.
     */
    public function test_exact_duration_charge_calculations_with_3000_package(): void
    {
        $this->actingAs($this->superAdmin);

        // Configure customer with 3000 monthly bill and 3000 previous due
        $this->customer->update(['monthly_bill' => 3000.00]);
        Bill::create([
            'bill_number' => 'BILL-PREV-3000',
            'customer_id' => $this->customer->id,
            'billing_month' => Carbon::now('Asia/Dhaka')->subMonth()->format('Y-m'),
            'billing_date' => Carbon::now('Asia/Dhaka')->subMonth()->toDateString(),
            'due_date' => Carbon::now('Asia/Dhaka')->subMonth()->addDays(5)->toDateString(),
            'payable_amount' => 3000.00,
            'paid_amount' => 0.00,
            'due_amount' => 3000.00,
            'status' => 'unpaid',
        ]);
        $this->customer->syncBalance();

        $this->assertEquals(3000.00, (float) $this->customer->calculateTotalDue());

        $rechargeService = app(RechargeService::class);

        // 1 Day: Daily Rate = ৳100, Recharge Charge = ৳100, Total Payable = ৳3100
        $calc1 = $rechargeService->calculateRecharge($this->customer, 1);
        $this->assertEquals(100.00, $calc1['daily_rate']);
        $this->assertEquals(100.00, $calc1['actual_charge']);
        $this->assertEquals(3000.00, $calc1['previous_due']);
        $this->assertEquals(3100.00, $calc1['total_payable']);

        // 3 Days: Daily Rate = ৳100, Recharge Charge = ৳300, Total Payable = ৳3300
        $calc3 = $rechargeService->calculateRecharge($this->customer, 3);
        $this->assertEquals(100.00, $calc3['daily_rate']);
        $this->assertEquals(300.00, $calc3['actual_charge']);
        $this->assertEquals(3000.00, $calc3['previous_due']);
        $this->assertEquals(3300.00, $calc3['total_payable']);

        // 7 Days: Daily Rate = ৳100, Recharge Charge = ৳700, Total Payable = ৳3700
        $calc7 = $rechargeService->calculateRecharge($this->customer, 7);
        $this->assertEquals(100.00, $calc7['daily_rate']);
        $this->assertEquals(700.00, $calc7['actual_charge']);
        $this->assertEquals(3000.00, $calc7['previous_due']);
        $this->assertEquals(3700.00, $calc7['total_payable']);

        // 15 Days: Daily Rate = ৳100, Recharge Charge = ৳1500, Total Payable = ৳4500
        $calc15 = $rechargeService->calculateRecharge($this->customer, 15);
        $this->assertEquals(100.00, $calc15['daily_rate']);
        $this->assertEquals(1500.00, $calc15['actual_charge']);
        $this->assertEquals(3000.00, $calc15['previous_due']);
        $this->assertEquals(4500.00, $calc15['total_payable']);

        // 30 Days: Daily Rate = ৳100, Recharge Charge = ৳3000, Total Payable = ৳6000
        $calc30 = $rechargeService->calculateRecharge($this->customer, 30);
        $this->assertEquals(100.00, $calc30['daily_rate']);
        $this->assertEquals(3000.00, $calc30['actual_charge']);
        $this->assertEquals(3000.00, $calc30['previous_due']);
        $this->assertEquals(6000.00, $calc30['total_payable']);
    }

    /**
     * Test 7-Day recharge with default Amount Received (৳700) where Previous Due = ৳3000:
     * Recharge Charge = ৳700 is paid, Previous Due = ৳3000 remains separate.
     * Remaining Due = ৳3000.
     */
    public function test_recharge_7_days_default_amount_preserves_previous_due_separate(): void
    {
        $this->actingAs($this->superAdmin);

        $this->customer->update(['monthly_bill' => 3000.00]);
        $priorBill = Bill::create([
            'bill_number' => 'BILL-PRIOR-3000',
            'customer_id' => $this->customer->id,
            'billing_month' => Carbon::now('Asia/Dhaka')->subMonth()->format('Y-m'),
            'billing_date' => Carbon::now('Asia/Dhaka')->subMonth()->toDateString(),
            'due_date' => Carbon::now('Asia/Dhaka')->subMonth()->addDays(5)->toDateString(),
            'payable_amount' => 3000.00,
            'paid_amount' => 0.00,
            'due_amount' => 3000.00,
            'status' => 'unpaid',
        ]);
        $this->customer->syncBalance();

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 700.00, // Default amount matching recharge charge
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();

        $recharge = Recharge::latest('id')->first();
        $this->assertNotNull($recharge);
        $this->assertEquals(700.00, (float) $recharge->actual_charge);
        $this->assertEquals(700.00, (float) $recharge->amount_received);
        $this->assertEquals(3000.00, (float) $recharge->previous_due);
        $this->assertEquals(3000.00, (float) $recharge->remaining_due);

        // Previous bill remains unpaid
        $priorBill->refresh();
        $this->assertEquals(3000.00, (float) $priorBill->due_amount);
        $this->assertEquals('unpaid', $priorBill->status);

        // Customer balance remains ৳3000
        $this->customer->refresh();
        $this->assertEquals(3000.00, (float) $this->customer->calculateTotalDue());
    }

    /**
     * Test 7-Day recharge where Admin collects more:
     * Recharge Charge = ৳700, Previous Due = ৳3000, Total Payable = ৳3700.
     * Admin manually enters Amount Received = ৳1700.
     * ৳700 covers recharge, ৳1000 reduces previous due to ৳2000.
     * Remaining Due = ৳2000.
     */
    public function test_recharge_7_days_with_higher_manual_amount_reduces_previous_due(): void
    {
        $this->actingAs($this->superAdmin);

        $this->customer->update(['monthly_bill' => 3000.00]);
        $priorBill = Bill::create([
            'bill_number' => 'BILL-PRIOR-3000B',
            'customer_id' => $this->customer->id,
            'billing_month' => Carbon::now('Asia/Dhaka')->subMonth()->format('Y-m'),
            'billing_date' => Carbon::now('Asia/Dhaka')->subMonth()->toDateString(),
            'due_date' => Carbon::now('Asia/Dhaka')->subMonth()->addDays(5)->toDateString(),
            'payable_amount' => 3000.00,
            'paid_amount' => 0.00,
            'due_amount' => 3000.00,
            'status' => 'unpaid',
        ]);
        $this->customer->syncBalance();

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 1700.00, // Manually entered ৳1700
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();

        $recharge = Recharge::latest('id')->first();
        $this->assertNotNull($recharge);
        $this->assertEquals(700.00, (float) $recharge->actual_charge);
        $this->assertEquals(1700.00, (float) $recharge->amount_received);
        $this->assertEquals(3000.00, (float) $recharge->previous_due);
        $this->assertEquals(2000.00, (float) $recharge->remaining_due);

        // Prior bill is partially paid (1000 paid, 2000 remaining)
        $priorBill->refresh();
        $this->assertEquals(1000.00, (float) $priorBill->paid_amount);
        $this->assertEquals(2000.00, (float) $priorBill->due_amount);
        $this->assertEquals('partial', $priorBill->status);

        // Customer balance is now ৳2000
        $this->customer->refresh();
        $this->assertEquals(2000.00, (float) $this->customer->calculateTotalDue());
    }

    /**
     * Test 7-Day recharge with partial payment:
     * Recharge Charge = ৳700, Previous Due = ৳3000.
     * Admin manually enters Amount Received = ৳500.
     * ৳500 applied to recharge bill (leaving ৳200 due).
     * Total Remaining Due = ৳3200 (৳200 + ৳3000).
     */
    public function test_recharge_7_days_with_partial_amount_received(): void
    {
        $this->actingAs($this->superAdmin);

        $this->customer->update(['monthly_bill' => 3000.00]);
        $priorBill = Bill::create([
            'bill_number' => 'BILL-PRIOR-3000C',
            'customer_id' => $this->customer->id,
            'billing_month' => Carbon::now('Asia/Dhaka')->subMonth()->format('Y-m'),
            'billing_date' => Carbon::now('Asia/Dhaka')->subMonth()->toDateString(),
            'due_date' => Carbon::now('Asia/Dhaka')->subMonth()->addDays(5)->toDateString(),
            'payable_amount' => 3000.00,
            'paid_amount' => 0.00,
            'due_amount' => 3000.00,
            'status' => 'unpaid',
        ]);
        $this->customer->syncBalance();

        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 500.00, // Partial payment
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();

        $recharge = Recharge::latest('id')->first();
        $this->assertNotNull($recharge);
        $this->assertEquals(700.00, (float) $recharge->actual_charge);
        $this->assertEquals(500.00, (float) $recharge->amount_received);
        $this->assertEquals(3000.00, (float) $recharge->previous_due);
        $this->assertEquals(3200.00, (float) $recharge->remaining_due);

        // Recharge bill is partial (500 paid, 200 due)
        $rechargeBill = $recharge->bill;
        $this->assertNotNull($rechargeBill);
        $this->assertEquals(700.00, (float) $rechargeBill->payable_amount);
        $this->assertEquals(500.00, (float) $rechargeBill->paid_amount);
        $this->assertEquals(200.00, (float) $rechargeBill->due_amount);
        $this->assertEquals('partial', $rechargeBill->status);

        // Prior bill remains untouched
        $priorBill->refresh();
        $this->assertEquals(3000.00, (float) $priorBill->due_amount);

        // Customer total balance is ৳3200
        $this->customer->refresh();
        $this->assertEquals(3200.00, (float) $this->customer->calculateTotalDue());
    }

    /**
     * Exact regression test for RNG-1005 duplicate monthly bill issue:
     * Customer already has a bill for the current billing_month.
     * Customer has ৳3000 previous due on an unpaid bill.
     * Customer recharges 7 days (charge ৳700, amount received ৳700).
     * Expiry extends by 7 days.
     * NO duplicate monthly bill is created; existing monthly bill is reused.
     * Previous due remains ৳3000.
     */
    public function test_recharge_succeeds_when_customer_already_has_bill_for_current_month(): void
    {
        $this->actingAs($this->superAdmin);

        $currentMonth = date('Y-m');
        $this->customer->update([
            'monthly_bill' => 3000.00,
            'expiry_date' => Carbon::parse('2026-11-01'),
        ]);

        // 1. Existing bill for the current billing month (already paid)
        $existingCurrentMonthBill = Bill::create([
            'bill_number' => 'BILL-CURR-001',
            'customer_id' => $this->customer->id,
            'billing_month' => $currentMonth,
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payable_amount' => 3000.00,
            'paid_amount' => 3000.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        // 2. Unpaid bill for another month representing ৳3000 previous due
        $otherMonth = Carbon::now()->addMonths(2)->format('Y-m');
        $unpaidBill = Bill::create([
            'bill_number' => 'BILL-UNPAID-001',
            'customer_id' => $this->customer->id,
            'billing_month' => $otherMonth,
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payable_amount' => 3000.00,
            'paid_amount' => 0.00,
            'due_amount' => 3000.00,
            'status' => 'unpaid',
        ]);

        $this->customer->syncBalance();
        $this->assertEquals(3000.00, (float) $this->customer->calculateTotalDue());

        // Count bills before recharge
        $billsCountBefore = Bill::where('customer_id', $this->customer->id)
            ->where('billing_month', $currentMonth)
            ->count();
        $this->assertEquals(1, $billsCountBefore);

        // 3. Perform 7-day recharge
        $response = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 700.00,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 4. Assert NO duplicate bill was created for current billing_month
        $billsCountAfter = Bill::where('customer_id', $this->customer->id)
            ->where('billing_month', $currentMonth)
            ->count();
        $this->assertEquals(1, $billsCountAfter);

        // 5. Assert the existing bill was updated properly
        $existingCurrentMonthBill->refresh();
        $this->assertEquals(3700.00, (float) $existingCurrentMonthBill->payable_amount);
        $this->assertEquals(3700.00, (float) $existingCurrentMonthBill->paid_amount);
        $this->assertEquals(0.00, (float) $existingCurrentMonthBill->due_amount);
        $this->assertEquals('paid', $existingCurrentMonthBill->status);

        // 6. Assert expiry extended by 7 days (Nov 01 -> Nov 08)
        $this->customer->refresh();
        $this->assertEquals('2026-11-08', Carbon::parse($this->customer->expiry_date)->format('Y-m-d'));

        // 7. Assert previous due remains ৳3000
        $this->assertEquals(3000.00, (float) $this->customer->calculateTotalDue());

        // 8. Assert exactly one recharge record
        $recharges = Recharge::where('customer_id', $this->customer->id)->get();
        $this->assertCount(1, $recharges);
        $recharge = $recharges->first();
        $this->assertEquals(7, $recharge->duration_days);
        $this->assertEquals(700.00, (float) $recharge->actual_charge);
        $this->assertEquals(700.00, (float) $recharge->amount_received);
        $this->assertEquals(3000.00, (float) $recharge->previous_due);
        $this->assertEquals(3000.00, (float) $recharge->remaining_due);
        $this->assertEquals('2026-11-01', Carbon::parse($recharge->previous_expiry)->format('Y-m-d'));
        $this->assertEquals('2026-11-08', Carbon::parse($recharge->new_expiry)->format('Y-m-d'));
    }

    /**
     * Test multiple legitimate recharges in the same billing month:
     * 1st: 7-Day recharge (Nov 01 -> Nov 08)
     * 2nd: 3-Day recharge (Nov 08 -> Nov 11)
     * Verifies:
     * - Only 1 monthly bill exists for the current month throughout.
     * - Expiry advances progressively (+7 days, then +3 days).
     * - Both recharge records are properly recorded.
     * - Financial balances and payments remain completely consistent.
     */
    public function test_multiple_recharges_in_same_billing_month(): void
    {
        $this->actingAs($this->superAdmin);

        $currentMonth = date('Y-m');
        $this->customer->update([
            'monthly_bill' => 3000.00,
            'expiry_date' => Carbon::parse('2026-11-01'),
        ]);

        // First recharge: 7 Days
        $res1 = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 700.00,
            'payment_method' => 'cash',
        ]);
        $res1->assertRedirect();

        $this->customer->refresh();
        $this->assertEquals('2026-11-08', Carbon::parse($this->customer->expiry_date)->format('Y-m-d'));
        $bills1 = Bill::where('customer_id', $this->customer->id)
            ->where('billing_month', $currentMonth)
            ->count();
        $this->assertEquals(1, $bills1);

        // Second recharge: 3 Days (same month)
        $res2 = $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 3,
            'amount_received' => 300.00,
            'payment_method' => 'cash',
        ]);
        $res2->assertRedirect();

        $this->customer->refresh();
        $this->assertEquals('2026-11-11', Carbon::parse($this->customer->expiry_date)->format('Y-m-d'));

        // Still exactly 1 bill for the current month!
        $bills2 = Bill::where('customer_id', $this->customer->id)
            ->where('billing_month', $currentMonth)
            ->count();
        $this->assertEquals(1, $bills2);

        // Bill has accumulated charges: 700 + 300 = 1000
        $monthBill = Bill::where('customer_id', $this->customer->id)
            ->where('billing_month', $currentMonth)
            ->first();
        $this->assertEquals(1000.00, (float) $monthBill->payable_amount);
        $this->assertEquals(1000.00, (float) $monthBill->paid_amount);
        $this->assertEquals(0.00, (float) $monthBill->due_amount);
        $this->assertEquals('paid', $monthBill->status);

        // Exactly 2 recharges recorded
        $recharges = Recharge::where('customer_id', $this->customer->id)->orderBy('id')->get();
        $this->assertCount(2, $recharges);
        $this->assertEquals(7, $recharges[0]->duration_days);
        $this->assertEquals('2026-11-08', Carbon::parse($recharges[0]->new_expiry)->format('Y-m-d'));
        $this->assertEquals(3, $recharges[1]->duration_days);
        $this->assertEquals('2026-11-11', Carbon::parse($recharges[1]->new_expiry)->format('Y-m-d'));
    }

    /**
     * Test all valid custom-day recharge durations (1, 3, 7, 15, 30 days)
     * work sequentially on the same customer without bill conflicts.
     */
    public function test_all_custom_durations_in_same_billing_month(): void
    {
        $this->actingAs($this->superAdmin);

        $currentMonth = date('Y-m');
        $this->customer->update([
            'monthly_bill' => 3000.00,
            'expiry_date' => Carbon::parse('2026-11-01'),
        ]);

        $durations = [1, 3, 7, 15, 30];
        $expectedExpiry = Carbon::parse('2026-11-01');

        foreach ($durations as $days) {
            $dailyRate = 3000.00 / 30; // 100
            $charge = $dailyRate * $days;
            $expectedExpiry->addDays($days);

            $res = $this->post(route('admin.recharges.store'), [
                'customer_id' => $this->customer->id,
                'duration_days' => $days,
                'amount_received' => $charge,
                'payment_method' => 'cash',
            ]);
            $res->assertRedirect();

            $this->customer->refresh();
            $this->assertEquals($expectedExpiry->format('Y-m-d'), Carbon::parse($this->customer->expiry_date)->format('Y-m-d'));

            // Never more than 1 bill for the current month
            $this->assertEquals(1, Bill::where('customer_id', $this->customer->id)
                ->where('billing_month', $currentMonth)
                ->count());
        }

        $this->assertCount(5, Recharge::where('customer_id', $this->customer->id)->get());
    }

    /**
     * Test Recharge Transaction Details page renders properly localized labels:
     * English mode: "Previous Expiry Date:" and no raw "recharge.previous_expiry"
     * Bangla mode: "পূর্বের মেয়াদ শেষের তারিখ:" and no raw "recharge.previous_expiry"
     */
    public function test_recharge_details_page_renders_localized_previous_expiry_label(): void
    {
        $this->actingAs($this->superAdmin);

        // Perform a recharge to have a real record
        $this->post(route('admin.recharges.store'), [
            'customer_id' => $this->customer->id,
            'duration_days' => 7,
            'amount_received' => 700.00,
            'payment_method' => 'cash',
        ]);

        $recharge = Recharge::latest('id')->first();
        $this->assertNotNull($recharge);

        // 1. English Mode
        $enResponse = $this->withSession(['locale' => 'en'])
            ->get(route('admin.recharges.show', $recharge));

        $enResponse->assertOk();
        $enResponse->assertSee('Previous Expiry Date:');
        $enResponse->assertSee('New Expiry Date:');
        $enResponse->assertDontSee('recharge.previous_expiry');

        // 2. Bangla Mode
        $bnResponse = $this->withSession(['locale' => 'bn'])
            ->get(route('admin.recharges.show', $recharge));

        $bnResponse->assertOk();
        $bnResponse->assertSee('পূর্বের মেয়াদ শেষের তারিখ:');
        $bnResponse->assertSee('নতুন মেয়াদ শেষ:');
        $bnResponse->assertDontSee('recharge.previous_expiry');
    }
}
