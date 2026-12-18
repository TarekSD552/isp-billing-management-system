<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerProfileSaaSInterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Area $area;

    protected Package $package;

    protected Customer $customer;

    protected Router $router;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();
        $this->package = Package::first();

        $this->router = Router::create([
            'name' => 'Main Gateway Router',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'customer_code' => 'RNG-9901',
            'full_name' => 'SaaS Subscriber Test',
            'phone' => '01711223344',
            'alt_phone' => '01811223344',
            'email' => 'saas.subscriber@example.com',
            'nid_number' => '9876543210123',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'monthly_bill' => 1200.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'saas_user_9901',
            'pppoe_password' => 'pass12345',
            'ip_address' => '10.20.30.40',
            'mac_address' => '00:11:22:33:44:55',
            'installation_address' => 'House 12, Road 4, Sector 7, Uttara',
            'billing_cycle_day' => 1,
            'connection_date' => Carbon::now()->subMonths(1),
            'expiry_date' => Carbon::now()->addDays(20),
            'status' => 'active',
            'balance' => 1200.00,
            'created_by' => $this->admin->id,
            'notes' => 'Priority VIP subscriber',
        ]);
    }

    /**
     * Test 1: Premium SaaS Hero displays standardized avatar, name, badges, and action buttons.
     */
    public function test_saas_hero_displays_standardized_avatar_and_details(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('saas-profile-hero', false);
        $response->assertSee('saas-subscriber-avatar', false);
        $response->assertSee('SaaS Subscriber Test');
        $response->assertSee('RNG-9901');
        $response->assertSee('Active Line');
        $response->assertSee('Back to Directory');
        $response->assertSee('Edit Customer');
    }

    /**
     * Test 2: Top KPI summary row displays all 5 key metrics with correct values.
     */
    public function test_top_kpi_summary_row_metrics(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('saas-kpi-grid', false);
        $response->assertSee('Active Bandwidth Plan');
        $response->assertSee('Monthly Rate');
        $response->assertSee('Current Due Balance');
        $response->assertSee('Account Credit');
        $response->assertSee('Billing Cycle');
        $response->assertSee('1,200.00');
        $response->assertSee('Cycle Day 1');
    }

    /**
     * Test 3: Tabbed interface contains all 6 required tabs and sections.
     */
    public function test_tabbed_interface_contains_all_tabs(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('data-tab="tab-overview"', false);
        $response->assertSee('data-tab="tab-network"', false);
        $response->assertSee('data-tab="tab-billing"', false);
        $response->assertSee('data-tab="tab-infrastructure"', false);
        $response->assertSee('data-tab="tab-contact"', false);
        $response->assertSee('data-tab="tab-activity"', false);

        // Tab pane IDs
        $response->assertSee('id="tab-overview"', false);
        $response->assertSee('id="tab-network"', false);
        $response->assertSee('id="tab-billing"', false);
        $response->assertSee('id="tab-infrastructure"', false);
        $response->assertSee('id="tab-contact"', false);
        $response->assertSee('id="tab-activity"', false);
    }

    /**
     * Test 4: Network & PPPoE tab displays router, credentials, and masked password with toggle.
     */
    public function test_network_tab_displays_credentials_and_masked_password(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('MikroTik Connection');
        $response->assertSee('Main Gateway Router');
        $response->assertSee('saas_user_9901');
        $response->assertSee('data-secret="pass12345"', false);
        $response->assertSee('&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;', false);
        $response->assertSee('id="toggle-password-btn"', false);
    }

    /**
     * Test 5: Infrastructure tab cleanly renders "No Fiber Hardware Assigned" when unassigned.
     */
    public function test_infrastructure_tab_unassigned_state(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('No Fiber Hardware Assigned');
    }

    /**
     * Test 6: Invoices & Payment history tables render with real financial records.
     */
    public function test_billing_tab_renders_invoices_and_payments(): void
    {
        $bill = Bill::create([
            'bill_number' => 'BILL-202610-9901',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => '2026-10',
            'billing_date' => '2026-10-01',
            'due_date' => '2026-10-10',
            'expiry_date' => '2026-10-13',
            'payable_amount' => 1200.00,
            'paid_amount' => 500.00,
            'due_amount' => 700.00,
            'status' => 'partial',
        ]);

        $payment = Payment::create([
            'payment_number' => 'PAY-202610-9901',
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 500.00,
            'payment_date' => '2026-10-05',
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX9901SAAS',
            'status' => 'approved',
            'received_by' => $this->admin->id,
            'approved_by' => $this->admin->id,
            'approved_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('BILL-202610-9901');
        $response->assertSee('Partial');
        $response->assertSee('PAY-202610-9901');
        $response->assertSee('TRX9901SAAS');
        $response->assertSee('Approved');
    }

    /**
     * Test 7: Right sidebar contains Quick Status Switch, SMS dispatch, and Danger Zone.
     */
    public function test_sidebar_actions_and_danger_zone(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('Quick Status Switch');
        $response->assertSee('Send SMS Notice');
        $response->assertSee('Collect Payment');
        $response->assertSee('Danger Zone');
        $response->assertSee('Delete Customer Permanently');
        $response->assertSee(route('admin.customers.destroy', $this->customer));
    }

    /**
     * Test 8: Standardized profile avatar image displays for every customer.
     */
    public function test_standardized_profile_avatar_displays_for_every_customer(): void
    {
        // 1. First customer
        $response1 = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));
        $response1->assertOk();
        $response1->assertSee('default-subscriber-avatar.png');
        $response1->assertSee('saas-subscriber-avatar', false);

        // 2. Second different customer
        $customer2 = Customer::create([
            'customer_code' => 'RNG-9902',
            'full_name' => 'Second Different Customer',
            'phone' => '01911223344',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'user_9902',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        $response2 = $this->actingAs($this->admin)->get(route('admin.customers.show', $customer2));
        $response2->assertOk();
        $response2->assertSee('default-subscriber-avatar.png');
        $response2->assertSee('saas-subscriber-avatar', false);
    }
}
