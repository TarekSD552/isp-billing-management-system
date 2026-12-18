<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterTrafficSnapshot extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'router_id',
        'interface_name',
        'rx_bps',
        'tx_bps',
        'rx_bytes',
        'tx_bytes',
        'active_pppoe',
        'active_hotspot',
        'recorded_at',
    ];

    protected $casts = [
        'rx_bps' => 'integer',
        'tx_bps' => 'integer',
        'rx_bytes' => 'integer',
        'tx_bytes' => 'integer',
        'active_pppoe' => 'integer',
        'active_hotspot' => 'integer',
        'recorded_at' => 'datetime',
    ];

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
