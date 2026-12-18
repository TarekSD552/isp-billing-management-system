<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacSimplifiedThreeTierTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        // Super Admin
        $this->superAdmin = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->superAdmin->roles()->sync([$superAdminRole->id]);
        }

        // Admin
        $this->adminUser = User::factory()->create([
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $this->adminUser->roles()->sync([$adminRole->id]);
        }

        // Staff
        $this->staffUser = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $staffRole = Role::where('slug', 'staff')->first();
        if ($staffRole) {
            $this->staffUser->roles()->sync([$staffRole->id]);
        }
    }

    public function test_super_admin_has_full_system_access_automatically(): void
    {
        $this->assertTrue($this->superAdmin->isSuperAdmin());
        $this->assertTrue($this->superAdmin->hasPermission('customers.view'));
        $this->assertTrue($this->superAdmin->hasPermission('customers.create'));
        $this->assertTrue($this->superAdmin->hasPermission('customers.delete'));
        $this->assertTrue($this->superAdmin->hasPermission('billing.delete'));
        $this->assertTrue($this->superAdmin->hasPermission('network.manage'));
        $this->assertTrue($this->superAdmin->hasPermission('settings.manage'));
        $this->assertTrue($this->superAdmin->hasPermission('staff.manage'));
    }

    public function test_staff_is_strictly_view_only(): void
    {
        // View permissions return true
        $this->assertTrue($this->staffUser->hasPermission('customers.view'));
        $this->assertTrue($this->staffUser->hasPermission('billing.view'));
        $this->assertTrue($this->staffUser->hasPermission('network.view'));
        $this->assertTrue($this->staffUser->hasPermission('reports.view'));

        // Non-view permissions MUST return false for staff
        $this->assertFalse($this->staffUser->hasPermission('customers.create'));
        $this->assertFalse($this->staffUser->hasPermission('customers.edit'));
        $this->assertFalse($this->staffUser->hasPermission('customers.delete'));
        $this->assertFalse($this->staffUser->hasPermission('billing.create'));
        $this->assertFalse($this->staffUser->hasPermission('billing.delete'));
        $this->assertFalse($this->staffUser->hasPermission('network.manage'));
        $this->assertFalse($this->staffUser->hasPermission('tickets.manage'));
        $this->assertFalse($this->staffUser->hasPermission('installations.manage'));
        $this->assertFalse($this->staffUser->hasPermission('settings.manage'));
        $this->assertFalse($this->staffUser->hasPermission('staff.manage'));
    }

    public function test_admin_permissions_are_controlled_by_roles_and_permissions(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $this->assertTrue($this->adminUser->hasPermission('network.manage'));

        // Super Admin revokes network.manage from Admin role
        $remainingPerms = $adminRole->permissions()->where('slug', '!=', 'network.manage')->pluck('id')->toArray();
        $adminRole->permissions()->sync($remainingPerms);

        // Reload user relations
        $this->adminUser->unsetRelation('roles');
        $this->assertFalse($this->adminUser->hasPermission('network.manage'));
    }

    public function test_only_super_admin_can_create_another_super_admin(): void
    {
        // Admin attempts to create a Super Admin -> 403 Forbidden
        $adminResponse = $this->actingAs($this->adminUser)->post(route('admin.staff.store'), [
            'name' => 'New Super Admin',
            'email' => 'newsuper'.uniqid().'@test.com',
            'user_type' => 'super_admin',
            'status' => 'active',
            'password' => 'secret1234',
        ]);
        $adminResponse->assertStatus(403);

        // Super Admin creates another Super Admin -> succeeds
        $superEmail = 'validsuper'.uniqid().'@test.com';
        $superResponse = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'name' => 'Valid Super Admin',
            'username' => 'validsuper_'.uniqid(),
            'email' => $superEmail,
            'user_type' => 'super_admin',
            'status' => 'active',
            'password' => 'secret1234',
        ]);
        $superResponse->assertRedirect(route('admin.staff.index'));

        $created = User::where('email', $superEmail)->first();
        $this->assertNotNull($created);
        $this->assertEquals('super_admin', $created->user_type);
        $this->assertTrue($created->roles->contains('slug', 'super-admin'));
    }

    public function test_creating_staff_auto_assigns_staff_role(): void
    {
        $staffEmail = 'newstaff'.uniqid().'@test.com';
        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'name' => 'New Staff Operator',
            'username' => 'newstaff_'.uniqid(),
            'email' => $staffEmail,
            'user_type' => 'staff',
            'status' => 'active',
            'password' => 'secret1234',
        ]);
        $response->assertRedirect(route('admin.staff.index'));

        $created = User::where('email', $staffEmail)->first();
        $this->assertNotNull($created);
        $this->assertEquals('staff', $created->user_type);
        $this->assertTrue($created->roles->contains('slug', 'staff'));
    }

    public function test_staff_create_form_only_allows_valid_three_tiers(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'name' => 'Invalid Tier User',
            'username' => 'invalidtier_'.uniqid(),
            'email' => 'invalidtier'.uniqid().'@test.com',
            'user_type' => 'billing-officer', // old legacy role
            'status' => 'active',
            'password' => 'secret1234',
        ]);
        $response->assertSessionHasErrors(['user_type']);
    }

    public function test_staff_index_page_loads_with_normalized_tiers(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.staff.index'));
        $response->assertOk();
        $response->assertSee('Full System Access');
        $response->assertSee('Manage Permissions');
        $response->assertSee('View Only');
    }

    public function test_staff_create_page_shows_only_three_role_levels_and_no_checkboxes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.staff.create'));
        $response->assertOk();
        $response->assertSee('Super Admin');
        $response->assertSee('Admin');
        $response->assertSee('Staff');
        $response->assertDontSee('Assign RBAC Roles');
        $response->assertDontSee('Billing Officer');
        $response->assertDontSee('Network Engineer');
        $response->assertDontSee('value="technician"');
    }
}
