<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IncomeLedgerRedesignVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $financeStaff;

    protected User $unauthorizedStaff;

    protected Customer $customer;

    protected FinancialCategory $subCategory;

    protected FinancialCategory $installCategory;

    protected FinancialCategory $equipmentCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();

        // Finance Staff role with finance.view & finance.manage
        $financeRole = Role::firstOrCreate(['slug' => 'finance-manager'], ['name' => 'Finance Manager']);
        $viewPerm = Permission::where('slug', 'finance.view')->firstOrFail();
        $managePerm = Permission::where('slug', 'finance.manage')->firstOrFail();
        $financeRole->permissions()->syncWithoutDetaching([$viewPerm->id, $managePerm->id]);

        $this->financeStaff = User::create([
            'name' => 'Finance Officer Zahid',
            'email' => 'zahid.finance@rongdhonu.net',
            'phone' => '01711999888',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);
        $this->financeStaff->roles()->attach($financeRole);

        // Staff without finance permissions
        $this->unauthorizedStaff = User::create([
            'name' => 'Support Staff',
            'email' => 'support.noperm@rongdhonu.net',
            'phone' => '01711999889',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $area = Area::first();
        $package = Package::where('is_active', true)->first();

        $custUser = User::create([
            'name' => 'Kaiser Ahmed',
            'email' => 'kaiser@subscriber.rongdhonu.net',
            'phone' => '01812345678',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $custUser->id,
            'customer_code' => 'RNG-5001',
            'full_name' => 'Kaiser Ahmed',
            'phone' => '01812345678',
            'email' => 'kaiser@subscriber.rongdhonu.net',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'kaiser5001',
            'pppoe_password' => 'secret123',
            'status' => 'active',
        ]);

        $this->subCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Customer Subscription'],
            ['type' => 'income', 'is_system' => true]
        );

        $this->installCategory = FinancialCategory::firstOrCreate(
            ['name' => 'New Connection / Installation Fee'],
            ['type' => 'income', 'is_system' => true]
        );

        $this->equipmentCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Router & Equipment Sale'],
            ['type' => 'income', 'is_system' => false]
        );
    }

    public function test_income_ledger_page_loads_with_correct_header_and_summary_cards(): void
    {
        // Create transactions: one today, one this month, one earlier this year
        FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
            'category_id' => $this->subCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
            'category_id' => $this->installCategory->id,
            'type' => 'income',
            'amount' => 1500.00,
            'transaction_date' => now()->startOfMonth()->toDateString(),
            'payment_method' => 'bkash',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.income.index'));

        $response->assertOk();
        // 1. Page Header
        $response->assertSee('Income Ledger');
        $response->assertSee(__('billing.income_ledger_subtitle'));
        $response->assertSee('+ '.__('billing.add_income'));
        $response->assertSee('Financial Summary');

        // 2. Summary Cards
        $response->assertSee("Today's Income", false);
        $response->assertSee('1,000.00');
        $response->assertSee('Month-to-Date');
        $response->assertSee('2,500.00'); // 1000 + 1500
        $response->assertSee('Year-to-Date');

        // 3. Filter Card
        $response->assertSee('Filter Income');
        $response->assertSee('id="income-filter-form"', false);

        // 4. Transactions Card
        $response->assertSee('Income Transactions');
    }

    public function test_filter_card_contains_all_required_inputs_and_actions(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.income.index'));

        $response->assertOk();
        $response->assertSee('name="search"', false);
        $response->assertSee('name="category_id"', false);
        $response->assertSee('name="method"', false);
        $response->assertSee('name="start_date"', false);
        $response->assertSee('name="end_date"', false);
        $response->assertSee('id="income-filter-btn"', false);
    }

    public function test_income_filtering_by_search_category_method_and_date(): void
    {
        $txn1 = FinancialTransaction::create([
            'transaction_number' => 'INC-SEARCH-TARGET',
            'category_id' => $this->subCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'amount' => 800.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bkash',
            'reference' => 'BKS-REF-SPECIAL',
            'description' => 'Targeted search entry',
        ]);

        $txn2 = FinancialTransaction::create([
            'transaction_number' => 'INC-OTHER-ROUTER',
            'category_id' => $this->equipmentCategory->id,
            'type' => 'income',
            'amount' => 2200.00,
            'transaction_date' => now()->subDays(5)->toDateString(),
            'payment_method' => 'cash',
            'reference' => 'CASH-REC-ROUTER',
            'description' => 'Archer C6 router sale',
        ]);

        // Filter by Search
        $resSearch = $this->actingAs($this->superAdmin)->get(route('admin.income.index', ['search' => 'BKS-REF-SPECIAL']));
        $resSearch->assertOk();
        $resSearch->assertSee('INC-SEARCH-TARGET');
        $resSearch->assertDontSee('INC-OTHER-ROUTER');

        // Filter by Category
        $resCat = $this->actingAs($this->superAdmin)->get(route('admin.income.index', ['category_id' => $this->equipmentCategory->id]));
        $resCat->assertOk();
        $resCat->assertSee('INC-OTHER-ROUTER');
        $resCat->assertDontSee('INC-SEARCH-TARGET');

        // Filter by Payment Method
        $resMethod = $this->actingAs($this->superAdmin)->get(route('admin.income.index', ['method' => 'cash']));
        $resMethod->assertOk();
        $resMethod->assertSee('INC-OTHER-ROUTER');
        $resMethod->assertDontSee('INC-SEARCH-TARGET');

        // Filter by Date Range
        $resDate = $this->actingAs($this->superAdmin)->get(route('admin.income.index', [
            'start_date' => now()->subDays(6)->toDateString(),
            'end_date' => now()->subDays(4)->toDateString(),
        ]));
        $resDate->assertOk();
        $resDate->assertSee('INC-OTHER-ROUTER');
        $resDate->assertDontSee('INC-SEARCH-TARGET');
    }

    public function test_income_table_renders_all_required_columns_and_colored_badges(): void
    {
        $payment = Payment::create([
            'payment_number' => 'PAY-PROTECT-TEST',
            'customer_id' => $this->customer->id,
            'amount' => 1200.00,
            'payment_method' => 'bkash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
        ]);

        $protectedTxn = FinancialTransaction::create([
            'transaction_number' => 'INC-PROT-001',
            'category_id' => $this->subCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 1200.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bkash',
            'reference' => 'TRX-PROT-1200',
            'description' => 'Monthly subscription payment',
        ]);

        $manualTxn = FinancialTransaction::create([
            'transaction_number' => 'INC-MANUAL-002',
            'category_id' => $this->equipmentCategory->id,
            'type' => 'income',
            'amount' => 450.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'reference' => 'REC-MANUAL-450',
            'description' => 'Fiber patch cord sale',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.income.index'));
        $response->assertOk();

        // Columns verified
        $response->assertSee('Txn #');
        $response->assertSee('Category');
        $response->assertSee('Subscriber / Source');
        $response->assertSee('Method');
        $response->assertSee('Reference');
        $response->assertSee('Description');
        $response->assertSee('Date');
        $response->assertSee('Amount');
        $response->assertSee('Actions');

        // Protected badge for payment-linked income
        $response->assertSee('INC-PROT-001');
        $response->assertSee('Protected');

        // Delete button for manual income
        $response->assertSee('INC-MANUAL-002');
        $response->assertSee('Delete');
        $response->assertSee('+৳1,200.00');
        $response->assertSee('+৳450.00');
    }

    public function test_record_income_modal_renders_with_all_required_fields(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.income.index'));

        $response->assertOk();
        $response->assertSee('id="recordIncomeModal"', false);
        $response->assertSee('action="'.route('admin.income.store').'"', false);
        $response->assertSee('name="category_id"', false);
        $response->assertSee('name="amount"', false);
        $response->assertSee('name="payment_method"', false);
        $response->assertSee('name="transaction_date"', false);
        $response->assertSee('name="reference"', false);
        $response->assertSee('name="description"', false);
        $response->assertSee('id="save-income-btn"', false);
    }

    public function test_authorized_staff_can_record_manual_income_via_form(): void
    {
        $response = $this->actingAs($this->financeStaff)
            ->post(route('admin.income.store'), [
                'category_id' => $this->installCategory->id,
                'amount' => 2000.00,
                'payment_method' => 'bank',
                'transaction_date' => now()->toDateString(),
                'reference' => 'BANK-DEP-9988',
                'description' => 'Corporate fiber optical setup fee',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('financial_transactions', [
            'category_id' => $this->installCategory->id,
            'amount' => 2000.00,
            'payment_method' => 'bank',
            'reference' => 'BANK-DEP-9988',
            'type' => 'income',
        ]);
    }

    public function test_manual_income_validation_fails_with_invalid_inputs(): void
    {
        $response = $this->actingAs($this->financeStaff)
            ->post(route('admin.income.store'), [
                'category_id' => '',
                'amount' => -100,
                'payment_method' => 'invalid_channel',
                'transaction_date' => 'bad-date',
            ]);

        $response->assertSessionHasErrors(['category_id', 'amount', 'payment_method', 'transaction_date']);
    }

    public function test_protected_subscription_income_cannot_be_deleted(): void
    {
        $payment = Payment::create([
            'payment_number' => 'PAY-DEL-GUARD',
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
        ]);

        $txn = FinancialTransaction::create([
            'transaction_number' => 'INC-LOCK-001',
            'category_id' => $this->subCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 1000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bkash',
        ]);

        $response = $this->actingAs($this->superAdmin)->delete(route('admin.income.destroy', $txn));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('financial_transactions', ['id' => $txn->id]);
    }

    public function test_unprotected_manual_income_can_be_deleted(): void
    {
        $manualTxn = FinancialTransaction::create([
            'transaction_number' => 'INC-CAN-DELETE',
            'category_id' => $this->equipmentCategory->id,
            'type' => 'income',
            'amount' => 300.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        $response = $this->actingAs($this->superAdmin)->delete(route('admin.income.destroy', $manualTxn));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('financial_transactions', ['id' => $manualTxn->id]);
    }

    public function test_unauthorized_user_cannot_access_income_ledger(): void
    {
        // Guest redirected
        $this->get(route('admin.income.index'))->assertRedirect(route('login'));

        // Staff without finance permission receives 403
        $this->actingAs($this->unauthorizedStaff)
            ->get(route('admin.income.index'))
            ->assertForbidden();
    }
}
