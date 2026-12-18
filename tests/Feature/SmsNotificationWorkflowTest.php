<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Sms\SmsService;
use App\Services\Support\ComplaintService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsNotificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $normalStaff;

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

        // 1. Super Admin
        $this->superAdmin = User::where('user_type', 'super_admin')->first();

        // 2. Plain Staff (no settings.manage permission)
        $this->normalStaff = User::create([
            'name' => 'Support Desk Staff',
            'email' => 'support.desk@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        $this->area = Area::first();
        $this->package = Package::first();

        // 3. Customer A & User A
        $this->customerUserA = User::create([
            'name' => 'Karim Rahman',
            'email' => 'karim@client.test',
            'password' => Hash::make('password123'),
            'user_type' => 'customer',
            'status' => 'active',
            'phone' => '01711000001',
        ]);

        $this->customerA = Customer::create([
            'user_id' => $this->customerUserA->id,
            'customer_code' => 'CUST-00001',
            'full_name' => 'Karim Rahman',
            'phone' => '01711000001',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'karim_pppoe',
            'pppoe_password' => 'secret_pass',
            'connection_type' => 'pppoe',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 800.00,
            'expiry_date' => Carbon::today()->addDays(2),
        ]);

        // 4. Customer B & User B
        $this->customerUserB = User::create([
            'name' => 'Salma Begum',
            'email' => 'salma@client.test',
            'password' => Hash::make('password123'),
            'user_type' => 'customer',
            'status' => 'active',
            'phone' => '01811000002',
        ]);

        $this->customerB = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'CUST-00002',
            'full_name' => 'Salma Begum',
            'phone' => '01811000002',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'salma_pppoe',
            'pppoe_password' => 'secret_pass',
            'connection_type' => 'pppoe',
            'billing_cycle_day' => 5,
            'status' => 'active',
            'balance' => 0.00,
            'expiry_date' => Carbon::today()->addDays(20),
        ]);
    }

    /**
     * 1. Test SMS Disabled behavior.
     */
    public function test_sms_disabled_behavior_records_truthful_status(): void
    {
        Http::fake();

        // Explicitly disable SMS
        Setting::updateOrCreate(['key' => 'sms_notifications_enabled'], ['value' => '0']);

        $smsService = app(SmsService::class);
        $log = $smsService->sendEvent('due_reminder', $this->customerA, ['due_amount' => 800]);

        $this->assertNotNull($log);
        $this->assertEquals('disabled', $log->status);
        $this->assertEquals('017****0001', $log->masked_phone);

        // Verify zero external HTTP requests were dispatched
        Http::assertNothingSent();
    }

    /**
     * 2. Test SMS Not Configured behavior.
     */
    public function test_sms_not_configured_records_truthful_status(): void
    {
        Http::fake();

        // Enable SMS but clear API credentials
        Setting::updateOrCreate(['key' => 'sms_notifications_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'sms_provider'], ['value' => 'generic_http']);
        Setting::updateOrCreate(['key' => 'sms_api_url'], ['value' => '']);
        Setting::updateOrCreate(['key' => 'sms_api_key'], ['value' => '']);

        $smsService = app(SmsService::class);
        $log = $smsService->sendEvent('due_reminder', $this->customerA, ['due_amount' => 800]);

        $this->assertNotNull($log);
        $this->assertEquals('not_configured', $log->status);
        $this->assertStringContainsString('not configured', strtolower($log->error_message));

        Http::assertNothingSent();
    }

    /**
     * 3. Test Configured Provider Request Handling with Safe Mocks.
     */
    public function test_configured_generic_http_provider_handles_request(): void
    {
        Http::fake([
            'https://api.sms-gateway.test/*' => Http::response(['status' => 'success', 'msg_id' => 'SMS-12345'], 200),
        ]);

        Setting::updateOrCreate(['key' => 'sms_notifications_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'sms_provider'], ['value' => 'generic_http']);
        Setting::updateOrCreate(['key' => 'sms_api_url'], ['value' => 'https://api.sms-gateway.test/v1/send']);
        Setting::updateOrCreate(['key' => 'sms_api_key'], ['value' => 'test-api-secret-key']);
        Setting::updateOrCreate(['key' => 'sms_sender_id'], ['value' => 'RONGDHONU']);

        $smsService = app(SmsService::class);
        $log = $smsService->send('01711000001', 'Dear subscriber, payment confirmed.');

        $this->assertEquals('sent', $log->status);
        $this->assertEquals('generic_http', $log->provider);
        $this->assertEquals('200', $log->response_code);
        $this->assertNotNull($log->sent_at);
        $this->assertEquals('017****0001', $log->masked_phone);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'https://api.sms-gateway.test/v1/send');
        });
    }

    /**
     * 4. Test Bangladesh Alpha SMS Provider with Mock.
     */
    public function test_bangladesh_alpha_sms_provider_mock(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'OK', 'batch_id' => 'BATCH-888'], 200),
        ]);

        Setting::updateOrCreate(['key' => 'sms_notifications_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'sms_provider'], ['value' => 'alpha_sms']);
        Setting::updateOrCreate(['key' => 'sms_api_key'], ['value' => 'alpha-secret-key']);
        Setting::updateOrCreate(['key' => 'sms_sender_id'], ['value' => 'RONGDHONU']);

        $smsService = app(SmsService::class);
        $log = $smsService->send('01711000001', 'Welcome to Rongdhonu Fiber.');

        $this->assertEquals('sent', $log->status);
        $this->assertEquals('alpha_sms', $log->provider);
        $this->assertEquals('200', $log->response_code);
    }

    /**
     * 5. Test Provider Failure & Exception Handling (Fault Isolation).
     */
    public function test_provider_http_failure_and_exception_isolation(): void
    {
        Http::fake([
            'https://api.faulty-gateway.test/*' => Http::response('Internal Gateway Timeout', 504),
        ]);

        Setting::updateOrCreate(['key' => 'sms_notifications_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'sms_provider'], ['value' => 'generic_http']);
        Setting::updateOrCreate(['key' => 'sms_api_url'], ['value' => 'https://api.faulty-gateway.test/send']);
        Setting::updateOrCreate(['key' => 'sms_api_key'], ['value' => 'secret-faulty-token']);

        $smsService = app(SmsService::class);
        $log = $smsService->send('01711000001', 'Testing failure behavior.');

        $this->assertEquals('failed', $log->status);
        $this->assertEquals('504', $log->response_code);
        $this->assertNull($log->sent_at);
        $this->assertStringContainsString('504', $log->error_message);
    }

    /**
     * 6. Test Dynamic Template Variables Rendering and Password Redaction.
     */
    public function test_dynamic_template_rendering_and_credential_redaction(): void
    {
        $smsService = app(SmsService::class);

        $template = 'Hi {customer_name}, ID: {customer_id}, User: {username}, Plan: {package_name}, Bill: {currency}{bill_amount}, Due: {due_amount}, Expiry: {expiry_date}, ISP: {isp_name}';

        $compiled = $smsService->compileTemplate($template, $this->customerA, [
            'bill_amount' => 1200.50,
            'due_amount' => 800.00,
            'expiry_date' => '30 Sep, 2026',
        ]);

        $this->assertStringContainsString('Karim Rahman', $compiled);
        $this->assertStringContainsString('CUST-00001', $compiled);
        $this->assertStringContainsString('karim_pppoe', $compiled);
        $this->assertStringContainsString('1,200.50', $compiled);
        $this->assertStringContainsString('800.00', $compiled);
        $this->assertStringContainsString('30 Sep, 2026', $compiled);

        // Test password redaction in logged messages
        $log = $smsService->send('01711000001', 'Your credentials password: SuperSecretPassword123');
        $this->assertStringNotContainsString('SuperSecretPassword123', $log->message);
        $this->assertStringContainsString('password: ********', $log->message);
    }

    /**
     * 7. Test Duplicate Prevention Guard (Within 3 Minutes).
     */
    public function test_duplicate_sms_prevention_within_window(): void
    {
        Http::fake([
            '*' => Http::response('OK', 200),
        ]);

        Setting::updateOrCreate(['key' => 'sms_notifications_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'sms_provider'], ['value' => 'generic_http']);
        Setting::updateOrCreate(['key' => 'sms_api_url'], ['value' => 'https://api.sms-gateway.test/send']);
        Setting::updateOrCreate(['key' => 'sms_api_key'], ['value' => 'key123']);

        $smsService = app(SmsService::class);

        // Send first event
        $log1 = $smsService->sendEvent('due_reminder', $this->customerA, ['due_amount' => 800]);
        $this->assertNotNull($log1);

        // Send second identical event immediately
        $log2 = $smsService->sendEvent('due_reminder', $this->customerA, ['due_amount' => 800]);
        $this->assertNotNull($log2);

        // Must return the exact same log ID (deduplicated)
        $this->assertEquals($log1->id, $log2->id);

        // Only 1 SMS dispatch should have occurred
        Http::assertSentCount(1);
    }

    /**
     * 8. Test Customer In-App Notification Isolation & Security.
     */
    public function test_customer_notification_isolation_and_tamper_protection(): void
    {
        $notifA = SystemNotification::create([
            'user_id' => $this->customerUserA->id,
            'title' => 'Secret Customer A Notice',
            'message' => 'Private billing info for Customer A',
            'is_read' => false,
        ]);

        $notifB = SystemNotification::create([
            'user_id' => $this->customerUserB->id,
            'title' => 'Secret Customer B Notice',
            'message' => 'Private billing info for Customer B',
            'is_read' => false,
        ]);

        // Customer A views notifications: should see A but NOT B
        $responseA = $this->actingAs($this->customerUserA)->get(route('customer.notifications.index'));
        $responseA->assertStatus(200);
        $responseA->assertSee('Secret Customer A Notice');
        $responseA->assertDontSee('Secret Customer B Notice');

        // Customer A tries to mark Customer B's notification as read via direct ID manipulation -> 403 Forbidden!
        $tamperResponse = $this->actingAs($this->customerUserA)->post(route('customer.notifications.read', $notifB));
        $tamperResponse->assertStatus(403);
        $notifB->refresh();
        $this->assertFalse((bool) $notifB->is_read);

        // Customer A can mark their own notification as read
        $ownResponse = $this->actingAs($this->customerUserA)->post(route('customer.notifications.read', $notifA));
        $ownResponse->assertRedirect();
        $notifA->refresh();
        $this->assertTrue((bool) $notifA->is_read);
    }

    /**
     * 9. Test Mark All As Read and Unread Counter.
     */
    public function test_mark_all_notifications_as_read(): void
    {
        SystemNotification::create([
            'user_id' => $this->customerUserA->id,
            'title' => 'Notice 1',
            'message' => 'Msg 1',
            'is_read' => false,
        ]);

        SystemNotification::create([
            'user_id' => $this->customerUserA->id,
            'title' => 'Notice 2',
            'message' => 'Msg 2',
            'is_read' => false,
        ]);

        $this->assertEquals(2, $this->customerUserA->unreadNotificationsCount());

        $this->actingAs($this->customerUserA)->post(route('customer.notifications.read-all'));
        $this->assertEquals(0, $this->customerUserA->unreadNotificationsCount());
    }

    /**
     * 10. Test Staff RBAC Notification & Settings Security.
     */
    public function test_staff_rbac_settings_protection(): void
    {
        // Staff without settings.manage permission cannot access SMS gateway settings -> 403 Forbidden
        $response = $this->actingAs($this->normalStaff)->get(route('admin.sms.settings'));
        $response->assertStatus(403);

        // Super Admin can access SMS gateway settings
        $adminResponse = $this->actingAs($this->superAdmin)->get(route('admin.sms.settings'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Gateway Provider Configuration');
    }

    /**
     * 11. Test Automatic Workflow Trigger: Customer Registration.
     */
    public function test_automatic_trigger_on_customer_registration(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.customers.store'), [
            'customer_code' => 'CUST-NEW-99',
            'full_name' => 'Jamal Hossain',
            'phone' => '01799887766',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'jamal_net',
            'pppoe_password' => 'pass9999',
            'billing_cycle_day' => 10,
            'status' => 'active',
            'create_portal_account' => 1,
        ]);

        $response->assertRedirect();

        $newCustomer = Customer::where('customer_code', 'CUST-NEW-99')->first();
        $this->assertNotNull($newCustomer);

        // Verify registration SMS was triggered and logged
        $smsLog = SmsLog::where('customer_id', $newCustomer->id)
            ->where('event_type', 'registration')
            ->first();
        $this->assertNotNull($smsLog);

        // Verify In-App welcome notification was created for subscriber
        $newUser = User::where('email', 'jamal_net@portal.local')->first();
        $this->assertNotNull($newUser);
        $notif = SystemNotification::where('user_id', $newUser->id)->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('Welcome', $notif->title);
    }

    /**
     * 12. Test Automatic Workflow Trigger: Quick Status Toggle (Suspension & Restoration).
     */
    public function test_automatic_trigger_on_status_suspension_and_restoration(): void
    {
        // Suspend customer
        $this->actingAs($this->superAdmin)->post(route('admin.customers.status', $this->customerA), [
            'status' => 'suspended',
            'reason' => 'Overdue payment',
        ]);

        $this->customerA->refresh();
        $this->assertEquals('suspended', $this->customerA->status);

        // Verify service_suspended SMS was triggered
        $suspendLog = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'service_suspended')
            ->first();
        $this->assertNotNull($suspendLog);

        // Restore customer
        $this->actingAs($this->superAdmin)->post(route('admin.customers.status', $this->customerA), [
            'status' => 'active',
            'reason' => 'Payment cleared',
        ]);

        $this->customerA->refresh();
        $this->assertEquals('active', $this->customerA->status);

        // Verify service_restored SMS was triggered
        $restoreLog = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'service_restored')
            ->first();
        $this->assertNotNull($restoreLog);
    }

    /**
     * 13. Test Automatic Workflow Trigger: Monthly Bill Generation.
     */
    public function test_automatic_trigger_on_billing_generation(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.bills.generate'), [
            'billing_month' => '2026-11',
        ]);

        $response->assertRedirect();

        // Verify bill was created
        $bill = Bill::where('customer_id', $this->customerA->id)
            ->where('billing_month', '2026-11')
            ->first();
        $this->assertNotNull($bill);

        // Verify bill_generated SMS was triggered
        $billSms = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'bill_generated')
            ->first();
        $this->assertNotNull($billSms);

        // Verify In-App bill notification was dispatched
        $billNotif = SystemNotification::where('user_id', $this->customerUserA->id)
            ->where('type', 'billing')
            ->first();
        $this->assertNotNull($billNotif);
    }

    /**
     * 14. Test Automatic Workflow Trigger: Support Ticket Lifecycle.
     */
    public function test_automatic_trigger_on_support_ticket_events(): void
    {
        $complaintService = app(ComplaintService::class);

        // Create ticket
        $ticket = $complaintService->createComplaint([
            'customer_id' => $this->customerA->id,
            'subject' => 'Frequent latency spikes',
            'description' => 'Experiencing packet loss in the evening',
            'priority' => 'high',
        ], $this->customerA);

        // Verify ticket_created SMS was triggered
        $createLog = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'ticket_created')
            ->first();
        $this->assertNotNull($createLog);

        // Staff replies to customer
        $complaintService->addReply($ticket, $this->superAdmin, 'Our field engineer is investigating the PON port.');

        // Verify ticket_reply SMS was triggered
        $replyLog = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'ticket_reply')
            ->first();
        $this->assertNotNull($replyLog);

        // Resolve ticket
        $complaintService->resolveComplaint($ticket, 'Spliced damaged fiber patch-cord.');

        // Verify ticket_update SMS was triggered
        $resolveLog = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'ticket_update')
            ->first();
        $this->assertNotNull($resolveLog);
    }

    /**
     * 15. Test Scheduled Reminders Command with Same-Day Idempotency.
     */
    public function test_scheduled_reminders_command_is_idempotent(): void
    {
        // First execution: should process due and expiry reminders
        $this->artisan('billing:send-reminders')
            ->assertSuccessful();

        $initialDueCount = SmsLog::where('event_type', 'due_reminder')->count();
        $this->assertGreaterThan(0, $initialDueCount);

        // Second execution on same day: idempotency guard skips duplicate sends
        $this->artisan('billing:send-reminders')
            ->expectsOutputToContain('skipped (already sent today)')
            ->assertSuccessful();

        $secondDueCount = SmsLog::where('event_type', 'due_reminder')->count();
        $this->assertEquals($initialDueCount, $secondDueCount);
    }

    /**
     * 16. Test Admin Direct SMS Dispatch to Customer.
     */
    public function test_admin_can_send_direct_sms_notice(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.customers.send-sms', $this->customerA), [
            'message' => 'Emergency scheduled network maintenance tonight from 2 AM to 4 AM.',
        ]);

        $response->assertRedirect();

        // Verify SMS log
        $log = SmsLog::where('customer_id', $this->customerA->id)
            ->where('event_type', 'general_notice')
            ->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Emergency scheduled network maintenance', $log->message);

        // Verify in-app notice was also created for customer
        $notif = SystemNotification::where('user_id', $this->customerUserA->id)
            ->where('type', 'general')
            ->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('Emergency scheduled network maintenance', $notif->message);
    }
}
