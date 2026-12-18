<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCoreTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();
        $this->package = Package::first();
    }

    public function test_admin_can_view_customers_index(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/customers');
        $response->assertStatus(200);
        $response->assertSee('Subscriber Management');
    }

    public function test_admin_can_view_customers_create_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/customers/create');
        $response->assertStatus(200);
        $response->assertSee('Register New Subscriber');
        $response->assertSee('Subscriber Information');
        $response->assertSee('PPPoE &amp; Network Credentials', false);
        $response->assertSee('Package &amp; Zone', false);
        $response->assertSee('Connection Overview');
        $response->assertSee('Register &amp; Save Subscriber', false);
        $response->assertSee('name="customer_code"', false);
        $response->assertSee('name="full_name"', false);
        $response->assertSee('name="phone"', false);
        $response->assertSee('name="pppoe_username"', false);
        $response->assertSee('name="pppoe_password"', false);
        $response->assertSee('name="package_id"', false);
        $response->assertSee('name="area_id"', false);
    }

    public function test_admin_can_create_customer(): void
    {
        $payload = [
            'customer_code' => 'RNG-2001',
            'full_name' => 'Mohammad Tanvir',
            'phone' => '01711223344',
            'email' => 'tanvir@example.com',
            'nid_number' => '1234567890',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 500.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tanvir_rd01',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'create_portal_account' => 1,
        ];

        $response = $this->actingAs($this->admin)->post('/admin/customers', $payload);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'customer_code' => 'RNG-2001',
            'full_name' => 'Mohammad Tanvir',
            'pppoe_username' => 'tanvir_rd01',
        ]);

        $customer = Customer::where('customer_code', 'RNG-2001')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('secret123', $customer->decrypted_pppoe_password);
        $this->assertNotNull($customer->user_id);
    }

    public function test_customer_creation_duplicate_prevention(): void
    {
        Customer::create([
            'customer_code' => 'RNG-DUPE',
            'full_name' => 'Original Customer',
            'phone' => '01700000001',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'dupe_user',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $payload = [
            'customer_code' => 'RNG-DUPE', // duplicate code
            'full_name' => 'Copy Customer',
            'phone' => '01700000002',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'dupe_user', // duplicate username
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)->post('/admin/customers', $payload);
        $response->assertSessionHasErrors(['customer_code', 'pppoe_username']);
    }

    public function test_admin_can_view_customer_details(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-SHOW',
            'full_name' => 'Showcase User',
            'phone' => '01700000003',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'show_user',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get("/admin/customers/{$customer->id}");
        $response->assertStatus(200);
        $response->assertSee('Showcase User');
        $response->assertSee('RNG-SHOW');
        $response->assertSee('pass123'); // safely decrypted for staff
    }

    public function test_admin_can_update_customer_status(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-STATUS',
            'full_name' => 'Status User',
            'phone' => '01700000004',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'status_user',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post("/admin/customers/{$customer->id}/status", [
            'status' => 'suspended',
            'reason' => 'Non-payment billing cutoff',
        ]);

        $response->assertRedirect();
        $this->assertEquals('suspended', $customer->fresh()->status);
    }

    public function test_admin_can_delete_customer(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-DELETE',
            'full_name' => 'Delete User',
            'phone' => '01700000005',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'delete_user',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->delete("/admin/customers/{$customer->id}");
        $response->assertRedirect('/admin/customers');
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_admin_can_view_packages_index_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/packages');
        $response->assertStatus(200);
        $response->assertSee('Bandwidth Packages');
        $response->assertSee('Create New Plan');
        $response->assertSee('Total Packages');
        $response->assertSee('Active Tiers');
        $response->assertSee('Assigned Subscribers');
        $response->assertSee('packagesCardsView', false);
        $response->assertSee('packagesTableView', false);
        $response->assertSee($this->package->name);
    }

    public function test_package_crud_and_safe_deletion(): void
    {
        // Create Package
        $response = $this->actingAs($this->admin)->post('/admin/packages', [
            'name' => '50M Super Gamer',
            'speed_mbps' => 50,
            'upload_speed_mbps' => 50,
            'price' => 1500.00,
            'validity_days' => 30,
            'billing_type' => 'monthly',
            'is_active' => 1,
        ]);
        $response->assertRedirect('/admin/packages');
        $package = Package::where('name', '50M Super Gamer')->first();
        $this->assertNotNull($package);

        // Assign to customer
        Customer::create([
            'customer_code' => 'RNG-PKG-TEST',
            'full_name' => 'Package Test User',
            'phone' => '01700000006',
            'area_id' => $this->area->id,
            'package_id' => $package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'pkg_test_user',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Attempt deletion while customer assigned -> blocked
        $deleteResponse = $this->actingAs($this->admin)->delete("/admin/packages/{$package->id}");
        $deleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('packages', ['id' => $package->id]);
    }

    public function test_area_crud_and_safe_deletion(): void
    {
        // Create Area
        $response = $this->actingAs($this->admin)->post('/admin/areas', [
            'name' => 'Banani Commercial Zone',
            'code' => 'BNN-01',
            'status' => 'active',
        ]);
        $response->assertRedirect('/admin/areas');
        $area = Area::where('code', 'BNN-01')->first();
        $this->assertNotNull($area);

        // Assign to customer
        Customer::create([
            'customer_code' => 'RNG-AREA-TEST',
            'full_name' => 'Area Test User',
            'phone' => '01700000007',
            'area_id' => $area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'area_test_user',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Attempt deletion while customer assigned -> blocked
        $deleteResponse = $this->actingAs($this->admin)->delete("/admin/areas/{$area->id}");
        $deleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['id' => $area->id]);
    }

    public function test_staff_management_and_self_deletion_prevention(): void
    {
        $role = Role::where('slug', 'technician')->first();

        // Create Staff
        $response = $this->actingAs($this->admin)->post('/admin/staff', [
            'name' => 'Operational Staff Member',
            'email' => 'karim@rongdhonu.net',
            'phone' => '01811223344',
            'password' => 'password123',
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $response->assertRedirect('/admin/staff');

        $staff = User::where('email', 'karim@rongdhonu.net')->first();
        $this->assertNotNull($staff);
        $this->assertTrue($staff->hasRole('staff'));

        // Self-deletion prevented
        $selfDeleteResponse = $this->actingAs($this->admin)->delete("/admin/staff/{$this->admin->id}");
        $selfDeleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_role_permissions_update(): void
    {
        $role = Role::where('slug', 'technician')->first();

        $response = $this->actingAs($this->admin)->put("/admin/roles/{$role->id}", [
            'description' => 'Updated Technician Operational Scope',
            'permissions' => [],
        ]);

        $response->assertRedirect('/admin/roles');
        $this->assertEquals('Updated Technician Operational Scope', $role->fresh()->description);
    }

    public function test_admin_dashboard_renders_balanced_lower_information_grid(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('dashboard-lower-grid');
        $response->assertSee('Recent Customer Registrations');
        $response->assertSee('Coverage Zones');
        $response->assertSee('Bandwidth Plans');
        $response->assertSee('Live Operational Audit Trail');
    }
}
