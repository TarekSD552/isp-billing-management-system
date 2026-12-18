<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Billing;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\EquipmentAssignment;
use App\Models\Installation;
use App\Models\InventoryItem;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Pop;
use App\Models\Recharge;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\MikroTik\PPPoEService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerProfileOverviewNocCardsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $staffUser;

    protected Customer $customer;

    protected Router $router;

    protected Package $package;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $superAdmin = User::where('user_type', 'super_admin')->first();
        if (! $superAdmin) {
            $superAdmin = User::factory()->create([
                'user_type' => 'super_admin',
                'status' => 'active',
            ]);
            $superAdminRole = Role::where('slug', 'super-admin')->first();
            if ($superAdminRole) {
                $superAdmin->roles()->sync([$superAdminRole->id]);
            }
        }
        $this->superAdmin = $superAdmin;

        // Mock PPPoEService
        $mockPppoe = \Mockery::mock(PPPoEService::class);
        $mockPppoe->shouldReceive('getSecretDetails')->byDefault()->andReturn([
            'success' => true,
            'session' => [
                'uptime' => '3h 45m',
                'address' => '10.10.10.150',
                'caller_id' => '00:11:22:33:44:55',
            ],
        ]);
        $this->app->instance(PPPoEService::class, $mockPppoe);

        // Ops Admin
        $adminRole = Role::firstOrCreate(['slug' => 'ops-admin'], ['name' => 'Operations Admin']);
        $perms = Permission::whereIn('slug', [
            'customers.view',
            'customers.edit',
            'billing.view',
            'billing.create',
            'recharge.create',
            'network.view',
        ])->pluck('id')->toArray();
        $adminRole->permissions()->sync($perms);

        $this->adminUser = User::factory()->create([
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $this->adminUser->roles()->sync([$adminRole->id]);

        // Staff User: Strict View Only
        $staffRole = Role::firstOrCreate(['slug' => 'view-only-staff'], ['name' => 'View Only Staff']);
        $staffPerms = Permission::whereIn('slug', [
            'customers.view',
            'billing.view',
            'network.view',
            'reports.view',
        ])->pluck('id')->toArray();
        $staffRole->permissions()->sync($staffPerms);

        $this->staffUser = User::factory()->create([
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $this->staffUser->roles()->sync([$staffRole->id]);

        $this->router = Router::first() ?? Router::create([
            'name' => 'Core-BGD-01',
            'ip_address' => '10.50.0.1',
            'username' => 'admin',
            'password' => 'supersecretpass987',
            'api_port' => 8728,
            'status' => 'online',
            'is_active' => true,
        ]);

        $this->package = Package::first() ?? Package::create([
            'name' => 'Ultra Fiber 50M',
            'speed_mbps' => 50,
            'upload_speed_mbps' => 50,
            'price' => 1500,
            'billing_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->area = Area::first() ?? Area::create([
            'name' => 'Dhanmondi Zone',
            'code' => 'DMD-01',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'name' => 'Tariqul Islam',
            'username' => 'tariqul_rdn',
            'customer_code' => 'RNG-2001',
            'phone' => '01711000000',
            'email' => 'tariqul@example.com',
            'password' => bcrypt('secretpassword123'),
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'area_id' => $this->area->id,
            'pppoe_username' => 'tariqul_rdn',
            'pppoe_password' => 'pppoepassword456',
            'status' => 'active',
            'portal_status' => 'active',
            'service_type' => 'pppoe',
            'billing_cycle' => 'monthly',
            'billing_date' => 1,
            'expiry_date' => now()->addDays(20),
            'monthly_bill' => 1500,
            'balance' => 300,
            'credit_balance' => 0,
            'installation_address' => 'House 45, Road 7A, Dhanmondi, Dhaka',
        ]);
    }

    public function test_customer_overview_page_loads_with_all_noc_cards_for_super_admin(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customer));

        $response->assertOk();

        // 1. Connection Topology chain
        $response->assertSee('Topology');
        $response->assertSee('Subscriber');

        // 2. Service & Subscription Card
        $response->assertSee('Service &amp; Subscription', false);
        $response->assertSee('Ultra Fiber 50M');
        $response->assertSee('PPPoE');

        // 3. Billing & Financial Status Card
        $response->assertSee('Billing &amp; Financial Status', false);
        $response->assertSee('300.00');

        // 4. PPPoE & MikroTik Connection Card
        $response->assertSee('PPPoE &amp; Core Router', false);
        $response->assertSee('Core-BGD-01');
        $response->assertSee('tariqul_rdn');

        // 5. Fiber Infrastructure / OLT Card
        $response->assertSee('Fiber Infrastructure / OLT', false);

        // 6. ONU / ONT Details Card
        $response->assertSee('ONU / ONT Hardware', false);

        // 7. Customer Router / CPE Card
        $response->assertSee('Customer Router / CPE', false);

        // 8. Installation & Location Card
        $response->assertSee('Installation &amp; Physical Location', false);
        $response->assertSee('House 45, Road 7A, Dhanmondi, Dhaka');

        // 9. Contact & Customer Portal Card
        $response->assertSee('Portal &amp; Contact', false);
        $response->assertSee('01711000000');

        // 10. Recent Invoices & Payments Card
        $response->assertSee('Recent Invoices &amp; Payments', false);

        // 11. Recharge & Renewal Summary Card
        $response->assertSee('Recharge &amp; Renewal Summary', false);

        // 12. Support & Complaints Card
        $response->assertSee('Support Tickets &amp; Complaints', false);

        // 13. Assigned Equipment Card
        $response->assertSee('Assigned Inventory Hardware', false);
    }

    public function test_unconfigured_equipment_and_empty_records_gracefully_render(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customer));

        $response->assertOk();

        // Graceful unconfigured OLT / ONU / CPE messages
        $response->assertSee('Not Configured');
        $response->assertSee('No Support Tickets');
        $response->assertSee('No Order Linked');
        $response->assertSee('No Recharge History');
        $response->assertSee('No bills generated yet.');
        $response->assertSee('No Physical Equipment Assigned');
    }

    public function test_populated_olt_onu_and_cpe_display_accurately_on_overview(): void
    {
        $pop = Pop::create([
            'name' => 'Dhanmondi POP-1',
            'code' => 'DMD-POP-1',
            'location' => 'Dhanmondi 8/A',
            'status' => 'active',
        ]);

        $olt = Olt::create([
            'name' => 'ZTE-OLT-DMD-01',
            'vendor' => 'zte',
            'model' => 'C320',
            'ip_address' => '172.16.10.2',
            'total_pons' => 16,
            'status' => 'online',
            'is_active' => true,
            'pop_id' => $pop->id,
            'area_id' => $this->area->id,
        ]);

        $onu = Onu::create([
            'olt_id' => $olt->id,
            'customer_id' => $this->customer->id,
            'serial_number' => 'ZTEG12345678',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'pon_port' => '1/1/2',
            'onu_index' => '12',
            'brand' => 'ZTE',
            'model' => 'F660',
            'status' => 'online',
        ]);

        // Customer CPE item
        $cpeItem = InventoryItem::create([
            'name' => 'TP-Link Archer C6',
            'item_code' => 'ITM-RTR-001',
            'category' => 'router',
            'brand' => 'TP-Link',
            'model' => 'Archer C6 v3.2',
            'unit' => 'pcs',
            'status' => 'assigned',
        ]);

        EquipmentAssignment::create([
            'assignee_type' => Customer::class,
            'assignee_id' => $this->customer->id,
            'inventory_item_id' => $cpeItem->id,
            'serial_number' => 'TPLINK99887766',
            'mac_address' => '11:22:33:44:55:66',
            'assigned_at' => now()->subMonths(2),
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('ZTE-OLT-DMD-01');
        $response->assertSee('ZTEG12345678');
        $response->assertSee('TP-Link Archer C6');
        $response->assertSee('TPLINK99887766');
    }

    public function test_populated_complaints_and_recharges_display_accurately(): void
    {
        Complaint::create([
            'customer_id' => $this->customer->id,
            'ticket_number' => 'TKT-9901',
            'subject' => 'Intermittent fiber packet loss',
            'description' => 'Customer reports fiber signal drops intermittently during peak evening hours.',
            'status' => 'open',
            'priority' => 'high',
        ]);

        Recharge::create([
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'package_price' => 1500,
            'daily_rate' => 50,
            'duration_days' => 30,
            'calculated_charge' => 1500,
            'actual_charge' => 1500,
            'amount_received' => 1500,
            'remaining_due' => 0,
            'new_expiry' => now()->addDays(30),
            'payment_status' => 'paid',
            'notes' => 'Monthly manual recharge',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('TKT-9901');
        $response->assertSee('Intermittent fiber packet loss');
        $response->assertSee('30 Days');
    }

    public function test_sensitive_passwords_are_never_rendered_in_plaintext(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.customers.show', $this->customer));

        $response->assertOk();

        // Plaintext router password must NEVER appear in HTML
        $response->assertDontSee('supersecretpass987');
        // Plaintext portal hash or secret password must NEVER appear in HTML
        $response->assertDontSee('secretpassword123');
    }

    public function test_staff_view_only_user_can_view_overview_safely(): void
    {
        $response = $this->actingAs($this->staffUser)
            ->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertSee('Tariqul Islam');
        $response->assertSee('RNG-2001');
        $response->assertSee('Service &amp; Subscription', false);
        $response->assertSee('Billing &amp; Financial Status', false);
    }
}
