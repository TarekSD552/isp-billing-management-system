<?php

namespace App\Traits;

use App\Models\Tenant;
use App\Scopes\TenantScope;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    /**
     * Boot the BelongsToTenant trait for a model.
     */
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            // Platform Owner creating global platform records with null tenant_id
            if (auth('platform')->check() && is_null($model->tenant_id)) {
                return;
            }

            $context = app(TenantContext::class);

            if ($context->check()) {
                // In tenant context: ALWAYS enforce current tenant id, preventing spoofing
                $model->tenant_id = $context->id();
            } elseif (auth('web')->check() && (auth('web')->user()?->tenant_id ?? auth('web')->user()?->customer?->tenant_id)) {
                $model->tenant_id = auth('web')->user()->tenant_id ?? auth('web')->user()->customer?->tenant_id;
            } elseif (empty($model->tenant_id) && app()->runningInConsole()) {
                $model->tenant_id = Tenant::where('slug', 'rongdhonu')->value('id') ?? 1;
            }
        });
    }

    /**
     * Get the tenant that owns the model.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    /**
     * Scope a query to include all records without tenant isolation.
     */
    public function scopeWithoutTenant(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }

    /**
     * Scope a query to a specific tenant ID.
     */
    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)->where($this->qualifyColumn('tenant_id'), $tenantId);
    }

    /**
     * Retrieve the model for a bound route value with strict tenant isolation.
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $resolved = parent::resolveRouteBindingQuery($query, $value, $field);

        $context = app(TenantContext::class);
        $tenantId = $context->id() ?? (auth('web')->check() ? (auth('web')->user()?->tenant_id ?? auth('web')->user()?->customer?->tenant_id) : null);

        if ($tenantId && ! $context->isBypassed() && ! auth('platform')->check()) {
            $resolved->where($this->qualifyColumn('tenant_id'), $tenantId);
        }

        return $resolved;
    }
}
