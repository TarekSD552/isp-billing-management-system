<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarAuditLogNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $oltManager;

    protected User $regularStaff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin_audit@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->superAdmin->roles()->syncWithoutDetaching([$superRole->id]);
        }

        // User with OLT management permissions but NOT audit.view
        $this->oltManager = User::factory()->create([
            'name' => 'OLT Supervisor',
            'email' => 'olt_supervisor@rongdhonu.net',
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $oltRole = Role::firstOrCreate(['slug' => 'olt-manager'], ['name' => 'OLT Manager']);
        $oltPerms = Permission::whereIn('slug', ['olt.manage', 'olt.view'])->pluck('id');
        $oltRole->permissions()->sync($oltPerms);
        $this->oltManager->roles()->sync([$oltRole->id]);

        // Regular staff without audit.view or olt.manage
        $this->regularStaff = User::factory()->create([
            'name' => 'General Staff',
            'email' => 'staff_audit@rongdhonu.net',
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $staffRole = Role::firstOrCreate(['slug' => 'general-staff'], ['name' => 'General Staff']);
        $staffRole->permissions()->sync(Permission::where('slug', 'customers.view')->pluck('id'));
        $this->regularStaff->roles()->sync([$staffRole->id]);
    }

    /**
     * Test 1: OLT Management submenu does NOT contain Audit Log.
     */
    public function test_olt_management_submenu_does_not_contain_audit_log(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // Extract OLT group HTML
        $this->assertStringContainsString('id="group-olt"', $html);
        $startOlt = strpos($html, 'id="group-olt"');
        $endOlt = strpos($html, '<!-- 2. SMS', $startOlt);
        $oltSection = substr($html, $startOlt, $endOlt - $startOlt);

        // Verify OLT group contains legitimate OLT entries
        $this->assertStringContainsString(route('admin.olt.index'), $oltSection);
        $this->assertStringContainsString(route('admin.onus.index'), $oltSection);
        $this->assertStringContainsString(route('admin.rentals.partners.index'), $oltSection);
        $this->assertStringContainsString(route('admin.rentals.billing.index'), $oltSection);

        // Verify OLT group does NOT contain audit log
        $this->assertStringNotContainsString(route('admin.audit-logs.index'), $oltSection);
        $this->assertStringNotContainsString('audit_log', $oltSection);
    }

    /**
     * Test 2: Admin group DOES contain Audit Logs for authorized users.
     */
    public function test_admin_group_contains_audit_logs(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // Extract Admin group HTML
        $this->assertStringContainsString('id="group-admin"', $html);
        $startAdmin = strpos($html, 'id="group-admin"');
        $endAdmin = strpos($html, '<!-- Dynamic Developer Credit', $startAdmin);
        $adminSection = substr($html, $startAdmin, $endAdmin - $startAdmin);

        // Verify Admin group contains Audit Logs
        $this->assertStringContainsString(route('admin.audit-logs.index'), $adminSection);
    }

    /**
     * Test 3: Direct Audit Log URL works for authorized super admin.
     */
    public function test_direct_audit_log_url_accessible_for_authorized_users(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.audit-logs.index'));
        $response->assertStatus(200);
        $response->assertSee('Audit', false);
    }

    /**
     * Test 4: Unauthorized users are blocked from Audit Log route.
     */
    public function test_unauthorized_users_are_blocked_from_audit_logs(): void
    {
        $response = $this->actingAs($this->oltManager)->get(route('admin.audit-logs.index'));
        $response->assertStatus(403);

        $responseStaff = $this->actingAs($this->regularStaff)->get(route('admin.audit-logs.index'));
        $responseStaff->assertStatus(403);
    }

    /**
     * Test 5: When visiting Audit Logs page, Admin group is highlighted and active.
     */
    public function test_active_state_highlighting_on_audit_logs_page(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.audit-logs.index'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // Group Admin should be open and active
        $this->assertMatchesRegularExpression('/class="[^"]*nav-group[^"]*open active-group[^"]*"[^>]*id="group-admin"/', $html);

        // Group OLT should NOT be active
        $this->assertDoesNotMatchRegularExpression('/class="[^"]*nav-group[^"]*open active-group[^"]*"[^>]*id="group-olt"/', $html);
    }
}
