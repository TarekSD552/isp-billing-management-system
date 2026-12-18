<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReply;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Router;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\BillingService;
use App\Services\Dashboard\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterSystemAuditVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $accountantUser;

    protected User $techUser;

    protected User $customerUserA;

    protected Customer $customerA;

    protected User $customerUserB;

    protected Customer $customerB;

    protected Area $area;

    protected Package $package;

    protected Router $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('local');

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $accountantRole = Role::where('slug', 'accountant')->first();
        $techRole = Role::where('slug', 'technician')->first();

        // Accountant User
        $this->accountantUser = User::create([
            'name' => 'Accountant Aaron',
            'email' => 'audit.accountant@rongdhonu.net',
            'phone' => '01710099001',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($accountantRole) {
            $this->accountantUser->roles()->sync([$accountantRole->id]);
        }

        // Field Technician User
        $this->techUser = User::create([
            'name' => 'Technician Tom',
            'email' => 'audit.tech@rongdhonu.net',
            'phone' => '01710099002',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($techRole) {
            $this->techUser->roles()->sync([$techRole->id]);
        }

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur Core Area', 'code' => 'MIR-01']);
        $this->package = Package::first() ?? Package::create(['name' => 'Fiber 20M', 'price' => 800.00, 'speed_mbps' => 20]);

        // Router (Simulated offline/unreachable)
        $this->router = Router::first() ?? Router::create([
            'name' => 'Core Gateway MikroTik',
            'ip_address' => '10.255.255.254',
            'username' => 'api_admin',
            'password' => 'secret',
            'port' => 8728,
            'status' => 'offline',
        ]);

        // Customer A
        $this->customerUserA = User::create([
            'name' => 'Customer Alice',
            'email' => 'alice.audit@rongdhonu.test',
            'phone' => '01810099001',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        $this->customerA = Customer::create([
            'user_id' => $this->customerUserA->id,
            'customer_code' => 'RNG-AUDIT-01',
            'full_name' => 'Customer Alice',
            'phone' => '01810099001',
            'email' => 'alice.audit@rongdhonu.test',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'alice_audit_isp',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => 0.00,
            'expiry_date' => Carbon::now('Asia/Dhaka')->addMonth()->toDateString(),
        ]);

        // Customer B
        $this->customerUserB = User::create([
            'name' => 'Customer Bobbie',
            'email' => 'bobbie.audit@rongdhonu.test',
            'phone' => '01810099002',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        $this->customerB = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'RNG-AUDIT-02',
            'full_name' => 'Customer Bobbie',
            'phone' => '01810099002',
            'email' => 'bobbie.audit@rongdhonu.test',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'bobbie_audit_isp',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => 0.00,
            'expiry_date' => Carbon::now('Asia/Dhaka')->addMonth()->toDateString(),
        ]);
    }

    // =========================================================================
    // 1. DASHBOARD & EXPIRY BOUNDARY AUDIT
    // =========================================================================

    public function test_dashboard_and_expiry_calculations_distinguish_past_and_future_boundaries(): void
    {
        $now = Carbon::now('Asia/Dhaka');
        $today = $now->copy()->startOfDay();

        // Setup test customers at precise boundaries
        $testCases = [
            // Past Expirations (Expired Ago)
            ['code' => 'EXP-TODAY', 'date' => $today->toDateString(), 'status' => 'expired'],
            ['code' => 'EXP-1D', 'date' => $today->copy()->subDays(1)->toDateString(), 'status' => 'expired'],
            ['code' => 'EXP-2D', 'date' => $today->copy()->subDays(2)->toDateString(), 'status' => 'expired'],
            ['code' => 'EXP-3D', 'date' => $today->copy()->subDays(3)->toDateString(), 'status' => 'expired'],
            ['code' => 'EXP-7D', 'date' => $today->copy()->subDays(7)->toDateString(), 'status' => 'expired'],

            // Future Expirations (Expiring Soon)
            ['code' => 'ING-TODAY', 'date' => $today->toDateString(), 'status' => 'active'],
            ['code' => 'ING-TOMORROW', 'date' => $today->copy()->addDays(1)->toDateString(), 'status' => 'active'],
            ['code' => 'ING-2D', 'date' => $today->copy()->addDays(2)->toDateString(), 'status' => 'active'],
            ['code' => 'ING-3D', 'date' => $today->copy()->addDays(3)->toDateString(), 'status' => 'active'],
            ['code' => 'ING-7D', 'date' => $today->copy()->addDays(7)->toDateString(), 'status' => 'active'],
        ];

        foreach ($testCases as $case) {
            Customer::create([
                'customer_code' => $case['code'],
                'full_name' => "User {$case['code']}",
                'phone' => '019'.rand(10000000, 99999999),
                'area_id' => $this->area->id,
                'package_id' => $this->package->id,
                'monthly_bill' => 800.00,
                'connection_type' => 'pppoe',
                'pppoe_username' => strtolower($case['code']),
                'pppoe_password' => 'secret123',
                'status' => $case['status'],
                'expiry_date' => $case['date'],
            ]);
        }

        $dashboardService = app(DashboardService::class);
        $metrics = $dashboardService->getCustomerMetrics($now);

        // Verify Past Expiry counts
        $this->assertGreaterThanOrEqual(1, $metrics['expired_today']);
        $this->assertGreaterThanOrEqual(1, $metrics['expired_1_day']);
        $this->assertGreaterThanOrEqual(1, $metrics['expired_2_days']);
        $this->assertGreaterThanOrEqual(1, $metrics['expired_3_days']);
        $this->assertGreaterThanOrEqual(1, $metrics['expired_7_days']);

        // Verify Future Expiring counts
        $this->assertGreaterThanOrEqual(1, $metrics['expiring_today']);
        $this->assertGreaterThanOrEqual(1, $metrics['expiring_tomorrow']);
        $this->assertGreaterThanOrEqual(1, $metrics['expiring_2_days']);
        $this->assertGreaterThanOrEqual(1, $metrics['expiring_3_days']);
        $this->assertGreaterThanOrEqual(1, $metrics['expiring_7_days']);

        // Verify Customer Index filters correctly by expiry query parameters
        $res1d = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['expiry' => 'expired_1_day']));
        $res1d->assertOk();
        $res1d->assertSee('EXP-1D');
        $res1d->assertDontSee('EXP-7D');

        $res7d = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['expiry' => 'expired_7_days']));
        $res7d->assertOk();
        $res7d->assertSee('EXP-7D');
        $res7d->assertDontSee('EXP-1D');

        $resTom = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['expiry' => 'expiring_tomorrow']));
        $resTom->assertOk();
        $resTom->assertSee('ING-TOMORROW');
        $resTom->assertDontSee('EXP-1D');
    }

    // =========================================================================
    // 2. SCHEDULER IDEMPOTENCY & BILLING DUPLICATION AUDIT
    // =========================================================================

    public function test_monthly_billing_generation_is_strictly_idempotent(): void
    {
        $billingService = app(BillingService::class);
        $month = Carbon::now('Asia/Dhaka')->format('Y-m');

        // Run 1st time
        $run1 = $billingService->generateMonthlyBills($month);
        $this->assertGreaterThan(0, $run1['created']);

        $billCountAfterRun1 = Bill::where('billing_month', $month)->count();

        // Run 2nd time immediately
        $run2 = $billingService->generateMonthlyBills($month);
        $this->assertEquals(0, $run2['created'], 'Second billing run must not generate duplicate bills');
        $this->assertGreaterThan(0, $run2['skipped'], 'Eligible customers must be skipped safely');

        $billCountAfterRun2 = Bill::where('billing_month', $month)->count();
        $this->assertEquals($billCountAfterRun1, $billCountAfterRun2, 'Bill record count must not change on duplicate execution');
    }

    public function test_reminder_scheduler_avoids_duplicate_notifications(): void
    {
        $today = Carbon::today('Asia/Dhaka')->toDateString();

        // Create an overdue bill for Customer A
        Bill::create([
            'bill_number' => 'BILL-AUDIT-REM',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->package->id,
            'billing_month' => Carbon::now('Asia/Dhaka')->format('Y-m'),
            'billing_date' => Carbon::now('Asia/Dhaka')->startOfMonth()->toDateString(),
            'due_date' => Carbon::now('Asia/Dhaka')->addDay()->toDateString(),
            'expiry_date' => Carbon::now('Asia/Dhaka')->addDays(3)->toDateString(),
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);
        $this->customerA->update(['balance' => 800.00]);

        // Run command 1st time
        Artisan::call('billing:send-reminders', ['--type' => 'upcoming_due']);
        $logCount1 = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'upcoming_due')
            ->count();

        // Run command 2nd time on same day
        Artisan::call('billing:send-reminders', ['--type' => 'upcoming_due']);
        $logCount2 = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'upcoming_due')
            ->count();

        $this->assertEquals($logCount1, $logCount2, 'Duplicate reminders must not be sent on the same day');
    }

    // =========================================================================
    // 3. PAYMENT & FINANCIAL LEDGER DUPLICATION AUDIT
    // =========================================================================

    public function test_duplicate_payment_transaction_id_is_blocked(): void
    {
        // 1. First payment with TXN12345
        Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customerA->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TXN-UNIQUE-999',
            'payment_date' => now()->toDateString(),
            'billing_month' => now()->format('Y-m'),
            'status' => 'pending',
        ]);

        // 2. Second payment attempt with same transaction ID
        $response = $this->actingAs($this->superAdmin)->post(route('admin.payments.store'), [
            'customer_id' => $this->customerB->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TXN-UNIQUE-999',
            'payment_date' => now()->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(1, Payment::where('transaction_id', 'TXN-UNIQUE-999')->count());
    }

    public function test_payment_approval_synchronizes_financial_income_ledger_idempotently(): void
    {
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customerA->id,
            'amount' => 1500.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKASH-VERIFY-01',
            'payment_date' => now()->toDateString(),
            'billing_month' => now()->format('Y-m'),
            'status' => 'pending',
        ]);

        $billingService = app(BillingService::class);

        // Approve payment
        $approved = $billingService->approvePayment($payment, $this->superAdmin, 'Verified via bKash statement');
        $this->assertTrue($approved);

        // Verify exactly one income ledger entry
        $txnCount = FinancialTransaction::where('payment_id', $payment->id)->count();
        $this->assertEquals(1, $txnCount);

        $txn = FinancialTransaction::where('payment_id', $payment->id)->first();
        $this->assertEquals('income', $txn->type);
        $this->assertEquals(1500.00, (float) $txn->amount);

        // Double approval attempt must fail safely
        $this->expectException(\RuntimeException::class);
        $billingService->approvePayment($payment, $this->superAdmin, 'Re-attempt');
    }

    // =========================================================================
    // 4. RBAC, PRIVILEGE ESCALATION & ROUTE SECURITY AUDIT
    // =========================================================================

    public function test_unauthorized_staff_and_technicians_cannot_escalate_privileges(): void
    {
        // 1. Accountant cannot reboot router
        $this->actingAs($this->accountantUser)
            ->post(route('admin.routers.reboot', $this->router))
            ->assertForbidden();

        // 2. Field Technician cannot update system branding
        $this->actingAs($this->techUser)
            ->post(route('admin.settings.update'), ['isp_name' => 'Hacked ISP'])
            ->assertForbidden();

        // 3. Field Technician cannot delete customer accounts
        $this->actingAs($this->techUser)
            ->delete(route('admin.customers.destroy', $this->customerA))
            ->assertForbidden();
    }

    // =========================================================================
    // 5. IDOR & MULTI-PARTY CUSTOMER DATA ISOLATION AUDIT
    // =========================================================================

    public function test_customer_portal_idor_protection_guarantees_data_isolation(): void
    {
        // Create bill for Customer A
        $billA = Bill::create([
            'bill_number' => 'BILL-A-SECRET',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->package->id,
            'billing_month' => now()->format('Y-m'),
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        // Customer B attempts to inspect or print Customer A's invoice
        $this->actingAs($this->customerUserB)->get(route('customer.bills.show', $billA))->assertForbidden();
        $this->actingAs($this->customerUserB)->get(route('customer.bills.print', $billA))->assertForbidden();

        // Create ticket for Customer A with diagnostic screenshot
        $category = ComplaintCategory::first() ?? ComplaintCategory::create(['name' => 'General', 'slug' => 'general']);
        $ticketA = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $category->id,
            'subject' => 'Secret Customer A Ticket',
            'description' => 'Diagnostic logs',
            'status' => 'pending',
        ]);

        $filePath = "complaints/{$ticketA->id}/secret_scan.png";
        Storage::disk('local')->put($filePath, 'binary-image-data');
        $replyA = ComplaintReply::create([
            'complaint_id' => $ticketA->id,
            'user_id' => $this->customerUserA->id,
            'message' => 'Private diagnostics',
            'attachment_path' => $filePath,
            'attachment_name' => 'secret_scan.png',
            'is_internal' => false,
        ]);

        // Customer B attempts to view or download Customer A's ticket & attachment
        $this->actingAs($this->customerUserB)->get(route('customer.tickets.show', $ticketA))->assertForbidden();
        $this->actingAs($this->customerUserB)->get(route('customer.tickets.attachment', $replyA))->assertForbidden();

        // Customer A can view their own bill and ticket
        $this->actingAs($this->customerUserA)->get(route('customer.bills.show', $billA))->assertOk();
        $this->actingAs($this->customerUserA)->get(route('customer.tickets.show', $ticketA))->assertOk();
        $this->actingAs($this->customerUserA)->get(route('customer.tickets.attachment', $replyA))->assertOk();
    }

    // =========================================================================
    // 6. GLOBAL BRANDING & DEVELOPER CREDIT PROPAGATION AUDIT
    // =========================================================================

    public function test_global_branding_and_developer_credit_propagate_seamlessly(): void
    {
        // 1. Verify defaults
        $this->assertEquals('Rongdhonu.net', isp_name());
        $this->assertEquals('© Tarek Rahaman', developer_credit());

        // 2. Update branding via admin settings
        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.update'), [
            'system_name' => 'Rongdhonu Fiber Ultra',
            'isp_name' => 'Rongdhonu Fiber Ultra',
            'developer_credit' => '© Tarek Rahaman (Lead Architect)',
            'footer_text' => '© 2026 Rongdhonu.net All Rights Reserved',
            'phone' => '01700000000',
            'email' => 'support@rongdhonu.net',
            'currency_symbol' => '৳',
            'billing_grace_days' => 3,
        ]);
        $response->assertRedirect();

        // 3. Verify helper reflection
        $this->assertEquals('Rongdhonu Fiber Ultra', isp_name());
        $this->assertEquals('© Tarek Rahaman (Lead Architect)', developer_credit());

        // 4. Verify rendered in Dashboard
        $dashRes = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Rongdhonu Fiber Ultra');

        // 5. Verify rendered in Customer Portal
        $portalRes = $this->actingAs($this->customerUserA)->get(route('customer.dashboard'));
        $portalRes->assertOk();
        $portalRes->assertSee('Rongdhonu Fiber Ultra');
    }

    // =========================================================================
    // 7. HARDWARE OFFLINE & API RESILIENT ERROR HANDLING AUDIT
    // =========================================================================

    public function test_unreachable_hardware_reports_truthful_status_without_crashing(): void
    {
        // 1. Test Router Connection on offline gateway
        $res = $this->actingAs($this->superAdmin)->post(route('admin.routers.test', $this->router));
        $res->assertRedirect();
        // System must report truthful error message and update status to offline
        $this->router->refresh();
        $this->assertEquals('offline', $this->router->status);

        // 2. Dashboard must display truthful Not Connected status without 500 error
        $dashRes = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Not Connected');
    }
}
