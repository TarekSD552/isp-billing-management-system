<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PlatformSettingsController extends Controller
{
    /**
     * Display SaaS platform core configuration, settings form, and runtime diagnostics.
     */
    public function index(): View
    {
        $platformSettings = Setting::withoutGlobalScopes()
            ->whereNull('tenant_id')
            ->pluck('value', 'key')
            ->toArray();

        $platformInfo = [
            'platform_name' => $platformSettings['platform_name'] ?? config('app.name', 'ISP SaaS Core'),
            'support_email' => $platformSettings['support_email'] ?? 'support@rongdhonu.net',
            'support_phone' => $platformSettings['support_phone'] ?? '+880 1700-000000',
            'default_currency' => $platformSettings['default_currency'] ?? 'BDT',
            'default_timezone' => $platformSettings['default_timezone'] ?? config('app.timezone', 'Asia/Dhaka'),
            'platform_version' => 'v1.5.0-Phase5-SaaS-Master',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database_driver' => config('database.default'),
            'total_tenants' => Tenant::count(),
            'server_os' => PHP_OS_FAMILY,
        ];

        return view('platform.settings.index', compact('platformInfo', 'platformSettings'));
    }

    /**
     * Update global platform-level settings without altering tenant branding.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['required', 'string', 'max:150'],
            'support_email' => ['required', 'email', 'max:150'],
            'support_phone' => ['nullable', 'string', 'max:50'],
            'default_currency' => ['required', 'string', 'max:10'],
            'default_timezone' => ['required', 'string', 'max:50'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::withoutGlobalScopes()->updateOrCreate(
                ['tenant_id' => null, 'key' => $key],
                ['value' => $value, 'group' => 'platform']
            );
        }

        // Synchronize platform_app_name so branding and general platform settings stay identical
        Setting::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => null, 'key' => 'platform_app_name'],
            ['value' => $validated['platform_name'], 'group' => 'platform']
        );

        Cache::flush();

        return back()->with('success', 'Platform settings updated successfully.');
    }
}
