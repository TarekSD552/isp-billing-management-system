<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReply;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Installation;
use App\Models\Package;
use App\Models\Role;
use App\Models\SystemNotification;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComplaintsSupportTechnicianWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $techA;

    protected User $techB;

    protected User $customerUserA;

    protected Customer $customerA;

    protected User $customerUserB;

    protected Customer $customerB;

    protected Area $area;

    protected Package $package;

    protected ComplaintCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur Core Area', 'code' => 'MIR-01']);
        $this->package = Package::first() ?? Package::create(['name' => 'Fiber 20M', 'price' => 800.00, 'speed_mbps' => 20]);
        $this->category = ComplaintCategory::first() ?? ComplaintCategory::create(['name' => 'Speed Issue', 'slug' => 'speed-issue', 'is_active' => true]);

        // Tech Role
        $techRole = Role::where('slug', 'technician')->first();

        // Technician A
        $this->techA = User::create([
            'name' => 'Technician Alex',
            'email' => 'tech.alex@rongdhonu.net',
            'phone' => '01710000001',
            'user_type' => 'staff',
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

        // Technician B
        $this->techB = User::create([
            'name' => 'Technician Bob',
            'email' => 'tech.bob@rongdhonu.net',
            'phone' => '01710000002',
            'user_type' => 'staff',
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
            'customer_code' => 'RNG-6001',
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
            'customer_code' => 'RNG-6002',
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
    // 1. COMPLAINTS & SUPPORT WORKFLOW
    // =========================================================================

    public function test_customer_can_create_complaint_and_ticket_number_is_generated(): void
    {
        $response = $this->actingAs($this->customerUserA)->post(route('customer.tickets.store'), [
            'category_id' => $this->category->id,
            'subject' => 'Router red optical light blinking',
            'description' => 'The LOS light turned red around 10 AM, zero connection.',
            'priority' => 'high',
        ]);

        $response->assertRedirect();
        $ticket = Complaint::where('customer_id', $this->customerA->id)->first();
        $this->assertNotNull($ticket);
        $this->assertStringStartsWith('TKT-', $ticket->ticket_number);
        $this->assertEquals('pending', $ticket->status);
        $this->assertEquals('high', $ticket->priority);
        $this->assertEquals('Router red optical light blinking', $ticket->subject);

        // Verify audit log
        $this->assertTrue(AuditLog::where('event', 'complaint.created')->where('auditable_id', $ticket->id)->exists());
    }

    public function test_complaint_validation_errors_handled_safely(): void
    {
        $response = $this->actingAs($this->customerUserA)->post(route('customer.tickets.store'), [
            'category_id' => 999999, // Non-existent
            'subject' => '',
            'description' => '',
        ]);

        $response->assertSessionHasErrors(['category_id', 'subject', 'description']);
        $this->assertEquals(0, Complaint::where('customer_id', $this->customerA->id)->count());
    }

    public function test_admin_and_customer_can_reply_to_complaint(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Intermittent dropouts',
            'description' => 'Connection drops every 15 minutes',
            'status' => 'pending',
            'priority' => 'medium',
        ]);

        // 1. Admin replies
        $adminRes = $this->actingAs($this->superAdmin)->post(route('admin.tickets.reply', $ticket), [
            'message' => 'We are checking the distribution switch.',
        ]);
        $adminRes->assertRedirect();

        // Status updates to processing
        $this->assertEquals('processing', $ticket->fresh()->status);
        $this->assertEquals(1, $ticket->replies()->count());

        // 2. Customer replies back
        $custRes = $this->actingAs($this->customerUserA)->post(route('customer.tickets.reply', $ticket), [
            'message' => 'Thank you, now it seems more stable.',
        ]);
        $custRes->assertRedirect();
        $this->assertEquals(2, $ticket->replies()->count());
    }

    public function test_internal_replies_hidden_from_customer(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Packet loss',
            'description' => 'High latency during evening',
            'status' => 'processing',
        ]);

        ComplaintReply::create([
            'complaint_id' => $ticket->id,
            'user_id' => $this->superAdmin->id,
            'message' => 'Customer reply: We are investigating.',
            'is_internal' => false,
        ]);

        ComplaintReply::create([
            'complaint_id' => $ticket->id,
            'user_id' => $this->superAdmin->id,
            'message' => 'SECRET_STAFF_NOTE: SFP transceiver on OLT port 2 is overheating.',
            'is_internal' => true,
        ]);

        // Customer view cannot see internal note
        $custView = $this->actingAs($this->customerUserA)->get(route('customer.tickets.show', $ticket));
        $custView->assertOk();
        $custView->assertSee('Customer reply: We are investigating.');
        $custView->assertDontSee('SECRET_STAFF_NOTE');

        // Admin view can see internal note
        $adminView = $this->actingAs($this->superAdmin)->get(route('admin.tickets.show', $ticket));
        $adminView->assertOk();
        $adminView->assertSee('SECRET_STAFF_NOTE');
    }

    public function test_customer_cannot_view_or_reply_to_another_customers_complaint(): void
    {
        $ticketB = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerB->id,
            'category_id' => $this->category->id,
            'subject' => 'Bobbie Private Outage',
            'description' => 'Office connection is down',
            'status' => 'pending',
        ]);

        // Customer A attempts to view Customer B's ticket
        $viewRes = $this->actingAs($this->customerUserA)->get(route('customer.tickets.show', $ticketB));
        $viewRes->assertStatus(403);

        // Customer A attempts to reply to Customer B's ticket
        $replyRes = $this->actingAs($this->customerUserA)->post(route('customer.tickets.reply', $ticketB), [
            'message' => 'Malicious spoof attempt',
        ]);
        $replyRes->assertStatus(403);
    }

    public function test_customer_can_reopen_resolved_complaint(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Wi-Fi disconnects',
            'description' => 'Signals dropping',
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        $response = $this->actingAs($this->customerUserA)->post(route('customer.tickets.reopen', $ticket), [
            'reason' => 'The issue occurred again this evening.',
        ]);

        $response->assertRedirect();
        $this->assertEquals('reopened', $ticket->fresh()->status);
        $this->assertTrue($ticket->replies()->where('message', 'like', '%reopened%')->exists());
    }

    public function test_admin_can_assign_technician_to_complaint(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Fiber cable snapped',
            'description' => 'Construction damaged fiber cable outside house',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.tickets.assign', $ticket), [
            'technician_id' => $this->techA->id,
        ]);

        $response->assertRedirect();
        $this->assertEquals($this->techA->id, $ticket->fresh()->technician_id);
        $this->assertEquals('assigned', $ticket->fresh()->status);

        // Notification delivered to technician
        $this->assertTrue(
            SystemNotification::where('user_id', $this->techA->id)
                ->where('title', 'Ticket Assigned to You')
                ->exists()
        );
    }

    public function test_cannot_assign_inactive_technician_to_complaint(): void
    {
        $this->techB->update(['status' => 'inactive']);

        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'category_id' => $this->category->id,
            'subject' => 'Slow speeds',
            'description' => 'Ping 150ms',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.tickets.assign', $ticket), [
            'technician_id' => $this->techB->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertNull($ticket->fresh()->technician_id);
    }

    public function test_technician_can_only_view_and_reply_to_assigned_complaints(): void
    {
        $ticketForA = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'subject' => 'For Tech Alex',
            'description' => 'Check optical power at DP box',
            'status' => 'assigned',
        ]);

        $ticketForB = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerB->id,
            'technician_id' => $this->techB->id,
            'subject' => 'For Tech Bob',
            'description' => 'ONU splice required',
            'status' => 'assigned',
        ]);

        // Tech A can view Ticket A
        $resA = $this->actingAs($this->techA)->get(route('admin.tickets.show', $ticketForA));
        $resA->assertOk();

        // Tech A cannot view Ticket B
        $resB = $this->actingAs($this->techA)->get(route('admin.tickets.show', $ticketForB));
        $resB->assertStatus(403);

        // Tech A can reply to Ticket A
        $replyA = $this->actingAs($this->techA)->post(route('admin.tickets.reply', $ticketForA), [
            'message' => 'Optical signal measured at -19 dBm, normal.',
        ]);
        $replyA->assertRedirect();

        // Tech A cannot reply to Ticket B
        $replyB = $this->actingAs($this->techA)->post(route('admin.tickets.reply', $ticketForB), [
            'message' => 'Unauthorized reply attempt',
        ]);
        $replyB->assertStatus(403);
    }

    public function test_technician_cannot_assign_complaints(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'subject' => 'Reassignment attempt test',
            'description' => 'Test',
            'status' => 'assigned',
        ]);

        // Tech A tries to reassign to Tech B
        $response = $this->actingAs($this->techA)->post(route('admin.tickets.assign', $ticket), [
            'technician_id' => $this->techB->id,
        ]);

        $response->assertStatus(403);
        $this->assertEquals($this->techA->id, $ticket->fresh()->technician_id);
    }

    // =========================================================================
    // 2. TECHNICIAN MANAGEMENT WORKFLOW
    // =========================================================================

    public function test_admin_can_add_edit_and_deactivate_technician(): void
    {
        // 1. Create technician
        $response = $this->actingAs($this->superAdmin)->post(route('admin.technicians.store'), [
            'name' => 'Technician Charlie',
            'email' => 'charlie@rongdhonu.net',
            'phone' => '01710000003',
            'password' => 'secret123',
            'address' => 'Sector 7, Uttara',
            'area_id' => $this->area->id,
            'status' => 'active',
            'notes' => 'Senior fiber splicer',
        ]);

        $response->assertRedirect();
        $tech = User::where('email', 'charlie@rongdhonu.net')->first();
        $this->assertNotNull($tech);
        $this->assertEquals('staff', $tech->user_type);
        $this->assertTrue($tech->isTechnician());
        $this->assertEquals('Sector 7, Uttara', $tech->technicianProfile->address);

        // 2. Update technician
        $updateRes = $this->actingAs($this->superAdmin)->put(route('admin.technicians.update', $tech), [
            'name' => 'Technician Charlie Updated',
            'email' => 'charlie@rongdhonu.net',
            'phone' => '01710000099',
            'status' => 'on_duty',
            'area_id' => $this->area->id,
        ]);
        $updateRes->assertRedirect();
        $this->assertEquals('Technician Charlie Updated', $tech->fresh()->name);
        $this->assertEquals('on_duty', $tech->fresh()->technicianProfile->status);

        // 3. Deactivate technician (Safe deactivation preserving references)
        $deactRes = $this->actingAs($this->superAdmin)->delete(route('admin.technicians.destroy', $tech));
        $deactRes->assertRedirect();
        $this->assertEquals('inactive', $tech->fresh()->status);
        $this->assertEquals('inactive', $tech->fresh()->technicianProfile->status);
        $this->assertDatabaseHas('users', ['id' => $tech->id]); // Record still exists in database
    }

    public function test_technician_cannot_manage_other_technicians(): void
    {
        // Tech A attempts to access technician management index
        $indexRes = $this->actingAs($this->techA)->get(route('admin.technicians.index'));
        $indexRes->assertStatus(403);

        // Tech A attempts to create a new technician
        $createRes = $this->actingAs($this->techA)->get(route('admin.technicians.create'));
        $createRes->assertStatus(403);

        $storeRes = $this->actingAs($this->techA)->post(route('admin.technicians.store'), [
            'name' => 'Unauthorized Tech',
            'email' => 'hacker@test.local',
            'phone' => '01900000000',
            'password' => 'secret123',
            'status' => 'active',
        ]);
        $storeRes->assertStatus(403);

        // Tech A attempts to deactivate Tech B
        $delRes = $this->actingAs($this->techA)->delete(route('admin.technicians.destroy', $this->techB));
        $delRes->assertStatus(403);

        // Tech A attempts to view Tech B's dashboard
        $showRes = $this->actingAs($this->techA)->get(route('admin.technicians.show', $this->techB));
        $showRes->assertStatus(403);
    }

    public function test_technician_can_view_own_dashboard_workload(): void
    {
        // Create an assigned complaint and installation for Tech A
        Installation::create([
            'installation_code' => Installation::generateCode(),
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'assigned',
        ]);

        Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'subject' => 'Workload ticket',
            'description' => 'Workload test',
            'status' => 'assigned',
        ]);

        // Tech A views their own profile
        $response = $this->actingAs($this->techA)->get(route('admin.technicians.show', $this->techA));
        $response->assertOk();
        $response->assertSee('Workload ticket');
    }

    // =========================================================================
    // 3. INSTALLATION MANAGEMENT WORKFLOW
    // =========================================================================

    public function test_admin_can_create_and_assign_installation(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.installations.store'), [
            'customer_id' => $this->customerA->id,
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'technician_id' => $this->techA->id,
            'scheduled_date' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'installation_charge' => 1500.00,
            'notes' => 'Customer requested 50m drop cable.',
        ]);

        $response->assertRedirect();
        $installation = Installation::where('customer_id', $this->customerA->id)->first();
        $this->assertNotNull($installation);
        $this->assertStringStartsWith('INST-', $installation->installation_code);
        $this->assertEquals('assigned', $installation->status);
        $this->assertEquals(1500.00, (float) $installation->installation_charge);

        // Verify notification sent to technician
        $this->assertTrue(
            SystemNotification::where('user_id', $this->techA->id)
                ->where('title', 'New Installation Assigned')
                ->exists()
        );
    }

    public function test_cannot_assign_inactive_technician_to_installation(): void
    {
        $this->techB->update(['status' => 'inactive']);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.installations.store'), [
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techB->id,
            'installation_charge' => 1000.00,
        ]);

        // Exception caught or redirection with error
        $this->assertEquals(0, Installation::where('customer_id', $this->customerA->id)->count());
    }

    public function test_installation_status_transition_rules_and_financial_income_recording(): void
    {
        $installation = Installation::create([
            'installation_code' => Installation::generateCode(),
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'installation_charge' => 1200.00,
            'status' => 'assigned',
        ]);

        // Step 1: Transition Assigned -> In Progress
        $inProgressRes = $this->actingAs($this->superAdmin)->post(route('admin.installations.status', $installation), [
            'status' => 'in_progress',
        ]);
        $inProgressRes->assertRedirect();
        $this->assertEquals('in_progress', $installation->fresh()->status);

        // Step 2: Transition In Progress -> Completed with fee collected
        $completeRes = $this->actingAs($this->superAdmin)->post(route('admin.installations.status', $installation), [
            'status' => 'completed',
            'is_charge_collected' => 1,
            'materials_used' => '1 ONU, 85m Drop Cable, 2 Fast Connectors',
        ]);
        $completeRes->assertRedirect();
        $this->assertEquals('completed', $installation->fresh()->status);
        $this->assertNotNull($installation->fresh()->completion_date);

        // Financial ledger verification: FinancialTransaction auto-recorded
        $incomeTxn = FinancialTransaction::where('reference', "INST-{$installation->id}")->first();
        $this->assertNotNull($incomeTxn);
        $this->assertEquals('income', $incomeTxn->type);
        $this->assertEquals(1200.00, (float) $incomeTxn->amount);

        // Terminal state: Cannot transition from completed to any other status
        $jumpRes = $this->actingAs($this->superAdmin)->post(route('admin.installations.status', $installation), [
            'status' => 'pending',
        ]);
        $this->assertEquals('completed', $installation->fresh()->status);
    }

    public function test_technician_can_update_status_of_assigned_installation_only(): void
    {
        $instForA = Installation::create([
            'installation_code' => Installation::generateCode(),
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'assigned',
        ]);

        $instForB = Installation::create([
            'installation_code' => Installation::generateCode(),
            'customer_id' => $this->customerB->id,
            'technician_id' => $this->techB->id,
            'status' => 'assigned',
        ]);

        // Tech A can view and update their own installation
        $viewA = $this->actingAs($this->techA)->get(route('admin.installations.show', $instForA));
        $viewA->assertOk();

        $updateStatusA = $this->actingAs($this->techA)->post(route('admin.installations.status', $instForA), [
            'status' => 'in_progress',
        ]);
        $updateStatusA->assertRedirect();
        $this->assertEquals('in_progress', $instForA->fresh()->status);

        // Tech A cannot view or update Tech B's installation
        $viewB = $this->actingAs($this->techA)->get(route('admin.installations.show', $instForB));
        $viewB->assertStatus(403);

        $updateStatusB = $this->actingAs($this->techA)->post(route('admin.installations.status', $instForB), [
            'status' => 'in_progress',
        ]);
        $updateStatusB->assertStatus(403);
    }

    public function test_technician_cannot_edit_or_delete_installation_orders(): void
    {
        $installation = Installation::create([
            'installation_code' => Installation::generateCode(),
            'customer_id' => $this->customerA->id,
            'technician_id' => $this->techA->id,
            'status' => 'assigned',
        ]);

        // Tech A cannot open edit page
        $editRes = $this->actingAs($this->techA)->get(route('admin.installations.edit', $installation));
        $editRes->assertStatus(403);

        // Tech A cannot perform PUT update
        $updateRes = $this->actingAs($this->techA)->put(route('admin.installations.update', $installation), [
            'installation_charge' => 0.00,
        ]);
        $updateRes->assertStatus(403);

        // Tech A cannot delete installation
        $delRes = $this->actingAs($this->techA)->delete(route('admin.installations.destroy', $installation));
        $delRes->assertStatus(403);
        $this->assertDatabaseHas('installations', ['id' => $installation->id]);
    }
}
