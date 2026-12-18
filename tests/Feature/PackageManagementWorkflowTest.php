<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PackageChangeRequest;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\PPPoEService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class PackageManagementWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $unauthorizedStaff;

    protected User $customerUserA;

    protected Customer $customerA;

    protected User $customerUserB;

    protected Customer $customerB;

    protected Package $packageBasic;

    protected Package $packagePremium;

    protected Package $packageUltra;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'admin@rongdhonu.net')->first();

        // Create an unauthorized staff user (technician without packages.manage permission)
        $this->unauthorizedStaff = User::create([
            'name' => 'Field Tech',
            'email' => 'tech.field@rongdhonu.net',
            'phone' => '01799887766',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);
        $techRole = Role::where('slug', 'technician')->first();
        if ($techRole) {
            $this->unauthorizedStaff->roles()->attach($techRole->id);
        }

        $this->area = Area::first();

        // Test packages
        $this->packageBasic = Package::create([
            'name' => '10M Starter Fiber',
            'speed_mbps' => 10,
            'upload_speed_mbps' => 10,
            'price' => 500.00,
            'mikrotik_profile' => '10M-Profile',
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'description' => 'Entry-level home optical fiber',
            'is_active' => true,
        ]);

        $this->packagePremium = Package::create([
            'name' => '25M Streamer Plus',
            'speed_mbps' => 25,
            'upload_speed_mbps' => 25,
            'price' => 1000.00,
            'mikrotik_profile' => '25M-Profile',
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'description' => 'High speed HD streaming tier',
            'is_active' => true,
        ]);

        $this->packageUltra = Package::create([
            'name' => '50M Ultra Gamer',
            'speed_mbps' => 50,
            'upload_speed_mbps' => 50,
            'price' => 1800.00,
            'mikrotik_profile' => '50M-Profile',
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'description' => 'Low-latency gigabit peering',
            'is_active' => true,
        ]);

        // Customer A (Subscribed to Basic)
        $this->customerUserA = User::create([
            'name' => 'Subscriber Alpha',
            'email' => 'alpha@customer.test',
            'phone' => '01711001122',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customerA = Customer::create([
            'user_id' => $this->customerUserA->id,
            'customer_code' => 'RNG-7001',
            'full_name' => 'Subscriber Alpha',
            'phone' => '01711001122',
            'email' => 'alpha@customer.test',
            'area_id' => $this->area->id,
            'package_id' => $this->packageBasic->id,
            'monthly_bill' => 500.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'alpha_pppoe',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        // Customer B (Subscribed to Premium)
        $this->customerUserB = User::create([
            'name' => 'Subscriber Beta',
            'email' => 'beta@customer.test',
            'phone' => '01711001133',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customerB = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'RNG-7002',
            'full_name' => 'Subscriber Beta',
            'phone' => '01711001133',
            'email' => 'beta@customer.test',
            'area_id' => $this->area->id,
            'package_id' => $this->packagePremium->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'beta_pppoe',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);
    }

    /**
     * 1. Test Package CRUD Lifecycle & Audit Logging.
     */
    public function test_package_crud_lifecycle_and_audit_trail(): void
    {
        // 1. Index view
        $indexRes = $this->actingAs($this->superAdmin)->get(route('admin.packages.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('10M Starter Fiber');
        $indexRes->assertSee('25M Streamer Plus');

        // 2. Create package
        $createRes = $this->actingAs($this->superAdmin)->post(route('admin.packages.store'), [
            'name' => '100M Enterprise Dedicated',
            'speed_mbps' => 100,
            'upload_speed_mbps' => 100,
            'price' => 3500.00,
            'mikrotik_profile' => '100M-Enterprise',
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'description' => 'Dedicated symmetrical leased line',
            'is_active' => '1',
        ]);

        $createRes->assertRedirect(route('admin.packages.index'));
        $createRes->assertSessionHas('success');

        $created = Package::where('name', '100M Enterprise Dedicated')->first();
        $this->assertNotNull($created);
        $this->assertEquals(100, $created->speed_mbps);
        $this->assertEquals(3500.00, (float) $created->price);
        $this->assertEquals('100M-Enterprise', $created->mikrotik_profile);
        $this->assertTrue($created->is_active);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'package_created',
            'auditable_type' => Package::class,
            'auditable_id' => $created->id,
        ]);

        // 3. Show package view with assigned subscribers
        $showRes = $this->actingAs($this->superAdmin)->get(route('admin.packages.show', $this->packageBasic));
        $showRes->assertOk();
        $showRes->assertSee('10M Starter Fiber');
        $showRes->assertSee('Subscriber Alpha');
        $showRes->assertSee('10M-Profile');

        // 4. Update package
        $updateRes = $this->actingAs($this->superAdmin)->put(route('admin.packages.update', $created), [
            'name' => '100M Enterprise Dedicated Pro',
            'speed_mbps' => 120,
            'upload_speed_mbps' => 120,
            'price' => 3800.00,
            'mikrotik_profile' => '120M-Enterprise',
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'description' => 'Upgraded symmetrical enterprise link',
            'is_active' => '1',
        ]);

        $updateRes->assertRedirect(route('admin.packages.index'));
        $created->refresh();
        $this->assertEquals('100M Enterprise Dedicated Pro', $created->name);
        $this->assertEquals(120, $created->speed_mbps);
        $this->assertEquals(3800.00, (float) $created->price);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'package_updated',
            'auditable_type' => Package::class,
            'auditable_id' => $created->id,
        ]);

        // 5. Delete package safely when no customers are assigned
        $deleteRes = $this->actingAs($this->superAdmin)->delete(route('admin.packages.destroy', $created));
        $deleteRes->assertRedirect(route('admin.packages.index'));
        $deleteRes->assertSessionHas('success');

        $this->assertDatabaseMissing('packages', ['id' => $created->id]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'package_deleted',
        ]);
    }

    /**
     * 2. Test Package Validation Guards.
     */
    public function test_package_validation_guards(): void
    {
        // Negative price rejected
        $res = $this->actingAs($this->superAdmin)->post(route('admin.packages.store'), [
            'name' => 'Invalid Negative Plan',
            'speed_mbps' => 10,
            'price' => -500.00,
            'billing_type' => 'monthly',
            'validity_days' => 30,
        ]);
        $res->assertSessionHasErrors(['price']);

        // Speed zero or negative rejected
        $resSpeed = $this->actingAs($this->superAdmin)->post(route('admin.packages.store'), [
            'name' => 'Zero Speed Plan',
            'speed_mbps' => 0,
            'price' => 500.00,
            'billing_type' => 'monthly',
            'validity_days' => 30,
        ]);
        $resSpeed->assertSessionHasErrors(['speed_mbps']);

        // Duplicate name rejected
        $resDup = $this->actingAs($this->superAdmin)->post(route('admin.packages.store'), [
            'name' => '10M Starter Fiber', // Already exists
            'speed_mbps' => 10,
            'price' => 500.00,
            'billing_type' => 'monthly',
            'validity_days' => 30,
        ]);
        $resDup->assertSessionHasErrors(['name']);

        // Invalid billing type rejected
        $resType = $this->actingAs($this->superAdmin)->post(route('admin.packages.store'), [
            'name' => 'Weird Billing Plan',
            'speed_mbps' => 10,
            'price' => 500.00,
            'billing_type' => 'yearly_invalid',
            'validity_days' => 30,
        ]);
        $resType->assertSessionHasErrors(['billing_type']);
    }

    /**
     * 3. Test Unsafe Deletion Prevented When Customers Are Assigned.
     */
    public function test_package_deletion_safety_with_assigned_customers(): void
    {
        $this->assertEquals(1, $this->packageBasic->customers()->count());

        $res = $this->actingAs($this->superAdmin)->delete(route('admin.packages.destroy', $this->packageBasic));

        $res->assertSessionHas('error');
        $this->assertDatabaseHas('packages', ['id' => $this->packageBasic->id]);
    }

    /**
     * 4. Test Unsafe Deletion Prevented When Pending Change Requests Exist.
     */
    public function test_package_deletion_safety_with_pending_change_requests(): void
    {
        // Create an unassigned package
        $unusedPackage = Package::create([
            'name' => 'Special Promo Tier',
            'speed_mbps' => 35,
            'price' => 1100.00,
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'is_active' => true,
        ]);

        // Customer A creates a pending change request targeting this package
        PackageChangeRequest::create([
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->customerA->package_id,
            'requested_package_id' => $unusedPackage->id,
            'status' => 'pending',
        ]);

        // Attempt deletion of unusedPackage must be blocked
        $res = $this->actingAs($this->superAdmin)->delete(route('admin.packages.destroy', $unusedPackage));
        $res->assertSessionHas('error');
        $this->assertDatabaseHas('packages', ['id' => $unusedPackage->id]);
    }

    /**
     * 5. Test Customer Package Browsing & Change Request Submission.
     */
    public function test_customer_package_change_request_submission_and_duplicate_guard(): void
    {
        // 1. Customer A browses available plans
        $viewRes = $this->actingAs($this->customerUserA)->get(route('customer.packages.index'));
        $viewRes->assertOk();
        $viewRes->assertSee('10M Starter Fiber'); // Current plan
        $viewRes->assertSee('25M Streamer Plus'); // Available upgrade
        $viewRes->assertSee('50M Ultra Gamer');

        // 2. Submit upgrade request with customer notes
        $requestRes = $this->actingAs($this->customerUserA)->post(route('customer.packages.request'), [
            'requested_package_id' => $this->packagePremium->id,
            'notes' => 'Need faster speeds for online classes and zoom calls',
        ]);

        $requestRes->assertRedirect(route('customer.packages.index'));
        $requestRes->assertSessionHas('success');

        $req = PackageChangeRequest::where('customer_id', $this->customerA->id)->first();
        $this->assertNotNull($req);
        $this->assertEquals('pending', $req->status);
        $this->assertEquals($this->packageBasic->id, $req->current_package_id);
        $this->assertEquals($this->packagePremium->id, $req->requested_package_id);
        $this->assertEquals('Need faster speeds for online classes and zoom calls', $req->notes);

        // 3. Staff in-app notification delivered
        $this->assertDatabaseHas('system_notifications', [
            'type' => 'package',
            'title' => 'Package Change Request',
        ]);

        // 4. Duplicate pending request is blocked
        $dupRes = $this->actingAs($this->customerUserA)->post(route('customer.packages.request'), [
            'requested_package_id' => $this->packageUltra->id,
        ]);
        $dupRes->assertSessionHas('error');
        $this->assertEquals(1, PackageChangeRequest::where('customer_id', $this->customerA->id)->count());
    }

    /**
     * 6. Test Customer Cannot Request Current Package or Inactive Package.
     */
    public function test_customer_cannot_request_same_package_or_inactive_package(): void
    {
        // Customer A requests their own current package (10M Starter Fiber)
        $resSame = $this->actingAs($this->customerUserA)->post(route('customer.packages.request'), [
            'requested_package_id' => $this->packageBasic->id,
        ]);
        $resSame->assertSessionHas('error');

        // Inactive package
        $inactivePkg = Package::create([
            'name' => 'Deprecated Tier 2020',
            'speed_mbps' => 5,
            'price' => 300.00,
            'is_active' => false,
        ]);

        $resInactive = $this->actingAs($this->customerUserA)->post(route('customer.packages.request'), [
            'requested_package_id' => $inactivePkg->id,
        ]);
        $resInactive->assertSessionHasErrors(['requested_package_id']);
    }

    /**
     * 7. Test Customer Can Cancel Own Pending Request with Ownership Isolation.
     */
    public function test_customer_can_cancel_own_pending_request_with_ownership_isolation(): void
    {
        $changeReq = PackageChangeRequest::create([
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->customerA->package_id,
            'requested_package_id' => $this->packagePremium->id,
            'status' => 'pending',
            'notes' => 'Test cancellation',
        ]);

        // Customer B tries to cancel Customer A's request -> 403 Forbidden
        $unauthRes = $this->actingAs($this->customerUserB)->post(route('customer.packages.cancel', $changeReq));
        $unauthRes->assertForbidden();
        $this->assertEquals('pending', $changeReq->fresh()->status);

        // Customer A cancels their own request -> Success
        $authRes = $this->actingAs($this->customerUserA)->post(route('customer.packages.cancel', $changeReq));
        $authRes->assertRedirect(route('customer.packages.index'));
        $authRes->assertSessionHas('success');

        $this->assertEquals('cancelled', $changeReq->fresh()->status);
    }

    /**
     * 8. Test Admin Package Request Approval Updates Customer & Preserves Historical Invoices.
     */
    public function test_admin_package_request_approval_updates_customer_and_preserves_historical_invoices(): void
    {
        // 1. Existing finalized bill for previous month (2026-08, 500 BDT)
        $pastBill = Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-08'),
            'customer_id' => $this->customerA->id,
            'package_id' => $this->packageBasic->id,
            'billing_month' => '2026-08',
            'billing_date' => '2026-08-01',
            'due_date' => '2026-08-10',
            'current_bill' => 500.00,
            'payable_amount' => 500.00,
            'paid_amount' => 500.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        $changeReq = PackageChangeRequest::create([
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->packageBasic->id,
            'requested_package_id' => $this->packagePremium->id,
            'status' => 'pending',
            'notes' => 'Upgrade please',
        ]);

        // 2. Admin approves request
        $res = $this->actingAs($this->superAdmin)->post(route('admin.package-requests.approve', $changeReq), [
            'admin_notes' => 'Approved with standard tariff upgrade',
        ]);

        $res->assertRedirect(route('admin.package-requests.index'));
        $res->assertSessionHas('success');

        $changeReq->refresh();
        $this->assertEquals('approved', $changeReq->status);
        $this->assertEquals($this->superAdmin->id, $changeReq->reviewed_by);
        $this->assertNotNull($changeReq->reviewed_at);

        // 3. Customer's active package and monthly rate updated
        $this->customerA->refresh();
        $this->assertEquals($this->packagePremium->id, $this->customerA->package_id);
        $this->assertEquals(1000.00, (float) $this->customerA->effective_monthly_bill);

        // 4. Historical invoice integrity: pastBill is UNALTERED
        $pastBill->refresh();
        $this->assertEquals($this->packageBasic->id, $pastBill->package_id);
        $this->assertEquals(500.00, (float) $pastBill->current_bill);
        $this->assertEquals(500.00, (float) $pastBill->paid_amount);
        $this->assertEquals('paid', $pastBill->status);

        // 5. In-app notification delivered
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->customerUserA->id,
            'type' => 'package',
        ]);
    }

    /**
     * 9. Test Admin Package Request Approval With Live MikroTik Router.
     */
    public function test_admin_package_request_approval_with_live_mikrotik_router(): void
    {
        $router = Router::create([
            'name' => 'Core-Distribution-R1',
            'ip_address' => '10.50.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'online',
        ]);

        $this->customerA->update(['router_id' => $router->id]);

        $changeReq = PackageChangeRequest::create([
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->packageBasic->id,
            'requested_package_id' => $this->packageUltra->id,
            'status' => 'pending',
        ]);

        // Mock PPPoEService
        $mockPPPoE = Mockery::mock(PPPoEService::class);
        $mockPPPoE->shouldReceive('updateSecret')
            ->with(Mockery::type(Router::class), $this->customerA->pppoe_username, [
                'profile' => $this->packageUltra->mikrotik_profile,
            ])
            ->once()
            ->andReturn(['success' => true, 'message' => 'Profile updated']);

        $mockPPPoE->shouldReceive('disconnectSession')
            ->with(Mockery::type(Router::class), $this->customerA->pppoe_username)
            ->once()
            ->andReturn(['success' => true]);

        $this->app->instance(PPPoEService::class, $mockPPPoE);

        // Execute approval
        $res = $this->actingAs($this->superAdmin)->post(route('admin.package-requests.approve', $changeReq), [
            'admin_notes' => 'Ultra gamer plan approved',
        ]);

        $res->assertRedirect(route('admin.package-requests.index'));
        $res->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'sync_package_router',
            'auditable_type' => 'Customer',
            'auditable_id' => $this->customerA->id,
        ]);
    }

    /**
     * 10. Test Admin Package Request Approval With Offline or Unconfigured Router.
     */
    public function test_admin_package_request_approval_with_offline_or_unconfigured_router(): void
    {
        // Offline router
        $offlineRouter = Router::create([
            'name' => 'Offline-Edge-Router',
            'ip_address' => '10.60.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret',
            'status' => 'offline',
        ]);

        $this->customerB->update(['router_id' => $offlineRouter->id]);

        $changeReq = PackageChangeRequest::create([
            'customer_id' => $this->customerB->id,
            'current_package_id' => $this->packagePremium->id,
            'requested_package_id' => $this->packageUltra->id,
            'status' => 'pending',
        ]);

        // Execute approval
        $res = $this->actingAs($this->superAdmin)->post(route('admin.package-requests.approve', $changeReq), [
            'admin_notes' => 'Approved locally while router is offline',
        ]);

        $res->assertRedirect(route('admin.package-requests.index'));
        $res->assertSessionHas('success');

        // Local change succeeded
        $this->assertEquals($this->packageUltra->id, $this->customerB->fresh()->package_id);
        $this->assertEquals('approved', $changeReq->fresh()->status);

        // Audit log records router sync deferred
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'sync_package_router_failed',
            'auditable_type' => 'Customer',
            'auditable_id' => $this->customerB->id,
        ]);
    }

    /**
     * 11. Test Admin Package Request Rejection Requires Notes & Notifies Customer.
     */
    public function test_admin_package_request_rejection_requires_notes_and_notifies_customer(): void
    {
        $changeReq = PackageChangeRequest::create([
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->packageBasic->id,
            'requested_package_id' => $this->packageUltra->id,
            'status' => 'pending',
        ]);

        // Missing rejection notes fails validation
        $failRes = $this->actingAs($this->superAdmin)->post(route('admin.package-requests.reject', $changeReq), [
            'admin_notes' => '',
        ]);
        $failRes->assertSessionHasErrors(['admin_notes']);
        $this->assertEquals('pending', $changeReq->fresh()->status);

        // Valid rejection
        $okRes = $this->actingAs($this->superAdmin)->post(route('admin.package-requests.reject', $changeReq), [
            'admin_notes' => 'Due balance must be cleared prior to bandwidth upgrade',
        ]);

        $okRes->assertRedirect(route('admin.package-requests.index'));
        $okRes->assertSessionHas('success');

        $changeReq->refresh();
        $this->assertEquals('rejected', $changeReq->status);
        $this->assertEquals('Due balance must be cleared prior to bandwidth upgrade', $changeReq->admin_notes);
        $this->assertEquals($this->superAdmin->id, $changeReq->reviewed_by);

        // Customer's plan remains unchanged
        $this->assertEquals($this->packageBasic->id, $this->customerA->fresh()->package_id);

        // Customer receives notification
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->customerUserA->id,
            'type' => 'package',
        ]);
    }

    /**
     * 12. Test Prevent Duplicate Request Approval or Rejection.
     */
    public function test_prevent_duplicate_request_approval_or_rejection(): void
    {
        $approvedReq = PackageChangeRequest::create([
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->packageBasic->id,
            'requested_package_id' => $this->packagePremium->id,
            'status' => 'approved',
            'reviewed_by' => $this->superAdmin->id,
            'reviewed_at' => now(),
        ]);

        // Cannot approve again
        $reApproveRes = $this->actingAs($this->superAdmin)->post(route('admin.package-requests.approve', $approvedReq));
        $reApproveRes->assertSessionHas('error');

        // Cannot reject already approved
        $reRejectRes = $this->actingAs($this->superAdmin)->post(route('admin.package-requests.reject', $approvedReq), [
            'admin_notes' => 'Try to reject after approval',
        ]);
        $reRejectRes->assertSessionHas('error');
    }

    /**
     * 13. Test RBAC Package Management & Request Approval.
     */
    public function test_rbac_package_management_and_request_approvals(): void
    {
        $changeReq = PackageChangeRequest::create([
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->packageBasic->id,
            'requested_package_id' => $this->packagePremium->id,
            'status' => 'pending',
        ]);

        // Unauthorized technician without packages.manage permission
        // 1. Index packages
        $this->actingAs($this->unauthorizedStaff)->get(route('admin.packages.index'))->assertForbidden();

        // 2. Create package
        $this->actingAs($this->unauthorizedStaff)->post(route('admin.packages.store'), [
            'name' => 'Unauthorized Plan',
            'speed_mbps' => 20,
            'price' => 800.00,
        ])->assertForbidden();

        // 3. View package requests
        $this->actingAs($this->unauthorizedStaff)->get(route('admin.package-requests.index'))->assertForbidden();

        // 4. Approve package request
        $this->actingAs($this->unauthorizedStaff)->post(route('admin.package-requests.approve', $changeReq))->assertForbidden();

        // 5. Reject package request
        $this->actingAs($this->unauthorizedStaff)->post(route('admin.package-requests.reject', $changeReq), [
            'admin_notes' => 'Attempt by unauthorized staff',
        ])->assertForbidden();

        // 6. Customers cannot access admin routes
        $this->actingAs($this->customerUserA)->get(route('admin.packages.index'))->assertForbidden();
        $this->actingAs($this->customerUserA)->post(route('admin.package-requests.approve', $changeReq))->assertForbidden();
    }
}
