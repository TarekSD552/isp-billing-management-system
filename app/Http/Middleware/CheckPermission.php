<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $permissions = explode('|', $permission);
        $hasAny = false;
        foreach ($permissions as $perm) {
            if (auth()->user()->hasPermission(trim($perm))) {
                $hasAny = true;
                break;
            }
        }

        if (! $hasAny) {
            abort(403, "You do not have the required permission [{$permission}] to perform this action.");
        }

        return $next($request);
    }
}
