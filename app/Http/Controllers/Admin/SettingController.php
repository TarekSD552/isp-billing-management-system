<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\SettingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected SettingService $settingService
    ) {}

    protected function authorizeSettings(): void
    {
        if (! auth()->user()->hasPermission('settings.manage') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. System and branding settings require settings.manage permission.');
        }
    }

    /**
     * Show system and ISP branding settings.
     */
    public function index(): View
    {
        $this->authorizeSettings();

        $settings = $this->settingService->all();

        return view('admin.settings.index', compact('settings'));
    }

    /**
     * Update settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $this->authorizeSettings();

        $validated = $request->validate([
            // Identity & Branding
            'system_name' => ['required', 'string', 'max:100'],
            'isp_name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'developer_credit' => ['required', 'string', 'max:100'],
            'footer_text' => ['required', 'string', 'max:255'],

            // Contact & Organization
            'phone' => ['required', 'string', 'max:50'],
            'support_phone' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100'],
            'billing_email' => ['nullable', 'email', 'max:100'],
            'website' => ['nullable', 'url', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],

            // Localization
            'currency_symbol' => ['required', 'string', 'max:10'],
            'currency_code' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'date_format' => ['nullable', 'string', 'max:30'],

            // Billing Policy
            'billing_cycle' => ['nullable', 'string', 'in:monthly,prepaid,postpaid'],
            'auto_invoice_day' => ['nullable', 'integer', 'min:1', 'max:28'],
            'billing_due_days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'billing_grace_days' => ['required', 'integer', 'min:0', 'max:30'],
            'auto_suspend_unpaid' => ['nullable', 'boolean'],
            'auto_restore_on_payment' => ['nullable', 'boolean'],
            'sms_reminders_enabled' => ['nullable', 'boolean'],
            'reminder_days_before_due' => ['nullable', 'integer', 'min:1', 'max:10'],

            // Manual Payment Channels (Bangladesh)
            'bkash_enabled' => ['nullable', 'boolean'],
            'bkash_account_type' => ['nullable', 'string', 'max:50'],
            'bkash_merchant_number' => ['nullable', 'string', 'max:30'],
            'bkash_instructions' => ['nullable', 'string', 'max:500'],

            'nagad_enabled' => ['nullable', 'boolean'],
            'nagad_account_type' => ['nullable', 'string', 'max:50'],
            'nagad_merchant_number' => ['nullable', 'string', 'max:30'],
            'nagad_instructions' => ['nullable', 'string', 'max:500'],

            'rocket_enabled' => ['nullable', 'boolean'],
            'rocket_account_type' => ['nullable', 'string', 'max:50'],
            'rocket_merchant_number' => ['nullable', 'string', 'max:30'],
            'rocket_instructions' => ['nullable', 'string', 'max:500'],

            'bank_enabled' => ['nullable', 'boolean'],
            'bank_payment_instructions' => ['nullable', 'string', 'max:1000'],

            'cash_enabled' => ['nullable', 'boolean'],
            'cash_instructions' => ['nullable', 'string', 'max:1000'],

            // Uploads & Reset flags
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg,ico', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg,ico', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ]);

        $oldSettings = $this->settingService->all();

        // Handle Logo Upload / Removal
        if ($request->boolean('remove_logo')) {
            $this->settingService->removeLogo();
        } elseif ($request->hasFile('logo')) {
            $this->settingService->uploadLogo($request->file('logo'));
        }

        // Handle Favicon Upload / Removal
        if ($request->boolean('remove_favicon')) {
            $this->settingService->removeFavicon();
        } elseif ($request->hasFile('favicon')) {
            $this->settingService->uploadFavicon($request->file('favicon'));
        }

        // Unset file/flag objects from settings array
        unset(
            $validated['logo'],
            $validated['favicon'],
            $validated['remove_logo'],
            $validated['remove_favicon']
        );

        // Explicit boolean cast for checkbox toggles when present in request
        if ($request->has('auto_suspend_unpaid')) {
            $validated['auto_suspend_unpaid'] = $request->boolean('auto_suspend_unpaid') ? '1' : '0';
        }
        if ($request->has('auto_restore_on_payment')) {
            $validated['auto_restore_on_payment'] = $request->boolean('auto_restore_on_payment') ? '1' : '0';
        }
        if ($request->has('sms_reminders_enabled')) {
            $validated['sms_reminders_enabled'] = $request->boolean('sms_reminders_enabled') ? '1' : '0';
        }
        if ($request->has('bkash_enabled')) {
            $validated['bkash_enabled'] = $request->boolean('bkash_enabled') ? '1' : '0';
        }
        if ($request->has('nagad_enabled')) {
            $validated['nagad_enabled'] = $request->boolean('nagad_enabled') ? '1' : '0';
        }
        if ($request->has('rocket_enabled')) {
            $validated['rocket_enabled'] = $request->boolean('rocket_enabled') ? '1' : '0';
        }
        if ($request->has('bank_enabled')) {
            $validated['bank_enabled'] = $request->boolean('bank_enabled') ? '1' : '0';
        }
        if ($request->has('cash_enabled')) {
            $validated['cash_enabled'] = $request->boolean('cash_enabled') ? '1' : '0';
        }

        // Filter out nulls so omitted optional fields preserve existing configuration
        $validated = array_filter($validated, fn ($val) => $val !== null);

        $this->settingService->updateMany($validated, 'general');

        // Sync tenant model attributes if active tenant exists
        $tenant = app(TenantContext::class)->get();
        if ($tenant) {
            $tenantUpdates = [];
            if (! empty($validated['isp_name'])) {
                $tenantUpdates['name'] = $validated['isp_name'];
            }
            if (! empty($validated['phone'])) {
                $tenantUpdates['phone'] = $validated['phone'];
            }
            if (! empty($validated['email'])) {
                $tenantUpdates['email'] = $validated['email'];
            }
            if (! empty($validated['address'])) {
                $tenantUpdates['address'] = $validated['address'];
            }
            if (! empty($tenantUpdates)) {
                $tenant->update($tenantUpdates);
            }
        }

        // Audit setting changes (without any raw binary or sensitive payloads)
        AuditLog::record(
            'update_settings',
            'Updated global ISP branding, billing rules, and payment configurations',
            null,
            [
                'updated_keys' => array_keys($validated),
                'isp_name' => $validated['isp_name'],
                'system_name' => $validated['system_name'],
            ]
        );

        return redirect()->route('admin.settings.index')->with('success', 'System settings and global ISP branding updated successfully!');
    }
}
