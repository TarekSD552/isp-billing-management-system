<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\RouterProfileMapping;
use App\Models\User;
use App\Services\Billing\SubscriptionDateService;
use App\Services\BillingService;
use App\Services\MikroTik\ProfileMappingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class BillingSubscriptionDatePolicyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Area $area;

    protected Package $monthlyPackage30;

    protected Package $prepaidPackage30;

    protected BillingService $billingService;

    protected SubscriptionDateService $subscriptionDateService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();

        // 30-day monthly package
        $this->monthlyPackage30 = Package::create([
            'name' => '100 Mbps Package',
            'speed_mbps' => 100,
            'upload_speed_mbps' => 100,
            'price' => 3000.00,
            'mikrotik_profile' => '100mbps',
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'is_active' => true,
        ]);

        // 30-day prepaid package
        $this->prepaidPackage30 = Package::create([
            'name' => 'Prepaid 30 Days',
            'speed_mbps' => 50,
            'upload_speed_mbps' => 50,
            'price' => 1500.00,
            'mikrotik_profile' => '50mbps',
            'billing_type' => 'prepaid',
            'validity_days' => 30,
            'is_active' => true,
        ]);

        $this->billingService = app(BillingService::class);
        $this->subscriptionDateService = app(SubscriptionDateService::class);
    }

    /**
     * 1. New subscriber + valid connection date.
     */
    public function test_new_subscriber_with_valid_connection_date(): void
    {
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-001',
            'full_name' => 'Test Subscriber 1',
            'phone' => '01711000001',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser001',
            'billing_cycle_day' => 1,
            'connection_date' => $connDate,
            'expiry_date' => $connDate->copy()->addDays(30),
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $this->assertEquals('2026-09-24', $customer->connection_date->toDateString());
        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());
        $this->assertTrue($customer->isExpiryValid());
        $this->assertNotNull($customer->safe_expiry_date);
    }

    /**
     * 2. 30-day validity calculation.
     */
    public function test_30_day_validity_calculation(): void
    {
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-002',
            'full_name' => 'Test Subscriber 2',
            'phone' => '01711000002',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser002',
            'billing_cycle_day' => 1,
            'connection_date' => $connDate,
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $calculatedExpiry = $this->subscriptionDateService->calculateInitialExpiry($customer, $this->monthlyPackage30, $connDate);
        $this->assertEquals('2026-10-24', $calculatedExpiry->toDateString());
        $this->assertNotEquals('2026-09-13', $calculatedExpiry->toDateString());
    }

    /**
     * 3. Fixed monthly billing cycle (Day 1).
     */
    public function test_fixed_monthly_billing_cycle_dates(): void
    {
        $month = Carbon::parse('2026-09-01', 'Asia/Dhaka');
        $dates = $this->subscriptionDateService->calculateBillDates(1, $month, 3);

        $this->assertEquals('2026-09-01', $dates['billing_date']);
        $this->assertEquals('2026-09-10', $dates['due_date']);
        $this->assertEquals('2026-09-13', $dates['grace_cutoff_date']);
        $this->assertEquals('2026-09-01', $dates['period_start']);
        $this->assertEquals('2026-09-30', $dates['period_end']);
    }

    /**
     * 4. Expiry must not incorrectly precede activation/connection date.
     */
    public function test_expiry_must_not_precede_connection_date(): void
    {
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-004',
            'full_name' => 'Test Subscriber 4',
            'phone' => '01711000004',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser004',
            'billing_cycle_day' => 1,
            'connection_date' => $connDate,
            'expiry_date' => '2026-09-13', // Stale/corrupted date
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $this->assertFalse($customer->isExpiryValid());
        $this->assertNull($customer->safe_expiry_date);

        // Run repair
        $repaired = $this->subscriptionDateService->repairInconsistentCustomerDates();
        $this->assertCount(1, $repaired);
        $customer->refresh();

        $this->assertTrue($customer->isExpiryValid());
        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());
        $this->assertGreaterThanOrEqual($customer->connection_date->toDateString(), $customer->expiry_date->toDateString());
    }

    /**
     * 5. Full invoice payment updates expiry idempotently.
     */
    public function test_full_invoice_payment_updates_expiry_idempotently(): void
    {
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-005',
            'full_name' => 'Test Subscriber 5',
            'phone' => '01711000005',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser005',
            'billing_cycle_day' => 1,
            'connection_date' => $connDate,
            'expiry_date' => '2026-09-13', // Corrupted
            'status' => 'active',
            'balance' => 3000.00,
            'created_by' => $this->admin->id,
        ]);

        $bill = Bill::create([
            'bill_number' => 'BILL-202609-0099',
            'customer_id' => $customer->id,
            'package_id' => $this->monthlyPackage30->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'expiry_date' => '2026-09-13',
            'payable_amount' => 3000.00,
            'due_amount' => 3000.00,
            'status' => 'unpaid',
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'bill_id' => $bill->id,
            'amount' => 3000.00,
            'payment_method' => 'cash',
            'payment_date' => $connDate->toDateString(),
            'billing_month' => '2026-09',
            'status' => 'pending',
            'created_by' => $this->admin->id,
        ]);

        $this->billingService->approvePayment($payment, $this->admin);

        $customer->refresh();
        $bill->refresh();

        $this->assertEquals('paid', $bill->status);
        $this->assertEquals(0.00, (float) $customer->balance);
        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());

        // Re-verifying expiry update for same payment does not alter expiry
        $this->subscriptionDateService->updateExpiryOnPayment($payment);
        $customer->refresh();
        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());
    }

    /**
     * 6. Partial payment does not extend expiry prematurely.
     */
    public function test_partial_payment_behavior(): void
    {
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-006',
            'full_name' => 'Test Subscriber 6',
            'phone' => '01711000006',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser006',
            'billing_cycle_day' => 1,
            'connection_date' => $connDate,
            'expiry_date' => '2026-10-24',
            'status' => 'active',
            'balance' => 3000.00,
            'created_by' => $this->admin->id,
        ]);

        $bill = Bill::create([
            'bill_number' => 'BILL-202609-0098',
            'customer_id' => $customer->id,
            'package_id' => $this->monthlyPackage30->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'expiry_date' => '2026-09-13',
            'payable_amount' => 3000.00,
            'due_amount' => 3000.00,
            'status' => 'unpaid',
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_date' => $connDate->toDateString(),
            'billing_month' => '2026-09',
            'status' => 'pending',
            'created_by' => $this->admin->id,
        ]);

        $this->billingService->approvePayment($payment, $this->admin);

        $customer->refresh();
        $bill->refresh();

        $this->assertEquals('partial', $bill->status);
        $this->assertEquals(2000.00, (float) $bill->due_amount);
        $this->assertEquals(2000.00, (float) $customer->balance);
        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());
    }

    /**
     * 7. Previous due carry-forward across billing periods.
     */
    public function test_previous_due_carry_forward(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-007',
            'full_name' => 'Test Subscriber 7',
            'phone' => '01711000007',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser007',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $this->billingService->generateMonthlyBills('2026-08', $this->admin->id);
        $billAug = Bill::where('customer_id', $customer->id)->where('billing_month', '2026-08')->first();
        $this->assertEquals(1000.00, $billAug->due_amount);

        $this->billingService->generateMonthlyBills('2026-09', $this->admin->id);
        $billSep = Bill::where('customer_id', $customer->id)->where('billing_month', '2026-09')->first();

        $this->assertEquals(1000.00, $billSep->previous_due);
        $this->assertEquals(1000.00, $billSep->current_bill);
        $this->assertEquals(2000.00, $billSep->payable_amount);
        $this->assertEquals(2000.00, $customer->calculateTotalDue());
    }

    /**
     * 8. Duplicate payment approval protection.
     */
    public function test_duplicate_payment_approval_protection(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-008',
            'full_name' => 'Test Subscriber 8',
            'phone' => '01711000008',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser008',
            'status' => 'active',
            'balance' => 3000.00,
            'created_by' => $this->admin->id,
        ]);

        $payment = Payment::create([
            'customer_id' => $customer->id,
            'amount' => 3000.00,
            'payment_method' => 'cash',
            'payment_date' => '2026-09-24',
            'status' => 'pending',
            'created_by' => $this->admin->id,
        ]);

        $this->billingService->approvePayment($payment, $this->admin);

        $this->expectException(\RuntimeException::class);
        $this->billingService->approvePayment($payment, $this->admin);
    }

    /**
     * 9. Duplicate monthly bill generation protection.
     */
    public function test_duplicate_monthly_bill_generation_protection(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-009',
            'full_name' => 'Test Subscriber 9',
            'phone' => '01711000009',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser009',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $res1 = $this->billingService->generateMonthlyBills('2026-10', $this->admin->id);
        $res2 = $this->billingService->generateMonthlyBills('2026-10', $this->admin->id);

        $this->assertGreaterThanOrEqual(1, $res1['created']);
        $this->assertEquals(0, $res2['created']);
        $this->assertGreaterThanOrEqual(1, $res2['skipped']);

        $count = Bill::where('customer_id', $customer->id)->where('billing_month', '2026-10')->count();
        $this->assertEquals(1, $count);
    }

    /**
     * 10. MikroTik imported subscriber date handling.
     */
    public function test_mikrotik_imported_subscriber_date_handling(): void
    {
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-010',
            'full_name' => 'Imported MikroTik Subscriber',
            'phone' => '01711000010',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'mikrotik_imp_01',
            'mikrotik_profile' => '100mbps',
            'billing_cycle_day' => 1,
            'connection_date' => $connDate,
            'expiry_date' => $connDate->copy()->addDays(30),
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $this->assertEquals('2026-09-24', $customer->connection_date->toDateString());
        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());
    }

    /**
     * 11. Mapped MikroTik profile application does not invent false dates.
     */
    public function test_mapped_mikrotik_profile_application(): void
    {
        $router = Router::create([
            'name' => 'Test Router For Mapping',
            'ip_address' => '192.168.88.1',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'active',
        ]);

        RouterProfileMapping::create([
            'router_id' => $router->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->monthlyPackage30->id,
        ]);

        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-011',
            'full_name' => 'Mapping Test Customer',
            'phone' => '01711000011',
            'area_id' => $this->area->id,
            'router_id' => $router->id,
            'package_id' => null,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'map_user_1',
            'mikrotik_profile' => '100mbps',
            'connection_date' => Carbon::parse('2026-09-24', 'Asia/Dhaka'),
            'expiry_date' => null,
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $mappingService = app(ProfileMappingService::class);
        $res = $mappingService->applyMappingToCustomer($customer, $this->admin->id);

        $this->assertTrue($res['success']);
        $customer->refresh();
        $this->assertEquals($this->monthlyPackage30->id, $customer->package_id);
        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());
    }

    /**
     * 12. Unmapped MikroTik profile handling.
     */
    public function test_unmapped_mikrotik_profile_handling(): void
    {
        $router = Router::create([
            'name' => 'Unmapped Router',
            'ip_address' => '192.168.88.2',
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'active',
        ]);

        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-012',
            'full_name' => 'Unmapped Customer',
            'phone' => '01711000012',
            'area_id' => $this->area->id,
            'router_id' => $router->id,
            'package_id' => null,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'unmapped_user',
            'mikrotik_profile' => 'unknown_profile',
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $mappingService = app(ProfileMappingService::class);
        $res = $mappingService->applyMappingToCustomer($customer, $this->admin->id);

        $this->assertFalse($res['success']);
        $this->assertNull($customer->fresh()->package_id);
    }

    /**
     * 13. Repeated scheduler execution is idempotent.
     */
    public function test_repeated_scheduler_execution_is_idempotent(): void
    {
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-013',
            'full_name' => 'Scheduler Test Subscriber',
            'phone' => '01711000013',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'scheduser',
            'billing_cycle_day' => 1,
            'connection_date' => $connDate,
            'expiry_date' => '2026-10-24',
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        // Run overdue/suspension check repeatedly
        Artisan::call('billing:check-overdue');
        Artisan::call('billing:check-overdue');
        Artisan::call('billing:check-overdue');

        $customer->refresh();
        $this->assertEquals('active', $customer->status);
        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());
    }

    /**
     * 14. Historical customer data safe repair.
     */
    public function test_historical_customer_data_safe_repair(): void
    {
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-014',
            'full_name' => 'Historical Inconsistent Customer',
            'phone' => '01711000014',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'histuser',
            'billing_cycle_day' => 1,
            'connection_date' => $connDate,
            'expiry_date' => '2026-09-13', // Stale
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        Artisan::call('billing:repair-dates');
        $customer->refresh();

        $this->assertEquals('2026-10-24', $customer->expiry_date->toDateString());
        $this->assertTrue($customer->isExpiryValid());
    }

    /**
     * 15. Missing expiry/activation data truthful fallback.
     */
    public function test_missing_expiry_activation_data_truthful_fallback(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-015',
            'full_name' => 'Missing Data Customer',
            'phone' => '01711000015',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'nodatauser',
            'connection_date' => null,
            'expiry_date' => null,
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $this->assertFalse($customer->isExpiryValid());
        $this->assertNull($customer->safe_expiry_date);

        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $customer));
        $response->assertOk();
        $response->assertSee('Not Set');
    }

    /**
     * 16. Asia/Dhaka timezone boundary.
     */
    public function test_asia_dhaka_timezone_boundary(): void
    {
        $now = Carbon::parse('2026-09-24 23:59:59', 'Asia/Dhaka');
        $connDate = Carbon::parse('2026-09-24', 'Asia/Dhaka');

        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-016',
            'full_name' => 'Timezone Customer',
            'phone' => '01711000016',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tzuser',
            'connection_date' => $connDate,
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $expiry = $this->subscriptionDateService->calculateRenewalExpiry($customer, null, null, null, $now);
        $this->assertEquals('2026-10-24', $expiry->toDateString());
    }

    /**
     * 17. Month-end dates: Jan 31, Feb 28/29, Apr 30.
     */
    public function test_month_end_date_calculations(): void
    {
        // Jan 31 -> Feb clamp
        $janMonth = Carbon::parse('2026-01-01', 'Asia/Dhaka');
        $janDates = $this->subscriptionDateService->calculateBillDates(31, $janMonth, 3);
        $this->assertEquals('2026-01-31', $janDates['billing_date']);
        $this->assertEquals('2026-01-31', $janDates['period_end']);

        // Feb 2026 (non-leap year) -> 28 days
        $febMonth = Carbon::parse('2026-02-01', 'Asia/Dhaka');
        $febDates = $this->subscriptionDateService->calculateBillDates(31, $febMonth, 3);
        $this->assertEquals('2026-02-28', $febDates['billing_date']);
        $this->assertEquals('2026-02-28', $febDates['period_end']);

        // Apr 30 -> 30 days
        $aprMonth = Carbon::parse('2026-04-01', 'Asia/Dhaka');
        $aprDates = $this->subscriptionDateService->calculateBillDates(31, $aprMonth, 3);
        $this->assertEquals('2026-04-30', $aprDates['billing_date']);
        $this->assertEquals('2026-04-30', $aprDates['period_end']);
    }

    /**
     * 18. Year transition: Dec -> Jan.
     */
    public function test_year_transition_dec_to_jan(): void
    {
        $decMonth = Carbon::parse('2026-12-01', 'Asia/Dhaka');
        $customer = Customer::create([
            'customer_code' => 'RNG-TEST-018',
            'full_name' => 'Year Transition Customer',
            'phone' => '01711000018',
            'area_id' => $this->area->id,
            'package_id' => $this->monthlyPackage30->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'yeartransuser',
            'billing_cycle_day' => 1,
            'connection_date' => Carbon::parse('2026-12-01', 'Asia/Dhaka'),
            'expiry_date' => '2026-12-31',
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $billDec = Bill::create([
            'bill_number' => 'BILL-202612-0001',
            'customer_id' => $customer->id,
            'package_id' => $this->monthlyPackage30->id,
            'billing_month' => '2026-12',
            'billing_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'expiry_date' => '2026-12-13',
            'payable_amount' => 3000.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        $renewalExpiry = $this->subscriptionDateService->calculateRenewalExpiry($customer, $billDec);
        $this->assertEquals('2027-01-01', $renewalExpiry->toDateString());
        $this->assertEquals(2027, $renewalExpiry->year);
        $this->assertEquals(1, $renewalExpiry->month);
    }
}
