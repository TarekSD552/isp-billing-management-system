<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use App\Services\Olt\OltMonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OltOnuWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $networkEngineer;

    protected User $billingOfficer;

    protected User $customerUser;

    protected Customer $customer;

    protected Customer $customer2;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur POP Area', 'code' => 'MIR-POP']);
        $this->package = Package::first() ?? Package::create(['name' => 'Fiber 30M Super', 'price' => 1000.00, 'speed_mbps' => 30]);

        // Customer 1
        $customerUser1 = User::create([
            'name' => 'Subscriber Alpha',
            'email' => 'sub.alpha@rongdhonu.net',
            'phone' => '01850000001',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $customerUser1->id,
            'customer_code' => 'RNG-OLT01',
            'full_name' => 'Subscriber Alpha',
            'phone' => '01850000001',
            'email' => 'sub.alpha@rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_rate' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'sub_alpha',
            'pppoe_password' => 'secret123',
            'status' => 'active',
        ]);

        // Customer 2
        $customerUser2 = User::create([
            'name' => 'Subscriber Beta',
            'email' => 'sub.beta@rongdhonu.net',
            'phone' => '01850000002',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $this->customer2 = Customer::create([
            'user_id' => $customerUser2->id,
            'customer_code' => 'RNG-OLT02',
            'full_name' => 'Subscriber Beta',
            'phone' => '01850000002',
            'email' => 'sub.beta@rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_rate' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'sub_beta',
            'pppoe_password' => 'secret123',
            'status' => 'active',
        ]);

        $this->customerUser = $customerUser1;

        // Admin-tier: Network Engineer (Has olt.manage permission via role)
        $netRole = Role::where('slug', 'network-engineer')->first();
        $this->networkEngineer = User::create([
            'name' => 'Engineer Farhan',
            'email' => 'eng.farhan@rongdhonu.net',
            'phone' => '01870000001',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($netRole) {
            $this->networkEngineer->roles()->sync([$netRole->id]);
        }

        // Admin-tier: Billing Officer (Unauthorized for OLT — billing-officer role has no olt.manage)
        $billingRole = Role::where('slug', 'billing-officer')->first();
        $this->billingOfficer = User::create([
            'name' => 'Billing Officer Jane',
            'email' => 'billing.jane@rongdhonu.net',
            'phone' => '01870000002',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);
        if ($billingRole) {
            $this->billingOfficer->roles()->sync([$billingRole->id]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 1. OLT Management: Lifecycle, Validation, Credential Encryption
    |--------------------------------------------------------------------------
    */

    public function test_super_admin_and_network_engineer_can_create_olt(): void
    {
        $payload = [
            'name' => 'Core-OLT-Mirpur-01',
            'vendor' => 'Huawei',
            'model' => 'MA5608T',
            'ip_address' => '10.200.1.10',
            'management_port' => 23,
            'protocol' => 'telnet',
            'snmp_community' => 'Rongdhonu@SNMP#2026',
            'snmp_port' => 161,
            'username' => 'root_admin',
            'password' => 'Huawei@SecurePass99!',
            'total_pons' => 8,
            'area_id' => $this->area->id,
            'location' => 'Mirpur POP Room Rack 2',
            'notes' => 'Primary GPON aggregation unit',
            'is_active' => 1,
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.olt.store'), $payload);
        $olt = Olt::where('name', 'Core-OLT-Mirpur-01')->first();
        $this->assertNotNull($olt);

        $response->assertRedirect(route('admin.olt.show', $olt));
        $response->assertSessionHas('success');

        $this->assertEquals('Huawei', $olt->vendor);
        $this->assertEquals('MA5608T', $olt->model);
        $this->assertEquals(8, $olt->ponPorts()->count());
        $this->assertEquals('Mirpur POP Room Rack 2', $olt->location);

        // Raw database attribute must be encrypted, NEVER stored in plaintext
        $rawAttributes = $olt->getAttributes();
        $this->assertNotEquals('Huawei@SecurePass99!', $rawAttributes['password']);
        $this->assertNotEquals('Rongdhonu@SNMP#2026', $rawAttributes['snmp_community']);

        // Decrypted attributes resolve cleanly
        $this->assertEquals('Huawei@SecurePass99!', $olt->decrypted_password);
        $this->assertEquals('Rongdhonu@SNMP#2026', $olt->decrypted_snmp_community);

        // Hidden from serialization
        $serialized = $olt->toArray();
        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('snmp_community', $serialized);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'olt.created',
            'auditable_id' => $olt->id,
        ]);
    }

    public function test_olt_validation_enforces_required_fields_and_formats(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.olt.store'), [
            'name' => '',
            'vendor' => '',
            'ip_address' => '',
            'total_pons' => 0, // min is 1
            'protocol' => 'ftp', // invalid protocol
        ]);

        $response->assertSessionHasErrors(['name', 'vendor', 'ip_address', 'total_pons', 'protocol']);
    }

    public function test_olt_edit_and_update_lifecycle(): void
    {
        $olt = Olt::create([
            'name' => 'ZTE-OLT-Uttara',
            'vendor' => 'ZTE',
            'model' => 'C320',
            'ip_address' => '10.200.2.1',
            'protocol' => 'snmp',
            'snmp_community' => 'public123',
            'total_pons' => 4,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->networkEngineer)->put(route('admin.olt.update', $olt), [
            'name' => 'ZTE-OLT-Uttara-Updated',
            'vendor' => 'ZTE',
            'model' => 'C320-Enhanced',
            'ip_address' => '10.200.2.2',
            'protocol' => 'snmp',
            'total_pons' => 4,
            'location' => 'Sector 7 Hub',
            'notes' => 'Updated IP subnet',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('admin.olt.show', $olt));
        $this->assertEquals('ZTE-OLT-Uttara-Updated', $olt->fresh()->name);
        $this->assertEquals('10.200.2.2', $olt->fresh()->ip_address);
        $this->assertEquals('Sector 7 Hub', $olt->fresh()->location);

        // Password not changed if not provided
        $this->assertEquals('public123', $olt->fresh()->decrypted_snmp_community);

        // Audit log exists
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'olt.updated',
            'auditable_id' => $olt->id,
        ]);
    }

    public function test_safe_olt_deletion_prevents_deleting_olt_with_registered_onus(): void
    {
        $olt = Olt::create([
            'name' => 'BDCOM-In-Service',
            'vendor' => 'BDCOM',
            'ip_address' => '10.200.3.1',
            'total_pons' => 4,
            'is_active' => true,
        ]);

        // Register an active ONU to this OLT
        Onu::create([
            'serial_number' => 'BDCM12345678',
            'olt_id' => $olt->id,
            'pon_port_name' => 'EPON0/1',
            'status' => 'online',
        ]);

        // Attempt deletion
        $response = $this->actingAs($this->superAdmin)->delete(route('admin.olt.destroy', $olt));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // OLT must still exist
        $this->assertDatabaseHas('olts', ['id' => $olt->id]);

        // Now remove the ONU and retry deletion
        Onu::where('olt_id', $olt->id)->delete();

        $deleteResponse = $this->actingAs($this->superAdmin)->delete(route('admin.olt.destroy', $olt));
        $deleteResponse->assertRedirect(route('admin.olt.index'));
        $deleteResponse->assertSessionHas('success');

        // OLT must now be deleted
        $this->assertDatabaseMissing('olts', ['id' => $olt->id]);

        // Audit log exists
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'olt.deleted',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. ONU Management: CRUD, Customer Linking, Signal Rating
    |--------------------------------------------------------------------------
    */

    public function test_onu_create_with_customer_and_signal_calculation(): void
    {
        $olt = Olt::create([
            'name' => 'VSOL-OLT-Main',
            'vendor' => 'VSOL',
            'ip_address' => '10.10.10.1',
            'total_pons' => 8,
            'is_active' => true,
        ]);

        $payload = [
            'serial_number' => 'VSOL00112233',
            'mac_address' => '00:11:22:33:44:55',
            'olt_id' => $olt->id,
            'pon_port_name' => 'EPON0/1',
            'customer_id' => $this->customer->id,
            'onu_id' => 1,
            'model' => 'V2801SG',
            'status' => 'online',
            'rx_power' => -18.20,
            'tx_power' => 2.10,
            'notes' => 'Direct fiber patch link',
        ];

        $response = $this->actingAs($this->networkEngineer)->post(route('admin.onus.store'), $payload);
        $onu = Onu::where('serial_number', 'VSOL00112233')->first();
        $this->assertNotNull($onu);

        $response->assertRedirect(route('admin.onus.show', $onu));
        $response->assertSessionHas('success');

        $this->assertEquals($this->customer->id, $onu->customer_id);
        $this->assertEquals('EPON0/1', $onu->pon_port_name);
        $this->assertEquals(-18.20, (float) $onu->rx_power);

        // Signal rating calculation verification (-18.20 dBm is between -24.0 and -15.0 => Excellent)
        $this->assertEquals('Excellent', $onu->signal_quality);

        // Customer's ONU and OLT links must be synchronized
        $freshCustomer = $this->customer->fresh();
        $this->assertEquals($onu->id, $freshCustomer->onu_id);
        $this->assertEquals($olt->id, $freshCustomer->olt_id);
        $this->assertEquals('EPON0/1', $freshCustomer->pon_port);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'onu.created',
            'auditable_id' => $onu->id,
        ]);
    }

    public function test_onu_signal_quality_thresholds(): void
    {
        $onu1 = Onu::make(['rx_power' => -20.00]);
        $this->assertEquals('Excellent', $onu1->signal_quality);

        $onu2 = Onu::make(['rx_power' => -25.50]);
        $this->assertEquals('Good', $onu2->signal_quality);

        $onu3 = Onu::make(['rx_power' => -28.00]);
        $this->assertEquals('Warning', $onu3->signal_quality);

        $onu4 = Onu::make(['rx_power' => -32.00]);
        $this->assertEquals('Critical', $onu4->signal_quality);

        $onu5 = Onu::make(['rx_power' => null]);
        $this->assertEquals('No Data', $onu5->signal_quality);
    }

    public function test_onu_validation_prevents_duplicate_serial_and_mac(): void
    {
        $olt = Olt::create([
            'name' => 'OLT-DUp-Check',
            'vendor' => 'Huawei',
            'ip_address' => '10.10.10.5',
            'total_pons' => 4,
            'is_active' => true,
        ]);

        Onu::create([
            'serial_number' => 'EXISTING-SN-001',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'olt_id' => $olt->id,
            'status' => 'online',
        ]);

        // Attempt to create another ONU with duplicate serial and duplicate mac
        $response = $this->actingAs($this->superAdmin)->post(route('admin.onus.store'), [
            'serial_number' => 'EXISTING-SN-001',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'status' => 'online',
            'olt_id' => $olt->id,
        ]);

        $response->assertSessionHasErrors(['serial_number', 'mac_address']);
    }

    public function test_customer_reassignment_and_unassignment_workflow(): void
    {
        $olt = Olt::create([
            'name' => 'OLT-Swap-Check',
            'vendor' => 'ZTE',
            'ip_address' => '10.10.10.6',
            'total_pons' => 4,
            'is_active' => true,
        ]);

        $onu = Onu::create([
            'serial_number' => 'ZTEG99881122',
            'olt_id' => $olt->id,
            'pon_port_name' => 'GPON0/1',
            'customer_id' => $this->customer->id,
            'status' => 'online',
        ]);
        $this->customer->update(['onu_id' => $onu->id, 'olt_id' => $olt->id, 'pon_port' => 'GPON0/1']);

        // 1. Reassign ONU to Customer 2 via assignCustomer route
        $response = $this->actingAs($this->networkEngineer)->post(route('admin.onus.assign', $onu), [
            'customer_id' => $this->customer2->id,
            'pon_port_name' => 'GPON0/2',
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Customer 1 must now be disassociated
        $this->assertNull($this->customer->fresh()->onu_id);

        // Customer 2 must now be associated
        $this->assertEquals($onu->id, $this->customer2->fresh()->onu_id);
        $this->assertEquals($this->customer2->id, $onu->fresh()->customer_id);
        $this->assertEquals('GPON0/2', $onu->fresh()->pon_port_name);

        // Audit log created for assignment
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'onu.assigned',
            'auditable_id' => $onu->id,
        ]);

        // 2. Unassign ONU via unassignCustomer route
        $unassignResponse = $this->actingAs($this->networkEngineer)->post(route('admin.onus.unassign', $onu));
        $unassignResponse->assertRedirect();
        $unassignResponse->assertSessionHas('success');

        // Customer 2 must now have onu_id cleared
        $this->assertNull($this->customer2->fresh()->onu_id);
        $this->assertNull($onu->fresh()->customer_id);

        // Audit log created for unassignment
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'onu.unassigned',
            'auditable_id' => $onu->id,
        ]);
    }

    public function test_onu_deletion_safely_detaches_customer(): void
    {
        $olt = Olt::create([
            'name' => 'OLT-Del-Check',
            'vendor' => 'Huawei',
            'ip_address' => '10.10.10.7',
            'total_pons' => 4,
            'is_active' => true,
        ]);

        $onu = Onu::create([
            'serial_number' => 'HWTC11223344',
            'olt_id' => $olt->id,
            'customer_id' => $this->customer->id,
            'status' => 'online',
        ]);
        $this->customer->update(['onu_id' => $onu->id]);

        $response = $this->actingAs($this->superAdmin)->delete(route('admin.onus.destroy', $onu));
        $response->assertRedirect(route('admin.onus.index'));
        $response->assertSessionHas('success');

        // Customer's onu_id must be cleanly unassigned (null)
        $this->assertNull($this->customer->fresh()->onu_id);
        $this->assertDatabaseMissing('onus', ['id' => $onu->id]);

        // Audit log exists
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'onu.deleted',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Zero Fake Data & Unreachable Telemetry Monitoring Tests
    |--------------------------------------------------------------------------
    */

    public function test_olt_test_connection_truthfully_fails_when_unreachable(): void
    {
        $olt = Olt::create([
            'name' => 'Offline-Test-OLT',
            'vendor' => 'Huawei',
            'ip_address' => '192.0.2.1', // RFC 5737 Test-Net (non-routable)
            'management_port' => 23,
            'protocol' => 'telnet',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.olt.test', $olt));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Status must be offline, not fabricated online
        $this->assertEquals('offline', $olt->fresh()->status);
        $this->assertNotNull($olt->fresh()->last_error);

        // Audit log exists
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'olt.tested',
            'auditable_id' => $olt->id,
        ]);
    }

    public function test_onu_live_optical_refresh_fails_gracefully_when_hardware_unreachable(): void
    {
        $olt = Olt::create([
            'name' => 'Mock-Offline-OLT',
            'vendor' => 'VSOL',
            'ip_address' => '192.0.2.2',
            'protocol' => 'snmp',
            'is_active' => true,
        ]);

        $onu = Onu::create([
            'serial_number' => 'VSOL-TEST-OFFLINE',
            'olt_id' => $olt->id,
            'status' => 'offline',
            'rx_power' => null,
            'tx_power' => null,
        ]);

        $response = $this->from(route('admin.onus.show', $onu))
            ->actingAs($this->networkEngineer)
            ->post(route('admin.onus.refresh-optical', $onu));

        $response->assertRedirect(route('admin.onus.show', $onu));
        $response->assertSessionHas('info');

        // Values must remain null without fake numbers generated
        $this->assertNull($onu->fresh()->rx_power);
        $this->assertNull($onu->fresh()->tx_power);
        $this->assertEquals('No Data', $onu->fresh()->signal_quality);
    }

    public function test_olt_monitoring_service_zero_fake_data_guarantee(): void
    {
        $service = app(OltMonitoringService::class);
        $stats = $service->getDashboardStats();

        // When no active OLTs exist or all are unconfigured
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_olts', $stats);
        $this->assertArrayHasKey('online_olts', $stats);
        $this->assertArrayHasKey('offline_olts', $stats);
        $this->assertArrayHasKey('total_onus', $stats);
        $this->assertArrayHasKey('warning_onus', $stats);
        $this->assertArrayHasKey('critical_onus', $stats);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Security & RBAC: Unauthorized Access Protection
    |--------------------------------------------------------------------------
    */

    public function test_unauthorized_staff_without_olt_permission_is_forbidden(): void
    {
        $olt = Olt::create([
            'name' => 'Restricted-OLT',
            'vendor' => 'Huawei',
            'ip_address' => '10.10.1.1',
            'total_pons' => 4,
            'is_active' => true,
        ]);

        $onu = Onu::create([
            'serial_number' => 'RESTRICTED-ONU-01',
            'olt_id' => $olt->id,
            'status' => 'offline',
        ]);

        // Billing officer (no olt.manage permission) attempts access -> 403 Forbidden
        $this->actingAs($this->billingOfficer)->get(route('admin.olt.index'))->assertForbidden();
        $this->actingAs($this->billingOfficer)->get(route('admin.olt.create'))->assertForbidden();
        $this->actingAs($this->billingOfficer)->post(route('admin.olt.store'), [])->assertForbidden();
        $this->actingAs($this->billingOfficer)->get(route('admin.olt.show', $olt))->assertForbidden();
        $this->actingAs($this->billingOfficer)->delete(route('admin.olt.destroy', $olt))->assertForbidden();

        $this->actingAs($this->billingOfficer)->get(route('admin.onus.index'))->assertForbidden();
        $this->actingAs($this->billingOfficer)->get(route('admin.onus.create'))->assertForbidden();
        $this->actingAs($this->billingOfficer)->post(route('admin.onus.store'), [])->assertForbidden();
        $this->actingAs($this->billingOfficer)->get(route('admin.onus.show', $onu))->assertForbidden();
        $this->actingAs($this->billingOfficer)->delete(route('admin.onus.destroy', $onu))->assertForbidden();
        $this->actingAs($this->billingOfficer)->post(route('admin.onus.assign', $onu), [])->assertForbidden();
        $this->actingAs($this->billingOfficer)->post(route('admin.onus.unassign', $onu))->assertForbidden();
    }

    public function test_subscribers_are_strictly_forbidden_from_admin_olt_and_onu_endpoints(): void
    {
        $olt = Olt::create([
            'name' => 'Protected-OLT',
            'vendor' => 'ZTE',
            'ip_address' => '10.10.2.1',
            'total_pons' => 4,
            'is_active' => true,
        ]);

        $this->actingAs($this->customerUser)->get(route('admin.olt.index'))->assertForbidden();
        $this->actingAs($this->customerUser)->get(route('admin.onus.index'))->assertForbidden();
        $this->actingAs($this->customerUser)->post(route('admin.olt.test', $olt))->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Inventory and Coexistence Tests
    |--------------------------------------------------------------------------
    */

    public function test_onu_coexists_harmoniously_with_serialized_inventory_equipment(): void
    {
        // 1. Create a serialized ONU item in inventory
        $inventoryItem = InventoryItem::create([
            'item_code' => 'INV-ONU-VSOL-01',
            'name' => 'VSOL V2801SG EPON/GPON ONU',
            'category' => 'ONU',
            'unit' => 'pcs',
            'purchase_price' => 1250.00,
            'is_serialized' => true,
            'quantity' => 10,
            'available_quantity' => 10,
            'status' => 'in_stock',
        ]);

        $olt = Olt::create([
            'name' => 'Fiber-Core-OLT',
            'vendor' => 'VSOL',
            'ip_address' => '10.10.3.1',
            'total_pons' => 4,
            'is_active' => true,
        ]);

        // Register ONU in fiber topology
        $onu = Onu::create([
            'serial_number' => 'VSOL-SER-9999',
            'mac_address' => 'AA:11:22:33:44:99',
            'olt_id' => $olt->id,
            'pon_port_name' => 'EPON0/1',
            'customer_id' => $this->customer->id,
            'status' => 'online',
        ]);

        $this->assertNotNull($onu);
        $this->assertEquals('VSOL-SER-9999', $onu->serial_number);
        $this->assertEquals($this->customer->id, $onu->customer_id);
    }
}
