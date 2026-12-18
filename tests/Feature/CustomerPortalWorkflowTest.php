<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReply;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PackageChangeRequest;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPortalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $customerUserA;

    protected Customer $customerA;

    protected User $customerUserB;

    protected Customer $customerB;

    protected User $adminUser;

    protected Package $packageA;

    protected Package $packageB;

    protected Area $area;

    protected ComplaintCategory $complaintCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');

        $this->adminUser = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();

        // Packages
        $this->packageA = Package::create([
            'name' => 'Speed 20 Mbps',
            'slug' => 'speed-20-mbps',
            'speed_mbps' => 20,
            'price' => 800.00,
            'is_active' => true,
        ]);

        $this->packageB = Package::create([
            'name' => 'Speed 50 Mbps',
            'slug' => 'speed-50-mbps',
            'speed_mbps' => 50,
            'price' => 1500.00,
            'is_active' => true,
        ]);

        // Customer A
        $this->customerUserA = User::create([
            'name' => 'Arif Hossain',
            'email' => 'arif@customer.rongdhonu.net',
            'phone' => '01711111111',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('Password@123'),
        ]);

        $this->customerA = Customer::create([
            'user_id' => $this->customerUserA->id,
            'customer_code' => 'RNG-5001',
            'full_name' => 'Arif Hossain',
            'phone' => '01711111111',
            'alt_phone' => '01811111111',
            'email' => 'arif@customer.rongdhonu.net',
            'billing_address' => 'House 12, Road 4, Sector 3, Uttara',
            'area_id' => $this->area->id,
            'package_id' => $this->packageA->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'arif_pppoe',
            'pppoe_password' => 'pass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        // Customer B
        $this->customerUserB = User::create([
            'name' => 'Belal Ahmed',
            'email' => 'belal@customer.rongdhonu.net',
            'phone' => '01722222222',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('Password@456'),
        ]);

        $this->customerB = Customer::create([
            'user_id' => $this->customerUserB->id,
            'customer_code' => 'RNG-5002',
            'full_name' => 'Belal Ahmed',
            'phone' => '01722222222',
            'email' => 'belal@customer.rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->packageA->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'belal_pppoe',
            'pppoe_password' => 'pass456',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        $this->complaintCategory = ComplaintCategory::firstOrCreate(
            ['name' => 'Internet Down'],
            ['is_active' => true]
        );
    }

    // =========================================================================
    // 1. AUTHENTICATION (LOGIN & LOGOUT)
    // =========================================================================

    public function test_customer_can_login_and_access_dashboard(): void
    {
        $response = $this->post(route('login'), [
            'login' => 'arif@customer.rongdhonu.net',
            'password' => 'Password@123',
        ]);

        $this->assertAuthenticatedAs($this->customerUserA);
        $response->assertRedirect(route('customer.dashboard'));

        $dashRes = $this->get(route('customer.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Welcome, Arif Hossain');
        $dashRes->assertSee('RNG-5001');
    }

    public function test_customer_can_logout_safely(): void
    {
        $this->actingAs($this->customerUserA);

        $response = $this->post(route('logout'));
        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    // =========================================================================
    // 2. DASHBOARD & LIVE TELEMETRY
    // =========================================================================

    public function test_dashboard_displays_real_database_metrics_and_status(): void
    {
        // Generate an unpaid bill for customer
        $bill = Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-05'),
            'customer_id' => $this->customerA->id,
            'package_id' => $this->packageA->id,
            'billing_month' => '2026-05',
            'billing_period_start' => '2026-05-01',
            'billing_period_end' => '2026-05-31',
            'billing_date' => '2026-05-01',
            'due_date' => '2026-05-10',
            'package_amount' => 800.00,
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'previous_due' => 0.00,
            'status' => 'unpaid',
        ]);
        $this->customerA->syncBalance();

        $response = $this->actingAs($this->customerUserA)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Arif Hossain');
        $response->assertSee('RNG-5001');
        $response->assertSee('Speed 20 Mbps');
        $response->assertSee('800.00');
        $response->assertSee('Not Configured'); // When no live router is assigned
    }

    // =========================================================================
    // 3. PROFILE VIEW, UPDATE & PASSWORD CHANGE
    // =========================================================================

    public function test_customer_can_view_and_update_allowed_profile_fields(): void
    {
        $response = $this->actingAs($this->customerUserA)->get(route('customer.profile.index'));
        $response->assertOk();
        $response->assertSee('Arif Hossain');
        $response->assertSee('House 12, Road 4, Sector 3, Uttara');

        // Update allowed fields
        $updateRes = $this->actingAs($this->customerUserA)->put(route('customer.profile.update'), [
            'email' => 'arif.updated@customer.rongdhonu.net',
            'alt_phone' => '01999999999',
            'billing_address' => 'Flat 4B, Sector 3, Uttara',
            // Try updating restricted fields
            'monthly_bill' => 100.00,
            'status' => 'active',
        ]);

        $updateRes->assertRedirect(route('customer.profile.index'));

        $this->customerA->refresh();
        $this->assertEquals('Flat 4B, Sector 3, Uttara', $this->customerA->billing_address);
        $this->assertEquals('01999999999', $this->customerA->alt_phone);
        $this->assertEquals(800.00, (float) $this->customerA->monthly_bill); // Unchanged
        $this->assertEquals('arif.updated@customer.rongdhonu.net', $this->customerUserA->fresh()->email);
    }

    public function test_customer_can_change_password_with_current_password_verification(): void
    {
        // 1. Wrong current password fails
        $failRes = $this->actingAs($this->customerUserA)->post(route('customer.profile.change-password'), [
            'current_password' => 'WrongPassword',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);
        $failRes->assertSessionHasErrors(['current_password']);

        // 2. Correct current password succeeds
        $passRes = $this->actingAs($this->customerUserA)->post(route('customer.profile.change-password'), [
            'current_password' => 'Password@123',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);
        $passRes->assertRedirect(route('customer.profile.index'));
        $this->assertTrue(Hash::check('BrandNewPassword123!', $this->customerUserA->fresh()->password));
    }

    // =========================================================================
    // 4. BILLS & INVOICES
    // =========================================================================

    public function test_customer_can_view_own_bills_and_printable_invoice(): void
    {
        $bill = Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-06'),
            'customer_id' => $this->customerA->id,
            'package_id' => $this->packageA->id,
            'billing_month' => '2026-06',
            'billing_period_start' => '2026-06-01',
            'billing_period_end' => '2026-06-30',
            'billing_date' => '2026-06-01',
            'due_date' => '2026-06-10',
            'package_amount' => 800.00,
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'previous_due' => 0.00,
            'status' => 'unpaid',
        ]);

        // Bills listing
        $listRes = $this->actingAs($this->customerUserA)->get(route('customer.bills.index'));
        $listRes->assertOk();
        $listRes->assertSee($bill->bill_number);
        $listRes->assertSee('800.00');

        // Detailed view
        $showRes = $this->actingAs($this->customerUserA)->get(route('customer.bills.show', $bill));
        $showRes->assertOk();
        $showRes->assertSee($bill->bill_number);
        $showRes->assertSee('Arif Hossain');

        // Printable invoice view
        $printRes = $this->actingAs($this->customerUserA)->get(route('customer.bills.print', $bill));
        $printRes->assertOk();
        $printRes->assertSee($bill->bill_number);
    }

    // =========================================================================
    // 5. PACKAGE CHANGE REQUESTS
    // =========================================================================

    public function test_package_change_request_creation_and_cancellation(): void
    {
        // Package browsing
        $pkgRes = $this->actingAs($this->customerUserA)->get(route('customer.packages.index'));
        $pkgRes->assertOk();
        $pkgRes->assertSee('Speed 50 Mbps');

        // Request change
        $reqRes = $this->actingAs($this->customerUserA)->post(route('customer.packages.request'), [
            'requested_package_id' => $this->packageB->id,
            'notes' => 'Need higher bandwidth for remote work',
        ]);
        $reqRes->assertRedirect(route('customer.packages.index'));

        $this->assertDatabaseHas('package_change_requests', [
            'customer_id' => $this->customerA->id,
            'current_package_id' => $this->packageA->id,
            'requested_package_id' => $this->packageB->id,
            'status' => 'pending',
        ]);

        $changeRequest = PackageChangeRequest::where('customer_id', $this->customerA->id)->first();

        // Prevent duplicate pending request
        $dupRes = $this->actingAs($this->customerUserA)->post(route('customer.packages.request'), [
            'requested_package_id' => $this->packageB->id,
        ]);
        $dupRes->assertSessionHas('error');

        // Cancel request
        $cancelRes = $this->actingAs($this->customerUserA)->post(route('customer.packages.cancel', $changeRequest));
        $cancelRes->assertRedirect(route('customer.packages.index'));
        $this->assertEquals('cancelled', $changeRequest->fresh()->status);
    }

    // =========================================================================
    // 6. SUPPORT TICKETS & REPLIES
    // =========================================================================

    public function test_customer_can_create_ticket_reply_and_reopen(): void
    {
        // Create Ticket
        $createRes = $this->actingAs($this->customerUserA)->post(route('customer.tickets.store'), [
            'category_id' => $this->complaintCategory->id,
            'subject' => 'Fiber line red light blinking',
            'priority' => 'high',
            'description' => 'LOS light on ONU is blinking red since this morning.',
        ]);

        $ticket = Complaint::where('customer_id', $this->customerA->id)->first();
        $this->assertNotNull($ticket);
        $createRes->assertRedirect(route('customer.tickets.show', $ticket));

        // Show ticket
        $showRes = $this->actingAs($this->customerUserA)->get(route('customer.tickets.show', $ticket));
        $showRes->assertOk();
        $showRes->assertSee($ticket->ticket_number);
        $showRes->assertSee('Fiber line red light blinking');

        // Reply to ticket
        $replyRes = $this->actingAs($this->customerUserA)->post(route('customer.tickets.reply', $ticket), [
            'message' => 'I already restarted the router and ONU, issue persists.',
        ]);
        $replyRes->assertRedirect();
        $this->assertDatabaseHas('complaint_replies', [
            'complaint_id' => $ticket->id,
            'user_id' => $this->customerUserA->id,
            'message' => 'I already restarted the router and ONU, issue persists.',
            'is_internal' => false,
        ]);

        // Reopen ticket when resolved
        $ticket->update(['status' => 'resolved']);
        $reopenRes = $this->actingAs($this->customerUserA)->post(route('customer.tickets.reopen', $ticket), [
            'reason' => 'Light blinked red again after technician left',
        ]);
        $reopenRes->assertRedirect();
        $this->assertEquals('reopened', $ticket->fresh()->status);
    }

    // =========================================================================
    // 7. NOTIFICATIONS
    // =========================================================================

    public function test_customer_can_view_and_mark_notifications_as_read(): void
    {
        $notification = SystemNotification::create([
            'user_id' => $this->customerUserA->id,
            'title' => 'Scheduled Fiber Maintenance',
            'message' => 'Core optical maintenance will take place tonight at 2 AM.',
            'type' => 'network',
            'is_read' => false,
        ]);

        $listRes = $this->actingAs($this->customerUserA)->get(route('customer.notifications.index'));
        $listRes->assertOk();
        $listRes->assertSee('Scheduled Fiber Maintenance');

        // Mark single as read
        $readRes = $this->actingAs($this->customerUserA)->post(route('customer.notifications.read', $notification));
        $this->assertTrue((bool) $notification->fresh()->is_read);

        // Mark all as read
        $allRes = $this->actingAs($this->customerUserA)->post(route('customer.notifications.read-all'));
        $allRes->assertRedirect();
    }

    // =========================================================================
    // 8. INTERNET USAGE EMPTY STATE
    // =========================================================================

    public function test_internet_usage_shows_clean_empty_state_when_no_active_session(): void
    {
        $response = $this->actingAs($this->customerUserA)->get(route('customer.usage.index'));
        $response->assertOk();
        $response->assertSee('No usage data available.');
    }

    // =========================================================================
    // 9. STRICT AUTHORIZATION & IDOR PROTECTION
    // =========================================================================

    public function test_customer_a_cannot_access_customer_b_bills(): void
    {
        $billB = Bill::create([
            'bill_number' => Bill::generateBillNumber('2026-07'),
            'customer_id' => $this->customerB->id,
            'package_id' => $this->packageA->id,
            'billing_month' => '2026-07',
            'billing_period_start' => '2026-07-01',
            'billing_period_end' => '2026-07-31',
            'billing_date' => '2026-07-01',
            'due_date' => '2026-07-10',
            'package_amount' => 800.00,
            'payable_amount' => 800.00,
            'paid_amount' => 0.00,
            'due_amount' => 800.00,
            'previous_due' => 0.00,
            'status' => 'unpaid',
        ]);

        // Customer A tries to view Customer B's bill
        $this->actingAs($this->customerUserA)->get(route('customer.bills.show', $billB))->assertForbidden();

        // Customer A tries to print Customer B's bill
        $this->actingAs($this->customerUserA)->get(route('customer.bills.print', $billB))->assertForbidden();
    }

    public function test_customer_a_cannot_access_customer_b_support_tickets_or_replies(): void
    {
        $ticketB = Complaint::create([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->customerB->id,
            'category_id' => $this->complaintCategory->id,
            'subject' => 'Secret customer B ticket',
            'description' => 'Private information about subscriber B',
            'priority' => 'medium',
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $replyB = ComplaintReply::create([
            'complaint_id' => $ticketB->id,
            'user_id' => $this->customerUserB->id,
            'message' => 'Private message from B',
            'is_internal' => false,
        ]);

        // View ticket
        $this->actingAs($this->customerUserA)->get(route('customer.tickets.show', $ticketB))->assertForbidden();

        // Reply to ticket
        $this->actingAs($this->customerUserA)->post(route('customer.tickets.reply', $ticketB), [
            'message' => 'Intruder message',
        ])->assertForbidden();

        // Reopen ticket
        $ticketB->update(['status' => 'resolved']);
        $this->actingAs($this->customerUserA)->post(route('customer.tickets.reopen', $ticketB), [
            'reason' => 'Intruder reopen',
        ])->assertForbidden();
    }

    public function test_customer_a_cannot_cancel_customer_b_package_request(): void
    {
        $reqB = PackageChangeRequest::create([
            'customer_id' => $this->customerB->id,
            'current_package_id' => $this->packageA->id,
            'requested_package_id' => $this->packageB->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->customerUserA)
            ->post(route('customer.packages.cancel', $reqB))
            ->assertForbidden();

        $this->assertEquals('pending', $reqB->fresh()->status);
    }

    public function test_customer_a_cannot_mark_customer_b_notification_as_read(): void
    {
        $notifB = SystemNotification::create([
            'user_id' => $this->customerUserB->id,
            'title' => 'Private notice for B',
            'message' => 'Details for B only',
            'type' => 'billing',
            'is_read' => false,
        ]);

        $this->actingAs($this->customerUserA)
            ->post(route('customer.notifications.read', $notifB))
            ->assertForbidden();

        $this->assertFalse((bool) $notifB->fresh()->is_read);
    }

    public function test_user_without_customer_profile_cannot_access_portal(): void
    {
        $plainUser = User::create([
            'name' => 'Unlinked Account',
            'email' => 'unlinked@rongdhonu.net',
            'phone' => '01900000000',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret'),
        ]);

        $this->actingAs($plainUser)
            ->get(route('customer.dashboard'))
            ->assertForbidden();
    }
}
