<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReply;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpdeskTroubleTicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $supportUser;

    protected User $accountantUser;

    protected User $techA;

    protected User $techB;

    protected User $customerUserA;

    protected Customer $customerA;

    protected User $customerUserB;

    protected Customer $customerB;

    protected Area $area;

    protected Package $package;

    protected ComplaintCategory $category;

    protected ComplaintCategory $category2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('local');

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $adminRole = Role::where('slug', 'admin')->first();
        $supportRole = Role::where('slug', 'support')->first();
        $accountantRole = Role::where('slug', 'accountant')->first();
        $techRole = Role::where('slug', 'technician')->first();

        // Admin User — user_type='admin' so role-based perms apply
        $this->adminUser = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin.boss@rongdhonu.net',
            'phone' => '01710000010',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($adminRole) {
            $this->adminUser->roles()->sync([$adminRole->id]);
        }

        // Support Staff User — user_type='admin' so tickets.manage role perm applies
        $this->supportUser = User::create([
            'name' => 'Support Sarah',
            'email' => 'support.sarah@rongdhonu.net',
            'phone' => '01710000020',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($supportRole) {
            $this->supportUser->roles()->sync([$supportRole->id]);
        }

        // Accountant User (No tickets.manage permission)
        $this->accountantUser = User::create([
            'name' => 'Accountant Aaron',
            'email' => 'accountant.aaron@rongdhonu.net',
            'phone' => '01710000030',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($accountantRole) {
            $this->accountantUser->roles()->sync([$accountantRole->id]);
        }

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur Core Area', 'code' => 'MIR-01']);
        $this->package = Package::first() ?? Package::create(['name' => 'Fiber 20M', 'price' => 800.00, 'speed_mbps' => 20]);
        $this->category = ComplaintCategory::first() ?? ComplaintCategory::create(['name' => 'Optical Fiber Break', 'slug' => 'optical-fiber-break', 'is_active' => true]);
        $this->category2 = ComplaintCategory::create(['name' => 'Billing Query', 'slug' => 'billing-query', 'is_active' => true]);

        // Technician A — user_type='admin' so technician role perms apply
        $this->techA = User::create([
            'name' => 'Technician Alex',
            'email' => 'tech.alex@rongdhonu.net',
            'phone' => '01710000001',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($techRole) {
            $this->techA->roles()->sync([$techRole->id]);
        }
        TechnicianProfile::create([
            'user_id' => $this->techA->id,
            'status' => 'on_duty',
            'area_id' => $this->area->id,
        ]);

        // Technician B — user_type='admin' so technician role perms apply
        $this->techB = User::create([
            'name' => 'Technician Bob',
            'email' => 'tech.bob@rongdhonu.net',
            'phone' => '01710000002',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($techRole) {
            $this->techB->roles()->sync([$techRole->id]);
        }
        TechnicianProfile::create([
            'user_id' => $this->techB->id,
            'status' => 'on_duty',
            'area_id' => $this->area->id,
        ]);

        // Customer A
        $this->customerUserA = User::create([
            'name' => 'Customer Alice',
            'email' => 'alice@test.local',
            'phone' => '01810000001',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        $this->customerA = Customer::create([
            'user_id' => $this->customerUserA->id,
            'customer_code' => 'RNG-7001',
            'full_name' => 'Customer Alice',
            'phone' => '01810000001',
            'email' => 'alice@test.local',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_rate' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'alice_isp',
            'pppoe_password' => 'secret123',
            'status' => 'active',
        ]);

        // Customer B
        $this->customerUserB = User::create([
            'name' => 'Customer Bobbie',
            'email' => 'bobbie@test.local',
            'phone' => '01810000002',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        $this->customerB = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'RNG-7002',
            'full_name' => 'Customer Bobbie',
            'phone' => '01810000002',
            'email' => 'bobbie@test.local',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_rate' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'bobbie_isp',
            'pppoe_password' => 'secret123',
            'status' => 'active',
        ]);
    }

    // =========================================================================
    // 1. RBAC AUTHORIZATION & ROUTE GUARDS
    // =========================================================================

    public function test_unauthorized_staff_cannot_access_ticket_routes(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Unauthorized Staff Test Ticket',
            'description' => 'Testing route protection',
            'status' => 'pending',
            'priority' => 'medium',
        ]);

        // Index
        $this->actingAs($this->accountantUser)->get(route('admin.tickets.index'))->assertForbidden();

        // Create form & Store
        $this->actingAs($this->accountantUser)->get(route('admin.tickets.create'))->assertForbidden();
        $this->actingAs($this->accountantUser)->post(route('admin.tickets.store'), [
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'priority' => 'low',
            'subject' => 'Illegal creation',
            'description' => 'Illegal desc',
        ])->assertForbidden();

        // Show, Edit, Update, Destroy
        $this->actingAs($this->accountantUser)->get(route('admin.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($this->accountantUser)->get(route('admin.tickets.edit', $ticket))->assertForbidden();
        $this->actingAs($this->accountantUser)->put(route('admin.tickets.update', $ticket), [
            'category_id' => $this->category->id,
            'priority' => 'high',
            'subject' => 'Hacked subject',
            'description' => 'Hacked desc',
        ])->assertForbidden();
        $this->actingAs($this->accountantUser)->delete(route('admin.tickets.destroy', $ticket))->assertForbidden();

        // Assign, Reply, Status
        $this->actingAs($this->accountantUser)->post(route('admin.tickets.assign', $ticket), [
            'technician_id' => $this->techA->id,
        ])->assertForbidden();
        $this->actingAs($this->accountantUser)->post(route('admin.tickets.reply', $ticket), [
            'message' => 'Should not be posted',
        ])->assertForbidden();
        $this->actingAs($this->accountantUser)->post(route('admin.tickets.status', $ticket), [
            'status' => 'closed',
        ])->assertForbidden();
    }

    public function test_customer_cannot_access_admin_ticket_routes(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Customer Access Guard Test',
            'description' => 'Testing customer lockout from admin portal',
            'status' => 'pending',
            'priority' => 'low',
        ]);

        $this->actingAs($this->customerUserA)->get(route('admin.tickets.index'))->assertForbidden();
        $this->actingAs($this->customerUserA)->get(route('admin.tickets.create'))->assertForbidden();
        $this->actingAs($this->customerUserA)->get(route('admin.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($this->customerUserA)->get(route('admin.tickets.edit', $ticket))->assertForbidden();
        $this->actingAs($this->customerUserA)->delete(route('admin.tickets.destroy', $ticket))->assertForbidden();
    }

    public function test_technician_cannot_access_create_edit_assign_or_delete_actions(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Technician Guarded Operations Test',
            'description' => 'Testing technicians cannot perform admin tasks',
            'status' => 'assigned',
            'technician_id' => $this->techA->id,
            'priority' => 'medium',
        ]);

        // Create
        $this->actingAs($this->techA)->get(route('admin.tickets.create'))->assertForbidden();
        $this->actingAs($this->techA)->post(route('admin.tickets.store'), [
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'priority' => 'medium',
            'subject' => 'Tech created',
            'description' => 'Tech desc',
        ])->assertForbidden();

        // Edit & Update
        $this->actingAs($this->techA)->get(route('admin.tickets.edit', $ticket))->assertForbidden();
        $this->actingAs($this->techA)->put(route('admin.tickets.update', $ticket), [
            'category_id' => $this->category->id,
            'priority' => 'urgent',
            'subject' => 'Tech modified',
            'description' => 'Tech desc updated',
        ])->assertForbidden();

        // Assign
        $this->actingAs($this->techA)->post(route('admin.tickets.assign', $ticket), [
            'technician_id' => $this->techB->id,
        ])->assertForbidden();

        // Delete
        $this->actingAs($this->techA)->delete(route('admin.tickets.destroy', $ticket))->assertForbidden();
    }

    public function test_technician_is_scoped_strictly_to_assigned_tickets(): void
    {
        $ticketA = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Assigned to Tech Alex',
            'description' => 'ONU optical drop',
            'status' => 'assigned',
            'technician_id' => $this->techA->id,
            'priority' => 'high',
        ]);

        $ticketB = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerB->id,
            'category_id' => $this->category->id,
            'subject' => 'Assigned to Tech Bob',
            'description' => 'Cat6 damaged',
            'status' => 'assigned',
            'technician_id' => $this->techB->id,
            'priority' => 'low',
        ]);

        $ticketUnassigned = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Unassigned Ticket',
            'description' => 'Pending assignment',
            'status' => 'pending',
            'priority' => 'medium',
        ]);

        // Tech A viewing index
        $indexResponse = $this->actingAs($this->techA)->get(route('admin.tickets.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee($ticketA->ticket_number);
        $indexResponse->assertDontSee($ticketB->ticket_number);
        $indexResponse->assertDontSee($ticketUnassigned->ticket_number);

        // Tech A viewing assigned ticket -> 200 OK
        $this->actingAs($this->techA)->get(route('admin.tickets.show', $ticketA))->assertOk();

        // Tech A viewing Tech B's ticket or Unassigned ticket -> 403 Forbidden
        $this->actingAs($this->techA)->get(route('admin.tickets.show', $ticketB))->assertForbidden();
        $this->actingAs($this->techA)->get(route('admin.tickets.show', $ticketUnassigned))->assertForbidden();

        // Tech A attempting reply or status change on Tech B's ticket -> 403 Forbidden
        $this->actingAs($this->techA)->post(route('admin.tickets.reply', $ticketB), ['message' => 'Sneaky'])->assertForbidden();
        $this->actingAs($this->techA)->post(route('admin.tickets.status', $ticketB), ['status' => 'in_progress'])->assertForbidden();
    }

    // =========================================================================
    // 2. ADMIN & SUPPORT TICKET OPERATIONS
    // =========================================================================

    public function test_admin_and_support_can_create_ticket_with_tkt_number_and_audit_log(): void
    {
        $response = $this->actingAs($this->supportUser)->post(route('admin.tickets.store'), [
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'priority' => 'urgent',
            'technician_id' => $this->techA->id,
            'subject' => 'Fiber Core Cut at Mirpur Sector 10',
            'description' => 'Main distribution cable damaged due to roadside excavation work.',
        ]);

        $response->assertRedirect();
        $ticket = Complaint::where('customer_id', $this->customerA->id)->latest()->first();
        $this->assertNotNull($ticket);
        $this->assertStringStartsWith('TKT-', $ticket->ticket_number);
        $this->assertEquals('assigned', $ticket->status);
        $this->assertEquals('urgent', $ticket->priority);
        $this->assertEquals($this->techA->id, $ticket->technician_id);

        // Verify audit log
        $this->assertTrue(
            AuditLog::where('event', 'complaint.created')
                ->where('auditable_id', $ticket->id)
                ->where('user_id', $this->supportUser->id)
                ->exists()
        );
    }

    public function test_ticket_creation_validation_errors(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('admin.tickets.store'), [
            'customer_id' => 999999, // Non-existent
            'category_id' => 999999, // Non-existent
            'priority' => 'invalid_priority',
            'subject' => '',
            'description' => '',
        ]);

        $response->assertSessionHasErrors(['customer_id', 'category_id', 'priority', 'subject', 'description']);
    }

    public function test_admin_and_support_can_view_edit_and_update_ticket_parameters(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Original Subject',
            'description' => 'Original Description',
            'status' => 'pending',
            'priority' => 'low',
        ]);

        // Support views edit form
        $editView = $this->actingAs($this->supportUser)->get(route('admin.tickets.edit', $ticket));
        $editView->assertOk();
        $editView->assertSee('Edit Support Ticket');
        $editView->assertSee($ticket->ticket_number);

        // Support updates parameters
        $updateRes = $this->actingAs($this->supportUser)->put(route('admin.tickets.update', $ticket), [
            'category_id' => $this->category2->id,
            'priority' => 'high',
            'subject' => 'Corrected Billing Dispute & Re-rate',
            'description' => 'Subscriber billed incorrectly for speed addon.',
        ]);

        $updateRes->assertRedirect(route('admin.tickets.show', $ticket));
        $ticket->refresh();

        $this->assertEquals($this->category2->id, $ticket->category_id);
        $this->assertEquals('high', $ticket->priority);
        $this->assertEquals('Corrected Billing Dispute & Re-rate', $ticket->subject);
        $this->assertEquals('Subscriber billed incorrectly for speed addon.', $ticket->description);

        // Verify audit log
        $this->assertTrue(
            AuditLog::where('event', 'complaint.updated')
                ->where('auditable_id', $ticket->id)
                ->where('user_id', $this->supportUser->id)
                ->exists()
        );
    }

    public function test_ticket_update_validation_errors(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Validation Target',
            'description' => 'Some description',
            'status' => 'pending',
            'priority' => 'medium',
        ]);

        $response = $this->actingAs($this->adminUser)->put(route('admin.tickets.update', $ticket), [
            'category_id' => 999999,
            'priority' => 'extreme_danger',
            'subject' => '',
            'description' => '',
        ]);

        $response->assertSessionHasErrors(['category_id', 'priority', 'subject', 'description']);
    }

    // =========================================================================
    // 3. SAFE DELETION GUARDS & ATTACHMENT PURGING
    // =========================================================================

    public function test_admin_cannot_delete_active_assigned_or_in_progress_tickets(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Active In Progress Ticket',
            'description' => 'Currently being repaired by technician',
            'status' => 'in_progress',
            'technician_id' => $this->techA->id,
            'priority' => 'high',
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('admin.tickets.destroy', $ticket));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Ticket must remain intact
        $this->assertNotNull(Complaint::find($ticket->id));

        // Test assigned status
        $ticket->update(['status' => 'assigned']);
        $this->actingAs($this->adminUser)->delete(route('admin.tickets.destroy', $ticket))->assertSessionHas('error');
        $this->assertNotNull(Complaint::find($ticket->id));

        // Test processing status
        $ticket->update(['status' => 'processing']);
        $this->actingAs($this->adminUser)->delete(route('admin.tickets.destroy', $ticket))->assertSessionHas('error');
        $this->assertNotNull(Complaint::find($ticket->id));
    }

    public function test_admin_can_safely_delete_closed_ticket_and_attachments_are_purged(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Closed Ticket For Safe Deletion',
            'description' => 'Fault was resolved and closed, ready for purging',
            'status' => 'closed',
            'priority' => 'low',
        ]);

        // Put simulated attachment file
        $ticketPath = "complaints/{$ticket->id}/diagnostic_log.txt";
        Storage::disk('local')->put($ticketPath, 'Diagnostic logs for ticket');
        $ticket->update(['attachment_path' => $ticketPath]);

        // Add a reply
        $reply = ComplaintReply::create([
            'complaint_id' => $ticket->id,
            'user_id' => $this->adminUser->id,
            'message' => 'Confirmed resolved and closed.',
        ]);

        $this->assertTrue(Storage::disk('local')->exists($ticketPath));

        $deleteRes = $this->actingAs($this->adminUser)->delete(route('admin.tickets.destroy', $ticket));
        $deleteRes->assertRedirect(route('admin.tickets.index'));
        $deleteRes->assertSessionHas('success');

        // Assert removed from DB
        $this->assertNull(Complaint::find($ticket->id));
        $this->assertNull(ComplaintReply::find($reply->id));

        // Assert local storage directory deleted
        $this->assertFalse(Storage::disk('local')->exists($ticketPath));

        // Verify audit log
        $this->assertTrue(
            AuditLog::where('event', 'complaint.deleted')
                ->where('auditable_id', $ticket->id)
                ->where('user_id', $this->adminUser->id)
                ->exists()
        );
    }

    public function test_admin_can_safely_delete_unassigned_pending_ticket(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Accidental duplicate ticket',
            'description' => 'User accidentally submitted duplicate',
            'status' => 'pending',
            'technician_id' => null,
            'priority' => 'low',
        ]);

        $deleteRes = $this->actingAs($this->adminUser)->delete(route('admin.tickets.destroy', $ticket));
        $deleteRes->assertRedirect(route('admin.tickets.index'));
        $deleteRes->assertSessionHas('success');

        $this->assertNull(Complaint::find($ticket->id));
    }

    // =========================================================================
    // 4. ATTACHMENT DOWNLOAD AUTHORIZATION & ISOLATION
    // =========================================================================

    public function test_attachment_download_authorization_and_isolation(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Attachment Authorization Test',
            'description' => 'Testing file security',
            'status' => 'assigned',
            'technician_id' => $this->techA->id,
            'priority' => 'medium',
        ]);

        $filePath = "complaints/{$ticket->id}/speedtest.png";
        Storage::disk('local')->put($filePath, 'binary-image-data');

        $reply = ComplaintReply::create([
            'complaint_id' => $ticket->id,
            'user_id' => $this->customerUserA->id,
            'message' => 'Here is the screenshot',
            'attachment_path' => $filePath,
            'attachment_name' => 'speedtest.png',
            'is_internal' => false,
        ]);

        // 1. Ticket Owner (Customer A) can download
        $this->actingAs($this->customerUserA)->get(route('customer.tickets.attachment', $reply))->assertOk();

        // 2. Another Customer (Customer B) CANNOT download
        $this->actingAs($this->customerUserB)->get(route('customer.tickets.attachment', $reply))->assertForbidden();

        // 3. Admin can download
        $this->actingAs($this->adminUser)->get(route('admin.tickets.attachment', $reply))->assertOk();

        // 4. Assigned Technician (Tech A) can download
        $this->actingAs($this->techA)->get(route('admin.tickets.attachment', $reply))->assertOk();

        // 5. Unassigned Technician (Tech B) CANNOT download
        $this->actingAs($this->techB)->get(route('admin.tickets.attachment', $reply))->assertForbidden();

        // 6. Unauthorized Staff (Accountant) CANNOT download
        $this->actingAs($this->accountantUser)->get(route('admin.tickets.attachment', $reply))->assertForbidden();
    }

    // =========================================================================
    // 5. SLA LIFECYCLE & REOPENING
    // =========================================================================

    public function test_sla_lifecycle_pending_to_assigned_to_in_progress_to_resolved_to_closed(): void
    {
        // 1. Initial pending ticket
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Full SLA Lifecycle Test',
            'description' => 'Testing status flow',
            'status' => 'pending',
            'priority' => 'high',
        ]);
        $this->assertEquals('pending', $ticket->status);

        // 2. Assign technician
        $assignRes = $this->actingAs($this->supportUser)->post(route('admin.tickets.assign', $ticket), [
            'technician_id' => $this->techA->id,
        ]);
        $assignRes->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('assigned', $ticket->status);
        $this->assertEquals($this->techA->id, $ticket->technician_id);

        // 3. Technician updates status to in_progress
        $progressRes = $this->actingAs($this->techA)->post(route('admin.tickets.status', $ticket), [
            'status' => 'in_progress',
        ]);
        $progressRes->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('in_progress', $ticket->status);

        // 4. Technician resolves ticket with notes
        $resolveRes = $this->actingAs($this->techA)->post(route('admin.tickets.status', $ticket), [
            'status' => 'resolved',
            'resolution_notes' => 'Optical splice completed and laser power verified at -18 dBm.',
        ]);
        $resolveRes->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('resolved', $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertStringContainsString('Optical splice completed', $ticket->resolution_notes);

        // 5. Admin closes ticket
        $closeRes = $this->actingAs($this->adminUser)->post(route('admin.tickets.status', $ticket), [
            'status' => 'closed',
        ]);
        $closeRes->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('closed', $ticket->status);
        $this->assertNotNull($ticket->closed_at);
    }

    public function test_customer_can_reopen_resolved_ticket(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Resolved But Still Broken',
            'description' => 'Issue was marked resolved prematurely',
            'status' => 'resolved',
            'priority' => 'medium',
            'resolved_at' => now(),
        ]);

        $response = $this->actingAs($this->customerUserA)->post(route('customer.tickets.reopen', $ticket), [
            'reason' => 'Line is still dropping packets after 5 minutes.',
        ]);

        $response->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('reopened', $ticket->status);
    }

    public function test_admin_can_reopen_closed_ticket(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Closed Ticket Reopened by Admin',
            'description' => 'Admin reopening ticket',
            'status' => 'closed',
            'priority' => 'medium',
            'closed_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.tickets.status', $ticket), [
            'status' => 'reopened',
        ]);

        $response->assertRedirect();
        $ticket->refresh();
        $this->assertEquals('reopened', $ticket->status);
    }
}
