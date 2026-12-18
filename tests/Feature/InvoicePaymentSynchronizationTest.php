<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePaymentSynchronizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected BillingService $billingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();
        $this->package = Package::create([
            'name' => '800 BDT Standard Plan',
            'speed_mbps' => 10,
            'upload_speed_mbps' => 10,
            'price' => 800.00,
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'customer_code' => 'RNG-8001',
            'full_name' => 'Tanvir Ahmed',
            'phone' => '01711223344',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tanvir01',
            'billing_cycle_day' => 1,
            'connection_date' => Carbon::parse('2026-09-01', 'Asia/Dhaka'),
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
        ]);

        $this->billingService = app(BillingService::class);
    }

    /**
     * A. Unpaid invoice: Invoice ৳800 due → Collect Payment page receives ৳800 outstanding.
     */
    public function test_collect_payment_page_receives_invoice_due(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202610-0003',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'expiry_date' => '2026-10-13',
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
            'generated_by' => $this->admin->id,
        ]);

        $this->customer->syncBalance();
        $this->assertEquals(800.00, $this->customer->calculateTotalDue());

        $response = $this->actingAs($this->admin)->get(route('admin.payments.create', [
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
        ]));

        $response->assertOk();
        $response->assertSee('Tanvir Ahmed');
        $response->assertSee('BILL-202610-0003');
        $response->assertSee('800.00');
        $response->assertSee('data-due="800.00"', false);
    }

    /**
     * B. Partial payment: ৳800 invoice → pay ৳300 → paid ৳300, due ৳500, status Partial.
     */
    public function test_partial_payment_on_specific_invoice(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202610-0003',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'expiry_date' => '2026-10-13',
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
            'generated_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 300.00,
            'payment_method' => 'cash',
            'payment_date' => '2026-10-05',
            'auto_approve' => 1,
        ]);

        $response->assertRedirect();

        $bill->refresh();
        $this->customer->refresh();

        $this->assertEquals('partial', $bill->status);
        $this->assertEquals(300.00, (float) $bill->paid_amount);
        $this->assertEquals(500.00, (float) $bill->due_amount);
        $this->assertEquals(500.00, (float) $this->customer->balance);
        $this->assertEquals(500.00, $this->customer->calculateTotalDue());
    }

    /**
     * C. Second payment: Remaining ৳500 → pay ৳500 → paid ৳800, due ৳0, status Paid.
     */
    public function test_second_payment_completes_invoice(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202610-0003',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'expiry_date' => '2026-10-13',
            'payable_amount' => 800.00,
            'paid_amount' => 300.00,
            'due_amount' => 500.00,
            'status' => 'partial',
            'generated_by' => $this->admin->id,
        ]);

        $initialBillCount = Bill::where('customer_id', $this->customer->id)->count();

        $response = $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'payment_date' => '2026-10-08',
            'auto_approve' => 1,
        ]);

        $response->assertRedirect();

        $bill->refresh();
        $this->customer->refresh();

        $this->assertEquals('paid', $bill->status);
        $this->assertEquals(800.00, (float) $bill->paid_amount);
        $this->assertEquals(0.00, (float) $bill->due_amount);
        $this->assertEquals(0.00, (float) $this->customer->balance);
        $this->assertEquals(0.00, $this->customer->calculateTotalDue());

        // Confirm NO duplicate bill created
        $this->assertEquals($initialBillCount, Bill::where('customer_id', $this->customer->id)->count());
    }

    /**
     * D. Multiple invoices: Payment allocated specifically to October does not leak to other months.
     */
    public function test_multiple_invoices_payment_allocated_specifically(): void
    {
        $billSep = Bill::create([
            'bill_number' => 'BILL-202609-0001',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-09',
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $billOct = Bill::create([
            'bill_number' => 'BILL-202610-0001',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        $billNov = Bill::create([
            'bill_number' => 'BILL-202611-0001',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-11',
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'status' => 'unpaid',
        ]);

        // Pay specifically for October bill
        $response = $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'customer_id' => $this->customer->id,
            'bill_id' => $billOct->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'payment_date' => '2026-10-15',
            'auto_approve' => 1,
        ]);

        $response->assertRedirect();

        $billSep->refresh();
        $billOct->refresh();
        $billNov->refresh();

        // October is paid
        $this->assertEquals('paid', $billOct->status);
        $this->assertEquals(0.00, (float) $billOct->due_amount);

        // September and November remain untouched
        $this->assertEquals('unpaid', $billSep->status);
        $this->assertEquals(800.00, (float) $billSep->due_amount);

        $this->assertEquals('unpaid', $billNov->status);
        $this->assertEquals(800.00, (float) $billNov->due_amount);
    }

    /**
     * E. Paid invoice: A fully paid invoice must not accept another invoice payment.
     */
    public function test_paid_invoice_cannot_accept_another_payment(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202610-0005',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'payable_amount' => 800.00,
            'paid_amount' => 800.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->from(route('admin.payments.create'))->post(route('admin.payments.store'), [
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 800.00,
            'payment_method' => 'cash',
            'payment_date' => '2026-10-16',
        ]);

        $response->assertRedirect(route('admin.payments.create'));
        $response->assertSessionHas('error');
    }

    /**
     * F. Invalid invoice/customer combination must be rejected.
     */
    public function test_invalid_invoice_customer_combination_rejected(): void
    {
        $otherCustomer = Customer::create([
            'customer_code' => 'RNG-9999',
            'full_name' => 'Other Customer',
            'phone' => '01899999999',
            'area_id' => $this->area->id,
            'connection_type' => 'pppoe',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $billOfOther = Bill::create([
            'bill_number' => 'BILL-OTHER-001',
            'customer_id' => $otherCustomer->id,
            'billing_month' => '2026-10',
            'payable_amount' => 1500.00,
            'due_amount' => 1500.00,
            'status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->from(route('admin.payments.create'))->post(route('admin.payments.store'), [
            'customer_id' => $this->customer->id, // Tanvir Ahmed
            'bill_id' => $billOfOther->id,       // Belongs to otherCustomer
            'amount' => 500.00,
            'payment_method' => 'cash',
            'payment_date' => '2026-10-16',
        ]);

        $response->assertRedirect(route('admin.payments.create'));
        $response->assertSessionHas('error');
    }
}
