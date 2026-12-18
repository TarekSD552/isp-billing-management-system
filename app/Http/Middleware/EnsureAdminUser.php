<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminUser
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login')->with('error', 'Please sign in to access the management portal.');
        }

        $user = auth()->user();

        if ($user->status !== 'active') {
            auth()->logout();

            return redirect()->route('login')->with('error', 'Your account has been deactivated. Please contact the administrator.');
        }

        if (! ($user instanceof User) || ! method_exists($user, 'isAdmin') || ! $user->isAdmin()) {
            abort(403, 'Unauthorized access to ISP management console.');
        }

        if (method_exists($user, 'isStaff') && $user->isStaff() && ! $request->isMethodSafe()) {
            if (! $request->routeIs('admin.notifications.*')) {
                abort(403, 'Unauthorized. Staff role is strictly View Only and cannot perform state-changing operations.');
            }
        }

        return $next($request);
    }
}
