<?php

namespace Tests\Feature;

use App\Models\BandwidthCustomer;
use App\Models\BandwidthSaleInvoice;
use App\Models\FinancialTransaction;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BandwidthSaleModuleAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $unauthorizedStaff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->unauthorizedStaff = User::factory()->create([
            'name' => 'Restricted Operator',
            'email' => 'restricted_sale_'.uniqid().'@rongdhonu.net',
            'user_type' => 'technician',
            'status' => 'active',
        ]);
    }

    public function test_customer_page_loads_with_zero_records_and_correct_stats_keys(): void
    {
        // Ensure no customers exist
        $this->assertEquals(0, BandwidthCustomer::count());

        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.customers.index'));

        // MUST return 200 without Undefined array key "total_customers"
        $response->assertStatus(200);
        $response->assertSee('Bandwidth Sale — Customer');
        $response->assertSee('Total Customers');
        $response->assertSee('Active Customers');
        $response->assertSee('Sold Capacity');
        $response->assertSee('Total Receivables');
        $response->assertSee('No Bandwidth Customers Found');
    }

    public function test_customer_creation_search_and_stats_reflection(): void
    {
        $customerData = [
            'company_name' => 'Apex Mega Corp',
            'customer_code' => 'BWC-APEX-01',
            'contact_person' => 'Tariqul Islam',
            'phone' => '01899112233',
            'email' => 'noc@apexcorp.com',
            'allocated_bandwidth_mbps' => 500,
            'rate_per_mbps' => 300.00,
            'status' => 'active',
            'address' => 'Tejgaon I/A, Dhaka',
        ];

        $storeRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-sale.customers.store'), $customerData);
        $storeRes->assertRedirect(route('admin.bandwidth-sale.customers.index'));

        $this->assertDatabaseHas('bandwidth_customers', [
            'company_name' => 'Apex Mega Corp',
            'allocated_bandwidth_mbps' => 500,
            'rate_per_mbps' => 300.00,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.customers.index'));
        $response->assertStatus(200);
        $response->assertSee('Apex Mega Corp');
        $response->assertSee('BWC-APEX-01');
        $response->assertSee('500 Mbps');

        // Test search filter
        $searchRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.customers.index', ['search' => 'Apex']));
        $searchRes->assertStatus(200);
        $searchRes->assertSee('Apex Mega Corp');

        $searchMiss = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.customers.index', ['search' => 'NonExistentXYZ']));
        $searchMiss->assertStatus(200);
        $searchMiss->assertDontSee('Apex Mega Corp');
    }

    public function test_sale_invoices_page_loads_with_zero_records(): void
    {
        $this->assertEquals(0, BandwidthSaleInvoice::count());

        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.invoices.index'));
        $response->assertStatus(200);
        $response->assertSee('Total Invoiced');
        $response->assertSee('Total Collected');
        $response->assertSee('Outstanding Receivable');
        $response->assertSee('No Sale Invoices Recorded');
    }

    public function test_sale_invoice_creation_calculations_and_income_ledger_integration(): void
    {
        $customer = BandwidthCustomer::create([
            'company_name' => 'Delta Reseller Net',
            'customer_code' => 'BWC-DELTA-01',
            'phone' => '01711002233',
            'allocated_bandwidth_mbps' => 200,
            'rate_per_mbps' => 250.00,
            'status' => 'active',
        ]);

        $postData = [
            'customer_id' => $customer->id,
            'invoice_number' => 'BWS-202610-0001',
            'billing_period' => '2026-10',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'service_details' => 'Dedicated 200 Mbps IP Transit Link',
            'capacity_mbps' => 200,
            'rate_per_mbps' => 250.00,
            'additional_charges' => 5000.00, // vat_tax
            'discount' => 1000.00,
            'paid_amount' => 20000.00,
            'payment_method' => 'bank_transfer',
            'notes' => 'Partial upfront token collection',
        ];

        // Total = (200 * 250) + 5000 - 1000 = 50000 + 5000 - 1000 = 54000
        // Paid = 20000, Due = 34000 => Status = partial
        $storeRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-sale.invoices.store'), $postData);
        $storeRes->assertRedirect(route('admin.bandwidth-sale.invoices.index'));

        $invoice = BandwidthSaleInvoice::where('invoice_number', 'BWS-202610-0001')->first();
        $this->assertNotNull($invoice);
        $this->assertEquals(54000.00, (float) $invoice->total_amount);
        $this->assertEquals(20000.00, (float) $invoice->paid_amount);
        $this->assertEquals(34000.00, (float) $invoice->due_amount);
        $this->assertEquals('partial', $invoice->status);

        // Verify Income Ledger (FinancialTransaction) entry for paid amount ONLY
        $this->assertNotNull($invoice->financial_transaction_id);
        $txn = FinancialTransaction::find($invoice->financial_transaction_id);
        $this->assertNotNull($txn);
        $this->assertEquals('income', $txn->type);
        $this->assertEquals(20000.00, (float) $txn->amount);

        // Verify index page displays invoice
        $indexRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.invoices.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('BWS-202610-0001');
        $indexRes->assertSee('Delta Reseller Net');
        $indexRes->assertSee('54,000.00');
        $indexRes->assertSee('20,000.00');
        $indexRes->assertSee('34,000.00');
        $indexRes->assertSee('Partial');
    }

    public function test_sale_invoice_collection_payment_settlement_workflow(): void
    {
        $customer = BandwidthCustomer::create([
            'company_name' => 'Metro Cyber Link',
            'customer_code' => 'BWC-METRO-01',
            'phone' => '01911223344',
            'allocated_bandwidth_mbps' => 100,
            'rate_per_mbps' => 300.00,
            'status' => 'active',
        ]);

        $invoice = BandwidthSaleInvoice::create([
            'invoice_number' => 'BWS-SETTLE-001',
            'bandwidth_customer_id' => $customer->id,
            'billing_period_start' => now()->startOfMonth()->toDateString(),
            'billing_period_end' => now()->endOfMonth()->toDateString(),
            'invoice_date' => now()->toDateString(),
            'service_details' => 'Corporate Pipe',
            'capacity_mbps' => 100,
            'rate_per_mbps' => 300.00,
            'subtotal' => 30000.00,
            'total_amount' => 30000.00,
            'paid_amount' => 0.00,
            'due_amount' => 30000.00,
            'status' => 'unpaid',
        ]);

        $payData = [
            'amount' => 30000.00,
            'payment_method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'reference_no' => 'CHQ-METRO-CLEAR',
        ];

        $payRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-sale.invoices.payment', $invoice), $payData);
        $payRes->assertRedirect(route('admin.bandwidth-sale.invoices.index'));

        $invoice->refresh();
        $this->assertEquals(30000.00, (float) $invoice->paid_amount);
        $this->assertEquals(0.00, (float) $invoice->due_amount);
        $this->assertEquals('paid', $invoice->status);

        // Verify Income Ledger updated
        $this->assertNotNull($invoice->financial_transaction_id);
        $txn = FinancialTransaction::find($invoice->financial_transaction_id);
        $this->assertNotNull($txn);
        $this->assertEquals(30000.00, (float) $txn->amount);
        $this->assertEquals('income', $txn->type);
    }

    public function test_sale_invoice_printable_view(): void
    {
        $customer = BandwidthCustomer::create([
            'company_name' => 'Fast Track Networks',
            'customer_code' => 'BWC-FAST-01',
            'phone' => '01511223344',
            'allocated_bandwidth_mbps' => 100,
            'rate_per_mbps' => 200.00,
            'status' => 'active',
        ]);

        $invoice = BandwidthSaleInvoice::create([
            'invoice_number' => 'BWS-PRINT-001',
            'bandwidth_customer_id' => $customer->id,
            'billing_period_start' => now()->startOfMonth()->toDateString(),
            'billing_period_end' => now()->endOfMonth()->toDateString(),
            'invoice_date' => now()->toDateString(),
            'service_details' => 'Dedicated Bandwidth Lease',
            'capacity_mbps' => 100,
            'rate_per_mbps' => 200.00,
            'subtotal' => 20000.00,
            'total_amount' => 20000.00,
            'paid_amount' => 20000.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        $res = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.invoices.print', $invoice));
        $res->assertStatus(200);
        $res->assertSee('BWS-PRINT-001');
        $res->assertSee('Fast Track Networks');
        $res->assertSee('PAID');
    }

    public function test_sale_report_loads_filters_and_exports_csv(): void
    {
        $customer = BandwidthCustomer::create([
            'company_name' => 'Report Client Corp',
            'customer_code' => 'BWC-REP-01',
            'phone' => '01700998877',
            'allocated_bandwidth_mbps' => 50,
            'rate_per_mbps' => 400.00,
            'status' => 'active',
        ]);

        BandwidthSaleInvoice::create([
            'invoice_number' => 'BWS-REP-1001',
            'bandwidth_customer_id' => $customer->id,
            'billing_period_start' => now()->startOfMonth()->toDateString(),
            'billing_period_end' => now()->endOfMonth()->toDateString(),
            'invoice_date' => now()->toDateString(),
            'service_details' => 'Leased Line',
            'capacity_mbps' => 50,
            'rate_per_mbps' => 400.00,
            'subtotal' => 20000.00,
            'total_amount' => 20000.00,
            'paid_amount' => 15000.00,
            'due_amount' => 5000.00,
            'status' => 'partial',
        ]);

        $repRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.report'));
        $repRes->assertStatus(200);
        $repRes->assertSee('BWS-REP-1001');
        $repRes->assertSee('Report Client Corp');
        $repRes->assertSee('20,000.00');
        $repRes->assertSee('15,000.00');
        $repRes->assertSee('5,000.00');

        // Test CSV Export
        $csvRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-sale.report', ['export' => 'csv']));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', strtolower($csvRes->headers->get('content-type')));
        $this->assertStringContainsString('BWS-REP-1001', $csvRes->getContent());
        $this->assertStringContainsString('Report Client Corp', $csvRes->getContent());
    }

    public function test_unauthorized_user_is_restricted_from_bandwidth_sale(): void
    {
        $resCust = $this->actingAs($this->unauthorizedStaff)->get(route('admin.bandwidth-sale.customers.index'));
        $resCust->assertStatus(403);

        $resInv = $this->actingAs($this->unauthorizedStaff)->get(route('admin.bandwidth-sale.invoices.index'));
        $resInv->assertStatus(403);

        $resRep = $this->actingAs($this->unauthorizedStaff)->get(route('admin.bandwidth-sale.report'));
        $resRep->assertStatus(403);
    }

    public function test_tenant_isolation_on_bandwidth_sale_customers_and_invoices(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Alpha ISP Corp',
            'domain' => 'alpha_sale_'.uniqid().'.rongdhonu.net',
            'status' => 'active',
        ]);

        $tenantB = Tenant::create([
            'name' => 'Beta ISP Corp',
            'domain' => 'beta_sale_'.uniqid().'.rongdhonu.net',
            'status' => 'active',
        ]);

        $adminA = User::factory()->create([
            'tenant_id' => $tenantA->id,
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        $adminB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        $custA = BandwidthCustomer::create([
            'tenant_id' => $tenantA->id,
            'company_name' => 'Alpha Exclusive Wholesale Client',
            'customer_code' => 'ALPHA-CUST-99',
            'phone' => '01711998877',
            'allocated_bandwidth_mbps' => 100,
            'rate_per_mbps' => 200.00,
            'status' => 'active',
        ]);

        // Admin B should NOT see Customer A
        $resB = $this->actingAs($adminB)->get(route('admin.bandwidth-sale.customers.index'));
        $resB->assertStatus(200);
        $resB->assertDontSee('Alpha Exclusive Wholesale Client');

        // Admin A should see Customer A
        $resA = $this->actingAs($adminA)->get(route('admin.bandwidth-sale.customers.index'));
        $resA->assertStatus(200);
        $resA->assertSee('Alpha Exclusive Wholesale Client');
    }
}
