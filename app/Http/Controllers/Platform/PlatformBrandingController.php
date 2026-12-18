<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlatformBrandingController extends Controller
{
    /**
     * Allowed image extensions and MIME types.
     */
    protected const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'svg', 'ico'];

    protected const ALLOWED_MIMES = [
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
     * Display the Platform Branding configuration page.
     */
    public function index(): View
    {
        $settings = Setting::withoutGlobalScopes()
            ->whereNull('tenant_id')
            ->whereIn('key', [
                'platform_name',
                'platform_app_name',
                'platform_subtitle',
                'platform_login_title',
                'platform_login_subtitle',
                'platform_logo_path',
                'platform_favicon_path',
            ])
            ->pluck('value', 'key')
            ->toArray();

        $branding = [
            'platform_name' => platform_name(),
            'platform_subtitle' => platform_subtitle(),
            'platform_login_title' => $settings['platform_login_title'] ?? 'Platform Owner Portal',
            'platform_login_subtitle' => $settings['platform_login_subtitle'] ?? 'Unified SaaS Administration',
            'platform_logo_path' => $settings['platform_logo_path'] ?? null,
            'platform_favicon_path' => $settings['platform_favicon_path'] ?? null,
            'logo_url' => platform_logo_url(),
            'favicon_url' => ! empty($settings['platform_favicon_path']) ? platform_favicon_url() : null,
        ];

        return view('platform.branding.index', compact('branding'));
    }

    /**
     * Update platform branding attributes and upload new assets.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'platform_name' => ['nullable', 'string', 'max:100'],
            'platform_app_name' => ['nullable', 'string', 'max:100'],
            'platform_subtitle' => ['nullable', 'string', 'max:150'],
            'platform_login_title' => ['nullable', 'string', 'max:100'],
            'platform_login_subtitle' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'file', 'max:2048', function ($attr, $value, $fail) {
                if ($value instanceof UploadedFile) {
                    $this->validateSafeImage($value, $fail);
                }
            }],
            'favicon' => ['nullable', 'file', 'max:1024', function ($attr, $value, $fail) {
                if ($value instanceof UploadedFile) {
                    $this->validateSafeImage($value, $fail);
                }
            }],
        ]);

        $platformName = $request->input('platform_name') ?: ($request->input('platform_app_name') ?: 'Rongdhonu SaaS Master');

        $updates = [
            'platform_name' => $platformName,
            'platform_app_name' => $platformName,
            'platform_subtitle' => $request->input('platform_subtitle', ''),
            'platform_login_title' => $request->input('platform_login_title', ''),
            'platform_login_subtitle' => $request->input('platform_login_subtitle', ''),
        ];

        if ($request->hasFile('logo')) {
            $logoFile = $request->file('logo');
            $this->deleteOldAsset('platform_logo_path');
            $extension = strtolower($logoFile->getClientOriginalExtension());
            $filename = 'platform_logo_'.Str::random(24).'.'.$extension;
            $path = Storage::disk('public')->putFileAs('platform/branding', $logoFile, $filename);
            $updates['platform_logo_path'] = $path;
        }

        if ($request->hasFile('favicon')) {
            $favFile = $request->file('favicon');
            $this->deleteOldAsset('platform_favicon_path');
            $extension = strtolower($favFile->getClientOriginalExtension());
            $filename = 'platform_favicon_'.Str::random(24).'.'.$extension;
            $path = Storage::disk('public')->putFileAs('platform/branding', $favFile, $filename);
            $updates['platform_favicon_path'] = $path;
        }

        foreach ($updates as $key => $val) {
            Setting::withoutGlobalScopes()->updateOrCreate(
                ['tenant_id' => null, 'key' => $key],
                ['value' => $val, 'group' => 'platform_branding']
            );
        }

        AuditLog::create([
            'user_id' => auth('platform')->id(),
            'event' => 'platform_branding_updated',
            'auditable_type' => Setting::class,
            'auditable_id' => null,
            'new_values' => [
                'platform_name' => $updates['platform_name'],
                'has_custom_logo' => isset($updates['platform_logo_path']),
                'has_custom_favicon' => isset($updates['platform_favicon_path']),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'tenant_id' => null,
        ]);

        Cache::flush();

        return redirect()->route('platform.branding')->with('success', 'Global SaaS Master branding updated successfully.');
    }

    /**
     * Remove custom logo and restore default.
     */
    public function destroyLogo(Request $request): RedirectResponse
    {
        $this->deleteOldAsset('platform_logo_path');

        Setting::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => null, 'key' => 'platform_logo_path'],
            ['value' => null, 'group' => 'platform_branding']
        );

        Cache::flush();

        return redirect()->route('platform.branding')->with('success', 'Custom platform logo removed. Default branding restored.');
    }

    /**
     * Remove custom favicon and restore default.
     */
    public function destroyFavicon(Request $request): RedirectResponse
    {
        $this->deleteOldAsset('platform_favicon_path');

        Setting::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => null, 'key' => 'platform_favicon_path'],
            ['value' => null, 'group' => 'platform_branding']
        );

        Cache::flush();

        return redirect()->route('platform.branding')->with('success', 'Custom platform favicon removed. Default branding restored.');
    }

    /**
     * Reset all platform branding to system defaults.
     */
    public function resetDefaults(Request $request): RedirectResponse
    {
        $this->deleteOldAsset('platform_logo_path');
        $this->deleteOldAsset('platform_favicon_path');

        $defaults = [
            'platform_name' => 'Rongdhonu SaaS Master',
            'platform_app_name' => 'Rongdhonu SaaS Master',
            'platform_subtitle' => 'Multi-Tenant ISP Control Plane',
            'platform_login_title' => 'Platform Owner Portal',
            'platform_login_subtitle' => 'Unified SaaS Administration',
            'platform_logo_path' => null,
            'platform_favicon_path' => null,
        ];

        foreach ($defaults as $k => $v) {
            Setting::withoutGlobalScopes()->updateOrCreate(
                ['tenant_id' => null, 'key' => $k],
                ['value' => $v, 'group' => 'platform_branding']
            );
        }

        AuditLog::create([
            'user_id' => auth('platform')->id(),
            'event' => 'platform_branding_reset',
            'auditable_type' => Setting::class,
            'auditable_id' => null,
            'new_values' => ['action' => 'restored_defaults'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'tenant_id' => null,
        ]);

        Cache::flush();

        return redirect()->route('platform.branding')->with('success', 'Platform branding restored to factory defaults.');
    }

    /**
     * Strictly validate uploaded image file against tampering and executable payloads.
     */
    protected function validateSafeImage(UploadedFile $file, callable $fail): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $fail('The uploaded file must have a valid image extension: '.implode(', ', self::ALLOWED_EXTENSIONS));

            return;
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            $fail('The uploaded file has an invalid MIME type ['.$mime.'].');

            return;
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            $fail('Unable to read uploaded file.');

            return;
        }

        $content = file_get_contents($realPath);

        // General executable and PHP script check
        if (preg_match('/<\?php|<\?=|eval\(|base64_decode\(|<script/i', $content)) {
            $fail('The uploaded image contains suspicious or executable content.');

            return;
        }

        // Deep SVG security sanitization / validation
        if ($extension === 'svg' || str_contains($mime, 'svg')) {
            $svgThreats = [
                '/<script/i',
                '/javascript\s*:/i',
                '/data\s*:\s*text\/html/i',
                '/\bon\w+\s*=/i', // Event handlers like onload=, onerror=, onclick=
                '/<!ENTITY/i',    // XXE entity
                '/<!DOCTYPE/i',   // DTD / XXE
                '/<foreignObject/i',
                '/<embed/i',
                '/<object/i',
                '/<iframe/i',
            ];

            foreach ($svgThreats as $threatPattern) {
                if (preg_match($threatPattern, $content)) {
                    $fail('The uploaded SVG contains unsafe elements, event handlers, or scripts. Please upload a sanitized SVG or a PNG/WebP image.');

                    return;
                }
            }
        } elseif (! in_array($extension, ['ico'], true)) {
            // Validate raster image structure
            $imageInfo = @getimagesize($realPath);
            if ($imageInfo === false) {
                $fail('The uploaded file is not a valid or readable image.');

                return;
            }
        }
    }

    /**
     * Delete existing storage file safely.
     */
    protected function deleteOldAsset(string $settingKey): void
    {
        $oldPath = Setting::withoutGlobalScopes()
            ->whereNull('tenant_id')
            ->where('key', $settingKey)
            ->value('value');

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }
    }
}
