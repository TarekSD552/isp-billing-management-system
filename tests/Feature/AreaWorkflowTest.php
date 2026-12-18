<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Olt;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AreaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $unauthorizedStaff;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();

        // Create an unauthorized staff user (technician without areas.manage permission)
        $this->unauthorizedStaff = User::create([
            'name' => 'Field Technician Test',
            'email' => 'tech.test@rongdhonu.net',
            'phone' => '01799001122',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);
        $techRole = Role::where('slug', 'technician')->first();
        if ($techRole) {
            $this->unauthorizedStaff->roles()->attach($techRole->id);
        }

        $this->package = Package::first() ?? Package::create([
            'name' => 'Test Fiber 10M',
            'speed_mbps' => 10,
            'upload_speed_mbps' => 10,
            'price' => 500.00,
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_areas_list_with_kpis_and_pagination(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.index'));

        $response->assertOk();
        $response->assertViewIs('admin.areas.index');
        $response->assertViewHas('areas');
        $response->assertSee('Coverage Areas & POP Distribution', false);
        $response->assertSee('Total Areas');
        $response->assertSee('Active Zones');
    }

    public function test_area_list_search_by_name_or_code(): void
    {
        Area::create([
            'name' => 'Mohakhali DOHS Hub',
            'code' => 'MKH-DOHS',
            'status' => 'active',
        ]);

        Area::create([
            'name' => 'Dhanmondi Lake POP',
            'code' => 'DMD-LAKE',
            'status' => 'active',
        ]);

        // Search by name
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.index', ['search' => 'Mohakhali']));

        $response->assertOk();
        $response->assertSee('MKH-DOHS');
        $response->assertDontSee('DMD-LAKE');

        // Search by code
        $responseCode = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.index', ['search' => 'DMD-LAKE']));

        $responseCode->assertOk();
        $responseCode->assertSee('Dhanmondi Lake POP');
        $responseCode->assertDontSee('MKH-DOHS');
    }

    public function test_area_list_status_and_parent_filtering(): void
    {
        $parent = Area::create([
            'name' => 'Mirpur Regional Hub',
            'code' => 'MIR-HUB',
            'status' => 'active',
        ]);

        $child = Area::create([
            'name' => 'Mirpur Section 10 Sub-POP',
            'code' => 'MIR-SEC10',
            'parent_id' => $parent->id,
            'status' => 'inactive',
        ]);

        // Filter by inactive status
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.index', ['status' => 'inactive']));

        $response->assertOk();
        $response->assertSee('MIR-SEC10');
        $response->assertDontSee('MIR-HUB');

        // Filter by parent_id
        $responseParent = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.index', ['parent_id' => $parent->id]));

        $responseParent->assertOk();
        $responseParent->assertSee('MIR-SEC10');
    }

    public function test_admin_can_view_area_create_page(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.create'));

        $response->assertOk();
        $response->assertViewIs('admin.areas.create');
        $response->assertSee('Add Coverage Area');
        $response->assertSee('Area / Zone Name');
        $response->assertSee('Area Code');
    }

    public function test_admin_can_create_new_area_with_valid_data(): void
    {
        $postData = [
            'name' => 'Banani Commercial POP',
            'code' => 'bnn-com-01',
            'parent_id' => null,
            'description' => 'Dedicated optical loop for Banani commercial sector',
            'status' => 'active',
        ];

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.areas.store'), $postData);

        $newArea = Area::where('code', 'BNN-COM-01')->first();
        $this->assertNotNull($newArea);
        $this->assertEquals('Banani Commercial POP', $newArea->name);
        $this->assertEquals('BNN-COM-01', $newArea->code); // Uppercased
        $this->assertEquals('active', $newArea->status);

        $response->assertRedirect(route('admin.areas.index'));
        $response->assertSessionHas('success');
    }

    public function test_area_creation_requires_unique_code_and_valid_status(): void
    {
        Area::create([
            'name' => 'Gulshan Exclusive Hub',
            'code' => 'GLS-EXCL-99',
            'status' => 'active',
        ]);

        // Duplicate code
        $responseDuplicate = $this->actingAs($this->superAdmin)
            ->post(route('admin.areas.store'), [
                'name' => 'Gulshan Duplicate',
                'code' => 'gls-excl-99',
                'status' => 'active',
            ]);

        $responseDuplicate->assertSessionHasErrors(['code']);

        // Invalid status
        $responseInvalidStatus = $this->actingAs($this->superAdmin)
            ->post(route('admin.areas.store'), [
                'name' => 'Invalid Status Zone',
                'code' => 'INV-01',
                'status' => 'unknown_state',
            ]);

        $responseInvalidStatus->assertSessionHasErrors(['status']);
    }

    public function test_admin_can_view_area_detail_with_subscribers_and_infrastructure(): void
    {
        $area = Area::create([
            'name' => 'Uttara Sector 11 POP',
            'code' => 'UTR-SEC11',
            'status' => 'active',
            'description' => 'North hub fiber cabinet near Sector 11 Park',
        ]);

        // Create subscriber in this area
        $custUser = User::create([
            'name' => 'Shahidul Alam',
            'email' => 'shahidul.alam@test.rongdhonu.net',
            'phone' => '01711223344',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        Customer::create([
            'user_id' => $custUser->id,
            'customer_code' => 'CUST-UTR-001',
            'name' => 'Shahidul Alam',
            'phone' => '01711223344',
            'area_id' => $area->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'shahidul_utr',
            'pppoe_password' => 'secret123',
            'monthly_bill' => 500.00,
            'status' => 'active',
            'connection_type' => 'pppoe',
            'billing_cycle_day' => 1,
        ]);

        // Assign router to this area
        $router = Router::create([
            'name' => 'Uttara-CCR-1036',
            'ip_address' => '10.10.11.1',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'encpass123',
            'area_id' => $area->id,
            'status' => 'online',
        ]);

        // Assign OLT to this area
        Olt::create([
            'name' => 'Huawei-SmartAX-EA5800',
            'ip_address' => '10.10.11.2',
            'snmp_community' => 'public',
            'area_id' => $area->id,
            'pon_ports' => 8,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.show', $area));

        $response->assertOk();
        $response->assertViewIs('admin.areas.show');
        $response->assertSee('UTR-SEC11');
        $response->assertSee('Shahidul Alam');
        $response->assertSee('shahidul_utr');
        $response->assertSee('Uttara-CCR-1036');
        $response->assertSee('Huawei-SmartAX-EA5800');
    }

    public function test_area_detail_subscriber_search_and_status_filtering(): void
    {
        $area = Area::create([
            'name' => 'Tejgaon Industrial Hub',
            'code' => 'TJG-IND',
            'status' => 'active',
        ]);

        $custUser1 = User::create([
            'name' => 'Rahim Textiles',
            'email' => 'rahim@test.rongdhonu.net',
            'phone' => '01811223344',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        Customer::create([
            'user_id' => $custUser1->id,
            'customer_code' => 'CUST-TJG-01',
            'name' => 'Rahim Textiles',
            'phone' => '01811223344',
            'area_id' => $area->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'rahim_textiles',
            'pppoe_password' => 'secret123',
            'monthly_bill' => 1200.00,
            'status' => 'active',
            'connection_type' => 'pppoe',
            'billing_cycle_day' => 1,
        ]);

        $custUser2 = User::create([
            'name' => 'Karim Garments',
            'email' => 'karim@test.rongdhonu.net',
            'phone' => '01899887766',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        Customer::create([
            'user_id' => $custUser2->id,
            'customer_code' => 'CUST-TJG-02',
            'name' => 'Karim Garments',
            'phone' => '01899887766',
            'area_id' => $area->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'karim_garments',
            'pppoe_password' => 'secret123',
            'monthly_bill' => 1500.00,
            'status' => 'expired',
            'connection_type' => 'pppoe',
            'billing_cycle_day' => 1,
        ]);

        // Search subscriber by name
        $responseSearch = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.show', [$area, 'subscriber_search' => 'Rahim']));

        $responseSearch->assertOk();
        $responseSearch->assertSee('Rahim Textiles');
        $responseSearch->assertDontSee('Karim Garments');

        // Filter subscriber by status
        $responseFilter = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.show', [$area, 'subscriber_status' => 'expired']));

        $responseFilter->assertOk();
        $responseFilter->assertSee('Karim Garments');
        $responseFilter->assertDontSee('Rahim Textiles');
    }

    public function test_admin_can_update_area(): void
    {
        $area = Area::create([
            'name' => 'Badda General Zone',
            'code' => 'BDA-01',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->put(route('admin.areas.update', $area), [
                'name' => 'Badda Upgraded Fiber Zone',
                'code' => 'BDA-FIBER-01',
                'status' => 'active',
                'description' => 'Upgraded 10G optical backbone',
            ]);

        $response->assertRedirect(route('admin.areas.index'));
        $response->assertSessionHas('success');

        $area->refresh();
        $this->assertEquals('Badda Upgraded Fiber Zone', $area->name);
        $this->assertEquals('BDA-FIBER-01', $area->code);
        $this->assertEquals('active', $area->status);
    }

    public function test_prevent_circular_parent_assignment_on_area_update(): void
    {
        $parent = Area::create([
            'name' => 'Chittagong Main Hub',
            'code' => 'CTG-MAIN',
            'status' => 'active',
        ]);

        $child = Area::create([
            'name' => 'Agrabad Sub-Zone',
            'code' => 'CTG-AGR',
            'parent_id' => $parent->id,
            'status' => 'active',
        ]);

        $grandChild = Area::create([
            'name' => 'Agrabad Commercial Area',
            'code' => 'CTG-AGR-COM',
            'parent_id' => $child->id,
            'status' => 'active',
        ]);

        // Attempt to assign child ($child) as parent of $parent (circular reference)
        $responseChild = $this->actingAs($this->superAdmin)
            ->put(route('admin.areas.update', $parent), [
                'name' => 'Chittagong Main Hub',
                'code' => 'CTG-MAIN',
                'parent_id' => $child->id,
                'status' => 'active',
            ]);

        $responseChild->assertSessionHasErrors(['parent_id']);

        // Attempt to assign grandchild ($grandChild) as parent of $parent
        $responseGrandChild = $this->actingAs($this->superAdmin)
            ->put(route('admin.areas.update', $parent), [
                'name' => 'Chittagong Main Hub',
                'code' => 'CTG-MAIN',
                'parent_id' => $grandChild->id,
                'status' => 'active',
            ]);

        $responseGrandChild->assertSessionHasErrors(['parent_id']);

        // Attempt to assign self as parent
        $responseSelf = $this->actingAs($this->superAdmin)
            ->put(route('admin.areas.update', $parent), [
                'name' => 'Chittagong Main Hub',
                'code' => 'CTG-MAIN',
                'parent_id' => $parent->id,
                'status' => 'active',
            ]);

        $responseSelf->assertSessionHasErrors(['parent_id']);
    }

    public function test_safe_deletion_blocks_when_subscribers_are_assigned(): void
    {
        $area = Area::create([
            'name' => 'Rampura Zone',
            'code' => 'RMP-01',
            'status' => 'active',
        ]);

        $custUser = User::create([
            'name' => 'Rampura User',
            'email' => 'rampura.user@test.rongdhonu.net',
            'phone' => '01555443322',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        Customer::create([
            'user_id' => $custUser->id,
            'customer_code' => 'CUST-RMP-01',
            'name' => 'Rampura User',
            'phone' => '01555443322',
            'area_id' => $area->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'rampura_cust',
            'pppoe_password' => 'secret123',
            'monthly_bill' => 600.00,
            'status' => 'active',
            'connection_type' => 'pppoe',
            'billing_cycle_day' => 1,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.areas.destroy', $area));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['id' => $area->id]);
    }

    public function test_safe_deletion_blocks_when_child_sub_areas_exist(): void
    {
        $parent = Area::create([
            'name' => 'Khulna Hub',
            'code' => 'KLN-HUB',
            'status' => 'active',
        ]);

        Area::create([
            'name' => 'Khulna Sadar',
            'code' => 'KLN-SADAR',
            'parent_id' => $parent->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.areas.destroy', $parent));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['id' => $parent->id]);
    }

    public function test_safe_deletion_blocks_when_routers_are_assigned(): void
    {
        $area = Area::create([
            'name' => 'Sylhet Metro Zone',
            'code' => 'SYL-METRO',
            'status' => 'active',
        ]);

        Router::create([
            'name' => 'Sylhet-Router-CCR',
            'ip_address' => '10.20.30.1',
            'api_port' => 8728,
            'username' => 'api_user',
            'password' => 'secret123',
            'area_id' => $area->id,
            'status' => 'online',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.areas.destroy', $area));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['id' => $area->id]);
    }

    public function test_safe_deletion_blocks_when_olts_are_assigned(): void
    {
        $area = Area::create([
            'name' => 'Gazipur Industrial Zone',
            'code' => 'GZP-IND',
            'status' => 'active',
        ]);

        Olt::create([
            'name' => 'ZTE-C320-Gazipur',
            'ip_address' => '10.30.40.1',
            'snmp_community' => 'public',
            'area_id' => $area->id,
            'pon_ports' => 16,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.areas.destroy', $area));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['id' => $area->id]);
    }

    public function test_safe_deletion_blocks_when_technicians_are_assigned(): void
    {
        $area = Area::create([
            'name' => 'Narayanganj Port Zone',
            'code' => 'NRG-PORT',
            'status' => 'active',
        ]);

        TechnicianProfile::create([
            'user_id' => $this->unauthorizedStaff->id,
            'status' => 'active',
            'area_id' => $area->id,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.areas.destroy', $area));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['id' => $area->id]);
    }

    public function test_safe_deletion_succeeds_when_area_is_completely_unassigned(): void
    {
        $area = Area::create([
            'name' => 'Unused Planned Zone',
            'code' => 'PLANNED-99',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.areas.destroy', $area));

        $response->assertRedirect(route('admin.areas.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('areas', ['id' => $area->id]);
    }

    public function test_rbac_restricts_unauthorized_users_from_managing_areas(): void
    {
        $area = Area::create([
            'name' => 'Protected Zone',
            'code' => 'PROT-01',
            'status' => 'active',
        ]);

        // Unauthorized staff denied
        $this->actingAs($this->unauthorizedStaff)
            ->get(route('admin.areas.index'))
            ->assertForbidden();

        $this->actingAs($this->unauthorizedStaff)
            ->get(route('admin.areas.show', $area))
            ->assertForbidden();

        $this->actingAs($this->unauthorizedStaff)
            ->post(route('admin.areas.store'), ['name' => 'Hack Zone', 'code' => 'HACK-01', 'status' => 'active'])
            ->assertForbidden();

        $this->actingAs($this->unauthorizedStaff)
            ->put(route('admin.areas.update', $area), ['name' => 'Hack Name', 'code' => 'PROT-01', 'status' => 'active'])
            ->assertForbidden();

        $this->actingAs($this->unauthorizedStaff)
            ->delete(route('admin.areas.destroy', $area))
            ->assertForbidden();
    }

    public function test_audit_logs_recorded_for_area_creation_update_and_deletion(): void
    {
        // 1. Create
        $this->actingAs($this->superAdmin)
            ->post(route('admin.areas.store'), [
                'name' => 'Audit Test Zone',
                'code' => 'AUDIT-ZONE-01',
                'status' => 'active',
            ]);

        $createdArea = Area::where('code', 'AUDIT-ZONE-01')->first();
        $this->assertNotNull($createdArea);

        $createLog = AuditLog::where('event', 'area_created')
            ->where('auditable_id', $createdArea->id)
            ->first();
        $this->assertNotNull($createLog);
        $this->assertEquals('AUDIT-ZONE-01', $createLog->new_values['code']);

        // 2. Update
        $this->actingAs($this->superAdmin)
            ->put(route('admin.areas.update', $createdArea), [
                'name' => 'Audit Test Zone Updated',
                'code' => 'AUDIT-ZONE-01',
                'status' => 'inactive',
            ]);

        $updateLog = AuditLog::where('event', 'area_updated')
            ->where('auditable_id', $createdArea->id)
            ->first();
        $this->assertNotNull($updateLog);
        $this->assertEquals('inactive', $updateLog->new_values['status']);

        // 3. Delete
        $this->actingAs($this->superAdmin)
            ->delete(route('admin.areas.destroy', $createdArea));

        $deleteLog = AuditLog::where('event', 'area_deleted')->latest('id')->first();
        $this->assertNotNull($deleteLog);
        $this->assertEquals('AUDIT-ZONE-01', $deleteLog->old_values['code']);
    }
}
