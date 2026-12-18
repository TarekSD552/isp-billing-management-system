<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingCompleted
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Platform plane is independent of tenant onboarding
        if ($request->is('platform*')) {
            return $next($request);
        }

        // Onboarding routes, login, logout, and assets are exempt
        if ($request->is('onboarding*') || $request->is('logout') || $request->is('login*') || $request->is('up')) {
            return $next($request);
        }

        $user = auth('web')->user();
        if ($user && $user->isAdmin()) {
            $tenant = $user->tenant;
            if ($tenant && ! $tenant->isOnboardingCompleted()) {
                return redirect()->route('onboarding.index');
            }
        }

        return $next($request);
    }
}
