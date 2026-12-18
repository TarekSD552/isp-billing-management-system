<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PlatformNotification;
use App\Models\PlatformUser;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionReminder;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 7 — SaaS Subscription Automation, Expiry Engine,
 * Renewal Restoration, Reminders & Notification Hardening
 *
 * Tests cover:
 * - Automatic expiry detection and tenant status transition
 * - Scheduled subscription activation
 * - 30/15/7/3/1-day reminder engine idempotency
 * - Platform Owner in-app notifications (expiry, activation, reminder)
 * - Safety: ISP customer/PPPoE/MikroTik data is NEVER touched by SaaS events
 * - Console command integration and repeated-run idempotency
 * - Notification controller UI routes
 */
class SaaSAutomationAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected SubscriptionService $service;

    protected PlatformUser $platformOwner;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected User $tenantAdminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->service = app(SubscriptionService::class);

        $this->platformOwner = PlatformUser::create([
            'name' => 'SaaS Automation Owner',
            'email' => 'automation@saas-test.local',
            'password' => bcrypt('Password123!'),
            'role' => 'platform_owner',
            'status' => 'active',
        ]);

        $this->tenantA = Tenant::create([
            'name' => 'OmegaNet ISP',
            'slug' => 'omegaNet-test',
            'owner_name' => 'Omega Owner',
            'email' => 'owner@omegaNet-test.com',
            'phone' => '01800000001',
            'timezone' => 'Asia/Dhaka',
            'currency' => 'BDT',
            'status' => 'active',
            'plan' => 'pro',
        ]);

        $this->tenantB = Tenant::create([
            'name' => 'BetaLink ISP',
            'slug' => 'betalink-test',
            'owner_name' => 'Beta Owner',
            'email' => 'owner@betalink-test.com',
            'phone' => '01800000002',
            'timezone' => 'Asia/Dhaka',
            'currency' => 'BDT',
            'status' => 'active',
            'plan' => 'standard',
        ]);

        $this->tenantAdminA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Admin OmegaNet',
            'username' => 'admin_omega_test',
            'email' => 'admin@omegaNet-test.com',
            'password' => bcrypt('password'),
            'user_type' => 'admin',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    // =========================================================================
    // AUTOMATIC EXPIRY ENGINE
    // =========================================================================

    /**
     * 1. Active subscription past its expires_at is automatically marked expired.
     */
    public function test_01_automatic_expiry_marks_subscription_and_tenant_expired(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(35),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(5), // 5 days overdue
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $result = $this->service->processAutomaticExpiries();

        $this->assertGreaterThanOrEqual(1, $result['expired_count']);
        $sub->refresh();
        $this->assertEquals('expired', $sub->status);
        $this->assertEquals('expired', $this->tenantA->fresh()->status);
    }

    /**
     * 2. Lifetime subscriptions are never expired by the automation engine.
     */
    public function test_02_lifetime_subscriptions_never_auto_expired(): void
    {
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'lifetime',
            'amount' => 300000,
        ]);

        $result = $this->service->processAutomaticExpiries();

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertNull($sub->expires_at);
        $this->assertEquals(0, $result['expired_count']);
    }

    /**
     * 3. Suspended tenant stays suspended (not double-set to expired) when scheduler runs.
     */
    public function test_03_suspended_tenant_not_overridden_to_expired_on_auto_expiry(): void
    {
        $this->tenantA->update(['status' => 'suspended']);

        Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(3),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $this->service->processAutomaticExpiries();

        // Tenant must remain suspended, not overridden to expired
        $this->assertEquals('suspended', $this->tenantA->fresh()->status);
    }

    /**
     * 4. Expiry history is idempotent — second run within 12 hours never duplicates the record.
     */
    public function test_04_expiry_history_is_idempotent_no_duplicate_on_re_run(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(5),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $this->service->processAutomaticExpiries();
        $countAfterFirstRun = SubscriptionHistory::where('subscription_id', $sub->id)
            ->where('action', 'expired')->count();

        $this->service->processAutomaticExpiries();
        $countAfterSecondRun = SubscriptionHistory::where('subscription_id', $sub->id)
            ->where('action', 'expired')->count();

        $this->assertEquals(1, $countAfterFirstRun);
        $this->assertEquals(1, $countAfterSecondRun, 'Expiry history must not be duplicated on re-run');
    }

    /**
     * 5. Expiry event generates a Platform Owner in-app notification.
     */
    public function test_05_auto_expiry_creates_platform_owner_notification(): void
    {
        Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(2),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $this->service->processAutomaticExpiries();

        $this->assertDatabaseHas('platform_notifications', [
            'platform_user_id' => $this->platformOwner->id,
            'type' => 'subscription_expired',
            'tenant_id' => $this->tenantA->id,
        ]);
    }

    // =========================================================================
    // SCHEDULED ACTIVATION ENGINE
    // =========================================================================

    /**
     * 6. Scheduled subscription whose start_date has arrived is activated.
     */
    public function test_06_scheduled_subscription_activated_when_start_date_arrives(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'scheduled',
            'duration_type' => 'months',
            'duration_value' => 3,
            'starts_at' => Carbon::now('Asia/Dhaka')->subHours(1), // start time just passed
            'expires_at' => Carbon::now('Asia/Dhaka')->addMonths(3),
            'amount' => 15000,
            'currency' => 'BDT',
        ]);

        $result = $this->service->processAutomaticExpiries();

        $this->assertGreaterThanOrEqual(1, $result['activated_count']);
        $sub->refresh();
        $this->assertEquals('active', $sub->status);
    }

    /**
     * 7. Activation event generates a Platform Owner in-app notification.
     */
    public function test_07_activation_creates_platform_owner_notification(): void
    {
        Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'scheduled',
            'duration_type' => 'months',
            'duration_value' => 2,
            'starts_at' => Carbon::now('Asia/Dhaka')->subMinutes(30),
            'expires_at' => Carbon::now('Asia/Dhaka')->addMonths(2),
            'amount' => 10000,
            'currency' => 'BDT',
        ]);

        $this->service->processAutomaticExpiries();

        $this->assertDatabaseHas('platform_notifications', [
            'platform_user_id' => $this->platformOwner->id,
            'type' => 'subscription_activated',
            'tenant_id' => $this->tenantA->id,
        ]);
    }

    // =========================================================================
    // REMINDER ENGINE (30/15/7/3/1 DAYS)
    // =========================================================================

    /**
     * 8. Reminder fires for a subscription expiring in exactly 7 days.
     */
    public function test_08_reminder_fires_for_subscription_expiring_in_7_days(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(23),
            'expires_at' => Carbon::now('Asia/Dhaka')->addDays(7),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $result = $this->service->processExpiryReminders();

        $this->assertGreaterThanOrEqual(1, $result['reminders_fired']);

        $this->assertDatabaseHas('subscription_reminders', [
            'subscription_id' => $sub->id,
            'threshold_days' => 7,
        ]);

        $this->assertDatabaseHas('platform_notifications', [
            'type' => 'subscription_expiring',
            'tenant_id' => $this->tenantA->id,
        ]);
    }

    /**
     * 9. Reminder engine is strictly idempotent — re-running does NOT duplicate reminders.
     */
    public function test_09_reminder_engine_is_idempotent_no_duplicates(): void
    {
        Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(23),
            'expires_at' => Carbon::now('Asia/Dhaka')->addDays(3),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $this->service->processExpiryReminders();
        $countAfterFirst = SubscriptionReminder::count();
        $notifAfterFirst = PlatformNotification::where('type', 'subscription_expiring')->count();

        $this->service->processExpiryReminders();
        $countAfterSecond = SubscriptionReminder::count();
        $notifAfterSecond = PlatformNotification::where('type', 'subscription_expiring')->count();

        $this->assertEquals($countAfterFirst, $countAfterSecond, 'No duplicate reminders on re-run');
        $this->assertEquals($notifAfterFirst, $notifAfterSecond, 'No duplicate notifications on re-run');
    }

    /**
     * 10. Subscription expiring in 30 days triggers the 30-day threshold reminder.
     */
    public function test_10_reminder_fires_at_30_day_threshold(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenantB->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 2,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(30),
            'expires_at' => Carbon::now('Asia/Dhaka')->addDays(30),
            'amount' => 10000,
            'currency' => 'BDT',
        ]);

        $result = $this->service->processExpiryReminders();

        $this->assertGreaterThanOrEqual(1, $result['reminders_fired']);
        $this->assertDatabaseHas('subscription_reminders', [
            'subscription_id' => $sub->id,
            'threshold_days' => 30,
        ]);
    }

    /**
     * 11. Subscription expiring in 1 day triggers the critical 1-day threshold reminder.
     */
    public function test_11_reminder_fires_at_1_day_threshold(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(29),
            'expires_at' => Carbon::now('Asia/Dhaka')->addDay(),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $result = $this->service->processExpiryReminders();

        $this->assertGreaterThanOrEqual(1, $result['reminders_fired']);
        $this->assertDatabaseHas('subscription_reminders', [
            'subscription_id' => $sub->id,
            'threshold_days' => 1,
        ]);
    }

    /**
     * 12. Lifetime subscriptions never trigger reminders.
     */
    public function test_12_lifetime_subscriptions_do_not_trigger_reminders(): void
    {
        $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'lifetime',
            'amount' => 300000,
        ]);

        $result = $this->service->processExpiryReminders();

        $this->assertEquals(0, $result['reminders_fired']);
        $this->assertEquals(0, SubscriptionReminder::count());
    }

    /**
     * 13. Already-expired subscriptions do not trigger reminders (engine ignores them).
     */
    public function test_13_expired_subscriptions_do_not_trigger_reminders(): void
    {
        Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'expired',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(5),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $result = $this->service->processExpiryReminders();

        $this->assertEquals(0, $result['reminders_fired']);
    }

    // =========================================================================
    // CONSOLE COMMAND INTEGRATION
    // =========================================================================

    /**
     * 14. saas:check-expiries command runs successfully (exit code 0).
     */
    public function test_14_saas_check_expiries_command_runs_successfully(): void
    {
        $this->artisan('saas:check-expiries')->assertExitCode(0);
    }

    /**
     * 15. saas:check-expiries command is idempotent — multiple runs produce no errors.
     */
    public function test_15_saas_check_expiries_command_is_idempotent(): void
    {
        $this->artisan('saas:check-expiries')->assertExitCode(0);
        $this->artisan('saas:check-expiries')->assertExitCode(0);
        $this->artisan('saas:check-expiries')->assertExitCode(0);

        // No duplicate records
        $this->assertLessThanOrEqual(1, SubscriptionReminder::count());
    }

    /**
     * 16. saas:check-expiries command triggers expiry + reminder for a targeted subscription.
     */
    public function test_16_saas_command_detects_expiry_and_fires_reminder(): void
    {
        // Create subscription expired 2 days ago
        Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(35),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(2),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        // Create subscription expiring in 3 days
        Subscription::create([
            'tenant_id' => $this->tenantB->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(27),
            'expires_at' => Carbon::now('Asia/Dhaka')->addDays(3),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $this->artisan('saas:check-expiries')->assertExitCode(0);

        // Both platform notifications created
        $this->assertDatabaseHas('platform_notifications', ['type' => 'subscription_expired']);
        $this->assertDatabaseHas('platform_notifications', ['type' => 'subscription_expiring']);
        $this->assertDatabaseHas('subscription_reminders', ['threshold_days' => 3]);
    }

    // =========================================================================
    // PLATFORM NOTIFICATION CONTROLLER UI
    // =========================================================================

    /**
     * 17. Platform Owner can access notifications index page.
     */
    public function test_17_platform_owner_can_access_notifications_index(): void
    {
        PlatformNotification::create([
            'platform_user_id' => $this->platformOwner->id,
            'title' => 'Test Notification',
            'message' => 'This is a test.',
            'type' => 'general',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.notifications.index'));

        $response->assertStatus(200);
        $response->assertSee('Test Notification');
        $response->assertSee('Platform Owner Notifications');
    }

    /**
     * 18. Platform Owner can mark a notification as read.
     */
    public function test_18_platform_owner_can_mark_notification_as_read(): void
    {
        $notification = PlatformNotification::create([
            'platform_user_id' => $this->platformOwner->id,
            'title' => 'Unread Alert',
            'message' => 'Please renew FastNet.',
            'type' => 'subscription_expiring',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.notifications.read', $notification));

        $response->assertRedirect();
        $this->assertTrue((bool) $notification->fresh()->is_read);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    /**
     * 19. Platform Owner can mark ALL notifications as read.
     */
    public function test_19_platform_owner_can_mark_all_notifications_read(): void
    {
        foreach (range(1, 5) as $i) {
            PlatformNotification::create([
                'platform_user_id' => $this->platformOwner->id,
                'title' => "Alert #{$i}",
                'message' => "Message {$i}",
                'type' => 'subscription_expiring',
                'is_read' => false,
            ]);
        }

        $this->assertEquals(5, PlatformNotification::where('is_read', false)
            ->where('platform_user_id', $this->platformOwner->id)->count());

        $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.notifications.read-all'))
            ->assertRedirect();

        $this->assertEquals(0, PlatformNotification::where('is_read', false)
            ->where('platform_user_id', $this->platformOwner->id)->count());
    }

    /**
     * 20. Platform Owner can delete a notification.
     */
    public function test_20_platform_owner_can_delete_notification(): void
    {
        $notification = PlatformNotification::create([
            'platform_user_id' => $this->platformOwner->id,
            'title' => 'Deletable',
            'message' => 'Will be deleted.',
            'type' => 'general',
            'is_read' => true,
        ]);

        $this->actingAs($this->platformOwner, 'platform')
            ->delete(route('platform.notifications.destroy', $notification))
            ->assertRedirect();

        $this->assertDatabaseMissing('platform_notifications', ['id' => $notification->id]);
    }

    /**
     * 21. Unauthenticated user cannot access platform notifications.
     */
    public function test_21_unauthenticated_user_cannot_access_platform_notifications(): void
    {
        $response = $this->get(route('platform.notifications.index'));
        $response->assertRedirect(route('platform.login'));
    }

    /**
     * 22. ISP Tenant admin cannot access platform notification routes (no platform guard).
     */
    public function test_22_tenant_admin_cannot_access_platform_notifications(): void
    {
        $response = $this->actingAs($this->tenantAdminA)
            ->withSession(['tenant_id' => $this->tenantA->id])
            ->get(route('platform.notifications.index'));

        $response->assertRedirect(route('platform.login'));
    }

    // =========================================================================
    // SAFETY: SaaS EXPIRY MUST NEVER TOUCH ISP CUSTOMER DATA
    // =========================================================================

    /**
     * 23. SaaS subscription expiry MUST NOT alter ISP customer records.
     */
    public function test_23_saas_expiry_never_touches_isp_customer_records(): void
    {
        // Create an ISP customer under tenantA
        $customer = Customer::create([
            'tenant_id' => $this->tenantA->id,
            'customer_code' => 'P7-CUST-001',
            'full_name' => 'Protected Customer',
            'pppoe_username' => 'protected_pppoe',
            'phone' => '01999888777',
            'status' => 'active',
            'connection_type' => 'pppoe',
            'monthly_bill' => 1200,
        ]);

        // Expire the SaaS subscription
        Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(3),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $this->service->processAutomaticExpiries();

        // Tenant SaaS status is expired...
        $this->assertEquals('expired', $this->tenantA->fresh()->status);

        // ...but the ISP customer record is completely untouched
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'pppoe_username' => 'protected_pppoe',
            'status' => 'active', // MUST stay active — SaaS != ISP billing
        ]);
    }

    /**
     * 24. Platform Owner notification createPlatformNotification broadcasts to all active owners.
     */
    public function test_24_platform_notification_broadcasts_to_all_active_owners(): void
    {
        $owner2 = PlatformUser::create([
            'name' => 'Second Platform Owner',
            'email' => 'owner2@saas-test.local',
            'password' => bcrypt('pass'),
            'role' => 'platform_owner',
            'status' => 'active',
        ]);

        $inactiveOwner = PlatformUser::create([
            'name' => 'Inactive Owner',
            'email' => 'inactive@saas-test.local',
            'password' => bcrypt('pass'),
            'role' => 'platform_owner',
            'status' => 'inactive',
        ]);

        $this->service->createPlatformNotification(
            title: 'Broadcast Test',
            message: 'Sent to all active owners',
            type: 'general',
        );

        // Both active owners got it
        $this->assertDatabaseHas('platform_notifications', [
            'platform_user_id' => $this->platformOwner->id,
            'title' => 'Broadcast Test',
        ]);
        $this->assertDatabaseHas('platform_notifications', [
            'platform_user_id' => $owner2->id,
            'title' => 'Broadcast Test',
        ]);

        // Inactive owner did NOT get it
        $this->assertDatabaseMissing('platform_notifications', [
            'platform_user_id' => $inactiveOwner->id,
            'title' => 'Broadcast Test',
        ]);
    }
}
