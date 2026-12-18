<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Tenant;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingService
{
    public const CACHE_KEY = 'app_system_settings';

    protected const CACHE_TTL = 86400; // 24 hours

    /**
     * Allowed extensions and mimes for logo and favicon.
     */
    protected const ALLOWED_IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'svg', 'ico'];

    protected const ALLOWED_IMAGE_MIMES = [
        'image/png',
        'image/jpeg',
        'image/webp',
        'image/svg+xml',
        'image/x-icon',
        'image/vnd.microsoft.icon',
        'image/ico',
        'application/ico',
    ];

    /**
     * Default core settings fallback.
     *
     * @var array<string, mixed>
     */
    protected array $defaults = [
        // Branding & System Identity
        'system_name' => 'Rongdhonu.net',
        'isp_name' => 'Rongdhonu.net',
        'tagline' => 'High Speed Fiber Broadband & Internet Solutions',
        'developer_credit' => '© Tarek Rahaman',
        'logo_url' => null,
        'favicon_url' => null,
        'footer_text' => '© 2026 Rongdhonu.net. All rights reserved. Developed by Tarek Rahaman',

        // Contact & Office
        'phone' => '+880 1700-000000',
        'support_phone' => '+880 1700-000001',
        'email' => 'support@rongdhonu.net',
        'billing_email' => 'billing@rongdhonu.net',
        'website' => 'https://rongdhonu.net',
        'address' => 'Dhaka, Bangladesh',

        // Localization
        'currency_symbol' => '৳',
        'currency_code' => 'BDT',
        'timezone' => 'Asia/Dhaka',
        'date_format' => 'd M, Y',
        'time_format' => 'h:i A',

        // Billing Policy
        'billing_cycle' => 'monthly',
        'auto_invoice_day' => 1,
        'billing_due_days' => 7,
        'billing_grace_days' => 3,
        'auto_suspend_unpaid' => true,
        'auto_restore_on_payment' => true,
        'sms_reminders_enabled' => true,
        'reminder_days_before_due' => 2,

        // Manual Payment Channels (Bangladesh)
        'bkash_enabled' => true,
        'bkash_account_type' => 'Personal',
        'bkash_merchant_number' => '01700000000',
        'bkash_instructions' => null,

        'nagad_enabled' => true,
        'nagad_account_type' => 'Personal',
        'nagad_merchant_number' => '01700000000',
        'nagad_instructions' => null,

        'rocket_enabled' => true,
        'rocket_account_type' => 'Personal',
        'rocket_merchant_number' => '017000000008',
        'rocket_instructions' => null,

        'bank_enabled' => true,
        'bank_payment_instructions' => 'Bank: City Bank | Account Name: Rongdhonu Net | Account No: 1102938475001 | Branch: Uttara',

        'cash_enabled' => true,
        'cash_instructions' => 'Pay in cash at our main customer care center or to authorized area collection agents. Always collect a printed receipt.',

        // Automation switches
        'mikrotik_auto_sync' => false,
        'sms_notifications_enabled' => false,
    ];

    protected ?int $cachedDefaultTenantId = null;

    protected array $runtimeCache = [];

    /**
     * Resolve active tenant ID with initial canonical tenant fallback.
     */
    protected function currentTenantId(): int
    {
        $contextId = app(TenantContext::class)->id();
        if ($contextId !== null) {
            return $contextId;
        }

        if ($this->cachedDefaultTenantId !== null) {
            return $this->cachedDefaultTenantId;
        }

        return $this->cachedDefaultTenantId = Tenant::where('slug', 'rongdhonu')->value('id') ?? 1;
    }

    /**
     * Get the tenant-scoped cache key.
     */
    public function getCacheKey(): string
    {
        $tenantId = $this->currentTenantId();

        return "app_system_settings:tenant_{$tenantId}";
    }

    /**
     * Get all cached settings.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $tenantId = $this->currentTenantId();
        if (isset($this->runtimeCache[$tenantId])) {
            return $this->runtimeCache[$tenantId];
        }

        $settings = Cache::remember($this->getCacheKey(), self::CACHE_TTL, function () use ($tenantId) {
            $tenant = app(TenantContext::class)->get();
            if (! $tenant && $tenantId) {
                $tenant = Tenant::find($tenantId);
            }

            // 1. Core fallback defaults
            $settings = $this->defaults;

            // Tenant-specific dynamic defaults if tenant exists
            if ($tenant) {
                if (! empty($tenant->name)) {
                    $settings['system_name'] = $tenant->name;
                    $settings['isp_name'] = $tenant->name;
                    $settings['footer_text'] = '© '.date('Y').' '.$tenant->name.'. All rights reserved.';
                    $settings['bank_payment_instructions'] = 'Bank: Official Bank | Account Name: '.$tenant->name;
                }
                if (! empty($tenant->phone)) {
                    $settings['phone'] = $tenant->phone;
                    $settings['support_phone'] = $tenant->phone;
                }
                if (! empty($tenant->email)) {
                    $settings['email'] = $tenant->email;
                    $settings['billing_email'] = $tenant->email;
                }
                if (! empty($tenant->address)) {
                    $settings['address'] = $tenant->address;
                }
                if (! empty($tenant->currency)) {
                    $settings['currency_code'] = $tenant->currency;
                }
                if (! empty($tenant->timezone)) {
                    $settings['timezone'] = $tenant->timezone;
                }
            }

            // 2. Global settings (tenant_id IS NULL)
            $globalDb = Setting::withoutGlobalScopes()
                ->whereNull('tenant_id')
                ->pluck('value', 'key')
                ->toArray();
            $settings = array_merge($settings, $globalDb);

            // 3. Tenant-specific settings overlay
            if ($tenantId) {
                $tenantDb = Setting::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->pluck('value', 'key')
                    ->toArray();
                $settings = array_merge($settings, $tenantDb);
            }

            return $settings;
        });

        Cache::put(self::CACHE_KEY, true, self::CACHE_TTL);

        return $this->runtimeCache[$tenantId] = $settings;
    }

    /**
     * Get single setting by key with optional fallback.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        // If asking for tenant identity fields and tenant is active in context
        $tenant = app(TenantContext::class)->get();
        if ($tenant) {
            if ($key === 'isp_name' || $key === 'system_name') {
                return $tenant->name ?: ($default ?? $this->defaults[$key] ?? null);
            }
            if ($key === 'phone' || $key === 'support_phone') {
                return $tenant->phone ?: ($default ?? $this->defaults[$key] ?? null);
            }
            if ($key === 'email' || $key === 'billing_email') {
                return $tenant->email ?: ($default ?? $this->defaults[$key] ?? null);
            }
            if ($key === 'address') {
                return $tenant->address ?: ($default ?? $this->defaults[$key] ?? null);
            }
        }

        return $default ?? ($this->defaults[$key] ?? null);
    }

    /**
     * Set/Update a single setting.
     */
    public function set(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        $tenantId = $this->currentTenantId();

        Setting::updateOrCreate(
            ['tenant_id' => $tenantId, 'key' => $key],
            [
                'value' => is_array($value) ? json_encode($value) : (string) $value,
                'group' => $group,
                'type' => $type,
            ]
        );

        $this->clearCache();
    }

    /**
     * Update multiple settings at once.
     *
     * @param  array<string, mixed>  $settings
     */
    public function updateMany(array $settings, string $group = 'general'): void
    {
        $tenantId = $this->currentTenantId();

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                [
                    'value' => is_array($value) ? json_encode($value) : (string) $value,
                    'group' => $group,
                ]
            );
        }

        $this->clearCache();
    }

    /**
     * Upload and set ISP logo securely.
     */
    public function uploadLogo(UploadedFile $file): string
    {
        $this->validateUploadedImage($file);

        $oldLogo = $this->get('logo_url') ?: $this->get('isp_logo');
        if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
            Storage::disk('public')->delete($oldLogo);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $filename = 'logo_'.Str::random(24).'.'.$extension;
        $tenant = app(TenantContext::class)->get();
        $tenantFolder = $tenant?->id ?? ($this->currentTenantId() ?: 'global');
        $path = Storage::disk('public')->putFileAs("tenants/{$tenantFolder}/branding", $file, $filename);

        $this->set('logo_url', $path, 'branding');
        $this->set('isp_logo', $path, 'branding');

        return $path;
    }

    /**
     * Upload and set ISP favicon securely.
     */
    public function uploadFavicon(UploadedFile $file): string
    {
        $this->validateUploadedImage($file);

        $oldFavicon = $this->get('favicon_url');
        if ($oldFavicon && Storage::disk('public')->exists($oldFavicon)) {
            Storage::disk('public')->delete($oldFavicon);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $filename = 'favicon_'.Str::random(24).'.'.$extension;
        $tenant = app(TenantContext::class)->get();
        $tenantFolder = $tenant?->id ?? ($this->currentTenantId() ?: 'global');
        $path = Storage::disk('public')->putFileAs("tenants/{$tenantFolder}/branding", $file, $filename);

        $this->set('favicon_url', $path, 'branding');

        return $path;
    }

    /**
     * Remove custom logo and restore default fallback.
     */
    public function removeLogo(): void
    {
        $oldLogo = $this->get('logo_url') ?: $this->get('isp_logo');
        if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
            Storage::disk('public')->delete($oldLogo);
        }

        $this->set('logo_url', '', 'branding');
        $this->set('isp_logo', '', 'branding');
    }

    /**
     * Remove custom favicon and restore default fallback.
     */
    public function removeFavicon(): void
    {
        $oldFavicon = $this->get('favicon_url');
        if ($oldFavicon && Storage::disk('public')->exists($oldFavicon)) {
            Storage::disk('public')->delete($oldFavicon);
        }

        $this->set('favicon_url', '', 'branding');
    }

    /**
     * Validate uploaded image file security.
     */
    protected function validateUploadedImage(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();

        // Reject dangerous/executable extensions or double extensions
        if (! in_array($extension, self::ALLOWED_IMAGE_EXTENSIONS, true)) {
            throw new \InvalidArgumentException("Invalid image file extension: {$extension}. Only png, jpg, jpeg, webp, svg, and ico are allowed.");
        }

        if (! in_array($mime, self::ALLOWED_IMAGE_MIMES, true)) {
            throw new \InvalidArgumentException("Invalid image MIME type: {$mime}.");
        }

        // Maximum 2MB (2048 KB)
        if ($file->getSize() > 2048 * 1024) {
            throw new \InvalidArgumentException('Uploaded image size exceeds maximum allowed limit of 2MB.');
        }

        // Prevent executable content / PHP tags in SVG or images
        $contents = file_get_contents($file->getRealPath());
        if ($contents !== false && preg_match('/<\?php|<\?=|eval\(|base64_decode\(/i', $contents)) {
            throw new \InvalidArgumentException('Malicious or executable content detected in image file.');
        }
    }

    /**
     * Resolve a public asset URL with graceful fallback for broken/missing files and cache invalidation.
     */
    public function resolveAssetUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        // If it's already a full HTTP(S) URL
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        // Check storage/app/public - return root-relative URL to avoid host/port mismatch
        if (Storage::disk('public')->exists($cleanPath)) {
            $fullStoragePath = storage_path('app/public/'.$cleanPath);
            $version = file_exists($fullStoragePath) ? filemtime($fullStoragePath) : null;

            return '/storage/'.$cleanPath.($version ? '?v='.$version : '');
        }

        // Check directly in public_path
        if (file_exists(public_path($cleanPath))) {
            $version = filemtime(public_path($cleanPath));

            return '/'.$cleanPath.($version ? '?v='.$version : '');
        }

        // File is missing from disk; gracefully return null for fallback
        return null;
    }

    /**
     * Get global platform-level setting (tenant_id IS NULL) with fallback.
     */
    public function getPlatformSetting(string $key, mixed $default = null): mixed
    {
        $val = Setting::withoutGlobalScopes()
            ->whereNull('tenant_id')
            ->where('key', $key)
            ->value('value');

        return $val !== null && $val !== '' ? $val : $default;
    }

    /**
     * Clear the cached settings.
     */
    public function clearCache(): void
    {
        $this->runtimeCache = [];
        $tenantId = $this->currentTenantId();
        Cache::forget("app_system_settings:tenant_{$tenantId}");
        Cache::forget($this->getCacheKey());
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Clear cache for a specific tenant.
     */
    public function clearTenantCache(int $tenantId): void
    {
        unset($this->runtimeCache[$tenantId]);
        Cache::forget("app_system_settings:tenant_{$tenantId}");
    }
}
