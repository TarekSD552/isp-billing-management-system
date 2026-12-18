<?php

namespace Tests\Feature;

use App\Models\BandwidthProvider;
use App\Models\BandwidthPurchaseBill;
use App\Models\BandwidthPurchaseService;
use App\Models\FinancialTransaction;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BandwidthBuyModuleAuditTest extends TestCase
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
            'email' => 'restricted_'.uniqid().'@rongdhonu.net',
            'user_type' => 'technician',
            'status' => 'active',
        ]);
    }

    public function test_purchase_bills_page_loads_successfully_without_parse_error(): void
    {
        $provider = BandwidthProvider::create([
            'name' => 'Summit Communications',
            'provider_code' => 'SUM-TEST-1',
            'upstream_type' => 'IIG',
            'status' => 'active',
        ]);

        $service = BandwidthPurchaseService::create([
            'bandwidth_provider_id' => $provider->id,
            'service_name' => '10G IP Transit Link #1',
            'capacity_mbps' => 10000,
            'monthly_cost' => 150000.00,
            'billing_cycle' => 'monthly',
            'allocation_type' => 'IP_TRANSIT',
            'status' => 'active',
        ]);

        $bill = BandwidthPurchaseBill::create([
            'bill_number' => 'PB-202610-0001',
            'bandwidth_provider_id' => $provider->id,
            'bandwidth_purchase_service_id' => $service->id,
            'billing_month' => '2026-10',
            'bill_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => 150000.00,
            'paid_amount' => 50000.00,
            'due_amount' => 100000.00,
            'status' => 'partial',
            'payment_method' => 'bank_transfer',
            'reference_no' => 'TRX-SUM-001',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.bills.index'));

        // MUST return 200 without ParseError / syntax error
        $response->assertStatus(200);
        $response->assertSee('PB-202610-0001');
        $response->assertSee('Summit Communications');
        $response->assertSee('10G IP Transit Link #1');
        $response->assertSee('150,000.00');
        $response->assertSee('50,000.00');
        $response->assertSee('100,000.00');
        $response->assertSee('Partial');
    }

    public function test_providers_page_loads_with_kpi_cards_and_search(): void
    {
        $provider = BandwidthProvider::create([
            'name' => 'Fiber@Home NTTN',
            'provider_code' => 'FAH-01',
            'contact_person' => 'Kamal Hossain',
            'phone' => '01711223344',
            'upstream_type' => 'NTTN',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.providers.index'));
        $response->assertStatus(200);
        $response->assertSee('Fiber@Home NTTN');
        $response->assertSee('FAH-01');
        $response->assertSee('Kamal Hossain');

        // Test search filter
        $searchRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.providers.index', ['search' => 'FAH-01']));
        $searchRes->assertStatus(200);
        $searchRes->assertSee('Fiber@Home NTTN');
    }

    public function test_services_page_loads_and_filters_correctly(): void
    {
        $provider = BandwidthProvider::create([
            'name' => 'BDIX Peering Carrier',
            'provider_code' => 'BDIX-01',
            'upstream_type' => 'BDIX',
            'status' => 'active',
        ]);

        $service = BandwidthPurchaseService::create([
            'bandwidth_provider_id' => $provider->id,
            'service_name' => 'BDIX Peering 1Gbps',
            'circuit_id' => 'CKT-BDIX-99',
            'capacity_mbps' => 1000,
            'monthly_cost' => 25000.00,
            'billing_cycle' => 'monthly',
            'allocation_type' => 'BDIX',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.services.index'));
        $response->assertStatus(200);
        $response->assertSee('BDIX Peering 1Gbps');
        $response->assertSee('1,000 Mbps');

        // Filter by provider
        $filterRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.services.index', ['provider_id' => $provider->id]));
        $filterRes->assertStatus(200);
        $filterRes->assertSee('BDIX Peering 1Gbps');
    }

    public function test_purchase_report_loads_and_exports_csv(): void
    {
        $provider = BandwidthProvider::create([
            'name' => 'Global Transit Carrier',
            'provider_code' => 'GTC-01',
            'upstream_type' => 'ITC',
            'status' => 'active',
        ]);

        BandwidthPurchaseBill::create([
            'bill_number' => 'PB-REP-1001',
            'bandwidth_provider_id' => $provider->id,
            'billing_month' => '2026-10',
            'bill_date' => now()->toDateString(),
            'amount' => 80000.00,
            'paid_amount' => 80000.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.report'));
        $response->assertStatus(200);
        $response->assertSee('PB-REP-1001');
        $response->assertSee('80,000.00');

        // Test CSV export
        $csvRes = $this->actingAs($this->superAdmin)->get(route('admin.bandwidth-buy.report', ['export' => 'csv']));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', strtolower($csvRes->headers->get('content-type')));
        $this->assertStringContainsString('PB-REP-1001', $csvRes->getContent());
        $this->assertStringContainsString('Global Transit Carrier', $csvRes->getContent());
    }

    public function test_purchase_bill_creation_and_expense_ledger_integration(): void
    {
        $provider = BandwidthProvider::create([
            'name' => 'ITC Carrier X',
            'provider_code' => 'ITCX-01',
            'upstream_type' => 'ITC',
            'status' => 'active',
        ]);

        $postData = [
            'provider_id' => $provider->id,
            'billing_period' => '2026-10',
            'bill_date' => now()->toDateString(),
            'amount' => 50000.00,
            'paid_amount' => 20000.00,
            'payment_method' => 'bank_transfer',
            'reference_no' => 'CHQ-998811',
            'notes' => 'Advance procurement payment',
        ];

        $res = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-buy.bills.store'), $postData);
        $res->assertRedirect(route('admin.bandwidth-buy.bills.index'));

        $bill = BandwidthPurchaseBill::where('bandwidth_provider_id', $provider->id)->first();
        $this->assertNotNull($bill);
        $this->assertEquals(50000.00, (float) $bill->amount);
        $this->assertEquals(20000.00, (float) $bill->paid_amount);
        $this->assertEquals(30000.00, (float) $bill->due_amount);
        $this->assertEquals('partial', $bill->status);

        // Verify expense ledger transaction was recorded for paid amount
        $this->assertNotNull($bill->financial_transaction_id);
        $txn = FinancialTransaction::find($bill->financial_transaction_id);
        $this->assertNotNull($txn);
        $this->assertEquals(20000.00, (float) $txn->amount);
        $this->assertEquals('expense', $txn->type);
    }

    public function test_purchase_bill_settlement_payment_flow(): void
    {
        $provider = BandwidthProvider::create([
            'name' => 'NTTN Provider Z',
            'provider_code' => 'NTTNZ-01',
            'upstream_type' => 'NTTN',
            'status' => 'active',
        ]);

        $bill = BandwidthPurchaseBill::create([
            'bill_number' => 'PB-SETTLE-01',
            'bandwidth_provider_id' => $provider->id,
            'billing_month' => '2026-10',
            'bill_date' => now()->toDateString(),
            'amount' => 40000.00,
            'paid_amount' => 0.00,
            'due_amount' => 40000.00,
            'status' => 'unpaid',
        ]);

        $payData = [
            'payment_amount' => 40000.00,
            'payment_method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'reference_no' => 'TRX-SETTLE-FULL',
        ];

        $payRes = $this->actingAs($this->superAdmin)->post(route('admin.bandwidth-buy.bills.payment', $bill), $payData);
        $payRes->assertRedirect(route('admin.bandwidth-buy.bills.index'));

        $bill->refresh();
        $this->assertEquals(40000.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals('paid', $bill->status);

        // Ledger check
        $this->assertNotNull($bill->financial_transaction_id);
        $txn = FinancialTransaction::find($bill->financial_transaction_id);
        $this->assertEquals(40000.00, (float) $txn->amount);
    }

    public function test_unauthorized_user_is_restricted_from_bandwidth_buy(): void
    {
        $resProviders = $this->actingAs($this->unauthorizedStaff)->get(route('admin.bandwidth-buy.providers.index'));
        $resProviders->assertStatus(403);

        $resBills = $this->actingAs($this->unauthorizedStaff)->get(route('admin.bandwidth-buy.bills.index'));
        $resBills->assertStatus(403);

        $resServices = $this->actingAs($this->unauthorizedStaff)->get(route('admin.bandwidth-buy.services.index'));
        $resServices->assertStatus(403);

        $resReport = $this->actingAs($this->unauthorizedStaff)->get(route('admin.bandwidth-buy.report'));
        $resReport->assertStatus(403);
    }

    public function test_tenant_isolation_on_bandwidth_procurement(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Alpha Network',
            'domain' => 'alpha_'.uniqid().'.rongdhonu.net',
            'status' => 'active',
        ]);

        $tenantB = Tenant::create([
            'name' => 'Beta Telecom',
            'domain' => 'beta_'.uniqid().'.rongdhonu.net',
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

        $provA = BandwidthProvider::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Alpha Exclusive Carrier',
            'provider_code' => 'ALPHA-CARR',
            'upstream_type' => 'IIG',
            'status' => 'active',
        ]);

        // Admin B should NOT see Provider A
        $responseB = $this->actingAs($adminB)->get(route('admin.bandwidth-buy.providers.index'));
        $responseB->assertStatus(200);
        $responseB->assertDontSee('Alpha Exclusive Carrier');

        // Admin A should see Provider A
        $responseA = $this->actingAs($adminA)->get(route('admin.bandwidth-buy.providers.index'));
        $responseA->assertStatus(200);
        $responseA->assertSee('Alpha Exclusive Carrier');
    }
}
