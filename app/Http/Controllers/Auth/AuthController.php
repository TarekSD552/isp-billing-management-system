<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\UnifiedAccountResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected UnifiedAccountResolver $resolver
    ) {}

    /**
     * Show the unified authentication view.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('platform')->check()) {
            return redirect()->route('platform.dashboard');
        }

        if (Auth::guard('web')->check()) {
            return $this->redirectBasedOnRole(Auth::guard('web')->user());
        }

        return view('auth.login');
    }

    /**
     * Process authentication request for all system user types.
     */
    public function login(Request $request): RedirectResponse
    {
        $login = trim((string) ($request->input('login') ?? $request->input('username', '')));
        $password = (string) $request->input('password', '');
        $remember = $request->boolean('remember');

        if ($login === '' || $password === '') {
            throw ValidationException::withMessages([
                'login' => ['Invalid username or password.'],
            ]);
        }

        $resolved = $this->resolver->resolve($login, $password);

        if (! $resolved) {
            throw ValidationException::withMessages([
                'login' => ['Invalid username or password.'],
            ]);
        }

        // 1. Platform Super Owner Authentication Flow
        if ($resolved->isPlatform()) {
            $platformUser = $resolved->getPlatformUser();

            if (! $platformUser || ! $platformUser->isActive()) {
                throw ValidationException::withMessages([
                    'login' => ['Your platform owner account is inactive or suspended.'],
                ]);
            }

            Auth::guard('web')->logout();
            Auth::guard('platform')->login($platformUser, $remember);

            $request->session()->regenerate();
            $request->session()->forget('tenant_id');

            $platformUser->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            // Clear any non-platform intended URLs
            $intended = session()->get('url.intended');
            if ($intended && (! str_contains($intended, '/platform') || str_contains($intended, '/platform/login'))) {
                session()->forget('url.intended');
            }

            return redirect()->intended(route('platform.dashboard'))
                ->with('success', "Welcome back, {$platformUser->name}. Signed into SaaS Platform Core.");
        }

        // 2. Tenant ISP User Authentication Flow (Super Admin, Admin, Staff, Customer)
        $user = $resolved->getWebUser();

        if (! $user || $user->status !== 'active') {
            throw ValidationException::withMessages([
                'login' => ['Your account is inactive or suspended. Please contact ISP support.'],
            ]);
        }

        Auth::guard('platform')->logout();
        auth()->shouldUse('web');
        Auth::guard('web')->login($user, $remember);

        $request->session()->regenerate();

        // Ensure session tenant binding is initialized
        $resolvedTenantId = $resolved->tenantId ?? $user->tenant_id ?? $user->customer?->tenant_id;
        if ($resolvedTenantId) {
            $request->session()->put('tenant_id', $resolvedTenantId);
        }

        // Update login stats
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Audit log
        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'user_login',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'new_values' => [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'account_type' => $user->user_type,
                'portal_type' => $user->isCustomer() ? 'customer' : 'admin',
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
            'tenant_id' => $resolvedTenantId,
        ]);

        return $this->redirectBasedOnRole($user)->with('success', 'Welcome back, '.$user->name.'!');
    }

    /**
     * Terminate the authenticated session across all guards.
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        if ($user) {
            AuditLog::create([
                'user_id' => $user->id,
                'event' => 'user_logout',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
                'tenant_id' => $user->tenant_id,
            ]);
        }

        Auth::guard('web')->logout();
        Auth::guard('platform')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'You have been safely signed out.');
    }

    /**
     * Redirect authenticated user to their respective dashboard.
     */
    protected function redirectBasedOnRole(User $user): RedirectResponse
    {
        if ($user->isCustomer()) {
            return redirect()->route('customer.dashboard');
        }

        if ($user->isAdmin() && $user->tenant && ! $user->tenant->isOnboardingCompleted()) {
            return redirect()->route('onboarding.index');
        }

        return redirect()->route('admin.dashboard');
    }
}
