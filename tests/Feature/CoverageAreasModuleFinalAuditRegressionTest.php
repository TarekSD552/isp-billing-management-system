<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoverageAreasModuleFinalAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected Tenant $tenantA;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->tenantA = Tenant::first() ?? Tenant::create([
            'name' => 'Rongdhonu ISP',
            'slug' => 'rongdhonu',
            'is_active' => true,
        ]);

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();
        if ($this->superAdmin) {
            $this->superAdmin->update(['tenant_id' => $this->tenantA->id]);
        }

        $this->staffUser = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'General Staff User',
            'email' => 'staff_user@rongdhonu.test',
            'phone' => '01700000099',
            'password' => Hash::make('password123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        $this->package = Package::first() ?? Package::create([
            'tenant_id' => $this->tenantA->id,
            'name' => '10Mbps Home',
            'speed_mbps' => 10,
            'upload_speed_mbps' => 10,
            'price' => 800.00,
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'is_active' => true,
        ]);
    }

    /**
     * 1. Coverage Areas List: Real KPIs, accurate column headers (Assigned Customers, not Bandwidth Plan).
     */
    public function test_coverage_areas_list_real_kpis_and_accurate_column_headers(): void
    {
        $primary = Area::create([
            'name' => 'Gulshan Core Zone',
            'code' => 'GLS-CORE',
            'status' => 'active',
            'description' => 'Core distribution POP',
        ]);

        $sub = Area::create([
            'name' => 'Gulshan South Sub-Zone',
            'code' => 'GLS-STH',
            'parent_id' => $primary->id,
            'status' => 'active',
        ]);

        Customer::create([
            'customer_code' => 'CUST-GLS-01',
            'full_name' => 'Sabbir Ahmed',
            'name' => 'Sabbir Ahmed',
            'phone' => '01711002233',
            'area_id' => $primary->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'pppoe_username' => 'sabbir_gls',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.index'));

        $response->assertOk();
        $response->assertViewIs('admin.areas.index');
        $response->assertSee('GLS-CORE');
        $response->assertSee('GLS-STH');

        // Column header verification: must show Assigned Customers, not Bandwidth Plan
        $response->assertSee(__('areas.total_customers'));
        $response->assertSee(__('areas.network_pops'));
        $response->assertDontSee('<th>'.__('customers.bandwidth_plan').'</th>', false);
    }

    /**
     * 2. Search, Filter, and Context-Aware Empty State Description.
     */
    public function test_search_and_filters_preserve_query_and_empty_states(): void
    {
        $area = Area::create([
            'name' => 'Banani Commercial Zone',
            'code' => 'BNN-COM',
            'status' => 'active',
        ]);

        // Filter by search name
        $searchRes = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.index', ['search' => 'Banani']));
        $searchRes->assertOk();
        $searchRes->assertSee('BNN-COM');

        // Search returning 0 results must display area-specific empty description
        $emptyRes = $this->actingAs($this->superAdmin)
            ->get(route('admin.areas.index', ['search' => 'NonExistentZoneXYZ']));
        $emptyRes->assertOk();
        $emptyRes->assertSee(__('areas.no_areas_found'));
        $emptyRes->assertSee(__('areas.no_areas_filter_desc'));
        $emptyRes->assertDontSee(__('customers.no_subscribers_desc'));
    }

    /**
     * 3. Multi-Tenant Area Code Uniqueness (Tenant A and Tenant B can both have code 'ZONE-01').
     */
    public function test_multi_tenant_area_code_uniqueness_and_isolation(): void
    {
        $tenantB = Tenant::create([
            'name' => 'FastNet Ltd',
            'slug' => 'fastnet',
            'is_active' => true,
        ]);

        $adminB = User::create([
            'tenant_id' => $tenantB->id,
            'name' => 'FastNet Admin',
            'email' => 'admin@fastnet.test',
            'phone' => '01899999999',
            'password' => Hash::make('password123'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $adminB->roles()->attach($adminRole->id);
        }

        // Tenant A creates ZONE-01
        $resA = $this->actingAs($this->superAdmin)->post(route('admin.areas.store'), [
            'name' => 'Zone 01 Alpha',
            'code' => 'ZONE-01',
            'status' => 'active',
        ]);
        $resA->assertRedirect(route('admin.areas.index'));
        $this->assertDatabaseHas('areas', [
            'tenant_id' => $this->tenantA->id,
            'code' => 'ZONE-01',
        ]);

        // Tenant B creates ZONE-01 without collision
        $resB = $this->actingAs($adminB)->post(route('admin.areas.store'), [
            'name' => 'Zone 01 FastNet',
            'code' => 'ZONE-01',
            'status' => 'active',
        ]);
        $resB->assertRedirect(route('admin.areas.index'));
        $this->assertDatabaseHas('areas', [
            'tenant_id' => $tenantB->id,
            'code' => 'ZONE-01',
        ]);

        // Same tenant cannot create duplicate ZONE-01
        $dupRes = $this->actingAs($this->superAdmin)->post(route('admin.areas.store'), [
            'name' => 'Zone 01 Duplicate',
            'code' => 'ZONE-01',
            'status' => 'active',
        ]);
        $dupRes->assertSessionHasErrors('code');
    }

    /**
     * 4. Cross-Tenant Parent IDOR Prevention.
     */
    public function test_cross_tenant_parent_assignment_idor_prevention(): void
    {
        $tenantB = Tenant::create([
            'name' => 'Delta ISP',
            'slug' => 'delta',
            'is_active' => true,
        ]);

        $adminDelta = User::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Delta Admin',
            'email' => 'admin@delta.test',
            'phone' => '01988888888',
            'password' => Hash::make('password123'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $adminDelta->roles()->attach($adminRole->id);
        }

        // Tenant A has an area
        $areaTenantA = Area::create([
            'name' => 'Tenant A Regional Hub',
            'code' => 'TA-HUB-01',
            'status' => 'active',
        ]);

        // Tenant B tries to assign Tenant A's area as parent
        $idorRes = $this->actingAs($adminDelta)->post(route('admin.areas.store'), [
            'name' => 'Delta Zone',
            'code' => 'DELTA-01',
            'parent_id' => $areaTenantA->id,
            'status' => 'active',
        ]);

        $idorRes->assertSessionHasErrors('parent_id');
    }

    /**
     * 5. Self-Parent and Circular Parent Hierarchy Prevention.
     */
    public function test_self_parent_and_circular_hierarchy_prevention(): void
    {
        $areaA = Area::create(['name' => 'Zone A Root', 'code' => 'ZN-A', 'status' => 'active']);
        $areaB = Area::create(['name' => 'Zone B Sub', 'code' => 'ZN-B', 'parent_id' => $areaA->id, 'status' => 'active']);
        $areaC = Area::create(['name' => 'Zone C Sub', 'code' => 'ZN-C', 'parent_id' => $areaB->id, 'status' => 'active']);

        // 1. Cannot assign self as parent (A -> A)
        $selfRes = $this->actingAs($this->superAdmin)->put(route('admin.areas.update', $areaA), [
            'name' => 'Zone A Root',
            'code' => 'ZN-A',
            'parent_id' => $areaA->id,
            'status' => 'active',
        ]);
        $selfRes->assertSessionHasErrors('parent_id');

        // 2. Cannot assign descendant as parent (A -> C when C is child of B is child of A)
        $cycleRes = $this->actingAs($this->superAdmin)->put(route('admin.areas.update', $areaA), [
            'name' => 'Zone A Root',
            'code' => 'ZN-A',
            'parent_id' => $areaC->id,
            'status' => 'active',
        ]);
        $cycleRes->assertSessionHasErrors('parent_id');
        $this->assertNull($areaA->fresh()->parent_id);
    }

    /**
     * 6. Delete Safety: Guard against deleting areas with POPs and ONUs.
     */
    public function test_delete_safety_blocks_when_pops_and_onus_are_assigned(): void
    {
        $area = Area::create([
            'name' => 'Infrastructure Zone',
            'code' => 'INFRA-01',
            'status' => 'active',
        ]);

        // 1. Block when Pop is assigned
        $pop = Pop::create([
            'name' => 'Core POP Infra',
            'code' => 'POP-INFRA-01',
            'location' => 'Gulshan 1 Hub',
            'area_id' => $area->id,
            'capacity_mbps' => 1000,
            'status' => 'operational',
        ]);

        $popDeleteRes = $this->actingAs($this->superAdmin)->delete(route('admin.areas.destroy', $area));
        $popDeleteRes->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['id' => $area->id]);

        // Delete blocked audit log should exist
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'area_delete_blocked',
            'auditable_id' => $area->id,
        ]);

        // Remove POP
        $pop->delete();

        // 2. Block when Onu is assigned
        $onu = Onu::create([
            'serial_number' => 'ZTEG00112233',
            'mac_address' => '00:11:22:33:44:55',
            'area_id' => $area->id,
            'status' => 'assigned',
        ]);

        $onuDeleteRes = $this->actingAs($this->superAdmin)->delete(route('admin.areas.destroy', $area));
        $onuDeleteRes->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['id' => $area->id]);

        // Clean up ONU
        $onu->delete();

        // 3. Now area is clean and can be safely deleted
        $cleanRes = $this->actingAs($this->superAdmin)->delete(route('admin.areas.destroy', $area));
        $cleanRes->assertRedirect(route('admin.areas.index'));
        $cleanRes->assertSessionHas('success');
        $this->assertDatabaseMissing('areas', ['id' => $area->id]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'area_deleted',
        ]);
    }

    /**
     * 7. Area Details Page: Customer roster search, filtering, and empty states.
     */
    public function test_area_details_show_page_and_customer_roster(): void
    {
        $area = Area::create([
            'name' => 'Mirpur Section 10',
            'code' => 'MIR-10',
            'status' => 'active',
        ]);

        $customer = Customer::create([
            'customer_code' => 'CUST-MIR-1001',
            'full_name' => 'Tanvir Hasan',
            'name' => 'Tanvir Hasan',
            'phone' => '01811223344',
            'area_id' => $area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 1200.00,
            'pppoe_username' => 'tanvir_mir10',
            'status' => 'active',
        ]);

        // Show page renders successfully
        $showRes = $this->actingAs($this->superAdmin)->get(route('admin.areas.show', $area));
        $showRes->assertOk();
        $showRes->assertSee('Tanvir Hasan');
        $showRes->assertSee('tanvir_mir10');
        $showRes->assertSee('৳1,200.00');

        // Customer roster search matches
        $searchRes = $this->actingAs($this->superAdmin)->get(route('admin.areas.show', [
            'area' => $area,
            'subscriber_search' => 'Tanvir',
        ]));
        $searchRes->assertOk();
        $searchRes->assertSee('CUST-MIR-1001');

        // Filter returning no matches displays context-aware empty title
        $emptyFilterRes = $this->actingAs($this->superAdmin)->get(route('admin.areas.show', [
            'area' => $area,
            'subscriber_status' => 'expired',
        ]));
        $emptyFilterRes->assertOk();
        $emptyFilterRes->assertSee('No Matching Customers Found');
    }

    /**
     * 8. RBAC and Direct URL Authorization.
     */
    public function test_rbac_and_direct_url_authorization_for_areas(): void
    {
        $area = Area::create([
            'name' => 'Restricted Area Zone',
            'code' => 'REST-01',
            'status' => 'active',
        ]);

        // Staff without areas.manage is forbidden
        $this->actingAs($this->staffUser)->get(route('admin.areas.index'))->assertForbidden();
        $this->actingAs($this->staffUser)->get(route('admin.areas.create'))->assertForbidden();
        $this->actingAs($this->staffUser)->post(route('admin.areas.store'), ['name' => 'Test', 'code' => 'T-01', 'status' => 'active'])->assertForbidden();
        $this->actingAs($this->staffUser)->get(route('admin.areas.show', $area))->assertForbidden();
        $this->actingAs($this->staffUser)->get(route('admin.areas.edit', $area))->assertForbidden();
        $this->actingAs($this->staffUser)->put(route('admin.areas.update', $area), ['name' => 'Test', 'code' => 'REST-01', 'status' => 'active'])->assertForbidden();
        $this->actingAs($this->staffUser)->delete(route('admin.areas.destroy', $area))->assertForbidden();

        // Cross-tenant direct URL returns 404
        $tenantB = Tenant::create(['name' => 'Tenant B', 'slug' => 'tenant-b', 'is_active' => true]);
        $adminB = User::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Admin B',
            'email' => 'admin_b@test.com',
            'phone' => '01700998877',
            'password' => Hash::make('password123'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $adminB->roles()->attach($adminRole->id);
        }

        $crossRes = $this->actingAs($adminB)->get(route('admin.areas.show', $area));
        $crossRes->assertNotFound();
    }

    /**
     * 9. Sidebar Navigation Duplicate Cleanup Confirmation.
     */
    public function test_duplicate_sidebar_navigation_cleaned_up(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertOk();

        // Canonical Coverage Areas navigation group is present
        $response->assertSee('id="group-areas"', false);
        $response->assertSee('id="nav-area-list"', false);
        $response->assertSee('id="nav-add-area"', false);

        // Duplicate Location link under Admin menu is removed
        $content = $response->getContent();
        $this->assertStringNotContainsString('{{ __(\'navigation.location\') }}', $content);
        $this->assertStringNotContainsString(__('navigation.location'), $content);
    }
}
