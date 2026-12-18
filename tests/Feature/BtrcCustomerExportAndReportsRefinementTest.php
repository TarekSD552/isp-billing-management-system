<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BtrcCustomerExportAndReportsRefinementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $unauthorizedStaff;

    protected Package $testPackage;

    protected Area $testArea;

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

        $this->testPackage = Package::create([
            'name' => 'Enterprise Turbo 35M',
            'speed_mbps' => 35,
            'upload_speed_mbps' => 35,
            'price' => 1500.00,
            'is_active' => true,
        ]);

        $this->testArea = Area::first() ?? Area::create([
            'name' => 'Central Hub',
            'code' => 'CH-01',
        ]);
    }

    protected function createCustomer(array $attrs = []): Customer
    {
        static $seq = 500;
        $seq++;

        return Customer::create(array_merge([
            'customer_code' => 'BTRC-TEST-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'full_name' => "BTRC Client {$seq}",
            'phone' => '017'.str_pad((string) $seq, 8, '0', STR_PAD_LEFT),
            'connection_type' => 'pppoe',
            'pppoe_username' => "btrc_usr_{$seq}_".uniqid(),
            'pppoe_password' => 'secret123',
            'package_id' => $this->testPackage->id,
            'area_id' => $this->testArea->id,
            'monthly_bill' => 1500.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
            'expiry_date' => now()->addDays(20)->toDateString(),
        ], $attrs));
    }

    public function test_package_speed_attribute_accessor_works_correctly(): void
    {
        $this->assertEquals(35, $this->testPackage->speed);
        $this->assertEquals(35, $this->testPackage->speed_mbps);
    }

    public function test_btrc_preview_does_not_render_raw_span_html_for_missing_nid(): void
    {
        $customer = $this->createCustomer([
            'customer_code' => 'BTRC-NONID-99',
            'full_name' => 'NID Missing Person',
            'nid_number' => null,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export'));

        $response->assertStatus(200);
        $response->assertSee('BTRC-NONID-99');
        $response->assertSee('NID Missing Person');

        // MUST NOT render escaped HTML entity representation of span tag
        $response->assertDontSee('&lt;span class=&quot;text-muted&quot;&gt;N/A&lt;/span&gt;', false);
        $response->assertDontSee('&lt;span', false);

        // MUST render clean N/A with muted class
        $response->assertSee('<span class="text-muted">N/A</span>', false);
    }

    public function test_btrc_preview_renders_valid_nid_when_present(): void
    {
        $this->createCustomer([
            'customer_code' => 'BTRC-WITHNID-01',
            'full_name' => 'Citizenship Verified',
            'nid_number' => '19951234567890123',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export'));

        $response->assertStatus(200);
        $response->assertSee('BTRC-WITHNID-01');
        $response->assertSee('19951234567890123');
    }

    public function test_btrc_preview_and_csv_display_real_package_bandwidth(): void
    {
        $this->createCustomer([
            'customer_code' => 'BTRC-BW-35',
            'full_name' => 'High Speed User',
            'package_id' => $this->testPackage->id,
        ]);

        // Preview table verification
        $preview = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export'));
        $preview->assertStatus(200);
        $preview->assertSee('35 Mbps');

        // CSV export verification
        $csv = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export.download'));
        $csv->assertStatus(200);
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $csv->streamedContent();
        $this->assertStringContainsString('35 Mbps', $content);
        $this->assertStringContainsString('BTRC-BW-35', $content);

        // Verify that lonely " Mbps" without numeric prefix is NEVER generated
        $this->assertDoesNotMatchRegularExpression('/,\s*Mbps\b/', $content);
    }

    public function test_btrc_preview_and_csv_display_na_when_package_missing(): void
    {
        $this->createCustomer([
            'customer_code' => 'BTRC-NOPKG-00',
            'full_name' => 'No Plan Customer',
            'package_id' => null,
        ]);

        $preview = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export', ['search' => 'BTRC-NOPKG-00']));
        $preview->assertStatus(200);
        $preview->assertSee('BTRC-NOPKG-00');

        $csv = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export.download', ['search' => 'BTRC-NOPKG-00']));
        $csv->assertStatus(200);
        $content = $csv->streamedContent();
        $this->assertStringContainsString('BTRC-NOPKG-00', $content);
        $this->assertStringContainsString('N/A', $content);
    }

    public function test_btrc_csv_contains_plain_values_and_never_html_markup(): void
    {
        $this->createCustomer([
            'customer_code' => 'BTRC-CLEANCSV-1',
            'full_name' => 'Plaintext Guarantee',
            'nid_number' => null,
            'ip_address' => null,
        ]);

        $csv = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export.download'));
        $csv->assertStatus(200);

        $content = $csv->streamedContent();
        $this->assertStringNotContainsString('<span', $content);
        $this->assertStringNotContainsString('</span>', $content);
        $this->assertStringNotContainsString('&lt;', $content);
        $this->assertStringNotContainsString('&gt;', $content);

        // Unassigned IP outputs Dynamic
        $this->assertStringContainsString('Dynamic', $content);
    }

    public function test_btrc_export_respects_search_and_status_filtering(): void
    {
        $this->createCustomer([
            'customer_code' => 'BTRC-FILTER-ACTIVE',
            'full_name' => 'Active Subscriber Filter',
            'status' => 'active',
        ]);
        $this->createCustomer([
            'customer_code' => 'BTRC-FILTER-SUSPENDED',
            'full_name' => 'Suspended Subscriber Filter',
            'status' => 'suspended',
        ]);

        $csvActive = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export.download', ['status' => 'active']));
        $contentActive = $csvActive->streamedContent();
        $this->assertStringContainsString('BTRC-FILTER-ACTIVE', $contentActive);
        $this->assertStringNotContainsString('BTRC-FILTER-SUSPENDED', $contentActive);

        $csvSearch = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export.download', ['search' => 'Active Subscriber Filter']));
        $contentSearch = $csvSearch->streamedContent();
        $this->assertStringContainsString('BTRC-FILTER-ACTIVE', $contentSearch);
        $this->assertStringNotContainsString('BTRC-FILTER-SUSPENDED', $contentSearch);
    }

    public function test_btrc_export_tenant_isolation_is_preserved(): void
    {
        $tenant1 = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Primary Tenant',
            'slug' => 'rongdhonu',
            'status' => 'active',
        ]);

        $tenant2 = Tenant::create([
            'name' => 'Second ISP Tenant',
            'slug' => 'second-isp-'.uniqid(),
            'status' => 'active',
        ]);

        $custT1 = $this->createCustomer([
            'tenant_id' => $tenant1->id,
            'customer_code' => 'T1-CUST-99',
            'full_name' => 'Tenant 1 Client',
        ]);

        $custT2 = Customer::withoutEvents(function () use ($tenant2) {
            return Customer::create([
                'tenant_id' => $tenant2->id,
                'customer_code' => 'T2-CUST-88',
                'full_name' => 'Tenant 2 Client Foreign',
                'phone' => '01999887766',
                'connection_type' => 'pppoe',
                'pppoe_username' => 't2_foreign_'.uniqid(),
                'status' => 'active',
            ]);
        });

        // Request as super admin of primary tenant
        $response = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export'));
        $response->assertStatus(200);
        $response->assertSee('T1-CUST-99');
        $response->assertDontSee('T2-CUST-88');

        $csv = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export.download'));
        $content = $csv->streamedContent();
        $this->assertStringContainsString('T1-CUST-99', $content);
        $this->assertStringNotContainsString('T2-CUST-88', $content);
    }

    public function test_btrc_export_requires_reports_view_authorization(): void
    {
        $response = $this->actingAs($this->unauthorizedStaff)->get(route('admin.reports.btrc-export'));
        $this->assertTrue(in_array($response->status(), [403, 302]));

        $csv = $this->actingAs($this->unauthorizedStaff)->get(route('admin.reports.btrc-export.download'));
        $this->assertTrue(in_array($csv->status(), [403, 302]));
    }

    public function test_all_reports_pages_load_successfully(): void
    {
        $routes = [
            'admin.reports.advanced-balance',
            'admin.reports.bill-generate',
            'admin.reports.btrc-export',
            'admin.reports.cash-in-hand',
            'admin.reports.due-by-month',
            'admin.reports.expired-extended',
            'admin.reports.expenses',
            'admin.reports.incomes',
            'admin.reports.manager-balance-log',
            'admin.reports.payment-history',
            'admin.reports.running-month-due',
            'admin.reports.receipt-search',
            'admin.reports.index',
        ];

        foreach ($routes as $routeName) {
            $resp = $this->actingAs($this->superAdmin)->get(route($routeName));
            $this->assertEquals(200, $resp->status(), "Route {$routeName} failed to load with status {$resp->status()}");
        }
    }

    public function test_advanced_balance_financial_calculations_remain_intact(): void
    {
        $category = FinancialCategory::first() ?? FinancialCategory::create([
            'name' => 'Monthly Fees',
            'type' => 'income',
        ]);

        $expCategory = FinancialCategory::where('type', 'expense')->first() ?? FinancialCategory::create([
            'name' => 'Office Rent',
            'type' => 'expense',
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'TXN-INC-'.uniqid(),
            'type' => 'income',
            'amount' => 5000.00,
            'category_id' => $category->id,
            'payment_method' => 'bkash',
            'transaction_date' => now()->toDateString(),
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'TXN-EXP-'.uniqid(),
            'type' => 'expense',
            'amount' => 2000.00,
            'category_id' => $expCategory->id,
            'payment_method' => 'bkash',
            'transaction_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.reports.advanced-balance'));
        $response->assertStatus(200);
        $response->assertSee('5,000.00');
        $response->assertSee('2,000.00');
        $response->assertSee('3,000.00'); // Net result: 5000 - 2000 = 3000
    }

    public function test_cash_in_hand_ledger_and_calculation_safety(): void
    {
        $category = FinancialCategory::first() ?? FinancialCategory::create([
            'name' => 'Direct Cash Inflow',
            'type' => 'income',
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'CSH-TXN-'.uniqid(),
            'type' => 'income',
            'amount' => 1200.00,
            'category_id' => $category->id,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.reports.cash-in-hand'));
        $response->assertStatus(200);
        $response->assertSee('1,200.00');
    }

    public function test_bill_generate_duplicate_prevention_information_and_safety(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.reports.bill-generate'));
        $response->assertStatus(200);
        $response->assertSee('Idempotent Duplicate Protection');
        $response->assertSee('Generate Missing Bills');
    }

    public function test_payment_history_loads_with_real_payments_and_renders_receipt_links_without_exception(): void
    {
        $customer = $this->createCustomer();

        $bill = Bill::create([
            'bill_number' => 'BILL-202610-'.uniqid(),
            'customer_id' => $customer->id,
            'package_id' => $this->testPackage->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'expiry_date' => '2026-10-13',
            'payable_amount' => 1500.00,
            'paid_amount' => 1500.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        $approvedPayment = Payment::create([
            'payment_number' => 'PAY-202610-0001',
            'customer_id' => $customer->id,
            'bill_id' => $bill->id,
            'amount' => 1500.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX_APP_99182',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_by' => $this->superAdmin->id,
            'verified_at' => now(),
        ]);

        $pendingPayment = Payment::create([
            'payment_number' => 'PAY-202610-0002',
            'customer_id' => $customer->id,
            'bill_id' => null,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'transaction_id' => 'TRX_PEND_1122',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // Access Payment History report - MUST return 200 without RouteNotFoundException
        $response = $this->actingAs($this->superAdmin)->get(route('admin.reports.payment-history'));
        $response->assertStatus(200);

        // Verify approved payment receipt link points to canonical payments.receipt
        $response->assertSee('PAY-202610-0001');
        $response->assertSee(route('admin.payments.receipt', $approvedPayment));

        // Verify pending payment verify link points to payments.show
        $response->assertSee('PAY-202610-0002');
        $response->assertSee(route('admin.payments.show', $pendingPayment));

        // Verify bill links exist
        $response->assertSee(route('admin.bills.show', $bill));
        $response->assertSee(route('admin.bills.print', $bill));
    }

    public function test_payment_receipt_route_loads_for_approved_payment(): void
    {
        $customer = $this->createCustomer();

        $payment = Payment::create([
            'payment_number' => 'PAY-RCPT-'.uniqid(),
            'customer_id' => $customer->id,
            'amount' => 2000.00,
            'payment_method' => 'nagad',
            'transaction_id' => 'NGD_'.uniqid(),
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_by' => $this->superAdmin->id,
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.payments.receipt', $payment));
        $response->assertStatus(200);
        $response->assertSee($payment->payment_number);
        $response->assertSee('2,000.00');
    }

    public function test_payment_receipt_route_redirects_for_unapproved_payment(): void
    {
        $customer = $this->createCustomer();

        $payment = Payment::create([
            'payment_number' => 'PAY-UNAPP-'.uniqid(),
            'customer_id' => $customer->id,
            'amount' => 800.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.payments.receipt', $payment));
        $response->assertRedirect(route('admin.payments.show', $payment));
        $response->assertSessionHas('error');
    }

    public function test_bills_receipt_alias_route_resolves_gracefully(): void
    {
        $customer = $this->createCustomer();

        $bill = Bill::create([
            'bill_number' => 'BILL-RCPT-'.uniqid(),
            'customer_id' => $customer->id,
            'package_id' => $this->testPackage->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'expiry_date' => '2026-10-13',
            'payable_amount' => 1200.00,
            'paid_amount' => 0.00,
            'due_amount' => 1200.00,
            'status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.bills.receipt', $bill));
        $response->assertStatus(200);
        $response->assertSee($bill->bill_number);
    }

    public function test_unauthorized_user_cannot_access_payment_history_or_receipts(): void
    {
        $customer = $this->createCustomer();

        $payment = Payment::create([
            'payment_number' => 'PAY-RBAC-'.uniqid(),
            'customer_id' => $customer->id,
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_by' => $this->superAdmin->id,
            'verified_at' => now(),
        ]);

        $respHistory = $this->actingAs($this->unauthorizedStaff)->get(route('admin.reports.payment-history'));
        $respHistory->assertStatus(403);

        $respReceipt = $this->actingAs($this->unauthorizedStaff)->get(route('admin.payments.receipt', $payment));
        $respReceipt->assertStatus(403);
    }

    public function test_tenant_isolation_on_payment_history_and_receipts(): void
    {
        $tenantA = Tenant::create([
            'name' => 'ISP Alpha',
            'domain' => 'alpha_'.uniqid().'.rongdhonu.net',
            'status' => 'active',
        ]);

        $tenantB = Tenant::create([
            'name' => 'ISP Beta',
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

        $customerA = Customer::create([
            'tenant_id' => $tenantA->id,
            'customer_code' => 'ALPHA-CUST-1',
            'full_name' => 'Alpha Customer',
            'phone' => '01711999888',
            'connection_type' => 'pppoe',
            'pppoe_username' => 'alpha_user_'.uniqid(),
            'pppoe_password' => 'pass123',
            'package_id' => $this->testPackage->id,
            'area_id' => $this->testArea->id,
            'monthly_bill' => 1000.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
            'expiry_date' => now()->addDays(20)->toDateString(),
        ]);

        $paymentA = Payment::create([
            'tenant_id' => $tenantA->id,
            'payment_number' => 'PAY-ALPHA-99',
            'customer_id' => $customerA->id,
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_by' => $adminA->id,
            'verified_at' => now(),
        ]);

        // Admin B should NOT see Payment A in payment history
        $responseB = $this->actingAs($adminB)->get(route('admin.reports.payment-history'));
        $responseB->assertStatus(200);
        $responseB->assertDontSee('PAY-ALPHA-99');
        $responseB->assertDontSee('Alpha Customer');

        // Admin A should see Payment A
        $responseA = $this->actingAs($adminA)->get(route('admin.reports.payment-history'));
        $responseA->assertStatus(200);
        $responseA->assertSee('PAY-ALPHA-99');
        $responseA->assertSee('Alpha Customer');

        // Admin B should get 404 or 403 when trying to access Payment A's receipt
        $respReceiptB = $this->actingAs($adminB)->get(route('admin.payments.receipt', $paymentA));
        $this->assertContains($respReceiptB->status(), [404, 403]);
    }
}
