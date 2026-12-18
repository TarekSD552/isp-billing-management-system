<?php

namespace App\Services\Tenancy;

use App\Models\Tenant;

class TenantContext
{
    protected ?Tenant $tenant = null;

    protected bool $bypassed = false;

    /**
     * Set the current active tenant context.
     */
    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    /**
     * Get the active tenant instance.
     */
    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    /**
     * Get the ID of the current tenant, or null.
     */
    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    /**
     * Check if a tenant context is currently resolved.
     */
    public function check(): bool
    {
        return ! is_null($this->tenant);
    }

    /**
     * Clear the tenant context.
     */
    public function clear(): void
    {
        $this->tenant = null;
    }

    /**
     * Check if tenant scoping is currently explicitly bypassed.
     */
    public function isBypassed(): bool
    {
        return $this->bypassed;
    }

    /**
     * Execute a callback under a specific tenant context, restoring previous context afterwards.
     */
    public function runInTenantContext(Tenant|int $tenant, callable $callback): mixed
    {
        $previousTenant = $this->tenant;
        $previousBypassed = $this->bypassed;

        $targetTenant = is_int($tenant) ? Tenant::find($tenant) : $tenant;

        try {
            $this->bypassed = false;
            $this->set($targetTenant);

            return $callback($targetTenant);
        } finally {
            $this->tenant = $previousTenant;
            $this->bypassed = $previousBypassed;
        }
    }

    /**
     * Execute a callback bypassing tenant isolation, restoring previous state afterwards.
     */
    public function bypass(callable $callback): mixed
    {
        $previousBypassed = $this->bypassed;

        try {
            $this->bypassed = true;

            return $callback();
        } finally {
            $this->bypassed = $previousBypassed;
        }
    }
}
