<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerPortalCredentialManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $staffUser;

    protected Router $router;

    protected Package $package;

    protected Area $area;

    protected Customer $existingCustomer;

    protected User $existingPortalUser;

    protected Customer $importedCustomerWithoutUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::where('email', 'admin@rongdhonu.net')->first();

        // Create a staff user without customers.edit permission
        $this->staffUser = User::create([
            'name' => 'Field Technician',
            'email' => 'tech@rongdhonu.net',
            'phone' => '01799999999',
            'user_type' => 'staff',
            'status' => 'active',
            'password' => Hash::make('Secret123!'),
        ]);

        $this->area = Area::first();

        $this->router = Router::create([
            'name' => 'Edge Router 1',
            'ip_address' => '192.168.88.1',
            'username' => 'admin',
            'password' => 'secret123',
            'api_port' => 8728,
            'api_ssl_port' => 8729,
            'use_ssl' => false,
            'status' => 'online',
            'area_id' => $this->area->id,
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'Standard 15 Mbps',
            'slug' => 'standard-15-mbps',
            'speed_mbps' => 15,
            'price' => 800.00,
            'is_active' => true,
        ]);

        // Customer with an existing linked portal user
        $this->existingPortalUser = User::create([
            'name' => 'Existing Customer',
            'email' => 'existing@portal.test',
            'phone' => '01711223344',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('OldPortalPass123'),
        ]);

        $this->existingCustomer = Customer::create([
            'user_id' => $this->existingPortalUser->id,
            'customer_code' => 'RNG-2001',
            'full_name' => 'Existing Customer',
            'phone' => '01711223344',
            'email' => 'existing@portal.test',
            'area_id' => $this->area->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'existing_pppoe_user',
            'pppoe_password' => 'PppoeSecretOriginal',
            'billing_cycle_day' => 1,
            'status' => 'active',
            'balance' => 0.00,
        ]);

        // Customer imported from MikroTik WITHOUT a linked user account (user_id = null)
        $this->importedCustomerWithoutUser = Customer::create([
            'user_id' => null,
            'customer_code' => 'RNG-1005',
            'full_name' => 'RDN-1 Test Customer',
            'phone' => '01733119269',
            'email' => 'tarekrahaman186@gmail.com',
            'area_id' => $this->area->id,
            'router_id' => $this->router->id,
            'package_id' => $this->package->id,
            'monthly_bill' => 800.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'RDN-1',
            'pppoe_password' => null,
            'billing_cycle_day' => 5,
            'status' => 'active',
            'balance' => 0.00,
        ]);
    }

    /**
     * 1. Test existing customer portal password can be reset by admin.
     */
    public function test_existing_customer_portal_password_can_be_reset(): void
    {
        $response = $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->existingCustomer),
            [
                'customer_code' => $this->existingCustomer->customer_code,
                'full_name' => $this->existingCustomer->full_name,
                'phone' => $this->existingCustomer->phone,
                'area_id' => $this->existingCustomer->area_id,
                'package_id' => $this->existingCustomer->package_id,
                'connection_type' => $this->existingCustomer->connection_type,
                'pppoe_username' => $this->existingCustomer->pppoe_username,
                'billing_cycle_day' => $this->existingCustomer->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'BrandNewPassword123!',
                'portal_password_confirmation' => 'BrandNewPassword123!',
            ]
        );

        $response->assertRedirect(route('admin.customers.show', $this->existingCustomer));
        $this->existingPortalUser->refresh();
        $this->assertTrue(Hash::check('BrandNewPassword123!', $this->existingPortalUser->password));
    }

    /**
     * 2. Test password is securely hashed in database.
     */
    public function test_password_is_securely_hashed_in_database(): void
    {
        $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->existingCustomer),
            [
                'customer_code' => $this->existingCustomer->customer_code,
                'full_name' => $this->existingCustomer->full_name,
                'phone' => $this->existingCustomer->phone,
                'area_id' => $this->existingCustomer->area_id,
                'package_id' => $this->existingCustomer->package_id,
                'connection_type' => $this->existingCustomer->connection_type,
                'pppoe_username' => $this->existingCustomer->pppoe_username,
                'billing_cycle_day' => $this->existingCustomer->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'SecurePass987!',
                'portal_password_confirmation' => 'SecurePass987!',
            ]
        );

        $this->existingPortalUser->refresh();
        $rawPasswordInDb = $this->existingPortalUser->getRawOriginal('password');
        $this->assertNotEquals('SecurePass987!', $rawPasswordInDb);
        $this->assertStringStartsWith('$2y$', $rawPasswordInDb);
    }

    /**
     * 3. Test existing password hash is never rendered on edit or show view.
     */
    public function test_existing_password_hash_is_never_rendered(): void
    {
        $rawHash = $this->existingPortalUser->getRawOriginal('password');

        $responseEdit = $this->actingAs($this->adminUser)->get(
            route('admin.customers.edit', $this->existingCustomer)
        );
        $responseEdit->assertOk();
        $responseEdit->assertDontSee($rawHash, false);

        $responseShow = $this->actingAs($this->adminUser)->get(
            route('admin.customers.show', $this->existingCustomer)
        );
        $responseShow->assertOk();
        $responseShow->assertDontSee($rawHash, false);
    }

    /**
     * 4. Test PPPoE password remains unchanged after portal password reset.
     */
    public function test_pppoe_password_remains_unchanged_after_portal_password_reset(): void
    {
        $originalPppoeSecret = $this->existingCustomer->decrypted_pppoe_password;
        $this->assertEquals('PppoeSecretOriginal', $originalPppoeSecret);

        $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->existingCustomer),
            [
                'customer_code' => $this->existingCustomer->customer_code,
                'full_name' => $this->existingCustomer->full_name,
                'phone' => $this->existingCustomer->phone,
                'area_id' => $this->existingCustomer->area_id,
                'package_id' => $this->existingCustomer->package_id,
                'connection_type' => $this->existingCustomer->connection_type,
                'pppoe_username' => $this->existingCustomer->pppoe_username,
                'pppoe_password' => '', // blank to keep unchanged
                'billing_cycle_day' => $this->existingCustomer->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'NewPortalSecretOnly!',
                'portal_password_confirmation' => 'NewPortalSecretOnly!',
            ]
        );

        $this->existingCustomer->refresh();
        $this->assertEquals('PppoeSecretOriginal', $this->existingCustomer->decrypted_pppoe_password);
        $this->existingPortalUser->refresh();
        $this->assertTrue(Hash::check('NewPortalSecretOnly!', $this->existingPortalUser->password));
    }

    /**
     * 5. Test imported customer without user_id can receive a portal account.
     */
    public function test_imported_customer_without_user_id_can_receive_a_portal_account(): void
    {
        $this->assertNull($this->importedCustomerWithoutUser->user_id);

        $response = $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->importedCustomerWithoutUser),
            [
                'customer_code' => $this->importedCustomerWithoutUser->customer_code,
                'full_name' => $this->importedCustomerWithoutUser->full_name,
                'phone' => $this->importedCustomerWithoutUser->phone,
                'email' => $this->importedCustomerWithoutUser->email,
                'area_id' => $this->importedCustomerWithoutUser->area_id,
                'package_id' => $this->importedCustomerWithoutUser->package_id,
                'connection_type' => $this->importedCustomerWithoutUser->connection_type,
                'pppoe_username' => $this->importedCustomerWithoutUser->pppoe_username,
                'billing_cycle_day' => $this->importedCustomerWithoutUser->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'RdnTestPass2026!',
                'portal_password_confirmation' => 'RdnTestPass2026!',
            ]
        );

        $response->assertRedirect(route('admin.customers.show', $this->importedCustomerWithoutUser));
        $this->importedCustomerWithoutUser->refresh();

        $this->assertNotNull($this->importedCustomerWithoutUser->user_id);
        $this->assertNotNull($this->importedCustomerWithoutUser->user);
        $this->assertEquals('customer', $this->importedCustomerWithoutUser->user->user_type);
        $this->assertEquals('01733119269', $this->importedCustomerWithoutUser->user->phone);
        $this->assertTrue(Hash::check('RdnTestPass2026!', $this->importedCustomerWithoutUser->user->password));
    }

    /**
     * 6. Test new portal User is correctly linked to Customer.
     */
    public function test_new_portal_user_is_correctly_linked_to_customer(): void
    {
        $this->importedCustomerWithoutUser->update(['user_id' => null]);

        $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->importedCustomerWithoutUser),
            [
                'customer_code' => $this->importedCustomerWithoutUser->customer_code,
                'full_name' => $this->importedCustomerWithoutUser->full_name,
                'phone' => $this->importedCustomerWithoutUser->phone,
                'area_id' => $this->importedCustomerWithoutUser->area_id,
                'package_id' => $this->importedCustomerWithoutUser->package_id,
                'connection_type' => $this->importedCustomerWithoutUser->connection_type,
                'pppoe_username' => $this->importedCustomerWithoutUser->pppoe_username,
                'billing_cycle_day' => $this->importedCustomerWithoutUser->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'UniquePass1234',
                'portal_password_confirmation' => 'UniquePass1234',
            ]
        );

        $this->importedCustomerWithoutUser->refresh();
        $user = $this->importedCustomerWithoutUser->user;

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals($this->importedCustomerWithoutUser->id, $user->customer->id);
    }

    /**
     * 7. Test duplicate portal users are not created if customer already has user.
     */
    public function test_duplicate_portal_users_are_not_created(): void
    {
        $initialUserCount = User::where('user_type', 'customer')->count();

        // Updating an existing customer with portal_password should not increment User count
        $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->existingCustomer),
            [
                'customer_code' => $this->existingCustomer->customer_code,
                'full_name' => $this->existingCustomer->full_name,
                'phone' => $this->existingCustomer->phone,
                'area_id' => $this->existingCustomer->area_id,
                'package_id' => $this->existingCustomer->package_id,
                'connection_type' => $this->existingCustomer->connection_type,
                'pppoe_username' => $this->existingCustomer->pppoe_username,
                'billing_cycle_day' => $this->existingCustomer->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'PasswordAgain123',
                'portal_password_confirmation' => 'PasswordAgain123',
            ]
        );

        $newUserCount = User::where('user_type', 'customer')->count();
        $this->assertEquals($initialUserCount, $newUserCount);
    }

    /**
     * 8. Test customer can authenticate using new password via phone, code, and PPPoE.
     */
    public function test_customer_can_authenticate_using_new_password(): void
    {
        // Set new password for RNG-1005
        $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->importedCustomerWithoutUser),
            [
                'customer_code' => $this->importedCustomerWithoutUser->customer_code,
                'full_name' => $this->importedCustomerWithoutUser->full_name,
                'phone' => $this->importedCustomerWithoutUser->phone,
                'area_id' => $this->importedCustomerWithoutUser->area_id,
                'package_id' => $this->importedCustomerWithoutUser->package_id,
                'connection_type' => $this->importedCustomerWithoutUser->connection_type,
                'pppoe_username' => $this->importedCustomerWithoutUser->pppoe_username,
                'billing_cycle_day' => $this->importedCustomerWithoutUser->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'SubLoginTest999',
                'portal_password_confirmation' => 'SubLoginTest999',
            ]
        );

        // Sign out admin
        auth()->logout();

        // 8a. Test login using Customer Code: RNG-1005
        $responseCode = $this->post(route('login'), [
            'login' => 'RNG-1005',
            'password' => 'SubLoginTest999',
            'portal_type' => 'customer',
        ]);
        $responseCode->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();
        $this->assertEquals('customer', auth()->user()->user_type);

        auth()->logout();

        // 8b. Test login using Primary Phone: 01733119269
        $responsePhone = $this->post(route('login'), [
            'login' => '01733119269',
            'password' => 'SubLoginTest999',
            'portal_type' => 'customer',
        ]);
        $responsePhone->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();

        auth()->logout();

        // 8c. Test login using PPPoE Username: RDN-1
        $responsePppoe = $this->post(route('login'), [
            'login' => 'RDN-1',
            'password' => 'SubLoginTest999',
            'portal_type' => 'customer',
        ]);
        $responsePppoe->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();
    }

    /**
     * 9. Test logged-in customer cannot access admin routes.
     */
    public function test_customer_cannot_access_admin_routes(): void
    {
        $response = $this->actingAs($this->existingPortalUser)->get(route('admin.dashboard'));
        // Admin middleware aborts with 403 or redirects
        $this->assertTrue(in_array($response->getStatusCode(), [302, 403]));
    }

    /**
     * 10. Test unauthorized staff cannot reset customer portal password.
     */
    public function test_unauthorized_staff_cannot_reset_portal_password(): void
    {
        $response = $this->actingAs($this->staffUser)->put(
            route('admin.customers.update', $this->existingCustomer),
            [
                'customer_code' => $this->existingCustomer->customer_code,
                'full_name' => $this->existingCustomer->full_name,
                'phone' => $this->existingCustomer->phone,
                'area_id' => $this->existingCustomer->area_id,
                'package_id' => $this->existingCustomer->package_id,
                'connection_type' => $this->existingCustomer->connection_type,
                'pppoe_username' => $this->existingCustomer->pppoe_username,
                'billing_cycle_day' => $this->existingCustomer->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'HackedPassword123',
                'portal_password_confirmation' => 'HackedPassword123',
            ]
        );

        $response->assertStatus(403);
        $this->existingPortalUser->refresh();
        $this->assertFalse(Hash::check('HackedPassword123', $this->existingPortalUser->password));
    }

    /**
     * 11. Test empty portal password keeps existing password unchanged.
     */
    public function test_empty_portal_password_keeps_existing_password_unchanged(): void
    {
        $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->existingCustomer),
            [
                'customer_code' => $this->existingCustomer->customer_code,
                'full_name' => 'Existing Customer Updated Name',
                'phone' => $this->existingCustomer->phone,
                'area_id' => $this->existingCustomer->area_id,
                'package_id' => $this->existingCustomer->package_id,
                'connection_type' => $this->existingCustomer->connection_type,
                'pppoe_username' => $this->existingCustomer->pppoe_username,
                'billing_cycle_day' => $this->existingCustomer->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => '',
                'portal_password_confirmation' => '',
            ]
        );

        $this->existingPortalUser->refresh();
        $this->assertTrue(Hash::check('OldPortalPass123', $this->existingPortalUser->password));
    }

    /**
     * 12. Test password confirmation validation works.
     */
    public function test_password_confirmation_validation_works(): void
    {
        $response = $this->actingAs($this->adminUser)->put(
            route('admin.customers.update', $this->existingCustomer),
            [
                'customer_code' => $this->existingCustomer->customer_code,
                'full_name' => $this->existingCustomer->full_name,
                'phone' => $this->existingCustomer->phone,
                'area_id' => $this->existingCustomer->area_id,
                'package_id' => $this->existingCustomer->package_id,
                'connection_type' => $this->existingCustomer->connection_type,
                'pppoe_username' => $this->existingCustomer->pppoe_username,
                'billing_cycle_day' => $this->existingCustomer->billing_cycle_day,
                'status' => 'active',
                'balance' => 0.00,
                'portal_password' => 'PassMismatched1',
                'portal_password_confirmation' => 'PassMismatched2',
            ]
        );

        $response->assertSessionHasErrors(['portal_password']);
        $this->existingPortalUser->refresh();
        $this->assertTrue(Hash::check('OldPortalPass123', $this->existingPortalUser->password));
    }

    /**
     * 13. Test English and Bangla labels render correctly.
     */
    public function test_english_and_bangla_labels_render_correctly(): void
    {
        // English
        app()->setLocale('en');
        $this->assertEquals('Customer Portal Login Credentials', __('customers.customer_portal_credentials'));
        $this->assertEquals('Portal Login ID', __('customers.portal_login_id'));
        $this->assertEquals('Portal Account Active', __('customers.portal_account_active'));
        $this->assertEquals('Portal Account Not Created', __('customers.portal_account_not_created'));
        $this->assertEquals('New Portal Password', __('customers.new_portal_password'));
        $this->assertEquals('Confirm Portal Password', __('customers.confirm_portal_password'));
        $this->assertEquals('Generate Temporary Password', __('customers.generate_temporary_password'));
        $this->assertEquals('Leave blank to keep the current portal password.', __('customers.leave_blank_to_keep_current'));

        // Bangla
        app()->setLocale('bn');
        $this->assertEquals('কাস্টমার পোর্টাল লগইন তথ্য', __('customers.customer_portal_credentials'));
        $this->assertEquals('পোর্টাল লগইন আইডি', __('customers.portal_login_id'));
        $this->assertEquals('পোর্টাল অ্যাকাউন্ট সক্রিয়', __('customers.portal_account_active'));
        $this->assertEquals('পোর্টাল অ্যাকাউন্ট তৈরি হয়নি', __('customers.portal_account_not_created'));
        $this->assertEquals('নতুন পোর্টাল পাসওয়ার্ড', __('customers.new_portal_password'));
        $this->assertEquals('পোর্টাল পাসওয়ার্ড নিশ্চিত করুন', __('customers.confirm_portal_password'));
        $this->assertEquals('অস্থায়ী পাসওয়ার্ড তৈরি করুন', __('customers.generate_temporary_password'));
        $this->assertEquals('বর্তমান পাসওয়ার্ড অপরিবর্তিত রাখতে ফাঁকা রাখুন।', __('customers.leave_blank_to_keep_current'));

        // Reset
        app()->setLocale('en');
    }

    /**
     * 14. Test no raw localization keys appear on customer edit page.
     */
    public function test_no_raw_localization_keys_appear_on_edit_page(): void
    {
        $responseEn = $this->actingAs($this->adminUser)->get(
            route('admin.customers.edit', $this->importedCustomerWithoutUser)
        );
        $responseEn->assertOk();
        $responseEn->assertSee('Customer Portal Login Credentials');
        $responseEn->assertSee('Portal Account Not Created');
        $responseEn->assertDontSee('customers.customer_portal_credentials');
        $responseEn->assertDontSee('customers.portal_login_id');

        app()->setLocale('bn');
        $responseBn = $this->actingAs($this->adminUser)->get(
            route('admin.customers.edit', $this->importedCustomerWithoutUser)
        );
        $responseBn->assertOk();
        $responseBn->assertSee('কাস্টমার পোর্টাল লগইন তথ্য');
        $responseBn->assertSee('পোর্টাল অ্যাকাউন্ট তৈরি হয়নি');
        $responseBn->assertDontSee('customers.customer_portal_credentials');
        app()->setLocale('en');
    }
}
