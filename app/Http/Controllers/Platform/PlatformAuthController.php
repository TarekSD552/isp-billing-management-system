<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PlatformAuthController extends Controller
{
    /**
     * Show the platform owner sign in view.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (auth('platform')->check()) {
            return redirect()->route('platform.dashboard');
        }

        return view('platform.auth.login');
    }

    /**
     * Authenticate platform owner credentials.
     */
    public function login(Request $request): RedirectResponse
    {
        $loginInput = trim((string) ($request->input('username') ?? $request->input('login', '')));
        $password = (string) $request->input('password', '');
        $remember = $request->boolean('remember');

        if ($loginInput === '' || $password === '') {
            return back()
                ->withInput($request->only('username', 'login', 'remember'))
                ->withErrors([
                    'username' => 'Invalid username or password.',
                    'login' => 'Invalid username or password.',
                ]);
        }

        // Look up platform user (case-insensitive by username or email)
        $lowerLogin = strtolower($loginInput);
        $platformUser = PlatformUser::where('username', $loginInput)
            ->orWhereRaw('LOWER(username) = ?', [$lowerLogin])
            ->orWhere('email', $loginInput)
            ->orWhereRaw('LOWER(email) = ?', [$lowerLogin])
            ->first();

        if ($platformUser && Hash::check($password, $platformUser->password)) {
            if (! $platformUser->isActive()) {
                return back()
                    ->withInput($request->only('username', 'login', 'remember'))
                    ->withErrors([
                        'username' => 'Your platform owner account is inactive or suspended.',
                        'login' => 'Your platform owner account is inactive or suspended.',
                    ]);
            }

            auth('platform')->login($platformUser, $remember);

            $platformUser->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            $request->session()->regenerate();

            // Clear any stale non-platform or login bounce intended URLs
            $intended = session()->get('url.intended');
            if ($intended && (! str_contains($intended, '/platform') || str_contains($intended, '/platform/login'))) {
                session()->forget('url.intended');
            }

            return redirect()->intended(route('platform.dashboard'))
                ->with('success', "Welcome back, {$platformUser->name}. Signed into SaaS Platform Core.");
        }

        return back()
            ->withInput($request->only('username', 'login', 'remember'))
            ->withErrors([
                'username' => 'Invalid username or password.',
                'login' => 'Invalid username or password.',
            ]);
    }

    /**
     * Log out of platform guard.
     */
    public function logout(Request $request): RedirectResponse
    {
        auth('platform')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login')
            ->with('success', 'You have been signed out of the Platform Owner portal.');
    }

    /**
     * Transition back from SaaS Master to Rongdhonu.net ISP Admin.
     * Invalidate both guards to guarantee that the Rongdhonu.net login page appears.
     */
    public function backToIsp(Request $request): RedirectResponse
    {
        auth('web')->logout();
        auth('platform')->logout();

        return redirect()->route('login')
            ->with('info', __('navigation.isp_login_notice') ?: 'Please sign in with your Rongdhonu.net ISP credentials.');
    }
}
