<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Olt;
use App\Models\Pop;
use App\Models\RentalBill;
use App\Models\RentalPartner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch1NavigationAndFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->staffUser = User::where('email', 'staff@rongdhonu.net')->first()
            ?? User::factory()->create([
                'name' => 'ViewOnly Staff',
                'email' => 'viewonly_test_'.uniqid().'@rongdhonu.net',
                'phone' => '01700'.rand(100000, 999999),
                'user_type' => 'staff',
                'status' => 'active',
            ]);
    }

    public function test_admin_dashboard_renders_default_light_mode_and_enhanced_topbar(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('data-theme="light"', false);
        $response->assertSee('name="search"', false);
        $response->assertSee('class="header-search-form"', false);
        $response->assertSee('class="header-quick-pills"', false);
        $response->assertSee(route('admin.customers.create'), false);
    }

    public function test_sidebar_renders_expandable_groups_and_submenu_items(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // OLT Management Group & Submenus
        $response->assertSee('group-olt', false);
        $response->assertSee(route('admin.olt.index'), false);
        $response->assertSee(route('admin.onus.index'), false);
        $response->assertSee(route('admin.routers.index'), false);
        $response->assertSee(route('admin.rentals.partners.index'), false);
        $response->assertSee(route('admin.rentals.billing.index'), false);

        // SMS Group & Submenus
        $response->assertSee('group-sms', false);
        $response->assertSee(route('admin.sms.balance'), false);
        $response->assertSee(route('admin.sms.send'), false);
        $response->assertSee(route('admin.sms.alerts'), false);
        $response->assertSee(route('admin.sms.settings'), false);
        $response->assertSee(route('admin.sms.logs'), false);

        // Mikrotik Group
        $response->assertSee('group-mikrotik', false);
        $response->assertSee(route('admin.network.pppoe.index'), false);
        $response->assertSee(route('admin.network.monitoring.index'), false);
        $response->assertSee(route('admin.customers.import-mikrotik.index'), false);

        // Manager Group
        $response->assertSee('group-manager', false);
        $response->assertSee(route('admin.managers.index'), false);
        $response->assertSee(route('admin.managers.create'), false);
        $response->assertSee(route('admin.managers.balance'), false);
        $response->assertSee(route('admin.managers.sub-managers'), false);

        // POP
        $response->assertSee(route('admin.pop.index'), false);
    }

    public function test_rental_partners_crud_workflow(): void
    {
        // 1. List
        $response = $this->actingAs($this->superAdmin)->get(route('admin.rentals.partners.index'));
        $response->assertStatus(200);

        // 2. Create Partner
        $createResponse = $this->actingAs($this->superAdmin)->post(route('admin.rentals.partners.store'), [
            'name' => 'Metro Fiber Net',
            'company_name' => 'Metro Cable Co',
            'phone' => '01811223344',
            'email' => 'metro@fiber.net',
            'service_type' => 'fiber_core',
            'cores_or_ports' => 4,
            'monthly_charge' => 12000.00,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'agreement_start' => '2026-10-01',
            'agreement_end' => '2027-09-30',
            'notes' => 'Cores 1 to 4 on Backbone A',
        ]);

        $createResponse->assertRedirect(route('admin.rentals.partners.index'));
        $this->assertDatabaseHas('rental_partners', [
            'name' => 'Metro Fiber Net',
            'cores_or_ports' => 4,
            'monthly_charge' => 12000.00,
        ]);

        $partner = RentalPartner::where('name', 'Metro Fiber Net')->first();
        $this->assertNotNull($partner);

        // 3. Edit & Update Partner
        $updateResponse = $this->actingAs($this->superAdmin)->put(route('admin.rentals.partners.update', $partner), [
            'name' => 'Metro Fiber Net Updated',
            'company_name' => 'Metro Cable Co',
            'phone' => '01811223344',
            'email' => 'metro@fiber.net',
            'service_type' => 'olt_port',
            'cores_or_ports' => 2,
            'monthly_charge' => 8000.00,
            'billing_cycle' => 'monthly',
            'status' => 'active',
        ]);

        $updateResponse->assertRedirect(route('admin.rentals.partners.index'));
        $this->assertDatabaseHas('rental_partners', [
            'id' => $partner->id,
            'name' => 'Metro Fiber Net Updated',
            'service_type' => 'olt_port',
            'monthly_charge' => 8000.00,
        ]);
    }

    public function test_rental_billing_and_payment_workflow(): void
    {
        $partner = RentalPartner::create([
            'name' => 'Delta Broadband',
            'company_name' => 'Delta Ltd',
            'phone' => '01711002233',
            'service_type' => 'fiber_core',
            'cores_or_ports' => 2,
            'monthly_charge' => 5000.00,
            'billing_cycle' => 'monthly',
            'status' => 'active',
        ]);

        // 1. Generate Bill
        $billResponse = $this->actingAs($this->superAdmin)->post(route('admin.rentals.billing.store'), [
            'partner_id' => $partner->id,
            'billing_period' => '2026-10',
            'amount' => 5000.00,
            'due_date' => '2026-10-15',
            'notes' => 'October core lease fee',
        ]);

        $billResponse->assertRedirect(route('admin.rentals.billing.index'));
        $this->assertDatabaseHas('rental_bills', [
            'partner_id' => $partner->id,
            'amount' => 5000.00,
            'status' => 'unpaid',
        ]);

        $bill = RentalBill::where('partner_id', $partner->id)->first();
        $this->assertNotNull($bill);

        // 2. View Bill
        $viewResponse = $this->actingAs($this->superAdmin)->get(route('admin.rentals.billing.show', $bill));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee($bill->bill_number);

        // 3. Record Payment
        $payResponse = $this->actingAs($this->superAdmin)->post(route('admin.rentals.billing.payment', $bill), [
            'payment_amount' => 5000.00,
            'payment_method' => 'bkash',
            'transaction_reference' => 'TRX99887766',
            'notes' => 'Received via bKash Merchant',
        ]);

        $payResponse->assertRedirect(route('admin.rentals.billing.index'));
        $this->assertDatabaseHas('rental_bills', [
            'id' => $bill->id,
            'paid_amount' => 5000.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);
    }

    public function test_pop_management_crud_workflow(): void
    {
        $area = Area::first() ?? Area::create(['name' => 'Sector 4', 'code' => 'SEC-4', 'status' => 'active']);

        // 1. Create POP Node
        $createResponse = $this->actingAs($this->superAdmin)->post(route('admin.pop.store'), [
            'name' => 'Main Distribution POP',
            'code' => 'POP-CORE-01',
            'location' => 'Block C, House 5, Road 2',
            'area_id' => $area->id,
            'upstream_provider' => 'Fiber@Home',
            'capacity_mbps' => 2000,
            'backup_power' => 'Online UPS (4 Hours)',
            'status' => 'operational',
            'contact_person' => 'Engineer Hasan',
            'contact_phone' => '01712345678',
            'notes' => 'Core distribution point',
        ]);

        $createResponse->assertRedirect(route('admin.pop.index'));
        $this->assertDatabaseHas('pops', [
            'code' => 'POP-CORE-01',
            'capacity_mbps' => 2000,
        ]);

        $pop = Pop::where('code', 'POP-CORE-01')->first();
        $this->assertNotNull($pop);

        // 2. Edit POP
        $editResponse = $this->actingAs($this->superAdmin)->get(route('admin.pop.edit', $pop));
        $editResponse->assertStatus(200);

        // 3. Update POP
        $updateResponse = $this->actingAs($this->superAdmin)->put(route('admin.pop.update', $pop), [
            'name' => 'Main Distribution POP Updated',
            'code' => 'POP-CORE-01',
            'location' => 'Block C, House 5, Road 2',
            'capacity_mbps' => 4000,
            'backup_power' => 'Solar + Generator Backup',
            'status' => 'operational',
        ]);

        $updateResponse->assertRedirect(route('admin.pop.index'));
        $this->assertDatabaseHas('pops', [
            'id' => $pop->id,
            'capacity_mbps' => 4000,
            'backup_power' => 'Solar + Generator Backup',
        ]);
    }

    public function test_manager_balance_allocation_and_settlement(): void
    {
        $manager = User::factory()->create([
            'name' => 'Zone Manager Karim',
            'email' => 'karim.manager@rongdhonu.net',
            'phone' => '01755443322',
            'user_type' => 'manager',
            'status' => 'active',
        ]);

        // 1. Balance Screen
        $viewResponse = $this->actingAs($this->superAdmin)->get(route('admin.managers.balance'));
        $viewResponse->assertStatus(200);

        // 2. Allocate Credit
        $allocResponse = $this->actingAs($this->superAdmin)->post(route('admin.managers.balance.update'), [
            'manager_id' => $manager->id,
            'type' => 'credit_allocation',
            'amount' => 15000.00,
            'reference_id' => 'ALLOC-001',
            'notes' => 'Monthly recharge quota credit',
        ]);

        $allocResponse->assertRedirect(route('admin.managers.balance'));
        $this->assertDatabaseHas('manager_balances', [
            'user_id' => $manager->id,
            'current_balance' => 15000.00,
            'total_allocated' => 15000.00,
        ]);

        // 3. Collect Settlement
        $settleResponse = $this->actingAs($this->superAdmin)->post(route('admin.managers.balance.update'), [
            'manager_id' => $manager->id,
            'type' => 'collection_settlement',
            'amount' => 5000.00,
            'reference_id' => 'SETTLE-001',
            'notes' => 'Cash received from manager',
        ]);

        $settleResponse->assertRedirect(route('admin.managers.balance'));
        $this->assertDatabaseHas('manager_balances', [
            'user_id' => $manager->id,
            'current_balance' => 10000.00,
            'total_collected' => 5000.00,
        ]);
    }

    public function test_sms_balance_send_and_alerts_screens(): void
    {
        // 1. SMS Balance
        $balResponse = $this->actingAs($this->superAdmin)->get(route('admin.sms.balance'));
        $balResponse->assertStatus(200);
        $balResponse->assertSee('Gateway Provider');

        // 2. SMS Send Form
        $sendResponse = $this->actingAs($this->superAdmin)->get(route('admin.sms.send'));
        $sendResponse->assertStatus(200);
        $sendResponse->assertSee('Compose SMS Message');

        // 3. SMS Alerts Form
        $alertResponse = $this->actingAs($this->superAdmin)->get(route('admin.sms.alerts'));
        $alertResponse->assertStatus(200);
        $alertResponse->assertSee('Due Bill Reminder Alert');
        $alertResponse->assertSee('Upcoming Expiration Alert');
    }

    public function test_rbac_restricts_unauthorized_staff_from_manager_balance_updates(): void
    {
        // View-only staff without staff.manage cannot post balance adjustments
        $response = $this->actingAs($this->staffUser)->post(route('admin.managers.balance.update'), [
            'manager_id' => $this->staffUser->id,
            'type' => 'credit_allocation',
            'amount' => 1000.00,
        ]);

        $response->assertStatus(403);
    }
}
