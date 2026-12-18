<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\BillingService;
use App\Services\Dashboard\DashboardService;
use App\Services\Report\ReportService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected BillingService $billingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->adminUser->roles()->sync([$superAdminRole->id]);
        }

        $this->area = Area::first();
        $this->package = Package::first();

        $customerUser = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'user_id' => $customerUser->id,
            'customer_code' => 'RNG-FIN-01',
            'full_name' => 'Financial Test Customer',
            'phone' => '01711223344',
            'email' => 'fintest@example.com',
            'pppoe_username' => 'fintest_pppoe',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'fintest_pppoe',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => 0.00,
            'credit_balance' => 0.00,
        ]);

        $this->billingService = app(BillingService::class);
    }

    public function test_collections_scope_excludes_account_credit(): void
    {
        // 1. External payment (bKash) - Approved
        $p1 = Payment::create([
            'payment_number' => 'PAY-TEST-0001',
            'customer_id' => $this->customer->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TXN001',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
            'verified_by' => $this->adminUser->id,
        ]);

        // 2. Internal credit settlement (account_credit) - Approved
        $p2 = Payment::create([
            'payment_number' => 'PAY-TEST-0002',
            'customer_id' => $this->customer->id,
            'amount' => 500.00,
            'payment_method' => 'account_credit',
            'transaction_id' => null,
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
            'verified_by' => $this->adminUser->id,
        ]);

        // 3. Pending payment
        $p3 = Payment::create([
            'payment_number' => 'PAY-TEST-0003',
            'customer_id' => $this->customer->id,
            'amount' => 300.00,
            'payment_method' => 'cash',
            'transaction_id' => null,
            'status' => 'pending',
            'payment_date' => now()->toDateString(),
        ]);

        // Assert: collections scope only returns approved non-account-credit payments
        $collections = Payment::collections()->get();
        $this->assertCount(1, $collections);
        $this->assertEquals($p1->id, $collections->first()->id);
        $this->assertEquals(800.00, (float) Payment::collections()->sum('amount'));

        // All approved payments count is 2 (800 + 500 = 1300)
        $this->assertEquals(1300.00, (float) Payment::approved()->sum('amount'));
    }

    public function test_dashboard_and_payment_verification_reflect_actual_collections(): void
    {
        // Create an approved external cash payment of 1,200
        Payment::create([
            'payment_number' => 'PAY-DASH-001',
            'customer_id' => $this->customer->id,
            'amount' => 1200.00,
            'payment_method' => 'cash',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
            'verified_by' => $this->adminUser->id,
        ]);

        // Create an approved internal account_credit payment of 600
        Payment::create([
            'payment_number' => 'PAY-DASH-002',
            'customer_id' => $this->customer->id,
            'amount' => 600.00,
            'payment_method' => 'account_credit',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
            'verified_by' => $this->adminUser->id,
        ]);

        $dashboardService = app(DashboardService::class);
        $metrics = $dashboardService->getBillingMetrics();

        // Dashboard collections must strictly be 1,200 (excluding 600 internal credit)
        $this->assertEquals(1200.00, $metrics['today_collection']);
        $this->assertEquals(1200.00, $metrics['monthly_collection']);

        // Payment verification page response check
        $response = $this->actingAs($this->adminUser)->get(route('admin.payments.index'));
        $response->assertOk();
        $response->assertViewHas('approvedToday', 1200.00);
        $response->assertViewHas('approvedMonth', 1200.00);
    }

    public function test_income_ledger_preserves_subscriber_collections_and_installation_fees(): void
    {
        $subscriptionCategory = FinancialCategory::where('name', 'Customer Subscription')->where('type', 'income')->first();
        if (! $subscriptionCategory) {
            $subscriptionCategory = FinancialCategory::create([
                'name' => 'Customer Subscription',
                'type' => 'income',
                'is_system' => true,
            ]);
        }

        $installationCategory = FinancialCategory::where('name', 'Installation Fee')->where('type', 'income')->first();
        if (! $installationCategory) {
            $installationCategory = FinancialCategory::create([
                'name' => 'Installation Fee',
                'type' => 'income',
                'is_system' => true,
            ]);
        }

        // Subscriber subscription payment & income
        $payment = Payment::create([
            'payment_number' => 'PAY-INC-001',
            'customer_id' => $this->customer->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
            'verified_by' => $this->adminUser->id,
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'INC-TEST-0001',
            'category_id' => $subscriptionCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 800.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bkash',
            'reference' => 'BKASH001',
            'description' => 'Subscription payment',
            'created_by' => $this->adminUser->id,
        ]);

        // Legitimate non-subscription installation fee income
        FinancialTransaction::create([
            'transaction_number' => 'INC-TEST-0002',
            'category_id' => $installationCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => null,
            'amount' => 1000.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'reference' => 'INST-FEE-01',
            'description' => 'New line connection fee',
            'created_by' => $this->adminUser->id,
        ]);

        // Accounting Rules Verification:
        // Collections = Actual approved subscriber bill/payment collections only = 800
        $subscriberCollections = (float) Payment::collections()->whereDate('payment_date', today())->sum('amount');
        $this->assertEquals(800.00, $subscriberCollections);

        // Total Income/Revenue = Subscriber collections (800) + installation fees (1,000) = 1,800
        $totalIncome = (float) FinancialTransaction::income()->whereDate('transaction_date', today())->sum('amount');
        $this->assertEquals(1800.00, $totalIncome);

        // Both metrics are valid, distinct, and reconciled:
        $this->assertEquals($totalIncome, $subscriberCollections + 1000.00);
    }

    public function test_unique_payment_id_prevents_duplicate_financial_transactions(): void
    {
        $subscriptionCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Customer Subscription', 'type' => 'income'],
            ['is_system' => true]
        );

        $payment = Payment::create([
            'payment_number' => 'PAY-DUP-001',
            'customer_id' => $this->customer->id,
            'amount' => 500.00,
            'payment_method' => 'nagad',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
        ]);

        // First insertion succeeds
        FinancialTransaction::create([
            'transaction_number' => 'INC-FIRST-01',
            'category_id' => $subscriptionCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 500.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'nagad',
            'created_by' => $this->adminUser->id,
        ]);

        // Second insertion with identical payment_id must trigger unique constraint violation
        $this->expectException(QueryException::class);

        FinancialTransaction::create([
            'transaction_number' => 'INC-SECOND-02',
            'category_id' => $subscriptionCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 500.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'nagad',
            'created_by' => $this->adminUser->id,
        ]);
    }

    public function test_reports_and_analytics_distinguishes_collections_and_total_revenue(): void
    {
        $subscriptionCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Customer Subscription', 'type' => 'income'],
            ['is_system' => true]
        );
        $installationCategory = FinancialCategory::firstOrCreate(
            ['name' => 'Installation Fee', 'type' => 'income'],
            ['is_system' => true]
        );

        $payment = Payment::create([
            'payment_number' => 'PAY-REP-001',
            'customer_id' => $this->customer->id,
            'amount' => 600.00,
            'payment_method' => 'bkash',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
        ]);

        // Internal credit settlement
        Payment::create([
            'payment_number' => 'PAY-REP-002',
            'customer_id' => $this->customer->id,
            'amount' => 400.00,
            'payment_method' => 'account_credit',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
        ]);

        // Ledger entries
        FinancialTransaction::create([
            'transaction_number' => 'INC-REP-01',
            'category_id' => $subscriptionCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => $payment->id,
            'amount' => 600.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bkash',
            'created_by' => $this->adminUser->id,
        ]);

        FinancialTransaction::create([
            'transaction_number' => 'INC-REP-02',
            'category_id' => $installationCategory->id,
            'type' => 'income',
            'customer_id' => $this->customer->id,
            'payment_id' => null,
            'amount' => 1500.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'created_by' => $this->adminUser->id,
        ]);

        $reportService = app(ReportService::class);

        // Payment report: approved collections must be 600.00 (excludes account_credit)
        $paymentReport = $reportService->getPaymentReport(['preset' => 'today']);
        $this->assertEquals(600.00, $paymentReport['metrics']['approved_amount']);

        // Finance report: total income must be 2,100.00 (600 subscription + 1,500 installation)
        $financeReport = $reportService->getFinanceReport(['preset' => 'today']);
        $this->assertEquals(2100.00, $financeReport['metrics']['income']);
    }

    public function test_payment_approval_creates_financial_ledger_entry_exactly_once(): void
    {
        $payment = Payment::create([
            'payment_number' => 'PAY-APPR-001',
            'customer_id' => $this->customer->id,
            'amount' => 750.00,
            'payment_method' => 'bkash',
            'status' => 'pending',
            'payment_date' => now()->toDateString(),
        ]);

        $this->assertEquals(0, FinancialTransaction::where('payment_id', $payment->id)->count());

        // Approve payment
        $success = $this->billingService->approvePayment($payment, $this->adminUser);
        $this->assertTrue($success);
        $this->assertEquals(1, FinancialTransaction::where('payment_id', $payment->id)->count());

        // Attempting to approve again must throw exception and cannot duplicate financial entry
        try {
            $this->billingService->approvePayment($payment->fresh(), $this->adminUser);
            $this->fail('Expected exception on duplicate payment approval.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('cannot be processed again', $e->getMessage());
        }

        $this->assertEquals(1, FinancialTransaction::where('payment_id', $payment->id)->count());
    }
}
