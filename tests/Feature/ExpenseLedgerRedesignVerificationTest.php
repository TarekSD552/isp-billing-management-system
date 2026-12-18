<?php

namespace Tests\Feature;

use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExpenseLedgerRedesignVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $financeStaff;

    protected FinancialCategory $bandwidthCategory;

    protected FinancialCategory $salaryCategory;

    protected FinancialCategory $equipmentCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();

        $financeRole = Role::firstOrCreate(['slug' => 'finance-manager'], ['name' => 'Finance Manager']);
        $viewPerm = Permission::where('slug', 'finance.view')->firstOrFail();
        $managePerm = Permission::where('slug', 'finance.manage')->firstOrFail();
        $financeRole->permissions()->syncWithoutDetaching([$viewPerm->id, $managePerm->id]);

        $this->financeStaff = User::create([
            'name' => 'Finance Officer Zahid',
            'email' => 'zahid.expense@rongdhonu.net',
            'phone' => '01711999888',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);
        $this->financeStaff->roles()->attach($financeRole);

        $this->bandwidthCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Bandwidth & Upstream (IIG / ISP)', 'type' => 'expense'],
            ['is_system' => true]
        );

        $this->salaryCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Staff & Technician Salary', 'type' => 'expense'],
            ['is_system' => true]
        );

        $this->equipmentCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Network Equipment & Fiber', 'type' => 'expense'],
            ['is_system' => true]
        );
    }

    public function test_expense_ledger_page_loads_with_header_and_real_summaries(): void
    {
        FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('expense'),
            'category_id' => $this->bandwidthCategory->id,
            'type' => 'expense',
            'amount' => 15000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bank',
            'description' => 'Payee: Summit Communications Ltd | Monthly IIG Bandwidth',
        ]);

        FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('expense'),
            'category_id' => $this->salaryCategory->id,
            'type' => 'expense',
            'amount' => 25000.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'cash',
            'description' => 'Staff salaries',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.expense.index'));

        $response->assertOk();

        // 1. Page Header
        $response->assertSee(__('billing.expense_ledger'));
        $response->assertSee(__('billing.expense_ledger_subtitle'));
        $response->assertSee('+ '.__('billing.add_expense'));
        $response->assertDontSee('+ + '.__('billing.add_expense'));
        $response->assertSee('Financial Summary');

        // 2. Summary Cards
        $response->assertSee("Today's Expenditure", false);
        $response->assertSee('15,000.00');
        $response->assertSee('Month-to-Date');
        $response->assertSee('40,000.00'); // 15000 + 25000
        $response->assertSee('Year-to-Date');

        // 3. Filter Card
        $response->assertSee('Filter Expenses');
        $response->assertSee('id="expense-filter-form"', false);

        // 4. Transactions Card
        $response->assertSee('Expense Transactions');
    }

    public function test_filter_card_contains_all_required_inputs_and_actions(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.expense.index'));

        $response->assertOk();
        $response->assertSee('name="search"', false);
        $response->assertSee('name="category_id"', false);
        $response->assertSee('name="start_date"', false);
        $response->assertSee('name="end_date"', false);
        $response->assertSee('id="expense-filter-btn"', false);
        $response->assertSee('placeholder="Txn #, vendor, reference, description..."', false);
    }

    public function test_expense_filtering_by_search_category_and_date(): void
    {
        FinancialTransaction::create([
            'transaction_number' => 'EXP-SEARCH-BW',
            'category_id' => $this->bandwidthCategory->id,
            'type' => 'expense',
            'amount' => 12000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bank',
            'reference' => 'REF-BW-SPECIAL',
            'description' => 'Payee: Fiber@Home | Upstream transmission link',
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'EXP-SEARCH-EQUIP',
            'category_id' => $this->equipmentCategory->id,
            'type' => 'expense',
            'amount' => 4500.00,
            'transaction_date' => now()->subDays(5)->toDateString(),
            'payment_method' => 'cash',
            'reference' => 'REF-EQUIP-ROUTER',
            'description' => 'Payee: TechLand | Core router SFP modules',
        ]);

        // Filter by Reference Search
        $resSearch = $this->actingAs($this->superAdmin)->get(route('admin.expense.index', ['search' => 'REF-BW-SPECIAL']));
        $resSearch->assertOk();
        $resSearch->assertSee('EXP-SEARCH-BW');
        $resSearch->assertDontSee('EXP-SEARCH-EQUIP');

        // Filter by Vendor Search
        $resVendor = $this->actingAs($this->superAdmin)->get(route('admin.expense.index', ['search' => 'TechLand']));
        $resVendor->assertOk();
        $resVendor->assertSee('EXP-SEARCH-EQUIP');
        $resVendor->assertDontSee('EXP-SEARCH-BW');

        // Filter by Category
        $resCat = $this->actingAs($this->superAdmin)->get(route('admin.expense.index', ['category_id' => $this->bandwidthCategory->id]));
        $resCat->assertOk();
        $resCat->assertSee('EXP-SEARCH-BW');
        $resCat->assertDontSee('EXP-SEARCH-EQUIP');

        // Filter by Date
        $resDate = $this->actingAs($this->superAdmin)->get(route('admin.expense.index', [
            'start_date' => now()->subDays(6)->toDateString(),
            'end_date' => now()->subDays(4)->toDateString(),
        ]));
        $resDate->assertOk();
        $resDate->assertSee('EXP-SEARCH-EQUIP');
        $resDate->assertDontSee('EXP-SEARCH-BW');
    }

    public function test_expense_table_renders_all_eight_columns(): void
    {
        FinancialTransaction::create([
            'transaction_number' => 'EXP-COL-001',
            'category_id' => $this->bandwidthCategory->id,
            'type' => 'expense',
            'amount' => 8500.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bank',
            'reference' => 'INV-COL-8500',
            'description' => 'Payee: NTT Communications | IP Transit',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.expense.index'));
        $response->assertOk();

        // 8 Columns verified
        $response->assertSee('Txn #');
        $response->assertSee('Category');
        $response->assertSee('Vendor / Payee');
        $response->assertSee('Reference');
        $response->assertSee('Description');
        $response->assertSee('Date');
        $response->assertSee('Amount');
        $response->assertSee('Actions');

        // Rendered row values
        $response->assertSee('EXP-COL-001');
        $response->assertSee('NTT Communications');
        $response->assertSee('INV-COL-8500');
        $response->assertSee('-৳8,500.00');
        $response->assertSee('Delete');
    }

    public function test_empty_state_renders_when_no_expenses_exist(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.expense.index'));

        $response->assertOk();
        $response->assertSee('No Expense Transactions Found');
        $response->assertSee('No expenses match the selected criteria. Record an expense or adjust the filters.');
        $response->assertSee('0 record(s)');
    }

    public function test_record_expense_form_renders_with_all_required_fields(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.expense.index'));

        $response->assertOk();
        $response->assertSee('Record Operating Expense');
        $response->assertSee('Add a verified business operating expense to the financial ledger.');
        $response->assertSee('action="'.route('admin.expense.store').'"', false);
        $response->assertSee('id="record-expense-form"', false);
        $response->assertSee('name="category_id"', false);
        $response->assertSee('name="amount"', false);
        $response->assertSee('name="vendor"', false);
        $response->assertSee('name="transaction_date"', false);
        $response->assertSee('name="payment_method"', false);
        $response->assertSee('name="reference"', false);
        $response->assertSee('name="description"', false);
        $response->assertSee('id="save-expense-btn"', false);
    }

    public function test_authorized_staff_can_record_expense_via_form(): void
    {
        $response = $this->actingAs($this->financeStaff)->post(route('admin.expense.store'), [
            'category_id' => $this->bandwidthCategory->id,
            'amount' => 18000.00,
            'vendor' => 'Bangladesh Submarine Cable Co.',
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bank',
            'reference' => 'BSCCL-INV-2026',
            'description' => 'Upstream SEA-ME-WE 5 bandwidth fee',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('financial_transactions', [
            'category_id' => $this->bandwidthCategory->id,
            'amount' => 18000.00,
            'payment_method' => 'bank',
            'reference' => 'BSCCL-INV-2026',
            'type' => 'expense',
        ]);

        $created = FinancialTransaction::where('reference', 'BSCCL-INV-2026')->first();
        $this->assertNotNull($created);
        $this->assertEquals('Bangladesh Submarine Cable Co.', $created->vendor);

        // Verify it appears in index table
        $indexRes = $this->actingAs($this->financeStaff)->get(route('admin.expense.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Bangladesh Submarine Cable Co.');
        $indexRes->assertSee('-৳18,000.00');
        $indexRes->assertSee('18,000.00'); // in summary cards
    }

    public function test_expense_validation_fails_with_invalid_inputs(): void
    {
        $response = $this->actingAs($this->financeStaff)->post(route('admin.expense.store'), [
            'category_id' => '',
            'amount' => -50,
            'payment_method' => 'invalid_channel',
            'transaction_date' => 'bad-date',
        ]);

        $response->assertSessionHasErrors(['category_id', 'amount', 'payment_method', 'transaction_date']);
    }

    public function test_authorized_staff_can_delete_expense(): void
    {
        $expense = FinancialTransaction::create([
            'transaction_number' => 'EXP-DEL-001',
            'category_id' => $this->salaryCategory->id,
            'type' => 'expense',
            'amount' => 5000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        $this->assertDatabaseHas('financial_transactions', ['id' => $expense->id]);

        $response = $this->actingAs($this->financeStaff)->delete(route('admin.expense.destroy', $expense));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('financial_transactions', ['id' => $expense->id]);
    }
}
