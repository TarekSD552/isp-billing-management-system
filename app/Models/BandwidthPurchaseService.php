<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BandwidthPurchaseService extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'bandwidth_provider_id',
        'service_name',
        'capacity_mbps',
        'monthly_cost',
        'billing_cycle',
        'delivery_pop_id',
        'status',
        'notes',
    ];

    protected $casts = [
        'capacity_mbps' => 'integer',
        'monthly_cost' => 'decimal:2',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(BandwidthProvider::class, 'bandwidth_provider_id');
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class, 'delivery_pop_id');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(BandwidthPurchaseBill::class);
    }
}
