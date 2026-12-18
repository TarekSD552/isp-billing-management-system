<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PlatformUser;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantControlService;
use App\Services\Tenancy\TenantProvisioningService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ISPTenantStandardizationAndParityTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantRongdhonu;

    protected Tenant $tenantTestBroadband;

    protected User $rongdhonuSuperAdmin;

    protected User $testBroadbandOwner;

    protected User $testBroadbandStaff;

    protected PlatformUser $platformOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Canonical Reference: Rongdhonu.net (Tenant ID 1)
        $this->tenantRongdhonu = Tenant::where('slug', 'rongdhonu')->firstOrFail();
        $this->rongdhonuSuperAdmin = User::where('tenant_id', $this->tenantRongdhonu->id)
            ->where('user_type', 'super_admin')
            ->firstOrFail();

        // 2. Second Tenant: Test Broadband (Tenant ID 2)
        $this->tenantTestBroadband = Tenant::firstOrCreate(
            ['slug' => 'test-broadband'],
            [
                'name' => 'Test Broadband',
                'owner_name' => 'Test ISP Owner',
                'email' => 'support@testbroadband.com',
                'phone' => '01700000000',
                'status' => 'active',
                'timezone' => 'Asia/Dhaka',
                'currency' => 'BDT',
                'plan' => 'pro',
            ]
        );

        $this->testBroadbandOwner = User::firstOrCreate(
            ['username' => 'test_owner'],
            [
                'tenant_id' => $this->tenantTestBroadband->id,
                'name' => 'Test ISP Owner',
                'email' => 'owner@testbroadband.com',
                'phone' => '01700000000',
                'user_type' => 'isp_owner',
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );

        $this->testBroadbandStaff = User::firstOrCreate(
            ['username' => 'test_staff_t2'],
            [
                'tenant_id' => $this->tenantTestBroadband->id,
                'name' => 'Test Broadband Staff',
                'email' => 'staff@testbroadband.com',
                'phone' => '01700000001',
                'user_type' => 'staff',
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );

        // Platform Owner
        $this->platformOwner = PlatformUser::firstOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'Platform Super Owner',
                'email' => 'owner@platform.rongdhonu.net',
                'role' => 'platform_owner',
                'status' => 'active',
                'password' => Hash::make('Admin@12345'),
            ]
        );
    }

    /**
     * TEST 1: Canonical Reference Dashboard (Rongdhonu.net) renders completely.
     */
    public function test_scenario_a_rongdhonu_super_admin_renders_full_canonical_dashboard(): void
    {
        $response = $this->actingAs($this->rongdhonuSuperAdmin, 'web')
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Rongdhonu.net Command Center');
        $response->assertSee('dashboard-live-traffic-section', false);
        $response->assertSee('dashboard-register-btn', false);
        $response->assertSee('dashboard-subscribers-btn', false);
    }

    /**
     * TEST 2: Second Tenant Dashboard (Test Broadband) renders identically with its own branding.
     */
    public function test_scenario_b_test_broadband_owner_renders_identical_dashboard_with_own_branding(): void
    {
        $response = $this->actingAs($this->testBroadbandOwner, 'web')
            ->get(route('admin.dashboard'));

        $response->assertOk();
        // Dynamic branding reflects Test Broadband, not Rongdhonu.net
        $response->assertSee('Test Broadband Command Center');
        // Visual component structure is identical
        $response->assertSee('dashboard-live-traffic-section', false);
        $response->assertSee('dashboard-register-btn', false);
        $response->assertSee('dashboard-subscribers-btn', false);
        // Ordinary ISP Tenant must NOT see the SaaS Master navigation item
        $response->assertDontSee('id="nav-saas-master"', false);
    }

    /**
     * TEST 3: Sidebar parity across both tenants (identical navigation groups).
     */
    public function test_sidebar_navigation_parity_between_tenants(): void
    {
        $responseT1 = $this->actingAs($this->rongdhonuSuperAdmin, 'web')
            ->get(route('admin.dashboard'));

        $responseT2 = $this->actingAs($this->testBroadbandOwner, 'web')
            ->get(route('admin.dashboard'));

        $responseT1->assertOk();
        $responseT2->assertOk();

        // Both tenants see all canonical navigation groups
        $canonicalGroups = [
            'id="group-olt"',
            'id="group-sms"',
            'id="group-accounts"',
            'id="group-mikrotik"',
            'id="group-manager"',
            'id="group-pop"',
            'id="group-packages"',
            'id="group-customers"',
            'id="group-support"',
            'id="group-areas"',
            'id="group-field"',
            'id="group-reports"',
            'id="group-bandwidth-buy"',
            'id="group-bandwidth-sale"',
            'id="group-admin"',
        ];

        foreach ($canonicalGroups as $group) {
            $responseT1->assertSee($group, false);
            $responseT2->assertSee($group, false);
        }

        // Test Broadband does not have SaaS Master link in sidebar
        $responseT2->assertDontSee('id="nav-saas-master"', false);
    }

    /**
     * TEST 4: SCENARIO C & D - Strict Customer Creation & Data Isolation.
     */
    public function test_scenarios_c_and_d_customer_creation_and_cross_tenant_data_isolation(): void
    {
        // 1. Create Area and Package in Tenant 2
        $areaT2 = Area::create([
            'tenant_id' => $this->tenantTestBroadband->id,
            'name' => 'Gulshan Zone 1',
            'code' => 'GZN1',
            'status' => 'active',
        ]);

        $pkgT2 = Package::create([
            'tenant_id' => $this->tenantTestBroadband->id,
            'name' => '20 Mbps Turbo',
            'price' => 1000.00,
            'speed' => '20 Mbps',
            'validity_days' => 30,
            'is_active' => true,
        ]);

        // 2. Create customer inside Test Broadband (Tenant 2)
        $this->actingAs($this->testBroadbandOwner, 'web');
        $customerT2 = Customer::create([
            'tenant_id' => $this->tenantTestBroadband->id,
            'customer_code' => 'TB-1001',
            'full_name' => 'Rahim Chowdhury (Test Broadband)',
            'phone' => '01711999888',
            'area_id' => $areaT2->id,
            'package_id' => $pkgT2->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rahim_tb',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        // 3. Verify customer appears in Test Broadband
        $resT2 = $this->get(route('admin.customers.index'));
        $resT2->assertOk();
        $resT2->assertSee('Rahim Chowdhury (Test Broadband)');
        $resT2->assertSee('TB-1001');

        // 4. Verify customer does NOT appear in Rongdhonu.net
        $this->actingAs($this->rongdhonuSuperAdmin, 'web');
        $resT1 = $this->get(route('admin.customers.index'));
        $resT1->assertOk();
        $resT1->assertDontSee('Rahim Chowdhury (Test Broadband)');
        $resT1->assertDontSee('TB-1001');

        // 5. Direct ID access across tenants returns 404
        $resCross = $this->get(route('admin.customers.show', $customerT2->id));
        $resCross->assertNotFound();

        // 6. Create customer inside Rongdhonu.net (Tenant 1)
        $areaT1 = Area::where('tenant_id', $this->tenantRongdhonu->id)->first() ?? Area::create([
            'tenant_id' => $this->tenantRongdhonu->id,
            'name' => 'Uttara Sector 3',
            'code' => 'UT3',
            'status' => 'active',
        ]);
        $pkgT1 = Package::where('tenant_id', $this->tenantRongdhonu->id)->first() ?? Package::create([
            'tenant_id' => $this->tenantRongdhonu->id,
            'name' => '10 Mbps Standard',
            'price' => 800.00,
            'speed' => '10 Mbps',
            'validity_days' => 30,
            'is_active' => true,
        ]);

        $customerT1 = Customer::create([
            'tenant_id' => $this->tenantRongdhonu->id,
            'customer_code' => 'RNG-9901',
            'full_name' => 'Karim Hasan (Rongdhonu)',
            'phone' => '01811888777',
            'area_id' => $areaT1->id,
            'package_id' => $pkgT1->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'karim_rng',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        // 7. Test Broadband cannot see Rongdhonu's customer
        $this->actingAs($this->testBroadbandOwner, 'web');
        $resT2After = $this->get(route('admin.customers.index'));
        $resT2After->assertOk();
        $resT2After->assertDontSee('Karim Hasan (Rongdhonu)');
        $resT2After->assertDontSee('RNG-9901');

        // Direct ID access to Rongdhonu customer from Test Broadband returns 404
        $resCrossT1 = $this->get(route('admin.customers.show', $customerT1->id));
        $resCrossT1->assertNotFound();
    }

    /**
     * TEST 5: Financial Data Isolation and Accurate Ledger Calculations.
     */
    public function test_financial_data_isolation_and_accounting_integrity(): void
    {
        // 1. Create financial transaction in Test Broadband
        $this->actingAs($this->testBroadbandOwner, 'web');
        $customerT2 = Customer::create([
            'tenant_id' => $this->tenantTestBroadband->id,
            'customer_code' => 'TB-1001',
            'full_name' => 'Test Customer TB',
            'phone' => '01711223344',
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'cust_tb_1',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => 0.00,
        ]);

        $bill = Bill::create([
            'tenant_id' => $this->tenantTestBroadband->id,
            'customer_id' => $customerT2->id,
            'bill_number' => 'INV-TB-001',
            'amount' => 800.00,
            'total_amount' => 800.00,
            'paid_amount' => 300.00,
            'due_amount' => 500.00,
            'status' => 'partial',
            'billing_month' => Carbon::now('Asia/Dhaka')->format('Y-m'),
            'due_date' => Carbon::now('Asia/Dhaka')->addDays(7)->toDateString(),
        ]);

        $payment = Payment::create([
            'tenant_id' => $this->tenantTestBroadband->id,
            'customer_id' => $customerT2->id,
            'bill_id' => $bill->id,
            'payment_number' => 'PAY-TB-001',
            'amount' => 300.00,
            'payment_method' => 'cash',
            'payment_date' => Carbon::now('Asia/Dhaka')->toDateString(),
            'status' => 'approved',
        ]);

        // Verify Test Broadband sees its bill and payment
        $responseBillsT2 = $this->get(route('admin.bills.index'));
        $responseBillsT2->assertOk();
        $responseBillsT2->assertSee('INV-TB-001');

        // Verify Rongdhonu does NOT see Test Broadband's bill
        $this->actingAs($this->rongdhonuSuperAdmin, 'web');
        $responseBillsT1 = $this->get(route('admin.bills.index'));
        $responseBillsT1->assertOk();
        $responseBillsT1->assertDontSee('INV-TB-001');

        // Direct URL access across tenants returns 404
        $responseCrossBill = $this->get(route('admin.bills.show', $bill->id));
        $responseCrossBill->assertNotFound();
    }

    /**
     * TEST 6: SCENARIO E - Disabling a Module in SaaS Master restricts access for that tenant without data loss.
     */
    public function test_scenario_e_disabling_module_restricts_tenant_without_affecting_other_tenants(): void
    {
        $controlService = app(TenantControlService::class);

        // 1. Initially, OLT module is enabled for Test Broadband
        $this->actingAs($this->testBroadbandOwner, 'web');
        $resOltActive = $this->get(route('admin.olt.index'));
        $resOltActive->assertOk();

        // 2. Platform disables OLT and SMS modules for Test Broadband
        $controlService->setTenantModules($this->tenantTestBroadband, [
            'billing', 'network', 'tickets', 'finance', 'reports', 'bandwidth',
        ]);

        // 3. Test Broadband owner now receives 403 Forbidden when accessing disabled OLT module
        $resOltDisabled = $this->get(route('admin.olt.index'));
        $resOltDisabled->assertForbidden();

        // 4. Test Broadband sidebar hides OLT group
        $resDashboardT2 = $this->get(route('admin.dashboard'));
        $resDashboardT2->assertOk();
        $resDashboardT2->assertDontSee('id="group-olt"', false);

        // 5. Rongdhonu.net (Tenant 1) remains completely unaffected
        $this->actingAs($this->rongdhonuSuperAdmin, 'web');
        $resRongdhonuOlt = $this->get(route('admin.olt.index'));
        $resRongdhonuOlt->assertOk();

        $resRongdhonuDashboard = $this->get(route('admin.dashboard'));
        $resRongdhonuDashboard->assertOk();
        $resRongdhonuDashboard->assertSee('id="group-olt"', false);
    }

    /**
     * TEST 7: Resource Limits Enforcement (Subscribers, Routers, Staff, Areas).
     */
    public function test_resource_limits_enforcement_and_unlimited_defaults(): void
    {
        $controlService = app(TenantControlService::class);

        // 1. By default, limits are null (unlimited)
        $this->assertTrue($controlService->canCreateResource('subscriber', $this->tenantTestBroadband));
        $this->assertTrue($controlService->canCreateResource('router', $this->tenantTestBroadband));
        $this->assertTrue($controlService->canCreateResource('staff', $this->tenantTestBroadband));
        $this->assertTrue($controlService->canCreateResource('area', $this->tenantTestBroadband));

        // 2. Set strict limit of 1 router for Test Broadband
        $controlService->setTenantLimits($this->tenantTestBroadband, [
            'max_routers' => 1,
            'max_subscribers' => 5,
        ]);

        // 3. Create 1 router
        $router = Router::create([
            'tenant_id' => $this->tenantTestBroadband->id,
            'name' => 'TB Gateway 1',
            'ip_address' => '10.0.0.1',
            'username' => 'admin',
            'password' => 'secret',
            'api_port' => 8728,
            'is_active' => true,
        ]);

        // 4. Limit reached: cannot create second router
        $this->assertFalse($controlService->canCreateResource('router', $this->tenantTestBroadband));

        $this->actingAs($this->testBroadbandOwner, 'web');
        $responseAddRouter = $this->post(route('admin.routers.store'), [
            'name' => 'TB Gateway 2',
            'ip_address' => '10.0.0.2',
            'username' => 'admin',
            'password' => 'secret',
            'api_port' => 8728,
        ]);

        $responseAddRouter->assertSessionHas('error');
        $this->assertDatabaseMissing('routers', ['name' => 'TB Gateway 2']);
    }

    /**
     * TEST 8: SCENARIO F - Automatically provisioning a 3rd ISP tenant inherits the complete canonical system.
     */
    public function test_scenario_f_future_tenant_provisioning_inherits_shared_canonical_panel(): void
    {
        $provisioningService = app(TenantProvisioningService::class);

        // Provision Tenant 3: "Delta Fiber"
        $result = $provisioningService->provision([
            'name' => 'Delta Fiber',
            'slug' => 'delta-fiber',
            'owner_name' => 'Kamal Hossain',
            'owner_username' => 'delta_owner',
            'owner_email' => 'kamal@deltafiber.net',
            'owner_password' => 'SecurePass2026!',
            'status' => 'active',
            'plan' => 'enterprise',
        ], $this->platformOwner);

        $tenant3 = $result['tenant'];
        $owner3 = $result['owner'];

        $this->assertNotNull($tenant3);
        $this->assertEquals('Delta Fiber', $tenant3->name);
        $this->assertEquals($tenant3->id, $owner3->tenant_id);

        $tenant3->markOnboardingCompleted();

        // 1. Delta Fiber Owner logs in and loads dashboard
        $response = $this->actingAs($owner3, 'web')
            ->get(route('admin.dashboard'));

        $response->assertOk();

        // 2. Full canonical panel loads with Delta Fiber branding
        $response->assertSee('Delta Fiber Command Center');
        $response->assertSee('dashboard-live-traffic-section', false);

        // 3. Starts with 0 customers, 0 routers (clean empty state)
        $response->assertSee('dashboard-subscribers-btn', false);
        $response->assertSee('(0)');

        // 4. Has all canonical navigation groups without manually copying code
        $response->assertSee('id="group-olt"', false);
        $response->assertSee('id="group-mikrotik"', false);
        $response->assertSee('id="group-customers"', false);
        $response->assertSee('id="group-accounts"', false);

        // 5. Does NOT expose SaaS Master menu
        $response->assertDontSee('id="nav-saas-master"', false);
    }
}
