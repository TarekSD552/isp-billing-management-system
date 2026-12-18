<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Router extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'name',
        'ip_address',
        'api_port',
        'api_ssl_port',
        'remote_management_url',
        'use_ssl',
        'username',
        'password',
        'description',
        'area_id',
        'is_active',
        'status',
        'identity',
        'ros_version',
        'board_name',
        'cpu_load',
        'free_memory',
        'total_memory',
        'uptime',
        'last_checked_at',
        'last_connected_at',
        'last_error',
    ];

    /**
     * The attributes that should be hidden for serialization to prevent credential leaks.
     */
    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'api_port' => 'integer',
        'api_ssl_port' => 'integer',
        'use_ssl' => 'boolean',
        'is_active' => 'boolean',
        'cpu_load' => 'integer',
        'free_memory' => 'integer',
        'total_memory' => 'integer',
        'last_checked_at' => 'datetime',
        'last_connected_at' => 'datetime',
    ];

    /**
     * Mutator to encrypt router API password before saving.
     */
    public function setPasswordAttribute(?string $value): void
    {
        if (! empty($value)) {
            $this->attributes['password'] = Crypt::encryptString($value);
        }
    }

    /**
     * Accessor to safely decrypt router API password server-side.
     */
    public function getPasswordAttribute(?string $value): string
    {
        if (empty($value)) {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    /**
     * Backward-compatible alias.
     */
    public function getDecryptedPasswordAttribute(): string
    {
        return $this->password;
    }

    /**
     * Get effective port based on SSL setting.
     */
    public function getEffectivePortAttribute(): int
    {
        return $this->use_ssl ? ($this->api_ssl_port ?: 8729) : ($this->api_port ?: 8728);
    }

    /**
     * Get safe, validated remote management URL (WebFig/WinBox Web/HTTPS).
     * Strictly allows only http:// and https:// schemes.
     * Prevents dangerous protocols (javascript:, data:, file:) and strips any embedded credentials.
     */
    public function getSafeRemoteManagementUrlAttribute(): ?string
    {
        $url = trim($this->remote_management_url ?? '');

        if (empty($url)) {
            return null;
        }

        // Must parse correctly
        $parsed = parse_url($url);
        if (! $parsed || ! isset($parsed['scheme'])) {
            return null;
        }

        $scheme = strtolower($parsed['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        // Host must be present
        if (empty($parsed['host'])) {
            return null;
        }

        // Reconstruct URL without user:pass if any was accidentally included
        $safeUrl = $scheme.'://'.$parsed['host'];
        if (isset($parsed['port'])) {
            $safeUrl .= ':'.$parsed['port'];
        }
        if (isset($parsed['path'])) {
            $safeUrl .= $parsed['path'];
        }
        if (isset($parsed['query'])) {
            $safeUrl .= '?'.$parsed['query'];
        }
        if (isset($parsed['fragment'])) {
            $safeUrl .= '#'.$parsed['fragment'];
        }

        return $safeUrl;
    }

    /**
     * Determine whether router has a valid, safe remote management URL configured.
     */
    public function hasRemoteManagementUrl(): bool
    {
        return $this->safe_remote_management_url !== null;
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function trafficSnapshots(): HasMany
    {
        return $this->hasMany(RouterTrafficSnapshot::class);
    }

    public function profileMappings(): HasMany
    {
        return $this->hasMany(RouterProfileMapping::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOnline($query)
    {
        return $query->where('status', 'online');
    }

    public function isOnline(): bool
    {
        return $this->status === 'online';
    }
}
