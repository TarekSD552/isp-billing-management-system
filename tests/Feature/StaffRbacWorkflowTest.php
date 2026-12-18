<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffRbacWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $normalAdmin;

    protected User $accountant;

    protected User $support;

    protected User $technician;

    protected User $plainStaff;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first();

        // Create standard admin with staff.manage
        $adminRole = Role::where('slug', 'admin')->first();
        $this->normalAdmin = User::create([
            'name' => 'Regular Admin',
            'email' => 'regular.admin@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        if ($adminRole) {
            $this->normalAdmin->roles()->attach($adminRole->id);
        }

        // Create accountant — user_type 'admin' so role-based permissions apply
        $accountantRole = Role::where('slug', 'accountant')->first();
        $this->accountant = User::create([
            'name' => 'Finance Accountant',
            'email' => 'accountant@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        if ($accountantRole) {
            $this->accountant->roles()->attach($accountantRole->id);
        }

        // Create support — user_type 'admin' so role-based permissions apply
        $supportRole = Role::where('slug', 'support')->first();
        $this->support = User::create([
            'name' => 'Support Agent',
            'email' => 'support@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        if ($supportRole) {
            $this->support->roles()->attach($supportRole->id);
        }

        // Create field technician
        $techRole = Role::where('slug', 'technician')->first();
        $this->technician = User::create([
            'name' => 'Field Technician Rafiq',
            'email' => 'rafiq.tech@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'technician',
            'status' => 'active',
        ]);
        if ($techRole) {
            $this->technician->roles()->attach($techRole->id);
        }

        // Create plain staff with no permissions
        $this->plainStaff = User::create([
            'name' => 'Plain Staff No Perms',
            'email' => 'noperms@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        // Create standard staff with default 'staff' role
        $staffRole = Role::where('slug', 'staff')->first();
        $this->staff = User::create([
            'name' => 'Standard ViewOnly Staff',
            'email' => 'standard.staff@rongdhonu.net',
            'password' => Hash::make('secret123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        if ($staffRole) {
            $this->staff->roles()->attach($staffRole->id);
        }
    }

    public function test_super_admin_can_view_staff_index_and_create_page(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.staff.index'));
        $response->assertStatus(200);
        $response->assertSee('Staff Members');
        $response->assertSee($this->superAdmin->name);

        $createResponse = $this->actingAs($this->superAdmin)->get(route('admin.staff.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Register Staff User');
    }

    public function test_staff_creation_with_role_assignment(): void
    {
        // In the 3-tier system the valid user_type values are: super_admin, admin, staff.
        // Creating with user_type='staff' auto-assigns the 'staff' role.
        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'name' => 'Kamal Hossain',
            'username' => 'kamal_hossain',
            'email' => 'kamal@rongdhonu.net',
            'phone' => '01799887766',
            'password' => 'kamalpass123',
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.staff.index'));
        $response->assertSessionHas('success');

        $created = User::where('email', 'kamal@rongdhonu.net')->first();
        $this->assertNotNull($created);
        $this->assertEquals('Kamal Hossain', $created->name);
        $this->assertEquals('kamal_hossain', $created->username);
        $this->assertEquals('staff', $created->user_type);
        $this->assertTrue(Hash::check('kamalpass123', $created->password));
        $this->assertTrue($created->roles->contains('slug', 'staff'));
    }

    public function test_staff_update_and_status_toggle(): void
    {
        $staff = User::create([
            'name' => 'Old Name',
            'username' => 'old_staff',
            'email' => 'old@rongdhonu.net',
            'password' => Hash::make('oldpass'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        // Update profile and suspend account
        $response = $this->actingAs($this->superAdmin)->put(route('admin.staff.update', $staff), [
            'name' => 'Updated Name',
            'username' => 'updated_staff',
            'email' => 'old@rongdhonu.net',
            'phone' => '01555555555',
            'password' => '', // blank = keep password
            'user_type' => 'staff',
            'status' => 'suspended',
            'roles' => [],
        ]);

        $response->assertRedirect(route('admin.staff.index'));
        $staff->refresh();
        $this->assertEquals('Updated Name', $staff->name);
        $this->assertEquals('updated_staff', $staff->username);
        $this->assertEquals('suspended', $staff->status);
        $this->assertTrue(Hash::check('oldpass', $staff->password));

        // Update with new password
        $this->actingAs($this->superAdmin)->put(route('admin.staff.update', $staff), [
            'name' => 'Updated Name',
            'username' => 'updated_staff',
            'email' => 'old@rongdhonu.net',
            'phone' => '01555555555',
            'password' => 'brandnewpass123',
            'user_type' => 'staff',
            'status' => 'active',
            'roles' => [],
        ]);

        $staff->refresh();
        $this->assertTrue(Hash::check('brandnewpass123', $staff->password));
        $this->assertEquals('active', $staff->status);
    }

    public function test_privilege_escalation_blocked_non_superadmin_cannot_create_or_assign_super_admin(): void
    {
        $superRole = Role::where('slug', 'super-admin')->first();

        // 1. Regular admin attempts to create user with user_type = super_admin -> 403
        $res1 = $this->actingAs($this->normalAdmin)->post(route('admin.staff.store'), [
            'name' => 'Attacker',
            'email' => 'attacker1@test.com',
            'password' => 'password',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $res1->assertStatus(403);

        // 2. Regular admin attempts to assign super-admin role -> 403
        $res2 = $this->actingAs($this->normalAdmin)->post(route('admin.staff.store'), [
            'name' => 'Attacker 2',
            'email' => 'attacker2@test.com',
            'password' => 'password',
            'user_type' => 'admin',
            'status' => 'active',
            'roles' => [$superRole->id],
        ]);
        $res2->assertStatus(403);
    }

    public function test_privilege_escalation_blocked_non_superadmin_cannot_edit_or_delete_super_admin(): void
    {
        // Regular admin tries to edit super admin -> 403
        $res1 = $this->actingAs($this->normalAdmin)->get(route('admin.staff.edit', $this->superAdmin));
        $res1->assertStatus(403);

        $res2 = $this->actingAs($this->normalAdmin)->put(route('admin.staff.update', $this->superAdmin), [
            'name' => 'Hacked Name',
            'email' => $this->superAdmin->email,
            'user_type' => 'staff',
            'status' => 'suspended',
        ]);
        $res2->assertStatus(403);

        $res3 = $this->actingAs($this->normalAdmin)->delete(route('admin.staff.destroy', $this->superAdmin));
        $res3->assertStatus(403);
    }

    public function test_final_super_admin_cannot_be_demoted_suspended_or_deleted(): void
    {
        // Ensure there is only 1 super_admin
        User::where('user_type', 'super_admin')->where('id', '!=', $this->superAdmin->id)->delete();
        $this->assertEquals(1, User::where('user_type', 'super_admin')->count());

        // Attempt demotion to admin
        $demoteRes = $this->actingAs($this->superAdmin)->put(route('admin.staff.update', $this->superAdmin), [
            'name' => $this->superAdmin->name,
            'username' => $this->superAdmin->username,
            'email' => $this->superAdmin->email,
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $demoteRes->assertSessionHas('error');
        $this->assertEquals('super_admin', $this->superAdmin->fresh()->user_type);

        // Attempt suspension
        $suspendRes = $this->actingAs($this->superAdmin)->put(route('admin.staff.update', $this->superAdmin), [
            'name' => $this->superAdmin->name,
            'username' => $this->superAdmin->username,
            'email' => $this->superAdmin->email,
            'user_type' => 'super_admin',
            'status' => 'suspended',
        ]);
        $suspendRes->assertSessionHas('error');
        $this->assertEquals('active', $this->superAdmin->fresh()->status);

        // Attempt self-deletion
        $deleteRes = $this->actingAs($this->superAdmin)->delete(route('admin.staff.destroy', $this->superAdmin));
        $deleteRes->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->superAdmin->id]);
    }

    public function test_super_admin_role_cannot_be_modified_by_non_superadmin(): void
    {
        $superRole = Role::where('slug', 'super-admin')->first();

        // Non-superadmin cannot access edit page for super-admin role
        $res1 = $this->actingAs($this->normalAdmin)->get(route('admin.roles.edit', $superRole));
        $res1->assertStatus(403);

        // Non-superadmin cannot update super-admin role
        $res2 = $this->actingAs($this->normalAdmin)->put(route('admin.roles.update', $superRole), [
            'description' => 'Hacked role',
            'permissions' => [],
        ]);
        $res2->assertStatus(403);
    }

    public function test_super_admin_role_always_retains_all_permissions(): void
    {
        $superRole = Role::where('slug', 'super-admin')->first();

        // Even if an update passes an empty array of permissions, it retains all permissions
        $this->actingAs($this->superAdmin)->put(route('admin.roles.update', $superRole), [
            'description' => 'Super Administrator with full master control',
            'permissions' => [],
        ]);

        $this->assertGreaterThan(10, $superRole->fresh()->permissions()->count());
    }

    public function test_unauthorized_staff_receives_403_on_protected_endpoints(): void
    {
        // plain staff with no permissions
        $this->actingAs($this->plainStaff)->get(route('admin.customers.index'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.bills.index'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.income.index'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.expense.index'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.finance.summary'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.routers.index'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.staff.index'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.settings.index'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.settings.backup'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->get(route('admin.audit-logs.index'))->assertStatus(403);
    }

    public function test_accountant_scoping(): void
    {
        // Accountant CAN access finance & billing & reports
        $this->actingAs($this->accountant)->get(route('admin.bills.index'))->assertStatus(200);
        $this->actingAs($this->accountant)->get(route('admin.payments.index'))->assertStatus(200);
        $this->actingAs($this->accountant)->get(route('admin.income.index'))->assertStatus(200);
        $this->actingAs($this->accountant)->get(route('admin.expense.index'))->assertStatus(200);
        $this->actingAs($this->accountant)->get(route('admin.finance.summary'))->assertStatus(200);
        $this->actingAs($this->accountant)->get(route('admin.reports.index'))->assertStatus(200);

        // Accountant CANNOT access network, hardware, settings, staff
        $this->actingAs($this->accountant)->get(route('admin.routers.index'))->assertStatus(403);
        $this->actingAs($this->accountant)->get(route('admin.olt.index'))->assertStatus(403);
        $this->actingAs($this->accountant)->get(route('admin.inventory.index'))->assertStatus(403);
        $this->actingAs($this->accountant)->get(route('admin.staff.index'))->assertStatus(403);
        $this->actingAs($this->accountant)->get(route('admin.settings.index'))->assertStatus(403);
        $this->actingAs($this->accountant)->get(route('admin.settings.backup'))->assertStatus(403);
    }

    public function test_support_scoping(): void
    {
        // Support CAN access customers, complaints/tickets, installations
        $this->actingAs($this->support)->get(route('admin.customers.index'))->assertStatus(200);
        $this->actingAs($this->support)->get(route('admin.tickets.index'))->assertStatus(200);
        $this->actingAs($this->support)->get(route('admin.installations.index'))->assertStatus(200);

        // Support CANNOT access sensitive finance, network, settings, staff
        $this->actingAs($this->support)->get(route('admin.income.index'))->assertStatus(403);
        $this->actingAs($this->support)->get(route('admin.expense.index'))->assertStatus(403);
        $this->actingAs($this->support)->get(route('admin.finance.summary'))->assertStatus(403);
        $this->actingAs($this->support)->get(route('admin.routers.index'))->assertStatus(403);
        $this->actingAs($this->support)->get(route('admin.staff.index'))->assertStatus(403);
        $this->actingAs($this->support)->get(route('admin.settings.index'))->assertStatus(403);
    }

    public function test_technician_scoping_and_assigned_ticket_isolation(): void
    {
        // Technician CAN view complaints and installations index
        $this->actingAs($this->technician)->get(route('admin.tickets.index'))->assertStatus(200);
        $this->actingAs($this->technician)->get(route('admin.installations.index'))->assertStatus(200);

        // Technician CANNOT access finance, billing, routers, settings, staff
        $this->actingAs($this->technician)->get(route('admin.income.index'))->assertStatus(403);
        $this->actingAs($this->technician)->get(route('admin.bills.index'))->assertStatus(403);
        $this->actingAs($this->technician)->get(route('admin.routers.index'))->assertStatus(403);
        $this->actingAs($this->technician)->get(route('admin.settings.index'))->assertStatus(403);
        $this->actingAs($this->technician)->get(route('admin.staff.index'))->assertStatus(403);

        // Create customer for tickets
        $area = Area::firstOrCreate(['code' => 'TEST-01'], ['name' => 'Test Zone', 'status' => 'active']);
        $package = Package::firstOrCreate(
            ['name' => 'Test Package'],
            [
                'speed_mbps' => 10,
                'upload_speed_mbps' => 10,
                'price' => 500,
                'validity_days' => 30,
                'billing_type' => 'monthly',
                'is_active' => 1,
            ]
        );
        $customer = Customer::create([
            'customer_code' => 'CUST-TECH-01',
            'full_name' => 'Customer Tech Test',
            'phone' => '01711111111',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tech_cust_01',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // 1. Complaint assigned to this technician -> accessible
        $assignedTicket = Complaint::create([
            'ticket_number' => 'TCK-ASSIGNED-01',
            'customer_id' => $customer->id,
            'subject' => 'Assigned Fiber Issue',
            'description' => 'Speed dropped',
            'priority' => 'medium',
            'status' => 'assigned',
            'technician_id' => $this->technician->id,
        ]);

        $this->actingAs($this->technician)
            ->get(route('admin.tickets.show', $assignedTicket))
            ->assertStatus(200);

        // 2. Complaint assigned to someone else -> 403 Forbidden
        $unassignedTicket = Complaint::create([
            'ticket_number' => 'TCK-OTHER-02',
            'customer_id' => $customer->id,
            'subject' => 'Unassigned Fiber Issue',
            'description' => 'Router rebooted',
            'priority' => 'low',
            'status' => 'assigned',
            'technician_id' => $this->superAdmin->id,
        ]);

        $this->actingAs($this->technician)
            ->get(route('admin.tickets.show', $unassignedTicket))
            ->assertStatus(403);
    }

    public function test_audit_logging_sanitizes_credentials(): void
    {
        $payloadWithSecrets = [
            'name' => 'Sensitive Staff',
            'password' => 'my-super-secret-password',
            'pppoe_password' => 'fiber_secret_password',
            'api_key' => 'secret_live_api_key_12345',
            'safe_field' => 'Normal Data',
        ];

        $log = AuditLog::record(
            'staff.create',
            $this->superAdmin,
            null,
            $payloadWithSecrets
        );

        $this->assertNotNull($log);
        $stored = $log->new_values;

        $this->assertEquals('Normal Data', $stored['safe_field']);
        $this->assertEquals('********', $stored['password']);
        $this->assertEquals('********', $stored['pppoe_password']);
        $this->assertEquals('********', $stored['api_key']);
    }

    public function test_ui_sidebar_adapts_to_user_permissions(): void
    {
        // Super Admin sees all sections
        $adminView = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $adminView->assertSee('Staff & RBAC');
        $adminView->assertSee('Financial Summary');
        $adminView->assertSee('MikroTik Routers');
        $adminView->assertSee('Database Backup');

        // Accountant sees Financial Summary & Billing, but NOT MikroTik or Staff & RBAC
        $accountantView = $this->actingAs($this->accountant)->get(route('admin.dashboard'));
        $accountantView->assertSee('Financial Summary');
        $accountantView->assertSee('Billing & Invoices');
        $accountantView->assertDontSee('MikroTik Routers');
        $accountantView->assertDontSee('Staff & RBAC');

        // Technician sees Complaints & Installations, but NOT Financial Summary or Staff & RBAC
        $techView = $this->actingAs($this->technician)->get(route('admin.dashboard'));
        $techView->assertSee('Complaints & SLA');
        $techView->assertSee('Installations');
        $techView->assertDontSee('Financial Summary');
        $techView->assertDontSee('Staff & RBAC');
        $techView->assertDontSee('Database Backup');
    }

    public function test_staff_can_view_authorized_operational_pages(): void
    {
        $area = Area::firstOrCreate(['code' => 'AREA-01'], ['name' => 'Main Area', 'status' => 'active']);
        $package = Package::firstOrCreate(
            ['name' => 'Basic 10M'],
            ['speed_mbps' => 10, 'upload_speed_mbps' => 10, 'price' => 500, 'billing_type' => 'monthly', 'is_active' => 1]
        );
        $customer = Customer::create([
            'customer_code' => 'CUST-STAFF-01',
            'full_name' => 'Test Customer',
            'phone' => '01700000001',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'test_user_01',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);
        $router = Router::create([
            'name' => 'Core Gateway',
            'ip_address' => '192.168.88.1',
            'username' => 'admin',
            'password' => 'admin',
            'api_port' => 8728,
            'status' => 'online',
        ]);

        // Staff can access operational dashboard, customer directories, billing, payments, finance, network, reports
        $this->actingAs($this->staff)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.customers.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.customers.show', $customer))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.customers.search'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.bills.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.payments.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.recharges.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.finance.summary'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.expense.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.income.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.routers.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.routers.show', $router))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.network.monitoring.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.network.pppoe.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.network.hotspot.index'))->assertStatus(200);
        $this->actingAs($this->staff)->get(route('admin.reports.index'))->assertStatus(200);
    }

    public function test_staff_rendered_views_have_no_mutation_actions(): void
    {
        $area = Area::firstOrCreate(['code' => 'AREA-02'], ['name' => 'Main Area 2', 'status' => 'active']);
        $package = Package::firstOrCreate(
            ['name' => 'Basic 20M'],
            ['speed_mbps' => 20, 'upload_speed_mbps' => 20, 'price' => 800, 'billing_type' => 'monthly', 'is_active' => 1]
        );
        $router = Router::create([
            'name' => 'Core Gateway 2',
            'ip_address' => '192.168.88.2',
            'username' => 'admin',
            'password' => 'admin',
            'api_port' => 8728,
            'status' => 'online',
        ]);
        $customer = Customer::create([
            'customer_code' => 'CUST-STAFF-02',
            'full_name' => 'Test Customer 2',
            'phone' => '01700000002',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => $router->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'test_user_02',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Dashboard: No quick recharge/payment action cards
        $dash = $this->actingAs($this->staff)->get(route('admin.dashboard'));
        $dash->assertDontSee(route('admin.recharges.create'));
        $dash->assertDontSee(route('admin.payments.create'));

        // Customer Index: No Register Customer, Import, Edit, or Delete forms
        $custIndex = $this->actingAs($this->staff)->get(route('admin.customers.index'));
        $custIndex->assertDontSee(route('admin.customers.create'));
        $custIndex->assertDontSee(route('admin.customers.import-mikrotik.index'));
        $custIndex->assertDontSee(route('admin.customers.edit', $customer));
        $custIndex->assertDontSee('title="Delete"', false);
        $custIndex->assertDontSee('class="rd-btn rd-btn-danger', false);

        // Customer Show: No Edit, Recharge, Danger Zone, SMS notice, Refresh ONU
        $custShow = $this->actingAs($this->staff)->get(route('admin.customers.show', $customer));
        $custShow->assertDontSee('id="customer-profile-recharge-btn"', false);
        $custShow->assertDontSee('id="btn-refresh-onu"', false);
        $custShow->assertDontSee(route('admin.customers.edit', $customer));
        $custShow->assertDontSee('Send SMS Notice');
        $custShow->assertDontSee('Danger Zone');
        $custShow->assertDontSee('Delete Customer Permanently');

        // Customer Search: No Recharge or Edit buttons
        $custSearch = $this->actingAs($this->staff)->get(route('admin.customers.search', ['search' => 'Test']));
        $custSearch->assertDontSee('id="search-add-cust-btn"', false);
        $custSearch->assertDontSee(route('admin.recharges.create').'?customer_id='.$customer->id);

        // Recharges Index: No New Recharge button
        $rechargeIndex = $this->actingAs($this->staff)->get(route('admin.recharges.index'));
        $rechargeIndex->assertDontSee('id="new-recharge-btn"', false);
        $rechargeIndex->assertDontSee(route('admin.recharges.create'));

        // Payments Index: No Record Payment button
        $paymentsIndex = $this->actingAs($this->staff)->get(route('admin.payments.index'));
        $paymentsIndex->assertDontSee('id="record-payment-btn"', false);
        $paymentsIndex->assertDontSee(route('admin.payments.create'));

        // Bills Index: No Generate Bills or Create Bill buttons, and modal not present
        $billsIndex = $this->actingAs($this->staff)->get(route('admin.bills.index'));
        $billsIndex->assertDontSee('id="generate-bills-btn"', false);
        $billsIndex->assertDontSee('id="create-bill-btn"', false);
        $billsIndex->assertDontSee('id="generateBillsModal"', false);

        // Expense Index: No Record Expense button, Delete button, or Expense form card
        $expenseIndex = $this->actingAs($this->staff)->get(route('admin.expense.index'));
        $expenseIndex->assertDontSee('id="record-expense-btn"', false);
        $expenseIndex->assertDontSee('id="recordExpenseModal"', false);

        // Income Index: No Add Income button or modal
        $incomeIndex = $this->actingAs($this->staff)->get(route('admin.income.index'));
        $incomeIndex->assertDontSee('id="record-income-btn"', false);
        $incomeIndex->assertDontSee('id="recordIncomeModal"', false);

        // Routers Show: No WebFig Remote, Reboot, Mapping modal, or Retry form
        $routerShow = $this->actingAs($this->staff)->get(route('admin.routers.show', $router));
        $routerShow->assertDontSee('id="router-webfig-btn"', false);
        $routerShow->assertDontSee('id="reboot-router-btn"', false);
        $routerShow->assertDontSee('id="mappingModalBackdrop"', false);
        $routerShow->assertDontSee('id="retry-connection-form"', false);
    }

    public function test_staff_backend_blocks_all_mutations_with_403(): void
    {
        $area = Area::firstOrCreate(['code' => 'AREA-03'], ['name' => 'Main Area 3', 'status' => 'active']);
        $package = Package::firstOrCreate(
            ['name' => 'Basic 30M'],
            ['speed_mbps' => 30, 'upload_speed_mbps' => 30, 'price' => 1000, 'billing_type' => 'monthly', 'is_active' => 1]
        );
        $router = Router::create([
            'name' => 'Core Gateway 3',
            'ip_address' => '192.168.88.3',
            'username' => 'admin',
            'password' => 'admin',
            'api_port' => 8728,
            'status' => 'online',
        ]);
        $customer = Customer::create([
            'customer_code' => 'CUST-STAFF-03',
            'full_name' => 'Test Customer 3',
            'phone' => '01700000003',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'router_id' => $router->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'test_user_03',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $category = FinancialCategory::firstOrCreate(['name' => 'Office Expense'], ['type' => 'expense']);
        $expense = FinancialTransaction::create([
            'transaction_number' => 'EXP-2026-0001',
            'type' => 'expense',
            'category_id' => $category->id,
            'amount' => 500,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'description' => 'Test expense',
        ]);

        // Customer mutations -> 403
        $this->actingAs($this->staff)->post(route('admin.customers.store'), [
            'full_name' => 'Hacked Cust',
            'phone' => '01799999999',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'connection_type' => 'pppoe',
            'billing_cycle_day' => 1,
        ])->assertStatus(403);

        $this->actingAs($this->staff)->put(route('admin.customers.update', $customer), [
            'full_name' => 'Updated Cust',
        ])->assertStatus(403);

        $this->actingAs($this->staff)->delete(route('admin.customers.destroy', $customer))->assertStatus(403);
        $this->actingAs($this->staff)->post(route('admin.customers.status', $customer), ['status' => 'suspended'])->assertStatus(403);
        $this->actingAs($this->staff)->post(route('admin.customers.send-sms', $customer), ['message' => 'Hello'])->assertStatus(403);

        // Billing & Recharge mutations -> 403
        $this->actingAs($this->staff)->post(route('admin.recharges.store'), [
            'customer_id' => $customer->id,
            'package_id' => $package->id,
            'payment_method' => 'cash',
        ])->assertStatus(403);

        $this->actingAs($this->staff)->post(route('admin.payments.store'), [
            'customer_id' => $customer->id,
            'amount' => 500,
            'method' => 'cash',
        ])->assertStatus(403);

        $this->actingAs($this->staff)->post(route('admin.bills.generate'), [
            'billing_month' => date('Y-m'),
        ])->assertStatus(403);

        // Finance mutations -> 403
        $this->actingAs($this->staff)->post(route('admin.expense.store'), [
            'category_id' => $category->id,
            'amount' => 200,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'description' => 'Test',
        ])->assertStatus(403);

        $this->actingAs($this->staff)->delete(route('admin.expense.destroy', $expense))->assertStatus(403);

        $this->actingAs($this->staff)->post(route('admin.income.store'), [
            'category_id' => $category->id,
            'amount' => 200,
            'income_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'description' => 'Test',
        ])->assertStatus(403);

        // Network control mutations -> 403
        $this->actingAs($this->staff)->post(route('admin.routers.reboot', $router))->assertStatus(403);
        $this->actingAs($this->staff)->post(route('admin.network.monitoring.disconnect'), [
            'router_id' => $router->id,
            'username' => 'test_user_03',
            'type' => 'pppoe',
        ])->assertStatus(403);

        // Settings and Staff mutations -> 403
        $this->actingAs($this->staff)->post(route('admin.staff.store'), [
            'name' => 'New Guy',
            'email' => 'newguy@test.com',
            'password' => 'secret123',
            'user_type' => 'staff',
        ])->assertStatus(403);

        $this->actingAs($this->staff)->delete(route('admin.staff.destroy', $this->plainStaff))->assertStatus(403);
    }
}
