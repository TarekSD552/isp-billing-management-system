<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GlobalBrandingSettingsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $staffUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Bill $bill;

    protected Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Super Admin User
        $this->adminUser = User::factory()->create([
            'name' => 'System Super Admin',
            'email' => 'admin_branding@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);
        $superRole = Role::where('slug', 'super-admin')->first();
        if ($superRole) {
            $this->adminUser->roles()->syncWithoutDetaching([$superRole->id]);
        }

        // 2. Staff User without settings.manage permission
        $this->staffUser = User::factory()->create([
            'name' => 'Support Desk Officer',
            'email' => 'support_officer@rongdhonu.net',
            'user_type' => 'support',
            'status' => 'active',
        ]);
        $supportRole = Role::where('slug', 'support')->first();
        if ($supportRole) {
            $this->staffUser->roles()->syncWithoutDetaching([$supportRole->id]);
        }

        // 3. Customer User
        $package = Package::first() ?? Package::create([
            'name' => 'Starter 20M',
            'slug' => 'starter-20m',
            'speed' => '20 Mbps',
            'price' => 800.00,
            'billing_type' => 'monthly',
            'status' => 'active',
        ]);

        // 3. Customer User & Customer Record
        $this->customerUser = User::factory()->create([
            'name' => 'Tanvir Ahmed',
            'email' => 'tanvir@example.com',
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-BRAND-001',
            'full_name' => 'Tanvir Ahmed',
            'email' => 'tanvir@example.com',
            'phone' => '01711223344',
            'pppoe_username' => 'tanvir_brand_001',
            'pppoe_password' => 'password123',
            'package_id' => $package->id,
            'monthly_bill' => 800.00,
            'status' => 'active',
            'billing_cycle_day' => 1,
        ]);

        // 4. Sample Bill
        $this->bill = Bill::create([
            'bill_number' => 'INV-2026-TEST01',
            'customer_id' => $this->customer->id,
            'package_id' => $package->id,
            'billing_month' => '2026-09',
            'billing_date' => '2026-09-01',
            'due_date' => '2026-09-08',
            'expiry_date' => '2026-09-11',
            'previous_due' => 0.00,
            'current_bill' => 800.00,
            'discount' => 0.00,
            'payable_amount' => 800.00,
            'paid_amount' => 800.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ]);

        // 5. Sample Payment
        $this->payment = Payment::create([
            'payment_number' => 'RCT-2026-TEST01',
            'customer_id' => $this->customer->id,
            'bill_id' => $this->bill->id,
            'amount' => 800.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX-BKASH-998877',
            'status' => 'approved',
            'payment_date' => now()->toDateString(),
            'verified_by' => $this->adminUser->id,
            'verified_at' => now(),
        ]);
    }

    /**
     * 1. Authorization: Guests and unauthorized staff cannot access settings.
     */
    public function test_settings_authorization_protection(): void
    {
        // Guests redirected to login
        $guestResponse = $this->get(route('admin.settings.index'));
        $guestResponse->assertRedirect(route('login'));

        // Staff without settings.manage permission receives 403 Forbidden
        $unauthorizedResponse = $this->actingAs($this->staffUser)->get(route('admin.settings.index'));
        $unauthorizedResponse->assertStatus(403);

        $unauthorizedUpdate = $this->actingAs($this->staffUser)->post(route('admin.settings.update'), [
            'isp_name' => 'Hacked ISP',
        ]);
        $unauthorizedUpdate->assertStatus(403);
    }

    /**
     * 2. Authorized admin can view settings management console.
     */
    public function test_authorized_admin_can_view_settings_page(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Global ISP Settings & Branding', false);
        $response->assertSee('Brand Identity & Public Presence', false);
        $response->assertSee('Billing Policies');
        $response->assertSee('Payment Channels');
        $response->assertSee('Localization & Integrations', false);
        $response->assertSee('© Tarek Rahaman');
    }

    /**
     * 3. Update global branding and verify centralized source of truth.
     */
    public function test_admin_can_update_global_branding_and_identity(): void
    {
        $payload = [
            'system_name' => 'Apex Cloud Broadband',
            'isp_name' => 'Apex Cloud Networks',
            'tagline' => 'Next-Gen Ultra Fiber Connectivity',
            'developer_credit' => '© Tarek Rahaman Enterprise',
            'footer_text' => '© 2026 Apex Cloud Networks. High speed internet across Bangladesh.',
            'phone' => '+880 1711-999888',
            'support_phone' => '+880 1711-000111',
            'email' => 'care@apexcloud.net',
            'billing_email' => 'accounts@apexcloud.net',
            'website' => 'https://apexcloud.net',
            'address' => 'Plot 25, Gulshan-2, Dhaka, Bangladesh',
            'currency_symbol' => '৳',
            'currency_code' => 'BDT',
            'timezone' => 'Asia/Dhaka',
            'date_format' => 'd M, Y',
            'billing_cycle' => 'monthly',
            'auto_invoice_day' => 1,
            'billing_due_days' => 7,
            'billing_grace_days' => 4,
            'auto_suspend_unpaid' => 1,
            'auto_restore_on_payment' => 1,
            'sms_reminders_enabled' => 1,
            'reminder_days_before_due' => 2,
            'bkash_enabled' => 1,
            'bkash_account_type' => 'Merchant',
            'bkash_merchant_number' => '01711999888',
            'bkash_instructions' => 'Pay to merchant number with your RNG code.',
            'nagad_enabled' => 1,
            'nagad_account_type' => 'Merchant',
            'nagad_merchant_number' => '01822334455',
            'nagad_instructions' => 'Send money to Nagad.',
            'rocket_enabled' => 1,
            'rocket_account_type' => 'Personal',
            'rocket_merchant_number' => '019334455667',
            'rocket_instructions' => 'Rocket transfer.',
            'bank_enabled' => 1,
            'bank_payment_instructions' => 'BRAC Bank | Account: Apex Cloud | No: 20495837201',
            'cash_enabled' => 1,
            'cash_instructions' => 'Pay at Gulshan Customer Center.',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.settings.update'), $payload);

        $response->assertRedirect(route('admin.settings.index'));
        $response->assertSessionHas('success');

        // Centralized helpers reflect updated values immediately
        $this->assertEquals('Apex Cloud Networks', isp_name());
        $this->assertEquals('Apex Cloud Broadband', system_name());
        $this->assertEquals('© Tarek Rahaman Enterprise', developer_credit());
        $this->assertEquals('+880 1711-999888', isp_phone());
        $this->assertEquals('+880 1711-000111', isp_support_phone());
        $this->assertEquals('care@apexcloud.net', isp_email());
        $this->assertEquals('https://apexcloud.net', isp_website());
        $this->assertEquals('Plot 25, Gulshan-2, Dhaka, Bangladesh', isp_address());
        $this->assertEquals(4, setting('billing_grace_days'));
    }

    /**
     * 4. Global synchronization across all pages (login, dashboard, customer portal, invoice, receipt, print, 404).
     */
    public function test_branding_updates_propagate_to_all_views(): void
    {
        // Set distinct custom branding
        app(SettingService::class)->updateMany([
            'isp_name' => 'MetroFiber SuperNet',
            'system_name' => 'MetroFiber SuperNet',
            'developer_credit' => '© Tarek Rahaman Core Engine',
        ]);

        // Login page
        $loginRes = $this->get(route('login'));
        $loginRes->assertStatus(200);
        $loginRes->assertSee('MetroFiber SuperNet');

        // Admin Dashboard
        $adminRes = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $adminRes->assertStatus(200);
        $adminRes->assertSee('MetroFiber SuperNet');
        $adminRes->assertSee('Tarek Rahaman');
        $adminRes->assertSee('https://www.facebook.com/profile.php?id=100062564562333');
        $adminRes->assertSee('Core Engine');

        // Customer Portal Dashboard
        $custRes = $this->actingAs($this->customerUser)->get(route('customer.dashboard'));
        $custRes->assertStatus(200);
        $custRes->assertSee('MetroFiber SuperNet');
        $custRes->assertSee('Tarek Rahaman');
        $custRes->assertSee('https://www.facebook.com/profile.php?id=100062564562333');
        $custRes->assertSee('Core Engine');

        // Invoice Print View
        $invoiceRes = $this->actingAs($this->adminUser)->get(route('admin.bills.print', $this->bill->id));
        $invoiceRes->assertStatus(200);
        $invoiceRes->assertSee('MetroFiber SuperNet');
        $invoiceRes->assertSee('© Tarek Rahaman Core Engine');

        // Payment Receipt View
        $receiptRes = $this->actingAs($this->adminUser)->get(route('admin.payments.receipt', $this->payment->id));
        $receiptRes->assertStatus(200);
        $receiptRes->assertSee('MetroFiber SuperNet');
        $receiptRes->assertSee('© Tarek Rahaman Core Engine');

        // Print Report
        $reportRes = $this->actingAs($this->adminUser)->get(route('admin.reports.print', ['type' => 'income']));
        $reportRes->assertStatus(200);
        $reportRes->assertSee('MetroFiber SuperNet');
        $reportRes->assertSee('© Tarek Rahaman Core Engine');
    }

    /**
     * 5. Cache invalidation on setting updates.
     */
    public function test_settings_cache_invalidation(): void
    {
        $service = app(SettingService::class);

        // Pre-warm cache
        $initial = $service->all();
        $this->assertNotEmpty($initial);
        $this->assertTrue(Cache::has(SettingService::CACHE_KEY));

        // Update single setting
        $service->set('isp_name', 'CacheTest ISP');
        $this->assertFalse(Cache::has(SettingService::CACHE_KEY));

        // Read again fetches updated value and repopulates cache
        $this->assertEquals('CacheTest ISP', $service->get('isp_name'));
        $this->assertTrue(Cache::has(SettingService::CACHE_KEY));
    }

    /**
     * 6. Logo upload security: Valid image upload, path saving, and old file cleanup.
     */
    public function test_secure_logo_upload_and_old_file_cleanup(): void
    {
        Storage::fake('public');
        $service = app(SettingService::class);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $logo1 = UploadedFile::fake()->createWithContent('first_logo.png', $pngBytes, 'image/png');
        $path1 = $service->uploadLogo($logo1);

        Storage::disk('public')->assertExists($path1);
        $this->assertEquals($path1, setting('logo_url'));
        $this->assertNotNull(isp_logo());

        // Upload second logo: old one must be cleaned up
        $logo2 = UploadedFile::fake()->createWithContent('second_logo.png', $pngBytes, 'image/png');
        $path2 = $service->uploadLogo($logo2);

        Storage::disk('public')->assertExists($path2);
        Storage::disk('public')->assertMissing($path1);
        $this->assertEquals($path2, setting('logo_url'));
    }

    /**
     * 7. Favicon upload security: Valid favicon upload and asset resolution.
     */
    public function test_secure_favicon_upload_and_resolution(): void
    {
        Storage::fake('public');
        $service = app(SettingService::class);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $favicon = UploadedFile::fake()->createWithContent('favicon.png', $pngBytes, 'image/png');
        $path = $service->uploadFavicon($favicon);

        Storage::disk('public')->assertExists($path);
        $this->assertEquals($path, setting('favicon_url'));
        $this->assertNotNull(isp_favicon());
    }

    /**
     * 8. Logo & Favicon removal: Resets safely and provides fallback.
     */
    public function test_logo_and_favicon_removal_reverts_to_fallback(): void
    {
        Storage::fake('public');
        $service = app(SettingService::class);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $logo = UploadedFile::fake()->createWithContent('sample_logo.png', $pngBytes, 'image/png');
        $favicon = UploadedFile::fake()->createWithContent('sample_fav.png', $pngBytes, 'image/png');

        $logoPath = $service->uploadLogo($logo);
        $favPath = $service->uploadFavicon($favicon);

        Storage::disk('public')->assertExists($logoPath);
        Storage::disk('public')->assertExists($favPath);

        // Remove
        $service->removeLogo();
        $service->removeFavicon();

        Storage::disk('public')->assertMissing($logoPath);
        Storage::disk('public')->assertMissing($favPath);

        $this->assertNull(isp_logo());
        $this->assertNull(isp_favicon());
    }

    /**
     * 9. Upload validation security: Reject executable files, non-images, and oversized files.
     */
    public function test_malicious_and_invalid_uploads_are_rejected(): void
    {
        Storage::fake('public');

        // 1. Executable file masquerading as image
        $phpFile = UploadedFile::fake()->create('shell.php', 50, 'application/x-php');
        $resPhp = $this->actingAs($this->adminUser)->post(route('admin.settings.update'), [
            'system_name' => 'System',
            'isp_name' => 'ISP',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => 'Footer',
            'phone' => '01700000000',
            'email' => 'test@example.com',
            'currency_symbol' => '৳',
            'currency_code' => 'BDT',
            'timezone' => 'Asia/Dhaka',
            'date_format' => 'd M, Y',
            'billing_cycle' => 'monthly',
            'auto_invoice_day' => 1,
            'billing_due_days' => 7,
            'billing_grace_days' => 3,
            'reminder_days_before_due' => 2,
            'logo' => $phpFile,
        ]);
        $resPhp->assertSessionHasErrors('logo');

        // 2. Oversized image (> 2MB limit)
        $largeFile = UploadedFile::fake()->create('huge_logo.png', 3000, 'image/png');
        $resLarge = $this->actingAs($this->adminUser)->post(route('admin.settings.update'), [
            'system_name' => 'System',
            'isp_name' => 'ISP',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => 'Footer',
            'phone' => '01700000000',
            'email' => 'test@example.com',
            'currency_symbol' => '৳',
            'currency_code' => 'BDT',
            'timezone' => 'Asia/Dhaka',
            'date_format' => 'd M, Y',
            'billing_cycle' => 'monthly',
            'auto_invoice_day' => 1,
            'billing_due_days' => 7,
            'billing_grace_days' => 3,
            'reminder_days_before_due' => 2,
            'logo' => $largeFile,
        ]);
        $resLarge->assertSessionHasErrors('logo');
    }

    /**
     * 10. Manual payment method configuration and subscriber portal reflection.
     */
    public function test_payment_method_toggles_affect_customer_submission_view(): void
    {
        // Configure: Disable bKash, Enable Nagad with specific account
        app(SettingService::class)->updateMany([
            'bkash_enabled' => 0,
            'nagad_enabled' => 1,
            'nagad_merchant_number' => '01899112233',
            'nagad_account_type' => 'Merchant Exclusive',
        ]);

        $response = $this->actingAs($this->customerUser)->get(route('customer.payments.create'));

        $response->assertStatus(200);
        $response->assertSee('01899112233');
        $response->assertSee('Merchant Exclusive');
        // In the options dropdown, Nagad is present, bKash is absent
        $response->assertSee('<option value="nagad"', false);
        $response->assertDontSee('<option value="bkash"', false);
    }

    /**
     * 11. Missing external configuration states display truthfully without fake telemetry.
     */
    public function test_missing_external_configuration_states(): void
    {
        // In clean test environment, 0 routers and 0 OLTs are seeded
        $response = $this->actingAs($this->adminUser)->get(route('admin.settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Not Configured');
    }

    /**
     * 12. Settings update creates an audit log entry without exposing secrets.
     */
    public function test_settings_update_creates_audit_log_without_secrets(): void
    {
        $payload = [
            'system_name' => 'Audit Test System',
            'isp_name' => 'Audit Test ISP',
            'developer_credit' => '© Tarek Rahaman',
            'footer_text' => 'Audit Footer Text',
            'phone' => '+880 1700-000000',
            'email' => 'audit@example.com',
            'currency_symbol' => '৳',
            'currency_code' => 'BDT',
            'timezone' => 'Asia/Dhaka',
            'date_format' => 'd M, Y',
            'billing_cycle' => 'monthly',
            'auto_invoice_day' => 1,
            'billing_due_days' => 7,
            'billing_grace_days' => 3,
            'reminder_days_before_due' => 2,
        ];

        $this->actingAs($this->adminUser)->post(route('admin.settings.update'), $payload);

        $log = AuditLog::where('event', 'update_settings')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertEquals($this->adminUser->id, $log->user_id);
        $this->assertArrayNotHasKey('password', (array) $log->new_values);
    }
}
