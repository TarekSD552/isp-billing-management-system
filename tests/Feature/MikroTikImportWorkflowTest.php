<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\MikroTik\RouterOSClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class MikroTikImportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $staffUser;

    protected User $customerUser;

    protected Router $testRouter;

    protected Area $testArea;

    protected Package $testPackage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        // 1. Super Admin
        $this->adminUser = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($superAdminRole) {
            $this->adminUser->roles()->sync([$superAdminRole->id]);
        }

        // 2. Staff user without customer creation permission
        $this->staffUser = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        // 3. Customer user
        $this->customerUser = User::factory()->create([
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        // 4. Test Router
        $this->testRouter = Router::create([
            'name' => 'Rongdhonu Main MikroTik',
            'ip_address' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'admin_test',
            'password' => 'secret_test',
            'status' => 'online',
            'is_active' => true,
            'ros_version' => '7.20.4',
        ]);

        // 5. Area & Package
        $this->testArea = Area::firstOrCreate(['name' => 'Sector 1'], ['code' => 'SEC-1', 'is_active' => true]);
        $this->testPackage = Package::firstOrCreate(
            ['name' => 'Fiber Home Starter'],
            ['speed_mbps' => 15, 'price' => 800.00, 'is_active' => true]
        );
    }

    /**
     * 1. Check "Import from MikroTik" button exists on customer index.
     */
    public function test_import_button_rendered_on_customer_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.index'));

        $response->assertStatus(200);
        $response->assertSee('Import from MikroTik');
        $response->assertSee(route('admin.customers.import-mikrotik.index'));
        $response->assertSee(route('admin.customers.create'));
    }

    /**
     * 2. Import index shows configured routers and lists discovered PPPoE secrets (Read-Only).
     */
    public function test_import_index_displays_configured_routers_and_secrets(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*1',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'profile' => '100mbps',
                        'disabled' => 'false',
                        'comment' => 'Real VIP Client',
                    ],
                    [
                        '.id' => '*2',
                        'name' => 'RDN-2',
                        'service' => 'pppoe',
                        'profile' => 'default',
                        'disabled' => 'true',
                        'comment' => '',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*10',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'address' => '10.10.10.50',
                        'caller-id' => '00:11:22:33:44:55',
                        'uptime' => '2d04h15m',
                    ],
                ],
            ]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->with(Mockery::on(fn ($r) => $r->id === $this->testRouter->id))->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.import-mikrotik.index', [
            'router_id' => $this->testRouter->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Rongdhonu Main MikroTik');
        $response->assertSee('RDN-1');
        $response->assertSee('100mbps');
        $response->assertSee('10.10.10.50');
        $response->assertSee('00:11:22:33:44:55');
        $response->assertSee('2d04h15m');
        $response->assertSee('Import / Link');
    }

    /**
     * 3. Already-linked PPPoE accounts show "Linked" badge and block duplicate import button.
     */
    public function test_already_linked_secret_shows_linked_badge_and_prevents_duplicate_import(): void
    {
        // Create customer linked to RDN-1
        Customer::create([
            'customer_code' => 'RNG-5501',
            'full_name' => 'Existing Subscriber',
            'phone' => '01700000001',
            'area_id' => $this->testArea->id,
            'package_id' => $this->testPackage->id,
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-1',
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print')
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*1',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'profile' => '100mbps',
                        'disabled' => 'false',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print')
            ->andReturn(['success' => true, 'data' => []]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.import-mikrotik.index', [
            'router_id' => $this->testRouter->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Linked: Existing Sub');
        $response->assertSee('View Customer');
        $response->assertDontSee('id="import-btn-rdn-1"', false);
    }

    /**
     * 4. Router unreachable state handled safely without HTTP 500 error.
     */
    public function test_router_unreachable_handled_safely(): void
    {
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn(null);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.import-mikrotik.index', [
            'router_id' => $this->testRouter->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('MikroTik Connection Notice:');
        $response->assertSee('Router is offline');
    }

    /**
     * 5. Import/Link form pre-fills telemetry safely and shows "Existing RouterOS Credential — Not Modified".
     */
    public function test_import_create_form_prefills_telemetry_safely(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*1',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'profile' => '100mbps',
                        'disabled' => 'false',
                        'comment' => 'Real Online User',
                        'remote-address' => '10.10.10.50',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*10',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'address' => '10.10.10.50',
                        'caller-id' => 'AA:BB:CC:DD:EE:FF',
                        'uptime' => '5d12h',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/interface/print', Mockery::any())
            ->andReturn(['success' => true, 'data' => []]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.import-mikrotik.create', [
            'router_id' => $this->testRouter->id,
            'username' => 'RDN-1',
        ]));

        $response->assertStatus(200);
        $response->assertSee('RDN-1');
        $response->assertSee('100mbps');
        $response->assertSee('10.10.10.50');
        $response->assertSee('AA:BB:CC:DD:EE:FF');
        $response->assertSee('Existing RouterOS Credential — Not Modified');
        $response->assertSee('Import &amp; Link Customer', false);
        $response->assertDontSee('Provision PPPoE');
        $response->assertDontSee('Create PPPoE User');
    }

    /**
     * 6. Package vs MikroTik Profile mismatch is detected and shows required safety notice.
     */
    public function test_package_profile_mismatch_detected_with_notice(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')->andReturn(['success' => true, 'data' => [
            ['name' => 'RDN-1', 'profile' => '100mbps', 'service' => 'pppoe', 'disabled' => 'false'],
        ]]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.import-mikrotik.create', [
            'router_id' => $this->testRouter->id,
            'username' => 'RDN-1',
        ]));

        $response->assertStatus(200);
        $response->assertSee('100mbps');
        $response->assertSee('Selecting a local billing package during import affects local billing records only. The existing MikroTik profile will not be modified.');
    }

    /**
     * 7. Save creates customer and links relationship WITHOUT any MikroTik write operations.
     */
    public function test_customer_can_be_safely_imported_without_mikrotik_write_operations(): void
    {
        // Ensure router connection service or client NEVER receives write calls:
        // /ppp/secret/add, /ppp/secret/set, /ppp/secret/remove, /ppp/active/remove
        $mockClient = Mockery::mock(RouterOSClient::class);
        // Explicitly assert that comm is NEVER called with write commands!
        $mockClient->shouldNotReceive('comm')->with('/ppp/secret/add', Mockery::any());
        $mockClient->shouldNotReceive('comm')->with('/ppp/secret/set', Mockery::any());
        $mockClient->shouldNotReceive('comm')->with('/ppp/secret/remove', Mockery::any());
        $mockClient->shouldNotReceive('comm')->with('/ppp/active/remove', Mockery::any());

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $postData = [
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-1',
            'customer_code' => 'RNG-9901',
            'full_name' => 'Mohammad Rahim',
            'phone' => '01711223344',
            'alt_phone' => '01811223344',
            'email' => 'rahim@example.com',
            'nid_number' => '19901234567890',
            'area_id' => $this->testArea->id,
            'package_id' => $this->testPackage->id,
            'monthly_bill' => 800.00,
            'billing_cycle_day' => 1,
            'connection_date' => '2026-09-01',
            'expiry_date' => '2026-10-01',
            'ip_address' => '10.10.10.50',
            'mac_address' => 'AA:BB:CC:11:22:33',
            'installation_address' => 'House 12, Road 4, Sector 1',
            'notes' => 'Imported live test subscriber',
            'mikrotik_profile' => '100mbps',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);

        // Verify local database customer creation
        $customer = Customer::where('pppoe_username', 'RDN-1')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('RNG-9901', $customer->customer_code);
        $this->assertEquals('Mohammad Rahim', $customer->full_name);
        $this->assertEquals($this->testRouter->id, $customer->router_id);
        $this->assertEquals('100mbps', $customer->mikrotik_profile);
        $this->assertNull($customer->pppoe_password, 'PPPoE password must remain null to avoid overwriting RouterOS secret');

        // Redirects to customer details page
        $response->assertRedirect(route('admin.customers.show', $customer));

        // Audit log created
        $audit = AuditLog::where('event', 'import_mikrotik_subscriber')->first();
        $this->assertNotNull($audit);
        $this->assertEquals($customer->id, $audit->auditable_id);
    }

    /**
     * 8. Duplicate imports of same PPPoE username are blocked.
     */
    public function test_duplicate_pppoe_username_import_is_blocked(): void
    {
        // Existing customer with RDN-1
        Customer::create([
            'customer_code' => 'RNG-1001',
            'full_name' => 'Existing User',
            'phone' => '01711111111',
            'area_id' => $this->testArea->id,
            'pppoe_username' => 'RDN-1',
            'router_id' => $this->testRouter->id,
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $postData = [
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-1', // Duplicate!
            'customer_code' => 'RNG-1002',
            'full_name' => 'Duplicate Attempt',
            'phone' => '01722222222',
            'area_id' => $this->testArea->id,
            'billing_cycle_day' => 1,
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);

        $response->assertSessionHasErrors(['pppoe_username']);
        $this->assertEquals(1, Customer::where('pppoe_username', 'RDN-1')->count());
    }

    /**
     * 9. Customer details page displays MikroTik Connection section with "Open Live Monitor" button.
     */
    public function test_customer_details_displays_mikrotik_connection_card(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-7701',
            'full_name' => 'Live Subscriber',
            'phone' => '01733333333',
            'area_id' => $this->testArea->id,
            'package_id' => $this->testPackage->id,
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-1',
            'mikrotik_profile' => '100mbps',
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
        $response->assertSee('MikroTik Connection');
        $response->assertSee('Rongdhonu Main MikroTik');
        $response->assertSee('RDN-1');
        $response->assertSee('100mbps');
        $response->assertSee('Open Live Monitor');
        $response->assertSee(route('admin.network.pppoe.show', ['router' => $this->testRouter->id, 'username' => 'RDN-1']));
    }

    /**
     * 10. PPPoE monitor page provides both "Link to Existing Customer" and "Create Local Customer from this PPPoE User".
     */
    public function test_pppoe_monitor_provides_two_safe_choices_when_unlinked(): void
    {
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

        $response = $this->actingAs($this->adminUser)->get(route('admin.network.pppoe.show', [
            'router' => $this->testRouter->id,
            'username' => 'RDN-1',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Link to Existing Customer');
        $response->assertSee('Create Local Customer from this PPPoE User');
        $response->assertSee(route('admin.customers.import-mikrotik.create', [
            'router_id' => $this->testRouter->id,
            'username' => 'RDN-1',
        ]));
    }

    /**
     * 11. RBAC authorization restricts unauthorized staff.
     */
    public function test_rbac_restricts_unauthorized_users(): void
    {
        // 1. Staff without customers.create
        $response = $this->actingAs($this->staffUser)->get(route('admin.customers.import-mikrotik.index'));
        $response->assertStatus(403);

        // 2. Customer user
        $response = $this->actingAs($this->customerUser)->get(route('admin.customers.import-mikrotik.index'));
        $response->assertStatus(403);
    }

    /**
     * 12. Import with unmapped package allows saving with null package_id and preserves mikrotik_profile.
     */
    public function test_import_with_unmapped_package_leaves_package_id_null(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldNotReceive('comm')->with('/ppp/secret/add', Mockery::any());
        $mockClient->shouldNotReceive('comm')->with('/ppp/secret/set', Mockery::any());

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $postData = [
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-UNMAPPED',
            'customer_code' => 'RNG-9902',
            'full_name' => 'Unmapped Package User',
            'phone' => '01799887766',
            'area_id' => $this->testArea->id,
            'package_id' => null, // Left unmapped
            'monthly_bill' => 1200.00,
            'billing_cycle_day' => 1,
            'mikrotik_profile' => 'custom-100mbps',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);

        $customer = Customer::where('pppoe_username', 'RDN-UNMAPPED')->first();
        $this->assertNotNull($customer);
        $this->assertNull($customer->package_id);
        $this->assertEquals('custom-100mbps', $customer->mikrotik_profile);
        $this->assertEquals(1200.00, $customer->monthly_bill);
        $response->assertRedirect(route('admin.customers.show', $customer));
    }

    /**
     * 13. Import with portal account requested creates User record.
     */
    public function test_import_with_portal_account_creates_customer_user(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $postData = [
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-PORTAL',
            'customer_code' => 'RNG-9903',
            'full_name' => 'Portal Subscriber',
            'phone' => '01711998877',
            'email' => 'portaluser@rongdhonu.net',
            'area_id' => $this->testArea->id,
            'billing_cycle_day' => 1,
            'create_portal_account' => 1,
            'portal_password' => 'PortalSecret123!',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);
        $response->assertSessionHasNoErrors();

        $customer = Customer::where('pppoe_username', 'RDN-PORTAL')->first();
        $this->assertNotNull($customer);
        $this->assertNotNull($customer->user_id);

        $user = User::find($customer->user_id);
        $this->assertNotNull($user);
        $this->assertEquals('portaluser@rongdhonu.net', $user->email);
        $this->assertEquals('customer', $user->user_type);
        $this->assertTrue(Hash::check('PortalSecret123!', $user->password));
    }

    /**
     * 14. Validation rules: required fields trigger validation errors.
     */
    public function test_import_validation_requires_mandatory_fields(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), []);

        $response->assertSessionHasErrors([
            'router_id',
            'pppoe_username',
            'customer_code',
            'full_name',
            'phone',
            'area_id',
            'billing_cycle_day',
        ]);
    }

    /**
     * 15. Regression: Customer details page loads successfully when package_id is null (unmapped package).
     * Ensures no "Attempt to read property 'mikrotik_profile' on null" error.
     */
    public function test_customer_details_page_loads_successfully_when_package_id_is_null(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-UNMAPPED-1',
            'full_name' => 'Unmapped Subscriber',
            'phone' => '01711002233',
            'area_id' => $this->testArea->id,
            'package_id' => null, // Intentionally null (imported as unmapped)
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-1',
            'mikrotik_profile' => '100mbps',
            'monthly_bill' => 1200.00,
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldReceive('comm')
            ->with('/ppp/secret/print', ['?name=RDN-1'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*1',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'profile' => '100mbps',
                        'disabled' => 'false',
                        'remote-address' => '10.10.10.50',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/ppp/active/print', ['?name=RDN-1'])
            ->andReturn([
                'success' => true,
                'data' => [
                    [
                        '.id' => '*10',
                        'name' => 'RDN-1',
                        'service' => 'pppoe',
                        'address' => '10.10.10.50',
                        'caller-id' => 'AA:BB:CC:DD:EE:FF',
                        'uptime' => '3d04h',
                    ],
                ],
            ]);

        $mockClient->shouldReceive('comm')
            ->with('/interface/print', Mockery::any())
            ->andReturn(['success' => true, 'data' => []]);

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.show', $customer));

        $response->assertStatus(200);
        $response->assertSee('No Local Package');
        $response->assertSee('100mbps');
        $response->assertSee('Unmapped');
        $response->assertSee('RDN-1');
        $response->assertSee('Open Live Monitor');
    }

    /**
     * 16. Regression: Customer details page still displays normally for customers with a local billing package.
     */
    public function test_customer_details_page_loads_with_normal_package(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-NORMAL-1',
            'full_name' => 'Mapped Subscriber',
            'phone' => '01711004455',
            'area_id' => $this->testArea->id,
            'package_id' => $this->testPackage->id,
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-NORMAL',
            'mikrotik_profile' => '50mbps',
            'monthly_bill' => 800.00,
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
        $response->assertSee($this->testPackage->name);
        $response->assertSee((string) $this->testPackage->speed_mbps);
        $response->assertSee('RDN-NORMAL');
    }

    /**
     * 17. Regression: Customer edit and update works for unmapped package customer.
     */
    public function test_unmapped_customer_can_be_edited_and_updated_without_requiring_package(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-EDIT-1',
            'full_name' => 'Editable Unmapped',
            'phone' => '01711006677',
            'area_id' => $this->testArea->id,
            'package_id' => null,
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-EDIT',
            'mikrotik_profile' => '100mbps',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Edit page loads
        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.edit', $customer));
        $response->assertStatus(200);
        $response->assertSee('-- No Local Package (Unmapped) --');

        // Update with package_id null
        $updateData = [
            'customer_code' => 'RNG-EDIT-1',
            'full_name' => 'Editable Unmapped Updated',
            'phone' => '01711006677',
            'area_id' => $this->testArea->id,
            'package_id' => null,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'RDN-EDIT',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ];

        $updateResponse = $this->actingAs($this->adminUser)->put(route('admin.customers.update', $customer), $updateData);
        $updateResponse->assertSessionHasNoErrors();
        $updateResponse->assertRedirect(route('admin.customers.show', $customer));

        $this->assertNull($customer->fresh()->package_id);
        $this->assertEquals('Editable Unmapped Updated', $customer->fresh()->full_name);
    }

    /**
     * 18. Regression: Importing unmapped PPPoE user executes ZERO write operations to RouterOS.
     */
    public function test_importing_unmapped_pppoe_user_does_not_modify_routeros_credentials_or_profile(): void
    {
        $mockClient = Mockery::mock(RouterOSClient::class);
        $mockClient->shouldNotReceive('comm')->with('/ppp/secret/add', Mockery::any());
        $mockClient->shouldNotReceive('comm')->with('/ppp/secret/set', Mockery::any());
        $mockClient->shouldNotReceive('comm')->with('/ppp/secret/remove', Mockery::any());
        $mockClient->shouldNotReceive('comm')->with('/ppp/active/remove', Mockery::any());

        $connService = Mockery::mock(RouterConnectionService::class);
        $connService->shouldReceive('getClient')->andReturn($mockClient);
        $this->app->instance(RouterConnectionService::class, $connService);

        $postData = [
            'router_id' => $this->testRouter->id,
            'pppoe_username' => 'RDN-SAFE-UNMAPPED',
            'customer_code' => 'RNG-SAFE-01',
            'full_name' => 'Safe Unmapped Customer',
            'phone' => '01711990011',
            'area_id' => $this->testArea->id,
            'package_id' => null, // Leave Unmapped Temporarily
            'monthly_bill' => 1500.00,
            'billing_cycle_day' => 5,
            'mikrotik_profile' => '100mbps',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.customers.import-mikrotik.store'), $postData);
        $response->assertSessionHasNoErrors();

        $customer = Customer::where('pppoe_username', 'RDN-SAFE-UNMAPPED')->first();
        $this->assertNotNull($customer);
        $this->assertNull($customer->package_id);
        $this->assertEquals('100mbps', $customer->mikrotik_profile);
        $this->assertNull($customer->pppoe_password, 'RouterOS secret must not be populated with local password');
    }
}
