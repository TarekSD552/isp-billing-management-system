<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'name',
        'speed_mbps',
        'upload_speed_mbps',
        'price',
        'mikrotik_profile',
        'billing_type',
        'validity_days',
        'description',
        'is_active',
    ];

    protected $casts = [
        'speed_mbps' => 'integer',
        'upload_speed_mbps' => 'integer',
        'price' => 'decimal:2',
        'validity_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * Alias speed attribute to speed_mbps for convenience and backward compatibility.
     */
    public function getSpeedAttribute(): ?int
    {
        return $this->speed_mbps;
    }
}
