<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerViewEditWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customerUser;

    protected Area $area1;

    protected Area $area2;

    protected Package $package1;

    protected Package $package2;

    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area1 = Area::first();
        $this->area2 = Area::skip(1)->first() ?? Area::create(['name' => 'Zone North', 'code' => 'ZN-01']);
        $this->package1 = Package::first();
        $this->package2 = Package::skip(1)->first() ?? Package::create([
            'name' => 'Ultra 50M',
            'speed_mbps' => 50,
            'price' => 1500.00,
            'billing_type' => 'prepaid',
            'is_active' => true,
        ]);

        // Create linked portal user
        $this->customerUser = User::create([
            'name' => 'Existing Subscriber',
            'email' => 'subscriber.test@customer.rongdhonu.net',
            'phone' => '01711999888',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret1234'),
        ]);

        // Create a test customer
        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-5001',
            'full_name' => 'Existing Subscriber',
            'phone' => '01711999888',
            'alt_phone' => '01811999888',
            'email' => 'subscriber.test@customer.rongdhonu.net',
            'nid_number' => '19901234567890123',
            'area_id' => $this->area1->id,
            'package_id' => $this->package1->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser5001',
            'pppoe_password' => 'secret1234',
            'ip_address' => '10.10.20.50',
            'mac_address' => '00:1A:2B:3C:4D:EF',
            'installation_address' => 'Flat 4A, Road 12, Sector 3',
            'billing_cycle_day' => 1,
            'connection_date' => Carbon::now()->subMonths(2),
            'expiry_date' => Carbon::now()->addDays(15),
            'status' => 'active',
            'balance' => 0.00,
            'created_by' => $this->admin->id,
            'notes' => 'VIP corporate subscriber line',
        ]);
    }

    /**
     * 1. Customer Directory -> View Customer loads successfully.
     */
    public function test_customer_directory_to_view_customer(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertOk();
        $response->assertViewIs('admin.customers.show');
        $response->assertSee($this->customer->full_name);
        $response->assertSee($this->customer->customer_code);
        $response->assertSee($this->customer->pppoe_username);
    }

    /**
     * 2. Customer Directory -> Edit Customer loads successfully.
     */
    public function test_customer_directory_to_edit_customer(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.edit', $this->customer));

        $response->assertOk();
        $response->assertViewIs('admin.customers.edit');
        $response->assertSee($this->customer->customer_code);
        $response->assertSee($this->customer->full_name);
        $response->assertSee($this->customer->pppoe_username);
    }

    /**
     * 3. Customer profile data displays and persists accurately.
     */
    public function test_customer_profile_data(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));

        $response->assertSee('01711999888');
        $response->assertSee('01811999888');
        $response->assertSee('subscriber.test@customer.rongdhonu.net');
        $response->assertSee('19901234567890123');
        $response->assertSee('VIP corporate subscriber line');
    }

    /**
     * 4. Package assignment & update.
     */
    public function test_package_assignment_and_update(): void
    {
        $payload = $this->getValidUpdatePayload([
            'package_id' => $this->package2->id,
            'monthly_bill' => null, // clear custom rate so it inherits package2 price
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload);

        $response->assertRedirect(route('admin.customers.show', $this->customer));
        $this->customer->refresh();
        $this->assertEquals($this->package2->id, $this->customer->package_id);
        $this->assertEquals($this->package2->price, $this->customer->effective_monthly_bill);
    }

    /**
     * 5. Coverage area assignment & update.
     */
    public function test_coverage_area_assignment_and_update(): void
    {
        $payload = $this->getValidUpdatePayload([
            'area_id' => $this->area2->id,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload);

        $response->assertRedirect(route('admin.customers.show', $this->customer));
        $this->customer->refresh();
        $this->assertEquals($this->area2->id, $this->customer->area_id);
    }

    /**
     * 6. Custom monthly rate behavior.
     */
    public function test_custom_monthly_rate_behavior(): void
    {
        $payload = $this->getValidUpdatePayload([
            'monthly_bill' => 1450.50,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload);

        $response->assertRedirect(route('admin.customers.show', $this->customer));
        $this->customer->refresh();
        $this->assertEquals(1450.50, $this->customer->monthly_bill);
        $this->assertEquals(1450.50, $this->customer->effective_monthly_bill);
    }

    /**
     * 7. Customer status transitions & Quick Status update.
     */
    public function test_customer_status_transitions(): void
    {
        // 1. Quick status update to suspended
        $response = $this->actingAs($this->admin)->post(route('admin.customers.status', $this->customer), [
            'status' => 'suspended',
            'reason' => 'Non-payment cutoff',
        ]);

        $response->assertSessionHas('success');
        $this->customer->refresh();
        $this->assertEquals('suspended', $this->customer->status);
        $this->customerUser->refresh();
        $this->assertEquals('suspended', $this->customerUser->status);

        // 2. Quick status update back to active
        $response2 = $this->actingAs($this->admin)->post(route('admin.customers.status', $this->customer), [
            'status' => 'active',
            'reason' => 'Payment verified',
        ]);

        $response2->assertSessionHas('success');
        $this->customer->refresh();
        $this->assertEquals('active', $this->customer->status);
        $this->customerUser->refresh();
        $this->assertEquals('active', $this->customerUser->status);
    }

    /**
     * 8. Connection start date persistence.
     */
    public function test_connection_start_date_persistence(): void
    {
        $newDate = Carbon::create(2026, 1, 15);
        $payload = $this->getValidUpdatePayload([
            'connection_date' => $newDate->toDateString(),
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload);

        $response->assertRedirect(route('admin.customers.show', $this->customer));
        $this->customer->refresh();
        $this->assertEquals($newDate->toDateString(), $this->customer->connection_date->toDateString());
    }

    /**
     * 9. Billing expiry date handling.
     */
    public function test_billing_expiry_date_handling(): void
    {
        $newExpiry = Carbon::now()->addDays(30);
        $payload = $this->getValidUpdatePayload([
            'expiry_date' => $newExpiry->toDateString(),
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload);

        $response->assertRedirect(route('admin.customers.show', $this->customer));
        $this->customer->refresh();
        $this->assertEquals($newExpiry->toDateString(), $this->customer->expiry_date->toDateString());
    }

    /**
     * 10. Billing cycle day validation (1 - 28).
     */
    public function test_billing_cycle_day_validation(): void
    {
        // Valid bounds
        $payload = $this->getValidUpdatePayload(['billing_cycle_day' => 15]);
        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload);
        $response->assertRedirect(route('admin.customers.show', $this->customer));
        $this->customer->refresh();
        $this->assertEquals(15, $this->customer->billing_cycle_day);

        // Invalid bounds (0 and 29)
        $invalidZero = $this->getValidUpdatePayload(['billing_cycle_day' => 0]);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $invalidZero)
            ->assertSessionHasErrors(['billing_cycle_day']);

        $invalidHigh = $this->getValidUpdatePayload(['billing_cycle_day' => 29]);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $invalidHigh)
            ->assertSessionHasErrors(['billing_cycle_day']);
    }

    /**
     * 11. PPPoE username updating and self-ignoring uniqueness.
     */
    public function test_pppoe_username_updating_and_self_ignoring(): void
    {
        $payload = $this->getValidUpdatePayload([
            'pppoe_username' => 'testuser5001_renamed',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload);

        $response->assertRedirect(route('admin.customers.show', $this->customer));
        $this->customer->refresh();
        $this->assertEquals('testuser5001_renamed', $this->customer->pppoe_username);
    }

    /**
     * 12. PPPoE credential handling: secure storage, masked view, and password updates.
     */
    public function test_pppoe_credential_handling(): void
    {
        // 1. Check raw database column is encrypted, not cleartext
        $rawPassword = DB::table('customers')
            ->where('id', $this->customer->id)
            ->value('pppoe_password');

        $this->assertNotEquals('secret1234', $rawPassword);
        $this->assertEquals('secret1234', Crypt::decryptString($rawPassword));
        $this->assertEquals('secret1234', $this->customer->decrypted_pppoe_password);

        // 2. View page masks password by default and provides data-secret
        $viewResponse = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));
        $viewResponse->assertOk();
        $viewResponse->assertSee('data-secret="secret1234"', false);
        $viewResponse->assertSee('&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;', false);

        // 3. Update with blank password leaves existing password unchanged
        $blankPasswordPayload = $this->getValidUpdatePayload(['pppoe_password' => '']);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $blankPasswordPayload);
        $this->customer->refresh();
        $this->assertEquals('secret1234', $this->customer->decrypted_pppoe_password);

        // 4. Update with new password re-encrypts PPPoE without changing portal user password (decoupled)
        $newPasswordPayload = $this->getValidUpdatePayload(['pppoe_password' => 'brandnewpass99']);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $newPasswordPayload);
        $this->customer->refresh();
        $this->assertEquals('brandnewpass99', $this->customer->decrypted_pppoe_password);

        $this->customerUser->refresh();
        $this->assertFalse(Hash::check('brandnewpass99', $this->customerUser->password));
    }

    /**
     * 13. Assigned IP validation and persistence.
     */
    public function test_assigned_ip_validation_and_persistence(): void
    {
        // Valid IP
        $payload = $this->getValidUpdatePayload(['ip_address' => '192.168.100.45']);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload)
            ->assertRedirect(route('admin.customers.show', $this->customer));
        $this->customer->refresh();
        $this->assertEquals('192.168.100.45', $this->customer->ip_address);

        // Invalid IP format
        $invalidPayload = $this->getValidUpdatePayload(['ip_address' => '999.999.999.999']);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $invalidPayload)
            ->assertSessionHasErrors(['ip_address']);
    }

    /**
     * 14. MAC binding validation and persistence.
     */
    public function test_mac_binding_persistence(): void
    {
        $payload = $this->getValidUpdatePayload(['mac_address' => 'AA:BB:CC:DD:EE:FF']);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload)
            ->assertRedirect(route('admin.customers.show', $this->customer));

        $this->customer->refresh();
        $this->assertEquals('AA:BB:CC:DD:EE:FF', $this->customer->mac_address);
    }

    /**
     * 15. Customer portal account relationship & synchronization.
     */
    public function test_customer_portal_account_relationship_sync(): void
    {
        $newEmail = 'updated.sub@customer.rongdhonu.net';
        $payload = $this->getValidUpdatePayload([
            'full_name' => 'Updated Subscriber Name',
            'phone' => '01711555444',
            'email' => $newEmail,
        ]);

        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload)
            ->assertRedirect(route('admin.customers.show', $this->customer));

        $this->customerUser->refresh();
        $this->assertEquals('Updated Subscriber Name', $this->customerUser->name);
        $this->assertEquals('01711555444', $this->customerUser->phone);
        $this->assertEquals($newEmail, $this->customerUser->email);
    }

    /**
     * 16. Customer billing / invoice relationships displayed on view.
     */
    public function test_customer_billing_invoice_relationships(): void
    {
        // Generate bill for customer
        $bill = Bill::create([
            'bill_number' => 'RNG-BILL-202609-5001',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package1->id,
            'billing_month' => '2026-09',
            'billing_date' => Carbon::now(),
            'due_date' => Carbon::now()->addDays(7),
            'current_bill' => 1000.00,
            'payable_amount' => 1000.00,
            'paid_amount' => 0.00,
            'due_amount' => 1000.00,
            'status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));
        $response->assertOk();
        $response->assertSee('RNG-BILL-202609-5001');
        $response->assertSee('2026-09');
    }

    /**
     * 17. Payment history relationships displayed on view.
     */
    public function test_payment_history_relationships(): void
    {
        $payment = Payment::create([
            'payment_number' => 'PAY-202609-0099',
            'customer_id' => $this->customer->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX99887766',
            'payment_date' => Carbon::now(),
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.customers.show', $this->customer));
        $response->assertOk();
        $response->assertSee('PAY-202609-0099');
        $response->assertSee('TRX99887766');
    }

    /**
     * 18. Edit form validation handles missing mandatory inputs.
     */
    public function test_edit_form_validation(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), []);

        $response->assertSessionHasErrors([
            'customer_code',
            'full_name',
            'phone',
            'area_id',
            'package_id',
            'connection_type',
            'pppoe_username',
            'billing_cycle_day',
            'status',
            'balance',
        ]);
    }

    /**
     * 19. Update database persistence and Audit Log entry.
     */
    public function test_update_database_persistence_and_audit_logging(): void
    {
        $payload = $this->getValidUpdatePayload([
            'full_name' => 'Audited Name Change',
            'notes' => 'Audit check note',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $payload);

        $response->assertRedirect(route('admin.customers.show', $this->customer));
        $this->assertDatabaseHas('customers', [
            'id' => $this->customer->id,
            'full_name' => 'Audited Name Change',
            'notes' => 'Audit check note',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Customer::class,
            'auditable_id' => $this->customer->id,
            'event' => 'customer_updated',
        ]);
    }

    /**
     * 20. Duplicate username, code and email protection.
     */
    public function test_duplicate_username_code_and_email_protection(): void
    {
        // Create a second customer
        $otherUser = User::create([
            'name' => 'Second User',
            'email' => 'second.user@customer.rongdhonu.net',
            'password' => Hash::make('password'),
            'user_type' => 'customer',
        ]);

        $otherCustomer = Customer::create([
            'user_id' => $otherUser->id,
            'customer_code' => 'RNG-5002',
            'full_name' => 'Second User',
            'phone' => '01799111222',
            'area_id' => $this->area1->id,
            'package_id' => $this->package1->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'second_user_pppoe',
            'pppoe_password' => 'secret',
            'billing_cycle_day' => 1,
            'status' => 'active',
        ]);

        // Attempt to change customer 1's pppoe_username to customer 2's username
        $dupUsernamePayload = $this->getValidUpdatePayload([
            'pppoe_username' => 'second_user_pppoe',
        ]);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $dupUsernamePayload)
            ->assertSessionHasErrors(['pppoe_username']);

        // Attempt to change customer 1's customer_code to customer 2's code
        $dupCodePayload = $this->getValidUpdatePayload([
            'customer_code' => 'RNG-5002',
        ]);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $dupCodePayload)
            ->assertSessionHasErrors(['customer_code']);

        // Attempt to change email to another existing user's email
        $dupEmailPayload = $this->getValidUpdatePayload([
            'email' => 'second.user@customer.rongdhonu.net',
        ]);
        $this->actingAs($this->admin)->put(route('admin.customers.update', $this->customer), $dupEmailPayload)
            ->assertSessionHasErrors(['email']);
    }

    /**
     * 21. Authorization / RBAC protection.
     */
    public function test_authorization_and_rbac_protection(): void
    {
        // Guest access is redirected to login
        $this->get(route('admin.customers.show', $this->customer))->assertRedirect(route('login'));
        $this->get(route('admin.customers.edit', $this->customer))->assertRedirect(route('login'));
        $this->put(route('admin.customers.update', $this->customer), [])->assertRedirect(route('login'));
        $this->delete(route('admin.customers.destroy', $this->customer))->assertRedirect(route('login'));

        // Customer user (non-admin) access is forbidden (403)
        $this->actingAs($this->customerUser)->get(route('admin.customers.show', $this->customer))->assertForbidden();
        $this->actingAs($this->customerUser)->get(route('admin.customers.edit', $this->customer))->assertForbidden();
        $this->actingAs($this->customerUser)->put(route('admin.customers.update', $this->customer), [])->assertForbidden();
        $this->actingAs($this->customerUser)->delete(route('admin.customers.destroy', $this->customer))->assertForbidden();
    }

    /**
     * 22. Delete subscriber action removes customer and portal user safely.
     */
    public function test_delete_action_removes_customer_and_portal_user(): void
    {
        $customerId = $this->customer->id;
        $userId = $this->customerUser->id;

        $response = $this->actingAs($this->admin)->delete(route('admin.customers.destroy', $this->customer));

        $response->assertRedirect(route('admin.customers.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('customers', ['id' => $customerId]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Customer::class,
            'event' => 'customer_deleted',
        ]);
    }

    /**
     * Test searching and filtering in Customer Directory across all fields including Alternative Phone.
     */
    public function test_customer_directory_search_fields_and_filters_including_alternative_phone(): void
    {
        // Create second subscriber with contrasting values
        $customer2 = Customer::create([
            'customer_code' => 'RNG-5002',
            'full_name' => 'Farhan Chowdhury',
            'phone' => '01622334455',
            'alt_phone' => '01599887766',
            'email' => 'farhan.chowdhury@example.com',
            'area_id' => $this->area2->id,
            'package_id' => $this->package2->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'farhan_pppoe_user',
            'pppoe_password' => 'secret1234',
            'billing_cycle_day' => 1,
            'status' => 'suspended',
            'balance' => 500.00,
        ]);

        // 1. Search by Customer ID / Code
        $resCode = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => 'RNG-5001']));
        $resCode->assertOk();
        $resCode->assertSee('Existing Subscriber');
        $resCode->assertDontSee('Farhan Chowdhury');

        // 2. Search by Customer Name (partial)
        $resName = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => 'Farhan']));
        $resName->assertOk();
        $resName->assertSee('Farhan Chowdhury');
        $resName->assertDontSee('Existing Subscriber');

        // 3. Search by Primary Phone
        $resPhone = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => '01711999888']));
        $resPhone->assertOk();
        $resPhone->assertSee('Existing Subscriber');
        $resPhone->assertDontSee('Farhan Chowdhury');

        // 4. Search by Alternative Phone (exact and partial)
        $resAltExact = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => '01599887766']));
        $resAltExact->assertOk();
        $resAltExact->assertSee('Farhan Chowdhury');
        $resAltExact->assertDontSee('Existing Subscriber');

        $resAltPartial = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => '998877']));
        $resAltPartial->assertOk();
        $resAltPartial->assertSee('Farhan Chowdhury');
        $resAltPartial->assertDontSee('Existing Subscriber');

        $resAltCust1 = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => '01811999888']));
        $resAltCust1->assertOk();
        $resAltCust1->assertSee('Existing Subscriber');
        $resAltCust1->assertDontSee('Farhan Chowdhury');

        // 5. Search by Email
        $resEmail = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => 'subscriber.test@customer']));
        $resEmail->assertOk();
        $resEmail->assertSee('Existing Subscriber');
        $resEmail->assertDontSee('Farhan Chowdhury');

        // 6. Search by PPPoE Username
        $resPppoe = $this->actingAs($this->admin)->get(route('admin.customers.index', ['search' => 'farhan_pppoe_user']));
        $resPppoe->assertOk();
        $resPppoe->assertSee('Farhan Chowdhury');
        $resPppoe->assertDontSee('Existing Subscriber');

        // 7. Search with Status filter
        $resStatusMatch = $this->actingAs($this->admin)->get(route('admin.customers.index', [
            'search' => 'Farhan',
            'status' => 'suspended',
        ]));
        $resStatusMatch->assertOk();
        $resStatusMatch->assertSee('Farhan Chowdhury');

        $resStatusMismatch = $this->actingAs($this->admin)->get(route('admin.customers.index', [
            'search' => 'Farhan',
            'status' => 'active',
        ]));
        $resStatusMismatch->assertOk();
        $resStatusMismatch->assertDontSee('Farhan Chowdhury');

        // 8. Search with Area filter
        $resAreaMatch = $this->actingAs($this->admin)->get(route('admin.customers.index', [
            'search' => '01599887766', // alt_phone search
            'area_id' => $this->area2->id,
        ]));
        $resAreaMatch->assertOk();
        $resAreaMatch->assertSee('Farhan Chowdhury');

        $resAreaMismatch = $this->actingAs($this->admin)->get(route('admin.customers.index', [
            'search' => '01599887766', // alt_phone search
            'area_id' => $this->area1->id,
        ]));
        $resAreaMismatch->assertOk();
        $resAreaMismatch->assertDontSee('Farhan Chowdhury');

        // 9. Search with Package filter
        $resPackageMatch = $this->actingAs($this->admin)->get(route('admin.customers.index', [
            'search' => '01599887766',
            'package_id' => $this->package2->id,
        ]));
        $resPackageMatch->assertOk();
        $resPackageMatch->assertSee('Farhan Chowdhury');

        $resPackageMismatch = $this->actingAs($this->admin)->get(route('admin.customers.index', [
            'search' => '01599887766',
            'package_id' => $this->package1->id,
        ]));
        $resPackageMismatch->assertOk();
        $resPackageMismatch->assertDontSee('Farhan Chowdhury');

        // 10. Reset filters (no query parameters returns all records)
        $resReset = $this->actingAs($this->admin)->get(route('admin.customers.index'));
        $resReset->assertOk();
        $resReset->assertSee('Existing Subscriber');
        $resReset->assertSee('Farhan Chowdhury');

        // 11. Combined: Search by Alternative Phone + Status + Area + Package
        $resCombined = $this->actingAs($this->admin)->get(route('admin.customers.index', [
            'search' => '01599887766',
            'status' => 'suspended',
            'area_id' => $this->area2->id,
            'package_id' => $this->package2->id,
        ]));
        $resCombined->assertOk();
        $resCombined->assertSee('Farhan Chowdhury');
        $resCombined->assertDontSee('Existing Subscriber');
    }

    /**
     * Helper to get a valid update payload for tests.
     */
    protected function getValidUpdatePayload(array $overrides = []): array
    {
        return array_merge([
            'customer_code' => $this->customer->customer_code,
            'full_name' => $this->customer->full_name,
            'phone' => $this->customer->phone,
            'alt_phone' => $this->customer->alt_phone,
            'email' => $this->customer->email,
            'nid_number' => $this->customer->nid_number,
            'area_id' => $this->customer->area_id,
            'package_id' => $this->customer->package_id,
            'monthly_bill' => $this->customer->monthly_bill,
            'connection_type' => $this->customer->connection_type,
            'pppoe_username' => $this->customer->pppoe_username,
            'pppoe_password' => '',
            'ip_address' => $this->customer->ip_address,
            'mac_address' => $this->customer->mac_address,
            'installation_address' => $this->customer->installation_address,
            'billing_cycle_day' => $this->customer->billing_cycle_day,
            'connection_date' => $this->customer->connection_date ? $this->customer->connection_date->toDateString() : null,
            'expiry_date' => $this->customer->expiry_date ? $this->customer->expiry_date->toDateString() : null,
            'status' => $this->customer->status,
            'balance' => $this->customer->balance,
            'notes' => $this->customer->notes,
        ], $overrides);
    }
}
