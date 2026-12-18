<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Models\Tenant;
use App\Services\SettingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SettingService $settingService
    ) {}

    /**
     * Resolve the active tenant and verify permissions.
     */
    protected function getTenant(): Tenant
    {
        $user = auth()->user();
        if (! $user) {
            abort(401, 'Please sign in to continue onboarding.');
        }

        $tenant = $this->tenantContext->get() ?? $user->tenant;
        if (! $tenant) {
            abort(403, 'No ISP workspace associated with this account.');
        }

        return $tenant;
    }

    /**
     * Redirect to the tenant's current or requested onboarding step.
     */
    public function index(): RedirectResponse|View
    {
        $tenant = $this->getTenant();

        if ($tenant->isOnboardingCompleted()) {
            return redirect()->route('admin.dashboard')->with('info', 'Onboarding is already completed for '.$tenant->name);
        }

        $step = max(1, min(4, (int) ($tenant->onboarding_step ?? 1)));

        return redirect()->route("onboarding.step.{$step}");
    }

    /**
     * Step 1: ISP Profile, Contact & Branding Setup.
     */
    public function step1(): View|RedirectResponse
    {
        $tenant = $this->getTenant();
        if ($tenant->isOnboardingCompleted()) {
            return redirect()->route('admin.dashboard');
        }

        $settings = $this->settingService->all();

        return view('onboarding.step1', compact('tenant', 'settings'));
    }

    /**
     * Save Step 1: Profile & Branding.
     */
    public function saveStep1(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'isp_name' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:50'],
            'support_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg,ico', 'max:2048'],
        ]);

        // Upload Logo
        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $this->settingService->uploadLogo($request->file('logo'));
        }

        // Upload Favicon
        $faviconPath = null;
        if ($request->hasFile('favicon')) {
            $faviconPath = $this->settingService->uploadFavicon($request->file('favicon'));
        }

        // Update settings in tenant scope
        $settingsToUpdate = [
            'isp_name' => $validated['isp_name'],
            'system_name' => $validated['isp_name'],
            'tagline' => $validated['tagline'] ?? 'High Speed Fiber Broadband & Internet Solutions',
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'support_phone' => $validated['support_phone'] ?? $validated['phone'],
            'website' => $validated['website'] ?? '',
            'address' => $validated['address'] ?? '',
        ];
        $this->settingService->updateMany($settingsToUpdate, 'general');

        // Update tenant record
        $tenantUpdates = [
            'name' => $validated['isp_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? $tenant->address,
            'onboarding_step' => max(2, (int) $tenant->onboarding_step),
        ];

        if ($logoPath) {
            $tenantUpdates['logo_path'] = $logoPath;
        }
        if ($faviconPath) {
            $tenantUpdates['favicon_path'] = $faviconPath;
        }

        $tenant->update($tenantUpdates);

        return redirect()->route('onboarding.step.2')
            ->with('success', 'ISP profile and branding saved successfully.');
    }

    /**
     * Step 2: Payment Channels Setup.
     */
    public function step2(): View|RedirectResponse
    {
        $tenant = $this->getTenant();
        if ($tenant->isOnboardingCompleted()) {
            return redirect()->route('admin.dashboard');
        }

        $settings = $this->settingService->all();

        return view('onboarding.step2', compact('tenant', 'settings'));
    }

    /**
     * Save Step 2: Payment Channels.
     */
    public function saveStep2(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'bkash_enabled' => ['nullable', 'boolean'],
            'bkash_merchant_number' => ['nullable', 'string', 'max:30'],
            'bkash_account_type' => ['nullable', 'string', 'max:30'],
            'bkash_instructions' => ['nullable', 'string', 'max:500'],

            'nagad_enabled' => ['nullable', 'boolean'],
            'nagad_merchant_number' => ['nullable', 'string', 'max:30'],
            'nagad_account_type' => ['nullable', 'string', 'max:30'],
            'nagad_instructions' => ['nullable', 'string', 'max:500'],

            'rocket_enabled' => ['nullable', 'boolean'],
            'rocket_merchant_number' => ['nullable', 'string', 'max:30'],
            'rocket_account_type' => ['nullable', 'string', 'max:30'],
            'rocket_instructions' => ['nullable', 'string', 'max:500'],

            'bank_enabled' => ['nullable', 'boolean'],
            'bank_payment_instructions' => ['nullable', 'string', 'max:1000'],

            'cash_enabled' => ['nullable', 'boolean'],
            'cash_instructions' => ['nullable', 'string', 'max:1000'],
        ]);

        $settingsToUpdate = [
            'bkash_enabled' => $request->boolean('bkash_enabled'),
            'bkash_merchant_number' => $validated['bkash_merchant_number'] ?? '',
            'bkash_account_type' => $validated['bkash_account_type'] ?? 'Personal',
            'bkash_instructions' => $validated['bkash_instructions'] ?? '',

            'nagad_enabled' => $request->boolean('nagad_enabled'),
            'nagad_merchant_number' => $validated['nagad_merchant_number'] ?? '',
            'nagad_account_type' => $validated['nagad_account_type'] ?? 'Personal',
            'nagad_instructions' => $validated['nagad_instructions'] ?? '',

            'rocket_enabled' => $request->boolean('rocket_enabled'),
            'rocket_merchant_number' => $validated['rocket_merchant_number'] ?? '',
            'rocket_account_type' => $validated['rocket_account_type'] ?? 'Personal',
            'rocket_instructions' => $validated['rocket_instructions'] ?? '',

            'bank_enabled' => $request->boolean('bank_enabled'),
            'bank_payment_instructions' => $validated['bank_payment_instructions'] ?? '',

            'cash_enabled' => $request->boolean('cash_enabled'),
            'cash_instructions' => $validated['cash_instructions'] ?? '',
        ];

        $this->settingService->updateMany($settingsToUpdate, 'billing');

        $tenant->update([
            'onboarding_step' => max(3, (int) $tenant->onboarding_step),
        ]);

        return redirect()->route('onboarding.step.3')
            ->with('success', 'Payment channels configured successfully.');
    }

    /**
     * Step 3: Optional MikroTik Setup.
     */
    public function step3(): View|RedirectResponse
    {
        $tenant = $this->getTenant();
        if ($tenant->isOnboardingCompleted()) {
            return redirect()->route('admin.dashboard');
        }

        $existingRouter = Router::first();

        return view('onboarding.step3', compact('tenant', 'existingRouter'));
    }

    /**
     * Save Step 3: MikroTik Setup (or skip).
     */
    public function saveStep3(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();

        // If the user chose to skip router setup for now
        if ($request->has('skip_step')) {
            $tenant->update([
                'onboarding_step' => max(4, (int) $tenant->onboarding_step),
            ]);

            return redirect()->route('onboarding.step.4')
                ->with('info', 'MikroTik router configuration deferred. You can configure routers anytime from the Network management menu.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'ip_address' => ['required', 'string', 'max:100'],
            'api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:100'],
            'password' => ['nullable', 'string', 'max:150'],
            'use_ssl' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $router = Router::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'ip_address' => $validated['ip_address'],
            'api_port' => $validated['api_port'],
            'username' => $validated['username'],
            'password' => $validated['password'] ?? '',
            'use_ssl' => $request->boolean('use_ssl'),
            'description' => $validated['description'] ?? 'Primary Core Router',
            'is_active' => true,
            'status' => 'offline',
        ]);

        $tenant->update([
            'onboarding_step' => max(4, (int) $tenant->onboarding_step),
        ]);

        return redirect()->route('onboarding.step.4')
            ->with('success', "Core router \"{$router->name}\" added successfully.");
    }

    /**
     * Step 4: Summary & Launch.
     */
    public function step4(): View|RedirectResponse
    {
        $tenant = $this->getTenant();
        if ($tenant->isOnboardingCompleted()) {
            return redirect()->route('admin.dashboard');
        }

        $settings = $this->settingService->all();
        $routerCount = Router::count();
        $primaryRouter = Router::first();
        $subscription = $tenant->currentSubscription();

        return view('onboarding.step4', compact('tenant', 'settings', 'routerCount', 'primaryRouter', 'subscription'));
    }

    /**
     * Finalize Onboarding & Enter ISP Management Dashboard.
     */
    public function complete(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();
        $user = auth()->user();

        // Optional first-login password change if supplied or required
        if ($request->filled('new_password')) {
            $request->validate([
                'new_password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            $user->update([
                'password' => $request->input('new_password'),
                'must_change_password' => false,
            ]);
        } else {
            $user->update(['must_change_password' => false]);
        }

        // Mark onboarding complete on tenant
        $tenant->markOnboardingCompleted();

        return redirect()->route('admin.dashboard')
            ->with('success', "Congratulations! {$tenant->name} onboarding is complete. Welcome to your ISP Management Console.");
    }
}
