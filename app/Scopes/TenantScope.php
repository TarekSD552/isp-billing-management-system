<?php

namespace App\Scopes;

use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Apply the tenant isolation scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenantContext = app(TenantContext::class);

        // 1. If tenant isolation is explicitly bypassed
        if ($tenantContext->isBypassed()) {
            return;
        }

        // 2. If Platform Owner is authenticated and actively making the request
        if (auth('platform')->check()) {
            return;
        }

        // 3. If a tenant context is active, scope queries to that tenant
        if ($tenantContext->check()) {
            $builder->where($model->qualifyColumn('tenant_id'), $tenantContext->id());

            return;
        }

        // 4. Secondary fallback: check authenticated web user with valid tenant_id
        if (auth('web')->check()) {
            $user = auth('web')->user();
            $tenantId = $user->tenant_id ?? $user->customer?->tenant_id;
            if ($tenantId) {
                $builder->where($model->qualifyColumn('tenant_id'), $tenantId);

                return;
            }
        }

        // 5. In protected ISP planes (/admin*, /customer*, /onboarding*), if request has no tenant context:
        // Strictly prevent returning or leaking other tenants' records!
        if (function_exists('request') && request() && (request()->is('admin*') || request()->is('customer*') || request()->is('onboarding*'))) {
            $builder->whereRaw('0 = 1');
        }
    }
}
