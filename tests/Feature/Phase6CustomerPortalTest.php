<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PackageChangeRequest;
use App\Models\Payment;
use App\Models\Role;
use App\Models\SmsLog;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase6CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $customerUserA;

    protected Customer $customerA;

    protected User $customerUserB;

    protected Customer $customerB;

    protected Package $packageBasic;

    protected Package $packageUltra;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Setup Admin User
        $this->adminUser = User::factory()->create([
            'name' => 'ISP Super Administrator',
            'email' => 'superadmin@isp.test',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->adminUser->roles()->sync([$superRole->id]);
        }

        // 2. Setup Packages & Area
        $this->area = Area::firstOrCreate(['code' => 'TEST-ZONE'], ['name' => 'Testing Zone', 'is_active' => true]);

        $this->packageBasic = Package::create([
            'name' => 'Basic Fiber 20M',
            'slug' => 'basic-fiber-20m',
            'speed_mbps' => 20,
            'price' => 700.00,
            'is_active' => true,
        ]);

        $this->packageUltra = Package::create([
            'name' => 'Ultra Fiber 100M',
            'slug' => 'ultra-fiber-100m',
            'speed_mbps' => 100,
            'price' => 1800.00,
            'is_active' => true,
        ]);

        // 3. Setup Customer A
        $this->customerUserA = User::factory()->create([
            'name' => 'Subscriber Alpha',
            'email' => 'alpha@customer.test',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customerA = Customer::create([
            'user_id' => $this->customerUserA->id,
            'customer_code' => 'CUST-ALPHA-01',
            'full_name' => 'Subscriber Alpha',
            'phone' => '01711000001',
            'alt_phone' => '01811000001',
            'area_id' => $this->area->id,
            'package_id' => $this->packageBasic->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'alpha_pppoe',
            'pppoe_password' => 'secret123',
            'monthly_bill' => 700.00,
            'balance' => 700.00,
            'status' => 'active',
            'billing_cycle_day' => 10,
        ]);

        // 4. Setup Customer B
        $this->customerUserB = User::factory()->create([
            'name' => 'Subscriber Beta',
            'email' => 'beta@customer.test',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customerB = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'CUST-BETA-02',
            'full_name' => 'Subscriber Beta',
            'phone' => '01722000002',
            'area_id' => $this->area->id,
            'package_id' => $this->packageBasic->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'beta_pppoe',
            'pppoe_password' => 'secret123',
            'monthly_bill' => 700.00,
            'balance' => 0.00,
            'status' => 'active',
            'billing_cycle_day' => 10,
        ]);
    }

    /**
     * 1. Customer login and dashboard access with real database metrics.
     */
    public function test_customer_authentication_and_dashboard_access(): void
    {
        $response = $this->actingAs($this->customerUserA)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertViewIs('customer.dashboard');
        $response->assertSee('Subscriber Alpha');
        $response->assertSee('CUST-ALPHA-01');
        $response->assertSee('Basic Fiber 20M');
        $response->assertSee('700.00');
    }

    /**
     * 2. Strict Customer Data Isolation: Customer B cannot access Customer A's data.
     */
    public function test_customer_data_isolation_multi_tenancy(): void
    {
        // Customer A creates Bill, Payment, and Support Ticket
        $billA = Bill::create([
            'bill_number' => 'BILL-A-001',
            'customer_id' => $this->customerA->id,
            'package_id' => $this->packageBasic->id,
            'billing_month' => '2026-09',
            'amount' => 700.00,
            'payable_amount' => 700.00,
            'paid_amount' => 0.00,
            'due_amount' => 700.00,
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-10',
            'status' => 'unpaid',
        ]);

        $paymentA = Payment::create([
            'payment_number' => 'PAY-A-001',
            'customer_id' => $this->customerA->id,
            'bill_id' => $billA->id,
            'amount' => 700.00,
            'payment_method' => 'bkash',
            'payment_date' => '2026-09-05',
            'billing_month' => '2026-09',
            'status' => 'pending',
        ]);

        $category = ComplaintCategory::firstOrCreate(['slug' => 'speed-issue'], ['name' => 'Slow Speed', 'is_active' => true]);
        $ticketA = Complaint::create([
            'ticket_number' => 'TKT-A-001',
            'customer_id' => $this->customerA->id,
            'category_id' => $category->id,
            'subject' => 'Speed fluctuation in evening',
            'description' => 'Speed drops below 5mbps',
            'status' => 'pending',
            'priority' => 'normal',
        ]);

        $changeReqA = PackageChangeRequest::create([
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->packageBasic->id,
            'requested_package_id' => $this->packageUltra->id,
            'status' => 'pending',
        ]);

        $notifA = SystemNotification::create([
            'user_id' => $this->customerUserA->id,
            'title' => 'Secret Notice A',
            'message' => 'Private billing notice for Alpha',
            'is_read' => false,
        ]);

        // Now authenticate as Customer B and attempt to tamper with / access Customer A's records
        $this->actingAs($this->customerUserB);

        // A. Direct bill view
        $this->get(route('customer.bills.show', $billA))->assertForbidden();

        // B. Bill print view
        $this->get(route('customer.bills.print', $billA))->assertForbidden();

        // C. Payment receipt view
        $this->get(route('customer.payments.receipt', $paymentA))->assertForbidden();

        // D. Payment screenshot view
        $this->get(route('customer.payments.screenshot', $paymentA))->assertForbidden();

        // E. Ticket details view
        $this->get(route('customer.tickets.show', $ticketA))->assertForbidden();

        // F. Ticket reply post
        $this->post(route('customer.tickets.reply', $ticketA), ['message' => 'Hacker reply'])->assertForbidden();

        // G. Cancel package change request
        $this->post(route('customer.packages.cancel', $changeReqA))->assertForbidden();

        // H. Mark notification as read
        $this->post(route('customer.notifications.read', $notifA))->assertForbidden();
    }

    /**
     * 3. Zero Fake Data Rule: Internet Status returns graceful state when router is unconfigured.
     */
    public function test_customer_internet_status_and_zero_fake_data(): void
    {
        $response = $this->actingAs($this->customerUserA)->get(route('customer.internet.status'));

        $response->assertOk();
        // Since no router is configured in this test environment, it must show "Not Configured" or "Network Data Unavailable"
        // and NEVER fake an online state or fake IP!
        $response->assertSee('Not Configured');
    }

    /**
     * 4. Zero Fake Data Rule: Usage Page returns clean empty state when no live session exists.
     */
    public function test_customer_usage_page_zero_fake_data(): void
    {
        $response = $this->actingAs($this->customerUserA)->get(route('customer.usage.index'));

        $response->assertOk();
        $response->assertSee('No usage data available.');
    }

    /**
     * 5. Package Change Request Lifecycle: Creation, Admin Approval, and Customer Notification.
     */
    public function test_customer_package_change_request_lifecycle(): void
    {
        // 1. Customer A submits request to upgrade to packageUltra
        $response = $this->actingAs($this->customerUserA)->post(route('customer.packages.request'), [
            'requested_package_id' => $this->packageUltra->id,
            'notes' => 'Need higher bandwidth for home office',
        ]);

        $response->assertRedirect(route('customer.packages.index'));
        $request = PackageChangeRequest::where('customer_id', $this->customerA->id)->first();
        $this->assertNotNull($request);
        $this->assertEquals('pending', $request->status);
        $this->assertEquals($this->packageUltra->id, $request->requested_package_id);

        // 2. Prevent duplicate pending request
        $dupResponse = $this->actingAs($this->customerUserA)->post(route('customer.packages.request'), [
            'requested_package_id' => $this->packageUltra->id,
        ]);
        $dupResponse->assertSessionHas('error');

        // 3. Admin views and approves request
        $this->actingAs($this->adminUser)->post(route('admin.package-requests.approve', $request), [
            'admin_notes' => 'Approved with promotional discount',
        ]);

        $request->refresh();
        $this->assertEquals('approved', $request->status);

        // 4. Verify customer's active plan and monthly billing rate updated
        $this->customerA->refresh();
        $this->assertEquals($this->packageUltra->id, $this->customerA->package_id);
        $this->assertEquals(1800.00, (float) $this->customerA->effective_monthly_bill);

        // 5. Verify customer received notification
        $notif = SystemNotification::where('user_id', $this->customerUserA->id)
            ->where('type', 'package')
            ->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('Package Upgrade Approved', $notif->title);
    }

    /**
     * 6. Customer Profile permitted updates vs restricted admin fields.
     */
    public function test_customer_profile_permitted_updates_and_security(): void
    {
        $response = $this->actingAs($this->customerUserA)->put(route('customer.profile.update'), [
            'alt_phone' => '01999888777',
            'billing_address' => 'Flat 4B, Sector 7, Uttara',
            'email' => 'newalpha@customer.test',
            // Tampered administrative fields (should be ignored)
            'balance' => 0.00,
            'status' => 'suspended',
            'effective_monthly_bill' => 10.00,
        ]);

        $response->assertRedirect(route('customer.profile.index'));
        $this->customerA->refresh();
        $this->customerUserA->refresh();

        // Allowed fields were updated
        $this->assertEquals('01999888777', $this->customerA->alt_phone);
        $this->assertEquals('Flat 4B, Sector 7, Uttara', $this->customerA->billing_address);
        $this->assertEquals('newalpha@customer.test', $this->customerUserA->email);

        // Protected administrative fields were NOT tampered
        $this->assertEquals(700.00, (float) $this->customerA->balance);
        $this->assertEquals('active', $this->customerA->status);
        $this->assertEquals(700.00, (float) $this->customerA->effective_monthly_bill);
    }

    /**
     * 7. Password change requires valid current password and confirmed new password.
     */
    public function test_customer_password_change_with_verification(): void
    {
        // Failure: Wrong current password
        $failResponse = $this->actingAs($this->customerUserA)->post(route('customer.profile.change-password'), [
            'current_password' => 'WrongPassword!',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);
        $failResponse->assertSessionHasErrors('current_password');

        // Success: Correct current password
        $successResponse = $this->actingAs($this->customerUserA)->post(route('customer.profile.change-password'), [
            'current_password' => 'Secret123!',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);
        $successResponse->assertRedirect(route('customer.profile.index'));

        // Verify new hash works
        $this->customerUserA->refresh();
        $this->assertTrue(Hash::check('BrandNewPassword123!', $this->customerUserA->password));
    }

    /**
     * 8. Manual Payment submission and secure private screenshot streaming.
     */
    public function test_customer_manual_payment_submission_and_screenshot_security(): void
    {
        Storage::fake('local');
        $fakeSlip = UploadedFile::fake()->create('bkash_receipt.png', 500, 'image/png');

        $response = $this->actingAs($this->customerUserA)->post(route('customer.payments.store'), [
            'amount' => 700.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX-BKASH-7788',
            'sender_number' => '01711000001',
            'payment_date' => now()->toDateString(),
            'screenshot' => $fakeSlip,
            'notes' => 'Paid via bKash App',
        ]);

        $response->assertRedirect(route('customer.payments.index'));

        $payment = Payment::where('transaction_id', 'TRX-BKASH-7788')->first();
        $this->assertNotNull($payment);
        $this->assertNotNull($payment->screenshot_path);
        Storage::disk('local')->assertExists($payment->screenshot_path);

        // Customer A can securely view their own slip
        $dlResponse = $this->actingAs($this->customerUserA)->get(route('customer.payments.screenshot', $payment));
        $dlResponse->assertOk();

        // Customer B cannot view Customer A's slip
        $this->actingAs($this->customerUserB)->get(route('customer.payments.screenshot', $payment))->assertForbidden();
    }

    /**
     * 9. Customer Notification Center: Mark as Read & Mark All as Read.
     */
    public function test_customer_notification_center_and_read_lifecycle(): void
    {
        $notif1 = SystemNotification::create([
            'user_id' => $this->customerUserA->id,
            'title' => 'Scheduled Maintenance',
            'message' => 'Network maintenance tonight at 2 AM',
            'is_read' => false,
        ]);

        $notif2 = SystemNotification::create([
            'user_id' => $this->customerUserA->id,
            'title' => 'New Bill Available',
            'message' => 'Your monthly invoice is ready',
            'is_read' => false,
        ]);

        $this->assertEquals(2, $this->customerUserA->unreadNotificationsCount());

        // Mark single as read
        $this->actingAs($this->customerUserA)->post(route('customer.notifications.read', $notif1));
        $notif1->refresh();
        $this->assertTrue((bool) $notif1->is_read);
        $this->assertEquals(1, $this->customerUserA->unreadNotificationsCount());

        // Mark all as read
        $this->actingAs($this->customerUserA)->post(route('customer.notifications.read-all'));
        $this->assertEquals(0, $this->customerUserA->unreadNotificationsCount());
    }

    /**
     * 10. SMS Service Abstraction, Masking, and Failure Resilience.
     */
    public function test_sms_service_abstraction_and_failure_resilience(): void
    {
        $smsService = app(SmsService::class);

        // 1. Phone number masking
        $this->assertEquals('017****5678', SmsLog::mask('01712345678'));
        $this->assertEquals('+88*******5678', SmsLog::mask('+8801712345678'));

        // 2. Outbound dispatch when not configured returns 'not_configured' and NEVER crashes
        $log = $smsService->send('01711223344', 'Testing system notification');
        $this->assertEquals('not_configured', $log->status);
        $this->assertEquals('017****3344', $log->masked_phone);

        // 3. Verify no secret API keys exist in the database table
        $smsLog = SmsLog::where('recipient_phone', '01711223344')->first();
        $this->assertNotNull($smsLog);
        $this->assertArrayNotHasKey('api_key', $smsLog->toArray());
    }

    /**
     * 11. Admin SMS Settings update and test dispatch.
     */
    public function test_sms_settings_and_admin_test_dispatch(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('admin.sms.update'), [
            'sms_notifications_enabled' => 1,
            'sms_provider' => 'generic_http',
            'sms_api_url' => 'https://api.sms-provider.test/v1/send',
            'sms_api_key' => 'test-secret-token-12345',
            'sms_sender_id' => 'RONGDHONU',
            'sms_http_method' => 'POST',
            'sms_to_param' => 'to',
            'sms_message_param' => 'message',
            'sms_event_bill_generated' => 1,
            'sms_template_bill_generated' => 'Custom Bill {customer_name}: {currency}{bill_amount}',
        ]);

        $response->assertRedirect(route('admin.sms.settings'));
        $this->assertEquals('https://api.sms-provider.test/v1/send', setting('sms_api_url'));
        $this->assertEquals('1', setting('sms_notifications_enabled'));

        // Test dispatch
        $testResponse = $this->actingAs($this->adminUser)->post(route('admin.sms.test'), [
            'test_phone' => '01799887766',
            'test_message' => 'Hello from ISP Test',
        ]);
        $testResponse->assertSessionHasNoErrors();
    }

    /**
     * 12. Support ticket reopening by customer.
     */
    public function test_customer_ticket_reopen_functionality(): void
    {
        $category = ComplaintCategory::firstOrCreate(['slug' => 'fiber-cut'], ['name' => 'Fiber Cut', 'is_active' => true]);

        $ticket = Complaint::create([
            'ticket_number' => 'TKT-TEST-99',
            'customer_id' => $this->customerA->id,
            'category_id' => $category->id,
            'subject' => 'Red LOS Light on ONU',
            'description' => 'Fiber disconnected',
            'status' => 'resolved',
            'priority' => 'high',
        ]);

        // Customer reopens ticket
        $response = $this->actingAs($this->customerUserA)->post(route('customer.tickets.reopen', $ticket), [
            'reason' => 'Red light came back on after technician left',
        ]);

        $response->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('reopened', $ticket->status);
    }
}
