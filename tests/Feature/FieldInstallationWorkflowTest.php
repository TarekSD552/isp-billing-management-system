<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\EquipmentAssignment;
use App\Models\FinancialTransaction;
use App\Models\Installation;
use App\Models\InventoryItem;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use App\Services\Installation\InstallationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FieldInstallationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $techA;

    protected User $techB;

    protected User $inactiveTech;

    protected User $unauthorizedStaff;

    protected User $customerAuthUser;

    protected Customer $customerA;

    protected Customer $customerB;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        // 1. Super Admin
        $superRole = Role::where('slug', 'super-admin')->first();
        $this->superAdmin = User::create([
            'name' => 'ISP Super Admin',
            'email' => 'superadmin_inst@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        if ($superRole) {
            $this->superAdmin->roles()->attach($superRole->id);
        }

        // 2. Admin User
        $adminRole = Role::where('slug', 'admin')->first();
        $this->adminUser = User::create([
            'name' => 'Field Ops Admin',
            'email' => 'admin_inst@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        if ($adminRole) {
            $this->adminUser->roles()->attach($adminRole->id);
        }

        // 3. Technician A
        $techRole = Role::where('slug', 'technician')->first();
        $this->techA = User::create([
            'name' => 'Technician Alex',
            'email' => 'techa_inst@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'technician',
            'status' => 'active',
        ]);
        if ($techRole) {
            $this->techA->roles()->attach($techRole->id);
        }

        // 4. Technician B
        $this->techB = User::create([
            'name' => 'Technician Bob',
            'email' => 'techb_inst@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'technician',
            'status' => 'active',
        ]);
        if ($techRole) {
            $this->techB->roles()->attach($techRole->id);
        }

        // 5. Inactive Technician
        $this->inactiveTech = User::create([
            'name' => 'Inactive Tech',
            'email' => 'inactive_tech@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'technician',
            'status' => 'inactive',
        ]);
        if ($techRole) {
            $this->inactiveTech->roles()->attach($techRole->id);
        }

        // 6. Unauthorized Staff (Accountant role has no installations.manage)
        $accountantRole = Role::where('slug', 'accountant')->first();
        $this->unauthorizedStaff = User::create([
            'name' => 'Finance Staff',
            'email' => 'accountant_inst@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        if ($accountantRole) {
            $this->unauthorizedStaff->roles()->attach($accountantRole->id);
        }

        // 7. Area & Package
        $this->area = Area::create([
            'name' => 'Dhanmondi Sector 4',
            'code' => 'DHA-04',
            'status' => 'active',
        ]);

        $this->package = Package::create([
            'name' => 'Fiber 30M Starter',
            'slug' => 'fiber-30m-starter',
            'speed_mbps' => 30,
            'price' => 1000.00,
            'is_active' => true,
        ]);

        // 8. Customers
        $this->customerAuthUser = User::create([
            'name' => 'Rahim Uddin',
            'email' => 'rahim_inst@example.com',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customerA = Customer::create([
            'user_id' => $this->customerAuthUser->id,
            'customer_code' => 'CUST-INST-001',
            'full_name' => 'Rahim Uddin',
            'phone' => '01711000001',
            'email' => 'rahim_inst@example.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rahim_pppoe',
            'pppoe_password' => 'secret123',
            'billing_address' => 'House 14, Road 5, Dhanmondi',
            'monthly_bill' => 1000.00,
            'status' => 'active',
        ]);

        $custUserB = User::create([
            'name' => 'Karim Hasan',
            'email' => 'karim_inst@example.com',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customerB = Customer::create([
            'user_id' => $custUserB->id,
            'customer_code' => 'CUST-INST-002',
            'full_name' => 'Karim Hasan',
            'phone' => '01711000002',
            'email' => 'karim_inst@example.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'karim_pppoe',
            'pppoe_password' => 'secret123',
            'billing_address' => 'House 22, Road 7, Dhanmondi',
            'monthly_bill' => 1000.00,
            'status' => 'active',
        ]);
    }

    public function test_authorized_admin_can_view_installations_index_with_tabs_and_filters(): void
    {
        $inst = Installation::create([
            'installation_code' => 'INST-2001',
            'customer_id' => $this->customerA->id,
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'technician_id' => $this->techA->id,
            'status' => 'assigned',
            'installation_charge' => 1500.00,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.installations.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.installations.index');
        $response->assertSee('Field Installation Management');
        $response->assertSee('INST-2001');
        $response->assertSee('Rahim Uddin');
        $response->assertSee('All Orders');
        $response->assertSee('Assigned');
    }

    public function test_technician_can_only_view_assigned_installations_in_index(): void
    {
        // Installation assigned to Tech A
        $instA = Installation::create([
            'installation_code' => 'INST-2002',
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'assigned',
        ]);

        // Installation assigned to Tech B
        $instB = Installation::create([
            'installation_code' => 'INST-2003',
            'customer_id' => $this->customerB->id,
            'technician_id' => $this->techB->id,
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($this->techA)->get(route('admin.installations.index'));

        $response->assertStatus(200);
        $response->assertSee('INST-2002');
        $response->assertDontSee('INST-2003');
    }

    public function test_technician_cannot_view_unassigned_installation_detail(): void
    {
        $instB = Installation::create([
            'installation_code' => 'INST-2004',
            'customer_id' => $this->customerB->id,
            'technician_id' => $this->techB->id,
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($this->techA)->get(route('admin.installations.show', $instB));
        $response->assertStatus(403);
    }

    public function test_unauthorized_staff_without_installation_permission_is_forbidden(): void
    {
        $response = $this->actingAs($this->unauthorizedStaff)->get(route('admin.installations.index'));
        $response->assertStatus(403);

        $responseCreate = $this->actingAs($this->unauthorizedStaff)->get(route('admin.installations.create'));
        $responseCreate->assertStatus(403);
    }

    public function test_customer_portal_user_cannot_access_installation_routes(): void
    {
        $response = $this->actingAs($this->customerAuthUser)->get(route('admin.installations.index'));
        $response->assertStatus(403);
    }

    public function test_admin_can_create_installation_order_with_validation(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('admin.installations.store'), [
            'customer_id' => $this->customerA->id,
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'technician_id' => $this->techA->id,
            'scheduled_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'installation_charge' => 1200.00,
            'is_charge_collected' => false,
            'notes' => 'Ground floor fiber routing required',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('installations', [
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'assigned',
            'installation_charge' => 1200.00,
        ]);
    }

    public function test_cannot_assign_inactive_technician_to_installation(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot assign an inactive or deactivated technician.');

        app(InstallationService::class)->createInstallation([
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->inactiveTech->id,
        ], $this->adminUser);
    }

    public function test_full_installation_lifecycle_transitions_pending_to_completed(): void
    {
        $service = app(InstallationService::class);

        // 1. Create Pending
        $inst = $service->createInstallation([
            'customer_id' => $this->customerA->id,
            'installation_charge' => 1000.00,
            'is_charge_collected' => false,
        ], $this->adminUser);

        $this->assertEquals('pending', $inst->status);

        // 2. Schedule
        $inst = $service->updateStatus($inst, 'scheduled', ['scheduled_date' => now()->addDay()], $this->adminUser);
        $this->assertEquals('scheduled', $inst->status);

        // 3. Assign
        $inst->technician_id = $this->techA->id;
        $inst->save();
        $inst = $service->updateStatus($inst, 'assigned', [], $this->adminUser);
        $this->assertEquals('assigned', $inst->status);

        // 4. In Progress
        $inst = $service->updateStatus($inst, 'in_progress', [], $this->techA);
        $this->assertEquals('in_progress', $inst->status);

        // 5. Completed
        $inst = $service->updateStatus($inst, 'completed', [
            'is_charge_collected' => true,
            'materials_used' => '120m Drop Cable, 1x Optical Box, 2x Fast Connectors',
        ], $this->techA);

        $this->assertEquals('completed', $inst->status);
        $this->assertTrue((bool) $inst->is_charge_collected);
        $this->assertNotNull($inst->completion_date);
        $this->assertEquals('120m Drop Cable, 1x Optical Box, 2x Fast Connectors', $inst->materials_used);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $inst = Installation::create([
            'installation_code' => 'INST-2005',
            'customer_id' => $this->customerA->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.installations.status', $inst), [
            'status' => 'completed', // Direct jump from pending to completed is invalid
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals('pending', $inst->fresh()->status);
    }

    public function test_completing_installation_with_charge_collected_records_financial_income(): void
    {
        $service = app(InstallationService::class);

        $inst = Installation::create([
            'installation_code' => 'INST-2006',
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'in_progress',
            'installation_charge' => 1500.00,
            'is_charge_collected' => false,
        ]);

        $service->updateStatus($inst, 'completed', [
            'is_charge_collected' => true,
        ], $this->adminUser);

        $this->assertDatabaseHas('financial_transactions', [
            'type' => 'income',
            'customer_id' => $this->customerA->id,
            'amount' => 1500.00,
            'reference' => "INST-{$inst->id}",
        ]);
    }

    public function test_financial_income_recording_is_idempotent_on_repeated_updates(): void
    {
        $service = app(InstallationService::class);

        $inst = Installation::create([
            'installation_code' => 'INST-2007',
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'in_progress',
            'installation_charge' => 2000.00,
            'is_charge_collected' => false,
        ]);

        // Complete first time
        $service->updateStatus($inst, 'completed', ['is_charge_collected' => true], $this->adminUser);

        $firstCount = FinancialTransaction::where('reference', "INST-{$inst->id}")->count();
        $this->assertEquals(1, $firstCount);

        // Attempt repeat
        $service->updateStatus($inst, 'completed', ['is_charge_collected' => true], $this->adminUser);

        $secondCount = FinancialTransaction::where('reference', "INST-{$inst->id}")->count();
        $this->assertEquals(1, $secondCount);
    }

    public function test_cancelling_installation_records_reason_and_allows_reopening(): void
    {
        $service = app(InstallationService::class);

        $inst = Installation::create([
            'installation_code' => 'INST-2008',
            'customer_id' => $this->customerA->id,
            'status' => 'scheduled',
        ]);

        // Cancel
        $inst = $service->updateStatus($inst, 'cancelled', [
            'cancel_reason' => 'Customer requested date postponement',
        ], $this->adminUser);

        $this->assertEquals('cancelled', $inst->status);
        $this->assertEquals('Customer requested date postponement', $inst->cancel_reason);

        // Reopen to scheduled
        $inst = $service->updateStatus($inst, 'scheduled', [], $this->adminUser);
        $this->assertEquals('scheduled', $inst->status);
    }

    public function test_technician_can_update_status_of_assigned_installation(): void
    {
        $inst = Installation::create([
            'installation_code' => 'INST-2009',
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($this->techA)->post(route('admin.installations.status', $inst), [
            'status' => 'in_progress',
        ]);

        $response->assertRedirect();
        $this->assertEquals('in_progress', $inst->fresh()->status);
    }

    public function test_technician_cannot_edit_order_parameters_or_delete_installation(): void
    {
        $inst = Installation::create([
            'installation_code' => 'INST-2010',
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'assigned',
        ]);

        // Edit GET should be 403
        $responseEdit = $this->actingAs($this->techA)->get(route('admin.installations.edit', $inst));
        $responseEdit->assertStatus(403);

        // Update PUT should be 403
        $responseUpdate = $this->actingAs($this->techA)->put(route('admin.installations.update', $inst), [
            'installation_charge' => 500,
        ]);
        $responseUpdate->assertStatus(403);

        // Delete should be 403
        $responseDel = $this->actingAs($this->techA)->delete(route('admin.installations.destroy', $inst));
        $responseDel->assertStatus(403);
    }

    public function test_cannot_delete_completed_installation_order(): void
    {
        $inst = Installation::create([
            'installation_code' => 'INST-2011',
            'customer_id' => $this->customerA->id,
            'status' => 'completed',
            'completion_date' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('admin.installations.destroy', $inst));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('installations', ['id' => $inst->id]);
    }

    public function test_cannot_delete_installation_with_assigned_active_equipment(): void
    {
        $inst = Installation::create([
            'installation_code' => 'INST-2012',
            'customer_id' => $this->customerA->id,
            'status' => 'in_progress',
        ]);

        $item = InventoryItem::create([
            'name' => 'Fiber Router DualBand',
            'item_code' => 'ROUTER-DB-01',
            'category' => 'Router',
            'quantity' => 10,
            'unit_price' => 2500,
            'status' => 'in_stock',
        ]);

        EquipmentAssignment::create([
            'inventory_item_id' => $item->id,
            'serial_number' => 'SN-ROUTER-999',
            'assignee_type' => Installation::class,
            'assignee_id' => $inst->id,
            'status' => 'active',
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('admin.installations.destroy', $inst));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('installations', ['id' => $inst->id]);
    }

    public function test_can_safely_delete_cancelled_installation_without_equipment(): void
    {
        $inst = Installation::create([
            'installation_code' => 'INST-2013',
            'customer_id' => $this->customerA->id,
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('admin.installations.destroy', $inst));

        $response->assertRedirect(route('admin.installations.index'));
        $this->assertDatabaseMissing('installations', ['id' => $inst->id]);
    }

    public function test_audit_trail_records_installation_lifecycle_events(): void
    {
        $service = app(InstallationService::class);

        $inst = $service->createInstallation([
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'installation_charge' => 1200,
        ], $this->adminUser);

        $service->updateStatus($inst, 'in_progress', [], $this->techA);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'installation.created',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'installation.status_updated',
        ]);
    }
}
