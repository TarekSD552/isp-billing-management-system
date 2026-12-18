<?php

use App\Models\Setting;
use App\Models\Tenant;
use App\Services\SettingService;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantControlService;

if (! function_exists('setting')) {
    /**
     * Get or set a system setting.
     */
    function setting(?string $key = null, mixed $default = null): mixed
    {
        $service = app(SettingService::class);

        if ($key === null) {
            return $service;
        }

        return $service->get($key, $default);
    }
}

if (! function_exists('platform_setting')) {
    /**
     * Helper to read platform-level global settings (where tenant_id IS NULL).
     */
    function platform_setting(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return Setting::withoutGlobalScopes()
                ->whereNull('tenant_id')
                ->pluck('value', 'key')
                ->toArray();
        }

        return app(SettingService::class)->getPlatformSetting($key, $default);
    }
}

if (! function_exists('platform_name')) {
    /**
     * Resolved authoritative SaaS Master platform name.
     */
    function platform_name(): string
    {
        $name = platform_setting('platform_name')
            ?: platform_setting('platform_app_name')
            ?: config('app.name', 'SaaS Master');

        return (string) $name;
    }
}

if (! function_exists('platform_subtitle')) {
    /**
     * Resolved SaaS Master platform subtitle.
     */
    function platform_subtitle(): string
    {
        return (string) platform_setting('platform_subtitle', 'Platform Control Plane');
    }
}

if (! function_exists('platform_logo_url')) {
    /**
     * Resolved SaaS Master platform logo URL (or null if missing/fallback).
     */
    function platform_logo_url(): ?string
    {
        $path = platform_setting('platform_logo_path');

        return app(SettingService::class)->resolveAssetUrl($path);
    }
}

if (! function_exists('platform_favicon_url')) {
    /**
     * Resolved SaaS Master platform favicon URL.
     */
    function platform_favicon_url(): string
    {
        $path = platform_setting('platform_favicon_path');
        $resolved = app(SettingService::class)->resolveAssetUrl($path);

        return $resolved ?: asset('favicon.ico');
    }
}

if (! function_exists('isp_name')) {
    /**
     * Convenience helper for the dynamic ISP name.
     */
    function isp_name(): string
    {
        $val = setting('isp_name');
        if ($val) {
            return (string) $val;
        }
        $tenant = tenant();
        if ($tenant && ! empty($tenant->name)) {
            return (string) $tenant->name;
        }

        return platform_name();
    }
}

if (! function_exists('system_name')) {
    /**
     * Convenience helper for the dynamic system name.
     */
    function system_name(): string
    {
        $val = setting('system_name');
        if ($val) {
            return (string) $val;
        }

        return isp_name();
    }
}

if (! function_exists('developer_credit')) {
    /**
     * Convenience helper for developer credit.
     */
    function developer_credit(): string
    {
        return (string) setting('developer_credit', '© Tarek Rahaman');
    }
}

if (! function_exists('isp_logo')) {
    /**
     * Convenience helper for resolved dynamic ISP logo URL.
     */
    function isp_logo(): ?string
    {
        $path = setting('logo_url') ?: setting('isp_logo');
        if (! $path && ! tenant()) {
            return platform_logo_url();
        }

        return app(SettingService::class)->resolveAssetUrl($path);
    }
}

if (! function_exists('isp_favicon')) {
    /**
     * Convenience helper for resolved dynamic ISP favicon URL.
     */
    function isp_favicon(): ?string
    {
        $path = setting('favicon_url');
        if (! $path && ! tenant()) {
            return platform_favicon_url();
        }

        return app(SettingService::class)->resolveAssetUrl($path);
    }
}

if (! function_exists('isp_phone')) {
    /**
     * Convenience helper for official phone.
     */
    function isp_phone(): string
    {
        $val = setting('phone');
        if ($val) {
            return (string) $val;
        }
        $tenant = tenant();
        if ($tenant && ! empty($tenant->phone)) {
            return (string) $tenant->phone;
        }

        return '+880 1700-000000';
    }
}

if (! function_exists('isp_support_phone')) {
    /**
     * Convenience helper for support phone.
     */
    function isp_support_phone(): string
    {
        return (string) (setting('support_phone') ?: isp_phone());
    }
}

if (! function_exists('isp_email')) {
    /**
     * Convenience helper for support email.
     */
    function isp_email(): string
    {
        $val = setting('email');
        if ($val) {
            return (string) $val;
        }
        $tenant = tenant();
        if ($tenant && ! empty($tenant->email)) {
            return (string) $tenant->email;
        }

        return 'support@rongdhonu.net';
    }
}

if (! function_exists('isp_website')) {
    /**
     * Convenience helper for website URL.
     */
    function isp_website(): string
    {
        $val = setting('website');
        if ($val) {
            return (string) $val;
        }
        $tenant = tenant();
        if ($tenant && ! empty($tenant->slug)) {
            return 'https://'.$tenant->slug.'.rongdhonu.net';
        }

        return 'https://rongdhonu.net';
    }
}

if (! function_exists('isp_address')) {
    /**
     * Convenience helper for office address.
     */
    function isp_address(): string
    {
        $val = setting('address');
        if ($val) {
            return (string) $val;
        }
        $tenant = tenant();
        if ($tenant && ! empty($tenant->address)) {
            return (string) $tenant->address;
        }

        return 'Dhaka, Bangladesh';
    }
}

if (! function_exists('currency_symbol')) {
    /**
     * Convenience helper for currency symbol.
     */
    function currency_symbol(): string
    {
        return (string) setting('currency_symbol', '৳');
    }
}

if (! function_exists('format_bytes')) {
    /**
     * Format raw byte integers into human-readable string (B, KB, MB, GB, TB).
     */
    function format_bytes(int|float $bytes, int $precision = 2): string
    {
        $bytes = (float) $bytes;
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / pow(1024, $power);

        return number_format($value, $power === 0 ? 0 : $precision).' '.$units[$power];
    }
}

if (! function_exists('tenant')) {
    /**
     * Get the active tenant instance or a specific attribute from the tenant context.
     */
    function tenant(?string $key = null): mixed
    {
        $context = app(TenantContext::class);
        $tenant = $context->get();

        if (is_null($key)) {
            return $tenant;
        }

        return $tenant?->getAttribute($key);
    }
}

if (! function_exists('tenant_has_module')) {
    /**
     * Check if a specific SaaS module is enabled for the active tenant.
     */
    function tenant_has_module(string $module, ?Tenant $tenant = null): bool
    {
        return app(TenantControlService::class)->isModuleEnabled($module, $tenant);
    }
}

if (! function_exists('tenant_module_enabled')) {
    /**
     * Alias for tenant_has_module.
     */
    function tenant_module_enabled(string $module, ?Tenant $tenant = null): bool
    {
        return tenant_has_module($module, $tenant);
    }
}

if (! function_exists('tenant_can_create')) {
    /**
     * Check if a resource can be created under the active tenant's configured limits.
     */
    function tenant_can_create(string $resource, ?Tenant $tenant = null): bool
    {
        return app(TenantControlService::class)->canCreateResource($resource, $tenant);
    }
}
