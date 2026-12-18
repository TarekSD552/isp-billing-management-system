<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Router;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Backup\BackupService;
use App\Services\Support\ComplaintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $customerUser1;

    protected User $customerUser2;

    protected Customer $customer1;

    protected Customer $customer2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::where('email', 'admin@rongdhonu.net')->first();

        $customerRole = Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer', 'is_system' => true]);
        $package = Package::first();

        // Create Customer 1
        $this->customerUser1 = User::create([
            'name' => 'Security Customer One',
            'email' => 'customer1@test.com',
            'phone' => '01711111111',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('SecretPass123!'),
        ]);
        $this->customerUser1->roles()->sync([$customerRole->id]);

        $this->customer1 = Customer::create([
            'user_id' => $this->customerUser1->id,
            'customer_code' => 'RD-SEC-001',
            'name' => 'Security Customer One',
            'phone' => '01711111111',
            'package_id' => $package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'user_sec_01',
            'pppoe_password' => 'pppoe_pass_1',
            'monthly_bill' => 800,
            'balance' => 0,
            'status' => 'active',
            'connection_date' => now()->toDateString(),
        ]);

        // Create Customer 2
        $this->customerUser2 = User::create([
            'name' => 'Security Customer Two',
            'email' => 'customer2@test.com',
            'phone' => '01722222222',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('SecretPass123!'),
        ]);
        $this->customerUser2->roles()->sync([$customerRole->id]);

        $this->customer2 = Customer::create([
            'user_id' => $this->customerUser2->id,
            'customer_code' => 'RD-SEC-002',
            'name' => 'Security Customer Two',
            'phone' => '01722222222',
            'package_id' => $package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'user_sec_02',
            'pppoe_password' => 'pppoe_pass_2',
            'monthly_bill' => 1200,
            'balance' => 0,
            'status' => 'active',
            'connection_date' => now()->toDateString(),
        ]);
    }

    /**
     * 1. Test security response headers are active.
     */
    public function test_security_headers_are_present_on_web_responses(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /**
     * 2. Test guests cannot access protected admin or customer endpoints.
     */
    public function test_guest_cannot_access_protected_admin_or_customer_endpoints(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/customers')->assertRedirect('/login');
        $this->get('/admin/bills')->assertRedirect('/login');
        $this->get('/admin/settings/backup')->assertRedirect('/login');
        $this->get('/customer/dashboard')->assertRedirect('/login');
        $this->get('/customer/bills')->assertRedirect('/login');
    }

    /**
     * 3. Test customer cannot access ANY admin routes (Customer -> Admin separation).
     */
    public function test_customer_cannot_access_any_admin_routes(): void
    {
        $this->actingAs($this->customerUser1);

        $adminRoutes = [
            '/admin/dashboard',
            '/admin/customers',
            '/admin/bills',
            '/admin/payments',
            '/admin/packages',
            '/admin/staff',
            '/admin/roles',
            '/admin/settings',
            '/admin/settings/sms',
            '/admin/settings/backup',
            '/admin/audit-logs',
            '/admin/network',
        ];

        foreach ($adminRoutes as $route) {
            $response = $this->get($route);
            $this->assertEquals(403, $response->status(), "Customer was unexpectedly allowed access to: {$route}");
        }
    }

    /**
     * 4. Test IDOR protection: Customer A cannot view or print Customer B's bill.
     */
    public function test_customer_cannot_view_or_print_another_customer_bill(): void
    {
        // Bill for Customer 2
        $bill2 = Bill::create([
            'bill_number' => 'INV-SEC-002',
            'customer_id' => $this->customer2->id,
            'package_id' => $this->customer2->package_id,
            'amount' => 1200,
            'paid_amount' => 0,
            'due_amount' => 1200,
            'status' => 'unpaid',
            'billing_month' => now()->format('Y-m'),
            'bill_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        // Customer 1 attempts to access Customer 2's bill
        $this->actingAs($this->customerUser1);

        $response = $this->get("/customer/bills/{$bill2->id}");
        $this->assertTrue(in_array($response->status(), [403, 404]), 'Customer 1 accessed Customer 2 bill details!');

        $printResponse = $this->get("/customer/bills/{$bill2->id}/print");
        $this->assertTrue(in_array($printResponse->status(), [403, 404]), 'Customer 1 accessed Customer 2 bill print!');
    }

    /**
     * 5. Test IDOR protection: Customer A cannot view or download Customer B's payment receipt or slip.
     */
    public function test_customer_cannot_access_another_customer_payment_receipt_or_slip(): void
    {
        Storage::fake('local');
        $fakePath = 'payments/screenshots/secret_slip_02.png';
        Storage::disk('local')->put($fakePath, 'dummy-content');

        $payment2 = Payment::create([
            'payment_number' => 'PAY-SEC-002',
            'customer_id' => $this->customer2->id,
            'amount' => 1200,
            'payment_method' => 'bkash',
            'transaction_id' => 'TXNSEC999',
            'screenshot_path' => $fakePath,
            'payment_date' => now()->toDateString(),
            'billing_month' => now()->format('Y-m'),
            'status' => 'approved',
        ]);

        // Customer 1 tries to access Customer 2's payment
        $this->actingAs($this->customerUser1);

        $receiptResponse = $this->get("/customer/payments/{$payment2->id}/receipt");
        $this->assertTrue(in_array($receiptResponse->status(), [403, 404]), 'Customer 1 accessed Customer 2 receipt!');

        $slipResponse = $this->get("/customer/payments/{$payment2->id}/screenshot");
        $this->assertTrue(in_array($slipResponse->status(), [403, 404]), 'Customer 1 accessed Customer 2 slip screenshot!');
    }

    /**
     * 6. Test IDOR protection: Customer A cannot view Customer B's support tickets.
     */
    public function test_customer_cannot_access_another_customer_support_ticket(): void
    {
        $ticket2 = Complaint::create([
            'ticket_number' => 'TCK-SEC-002',
            'customer_id' => $this->customer2->id,
            'subject' => 'Confidential customer issue',
            'description' => 'Customer 2 private network complaint',
            'priority' => 'high',
            'status' => 'open',
        ]);

        // Customer 1 tries to access Customer 2's ticket
        $this->actingAs($this->customerUser1);

        $response = $this->get("/customer/tickets/{$ticket2->id}");
        $this->assertTrue(in_array($response->status(), [403, 404]), 'Customer 1 accessed Customer 2 support ticket!');
    }

    /**
     * 7. Test Customer cannot submit payment for another customer's bill.
     */
    public function test_customer_cannot_submit_payment_for_another_customer_bill(): void
    {
        $bill2 = Bill::create([
            'bill_number' => 'INV-SEC-003',
            'customer_id' => $this->customer2->id,
            'package_id' => $this->customer2->package_id,
            'amount' => 1200,
            'paid_amount' => 0,
            'due_amount' => 1200,
            'status' => 'unpaid',
            'billing_month' => now()->format('Y-m'),
            'bill_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->actingAs($this->customerUser1);

        $response = $this->post('/customer/payments', [
            'bill_id' => $bill2->id,
            'amount' => 1200,
            'payment_method' => 'bkash',
            'transaction_id' => 'TXNSEC888',
            'payment_date' => now()->toDateString(),
        ]);

        // Expect redirect with error
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('payments', [
            'transaction_id' => 'TXNSEC888',
            'customer_id' => $this->customer2->id,
        ]);
    }

    /**
     * 8. Test Customer cannot approve own payment.
     */
    public function test_customer_cannot_approve_payment(): void
    {
        $payment = Payment::create([
            'payment_number' => 'PAY-SEC-004',
            'customer_id' => $this->customer1->id,
            'amount' => 800,
            'payment_method' => 'bkash',
            'transaction_id' => 'TXNSEC777',
            'payment_date' => now()->toDateString(),
            'billing_month' => now()->format('Y-m'),
            'status' => 'pending',
        ]);

        $this->actingAs($this->customerUser1);

        // Attempt direct POST to admin approval endpoint
        $response = $this->post("/admin/payments/{$payment->id}/approve");
        $this->assertEquals(403, $response->status());

        $payment->refresh();
        $this->assertEquals('pending', $payment->status);
    }

    /**
     * 9. Test prevention of duplicate payment approval.
     */
    public function test_payment_cannot_be_approved_twice(): void
    {
        $bill = Bill::create([
            'bill_number' => 'INV-SEC-005',
            'customer_id' => $this->customer1->id,
            'package_id' => $this->customer1->package_id,
            'amount' => 800,
            'paid_amount' => 0,
            'due_amount' => 800,
            'status' => 'unpaid',
            'billing_month' => now()->format('Y-m'),
            'bill_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $payment = Payment::create([
            'payment_number' => 'PAY-SEC-005',
            'customer_id' => $this->customer1->id,
            'bill_id' => $bill->id,
            'amount' => 800,
            'payment_method' => 'bkash',
            'transaction_id' => 'TXNSEC555',
            'payment_date' => now()->toDateString(),
            'billing_month' => now()->format('Y-m'),
            'status' => 'pending',
        ]);

        $this->actingAs($this->adminUser);

        // First approval
        $this->post("/admin/payments/{$payment->id}/approve");
        $payment->refresh();
        $this->assertEquals('approved', $payment->status);

        // Second approval attempt should be rejected safely
        $secondResponse = $this->post("/admin/payments/{$payment->id}/approve");
        $secondResponse->assertSessionHas('error');
    }

    /**
     * 10. Test live traffic API isolates customer and never leaks MikroTik credentials.
     */
    public function test_customer_live_traffic_isolates_data_and_omits_credentials(): void
    {
        $this->actingAs($this->customerUser1);

        $response = $this->getJson('/customer/live-traffic');
        $response->assertStatus(200);

        // Assert customer username matches customer 1
        $data = $response->json('data');
        if ($data) {
            $this->assertEquals($this->customer1->pppoe_username, $data['username']);
            $this->assertArrayNotHasKey('pppoe_password', $data);
            $this->assertArrayNotHasKey('router_password', $data);
        }
    }

    /**
     * 11. Test file upload rejects malicious PHP payloads in complaint ticket attachments.
     */
    public function test_complaint_service_rejects_malicious_php_files(): void
    {
        $service = app(ComplaintService::class);

        // Fake malicious PHP file
        $maliciousFile = UploadedFile::fake()->createWithContent('exploit.php', '<?php system($_GET["cmd"]); ?>');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid file extension');
        $service->validateAttachment($maliciousFile);
    }

    /**
     * 12. Test file upload rejects PHP script disguised with allowed image extension.
     */
    public function test_complaint_service_rejects_disguised_php_script(): void
    {
        $service = app(ComplaintService::class);

        // Fake disguised image with PHP tag
        $disguisedFile = UploadedFile::fake()->createWithContent('exploit.png', "GIF89a\n<?php phpinfo(); ?>");

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Malicious or executable script detected');
        $service->validateAttachment($disguisedFile);
    }

    /**
     * 13. Test backup service validates filenames and blocks path traversal attempts.
     */
    public function test_backup_service_prevents_path_traversal(): void
    {
        $backupService = app(BackupService::class);

        $this->assertFalse($backupService->isValidFilename('../../etc/passwd'));
        $this->assertFalse($backupService->isValidFilename('../.env'));
        $this->assertFalse($backupService->isValidFilename('backup\..\..\windows\system32\config\sam'));
        $this->assertFalse($backupService->isValidFilename('.hidden_file'));
        $this->assertFalse($backupService->isValidFilename('exploit.php'));
        $this->assertFalse($backupService->isValidFilename("backup_test.sqlite\0.php"));

        // Valid filename
        $this->assertTrue($backupService->isValidFilename('backup_2026_09_22_120000.sqlite'));
    }

    /**
     * 14. Test router passwords are encrypted at rest and hidden from serialization.
     */
    public function test_router_passwords_are_encrypted_and_hidden(): void
    {
        $plainPass = 'MikroTikSuperSecret!2026';
        $router = Router::create([
            'name' => 'Core-CCR-Security-Test',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => $plainPass,
            'is_active' => true,
        ]);

        // Verify database raw value is NOT plaintext
        $rawPassword = DB::table('routers')
            ->where('id', $router->id)
            ->value('password');

        $this->assertNotEquals($plainPass, $rawPassword);
        $this->assertEquals($plainPass, Crypt::decryptString($rawPassword));

        // Verify password is not in array/JSON serialization
        $serialized = $router->toArray();
        $this->assertArrayNotHasKey('password', $serialized);
    }

    /**
     * 15. Test customer PPPoE passwords are encrypted at rest and hidden from serialization.
     */
    public function test_customer_pppoe_passwords_are_encrypted_and_hidden(): void
    {
        $rawPassword = DB::table('customers')
            ->where('id', $this->customer1->id)
            ->value('pppoe_password');

        $this->assertNotEquals('pppoe_pass_1', $rawPassword);
        $this->assertEquals('pppoe_pass_1', Crypt::decryptString($rawPassword));

        $serialized = $this->customer1->toArray();
        $this->assertArrayNotHasKey('pppoe_password', $serialized);
    }

    /**
     * 16. Test PPPoE, Hotspot, and LiveMonitoring routes enforce RBAC permissions.
     */
    public function test_network_routes_enforce_rbac_permissions(): void
    {
        // Create a staff user without network permissions (e.g. only billing)
        $billingRole = Role::firstOrCreate(['slug' => 'billing-officer'], ['name' => 'Billing Officer']);
        $staffUser = User::create([
            'name' => 'Billing Staff',
            'email' => 'billing.staff@test.com',
            'phone' => '01899999999',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('Password123!'),
        ]);
        $staffUser->roles()->sync([$billingRole->id]);

        // Attempting network routes without network.view or network.manage must be 403
        $this->actingAs($staffUser)->get('/admin/network/pppoe')->assertForbidden();
        $this->actingAs($staffUser)->get('/admin/network/pppoe/create')->assertForbidden();
        $this->actingAs($staffUser)->get('/admin/network/hotspot')->assertForbidden();
        $this->actingAs($staffUser)->get('/admin/network/hotspot/create')->assertForbidden();
        $this->actingAs($staffUser)->get('/admin/network/monitoring')->assertForbidden();
        $this->actingAs($staffUser)->get('/admin/network/monitoring/traffic')->assertForbidden();
        $this->actingAs($staffUser)->get('/admin/network/monitoring/graph')->assertForbidden();
        $this->actingAs($staffUser)->post('/admin/network/monitoring/disconnect', [
            'router_id' => 1,
            'username' => 'test',
            'type' => 'pppoe',
        ])->assertForbidden();
    }

    /**
     * 17. Test subscriber traffic endpoints enforce RBAC permissions.
     */
    public function test_subscriber_traffic_endpoints_enforce_rbac(): void
    {
        // Role with no customer view and no network view
        $reportRole = Role::firstOrCreate(['slug' => 'restricted-staff'], ['name' => 'Restricted Staff']);
        $staffUser = User::create([
            'name' => 'Restricted Staff 2',
            'email' => 'restricted.staff2@test.com',
            'phone' => '01899999998',
            'user_type' => 'admin',
            'status' => 'active',
            'password' => Hash::make('Password123!'),
        ]);
        $staffUser->roles()->sync([$reportRole->id]);

        // No network.view and no customers.view
        $this->actingAs($staffUser)->get("/admin/network/subscriber-traffic/{$this->customer1->id}")->assertForbidden();
        $this->actingAs($staffUser)->get('/admin/network/aggregate-traffic')->assertForbidden();
    }

    /**
     * 18. Test open redirect protection on notification mark-as-read.
     */
    public function test_notification_open_redirect_is_blocked(): void
    {
        $notification = SystemNotification::create([
            'user_id' => $this->customerUser1->id,
            'title' => 'Security Notice',
            'message' => 'Check external link',
            'type' => 'alert',
            'action_url' => 'https://malicious-external-site.evil/phishing',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->customerUser1)->get("/customer/notifications/{$notification->id}/read");

        // Should NOT redirect to external malicious site
        $this->assertNotEquals('https://malicious-external-site.evil/phishing', $response->headers->get('Location'));
    }
}
