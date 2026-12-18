<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingRedesignVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Customer $customer;

    protected Bill $bill;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);
        $this->admin = User::factory()->create(['user_type' => 'super_admin']);
        $this->admin->roles()->sync([$role->id]);

        $package = Package::create([
            'name' => 'Redesign Fiber Standard',
            'download_speed' => 20,
            'upload_speed' => 20,
            'price' => 1000.00,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'full_name' => 'Rahim Ahmed',
            'customer_code' => 'RNG-BILL-001',
            'phone' => '01711999888',
            'email' => 'rahim.billing@example.com',
            'package_id' => $package->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testpppoebill001',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'balance' => 0,
            'status' => 'active',
            'service_status' => 'active',
            'billing_type' => 'postpaid',
            'expiry_date' => now()->addMonth(),
        ]);

        $this->bill = Bill::create([
            'customer_id' => $this->customer->id,
            'package_id' => $package->id,
            'bill_number' => 'INV-2026-9999',
            'billing_month' => now()->format('Y-m'),
            'current_bill' => 1000.00,
            'previous_due' => 200.00,
            'total_amount' => 1200.00,
            'payable_amount' => 1200.00,
            'paid_amount' => 0.00,
            'due_amount' => 1200.00,
            'due_date' => now()->addDays(10),
            'status' => 'unpaid',
        ]);
    }

    public function test_billing_index_renders_redesigned_page_header(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.bills.index'));

        $response->assertOk();
        $response->assertSee('Billing &amp; Invoices', false);
        $response->assertSee('Manage monthly subscriber billing, invoices, and payment statuses');
        $response->assertSee('Generate Monthly Bills');
        $response->assertSee('Create Manual Bill');
        $response->assertSee(route('admin.bills.create'));
    }

    public function test_billing_index_renders_all_four_summary_cards_with_real_values(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.bills.index'));

        $response->assertOk();
        // Card 1
        $response->assertSee('Billed for Current Month');
        $response->assertSee('Total payable this period');
        $response->assertSee('৳1,200.00');

        // Card 2
        $response->assertSee('Collected');
        $response->assertSee('Real payments credited');
        $response->assertSee('৳0.00');

        // Card 3
        $response->assertSee('Period Due Amount');
        $response->assertSee('Remaining uncollected');

        // Card 4
        $response->assertSee('Unpaid / Overdue Bills');
        $response->assertSee('Subscribers with pending bills');
        $response->assertSee('1');
    }

    public function test_billing_index_renders_filter_section(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.bills.index'));

        $response->assertOk();
        $response->assertSee(__('common.filter'));
        $response->assertSee('id="search"', false);
        $response->assertSee('id="month"', false);
        $response->assertSee('id="status"', false);
        $response->assertSee('id="bill-filter-btn"', false);
    }

    public function test_billing_index_renders_directory_table_and_columns(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.bills.index'));

        $response->assertOk();
        $response->assertSee(__('billing.title'));
        $response->assertSee('INV-2026-9999');
        $response->assertSee('Rahim Ahmed');
        $response->assertSee('RNG-BILL-001');
        $response->assertSee('Redesign Fiber Standard');
        $response->assertSee(route('admin.bills.show', $this->bill));
        $response->assertSee(route('admin.bills.print', $this->bill));
    }

    public function test_billing_index_renders_generate_monthly_bills_modal(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.bills.index'));

        $response->assertOk();
        $response->assertSee('id="generateBillsModal"', false);
        $response->assertSee('Generate Monthly Subscriber Bills');
        $response->assertSee('Existing bills for the selected billing cycle will be safely skipped to prevent duplicate billing.');
        $response->assertSee('Outstanding unpaid amounts from uncollected previous invoices will be automatically carried forward.');
        $response->assertSee('id="modal_billing_month"', false);
        $response->assertSee('id="start-generation-btn"', false);
    }

    public function test_filters_work_as_expected(): void
    {
        // Search filter
        $response = $this->actingAs($this->admin)->get(route('admin.bills.index', ['search' => 'INV-2026-9999']));
        $response->assertOk();
        $response->assertSee('INV-2026-9999');

        // Non-matching search
        $emptyResponse = $this->actingAs($this->admin)->get(route('admin.bills.index', ['search' => 'NONEXISTENT999']));
        $emptyResponse->assertOk();
        $emptyResponse->assertDontSee('INV-2026-9999');
        $emptyResponse->assertSee(__('billing.no_bills_found'));

        // Status filter
        $paidFilter = $this->actingAs($this->admin)->get(route('admin.bills.index', ['status' => 'paid']));
        $paidFilter->assertOk();
        $paidFilter->assertDontSee('INV-2026-9999');

        $unpaidFilter = $this->actingAs($this->admin)->get(route('admin.bills.index', ['status' => 'unpaid']));
        $unpaidFilter->assertOk();
        $unpaidFilter->assertSee('INV-2026-9999');
    }
}
