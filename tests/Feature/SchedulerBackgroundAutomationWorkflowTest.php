<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\BillingService;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\MikroTik\PPPoEService;
use App\Services\SettingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchedulerBackgroundAutomationWorkflowTest extends TestCase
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
            'name' => 'Auto Subscriber One',
            'email' => 'auto.subscriber1@rongdhonu.net',
            'phone' => '01711223344',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-8001',
            'full_name' => 'Auto Subscriber One',
            'phone' => '01711223344',
            'email' => 'auto.subscriber1@rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1200.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'autosub8001',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
            'expiry_date' => Carbon::now('Asia/Dhaka')->addDays(10)->toDateString(),
        ]);

        $this->billingService = app(BillingService::class);
    }

    /**
     * Test automated monthly billing generation with accurate financial amounts,
     * correct billing cycle dates, and idempotent re-runs.
     */
    public function test_automatic_monthly_billing_cycle_and_idempotency(): void
    {
        // 1. Initial state: No bills
        $this->assertEquals(0, Bill::where('customer_id', $this->customer->id)->count());

        // 2. Generate bills for 2026-05
        $result = $this->billingService->generateMonthlyBills('2026-05', $this->admin->id);
        $this->assertGreaterThanOrEqual(1, $result['created']);

        $bill = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-05')->first();
        $this->assertNotNull($bill);
        $this->assertEquals(1200.00, (float) $bill->current_bill);
        $this->assertEquals(0.00, (float) $bill->previous_due);
        $this->assertEquals(1200.00, (float) $bill->payable_amount);
        $this->assertEquals(1200.00, (float) $bill->due_amount);
        $this->assertEquals('unpaid', $bill->status);
        $this->assertEquals('2026-05-01', $bill->billing_date->toDateString());
        $this->assertEquals('2026-05-10', $bill->due_date->toDateString());

        // Customer balance updated
        $this->assertEquals(1200.00, (float) $this->customer->fresh()->balance);

        // 3. Re-run scheduler for same month must be strictly idempotent
        $reResult = $this->billingService->generateMonthlyBills('2026-05', $this->admin->id);
        $this->assertEquals(0, $reResult['created']);
        $this->assertGreaterThanOrEqual(1, $reResult['skipped']);

        // No duplicate bills created
        $this->assertEquals(1, Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-05')->count());
        $this->assertEquals(1200.00, (float) $this->customer->fresh()->balance);
    }

    /**
     * Test cumulative due calculation without duplicate debt accumulation across multiple billing cycles.
     */
    public function test_cumulative_due_carry_forward_without_duplication(): void
    {
        // Month 1: 2026-06 (1200 BDT)
        $this->billingService->generateMonthlyBills('2026-06', $this->admin->id);
        $this->assertEquals(1200.00, $this->customer->calculateTotalDue());

        // Month 2: 2026-07 (Previous 1200 carried forward + 1200 new = 2400)
        $this->billingService->generateMonthlyBills('2026-07', $this->admin->id);
        $billJuly = Bill::where('customer_id', $this->customer->id)->where('billing_month', '2026-07')->first();

        $this->assertEquals(1200.00, (float) $billJuly->previous_due);
        $this->assertEquals(1200.00, (float) $billJuly->current_bill);
        $this->assertEquals(2400.00, (float) $billJuly->payable_amount);
        $this->assertEquals(2400.00, (float) $billJuly->due_amount);

        // Customer's total due must be 2400, NEVER 3600
        $this->assertEquals(2400.00, $this->customer->calculateTotalDue());
        $this->assertEquals(2400.00, (float) $this->customer->fresh()->balance);
    }

    /**
     * Test overdue bills detection, respecting grace period, and status transitions.
     */
    public function test_overdue_and_grace_period_processing(): void
    {
        // Bill with due date yesterday, but within grace period of 3 days
        $pastDueDate = Carbon::now('Asia/Dhaka')->subDay()->toDateString();
        $futureCutoff = Carbon::now('Asia/Dhaka')->addDays(2)->toDateString();

        $bill = Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-08'),
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-08',
            'billing_date' => Carbon::now('Asia/Dhaka')->subDays(10)->toDateString(),
            'due_date' => $pastDueDate,
            'expiry_date' => $futureCutoff,
            'current_bill' => 1200.00,
            'payable_amount' => 1200.00,
            'due_amount' => 1200.00,
            'status' => 'unpaid',
        ]);
        $this->customer->syncBalance();

        // Run overdue check: Bill marked overdue, but customer is still within grace period!
        $result = $this->billingService->processExpiriesAndSuspensions();
        $this->assertEquals(1, $result['overdue_bills']);
        $this->assertEquals('overdue', $bill->fresh()->status);

        // Customer must remain active because futureCutoff > today!
        $this->assertEquals('active', $this->customer->fresh()->status);
        $this->assertEquals(0, $result['suspended_customers']);
    }

    /**
     * Test that paid customers (balance 0) are NEVER expired or suspended even if dates are past.
     */
    public function test_paid_customers_are_never_expired_or_suspended(): void
    {
        // Customer with past expiry date, but zero balance (paid)
        $this->customer->update([
            'expiry_date' => Carbon::now('Asia/Dhaka')->subDays(5)->toDateString(),
            'balance' => 0.00,
            'status' => 'active',
        ]);

        $result = $this->billingService->processExpiriesAndSuspensions();

        // Zero suspensions or expirations for paid customer
        $this->assertEquals(0, $result['suspended_customers']);
        $this->assertEquals(0, $result['expired_customers']);
        $this->assertEquals('active', $this->customer->fresh()->status);
    }

    /**
     * Test automatic suspension when grace period expires, with failure safety
     * when MikroTik router is not configured or offline.
     */
    public function test_automatic_suspension_with_router_failure_safety(): void
    {
        // Unpaid bill past both due date and grace period
        $oldDate = Carbon::now('Asia/Dhaka')->subDays(10)->toDateString();
        $oldDue = Carbon::now('Asia/Dhaka')->subDays(5)->toDateString();
        $oldExpiry = Carbon::now('Asia/Dhaka')->subDays(2)->toDateString();

        Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-09'),
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => $oldDate,
            'due_date' => $oldDue,
            'expiry_date' => $oldExpiry,
            'current_bill' => 1200.00,
            'payable_amount' => 1200.00,
            'due_amount' => 1200.00,
            'status' => 'unpaid',
        ]);

        $this->customer->update([
            'balance' => 1200.00,
            'expiry_date' => $oldExpiry,
            'status' => 'active',
            'router_id' => null, // No router configured
        ]);

        // Process expirations & suspensions
        $result = $this->billingService->processExpiriesAndSuspensions();

        $this->assertEquals(1, $result['suspended_customers']);

        // Local status safely updated to suspended
        $this->assertEquals('suspended', $this->customer->fresh()->status);
        $this->assertEquals('suspended', $this->customerUser->fresh()->status);

        // Audit log records suspension
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auto_suspend',
            'auditable_type' => 'Customer',
            'auditable_id' => $this->customer->id,
        ]);

        // Router status is truthfully suspended without faking router success
        $networkService = app(CustomerNetworkService::class);
        $status = $networkService->getCustomerNetworkStatus($this->customer->fresh());
        $this->assertEquals('suspended', $status['status']);

        // In-app notification delivered
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->customerUser->id,
            'title' => 'Service Suspended',
        ]);
    }

    /**
     * Test automatic restoration when suspended customer clears their balance.
     */
    public function test_automatic_restoration_upon_balance_clearance(): void
    {
        $this->customer->update([
            'status' => 'suspended',
            'balance' => 1200.00,
        ]);
        $this->customerUser->update(['status' => 'suspended']);

        $bill = Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-09'),
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'billing_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->subDays(5)->toDateString(),
            'current_bill' => 1200.00,
            'payable_amount' => 1200.00,
            'due_amount' => 1200.00,
            'status' => 'overdue',
        ]);

        // Customer pays in full
        $payment = Payment::create([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1200.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRXAUTORESTORE01',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // Approve payment
        $this->billingService->approvePayment($payment, $this->admin);

        // Verification: Status restored to active
        $this->assertEquals('active', $this->customer->fresh()->status);
        $this->assertEquals('active', $this->customerUser->fresh()->status);
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());
        $this->assertEquals('paid', $bill->fresh()->status);

        // Audit log of payment approval
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'approve_payment',
            'auditable_type' => 'Payment',
            'auditable_id' => $payment->id,
        ]);
    }

    /**
     * Test automated suspension and restoration router interaction when router is configured and online.
     */
    public function test_automatic_suspension_and_restoration_with_online_router(): void
    {
        $router = Router::create([
            'name' => 'Core-Automation-Router',
            'ip_address' => '10.99.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $this->customer->update([
            'router_id' => $router->id,
            'status' => 'active',
            'balance' => 1200.00,
            'expiry_date' => Carbon::now('Asia/Dhaka')->subDays(2)->toDateString(),
        ]);

        Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-10'),
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'billing_date' => Carbon::now('Asia/Dhaka')->subDays(10)->toDateString(),
            'due_date' => Carbon::now('Asia/Dhaka')->subDays(5)->toDateString(),
            'expiry_date' => Carbon::now('Asia/Dhaka')->subDays(2)->toDateString(),
            'current_bill' => 1200.00,
            'payable_amount' => 1200.00,
            'due_amount' => 1200.00,
            'status' => 'unpaid',
        ]);

        $mockPPPoE = \Mockery::mock(PPPoEService::class);
        $mockPPPoE->shouldReceive('toggleSecret')
            ->with(\Mockery::type(Router::class), $this->customer->pppoe_username, false)
            ->once()
            ->andReturn(['success' => true, 'message' => 'Secret disabled on router']);
        $mockPPPoE->shouldReceive('toggleSecret')
            ->with(\Mockery::type(Router::class), $this->customer->pppoe_username, true)
            ->once()
            ->andReturn(['success' => true, 'message' => 'Secret re-enabled on router']);

        $this->app->instance(PPPoEService::class, $mockPPPoE);

        // 1. Trigger suspension
        $result = $this->billingService->processExpiriesAndSuspensions();
        $this->assertEquals(1, $result['suspended_customers']);
        $this->assertEquals('suspended', $this->customer->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'suspend_network_access',
            'auditable_type' => 'Customer',
            'auditable_id' => $this->customer->id,
        ]);

        // 2. Clear balance and trigger restoration via billingService process
        $this->customer->update(['balance' => 0.00]);
        Bill::where('customer_id', $this->customer->id)->update(['status' => 'paid', 'due_amount' => 0.00]);

        $restoreResult = $this->billingService->processExpiriesAndSuspensions();
        $this->assertEquals(1, $restoreResult['restored_customers']);
        $this->assertEquals('active', $this->customer->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'restore_network_access',
            'auditable_type' => 'Customer',
            'auditable_id' => $this->customer->id,
        ]);
    }

    /**
     * Test dispatch of upcoming due, due balance, and package expiry reminders via CLI scheduler.
     */
    public function test_send_reminders_scheduler_command_and_sms_behavior(): void
    {
        // Enable SMS notifications setting but leave provider credentials unconfigured
        app(SettingService::class)->set('sms_notifications_enabled', '1', 'sms', 'boolean');
        app(SettingService::class)->set('sms_api_key', '', 'sms', 'string');
        app(SettingService::class)->set('sms_api_url', '', 'sms', 'string');

        // 1. Create a customer with upcoming due bill in 2 days
        $targetDate = Carbon::today('Asia/Dhaka')->addDays(2)->toDateString();
        Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-11'),
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-11',
            'billing_date' => now()->toDateString(),
            'due_date' => $targetDate,
            'current_bill' => 1200.00,
            'payable_amount' => 1200.00,
            'due_amount' => 1200.00,
            'status' => 'unpaid',
        ]);
        $this->customer->update(['balance' => 1200.00]);

        // Execute reminder scheduler
        $this->artisan('billing:send-reminders')
            ->assertExitCode(0);

        // Verify In-app notification created
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->customerUser->id,
        ]);

        // Since SMS gateway is not configured, SmsLog must have status not_configured (never faking success!)
        $this->assertDatabaseHas('sms_logs', [
            'customer_id' => $this->customer->id,
            'status' => 'not_configured',
        ]);

        // Re-running command must be idempotent and skip already notified customers
        $this->artisan('billing:send-reminders')
            ->expectsOutputToContain('skipped (already sent today)')
            ->assertExitCode(0);
    }

    /**
     * Test console scheduler tasks execution and idempotency.
     */
    public function test_all_scheduled_commands_run_idempotently(): void
    {
        $this->artisan('billing:generate-monthly')->assertExitCode(0);
        $this->artisan('billing:generate-monthly')->assertExitCode(0);

        $this->artisan('billing:check-overdue')->assertExitCode(0);
        $this->artisan('billing:check-overdue')->assertExitCode(0);

        $this->artisan('billing:send-reminders')->assertExitCode(0);
        $this->artisan('billing:send-reminders')->assertExitCode(0);

        $this->artisan('routers:sync')->assertExitCode(0);
        $this->artisan('network:collect-traffic')->assertExitCode(0);
        $this->artisan('system:backup')->assertExitCode(0);
    }
}
