<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSubscriptionSubmenuRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected PlatformUser $platformOwner;

    protected Tenant $tenant;

    protected User $tenantUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first()
            ?? PlatformUser::create([
                'name' => 'Platform Super Owner',
                'username' => 'RongdhonuSaas',
                'email' => 'owner@platform.rongdhonu.net',
                'password' => bcrypt('SaaS@2026#Master'),
                'role' => 'super_owner',
                'status' => 'active',
            ]);

        $this->tenant = Tenant::first() ?? Tenant::create([
            'name' => 'Test Broadband Network',
            'slug' => 'test-broadband',
            'status' => 'active',
            'plan' => 'standard',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
        ]);

        $this->tenantUser = User::where('tenant_id', $this->tenant->id)->first() ?? User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Tenant Operator',
            'username' => 'tenant_operator',
            'email' => 'operator@testbroadband.test',
            'password' => bcrypt('password'),
            'user_type' => 'tenant_user',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    /**
     * Test 1: Subscription model latestPayment relationship resolves correctly and supports eager loading.
     */
    public function test_subscription_latest_payment_relationship_resolves_most_recent_payment(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Pro ISP Plan',
            'slug' => 'pro-isp-plan',
            'price' => 5000,
            'duration_value' => 1,
            'duration_type' => 'month',
            'is_active' => true,
        ]);

        $subscription = Subscription::create([
            'tenant_id' => $this->tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'price' => 5000,
            'starts_at' => Carbon::now()->subMonths(2),
            'expires_at' => Carbon::now()->addMonth(),
        ]);

        $this->assertNull($subscription->latestPayment);

        $olderPayment = SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'tenant_id' => $this->tenant->id,
            'amount' => 5000,
            'payment_date' => Carbon::now()->subMonth()->toDateString(),
            'payment_method' => 'bkash',
            'transaction_reference' => 'TRX-OLD-101',
            'created_at' => Carbon::now()->subMonth(),
        ]);

        $newerPayment = SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'tenant_id' => $this->tenant->id,
            'amount' => 5000,
            'payment_date' => Carbon::now()->toDateString(),
            'payment_method' => 'bank',
            'transaction_reference' => 'TRX-NEW-202',
            'created_at' => Carbon::now(),
        ]);

        $loaded = Subscription::with('latestPayment')->find($subscription->id);

        $this->assertNotNull($loaded->latestPayment);
        $this->assertEquals($newerPayment->id, $loaded->latestPayment->id);
        $this->assertEquals('TRX-NEW-202', $loaded->latestPayment->transaction_reference);
    }

    /**
     * Test 2: SubscriptionPlan model formattedDuration outputs accurate labels for all durations.
     */
    public function test_subscription_plan_formatted_duration_handles_lifetime_and_periods(): void
    {
        $lifetimePlan = new SubscriptionPlan([
            'name' => 'Enterprise Lifetime',
            'duration_value' => null,
            'duration_type' => 'lifetime',
        ]);
        $this->assertTrue($lifetimePlan->isLifetime());
        $this->assertEquals('Lifetime', $lifetimePlan->formattedDuration());

        $oneYearPlan = new SubscriptionPlan([
            'name' => 'Annual Starter',
            'duration_value' => 1,
            'duration_type' => 'year',
        ]);
        $this->assertFalse($oneYearPlan->isLifetime());
        $this->assertEquals('1 Year', $oneYearPlan->formattedDuration());

        $twoYearsPlan = new SubscriptionPlan([
            'name' => 'Bi-Annual Pro',
            'duration_value' => 2,
            'duration_type' => 'year',
        ]);
        $this->assertEquals('2 Years', $twoYearsPlan->formattedDuration());

        $sixMonthsPlan = new SubscriptionPlan([
            'name' => 'Semi-Annual',
            'duration_value' => 6,
            'duration_type' => 'month',
        ]);
        $this->assertEquals('6 Months', $sixMonthsPlan->formattedDuration());

        $oneMonthPlan = new SubscriptionPlan([
            'name' => 'Single Month',
            'duration_value' => 1,
            'duration_type' => 'month',
        ]);
        $this->assertEquals('1 Month', $oneMonthPlan->formattedDuration());

        $fourteenDaysPlan = new SubscriptionPlan([
            'name' => 'Trial Period',
            'duration_value' => 14,
            'duration_type' => 'day',
        ]);
        $this->assertEquals('14 Days', $fourteenDaysPlan->formattedDuration());

        $oneDayPlan = new SubscriptionPlan([
            'name' => 'Daily Pass',
            'duration_value' => 1,
            'duration_type' => 'day',
        ]);
        $this->assertEquals('1 Day', $oneDayPlan->formattedDuration());
    }

    /**
     * Test 3: GET /platform/subscriptions returns HTTP 200 and renders subscriptions without 500 error.
     */
    public function test_platform_subscriptions_index_page_returns_http_200(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.subscriptions.index'));

        $response->assertStatus(200);
        $response->assertViewIs('platform.subscriptions.index');
        $response->assertSee('Subscriptions');
    }

    /**
     * Test 4: GET /platform/subscriptions/expiring returns HTTP 200.
     */
    public function test_platform_subscriptions_expiring_page_returns_http_200(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.subscriptions.expiring'));

        $response->assertStatus(200);
        $response->assertViewIs('platform.subscriptions.expiring');
    }

    /**
     * Test 5: GET /platform/subscriptions/history returns HTTP 200.
     */
    public function test_platform_subscriptions_history_page_returns_http_200(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.subscriptions.history'));

        $response->assertStatus(200);
        $response->assertViewIs('platform.subscriptions.history');
    }

    /**
     * Test 6: GET /platform/plans returns HTTP 200 and renders plan cards with formattedDuration.
     */
    public function test_platform_plans_index_page_returns_http_200(): void
    {
        SubscriptionPlan::create([
            'name' => 'Custom Tier',
            'slug' => 'custom-tier',
            'price' => 3000,
            'duration_value' => 3,
            'duration_type' => 'month',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.plans.index'));

        $response->assertStatus(200);
        $response->assertViewIs('platform.plans.index');
        $response->assertSee('Reusable Plan Templates');
        $response->assertSee('3 Months');
    }

    /**
     * Test 7: Unauthorized guest cannot access platform subscription routes.
     */
    public function test_unauthorized_guest_is_redirected_from_platform_subscription_routes(): void
    {
        $this->get(route('platform.subscriptions.index'))->assertRedirect(route('platform.login'));
        $this->get(route('platform.plans.index'))->assertRedirect(route('platform.login'));
    }

    /**
     * Test 8: Tenant operator cannot access platform subscription routes.
     */
    public function test_tenant_user_cannot_access_platform_subscription_routes(): void
    {
        $this->actingAs($this->tenantUser)
            ->get(route('platform.subscriptions.index'))
            ->assertRedirect(route('platform.login'));

        $this->actingAs($this->tenantUser)
            ->get(route('platform.plans.index'))
            ->assertRedirect(route('platform.login'));
    }
}
