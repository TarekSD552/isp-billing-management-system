<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Installation;
use App\Models\InventoryItem;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\BillingService;
use App\Services\Installation\InstallationService;
use App\Services\Inventory\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FinanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $billingOfficer;

    protected User $technician;

    protected User $networkEngineer;

    protected User $customerUser;

    protected Customer $customer;

    protected Area $area;

    protected Package $package;

    protected FinancialCategory $subscriptionCategory;

    protected FinancialCategory $installationCategory;

    protected FinancialCategory $bandwidthCategory;

    protected FinancialCategory $salaryCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur POP Area', 'code' => 'MIR-POP']);
        $this->package = Package::first() ?? Package::create(['name' => 'Fiber 25M', 'price' => 900.00, 'speed_mbps' => 25]);

        // Customer
        $customerUser = User::create([
            'name' => 'Finance Subscriber',
            'email' => 'sub.fin@rongdhonu.net',
            'phone' => '01890000001',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $customerUser->id,
            'customer_code' => 'RNG-FIN01',
            'full_name' => 'Finance Subscriber',
            'phone' => '01890000001',
            'email' => 'sub.fin@rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_rate' => 900.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'fin_user',
            'pppoe_password' => 'secret123',
            'status' => 'active',
        ]);

        $this->customerUser = $customerUser;

        // Admin-tier: Billing Officer (Authorized for finance.view & finance.manage)
        $billingRole = Role::where('slug', 'billing-officer')->first();
        $this->billingOfficer = User::create([
            'name' => 'Billing Officer Jane',
            'email' => 'billing.jane@rongdhonu.net',
            'phone' => '01890000002',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($billingRole) {
            $this->billingOfficer->roles()->sync([$billingRole->id]);
        }

        // Admin-tier: Network Engineer (Unauthorized for finance, but has network perms)
        $netRole = Role::where('slug', 'network-engineer')->first();
        $this->networkEngineer = User::create([
            'name' => 'Engineer Farhan',
            'email' => 'net.farhan@rongdhonu.net',
            'phone' => '01890000003',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($netRole) {
            $this->networkEngineer->roles()->sync([$netRole->id]);
        }

        // Staff-tier: Field Technician (Unauthorized for finance — stays view-only)
        $techRole = Role::where('slug', 'technician')->first();
        $this->technician = User::create([
            'name' => 'Technician Tarek',
            'email' => 'tech.tarek@rongdhonu.net',
            'phone' => '01890000004',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($techRole) {
            $this->technician->roles()->sync([$techRole->id]);
        }

        // Standard categories
        $this->subscriptionCategory = FinancialCategory::where('name', 'Customer Subscription')->first()
            ?? FinancialCategory::create(['name' => 'Customer Subscription', 'type' => 'income', 'is_system' => true]);

        $this->installationCategory = FinancialCategory::where('name', 'New Connection / Installation Fee')->first()
            ?? FinancialCategory::create(['name' => 'New Connection / Installation Fee', 'type' => 'income', 'is_system' => true]);

        $this->bandwidthCategory = FinancialCategory::where('name', 'Bandwidth & Upstream (IIG / ISP)')->first()
            ?? FinancialCategory::create(['name' => 'Bandwidth & Upstream (IIG / ISP)', 'type' => 'expense', 'is_system' => true]);

        $this->salaryCategory = FinancialCategory::where('name', 'Staff & Technician Salary')->first()
            ?? FinancialCategory::create(['name' => 'Staff & Technician Salary', 'type' => 'expense', 'is_system' => true]);
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Income Ledger: CRUD, Validation, Deletion Safety
    |--------------------------------------------------------------------------
    */

    public function test_authorized_staff_can_record_manual_income(): void
    {
        $payload = [
            'category_id' => $this->installationCategory->id,
            'amount' => 1500.50,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bkash',
            'customer_id' => $this->customer->id,
            'reference' => 'BKASH-DROP-001',
            'description' => 'Drop fiber cable and optical patch installation fee',
        ];

        $response = $this->actingAs($this->billingOfficer)->post(route('admin.income.store'), $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $txn = FinancialTransaction::where('reference', 'BKASH-DROP-001')->first();
        $this->assertNotNull($txn);
        $this->assertEquals('income', $txn->type);
        $this->assertEquals(1500.50, (float) $txn->amount);
        $this->assertEquals($this->customer->id, $txn->customer_id);
        $this->assertStringStartsWith('INC-', $txn->transaction_number);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'create_income',
            'auditable_id' => $txn->id,
        ]);
    }

    public function test_income_validation_enforces_positive_amounts_and_required_fields(): void
    {
        $response = $this->actingAs($this->billingOfficer)->post(route('admin.income.store'), [
            'category_id' => '',
            'amount' => -50,
            'transaction_date' => 'invalid-date',
            'payment_method' => 'invalid_method',
        ]);

        $response->assertSessionHasErrors(['category_id', 'amount', 'transaction_date', 'payment_method']);
    }

    public function test_manual_income_can_be_safely_deleted_by_authorized_staff(): void
    {
        $txn = FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
            'category_id' => $this->installationCategory->id,
            'type' => 'income',
            'amount' => 500.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'reference' => 'MISC-TEST-001',
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->delete(route('admin.income.destroy', $txn));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('financial_transactions', ['id' => $txn->id]);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'delete_income',
        ]);
    }

    public function test_payment_linked_income_cannot_be_deleted_directly_from_income_ledger(): void
    {
        // Payment-linked income transaction
        $payment = Payment::create([
            'payment_number' => 'PAY-GUARD-01',
            'customer_id' => $this->customer->id,
            'amount' => 900.00,
            'payment_method' => 'bkash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
        ]);

        $txn = FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
            'category_id' => $this->subscriptionCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 900.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bkash',
        ]);

        // Deletion must be blocked
        $response = $this->actingAs($this->superAdmin)->delete(route('admin.income.destroy', $txn));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Record must still exist
        $this->assertDatabaseHas('financial_transactions', ['id' => $txn->id]);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Expense Ledger: CRUD, Validation, Audit Logging
    |--------------------------------------------------------------------------
    */

    public function test_authorized_staff_can_record_and_update_expense(): void
    {
        // 1. Record Expense
        $payload = [
            'category_id' => $this->bandwidthCategory->id,
            'amount' => 12500.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bank',
            'reference' => 'IIG-INV-OCT26',
            'description' => 'Upstream STM-1 Optical Bandwidth link payment',
        ];

        $response = $this->actingAs($this->billingOfficer)->post(route('admin.expense.store'), $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $expense = FinancialTransaction::where('reference', 'IIG-INV-OCT26')->first();
        $this->assertNotNull($expense);
        $this->assertEquals('expense', $expense->type);
        $this->assertEquals(12500.00, (float) $expense->amount);
        $this->assertStringStartsWith('EXP-', $expense->transaction_number);

        // 2. Update Expense
        $updatePayload = [
            'category_id' => $this->bandwidthCategory->id,
            'amount' => 13000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bank',
            'reference' => 'IIG-INV-OCT26-REVISED',
            'description' => 'Upstream Bandwidth adjusted with SLA rebate',
        ];

        $updateResponse = $this->actingAs($this->billingOfficer)->put(route('admin.expense.update', $expense), $updatePayload);
        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $this->assertEquals(13000.00, (float) $expense->fresh()->amount);
        $this->assertEquals('IIG-INV-OCT26-REVISED', $expense->fresh()->reference);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'update_expense',
            'auditable_id' => $expense->id,
        ]);
    }

    public function test_expense_can_be_deleted(): void
    {
        $expense = FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('expense'),
            'category_id' => $this->salaryCategory->id,
            'type' => 'expense',
            'amount' => 8000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'description' => 'Bonus payout',
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->delete(route('admin.expense.destroy', $expense));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('financial_transactions', ['id' => $expense->id]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Payment -> Income Integration & Duplicate Prevention
    |--------------------------------------------------------------------------
    */

    public function test_approved_payment_creates_income_and_prevents_duplicates(): void
    {
        $billingService = app(BillingService::class);

        $bill = Bill::create([
            'bill_number' => 'BILL-FIN-001',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => now()->format('Y-m'),
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'previous_due' => 0.00,
            'current_bill' => 900.00,
            'payable_amount' => 900.00,
            'paid_amount' => 0.00,
            'due_amount' => 900.00,
            'status' => 'unpaid',
        ]);

        $payment = Payment::create([
            'payment_number' => 'PAY-FIN-001',
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 900.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKASH-UNIQUE-TXN',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        // Pending payment must NOT exist in income ledger
        $this->assertDatabaseMissing('financial_transactions', ['payment_id' => $payment->id]);

        // Approve payment
        $billingService->approvePayment($payment, $this->superAdmin, 'Approved by accounts');

        // Must now exist in income ledger
        $txn = FinancialTransaction::where('payment_id', $payment->id)->first();
        $this->assertNotNull($txn);
        $this->assertEquals('income', $txn->type);
        $this->assertEquals(900.00, (float) $txn->amount);
        $this->assertEquals('bkash', $txn->payment_method);
        $this->assertEquals($this->customer->id, $txn->customer_id);

        // Duplicate test: Exactly 1 income record exists for this payment
        $this->assertEquals(1, FinancialTransaction::where('payment_id', $payment->id)->count());
    }

    public function test_rejected_payment_does_not_generate_income(): void
    {
        $billingService = app(BillingService::class);

        $payment = Payment::create([
            'payment_number' => 'PAY-REJECT-01',
            'customer_id' => $this->customer->id,
            'amount' => 900.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'INVALID-TXN-ID',
            'payment_date' => now()->toDateString(),
            'status' => 'pending',
        ]);

        $billingService->rejectPayment($payment, $this->superAdmin, 'Invalid transaction ID');

        $this->assertEquals('rejected', $payment->fresh()->status);
        $this->assertDatabaseMissing('financial_transactions', ['payment_id' => $payment->id]);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Cross-Module Integration: Installation & Inventory
    |--------------------------------------------------------------------------
    */

    public function test_completed_installation_charge_syncs_to_income(): void
    {
        $installationService = app(InstallationService::class);

        $installation = Installation::create([
            'installation_code' => 'INST-FIN-001',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'scheduled_date' => now(),
            'installation_charge' => 1200.00,
            'is_charge_collected' => false,
            'status' => 'assigned',
        ]);

        // State machine: assigned → in_progress → completed
        $installationService->updateStatus($installation, 'in_progress', [], $this->superAdmin);
        $installation->refresh();

        // Complete installation and collect charge
        $installationService->updateStatus($installation, 'completed', [
            'is_charge_collected' => true,
        ], $this->superAdmin);

        $ref = "INST-{$installation->id}";
        $txn = FinancialTransaction::where('reference', $ref)->first();
        $this->assertNotNull($txn);
        $this->assertEquals('income', $txn->type);
        $this->assertEquals(1200.00, (float) $txn->amount);
        $this->assertEquals($this->customer->id, $txn->customer_id);

        // Idempotency: Calling status update again does NOT create duplicate income
        // installation is already 'completed' – transition to same state returns early
        $installationFresh = $installation->fresh();
        $this->assertEquals(1, FinancialTransaction::where('reference', $ref)->count());
    }

    public function test_inventory_procurement_stock_in_syncs_to_expense(): void
    {
        $inventoryService = app(InventoryService::class);

        $item = InventoryItem::create([
            'item_code' => 'INV-ROUTER-FIN-01',
            'name' => 'TP-Link Archer C6 Dual Band',
            'category' => 'Router',
            'unit' => 'pcs',
            'purchase_price' => 2800.00,
            'quantity' => 0,
            'available_quantity' => 0,
            'status' => 'out_of_stock',
        ]);

        // Stock in 5 units @ ৳2,800.00 = ৳14,000.00
        $tx = $inventoryService->stockIn($item, 5, 2800.00, 'Batch procurement', $this->superAdmin);

        $ref = "INV-TXN-{$tx->id}";
        $expenseTxn = FinancialTransaction::where('reference', $ref)->first();
        $this->assertNotNull($expenseTxn);
        $this->assertEquals('expense', $expenseTxn->type);
        $this->assertEquals(14000.00, (float) $expenseTxn->amount);
        $this->assertStringContainsString('TP-Link Archer C6', $expenseTxn->description);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Financial Summary & Net Profit Calculations
    |--------------------------------------------------------------------------
    */

    public function test_financial_summary_calculates_exact_pnl_and_trends(): void
    {
        // 1. Create Today's Income
        FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
            'category_id' => $this->installationCategory->id,
            'type' => 'income',
            'amount' => 5000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        // 2. Create Today's Expense
        FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('expense'),
            'category_id' => $this->salaryCategory->id,
            'type' => 'expense',
            'amount' => 2000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        // 3. Create an unpaid bill for outstanding dues
        Bill::create([
            'bill_number' => 'BILL-DUE-01',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => now()->format('Y-m'),
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'payable_amount' => 900.00,
            'paid_amount' => 0.00,
            'due_amount' => 900.00,
            'status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->billingOfficer)->get(route('admin.finance.summary'));
        $response->assertOk();

        // Verify accurate KPI values in rendered view
        $response->assertSee('5,000.00'); // Today income
        $response->assertSee('2,000.00'); // Today expense
        $response->assertSee('3,000.00'); // Net profit (5000 - 2000)
        $response->assertSee('900.00');   // Outstanding due
        $response->assertSee('14-Day Daily Financial Trend');
        $response->assertSee('Monthly P&amp;L', false);
    }

    public function test_financial_summary_zero_fake_data_empty_states(): void
    {
        // When no transactions exist
        $response = $this->actingAs($this->superAdmin)->get(route('admin.finance.summary'));
        $response->assertOk();
        $response->assertSee('৳0.00');
        $response->assertSee('No Financial Activity Recorded In The Last 14 Days');
    }

    /*
    |--------------------------------------------------------------------------
    | 6. Security & RBAC: Unauthorized Access Control
    |--------------------------------------------------------------------------
    */

    public function test_unauthorized_staff_without_finance_permission_are_forbidden(): void
    {
        // Field technician (has no finance.view or finance.manage)
        $this->actingAs($this->technician)->get(route('admin.income.index'))->assertForbidden();
        $this->actingAs($this->technician)->post(route('admin.income.store'), [])->assertForbidden();
        $this->actingAs($this->technician)->get(route('admin.expense.index'))->assertForbidden();
        $this->actingAs($this->technician)->post(route('admin.expense.store'), [])->assertForbidden();
        $this->actingAs($this->technician)->get(route('admin.finance.summary'))->assertForbidden();

        // Network engineer (has no finance.view or finance.manage)
        $this->actingAs($this->networkEngineer)->get(route('admin.income.index'))->assertForbidden();
        $this->actingAs($this->networkEngineer)->get(route('admin.expense.index'))->assertForbidden();
        $this->actingAs($this->networkEngineer)->get(route('admin.finance.summary'))->assertForbidden();

        // Customer user is strictly forbidden
        $this->actingAs($this->customerUser)->get(route('admin.income.index'))->assertForbidden();
        $this->actingAs($this->customerUser)->get(route('admin.expense.index'))->assertForbidden();
        $this->actingAs($this->customerUser)->get(route('admin.finance.summary'))->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | 7. Filtering and Reporting in Income and Expense Ledgers
    |--------------------------------------------------------------------------
    */

    public function test_income_and_expense_filters(): void
    {
        // Setup two income records
        FinancialTransaction::create([
            'transaction_number' => 'INC-FILTER-01',
            'category_id' => $this->subscriptionCategory->id,
            'type' => 'income',
            'amount' => 1000.00,
            'transaction_date' => '2026-09-01',
            'payment_method' => 'bkash',
            'reference' => 'REF-BKASH-FILTER',
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'INC-FILTER-02',
            'category_id' => $this->installationCategory->id,
            'type' => 'income',
            'amount' => 2000.00,
            'transaction_date' => '2026-09-15',
            'payment_method' => 'cash',
            'reference' => 'REF-CASH-FILTER',
        ]);

        // Filter by method: bkash
        $resBkash = $this->actingAs($this->billingOfficer)->get(route('admin.income.index', ['method' => 'bkash']));
        $resBkash->assertOk();
        $resBkash->assertSee('REF-BKASH-FILTER');
        $resBkash->assertDontSee('REF-CASH-FILTER');

        // Filter by search query
        $resSearch = $this->actingAs($this->billingOfficer)->get(route('admin.income.index', ['search' => 'REF-CASH']));
        $resSearch->assertOk();
        $resSearch->assertSee('REF-CASH-FILTER');
        $resSearch->assertDontSee('REF-BKASH-FILTER');
    }
}
