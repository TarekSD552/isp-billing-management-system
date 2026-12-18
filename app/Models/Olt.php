<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Crypt;

class Olt extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'name',
        'vendor',
        'model',
        'ip_address',
        'management_port',
        'protocol',
        'snmp_community',
        'snmp_port',
        'snmp_version',
        'username',
        'password',
        'area_id',
        'location',
        'description',
        'is_active',
        'status',
        'total_pons',
        'last_checked_at',
        'last_synced_at',
        'last_error',
    ];

    protected $hidden = [
        'password',
        'snmp_community',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'total_pons' => 'integer',
        'management_port' => 'integer',
        'snmp_port' => 'integer',
        'last_checked_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function setPasswordAttribute(?string $value): void
    {
        $this->attributes['password'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getDecryptedPasswordAttribute(): string
    {
        if (empty($this->attributes['password'])) {
            return '';
        }

        try {
            return Crypt::decryptString($this->attributes['password']);
        } catch (\Throwable) {
            return '';
        }
    }

    public function setSnmpCommunityAttribute(?string $value): void
    {
        $this->attributes['snmp_community'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getDecryptedSnmpCommunityAttribute(): string
    {
        if (empty($this->attributes['snmp_community'])) {
            return 'public';
        }

        try {
            return Crypt::decryptString($this->attributes['snmp_community']);
        } catch (\Throwable) {
            return 'public';
        }
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function ponPorts(): HasMany
    {
        return $this->hasMany(OltPonPort::class)->orderBy('port_index');
    }

    public function onus(): HasMany
    {
        return $this->hasMany(Onu::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function pops(): HasMany
    {
        return $this->hasMany(Pop::class);
    }

    public function pop(): HasOne
    {
        return $this->hasOne(Pop::class);
    }

    public function getOnlineOnusCountAttribute(): int
    {
        return $this->onus()->where('status', 'online')->count();
    }

    public function getOfflineOnusCountAttribute(): int
    {
        return $this->onus()->where('status', 'offline')->count();
    }
}
