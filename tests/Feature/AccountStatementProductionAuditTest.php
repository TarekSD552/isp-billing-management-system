<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\FundTransfer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Recharge;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountStatementProductionAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $accountant;

    protected User $staff;

    protected User $technician;

    protected Customer $customer;

    protected FinancialCategory $incomeCategory;

    protected FinancialCategory $expenseCategory;

    protected FinancialCategory $installationCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        // Accountant with finance.view
        $accountantRole = Role::where('slug', 'accountant')->first();
        $this->accountant = User::create([
            'name' => 'Accountant User',
            'email' => 'statement_accountant@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        if ($accountantRole) {
            $this->accountant->roles()->attach($accountantRole->id);
        }

        // Staff user with staff role
        $staffRole = Role::where('slug', 'staff')->first();
        $this->staff = User::create([
            'name' => 'Staff User',
            'email' => 'statement_staff@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        if ($staffRole) {
            $this->staff->roles()->attach($staffRole->id);
        }

        // Technician without finance permissions
        $techRole = Role::where('slug', 'technician')->first();
        $this->technician = User::create([
            'name' => 'Field Technician',
            'email' => 'statement_tech@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'technician',
            'status' => 'active',
        ]);
        if ($techRole) {
            $this->technician->roles()->attach($techRole->id);
        }

        $package = Package::first() ?? Package::create([
            'name' => 'Statement Test Package 20M',
            'speed_mbps' => 20,
            'upload_speed_mbps' => 20,
            'price' => 1000.00,
            'billing_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'customer_code' => 'CUST-STMT-001',
            'full_name' => 'Khurshid Alam',
            'phone' => '01711998877',
            'package_id' => $package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'khurshid_stmt',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'effective_monthly_bill' => 1000.00,
        ]);

        $this->incomeCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Customer Subscription', 'type' => 'income'],
            ['description' => 'Subscription Income', 'is_system' => true]
        );

        $this->expenseCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Office Rent & Utilities', 'type' => 'expense'],
            ['description' => 'Rent and electric bills', 'is_system' => true]
        );

        $this->installationCategory = FinancialCategory::firstOrCreate(
            ['name' => 'New Connection / Installation Fee', 'type' => 'income'],
            ['description' => 'Installation fees', 'is_system' => true]
        );
    }

    public function test_opening_balance_credits_debits_and_closing_balance_exact_formula(): void
    {
        $startDate = now()->startOfMonth()->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        // 1. Prior records (before start of month) => Opening Balance = 5,000 - 2,000 = 3,000
        FinancialTransaction::create([
            'transaction_number' => 'INC-PRIOR-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 5000.00,
            'transaction_date' => now()->startOfMonth()->subDays(5)->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'EXP-PRIOR-01',
            'category_id' => $this->expenseCategory->id,
            'type' => 'expense',
            'amount' => 2000.00,
            'transaction_date' => now()->startOfMonth()->subDays(3)->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // 2. Current period records:
        // Day 1: +1,500 credit
        FinancialTransaction::create([
            'transaction_number' => 'INC-CURR-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'amount' => 1500.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // Day 2: -500 debit
        FinancialTransaction::create([
            'transaction_number' => 'EXP-CURR-01',
            'category_id' => $this->expenseCategory->id,
            'type' => 'expense',
            'amount' => 500.00,
            'transaction_date' => now()->startOfMonth()->addDays(2)->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // Expected:
        // Opening = 3,000.00
        // Credit = 1,500.00
        // Debit = 500.00
        // Closing = 3000 + 1500 - 500 = 4,000.00
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        $response->assertStatus(200);
        $response->assertSee('3,000.00'); // Opening Balance
        $response->assertSee('1,500.00'); // Total Credit
        $response->assertSee('500.00');   // Total Debit
        $response->assertSee('4,000.00'); // Closing Balance
    }

    public function test_account_statement_filter_by_date_range(): void
    {
        // Out-of-range transaction
        FinancialTransaction::create([
            'transaction_number' => 'INC-OLD-YEAR-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 999.00,
            'transaction_date' => '2025-01-15',
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // In-range transaction
        FinancialTransaction::create([
            'transaction_number' => 'INC-TARGET-DATE-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 850.00,
            'transaction_date' => '2026-05-10',
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
        ]));

        $response->assertStatus(200);
        $response->assertSee('INC-TARGET-DATE-01');
        $response->assertDontSee('INC-OLD-YEAR-01');
    }

    public function test_account_statement_filter_by_channel_and_transfers(): void
    {
        $startDate = now()->startOfMonth()->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        // Cash transaction
        FinancialTransaction::create([
            'transaction_number' => 'INC-CASH-CH-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 1200.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // bKash transaction
        FinancialTransaction::create([
            'transaction_number' => 'INC-BKASH-CH-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 700.00,
            'transaction_date' => now()->startOfMonth()->addDay()->toDateString(),
            'payment_method' => 'bkash',
            'created_by' => $this->superAdmin->id,
        ]);

        // Fund transfer: Cash -> bKash 500
        FundTransfer::create([
            'transfer_number' => 'TRF-TEST-CH-01',
            'from_account' => 'cash',
            'to_account' => 'bkash',
            'amount' => 500.00,
            'transfer_date' => now()->startOfMonth()->addDays(2)->toDateString(),
            'reference_no' => 'REF-TRF-01',
            'notes' => 'Deposit cash to bkash merchant',
            'created_by' => $this->superAdmin->id,
        ]);

        // 1. Filter by bKash: Inflow = 700 (income) + 500 (transfer in) = 1,200
        $bkashRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'method' => 'bkash',
        ]));

        $bkashRes->assertStatus(200);
        $bkashRes->assertSee('INC-BKASH-CH-01');
        $bkashRes->assertDontSee('INC-CASH-CH-01');
        $bkashRes->assertSee('TRF-TEST-CH-01');
        $bkashRes->assertSee('1,200.00'); // Total credit for bkash

        // 2. Filter by Cash: Inflow = 1200, Outflow = 500 (transfer out), Net = 700
        $cashRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'method' => 'cash',
        ]));

        $cashRes->assertStatus(200);
        $cashRes->assertSee('INC-CASH-CH-01');
        $cashRes->assertDontSee('INC-BKASH-CH-01');
        $cashRes->assertSee('TRF-TEST-CH-01');
        $cashRes->assertSee('1,200.00'); // Total credit
        $cashRes->assertSee('500.00');   // Total debit
    }

    public function test_account_statement_filter_by_transaction_type(): void
    {
        $startDate = now()->startOfMonth()->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        // Customer payment
        $payment = Payment::create([
            'payment_number' => 'PAY-STMT-BILL-01',
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'payment_date' => now()->startOfMonth()->toDateString(),
            'status' => 'approved',
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'INC-BILL-TXN-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 1000.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'description' => "Subscription payment received for {$this->customer->full_name}",
            'created_by' => $this->superAdmin->id,
        ]);

        // Recharge
        FinancialTransaction::create([
            'transaction_number' => 'INC-RCH-TXN-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'amount' => 800.00,
            'transaction_date' => now()->startOfMonth()->addDay()->toDateString(),
            'payment_method' => 'bkash',
            'description' => "Recharge payment received via bkash for {$this->customer->full_name}",
            'created_by' => $this->superAdmin->id,
        ]);

        // Installation
        FinancialTransaction::create([
            'transaction_number' => 'INC-INST-TXN-01',
            'category_id' => $this->installationCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'amount' => 500.00,
            'transaction_date' => now()->startOfMonth()->addDays(2)->toDateString(),
            'payment_method' => 'cash',
            'description' => "Installation fee collected for {$this->customer->full_name} [Order: INST-9988]",
            'created_by' => $this->superAdmin->id,
        ]);

        // Expense
        FinancialTransaction::create([
            'transaction_number' => 'EXP-RENT-TXN-01',
            'category_id' => $this->expenseCategory->id,
            'type' => 'expense',
            'amount' => 300.00,
            'transaction_date' => now()->startOfMonth()->addDays(3)->toDateString(),
            'payment_method' => 'bank',
            'description' => 'Office internet bandwidth bill',
            'created_by' => $this->superAdmin->id,
        ]);

        // 1. Filter by recharge
        $rchRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'type' => 'recharge',
        ]));
        $rchRes->assertStatus(200);
        $rchRes->assertSee('INC-RCH-TXN-01');
        $rchRes->assertDontSee('INC-BILL-TXN-01');
        $rchRes->assertDontSee('EXP-RENT-TXN-01');

        // 2. Filter by installation
        $instRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'type' => 'installation',
        ]));
        $instRes->assertStatus(200);
        $instRes->assertSee('INC-INST-TXN-01');
        $instRes->assertDontSee('INC-RCH-TXN-01');
        $instRes->assertDontSee('EXP-RENT-TXN-01');

        // 3. Filter by expense
        $expRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'type' => 'expense',
        ]));
        $expRes->assertStatus(200);
        $expRes->assertSee('EXP-RENT-TXN-01');
        $expRes->assertDontSee('INC-BILL-TXN-01');
        $expRes->assertDontSee('INC-RCH-TXN-01');
    }

    public function test_account_statement_search_filters_transactions_correctly(): void
    {
        $startDate = now()->startOfMonth()->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        FinancialTransaction::create([
            'transaction_number' => 'INC-UNIQUE-ALPHA-99',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'amount' => 1500.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'reference' => 'SPECIAL-NOTE-ALPHA',
            'description' => 'Alpha transaction note for Khurshid',
            'created_by' => $this->superAdmin->id,
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'INC-COMMON-BETA-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 600.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'reference' => 'REGULAR-REF',
            'description' => 'Beta common operating income',
            'created_by' => $this->superAdmin->id,
        ]);

        // Search by unique reference
        $res = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'search' => 'SPECIAL-NOTE-ALPHA',
        ]));

        $res->assertStatus(200);
        $res->assertSee('INC-UNIQUE-ALPHA-99');
        $res->assertDontSee('INC-COMMON-BETA-01');

        // Search by customer name
        $nameRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'search' => 'Khurshid Alam',
        ]));

        $nameRes->assertStatus(200);
        $nameRes->assertSee('INC-UNIQUE-ALPHA-99');
        $nameRes->assertDontSee('INC-COMMON-BETA-01');
    }

    public function test_account_statement_pagination_and_per_page_selection(): void
    {
        $startDate = now()->startOfMonth()->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        // Seed 30 transactions
        for ($i = 1; $i <= 30; $i++) {
            FinancialTransaction::create([
                'transaction_number' => sprintf('INC-BATCH-%03d', $i),
                'category_id' => $this->incomeCategory->id,
                'type' => 'income',
                'amount' => 100.00,
                'transaction_date' => now()->startOfMonth()->toDateString(),
                'payment_method' => 'cash',
                'created_by' => $this->superAdmin->id,
            ]);
        }

        // Default 25 per page: page 1 has 25 items
        $page1Res = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'per_page' => 25,
            'page' => 1,
        ]));

        $page1Res->assertStatus(200);
        $page1Res->assertSee('30 Records');
        $page1Res->assertSee('Showing 1 to 25 of 30 entries');

        // Page 2 has the remaining 5
        $page2Res = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'per_page' => 25,
            'page' => 2,
        ]));

        $page2Res->assertStatus(200);
        $page2Res->assertSee('Showing 26 to 30 of 30 entries');

        // Per page 50: all 30 shown on page 1
        $page50Res = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'per_page' => 50,
        ]));

        $page50Res->assertStatus(200);
        $page50Res->assertSee('Showing 1 to 30 of 30 entries');
    }

    public function test_account_statement_tenant_isolation(): void
    {
        $startDate = now()->startOfMonth()->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        $mainTenant = Tenant::where('slug', 'rongdhonu')->first()
            ?? Tenant::create(['name' => 'Rongdhonu Main', 'slug' => 'rongdhonu', 'status' => 'active']);

        $otherTenant = Tenant::create(['name' => 'Foreign ISP', 'slug' => 'foreign-isp', 'status' => 'active']);

        // Transaction in main tenant
        FinancialTransaction::create([
            'tenant_id' => $mainTenant->id,
            'transaction_number' => 'INC-MAIN-TENANT-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 2500.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // Transaction in other tenant
        FinancialTransaction::create([
            'tenant_id' => $otherTenant->id,
            'transaction_number' => 'INC-OTHER-TENANT-99',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 9999.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->superAdmin->id,
        ]);

        // Acting as SuperAdmin (tenant_id = mainTenant)
        $this->superAdmin->tenant_id = $mainTenant->id;
        $this->superAdmin->save();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements', [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        $response->assertStatus(200);
        $response->assertSee('INC-MAIN-TENANT-01');
        $response->assertDontSee('INC-OTHER-TENANT-99');
        $response->assertDontSee('9,999.00');
    }

    public function test_account_statement_rbac_access_control(): void
    {
        // 1. Super Admin: full access
        $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.statements'))
            ->assertStatus(200);

        // 2. Accountant (Admin with finance.view): full access
        $this->actingAs($this->accountant)
            ->get(route('admin.finance.statements'))
            ->assertStatus(200);

        // 3. Staff (strict view-only): can view statement ledger
        $staffView = $this->actingAs($this->staff)->get(route('admin.finance.statements'));
        $staffView->assertStatus(200);
        $staffView->assertSee('Account Activity Ledger');

        // Confirm immutable ledger principle: No direct edit or delete buttons on rows
        $staffView->assertDontSee('btn-danger');
        $staffView->assertDontSee('action="'.url('admin/finance').'"');
        $staffView->assertDontSee('Edit Statement');
        $staffView->assertDontSee('Delete Statement');

        // 4. Technician without finance.view: 403 Forbidden
        $this->actingAs($this->technician)
            ->get(route('admin.finance.statements'))
            ->assertStatus(403);

        // 5. Guest: redirect to login
        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->get(route('admin.finance.statements'))
            ->assertRedirect(route('login'));
    }

    public function test_account_statement_export_csv_and_print_consistency(): void
    {
        $startDate = now()->startOfMonth()->toDateString();
        $endDate = now()->endOfMonth()->toDateString();

        FinancialTransaction::create([
            'transaction_number' => 'INC-EXPORT-VERIFY-01',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 1750.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'bkash',
            'reference' => 'BKASH-VERIFY-REF',
            'description' => 'Verified export test row',
            'created_by' => $this->superAdmin->id,
        ]);

        // CSV export
        $csvRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements.export', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'method' => 'bkash',
            'search' => 'BKASH-VERIFY-REF',
        ]));

        $csvRes->assertStatus(200);
        $csvRes->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Print view
        $printRes = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements.print', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'method' => 'bkash',
            'search' => 'BKASH-VERIFY-REF',
        ]));

        $printRes->assertStatus(200);
        $printRes->assertSee('Financial Account Statement');
        $printRes->assertSee('BKASH-VERIFY-REF');
        $printRes->assertSee('1,750.00');
    }

    public function test_account_statement_source_traceability_links(): void
    {
        $payment = Payment::create([
            'payment_number' => 'PAY-TRACE-001',
            'customer_id' => $this->customer->id,
            'amount' => 800.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'INC-TRACE-001',
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 800.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'description' => "Subscription payment received for {$this->customer->full_name}",
            'created_by' => $this->superAdmin->id,
        ]);

        $res = $this->actingAs($this->superAdmin)->get(route('admin.finance.statements'));
        $res->assertStatus(200);
        // Link to Customer profile
        $res->assertSee(route('admin.customers.show', $this->customer->id));
        // Link to Payment source
        $res->assertSee(route('admin.payments.show', $payment->id));
    }
}
