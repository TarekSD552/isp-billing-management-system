<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'duration_type',
        'duration_value',
        'price',
        'currency',
        'description',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'duration_value' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (SubscriptionPlan $plan) {
            if (empty($plan->slug) && ! empty($plan->name)) {
                $plan->slug = Str::slug($plan->name);
            }
        });
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isLifetime(): bool
    {
        $type = strtolower((string) $this->duration_type);
        if ($type === 'lifetime') {
            return true;
        }

        if (empty($this->duration_value) && ! in_array($type, ['month', 'months', 'year', 'years', 'day', 'days'], true)) {
            return true;
        }

        return false;
    }

    public function formattedDuration(): string
    {
        if ($this->isLifetime()) {
            return 'Lifetime';
        }

        $type = strtolower((string) $this->duration_type);
        $val = max(1, (int) $this->duration_value);

        if (in_array($type, ['year', 'years'], true)) {
            return $val === 1 ? '1 Year' : "{$val} Years";
        }

        if (in_array($type, ['day', 'days'], true)) {
            return $val === 1 ? '1 Day' : "{$val} Days";
        }

        return $val === 1 ? '1 Month' : "{$val} Months";
    }
}
