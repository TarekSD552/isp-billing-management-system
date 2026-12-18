<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SubscriberRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::where('status', 'active')->first();
        $this->package = Package::where('is_active', true)->first();
    }

    /**
     * 1. Required field validation.
     */
    public function test_registration_requires_mandatory_fields(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/customers', []);

        $response->assertSessionHasErrors([
            'customer_code',
            'full_name',
            'phone',
            'area_id',
            'package_id',
            'connection_type',
            'pppoe_username',
            'pppoe_password',
            'billing_cycle_day',
            'status',
        ]);
    }

    /**
     * 2. Customer ID generation and uniqueness.
     */
    public function test_customer_code_generation_and_uniqueness(): void
    {
        $suggestedCode = Customer::generateCustomerCode();
        $this->assertMatchesRegularExpression('/^RNG-\d{4,}$/', $suggestedCode);

        // Create first customer
        Customer::create([
            'customer_code' => 'RNG-3001',
            'full_name' => 'Existing Customer',
            'phone' => '01711000001',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'existing_user',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Attempt duplicate customer_code
        $response = $this->actingAs($this->admin)->post('/admin/customers', [
            'customer_code' => 'RNG-3001',
            'full_name' => 'Duplicate Attempt',
            'phone' => '01711000002',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'another_user',
            'pppoe_password' => 'secret123',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors(['customer_code']);
    }

    /**
     * 3. Successful customer creation and database persistence.
     */
    public function test_customer_creation_and_database_persistence(): void
    {
        $payload = [
            'customer_code' => 'RNG-4001',
            'full_name' => 'Kazi Nazrul',
            'phone' => '01811998877',
            'alt_phone' => '01911998877',
            'email' => 'nazrul@example.com',
            'nid_number' => '1987654321098',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 850.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'nazrul_rd01',
            'pppoe_password' => 'fiberPass99',
            'ip_address' => '192.168.10.55',
            'mac_address' => '00:1A:2B:3C:4D:5E',
            'installation_address' => 'House 42, Road 5, Dhanmondi, Dhaka',
            'billing_cycle_day' => 5,
            'connection_date' => '2026-09-01',
            'expiry_date' => '2026-10-01',
            'status' => 'active',
            'notes' => 'Splitter port 4, Signal -18.5 dBm',
            'create_portal_account' => 1,
        ];

        $response = $this->actingAs($this->admin)->post('/admin/customers', $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'customer_code' => 'RNG-4001',
            'full_name' => 'Kazi Nazrul',
            'phone' => '01811998877',
            'pppoe_username' => 'nazrul_rd01',
            'status' => 'active',
            'billing_cycle_day' => 5,
        ]);

        $customer = Customer::where('customer_code', 'RNG-4001')->first();
        $this->assertNotNull($customer);
        $this->assertStringContainsString('Dhanmondi, Dhaka', $customer->installation_address);
    }

    /**
     * 4. Package and coverage area assignment.
     */
    public function test_package_and_coverage_area_assignment(): void
    {
        $payload = [
            'customer_code' => 'RNG-4002',
            'full_name' => 'Shamsur Rahman',
            'phone' => '01711224466',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'shamsur_rd',
            'pppoe_password' => 'secretPass',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'create_portal_account' => 0,
        ];

        $this->actingAs($this->admin)->post('/admin/customers', $payload);

        $customer = Customer::where('customer_code', 'RNG-4002')->first();
        $this->assertNotNull($customer);
        $this->assertEquals($this->area->id, $customer->area->id);
        $this->assertEquals($this->package->id, $customer->package->id);
    }

    /**
     * 5. Custom monthly rate behavior.
     */
    public function test_custom_monthly_rate_behavior(): void
    {
        // Case A: Custom monthly rate provided
        $payloadA = [
            'customer_code' => 'RNG-4003',
            'full_name' => 'Rate Test Custom',
            'phone' => '01711000101',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 650.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rate_custom',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'create_portal_account' => 0,
        ];
        $this->actingAs($this->admin)->post('/admin/customers', $payloadA);
        $customerA = Customer::where('customer_code', 'RNG-4003')->first();
        $this->assertEquals(650.00, $customerA->effective_monthly_bill);

        // Case B: No custom rate provided (null), fallback to package price
        $payloadB = [
            'customer_code' => 'RNG-4004',
            'full_name' => 'Rate Test Default',
            'phone' => '01711000102',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => null,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rate_default',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'create_portal_account' => 0,
        ];
        $this->actingAs($this->admin)->post('/admin/customers', $payloadB);
        $customerB = Customer::where('customer_code', 'RNG-4004')->first();
        $this->assertEquals((float) $this->package->price, $customerB->effective_monthly_bill);
    }

    /**
     * 6. Connection start and billing expiry dates.
     */
    public function test_connection_start_and_billing_expiry_dates(): void
    {
        // Case A: Explicit dates provided
        $payloadA = [
            'customer_code' => 'RNG-4005',
            'full_name' => 'Date Test Explicit',
            'phone' => '01711000201',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'date_explicit',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'connection_date' => '2026-09-10',
            'expiry_date' => '2026-10-10',
            'status' => 'active',
            'create_portal_account' => 0,
        ];
        $this->actingAs($this->admin)->post('/admin/customers', $payloadA);
        $customerA = Customer::where('customer_code', 'RNG-4005')->first();
        $this->assertEquals('2026-09-10', $customerA->connection_date->format('Y-m-d'));
        $this->assertEquals('2026-10-10', $customerA->expiry_date->format('Y-m-d'));

        // Case B: Null dates provided -> defaults to today and today + 1 month
        $payloadB = [
            'customer_code' => 'RNG-4006',
            'full_name' => 'Date Test Default',
            'phone' => '01711000202',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'date_default',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'connection_date' => null,
            'expiry_date' => null,
            'status' => 'active',
            'create_portal_account' => 0,
        ];
        $this->actingAs($this->admin)->post('/admin/customers', $payloadB);
        $customerB = Customer::where('customer_code', 'RNG-4006')->first();
        $this->assertEquals(Carbon::today()->format('Y-m-d'), $customerB->connection_date->format('Y-m-d'));
        $expectedExpiry = Carbon::today()->addDays((int) ($this->package->validity_days ?: 30))->format('Y-m-d');
        $this->assertEquals($expectedExpiry, $customerB->expiry_date->format('Y-m-d'));
    }

    /**
     * 7. Billing cycle day validation.
     */
    public function test_billing_cycle_day_validation(): void
    {
        // Invalid cycle day (0 or 29)
        $response = $this->actingAs($this->admin)->post('/admin/customers', [
            'customer_code' => 'RNG-4007',
            'full_name' => 'Cycle Test',
            'phone' => '01711000301',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'cycle_invalid',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 31,
            'status' => 'active',
        ]);
        $response->assertSessionHasErrors(['billing_cycle_day']);

        // Valid cycle day (1 to 28)
        $validResponse = $this->actingAs($this->admin)->post('/admin/customers', [
            'customer_code' => 'RNG-4008',
            'full_name' => 'Cycle Test Valid',
            'phone' => '01711000302',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'cycle_valid',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 28,
            'status' => 'active',
            'create_portal_account' => 0,
        ]);
        $validResponse->assertSessionDoesntHaveErrors(['billing_cycle_day']);
        $this->assertDatabaseHas('customers', ['customer_code' => 'RNG-4008', 'billing_cycle_day' => 28]);
    }

    /**
     * 8. PPPoE username uniqueness.
     */
    public function test_pppoe_username_uniqueness(): void
    {
        Customer::create([
            'customer_code' => 'RNG-4009',
            'full_name' => 'User Unique A',
            'phone' => '01711000401',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'unique_pppoe_user',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post('/admin/customers', [
            'customer_code' => 'RNG-4010',
            'full_name' => 'User Unique B',
            'phone' => '01711000402',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'unique_pppoe_user', // Duplicate
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors(['pppoe_username']);
    }

    /**
     * 9. PPPoE password secure/encrypted storage.
     */
    public function test_pppoe_password_secure_encrypted_storage(): void
    {
        $rawPassword = 'MySecretFiberPassword#2026';

        $payload = [
            'customer_code' => 'RNG-4011',
            'full_name' => 'Security Audit Customer',
            'phone' => '01711000501',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'security_audit',
            'pppoe_password' => $rawPassword,
            'billing_cycle_day' => 1,
            'status' => 'active',
            'create_portal_account' => 0,
        ];

        $this->actingAs($this->admin)->post('/admin/customers', $payload);

        $customer = Customer::where('customer_code', 'RNG-4011')->first();
        $this->assertNotNull($customer);

        // Verify the raw database column is NOT the plain password
        $rawDbValue = DB::table('customers')
            ->where('id', $customer->id)
            ->value('pppoe_password');

        $this->assertNotEquals($rawPassword, $rawDbValue);

        // Verify it can be decrypted and matches
        $this->assertEquals($rawPassword, $customer->decrypted_pppoe_password);
        $this->assertEquals($rawPassword, Crypt::decryptString($rawDbValue));
    }

    /**
     * 10. Assigned IP and MAC validation.
     */
    public function test_assigned_ip_and_mac_validation(): void
    {
        // Invalid IP rejected
        $response = $this->actingAs($this->admin)->post('/admin/customers', [
            'customer_code' => 'RNG-4012',
            'full_name' => 'IP Test',
            'phone' => '01711000601',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'ip_invalid',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'ip_address' => '999.999.999.999', // Invalid IP
            'status' => 'active',
        ]);
        $response->assertSessionHasErrors(['ip_address']);

        // Valid IP and MAC accepted
        $validResponse = $this->actingAs($this->admin)->post('/admin/customers', [
            'customer_code' => 'RNG-4013',
            'full_name' => 'IP Valid Test',
            'phone' => '01711000602',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'ip_valid',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'ip_address' => '10.20.30.40',
            'mac_address' => '00:11:22:33:44:55',
            'status' => 'active',
            'create_portal_account' => 0,
        ]);
        $validResponse->assertSessionDoesntHaveErrors(['ip_address', 'mac_address']);
        $this->assertDatabaseHas('customers', [
            'customer_code' => 'RNG-4013',
            'ip_address' => '10.20.30.40',
            'mac_address' => '00:11:22:33:44:55',
        ]);
    }

    /**
     * 11. Subscriber portal account creation.
     */
    public function test_subscriber_portal_account_creation(): void
    {
        $payload = [
            'customer_code' => 'RNG-4014',
            'full_name' => 'Portal Subscriber',
            'phone' => '01711000701',
            'email' => 'portaluser@example.com',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'portal_user',
            'pppoe_password' => 'portalPass123',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'create_portal_account' => 1,
        ];

        $this->actingAs($this->admin)->post('/admin/customers', $payload);

        $customer = Customer::where('customer_code', 'RNG-4014')->first();
        $this->assertNotNull($customer);
        $this->assertNotNull($customer->user_id);

        $user = User::find($customer->user_id);
        $this->assertNotNull($user);
        $this->assertEquals('Portal Subscriber', $user->name);
        $this->assertEquals('portaluser@example.com', $user->email);
        $this->assertEquals('customer', $user->user_type);
        $this->assertEquals('active', $user->status);
        $this->assertTrue(Hash::check('portalPass123', $user->password));
    }

    /**
     * 12. Correct initial account status.
     */
    public function test_correct_initial_account_status(): void
    {
        // Pending status
        $payloadPending = [
            'customer_code' => 'RNG-4015',
            'full_name' => 'Pending Customer',
            'phone' => '01711000801',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'pending_user',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'pending',
            'create_portal_account' => 1,
        ];
        $this->actingAs($this->admin)->post('/admin/customers', $payloadPending);
        $customerPending = Customer::where('customer_code', 'RNG-4015')->first();
        $this->assertEquals('pending', $customerPending->status);

        // Suspended status
        $payloadSuspended = [
            'customer_code' => 'RNG-4016',
            'full_name' => 'Suspended Customer',
            'phone' => '01711000802',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'suspended_user',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'suspended',
            'create_portal_account' => 1,
        ];
        $this->actingAs($this->admin)->post('/admin/customers', $payloadSuspended);
        $customerSuspended = Customer::where('customer_code', 'RNG-4016')->first();
        $this->assertEquals('suspended', $customerSuspended->status);
        $this->assertEquals('suspended', $customerSuspended->user->status);
    }

    /**
     * 13. Customer appears correctly in Customer Directory after registration.
     */
    public function test_customer_appears_in_customer_directory_and_search(): void
    {
        $payload = [
            'customer_code' => 'RNG-4017',
            'full_name' => 'Directory Search Test',
            'phone' => '01799887766',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'dir_search_user',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'create_portal_account' => 0,
        ];

        $this->actingAs($this->admin)->post('/admin/customers', $payload);

        // Access directory listing
        $response = $this->actingAs($this->admin)->get('/admin/customers?search=Directory+Search+Test');
        $response->assertStatus(200);
        $response->assertSee('RNG-4017');
        $response->assertSee('Directory Search Test');
        $response->assertSee('01799887766');
    }

    /**
     * 14. Customer View and Edit pages load correctly.
     */
    public function test_customer_view_and_edit_pages_load(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-4018',
            'full_name' => 'View Edit Customer',
            'phone' => '01711000901',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'view_edit_user',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Test Show Page
        $showResponse = $this->actingAs($this->admin)->get("/admin/customers/{$customer->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee('RNG-4018');
        $showResponse->assertSee('View Edit Customer');
        $showResponse->assertSee('view_edit_user');

        // Test Edit Page
        $editResponse = $this->actingAs($this->admin)->get("/admin/customers/{$customer->id}/edit");
        $editResponse->assertStatus(200);
        $editResponse->assertSee('value="RNG-4018"', false);
        $editResponse->assertSee('value="View Edit Customer"', false);
    }

    /**
     * 15. Billing/invoice relationship is created correctly where applicable.
     */
    public function test_billing_invoice_generation_for_registered_subscriber(): void
    {
        $customer = Customer::create([
            'customer_code' => 'RNG-4019',
            'full_name' => 'Billing Generation Subscriber',
            'phone' => '01711000902',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 900.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'bill_gen_user',
            'pppoe_password' => 'pass1234',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'connection_date' => now()->startOfMonth(),
            'expiry_date' => now()->addMonth(),
        ]);

        $billingService = app(BillingService::class);
        $currentMonth = date('Y-m');
        $result = $billingService->generateMonthlyBills($currentMonth);

        $this->assertGreaterThanOrEqual(1, $result['created']);

        $this->assertDatabaseHas('bills', [
            'customer_id' => $customer->id,
            'billing_month' => $currentMonth,
            'current_bill' => 900.00,
            'payable_amount' => 900.00,
        ]);
    }

    /**
     * 16. Customer portal login works for the newly created subscriber.
     */
    public function test_customer_portal_login_works_for_new_subscriber(): void
    {
        $payload = [
            'customer_code' => 'RNG-4020',
            'full_name' => 'Login Subscriber',
            'phone' => '01711000999',
            'email' => 'login_subscriber@rongdhonu.net',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'portal_login_user',
            'pppoe_password' => 'myPortalPass2026',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'create_portal_account' => 1,
        ];

        $this->actingAs($this->admin)->post('/admin/customers', $payload);

        $customer = Customer::where('customer_code', 'RNG-4020')->first();
        $this->assertNotNull($customer);
        $this->assertNotNull($customer->user);

        // Sign out admin
        $this->post('/logout');
        $this->assertGuest();

        // Sign in as new subscriber using username
        $loginResponse = $this->post('/login', [
            'login' => $customer->user->username,
            'password' => 'myPortalPass2026',
            'portal_type' => 'customer',
        ]);

        $loginResponse->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($customer->user);

        // Sign out and sign in using customer_code
        $this->post('/logout');
        $this->assertGuest();

        $codeLoginResponse = $this->post('/login', [
            'login' => 'RNG-4020',
            'password' => 'myPortalPass2026',
            'portal_type' => 'customer',
        ]);
        $codeLoginResponse->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($customer->user);
    }

    /**
     * 17. Duplicate and invalid submissions are handled safely.
     */
    public function test_duplicate_and_invalid_submissions_are_handled_safely(): void
    {
        // Invalid area and package
        $response = $this->actingAs($this->admin)->post('/admin/customers', [
            'customer_code' => 'RNG-9999',
            'full_name' => 'Invalid Foreign Keys',
            'phone' => '01711000998',
            'area_id' => 99999, // Non-existent
            'package_id' => 99999, // Non-existent
            'connection_type' => 'invalid_type', // Invalid enum
            'pppoe_username' => 'invalid_fk_user',
            'pppoe_password' => '12', // Too short (min 4)
            'billing_cycle_day' => 0, // Out of range
            'status' => 'invalid_status', // Invalid enum
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors([
            'area_id',
            'package_id',
            'connection_type',
            'pppoe_password',
            'billing_cycle_day',
            'status',
        ]);

        $this->assertDatabaseMissing('customers', ['customer_code' => 'RNG-9999']);
    }
}
