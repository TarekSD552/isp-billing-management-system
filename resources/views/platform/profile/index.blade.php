@extends('layouts.platform')

@section('title', 'My Profile')
@section('page_title', 'My Profile')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem; max-width: 900px; margin: 0 auto;">
    <!-- Welcome Header Banner -->
    <div class="rd-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.08), rgba(6, 182, 212, 0.06)); border-color: rgba(99, 102, 241, 0.25);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner">Platform Super Owner</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Master Control Plane Account</span>
                </div>
                <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0; letter-spacing: -0.01em;">
                    My Profile
                </h1>
                <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0;">
                    Manage your Platform Owner administrator profile credentials and contact email.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <a href="{{ route('platform.profile.security') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>Security / Password &rarr;</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Account Details Card -->
    <div class="rd-card" id="profile">
        <div class="rd-card-header" style="display: flex; align-items: center; gap: 0.75rem; padding: 1.15rem 1.4rem;">
            <div style="width: 36px; height: 36px; border-radius: var(--radius-md); background: rgba(99, 102, 241, 0.15); color: var(--primary-light); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
            <div>
                <h2 class="rd-card-title" style="font-size: 1.05rem; margin: 0;">Account Details</h2>
                <span style="font-size: 0.72rem; color: var(--text-dim);">Profile identity &amp; unified login credentials</span>
            </div>
        </div>

        <div class="rd-card-body" style="padding: 1.5rem;">
            <form action="{{ route('platform.profile.update') }}" method="POST" style="display: flex; flex-direction: column; gap: 1.25rem; margin: 0;">
                @csrf
                @method('PUT')

                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label for="name" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                        Display Name <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" name="name" id="name" required value="{{ old('name', $user->name) }}"
                           class="rd-input @error('name') is-invalid @enderror"
                           placeholder="e.g. Platform Super Owner">
                    @error('name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label for="username" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                        Username <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" name="username" id="username" required value="{{ old('username', $user->username) }}"
                           class="rd-input @error('username') is-invalid @enderror"
                           placeholder="e.g. RongdhonuSaas">
                    <span style="display: block; font-size: 0.72rem; color: var(--text-dim); margin-top: 0.35rem;">
                        Used to authenticate into the platform via the unified <code>/login</code> portal.
                    </span>
                    @error('username')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="rd-form-group" style="margin-bottom: 0;">
                    <label for="email" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                        Email (Optional)
                    </label>
                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}"
                           class="rd-input @error('email') is-invalid @enderror"
                           placeholder="e.g. owner@platform.rongdhonu.net">
                    <span style="display: block; font-size: 0.72rem; color: var(--text-dim); margin-top: 0.35rem;">
                        Primary contact email for SaaS platform notifications and alerts.
                    </span>
                    @error('email')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div style="padding-top: 0.5rem; display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                    <button type="submit" class="rd-btn rd-btn-primary" style="font-size: 0.85rem; padding: 0.65rem 1.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Save Profile Details</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
