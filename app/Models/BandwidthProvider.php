<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BandwidthProvider extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'provider_code',
        'contact_person',
        'phone',
        'email',
        'address',
        'upstream_type',
        'status',
        'notes',
    ];

    public function services(): HasMany
    {
        return $this->hasMany(BandwidthPurchaseService::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(BandwidthPurchaseBill::class);
    }
}
