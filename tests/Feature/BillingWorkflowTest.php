<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BillingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected BillingService $billingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->package = Package::where('is_active', true)->first();
        $this->area = Area::first();

        $this->customerUser = User::create([
            'name' => 'Portal Subscriber',
            'email' => 'subscriber.portal@customer.rongdhonu.net',
            'phone' => '01711998877',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-7001',
            'full_name' => 'Portal Subscriber',
            'phone' => '01711998877',
            'email' => 'subscriber.portal@customer.rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => null, // default to package rate
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testpppoe7001',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 5,
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $this->billingService = app(BillingService::class);
    }

    /**
     * 1. Bill generation for customers.
     */
    public function test_bill_generation_for_customers(): void
    {
        $result = $this->billingService->generateMonthlyBills('2026-10', $this->admin->id);

        $this->assertEquals('2026-10', $result['month']);
        $this->assertGreaterThanOrEqual(1, $result['created']);

        $bill = Bill::where('customer_id', $this->customer->id)
            ->where('billing_month', '2026-10')
            ->first();

        $this->assertNotNull($bill);
        $this->assertEquals($this->package->price, $bill->current_bill);
        $this->assertEquals($this->package->price, $bill->payable_amount);
        $this->assertEquals('unpaid', $bill->status);
    }

    /**
     * 2. Automatic monthly bill generation via console command.
     */
    public function test_automatic_monthly_bill_generation_command(): void
    {
        $exitCode = Artisan::call('billing:generate-monthly', ['--month' => '2026-11']);
        $this->assertEquals(0, $exitCode);

        $this->assertDatabaseHas('bills', [
            'customer_id' => $this->customer->id,
            'billing_month' => '2026-11',
        ]);
    }

    /**
     * 3. Manual bill creation via Admin Controller.
     */
    public function test_manual_bill_creation(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.bills.store'), [
            'customer_id' => $this->customer->id,
            'billing_month' => '2026-05',
            'billing_date' => '2026-05-01',
            'due_date' => '2026-05-10',
            'current_bill' => 1200.00,
            'previous_due' => 100.00,
            'discount' => 50.00,
            'notes' => 'Manual ad-hoc bill',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bills', [
            'customer_id' => $this->customer->id,
            'billing_month' => '2026-05',
            'current_bill' => 1200.00,
            'previous_due' => 100.00,
            'discount' => 50.00,
            'payable_amount' => 1250.00,
            'due_amount' => 1250.00,
        ]);
    }

    /**
     * 4. Correct customer/package/monthly-rate relationship.
     */
    public function test_package_monthly_rate_relationship(): void
    {
        $this->assertEquals($this->package->price, $this->customer->effective_monthly_bill);

        $result = $this->billingService->generateMonthlyBills('2026-06', $this->admin->id);
        $bill = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-06')->first();

        $this->assertEquals($this->package->price, $bill->current_bill);
        $this->assertEquals($this->package->id, $bill->package_id);
    }

    /**
     * 5. Custom monthly rate support.
     */
    public function test_custom_monthly_rate_support(): void
    {
        $this->customer->update(['monthly_bill' => 1850.75]);
        $this->assertEquals(1850.75, $this->customer->effective_monthly_bill);

        $this->billingService->generateMonthlyBills('2026-07', $this->admin->id);
        $bill = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-07')->first();

        $this->assertEquals(1850.75, $bill->current_bill);
        $this->assertEquals(1850.75, $bill->payable_amount);
    }

    /**
     * 6, 7, 8, 9. Billing cycle day, billing period, due date, and expiry date calculation.
     */
    public function test_billing_cycle_and_date_calculations(): void
    {
        // customer has billing_cycle_day = 5
        $this->billingService->generateMonthlyBills('2026-08', $this->admin->id);
        $bill = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-08')->first();

        $this->assertEquals('2026-08-05', $bill->billing_date->toDateString());
        // due date is cycleDay (5) + 9 = 14
        $this->assertEquals('2026-08-14', $bill->due_date->toDateString());
        // expiry date is due date + grace days (3) = 17
        $this->assertEquals('2026-08-17', $bill->expiry_date->toDateString());
    }

    /**
     * 10. Previous due carry-forward without double counting.
     */
    public function test_previous_due_carry_forward(): void
    {
        // Month 1: 1000 BDT, customer does not pay
        $this->customer->update(['monthly_bill' => 1000.00]);
        $this->billingService->generateMonthlyBills('2026-01', $this->admin->id);

        $billJan = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-01')->first();
        $this->assertEquals(1000.00, $billJan->due_amount);

        // Month 2: Generated. Previous due from Jan (1000) carried forward
        $this->billingService->generateMonthlyBills('2026-02', $this->admin->id);
        $billFeb = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-02')->first();

        $this->assertEquals(1000.00, $billFeb->previous_due);
        $this->assertEquals(1000.00, $billFeb->current_bill);
        $this->assertEquals(2000.00, $billFeb->payable_amount);
        $this->assertEquals(2000.00, $billFeb->due_amount);

        // Customer's total due must be 2000 (not 3000!)
        $this->assertEquals(2000.00, $this->customer->calculateTotalDue());
    }

    /**
     * 11, 12, 13, 28. Partial payment, statuses, and due clearance.
     */
    public function test_partial_and_full_payment_flow(): void
    {
        $this->customer->update(['monthly_bill' => 1000.00]);
        $this->billingService->generateMonthlyBills('2026-03', $this->admin->id);
        $bill = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-03')->first();

        $this->assertEquals('unpaid', $bill->status);
        $this->assertEquals(1000.00, $bill->due_amount);

        // 1. Partial payment of 400 BDT
        $payment1 = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 400.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRXPARTIAL01',
            'payment_date' => Carbon::now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment1, $this->admin);
        $bill->refresh();

        $this->assertEquals('partial', $bill->status);
        $this->assertEquals(400.00, $bill->paid_amount);
        $this->assertEquals(600.00, $bill->due_amount);
        $this->assertEquals(600.00, $this->customer->calculateTotalDue());

        // 2. Clear remaining balance of 600 BDT
        $payment2 = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 600.00,
            'payment_method' => 'nagad',
            'transaction_id' => 'TRXFULL02',
            'payment_date' => Carbon::now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment2, $this->admin);
        $bill->refresh();

        $this->assertEquals('paid', $bill->status);
        $this->assertEquals(1000.00, $bill->paid_amount);
        $this->assertEquals(0.00, $bill->due_amount);
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());
    }

    /**
     * 14, 15. Duplicate bill prevention and idempotent scheduled billing.
     */
    public function test_duplicate_bill_prevention_and_idempotency(): void
    {
        // First run generates bill
        $res1 = $this->billingService->generateMonthlyBills('2026-04', $this->admin->id);
        $this->assertGreaterThanOrEqual(1, $res1['created']);

        // Second run with identical month must skip without duplicate errors
        $res2 = $this->billingService->generateMonthlyBills('2026-04', $this->admin->id);
        $this->assertEquals(0, $res2['created']);
        $this->assertGreaterThanOrEqual(1, $res2['skipped']);

        // Database unique check
        $billsCount = Bill::where('customer_id', $this->customer->id)
            ->where('billing_month', '2026-04')
            ->count();
        $this->assertEquals(1, $billsCount);
    }

    /**
     * 17, 18, 19. Admin bill listing, filters, and individual bill details view.
     */
    public function test_admin_bill_listing_search_filters_and_details(): void
    {
        $this->billingService->generateMonthlyBills('2026-09', $this->admin->id);
        $bill = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-09')->first();

        // 1. Index page loads
        $indexResponse = $this->actingAs($this->admin)->get(route('admin.bills.index', ['month' => '2026-09']));
        $indexResponse->assertOk();
        $indexResponse->assertSee($bill->bill_number);
        $indexResponse->assertSee($this->customer->full_name);

        // 2. Search filter
        $searchResponse = $this->actingAs($this->admin)->get(route('admin.bills.index', ['search' => $bill->bill_number]));
        $searchResponse->assertOk();
        $searchResponse->assertSee($bill->bill_number);

        // 3. Status filter
        $statusResponse = $this->actingAs($this->admin)->get(route('admin.bills.index', ['status' => 'unpaid']));
        $statusResponse->assertOk();
        $statusResponse->assertSee($bill->bill_number);

        // 4. Show view
        $showResponse = $this->actingAs($this->admin)->get(route('admin.bills.show', $bill));
        $showResponse->assertOk();
        $showResponse->assertSee($bill->bill_number);
        $showResponse->assertSee($this->customer->full_name);
    }

    /**
     * 20, 21. Invoice number generation and uniqueness.
     */
    public function test_invoice_number_generation_and_uniqueness(): void
    {
        $num1 = Bill::generateBillNumber('2026-12');
        $this->assertMatchesRegularExpression('/^BILL-202612-\d{4}$/', $num1);

        Bill::create([
            'bill_number' => $num1,
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-12',
            'billing_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'current_bill' => 1000.00,
            'payable_amount' => 1000.00,
            'due_amount' => 1000.00,
            'status' => 'unpaid',
        ]);

        $num2 = Bill::generateBillNumber('2026-12');
        $this->assertNotEquals($num1, $num2);
    }

    /**
     * 22, 24, 25, 26, 27. Printable invoice with dynamic branding, BDT currency, and payment relations.
     */
    public function test_printable_invoice_with_branding_and_payments(): void
    {
        $this->customer->update(['monthly_bill' => 1250.00]);
        $bill = Bill::create([
            'bill_number' => 'BILL-202610-9999',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'current_bill' => 1250.00,
            'payable_amount' => 1250.00,
            'paid_amount' => 500.00,
            'due_amount' => 750.00,
            'status' => 'partial',
        ]);

        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 500.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRXINVOICE99',
            'payment_date' => '2026-10-05',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.bills.print', $bill));
        $response->assertOk();
        $response->assertSee('INVOICE');
        $response->assertSee('BILL-202610-9999');
        $response->assertSee(setting('isp_name', 'Rongdhonu.net'));
        $response->assertSee('৳1,250.00');
        $response->assertSee('৳500.00');
        $response->assertSee('৳750.00');
        $response->assertSee('TRXINVOICE99');
    }

    /**
     * 29. Rejected payment must NOT reduce customer or bill balance.
     */
    public function test_rejected_payment_does_not_affect_bill_balance(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202610-7777',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'current_bill' => 1000.00,
            'payable_amount' => 1000.00,
            'paid_amount' => 0.00,
            'due_amount' => 1000.00,
            'status' => 'unpaid',
        ]);

        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'nagad',
            'transaction_id' => 'FAKETRX123',
            'payment_date' => Carbon::now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->rejectPayment($payment, $this->admin, 'Invalid transaction ID');

        $bill->refresh();
        $this->assertEquals(0.00, $bill->paid_amount);
        $this->assertEquals(1000.00, $bill->due_amount);
        $this->assertEquals('unpaid', $bill->status);
        $this->assertEquals('rejected', $payment->fresh()->status);
    }

    /**
     * 30. Billing dashboard totals match real database records.
     */
    public function test_billing_dashboard_totals_match_database(): void
    {
        Bill::create([
            'bill_number' => 'BILL-202609-0001',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'current_bill' => 1500.00,
            'payable_amount' => 1500.00,
            'paid_amount' => 1000.00,
            'due_amount' => 500.00,
            'status' => 'partial',
        ]);

        $expectedBilled = Bill::where('billing_month', '2026-09')->sum('payable_amount');
        $expectedCollected = Bill::where('billing_month', '2026-09')->sum('paid_amount');
        $expectedDue = Bill::where('billing_month', '2026-09')->sum('due_amount');

        $response = $this->actingAs($this->admin)->get(route('admin.bills.index', ['month' => '2026-09']));
        $response->assertOk();
        $response->assertSee('৳'.number_format($expectedBilled, 2));
        $response->assertSee('৳'.number_format($expectedCollected, 2));
        $response->assertSee('৳'.number_format($expectedDue, 2));
    }

    /**
     * 31. Customer Portal displays correct current bill, previous bills, and total due.
     */
    public function test_customer_portal_billing_view(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202609-PORTAL',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'current_bill' => 1200.00,
            'payable_amount' => 1200.00,
            'paid_amount' => 400.00,
            'due_amount' => 800.00,
            'status' => 'partial',
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.bills.index'));
        $response->assertOk();
        $response->assertSee('BILL-202609-PORTAL');
        $response->assertSee('৳800.00');

        $detailResponse = $this->actingAs($this->customerUser)->get(route('customer.bills.show', $bill));
        $detailResponse->assertOk();
        $detailResponse->assertSee('BILL-202609-PORTAL');
    }

    /**
     * 32. RBAC / Authorization protection.
     */
    public function test_billing_authorization_protection(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202609-AUTH',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'current_bill' => 1000.00,
            'payable_amount' => 1000.00,
            'due_amount' => 1000.00,
            'status' => 'unpaid',
        ]);

        // Unauthenticated guests redirected
        $this->get(route('admin.bills.index'))->assertRedirect(route('login'));
        $this->get(route('admin.bills.show', $bill))->assertRedirect(route('login'));
        $this->get(route('customer.bills.index'))->assertRedirect(route('login'));

        // Customer user cannot access admin bills (403)
        $this->actingAs($this->customerUser)->get(route('admin.bills.index'))->assertForbidden();
        $this->actingAs($this->customerUser)->get(route('admin.bills.show', $bill))->assertForbidden();

        // Customer cannot access another customer's bill in portal
        $otherCustomer = Customer::create([
            'customer_code' => 'RNG-8888',
            'full_name' => 'Other Person',
            'phone' => '01700999999',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'other_user',
            'pppoe_password' => 'pass',
            'status' => 'active',
        ]);

        $otherBill = Bill::create([
            'bill_number' => 'BILL-202609-OTHER',
            'customer_id' => $otherCustomer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'current_bill' => 1000.00,
            'payable_amount' => 1000.00,
            'due_amount' => 1000.00,
            'status' => 'unpaid',
        ]);

        $this->actingAs($this->customerUser)->get(route('customer.bills.show', $otherBill))->assertForbidden();
    }

    /**
     * 33. Validation and error handling on manual bill creation.
     */
    public function test_validation_and_duplicate_error_handling(): void
    {
        // 1. Missing mandatory fields
        $this->actingAs($this->admin)->post(route('admin.bills.store'), [])
            ->assertSessionHasErrors(['customer_id', 'billing_month', 'billing_date', 'due_date', 'current_bill']);

        // 2. Duplicate bill in same month for same customer
        Bill::create([
            'bill_number' => 'BILL-202609-DUP',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'current_bill' => 1000.00,
            'payable_amount' => 1000.00,
            'due_amount' => 1000.00,
            'status' => 'unpaid',
        ]);

        $this->actingAs($this->admin)->post(route('admin.bills.store'), [
            'customer_id' => $this->customer->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'current_bill' => 1000.00,
        ])->assertSessionHasErrors(['billing_month']);
    }
}
