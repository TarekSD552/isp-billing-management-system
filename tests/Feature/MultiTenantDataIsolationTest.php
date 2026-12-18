<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Customer;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PlatformUser;
use App\Models\Router;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SettingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiTenantDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected User $adminA;

    protected User $adminB;

    protected Customer $customerA;

    protected Customer $customerB;

    protected Package $packageA;

    protected Package $packageB;

    protected Area $areaA;

    protected Area $areaB;

    protected Router $routerA;

    protected Router $routerB;

    protected Bill $billA;

    protected Bill $billB;

    protected Payment $paymentA;

    protected Payment $paymentB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Tenant A (Initial canonical tenant)
        $this->tenantA = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu.net',
            'slug' => 'rongdhonu',
            'owner_name' => 'Rongdhonu Owner',
            'email' => 'admin@rongdhonu.net',
            'phone' => '01711000001',
            'status' => 'active',
        ]);

        // 2. Tenant B (Second separate ISP tenant)
        $this->tenantB = Tenant::create([
            'name' => 'Apex Broadband',
            'slug' => 'apex-broadband',
            'owner_name' => 'Apex Admin',
            'email' => 'admin@apexbroadband.net',
            'phone' => '01711000002',
            'status' => 'active',
        ]);

        $tenantContext = app(TenantContext::class);

        // Setup Tenant A resources
        $tenantContext->runInTenantContext($this->tenantA, function () {
            $this->adminA = User::where('email', 'admin@rongdhonu.net')->first() ?? User::create([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Tenant A SuperAdmin',
                'email' => 'admin@rongdhonu.net',
                'phone' => '01711000001',
                'role' => 'super_admin',
                'user_type' => 'staff',
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]);
            $this->adminA->update(['tenant_id' => $this->tenantA->id]);

            $this->areaA = Area::firstOrCreate(['name' => 'Area Tenant A', 'tenant_id' => $this->tenantA->id], [
                'code' => 'TA-AREA',
                'is_active' => true,
            ]);

            $this->packageA = Package::firstOrCreate(['name' => 'Package Tenant A', 'tenant_id' => $this->tenantA->id], [
                'speed' => 20,
                'price' => 1000,
                'is_active' => true,
            ]);

            $this->routerA = Router::firstOrCreate(['name' => 'Router Tenant A', 'tenant_id' => $this->tenantA->id], [
                'ip_address' => '10.10.1.1',
                'username' => 'admin',
                'password' => 'secret',
                'api_port' => 8728,
                'is_active' => true,
            ]);

            $this->customerA = Customer::firstOrCreate(['customer_code' => 'CUST-A-001', 'tenant_id' => $this->tenantA->id], [
                'full_name' => 'Customer Tenant A',
                'phone' => '01700000001',
                'area_id' => $this->areaA->id,
                'package_id' => $this->packageA->id,
                'router_id' => $this->routerA->id,
                'pppoe_username' => 'pppoe_user_a',
                'monthly_bill' => 1000,
                'billing_cycle_day' => 1,
                'status' => 'active',
                'balance' => 0,
            ]);

            $this->billA = Bill::create([
                'tenant_id' => $this->tenantA->id,
                'bill_number' => 'BILL-TA-001',
                'customer_id' => $this->customerA->id,
                'package_id' => $this->packageA->id,
                'billing_month' => '2026-10',
                'amount' => 1000,
                'payable_amount' => 1000,
                'paid_amount' => 0,
                'due_amount' => 1000,
                'status' => 'unpaid',
            ]);

            $this->paymentA = Payment::create([
                'tenant_id' => $this->tenantA->id,
                'payment_number' => 'PAY-TA-001',
                'customer_id' => $this->customerA->id,
                'bill_id' => $this->billA->id,
                'amount' => 500,
                'payment_method' => 'cash',
                'payment_date' => '2026-10-02',
                'billing_month' => '2026-10',
                'status' => 'approved',
                'created_by' => $this->adminA->id,
            ]);
        });

        // Setup Tenant B resources
        $tenantContext->runInTenantContext($this->tenantB, function () {
            $this->adminB = User::create([
                'tenant_id' => $this->tenantB->id,
                'name' => 'Tenant B SuperAdmin',
                'email' => 'admin@apexbroadband.net',
                'phone' => '01711000002',
                'role' => 'super_admin',
                'user_type' => 'super_admin',
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]);

            $this->areaB = Area::create([
                'tenant_id' => $this->tenantB->id,
                'name' => 'Area Tenant B',
                'code' => 'TB-AREA',
                'is_active' => true,
            ]);

            $this->packageB = Package::create([
                'tenant_id' => $this->tenantB->id,
                'name' => 'Package Tenant B',
                'speed' => 50,
                'price' => 2000,
                'is_active' => true,
            ]);

            $this->routerB = Router::create([
                'tenant_id' => $this->tenantB->id,
                'name' => 'Router Tenant B',
                'ip_address' => '10.20.1.1',
                'username' => 'admin',
                'password' => 'secret',
                'api_port' => 8728,
                'is_active' => true,
            ]);

            $this->customerB = Customer::create([
                'tenant_id' => $this->tenantB->id,
                'customer_code' => 'CUST-B-001',
                'full_name' => 'Customer Tenant B',
                'phone' => '01800000002',
                'area_id' => $this->areaB->id,
                'package_id' => $this->packageB->id,
                'router_id' => $this->routerB->id,
                'pppoe_username' => 'pppoe_user_b',
                'monthly_bill' => 2000,
                'billing_cycle_day' => 1,
                'status' => 'active',
                'balance' => 0,
            ]);

            $this->billB = Bill::create([
                'tenant_id' => $this->tenantB->id,
                'bill_number' => 'BILL-TB-001',
                'customer_id' => $this->customerB->id,
                'package_id' => $this->packageB->id,
                'billing_month' => '2026-10',
                'amount' => 2000,
                'payable_amount' => 2000,
                'paid_amount' => 0,
                'due_amount' => 2000,
                'status' => 'unpaid',
            ]);

            $this->paymentB = Payment::create([
                'tenant_id' => $this->tenantB->id,
                'payment_number' => 'PAY-TB-001',
                'customer_id' => $this->customerB->id,
                'bill_id' => $this->billB->id,
                'amount' => 1000,
                'payment_method' => 'bkash',
                'transaction_id' => 'TRXTB100',
                'payment_date' => '2026-10-02',
                'billing_month' => '2026-10',
                'status' => 'pending',
                'created_by' => $this->adminB->id,
            ]);
        });
    }

    /**
     * READ ISOLATION
     */
    public function test_tenant_a_cannot_see_tenant_b_customers_in_listing(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.customers.index'));
        $response->assertOk();
        $response->assertSee($this->customerA->full_name);
        $response->assertDontSee($this->customerB->full_name);
        $response->assertDontSee($this->customerB->customer_code);
    }

    public function test_tenant_b_cannot_see_tenant_a_customers_in_listing(): void
    {
        $response = $this->actingAs($this->adminB)->get(route('admin.customers.index'));
        $response->assertOk();
        $response->assertSee($this->customerB->full_name);
        $response->assertDontSee($this->customerA->full_name);
        $response->assertDontSee($this->customerA->customer_code);
    }

    public function test_tenant_a_cannot_see_tenant_b_bills_or_payments(): void
    {
        // Bills listing
        $response = $this->actingAs($this->adminA)->get(route('admin.bills.index'));
        $response->assertOk();
        $response->assertSee($this->billA->bill_number);
        $response->assertDontSee($this->billB->bill_number);

        // Payments listing
        $response = $this->actingAs($this->adminA)->get(route('admin.payments.index'));
        $response->assertOk();
        $response->assertSee($this->paymentA->payment_number);
        $response->assertDontSee($this->paymentB->payment_number);
    }

    public function test_tenant_a_cannot_see_tenant_b_routers_packages_or_areas(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.routers.index'));
        $response->assertOk();
        $response->assertSee($this->routerA->name);
        $response->assertDontSee($this->routerB->name);

        $response = $this->actingAs($this->adminA)->get(route('admin.packages.index'));
        $response->assertOk();
        $response->assertSee($this->packageA->name);
        $response->assertDontSee($this->packageB->name);

        $response = $this->actingAs($this->adminA)->get(route('admin.areas.index'));
        $response->assertOk();
        $response->assertSee($this->areaA->name);
        $response->assertDontSee($this->areaB->name);
    }

    /**
     * ROUTE MODEL BINDING & CROSS-TENANT IDOR ATTACK PREVENTION
     */
    public function test_tenant_a_requesting_tenant_b_customer_show_returns_404(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.customers.show', $this->customerB));
        $response->assertNotFound();
    }

    public function test_tenant_a_requesting_tenant_b_customer_edit_returns_404(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.customers.edit', $this->customerB));
        $response->assertNotFound();
    }

    public function test_tenant_a_updating_tenant_b_customer_returns_404(): void
    {
        $response = $this->actingAs($this->adminA)->put(route('admin.customers.update', $this->customerB), [
            'full_name' => 'Hacked Name',
            'phone' => '01999999999',
            'area_id' => $this->areaA->id,
            'package_id' => $this->packageA->id,
            'customer_code' => $this->customerB->customer_code,
            'billing_cycle_day' => 1,
        ]);
        $response->assertNotFound();

        // Verify DB unchanged
        $this->assertEquals('Customer Tenant B', $this->customerB->fresh()->full_name);
    }

    public function test_tenant_a_deleting_tenant_b_customer_returns_404(): void
    {
        $response = $this->actingAs($this->adminA)->delete(route('admin.customers.destroy', $this->customerB));
        $response->assertNotFound();
        $this->assertDatabaseHas('customers', ['id' => $this->customerB->id]);
    }

    public function test_tenant_a_accessing_tenant_b_bill_returns_404(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.bills.show', $this->billB));
        $response->assertNotFound();
    }

    public function test_tenant_a_accessing_tenant_b_payment_returns_404(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.payments.show', $this->paymentB));
        $response->assertNotFound();
    }

    public function test_tenant_a_approving_tenant_b_payment_returns_404(): void
    {
        $response = $this->actingAs($this->adminA)->post(route('admin.payments.approve', $this->paymentB));
        $response->assertNotFound();
        $this->assertEquals('pending', $this->paymentB->fresh()->status);
    }

    public function test_tenant_a_accessing_tenant_b_router_returns_404(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.routers.show', $this->routerB));
        $response->assertNotFound();
    }

    /**
     * CREATE SPOOFING ATTACK PREVENTION
     */
    public function test_tenant_id_cannot_be_spoofed_in_post_request(): void
    {
        $response = $this->actingAs($this->adminA)->post(route('admin.customers.store'), [
            'tenant_id' => $this->tenantB->id, // Malicious attempt to create customer in Tenant B
            'full_name' => 'Attempted Spoofed Customer',
            'phone' => '01711112233',
            'area_id' => $this->areaA->id,
            'package_id' => $this->packageA->id,
            'router_id' => $this->routerA->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'spoofed_user_1',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'customer_code' => 'CUST-A-SPOOF',
            'billing_cycle_day' => 1,
            'connection_date' => '2026-10-01',
        ]);

        $created = Customer::withoutTenant()->where('customer_code', 'CUST-A-SPOOF')->first();
        $this->assertNotNull($created);
        $this->assertEquals($this->tenantA->id, $created->tenant_id, 'Server must enforce tenant context over user input');
        $this->assertNotEquals($this->tenantB->id, $created->tenant_id);
    }

    /**
     * SEARCH ISOLATION
     */
    public function test_customer_search_does_not_reveal_other_tenant_subscribers(): void
    {
        // Tenant A searching for Tenant B customer details
        $response = $this->actingAs($this->adminA)->get(route('admin.customers.search', [
            'search' => 'Customer Tenant B',
        ]));
        $response->assertOk();
        $response->assertDontSee($this->customerB->customer_code);
        $response->assertDontSee('pppoe_user_b');

        // Search by phone
        $response = $this->actingAs($this->adminA)->get(route('admin.customers.search', [
            'search' => '01800000002',
        ]));
        $response->assertOk();
        $response->assertDontSee($this->customerB->full_name);
    }

    /**
     * DASHBOARD METRICS ISOLATION
     */
    public function test_dashboard_metrics_are_strictly_isolated_per_tenant(): void
    {
        $responseA = $this->actingAs($this->adminA)->get(route('admin.dashboard'));
        $responseA->assertOk();

        $responseB = $this->actingAs($this->adminB)->get(route('admin.dashboard'));
        $responseB->assertOk();

        // Customer counts via model scoped to context
        $countA = app(TenantContext::class)->runInTenantContext($this->tenantA, fn () => Customer::count());
        $countB = app(TenantContext::class)->runInTenantContext($this->tenantB, fn () => Customer::count());

        $this->assertGreaterThanOrEqual(1, $countA);
        $this->assertEquals(1, $countB);
    }

    /**
     * EXPORT ISOLATION
     */
    public function test_csv_export_contains_only_current_tenant_data(): void
    {
        // Tenant A customer export
        $response = $this->actingAs($this->adminA)->get(route('admin.exports.download', ['type' => 'customers']));
        $response->assertOk();
        $csv = $response->getContent();

        $this->assertStringContainsString($this->customerA->customer_code, $csv);
        $this->assertStringNotContainsString($this->customerB->customer_code, $csv);

        // Tenant A invoices export
        $response = $this->actingAs($this->adminA)->get(route('admin.exports.download', ['type' => 'invoices']));
        $response->assertOk();
        $csvInvoices = $response->getContent();

        $this->assertStringContainsString($this->billA->bill_number, $csvInvoices);
        $this->assertStringNotContainsString($this->billB->bill_number, $csvInvoices);
    }

    /**
     * MIKROTIK ROUTER & CREDENTIAL ISOLATION
     */
    public function test_tenant_a_cannot_access_tenant_b_router_credentials(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.routers.edit', $this->routerB));
        $response->assertNotFound();
    }

    /**
     * OLT & ONU ISOLATION
     */
    public function test_olt_and_onu_devices_are_strictly_isolated(): void
    {
        $tenantContext = app(TenantContext::class);

        $oltA = $tenantContext->runInTenantContext($this->tenantA, function () {
            return Olt::create([
                'name' => 'OLT Alpha Tenant A',
                'ip_address' => '172.16.1.1',
                'olt_type' => 'epon',
                'status' => 'active',
            ]);
        });

        $oltB = $tenantContext->runInTenantContext($this->tenantB, function () {
            return Olt::create([
                'name' => 'OLT Beta Tenant B',
                'ip_address' => '172.16.2.1',
                'olt_type' => 'gpon',
                'status' => 'active',
            ]);
        });

        // Tenant A viewing OLT list
        $response = $this->actingAs($this->adminA)->get(route('admin.olt.index'));
        $response->assertOk();
        $response->assertSee('OLT Alpha Tenant A');
        $response->assertDontSee('OLT Beta Tenant B');

        // Tenant A attempting to access Tenant B OLT
        $response = $this->actingAs($this->adminA)->get(route('admin.olt.show', $oltB));
        $response->assertNotFound();
    }

    /**
     * STAFF & RBAC ISOLATION
     */
    public function test_tenant_a_cannot_view_or_modify_tenant_b_staff(): void
    {
        // Staff list
        $response = $this->actingAs($this->adminA)->get(route('admin.staff.index'));
        $response->assertOk();
        $response->assertSee($this->adminA->name);
        $response->assertDontSee($this->adminB->name);

        // Edit staff
        $response = $this->actingAs($this->adminA)->get(route('admin.staff.edit', $this->adminB));
        $response->assertNotFound();

        // Delete staff
        $response = $this->actingAs($this->adminA)->delete(route('admin.staff.destroy', $this->adminB));
        $response->assertNotFound();
    }

    /**
     * CUSTOMER PORTAL ISOLATION
     */
    public function test_customer_portal_respects_tenant_boundaries(): void
    {
        $tenantContext = app(TenantContext::class);

        // Create portal user for Customer A
        $userCustomerA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => $this->customerA->full_name,
            'email' => 'customerA@rongdhonu.net',
            'phone' => $this->customerA->phone,
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);
        $this->customerA->update(['user_id' => $userCustomerA->id]);

        // Customer A login and dashboard access
        $response = $this->actingAs($userCustomerA)->get(route('customer.dashboard'));
        $response->assertOk();
        $response->assertSee($this->customerA->customer_code);

        // Customer A attempting to view Tenant B's bill
        $response = $this->actingAs($userCustomerA)->get(route('customer.bills.show', $this->billB));
        $response->assertNotFound();
    }

    /**
     * BACKGROUND SCHEDULER & CONSOLE COMMAND ISOLATION
     */
    public function test_monthly_billing_command_runs_safely_across_tenants(): void
    {
        // Run billing command
        $exitCode = Artisan::call('billing:generate-monthly', [
            '--month' => '2026-11',
        ]);
        $this->assertEquals(0, $exitCode);

        // Verify each bill has correct tenant_id
        $newBillsA = Bill::withoutTenant()->where('billing_month', '2026-11')->where('customer_id', $this->customerA->id)->get();
        $newBillsB = Bill::withoutTenant()->where('billing_month', '2026-11')->where('customer_id', $this->customerB->id)->get();

        $this->assertCount(1, $newBillsA);
        $this->assertCount(1, $newBillsB);
        $this->assertEquals($this->tenantA->id, $newBillsA->first()->tenant_id);
        $this->assertEquals($this->tenantB->id, $newBillsB->first()->tenant_id);
    }

    /**
     * PLATFORM OWNER OVERVIEW WORKS UNCONSTRAINED
     */
    public function test_platform_owner_can_see_all_tenants(): void
    {
        $platformAdmin = PlatformUser::create([
            'name' => 'Platform Super Admin',
            'email' => 'platform@isp.local',
            'role' => 'super_admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->actingAs($platformAdmin, 'platform')->get(route('platform.tenants.index'));
        $response->assertOk();
        $response->assertSee($this->tenantA->name);
        $response->assertSee($this->tenantB->name);
    }

    /**
     * SETTINGS & CACHE ISOLATION
     */
    public function test_settings_and_cache_are_strictly_isolated_between_tenants(): void
    {
        $tenantContext = app(TenantContext::class);
        $settingService = app(SettingService::class);

        // Set different company names
        $tenantContext->runInTenantContext($this->tenantA, function () use ($settingService) {
            $settingService->set('company_name', 'Rongdhonu ISP Official');
        });

        $tenantContext->runInTenantContext($this->tenantB, function () use ($settingService) {
            $settingService->set('company_name', 'Apex Ultra Fiber');
        });

        // Verify isolation
        $tenantContext->runInTenantContext($this->tenantA, function () use ($settingService) {
            $this->assertEquals('Rongdhonu ISP Official', $settingService->get('company_name'));
        });

        $tenantContext->runInTenantContext($this->tenantB, function () use ($settingService) {
            $this->assertEquals('Apex Ultra Fiber', $settingService->get('company_name'));
        });
    }

    /**
     * REPORT & RECEIPT SEARCH ISOLATION
     */
    public function test_reports_and_receipt_search_are_isolated_between_tenants(): void
    {
        // Tenant A searching for Tenant A payment
        $response = $this->actingAs($this->adminA)->get(route('admin.reports.receipt-search', [
            'query' => $this->paymentA->payment_number,
        ]));
        $response->assertOk();
        $response->assertSee($this->paymentA->payment_number);

        // Tenant A searching for Tenant B payment number returns 0 results
        $response = $this->actingAs($this->adminA)->get(route('admin.reports.receipt-search', [
            'query' => $this->paymentB->payment_number,
        ]));
        $response->assertOk();
        $response->assertSee('0 Found');
        $response->assertSee('No money receipts found');
    }

    /**
     * COMPOSITE UNIQUENESS & USERNAME COEXISTENCE
     */
    public function test_same_pppoe_username_can_coexist_across_different_tenants(): void
    {
        $tenantContext = app(TenantContext::class);

        // Tenant A has customer with pppoe_username = shared_pppoe_user
        $customerA2 = $tenantContext->runInTenantContext($this->tenantA, function () {
            return Customer::create([
                'tenant_id' => $this->tenantA->id,
                'customer_code' => 'CUST-A-SHARED',
                'full_name' => 'Subscriber Shared A',
                'phone' => '01799000001',
                'area_id' => $this->areaA->id,
                'package_id' => $this->packageA->id,
                'pppoe_username' => 'shared_pppoe_user',
                'billing_cycle_day' => 1,
                'status' => 'active',
            ]);
        });

        // Tenant B creates subscriber with IDENTICAL pppoe_username
        $customerB2 = $tenantContext->runInTenantContext($this->tenantB, function () {
            return Customer::create([
                'tenant_id' => $this->tenantB->id,
                'customer_code' => 'CUST-B-SHARED',
                'full_name' => 'Subscriber Shared B',
                'phone' => '01799000002',
                'area_id' => $this->areaB->id,
                'package_id' => $this->packageB->id,
                'pppoe_username' => 'shared_pppoe_user',
                'billing_cycle_day' => 1,
                'status' => 'active',
            ]);
        });

        $this->assertNotNull($customerA2);
        $this->assertNotNull($customerB2);
        $this->assertEquals($customerA2->pppoe_username, $customerB2->pppoe_username);
        $this->assertNotEquals($customerA2->tenant_id, $customerB2->tenant_id);
    }

    /**
     * COMPLAINT & TICKET ISOLATION
     */
    public function test_complaint_tickets_are_strictly_isolated_between_tenants(): void
    {
        $tenantContext = app(TenantContext::class);

        $categoryA = $tenantContext->runInTenantContext($this->tenantA, function () {
            return ComplaintCategory::firstOrCreate(['name' => 'Cat A', 'tenant_id' => $this->tenantA->id]);
        });

        $complaintB = $tenantContext->runInTenantContext($this->tenantB, function () {
            $catB = ComplaintCategory::create(['name' => 'Cat B', 'tenant_id' => $this->tenantB->id]);

            return Complaint::create([
                'tenant_id' => $this->tenantB->id,
                'ticket_number' => 'TCK-TB-001',
                'customer_id' => $this->customerB->id,
                'category_id' => $catB->id,
                'subject' => 'Secret Tenant B Ticket',
                'description' => 'Tenant B Fiber Issue',
                'status' => 'open',
                'priority' => 'high',
            ]);
        });

        // Tenant A admin cannot see Tenant B complaint in listing
        $response = $this->actingAs($this->adminA)->get(route('admin.tickets.index'));
        $response->assertOk();
        $response->assertDontSee('TCK-TB-001');
        $response->assertDontSee('Secret Tenant B Ticket');

        // Tenant A requesting Tenant B complaint directly returns 404
        $response = $this->actingAs($this->adminA)->get(route('admin.tickets.show', $complaintB));
        $response->assertNotFound();
    }
}
