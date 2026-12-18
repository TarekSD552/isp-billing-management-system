@extends('layouts.platform')

@section('title', 'Security / Password')
@section('page_title', 'Security / Password')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem; max-width: 900px; margin: 0 auto;">
    <!-- Welcome Header Banner -->
    <div class="rd-card" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.08), rgba(99, 102, 241, 0.06)); border-color: rgba(245, 158, 11, 0.25);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner">Credentials Protection</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Password Security Management</span>
                </div>
                <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0; letter-spacing: -0.01em;">
                    Security / Password
                </h1>
                <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0;">
                    Update your Platform Owner account authentication password securely.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <a href="{{ route('platform.profile') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <span>&larr; Back to My Profile</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Password Security Card -->
    <div class="rd-card" id="security">
        <div class="rd-card-header" style="display: flex; align-items: center; gap: 0.75rem; padding: 1.15rem 1.4rem;">
            <div style="width: 36px; height: 36px; border-radius: var(--radius-md); background: rgba(245, 158, 11, 0.15); color: #f59e0b; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <div>
                <h2 class="rd-card-title" style="font-size: 1.05rem; margin: 0;">Update Password</h2>
                <span style="font-size: 0.72rem; color: var(--text-dim);">Authenticate with your existing password and choose a new secure password</span>
            </div>
        </div>

        <div class="rd-card-body" style="padding: 1.5rem;">
            <form action="{{ route('platform.profile.password') }}" method="POST" style="display: flex; flex-direction: column; gap: 1.25rem; margin: 0;">
                @csrf
                @method('PUT')

                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label for="current_password" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                        Current Password <span style="color: #ef4444;">*</span>
                    </label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="current_password" id="current_password" required
                               class="rd-input pw-toggle-input @error('current_password') is-invalid @enderror"
                               placeholder="Enter your current password">
                        <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show password" title="Show password" tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                    @error('current_password')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label for="password" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                        New Password <span style="color: #ef4444;">*</span>
                    </label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password" id="password" required
                               class="rd-input pw-toggle-input @error('password') is-invalid @enderror"
                               placeholder="Minimum 8 characters">
                        <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show password" title="Show password" tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                    <span style="display: block; font-size: 0.72rem; color: var(--text-dim); margin-top: 0.35rem;">
                        Password must be at least 8 characters. Use a strong combination of letters, numbers, and symbols.
                    </span>
                    @error('password')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label for="password_confirmation" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                        Confirm New Password <span style="color: #ef4444;">*</span>
                    </label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password_confirmation" id="password_confirmation" required
                               class="rd-input pw-toggle-input"
                               placeholder="Re-enter your new password">
                        <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show password" title="Show password" tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div style="padding-top: 0.5rem; display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                    <button type="submit" class="rd-btn rd-btn-primary" style="font-size: 0.85rem; padding: 0.65rem 1.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Change Password</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
