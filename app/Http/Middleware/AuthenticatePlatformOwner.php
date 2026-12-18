<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePlatformOwner
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('platform')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated platform access.'], 401);
            }

            return redirect()->route('platform.login')->with('error', 'Please authenticate with your Platform Owner credentials.');
        }

        $user = auth('platform')->user();

        if (! $user->isActive()) {
            auth('platform')->logout();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Platform account suspended.'], 403);
            }

            return redirect()->route('platform.login')->with('error', 'Your platform account has been suspended or deactivated.');
        }

        return $next($request);
    }
}
