<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PlatformProfileController extends Controller
{
    /**
     * Display the Platform Owner profile view.
     */
    public function index(): View
    {
        $user = auth('platform')->user();

        return view('platform.profile.index', compact('user'));
    }

    /**
     * Update Platform Owner profile name and email.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth('platform')->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('platform_users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('platform_users', 'email')->ignore($user->id)],
        ]);

        $user->update($validated);

        return redirect()->route('platform.profile')->with('success', 'Platform profile details updated successfully.');
    }

    /**
     * Display the Platform Owner password security view.
     */
    public function security(): View
    {
        $user = auth('platform')->user();

        return view('platform.profile.security', compact('user'));
    }

    /**
     * Update Platform Owner password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = auth('platform')->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password:platform'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('platform.profile.security')->with('success', 'Platform password changed successfully.');
    }
}
