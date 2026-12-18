<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Olt;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PlatformUser;
use App\Models\Router;
use App\Models\SystemNotification;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiTenantIsolationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected User $ownerA;

    protected User $ownerB;

    protected Customer $customerA;

    protected Router $routerA;

    protected Bill $billA;

    protected Payment $paymentA;

    protected FinancialTransaction $transactionA;

    protected Olt $oltA;

    protected Complaint $ticketA;

    protected Area $areaA;

    protected Package $packageA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $tenantContext = app(TenantContext::class);

        // 1. Tenant A: Rongdhonu.net
        $this->tenantA = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu.net',
            'slug' => 'rongdhonu',
            'owner_name' => 'Rongdhonu Admin',
            'email' => 'admin@rongdhonu.net',
            'phone' => '01711000001',
            'status' => 'active',
        ]);

        // 2. Tenant B: Test Broadband
        $this->tenantB = Tenant::where('slug', 'test-broadband')->first() ?? Tenant::create([
            'name' => 'Test Broadband',
            'slug' => 'test-broadband',
            'owner_name' => 'Test Owner',
            'email' => 'owner@testbroadband.net',
            'phone' => '01811000002',
            'status' => 'active',
        ]);

        // Setup Tenant A Operational Records
        $tenantContext->runInTenantContext($this->tenantA, function () {
            $this->ownerA = User::where('email', 'admin@rongdhonu.net')->first() ?? User::create([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Rongdhonu SuperAdmin',
                'username' => 'rongdhonu_admin',
                'email' => 'admin@rongdhonu.net',
                'phone' => '01711000001',
                'role' => 'super_admin',
                'user_type' => 'super_admin',
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]);
            $this->ownerA->update(['tenant_id' => $this->tenantA->id]);

            $this->areaA = Area::firstOrCreate(['name' => 'Dhanmondi Zone A', 'tenant_id' => $this->tenantA->id], [
                'code' => 'RNG-DHN',
                'is_active' => true,
            ]);

            $this->packageA = Package::firstOrCreate(['name' => 'Rongdhonu 50Mbps Turbo', 'tenant_id' => $this->tenantA->id], [
                'speed' => 50,
                'price' => 1500,
                'is_active' => true,
            ]);

            $this->routerA = Router::firstOrCreate(['name' => 'Rongdhonu Main CCR', 'tenant_id' => $this->tenantA->id], [
                'ip_address' => '10.99.1.1',
                'username' => 'mikrotik_rng',
                'password' => 'super_secret_rng',
                'api_port' => 8728,
                'is_active' => true,
            ]);

            $this->customerA = Customer::firstOrCreate(['customer_code' => 'RNG-8801', 'tenant_id' => $this->tenantA->id], [
                'full_name' => 'Mahmudul Hasan Rongdhonu',
                'phone' => '01719998881',
                'area_id' => $this->areaA->id,
                'package_id' => $this->packageA->id,
                'router_id' => $this->routerA->id,
                'pppoe_username' => 'rng_mahmud_pppoe',
                'pppoe_password' => 'secret_rng_pass',
                'monthly_bill' => 1500,
                'billing_cycle_day' => 1,
                'status' => 'active',
                'balance' => 0,
            ]);

            $this->billA = Bill::create([
                'tenant_id' => $this->tenantA->id,
                'bill_number' => 'BILL-RNG-8801',
                'customer_id' => $this->customerA->id,
                'package_id' => $this->packageA->id,
                'billing_month' => '2026-10',
                'billing_date' => '2026-10-01',
                'amount' => 1500,
                'payable_amount' => 1500,
                'paid_amount' => 1500,
                'due_amount' => 0,
                'status' => 'paid',
            ]);

            $this->paymentA = Payment::create([
                'tenant_id' => $this->tenantA->id,
                'payment_number' => 'PAY-RNG-8801',
                'customer_id' => $this->customerA->id,
                'bill_id' => $this->billA->id,
                'amount' => 1500,
                'payment_method' => 'bkash',
                'payment_date' => '2026-10-02',
                'billing_month' => '2026-10',
                'status' => 'approved',
                'created_by' => $this->ownerA->id,
            ]);

            $catIncome = FinancialCategory::firstOrCreate([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Internet Revenue',
                'type' => 'income',
            ]);

            $this->transactionA = FinancialTransaction::create([
                'tenant_id' => $this->tenantA->id,
                'transaction_number' => 'TRX-RNG-001',
                'category_id' => $catIncome->id,
                'type' => 'income',
                'amount' => 1500,
                'transaction_date' => '2026-10-02',
                'payment_method' => 'bkash',
                'description' => 'Rongdhonu subscription fee',
            ]);

            $this->oltA = Olt::create([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Rongdhonu Central OLT',
                'ip_address' => '172.20.1.1',
                'olt_type' => 'gpon',
                'status' => 'active',
            ]);

            $catTicket = ComplaintCategory::firstOrCreate([
                'tenant_id' => $this->tenantA->id,
                'name' => 'Fiber Cut',
            ]);

            $this->ticketA = Complaint::create([
                'tenant_id' => $this->tenantA->id,
                'ticket_number' => 'TKT-RNG-001',
                'customer_id' => $this->customerA->id,
                'category_id' => $catTicket->id,
                'subject' => 'Main line fiber damaged',
                'description' => 'Backbone fiber cut near road 27',
                'status' => 'open',
                'priority' => 'critical',
            ]);

            SystemNotification::create([
                'tenant_id' => $this->tenantA->id,
                'user_id' => $this->ownerA->id,
                'title' => 'Rongdhonu Alert',
                'message' => 'High bandwidth surge on CCR',
                'type' => 'warning',
            ]);
        });

        // Setup Tenant B Owner (Starts fresh, 0 operational records)
        $tenantContext->runInTenantContext($this->tenantB, function () {
            $this->ownerB = User::create([
                'tenant_id' => $this->tenantB->id,
                'name' => 'Test Broadband Owner',
                'username' => 'test_broadband_owner',
                'email' => 'owner@testbroadband.net',
                'phone' => '01811000002',
                'role' => 'super_admin',
                'user_type' => 'tenant_owner',
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]);
        });
    }

    /**
     * 1. NEW TENANT DASHBOARD STARTS AT ZERO AND ISOLATES FROM TENANT A
     */
    public function test_new_tenant_b_dashboard_starts_at_zero_and_excludes_tenant_a(): void
    {
        $response = $this->actingAs($this->ownerB)->get(route('admin.dashboard'));
        $response->assertOk();

        // Command Center title reflects dynamic tenant branding
        $response->assertSee('Test Broadband Command Center');

        // Verify it never leaks Tenant A data or names
        $response->assertDontSee($this->customerA->full_name);
        $response->assertDontSee($this->customerA->customer_code);
        $response->assertDontSee($this->routerA->name);
        $response->assertDontSee($this->routerA->ip_address);
        $response->assertDontSee('BILL-RNG-8801');
        $response->assertDontSee('PAY-RNG-8801');

        // Counters for Tenant B are strictly 0
        $tenantContext = app(TenantContext::class);
        $tenantContext->runInTenantContext($this->tenantB, function () {
            $this->assertEquals(0, Customer::count());
            $this->assertEquals(0, Router::count());
            $this->assertEquals(0, Bill::count());
            $this->assertEquals(0, Payment::count());
            $this->assertEquals(0, FinancialTransaction::count());
            $this->assertEquals(0, Olt::count());
            $this->assertEquals(0, Complaint::count());
        });
    }

    /**
     * 2. TENANT B CANNOT SEE TENANT A CUSTOMERS VIA LISTING OR DIRECT URL
     */
    public function test_tenant_b_cannot_see_tenant_a_customers_via_listing_or_direct_url(): void
    {
        // Index Listing
        $response = $this->actingAs($this->ownerB)->get(route('admin.customers.index'));
        $response->assertOk();
        $response->assertDontSee($this->customerA->full_name);
        $response->assertDontSee($this->customerA->customer_code);
        $response->assertDontSee($this->customerA->phone);

        // Direct URL Access (Show) returns 404
        $response = $this->actingAs($this->ownerB)->get(route('admin.customers.show', $this->customerA));
        $response->assertNotFound();

        // Direct Edit URL returns 404
        $response = $this->actingAs($this->ownerB)->get(route('admin.customers.edit', $this->customerA));
        $response->assertNotFound();
    }

    /**
     * 3. TENANT B CANNOT CHANGE OR DELETE TENANT A CUSTOMER RECORDS
     */
    public function test_tenant_b_cannot_change_or_delete_tenant_a_customers(): void
    {
        // Malicious update attempt
        $response = $this->actingAs($this->ownerB)->put(route('admin.customers.update', $this->customerA), [
            'full_name' => 'Compromised by Tenant B',
            'phone' => '01800000000',
            'billing_cycle_day' => 1,
        ]);
        $response->assertNotFound();

        // Verify record in Tenant A remains completely unchanged
        $this->assertEquals('Mahmudul Hasan Rongdhonu', $this->customerA->fresh()->full_name);

        // Malicious delete attempt
        $response = $this->actingAs($this->ownerB)->delete(route('admin.customers.destroy', $this->customerA));
        $response->assertNotFound();
        $this->assertDatabaseHas('customers', ['id' => $this->customerA->id]);
    }

    /**
     * 4. TENANT B CANNOT SEE OR CONTROL TENANT A MIKROTIK ROUTERS
     */
    public function test_tenant_b_cannot_see_or_control_tenant_a_routers(): void
    {
        // Router listing
        $response = $this->actingAs($this->ownerB)->get(route('admin.routers.index'));
        $response->assertOk();
        $response->assertDontSee($this->routerA->name);
        $response->assertDontSee($this->routerA->ip_address);

        // Direct router show
        $response = $this->actingAs($this->ownerB)->get(route('admin.routers.show', $this->routerA));
        $response->assertNotFound();

        // Direct router edit / credentials inspection
        $response = $this->actingAs($this->ownerB)->get(route('admin.routers.edit', $this->routerA));
        $response->assertNotFound();

        // Router command: Reboot
        $response = $this->actingAs($this->ownerB)->post(route('admin.routers.reboot', $this->routerA));
        $response->assertNotFound();

        // Router command: Test Connection
        $response = $this->actingAs($this->ownerB)->post(route('admin.routers.test', $this->routerA));
        $response->assertNotFound();

        // Router update
        $response = $this->actingAs($this->ownerB)->put(route('admin.routers.update', $this->routerA), [
            'name' => 'Hijacked Router',
            'ip_address' => '1.1.1.1',
        ]);
        $response->assertNotFound();

        // Router delete
        $response = $this->actingAs($this->ownerB)->delete(route('admin.routers.destroy', $this->routerA));
        $response->assertNotFound();
    }

    /**
     * 5. TENANT B CANNOT ACCESS TENANT A PPPOE SECRETS OR SESSIONS
     */
    public function test_tenant_b_cannot_access_tenant_a_pppoe_secrets(): void
    {
        // Show PPPoE secret for Tenant A router
        $response = $this->actingAs($this->ownerB)->get(route('admin.network.pppoe.show', [
            'router' => $this->routerA->id,
            'username' => $this->customerA->pppoe_username,
        ]));
        $response->assertNotFound();

        // Disconnect session
        $response = $this->actingAs($this->ownerB)->post(route('admin.network.pppoe.disconnect', [
            'router' => $this->routerA->id,
            'username' => $this->customerA->pppoe_username,
        ]));
        $response->assertNotFound();

        // Toggle PPPoE secret
        $response = $this->actingAs($this->ownerB)->post(route('admin.network.pppoe.toggle', [
            'router' => $this->routerA->id,
            'username' => $this->customerA->pppoe_username,
        ]));
        $response->assertNotFound();
    }

    /**
     * 6. TENANT B CANNOT SEE OR MODIFY TENANT A INVOICES / BILLS
     */
    public function test_tenant_b_cannot_see_or_modify_tenant_a_invoices(): void
    {
        // Bills listing
        $response = $this->actingAs($this->ownerB)->get(route('admin.bills.index'));
        $response->assertOk();
        $response->assertDontSee($this->billA->bill_number);

        // Show invoice
        $response = $this->actingAs($this->ownerB)->get(route('admin.bills.show', $this->billA));
        $response->assertNotFound();

        // Print invoice
        $response = $this->actingAs($this->ownerB)->get(route('admin.bills.print', $this->billA));
        $response->assertNotFound();
    }

    /**
     * 7. TENANT B CANNOT SEE OR APPROVE TENANT A PAYMENTS
     */
    public function test_tenant_b_cannot_see_or_approve_tenant_a_payments(): void
    {
        // Payments listing
        $response = $this->actingAs($this->ownerB)->get(route('admin.payments.index'));
        $response->assertOk();
        $response->assertDontSee($this->paymentA->payment_number);

        // Show payment
        $response = $this->actingAs($this->ownerB)->get(route('admin.payments.show', $this->paymentA));
        $response->assertNotFound();

        // Approve payment
        $response = $this->actingAs($this->ownerB)->post(route('admin.payments.approve', $this->paymentA));
        $response->assertNotFound();
    }

    /**
     * 8. FINANCIAL REPORTS STRICTLY EXCLUDE TENANT A FINANCES
     */
    public function test_tenant_b_financial_reports_strictly_exclude_tenant_a_finances(): void
    {
        $response = $this->actingAs($this->ownerB)->get(route('admin.reports.advanced-balance'));
        $response->assertOk();

        // Tenant A transaction should not be in Tenant B report
        $response->assertDontSee('TRX-RNG-001');
        $response->assertDontSee('Rongdhonu subscription fee');

        // Verified through scoped models
        $tenantContext = app(TenantContext::class);
        $tenantContext->runInTenantContext($this->tenantB, function () {
            $this->assertEquals(0, FinancialTransaction::sum('amount'));
            $this->assertEquals(0, Payment::sum('amount'));
            $this->assertEquals(0, Bill::sum('payable_amount'));
        });
    }

    /**
     * 9. TENANT B CANNOT SPOOF TENANT ID VIA HEADERS OR PAYLOAD
     */
    public function test_tenant_b_cannot_spoof_tenant_id_via_headers_or_payload(): void
    {
        // Attempting to pass X-Tenant-ID header of Tenant A
        $response = $this->actingAs($this->ownerB)
            ->withHeaders([
                'X-Tenant-ID' => (string) $this->tenantA->id,
                'X-Tenant-Slug' => $this->tenantA->slug,
            ])
            ->get(route('admin.customers.index'));

        $response->assertOk();
        // Server MUST ignore client-supplied tenant ID and resolve authenticated user's tenant
        $response->assertDontSee($this->customerA->full_name);
        $response->assertDontSee($this->customerA->customer_code);

        $areaB = Area::firstOrCreate(['name' => 'Zone B', 'tenant_id' => $this->tenantB->id], [
            'code' => 'TB-Z1',
            'is_active' => true,
        ]);
        $pkgB = Package::firstOrCreate(['name' => 'Plan B', 'tenant_id' => $this->tenantB->id], [
            'speed' => 10,
            'price' => 500,
            'is_active' => true,
        ]);

        // Attempting to create customer with tenant_id = Tenant A
        $response = $this->actingAs($this->ownerB)->post(route('admin.customers.store'), [
            'tenant_id' => $this->tenantA->id,
            'customer_code' => 'TB-9999',
            'full_name' => 'Forged Customer For Tenant A',
            'phone' => '01899999999',
            'area_id' => $areaB->id,
            'package_id' => $pkgB->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'forged_user_99',
            'pppoe_password' => 'secret_99',
            'status' => 'active',
            'billing_cycle_day' => 1,
            'connection_date' => '2026-10-01',
        ]);

        $forged = Customer::withoutTenant()->where('pppoe_username', 'forged_user_99')->first();
        $this->assertNotNull($forged);
        $this->assertEquals($this->tenantB->id, $forged->tenant_id, 'Server must enforce authenticated tenant ID');
        $this->assertNotEquals($this->tenantA->id, $forged->tenant_id);
    }

    /**
     * 10. TENANT B EXPORTS CONTAIN ONLY TENANT B DATA
     */
    public function test_tenant_b_exports_contain_only_tenant_b_data(): void
    {
        $response = $this->actingAs($this->ownerB)->get(route('admin.exports.download', ['type' => 'customers']));
        $response->assertOk();
        $csv = $response->getContent();

        $this->assertStringNotContainsString($this->customerA->customer_code, $csv);
        $this->assertStringNotContainsString($this->customerA->full_name, $csv);
    }

    /**
     * 11. SAAS MASTER RETAINS AUTHORIZED GLOBAL OVERSIGHT WHILE REGULAR TENANTS ARE BLOCKED
     */
    public function test_saas_master_retains_authorized_global_oversight_while_regular_tenant_is_blocked(): void
    {
        // 1. Regular Tenant B owner is blocked from SaaS Platform routes
        $response = $this->actingAs($this->ownerB)->get(route('platform.dashboard'));
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403, 404]));

        // 2. Platform Admin has authorized platform oversight
        $platformAdmin = PlatformUser::create([
            'name' => 'SaaS Master Admin',
            'email' => 'saas.admin@rongdhonu.net',
            'role' => 'super_admin',
            'status' => 'active',
            'password' => Hash::make('secret_platform_pass'),
        ]);

        $response = $this->actingAs($platformAdmin, 'platform')->get(route('platform.tenants.index'));
        $response->assertOk();
        $response->assertSee($this->tenantA->name);
        $response->assertSee($this->tenantB->name);

        // 3. Regular Tenant B dashboard hides SaaS Master sidebar link
        $dashboardResponse = $this->actingAs($this->ownerB)->get(route('admin.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertDontSee(route('platform.dashboard'));
    }

    /**
     * 12. TENANT A DATA REMAINS COMPLETELY INTACT AND UNAFFECTED
     */
    public function test_tenant_a_data_remains_completely_intact(): void
    {
        $response = $this->actingAs($this->ownerA)->get(route('admin.dashboard'));
        $response->assertOk();

        $customerResponse = $this->actingAs($this->ownerA)->get(route('admin.customers.index'));
        $customerResponse->assertOk();
        $customerResponse->assertSee($this->customerA->full_name);
        $customerResponse->assertSee($this->customerA->customer_code);

        $routerResponse = $this->actingAs($this->ownerA)->get(route('admin.routers.index'));
        $routerResponse->assertOk();
        $routerResponse->assertSee($this->routerA->name);

        $billResponse = $this->actingAs($this->ownerA)->get(route('admin.bills.index'));
        $billResponse->assertOk();
        $billResponse->assertSee($this->billA->bill_number);

        $paymentResponse = $this->actingAs($this->ownerA)->get(route('admin.payments.index'));
        $paymentResponse->assertOk();
        $paymentResponse->assertSee($this->paymentA->payment_number);
    }
}
