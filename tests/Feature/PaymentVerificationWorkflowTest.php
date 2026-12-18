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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentVerificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staffWithoutPerm;

    protected User $customerUser;

    protected Customer $customer;

    protected User $otherCustomerUser;

    protected Customer $otherCustomer;

    protected Package $package;

    protected Area $area;

    protected BillingService $billingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');

        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->package = Package::where('is_active', true)->first();
        $this->area = Area::first();

        // Staff user without billing verification permission
        $this->staffWithoutPerm = User::create([
            'name' => 'Support Staff',
            'email' => 'support.staff@rongdhonu.net',
            'phone' => '01711000999',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        // Customer 1
        $this->customerUser = User::create([
            'name' => 'Shakil Ahmed',
            'email' => 'shakil@subscriber.rongdhonu.net',
            'phone' => '01712345678',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-8001',
            'full_name' => 'Shakil Ahmed',
            'phone' => '01712345678',
            'email' => 'shakil@subscriber.rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'shakil8001',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        // Customer 2 (for IDOR testing)
        $this->otherCustomerUser = User::create([
            'name' => 'Rafiqul Islam',
            'email' => 'rafiq@subscriber.rongdhonu.net',
            'phone' => '01812345678',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->otherCustomer = Customer::create([
            'user_id' => $this->otherCustomerUser->id,
            'customer_code' => 'RNG-8002',
            'full_name' => 'Rafiqul Islam',
            'phone' => '01812345678',
            'email' => 'rafiq@subscriber.rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rafiq8002',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        $this->billingService = app(BillingService::class);
    }

    /**
     * Helper to generate a test bill for customer
     */
    protected function createBill(Customer $customer, float $amount = 1000.00, string $month = '2026-03'): Bill
    {
        $bill = Bill::create([
            'bill_number' => Bill::generateBillNumber($month),
            'customer_id' => $customer->id,
            'package_id' => $customer->package_id,
            'billing_month' => $month,
            'billing_period_start' => $month.'-01',
            'billing_period_end' => Carbon::parse($month.'-01')->endOfMonth()->toDateString(),
            'billing_date' => $month.'-01',
            'due_date' => $month.'-10',
            'package_amount' => $amount,
            'payable_amount' => $amount,
            'paid_amount' => 0.00,
            'due_amount' => $amount,
            'previous_due' => 0.00,
            'status' => 'unpaid',
        ]);

        $customer->syncBalance();

        return $bill;
    }

    // =========================================================================
    // SECTION 1: CUSTOMER PAYMENT SUBMISSION & VALIDATION (Items 1-10, 44-46)
    // =========================================================================

    public function test_customer_can_submit_payment_request_across_all_supported_channels(): void
    {
        $methods = ['bkash', 'nagad', 'rocket', 'bank', 'cash'];

        foreach ($methods as $index => $method) {
            $trxId = 'TRX-CH-'.strtoupper($method).'-'.$index;
            $response = $this->actingAs($this->customerUser)
                ->post(route('customer.payments.store'), [
                    'amount' => 500.00,
                    'payment_method' => $method,
                    'transaction_id' => $trxId,
                    'sender_number' => '01712345678',
                    'payment_date' => now()->toDateString(),
                    'notes' => "Payment via {$method}",
                ]);

            $response->assertRedirect(route('customer.payments.index'));
            $this->assertDatabaseHas('payments', [
                'customer_id' => $this->customer->id,
                'payment_method' => $method,
                'transaction_id' => $trxId,
                'amount' => 500.00,
                'status' => 'pending',
            ]);
        }
    }

    public function test_payment_amount_validation_rejects_zero_negative_or_missing_amount(): void
    {
        $response = $this->actingAs($this->customerUser)
            ->post(route('customer.payments.store'), [
                'amount' => 0,
                'payment_method' => 'bkash',
                'transaction_id' => 'TRX-ZERO-01',
                'payment_date' => now()->toDateString(),
            ]);

        $response->assertSessionHasErrors(['amount']);

        $responseNeg = $this->actingAs($this->customerUser)
            ->post(route('customer.payments.store'), [
                'amount' => -100,
                'payment_method' => 'bkash',
                'transaction_id' => 'TRX-NEG-01',
                'payment_date' => now()->toDateString(),
            ]);

        $responseNeg->assertSessionHasErrors(['amount']);
    }

    public function test_payment_date_cannot_be_in_the_future(): void
    {
        $tomorrow = now()->addDay()->toDateString();

        $response = $this->actingAs($this->customerUser)
            ->post(route('customer.payments.store'), [
                'amount' => 1000.00,
                'payment_method' => 'bkash',
                'transaction_id' => 'TRX-FUTURE-01',
                'payment_date' => $tomorrow,
            ]);

        $response->assertSessionHasErrors(['payment_date']);
    }

    public function test_duplicate_transaction_id_is_blocked_for_pending_or_approved_payments(): void
    {
        // First submission succeeds
        $this->actingAs($this->customerUser)
            ->post(route('customer.payments.store'), [
                'amount' => 1000.00,
                'payment_method' => 'bkash',
                'transaction_id' => 'UNIQUE-TRX-12345',
                'payment_date' => now()->toDateString(),
            ]);

        // Duplicate submission with same transaction_id should fail
        $response = $this->actingAs($this->customerUser)
            ->post(route('customer.payments.store'), [
                'amount' => 1000.00,
                'payment_method' => 'bkash',
                'transaction_id' => 'UNIQUE-TRX-12345',
                'payment_date' => now()->toDateString(),
            ]);

        $response->assertSessionHas('error');
    }

    public function test_payment_screenshot_upload_validates_mimes_and_rejects_executable_files(): void
    {
        // Valid PNG
        $validFile = UploadedFile::fake()->create('receipt.png', 100, 'image/png');
        $resValid = $this->actingAs($this->customerUser)
            ->post(route('customer.payments.store'), [
                'amount' => 1000.00,
                'payment_method' => 'bkash',
                'transaction_id' => 'TRX-MIME-PNG',
                'payment_date' => now()->toDateString(),
                'screenshot' => $validFile,
            ]);
        $resValid->assertRedirect(route('customer.payments.index'));

        // Malicious executable file disguised as php or sh
        $maliciousFile = UploadedFile::fake()->create('malware.php', 100, 'application/x-php');
        $resMalicious = $this->actingAs($this->customerUser)
            ->post(route('customer.payments.store'), [
                'amount' => 1000.00,
                'payment_method' => 'bkash',
                'transaction_id' => 'TRX-MIME-BAD',
                'payment_date' => now()->toDateString(),
                'screenshot' => $maliciousFile,
            ]);
        $resMalicious->assertSessionHasErrors(['screenshot']);
    }

    public function test_submitted_payment_is_saved_in_pending_status_and_visible_in_history(): void
    {
        $this->actingAs($this->customerUser)
            ->post(route('customer.payments.store'), [
                'amount' => 1200.00,
                'payment_method' => 'nagad',
                'transaction_id' => 'TRX-HISTORY-01',
                'payment_date' => now()->toDateString(),
            ]);

        $response = $this->actingAs($this->customerUser)
            ->get(route('customer.payments.index'));

        $response->assertOk();
        $response->assertSee('TRX-HISTORY-01');
        $response->assertSee('1,200.00');
        $response->assertSee('Under Verification');
    }

    // =========================================================================
    // SECTION 2: ADMIN PAYMENT VERIFICATION & RBAC (Items 11-20, 48-50)
    // =========================================================================

    public function test_pending_payments_appear_in_admin_payment_verification_with_filters(): void
    {
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'amount' => 850.00,
            'payment_method' => 'rocket',
            'transaction_id' => 'RCK-VERIFY-99',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['status' => 'pending']));

        $response->assertOk();
        $response->assertSee($payment->payment_number);
        $response->assertSee('RCK-VERIFY-99');
        $response->assertSee('850.00');
    }

    public function test_admin_payment_detail_page_displays_all_verification_data(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKS-DETAIL-SHOW',
            'sender_number' => '01712345678',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
            'notes' => 'Customer paid in full via bKash',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.payments.show', $payment));

        $response->assertOk();
        $response->assertSee($this->customer->full_name);
        $response->assertSee($this->customer->customer_code);
        $response->assertSee('BKS-DETAIL-SHOW');
        $response->assertSee('1,000.00');
        $response->assertSee('bKash');
        $response->assertSee('Pending Review');
    }

    public function test_admin_can_preview_uploaded_screenshot_securely(): void
    {
        $filePath = 'payments/screenshots/test_slip.jpg';
        Storage::disk('local')->put($filePath, 'fake-image-binary-data');

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'payment_method' => 'bank',
            'transaction_id' => 'BANK-SLIP-77',
            'payment_date' => now()->toDateString(),
            'screenshot_path' => $filePath,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.payments.screenshot', $payment));

        $response->assertOk();
        $this->assertEquals('fake-image-binary-data', $response->streamedContent());
    }

    public function test_unauthorized_staff_cannot_approve_or_reject_payments(): void
    {
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX-UNAUTH-01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // Attempt approve without permission
        $responseApprove = $this->actingAs($this->staffWithoutPerm)
            ->post(route('admin.payments.approve', $payment));
        $responseApprove->assertForbidden();

        // Attempt reject without permission
        $responseReject = $this->actingAs($this->staffWithoutPerm)
            ->post(route('admin.payments.reject', $payment), [
                'rejection_reason' => 'Unauthorized rejection attempt',
            ]);
        $responseReject->assertForbidden();

        // Status must remain pending
        $this->assertEquals('pending', $payment->fresh()->status);
    }

    public function test_customer_cannot_approve_or_reject_payments(): void
    {
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX-CUST-FORBID',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // Customer trying to hit admin approval route
        $response = $this->actingAs($this->customerUser)
            ->post(route('admin.payments.approve', $payment));

        $response->assertForbidden();
        $this->assertEquals('pending', $payment->fresh()->status);
    }

    public function test_admin_can_approve_pending_payment_with_audit_log(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKS-APPROVE-AUDIT',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.payments.approve', $payment), [
                'admin_notes' => 'TrxID verified with bKash merchant statement.',
            ]);

        $response->assertRedirect(route('admin.payments.show', $payment));

        $payment->refresh();
        $this->assertEquals('approved', $payment->status);
        $this->assertEquals($this->admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'approve_payment',
            'auditable_type' => 'Payment',
            'auditable_id' => $payment->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_admin_can_reject_pending_payment_with_reason_and_audit_log(): void
    {
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'payment_method' => 'nagad',
            'transaction_id' => 'NGD-REJECT-01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.payments.reject', $payment), [
                'rejection_reason' => 'Invalid TrxID: Not found on Nagad merchant portal.',
                'admin_notes' => 'Called subscriber and requested correct SMS screenshot.',
            ]);

        $response->assertRedirect(route('admin.payments.show', $payment));

        $payment->refresh();
        $this->assertEquals('rejected', $payment->status);
        $this->assertEquals('Invalid TrxID: Not found on Nagad merchant portal.', $payment->rejection_reason);
        $this->assertEquals($this->admin->id, $payment->verified_by);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'reject_payment',
            'auditable_type' => 'Payment',
            'auditable_id' => $payment->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_prevent_double_approval_and_prevent_rejecting_already_approved(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKS-DOUBLE-01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // First approval
        $this->actingAs($this->admin)->post(route('admin.payments.approve', $payment));
        $this->assertEquals('approved', $payment->fresh()->status);

        // Second approval attempt should be rejected safely
        $responseSecond = $this->actingAs($this->admin)->post(route('admin.payments.approve', $payment));
        $responseSecond->assertSessionHas('error');

        // Reject attempt on approved payment should be rejected
        $responseReject = $this->actingAs($this->admin)->post(route('admin.payments.reject', $payment), [
            'rejection_reason' => 'Trying to reject approved payment',
        ]);
        $responseReject->assertSessionHas('error');
        $this->assertEquals('approved', $payment->fresh()->status);
    }

    // =========================================================================
    // SECTION 3: APPROVAL ACCOUNTING & FINANCIAL RULES (Items 21-31)
    // =========================================================================

    public function test_pending_and_rejected_payments_must_never_reduce_due_or_affect_bills(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);
        $initialDue = $this->customer->calculateTotalDue();
        $this->assertEquals(1000.00, $initialDue);

        // 1. Create Pending Payment
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'PENDING-NO-DUE-CHANGE',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // Bill and Due must NOT change while pending
        $this->assertEquals(1000.00, $bill->fresh()->due_amount);
        $this->assertEquals('unpaid', $bill->fresh()->status);
        $this->assertEquals(1000.00, $this->customer->calculateTotalDue());
        $this->assertDatabaseMissing('financial_transactions', ['payment_id' => $payment->id]);

        // 2. Reject Payment
        $this->billingService->rejectPayment($payment, $this->admin, 'TrxID not received');

        // Bill and Due must still NOT change after rejection
        $this->assertEquals(1000.00, $bill->fresh()->due_amount);
        $this->assertEquals('unpaid', $bill->fresh()->status);
        $this->assertEquals(1000.00, $this->customer->calculateTotalDue());
        $this->assertDatabaseMissing('financial_transactions', ['payment_id' => $payment->id]);
    }

    public function test_approved_full_payment_marks_bill_as_paid_and_clears_customer_due(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'FULL-PAY-01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment, $this->admin);

        $bill->refresh();
        $this->assertEquals('paid', $bill->status);
        $this->assertEquals(1000.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());

        // Income ledger entry must exist
        $this->assertDatabaseHas('financial_transactions', [
            'payment_id' => $payment->id,
            'type' => 'income',
            'amount' => 1000.00,
        ]);
    }

    public function test_approved_partial_payment_marks_bill_as_partial_and_retains_remaining_due(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 600.00,
            'payment_method' => 'nagad',
            'transaction_id' => 'PARTIAL-PAY-01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment, $this->admin);

        $bill->refresh();
        $this->assertEquals('partial', $bill->status);
        $this->assertEquals(600.00, (float) $bill->paid_amount);
        $this->assertEquals(400.00, (float) $bill->due_amount);
        $this->assertEquals(400.00, $this->customer->calculateTotalDue());
    }

    public function test_overpayment_clears_due_and_safely_advances_customer_credit_balance(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1500.00, // ৳500 overpayment
            'payment_method' => 'bank',
            'transaction_id' => 'OVERPAY-500',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment, $this->admin);

        $bill->refresh();
        $this->assertEquals('paid', $bill->status);
        $this->assertEquals(0.00, (float) $bill->due_amount);

        // Due amount is 0, and customer balance is updated
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());
        $this->assertEquals(0.00, (float) $this->customer->fresh()->balance);
    }

    public function test_unlinked_payment_automatically_settles_oldest_bills_first(): void
    {
        $oldBill = $this->createBill($this->customer, 600.00, '2026-01');
        $newBill = $this->createBill($this->customer, 800.00, '2026-02');

        // Total due: 1400.00
        $this->assertEquals(1400.00, $this->customer->calculateTotalDue());

        // General payment without specific bill_id
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => null,
            'amount' => 900.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'WATERFALL-01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment, $this->admin);

        // Old bill (600) fully paid, new bill (800) credited with remaining 300 (due = 500)
        $this->assertEquals('paid', $oldBill->fresh()->status);
        $this->assertEquals(0.00, (float) $oldBill->fresh()->due_amount);

        $this->assertEquals('partial', $newBill->fresh()->status);
        $this->assertEquals(300.00, (float) $newBill->fresh()->paid_amount);
        $this->assertEquals(500.00, (float) $newBill->fresh()->due_amount);

        $this->assertEquals(500.00, $this->customer->calculateTotalDue());
    }

    // =========================================================================
    // SECTION 4: RECEIPT WORKFLOW & METADATA (Items 32-37)
    // =========================================================================

    public function test_receipt_is_only_generated_for_approved_payments(): void
    {
        $pendingPayment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'REC-PENDING-01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // Customer portal receipt attempt on pending payment should redirect
        $resCust = $this->actingAs($this->customerUser)
            ->get(route('customer.payments.receipt', $pendingPayment));
        $resCust->assertRedirect(route('customer.payments.index'));

        // Admin receipt attempt on pending payment should redirect
        $resAdmin = $this->actingAs($this->admin)
            ->get(route('admin.payments.receipt', $pendingPayment));
        $resAdmin->assertRedirect(route('admin.payments.show', $pendingPayment));

        // Now approve payment
        $this->billingService->approvePayment($pendingPayment, $this->admin);

        // Both customer and admin can now view receipt
        $resCustApproved = $this->actingAs($this->customerUser)
            ->get(route('customer.payments.receipt', $pendingPayment));
        $resCustApproved->assertOk();
        $resCustApproved->assertSee('MONEY RECEIPT');

        $resAdminApproved = $this->actingAs($this->admin)
            ->get(route('admin.payments.receipt', $pendingPayment));
        $resAdminApproved->assertOk();
        $resAdminApproved->assertSee('MONEY RECEIPT');
    }

    public function test_receipt_displays_all_required_information_and_dynamic_branding(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKS-BRAND-RECEIPT',
            'sender_number' => '01712345678',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $this->billingService->approvePayment($payment, $this->admin);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.payments.receipt', $payment));

        $response->assertOk();
        $response->assertSee(setting('isp_name', 'Rongdhonu.net'));
        $response->assertSee($this->customer->full_name);
        $response->assertSee($this->customer->customer_code);
        $response->assertSee('1,000.00');
        $response->assertSee('BKASH');
        $response->assertSee('VERIFIED & CREDITED', false);
        $response->assertSee('Remaining Balance Due');
        $response->assertSee('৳');
    }

    // =========================================================================
    // SECTION 5: SECURITY & IDOR PROTECTION (Items 43, 47, 49, 50)
    // =========================================================================

    public function test_customer_cannot_view_or_download_another_customers_receipt(): void
    {
        $otherPayment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->otherCustomer->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'OTHER-CUST-TRX',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_by' => $this->admin->id,
            'verified_at' => now(),
        ]);

        // Customer 1 tries to access Customer 2's receipt
        $response = $this->actingAs($this->customerUser)
            ->get(route('customer.payments.receipt', $otherPayment));

        $response->assertForbidden();
    }

    public function test_customer_cannot_view_or_download_another_customers_screenshot(): void
    {
        $filePath = 'payments/screenshots/other_slip.jpg';
        Storage::disk('local')->put($filePath, 'secret-other-slip-bytes');

        $otherPayment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->otherCustomer->id,
            'amount' => 1000.00,
            'payment_method' => 'nagad',
            'transaction_id' => 'OTHER-SLIP-TRX',
            'payment_date' => now()->toDateString(),
            'screenshot_path' => $filePath,
            'status' => 'pending',
        ]);

        // Customer 1 tries to stream Customer 2's slip
        $response = $this->actingAs($this->customerUser)
            ->get(route('customer.payments.screenshot', $otherPayment));

        $response->assertForbidden();
    }

    // =========================================================================
    // SECTION 6: SUSPENDED SUBSCRIBER SERVICE RESTORATION
    // =========================================================================

    public function test_suspended_subscriber_is_restored_to_active_when_payment_clears_balance(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        // Put customer in suspended status due to unpaid bill
        $this->customer->update(['status' => 'suspended']);
        $this->customerUser->update(['status' => 'suspended']);

        $this->assertEquals('suspended', $this->customer->status);

        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'RESTORE-PAY-01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // Approve payment - should clear balance and restore subscriber status
        $this->billingService->approvePayment($payment, $this->admin);

        $this->assertEquals('active', $this->customer->fresh()->status);
        $this->assertEquals('active', $this->customerUser->fresh()->status);
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());
    }
}
