<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'name',
        'slug',
        'owner_name',
        'email',
        'phone',
        'address',
        'status',
        'logo_path',
        'favicon_path',
        'timezone',
        'currency',
        'plan',
        'subscription_price',
        'billing_interval',
        'subscription_starts_at',
        'subscription_expires_at',
        'trial_ends_at',
        'notes',
        'onboarding_completed_at',
        'onboarding_step',
    ];

    protected function casts(): array
    {
        return [
            'subscription_starts_at' => 'datetime',
            'subscription_expires_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'subscription_price' => 'decimal:2',
            'onboarding_completed_at' => 'datetime',
            'onboarding_step' => 'integer',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Tenant $tenant) {
            if (empty($tenant->uuid)) {
                $tenant->uuid = (string) Str::uuid();
            }
            if (empty($tenant->slug) && ! empty($tenant->name)) {
                $tenant->slug = Str::slug($tenant->name);
            }
            if (! array_key_exists('onboarding_step', $tenant->getAttributes()) && ! array_key_exists('onboarding_completed_at', $tenant->getAttributes())) {
                $tenant->onboarding_completed_at = now();
                $tenant->onboarding_step = 4;
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function routers(): HasMany
    {
        return $this->hasMany(Router::class);
    }

    public function olts(): HasMany
    {
        return $this->hasMany(Olt::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired';
    }

    public function activate(): void
    {
        $this->update(['status' => 'active']);
    }

    public function suspend(): void
    {
        $this->update(['status' => 'suspended']);
    }

    public function isOnboardingCompleted(): bool
    {
        return ! is_null($this->onboarding_completed_at);
    }

    public function markOnboardingCompleted(): void
    {
        $this->update([
            'onboarding_completed_at' => now(),
            'onboarding_step' => 4,
            'status' => $this->status === 'pending' ? 'active' : $this->status,
        ]);
    }

    public function owner(): ?User
    {
        return $this->users()
            ->whereIn('user_type', ['tenant_owner', 'isp_owner', 'super_admin'])
            ->first() ?? $this->users()->first();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->latest('id');
    }

    public function subscriptionHistories(): HasMany
    {
        return $this->hasMany(SubscriptionHistory::class)->latest('id');
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->latest('payment_date');
    }

    public function currentSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->whereIn('status', ['active', 'scheduled', 'expired', 'suspended'])
            ->latest('id')
            ->first();
    }

    public function isLifetime(): bool
    {
        $sub = $this->currentSubscription();
        if ($sub && $sub->isLifetime()) {
            return true;
        }

        return $this->plan === 'lifetime' || $this->billing_interval === 'lifetime';
    }

    public function hasValidSubscription(): bool
    {
        if ($this->isSuspended()) {
            return false;
        }

        $sub = $this->currentSubscription();

        if ($sub) {
            return $sub->isActive();
        }

        // Backward compatibility fallback
        if ($this->isLifetime()) {
            return true;
        }

        if ($this->subscription_expires_at) {
            return $this->subscription_expires_at->isFuture();
        }

        // Grandfathered active tenant fallback
        return $this->isActive();
    }

    public function subscriptionRemainingDays(): ?int
    {
        if ($this->isLifetime()) {
            return null;
        }

        $sub = $this->currentSubscription();
        if ($sub) {
            return $sub->remainingDays();
        }

        if ($this->subscription_expires_at) {
            return (int) max(0, ceil(now('Asia/Dhaka')->diffInDays($this->subscription_expires_at, false)));
        }

        return null;
    }
}
