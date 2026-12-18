<?php

namespace Tests\Feature;

use App\Models\BandwidthCustomer;
use App\Models\BandwidthProvider;
use App\Models\BandwidthPurchaseBill;
use App\Models\BandwidthSaleInvoice;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch3FeaturesAndNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->staffUser = User::where('email', 'staff@rongdhonu.net')->first()
            ?? User::factory()->create([
                'name' => 'ViewOnly Staff',
                'email' => 'staff_b3_'.uniqid().'@rongdhonu.net',
                'phone' => '01700'.rand(100000, 999999),
                'user_type' => 'staff',
                'status' => 'active',
            ]);
    }

    public function test_sidebar_contains_bandwidth_buy_menu_and_submenus(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $response->assertSee(route('admin.bandwidth-buy.providers.index'));
        $response->assertSee(route('admin.bandwidth-buy.services.index'));
        $response->assertSee(route('admin.bandwidth-buy.bills.index'));
        $response->assertSee(route('admin.bandwidth-buy.report'));
    }

    public function test_sidebar_contains_bandwidth_sale_menu_and_submenus(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $response->assertSee(route('admin.bandwidth-sale.customers.index'));
        $response->assertSee(route('admin.bandwidth-sale.invoices.index'));
        $response->assertSee(route('admin.bandwidth-sale.report'));
    }

    public function test_sidebar_contains_admin_expandable_menu_matching_reference_screenshot(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $response->assertSee(route('admin.staff.create'));
        $response->assertSee(route('admin.roles.create'));
        $response->assertSee(route('admin.users.create'));
        $response->assertSee(route('admin.staff.index'));
        $response->assertSee(route('admin.exports.index'));
        $response->assertSee(route('admin.areas.index'));
        $response->assertSee(route('admin.marketing-users.index'));
        $response->assertSee(route('admin.roles.index'));
        $response->assertSee(route('admin.roles.permissions'));
        $response->assertSee(route('admin.settings.index'));
        $response->assertSee(route('admin.users.index'));
    }

    public function test_bandwidth_buy_provider_lifecycle(): void
    {
        // 1. Index
        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.providers.index'));
        $response->assertStatus(200);

        // 2. Store
        $storeRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-buy.providers.store'), [
            'name' => 'Summit Communications ITC',
            'provider_code' => 'SUM-ITC-01',
            'upstream_type' => 'ITC',
            'contact_person' => 'Jamil Chowdhury',
            'phone' => '01811223344',
            'email' => 'noc@summit.net',
            'status' => 'active',
        ]);
        $storeRes->assertRedirect(route('admin.bandwidth-buy.providers.index'));

        $this->assertDatabaseHas('bandwidth_providers', [
            'name' => 'Summit Communications ITC',
            'provider_code' => 'SUM-ITC-01',
        ]);

        $provider = BandwidthProvider::where('provider_code', 'SUM-ITC-01')->firstOrFail();

        // 3. Update
        $updateRes = $this->actingAs($this->superAdmin)->put(route('admin.bandwidth-buy.providers.update', $provider), [
            'name' => 'Summit Communications ITC Ltd',
            'provider_code' => 'SUM-ITC-01',
            'upstream_type' => 'ITC',
            'contact_person' => 'Jamil Chowdhury',
            'phone' => '01811223344',
            'status' => 'active',
        ]);
        $updateRes->assertRedirect(route('admin.bandwidth-buy.providers.index'));

        $this->assertDatabaseHas('bandwidth_providers', [
            'id' => $provider->id,
            'name' => 'Summit Communications ITC Ltd',
        ]);
    }

    public function test_bandwidth_buy_service_lifecycle(): void
    {
        $provider = BandwidthProvider::create([
            'name' => 'Fiber@Home NTTN',
            'provider_code' => 'FAH-01',
            'upstream_type' => 'NTTN',
            'phone' => '01900112233',
            'status' => 'active',
        ]);

        // 1. Index
        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.services.index'));
        $response->assertStatus(200);

        // 2. Store
        $storeRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-buy.services.store'), [
            'provider_id' => $provider->id,
            'service_name' => '10G Dark Fiber Transmission',
            'circuit_id' => 'CKT-FAH-882',
            'capacity_mbps' => 10000,
            'monthly_cost' => 120000,
            'billing_cycle' => 'monthly',
            'allocation_type' => 'TRANSMISSION',
            'status' => 'active',
        ]);
        $storeRes->assertRedirect(route('admin.bandwidth-buy.services.index'));

        $this->assertDatabaseHas('bandwidth_purchase_services', [
            'bandwidth_provider_id' => $provider->id,
            'service_name' => '10G Dark Fiber Transmission',
            'capacity_mbps' => 10000,
        ]);
    }

    public function test_bandwidth_buy_bill_and_payment_financial_expense_integration(): void
    {
        $provider = BandwidthProvider::create([
            'name' => 'Mango Teleservices IIG',
            'provider_code' => 'MNG-01',
            'upstream_type' => 'IIG',
            'phone' => '01711002233',
            'status' => 'active',
        ]);

        // Create purchase bill with partial initial payment
        $billRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-buy.bills.store'), [
            'provider_id' => $provider->id,
            'bill_number' => 'BILL-MNG-202610-01',
            'billing_period' => '2026-10',
            'bill_date' => '2026-10-01',
            'amount' => 50000,
            'paid_amount' => 20000,
            'payment_method' => 'bank_transfer',
            'reference_no' => 'TXN-BNK-994',
            'notes' => 'Bandwidth Procurement October',
        ]);
        $billRes->assertRedirect(route('admin.bandwidth-buy.bills.index'));

        $bill = BandwidthPurchaseBill::where('bill_number', 'BILL-MNG-202610-01')->firstOrFail();
        $this->assertEquals('partial', $bill->status);
        $this->assertEquals(30000, $bill->due_amount);
        $this->assertNotNull($bill->financial_transaction_id);

        // Verify expense ledger posting
        $this->assertDatabaseHas('financial_transactions', [
            'id' => $bill->financial_transaction_id,
            'type' => 'expense',
            'amount' => 20000,
            'reference' => $bill->bill_number,
        ]);

        // Pay remaining due
        $payRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-buy.bills.payment', $bill), [
            'amount' => 30000,
            'payment_date' => '2026-10-05',
            'payment_method' => 'bank_transfer',
            'reference_no' => 'TXN-BNK-995',
            'notes' => 'Settled remaining balance',
        ]);
        $payRes->assertRedirect(route('admin.bandwidth-buy.bills.index'));

        $bill->refresh();
        $this->assertEquals('paid', $bill->status);
        $this->assertEquals(0, $bill->due_amount);
        $this->assertEquals(50000, $bill->paid_amount);

        // Verify financial transaction amount was updated, avoiding duplicate entries
        $this->assertDatabaseHas('financial_transactions', [
            'id' => $bill->financial_transaction_id,
            'type' => 'expense',
            'amount' => 50000,
        ]);
    }

    public function test_bandwidth_sale_customer_and_invoice_workflow(): void
    {
        // 1. Create Bandwidth Sale Customer
        $custRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-sale.customers.store'), [
            'company_name' => 'Metro Cyber Net Ltd',
            'customer_code' => 'MCN-001',
            'client_type' => 'sub_isp',
            'contact_person' => 'Nazmul Huda',
            'phone' => '01888999000',
            'email' => 'billing@metrocyber.net',
            'committed_bandwidth_mbps' => 250,
            'rate_per_mbps' => 300,
            'monthly_fixed_charge' => 5000,
            'billing_cycle' => 'monthly',
            'status' => 'active',
        ]);
        $custRes->assertRedirect(route('admin.bandwidth-sale.customers.index'));

        $customer = BandwidthCustomer::where('customer_code', 'MCN-001')->firstOrFail();

        // 2. Generate Sale Invoice
        $invRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-sale.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-BWS-202610-001',
            'billing_period' => '2026-10',
            'invoice_date' => '2026-10-01',
            'service_details' => '250 Mbps Dedicated Internet Bandwidth',
            'capacity_mbps' => 250,
            'rate_per_mbps' => 300,
            'additional_charges' => 5000,
            'discount' => 1000,
            'paid_amount' => 30000,
            'payment_method' => 'bank_transfer',
            'reference_no' => 'CHQ-44912',
        ]);
        $invRes->assertRedirect(route('admin.bandwidth-sale.invoices.index'));

        $invoice = BandwidthSaleInvoice::where('invoice_number', 'INV-BWS-202610-001')->firstOrFail();
        // Total = (250 * 300) + 5000 - 1000 = 79000
        $this->assertEquals(79000, $invoice->total_amount);
        $this->assertEquals(49000, $invoice->due_amount);
        $this->assertEquals('partial', $invoice->status);
        $this->assertNotNull($invoice->financial_transaction_id);

        // Verify Income Ledger Posting
        $this->assertDatabaseHas('financial_transactions', [
            'id' => $invoice->financial_transaction_id,
            'type' => 'income',
            'amount' => 30000,
            'reference' => $invoice->invoice_number,
        ]);

        // 3. Print Invoice View
        $printRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.invoices.print', $invoice));
        $printRes->assertStatus(200);
        $printRes->assertSee('INV-BWS-202610-001');
        $printRes->assertSee('Metro Cyber Net Ltd');
        $printRes->assertSee('79,000.00');

        // 4. Collect Remaining Due Payment
        $payRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-sale.invoices.payment', $invoice), [
            'amount' => 49000,
            'payment_date' => '2026-10-06',
            'payment_method' => 'cheque',
            'reference_no' => 'CHQ-44913',
            'notes' => 'Full clearance',
        ]);
        $payRes->assertRedirect(route('admin.bandwidth-sale.invoices.index'));

        $invoice->refresh();
        $this->assertEquals('paid', $invoice->status);
        $this->assertEquals(0, $invoice->due_amount);
        $this->assertEquals(79000, $invoice->paid_amount);

        // Check updated Income transaction, zero duplicate entry
        $this->assertDatabaseHas('financial_transactions', [
            'id' => $invoice->financial_transaction_id,
            'type' => 'income',
            'amount' => 79000,
        ]);
    }

    public function test_bandwidth_reports_and_csv_exports(): void
    {
        // Buy report
        $buyRepRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.report'));
        $buyRepRes->assertStatus(200);

        $buyCsvRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.report', ['export' => 'csv']));
        $buyCsvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', strtolower($buyCsvRes->headers->get('content-type')));

        // Sale report
        $saleRepRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.report'));
        $saleRepRes->assertStatus(200);

        $saleCsvRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.report', ['export' => 'csv']));
        $saleCsvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', strtolower($saleCsvRes->headers->get('content-type')));
    }

    public function test_admin_users_and_marketing_users_management(): void
    {
        $role = Role::firstOrCreate(['name' => 'Marketing Officer', 'slug' => 'marketing-officer']);

        // Users index
        $usersIndex = $this->actingAs($this->superAdmin)->get(route('admin.users.index'));
        $usersIndex->assertStatus(200);

        // Users create view
        $createView = $this->actingAs($this->superAdmin)->get(route('admin.users.create'));
        $createView->assertStatus(200);

        // Store user
        $storeRes = $this->actingAs($this->superAdmin)->post(route('admin.users.store'), [
            'name' => 'Rakib Marketing Agent',
            'email' => 'rakib.sales@rongdhonu.net',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role_id' => $role->id,
            'phone' => '01711223399',
            'status' => 'active',
        ]);
        $storeRes->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'name' => 'Rakib Marketing Agent',
            'email' => 'rakib.sales@rongdhonu.net',
        ]);

        // Marketing Users view
        $marketingRes = $this->actingAs($this->superAdmin)->get(route('admin.marketing-users.index'));
        $marketingRes->assertStatus(200);
        $marketingRes->assertSee('Rakib Marketing Agent');
    }

    public function test_admin_roles_and_permissions_matrix(): void
    {
        // 1. Roles create view
        $resCreate = $this->actingAs($this->superAdmin)->get(route('admin.roles.create'));
        $resCreate->assertStatus(200);

        // 2. Store Role
        $resStore = $this->actingAs($this->superAdmin)->post(route('admin.roles.store'), [
            'name' => 'Zone Billing Manager',
            'description' => 'Collects bills and manages invoices',
            'permissions' => ['billing.view', 'billing.create', 'finance.view'],
        ]);
        $resStore->assertRedirect(route('admin.roles.index'));

        $role = Role::where('name', 'Zone Billing Manager')->firstOrFail();
        $this->assertTrue($role->hasPermission('billing.view'));
        $this->assertFalse($role->hasPermission('network.manage'));

        // 3. Permissions Matrix View
        $matrixRes = $this->actingAs($this->superAdmin)->get(route('admin.roles.permissions'));
        $matrixRes->assertStatus(200);
        $matrixRes->assertSee('Zone Billing Manager');
    }

    public function test_admin_central_file_exports(): void
    {
        $resIndex = $this->actingAs($this->superAdmin)->get(route('admin.exports.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertSee('Subscriber Directory');

        // Test customer download
        $dlCust = $this->actingAs($this->superAdmin)->get(route('admin.exports.download', ['type' => 'customers']));
        $dlCust->assertStatus(200);
        $this->assertStringContainsString('text/csv', strtolower($dlCust->headers->get('content-type')));

        // Test general ledger download
        $dlLedger = $this->actingAs($this->superAdmin)->get(route('admin.exports.download', ['type' => 'general_ledger']));
        $dlLedger->assertStatus(200);
        $this->assertStringContainsString('text/csv', strtolower($dlLedger->headers->get('content-type')));
    }

    public function test_localization_for_batch_3_navigation(): void
    {
        app()->setLocale('en');
        $this->assertEquals('Bandwidth Buy', __('navigation.bandwidth_buy'));
        $this->assertEquals('Provider', __('navigation.provider'));
        $this->assertEquals('Bandwidth Sale', __('navigation.bandwidth_sale'));
        $this->assertEquals('Add Employee', __('navigation.add_employee'));
        $this->assertEquals('File Export', __('navigation.file_export'));
        $this->assertEquals('Marketing Users', __('navigation.marketing_users'));

        app()->setLocale('bn');
        $this->assertEquals('ব্যান্ডউইথ ক্রয়', __('navigation.bandwidth_buy'));
        $this->assertEquals('প্রোভাইডার', __('navigation.provider'));
        $this->assertEquals('ব্যান্ডউইথ বিক্রয়', __('navigation.bandwidth_sale'));
        $this->assertEquals('কর্মচারী যুক্ত করুন', __('navigation.add_employee'));
        $this->assertEquals('ফাইল এক্সপোর্ট', __('navigation.file_export'));
        $this->assertEquals('মার্কেটিং ইউজার', __('navigation.marketing_users'));
    }

    public function test_unauthorized_staff_cannot_manage_bandwidth_or_admin_features(): void
    {
        // Unprivileged staff cannot store providers
        $res = $this->actingAs($this->staffUser)->post(route('admin.bandwidth-buy.providers.store'), [
            'name' => 'Illegal Provider',
        ]);
        $res->assertStatus(403);

        // Unprivileged staff cannot store users
        $resUser = $this->actingAs($this->staffUser)->post(route('admin.users.store'), [
            'name' => 'Illegal User',
        ]);
        $resUser->assertStatus(403);
    }
}
