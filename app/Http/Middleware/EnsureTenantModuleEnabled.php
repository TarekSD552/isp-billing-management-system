<?php

namespace App\Http\Middleware;

use App\Services\Tenancy\TenantControlService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantModuleEnabled
{
    public function __construct(
        protected TenantControlService $tenantControlService
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        // Platform plane is always unrestricted
        if ($request->is('platform*')) {
            return $next($request);
        }

        if (! $this->tenantControlService->isModuleEnabled($module)) {
            abort(403, "The '{$module}' module has been disabled for your ISP workspace by the SaaS Platform Administrator.");
        }

        return $next($request);
    }
}
