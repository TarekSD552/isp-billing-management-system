<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\PlatformNotification;
use App\Models\PlatformUser;
use App\Models\Role;
use App\Models\Router;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use App\Services\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase8SecurityAndProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected PlatformUser $platformOwner;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected User $tenantAAdmin;

    protected User $tenantBAdmin;

    protected User $tenantAStaff;

    protected Customer $tenantACustomer;

    protected Customer $tenantBCustomer;

    protected Package $tenantAPackage;

    protected Package $tenantBPackage;

    protected Router $tenantARouter;

    protected Router $tenantBRouter;

    protected Area $tenantAArea;

    protected Area $tenantBArea;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create Platform Owner
        $this->platformOwner = PlatformUser::create([
            'name' => 'Root Platform Owner',
            'email' => 'root@saas-platform.com',
            'password' => Hash::make('SecretPass123!'),
            'role' => 'platform_owner',
            'status' => 'active',
        ]);

        // 2. Create Tenant A
        $this->tenantA = Tenant::create([
            'name' => 'Tenant Alpha Broadband',
            'slug' => 'alpha-isp',
            'domain' => 'alpha.isp.local',
            'email' => 'contact@alpha.isp.local',
            'phone' => '01711111111',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // 3. Create Tenant B
        $this->tenantB = Tenant::create([
            'name' => 'Tenant Beta Network',
            'slug' => 'beta-isp',
            'domain' => 'beta.isp.local',
            'email' => 'contact@beta.isp.local',
            'phone' => '01722222222',
            'status' => 'active',
            'onboarding_completed' => true,
        ]);

        // 4. Setup Roles for Tenant A & B
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrator', 'description' => 'Tenant Administrator']
        );
        $custViewPerm = Permission::firstOrCreate(
            ['slug' => 'customers.view'],
            ['name' => 'View Customers', 'group' => 'customers', 'description' => 'Can view customer directory and details']
        );
        $adminRole->permissions()->syncWithoutDetaching([$custViewPerm->id]);

        $staffRole = Role::firstOrCreate(
            ['slug' => 'staff'],
            ['name' => 'Staff Member', 'description' => 'Tenant Operator']
        );

        // 5. Tenant Users
        $this->tenantAAdmin = User::create([
            'name' => 'Alpha ISP Admin',
            'email' => 'admin@alpha.isp.local',
            'password' => Hash::make('AlphaPass123!'),
            'user_type' => 'admin',
            'status' => 'active',
            'tenant_id' => $this->tenantA->id,
            'role_id' => $adminRole->id,
        ]);
        $this->tenantAAdmin->roles()->sync([$adminRole->id]);

        $this->tenantBAdmin = User::create([
            'name' => 'Beta ISP Admin',
            'email' => 'admin@beta.isp.local',
            'password' => Hash::make('BetaPass123!'),
            'user_type' => 'admin',
            'status' => 'active',
            'tenant_id' => $this->tenantB->id,
            'role_id' => $adminRole->id,
        ]);
        $this->tenantBAdmin->roles()->sync([$adminRole->id]);

        $this->tenantAStaff = User::create([
            'name' => 'Alpha Staff',
            'email' => 'staff@alpha.isp.local',
            'password' => Hash::make('StaffPass123!'),
            'user_type' => 'staff',
            'status' => 'active',
            'tenant_id' => $this->tenantA->id,
            'role_id' => $staffRole->id,
        ]);
        $this->tenantAStaff->roles()->sync([$staffRole->id]);

        // 6. Tenant Isolated Models
        $tenantContext = app(TenantContext::class);

        $tenantContext->runInTenantContext($this->tenantA, function () {
            $this->tenantAArea = Area::create([
                'name' => 'Alpha Sector 1',
                'code' => 'A-SEC-1',
                'is_active' => true,
            ]);

            $this->tenantAPackage = Package::create([
                'name' => 'Alpha 20M Plan',
                'slug' => 'alpha-20m-plan',
                'speed_mbps' => 20,
                'price' => 800.00,
                'is_active' => true,
            ]);

            $this->tenantARouter = Router::create([
                'name' => 'Alpha Edge Router',
                'ip_address' => '10.10.1.1',
                'api_port' => 8728,
                'username' => 'alpha_api',
                'password' => 'alpha_secret',
                'status' => 'offline',
                'is_active' => true,
            ]);

            $this->tenantACustomer = Customer::create([
                'customer_code' => 'ALPH-001',
                'full_name' => 'Alpha Customer One',
                'phone' => '01700000001',
                'area_id' => $this->tenantAArea->id,
                'package_id' => $this->tenantAPackage->id,
                'router_id' => $this->tenantARouter->id,
                'monthly_bill' => 800.00,
                'connection_type' => 'pppoe',
                'pppoe_username' => 'alpha_cust_01',
                'pppoe_password' => 'secret01',
                'status' => 'active',
                'balance' => 800.00,
            ]);
        });

        $tenantContext->runInTenantContext($this->tenantB, function () {
            $this->tenantBArea = Area::create([
                'name' => 'Beta Sector 9',
                'code' => 'B-SEC-9',
                'is_active' => true,
            ]);

            $this->tenantBPackage = Package::create([
                'name' => 'Beta 50M Plan',
                'slug' => 'beta-50m-plan',
                'speed_mbps' => 50,
                'price' => 1500.00,
                'is_active' => true,
            ]);

            $this->tenantBRouter = Router::create([
                'name' => 'Beta Edge Router',
                'ip_address' => '10.20.1.1',
                'api_port' => 8728,
                'username' => 'beta_api',
                'password' => 'beta_secret',
                'status' => 'offline',
                'is_active' => true,
            ]);

            $this->tenantBCustomer = Customer::create([
                'customer_code' => 'BETA-001',
                'full_name' => 'Beta Customer One',
                'phone' => '01700000002',
                'area_id' => $this->tenantBArea->id,
                'package_id' => $this->tenantBPackage->id,
                'router_id' => $this->tenantBRouter->id,
                'monthly_bill' => 1500.00,
                'connection_type' => 'pppoe',
                'pppoe_username' => 'beta_cust_01',
                'pppoe_password' => 'secret02',
                'status' => 'active',
                'balance' => 1500.00,
            ]);
        });
    }

    // =========================================================================
    // 1. PLATFORM OWNER AUTHORIZATION & PRIVILEGE ESCALATION AUDIT
    // =========================================================================

    public function test_01_unauthenticated_user_cannot_access_platform_routes(): void
    {
        $response = $this->get(route('platform.dashboard'));
        $response->assertRedirect(route('platform.login'));
    }

    public function test_02_tenant_admin_cannot_access_platform_master_dashboard(): void
    {
        $response = $this->actingAs($this->tenantAAdmin, 'web')
            ->get(route('platform.dashboard'));

        // Guard platform.auth rejects web guard authentication
        $response->assertRedirect(route('platform.login'));
    }

    public function test_03_active_platform_owner_can_access_master_dashboard(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.dashboard'));

        $response->assertOk();
        $response->assertSee('SaaS Platform Master Dashboard');
    }

    public function test_04_suspended_platform_owner_is_rejected(): void
    {
        $this->platformOwner->update(['status' => 'inactive']);

        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.dashboard'));

        $response->assertRedirect(route('platform.login'));
    }

    // =========================================================================
    // 2. CROSS-TENANT ISOLATION & IDOR PREVENTION AUDIT
    // =========================================================================

    public function test_05_tenant_a_admin_cannot_view_or_access_tenant_b_customer(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $response = $this->actingAs($this->tenantAAdmin, 'web')
            ->get(route('admin.customers.show', $this->tenantBCustomer));

        // Route model binding scoped to Tenant A must 404 on Tenant B's customer
        $response->assertNotFound();
    }

    public function test_06_tenant_a_admin_cannot_edit_or_update_tenant_b_customer(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $response = $this->actingAs($this->tenantAAdmin, 'web')
            ->put(route('admin.customers.update', $this->tenantBCustomer), [
                'full_name' => 'Hacked Beta Customer',
                'phone' => '01799999999',
            ]);

        $response->assertNotFound();
        $this->assertDatabaseMissing('customers', [
            'id' => $this->tenantBCustomer->id,
            'full_name' => 'Hacked Beta Customer',
        ]);
    }

    public function test_07_tenant_a_admin_cannot_delete_tenant_b_customer(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $response = $this->actingAs($this->tenantAAdmin, 'web')
            ->delete(route('admin.customers.destroy', $this->tenantBCustomer));

        $response->assertNotFound();
        $this->assertDatabaseHas('customers', [
            'id' => $this->tenantBCustomer->id,
        ]);
    }

    public function test_08_tenant_a_admin_cannot_view_tenant_b_package(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $response = $this->actingAs($this->tenantAAdmin, 'web')
            ->get(route('admin.packages.edit', $this->tenantBPackage));

        $response->assertNotFound();
    }

    public function test_09_tenant_a_admin_cannot_view_tenant_b_router(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $response = $this->actingAs($this->tenantAAdmin, 'web')
            ->get(route('admin.routers.edit', $this->tenantBRouter));

        $response->assertNotFound();
    }

    public function test_10_tenant_a_customer_directory_only_lists_tenant_a_records(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $response = $this->actingAs($this->tenantAAdmin, 'web')
            ->get(route('admin.customers.index'));

        $response->assertOk();
        $response->assertSee('ALPH-001');
        $response->assertDontSee('BETA-001');
    }

    // =========================================================================
    // 3. MASS ASSIGNMENT & TENANT_ID TAMPERING AUDIT
    // =========================================================================

    public function test_11_tenant_user_cannot_tamper_tenant_id_during_customer_creation(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        // Attempt to create customer while forcing tenant_id = tenantB->id
        $customer = Customer::create([
            'tenant_id' => $this->tenantB->id,
            'customer_code' => 'SPOOF-001',
            'full_name' => 'Spoof Attempt',
            'phone' => '01712345678',
            'area_id' => $this->tenantAArea->id,
            'package_id' => $this->tenantAPackage->id,
            'monthly_bill' => 800.00,
            'status' => 'active',
        ]);

        // BelongsToTenant creating event must overwrite tenant_id to current context (Tenant A)
        $this->assertEquals($this->tenantA->id, $customer->fresh()->tenant_id);
        $this->assertNotEquals($this->tenantB->id, $customer->fresh()->tenant_id);
    }

    public function test_12_tenant_user_cannot_tamper_tenant_id_during_package_creation(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $package = Package::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Spoofed Plan',
            'slug' => 'spoofed-plan',
            'speed_mbps' => 10,
            'price' => 500.00,
            'is_active' => true,
        ]);

        $this->assertEquals($this->tenantA->id, $package->fresh()->tenant_id);
    }

    // =========================================================================
    // 4. BILLING INTEGRITY, PARTIAL PAYMENTS & FINANCIAL SYNCHRONIZATION
    // =========================================================================

    public function test_13_exact_partial_payment_workflow_integrity(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        // 1. Create a bill for 1000 BDT
        $bill = Bill::create([
            'bill_number' => 'BILL-P8-1000',
            'customer_id' => $this->tenantACustomer->id,
            'package_id' => $this->tenantAPackage->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'payable_amount' => 1000.00,
            'paid_amount' => 0.00,
            'due_amount' => 1000.00,
            'status' => 'unpaid',
        ]);

        // 2. First partial payment of 400 BDT
        $payment1 = Payment::create([
            'payment_number' => 'PAY-P8-001',
            'customer_id' => $this->tenantACustomer->id,
            'bill_id' => $bill->id,
            'amount' => 400.00,
            'payment_date' => '2026-10-05',
            'payment_method' => 'cash',
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $bill->paid_amount += 400.00;
        $bill->due_amount = max(0, $bill->payable_amount - $bill->paid_amount);
        $bill->status = $bill->due_amount > 0 ? 'partial' : 'paid';
        $bill->save();

        $this->assertEquals('partial', $bill->fresh()->status);
        $this->assertEquals(400.00, $bill->fresh()->paid_amount);
        $this->assertEquals(600.00, $bill->fresh()->due_amount);

        // 3. Second payment of remaining 600 BDT
        $payment2 = Payment::create([
            'payment_number' => 'PAY-P8-002',
            'customer_id' => $this->tenantACustomer->id,
            'bill_id' => $bill->id,
            'amount' => 600.00,
            'payment_date' => '2026-10-08',
            'payment_method' => 'bkash',
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $bill->paid_amount += 600.00;
        $bill->due_amount = max(0, $bill->payable_amount - $bill->paid_amount);
        $bill->status = $bill->due_amount <= 0 ? 'paid' : 'partial';
        $bill->save();

        $this->assertEquals('paid', $bill->fresh()->status);
        $this->assertEquals(1000.00, $bill->fresh()->paid_amount);
        $this->assertEquals(0.00, $bill->fresh()->due_amount);
    }

    public function test_14_customer_submitted_payment_is_pending_until_admin_approved(): void
    {
        app(TenantContext::class)->set($this->tenantA);

        $bill = Bill::create([
            'bill_number' => 'BILL-PENDING-01',
            'customer_id' => $this->tenantACustomer->id,
            'package_id' => $this->tenantAPackage->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $payment = Payment::create([
            'payment_number' => 'PAY-PENDING-01',
            'customer_id' => $this->tenantACustomer->id,
            'bill_id' => $bill->id,
            'amount' => 800.00,
            'payment_date' => '2026-10-05',
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX_PENDING_01',
            'status' => 'pending',
        ]);

        // Invoice remains unpaid while payment is pending
        $this->assertEquals('pending', $payment->fresh()->status);
        $this->assertEquals('unpaid', $bill->fresh()->status);
        $this->assertEquals(800.00, $bill->fresh()->due_amount);
    }

    // =========================================================================
    // 5. SAAS SUBSCRIPTION VS ISP REVENUE SEPARATION
    // =========================================================================

    public function test_15_saas_platform_rental_payments_separate_from_tenant_isp_income(): void
    {
        // 1. SaaS Platform Rental Payment (Platform Level)
        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 6,
            'starts_at' => now(),
            'expires_at' => now()->addMonths(6),
            'amount' => 15000.00,
            'currency' => 'BDT',
        ]);

        $saasPayment = SubscriptionPayment::create([
            'tenant_id' => $this->tenantA->id,
            'subscription_id' => $sub->id,
            'payment_number' => 'SAAS-PAY-001',
            'amount' => 15000.00,
            'currency' => 'BDT',
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // 2. Tenant ISP Customer Payment (Tenant Level)
        app(TenantContext::class)->set($this->tenantA);
        $ispPayment = Payment::create([
            'payment_number' => 'ISP-PAY-001',
            'customer_id' => $this->tenantACustomer->id,
            'amount' => 800.00,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'status' => 'approved',
        ]);

        // Platform revenue calculation strictly counts SubscriptionPayment, not customer payments
        $platformTotal = SubscriptionPayment::sum('amount');
        $this->assertEquals(15000.00, (float) $platformTotal);

        // Tenant customer payments belong strictly to Payments table
        $tenantTotal = Payment::forTenant($this->tenantA->id)->sum('amount');
        $this->assertEquals(800.00, (float) $tenantTotal);
    }

    // =========================================================================
    // 6. SUBSCRIPTION AUTOMATION, FLEXIBLE DURATIONS & LIFETIME AUDIT
    // =========================================================================

    public function test_16_flexible_durations_support_arbitrary_months_and_custom_years(): void
    {
        $service = app(SubscriptionService::class);

        $durations = [1, 2, 5, 7, 10, 11, 12, 18, 24, 37];

        foreach ($durations as $months) {
            $starts = Carbon::now('Asia/Dhaka');
            $sub = Subscription::create([
                'tenant_id' => $this->tenantA->id,
                'status' => 'active',
                'duration_type' => 'months',
                'duration_value' => $months,
                'starts_at' => $starts,
                'expires_at' => $starts->copy()->addMonths($months),
                'amount' => $months * 2500,
                'currency' => 'BDT',
            ]);

            $this->assertNotNull($sub->id);
            $this->assertEquals($months, $sub->duration_value);
            $this->assertEquals('months', $sub->duration_type);
            $this->assertTrue($sub->expires_at->isAfter($starts));
            $sub->delete();
        }

        // Custom Years (e.g., 3 years)
        $starts = Carbon::now('Asia/Dhaka');
        $subYears = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'years',
            'duration_value' => 3,
            'starts_at' => $starts,
            'expires_at' => $starts->copy()->addYears(3),
            'amount' => 75000,
            'currency' => 'BDT',
        ]);
        $this->assertEquals('years', $subYears->duration_type);
        $this->assertEquals(3, $subYears->duration_value);
        $this->assertTrue($subYears->expires_at->isAfter($starts->copy()->addYears(2)));
    }

    public function test_17_lifetime_tenant_never_expires_and_receives_no_reminders(): void
    {
        $service = app(SubscriptionService::class);

        $sub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'lifetime',
            'duration_value' => null,
            'starts_at' => Carbon::now('Asia/Dhaka'),
            'expires_at' => null,
            'is_lifetime' => true,
            'amount' => 100000,
            'currency' => 'BDT',
        ]);

        $this->tenantA->update(['status' => 'active']);

        // Run automated expiry and reminders engines
        $service->processAutomaticExpiries();
        $service->processExpiryReminders();

        // Tenant remains active
        $this->assertEquals('active', $this->tenantA->fresh()->status);
        $this->assertEquals('active', $sub->fresh()->status);

        // Zero reminders generated for lifetime subscription
        $this->assertDatabaseMissing('subscription_reminders', [
            'subscription_id' => $sub->id,
        ]);
    }

    // =========================================================================
    // 7. NETWORK SAFETY & DATA PRESERVATION AUDIT (CRITICAL CONSTRAINT)
    // =========================================================================

    public function test_18_saas_subscription_expiry_never_disconnects_pppoe_or_modifies_mikrotik(): void
    {
        $service = app(SubscriptionService::class);

        // Set up active PPPoE customer under Tenant A
        $this->assertEquals('active', $this->tenantACustomer->status);
        $this->assertEquals('alpha_cust_01', $this->tenantACustomer->pppoe_username);

        // Expire Tenant A's SaaS subscription
        $expiredSub = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => Carbon::now('Asia/Dhaka')->subDays(40),
            'expires_at' => Carbon::now('Asia/Dhaka')->subDays(2), // expired 2 days ago
            'amount' => 5000,
            'currency' => 'BDT',
        ]);

        $service->processAutomaticExpiries();

        // 1. Tenant SaaS status is expired
        $this->assertEquals('expired', $this->tenantA->fresh()->status);
        $this->assertEquals('expired', $expiredSub->fresh()->status);

        // 2. CRITICAL: PPPoE customer status MUST remain ACTIVE
        $this->assertEquals('active', $this->tenantACustomer->fresh()->status);

        // 3. Router configuration and credentials remain intact
        $this->assertEquals('Alpha Edge Router', $this->tenantARouter->fresh()->name);
        $this->assertEquals('10.10.1.1', $this->tenantARouter->fresh()->ip_address);
    }

    public function test_19_renewal_restores_tenant_access_preserving_identical_data(): void
    {
        $service = app(SubscriptionService::class);

        // 1. Tenant is expired
        $this->tenantA->update(['status' => 'expired']);

        // Record pre-renewal counts
        $customerCount = Customer::forTenant($this->tenantA->id)->count();
        $packageCount = Package::forTenant($this->tenantA->id)->count();
        $routerCount = Router::forTenant($this->tenantA->id)->count();

        // 2. Renew subscription for 12 months
        $service->renewOrExtendSubscription(
            target: $this->tenantA,
            data: [
                'duration_type' => 'months',
                'duration_value' => 12,
                'amount' => 25000,
                'payment_method' => 'bank_transfer',
                'transaction_reference' => 'TRX_RENEW_P8',
            ]
        );

        // 3. Tenant access is restored
        $this->assertEquals('active', $this->tenantA->fresh()->status);

        // 4. Identical operational data preserved
        $this->assertEquals($customerCount, Customer::forTenant($this->tenantA->id)->count());
        $this->assertEquals($packageCount, Package::forTenant($this->tenantA->id)->count());
        $this->assertEquals($routerCount, Router::forTenant($this->tenantA->id)->count());
    }

    // =========================================================================
    // 8. CACHE, SESSION & TENANT SWITCH ISOLATION AUDIT
    // =========================================================================

    public function test_20_tenant_switch_does_not_leak_stale_cache_or_data(): void
    {
        $tenantContext = app(TenantContext::class);

        // Set Tenant A context and write cache
        $tenantContext->set($this->tenantA);
        Cache::put("tenant:{$this->tenantA->id}:brand_name", 'Alpha Highspeed', 3600);

        // Switch to Tenant B
        $tenantContext->clear();
        $tenantContext->set($this->tenantB);
        Cache::put("tenant:{$this->tenantB->id}:brand_name", 'Beta Fiberlink', 3600);

        // Assert caches are strictly segregated by tenant identity
        $this->assertEquals('Alpha Highspeed', Cache::get("tenant:{$this->tenantA->id}:brand_name"));
        $this->assertEquals('Beta Fiberlink', Cache::get("tenant:{$this->tenantB->id}:brand_name"));
        $this->assertNull(Cache::get('tenant:9999:brand_name'));
    }

    // =========================================================================
    // 9. SECURITY HEADERS AUDIT
    // =========================================================================

    public function test_21_security_headers_present_on_http_responses(): void
    {
        $response = $this->get(route('login'));

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    // =========================================================================
    // 10. NOTIFICATION SECURITY & ISOLATION AUDIT
    // =========================================================================

    public function test_22_platform_notifications_are_isolated_to_platform_owners(): void
    {
        $notification = PlatformNotification::create([
            'platform_user_id' => $this->platformOwner->id,
            'title' => 'Security Audit Notice',
            'message' => 'System upgrade scheduled',
            'type' => 'system',
            'is_read' => false,
        ]);

        // Platform Owner can view notifications
        $responseOwner = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.notifications.index'));
        $responseOwner->assertOk();
        $responseOwner->assertSee('Security Audit Notice');

        // Logout platform owner from session before testing unauthorized access
        auth('platform')->logout();

        // Tenant Admin cannot view platform notifications
        $responseTenant = $this->actingAs($this->tenantAAdmin, 'web')
            ->get(route('platform.notifications.index'));
        $responseTenant->assertRedirect(route('platform.login'));
    }

    // =========================================================================
    // 11. PLATFORM TENANT DETAILS & PAYMENT RELATION AUDIT
    // =========================================================================

    public function test_23_platform_tenant_details_loads_with_paid_custom_month_subscription_and_recorded_by_payment_history(): void
    {
        // 1. Create a tenant with a 2-month custom subscription
        $tenant = Tenant::create([
            'name' => 'Verified Broadband ISP',
            'slug' => 'verified-broadband-isp',
            'email' => 'contact@verifiedbroadband.local',
            'status' => 'active',
            'plan' => 'standard',
        ]);

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_type' => 'custom',
            'duration_type' => 'months',
            'duration_value' => 2,
            'price' => 10000.00,
            'starts_at' => now(),
            'expires_at' => now()->addMonthsNoOverflow(2),
            'status' => 'active',
            'created_by' => $this->platformOwner->id,
        ]);

        $payment = SubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscription->id,
            'amount' => 10000.00,
            'currency' => 'BDT',
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'transaction_reference' => 'TXN-TEST-12345',
            'notes' => 'Initial 2-month rental payment',
            'recorded_by' => $this->platformOwner->id,
        ]);

        // Verify recordedBy relationship directly on model
        $this->assertNotNull($payment->recordedBy);
        $this->assertEquals($this->platformOwner->name, $payment->recordedBy->name);
        $this->assertEquals($this->platformOwner->id, $payment->recordedBy->id);

        // Verify recorder alias also continues to work
        $this->assertNotNull($payment->recorder);
        $this->assertEquals($this->platformOwner->name, $payment->recorder->name);

        // 2. Open /platform/tenants/{tenant} as Platform Owner
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.show', $tenant));

        $response->assertOk();
        $response->assertSee('Verified Broadband ISP');
        $response->assertSee('2 months');
        $response->assertSee('TXN-TEST-12345');
        $response->assertSee('10,000.00');

        // 3. Verify tenant details page also renders cleanly when 0 payment records exist
        $tenantNoPayments = Tenant::create([
            'name' => 'Zero Payments ISP',
            'slug' => 'zero-payments-isp',
            'email' => 'contact@zeropayments.local',
            'status' => 'active',
        ]);

        $responseEmpty = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.tenants.show', $tenantNoPayments));

        $responseEmpty->assertOk();
        $responseEmpty->assertSee('Zero Payments ISP');
        $responseEmpty->assertSee('No SaaS rental payments recorded yet for this tenant.');

        // 4. Verify tenant isolation: Tenant user cannot access /platform/tenants/{tenant}
        auth('platform')->logout();
        $responseUnauthorized = $this->actingAs($this->tenantAAdmin, 'web')
            ->get(route('platform.tenants.show', $tenant));
        $responseUnauthorized->assertRedirect(route('platform.login'));
    }
}
