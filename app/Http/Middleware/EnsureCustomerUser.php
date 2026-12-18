<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerUser
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login')->with('error', 'Please sign in to access your subscriber portal.');
        }

        $user = auth()->user();

        if ($user->status !== 'active') {
            auth()->logout();

            return redirect()->route('login')->with('error', 'Your subscriber account is currently suspended.');
        }

        if (! $user->isCustomer()) {
            abort(403, 'Unauthorized access to customer self-service portal.');
        }

        return $next($request);
    }
}
