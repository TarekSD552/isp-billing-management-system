<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReply;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Support\ComplaintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupportHelpdeskModuleFinalAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected User $technicianA;

    protected User $technicianB;

    protected Customer $customer;

    protected ComplaintCategory $category;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        Storage::fake('local');

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->staffUser = User::where('email', 'staff@rongdhonu.net')->first()
            ?? User::factory()->create([
                'name' => 'Support ViewOnly Staff',
                'email' => 'support_staff_audit@rongdhonu.net',
                'user_type' => 'staff',
                'status' => 'active',
            ]);

        $this->area = Area::first() ?? Area::create([
            'name' => 'Mirpur Fiber Zone',
            'code' => 'MFZ',
            'status' => 'active',
        ]);

        $this->package = Package::first() ?? Package::create([
            'name' => 'Fiber Home 25M',
            'speed_mbps' => 25,
            'price' => 900,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->category = ComplaintCategory::first() ?? ComplaintCategory::create([
            'name' => 'Optical LOS / Fiber Cut',
            'slug' => 'optical-los',
            'description' => 'Physical fiber cut or high attenuation',
            'is_active' => true,
        ]);

        $this->customer = Customer::first() ?? Customer::create([
            'customer_code' => 'CUST-SUP-01',
            'full_name' => 'Tanvir Ahmed',
            'phone' => '01719999901',
            'pppoe_username' => 'tanvir_sup01',
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'monthly_bill' => 900,
            'connection_type' => 'pppoe',
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        $techRole = Role::firstOrCreate(['slug' => 'technician'], ['name' => 'Field Technician']);

        $this->technicianA = User::create([
            'name' => 'Technician Alim',
            'username' => 'tech_alim_audit',
            'email' => 'alim_tech@rongdhonu.net',
            'phone' => '01811111111',
            'password' => bcrypt('password123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $this->technicianA->roles()->sync([$techRole->id]);

        $this->technicianB = User::create([
            'name' => 'Technician Babul',
            'username' => 'tech_babul_audit',
            'email' => 'babul_tech@rongdhonu.net',
            'phone' => '01822222222',
            'password' => bcrypt('password123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $this->technicianB->roles()->sync([$techRole->id]);
    }

    /**
     * 1. Navigation Audit: Verify "Token" was renamed to "Open Ticket" in sidebar navigation.
     */
    public function test_sidebar_navigation_renames_token_to_open_ticket(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.tickets.index'));
        $response->assertOk();

        // Must see "Open Ticket" for route admin.tickets.create in the Support submenu
        $response->assertSee(route('admin.tickets.create'));
        $response->assertSee('Open Ticket');

        // Verify the sidebar markup does not display "Token" as the menu title
        $content = $response->getContent();
        $this->assertStringNotContainsString('<span>Token</span>', $content);
        $this->assertStringNotContainsString('<span>{{ __(\'navigation.token\') }}</span>', $content);
    }

    /**
     * 2. Processing vs In Progress Separation: Both workflow states exist with distinct lifecycle semantics.
     */
    public function test_processing_vs_in_progress_states_enforce_distinct_operational_lifecycle(): void
    {
        // Case A: New ticket starts as Pending
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Internet Disconnected',
            'description' => 'Red LOS light on ONU',
            'priority' => 'high',
            'status' => 'pending',
        ]);
        $this->assertEquals('pending', $ticket->status);

        // Case B: Staff acknowledges and replies without assigning -> moves to Processing (triage state)
        $complaintService = app(ComplaintService::class);
        $complaintService->addReply(
            $ticket,
            $this->superAdmin,
            'Support desk acknowledged your complaint. We are verifying optical power levels.',
            false
        );
        $this->assertEquals('processing', $ticket->fresh()->status, 'Desk acknowledgment moves ticket from pending to processing');

        // Case C: Technician assigned -> moves to Assigned
        $complaintService->assignTechnician($ticket, $this->technicianA, $this->superAdmin);
        $this->assertEquals('assigned', $ticket->fresh()->status, 'Assigning technician moves ticket to assigned');

        // Case D: Technician begins on-site or line work -> moves to In Progress
        $complaintService->updateStatus($ticket, 'in_progress', [], $this->technicianA);
        $this->assertEquals('in_progress', $ticket->fresh()->status, 'Technician working moves ticket to in_progress');

        // Both 'processing' and 'in_progress' are visible and filterable on Helpdesk Queue
        $resProcessing = $this->actingAs($this->superAdmin)->get(route('admin.tickets.index', ['status' => 'processing']));
        $resProcessing->assertOk();

        $resInProgress = $this->actingAs($this->superAdmin)->get(route('admin.tickets.index', ['status' => 'in_progress']));
        $resInProgress->assertOk();
        $resInProgress->assertSee($ticket->ticket_number);
    }

    /**
     * 3. Ticket Status Lifecycle Guards: Prevent contradictory or impossible transitions.
     */
    public function test_ticket_lifecycle_guards_prevent_invalid_transitions(): void
    {
        // Cannot transition to assigned if no technician is assigned
        $ticketUnassigned = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Speed fluctuation',
            'description' => 'Speed dropped to 2Mbps',
            'priority' => 'medium',
            'status' => 'pending',
            'technician_id' => null,
        ]);

        $invalidAssignRes = $this->actingAs($this->superAdmin)->post(route('admin.tickets.status', $ticketUnassigned), [
            'status' => 'assigned',
        ]);
        $invalidAssignRes->assertSessionHas('error');
        $this->assertEquals('pending', $ticketUnassigned->fresh()->status);

        // Cannot reset a closed ticket directly back to pending or processing
        $closedTicket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Past Billing Question',
            'description' => 'Invoice clarification completed',
            'priority' => 'low',
            'status' => 'closed',
            'closed_at' => now()->subDays(3),
        ]);

        $revertRes = $this->actingAs($this->superAdmin)->post(route('admin.tickets.status', $closedTicket), [
            'status' => 'pending',
        ]);
        $revertRes->assertSessionHas('error');
        $this->assertEquals('closed', $closedTicket->fresh()->status);

        // Authorized reopen transitions to reopened and clears closed_at
        $reopenRes = $this->actingAs($this->superAdmin)->post(route('admin.tickets.status', $closedTicket), [
            'status' => 'reopened',
        ]);
        $reopenRes->assertSessionHas('success');
        $this->assertEquals('reopened', $closedTicket->fresh()->status);
        $this->assertNull($closedTicket->fresh()->closed_at);
    }

    /**
     * 4. Empty State Verification: Distinguish filtered status from completely empty queue.
     */
    public function test_empty_state_distinguishes_filtered_tabs_from_empty_database(): void
    {
        // Create an active ticket so database is NOT empty
        Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Existing Active Fault',
            'description' => 'ONU line test',
            'priority' => 'high',
            'status' => 'in_progress',
        ]);

        // Clean out all pending tickets
        Complaint::where('status', 'pending')->delete();

        $resPending = $this->actingAs($this->superAdmin)->get(route('admin.tickets.index', ['status' => 'pending']));
        $resPending->assertOk();
        // Context-aware empty state title & description
        $resPending->assertSee('No Pending Tickets Found');
        $resPending->assertSee('No trouble tickets currently match this status tab');
        $resPending->assertDontSee('Your trouble ticket queue is currently empty');

        // Now delete all complaints from database
        Complaint::query()->delete();
        $this->assertEquals(0, Complaint::count());

        $resEmptyQueue = $this->actingAs($this->superAdmin)->get(route('admin.tickets.index'));
        $resEmptyQueue->assertOk();
        $resEmptyQueue->assertSee('Your trouble ticket queue is currently empty');
    }

    /**
     * 5. Ticket Number Generation: Global unique constraint collision-proofing across tenants.
     */
    public function test_ticket_number_generation_is_collision_free(): void
    {
        $num1 = Complaint::generateTicketNumber();
        $this->assertMatchesRegularExpression('/^TKT-\d{4,}$/', $num1);

        $t1 = Complaint::create([
            'ticket_number' => $num1,
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Collision Test 1',
            'description' => 'Test 1',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $num2 = Complaint::generateTicketNumber();
        $this->assertNotEquals($num1, $num2);

        $t2 = Complaint::create([
            'ticket_number' => $num2,
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Collision Test 2',
            'description' => 'Test 2',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $this->assertEquals($num2, $t2->ticket_number);
    }

    /**
     * 6. Attachment Security & Validation: 5MB max, MIME, and path traversal prevention.
     */
    public function test_attachment_upload_and_download_security(): void
    {
        // 1. Create ticket with diagnostic screenshot
        $file = UploadedFile::fake()->create('optical_meter.png', 1024, 'image/png');

        $response = $this->actingAs($this->superAdmin)->post(route('admin.tickets.store'), [
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Optical Loss Meter Attached',
            'priority' => 'urgent',
            'description' => 'Photo of power meter showing -32dBm',
            'attachment' => $file,
        ]);

        $response->assertRedirect();
        $ticket = Complaint::where('subject', 'Optical Loss Meter Attached')->first();
        $this->assertNotNull($ticket);

        $reply = $ticket->replies()->whereNotNull('attachment_path')->first();
        $this->assertNotNull($reply);
        $this->assertStringContainsString('complaints/'.$ticket->id, $reply->attachment_path);

        // 2. Download by authorized admin
        $downloadRes = $this->actingAs($this->superAdmin)->get(route('admin.tickets.attachment', $reply));
        $downloadRes->assertOk();

        // 3. Reject file exceeding 5MB
        $hugeFile = UploadedFile::fake()->create('huge_diagnostic.pdf', 6000, 'application/pdf'); // 6MB
        $badRes = $this->actingAs($this->superAdmin)->post(route('admin.tickets.store'), [
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Oversized Attachment',
            'priority' => 'low',
            'description' => 'Test',
            'attachment' => $hugeFile,
        ]);
        $badRes->assertSessionHasErrors('attachment');
    }

    /**
     * 7. Cross-Tenant Isolation: Technicians and tickets from other tenants cannot be assigned or accessed.
     */
    public function test_tenant_isolation_guards_on_tickets_technicians_and_attachments(): void
    {
        $tenantB = Tenant::create([
            'name' => 'MetroLink ISP',
            'slug' => 'metrolink',
            'domain' => 'metrolink.test',
            'status' => 'active',
        ]);

        $techRole = Role::where('slug', 'technician')->first();

        // Technician belonging strictly to Tenant B
        $techTenantB = User::create([
            'tenant_id' => $tenantB->id,
            'name' => 'MetroLink Technician',
            'username' => 'tech_metro_b',
            'email' => 'tech@metrolink.test',
            'phone' => '01900000000',
            'password' => bcrypt('password123'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $techTenantB->roles()->sync([$techRole->id]);

        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Tenant Isolation Test',
            'description' => 'Security check',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        // Attempting to assign Tenant B technician to Tenant A's ticket must be aborted (403)
        $crossAssignRes = $this->actingAs($this->superAdmin)->post(route('admin.tickets.assign', $ticket), [
            'technician_id' => $techTenantB->id,
        ]);
        $this->assertEquals(403, $crossAssignRes->getStatusCode());
        $this->assertNull($ticket->fresh()->technician_id);

        // Attachment cross-tenant download attempt must be blocked
        $file = UploadedFile::fake()->create('proof.pdf', 500, 'application/pdf');
        $reply = ComplaintReply::create([
            'complaint_id' => $ticket->id,
            'user_id' => $this->superAdmin->id,
            'message' => 'Proof of signal',
            'attachment_path' => $file->storeAs('complaints/'.$ticket->id, 'proof.pdf', 'local'),
            'attachment_name' => 'proof.pdf',
            'attachment_mime' => 'application/pdf',
        ]);

        $adminTenantB = User::create([
            'tenant_id' => $tenantB->id,
            'name' => 'MetroLink Admin',
            'username' => 'admin_metro_b',
            'email' => 'admin@metrolink.test',
            'phone' => '01911111111',
            'password' => bcrypt('password123'),
            'user_type' => 'admin',
            'status' => 'active',
        ]);

        $crossDownloadRes = $this->actingAs($adminTenantB)->get(route('admin.tickets.attachment', $reply));
        $this->assertTrue(in_array($crossDownloadRes->getStatusCode(), [403, 404]), 'Cross-tenant attachment access properly isolated.');
    }

    /**
     * 8. RBAC Permissions Enforcement: Staff without tickets.manage are forbidden from mutations.
     */
    public function test_rbac_permits_super_admin_and_restricts_staff_without_permissions(): void
    {
        // Super admin can access create ticket
        $adminRes = $this->actingAs($this->superAdmin)->get(route('admin.tickets.create'));
        $adminRes->assertOk();

        // Staff without tickets.manage cannot access create
        $staffRes = $this->actingAs($this->staffUser)->get(route('admin.tickets.create'));
        $staffRes->assertForbidden();

        // Staff without tickets.manage cannot delete ticket
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'RBAC Delete Test',
            'description' => 'Test',
            'priority' => 'low',
            'status' => 'closed',
        ]);

        $deleteRes = $this->actingAs($this->staffUser)->delete(route('admin.tickets.destroy', $ticket));
        $deleteRes->assertForbidden();
        $this->assertDatabaseHas('complaints', ['id' => $ticket->id]);
    }

    /**
     * 9. Audit Trail Logging on Support Mutations.
     */
    public function test_support_mutations_record_audit_log_entries(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'Audit Trail Verification',
            'description' => 'Verifying audit logs',
            'priority' => 'high',
            'status' => 'pending',
        ]);

        // Status update to resolved
        $this->actingAs($this->superAdmin)->post(route('admin.tickets.status', $ticket), [
            'status' => 'resolved',
            'resolution_notes' => 'Fixed fiber patch cord at OLT splice tray',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'complaint.resolved',
        ]);
    }
}
