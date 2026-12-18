<?php

namespace App\Http\Middleware;

use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantSubscriptionActive
{
    /**
     * Handle an incoming request and enforce tenant subscription validity.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Platform Owner plane is NEVER blocked by tenant subscription rules
        if ($request->is('platform*') || auth('platform')->check()) {
            return $next($request);
        }

        // 2. Allow authentication and session management routes
        if ($request->routeIs('login', 'logout', 'locale.*', 'password.*')) {
            return $next($request);
        }

        $tenantContext = app(TenantContext::class);
        $tenant = $tenantContext->get();

        if (! $tenant) {
            return $next($request);
        }

        // 3. Suspended Tenant Handling
        if ($tenant->isSuspended()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error' => 'tenant_suspended',
                    'message' => 'This ISP company account has been suspended by the platform administrator.',
                ], 403);
            }

            return response()->view('errors.tenant_suspended', [
                'tenant' => $tenant,
            ], 403);
        }

        // 4. Expired Subscription Handling
        if (! $tenant->hasValidSubscription()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error' => 'subscription_expired',
                    'message' => 'The subscription for this ISP management platform has expired.',
                ], 403);
            }

            // Customer Portal users receive polite subscriber-facing notice
            if ($request->is('customer*')) {
                return response()->view('customer.subscription_expired', [
                    'tenant' => $tenant,
                ], 403);
            }

            // ISP Owner / Admin / Staff receive professional expired notice
            return response()->view('admin.subscription_expired', [
                'tenant' => $tenant,
                'subscription' => $tenant->currentSubscription(),
            ], 403);
        }

        return $next($request);
    }
}
