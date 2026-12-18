<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionHistory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'subscription_id',
        'action',
        'duration_type',
        'duration_value',
        'previous_expires_at',
        'new_expires_at',
        'amount',
        'performed_by',
        'notes',
        'created_at',
    ];

    protected $casts = [
        'previous_expires_at' => 'datetime',
        'new_expires_at' => 'datetime',
        'amount' => 'decimal:2',
        'duration_value' => 'integer',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'performed_by');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'performed_by');
    }

    public function getDurationAddedAttribute(): ?string
    {
        if ($this->duration_type === 'lifetime') {
            return 'Lifetime';
        }
        if (! $this->duration_value) {
            return null;
        }

        return $this->duration_value.' '.ucfirst($this->duration_type ?? 'months');
    }
}
