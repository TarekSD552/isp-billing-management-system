<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    /**
     * Resolve and bind the current tenant context for incoming requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenantContext = app(TenantContext::class);

        // Platform plane does not belong to any tenant
        if ($request->is('platform*')) {
            return $next($request);
        }

        // 1. If an ISP user or customer is authenticated via web guard:
        // ALWAYS resolve tenant strictly from the authenticated database user.
        // Never allow browser-supplied headers or session manipulation to override this context.
        $user = $request->user('web') ?? auth('web')->user();
        if ($user) {
            $tenantId = $user->tenant_id ?? $user->customer?->tenant_id;
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
                if ($tenant) {
                    $tenantContext->set($tenant);
                    $request->session()?->put('tenant_id', $tenant->id);

                    return $next($request);
                }
            }

            // If the authenticated user has no valid tenant, do NOT leak default tenant
            return $next($request);
        }

        // 2. Testing / Automated Feature Test Environment Support
        // Only accept explicit headers in automated testing or platform-authorized plane
        if (app()->environment('testing') || auth('platform')->check()) {
            $headerTenantId = $request->header('X-Tenant-ID') ?: $request->session()?->get('tenant_id');
            if ($headerTenantId) {
                $tenant = Tenant::find($headerTenantId);
                if ($tenant) {
                    $tenantContext->set($tenant);

                    return $next($request);
                }
            }

            $headerTenantSlug = $request->header('X-Tenant-Slug') ?: $request->session()?->get('tenant_slug');
            if ($headerTenantSlug) {
                $tenant = Tenant::where('slug', $headerTenantSlug)->first();
                if ($tenant) {
                    $tenantContext->set($tenant);

                    return $next($request);
                }
            }
        }

        // 3. Subdomain identification (future subdomain readiness)
        $host = $request->getHost();
        $parts = explode('.', $host);
        if (count($parts) >= 2) {
            $subdomain = strtolower($parts[0]);
            if (! in_array($subdomain, ['www', 'platform', 'localhost', '127', 'admin', 'api'])) {
                $tenant = Tenant::where('slug', $subdomain)->first();
                if ($tenant) {
                    $tenantContext->set($tenant);

                    return $next($request);
                }
            }
        }

        // 4. Default Fallback: ONLY for public unauthenticated guest landing pages (e.g. /, /login).
        // NEVER fall back to Rongdhonu.net for protected management or customer portal routes (/admin*, /customer*, /api*)!
        if (! $tenantContext->check()) {
            $isProtectedArea = $request->is('admin*') || $request->is('customer*') || $request->is('onboarding*');
            if (! $isProtectedArea) {
                $defaultTenant = Tenant::where('slug', 'rongdhonu')->first() ?? Tenant::first();
                if ($defaultTenant) {
                    $tenantContext->set($defaultTenant);
                }
            }
        }

        return $next($request);
    }
}
