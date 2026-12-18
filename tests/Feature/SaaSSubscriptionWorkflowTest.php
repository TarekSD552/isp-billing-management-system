<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PlatformUser;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaaSSubscriptionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected SubscriptionService $service;

    protected PlatformUser $platformOwner;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected User $tenantAdminA;

    protected User $tenantAdminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->service = app(SubscriptionService::class);

        $this->platformOwner = PlatformUser::create([
            'name' => 'Root Platform Owner',
            'email' => 'owner@saas-core.test',
            'password' => bcrypt('Password123!'),
            'role' => 'platform_owner',
            'status' => 'active',
        ]);

        $this->tenantA = Tenant::create([
            'name' => 'FastNet Communications',
            'slug' => 'fastnet',
            'owner_name' => 'Rahim Chowdhury',
            'email' => 'rahim@fastnet.com',
            'phone' => '01711112233',
            'timezone' => 'Asia/Dhaka',
            'currency' => 'BDT',
            'status' => 'active',
            'plan' => 'standard',
        ]);

        $this->tenantB = Tenant::create([
            'name' => 'Delta Fiber ISP',
            'slug' => 'delta-fiber',
            'owner_name' => 'Karim Ahmed',
            'email' => 'karim@deltafiber.com',
            'phone' => '01722223344',
            'timezone' => 'Asia/Dhaka',
            'currency' => 'BDT',
            'status' => 'active',
            'plan' => 'pro',
        ]);

        $this->tenantAdminA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Admin FastNet',
            'username' => 'admin_fastnet',
            'email' => 'admin@fastnet.com',
            'password' => bcrypt('password'),
            'user_type' => 'admin',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->tenantAdminB = User::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Admin Delta',
            'username' => 'admin_delta',
            'email' => 'admin@deltafiber.com',
            'password' => bcrypt('password'),
            'user_type' => 'admin',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    /**
     * 1. Create 1-month subscription
     */
    public function test_01_create_1_month_subscription(): void
    {
        $start = Carbon::parse('2026-10-01', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => $start,
            'amount' => 5000,
            'created_by' => $this->platformOwner->id,
        ]);

        $this->assertEquals('active', $sub->status);
        $this->assertEquals('months', $sub->duration_type);
        $this->assertEquals(1, $sub->duration_value);
        $this->assertEquals('2026-10-01 00:00:00', $sub->starts_at->toDateTimeString());
        $this->assertEquals('2026-11-01 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 2. Create 2-month subscription
     */
    public function test_02_create_2_month_subscription(): void
    {
        $start = Carbon::parse('2026-10-01', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 2,
            'starts_at' => $start,
            'amount' => 9000,
        ]);

        $this->assertEquals(2, $sub->duration_value);
        $this->assertEquals('2026-12-01 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 3. Create 7-month subscription
     */
    public function test_03_create_7_month_subscription(): void
    {
        $start = Carbon::parse('2026-10-03', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 7,
            'starts_at' => $start,
            'amount' => 35000,
        ]);

        $this->assertEquals('2027-05-03 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 4. Create 11-month subscription
     */
    public function test_04_create_11_month_subscription(): void
    {
        $start = Carbon::parse('2026-01-15', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 11,
            'starts_at' => $start,
            'amount' => 50000,
        ]);

        $this->assertEquals('2026-12-15 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 5. Create 12-month subscription
     */
    public function test_05_create_12_month_subscription(): void
    {
        $start = Carbon::parse('2026-06-01', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 12,
            'starts_at' => $start,
            'amount' => 55000,
        ]);

        $this->assertEquals('2027-06-01 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 6. Create 18-month subscription
     */
    public function test_06_create_18_month_subscription(): void
    {
        $start = Carbon::parse('2026-01-01', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 18,
            'starts_at' => $start,
            'amount' => 80000,
        ]);

        $this->assertEquals('2027-07-01 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 7. Create 24-month subscription
     */
    public function test_07_create_24_month_subscription(): void
    {
        $start = Carbon::parse('2026-01-01', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 24,
            'starts_at' => $start,
            'amount' => 100000,
        ]);

        $this->assertEquals('2028-01-01 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 8. Custom years (e.g. 3 years, 5 years)
     */
    public function test_08_custom_years(): void
    {
        $start = Carbon::parse('2026-01-01', 'Asia/Dhaka');
        $sub3 = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'years',
            'duration_value' => 3,
            'starts_at' => $start,
            'amount' => 150000,
        ]);

        $this->assertEquals('2029-01-01 00:00:00', $sub3->expires_at->toDateTimeString());

        $sub5 = $this->service->createSubscription($this->tenantB, [
            'duration_type' => 'years',
            'duration_value' => 5,
            'starts_at' => $start,
            'amount' => 240000,
        ]);

        $this->assertEquals('2031-01-01 00:00:00', $sub5->expires_at->toDateTimeString());
    }

    /**
     * 9. Lifetime subscription
     */
    public function test_09_lifetime_subscription(): void
    {
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'lifetime',
            'amount' => 300000,
        ]);

        $this->assertTrue($sub->isLifetime());
        $this->assertNull($sub->expires_at);
        $this->assertEquals('active', $sub->status);
        $this->assertEquals('Lifetime', $sub->formattedDuration());
    }

    /**
     * 10. Free subscription amount = 0
     */
    public function test_10_free_subscription_amount_zero(): void
    {
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 3,
            'amount' => 0,
        ]);

        $this->assertEquals(0.0, (float) $sub->amount);
        $this->assertEquals('active', $sub->status);
    }

    /**
     * 11. Custom amount independent of duration
     */
    public function test_11_custom_amount_independent_of_duration(): void
    {
        $sub1 = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 7,
            'amount' => 35000,
        ]);

        $sub2 = $this->service->createSubscription($this->tenantB, [
            'duration_type' => 'months',
            'duration_value' => 7,
            'amount' => 28000,
        ]);

        $this->assertEquals(35000.0, (float) $sub1->amount);
        $this->assertEquals(28000.0, (float) $sub2->amount);
    }

    /**
     * 12. Correct calendar-month arithmetic (not 7 x 30 days)
     */
    public function test_12_calendar_month_arithmetic_not_fixed_30_days(): void
    {
        $start = Carbon::parse('2026-10-03', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 7,
            'starts_at' => $start,
            'amount' => 35000,
        ]);

        // 7 * 30 days from 2026-10-03 would be 2027-05-01 (or 210 days).
        // Calendar month arithmetic must land on 2027-05-03!
        $this->assertEquals('2027-05-03 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 13. End-of-month date calculation (Jan 31 + 1 month = Feb 28 in non-leap year)
     */
    public function test_13_end_of_month_date_calculation(): void
    {
        // 2027 is a non-leap year
        $start = Carbon::parse('2027-01-31', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => $start,
            'amount' => 5000,
        ]);

        // Must clamp to last day of February without overflowing into March
        $this->assertEquals('2027-02-28 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 14. Leap-year edge cases (2028 is a leap year)
     */
    public function test_14_leap_year_edge_cases(): void
    {
        // 2028 is a leap year (Feb 29 exists)
        $start = Carbon::parse('2028-01-31', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => $start,
            'amount' => 5000,
        ]);

        $this->assertEquals('2028-02-29 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 15. Future start date puts subscription into scheduled state
     */
    public function test_15_future_start_date_creates_scheduled_subscription(): void
    {
        $futureStart = Carbon::now('Asia/Dhaka')->addDays(10);
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 3,
            'starts_at' => $futureStart,
            'amount' => 15000,
        ]);

        $this->assertEquals('scheduled', $sub->status);
        $this->assertFalse($sub->isActive());
    }

    /**
     * 16. Active renewal extends seamlessly from current expiry date
     */
    public function test_16_active_renewal_extends_from_current_expiry(): void
    {
        $start = Carbon::parse('2027-01-10', 'Asia/Dhaka');
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 5,
            'starts_at' => $start,
            'amount' => 25000,
        ]);

        // Current expiry: 2027-06-10
        $this->assertEquals('2027-06-10 00:00:00', $sub->expires_at->toDateTimeString());

        // Platform owner renews with 3 additional months
        $this->service->renewOrExtendSubscription($sub, [
            'duration_type' => 'months',
            'duration_value' => 3,
            'start_mode' => 'auto',
            'amount' => 15000,
            'performed_by' => $this->platformOwner->id,
        ]);

        $sub->refresh();
        // New expiry must be 2027-09-10 (retaining the remaining valid period)
        $this->assertEquals('2027-09-10 00:00:00', $sub->expires_at->toDateTimeString());
        $this->assertEquals(8, $sub->duration_value);
    }

    /**
     * 17. Expired renewal starts from now or custom date
     */
    public function test_17_expired_renewal_starts_from_now_or_custom_date(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'expired',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subMonths(3),
            'expires_at' => Carbon::now('Asia/Dhaka')->subMonths(2),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $customStartDate = Carbon::parse('2026-10-15', 'Asia/Dhaka');
        $this->service->renewOrExtendSubscription($sub, [
            'duration_type' => 'months',
            'duration_value' => 2,
            'start_mode' => 'custom',
            'custom_start_date' => $customStartDate,
            'amount' => 10000,
            'performed_by' => $this->platformOwner->id,
        ]);

        $sub->refresh();
        $this->assertEquals('2026-10-15 00:00:00', $sub->starts_at->toDateTimeString());
        $this->assertEquals('2026-12-15 00:00:00', $sub->expires_at->toDateTimeString());
    }

    /**
     * 18. Lifetime never expires
     */
    public function test_18_lifetime_never_expires(): void
    {
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'lifetime',
            'amount' => 200000,
        ]);

        $this->service->processAutomaticExpiries();

        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertNull($sub->expires_at);
        $this->assertTrue($this->tenantA->hasValidSubscription());
    }

    /**
     * 19. Automatic expiry via scheduler marks overdue active subscriptions expired
     */
    public function test_19_automatic_expiry_marks_past_subscriptions_expired(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(10), // expired 10 days ago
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
     * 20. Expired tenant operational access is blocked with 403
     */
    public function test_20_expired_tenant_operational_access_blocked(): void
    {
        $this->tenantA->update(['status' => 'expired']);
        Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'expired',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(10),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $response = $this->actingAs($this->tenantAdminA)
            ->withSession(['tenant_id' => $this->tenantA->id])
            ->get(route('admin.dashboard'));

        $response->assertStatus(403);
        $response->assertSee('Subscription Expired');
        $response->assertSee($this->tenantA->name);
    }

    /**
     * 21. Suspended tenant operational access is blocked with 403
     */
    public function test_21_suspended_tenant_access_blocked(): void
    {
        $this->tenantA->update(['status' => 'suspended']);

        $response = $this->actingAs($this->tenantAdminA)
            ->withSession(['tenant_id' => $this->tenantA->id])
            ->get(route('admin.dashboard'));

        $response->assertStatus(403);
        $response->assertSee('Account Suspended');
    }

    /**
     * 22. Renewed tenant access is instantly restored without recreating data
     */
    public function test_22_renewed_tenant_access_restored(): void
    {
        $this->tenantA->update(['status' => 'expired']);
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'expired',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(10),
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        // Renew subscription
        $this->service->renewOrExtendSubscription($sub, [
            'duration_type' => 'months',
            'duration_value' => 3,
            'start_mode' => 'now',
            'amount' => 15000,
            'performed_by' => $this->platformOwner->id,
        ]);

        $this->assertEquals('active', $this->tenantA->fresh()->status);

        $response = $this->actingAs($this->tenantAdminA)
            ->withSession(['tenant_id' => $this->tenantA->id])
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
    }

    /**
     * 23. Platform Owner is NEVER blocked by subscription middleware
     */
    public function test_23_platform_owner_never_blocked(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('SaaS Command Center');
    }

    /**
     * 24. Tenant A cannot view Tenant B subscription (Data isolation)
     */
    public function test_24_tenant_cannot_view_other_tenants_subscription(): void
    {
        $subB = $this->service->createSubscription($this->tenantB, [
            'duration_type' => 'months',
            'duration_value' => 6,
            'amount' => 30000,
        ]);

        // Tenant A admin tries to hit platform subscription management
        $response = $this->actingAs($this->tenantAdminA)
            ->withSession(['tenant_id' => $this->tenantA->id])
            ->get(route('platform.subscriptions.show', $subB));

        // Must redirect to platform login because tenant admin has no platform credentials
        $response->assertRedirect(route('platform.login'));
    }

    /**
     * 25. Tenant cannot renew itself without authorization
     */
    public function test_25_tenant_cannot_renew_itself_without_platform_authorization(): void
    {
        $subA = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 1,
            'amount' => 5000,
        ]);

        $response = $this->actingAs($this->tenantAdminA)
            ->withSession(['tenant_id' => $this->tenantA->id])
            ->post(route('platform.subscriptions.renew', $subA), [
                'duration_type' => 'months',
                'duration_value' => 12,
                'amount' => 0,
            ]);

        $response->assertRedirect(route('platform.login'));
    }

    /**
     * 26. Direct URL / IDOR attacks blocked on subscriptions
     */
    public function test_26_direct_url_idor_attacks_blocked(): void
    {
        $subA = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 1,
            'amount' => 5000,
        ]);

        // Guest request
        $response = $this->get(route('platform.subscriptions.show', $subA));
        $response->assertRedirect(route('platform.login'));

        // Action request as tenant admin
        $response = $this->actingAs($this->tenantAdminA)
            ->post(route('platform.subscriptions.suspend', $subA));
        $response->assertRedirect(route('platform.login'));
    }

    /**
     * 27. Subscription history recorded accurately
     */
    public function test_27_subscription_history_recorded(): void
    {
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 4,
            'amount' => 20000,
            'created_by' => $this->platformOwner->id,
            'notes' => 'Initial deal',
        ]);

        $this->assertDatabaseHas('subscription_histories', [
            'subscription_id' => $sub->id,
            'action' => 'created',
            'duration_type' => 'months',
            'duration_value' => 4,
            'amount' => 20000,
            'performed_by' => $this->platformOwner->id,
        ]);

        $history = SubscriptionHistory::where('subscription_id', $sub->id)->first();
        $this->assertEquals('4 Months', $history->duration_added);
    }

    /**
     * 28. Manual SaaS rental payment recorded
     */
    public function test_28_manual_saas_rental_payment_recorded(): void
    {
        $sub = $this->service->createSubscription($this->tenantA, [
            'duration_type' => 'months',
            'duration_value' => 6,
            'amount' => 30000,
            'created_by' => $this->platformOwner->id,
        ]);

        $payment = $this->service->recordPayment($sub, [
            'amount' => 30000,
            'payment_date' => '2026-10-03',
            'payment_method' => 'bkash',
            'transaction_reference' => 'TRX-BKASH-99182',
            'notes' => 'Received via corporate bKash',
            'recorded_by' => $this->platformOwner->id,
        ]);

        $this->assertEquals(30000.0, (float) $payment->amount);
        $this->assertEquals('bkash', $payment->payment_method);
        $this->assertEquals('TRX-BKASH-99182', $payment->transaction_reference);
        $this->assertDatabaseHas('subscription_payments', [
            'subscription_id' => $sub->id,
            'amount' => 30000,
            'transaction_reference' => 'TRX-BKASH-99182',
        ]);
    }

    /**
     * 29. No duplicate scheduler expiry history (idempotency)
     */
    public function test_29_no_duplicate_scheduler_expiry_history(): void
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

        // First run
        $this->service->processAutomaticExpiries();
        $count1 = SubscriptionHistory::where('subscription_id', $sub->id)->where('action', 'expired')->count();
        $this->assertEquals(1, $count1);

        // Second run immediately after
        $this->service->processAutomaticExpiries();
        $count2 = SubscriptionHistory::where('subscription_id', $sub->id)->where('action', 'expired')->count();
        $this->assertEquals(1, $count2, 'Scheduler must not record duplicate expired history on subsequent runs');
    }

    /**
     * 30. Existing tenant data is preserved when SaaS subscription expires
     */
    public function test_30_existing_tenant_data_preserved_when_subscription_expires(): void
    {
        // Create customer under tenant A
        $customer = Customer::create([
            'tenant_id' => $this->tenantA->id,
            'customer_code' => 'CUST-0099',
            'full_name' => 'Arefin Shovo',
            'pppoe_username' => 'arefin_shovo',
            'phone' => '01799887766',
            'status' => 'active',
            'connection_type' => 'pppoe',
            'monthly_bill' => 800,
        ]);

        // Simulate subscription expiry
        $this->tenantA->update(['status' => 'expired']);

        // Assert customer record is completely intact and untouched
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'tenant_id' => $this->tenantA->id,
            'pppoe_username' => 'arefin_shovo',
            'status' => 'active', // PPPoE customer status must NOT be changed to disabled/disconnected by SaaS expiry
        ]);
    }
}
