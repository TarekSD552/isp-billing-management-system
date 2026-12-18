<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch4FeaturesAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $technicianUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        // Technician user has no finance permissions
        $this->technicianUser = User::factory()->create([
            'name' => 'Field Tech',
            'email' => 'tech_b4_'.uniqid().'@rongdhonu.net',
            'phone' => '01700'.rand(100000, 999999),
            'user_type' => 'technician',
            'status' => 'active',
        ]);
    }

    protected function createCustomer(array $attrs = []): Customer
    {
        static $seq = 0;
        $seq++;
        $pkg = Package::first() ?? Package::create(['name' => 'Standard 10M', 'price' => 800, 'speed' => 10]);

        return Customer::create(array_merge([
            'customer_code' => 'CUST-B4-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'full_name' => "Subscriber {$seq}",
            'phone' => '018'.str_pad((string) $seq, 8, '0', STR_PAD_LEFT),
            'connection_type' => 'pppoe',
            'pppoe_username' => "sub_b4_{$seq}_".uniqid(),
            'pppoe_password' => 'secret123',
            'package_id' => $pkg->id,
            'effective_monthly_bill' => 800.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
            'expiry_date' => now()->addDays(20)->toDateString(),
        ], $attrs));
    }

    public function test_sidebar_contains_batch4_accounts_and_reports_navigation(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Accounts Submenus
        $response->assertSee(route('admin.finance.statements'));
        $response->assertSee(route('admin.finance.collections'));
        $response->assertSee(route('admin.expense.index'));
        $response->assertSee(route('admin.finance.transfers.index'));
        $response->assertSee(route('admin.income.index'));

        // Reports Submenus
        $response->assertSee(route('admin.reports.advanced-balance'));
        $response->assertSee(route('admin.reports.bill-generate'));
        $response->assertSee(route('admin.reports.btrc-export'));
        $response->assertSee(route('admin.reports.cash-in-hand'));
        $response->assertSee(route('admin.reports.due-by-month'));
        $response->assertSee(route('admin.reports.expired-extended'));
        $response->assertSee(route('admin.reports.expenses'));
        $response->assertSee(route('admin.reports.incomes'));
        $response->assertSee(route('admin.reports.manager-balance-log'));
        $response->assertSee(route('admin.reports.payment-history'));
        $response->assertSee(route('admin.reports.running-month-due'));
        $response->assertSee(route('admin.reports.receipt-search'));
    }

    public function test_account_statements_calculates_opening_and_closing_balance_accurately(): void
    {
        $cat = FinancialCategory::firstOrCreate(
            ['name' => 'General Operations'],
            ['type' => 'income', 'is_system' => true]
        );
        $expCat = FinancialCategory::firstOrCreate(
            ['name' => 'Office Utility'],
            ['type' => 'expense', 'is_system' => true]
        );

        // 1. Prior transactions before current month (Opening balance)
        FinancialTransaction::create([
            'transaction_number' => 'INC-PRIOR-001',
            'category_id' => $cat->id,
            'type' => 'income',
            'amount' => 5000.00,
            'transaction_date' => now()->subMonths(2)->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'EXP-PRIOR-001',
            'category_id' => $expCat->id,
            'type' => 'expense',
            'amount' => 2000.00,
            'transaction_date' => now()->subMonths(2)->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // Prior net = 5000 - 2000 = 3000

        // 2. Transactions within current month
        FinancialTransaction::create([
            'transaction_number' => 'INC-CURR-001',
            'category_id' => $cat->id,
            'type' => 'income',
            'amount' => 1500.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'EXP-CURR-001',
            'category_id' => $expCat->id,
            'type' => 'expense',
            'amount' => 500.00,
            'transaction_date' => now()->startOfMonth()->addDays(2)->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements'));
        $response->assertStatus(200);
        $response->assertSee('3,000.00'); // Opening balance
        $response->assertSee('1,500.00'); // Total credit
        $response->assertSee('500.00');   // Total debit
        $response->assertSee('4,000.00'); // Closing balance (3000 + 1500 - 500)

        // Statement CSV Export
        $export = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements.export'));
        $export->assertStatus(200);
        $export->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Statement Print view
        $print = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements.print'));
        $print->assertStatus(200);
        $print->assertSee('Financial Account Statement');
    }

    public function test_bill_collection_view_and_export(): void
    {
        $customer = $this->createCustomer();

        $payment = Payment::create([
            'payment_number' => 'PAY-202610-TEST',
            'customer_id' => $customer->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRXBKASH999',
            'sender_number' => '01711000000',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_by' => $this->superAdmin->id,
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.collections'));
        $response->assertStatus(200);
        $response->assertSee('PAY-202610-TEST');
        $response->assertSee($customer->full_name);
        $response->assertSee('TRXBKASH999');
        $response->assertSee('800.00');

        $csv = $this->actingAs($this->superAdmin)->get(route('admin.finance.collections.export'));
        $csv->assertStatus(200);
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_fund_transfer_workflow_and_financial_integrity(): void
    {
        $initialIncome = FinancialTransaction::income()->sum('amount');
        $initialExpense = FinancialTransaction::expense()->sum('amount');

        // Valid transfer: cash to bank
        $response = $this->actingAs($this->superAdmin)->post(route('admin.finance.transfers.store'), [
            'from_account' => 'cash',
            'to_account' => 'bank',
            'amount' => 2500.00,
            'transfer_date' => now()->toDateString(),
            'reference_no' => 'DEP-SLIP-7788',
            'notes' => 'Branch cash deposited to corporate Sonali Bank account',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('fund_transfers', [
            'from_account' => 'cash',
            'to_account' => 'bank',
            'amount' => 2500.00,
            'reference_no' => 'DEP-SLIP-7788',
        ]);

        // Verify Audit Trail entry (AuditLog uses 'event')
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'create_fund_transfer',
            'auditable_type' => 'FundTransfer',
        ]);

        // CRITICAL: Financial Integrity Rule - Transfer does NOT change total revenue or expense
        $this->assertEquals($initialIncome, FinancialTransaction::income()->sum('amount'));
        $this->assertEquals($initialExpense, FinancialTransaction::expense()->sum('amount'));

        // Reject same-account transfer
        $sameResponse = $this->actingAs($this->superAdmin)->post(route('admin.finance.transfers.store'), [
            'from_account' => 'cash',
            'to_account' => 'cash',
            'amount' => 1000.00,
            'transfer_date' => now()->toDateString(),
        ]);
        $sameResponse->assertSessionHasErrors(['to_account']);

        // Reject non-positive amount
        $zeroResponse = $this->actingAs($this->superAdmin)->post(route('admin.finance.transfers.store'), [
            'from_account' => 'cash',
            'to_account' => 'bank',
            'amount' => 0.00,
            'transfer_date' => now()->toDateString(),
        ]);
        $zeroResponse->assertSessionHasErrors(['amount']);
    }

    public function test_cash_in_hand_report_accurately_tracks_real_cash_only(): void
    {
        $cat = FinancialCategory::firstOrCreate(['name' => 'Cash Test Cat'], ['type' => 'income']);

        // Cash income
        FinancialTransaction::create([
            'transaction_number' => 'INC-CASH-001',
            'category_id' => $cat->id,
            'type' => 'income',
            'amount' => 1000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // bKash income (MUST NOT be counted in cash in hand)
        FinancialTransaction::create([
            'transaction_number' => 'INC-BKASH-001',
            'category_id' => $cat->id,
            'type' => 'income',
            'amount' => 9999.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bkash',
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.reports.cash-in-hand'));
        $response->assertStatus(200);
        $response->assertSee('INC-CASH-001');
        $response->assertDontSee('INC-BKASH-001');
    }

    public function test_due_by_month_and_running_month_due_reports(): void
    {
        $customer = $this->createCustomer();

        $currentMonth = date('Y-m');

        $bill = Bill::create([
            'bill_number' => 'BILL-'.str_replace('-', '', $currentMonth).'-TEST',
            'customer_id' => $customer->id,
            'package_id' => $customer->package_id,
            'billing_month' => $currentMonth,
            'billing_date' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'expiry_date' => now()->addDays(15)->toDateString(),
            'payable_amount' => 1000.00,
            'paid_amount' => 300.00,
            'due_amount' => 700.00,
            'status' => 'partial',
        ]);

        // Due by Month report
        $respDue = $this->actingAs($this->superAdmin)->get(route('admin.reports.due-by-month', ['month' => $currentMonth]));
        $respDue->assertStatus(200);
        $respDue->assertSee($bill->bill_number);
        $respDue->assertSee('700.00');

        // Running Month Due report
        $respRunning = $this->actingAs($this->superAdmin)->get(route('admin.reports.running-month-due'));
        $respRunning->assertStatus(200);
        $respRunning->assertSee($bill->bill_number);
        $respRunning->assertSee('700.00');
    }

    public function test_btrc_customer_export_contains_real_data_and_na_for_nulls(): void
    {
        $customer = $this->createCustomer([
            'customer_code' => 'BTRC-CUST-01',
            'full_name' => 'Rahim Telecom Client',
            'pppoe_username' => 'rahim_pppoe',
            'nid_number' => null, // Intentionally missing NID
            'phone' => '01711223344',
        ]);

        $preview = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export'));
        $preview->assertStatus(200);
        $preview->assertSee('BTRC-CUST-01');
        $preview->assertSee('Rahim Telecom Client');

        $csv = $this->actingAs($this->superAdmin)->get(route('admin.reports.btrc-export.download'));
        $csv->assertStatus(200);
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $csv->streamedContent();
        $this->assertStringContainsString('BTRC-CUST-01', $content);
        $this->assertStringContainsString('rahim_pppoe', $content);
        $this->assertStringContainsString('01711223344', $content);
        // Missing NID should output N/A
        $this->assertStringContainsString('N/A', $content);
    }

    public function test_receipt_search_finds_by_payment_number_and_trxid(): void
    {
        $customer = $this->createCustomer();

        $payment = Payment::create([
            'payment_number' => 'PAY-FINDME-1234',
            'customer_id' => $customer->id,
            'amount' => 500.00,
            'payment_method' => 'nagad',
            'transaction_id' => 'NGD987654321',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
            'verified_by' => $this->superAdmin->id,
            'created_by' => $this->superAdmin->id,
        ]);

        // Search by payment number
        $resp1 = $this->actingAs($this->superAdmin)->get(route('admin.reports.receipt-search', ['query' => 'PAY-FINDME-1234']));
        $resp1->assertStatus(200);
        $resp1->assertSee('PAY-FINDME-1234');

        // Search by TrxID
        $resp2 = $this->actingAs($this->superAdmin)->get(route('admin.reports.receipt-search', ['query' => 'NGD987654321']));
        $resp2->assertStatus(200);
        $resp2->assertSee('PAY-FINDME-1234');
    }

    public function test_bill_generation_is_idempotent_and_never_duplicates(): void
    {
        $customer = $this->createCustomer([
            'effective_monthly_bill' => 500,
            'status' => 'active',
        ]);

        $billingService = app(BillingService::class);
        $targetMonth = '2026-11';

        // 1st Generation run
        $result1 = $billingService->generateMonthlyBills($targetMonth, $this->superAdmin->id);
        $this->assertGreaterThanOrEqual(1, $result1['created']);

        $billCountBefore = Bill::where('customer_id', $customer->id)->where('billing_month', $targetMonth)->count();
        $this->assertEquals(1, $billCountBefore);

        // 2nd Generation run for the EXACT same month
        $result2 = $billingService->generateMonthlyBills($targetMonth, $this->superAdmin->id);
        $this->assertGreaterThanOrEqual(1, $result2['skipped']);

        $billCountAfter = Bill::where('customer_id', $customer->id)->where('billing_month', $targetMonth)->count();
        $this->assertEquals(1, $billCountAfter, 'Bill generation MUST be idempotent and NEVER create duplicate bills.');
    }

    public function test_rbac_unauthorized_user_is_blocked_from_batch4_financial_routes(): void
    {
        // Unauthenticated redirect to login
        $this->get(route('admin.finance.statements'))->assertRedirect(route('login'));
        $this->get(route('admin.reports.advanced-balance'))->assertRedirect(route('login'));

        // Technician without finance permissions is blocked with 403
        $this->actingAs($this->technicianUser)
            ->get(route('admin.finance.statements'))
            ->assertStatus(403);

        $this->actingAs($this->technicianUser)
            ->post(route('admin.finance.transfers.store'), [
                'from_account' => 'cash',
                'to_account' => 'bank',
                'amount' => 500,
                'transfer_date' => now()->toDateString(),
            ])
            ->assertStatus(403);
    }

    public function test_localization_supports_english_and_bengali_for_batch4(): void
    {
        app()->setLocale('en');
        $this->assertEquals('Account Statements', __('navigation.account_statements'));
        $this->assertEquals('Bill Collection', __('navigation.bill_collection'));
        $this->assertEquals('Fund Transfer', __('navigation.fund_transfer'));
        $this->assertEquals('Advanced Balance', __('navigation.advanced_balance'));
        $this->assertEquals('Cash In Hand', __('navigation.cash_in_hand'));
        $this->assertEquals('BTRC Customer Export', __('navigation.btrc_customer_export'));

        app()->setLocale('bn');
        $this->assertEquals('অ্যাকাউন্ট স্টেটমেন্ট', __('navigation.account_statements'));
        $this->assertEquals('বিল কালেকশন', __('navigation.bill_collection'));
        $this->assertEquals('তহবিল স্থানান্তর (ফান্ড ট্রান্সফার)', __('navigation.fund_transfer'));
        $this->assertEquals('উন্নত ব্যালেন্স রিপোর্ট', __('navigation.advanced_balance'));
        $this->assertEquals('ক্যাশ ইন হ্যান্ড (হাতে নগদ)', __('navigation.cash_in_hand'));
        $this->assertEquals('বিটিআরসি গ্রাহক এক্সপোর্ট', __('navigation.btrc_customer_export'));
    }
}
