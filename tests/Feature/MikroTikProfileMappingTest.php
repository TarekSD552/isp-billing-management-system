<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Router;
use App\Models\RouterProfileMapping;
use App\Models\User;
use App\Services\MikroTik\ProfileMappingService;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\MikroTik\RouterOSClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MikroTikProfileMappingTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $unauthorizedStaff;

    protected Router $router1;

    protected Router $router2;

    protected Area $area;

    protected Package $package100m;

    protected Package $package50m;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->adminUser->roles()->sync([$superAdminRole->id]);
        }

        $this->unauthorizedStaff = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur Zone', 'code' => 'MIR-01']);

        $this->router1 = Router::create([
            'name' => 'Rongdhonu Main MikroTik',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret123',
            'area_id' => $this->area->id,
            'is_active' => true,
            'status' => 'online',
        ]);

        $this->router2 = Router::create([
            'name' => 'Uttara Branch MikroTik',
            'ip_address' => '192.168.89.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'secret456',
            'area_id' => $this->area->id,
            'is_active' => true,
            'status' => 'online',
        ]);

        $this->package100m = Package::create([
            'name' => 'Ultra Fast 100M',
            'speed_mbps' => 100,
            'upload_speed_mbps' => 100,
            'price' => 2500.00,
            'billing_type' => 'prepaid',
            'is_active' => true,
        ]);

        $this->package50m = Package::create([
            'name' => 'Fiber Super 50M',
            'speed_mbps' => 50,
            'upload_speed_mbps' => 50,
            'price' => 1500.00,
            'billing_type' => 'prepaid',
            'is_active' => true,
        ]);
    }

    /**
     * 1. Mapping can be created.
     */
    public function test_mapping_can_be_created(): void
    {
        $response = $this->actingAs($this->adminUser)->post(
            route('admin.routers.profile-mappings.store', $this->router1),
            [
                'routeros_profile' => '100mbps',
                'package_id' => $this->package100m->id,
                'notes' => '100M Dedicated line mapping',
            ]
        );

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('router_profile_mappings', [
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package100m->id,
        ]);

        // Audit log created
        $audit = AuditLog::where('event', 'mikrotik_profile_mapping_created')->first();
        $this->assertNotNull($audit);
    }

    /**
     * 2. Same router/profile cannot create duplicate mappings (updates existing).
     */
    public function test_same_router_and_profile_updates_existing_mapping(): void
    {
        // First mapping
        RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package50m->id,
        ]);

        // Second mapping attempt on same router with same profile
        $response = $this->actingAs($this->adminUser)->post(
            route('admin.routers.profile-mappings.store', $this->router1),
            [
                'routeros_profile' => ' 100mbps ', // with whitespace
                'package_id' => $this->package100m->id,
            ]
        );

        $response->assertSessionHasNoErrors();

        // Must only have 1 mapping record, updated to package100m
        $this->assertEquals(1, RouterProfileMapping::where('router_id', $this->router1->id)->count());
        $mapping = RouterProfileMapping::where('router_id', $this->router1->id)->first();
        $this->assertEquals($this->package100m->id, $mapping->package_id);
    }

    /**
     * 3. Same profile name can be mapped differently on another router.
     */
    public function test_same_profile_can_be_mapped_differently_on_another_router(): void
    {
        // Router 1 maps "100mbps" to Package 100M
        RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package100m->id,
        ]);

        // Router 2 maps "100mbps" to Package 50M
        RouterProfileMapping::create([
            'router_id' => $this->router2->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package50m->id,
        ]);

        $this->assertEquals(2, RouterProfileMapping::where('routeros_profile', '100mbps')->count());

        $mapping1 = app(ProfileMappingService::class)->findMapping($this->router1, '100mbps');
        $mapping2 = app(ProfileMappingService::class)->findMapping($this->router2, '100mbps');

        $this->assertEquals($this->package100m->id, $mapping1->package_id);
        $this->assertEquals($this->package50m->id, $mapping2->package_id);
    }

    /**
     * 4. Import detects mapped profile.
     * 5. Correct package is auto-selected on import page.
     */
    public function test_import_detects_mapped_profile_and_preselects_package(): void
    {
        RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package100m->id,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->andReturn([
                'success' => true,
                'data' => [
                    ['name' => 'RDN-1', 'profile' => '100mbps', 'service' => 'pppoe', 'disabled' => 'false'],
                ],
            ]);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn(['success' => true, 'data' => []]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.import-mikrotik.create', [
            'router_id' => $this->router1->id,
            'username' => 'RDN-1',
        ]));

        $response->assertStatus(200);
        $response->assertSee('✓ Auto Matched');
        $response->assertSee('Ultra Fast 100M');
        $response->assertSee('value="'.$this->package100m->id.'"', false);
        $response->assertSee('selected', false);
    }

    /**
     * 6. Unmapped profile still imports successfully without error.
     */
    public function test_unmapped_profile_still_imports_successfully(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $postData = [
            'router_id' => $this->router1->id,
            'pppoe_username' => 'RDN-UNMAPPED-PROFILE',
            'customer_code' => 'RNG-UNMAPPED-99',
            'full_name' => 'Unmapped User',
            'phone' => '01711223344',
            'area_id' => $this->area->id,
            'package_id' => null, // Left unmapped
            'billing_cycle_day' => 1,
            'mikrotik_profile' => '20mbps',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);
        $response->assertSessionHasNoErrors();

        $customer = Customer::where('pppoe_username', 'RDN-UNMAPPED-PROFILE')->first();
        $this->assertNotNull($customer);
        $this->assertNull($customer->package_id);
        $this->assertEquals('20mbps', $customer->mikrotik_profile);
    }

    /**
     * 7. Manual package override during import affects only current customer and does NOT alter global mapping.
     */
    public function test_manual_package_override_affects_only_current_customer(): void
    {
        // Global mapping: 100mbps -> Ultra Fast 100M
        RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package100m->id,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        // Admin imports customer with profile 100mbps, but manually chooses package50m WITHOUT save_future_mapping
        $postData = [
            'router_id' => $this->router1->id,
            'pppoe_username' => 'RDN-OVERRIDE',
            'customer_code' => 'RNG-OVERRIDE-01',
            'full_name' => 'Override User',
            'phone' => '01711223355',
            'area_id' => $this->area->id,
            'package_id' => $this->package50m->id, // Overridden!
            'billing_cycle_day' => 1,
            'mikrotik_profile' => '100mbps',
            'save_future_mapping' => 0,
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);
        $response->assertSessionHasNoErrors();

        $customer = Customer::where('pppoe_username', 'RDN-OVERRIDE')->first();
        $this->assertEquals($this->package50m->id, $customer->package_id);

        // Global mapping must STILL be package100m!
        $globalMapping = app(ProfileMappingService::class)->findMapping($this->router1, '100mbps');
        $this->assertEquals($this->package100m->id, $globalMapping->package_id);
    }

    /**
     * 8. Optional future-mapping checkbox creates/updates router profile mapping.
     */
    public function test_optional_future_mapping_checkbox_saves_mapping(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $this->assertNull(app(ProfileMappingService::class)->findMapping($this->router1, '30mbps'));

        $postData = [
            'router_id' => $this->router1->id,
            'pppoe_username' => 'RDN-FUTURE-MAP',
            'customer_code' => 'RNG-FUTURE-01',
            'full_name' => 'Future Map User',
            'phone' => '01711223366',
            'area_id' => $this->area->id,
            'package_id' => $this->package50m->id,
            'billing_cycle_day' => 1,
            'mikrotik_profile' => '30mbps',
            'save_future_mapping' => 1, // Checkbox checked!
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);
        $response->assertSessionHasNoErrors();

        // Mapping is now saved in the database
        $mapping = app(ProfileMappingService::class)->findMapping($this->router1, '30mbps');
        $this->assertNotNull($mapping);
        $this->assertEquals($this->package50m->id, $mapping->package_id);
    }

    /**
     * 9. Existing imported customer is not duplicated.
     */
    public function test_existing_imported_customer_is_not_duplicated(): void
    {
        Customer::create([
            'customer_code' => 'RNG-ORIGINAL',
            'full_name' => 'Original Customer',
            'phone' => '01711000000',
            'area_id' => $this->area->id,
            'router_id' => $this->router1->id,
            'pppoe_username' => 'RDN-1',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $postData = [
            'router_id' => $this->router1->id,
            'pppoe_username' => 'RDN-1', // Attempt duplicate
            'customer_code' => 'RNG-DUP-01',
            'full_name' => 'Duplicate Customer',
            'phone' => '01711000001',
            'area_id' => $this->area->id,
            'billing_cycle_day' => 1,
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);
        $response->assertSessionHasErrors(['pppoe_username']);
        $this->assertEquals(1, Customer::where('pppoe_username', 'RDN-1')->count());
    }

    /**
     * 10. Applying mapping to existing customer requires explicit action.
     */
    public function test_applying_mapping_to_existing_customer_requires_explicit_action(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-1005',
            'full_name' => 'RDN-1 Test Customer',
            'phone' => '01711223388',
            'area_id' => $this->area->id,
            'router_id' => $this->router1->id,
            'pppoe_username' => 'RDN-1',
            'mikrotik_profile' => '100mbps',
            'package_id' => null, // Unmapped initially
            'monthly_bill' => 0.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Creating the mapping does NOT silently modify the customer!
        RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package100m->id,
        ]);

        $this->assertNull($customer->fresh()->package_id);
        $this->assertEquals(0.00, (float) $customer->fresh()->monthly_bill);

        // Show page shows "Recommended Package Available"
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')->andReturn(['success' => true, 'data' => []]);
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $showResponse = $this->actingAs($this->adminUser)->get(route('admin.customers.show', $customer));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Recommended Package Available');
        $showResponse->assertSee('Apply Mapped Package');

        // Explicit action: POST to apply mapped package
        $applyResponse = $this->actingAs($this->adminUser)->post(route('admin.customers.apply-mapped-package', $customer));
        $applyResponse->assertSessionHasNoErrors();
        $applyResponse->assertRedirect(route('admin.customers.show', $customer));

        $this->assertEquals($this->package100m->id, $customer->fresh()->package_id);
        $this->assertEquals(2500.00, (float) $customer->fresh()->monthly_bill);
    }

    /**
     * 11. Deleted/inactive package does not cause 500 error.
     */
    public function test_inactive_or_deleted_package_does_not_cause_500_error(): void
    {
        $mapping = RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package100m->id,
        ]);

        // Case A: Package is disabled
        $this->package100m->update(['is_active' => false]);
        $this->assertEquals('inactive_package', $mapping->fresh()->getStatus());
        $this->assertEquals('Mapped Package Inactive', $mapping->fresh()->getStatusLabel());

        // Case B: Package is deleted
        $this->package100m->delete();
        $mapping->refresh();
        $this->assertNull($mapping->package_id);
        $this->assertEquals('orphaned', $mapping->getStatus());
        $this->assertEquals('Mapping Requires Attention', $mapping->getStatusLabel());

        // Visiting mapping list does not crash
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')->andReturn(['success' => true, 'data' => [['name' => '100mbps']]]);
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.routers.profile-mappings.index', $this->router1));
        $response->assertStatus(200);
        $response->assertSee('Mapping Requires Attention');
    }

    /**
     * 12. Unauthorized staff cannot change or create mappings.
     */
    public function test_unauthorized_staff_cannot_create_or_delete_mappings(): void
    {
        // Attempt create
        $response = $this->actingAs($this->unauthorizedStaff)->post(
            route('admin.routers.profile-mappings.store', $this->router1),
            ['routeros_profile' => '100mbps', 'package_id' => $this->package50m->id]
        );
        $response->assertStatus(403);

        $mapping = RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package50m->id,
        ]);

        // Attempt delete
        $delResponse = $this->actingAs($this->unauthorizedStaff)->delete(
            route('admin.routers.profile-mappings.destroy', [$this->router1, $mapping])
        );
        $delResponse->assertStatus(403);
    }

    /**
     * 13. Mapping removal does not touch RouterOS.
     */
    public function test_mapping_removal_does_not_touch_routeros(): void
    {
        $mapping = RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package100m->id,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        // Explicitly guarantee ZERO RouterOS calls during delete
        $mockClient->shouldNotReceive('comm');
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->delete(
            route('admin.routers.profile-mappings.destroy', [$this->router1, $mapping])
        );

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('router_profile_mappings', ['id' => $mapping->id]);
    }

    /**
     * 14. No RouterOS password appears in logs or UI.
     */
    public function test_no_routeros_password_appears_in_logs_or_ui(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')->andReturn(['success' => true, 'data' => [['name' => '100mbps']]]);
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.routers.profile-mappings.index', $this->router1));
        $response->assertStatus(200);
        $response->assertDontSee($this->router1->password);
        $response->assertDontSee('secret123');

        // Audit log check
        $this->actingAs($this->adminUser)->post(
            route('admin.routers.profile-mappings.store', $this->router1),
            ['routeros_profile' => '100mbps', 'package_id' => $this->package100m->id]
        );

        $audit = AuditLog::latest('id')->first();
        $this->assertStringNotContainsString('secret123', json_encode($audit->toArray()));
    }

    /**
     * 15. Existing RDN-1 customer detail renders successfully.
     * 16. Customer with package_id = NULL renders successfully.
     */
    public function test_customer_detail_renders_cleanly_with_null_and_mapped_package(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-1005',
            'full_name' => 'RDN-1 Test Customer',
            'phone' => '01711223399',
            'area_id' => $this->area->id,
            'router_id' => $this->router1->id,
            'pppoe_username' => 'RDN-1',
            'mikrotik_profile' => '100mbps',
            'package_id' => null,
            'monthly_bill' => 0.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')->andReturn(['success' => true, 'data' => []]);
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.show', $customer));
        $response->assertStatus(200);
        $response->assertSee('No Local Package');
        $response->assertSee('100mbps');
        $response->assertSee('RDN-1');
        $response->assertSee('Open Live Monitor');
    }

    /**
     * 17. Existing billing data remains unchanged when mapping is created.
     */
    public function test_existing_billing_data_remains_unchanged_when_mapping_is_created(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-BILL-01',
            'full_name' => 'Billed Customer',
            'phone' => '01711223300',
            'area_id' => $this->area->id,
            'router_id' => $this->router1->id,
            'pppoe_username' => 'RDN-BILLED',
            'mikrotik_profile' => '100mbps',
            'package_id' => null,
            'monthly_bill' => 500.00,
            'balance' => 1500.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $initialBillCount = Bill::count();
        $initialPaymentCount = Payment::count();

        // Create mapping
        $this->actingAs($this->adminUser)->post(
            route('admin.routers.profile-mappings.store', $this->router1),
            ['routeros_profile' => '100mbps', 'package_id' => $this->package100m->id]
        );

        // Assert customer balance and bills are completely untouched
        $customer->refresh();
        $this->assertEquals(1500.00, (float) $customer->balance);
        $this->assertEquals(500.00, (float) $customer->monthly_bill);
        $this->assertEquals($initialBillCount, Bill::count());
        $this->assertEquals($initialPaymentCount, Payment::count());
    }

    /**
     * 18. Router details page displays profile mappings section and read-only telemetry.
     */
    public function test_router_show_page_displays_profile_mappings(): void
    {
        RouterProfileMapping::create([
            'router_id' => $this->router1->id,
            'routeros_profile' => '100mbps',
            'package_id' => $this->package100m->id,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/system/resource/print')
            ->andReturn(['success' => true, 'data' => [['version' => '7.20.4']]]);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/profile/print')
            ->andReturn(['success' => true, 'data' => [
                ['name' => '100mbps', 'rate-limit' => '100m/100m'],
                ['name' => '50mbps', 'rate-limit' => '50m/50m'],
            ]]);
        $mockClient->shouldReceive('comm')
            ->with('/interface/print')
            ->andReturn(['success' => true, 'data' => []]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $connService->shouldReceive('getHardwareTelemetry')->andReturn([
            'identity' => 'Rongdhonu-Core',
            'version' => '7.20.4',
            'cpu_load' => 5,
        ]);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.routers.show', $this->router1));
        $response->assertStatus(200);
        $response->assertSee('RouterOS PPP Profile Mappings');
        $response->assertSee('100mbps');
        $response->assertSee('Ultra Fast 100M');
        $response->assertSee('Mapped');
        $response->assertSee('Unmapped');
    }
}
