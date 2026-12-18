<?php

namespace App\Services\Tenancy;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Router;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;

class TenantControlService
{
    /**
     * Map of supported modules and their human-readable labels and descriptions.
     */
    public const SUPPORTED_MODULES = [
        'billing' => [
            'name' => 'Billing & Invoicing',
            'description' => 'Automated billing cycles, manual invoices, and payment receipts',
            'icon' => 'credit-card',
        ],
        'network' => [
            'name' => 'MikroTik Network & Monitoring',
            'description' => 'RouterOS integration, PPPoE accounts, traffic graph monitoring',
            'icon' => 'server',
        ],
        'olt' => [
            'name' => 'OLT & Fiber Integration',
            'description' => 'EPON / GPON OLTs, PON ports, and optical network terminal management',
            'icon' => 'cpu',
        ],
        'inventory' => [
            'name' => 'Hardware & Device Inventory',
            'description' => 'Serialized hardware units, ONUs, routers, and warehouse stock tracking',
            'icon' => 'archive',
        ],
        'tickets' => [
            'name' => 'Complaints & Helpdesk',
            'description' => 'Customer service tickets, complaints dispatch, and technician assignments',
            'icon' => 'life-buoy',
        ],
        'finance' => [
            'name' => 'Accounts Ledger & Transfers',
            'description' => 'Income and expense categories, fund transfers, and manager balances',
            'icon' => 'dollar-sign',
        ],
        'reports' => [
            'name' => 'Reports & Analytics',
            'description' => 'Enterprise business reports, revenue summaries, and BTRC exports',
            'icon' => 'bar-chart',
        ],
        'sms' => [
            'name' => 'SMS Alerts & Gateways',
            'description' => 'Transactional SMS notifications, payment reminders, and bulk messaging',
            'icon' => 'message-square',
        ],
        'bandwidth' => [
            'name' => 'Bandwidth Buy & Sale Ledger',
            'description' => 'Upstream bandwidth provider purchase bills and wholesale client sales',
            'icon' => 'activity',
        ],
    ];

    /**
     * Get all supported modules list.
     */
    public function getSupportedModules(): array
    {
        return self::SUPPORTED_MODULES;
    }

    /**
     * Get list of enabled modules for a specific tenant.
     * Defaults to all modules enabled if no explicit override is stored.
     */
    public function getTenantModules(Tenant $tenant): array
    {
        $setting = Setting::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('key', 'tenant_modules')
            ->value('value');

        if ($setting === null) {
            return array_keys(self::SUPPORTED_MODULES);
        }

        $decoded = json_decode($setting, true);

        return is_array($decoded) ? $decoded : array_keys(self::SUPPORTED_MODULES);
    }

    /**
     * Check if a specific module is enabled for the tenant.
     */
    /**
     * Check if a specific module is enabled for the tenant.
     */
    public function isModuleEnabled(string $module, ?Tenant $tenant = null): bool
    {
        $tenant = $tenant ?? app(TenantContext::class)->get();
        if (! $tenant && auth()->check() && auth()->user()?->tenant_id) {
            $tenant = Tenant::find(auth()->user()->tenant_id);
        }

        if (! $tenant) {
            return true;
        }

        $aliases = [
            'mikrotik' => 'network',
            'routeros' => 'network',
            'ticket' => 'tickets',
            'ticketing' => 'tickets',
            'accounts' => 'finance',
            'account' => 'finance',
            'accounting' => 'finance',
            'bill' => 'billing',
            'bills' => 'billing',
            'invoice' => 'billing',
            'invoices' => 'billing',
            'recharge' => 'billing',
            'bandwidth-buy' => 'bandwidth',
            'bandwidth-sale' => 'bandwidth',
        ];
        $canonical = $aliases[strtolower($module)] ?? $module;

        $enabled = $this->getTenantModules($tenant);

        return in_array($canonical, $enabled, true) || in_array($module, $enabled, true);
    }

    /**
     * Save enabled modules for a tenant.
     */
    public function setTenantModules(Tenant $tenant, array $modules): void
    {
        $aliases = [
            'mikrotik' => 'network',
            'routeros' => 'network',
            'ticket' => 'tickets',
            'ticketing' => 'tickets',
        ];
        $normalized = [];
        foreach ($modules as $m) {
            $normalized[] = $aliases[strtolower((string) $m)] ?? (string) $m;
        }

        $validKeys = array_intersect(array_unique($normalized), array_keys(self::SUPPORTED_MODULES));

        Setting::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'key' => 'tenant_modules'],
            ['value' => json_encode(array_values($validKeys)), 'group' => 'tenant_control']
        );
    }

    /**
     * Get configured resource limits for a tenant.
     */
    public function getTenantLimits(Tenant $tenant): array
    {
        $setting = Setting::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('key', 'tenant_resource_limits')
            ->value('value');

        $defaults = [
            'max_subscribers' => null, // null means unlimited
            'max_staff' => null,
            'max_routers' => null,
            'max_areas' => null,
        ];

        if ($setting === null) {
            return $defaults;
        }

        $decoded = json_decode($setting, true);

        return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
    }

    /**
     * Alias for getTenantLimits() to support getResourceLimits().
     */
    public function getResourceLimits(Tenant $tenant): array
    {
        return $this->getTenantLimits($tenant);
    }

    /**
     * Save resource limits for a tenant.
     */
    public function setTenantLimits(Tenant $tenant, array $limits): void
    {
        $cleanLimits = [
            'max_subscribers' => ! empty($limits['max_subscribers']) ? (int) $limits['max_subscribers'] : null,
            'max_staff' => ! empty($limits['max_staff']) ? (int) $limits['max_staff'] : null,
            'max_routers' => ! empty($limits['max_routers']) ? (int) $limits['max_routers'] : null,
            'max_areas' => ! empty($limits['max_areas']) ? (int) $limits['max_areas'] : null,
        ];

        Setting::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'key' => 'tenant_resource_limits'],
            ['value' => json_encode($cleanLimits), 'group' => 'tenant_control']
        );
    }

    /**
     * Get real usage counts for a tenant.
     */
    public function getTenantUsage(Tenant $tenant): array
    {
        return [
            'subscribers' => Customer::where('tenant_id', $tenant->id)->count(),
            'staff' => User::where('tenant_id', $tenant->id)->count(),
            'routers' => Router::where('tenant_id', $tenant->id)->count(),
            'areas' => Area::where('tenant_id', $tenant->id)->count(),
        ];
    }

    /**
     * Check if a tenant has reached a configured resource limit.
     * Returns true if operation is ALLOWED, false if limit reached.
     */
    public function canCreateResource(string $resource, ?Tenant $tenant = null): bool
    {
        $tenant = $tenant ?? app(TenantContext::class)->get();
        if (! $tenant && auth()->check() && auth()->user()?->tenant_id) {
            $tenant = Tenant::find(auth()->user()->tenant_id);
        }

        if (! $tenant) {
            return true;
        }

        $limits = $this->getTenantLimits($tenant);
        $usage = $this->getTenantUsage($tenant);

        return match ($resource) {
            'subscriber', 'customer' => empty($limits['max_subscribers']) || $usage['subscribers'] < $limits['max_subscribers'],
            'staff', 'user' => empty($limits['max_staff']) || $usage['staff'] < $limits['max_staff'],
            'router' => empty($limits['max_routers']) || $usage['routers'] < $limits['max_routers'],
            'area' => empty($limits['max_areas']) || $usage['areas'] < $limits['max_areas'],
            default => true,
        };
    }
}
