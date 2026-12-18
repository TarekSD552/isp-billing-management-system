<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerUsageRecord extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'router_id',
        'pppoe_username',
        'interface_name',
        'recorded_at',
        'raw_rx_bytes',
        'raw_tx_bytes',
        'download_delta',
        'upload_delta',
        'session_uptime',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'raw_rx_bytes' => 'integer',
        'raw_tx_bytes' => 'integer',
        'download_delta' => 'integer',
        'upload_delta' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
