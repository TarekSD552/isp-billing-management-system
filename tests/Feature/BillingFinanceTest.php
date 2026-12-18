<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BillingFinanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $customerUserA;

    protected Customer $customerA;

    protected User $customerUserB;

    protected Customer $customerB;

    protected Package $package;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        // Create Admin
        $this->adminUser = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->adminUser->roles()->sync([$superAdminRole->id]);
        }

        // Fetch seeded Area & Package
        $this->area = Area::first();
        $this->package = Package::first();

        // Setup Customer A
        $this->customerUserA = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
            'email' => 'customera@test.com',
        ]);
        $this->customerA = Customer::create([
            'user_id' => $this->customerUserA->id,
            'customer_code' => 'RNG-3001',
            'full_name' => 'Alice Customer',
            'phone' => '01711000001',
            'email' => 'customera@test.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'alice_pppoe',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => 0.00,
        ]);

        // Setup Customer B (for isolation testing)
        $this->customerUserB = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
            'email' => 'customerb@test.com',
        ]);
        $this->customerB = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'RNG-3002',
            'full_name' => 'Bob Customer',
            'phone' => '01711000002',
            'email' => 'customerb@test.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'bob_pppoe',
            'pppoe_password' => 'secret456',
            'status' => 'active',
            'balance' => 0.00,
        ]);
    }

    /**
     * Test 1: Monthly bill generation service & idempotency.
     */
    public function test_monthly_bill_generation_and_idempotency(): void
    {
        $billingService = app(BillingService::class);
        $month = '2026-09';

        // 1st generation
        $result = $billingService->generateMonthlyBills($month, $this->adminUser->id);
        $this->assertGreaterThanOrEqual(2, $result['created']);
        $this->assertEquals(0, $result['skipped']);

        $billA = Bill::where('customer_id', $this->customerA->id)->where('billing_month', $month)->first();
        $this->assertNotNull($billA);
        $this->assertEquals(800.00, (float) $billA->current_bill);
        $this->assertEquals(800.00, (float) $billA->payable_amount);
        $this->assertEquals(800.00, (float) $billA->due_amount);
        $this->assertEquals('unpaid', $billA->status);

        // 2nd generation for same month must be idempotent (skip existing)
        $secondResult = $billingService->generateMonthlyBills($month, $this->adminUser->id);
        $this->assertEquals(0, $secondResult['created']);
        $this->assertGreaterThanOrEqual(2, $secondResult['skipped']);
    }

    /**
     * Test 2: Previous due calculation into subsequent month's bill.
     */
    public function test_previous_due_is_carried_forward_into_next_billing_cycle(): void
    {
        $billingService = app(BillingService::class);

        // Month 1: 2026-08 (Unpaid)
        $billingService->generateMonthlyBills('2026-08', $this->adminUser->id);
        $month1Bill = Bill::where('customer_id', $this->customerA->id)->where('billing_month', '2026-08')->first();
        $this->assertEquals(800.00, (float) $month1Bill->due_amount);

        // Month 2: 2026-09
        $billingService->generateMonthlyBills('2026-09', $this->adminUser->id);
        $month2Bill = Bill::where('customer_id', $this->customerA->id)->where('billing_month', '2026-09')->first();

        $this->assertNotNull($month2Bill);
        $this->assertEquals(800.00, (float) $month2Bill->previous_due);
        $this->assertEquals(800.00, (float) $month2Bill->current_bill);
        $this->assertEquals(1600.00, (float) $month2Bill->payable_amount);
        $this->assertEquals(1600.00, (float) $month2Bill->due_amount);
    }

    /**
     * Test 3: Overdue bill detection.
     */
    public function test_overdue_bill_detection(): void
    {
        $billingService = app(BillingService::class);

        // Create a bill with past due date
        $pastBill = Bill::create([
            'bill_number' => 'BILL-202607-0099',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-07',
            'billing_date' => '2026-07-01',
            'due_date' => Carbon::yesterday()->toDateString(),
            'previous_due' => 0.00,
            'current_bill' => 800.00,
            'discount' => 0.00,
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $updated = $billingService->checkOverdueBills();
        $this->assertGreaterThanOrEqual(1, $updated);

        $pastBill->refresh();
        $this->assertEquals('overdue', $pastBill->status);
    }

    /**
     * Test 4: Customer manual payment submission with screenshot file upload.
     */
    public function test_customer_manual_payment_submission(): void
    {
        Storage::fake('local');

        $bill = Bill::create([
            'bill_number' => 'BILL-202609-1001',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'previous_due' => 0.00,
            'current_bill' => 800.00,
            'discount' => 0.00,
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $file = UploadedFile::fake()->create('bkash_slip.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($this->customerUserA)->post(route('customer.payments.store'), [
            'bill_id' => $bill->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => '9J4K2L8M',
            'sender_number' => '01711000001',
            'payment_date' => date('Y-m-d'),
            'screenshot' => $file,
            'notes' => 'Paid via personal bKash',
        ]);

        $response->assertRedirect(route('customer.payments.index'));

        $payment = Payment::where('transaction_id', '9J4K2L8M')->first();
        $this->assertNotNull($payment);
        $this->assertEquals('pending', $payment->status);
        $this->assertEquals(800.00, (float) $payment->amount);
        $this->assertNotNull($payment->screenshot_path);

        // Verify screenshot is stored in private disk
        Storage::disk('local')->assertExists($payment->screenshot_path);
    }

    /**
     * Test 5: Admin payment approval, due recalculation, and income recording.
     */
    public function test_admin_payment_approval_and_due_recalculation(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202609-2001',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'previous_due' => 0.00,
            'current_bill' => 800.00,
            'discount' => 0.00,
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $payment = Payment::create([
            'payment_number' => 'PAY-202609-0001',
            'customer_id' => $this->customerA->id,
            'bill_id' => $bill->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX778899',
            'sender_number' => '01711000001',
            'payment_date' => date('Y-m-d'),
            'status' => 'pending',
        ]);

        // Admin approves payment
        $response = $this->actingAs($this->adminUser)->post(route('admin.payments.approve', $payment), [
            'admin_notes' => 'Verified on bKash merchant portal',
        ]);

        $response->assertRedirect(route('admin.payments.show', $payment));

        $payment->refresh();
        $this->assertEquals('approved', $payment->status);
        $this->assertEquals($this->adminUser->id, $payment->verified_by);

        // Verify bill due recalculated
        $bill->refresh();
        $this->assertEquals(800.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals('paid', $bill->status);

        // Verify income recorded in financial transactions
        $incomeTxn = FinancialTransaction::where('payment_id', $payment->id)->first();
        $this->assertNotNull($incomeTxn);
        $this->assertEquals('income', $incomeTxn->type);
        $this->assertEquals(800.00, (float) $incomeTxn->amount);

        // Verify duplicate approval is prevented
        $duplicateAttempt = $this->actingAs($this->adminUser)->post(route('admin.payments.approve', $payment));
        $duplicateAttempt->assertSessionHas('error');
    }

    /**
     * Test 6: Admin payment rejection preserves customer due.
     */
    public function test_admin_payment_rejection_preserves_due(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202609-3001',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'previous_due' => 0.00,
            'current_bill' => 800.00,
            'discount' => 0.00,
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $payment = Payment::create([
            'payment_number' => 'PAY-202609-0002',
            'customer_id' => $this->customerA->id,
            'bill_id' => $bill->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'FAKETRX123',
            'payment_date' => date('Y-m-d'),
            'status' => 'pending',
        ]);

        // Admin rejects payment
        $response = $this->actingAs($this->adminUser)->post(route('admin.payments.reject', $payment), [
            'rejection_reason' => 'Transaction ID not found in bank statement',
        ]);

        $response->assertRedirect(route('admin.payments.show', $payment));

        $payment->refresh();
        $this->assertEquals('rejected', $payment->status);
        $this->assertEquals('Transaction ID not found in bank statement', $payment->rejection_reason);

        // Bill due must remain untouched
        $bill->refresh();
        $this->assertEquals(0.00, (float) $bill->paid_amount);
        $this->assertEquals(800.00, (float) $bill->due_amount);
        $this->assertEquals('unpaid', $bill->status);
    }

    /**
     * Test 7: Customer data isolation (Customer B cannot view Customer A's invoice or payments).
     */
    public function test_customer_data_isolation(): void
    {
        $billA = Bill::create([
            'bill_number' => 'BILL-202609-4001',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'previous_due' => 0.00,
            'current_bill' => 800.00,
            'discount' => 0.00,
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $paymentA = Payment::create([
            'payment_number' => 'PAY-202609-4001',
            'customer_id' => $this->customerA->id,
            'bill_id' => $billA->id,
            'amount' => 800.00,
            'payment_method' => 'cash',
            'payment_date' => date('Y-m-d'),
            'status' => 'approved',
        ]);

        // Customer B attempts to view Customer A's invoice
        $responseBill = $this->actingAs($this->customerUserB)->get(route('customer.bills.show', $billA));
        $responseBill->assertStatus(403);

        // Customer B attempts to print Customer A's invoice
        $responsePrint = $this->actingAs($this->customerUserB)->get(route('customer.bills.print', $billA));
        $responsePrint->assertStatus(403);

        // Customer B attempts to view Customer A's receipt
        $responseReceipt = $this->actingAs($this->customerUserB)->get(route('customer.payments.receipt', $paymentA));
        $responseReceipt->assertStatus(403);
    }

    /**
     * Test 8: Expense recording and Financial Summary calculation.
     */
    public function test_expense_recording_and_financial_summary_net_profit(): void
    {
        $bandwidthCategory = FinancialCategory::where('type', 'expense')->first();

        // 1. Record an Expense
        $response = $this->actingAs($this->adminUser)->post(route('admin.expense.store'), [
            'category_id' => $bandwidthCategory->id,
            'amount' => 5000.00,
            'transaction_date' => date('Y-m-d'),
            'payment_method' => 'bank',
            'reference' => 'IIG-INV-9988',
            'description' => 'Upstream Bandwidth 1 Gbps',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('financial_transactions', [
            'type' => 'expense',
            'amount' => 5000.00,
            'reference' => 'IIG-INV-9988',
        ]);

        // 2. Record an Income
        $installationCategory = FinancialCategory::where('type', 'income')->where('name', 'like', '%Installation%')->first();
        $this->actingAs($this->adminUser)->post(route('admin.income.store'), [
            'category_id' => $installationCategory->id,
            'amount' => 1500.00,
            'transaction_date' => date('Y-m-d'),
            'payment_method' => 'cash',
            'description' => 'Drop fiber cable installation',
        ]);

        // 3. View Financial Summary
        $summaryResponse = $this->actingAs($this->adminUser)->get(route('admin.finance.summary'));
        $summaryResponse->assertOk();
        $summaryResponse->assertSee('Financial Summary');
        $summaryResponse->assertSee('5,000.00');
        $summaryResponse->assertSee('1,500.00');
    }

    /**
     * Test 9: Printable invoice and receipt rendering with dynamic ISP branding.
     */
    public function test_printable_invoice_and_receipt_rendering(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202609-5001',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'previous_due' => 0.00,
            'current_bill' => 800.00,
            'discount' => 0.00,
            'payable_amount' => 800.00,
            'paid_amount' => 800.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        $payment = Payment::create([
            'payment_number' => 'PAY-202609-5001',
            'customer_id' => $this->customerA->id,
            'bill_id' => $bill->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKASH-VERIFIED-1',
            'payment_date' => date('Y-m-d'),
            'status' => 'approved',
            'verified_by' => $this->adminUser->id,
            'verified_at' => now(),
        ]);

        // Print Invoice
        $invoiceResponse = $this->actingAs($this->adminUser)->get(route('admin.bills.print', $bill));
        $invoiceResponse->assertOk();
        $invoiceResponse->assertSee('INVOICE');
        $invoiceResponse->assertSee('BILL-202609-5001');
        $invoiceResponse->assertSee(setting('isp_name'));
        $invoiceResponse->assertSee(setting('developer_credit'));

        // Print Receipt
        $receiptResponse = $this->actingAs($this->adminUser)->get(route('admin.payments.receipt', $payment));
        $receiptResponse->assertOk();
        $receiptResponse->assertSee('MONEY RECEIPT');
        $receiptResponse->assertSee('PAY-202609-5001');
        $receiptResponse->assertSee('BKASH-VERIFIED-1');
        $receiptResponse->assertSee(setting('isp_name'));
    }
}
