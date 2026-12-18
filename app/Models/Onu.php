<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Onu extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'name',
        'serial_number',
        'onu_index',
        'mac_address',
        'olt_id',
        'olt_pon_port_id',
        'pon_port_name',
        'customer_id',
        'area_id',
        'brand',
        'model',
        'rx_power',
        'tx_power',
        'temperature',
        'voltage',
        'distance_meters',
        'status',
        'last_seen_at',
        'uptime',
        'firmware_version',
        'notes',
    ];

    protected $casts = [
        'onu_index' => 'integer',
        'rx_power' => 'decimal:2',
        'tx_power' => 'decimal:2',
        'temperature' => 'decimal:2',
        'voltage' => 'decimal:2',
        'distance_meters' => 'integer',
        'last_seen_at' => 'datetime',
    ];

    /**
     * Get human-readable formatted fiber distance.
     */
    public function getFormattedDistanceAttribute(): string
    {
        if ($this->distance_meters === null) {
            return 'No Data';
        }

        if ($this->distance_meters >= 1000) {
            return number_format($this->distance_meters / 1000, 2).' km';
        }

        return $this->distance_meters.' m';
    }

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function ponPort(): BelongsTo
    {
        return $this->belongsTo(OltPonPort::class, 'olt_pon_port_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Optical signal status determination based on Rx Power dBm.
     * Ideal: -15 to -24 dBm. Warning: -25 to -27 dBm. Critical: < -27 dBm or > -10 dBm.
     */
    public function getSignalQualityAttribute(): string
    {
        if ($this->rx_power === null) {
            return 'No Data';
        }

        $rx = (float) $this->rx_power;
        if ($rx >= -24.0 && $rx <= -15.0) {
            return 'Excellent';
        }

        if ($rx > -27.0 && $rx < -24.0) {
            return 'Good';
        }

        if ($rx <= -27.0 && $rx >= -30.0) {
            return 'Warning';
        }

        return 'Critical';
    }
}
