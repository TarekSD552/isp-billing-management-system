<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\CustomerCreditTransaction;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvanceCreditBillingTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected BillingService $billingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->adminUser->roles()->sync([$superAdminRole->id]);
        }

        $this->area = Area::first();
        $this->package = Package::first();

        $this->customerUser = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
            'email' => 'credit_test@test.com',
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-9901',
            'full_name' => 'Credit Test Subscriber',
            'phone' => '01799000001',
            'email' => 'credit_test@test.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'credittest_pppoe',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => 0.00,
            'credit_balance' => 0.00,
        ]);

        $this->billingService = app(BillingService::class);
    }

    /**
     * Test A: zero due + ৳500 approved payment => ৳500 credit
     */
    public function test_a_zero_due_and_500_payment_results_in_500_credit(): void
    {
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());
        $this->assertEquals(0.00, (float) $this->customer->credit_balance);

        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => null,
            'amount' => 500.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TEST_TRX_A',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment, $this->adminUser);

        $this->customer->refresh();
        $this->assertEquals(0.00, (float) $this->customer->balance);
        $this->assertEquals(500.00, (float) $this->customer->credit_balance);

        $this->assertDatabaseHas('customer_credit_transactions', [
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'type' => 'credit',
            'amount' => 500.00,
            'balance_after' => 500.00,
        ]);
    }

    /**
     * Test B: ৳300 due + ৳500 approved payment => ৳300 invoice settlement + ৳200 credit
     */
    public function test_b_300_due_and_500_payment_results_in_invoice_settlement_and_200_credit(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202610-TESTB',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payable_amount' => 300.00,
            'paid_amount' => 0.00,
            'due_amount' => 300.00,
            'status' => 'unpaid',
        ]);
        $this->customer->syncBalance();

        $this->assertEquals(300.00, $this->customer->calculateTotalDue());

        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 500.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TEST_TRX_B',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment, $this->adminUser);

        $bill->refresh();
        $this->customer->refresh();

        $this->assertEquals(300.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals('paid', $bill->status);

        $this->assertEquals(0.00, (float) $this->customer->balance);
        $this->assertEquals(200.00, (float) $this->customer->credit_balance);

        $this->assertDatabaseHas('customer_credit_transactions', [
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'type' => 'credit',
            'amount' => 200.00,
            'balance_after' => 200.00,
        ]);
    }

    /**
     * Test C: ৳500 credit + new ৳800 bill => ৳500 applied + ৳300 due
     */
    public function test_c_500_credit_and_new_800_bill_results_in_500_applied_and_300_due(): void
    {
        $this->customer->update(['credit_balance' => 500.00]);

        $result = $this->billingService->generateMonthlyBills('2026-11', $this->adminUser->id);
        $this->assertEquals(1, $result['created']);

        $bill = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-11')->first();
        $this->assertNotNull($bill);
        $this->customer->refresh();

        $this->assertEquals(800.00, (float) $bill->payable_amount);
        $this->assertEquals(500.00, (float) $bill->paid_amount);
        $this->assertEquals(300.00, (float) $bill->due_amount);
        $this->assertEquals('partial', $bill->status);

        $this->assertEquals(300.00, (float) $this->customer->balance);
        $this->assertEquals(0.00, (float) $this->customer->credit_balance);

        $this->assertDatabaseHas('customer_credit_transactions', [
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'type' => 'debit',
            'amount' => 500.00,
            'balance_after' => 0.00,
        ]);

        $this->assertDatabaseHas('payments', [
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 500.00,
            'payment_method' => 'account_credit',
            'status' => 'approved',
        ]);
    }

    /**
     * Test D: ৳1,000 credit + new ৳800 bill => bill paid + ৳200 credit remains
     */
    public function test_d_1000_credit_and_new_800_bill_results_in_bill_paid_and_200_credit(): void
    {
        $this->customer->update(['credit_balance' => 1000.00]);

        $result = $this->billingService->generateMonthlyBills('2026-11', $this->adminUser->id);
        $this->assertEquals(1, $result['created']);

        $bill = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-11')->first();
        $this->assertNotNull($bill);
        $this->customer->refresh();

        $this->assertEquals(800.00, (float) $bill->payable_amount);
        $this->assertEquals(800.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals('paid', $bill->status);

        $this->assertEquals(0.00, (float) $this->customer->balance);
        $this->assertEquals(200.00, (float) $this->customer->credit_balance);

        $this->assertDatabaseHas('customer_credit_transactions', [
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'type' => 'debit',
            'amount' => 800.00,
            'balance_after' => 200.00,
        ]);
    }

    /**
     * Test E: repeated approval cannot duplicate credit
     */
    public function test_e_repeated_approval_cannot_duplicate_credit(): void
    {
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => null,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment, $this->adminUser);
        $this->customer->refresh();
        $this->assertEquals(500.00, (float) $this->customer->credit_balance);

        $this->expectException(\RuntimeException::class);
        $this->billingService->approvePayment($payment, $this->adminUser);

        $this->customer->refresh();
        $this->assertEquals(500.00, (float) $this->customer->credit_balance);
        $this->assertEquals(1, CustomerCreditTransaction::where('payment_id', $payment->id)->count());
    }

    /**
     * Test F: repeated credit application cannot duplicate allocation
     */
    public function test_f_repeated_credit_application_cannot_duplicate_allocation(): void
    {
        $this->customer->update(['credit_balance' => 500.00]);

        $bill = Bill::create([
            'bill_number' => 'BILL-202611-TESTF',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-11',
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $applied1 = $this->billingService->applyCustomerCreditToBill($bill, $this->adminUser->id);
        $this->assertEquals(500.00, $applied1);

        $applied2 = $this->billingService->applyCustomerCreditToBill($bill, $this->adminUser->id);
        $this->assertEquals(0.00, $applied2);

        $bill->refresh();
        $this->customer->refresh();

        $this->assertEquals(500.00, (float) $bill->paid_amount);
        $this->assertEquals(300.00, (float) $bill->due_amount);
        $this->assertEquals(0.00, (float) $this->customer->credit_balance);
        $this->assertEquals(1, CustomerCreditTransaction::where('bill_id', $bill->id)->count());
    }

    /**
     * Test G: invoice paid amount never exceeds invoice payable
     */
    public function test_g_invoice_paid_amount_never_exceeds_payable(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202611-TESTG',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-11',
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payable_amount' => 800.00,
            'paid_amount' => 800.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        // Attempting to approve an additional payment directed at this paid bill
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 500.00,
            'payment_method' => 'bkash',
            'status' => 'pending',
            'payment_date' => now()->toDateString(),
        ]);

        $this->billingService->approvePayment($payment, $this->adminUser);

        $bill->refresh();
        $this->customer->refresh();

        $this->assertEquals(800.00, (float) $bill->payable_amount);
        $this->assertEquals(800.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals('paid', $bill->status);

        $this->assertEquals(500.00, (float) $this->customer->credit_balance);
    }

    /**
     * Test H: account credit can never become negative
     */
    public function test_h_account_credit_can_never_become_negative(): void
    {
        $this->customer->update(['credit_balance' => 100.00]);

        $bill = Bill::create([
            'bill_number' => 'BILL-202611-TESTH',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-11',
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $applied = $this->billingService->applyCustomerCreditToBill($bill, $this->adminUser->id);
        $this->assertEquals(100.00, $applied);

        $this->customer->refresh();
        $this->assertGreaterThanOrEqual(0.00, (float) $this->customer->credit_balance);
        $this->assertEquals(0.00, (float) $this->customer->credit_balance);
    }

    /**
     * Test I: income is not duplicated when advance credit is later applied
     */
    public function test_i_income_is_not_duplicated_when_advance_credit_is_applied(): void
    {
        $initialIncomeCount = FinancialTransaction::where('type', 'income')->count();
        $initialIncomeSum = (float) FinancialTransaction::where('type', 'income')->sum('amount');

        // Customer pays 500 advance (recognized as company income once upon receipt)
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => null,
            'amount' => 500.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX_INCOME_TEST',
            'status' => 'pending',
            'payment_date' => now()->toDateString(),
        ]);

        $this->billingService->approvePayment($payment, $this->adminUser);

        $this->assertEquals($initialIncomeCount + 1, FinancialTransaction::where('type', 'income')->count());
        $this->assertEquals($initialIncomeSum + 500.00, (float) FinancialTransaction::where('type', 'income')->sum('amount'));

        // Next month: a bill is generated and 500 credit is applied
        $bill = Bill::create([
            'bill_number' => 'BILL-202612-TESTI',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-12',
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $this->billingService->applyCustomerCreditToBill($bill, $this->adminUser->id);

        // Verification: NO new FinancialTransaction was created! No double revenue!
        $this->assertEquals($initialIncomeCount + 1, FinancialTransaction::where('type', 'income')->count());
        $this->assertEquals($initialIncomeSum + 500.00, (float) FinancialTransaction::where('type', 'income')->sum('amount'));
    }

    /**
     * Test J: existing PAY-202609-0004 reconciliation is idempotent
     */
    public function test_j_reconciliation_is_idempotent(): void
    {
        // Setup existing scenario:
        // Customer has a fully paid bill of 800
        $bill = Bill::create([
            'bill_number' => 'BILL-202609-0002',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'payable_amount' => 800.00,
            'paid_amount' => 800.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        // Payment 1: 300
        $p1 = Payment::create([
            'payment_number' => 'PAY-202609-0002',
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 300.00,
            'payment_method' => 'bkash',
            'status' => 'approved',
            'payment_date' => '2026-09-02',
        ]);

        // Payment 2: 500
        $p2 = Payment::create([
            'payment_number' => 'PAY-202609-0003',
            'customer_id' => $this->customer->id,
            'bill_id' => null,
            'amount' => 500.00,
            'payment_method' => 'bkash',
            'status' => 'approved',
            'payment_date' => '2026-09-03',
        ]);

        // Payment 3: 500 unapplied advance payment (PAY-202609-0004)
        $p3 = Payment::create([
            'payment_number' => 'PAY-202609-0004',
            'customer_id' => $this->customer->id,
            'bill_id' => null,
            'amount' => 500.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TESTADV50001',
            'status' => 'approved',
            'payment_date' => '2026-09-04',
        ]);

        // First reconciliation run
        $res1 = $this->billingService->reconcileCustomerCredits($this->customer);
        $this->assertEquals(1, $res1['credits_created']);
        $this->assertEquals(500.00, $res1['total_credit_reconciled']);

        $this->customer->refresh();
        $this->assertEquals(500.00, (float) $this->customer->credit_balance);
        $this->assertEquals(0.00, (float) $this->customer->balance);

        // Second reconciliation run (idempotency check)
        $res2 = $this->billingService->reconcileCustomerCredits($this->customer);
        $this->assertEquals(0, $res2['credits_created']);
        $this->assertEquals(0.00, $res2['total_credit_reconciled']);

        $this->customer->refresh();
        $this->assertEquals(500.00, (float) $this->customer->credit_balance);
        $this->assertEquals(0.00, (float) $this->customer->balance);

        // Third reconciliation run
        $res3 = $this->billingService->reconcileCustomerCredits($this->customer);
        $this->assertEquals(0, $res3['credits_created']);

        $this->assertEquals(1, CustomerCreditTransaction::where('payment_id', $p3->id)->count());
    }
}
