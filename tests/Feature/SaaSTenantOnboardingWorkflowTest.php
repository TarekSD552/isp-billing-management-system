<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PlatformUser;
use App\Models\Role;
use App\Models\Router;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SaaSTenantOnboardingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected PlatformUser $platformOwner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->platformOwner = PlatformUser::where('email', 'owner@platform.rongdhonu.net')->first()
            ?? PlatformUser::create([
                'name' => 'Platform Super Owner',
                'email' => 'owner@platform.rongdhonu.net',
                'password' => Hash::make('PlatformOwner2026!'),
                'role' => 'super_owner',
                'status' => 'active',
            ]);
    }

    public function test_platform_owner_can_provision_new_tenant_with_isp_owner_and_phase3_subscription(): void
    {
        $plan = SubscriptionPlan::firstOrCreate([
            'slug' => 'pro-tier',
        ], [
            'name' => 'Pro ISP Tier',
            'price' => 7500.00,
            'currency' => 'BDT',
            'billing_interval' => 'monthly',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->platformOwner, 'platform')->post(route('platform.tenants.store'), [
            'name' => 'Skyline Optical Network',
            'slug' => 'skyline-optical',
            'email' => 'contact@skyline.net',
            'phone' => '01711223344',
            'address' => 'Banani, Dhaka',
            'timezone' => 'Asia/Dhaka',
            'currency' => 'BDT',
            'status' => 'active',

            // Owner Account
            'owner_name' => 'Tanvir Skyline',
            'owner_email' => 'tanvir@skyline.net',
            'owner_phone' => '01711998877',
            'owner_password' => 'SkylineSecure2026!',
            'must_change_password' => 1,

            // Subscription (Phase 3)
            'assign_subscription' => 1,
            'subscription_plan_id' => $plan->id,
            'subscription_duration_type' => 'months',
            'subscription_duration_value' => 3,
            'subscription_amount' => 22500.00,
            'subscription_record_payment' => 1,
        ]);

        $response->assertRedirect();

        // 1. Verify Tenant created
        $tenant = Tenant::where('slug', 'skyline-optical')->first();
        $this->assertNotNull($tenant);
        $this->assertEquals('Skyline Optical Network', $tenant->name);
        $this->assertFalse($tenant->isOnboardingCompleted());
        $this->assertEquals(1, $tenant->onboarding_step);

        // 2. Verify ISP Owner User created
        $owner = User::where('email', 'tanvir@skyline.net')->first();
        $this->assertNotNull($owner);
        $this->assertEquals($tenant->id, $owner->tenant_id);
        $this->assertEquals('isp_owner', $owner->user_type);
        $this->assertTrue($owner->isAdmin());
        $this->assertTrue($owner->isTenantOwner());
        $this->assertTrue($owner->must_change_password);
        $this->assertTrue(Hash::check('SkylineSecure2026!', $owner->password));

        // 3. Verify Subscription assigned
        $subscription = $tenant->currentSubscription();
        $this->assertNotNull($subscription);
        $this->assertEquals('active', $subscription->status);
        $this->assertEquals(22500.00, (float) $subscription->amount);
        $this->assertTrue($tenant->hasValidSubscription());
    }

    public function test_provisioning_is_atomic_and_rolls_back_on_validation_failure(): void
    {
        $tenantsCountBefore = Tenant::count();
        $usersCountBefore = User::count();

        // Attempt provisioning with missing required fields
        $response = $this->actingAs($this->platformOwner, 'platform')->post(route('platform.tenants.store'), [
            'name' => '', // Invalid
            'owner_email' => 'not-an-email',
        ]);

        $response->assertSessionHasErrors(['name']);
        $this->assertEquals($tenantsCountBefore, Tenant::count());
        $this->assertEquals($usersCountBefore, User::count());
    }

    public function test_newly_provisioned_isp_owner_can_login_with_provided_credentials(): void
    {
        $this->actingAs($this->platformOwner, 'platform')->post(route('platform.tenants.store'), [
            'name' => 'FastNet Fiber',
            'slug' => 'fastnet-fiber',
            'owner_name' => 'Karim Owner',
            'owner_email' => 'karim@fastnet.local',
            'owner_password' => 'KarimPass2026!',
            'status' => 'active',
        ]);

        // Sign out platform owner
        $this->post(route('platform.logout'));

        $owner = User::where('email', 'karim@fastnet.local')->first();
        $this->assertNotNull($owner, 'Owner user must exist in database');
        $this->assertTrue(Hash::check('KarimPass2026!', $owner->password), 'Password hash must match raw password');

        // Clear previous platform guard context in test runner
        $this->app['auth']->forgetGuards();

        // Sign in as ISP Owner on regular login using username
        $response = $this->post(route('login'), [
            'login' => $owner->username,
            'password' => 'KarimPass2026!',
            'portal_type' => 'admin',
        ]);

        // Since onboarding is pending, redirect should be to onboarding.index
        $response->assertRedirect(route('onboarding.index'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_new_tenant_starts_without_rongdhonu_operational_data(): void
    {
        $this->actingAs($this->platformOwner, 'platform')->post(route('platform.tenants.store'), [
            'name' => 'Clean Slate ISP',
            'slug' => 'clean-slate-isp',
            'owner_name' => 'Clean Slate Owner',
            'owner_email' => 'owner@cleanslate.local',
            'owner_password' => 'CleanSlate2026!',
            'status' => 'active',
        ]);

        $tenant = Tenant::where('slug', 'clean-slate-isp')->firstOrFail();
        $owner = User::where('email', 'owner@cleanslate.local')->firstOrFail();

        // Act as the clean tenant owner
        $this->actingAs($owner, 'web');

        $tenantContext = app(TenantContext::class);
        $tenantContext->runInTenantContext($tenant, function () use ($tenant) {
            // Must have 0 customers
            $this->assertEquals(0, Customer::count());
            // Must have 0 routers
            $this->assertEquals(0, Router::count());
            // Must only have its own user
            $this->assertEquals(1, User::where('tenant_id', $tenant->id)->count());
        });
    }

    public function test_non_onboarded_tenant_owner_is_redirected_to_onboarding_from_admin_dashboard(): void
    {
        $tenant = Tenant::create([
            'name' => 'Pending Setup ISP',
            'slug' => 'pending-setup-isp',
            'status' => 'active',
            'onboarding_completed_at' => null,
            'onboarding_step' => 1,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Pending Owner',
            'email' => 'pending@setup.local',
            'user_type' => 'isp_owner',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->actingAs($owner, 'web')->get(route('admin.dashboard'));
        $response->assertRedirect(route('onboarding.index'));
    }

    public function test_onboarding_step_1_saves_branding_and_contact_info_isolated_to_tenant(): void
    {
        Storage::fake('public');

        $tenant = Tenant::create([
            'name' => 'Delta Net',
            'slug' => 'delta-net',
            'status' => 'active',
            'onboarding_completed_at' => null,
            'onboarding_step' => 1,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Delta Owner',
            'email' => 'owner@deltanet.local',
            'user_type' => 'isp_owner',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $logoFile = UploadedFile::fake()->create('deltalogo.png', 50, 'image/png');

        $response = $this->actingAs($owner, 'web')->post(route('onboarding.step.1.save'), [
            'isp_name' => 'Delta Optical Fiber Network',
            'tagline' => 'Connecting Delta Region Fast',
            'email' => 'support@deltanet.local',
            'phone' => '+880 1711-554433',
            'support_phone' => '+880 1711-554434',
            'website' => 'https://deltanet.local',
            'address' => 'Delta Tower, Level 4, Sylhet',
            'logo' => $logoFile,
        ]);

        $response->assertRedirect(route('onboarding.step.2'));

        $tenant->refresh();
        $this->assertEquals('Delta Optical Fiber Network', $tenant->name);
        $this->assertEquals(2, $tenant->onboarding_step);
        $this->assertNotEmpty($tenant->logo_path);

        // Verify storage file exists under tenant's directory
        Storage::disk('public')->assertExists($tenant->logo_path);
        $this->assertStringContainsString("tenants/{$tenant->id}/branding", $tenant->logo_path);
    }

    public function test_onboarding_step_2_saves_payment_channels_isolated_to_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'PayNet ISP',
            'slug' => 'paynet-isp',
            'status' => 'active',
            'onboarding_completed_at' => null,
            'onboarding_step' => 2,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'PayNet Owner',
            'email' => 'owner@paynet.local',
            'user_type' => 'isp_owner',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->actingAs($owner, 'web')->post(route('onboarding.step.2.save'), [
            'bkash_enabled' => 1,
            'bkash_merchant_number' => '01799887766',
            'bkash_account_type' => 'Merchant',
            'bkash_instructions' => 'Pay using PayNet Customer Code',
            'nagad_enabled' => 1,
            'nagad_merchant_number' => '01899887766',
            'nagad_account_type' => 'Personal',
            'bank_enabled' => 1,
            'bank_payment_instructions' => 'Eastern Bank PLC | Acc 101010101',
            'cash_enabled' => 1,
            'cash_instructions' => 'Pay cash at office counter.',
        ]);

        $response->assertRedirect(route('onboarding.step.3'));

        $tenant->refresh();
        $this->assertEquals(3, $tenant->onboarding_step);

        // Verify settings loaded in this tenant context
        $tenantContext = app(TenantContext::class);
        $tenantContext->runInTenantContext($tenant, function () {
            $this->assertEquals('01799887766', setting('bkash_merchant_number'));
            $this->assertEquals('01899887766', setting('nagad_merchant_number'));
            $this->assertStringContainsString('Eastern Bank', setting('bank_payment_instructions'));
        });

        // Verify canonical Rongdhonu tenant is unaffected
        $rongdhonuTenant = Tenant::where('slug', 'rongdhonu')->first();
        if ($rongdhonuTenant) {
            $tenantContext->runInTenantContext($rongdhonuTenant, function () {
                $this->assertNotEquals('01799887766', setting('bkash_merchant_number'));
            });
        }
    }

    public function test_onboarding_step_3_can_configure_or_skip_mikrotik_router(): void
    {
        $tenant = Tenant::create([
            'name' => 'RouterNet ISP',
            'slug' => 'routernet-isp',
            'status' => 'active',
            'onboarding_completed_at' => null,
            'onboarding_step' => 3,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'RouterNet Owner',
            'email' => 'owner@routernet.local',
            'user_type' => 'isp_owner',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        // 1. Submit with MikroTik router
        $response = $this->actingAs($owner, 'web')->post(route('onboarding.step.3.save'), [
            'name' => 'CCR-1072 NOC Core',
            'ip_address' => '10.50.0.1',
            'api_port' => 8728,
            'username' => 'api_admin',
            'password' => 'routerpass123',
            'description' => 'Main Gateway Router',
        ]);

        $response->assertRedirect(route('onboarding.step.4'));

        $tenant->refresh();
        $this->assertEquals(4, $tenant->onboarding_step);

        $router = Router::withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($router);
        $this->assertEquals('CCR-1072 NOC Core', $router->name);
        $this->assertEquals('10.50.0.1', $router->ip_address);
        $this->assertEquals('api_admin', $router->username);
    }

    public function test_onboarding_step_3_can_be_skipped(): void
    {
        $tenant = Tenant::create([
            'name' => 'SkipNet ISP',
            'slug' => 'skipnet-isp',
            'status' => 'active',
            'onboarding_completed_at' => null,
            'onboarding_step' => 3,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'SkipNet Owner',
            'email' => 'owner@skipnet.local',
            'user_type' => 'isp_owner',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        // Submit skip action
        $response = $this->actingAs($owner, 'web')->post(route('onboarding.step.3.save'), [
            'skip_step' => 1,
        ]);

        $response->assertRedirect(route('onboarding.step.4'));
        $tenant->refresh();
        $this->assertEquals(4, $tenant->onboarding_step);
        $this->assertEquals(0, Router::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count());
    }

    public function test_onboarding_step_4_finalizes_onboarding_and_redirects_to_admin_dashboard(): void
    {
        $tenant = Tenant::create([
            'name' => 'FinalNet ISP',
            'slug' => 'finalnet-isp',
            'status' => 'active',
            'onboarding_completed_at' => null,
            'onboarding_step' => 4,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'FinalNet Owner',
            'email' => 'owner@finalnet.local',
            'user_type' => 'isp_owner',
            'status' => 'active',
            'password' => Hash::make('tempPass123!'),
            'must_change_password' => true,
        ]);

        $response = $this->actingAs($owner, 'web')->post(route('onboarding.complete'), [
            'new_password' => 'NewOwnerPass2026!',
            'new_password_confirmation' => 'NewOwnerPass2026!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $tenant->refresh();
        $owner->refresh();

        $this->assertTrue($tenant->isOnboardingCompleted());
        $this->assertNotNull($tenant->onboarding_completed_at);
        $this->assertFalse($owner->must_change_password);
        $this->assertTrue(Hash::check('NewOwnerPass2026!', $owner->password));
    }

    public function test_completed_tenant_owner_visiting_onboarding_is_redirected_to_dashboard(): void
    {
        $tenant = Tenant::create([
            'name' => 'Completed ISP',
            'slug' => 'completed-isp',
            'status' => 'active',
            'onboarding_completed_at' => now(),
            'onboarding_step' => 4,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Completed Owner',
            'email' => 'owner@completed.local',
            'user_type' => 'isp_owner',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->actingAs($owner, 'web')->get(route('onboarding.index'));
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_isp_owner_can_create_admin_and_staff_only_inside_own_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'Apex Systems ISP',
            'slug' => 'apex-systems-isp',
            'status' => 'active',
            'onboarding_completed_at' => now(),
            'onboarding_step' => 4,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Apex Systems Owner',
            'email' => 'owner@apexsystems.local',
            'user_type' => 'isp_owner',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        $staffRole = Role::firstOrCreate(['slug' => 'staff'], ['name' => 'Staff Member']);

        $response = $this->actingAs($owner, 'web')->post(route('admin.users.store'), [
            'name' => 'Apex Staff User',
            'username' => 'apex_staff_user',
            'email' => 'staff@apexsystems.local',
            'phone' => '01755443322',
            'user_type' => 'staff',
            'role_id' => $staffRole->id,
            'status' => 'active',
            'password' => 'StaffPassword2026!',
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $newUser = User::where('email', 'staff@apexsystems.local')->firstOrFail();
        $this->assertEquals($tenant->id, $newUser->tenant_id, 'New staff user must be assigned to creator tenant');
        $this->assertEquals('staff', $newUser->user_type);

        // Verify ISP Owner index sees only own users
        $indexResponse = $this->actingAs($owner, 'web')->get(route('admin.users.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('staff@apexsystems.local');
        $indexResponse->assertDontSee('admin@rongdhonu.net'); // Must not see Rongdhonu user
    }

    public function test_cross_tenant_isolation_tenant_a_cannot_view_or_modify_tenant_b_data_or_settings(): void
    {
        $tenantA = Tenant::create(['name' => 'Tenant Alpha', 'slug' => 'tenant-alpha', 'status' => 'active', 'onboarding_completed_at' => now()]);
        $ownerA = User::create(['tenant_id' => $tenantA->id, 'name' => 'Owner Alpha', 'email' => 'alpha@isp.local', 'user_type' => 'isp_owner', 'status' => 'active', 'password' => Hash::make('pass')]);

        $tenantB = Tenant::create(['name' => 'Tenant Beta', 'slug' => 'tenant-beta', 'status' => 'active', 'onboarding_completed_at' => now()]);
        $ownerB = User::create(['tenant_id' => $tenantB->id, 'name' => 'Owner Beta', 'email' => 'beta@isp.local', 'user_type' => 'isp_owner', 'status' => 'active', 'password' => Hash::make('pass')]);

        $routerB = Router::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Router Beta Core',
            'ip_address' => '10.99.0.1',
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'pass',
            'is_active' => true,
        ]);

        // Owner A tries to view Router B in network router show/edit
        $response = $this->actingAs($ownerA, 'web')->get("/admin/network/routers/{$routerB->id}");
        $this->assertTrue(in_array($response->status(), [403, 404]), "Accessing other tenant's router must be denied or not found");

        // Owner A tries to view Tenant B's users in users listing
        $userResponse = $this->actingAs($ownerA, 'web')->get(route('admin.users.index'));
        $userResponse->assertOk();
        $userResponse->assertSee('alpha@isp.local');
        $userResponse->assertDontSee('beta@isp.local');
    }

    public function test_tenant_users_cannot_access_platform_command_center(): void
    {
        $tenant = Tenant::create(['name' => 'Unauthorized ISP', 'slug' => 'unauth-isp', 'status' => 'active', 'onboarding_completed_at' => now()]);
        $owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner Unauth', 'email' => 'unauth@isp.local', 'user_type' => 'isp_owner', 'status' => 'active', 'password' => Hash::make('pass')]);

        $response = $this->actingAs($owner, 'web')->get(route('platform.dashboard'));
        $response->assertRedirect(route('platform.login'));

        $tenantsResponse = $this->actingAs($owner, 'web')->get(route('platform.tenants.index'));
        $tenantsResponse->assertRedirect(route('platform.login'));
    }
}
