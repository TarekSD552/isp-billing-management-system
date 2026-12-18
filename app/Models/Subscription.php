<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'plan_name',
        'status',
        'duration_type',
        'duration_value',
        'starts_at',
        'expires_at',
        'amount',
        'currency',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'amount' => 'decimal:2',
        'duration_value' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SubscriptionHistory::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->latest('payment_date');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(SubscriptionPayment::class)->latestOfMany();
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(SubscriptionReminder::class)->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'created_by');
    }

    /**
     * Calculate proper calendar date expiry without month overflow.
     */
    public static function calculateExpiry(Carbon|string $startDate, string $durationType, ?int $durationValue): ?Carbon
    {
        if ($durationType === 'lifetime') {
            return null;
        }

        $start = is_string($startDate) ? Carbon::parse($startDate, 'Asia/Dhaka') : $startDate->copy()->timezone('Asia/Dhaka');
        $durationValue = max(1, (int) $durationValue);

        if ($durationType === 'years') {
            return $start->addYearsNoOverflow($durationValue);
        }

        // Default: calendar months
        return $start->addMonthsNoOverflow($durationValue);
    }

    public function isLifetime(): bool
    {
        return $this->duration_type === 'lifetime' || is_null($this->expires_at);
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->isLifetime()) {
            return true;
        }

        return $this->expires_at && $this->expires_at->isFuture();
    }

    public function isExpired(): bool
    {
        if ($this->isLifetime()) {
            return false;
        }

        return $this->status === 'expired' || ($this->expires_at && $this->expires_at->isPast());
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled' || ($this->starts_at && $this->starts_at->isFuture());
    }

    /**
     * Calculate remaining days until expiration.
     * Returns null for Lifetime access.
     */
    public function remainingDays(): ?int
    {
        if ($this->isLifetime()) {
            return null;
        }

        if (! $this->expires_at || $this->expires_at->isPast()) {
            return 0;
        }

        return (int) ceil(now('Asia/Dhaka')->diffInDays($this->expires_at, false));
    }

    public function formattedDuration(): string
    {
        if ($this->isLifetime()) {
            return 'Lifetime';
        }

        if ($this->duration_type === 'years') {
            return $this->duration_value === 1 ? '1 Year' : "{$this->duration_value} Years";
        }

        return $this->duration_value === 1 ? '1 Month' : "{$this->duration_value} Months";
    }
}
