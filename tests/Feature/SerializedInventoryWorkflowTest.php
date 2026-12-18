<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\EquipmentAssignment;
use App\Models\InventoryDevice;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SerializedInventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $technician;

    protected Customer $customer;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->area = Area::first() ?? Area::create(['name' => 'Uttara Area', 'code' => 'UTT-01']);
        $this->package = Package::first() ?? Package::create(['name' => 'Speed 25M', 'price' => 1000.00, 'speed_mbps' => 25]);

        $customerUser = User::create([
            'name' => 'Serialized Test Customer',
            'email' => 'ser.customer@test.local',
            'phone' => '01899999991',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $customerUser->id,
            'customer_code' => 'RNG-SER01',
            'full_name' => 'Serialized Test Customer',
            'phone' => '01899999991',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'billing_status' => 'paid',
            'monthly_bill' => 1000.00,
            'installation_address' => 'House 1, Road 2, Uttara, Dhaka',
        ]);

        $this->technician = User::factory()->create([
            'user_type' => 'technician',
            'status' => 'active',
        ]);
    }

    public function test_can_create_serialized_inventory_item_with_device_identities(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => 'Test Serial ONU 2',
            'category' => 'ONU',
            'brand' => 'VSOL',
            'model' => 'V2802RH',
            'is_serialized' => '1',
            'unit' => 'pcs',
            'purchase_price' => 1200.00,
            'selling_price' => 1500.00,
            'quantity' => 2,
            'supplier' => 'VSOL BD',
            'devices' => [
                ['serial_number' => 'VSOL-TEST-001', 'mac_address' => 'aa:bb:cc:dd:ee:01'],
                ['serial_number' => 'VSOL-TEST-002', 'mac_address' => 'AA-BB-CC-DD-EE-02'],
            ],
        ]);

        $response->assertRedirect();
        $item = InventoryItem::where('name', 'Test Serial ONU 2')->first();
        $this->assertNotNull($item);
        $this->assertTrue($item->is_serialized);
        $this->assertEquals(2, $item->quantity);
        $this->assertEquals(2, $item->available_quantity);
        $this->assertEquals(0, $item->assigned_quantity);
        $this->assertEquals('in_stock', $item->status);

        // Verify 2 physical devices created with normalized MACs
        $devices = $item->devices()->orderBy('id')->get();
        $this->assertCount(2, $devices);
        $this->assertEquals('VSOL-TEST-001', $devices[0]->serial_number);
        $this->assertEquals('AA:BB:CC:DD:EE:01', $devices[0]->mac_address);
        $this->assertEquals('in_stock', $devices[0]->status);

        $this->assertEquals('VSOL-TEST-002', $devices[1]->serial_number);
        $this->assertEquals('AA:BB:CC:DD:EE:02', $devices[1]->mac_address);
        $this->assertEquals('in_stock', $devices[1]->status);
    }

    public function test_duplicate_serial_number_in_same_request_is_rejected(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => 'Duplicate SN ONU',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => '1',
            'quantity' => 2,
            'devices' => [
                ['serial_number' => 'VSOL-DUP-01'],
                ['serial_number' => 'VSOL-DUP-01'],
            ],
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('inventory_items', ['name' => 'Duplicate SN ONU']);
        $this->assertDatabaseMissing('inventory_devices', ['serial_number' => 'VSOL-DUP-01']);
    }

    public function test_duplicate_serial_number_against_existing_database_is_rejected(): void
    {
        // First create item with SN-EXISTING-01
        $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => 'First Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => '1',
            'quantity' => 1,
            'devices' => [
                ['serial_number' => 'SN-EXISTING-01'],
            ],
        ]);

        // Attempt second item with same SN
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => 'Second Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => '1',
            'quantity' => 1,
            'devices' => [
                ['serial_number' => 'SN-EXISTING-01'],
            ],
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('inventory_items', ['name' => 'Second Item']);
    }

    public function test_invalid_mac_address_format_is_rejected(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => 'Bad MAC ONU',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => '1',
            'quantity' => 1,
            'devices' => [
                ['serial_number' => 'SN-BADMAC-01', 'mac_address' => 'NOT-A-MAC-ADDR'],
            ],
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('inventory_items', ['name' => 'Bad MAC ONU']);
    }

    public function test_duplicate_mac_address_is_rejected(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => 'Duplicate MAC Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => '1',
            'quantity' => 2,
            'devices' => [
                ['serial_number' => 'SN-MAC-01', 'mac_address' => 'AA:BB:CC:DD:EE:99'],
                ['serial_number' => 'SN-MAC-02', 'mac_address' => 'AA-BB-CC-DD-EE-99'],
            ],
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('inventory_items', ['name' => 'Duplicate MAC Item']);
    }

    public function test_can_stock_in_serialized_devices(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Fiber Router Serialized',
            'category' => 'Router',
            'unit' => 'pcs',
            'is_serialized' => true,
            'purchase_price' => 2000.00,
            'quantity' => 0,
            'available_quantity' => 0,
            'status' => 'out_of_stock',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_in',
            'quantity' => 2,
            'unit_price' => 2000.00,
            'notes' => 'Batch #99 Stock In',
            'devices' => [
                ['serial_number' => 'RTR-SN-001', 'mac_address' => '11:22:33:44:55:01'],
                ['serial_number' => 'RTR-SN-002', 'mac_address' => '11:22:33:44:55:02'],
            ],
        ]);

        $response->assertRedirect();
        $item->refresh();

        $this->assertEquals(2, $item->available_quantity);
        $this->assertEquals('in_stock', $item->status);
        $this->assertEquals(2, $item->devices()->count());
        $this->assertEquals(2, $item->inStockDevices()->count());

        // Verify only 1 logical Stock In transaction created in history
        $txns = InventoryTransaction::where('inventory_item_id', $item->id)->where('transaction_type', 'stock_in')->get();
        $this->assertCount(1, $txns);
        $this->assertEquals(2, $txns->first()->quantity);
    }

    public function test_can_assign_exact_physical_device_and_prevent_double_assignment(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Tracked Assign ONU',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'purchase_price' => 1500.00,
            'quantity' => 2,
            'available_quantity' => 2,
            'assigned_quantity' => 0,
            'status' => 'in_stock',
        ]);

        $dev1 = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'DEV-ASSIGN-01',
            'mac_address' => '00:11:22:33:44:01',
            'status' => 'in_stock',
        ]);

        $dev2 = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'DEV-ASSIGN-02',
            'mac_address' => '00:11:22:33:44:02',
            'status' => 'in_stock',
        ]);

        // Assign DEV-ASSIGN-01 to customer
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'device_id' => $dev1->id,
            'notes' => 'Customer deployment #1',
        ]);

        $response->assertRedirect();
        $item->refresh();
        $dev1->refresh();

        $this->assertEquals(1, $item->available_quantity);
        $this->assertEquals(1, $item->assigned_quantity);
        $this->assertEquals('assigned', $dev1->status);
        $this->assertNotNull($dev1->current_assignment_id);

        $assignment = EquipmentAssignment::find($dev1->current_assignment_id);
        $this->assertNotNull($assignment);
        $this->assertEquals('DEV-ASSIGN-01', $assignment->serial_number);
        $this->assertEquals('00:11:22:33:44:01', $assignment->mac_address);
        $this->assertEquals('active', $assignment->status);
        $this->assertEquals($dev1->id, $assignment->inventory_device_id);

        // Attempting to assign the SAME device again must fail
        $duplicateAssignRes = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'device_id' => $dev1->id,
        ]);

        $duplicateAssignRes->assertSessionHas('error');
        $item->refresh();
        $this->assertEquals(1, $item->assigned_quantity);
    }

    public function test_assigned_device_cannot_be_stocked_out(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Stockout Guard Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'in_stock',
        ]);

        $dev = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'GUARD-DEV-01',
            'status' => 'in_stock',
        ]);

        // Assign it
        $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'device_id' => $dev->id,
        ]);

        $dev->refresh();
        $this->assertEquals('assigned', $dev->status);

        // Attempt to stock out this assigned device
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_out',
            'quantity' => 1,
            'device_ids' => [$dev->id],
            'notes' => 'Attempt illegal removal',
        ]);

        $response->assertSessionHas('error');
        $dev->refresh();
        $this->assertEquals('assigned', $dev->status);
    }

    public function test_can_stock_out_specific_in_stock_device(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Exact Stockout Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'purchase_price' => 1000.00,
            'quantity' => 2,
            'available_quantity' => 2,
            'status' => 'in_stock',
        ]);

        $dev1 = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'DEV-OUT-01',
            'status' => 'in_stock',
        ]);

        $dev2 = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'DEV-OUT-02',
            'status' => 'in_stock',
        ]);

        // Stock out DEV-OUT-02
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_out',
            'quantity' => 1,
            'device_ids' => [$dev2->id],
            'notes' => 'Testing lab removal',
        ]);

        $response->assertRedirect();
        $item->refresh();
        $dev1->refresh();
        $dev2->refresh();

        $this->assertEquals(1, $item->available_quantity);
        $this->assertEquals(1, $item->quantity);
        $this->assertEquals('in_stock', $dev1->status);
        $this->assertEquals('stocked_out', $dev2->status);

        // S/N recorded in transaction note
        $txn = InventoryTransaction::where('inventory_item_id', $item->id)->where('transaction_type', 'stock_out')->first();
        $this->assertNotNull($txn);
        $this->assertStringContainsString('DEV-OUT-02', $txn->notes);
    }

    public function test_can_return_assigned_device_to_stock(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Return Workflow Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'in_stock',
        ]);

        $dev = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'DEV-RET-01',
            'mac_address' => 'AA:BB:CC:DD:EE:11',
            'status' => 'in_stock',
        ]);

        // Assign to customer
        $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'device_id' => $dev->id,
        ]);

        $item->refresh();
        $dev->refresh();
        $this->assertEquals(0, $item->available_quantity);
        $this->assertEquals(1, $item->assigned_quantity);
        $this->assertEquals('assigned', $dev->status);

        $assignment = EquipmentAssignment::where('inventory_device_id', $dev->id)->first();
        $this->assertNotNull($assignment);

        // Return device
        $returnRes = $this->actingAs($this->superAdmin)->post(route('admin.equipment.return', $assignment), [
            'notes' => 'Customer moved away, device returned in good working condition',
        ]);

        $returnRes->assertRedirect();
        $item->refresh();
        $dev->refresh();
        $assignment->refresh();

        $this->assertEquals(1, $item->available_quantity);
        $this->assertEquals(0, $item->assigned_quantity);
        $this->assertEquals('in_stock', $item->status);
        $this->assertEquals('in_stock', $dev->status);
        $this->assertNull($dev->current_assignment_id);
        $this->assertEquals('returned', $assignment->status);
        $this->assertNotNull($assignment->returned_at);
    }

    public function test_legacy_reconciliation_workflow_registers_missing_device_identities(): void
    {
        // Simulate legacy item created before physical tracking existed
        $legacyItem = InventoryItem::create([
            'item_code' => 'ITEM-0105',
            'name' => 'Test Serial ONU',
            'category' => 'ONU',
            'brand' => 'VSOL',
            'model' => 'V2802RH',
            'unit' => 'pcs',
            'is_serialized' => true,
            'purchase_price' => 1200.00,
            'selling_price' => 1500.00,
            'quantity' => 2,
            'available_quantity' => 2,
            'assigned_quantity' => 0,
            'status' => 'in_stock',
        ]);

        // Verify that unregistered count is 2 and 0 devices exist
        $this->assertEquals(2, $legacyItem->unregistered_count);
        $this->assertEquals(0, $legacyItem->devices()->count());

        // Reconcile devices
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.reconcile', $legacyItem), [
            'devices' => [
                ['serial_number' => 'VSOL-REC-001', 'mac_address' => 'aa:bb:cc:11:22:01'],
                ['serial_number' => 'VSOL-REC-002', 'mac_address' => 'aa:bb:cc:11:22:02'],
            ],
        ]);

        $response->assertRedirect();
        $legacyItem->refresh();

        // Quantities must match and unregistered count is now 0
        $this->assertEquals(2, $legacyItem->available_quantity);
        $this->assertEquals(2, $legacyItem->devices()->count());
        $this->assertEquals(0, $legacyItem->unregistered_count);

        $dev1 = $legacyItem->devices()->where('serial_number', 'VSOL-REC-001')->first();
        $this->assertNotNull($dev1);
        $this->assertEquals('AA:BB:CC:11:22:01', $dev1->mac_address);
        $this->assertEquals('in_stock', $dev1->status);
    }

    public function test_cannot_disable_serialized_flag_if_devices_exist(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Locked Tracked Switch',
            'category' => 'Other',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'in_stock',
        ]);

        InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'SWITCH-SN-01',
            'status' => 'in_stock',
        ]);

        // Attempt to update item and uncheck is_serialized
        $response = $this->actingAs($this->superAdmin)->put(route('admin.inventory.update', $item), [
            'name' => 'Locked Tracked Switch',
            'category' => 'Other',
            'unit' => 'pcs',
            'is_serialized' => '0',
        ]);

        $response->assertSessionHas('error');
        $item->refresh();
        $this->assertTrue($item->is_serialized);
    }

    public function test_complete_end_to_end_verification_scenario(): void
    {
        // 1. Create: Test Serial ONU 2 with 2 units
        $res1 = $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => 'Test Serial ONU 2 - E2E',
            'category' => 'ONU',
            'brand' => 'VSOL',
            'model' => 'V2802RH',
            'is_serialized' => '1',
            'unit' => 'pcs',
            'purchase_price' => 1200.00,
            'selling_price' => 1500.00,
            'quantity' => 2,
            'devices' => [
                ['serial_number' => 'VSOL-TEST-001', 'mac_address' => 'AA:BB:CC:DD:EE:01'],
                ['serial_number' => 'VSOL-TEST-002', 'mac_address' => 'AA:BB:CC:DD:EE:02'],
            ],
        ]);
        $res1->assertRedirect();

        $item = InventoryItem::where('name', 'Test Serial ONU 2 - E2E')->firstOrFail();
        $dev1 = InventoryDevice::where('serial_number', 'VSOL-TEST-001')->firstOrFail();
        $dev2 = InventoryDevice::where('serial_number', 'VSOL-TEST-002')->firstOrFail();

        // 3. Verify: Available = 2, Assigned = 0
        $this->assertEquals(2, $item->available_quantity);
        $this->assertEquals(0, $item->assigned_quantity);

        // 4. Assign VSOL-TEST-001 to a test customer
        $res2 = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'device_id' => $dev1->id,
        ]);
        $res2->assertRedirect();
        $item->refresh();
        $dev1->refresh();

        // 5. Verify: Available = 1, Assigned = 1
        $this->assertEquals(1, $item->available_quantity);
        $this->assertEquals(1, $item->assigned_quantity);
        $this->assertEquals('assigned', $dev1->status);

        // 6. Return VSOL-TEST-001
        $assignment = EquipmentAssignment::where('inventory_device_id', $dev1->id)->firstOrFail();
        $res3 = $this->actingAs($this->superAdmin)->post(route('admin.equipment.return', $assignment));
        $res3->assertRedirect();
        $item->refresh();
        $dev1->refresh();

        // 7. Verify: Available = 2, Assigned = 0
        $this->assertEquals(2, $item->available_quantity);
        $this->assertEquals(0, $item->assigned_quantity);
        $this->assertEquals('in_stock', $dev1->status);

        // 8. Stock Out VSOL-TEST-002
        $res4 = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_out',
            'quantity' => 1,
            'device_ids' => [$dev2->id],
            'notes' => 'Testing removal of unit 2',
        ]);
        $res4->assertRedirect();
        $item->refresh();
        $dev2->refresh();

        // 9. Verify: Available = 1
        $this->assertEquals(1, $item->available_quantity);
        $this->assertEquals('stocked_out', $dev2->status);

        // 10. Stock In a new physical ONU: VSOL-TEST-003, MAC AA:BB:CC:DD:EE:03
        $res5 = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_in',
            'quantity' => 1,
            'unit_price' => 1200.00,
            'notes' => 'Procured replacement unit',
            'devices' => [
                ['serial_number' => 'VSOL-TEST-003', 'mac_address' => 'AA:BB:CC:DD:EE:03'],
            ],
        ]);
        $res5->assertRedirect();
        $item->refresh();

        // 11. Verify: Available = 2
        $this->assertEquals(2, $item->available_quantity);
        $dev3 = InventoryDevice::where('serial_number', 'VSOL-TEST-003')->firstOrFail();
        $this->assertEquals('in_stock', $dev3->status);
        $this->assertEquals('AA:BB:CC:DD:EE:03', $dev3->mac_address);

        // 12. Confirm all device identities and complete history remain visible
        $this->assertEquals(3, $item->devices()->count());
        $this->assertEquals(2, $item->inStockDevices()->count());
        $this->assertEquals(1, $item->devices()->where('status', 'stocked_out')->count());
        $this->assertTrue($item->transactions()->where('transaction_type', 'stock_in')->exists());
        $this->assertTrue($item->transactions()->where('transaction_type', 'stock_out')->exists());
        $this->assertTrue($item->transactions()->where('transaction_type', 'assigned')->exists());
        $this->assertTrue($item->transactions()->where('transaction_type', 'returned')->exists());
    }

    // =========================================================================
    // DAMAGED / DEFECTIVE & REPAIR / RECOVERY WORKFLOW TESTS
    // =========================================================================

    public function test_in_stock_physical_device_can_be_marked_damaged(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Damageable ONU Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'purchase_price' => 1400.00,
            'quantity' => 2,
            'available_quantity' => 2,
            'damaged_quantity' => 0,
            'status' => 'in_stock',
        ]);

        $dev1 = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'DMG-DEV-01',
            'mac_address' => '00:11:22:33:44:AA',
            'status' => 'in_stock',
        ]);

        $dev2 = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'DMG-DEV-02',
            'mac_address' => '00:11:22:33:44:BB',
            'status' => 'in_stock',
        ]);

        // Mark DMG-DEV-01 as damaged
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'damaged',
            'device_id' => $dev1->id,
            'notes' => 'Optical port cracked during handling',
        ]);

        $response->assertRedirect();
        $item->refresh();
        $dev1->refresh();
        $dev2->refresh();

        // Check counts
        $this->assertEquals(1, $item->available_quantity);
        $this->assertEquals(1, $item->damaged_quantity);
        $this->assertEquals(1, $item->quantity);

        // Check device status
        $this->assertEquals('damaged', $dev1->status);
        $this->assertTrue($dev1->isDamaged());
        $this->assertStringContainsString('Optical port cracked', $dev1->notes);
        $this->assertEquals('in_stock', $dev2->status);

        // Check transaction history
        $txn = InventoryTransaction::where('inventory_item_id', $item->id)->where('transaction_type', 'damaged')->first();
        $this->assertNotNull($txn);
        $this->assertEquals(1, $txn->quantity);
        $this->assertEquals(1400.00, (float) $txn->unit_price);
        $this->assertEquals(1400.00, (float) $txn->total_price);
        $this->assertStringContainsString('DMG-DEV-01', $txn->notes);
        $this->assertStringContainsString('Optical port cracked', $txn->notes);
    }

    public function test_damaged_device_cannot_be_assigned(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Damaged Assign Guard Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'purchase_price' => 1200.00,
            'quantity' => 1,
            'available_quantity' => 0,
            'damaged_quantity' => 1,
            'status' => 'out_of_stock',
        ]);

        $dev = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'BROKEN-DEV-01',
            'status' => 'damaged',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'device_id' => $dev->id,
            'notes' => 'Attempting to deploy broken device',
        ]);

        $response->assertSessionHas('error');
        $dev->refresh();
        $this->assertEquals('damaged', $dev->status);
        $this->assertNull($dev->current_assignment_id);
    }

    public function test_damaged_device_cannot_be_marked_damaged_twice(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Double Damage Guard Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'in_stock',
        ]);

        $dev = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'DEV-ALREADY-DMG',
            'status' => 'damaged',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'damaged',
            'device_id' => $dev->id,
            'notes' => 'Damaging already damaged device',
        ]);

        $response->assertSessionHas('error');
    }

    public function test_assigned_device_cannot_be_marked_damaged_directly(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Assigned Damage Guard Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 1,
            'available_quantity' => 0,
            'assigned_quantity' => 1,
            'status' => 'out_of_stock',
        ]);

        $dev = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'ASSIGNED-DEV-01',
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'damaged',
            'device_id' => $dev->id,
            'notes' => 'Attempting to damage deployed device',
        ]);

        $response->assertSessionHas('error');
        $dev->refresh();
        $this->assertEquals('assigned', $dev->status);
    }

    public function test_stocked_out_device_cannot_be_marked_damaged(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Stocked Out Damage Guard Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 0,
            'available_quantity' => 0,
            'status' => 'out_of_stock',
        ]);

        $dev = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'RETIRED-DEV-01',
            'status' => 'stocked_out',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'damaged',
            'device_id' => $dev->id,
            'notes' => 'Attempting to damage retired device',
        ]);

        $response->assertSessionHas('error');
        $dev->refresh();
        $this->assertEquals('stocked_out', $dev->status);
    }

    public function test_serialized_item_requires_device_id_when_marking_damaged(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Missing Device ID Serialized Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'in_stock',
        ]);

        InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'SN-VALID-01',
            'status' => 'in_stock',
        ]);

        // Attempting to mark damaged without device_id
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'damaged',
            'quantity' => 1,
            'notes' => 'Anonymous damage on serialized item',
        ]);

        $response->assertSessionHas('error');
        $item->refresh();
        $this->assertEquals(0, $item->damaged_quantity);
        $this->assertEquals(1, $item->available_quantity);
    }

    public function test_damaged_device_can_be_repaired_and_restored_to_stock(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Repairable ONU Item',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'purchase_price' => 1500.00,
            'quantity' => 1,
            'available_quantity' => 0,
            'damaged_quantity' => 1,
            'status' => 'out_of_stock',
        ]);

        $dev = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'REPAIR-DEV-01',
            'mac_address' => 'AA:BB:CC:DD:EE:77',
            'status' => 'damaged',
            'notes' => 'Damaged: Splicing failure',
        ]);

        // Restore / repair the device
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.repair', $item), [
            'device_id' => $dev->id,
            'notes' => 'Optical pigtail re-spliced and tested OK at -18dBm',
        ]);

        $response->assertRedirect();
        $item->refresh();
        $dev->refresh();

        // Assert count restoration
        $this->assertEquals(1, $item->available_quantity);
        $this->assertEquals(0, $item->damaged_quantity);
        $this->assertEquals(2, $item->quantity);
        $this->assertEquals('in_stock', $item->status);
        $this->assertEquals('in_stock', $dev->status);
        $this->assertTrue($dev->isInStock());
        $this->assertStringContainsString('re-spliced', $dev->notes);

        // Assert transaction ledger recorded
        $txn = InventoryTransaction::where('inventory_item_id', $item->id)->where('transaction_type', 'repaired')->first();
        $this->assertNotNull($txn);
        $this->assertEquals(1, $txn->quantity);
        $this->assertEquals(1500.00, (float) $txn->unit_price);
        $this->assertStringContainsString('REPAIR-DEV-01', $txn->notes);
        $this->assertStringContainsString('re-spliced', $txn->notes);

        // Assert device can now be assigned
        $assignRes = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'device_id' => $dev->id,
        ]);
        $assignRes->assertRedirect();
        $dev->refresh();
        $this->assertEquals('assigned', $dev->status);
    }

    public function test_bulk_inventory_can_be_marked_damaged_and_repaired(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'SC-APC Fast Connectors',
            'category' => 'Connector',
            'unit' => 'boxes',
            'is_serialized' => false,
            'purchase_price' => 350.00,
            'quantity' => 10,
            'available_quantity' => 10,
            'damaged_quantity' => 0,
            'status' => 'in_stock',
        ]);

        // Mark 3 boxes damaged
        $dmgRes = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'damaged',
            'quantity' => 3,
            'notes' => 'Water damage in storage warehouse',
        ]);
        $dmgRes->assertRedirect();
        $item->refresh();

        $this->assertEquals(7, $item->available_quantity);
        $this->assertEquals(3, $item->damaged_quantity);
        $this->assertEquals(7, $item->quantity);

        // Restore 2 boxes repaired
        $repairRes = $this->actingAs($this->superAdmin)->post(route('admin.inventory.repair', $item), [
            'quantity' => 2,
            'notes' => 'Vendor replaced 2 defective boxes under warranty',
        ]);
        $repairRes->assertRedirect();
        $item->refresh();

        $this->assertEquals(9, $item->available_quantity);
        $this->assertEquals(1, $item->damaged_quantity);
        $this->assertEquals(9, $item->quantity);
    }

    public function test_unauthorized_user_cannot_mark_device_damaged_or_repaired(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Permission Test ONU',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'in_stock',
        ]);

        $dev = InventoryDevice::create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'serial_number' => 'UNAUTH-DEV-01',
            'status' => 'in_stock',
        ]);

        // Normal technician without inventory.manage permission
        $unauthorizedUser = User::factory()->create([
            'user_type' => 'technician',
            'status' => 'active',
        ]);

        $dmgRes = $this->actingAs($unauthorizedUser)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'damaged',
            'device_id' => $dev->id,
            'notes' => 'Unauthorized attempt',
        ]);
        $dmgRes->assertForbidden();

        $repairRes = $this->actingAs($unauthorizedUser)->post(route('admin.inventory.repair', $item), [
            'device_id' => $dev->id,
            'notes' => 'Unauthorized attempt',
        ]);
        $repairRes->assertForbidden();
    }
}
