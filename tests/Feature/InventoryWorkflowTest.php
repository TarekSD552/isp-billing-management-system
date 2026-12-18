<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\EquipmentAssignment;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $billingOfficer;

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

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur Area', 'code' => 'MIR-01']);
        $this->package = Package::first() ?? Package::create(['name' => 'Fiber 20M', 'price' => 800.00, 'speed_mbps' => 20]);

        // Customer
        $customerUser = User::create([
            'name' => 'Test Customer',
            'email' => 'customer.inv@test.local',
            'phone' => '01811111111',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $customerUser->id,
            'customer_code' => 'RNG-INV01',
            'full_name' => 'Test Customer',
            'phone' => '01811111111',
            'email' => 'customer.inv@test.local',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_rate' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'test_inv_user',
            'pppoe_password' => 'secret123',
            'status' => 'active',
        ]);

        // Admin-tier: Billing Officer (No inventory.manage in billing-officer role — should get 403 on inventory)
        $billingRole = Role::where('slug', 'billing-officer')->first();
        $this->billingOfficer = User::create([
            'name' => 'Billing Officer Jane',
            'email' => 'billing.jane@rongdhonu.net',
            'phone' => '01722222222',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($billingRole) {
            $this->billingOfficer->roles()->sync([$billingRole->id]);
        }

        // Admin-tier: Field Technician (has inventory.manage via technician role)
        $techRole = Role::where('slug', 'technician')->first();
        $this->technician = User::create([
            'name' => 'Technician Tarek',
            'email' => 'tech.tarek@rongdhonu.net',
            'phone' => '01733333333',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($techRole) {
            $this->technician->roles()->sync([$techRole->id]);
        }
    }

    // =========================================================================
    // 1. INVENTORY CRUD & VALIDATION
    // =========================================================================

    public function test_admin_can_create_inventory_item_with_initial_stock_and_audit_log(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => 'VSOL 1-Port EPON ONU',
            'category' => 'ONU',
            'brand' => 'VSOL',
            'model' => 'V2801SG',
            'is_serialized' => '1',
            'unit' => 'pcs',
            'purchase_price' => 1250.00,
            'selling_price' => 1500.00,
            'quantity' => 10,
            'supplier' => 'FiberTech BD',
            'purchase_date' => '2026-09-01',
            'warranty_months' => 12,
            'notes' => 'Bulk batch from distributor',
        ]);

        $response->assertRedirect();
        $item = InventoryItem::where('name', 'VSOL 1-Port EPON ONU')->first();
        $this->assertNotNull($item);
        $this->assertStringStartsWith('ITEM-', $item->item_code);
        $this->assertEquals(10, $item->quantity);
        $this->assertEquals(10, $item->available_quantity);
        $this->assertEquals(0, $item->assigned_quantity);
        $this->assertTrue($item->is_serialized);
        $this->assertEquals('in_stock', $item->status);
        $this->assertEquals(1250.00, (float) $item->purchase_price);

        // Verify initial stock transaction recorded
        $txn = InventoryTransaction::where('inventory_item_id', $item->id)->first();
        $this->assertNotNull($txn);
        $this->assertEquals('stock_in', $txn->transaction_type);
        $this->assertEquals(10, $txn->quantity);
        $this->assertEquals(12500.00, (float) $txn->total_price);

        // Verify audit log
        $this->assertTrue(AuditLog::where('event', 'inventory.item_created')->where('auditable_id', $item->id)->exists());
    }

    public function test_inventory_item_validation_rules(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.store'), [
            'name' => '',
            'category' => '',
            'unit' => '',
            'purchase_price' => -50,
            'quantity' => -5,
        ]);

        $response->assertSessionHasErrors(['name', 'category', 'unit', 'purchase_price', 'quantity']);
        $this->assertEquals(0, InventoryItem::count());
    }

    public function test_admin_can_view_inventory_index_and_details(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'MikroTik hEX S Router',
            'category' => 'Router',
            'brand' => 'MikroTik',
            'model' => 'RB760iGS',
            'unit' => 'pcs',
            'purchase_price' => 6500.00,
            'selling_price' => 7500.00,
            'quantity' => 5,
            'available_quantity' => 5,
            'status' => 'in_stock',
        ]);

        // Index view with search and metrics
        $indexRes = $this->actingAs($this->superAdmin)->get(route('admin.inventory.index', ['search' => 'hEX S']));
        $indexRes->assertOk();
        $indexRes->assertSee('MikroTik hEX S Router');
        $indexRes->assertSee($item->item_code);

        // Detail show view
        $showRes = $this->actingAs($this->superAdmin)->get(route('admin.inventory.show', $item));
        $showRes->assertOk();
        $showRes->assertSee('RB760iGS');
        $showRes->assertSee('Available in Stock');
    }

    public function test_admin_can_update_inventory_item(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Cat6 Roll Original',
            'category' => 'LAN Cable',
            'unit' => 'rolls',
            'purchase_price' => 4500.00,
            'quantity' => 2,
            'available_quantity' => 2,
            'status' => 'in_stock',
        ]);

        $response = $this->actingAs($this->superAdmin)->put(route('admin.inventory.update', $item), [
            'name' => 'Cat6 Roll Schneider High Grade',
            'category' => 'LAN Cable',
            'brand' => 'Schneider',
            'unit' => 'rolls',
            'purchase_price' => 5200.00,
            'selling_price' => 6000.00,
        ]);

        $response->assertRedirect();
        $this->assertEquals('Cat6 Roll Schneider High Grade', $item->fresh()->name);
        $this->assertEquals('Schneider', $item->fresh()->brand);
        $this->assertEquals(5200.00, (float) $item->fresh()->purchase_price);

        // Verify audit log
        $this->assertTrue(AuditLog::where('event', 'inventory.item_updated')->where('auditable_id', $item->id)->exists());
    }

    public function test_safe_delete_prevents_deleting_item_with_active_assignments(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Active Deployed ONU',
            'category' => 'ONU',
            'unit' => 'pcs',
            'quantity' => 1,
            'available_quantity' => 0,
            'assigned_quantity' => 1,
            'status' => 'out_of_stock',
        ]);

        EquipmentAssignment::create([
            'inventory_item_id' => $item->id,
            'serial_number' => 'ACTIVE-ONU-SN101',
            'assignee_type' => Customer::class,
            'assignee_id' => $this->customer->id,
            'assigned_at' => now(),
            'status' => 'active',
        ]);

        // Attempt deletion -> Must be blocked
        $response = $this->actingAs($this->superAdmin)->delete(route('admin.inventory.destroy', $item));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id]);
    }

    public function test_admin_can_delete_inventory_item_without_active_assignments(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Obsolete Patch Cord',
            'category' => 'Connector',
            'unit' => 'pcs',
            'quantity' => 0,
            'available_quantity' => 0,
            'status' => 'out_of_stock',
        ]);

        $response = $this->actingAs($this->superAdmin)->delete(route('admin.inventory.destroy', $item));
        $response->assertRedirect();
        $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
        $this->assertTrue(AuditLog::where('event', 'inventory.item_deleted')->exists());
    }

    // =========================================================================
    // 2. STOCK MOVEMENTS (STOCK IN, STOCK OUT, DAMAGED, CONCURRENCY)
    // =========================================================================

    public function test_stock_in_increases_quantity_and_records_transaction(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Fast Connector SC/UPC',
            'category' => 'Connector',
            'unit' => 'pcs',
            'purchase_price' => 25.00,
            'quantity' => 50,
            'available_quantity' => 50,
            'status' => 'in_stock',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_in',
            'quantity' => 100,
            'unit_price' => 25.00,
            'notes' => 'Shipment received from Chittagong port',
        ]);

        $response->assertRedirect();
        $this->assertEquals(150, $item->fresh()->quantity);
        $this->assertEquals(150, $item->fresh()->available_quantity);
        $this->assertEquals('in_stock', $item->fresh()->status);

        $txn = InventoryTransaction::where('inventory_item_id', $item->id)->latest()->first();
        $this->assertNotNull($txn);
        $this->assertEquals('stock_in', $txn->transaction_type);
        $this->assertEquals(100, $txn->quantity);
        $this->assertEquals(2500.00, (float) $txn->total_price);
        $this->assertTrue(AuditLog::where('event', 'inventory.stock_in')->where('auditable_id', $item->id)->exists());
    }

    public function test_stock_out_decreases_quantity_and_records_transaction(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Fiber Drop Cable 2-Core',
            'category' => 'Fiber Cable',
            'unit' => 'meters',
            'purchase_price' => 15.00,
            'quantity' => 1000,
            'available_quantity' => 1000,
            'status' => 'in_stock',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_out',
            'quantity' => 250,
            'notes' => 'Dispatched to Mirpur sub-zone',
        ]);

        $response->assertRedirect();
        $this->assertEquals(750, $item->fresh()->quantity);
        $this->assertEquals(750, $item->fresh()->available_quantity);

        $txn = InventoryTransaction::where('inventory_item_id', $item->id)->latest()->first();
        $this->assertEquals('stock_out', $txn->transaction_type);
        $this->assertEquals(250, $txn->quantity);
        $this->assertEquals(3750.00, (float) $txn->total_price);
    }

    public function test_stock_out_prevents_negative_or_insufficient_stock(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Core Switch 24-Port',
            'category' => 'Router',
            'unit' => 'pcs',
            'purchase_price' => 18000.00,
            'quantity' => 2,
            'available_quantity' => 2,
            'status' => 'in_stock',
        ]);

        // Attempting to remove 5 units when only 2 are available
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_out',
            'quantity' => 5,
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(2, $item->fresh()->quantity);
        $this->assertEquals(2, $item->fresh()->available_quantity);
    }

    public function test_mark_damaged_stock_updates_quantities_safely(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => '12V 1A Power Adapter',
            'category' => 'Power Supply',
            'unit' => 'pcs',
            'purchase_price' => 180.00,
            'quantity' => 20,
            'available_quantity' => 20,
            'damaged_quantity' => 0,
            'status' => 'in_stock',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'damaged',
            'quantity' => 3,
            'notes' => 'Thunderstorm surge damage',
        ]);

        $response->assertRedirect();
        $this->assertEquals(17, $item->fresh()->quantity);
        $this->assertEquals(17, $item->fresh()->available_quantity);
        $this->assertEquals(3, $item->fresh()->damaged_quantity);
    }

    // =========================================================================
    // 3. EQUIPMENT ASSIGNMENT & RETURN WORKFLOW
    // =========================================================================

    public function test_equipment_assignment_to_customer_and_installation(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'BDCOM 1501C EPON ONU',
            'category' => 'ONU',
            'is_serialized' => true,
            'unit' => 'pcs',
            'purchase_price' => 1300.00,
            'quantity' => 5,
            'available_quantity' => 5,
            'assigned_quantity' => 0,
            'status' => 'in_stock',
        ]);

        // Assign to Customer
        $response = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'serial_number' => 'BDCOM-ONU-99001',
            'mac_address' => '00:1A:2B:3C:4D:5E',
            'notes' => 'Assigned during home installation',
        ]);

        $response->assertRedirect();
        $this->assertEquals(4, $item->fresh()->available_quantity);
        $this->assertEquals(1, $item->fresh()->assigned_quantity);

        $assignment = EquipmentAssignment::where('serial_number', 'BDCOM-ONU-99001')->first();
        $this->assertNotNull($assignment);
        $this->assertEquals('active', $assignment->status);
        $this->assertEquals(Customer::class, $assignment->assignee_type);
        $this->assertEquals($this->customer->id, $assignment->assignee_id);

        // Verify audit log
        $this->assertTrue(AuditLog::where('event', 'inventory.assigned')->where('auditable_id', $item->id)->exists());
    }

    public function test_serialized_item_requires_serial_number_and_prevents_duplicate_assignment(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'TP-Link Archer C6',
            'category' => 'Router',
            'is_serialized' => true,
            'unit' => 'pcs',
            'quantity' => 5,
            'available_quantity' => 5,
            'status' => 'in_stock',
        ]);

        // 1. Missing serial number on serialized item is rejected
        $missingSnRes = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'serial_number' => '', // Blank
        ]);
        $missingSnRes->assertSessionHas('error');
        $this->assertEquals(5, $item->fresh()->available_quantity);

        // 2. Successful first assignment
        $firstRes = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'serial_number' => 'TPL-C6-SN777',
        ]);
        $firstRes->assertRedirect();
        $this->assertEquals(4, $item->fresh()->available_quantity);

        // 3. Duplicate assignment with the same active serial number is prevented
        $duplicateRes = $this->actingAs($this->superAdmin)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'serial_number' => 'TPL-C6-SN777',
        ]);
        $duplicateRes->assertSessionHas('error');
        $this->assertEquals(4, $item->fresh()->available_quantity);
    }

    public function test_return_equipment_restores_available_stock_and_marks_returned(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Rental Fiber Media Converter',
            'category' => 'Other',
            'unit' => 'pcs',
            'purchase_price' => 850.00,
            'quantity' => 3,
            'available_quantity' => 2,
            'assigned_quantity' => 1,
            'status' => 'in_stock',
        ]);

        $assignment = EquipmentAssignment::create([
            'inventory_item_id' => $item->id,
            'serial_number' => 'MC-SN-1234',
            'assignee_type' => Customer::class,
            'assignee_id' => $this->customer->id,
            'assigned_at' => now()->subMonths(2),
            'status' => 'active',
        ]);

        // Process return
        $response = $this->actingAs($this->superAdmin)->post(route('admin.equipment.return', $assignment), [
            'notes' => 'Customer migrated to direct optical GPON',
        ]);

        $response->assertRedirect();
        $this->assertEquals(3, $item->fresh()->available_quantity);
        $this->assertEquals(0, $item->fresh()->assigned_quantity);
        $this->assertEquals('returned', $assignment->fresh()->status);
        $this->assertNotNull($assignment->fresh()->returned_at);

        // Verify audit log
        $this->assertTrue(AuditLog::where('event', 'inventory.returned')->where('auditable_id', $item->id)->exists());
    }

    public function test_cannot_return_already_returned_equipment(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Test Item',
            'category' => 'Other',
            'unit' => 'pcs',
            'quantity' => 1,
            'available_quantity' => 1,
            'assigned_quantity' => 0,
        ]);

        $assignment = EquipmentAssignment::create([
            'inventory_item_id' => $item->id,
            'assignee_type' => Customer::class,
            'assignee_id' => $this->customer->id,
            'assigned_at' => now()->subDays(5),
            'returned_at' => now(),
            'status' => 'returned',
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.equipment.return', $assignment));
        $response->assertSessionHas('error');
        $this->assertEquals(1, $item->fresh()->available_quantity);
    }

    // =========================================================================
    // 4. RBAC & PERMISSION TESTS
    // =========================================================================

    public function test_rbac_staff_without_inventory_permission_cannot_access_inventory(): void
    {
        // Billing officer without inventory.manage
        $response = $this->actingAs($this->billingOfficer)->get(route('admin.inventory.index'));
        $response->assertStatus(403);

        // Cannot create
        $createRes = $this->actingAs($this->billingOfficer)->get(route('admin.inventory.create'));
        $createRes->assertStatus(403);

        $storeRes = $this->actingAs($this->billingOfficer)->post(route('admin.inventory.store'), [
            'name' => 'Unauthorized Item',
            'category' => 'Router',
            'unit' => 'pcs',
        ]);
        $storeRes->assertStatus(403);
    }

    public function test_rbac_technician_can_view_assign_return_but_cannot_create_or_delete_catalog_items(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'Field Drop Cable',
            'category' => 'Fiber Cable',
            'unit' => 'meters',
            'purchase_price' => 12.00,
            'quantity' => 500,
            'available_quantity' => 500,
            'status' => 'in_stock',
        ]);

        // 1. Technician CAN view inventory list and item details
        $viewRes = $this->actingAs($this->technician)->get(route('admin.inventory.show', $item));
        $viewRes->assertOk();

        // 2. Technician CAN dispatch / assign equipment to customer
        $assignRes = $this->actingAs($this->technician)->post(route('admin.inventory.assign', $item), [
            'assignee_type' => 'customer',
            'assignee_id' => $this->customer->id,
            'notes' => 'Technician field dispatch',
        ]);
        $assignRes->assertRedirect();
        $this->assertEquals(499, $item->fresh()->available_quantity);

        // 3. Technician CANNOT create new catalog items
        $createRes = $this->actingAs($this->technician)->get(route('admin.inventory.create'));
        $createRes->assertStatus(403);

        $storeRes = $this->actingAs($this->technician)->post(route('admin.inventory.store'), [
            'name' => 'Unauthorized Tech Item',
            'category' => 'Router',
            'unit' => 'pcs',
        ]);
        $storeRes->assertStatus(403);

        // 4. Technician CANNOT delete inventory items
        $delRes = $this->actingAs($this->technician)->delete(route('admin.inventory.destroy', $item));
        $delRes->assertStatus(403);
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id]);
    }

    public function test_inventory_financial_calculations_are_exact(): void
    {
        $item = InventoryItem::create([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'SFP+ 10G Optical Transceiver',
            'category' => 'Other',
            'unit' => 'pcs',
            'purchase_price' => 3750.50,
            'selling_price' => 4500.00,
            'quantity' => 4,
            'available_quantity' => 4,
            'status' => 'in_stock',
        ]);

        // Stock in 6 additional units
        $this->actingAs($this->superAdmin)->post(route('admin.inventory.transaction', $item), [
            'transaction_type' => 'stock_in',
            'quantity' => 6,
            'unit_price' => 3750.50,
        ]);

        $txn = InventoryTransaction::where('inventory_item_id', $item->id)->latest()->first();
        $this->assertEquals(6, $txn->quantity);
        $this->assertEquals(3750.50, (float) $txn->unit_price);
        $this->assertEquals(22503.00, (float) $txn->total_price); // 6 * 3750.50 = 22,503.00
    }
}
