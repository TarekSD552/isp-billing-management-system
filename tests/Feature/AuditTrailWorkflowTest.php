<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditTrailWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $operator;

    protected User $unauthorizedStaff;

    protected User $customerAuthUser;

    protected Customer $customerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        // 1. Super Admin with unrestricted permissions
        $superRole = Role::where('slug', 'super-admin')->first();
        $this->admin = User::create([
            'name' => 'ISP Super Admin',
            'email' => 'superadmin@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        if ($superRole) {
            $this->admin->roles()->attach($superRole->id);
        }

        // 2. Staff Operator with audit.view permission (e.g. Admin role)
        $adminRole = Role::where('slug', 'admin')->first();
        $this->operator = User::create([
            'name' => 'Audit Officer',
            'email' => 'auditor@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        if ($adminRole) {
            $this->operator->roles()->attach($adminRole->id);
        }

        // 3. Staff without audit permissions (e.g. Technician role)
        $techRole = Role::where('slug', 'technician')->first();
        $this->unauthorizedStaff = User::create([
            'name' => 'Junior Lineman',
            'email' => 'lineman@rongdhonu.net',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        if ($techRole) {
            $this->unauthorizedStaff->roles()->attach($techRole->id);
        }

        // 4. Customer User
        $this->customerAuthUser = User::create([
            'name' => 'John Doe',
            'email' => 'customer@example.com',
            'password' => Hash::make('Secret123!'),
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customerUser = Customer::create([
            'user_id' => $this->customerAuthUser->id,
            'customer_code' => 'RNG-TEST-001',
            'full_name' => 'John Doe',
            'phone' => '01711111111',
            'email' => 'customer@example.com',
            'connection_type' => 'pppoe',
            'pppoe_username' => 'johndoe_pppoe',
            'pppoe_password' => 'pass123',
            'billing_address' => 'Test Address',
            'monthly_bill' => 800.00,
            'status' => 'active',
        ]);
    }

    public function test_authorized_admin_can_view_audit_trail_index_with_telemetry(): void
    {
        // Seed some audit records
        AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'package.created',
            'auditable_type' => Package::class,
            'auditable_id' => 1,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'PHPUnit/Test',
            'new_values' => ['name' => 'Fiber 20M', 'price' => 800],
            'created_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $this->operator->id,
            'event' => 'customer.updated',
            'auditable_type' => Customer::class,
            'auditable_id' => $this->customerUser->id,
            'ip_address' => '10.0.0.2',
            'user_agent' => 'PHPUnit/Test',
            'old_values' => ['phone' => '01711111111'],
            'new_values' => ['phone' => '01722222222'],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.audit-logs.index');
        $response->assertSee('Operational Audit Trail');
        $response->assertSee('package.created');
        $response->assertSee('customer.updated');
        $response->assertSee('Total Events');
        $response->assertSee('Staff Actors');
        $response->assertSee('Security Actions');
    }

    public function test_auditor_with_audit_view_permission_can_access_audit_logs(): void
    {
        $response = $this->actingAs($this->operator)->get(route('admin.audit-logs.index'));
        $response->assertStatus(200);
    }

    public function test_unauthorized_staff_without_audit_permission_is_forbidden(): void
    {
        $response = $this->actingAs($this->unauthorizedStaff)->get(route('admin.audit-logs.index'));
        $response->assertStatus(403);
    }

    public function test_customer_user_cannot_access_audit_logs(): void
    {
        $response = $this->actingAs($this->customerAuthUser)->get(route('admin.audit-logs.index'));
        $this->assertTrue(in_array($response->status(), [302, 403]));
    }

    public function test_filtering_audit_logs_by_search_keyword(): void
    {
        AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'security.firewall_blocked',
            'auditable_type' => null,
            'auditable_id' => null,
            'ip_address' => '192.168.100.55',
            'user_agent' => 'TestBrowser',
            'new_values' => ['reason' => 'Port scanning detected'],
            'created_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'customer.created',
            'auditable_type' => Customer::class,
            'auditable_id' => $this->customerUser->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'TestBrowser',
            'new_values' => ['name' => 'Regular User'],
            'created_at' => now(),
        ]);

        // Search by IP address
        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['search' => '192.168.100.55']));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('event', 'security.firewall_blocked'));
        $this->assertFalse($logs->contains('event', 'customer.created'));

        // Search by event name
        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['search' => 'firewall']));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('event', 'security.firewall_blocked'));
        $this->assertFalse($logs->contains('event', 'customer.created'));
    }

    public function test_filtering_audit_logs_by_event_type_and_user_actor(): void
    {
        AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'area.created',
            'auditable_type' => Area::class,
            'auditable_id' => 1,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'TestBrowser',
            'created_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $this->operator->id,
            'event' => 'package.deleted',
            'auditable_type' => Package::class,
            'auditable_id' => 99,
            'ip_address' => '10.0.0.2',
            'user_agent' => 'TestBrowser',
            'created_at' => now(),
        ]);

        // Filter by user_id
        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['user_id' => $this->operator->id]));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('event', 'package.deleted'));
        $this->assertFalse($logs->contains('event', 'area.created'));

        // Filter by event
        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', ['event' => 'area.created']));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('event', 'area.created'));
        $this->assertFalse($logs->contains('event', 'package.deleted'));
    }

    public function test_filtering_audit_logs_by_date_range(): void
    {
        AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'historical.event',
            'auditable_type' => null,
            'auditable_id' => null,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'TestBrowser',
            'created_at' => now()->subDays(10),
        ]);

        AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'recent.event',
            'auditable_type' => null,
            'auditable_id' => null,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'TestBrowser',
            'created_at' => now(),
        ]);

        // Query date range that only covers today
        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', [
            'from' => now()->subDay()->format('Y-m-d'),
            'to' => now()->addDay()->format('Y-m-d'),
        ]));

        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('event', 'recent.event'));
        $this->assertFalse($logs->contains('event', 'historical.event'));
    }

    public function test_authorized_admin_can_view_audit_event_detail_with_diff(): void
    {
        $package = Package::create([
            'name' => 'Speed 50M',
            'slug' => 'speed-50m',
            'speed_mbps' => 50,
            'price' => 1500,
            'is_active' => true,
        ]);

        $log = AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'package.updated',
            'auditable_type' => Package::class,
            'auditable_id' => $package->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 Test Suite',
            'old_values' => ['price' => 1200, 'download_speed' => 30],
            'new_values' => ['price' => 1500, 'download_speed' => 50],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs.show', $log));

        $response->assertStatus(200);
        $response->assertViewIs('admin.audit-logs.show');
        $response->assertSee('Audit Event #'.$log->id);
        $response->assertSee('package.updated');
        $response->assertSee('1200');
        $response->assertSee('1500');
        $response->assertSee('download_speed');
        $response->assertSee('Inspect Subject');
    }

    public function test_dynamic_subject_url_resolution(): void
    {
        $area = Area::create([
            'name' => 'Gulshan Zone 1',
            'code' => 'GUL-1',
            'status' => 'active',
        ]);

        $log = AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'area.updated',
            'auditable_type' => Area::class,
            'auditable_id' => $area->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0',
            'created_at' => now(),
        ]);

        $this->assertNotNull($log->subject_url);
        $this->assertEquals(route('admin.areas.show', $area), $log->subject_url);
    }

    public function test_sensitive_credentials_are_scrubbed_before_storage(): void
    {
        $dirtyPayload = [
            'username' => 'admin_user',
            'password' => 'SuperSecret123!',
            'secret' => 'jwt_secret_token_abc',
            'api_token' => 'bearer_token_xyz',
            'snmp_community' => 'public_read',
            'email' => 'tech@rongdhonu.net',
        ];

        $log = AuditLog::log(
            event: 'router.credentials_updated',
            auditableType: null,
            auditableId: null,
            old: ['password' => 'OldSecret999'],
            new: $dirtyPayload,
            description: 'Updated router credentials securely',
            userId: $this->admin->id
        );

        $this->assertNotNull($log);
        $freshLog = AuditLog::find($log->id);

        $this->assertEquals('********', $freshLog->new_values['password']);
        $this->assertEquals('********', $freshLog->new_values['secret']);
        $this->assertEquals('********', $freshLog->new_values['api_token']);
        $this->assertEquals('********', $freshLog->new_values['snmp_community']);
        $this->assertEquals('********', $freshLog->old_values['password']);
        $this->assertEquals('admin_user', $freshLog->new_values['username']);
        $this->assertEquals('tech@rongdhonu.net', $freshLog->new_values['email']);
    }

    public function test_audit_logs_are_immutable_and_have_no_delete_or_update_endpoints(): void
    {
        $log = AuditLog::create([
            'user_id' => $this->admin->id,
            'event' => 'system.immutable_test',
            'auditable_type' => null,
            'auditable_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'created_at' => now(),
        ]);

        // Attempt DELETE on audit log route
        $deleteResponse = $this->actingAs($this->admin)->delete('/admin/audit-logs/'.$log->id);
        $this->assertTrue(in_array($deleteResponse->status(), [404, 405]));

        // Attempt PUT on audit log route
        $putResponse = $this->actingAs($this->admin)->put('/admin/audit-logs/'.$log->id, [
            'event' => 'tampered.event',
        ]);
        $this->assertTrue(in_array($putResponse->status(), [404, 405]));

        // Attempt PATCH on audit log route
        $patchResponse = $this->actingAs($this->admin)->patch('/admin/audit-logs/'.$log->id, [
            'event' => 'tampered.event',
        ]);
        $this->assertTrue(in_array($patchResponse->status(), [404, 405]));

        // Confirm database record remains untampered
        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'event' => 'system.immutable_test',
        ]);
    }
}
