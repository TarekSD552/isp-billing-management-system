<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterProfileMapping extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'router_id',
        'routeros_profile',
        'package_id',
        'notes',
        'created_by',
    ];

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope query to find mapping by router and normalized profile name.
     */
    public function scopeForRouterAndProfile(Builder $query, int $routerId, string $profile): Builder
    {
        return $query->where('router_id', $routerId)
            ->whereRaw('LOWER(TRIM(routeros_profile)) = ?', [strtolower(trim($profile))]);
    }

    /**
     * Determine mapping status.
     * Returns: 'mapped', 'inactive_package', 'orphaned', 'unmapped'
     */
    public function getStatus(): string
    {
        if ($this->package_id === null || ! $this->package) {
            return 'orphaned';
        }

        if (! $this->package->is_active) {
            return 'inactive_package';
        }

        return 'mapped';
    }

    /**
     * Human readable status label.
     */
    public function getStatusLabel(): string
    {
        return match ($this->getStatus()) {
            'mapped' => 'Mapped',
            'inactive_package' => 'Mapped Package Inactive',
            'orphaned' => 'Mapping Requires Attention',
            default => 'Unmapped',
        };
    }

    /**
     * CSS badge class corresponding to status.
     */
    public function getStatusBadgeClass(): string
    {
        return match ($this->getStatus()) {
            'mapped' => 'badge-approved',
            'inactive_package' => 'badge-pending',
            'orphaned' => 'badge-rejected',
            default => 'badge-neutral',
        };
    }
}
