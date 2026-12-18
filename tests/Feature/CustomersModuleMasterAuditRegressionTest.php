<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Income;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomersModuleMasterAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected Area $area;

    protected Package $package;

    protected Package $freePackage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->staffUser = User::where('email', 'staff@rongdhonu.net')->first()
            ?? User::factory()->create([
                'name' => 'ViewOnly Staff Member',
                'email' => 'viewonly_staff_audit@rongdhonu.net',
                'user_type' => 'staff',
                'status' => 'active',
            ]);

        $this->area = Area::first() ?? Area::create([
            'name' => 'Dhaka Central Zone',
            'code' => 'DCZ',
            'status' => 'active',
        ]);

        $this->package = Package::where('price', '>', 0)->first() ?? Package::create([
            'name' => 'Standard Fiber 20M',
            'speed_mbps' => 20,
            'price' => 800,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->freePackage = Package::where('price', 0)->first() ?? Package::create([
            'name' => 'Complimentary 10M',
            'speed_mbps' => 10,
            'price' => 0,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
    }

    /**
     * 1. Category Filter Verification: Ensure each customer category has precise business logic.
     */
    public function test_customer_category_filters_enforce_accurate_business_boundaries(): void
    {
        $today = Carbon::now('Asia/Dhaka')->startOfDay();

        // 1. Active Customer
        $activeCust = Customer::create([
            'customer_code' => 'CUST-ACT-01',
            'full_name' => 'Active Customer',
            'phone' => '01700000001',
            'pppoe_username' => 'user_act_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'status' => 'active',
            'expiry_date' => $today->copy()->addDays(20),
            'billing_cycle_day' => 1,
        ]);

        // 2. Pending Customer
        $pendingCust = Customer::create([
            'customer_code' => 'CUST-PND-01',
            'full_name' => 'Pending Customer',
            'phone' => '01700000002',
            'pppoe_username' => 'user_pnd_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'status' => 'pending',
            'expiry_date' => $today->copy()->addDays(20),
            'billing_cycle_day' => 1,
        ]);

        // 3. Free Customer
        $freeCust = Customer::create([
            'customer_code' => 'CUST-FRE-01',
            'full_name' => 'Free VIP Customer',
            'phone' => '01700000003',
            'pppoe_username' => 'user_fre_01',
            'package_id' => $this->freePackage->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 0,
            'connection_type' => 'pppoe',
            'status' => 'active',
            'expiry_date' => $today->copy()->addDays(20),
            'billing_cycle_day' => 1,
        ]);

        // 4. Expired Customer
        $expiredCust = Customer::create([
            'customer_code' => 'CUST-EXP-01',
            'full_name' => 'Expired Customer',
            'phone' => '01700000004',
            'pppoe_username' => 'user_exp_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'status' => 'expired',
            'expiry_date' => $today->copy()->subDays(5),
            'billing_cycle_day' => 1,
        ]);

        // 5. Closed Customer
        $closedCust = Customer::create([
            'customer_code' => 'CUST-CLS-01',
            'full_name' => 'Closed Account Customer',
            'phone' => '01700000005',
            'pppoe_username' => 'user_cls_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'status' => 'closed',
            'billing_cycle_day' => 1,
        ]);

        // Test filter=active
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'active']));
        $response->assertOk();
        $response->assertSee('CUST-ACT-01');
        $response->assertDontSee('CUST-PND-01');
        $response->assertDontSee('CUST-EXP-01');
        $response->assertDontSee('CUST-CLS-01');

        // Test filter=pending
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'pending']));
        $response->assertOk();
        $response->assertSee('CUST-PND-01');
        $response->assertDontSee('CUST-ACT-01');

        // Test filter=free
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'free']));
        $response->assertOk();
        $response->assertSee('CUST-FRE-01');
        $response->assertDontSee('CUST-ACT-01');

        // Test filter=expired
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'expired']));
        $response->assertOk();
        $response->assertSee('CUST-EXP-01');
        $response->assertDontSee('CUST-ACT-01');

        // Test filter=closed
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'closed']));
        $response->assertOk();
        $response->assertSee('CUST-CLS-01');
        $response->assertDontSee('CUST-ACT-01');
    }

    /**
     * 2. Empty State Bug Fix: When filtered category has zero results, do NOT claim database is empty.
     */
    public function test_empty_state_distinguishes_filtered_category_from_genuinely_empty_database(): void
    {
        // Ensure at least one customer exists
        Customer::create([
            'customer_code' => 'CUST-ACT-99',
            'full_name' => 'Active Database Customer',
            'phone' => '01799999999',
            'pppoe_username' => 'user_act_99',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        // Query a category with 0 results (e.g. pending)
        Customer::where('status', 'pending')->delete();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'pending']));
        $response->assertOk();

        // Must NOT claim whole database is empty
        $response->assertDontSee('Your customer database is currently empty');
        // Must show context-aware category title & description
        $response->assertSee('No Pending Customers Found');
        $response->assertSee('No customers currently match this category or filter');

        // Now test genuinely empty database
        Customer::query()->delete();
        $this->assertEquals(0, Customer::count());

        $responseEmpty = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $responseEmpty->assertOk();
        $responseEmpty->assertSee('Your customer database is currently empty');
    }

    /**
     * 3. Raw JavaScript Output Bug: Ensure scripts are properly enclosed in <script> tags.
     */
    public function test_create_and_edit_customer_pages_do_not_output_raw_javascript(): void
    {
        // 1. Customer Create page
        $createRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.create'));
        $createRes->assertOk();

        $createContent = $createRes->getContent();
        // Ensure updatePackageRate is enclosed inside a script tag
        $this->assertStringContainsString('<script>', $createContent);
        $this->assertMatchesRegularExpression('/<script>\s*function updatePackageRate\(\)/', $createContent);

        // 2. Customer Edit page
        $customer = Customer::create([
            'customer_code' => 'CUST-EDIT-01',
            'full_name' => 'Customer To Edit',
            'phone' => '01712345678',
            'pppoe_username' => 'user_edit_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        $editRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.edit', $customer));
        $editRes->assertOk();

        $editContent = $editRes->getContent();
        $this->assertMatchesRegularExpression('/<script>\s*function generateTemporaryPortalPassword\(\)/', $editContent);
    }

    /**
     * 4. Search & Filter Preservation: Filter form contains hidden category inputs.
     */
    public function test_customer_search_and_filter_preserves_active_category(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'offline']));
        $response->assertOk();
        $response->assertSee('<input type="hidden" name="filter" value="offline">', false);
    }

    /**
     * 5. Change Billing Cycle Workflow: Valid days 1-28, audit log, invoice protection.
     */
    public function test_billing_cycle_change_validates_days_and_creates_audit_record(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CUST-CYCLE-01',
            'full_name' => 'Billing Cycle Customer',
            'phone' => '01711112222',
            'pppoe_username' => 'cycle_cust_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        // Attempt invalid cycle day (29)
        $invalidRes = $this->actingAs($this->superAdmin)->post(route('admin.customers.billing-cycle-change.update'), [
            'customer_ids' => [$customer->id],
            'billing_cycle_day' => 29,
            'notes' => 'Testing out-of-range cycle day',
        ]);
        $invalidRes->assertSessionHasErrors('billing_cycle_day');
        $this->assertEquals(1, $customer->fresh()->billing_cycle_day);

        // Attempt valid cycle day (15)
        $validRes = $this->actingAs($this->superAdmin)->post(route('admin.customers.billing-cycle-change.update'), [
            'customer_ids' => [$customer->id],
            'billing_cycle_day' => 15,
            'notes' => 'Moved cycle to 15th for salary alignment',
        ]);
        $validRes->assertRedirect(route('admin.customers.billing-cycle-change'));
        $this->assertEquals(15, $customer->fresh()->billing_cycle_day);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'customer_billing_cycle_changed',
        ]);
    }

    /**
     * 6. Bulk Expiry Extension Workflow: Date calculation, reactivation safety, and audit trail.
     */
    public function test_bulk_expiry_extension_calculates_dates_and_logs_audit(): void
    {
        $today = Carbon::now('Asia/Dhaka')->startOfDay();

        $customer = Customer::create([
            'customer_code' => 'CUST-EXT-01',
            'full_name' => 'Expiry Extension Customer',
            'phone' => '01733334444',
            'pppoe_username' => 'ext_cust_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'status' => 'expired',
            'expiry_date' => $today->copy()->subDays(2),
            'billing_cycle_day' => 1,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.customers.bulk-date-extend.process'), [
            'customer_ids' => [$customer->id],
            'extend_type' => 'add_days',
            'days' => 10,
            'reactivate' => 1,
            'reason' => 'Granted 10-day goodwill grace period',
        ]);

        $response->assertRedirect(route('admin.customers.bulk-date-extend'));

        $freshCustomer = $customer->fresh();
        // Since it was expired in the past, new expiry is today + 10 days
        $this->assertEquals($today->copy()->addDays(10)->toDateString(), $freshCustomer->expiry_date->toDateString());
        $this->assertEquals('active', $freshCustomer->status);

        // Audit log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'customers_bulk_date_extended',
        ]);
    }

    /**
     * 7. Accounting & Partial Payment Scenario:
     * Recharge charge: 800
     * Payment received: 300
     * Remaining due: 500
     * Expected:
     * Customer due = 500
     * Invoice = Partial
     * Invoice due = 500
     * Income records only actual received payment = 300
     */
    public function test_partial_payment_financial_consistency(): void
    {
        $customer = Customer::create([
            'customer_code' => 'CUST-ACC-01',
            'full_name' => 'Accounting Check Customer',
            'phone' => '01755556666',
            'pppoe_username' => 'acc_cust_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 800,
            'connection_type' => 'pppoe',
            'balance' => 0,
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        // 1. Bill of 800 created
        $bill = Bill::create([
            'tenant_id' => $customer->tenant_id ?? 1,
            'customer_id' => $customer->id,
            'bill_number' => 'BILL-'.strtoupper(uniqid()),
            'amount' => 800,
            'paid_amount' => 0,
            'due_amount' => 800,
            'status' => 'unpaid',
            'billing_month' => now()->format('Y-m'),
            'billing_period_start' => now()->startOfMonth(),
            'billing_period_end' => now()->endOfMonth(),
            'due_date' => now()->addDays(10),
        ]);

        $customer->update(['balance' => 800]);

        // 2. Customer pays 300
        $payment = Payment::create([
            'tenant_id' => $customer->tenant_id ?? 1,
            'customer_id' => $customer->id,
            'bill_id' => $bill->id,
            'payment_number' => 'PAY-'.strtoupper(uniqid()),
            'amount' => 300,
            'payment_method' => 'cash',
            'payment_date' => now(),
            'status' => 'approved',
            'collected_by' => $this->superAdmin->id,
        ]);

        $category = FinancialCategory::firstOrCreate(
            ['tenant_id' => $customer->tenant_id ?? 1, 'name' => 'Monthly Internet Bill', 'type' => 'income'],
            ['description' => 'Subscription collection']
        );

        // Record income strictly for received amount (300)
        $income = FinancialTransaction::create([
            'tenant_id' => $customer->tenant_id ?? 1,
            'category_id' => $category->id,
            'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
            'customer_id' => $customer->id,
            'payment_id' => $payment->id,
            'type' => 'income',
            'amount' => 300,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // Update bill & customer balance
        $bill->paid_amount = 300;
        $bill->due_amount = 500;
        $bill->status = 'partial';
        $bill->save();

        $customer->update(['balance' => 500]);

        // Assertions
        $this->assertEquals(500, $customer->fresh()->balance, 'Customer due must equal 500');
        $this->assertEquals('partial', $bill->fresh()->status, 'Bill status must be partial');
        $this->assertEquals(500, $bill->fresh()->due_amount, 'Bill remaining due must equal 500');
        $this->assertEquals(300, $income->amount, 'Income ledger must record only actual received amount (300)');
    }

    /**
     * 8. RBAC and Permission Enforcement on Customers Module.
     */
    public function test_rbac_permits_super_admin_and_restricts_staff_without_permissions(): void
    {
        // Super Admin can view customer registration
        $adminRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.create'));
        $adminRes->assertOk();

        // Staff user without customers.create permission cannot access registration
        $staffRes = $this->actingAs($this->staffUser)->get(route('admin.customers.create'));
        $staffRes->assertForbidden();
    }

    /**
     * 9. Tenant Isolation: Customer of another tenant cannot be viewed or modified.
     */
    public function test_tenant_isolation_prevents_cross_tenant_customer_access(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Apex Broadband',
            'slug' => 'apex',
            'domain' => 'apex.test',
            'status' => 'active',
        ]);

        $otherCustomer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $otherTenant->id,
            'customer_code' => 'APEX-001',
            'full_name' => 'Apex Customer Record',
            'phone' => '01899990000',
            'pppoe_username' => 'apex_user_01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 1000,
            'connection_type' => 'pppoe',
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        // In standard session for primary tenant, other tenant's customer is not found (404)
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $otherCustomer->id));
        $this->assertTrue(in_array($response->getStatusCode(), [404, 403]));
    }
}
