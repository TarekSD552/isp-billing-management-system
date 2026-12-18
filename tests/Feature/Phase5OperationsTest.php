<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReply;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Installation;
use App\Models\InventoryItem;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Role;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Olt\OltConnectionService;
use App\Services\Olt\OltMonitoringService;
use App\Services\Olt\OnuService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5OperationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $techUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Area $area;

    protected Package $package;

    protected ComplaintCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->adminUser = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur Core Area', 'code' => 'MIR-01']);
        $this->package = Package::first() ?? Package::create(['name' => 'Standard Fiber 20M', 'price' => 800.00, 'speed_mbps' => 20]);

        $techRole = Role::where('slug', 'technician')->first();
        $this->techUser = User::create([
            'name' => 'Field Technician Karim',
            'email' => 'karim@test.local',
            'phone' => '01700000001',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => bcrypt('secret123'),
        ]);
        if ($techRole) {
            $this->techUser->roles()->sync([$techRole->id]);
        }
        TechnicianProfile::create([
            'user_id' => $this->techUser->id,
            'status' => 'on_duty',
            'area_id' => $this->area->id,
        ]);

        $this->customerUser = User::create([
            'name' => 'Subscriber Rahim',
            'email' => 'rahim@test.local',
            'phone' => '01800000002',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => bcrypt('secret123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-5001',
            'full_name' => 'Subscriber Rahim',
            'phone' => '01800000002',
            'email' => 'rahim@test.local',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rahim_fiber',
            'pppoe_password' => 'secretpass',
            'status' => 'active',
        ]);

        $this->category = ComplaintCategory::first() ?? ComplaintCategory::create([
            'name' => 'Internet Down',
            'slug' => 'internet-down',
            'is_active' => true,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 1. OLT Management & Security Tests
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_create_and_manage_olt(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('admin.olt.store'), [
            'name' => 'Central-OLT-Mirpur',
            'vendor' => 'VSOL',
            'model' => 'V1600D4-DP',
            'ip_address' => '10.200.1.1',
            'protocol' => 'snmp',
            'snmp_community' => 'secret_community',
            'snmp_port' => 161,
            'username' => 'admin',
            'password' => 'olt_password_123',
            'total_pons' => 4,
            'area_id' => $this->area->id,
            'is_active' => 1,
        ]);

        $response->assertRedirect();

        $olt = Olt::where('name', 'Central-OLT-Mirpur')->first();
        $this->assertNotNull($olt);
        $this->assertEquals('VSOL', $olt->vendor);
        $this->assertEquals(4, $olt->ponPorts()->count());

        // Credential security: Must be encrypted in raw database attribute
        $rawAttributes = $olt->getAttributes();
        $this->assertNotEquals('olt_password_123', $rawAttributes['password']);
        $this->assertNotEquals('secret_community', $rawAttributes['snmp_community']);
        $this->assertEquals('olt_password_123', $olt->decrypted_password);
        $this->assertEquals('secret_community', $olt->decrypted_snmp_community);

        // Hidden in model array / JSON serialization
        $serialized = $olt->toArray();
        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('snmp_community', $serialized);
    }

    public function test_olt_test_connection_returns_unreachable_without_fake_data(): void
    {
        $olt = Olt::create([
            'name' => 'Unreachable-OLT',
            'vendor' => 'Huawei',
            'ip_address' => '192.0.2.1', // Non-routable documentation test IP
            'management_port' => 23,
            'protocol' => 'telnet',
            'is_active' => true,
        ]);

        $service = app(OltConnectionService::class);
        $result = $service->testConnection($olt);

        $this->assertFalse($result['success']);
        $this->assertEquals('offline', $result['status']);
        $this->assertEquals('offline', $olt->fresh()->status);
        $this->assertNotNull($olt->fresh()->last_error);
    }

    public function test_olt_monitoring_dashboard_reports_honest_metrics_when_no_olts(): void
    {
        $monitoring = app(OltMonitoringService::class);
        $stats = $monitoring->getDashboardStats();

        $this->assertFalse($stats['has_olts']);
        $this->assertEquals('No OLT configured.', $stats['message']);
        $this->assertEquals(0, $stats['total_olts']);
        $this->assertEquals(0, $stats['online_olts']);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. ONU Management & Customer Association Tests
    |--------------------------------------------------------------------------
    */

    public function test_onu_creation_and_customer_assignment(): void
    {
        $olt = Olt::create([
            'name' => 'Distribution-OLT-1',
            'vendor' => 'VSOL',
            'ip_address' => '10.10.10.1',
            'total_pons' => 8,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.onus.store'), [
            'serial_number' => 'VSOL12345678',
            'mac_address' => '00:1A:2B:3C:4D:5E',
            'olt_id' => $olt->id,
            'pon_port_name' => 'EPON0/1',
            'customer_id' => $this->customer->id,
            'status' => 'online',
            'rx_power' => -19.50,
            'tx_power' => 2.30,
        ]);

        $response->assertRedirect();

        $onu = Onu::where('serial_number', 'VSOL12345678')->first();
        $this->assertNotNull($onu);
        $this->assertEquals($this->customer->id, $onu->customer_id);

        // Check customer association updated
        $this->assertEquals($onu->id, $this->customer->fresh()->onu_id);
        $this->assertEquals($olt->id, $this->customer->fresh()->olt_id);
        $this->assertEquals('EPON0/1', $this->customer->fresh()->pon_port);

        // Check optical signal rating
        $this->assertEquals('Excellent', $onu->signal_quality);
    }

    public function test_onu_reassignment_safely_detaches_previous_customer(): void
    {
        $customer2User = User::create([
            'name' => 'Subscriber 2',
            'email' => 'sub2@test.local',
            'phone' => '01799999999',
            'user_type' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $customer2 = Customer::create([
            'user_id' => $customer2User->id,
            'customer_code' => 'RNG-5002',
            'full_name' => 'Subscriber 2',
            'phone' => '01799999999',
            'pppoe_username' => 'sub2_user',
            'pppoe_password' => 'pass123',
            'status' => 'active',
        ]);

        $onu = Onu::create([
            'serial_number' => 'HWTC99887766',
            'customer_id' => $this->customer->id,
            'status' => 'active',
        ]);
        $this->customer->update(['onu_id' => $onu->id]);

        $onuService = app(OnuService::class);
        $onuService->assignToCustomer($onu, $customer2, 'EPON0/2');

        // Customer 1 must now be disassociated
        $this->assertNull($this->customer->fresh()->onu_id);

        // Customer 2 must now be associated
        $this->assertEquals($onu->id, $customer2->fresh()->onu_id);
        $this->assertEquals($customer2->id, $onu->fresh()->customer_id);
        $this->assertEquals('EPON0/2', $onu->fresh()->pon_port_name);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Installation Workflow & Financial Ledger Integration
    |--------------------------------------------------------------------------
    */

    public function test_installation_lifecycle_and_charge_integration(): void
    {
        // 1. Create Installation
        $response = $this->actingAs($this->adminUser)->post(route('admin.installations.store'), [
            'customer_id' => $this->customer->id,
            'technician_id' => $this->techUser->id,
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'scheduled_date' => now()->addDay()->format('Y-m-d H:i'),
            'installation_charge' => 1200.00,
            'is_charge_collected' => 1,
            'materials_used' => '120m drop cable, 2x SC connectors',
        ]);

        $response->assertRedirect();
        $installation = Installation::where('customer_id', $this->customer->id)->first();
        $this->assertNotNull($installation);
        $this->assertEquals('assigned', $installation->status);

        // 2. Mark In-Progress
        $this->actingAs($this->adminUser)->post(route('admin.installations.status', $installation), [
            'status' => 'in_progress',
        ]);
        $this->assertEquals('in_progress', $installation->fresh()->status);

        // 3. Complete Installation
        $this->actingAs($this->adminUser)->post(route('admin.installations.status', $installation), [
            'status' => 'completed',
            'is_charge_collected' => 1,
            'materials_used' => '130m drop cable consumed',
        ]);

        $this->assertEquals('completed', $installation->fresh()->status);
        $this->assertNotNull($installation->fresh()->completion_date);

        // 4. Financial ledger verification: Must have auto-recorded fee in FinancialTransaction
        $txn = FinancialTransaction::where('reference', "INST-{$installation->id}")
            ->first();

        $this->assertNotNull($txn);
        $this->assertEquals('income', $txn->type);
        $this->assertEquals(1200.00, (float) $txn->amount);
    }

    public function test_installation_invalid_status_transition_is_prevented(): void
    {
        $installation = Installation::create([
            'installation_code' => 'INST-TEST-1',
            'customer_id' => $this->customer->id,
            'status' => 'pending',
        ]);

        // Attempt invalid jump directly to completed without in_progress
        $this->actingAs($this->adminUser)->post(route('admin.installations.status', $installation), [
            'status' => 'completed',
        ]);

        $this->assertEquals('pending', $installation->fresh()->status);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Field Technician Workload & Permissions Isolation
    |--------------------------------------------------------------------------
    */

    public function test_technician_workload_calculation(): void
    {
        Installation::create([
            'installation_code' => 'INST-991',
            'customer_id' => $this->customer->id,
            'technician_id' => $this->techUser->id,
            'status' => 'assigned',
        ]);

        Complaint::create([
            'ticket_number' => 'TKT-991',
            'customer_id' => $this->customer->id,
            'technician_id' => $this->techUser->id,
            'subject' => 'Slow speed in sector 4',
            'description' => 'Speed test shows 2 Mbps instead of 20 Mbps',
            'priority' => 'medium',
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.technicians.show', $this->techUser));
        $response->assertOk();
        $response->assertSee('INST-991');
        $response->assertSee('TKT-991');
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Inventory & Concurrency Locking Tests
    |--------------------------------------------------------------------------
    */

    public function test_inventory_stock_in_and_stock_out(): void
    {
        $inventoryService = app(InventoryService::class);

        $item = InventoryItem::create([
            'item_code' => 'INV-TEST-01',
            'name' => 'Cat6 LAN Cable Roll',
            'category' => 'LAN Cable',
            'unit' => 'rolls',
            'purchase_price' => 4500.00,
            'quantity' => 0,
            'available_quantity' => 0,
            'status' => 'out_of_stock',
        ]);

        // 1. Stock In 10 rolls
        $inventoryService->stockIn($item, 10, 4500.00, 'Initial procurement', $this->adminUser);
        $this->assertEquals(10, $item->fresh()->quantity);
        $this->assertEquals(10, $item->fresh()->available_quantity);
        $this->assertEquals('in_stock', $item->fresh()->status);

        // 2. Stock Out 3 rolls
        $inventoryService->stockOut($item, 3, 'Field dispatch for Uttara branch', $this->adminUser);
        $this->assertEquals(7, $item->fresh()->quantity);
        $this->assertEquals(7, $item->fresh()->available_quantity);
    }

    public function test_inventory_prevents_negative_stock(): void
    {
        $this->expectException(Exception::class);

        $inventoryService = app(InventoryService::class);

        $item = InventoryItem::create([
            'item_code' => 'INV-TEST-02',
            'name' => 'Optical Splitter 1:8',
            'category' => 'Splitter',
            'unit' => 'pcs',
            'purchase_price' => 350.00,
            'quantity' => 2,
            'available_quantity' => 2,
            'status' => 'in_stock',
        ]);

        // Attempting to remove 5 items when only 2 are available must throw exception
        $inventoryService->stockOut($item, 5, 'Over-dispatch attempt', $this->adminUser);
    }

    public function test_serialized_equipment_duplicate_assignment_prevention(): void
    {
        $inventoryService = app(InventoryService::class);

        $item = InventoryItem::create([
            'item_code' => 'INV-ONU-01',
            'name' => 'VSOL 1-Port EPON ONU',
            'category' => 'ONU',
            'unit' => 'pcs',
            'purchase_price' => 1100.00,
            'is_serialized' => true,
            'quantity' => 5,
            'available_quantity' => 5,
            'status' => 'in_stock',
        ]);

        // First assignment with S/N: VSOL-SN-1001
        $inventoryService->assignEquipment($item, $this->customer, 'VSOL-SN-1001', '00:11:22:33:44:55', 'Initial setup', $this->adminUser);

        // Expect exception when trying to assign the same active serial number again
        $this->expectException(Exception::class);
        $inventoryService->assignEquipment($item, $this->customer, 'VSOL-SN-1001', '00:11:22:33:44:55', 'Duplicate setup attempt', $this->adminUser);
    }

    public function test_equipment_return_restores_available_stock(): void
    {
        $inventoryService = app(InventoryService::class);

        $item = InventoryItem::create([
            'item_code' => 'INV-RTR-01',
            'name' => 'MikroTik hEX Router',
            'category' => 'Router',
            'unit' => 'pcs',
            'purchase_price' => 5500.00,
            'is_serialized' => true,
            'quantity' => 3,
            'available_quantity' => 3,
            'status' => 'in_stock',
        ]);

        $assignment = $inventoryService->assignEquipment($item, $this->customer, 'MK-HEX-001', null, 'Rental router', $this->adminUser);
        $this->assertEquals(2, $item->fresh()->available_quantity);
        $this->assertEquals(1, $item->fresh()->assigned_quantity);

        // Return equipment
        $inventoryService->returnEquipment($assignment, 'Client upgraded to own router', $this->adminUser);
        $this->assertEquals(3, $item->fresh()->available_quantity);
        $this->assertEquals(0, $item->fresh()->assigned_quantity);
        $this->assertEquals('returned', $assignment->fresh()->status);
    }

    /*
    |--------------------------------------------------------------------------
    | 6. Complaints & Subscriber Privacy Isolation Tests
    |--------------------------------------------------------------------------
    */

    public function test_subscriber_can_submit_and_view_own_complaint(): void
    {
        $response = $this->actingAs($this->customerUser)->post(route('customer.tickets.store'), [
            'category_id' => $this->category->id,
            'subject' => 'No internet connection',
            'description' => 'LOS indicator blinking red on ONU since morning',
            'priority' => 'urgent',
        ]);

        $response->assertRedirect();
        $ticket = Complaint::where('customer_id', $this->customer->id)->first();
        $this->assertNotNull($ticket);
        $this->assertEquals('urgent', $ticket->priority);

        // Customer can view own ticket
        $viewRes = $this->actingAs($this->customerUser)->get(route('customer.tickets.show', $ticket));
        $viewRes->assertOk();
        $viewRes->assertSee($ticket->ticket_number);
    }

    public function test_subscriber_cannot_view_another_subscribers_complaint(): void
    {
        // Customer 2
        $customer2User = User::create([
            'name' => 'Customer 2',
            'email' => 'c2@test.local',
            'phone' => '01788888888',
            'user_type' => 'customer',
            'password' => bcrypt('secret123'),
        ]);
        $customer2 = Customer::create([
            'user_id' => $customer2User->id,
            'customer_code' => 'RNG-5003',
            'full_name' => 'Customer 2',
            'phone' => '01788888888',
            'pppoe_username' => 'c2_user',
            'pppoe_password' => 'pass123',
            'status' => 'active',
        ]);

        $ticket = Complaint::create([
            'ticket_number' => 'TKT-SECRET-01',
            'customer_id' => $customer2->id,
            'subject' => 'Confidential business outage',
            'description' => 'Private company line down',
            'status' => 'pending',
        ]);

        // Customer 1 attempts to view Customer 2's ticket -> Must be Forbidden (403)
        $response = $this->actingAs($this->customerUser)->get(route('customer.tickets.show', $ticket));
        $response->assertStatus(403);
    }

    public function test_internal_staff_notes_are_hidden_from_subscribers(): void
    {
        $ticket = Complaint::create([
            'ticket_number' => 'TKT-777',
            'customer_id' => $this->customer->id,
            'subject' => 'High packet loss',
            'description' => 'Ping to 8.8.8.8 drops 30%',
            'status' => 'processing',
        ]);

        // 1. Staff posts public reply
        ComplaintReply::create([
            'complaint_id' => $ticket->id,
            'user_id' => $this->adminUser->id,
            'message' => 'We are inspecting the optical link.',
            'is_internal' => false,
        ]);

        // 2. Staff posts internal note
        ComplaintReply::create([
            'complaint_id' => $ticket->id,
            'user_id' => $this->adminUser->id,
            'message' => 'INTERNAL_SECRET_NOTE: Core upstream router maintenance underway.',
            'is_internal' => true,
        ]);

        // Admin views ticket -> sees internal note
        $adminRes = $this->actingAs($this->adminUser)->get(route('admin.tickets.show', $ticket));
        $adminRes->assertOk();
        $adminRes->assertSee('INTERNAL_SECRET_NOTE');

        // Customer views ticket -> does NOT see internal note
        $customerRes = $this->actingAs($this->customerUser)->get(route('customer.tickets.show', $ticket));
        $customerRes->assertOk();
        $customerRes->assertSee('We are inspecting the optical link.');
        $customerRes->assertDontSee('INTERNAL_SECRET_NOTE');
    }

    public function test_support_attachment_upload_and_download_security(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('speedtest_log.pdf', 200, 'application/pdf');

        $ticket = Complaint::create([
            'ticket_number' => 'TKT-888',
            'customer_id' => $this->customer->id,
            'subject' => 'Speed report attached',
            'description' => 'Attached test results',
            'status' => 'pending',
        ]);

        $this->actingAs($this->customerUser)->post(route('customer.tickets.reply', $ticket), [
            'message' => 'Here is my speed test result file.',
            'attachment' => $file,
        ]);

        $reply = ComplaintReply::where('complaint_id', $ticket->id)->first();
        $this->assertNotNull($reply);
        $this->assertNotNull($reply->attachment_path);

        // Authorized download succeeds
        $dlResponse = $this->actingAs($this->customerUser)->get(route('customer.tickets.attachment', $reply));
        $dlResponse->assertOk();
    }
}
