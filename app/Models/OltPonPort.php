<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OltPonPort extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'olt_id',
        'port_name',
        'port_index',
        'status',
        'max_onus',
        'description',
    ];

    protected $casts = [
        'port_index' => 'integer',
        'max_onus' => 'integer',
    ];

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function onus(): HasMany
    {
        return $this->hasMany(Onu::class);
    }
}
