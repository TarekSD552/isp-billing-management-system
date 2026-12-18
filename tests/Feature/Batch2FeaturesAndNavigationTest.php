<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch2FeaturesAndNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected Area $area;

    protected Package $paidPackage;

    protected Package $freePackage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->staffUser = User::where('email', 'staff@rongdhonu.net')->first()
            ?? User::factory()->create([
                'name' => 'ViewOnly Staff',
                'email' => 'viewonly_b2_'.uniqid().'@rongdhonu.net',
                'phone' => '01700'.rand(100000, 999999),
                'user_type' => 'staff',
                'status' => 'active',
            ]);

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur-10 Zone', 'code' => 'MIR-10', 'status' => 'active']);

        $this->paidPackage = Package::first() ?? Package::create([
            'name' => 'Premium Fiber 20M',
            'speed' => '20 Mbps',
            'price' => 800.00,
            'validity_days' => 30,
            'is_active' => true,
        ]);

        $this->freePackage = Package::create([
            'name' => 'Staff / Free Complimentary Plan',
            'speed' => '10 Mbps',
            'price' => 0.00,
            'validity_days' => 30,
            'is_active' => true,
        ]);
    }

    public function test_sidebar_renders_pop_accordion_with_list_and_add(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('id="group-pop"', false);
        $response->assertSee(route('admin.pop.index'), false);
        $response->assertSee(route('admin.pop.create'), false);
    }

    public function test_sidebar_renders_package_accordion_with_list_add_and_requests(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('id="group-packages"', false);
        $response->assertSee(route('admin.packages.index'), false);
        $response->assertSee(route('admin.packages.create'), false);
        $response->assertSee(route('admin.package-requests.index'), false);
    }

    public function test_sidebar_renders_dedicated_customer_search_and_all_batch2_customer_submenus(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);

        // Dedicated search link
        $response->assertSee(route('admin.customers.search'), false);

        // Customers accordion and 17 reference submenus
        $response->assertSee('id="group-customers"', false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'active']), false);
        $response->assertSee(route('admin.customers.create'), false);
        $response->assertSee(route('admin.customers.billing-cycle-change'), false);
        $response->assertSee(route('admin.customers.bulk-date-extend'), false);
        $response->assertSee(route('admin.customers.import-mikrotik.index'), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'closed']), false);
        $response->assertSee(route('admin.customers.index'), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'inactive']), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'suspended']), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'free']), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'expired']), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'left']), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'offline']), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'online']), false);
        $response->assertSee(route('admin.package-requests.index'), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'pending']), false);
        $response->assertSee(route('admin.customers.index', ['filter' => 'recent']), false);
    }

    public function test_sidebar_renders_support_accordion_with_home_and_token(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('id="group-support"', false);
        $response->assertSee(route('admin.tickets.index'), false);
        $response->assertSee(route('admin.tickets.create'), false);
    }

    public function test_customer_filtered_views_return_real_matching_subscribers(): void
    {
        $today = Carbon::now('Asia/Dhaka')->startOfDay();

        $activeCust = Customer::create([
            'customer_code' => 'RNG-B2-01',
            'full_name' => 'Active Subscriber B2',
            'phone' => '01711000001',
            'area_id' => $this->area->id,
            'package_id' => $this->paidPackage->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'active_user_b2',
            'pppoe_password' => 'pass1234',
            'status' => 'active',
            'expiry_date' => $today->copy()->addDays(20),
            'billing_cycle_day' => 1,
        ]);

        $expiredCust = Customer::create([
            'customer_code' => 'RNG-B2-02',
            'full_name' => 'Expired Subscriber B2',
            'phone' => '01711000002',
            'area_id' => $this->area->id,
            'package_id' => $this->paidPackage->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'expired_user_b2',
            'pppoe_password' => 'pass1234',
            'status' => 'expired',
            'expiry_date' => $today->copy()->subDays(5),
            'billing_cycle_day' => 1,
        ]);

        $freeCust = Customer::create([
            'customer_code' => 'RNG-B2-03',
            'full_name' => 'Free Complimentary Subscriber',
            'phone' => '01711000003',
            'area_id' => $this->area->id,
            'package_id' => $this->freePackage->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'free_user_b2',
            'pppoe_password' => 'pass1234',
            'status' => 'active',
            'monthly_bill' => 0.00,
            'expiry_date' => $today->copy()->addDays(30),
            'billing_cycle_day' => 1,
        ]);

        // 1. Filter: Active
        $resActive = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'active']));
        $resActive->assertStatus(200);
        $resActive->assertSee('Active Subscriber B2');
        $resActive->assertDontSee('Expired Subscriber B2');

        // 2. Filter: Expired
        $resExpired = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'expired']));
        $resExpired->assertStatus(200);
        $resExpired->assertSee('Expired Subscriber B2');
        $resExpired->assertDontSee('Active Subscriber B2');

        // 3. Filter: Free
        $resFree = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'free']));
        $resFree->assertStatus(200);
        $resFree->assertSee('Free Complimentary Subscriber');
        $resFree->assertDontSee('Expired Subscriber B2');

        // 4. Filter: Online (Router offline/unconfigured → returns zero fake rows safely)
        $resOnline = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['filter' => 'online']));
        $resOnline->assertStatus(200);
        $resOnline->assertSee('Online Customers');
    }

    public function test_customer_search_page_operates_and_protects_credentials(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-SEARCH-99',
            'full_name' => 'Tarek Rahman SearchTest',
            'phone' => '01888999111',
            'email' => 'tarek_search@example.com',
            'area_id' => $this->area->id,
            'package_id' => $this->paidPackage->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tarek_fiber_login',
            'pppoe_password' => 'SuperSecretPass123',
            'status' => 'active',
            'billing_cycle_day' => 5,
        ]);

        // Visit search page without query
        $resPage = $this->actingAs($this->superAdmin)->get(route('admin.customers.search'));
        $resPage->assertStatus(200);
        $resPage->assertSee('Global Customer Search');

        // Search by phone
        $resSearch = $this->actingAs($this->superAdmin)->get(route('admin.customers.search', ['search' => '01888999111']));
        $resSearch->assertStatus(200);
        $resSearch->assertSee('RNG-SEARCH-99');
        $resSearch->assertSee('Tarek Rahman SearchTest');
        $resSearch->assertSee('tarek_fiber_login');

        // Strict security: Plain password must never be exposed
        $resSearch->assertDontSee('SuperSecretPass123');
    }

    public function test_billing_cycle_change_updates_cycle_day_safely_and_logs_audit(): void
    {
        $customer1 = Customer::create([
            'customer_code' => 'RNG-CYC-01',
            'full_name' => 'Cycle Test User 1',
            'phone' => '01999111222',
            'area_id' => $this->area->id,
            'package_id' => $this->paidPackage->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'cycle_usr_01',
            'pppoe_password' => 'secret',
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        $customer2 = Customer::create([
            'customer_code' => 'RNG-CYC-02',
            'full_name' => 'Cycle Test User 2',
            'phone' => '01999111333',
            'area_id' => $this->area->id,
            'package_id' => $this->paidPackage->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'cycle_usr_02',
            'pppoe_password' => 'secret',
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        // GET page
        $resView = $this->actingAs($this->superAdmin)->get(route('admin.customers.billing-cycle-change'));
        $resView->assertStatus(200);
        $resView->assertSee('RNG-CYC-01');

        // POST update
        $resPost = $this->actingAs($this->superAdmin)->post(route('admin.customers.billing-cycle-change.update'), [
            'customer_ids' => [$customer1->id, $customer2->id],
            'billing_cycle_day' => 15,
            'notes' => 'Customer requested alignment with salary day',
        ]);

        $resPost->assertRedirect(route('admin.customers.billing-cycle-change'));
        $resPost->assertSessionHas('success');

        $this->assertEquals(15, $customer1->fresh()->billing_cycle_day);
        $this->assertEquals(15, $customer2->fresh()->billing_cycle_day);

        // Verify audit log
        $this->assertTrue(
            AuditLog::where('event', 'customer_billing_cycle_changed')->exists()
        );
    }

    public function test_bulk_date_extend_updates_validity_dates_and_reactivates_status(): void
    {
        $today = Carbon::now('Asia/Dhaka')->startOfDay();

        $expiredCustomer = Customer::create([
            'customer_code' => 'RNG-EXT-01',
            'full_name' => 'Expiring Extend Test',
            'phone' => '01555111222',
            'area_id' => $this->area->id,
            'package_id' => $this->paidPackage->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'extend_usr_01',
            'pppoe_password' => 'secret',
            'status' => 'expired',
            'expiry_date' => $today->copy()->subDays(2),
            'billing_cycle_day' => 1,
        ]);

        // GET page
        $resView = $this->actingAs($this->superAdmin)->get(route('admin.customers.bulk-date-extend'));
        $resView->assertStatus(200);
        $resView->assertSee('RNG-EXT-01');

        // POST extend 7 days
        $resPost = $this->actingAs($this->superAdmin)->post(route('admin.customers.bulk-date-extend.process'), [
            'customer_ids' => [$expiredCustomer->id],
            'extend_type' => 'add_days',
            'days' => 7,
            'reactivate' => 1,
            'reason' => 'Holiday relief grace extension',
        ]);

        $resPost->assertRedirect(route('admin.customers.bulk-date-extend'));
        $resPost->assertSessionHas('success');

        $fresh = $expiredCustomer->fresh();
        $this->assertEquals('active', $fresh->status);
        $this->assertEquals($today->copy()->addDays(7)->toDateString(), $fresh->expiry_date->toDateString());

        // Verify audit trail
        $this->assertTrue(
            AuditLog::where('event', 'customers_bulk_date_extended')->exists()
        );
    }

    public function test_rbac_denies_unauthorized_staff_on_destructive_bulk_operations(): void
    {
        // Staff without edit permission
        $response = $this->actingAs($this->staffUser)->post(route('admin.customers.bulk-date-extend.process'), [
            'customer_ids' => [1],
            'extend_type' => 'add_days',
            'days' => 7,
            'reason' => 'Unauthorized attempt',
        ]);

        $response->assertStatus(403);
    }
}
