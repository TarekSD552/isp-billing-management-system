<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PlatformUser;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use App\Services\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SaaSPlatformMasterDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected PlatformUser $platformOwner;

    protected Tenant $canonicalTenant;

    protected User $tenantUser;

    protected SubscriptionService $subscriptionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->subscriptionService = app(SubscriptionService::class);

        // Platform Super Owner
        $this->platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first()
            ?? PlatformUser::create([
                'name' => 'Platform Super Owner',
                'email' => 'owner@platform.rongdhonu.net',
                'password' => 'PlatformOwner2026!',
                'role' => 'super_owner',
                'status' => 'active',
            ]);

        // Canonical Tenant
        $this->canonicalTenant = Tenant::where('slug', 'rongdhonu')->first()
            ?? Tenant::create([
                'name' => 'Rongdhonu Net Default',
                'slug' => 'rongdhonu',
                'status' => 'active',
                'plan' => 'lifetime',
                'currency' => 'BDT',
                'timezone' => 'Asia/Dhaka',
            ]);

        // Regular ISP Tenant User
        $this->tenantUser = User::where('tenant_id', $this->canonicalTenant->id)->first()
            ?? User::create([
                'tenant_id' => $this->canonicalTenant->id,
                'name' => 'ISP Operator',
                'email' => 'operator@rongdhonu.net',
                'password' => 'Password123!',
                'user_type' => 'tenant_user',
                'status' => 'active',
            ]);
    }

    /**
     * Scenario 1: Platform dashboard loads for Platform Owner.
     */
    public function test_01_platform_dashboard_loads_for_platform_owner(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('platform.dashboard');
        $response->assertViewHas(['metrics', 'chartsData', 'recentActivities']);
    }

    /**
     * Scenario 2: Normal tenant user cannot access Platform dashboard.
     */
    public function test_02_normal_tenant_user_cannot_access_platform_dashboard(): void
    {
        $response = $this->actingAs($this->tenantUser, 'web')
            ->get(route('platform.dashboard'));

        // Guard platform.auth should redirect unauthenticated platform user to platform.login
        $response->assertRedirect(route('platform.login'));
    }

    /**
     * Scenario 3: Total ISP metric is accurate.
     */
    public function test_03_total_isp_metric_is_accurate(): void
    {
        $initialCount = Tenant::count();

        Tenant::create([
            'name' => 'Delta Fiber Test',
            'slug' => 'delta-fiber-test',
            'status' => 'active',
        ]);

        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertEquals($initialCount + 1, $metrics['total_tenants']);
    }

    /**
     * Scenario 4: Active ISP metric is accurate.
     */
    public function test_04_active_isp_metric_is_accurate(): void
    {
        $activeBefore = Tenant::where('status', 'active')->count();

        Tenant::create(['name' => 'Active ISP A', 'slug' => 'active-a', 'status' => 'active']);
        Tenant::create(['name' => 'Suspended ISP B', 'slug' => 'susp-b', 'status' => 'suspended']);

        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertEquals($activeBefore + 1, $metrics['active_tenants']);
    }

    /**
     * Scenario 5: Expired metric is accurate.
     */
    public function test_05_expired_metric_is_accurate(): void
    {
        $expiredBefore = Tenant::where('status', 'expired')->count();

        Tenant::create(['name' => 'Expired ISP C', 'slug' => 'exp-c', 'status' => 'expired']);

        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertEquals($expiredBefore + 1, $metrics['expired_tenants']);
    }

    /**
     * Scenario 6: Suspended metric is accurate.
     */
    public function test_06_suspended_metric_is_accurate(): void
    {
        $suspendedBefore = Tenant::where('status', 'suspended')->count();

        Tenant::create(['name' => 'Suspended ISP D', 'slug' => 'susp-d', 'status' => 'suspended']);

        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertEquals($suspendedBefore + 1, $metrics['suspended_tenants']);
    }

    /**
     * Scenario 7: Lifetime metric is accurate.
     */
    public function test_07_lifetime_metric_is_accurate(): void
    {
        $tenant = Tenant::create(['name' => 'Lifetime ISP E', 'slug' => 'life-e', 'status' => 'active', 'plan' => 'lifetime']);

        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_name' => 'Lifetime License',
            'status' => 'active',
            'duration_type' => 'lifetime',
            'starts_at' => now(),
            'amount' => 50000.00,
            'currency' => 'BDT',
        ]);

        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertGreaterThanOrEqual(1, $metrics['lifetime_tenants']);
    }

    /**
     * Scenario 8: Expiring Soon metric is accurate.
     */
    public function test_08_expiring_soon_is_accurate(): void
    {
        $tenant = Tenant::create(['name' => 'Expiring ISP F', 'slug' => 'exp-soon-f', 'status' => 'active']);

        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_name' => 'Monthly Tier',
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => now()->subDays(20),
            'expires_at' => now()->addDays(5),
            'amount' => 2000.00,
            'currency' => 'BDT',
        ]);

        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertGreaterThanOrEqual(1, $metrics['expiring_soon_7d']);
        $this->assertGreaterThanOrEqual(1, $metrics['expiring_soon_30d']);
    }

    /**
     * Scenario 9: SaaS revenue uses real rental payments.
     */
    public function test_09_saas_revenue_uses_real_rental_payments(): void
    {
        $tenant = Tenant::create(['name' => 'Rev Tenant G', 'slug' => 'rev-g', 'status' => 'active']);
        $initialRev = (float) SubscriptionPayment::sum('amount');

        SubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'amount' => 12500.00,
            'currency' => 'BDT',
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bkash',
            'transaction_reference' => 'TXN-REV-09',
        ]);

        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertEquals($initialRev + 12500.00, $metrics['total_revenue']);
    }

    /**
     * Scenario 10: Revenue does not double count.
     */
    public function test_10_revenue_does_not_double_count(): void
    {
        $tenant = Tenant::create(['name' => 'Rev Tenant H', 'slug' => 'rev-h', 'status' => 'active']);
        $initialTotal = (float) SubscriptionPayment::sum('amount');

        // Payment 1
        SubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'amount' => 5000.00,
            'currency' => 'BDT',
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank',
        ]);

        // Renewal with payment recorded
        $sub = Subscription::create([
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => now(),
            'expires_at' => now()->addMonth(),
            'amount' => 5000.00,
        ]);

        SubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $sub->id,
            'amount' => 3000.00,
            'currency' => 'BDT',
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertEquals($initialTotal + 8000.00, $metrics['total_revenue']);
    }

    /**
     * Scenario 11: Tenant search works.
     */
    public function test_11_tenant_search_works(): void
    {
        $target = Tenant::create([
            'name' => 'Unique Horizon Telecom',
            'slug' => 'unique-horizon',
            'owner_name' => 'Mr. Horizon Lead',
            'email' => 'horizon@telecom.local',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.index', ['search' => 'Horizon Lead']));

        $response->assertStatus(200);
        $response->assertSee('Unique Horizon Telecom');
    }

    /**
     * Scenario 12: Tenant filters work.
     */
    public function test_12_tenant_filters_work(): void
    {
        $susp = Tenant::create(['name' => 'Suspended Only ISP', 'slug' => 'susp-only', 'status' => 'suspended']);
        $act = Tenant::create(['name' => 'Active Only ISP', 'slug' => 'act-only', 'status' => 'active']);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.index', ['status' => 'suspended']));

        $response->assertStatus(200);
        $response->assertSee('Suspended Only ISP');
        $response->assertDontSee('Active Only ISP');
    }

    /**
     * Scenario 13: ISP details display correct tenant.
     */
    public function test_13_isp_details_display_correct_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'North Star Internet',
            'slug' => 'north-star',
            'owner_name' => 'Star Commander',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.show', $tenant));

        $response->assertStatus(200);
        $response->assertSee('North Star Internet');
        $response->assertSee('Star Commander');
        $response->assertSee('north-star');
    }

    /**
     * Scenario 14: Tenant operational summary counts are tenant-specific.
     */
    public function test_14_tenant_operational_summary_counts_are_tenant_specific(): void
    {
        $tenantA = Tenant::create(['name' => 'ISP Alpha', 'slug' => 'isp-alpha', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'ISP Beta', 'slug' => 'isp-beta', 'status' => 'active']);

        // Create 3 customers for tenantA
        Customer::create([
            'tenant_id' => $tenantA->id,
            'customer_code' => 'CUST-A1',
            'full_name' => 'Cust A1',
            'username' => 'cust_a1',
            'phone' => '01811111111',
            'status' => 'active',
        ]);
        Customer::create([
            'tenant_id' => $tenantA->id,
            'customer_code' => 'CUST-A2',
            'full_name' => 'Cust A2',
            'username' => 'cust_a2',
            'phone' => '01811111112',
            'status' => 'active',
        ]);
        Customer::create([
            'tenant_id' => $tenantA->id,
            'customer_code' => 'CUST-A3',
            'full_name' => 'Cust A3',
            'username' => 'cust_a3',
            'phone' => '01811111113',
            'status' => 'suspended',
        ]);

        // Create 1 customer for tenantB
        Customer::create([
            'tenant_id' => $tenantB->id,
            'customer_code' => 'CUST-B1',
            'full_name' => 'Cust B1',
            'username' => 'cust_b1',
            'phone' => '01822222222',
            'status' => 'active',
        ]);

        // Check show page for Tenant A
        $responseA = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.show', $tenantA));

        $responseA->assertStatus(200);
        $countsA = $responseA->viewData('operationalCounts');
        $this->assertEquals(3, $countsA['total_customers']);
        $this->assertEquals(2, $countsA['active_customers']);

        // Check show page for Tenant B
        $responseB = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.show', $tenantB));

        $responseB->assertStatus(200);
        $countsB = $responseB->viewData('operationalCounts');
        $this->assertEquals(1, $countsB['total_customers']);
        $this->assertEquals(1, $countsB['active_customers']);
    }

    /**
     * Scenario 15: Owner update works.
     */
    public function test_15_owner_update_works(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Gamma', 'slug' => 'isp-gamma', 'status' => 'active']);
        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Old Owner Name',
            'email' => 'old_owner@gamma.local',
            'phone' => '01700000000',
            'password' => 'Secret123!',
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.tenants.owner.update', $tenant), [
                'name' => 'Updated Owner Name',
                'username' => 'updated_gamma_owner',
                'email' => 'new_owner@gamma.local',
                'phone' => '01711223344',
            ]);

        $response->assertSessionHas('success');
        $owner->refresh();
        $this->assertEquals('Updated Owner Name', $owner->name);
        $this->assertEquals('updated_gamma_owner', $owner->username);
        $this->assertEquals('new_owner@gamma.local', $owner->email);
        $this->assertEquals('01711223344', $owner->phone);
    }

    /**
     * Scenario 16: Current owner password is never exposed.
     */
    public function test_16_current_owner_password_is_never_exposed(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Delta', 'slug' => 'isp-delta', 'status' => 'active']);
        $hashed = Hash::make('SuperConfidentialPass123!');
        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Delta Owner',
            'email' => 'delta_owner@delta.local',
            'password' => $hashed,
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.show', $tenant));

        $response->assertStatus(200);
        $response->assertDontSee('SuperConfidentialPass123!');
        $response->assertDontSee($hashed);
    }

    /**
     * Scenario 17: Secure owner password reset works.
     */
    public function test_17_secure_owner_password_reset_works(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Epsilon', 'slug' => 'isp-epsilon', 'status' => 'active']);
        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Epsilon Owner',
            'email' => 'epsilon_owner@epsilon.local',
            'password' => 'InitialPassword123!',
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        $newRawPass = 'NewlyResetPassword2026!';
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.tenants.owner.password', $tenant), [
                'password' => $newRawPass,
            ]);

        $response->assertSessionHas('success');
        $owner->refresh();
        $this->assertTrue(Hash::check($newRawPass, $owner->password));
        $this->assertTrue($owner->must_change_password);
    }

    /**
     * Scenario 18: Custom-month renewal still works.
     */
    public function test_18_custom_month_renewal_still_works(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Zeta', 'slug' => 'isp-zeta', 'status' => 'active']);
        $sub = Subscription::create([
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => now(),
            'expires_at' => now()->addMonth(),
            'amount' => 3000.00,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.subscriptions.renew', $sub), [
                'duration_type' => 'months',
                'duration_value' => 7, // Custom 7 months
                'start_mode' => 'auto',
                'amount' => 21000.00,
            ]);

        $response->assertSessionHas('success');
        $sub->refresh();
        $this->assertEquals(8, $sub->duration_value);
    }

    /**
     * Scenario 19: Custom years still work.
     */
    public function test_19_custom_years_still_work(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Eta', 'slug' => 'isp-eta', 'status' => 'active']);
        $sub = Subscription::create([
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => now(),
            'expires_at' => now()->addMonth(),
            'amount' => 3000.00,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.subscriptions.renew', $sub), [
                'duration_type' => 'years',
                'duration_value' => 2, // 2 Years
                'start_mode' => 'auto',
                'amount' => 50000.00,
            ]);

        $response->assertSessionHas('success');
        $sub->refresh();
        $this->assertEquals('years', $sub->duration_type);
        $this->assertEquals(2, $sub->duration_value);
    }

    /**
     * Scenario 20: Lifetime still works.
     */
    public function test_20_lifetime_still_works(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Theta', 'slug' => 'isp-theta', 'status' => 'active']);
        $sub = Subscription::create([
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => now(),
            'expires_at' => now()->addMonth(),
            'amount' => 3000.00,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.subscriptions.lifetime', $sub), [
                'amount' => 80000.00,
            ]);

        $response->assertSessionHas('success');
        $sub->refresh();
        $this->assertEquals('lifetime', $sub->duration_type);
        $this->assertNull($sub->expires_at);
        $this->assertTrue($sub->isLifetime());
    }

    /**
     * Scenario 21: Active renewal extends correctly from current expiry.
     */
    public function test_21_active_renewal_extends_correctly(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Iota', 'slug' => 'isp-iota', 'status' => 'active']);
        $startsAt = Carbon::now('Asia/Dhaka')->subMonth()->startOfDay();
        $expiresAt = Carbon::now('Asia/Dhaka')->addMonths(2)->startOfDay();

        $sub = Subscription::create([
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 3,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'amount' => 9000.00,
        ]);

        $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.subscriptions.renew', $sub), [
                'duration_type' => 'months',
                'duration_value' => 3,
                'start_mode' => 'auto',
                'amount' => 9000.00,
            ]);

        $sub->refresh();
        // Should extend 3 months from current future expiry
        $expectedDate = $expiresAt->copy()->addMonths(3)->toDateString();
        $this->assertEquals($expectedDate, $sub->expires_at->toDateString());
    }

    /**
     * Scenario 22: Expired renewal works correctly.
     */
    public function test_22_expired_renewal_works_correctly(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Kappa', 'slug' => 'isp-kappa', 'status' => 'expired']);
        $sub = Subscription::create([
            'tenant_id' => $tenant->id,
            'status' => 'expired',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => now()->subMonths(2),
            'expires_at' => now()->subMonth(),
            'amount' => 3000.00,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.subscriptions.renew', $sub), [
                'duration_type' => 'months',
                'duration_value' => 2,
                'start_mode' => 'now',
                'amount' => 6000.00,
            ]);

        $response->assertSessionHas('success');
        $sub->refresh();
        $this->assertEquals('active', $sub->status);
        $this->assertTrue($sub->expires_at->isFuture());
    }

    /**
     * Scenario 23: Subscription history remains correct.
     */
    public function test_23_subscription_history_remains_correct(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Lambda', 'slug' => 'isp-lambda', 'status' => 'active']);
        $sub = Subscription::create([
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => now(),
            'expires_at' => now()->addMonth(),
            'amount' => 3000.00,
        ]);

        $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.subscriptions.renew', $sub), [
                'duration_type' => 'months',
                'duration_value' => 3,
                'start_mode' => 'auto',
                'amount' => 9000.00,
                'notes' => 'Renewed for Q2 promotional rate',
            ]);

        $this->assertDatabaseHas('subscription_histories', [
            'tenant_id' => $tenant->id,
            'subscription_id' => $sub->id,
            'action' => 'extended',
            'notes' => 'Renewed for Q2 promotional rate',
        ]);
    }

    /**
     * Scenario 24: Rental payment recording works.
     */
    public function test_24_rental_payment_recording_works(): void
    {
        $tenant = Tenant::create(['name' => 'ISP Mu', 'slug' => 'isp-mu', 'status' => 'active']);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.revenue.payments.store'), [
                'tenant_id' => $tenant->id,
                'amount' => 15000.00,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'bkash',
                'transaction_reference' => 'BK-MU-999',
                'notes' => 'Quarterly prepayment',
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('subscription_payments', [
            'tenant_id' => $tenant->id,
            'amount' => 15000.00,
            'payment_method' => 'bkash',
            'transaction_reference' => 'BK-MU-999',
        ]);
    }

    /**
     * Scenario 25: Expiring Soon excludes Lifetime.
     */
    public function test_25_expiring_soon_excludes_lifetime(): void
    {
        $lifeTenant = Tenant::create(['name' => 'Lifetime Exclusive ISP', 'slug' => 'life-excl', 'status' => 'active']);
        Subscription::create([
            'tenant_id' => $lifeTenant->id,
            'status' => 'active',
            'duration_type' => 'lifetime',
            'starts_at' => now(),
            'expires_at' => null,
            'amount' => 50000.00,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.subscriptions.expiring', ['days' => 30]));

        $response->assertStatus(200);
        $response->assertDontSee('Lifetime Exclusive ISP');
    }

    /**
     * Scenario 26: Suspension blocks tenant access.
     */
    public function test_26_suspension_blocks_tenant_access(): void
    {
        $tenant = Tenant::create(['name' => 'Susp Block ISP', 'slug' => 'susp-block', 'status' => 'active']);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Susp User',
            'email' => 'user@susp.local',
            'password' => 'Pass123!',
            'status' => 'active',
        ]);

        // Platform owner suspends tenant
        $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.tenants.suspend', $tenant));

        $tenant->refresh();
        $this->assertEquals('suspended', $tenant->status);

        // Bind tenant to context so IdentifyTenant / EnsureTenantSubscriptionActive identifies it
        app(TenantContext::class)->set($tenant);

        // Requesting protected tenant route with this user should receive 403 error page
        $response = $this->actingAs($user, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(403);
    }

    /**
     * Scenario 27: Suspension does NOT disconnect PPPoE customers.
     */
    public function test_27_suspension_does_not_disconnect_pppoe_customers(): void
    {
        $tenant = Tenant::create(['name' => 'Preserved PPPoE ISP', 'slug' => 'pres-pppoe', 'status' => 'active']);
        $customer = Customer::create([
            'tenant_id' => $tenant->id,
            'customer_code' => 'CUST-PRES-1',
            'full_name' => 'Fiber Client One',
            'pppoe_username' => 'fiber_one',
            'phone' => '01700998877',
            'status' => 'active',
            'connection_type' => 'pppoe',
        ]);

        // Suspend tenant
        $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.tenants.suspend', $tenant));

        // Customer record in database remains strictly active and preserved
        $refreshedCustomer = Customer::withoutGlobalScopes()->find($customer->id);
        $this->assertNotNull($refreshedCustomer);
        $this->assertEquals('active', $refreshedCustomer->status);
        $this->assertEquals('fiber_one', $refreshedCustomer->pppoe_username);
    }

    /**
     * Scenario 28: Resume restores access when subscription valid.
     */
    public function test_28_resume_restores_access_when_subscription_valid(): void
    {
        $tenant = Tenant::create(['name' => 'Resume Test ISP', 'slug' => 'resume-isp', 'status' => 'suspended']);
        Subscription::create([
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 6,
            'starts_at' => now(),
            'expires_at' => now()->addMonths(6),
            'amount' => 18000.00,
        ]);

        // Platform owner activates tenant
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.tenants.activate', $tenant));

        $response->assertSessionHas('success');
        $tenant->refresh();
        $this->assertEquals('active', $tenant->status);
        $this->assertTrue($tenant->hasValidSubscription());
    }

    /**
     * Scenario 29: Platform settings remain separate from tenant settings.
     */
    public function test_29_platform_settings_remain_separate_from_tenant_settings(): void
    {
        // 1. Update platform settings
        $this->actingAs($this->platformOwner, 'platform')
            ->put(route('platform.settings.update'), [
                'platform_name' => 'Custom SaaS Brand Core',
                'support_email' => 'platform-super@domain.local',
                'default_currency' => 'BDT',
                'default_timezone' => 'Asia/Dhaka',
            ]);

        // 2. Verify platform setting has tenant_id = null
        $this->assertDatabaseHas('settings', [
            'tenant_id' => null,
            'key' => 'platform_name',
            'value' => 'Custom SaaS Brand Core',
        ]);

        // 3. Verify canonical tenant branding is not overwritten
        $tenantSetting = Setting::withoutGlobalScopes()
            ->where('tenant_id', $this->canonicalTenant->id)
            ->where('key', 'isp_name')
            ->first();

        if ($tenantSetting) {
            $this->assertNotEquals('Custom SaaS Brand Core', $tenantSetting->value);
        }
    }

    /**
     * Scenario 30: Tenant A cannot access Platform pages.
     */
    public function test_30_tenant_a_cannot_access_platform_pages(): void
    {
        $response = $this->actingAs($this->tenantUser, 'web')
            ->get(route('platform.revenue.index'));

        // Guard rejects non-platform user
        $response->assertRedirect(route('platform.login'));
    }

    /**
     * Scenario 31: Tenant A cannot access Tenant B through Platform endpoints.
     */
    public function test_31_tenant_a_cannot_access_tenant_b_through_platform_endpoints(): void
    {
        $tenantB = Tenant::create(['name' => 'Tenant Bravo', 'slug' => 'bravo', 'status' => 'active']);

        $response = $this->actingAs($this->tenantUser, 'web')
            ->get(route('platform.tenants.show', $tenantB));

        $response->assertRedirect(route('platform.login'));
    }

    /**
     * Scenario 32: Phase 4 new ISP provisioning still works.
     */
    public function test_32_phase4_new_isp_provisioning_still_works(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.tenants.store'), [
                'name' => 'Provisioning Integrity ISP',
                'slug' => 'prov-integrity',
                'owner_name' => 'Integrity Owner',
                'owner_email' => 'owner@integrity.local',
                'owner_phone' => '01900112233',
                'status' => 'active',
                'plan' => 'standard',
            ]);

        $response->assertSessionHas('success');
        $response->assertSessionHas('owner_credentials');
        $this->assertDatabaseHas('tenants', ['slug' => 'prov-integrity']);
        $this->assertDatabaseHas('users', ['email' => 'owner@integrity.local']);
    }

    /**
     * Scenario 33: Existing Rongdhonu.net remains intact.
     */
    public function test_33_existing_rongdhonu_remains_intact(): void
    {
        $rongdhonu = Tenant::where('slug', 'rongdhonu')->first();
        $this->assertNotNull($rongdhonu);
        $this->assertEquals('active', $rongdhonu->status);
    }

    /**
     * Scenario 34: No fake production metrics or data.
     */
    public function test_34_no_fake_production_metrics_or_data(): void
    {
        // When there are no payments for a new tenant, revenue is exactly 0.00
        $freshTenant = Tenant::create(['name' => 'Zero Rev ISP', 'slug' => 'zero-rev', 'status' => 'active']);
        $this->assertEquals(0.00, (float) $freshTenant->subscriptionPayments()->sum('amount'));

        // Total platform revenue matches database sum exactly
        $dbSum = (float) SubscriptionPayment::sum('amount');
        $metrics = $this->subscriptionService->getPlatformMetrics();
        $this->assertEquals($dbSum, $metrics['total_revenue']);
    }
}
