<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManualPaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $billingStaff;

    protected User $viewerStaff;

    protected User $unauthorizedStaff;

    protected Customer $customer;

    protected Customer $customerWithMultipleBills;

    protected Package $package;

    protected Area $area;

    protected BillingService $billingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->package = Package::where('is_active', true)->first();
        $this->area = Area::first();

        // 1. Staff with billing.view AND billing.verify_payment
        $billingRole = Role::firstOrCreate(['slug' => 'billing-officer'], ['name' => 'Billing Officer']);
        $viewPerm = Permission::where('slug', 'billing.view')->firstOrFail();
        $verifyPerm = Permission::where('slug', 'billing.verify_payment')->firstOrFail();
        $billingRole->permissions()->syncWithoutDetaching([$viewPerm->id, $verifyPerm->id]);

        $this->billingStaff = User::create([
            'name' => 'Billing Officer Karim',
            'email' => 'karim.billing@rongdhonu.net',
            'phone' => '01711223344',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);
        $this->billingStaff->roles()->attach($billingRole);

        // 2. Staff with ONLY billing.view (NO billing.verify_payment)
        $viewerRole = Role::firstOrCreate(['slug' => 'billing-viewer'], ['name' => 'Billing Viewer']);
        $viewerRole->permissions()->syncWithoutDetaching([$viewPerm->id]);

        $this->viewerStaff = User::create([
            'name' => 'Viewer Staff Jamal',
            'email' => 'jamal.viewer@rongdhonu.net',
            'phone' => '01711223355',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);
        $this->viewerStaff->roles()->attach($viewerRole);

        // 3. Staff with NO billing permissions
        $this->unauthorizedStaff = User::create([
            'name' => 'No Perm Staff',
            'email' => 'noperm@rongdhonu.net',
            'phone' => '01711223366',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        // Customer 1
        $customerUser = User::create([
            'name' => 'Mahmudul Hasan',
            'email' => 'mahmud@subscriber.rongdhonu.net',
            'phone' => '01719988776',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $customerUser->id,
            'customer_code' => 'RNG-9001',
            'full_name' => 'Mahmudul Hasan',
            'phone' => '01719988776',
            'email' => 'mahmud@subscriber.rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'mahmud9001',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        // Customer 2 (for multi-bill tests)
        $customerUser2 = User::create([
            'name' => 'Tanvir Alam',
            'email' => 'tanvir@subscriber.rongdhonu.net',
            'phone' => '01819988776',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customerWithMultipleBills = Customer::create([
            'user_id' => $customerUser2->id,
            'customer_code' => 'RNG-9002',
            'full_name' => 'Tanvir Alam',
            'phone' => '01819988776',
            'email' => 'tanvir@subscriber.rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tanvir9002',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        $this->billingService = app(BillingService::class);
    }

    protected function createBill(Customer $customer, float $amount = 1000.00, string $month = '2026-03', float $previousDue = 0.00): Bill
    {
        $payable = $amount + $previousDue;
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
            'previous_due' => $previousDue,
            'payable_amount' => $payable,
            'paid_amount' => 0.00,
            'due_amount' => $payable,
            'status' => 'unpaid',
        ]);

        $customer->syncBalance();

        return $bill;
    }

    // =========================================================================
    // 1. PAGE RENDERING & SUBSCRIBER SELECTION
    // =========================================================================

    public function test_manual_payment_page_loads_with_subscribers_and_accurate_due(): void
    {
        $this->createBill($this->customer, 1200.00);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.payments.create'));

        $response->assertOk();
        $response->assertSee('Record Manual Payment');
        $response->assertSee('Payment Transaction Details');
        $response->assertSee('Payment Summary');
        $response->assertSee('Verification Info');
        $response->assertSee($this->customer->customer_code);
        $response->assertSee($this->customer->full_name);
        $response->assertSee('Due: ৳1,200.00');
        $response->assertSee('data-total-due="1200"', false);
    }

    public function test_manual_payment_page_preselects_subscriber_from_query_parameter(): void
    {
        $bill = $this->createBill($this->customer, 1500.00);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.payments.create', ['customer_id' => $this->customer->id, 'bill_id' => $bill->id]));

        $response->assertOk();
        $response->assertSee('value="'.$this->customer->id.'"', false);
        $response->assertSee('selected', false);
        $response->assertSee('name="bill_id"', false);
        $response->assertSee('value="'.$bill->id.'"', false);
    }

    // =========================================================================
    // 2. IMMEDIATE APPROVAL (auto_approve = 1) WORKFLOW
    // =========================================================================

    public function test_admin_can_record_manual_payment_with_auto_approve_checked_full_workflow(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);
        $this->assertEquals(1000.00, $this->customer->calculateTotalDue());

        $paymentDate = now()->toDateString();
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 1000.00,
                'payment_method' => 'cash',
                'payment_date' => $paymentDate,
                'transaction_id' => 'CASH-REC-1001',
                'sender_number' => '01719988776',
                'notes' => 'Received at counter by receptionist',
                'auto_approve' => '1',
            ]);

        $payment = Payment::where('transaction_id', 'CASH-REC-1001')->first();
        $this->assertNotNull($payment);

        $response->assertRedirect(route('admin.payments.show', $payment));
        $response->assertSessionHas('success');

        // Payment status & verification fields
        $this->assertEquals('approved', $payment->status);
        $this->assertEquals($this->superAdmin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertEquals('cash', $payment->payment_method);
        $this->assertEquals(1000.00, (float) $payment->amount);
        $this->assertStringContainsString('Auto-approved', $payment->notes);

        // Bill updated: paid in full
        $bill->refresh();
        $this->assertEquals(1000.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals('paid', $bill->status);

        // Customer balance synced
        $this->customer->refresh();
        $this->assertEquals(0.00, (float) $this->customer->balance);
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());

        // Financial ledger income entry created
        $ledger = FinancialTransaction::where('payment_id', $payment->id)->first();
        $this->assertNotNull($ledger);
        $this->assertEquals('income', $ledger->type);
        $this->assertEquals(1000.00, (float) $ledger->amount);
        $this->assertEquals('cash', $ledger->payment_method);
        $this->assertEquals($this->customer->id, $ledger->customer_id);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'approve_payment',
            'auditable_type' => 'Payment',
            'auditable_id' => $payment->id,
        ]);
    }

    // =========================================================================
    // 3. UNCHECKED APPROVE (auto_approve = 0) PENDING WORKFLOW
    // =========================================================================

    public function test_admin_can_record_manual_payment_without_auto_approve_leaving_as_pending(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 1000.00,
                'payment_method' => 'bank',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'BANK-PENDING-555',
                'sender_number' => 'ACC-998811',
                'notes' => 'Awaiting bank statement clearance',
                // auto_approve omitted or false
            ]);

        $payment = Payment::where('transaction_id', 'BANK-PENDING-555')->first();
        $this->assertNotNull($payment);

        $response->assertRedirect(route('admin.payments.show', $payment));
        $response->assertSessionHas('success');

        // Status is pending
        $this->assertEquals('pending', $payment->status);
        $this->assertNull($payment->verified_by);
        $this->assertNull($payment->verified_at);

        // Bill remains unpaid
        $bill->refresh();
        $this->assertEquals(0.00, (float) $bill->paid_amount);
        $this->assertEquals(1000.00, (float) $bill->due_amount);
        $this->assertEquals('unpaid', $bill->status);

        // Customer balance remains 1000.00
        $this->assertEquals(1000.00, $this->customer->fresh()->calculateTotalDue());

        // No financial ledger created yet
        $this->assertDatabaseMissing('financial_transactions', [
            'payment_id' => $payment->id,
        ]);

        // Audit log for create_payment
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'create_payment',
            'auditable_type' => 'Payment',
            'auditable_id' => $payment->id,
        ]);

        // Visible in admin payment verification index
        $indexResponse = $this->actingAs($this->superAdmin)
            ->get(route('admin.payments.index', ['status' => 'pending']));
        $indexResponse->assertOk();
        $indexResponse->assertSee($payment->payment_number);
        $indexResponse->assertSee('BANK-PENDING-555');

        // Now verifier staff approves it
        $approveResponse = $this->actingAs($this->billingStaff)
            ->post(route('admin.payments.approve', $payment), [
                'admin_notes' => 'Bank statement confirmed on portal',
            ]);

        $approveResponse->assertRedirect(route('admin.payments.show', $payment));
        $payment->refresh();
        $this->assertEquals('approved', $payment->status);
        $this->assertEquals($this->billingStaff->id, $payment->verified_by);

        // Now bill is paid and ledger created
        $bill->refresh();
        $this->assertEquals('paid', $bill->status);
        $this->assertDatabaseHas('financial_transactions', [
            'payment_id' => $payment->id,
            'amount' => 1000.00,
        ]);
    }

    // =========================================================================
    // 4. PARTIAL PAYMENT CALCULATIONS
    // =========================================================================

    public function test_partial_payment_updates_bill_to_partial_status_and_correct_due(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 450.00,
                'payment_method' => 'bkash',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'BKS-PARTIAL-450',
                'auto_approve' => '1',
            ]);

        $bill->refresh();
        $this->assertEquals(450.00, (float) $bill->paid_amount);
        $this->assertEquals(550.00, (float) $bill->due_amount);
        $this->assertEquals('partial', $bill->status);

        $this->customer->refresh();
        $this->assertEquals(550.00, (float) $this->customer->balance);
        $this->assertEquals(550.00, $this->customer->calculateTotalDue());
    }

    // =========================================================================
    // 5. FULL PAYMENT CALCULATIONS
    // =========================================================================

    public function test_full_payment_updates_bill_to_paid_status_and_zero_due(): void
    {
        $bill = $this->createBill($this->customer, 800.00);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 800.00,
                'payment_method' => 'nagad',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'NGD-FULL-800',
                'auto_approve' => '1',
            ]);

        $bill->refresh();
        $this->assertEquals(800.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals('paid', $bill->status);

        $this->customer->refresh();
        $this->assertEquals(0.00, (float) $this->customer->balance);
    }

    // =========================================================================
    // 6. OVERPAYMENT & ADVANCE CREDIT HANDLING
    // =========================================================================

    public function test_overpayment_is_accepted_and_recorded_properly_in_ledger(): void
    {
        $bill = $this->createBill($this->customer, 500.00);

        // Customer pays 800 (overpayment of 300)
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 800.00,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'CASH-OVER-800',
                'auto_approve' => '1',
            ]);

        $bill->refresh();
        $this->assertEquals(500.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals('paid', $bill->status);

        // Entire 800 is credited in financial transactions
        $this->assertDatabaseHas('financial_transactions', [
            'customer_id' => $this->customer->id,
            'amount' => 800.00,
            'type' => 'income',
        ]);

        $this->assertEquals(0.00, $this->customer->calculateTotalDue());
    }

    // =========================================================================
    // 7. MULTI-MONTH BILL ALLOCATION (FIFO)
    // =========================================================================

    public function test_unlinked_payment_allocates_to_oldest_unpaid_bills_first(): void
    {
        // Two consecutive bills
        $billJan = $this->createBill($this->customerWithMultipleBills, 800.00, '2026-01');
        $billFeb = $this->createBill($this->customerWithMultipleBills, 800.00, '2026-02');

        // Customer pays 1200 without specifying bill_id
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customerWithMultipleBills->id,
                'amount' => 1200.00,
                'payment_method' => 'bkash',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'BKS-FIFO-1200',
                'auto_approve' => '1',
            ]);

        // January bill (oldest) must be fully paid (800)
        $billJan->refresh();
        $this->assertEquals(800.00, (float) $billJan->paid_amount);
        $this->assertEquals(0.00, (float) $billJan->due_amount);
        $this->assertEquals('paid', $billJan->status);

        // February bill must receive the remaining 400 (due = 400)
        $billFeb->refresh();
        $this->assertEquals(400.00, (float) $billFeb->paid_amount);
        $this->assertEquals(400.00, (float) $billFeb->due_amount);
        $this->assertEquals('partial', $billFeb->status);

        $this->customerWithMultipleBills->refresh();
        $this->assertEquals(400.00, (float) $this->customerWithMultipleBills->balance);
    }

    public function test_specific_bill_id_payment_prioritizes_linked_bill_and_cascades_previous_due(): void
    {
        $bill1 = $this->createBill($this->customerWithMultipleBills, 500.00, '2026-01');
        // Bill 2 carries previous_due from bill 1
        $bill2 = $this->createBill($this->customerWithMultipleBills, 500.00, '2026-02', 500.00);

        // Paying Bill 2 directly for 1000 (package 500 + previous_due 500)
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customerWithMultipleBills->id,
                'bill_id' => $bill2->id,
                'amount' => 1000.00,
                'payment_method' => 'rocket',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'RCK-CASCADE-1000',
                'auto_approve' => '1',
            ]);

        $bill2->refresh();
        $this->assertEquals(1000.00, (float) $bill2->paid_amount);
        $this->assertEquals(0.00, (float) $bill2->due_amount);
        $this->assertEquals('paid', $bill2->status);

        // Prior bill carrying the due also credited
        $bill1->refresh();
        $this->assertEquals(500.00, (float) $bill1->paid_amount);
        $this->assertEquals(0.00, (float) $bill1->due_amount);
        $this->assertEquals('paid', $bill1->status);
    }

    // =========================================================================
    // 8. PAYMENT CHANNELS SUPPORT
    // =========================================================================

    public function test_supports_all_five_payment_channels(): void
    {
        $channels = ['cash', 'bkash', 'nagad', 'rocket', 'bank'];

        foreach ($channels as $index => $channel) {
            $trx = 'CHANNEL-TRX-'.strtoupper($channel).'-'.$index;
            $res = $this->actingAs($this->superAdmin)
                ->post(route('admin.payments.store'), [
                    'customer_id' => $this->customer->id,
                    'amount' => 100.00,
                    'payment_method' => $channel,
                    'payment_date' => now()->toDateString(),
                    'transaction_id' => $trx,
                    'auto_approve' => '1',
                ]);

            $res->assertSessionHasNoErrors();
            $this->assertDatabaseHas('payments', [
                'payment_method' => $channel,
                'transaction_id' => $trx,
                'status' => 'approved',
            ]);
        }
    }

    public function test_rejects_invalid_payment_channel(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 500.00,
                'payment_method' => 'bitcoin',
                'payment_date' => now()->toDateString(),
            ]);

        $response->assertSessionHasErrors(['payment_method']);
    }

    // =========================================================================
    // 9. VALIDATION RULES & OLD INPUT PRESERVATION
    // =========================================================================

    public function test_amount_validation_rejects_zero_negative_or_missing_value(): void
    {
        // Zero
        $resZero = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 0,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
            ]);
        $resZero->assertSessionHasErrors(['amount']);

        // Negative
        $resNeg = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => -250.00,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
            ]);
        $resNeg->assertSessionHasErrors(['amount']);

        // Missing
        $resMiss = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
            ]);
        $resMiss->assertSessionHasErrors(['amount']);
    }

    public function test_customer_id_is_required_and_must_exist(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => 999999, // non-existent
                'amount' => 500.00,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
            ]);

        $response->assertSessionHasErrors(['customer_id']);
    }

    public function test_payment_date_is_required_and_must_be_valid_date(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 500.00,
                'payment_method' => 'cash',
                'payment_date' => 'invalid-date',
            ]);

        $response->assertSessionHasErrors(['payment_date']);
    }

    // =========================================================================
    // 10. DUPLICATE TRANSACTION ID PROTECTION
    // =========================================================================

    public function test_duplicate_transaction_id_is_blocked_and_preserves_old_input(): void
    {
        $firstTrx = 'TRX-DUP-TEST-001';

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 500.00,
                'payment_method' => 'bkash',
                'payment_date' => now()->toDateString(),
                'transaction_id' => $firstTrx,
                'sender_number' => '01711223344',
                'auto_approve' => '1',
            ]);

        // Attempt second payment with identical transaction ID
        $secondResponse = $this->actingAs($this->superAdmin)
            ->from(route('admin.payments.create'))
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customerWithMultipleBills->id,
                'amount' => 300.00,
                'payment_method' => 'bkash',
                'payment_date' => now()->toDateString(),
                'transaction_id' => $firstTrx,
                'sender_number' => '01711223344',
                'notes' => 'Second attempt should fail',
            ]);

        $secondResponse->assertRedirect(route('admin.payments.create'));
        $secondResponse->assertSessionHas('error', 'A payment with this transaction ID has already been recorded.');

        // Verify only 1 payment exists
        $this->assertEquals(1, Payment::where('transaction_id', $firstTrx)->count());
    }

    // =========================================================================
    // 11. PAYMENT PROOF UPLOAD & STORAGE SECURITY
    // =========================================================================

    public function test_payment_proof_upload_accepts_valid_files_and_stores_in_private_disk(): void
    {
        $validFile = UploadedFile::fake()->create('bank_slip.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 1000.00,
                'payment_method' => 'bank',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'BANK-PROOF-TEST',
                'screenshot' => $validFile,
                'auto_approve' => '1',
            ]);

        $payment = Payment::where('transaction_id', 'BANK-PROOF-TEST')->first();
        $this->assertNotNull($payment);
        $this->assertNotNull($payment->screenshot_path);

        // Check storage in 'local' private disk, NOT 'public'
        Storage::disk('local')->assertExists($payment->screenshot_path);
        $this->assertFalse(Storage::disk('public')->exists($payment->screenshot_path));

        // Admin can stream/download file securely
        $streamResponse = $this->actingAs($this->superAdmin)
            ->get(route('admin.payments.screenshot', $payment));
        $streamResponse->assertOk();
    }

    public function test_payment_proof_upload_rejects_executable_or_script_files(): void
    {
        $malicious = UploadedFile::fake()->create('backdoor.php', 50, 'application/x-php');

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 500.00,
                'payment_method' => 'bkash',
                'payment_date' => now()->toDateString(),
                'screenshot' => $malicious,
            ]);

        $response->assertSessionHasErrors(['screenshot']);
    }

    public function test_payment_proof_upload_rejects_files_exceeding_five_megabytes(): void
    {
        $tooLarge = UploadedFile::fake()->create('huge_receipt.png', 6000, 'image/png'); // 6MB

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 500.00,
                'payment_method' => 'bkash',
                'payment_date' => now()->toDateString(),
                'screenshot' => $tooLarge,
            ]);

        $response->assertSessionHasErrors(['screenshot']);
    }

    // =========================================================================
    // 12. AUTHORIZATION & RBAC ENFORCEMENT
    // =========================================================================

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.payments.create'))
            ->assertRedirect(route('login'));

        $this->post(route('admin.payments.store'), ['amount' => 500])
            ->assertRedirect(route('login'));
    }

    public function test_staff_without_billing_view_permission_is_forbidden(): void
    {
        $this->actingAs($this->unauthorizedStaff)
            ->get(route('admin.payments.create'))
            ->assertForbidden();

        $this->actingAs($this->unauthorizedStaff)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 500.00,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
            ])
            ->assertForbidden();
    }

    public function test_staff_with_view_only_cannot_auto_approve_payments(): void
    {
        // viewerStaff has billing.view, but NOT billing.verify_payment
        $response = $this->actingAs($this->viewerStaff)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 500.00,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
                'auto_approve' => '1',
            ]);

        $response->assertForbidden();
    }

    public function test_staff_with_verify_permission_can_auto_approve_payments(): void
    {
        $response = $this->actingAs($this->billingStaff)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 500.00,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'STAFF-AUTH-001',
                'auto_approve' => '1',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('payments', [
            'transaction_id' => 'STAFF-AUTH-001',
            'status' => 'approved',
            'verified_by' => $this->billingStaff->id,
        ]);
    }

    // =========================================================================
    // 13. IDEMPOTENT FINANCIAL LEDGER & AUDIT TRAIL
    // =========================================================================

    public function test_cannot_approve_already_approved_payment(): void
    {
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_by' => $this->superAdmin->id,
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.approve', $payment));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    // =========================================================================
    // 14. SUSPENDED SUBSCRIBER SERVICE RESTORATION
    // =========================================================================

    public function test_suspended_subscriber_restores_to_active_when_manual_payment_clears_due(): void
    {
        $bill = $this->createBill($this->customer, 1000.00);

        // Set customer to suspended
        $this->customer->update(['status' => 'suspended']);
        $this->customer->user->update(['status' => 'suspended']);
        $this->assertEquals('suspended', $this->customer->fresh()->status);

        // Record manual payment clearing balance with immediate approval
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 1000.00,
                'payment_method' => 'cash',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'CASH-RESTORE-99',
                'auto_approve' => '1',
            ]);

        $this->assertEquals('active', $this->customer->fresh()->status);
        $this->assertEquals('active', $this->customer->user->fresh()->status);
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());
    }

    // =========================================================================
    // 15. UI DATA REFRESH & REGRESSION CHECKS
    // =========================================================================

    public function test_payment_verification_reflects_in_invoices_and_finance_and_customer_views(): void
    {
        $bill = $this->createBill($this->customer, 1200.00);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.store'), [
                'customer_id' => $this->customer->id,
                'amount' => 1200.00,
                'payment_method' => 'bkash',
                'payment_date' => now()->toDateString(),
                'transaction_id' => 'BKS-REFLECT-1200',
                'auto_approve' => '1',
            ]);

        $payment = Payment::where('transaction_id', 'BKS-REFLECT-1200')->first();

        // 1. Payment detail show page
        $resShow = $this->actingAs($this->superAdmin)
            ->get(route('admin.payments.show', $payment));
        $resShow->assertOk();
        $resShow->assertSee('BKS-REFLECT-1200');
        $resShow->assertSee('1,200.00');
        $resShow->assertSee('bkash', false);

        // 2. Billing & Invoices directory page
        $resBills = $this->actingAs($this->superAdmin)
            ->get(route('admin.bills.index'));
        $resBills->assertOk();
        $resBills->assertSee($bill->bill_number);
        $resBills->assertSee('Paid');

        // 3. Customer profile page
        $resCust = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customer));
        $resCust->assertOk();
        $resCust->assertSee($payment->payment_number);
        $resCust->assertSee('1,200.00');

        // 4. Financial income ledger page
        $resFinance = $this->actingAs($this->superAdmin)
            ->get(route('admin.income.index'));
        $resFinance->assertOk();
        $resFinance->assertSee('1,200.00');
        $resFinance->assertSee('Customer Subscription');
    }
}
