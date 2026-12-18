<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Olt;
use App\Models\Payment;
use App\Models\PlatformUser;
use App\Models\Router;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SystemNotification;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SettingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SaaSTenantWhiteLabelExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $canonicalTenant;

    protected Tenant $tenantA;

    protected Tenant $tenantB;

    protected User $tenantAdminA;

    protected User $tenantAdminB;

    protected Customer $customerA;

    protected Customer $customerB;

    protected User $customerUserA;

    protected User $customerUserB;

    protected PlatformUser $platformOwner;

    protected SettingService $settingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        Storage::fake('public');

        $this->settingService = app(SettingService::class);

        // Canonical Tenant 1 (Rongdhonu)
        $this->canonicalTenant = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::create([
            'name' => 'Rongdhonu.net',
            'slug' => 'rongdhonu',
            'status' => 'active',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
        ]);

        // Platform Owner
        $this->platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first() ?? PlatformUser::create([
            'name' => 'Super SaaS Master',
            'email' => 'owner@platform.rongdhonu.net',
            'password' => Hash::make('PlatformPassword2026!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        // Tenant A: ABC Broadband
        $this->tenantA = Tenant::create([
            'name' => 'ABC Broadband',
            'slug' => 'abc-broadband',
            'owner_name' => 'Alice Rahman',
            'email' => 'contact@abcbroadband.local',
            'phone' => '01811111111',
            'address' => 'Banani, Dhaka',
            'status' => 'active',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
        ]);

        $this->tenantAdminA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Alice Rahman',
            'email' => 'admin@abcbroadband.local',
            'phone' => '01811111111',
            'password' => Hash::make('Password123!'),
            'user_type' => 'tenant_owner',
            'role' => 'admin',
            'status' => 'active',
        ]);

        // Tenant B: XYZ Network
        $this->tenantB = Tenant::create([
            'name' => 'XYZ Network',
            'slug' => 'xyz-network',
            'owner_name' => 'Bob Karim',
            'email' => 'contact@xyznetwork.local',
            'phone' => '01822222222',
            'address' => 'Uttara, Dhaka',
            'status' => 'active',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
        ]);

        $this->tenantAdminB = User::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Bob Karim',
            'email' => 'admin@xyznetwork.local',
            'phone' => '01822222222',
            'password' => Hash::make('Password123!'),
            'user_type' => 'tenant_owner',
            'role' => 'admin',
            'status' => 'active',
        ]);

        // Customer for Tenant A
        $this->customerA = Customer::create([
            'tenant_id' => $this->tenantA->id,
            'customer_code' => 'CUST-A-001',
            'full_name' => 'Customer Alice 1',
            'pppoe_username' => 'alice_client',
            'phone' => '01711000001',
            'status' => 'active',
            'monthly_bill' => 1200.00,
        ]);

        $this->customerUserA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Customer Alice 1',
            'email' => 'alice.client@customer.local',
            'phone' => '01711000001',
            'password' => Hash::make('CustPass123!'),
            'user_type' => 'customer',
            'status' => 'active',
        ]);
        $this->customerA->update(['user_id' => $this->customerUserA->id]);

        // Customer for Tenant B
        $this->customerB = Customer::create([
            'tenant_id' => $this->tenantB->id,
            'customer_code' => 'CUST-B-001',
            'full_name' => 'Customer Bob 1',
            'pppoe_username' => 'bob_client',
            'phone' => '01722000002',
            'status' => 'active',
            'monthly_bill' => 1500.00,
        ]);

        $this->customerUserB = User::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Customer Bob 1',
            'email' => 'bob.client@customer.local',
            'phone' => '01722000002',
            'password' => Hash::make('CustPass123!'),
            'user_type' => 'customer',
            'status' => 'active',
        ]);
        $this->customerB->update(['user_id' => $this->customerUserB->id]);
    }

    protected function createTestImage(string $filename = 'test.png'): UploadedFile
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($filename, $pngBytes, 'image/png');
    }

    /**
     * Scenario 1: Tenant A displays correct ISP name.
     */
    public function test_01_tenant_a_displays_correct_isp_name(): void
    {
        $response = $this->actingAs($this->tenantAdminA, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('ABC Broadband');
        $response->assertDontSee('XYZ Network');
    }

    /**
     * Scenario 2: Tenant B displays different ISP name.
     */
    public function test_02_tenant_b_displays_different_isp_name(): void
    {
        $response = $this->actingAs($this->tenantAdminB, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('XYZ Network');
        $response->assertDontSee('ABC Broadband');
    }

    /**
     * Scenario 3: Tenant A logo isolated.
     */
    public function test_03_tenant_a_logo_isolated(): void
    {
        // Tenant A uploads custom logo
        app(TenantContext::class)->set($this->tenantA);
        $fakeLogoA = $this->createTestImage('abc_logo.png');
        $pathA = $this->settingService->uploadLogo($fakeLogoA);

        $this->assertStringContainsString('tenants/'.$this->tenantA->id.'/branding', $pathA);
        $this->assertEquals($pathA, $this->settingService->get('logo_url'));

        // Admin A sees Tenant A logo
        $response = $this->actingAs($this->tenantAdminA, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee($this->settingService->resolveAssetUrl($pathA));
    }

    /**
     * Scenario 4: Tenant B logo isolated.
     */
    public function test_04_tenant_b_logo_isolated(): void
    {
        // Tenant A has logo A
        app(TenantContext::class)->set($this->tenantA);
        $fakeLogoA = $this->createTestImage('abc_logo.png');
        $pathA = $this->settingService->uploadLogo($fakeLogoA);

        // Tenant B has logo B
        app(TenantContext::class)->set($this->tenantB);
        $fakeLogoB = $this->createTestImage('xyz_logo.png');
        $pathB = $this->settingService->uploadLogo($fakeLogoB);

        $this->assertNotEquals($pathA, $pathB);
        $this->assertStringContainsString('tenants/'.$this->tenantB->id.'/branding', $pathB);

        // Admin B sees only logo B, never logo A
        $response = $this->actingAs($this->tenantAdminB, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee($this->settingService->resolveAssetUrl($pathB));
        $response->assertDontSee($this->settingService->resolveAssetUrl($pathA));
    }

    /**
     * Scenario 5: Favicon isolation.
     */
    public function test_05_favicon_isolation(): void
    {
        // Tenant A favicon
        app(TenantContext::class)->set($this->tenantA);
        $fakeFaviconA = $this->createTestImage('abc_fav.ico');
        $pathFavA = $this->settingService->uploadFavicon($fakeFaviconA);

        // Tenant B favicon
        app(TenantContext::class)->set($this->tenantB);
        $fakeFaviconB = $this->createTestImage('xyz_fav.ico');
        $pathFavB = $this->settingService->uploadFavicon($fakeFaviconB);

        // Request as Tenant A sees Favicon A
        $respA = $this->actingAs($this->tenantAdminA, 'web')->get(route('admin.dashboard'));
        $respA->assertSee($this->settingService->resolveAssetUrl($pathFavA));
        $respA->assertDontSee($this->settingService->resolveAssetUrl($pathFavB));

        // Request as Tenant B sees Favicon B
        $respB = $this->actingAs($this->tenantAdminB, 'web')->get(route('admin.dashboard'));
        $respB->assertSee($this->settingService->resolveAssetUrl($pathFavB));
        $respB->assertDontSee($this->settingService->resolveAssetUrl($pathFavA));
    }

    /**
     * Scenario 6: Contact information isolation.
     */
    public function test_06_contact_information_isolation(): void
    {
        // Set contact settings for Tenant A
        app(TenantContext::class)->set($this->tenantA);
        $this->settingService->updateMany([
            'phone' => '+880 1811-111111',
            'support_phone' => '+880 1811-999999',
            'email' => 'support@abcbroadband.local',
            'address' => 'House 1, Road 2, Banani, Dhaka',
        ]);

        // Set contact settings for Tenant B
        app(TenantContext::class)->set($this->tenantB);
        $this->settingService->updateMany([
            'phone' => '+880 1822-222222',
            'support_phone' => '+880 1822-888888',
            'email' => 'support@xyznetwork.local',
            'address' => 'Sector 3, Uttara, Dhaka',
        ]);

        // Check settings view for Tenant A
        $respA = $this->actingAs($this->tenantAdminA, 'web')->get(route('admin.settings.index'));
        $respA->assertStatus(200);
        $respA->assertSee('+880 1811-111111');
        $respA->assertSee('support@abcbroadband.local');
        $respA->assertDontSee('+880 1822-222222');
        $respA->assertDontSee('support@xyznetwork.local');

        // Check settings view for Tenant B
        $respB = $this->actingAs($this->tenantAdminB, 'web')->get(route('admin.settings.index'));
        $respB->assertStatus(200);
        $respB->assertSee('+880 1822-222222');
        $respB->assertSee('support@xyznetwork.local');
        $respB->assertDontSee('+880 1811-111111');
        $respB->assertDontSee('support@abcbroadband.local');
    }

    /**
     * Scenario 7: Payment channel isolation.
     */
    public function test_07_payment_channel_isolation(): void
    {
        // Tenant A payment channels
        app(TenantContext::class)->set($this->tenantA);
        $this->settingService->updateMany([
            'bkash_merchant_number' => '01811-BKASH-A',
            'nagad_merchant_number' => '01811-NAGAD-A',
            'bank_payment_instructions' => 'Bank: ABC Bank | Account Name: ABC Broadband | Account No: 111122223333',
        ]);

        // Tenant B payment channels
        app(TenantContext::class)->set($this->tenantB);
        $this->settingService->updateMany([
            'bkash_merchant_number' => '01822-BKASH-B',
            'nagad_merchant_number' => '01822-NAGAD-B',
            'bank_payment_instructions' => 'Bank: XYZ Bank | Account Name: XYZ Network | Account No: 999988887777',
        ]);

        // Customer A portal payment page
        $respA = $this->actingAs($this->customerUserA, 'web')->get(route('customer.payments.create'));
        $respA->assertStatus(200);
        $respA->assertSee('01811-BKASH-A');
        $respA->assertSee('ABC Bank');
        $respA->assertDontSee('01822-BKASH-B');
        $respA->assertDontSee('XYZ Bank');

        // Customer B portal payment page
        $respB = $this->actingAs($this->customerUserB, 'web')->get(route('customer.payments.create'));
        $respB->assertStatus(200);
        $respB->assertSee('01822-BKASH-B');
        $respB->assertSee('XYZ Bank');
        $respB->assertDontSee('01811-BKASH-A');
        $respB->assertDontSee('ABC Bank');
    }

    /**
     * Scenario 8: Settings isolation.
     */
    public function test_08_settings_isolation(): void
    {
        $this->actingAs($this->tenantAdminA, 'web')
            ->post(route('admin.settings.update'), [
                'system_name' => 'ABC Core Portal',
                'isp_name' => 'ABC Broadband Inc',
                'developer_credit' => 'Custom Credit A',
                'footer_text' => 'Copyright ABC 2026',
                'phone' => '01811111111',
                'email' => 'admin@abcbroadband.local',
                'currency_symbol' => '৳',
                'billing_grace_days' => 5,
            ]);

        // Setting row must belong strictly to Tenant A
        $this->assertDatabaseHas('settings', [
            'tenant_id' => $this->tenantA->id,
            'key' => 'isp_name',
            'value' => 'ABC Broadband Inc',
        ]);

        // Tenant B setting is untouched
        $this->assertDatabaseMissing('settings', [
            'tenant_id' => $this->tenantB->id,
            'key' => 'isp_name',
            'value' => 'ABC Broadband Inc',
        ]);
    }

    /**
     * Scenario 9: Cache isolation.
     */
    public function test_09_cache_isolation(): void
    {
        // 1. Warm cache for Tenant A
        app(TenantContext::class)->set($this->tenantA);
        $settingsA = $this->settingService->all();
        $cacheKeyA = $this->settingService->getCacheKey();
        $this->assertTrue(Cache::has($cacheKeyA));

        // 2. Warm cache for Tenant B
        app(TenantContext::class)->set($this->tenantB);
        $settingsB = $this->settingService->all();
        $cacheKeyB = $this->settingService->getCacheKey();
        $this->assertTrue(Cache::has($cacheKeyB));

        // Keys are distinct
        $this->assertNotEquals($cacheKeyA, $cacheKeyB);

        // 3. Purging Tenant A cache does NOT purge Tenant B cache
        app(TenantContext::class)->set($this->tenantA);
        $this->settingService->clearCache();

        $this->assertFalse(Cache::has($cacheKeyA));
        $this->assertTrue(Cache::has($cacheKeyB));
    }

    /**
     * Scenario 10: Session switching isolation.
     */
    public function test_10_session_switching_isolation(): void
    {
        // Login Tenant A
        $responseA = $this->actingAs($this->tenantAdminA, 'web')
            ->get(route('admin.dashboard'));
        $responseA->assertSee('ABC Broadband');

        // Logout
        $this->post(route('logout'));

        // Login Tenant B
        $responseB = $this->actingAs($this->tenantAdminB, 'web')
            ->get(route('admin.dashboard'));
        $responseB->assertSee('XYZ Network');
        $responseB->assertDontSee('ABC Broadband');
    }

    /**
     * Scenario 11: Customer Portal branding isolation.
     */
    public function test_11_customer_portal_branding_isolation(): void
    {
        // Customer A portal
        $respA = $this->actingAs($this->customerUserA, 'web')->get(route('customer.dashboard'));
        $respA->assertStatus(200);
        $respA->assertSee('ABC Broadband');
        $respA->assertDontSee('XYZ Network');

        // Customer B portal
        $respB = $this->actingAs($this->customerUserB, 'web')->get(route('customer.dashboard'));
        $respB->assertStatus(200);
        $respB->assertSee('XYZ Network');
        $respB->assertDontSee('ABC Broadband');
    }

    /**
     * Scenario 12: Customer payment page isolation.
     */
    public function test_12_customer_payment_page_isolation(): void
    {
        app(TenantContext::class)->set($this->tenantA);
        $this->settingService->set('bkash_merchant_number', '01811-ALICE-PAY', 'payments');

        app(TenantContext::class)->set($this->tenantB);
        $this->settingService->set('bkash_merchant_number', '01822-BOB-PAY', 'payments');

        $respA = $this->actingAs($this->customerUserA, 'web')->get(route('customer.payments.create'));
        $respA->assertSee('01811-ALICE-PAY');
        $respA->assertDontSee('01822-BOB-PAY');

        $respB = $this->actingAs($this->customerUserB, 'web')->get(route('customer.payments.create'));
        $respB->assertSee('01822-BOB-PAY');
        $respB->assertDontSee('01811-ALICE-PAY');
    }

    /**
     * Scenario 13: Invoice and receipt branding.
     */
    public function test_13_invoice_and_receipt_branding(): void
    {
        // Create bill for Customer A
        $billA = Bill::create([
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'bill_number' => 'BILL-A-901',
            'amount' => 1200.00,
            'total_amount' => 1200.00,
            'billing_month' => '2026-10',
            'due_date' => now()->addDays(7),
            'status' => 'unpaid',
        ]);

        // Invoice print view
        $response = $this->actingAs($this->tenantAdminA, 'web')
            ->get(route('admin.bills.print', $billA));

        $response->assertStatus(200);
        $response->assertSee('ABC Broadband');
        $response->assertSee($billA->bill_number);
        $response->assertDontSee('XYZ Network');
    }

    /**
     * Scenario 14: Report and export branding.
     */
    public function test_14_report_and_export_branding(): void
    {
        $response = $this->actingAs($this->tenantAdminA, 'web')
            ->get(route('admin.reports.print', ['type' => 'income']));

        $response->assertStatus(200);
        $response->assertSee('ABC Broadband');
        $response->assertDontSee('XYZ Network');
    }

    /**
     * Scenario 15: Dashboard metrics tenant-specific.
     */
    public function test_15_dashboard_metrics_tenant_specific(): void
    {
        // Tenant A has 1 customer
        $respA = $this->actingAs($this->tenantAdminA, 'web')->get(route('admin.dashboard'));
        $respA->assertStatus(200);
        $statsA = $respA->viewData('customerStats');
        $this->assertEquals(1, $statsA['total']);

        // Add 2 more customers to Tenant B
        app(TenantContext::class)->set($this->tenantB);
        Customer::create([
            'tenant_id' => $this->tenantB->id,
            'customer_code' => 'CUST-B-002',
            'full_name' => 'Customer B2',
            'phone' => '01722000003',
            'status' => 'active',
        ]);
        Customer::create([
            'tenant_id' => $this->tenantB->id,
            'customer_code' => 'CUST-B-003',
            'full_name' => 'Customer B3',
            'phone' => '01722000004',
            'status' => 'active',
        ]);

        // Tenant B has 3 customers
        $respB = $this->actingAs($this->tenantAdminB, 'web')->get(route('admin.dashboard'));
        $respB->assertStatus(200);
        $statsB = $respB->viewData('customerStats');
        $this->assertEquals(3, $statsB['total']);

        // Tenant A still has only 1 customer
        $respA2 = $this->actingAs($this->tenantAdminA, 'web')->get(route('admin.dashboard'));
        $statsA2 = $respA2->viewData('customerStats');
        $this->assertEquals(1, $statsA2['total']);
    }

    /**
     * Scenario 16: Empty tenant dashboard has no fake data.
     */
    public function test_16_empty_tenant_dashboard_has_no_fake_data(): void
    {
        $freshTenant = Tenant::create([
            'name' => 'Brand New Fresh ISP',
            'slug' => 'brand-new-fresh',
            'status' => 'active',
        ]);
        $freshAdmin = User::create([
            'tenant_id' => $freshTenant->id,
            'name' => 'Fresh Admin',
            'email' => 'admin@fresh.local',
            'password' => Hash::make('Pass123!'),
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        $response = $this->actingAs($freshAdmin, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $customerStats = $response->viewData('customerStats');
        $this->assertEquals(0, $customerStats['total']);
        $this->assertEquals(0, $customerStats['active']);

        $networkStats = $response->viewData('networkStats');
        $this->assertEquals(0, $networkStats['total_routers']);
        $this->assertEquals('Not Configured', $networkStats['router_status_label']);
    }

    /**
     * Scenario 17: MikroTik isolation remains intact.
     */
    public function test_17_mikrotik_isolation_remains_intact(): void
    {
        $routerA = Router::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'CCR-Tenant-A-Main',
            'ip_address' => '10.10.10.1',
            'username' => 'admin_a',
            'password' => 'secret_a_pass',
            'status' => 'online',
        ]);

        $routerB = Router::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'CCR-Tenant-B-Edge',
            'ip_address' => '10.20.20.1',
            'username' => 'admin_b',
            'password' => 'secret_b_pass',
            'status' => 'online',
        ]);

        // Tenant A admin cannot see Tenant B's router
        $respA = $this->actingAs($this->tenantAdminA, 'web')->get(route('admin.routers.index'));
        $respA->assertStatus(200);
        $respA->assertSee('CCR-Tenant-A-Main');
        $respA->assertDontSee('CCR-Tenant-B-Edge');
        $respA->assertDontSee('secret_a_pass'); // Raw password never shown

        // Direct show of Tenant B router by Tenant A fails with 404/403
        $respUnauthorized = $this->actingAs($this->tenantAdminA, 'web')
            ->get(route('admin.routers.show', $routerB));
        $this->assertTrue(in_array($respUnauthorized->status(), [403, 404]));
    }

    /**
     * Scenario 18: OLT/ONU isolation remains intact.
     */
    public function test_18_olt_onu_isolation_remains_intact(): void
    {
        $oltA = Olt::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'ZTE-OLT-A',
            'ip_address' => '192.168.10.10',
            'status' => 'online',
        ]);

        $oltB = Olt::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Huawei-OLT-B',
            'ip_address' => '192.168.20.20',
            'status' => 'online',
        ]);

        $respA = $this->actingAs($this->tenantAdminA, 'web')->get(route('admin.olt.index'));
        $respA->assertStatus(200);
        $respA->assertSee('ZTE-OLT-A');
        $respA->assertDontSee('Huawei-OLT-B');
    }

    /**
     * Scenario 19: Notifications isolated.
     */
    public function test_19_notifications_isolated(): void
    {
        SystemNotification::create([
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->tenantAdminA->id,
            'type' => 'billing_alert',
            'title' => 'Tenant A Alert',
            'message' => 'Confidential alert for Tenant A only',
        ]);

        SystemNotification::create([
            'tenant_id' => $this->tenantB->id,
            'user_id' => $this->tenantAdminB->id,
            'type' => 'billing_alert',
            'title' => 'Tenant B Alert',
            'message' => 'Confidential alert for Tenant B only',
        ]);

        $respA = $this->actingAs($this->tenantAdminA, 'web')->get(route('admin.notifications.index'));
        $respA->assertStatus(200);
        $respA->assertSee('Confidential alert for Tenant A only');
        $respA->assertDontSee('Confidential alert for Tenant B only');
    }

    /**
     * Scenario 20: Audit records isolated.
     */
    public function test_20_audit_records_isolated(): void
    {
        AuditLog::create([
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->tenantAdminA->id,
            'event' => 'tenant_a_confidential_action',
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'tenant_id' => $this->tenantB->id,
            'user_id' => $this->tenantAdminB->id,
            'event' => 'tenant_b_confidential_action',
            'ip_address' => '127.0.0.1',
        ]);

        $respA = $this->actingAs($this->tenantAdminA, 'web')->get(route('admin.audit-logs.index'));
        $respA->assertStatus(200);
        $respA->assertSee('tenant_a_confidential_action');
        $respA->assertDontSee('tenant_b_confidential_action');
    }

    /**
     * Scenario 21: Tenant user cannot edit Platform settings.
     */
    public function test_21_tenant_user_cannot_edit_platform_settings(): void
    {
        $response = $this->actingAs($this->tenantAdminA, 'web')
            ->put(route('platform.settings.update'), [
                'platform_name' => 'Hacked Platform Core Name',
            ]);

        // Guard rejects non-platform user
        $response->assertRedirect(route('platform.login'));

        $this->assertDatabaseMissing('settings', [
            'tenant_id' => null,
            'key' => 'platform_name',
            'value' => 'Hacked Platform Core Name',
        ]);
    }

    /**
     * Scenario 22: Platform branding remains separate.
     */
    public function test_22_platform_branding_remains_separate(): void
    {
        // 1. Platform settings page uses platform branding
        $respPlatform = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.settings'));

        $respPlatform->assertStatus(200);
        $respPlatform->assertSee('SaaS Platform Master Settings');
        $respPlatform->assertDontSee('ABC Broadband Inc');

        // 2. Tenant admin page uses tenant branding
        $respTenant = $this->actingAs($this->tenantAdminA, 'web')
            ->get(route('admin.dashboard'));

        $respTenant->assertStatus(200);
        $respTenant->assertSee('ABC Broadband');
    }

    /**
     * Scenario 23: Subscription summary shows current tenant only.
     */
    public function test_23_subscription_summary_shows_current_tenant_only(): void
    {
        $subA = Subscription::create([
            'tenant_id' => $this->tenantA->id,
            'plan_name' => 'Alpha Gold Monthly',
            'status' => 'active',
            'duration_type' => 'months',
            'duration_value' => 3,
            'starts_at' => now(),
            'expires_at' => now()->addMonths(3),
            'amount' => 6000.00,
        ]);

        $subB = Subscription::create([
            'tenant_id' => $this->tenantB->id,
            'plan_name' => 'Beta Titanium Enterprise',
            'status' => 'active',
            'duration_type' => 'years',
            'duration_value' => 1,
            'starts_at' => now(),
            'expires_at' => now()->addYear(),
            'amount' => 50000.00,
        ]);

        $responseA = $this->actingAs($this->tenantAdminA, 'web')
            ->get(route('admin.settings.index'));

        $responseA->assertStatus(200);
        $responseA->assertSee('SaaS Subscription');
        $responseA->assertSee('3 Months');
        $responseA->assertDontSee('Beta Titanium Enterprise');
    }

    /**
     * Scenario 24: Expired tenant behavior remains correct.
     */
    public function test_24_expired_tenant_behavior_remains_correct(): void
    {
        $expiredTenant = Tenant::create([
            'name' => 'Expired Net ISP',
            'slug' => 'expired-net',
            'status' => 'active',
            'subscription_expires_at' => now()->subDay(),
        ]);
        Subscription::create([
            'tenant_id' => $expiredTenant->id,
            'status' => 'expired',
            'duration_type' => 'months',
            'duration_value' => 1,
            'starts_at' => now()->subMonths(2),
            'expires_at' => now()->subDay(),
        ]);
        $expiredUser = User::create([
            'tenant_id' => $expiredTenant->id,
            'name' => 'Expired Owner',
            'email' => 'owner@expired.local',
            'password' => Hash::make('Pass123!'),
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        app(TenantContext::class)->set($expiredTenant);

        $response = $this->actingAs($expiredUser, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(403);
        $response->assertSee('Expired Net ISP');
    }

    /**
     * Scenario 25: Suspended tenant behavior remains correct.
     */
    public function test_25_suspended_tenant_behavior_remains_correct(): void
    {
        $suspendedTenant = Tenant::create([
            'name' => 'Suspended Net ISP',
            'slug' => 'suspended-net',
            'status' => 'suspended',
        ]);
        $suspendedUser = User::create([
            'tenant_id' => $suspendedTenant->id,
            'name' => 'Suspended Owner',
            'email' => 'owner@suspended.local',
            'password' => Hash::make('Pass123!'),
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        app(TenantContext::class)->set($suspendedTenant);

        $response = $this->actingAs($suspendedUser, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(403);
        $response->assertSee('Suspended Net ISP');
    }

    /**
     * Scenario 26: Lifetime tenant remains active.
     */
    public function test_26_lifetime_tenant_remains_active(): void
    {
        $lifeTenant = Tenant::create([
            'name' => 'Lifetime Infinity ISP',
            'slug' => 'life-infinity',
            'status' => 'active',
        ]);
        Subscription::create([
            'tenant_id' => $lifeTenant->id,
            'status' => 'active',
            'duration_type' => 'lifetime',
            'starts_at' => now(),
            'expires_at' => null,
        ]);
        $lifeUser = User::create([
            'tenant_id' => $lifeTenant->id,
            'name' => 'Infinity Owner',
            'email' => 'owner@infinity.local',
            'password' => Hash::make('Pass123!'),
            'user_type' => 'tenant_owner',
            'status' => 'active',
        ]);

        app(TenantContext::class)->set($lifeTenant);

        $response = $this->actingAs($lifeUser, 'web')
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Lifetime Infinity ISP');
    }

    /**
     * Scenario 27: Existing Rongdhonu.net branding remains intact.
     */
    public function test_27_existing_rongdhonu_branding_remains_intact(): void
    {
        app(TenantContext::class)->set($this->canonicalTenant);

        $this->assertEquals('Rongdhonu.net', $this->canonicalTenant->name);
        $this->assertEquals('Rongdhonu.net', isp_name());
    }

    /**
     * Scenario 28: Phase 4 new ISP onboarding still works.
     */
    public function test_28_phase4_new_isp_onboarding_still_works(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->post(route('platform.tenants.store'), [
                'name' => 'WhiteLabel Tested ISP',
                'slug' => 'wl-tested',
                'owner_name' => 'Tested Lead',
                'owner_email' => 'lead@wltested.local',
                'owner_phone' => '01855667788',
                'status' => 'active',
                'plan' => 'standard',
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('tenants', ['slug' => 'wl-tested']);
    }

    /**
     * Scenario 29: Phase 5 Platform Owner dashboard still works.
     */
    public function test_29_phase5_platform_owner_dashboard_still_works(): void
    {
        $response = $this->actingAs($this->platformOwner, 'platform')
            ->get(route('platform.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('SaaS Platform Master Dashboard');
    }

    /**
     * Scenario 30: No fake production data.
     */
    public function test_30_no_fake_production_data(): void
    {
        $freshTenant = Tenant::create([
            'name' => 'Honest Verified ISP',
            'slug' => 'honest-isp',
            'status' => 'active',
        ]);

        app(TenantContext::class)->set($freshTenant);

        $this->assertEquals(0, Customer::count());
        $this->assertEquals(0, Bill::count());
        $this->assertEquals(0, Payment::count());
        $this->assertEquals(0, Router::count());
    }
}
