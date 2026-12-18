@extends('layouts.app')

@section('title', 'Add Staff Member')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">Register Staff User</h1>
            <p class="rd-page-subtitle">Create a new administrative or staff account</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.staff.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back to Staff List</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 800px;">
    <div class="rd-card-body">
        <form action="{{ route('admin.staff.store') }}" method="POST">
            @csrf

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                <div class="rd-form-group">
                    <label class="rd-label" for="name">Full Name *</label>
                    <input type="text" name="name" id="name" class="rd-input" placeholder="e.g. Asif Mahmud" value="{{ old('name') }}" required>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="username">Username *</label>
                    <input type="text" name="username" id="username" class="rd-input" placeholder="e.g. asif_billing" value="{{ old('username') }}" required>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="email">Work Email (Optional)</label>
                    <input type="email" name="email" id="email" class="rd-input" placeholder="asif@rongdhonu.net" value="{{ old('email') }}">
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="phone">Phone Number</label>
                    <input type="text" name="phone" id="phone" class="rd-input" placeholder="017XXXXXXXX" value="{{ old('phone') }}">
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="password">Account Password *</label>
                    <div class="pw-toggle-wrap">
                        <input type="password"
                               name="password"
                               id="password"
                               class="rd-input pw-toggle-input"
                               autocomplete="new-password"
                               placeholder="Min. 6 characters"
                               required>
                        <button type="button"
                                class="pw-toggle-btn"
                                onclick="togglePw('password', this)"
                                aria-label="Show / hide password"
                                tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="user_type">Role Level *</label>
                    <select name="user_type" id="user_type" class="rd-select" required>
                        <option value="staff" {{ old('user_type') === 'staff' ? 'selected' : '' }}>Staff</option>
                        <option value="admin" {{ old('user_type') === 'admin' ? 'selected' : '' }}>Admin</option>
                        @if(auth()->user()->isSuperAdmin())
                        <option value="super_admin" {{ old('user_type') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                        @endif
                    </select>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="status">Account Status *</label>
                    <select name="status" id="status" class="rd-select" required>
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                </div>
            </div>

            <!-- Helpful Access Level Information Card -->
            <div style="margin-top: 1.25rem; padding: 1rem 1.1rem; border-radius: var(--radius-md); background: var(--bg-hover, rgba(255,255,255,0.03)); border: 1px solid var(--border-subtle); display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted);">
                <div style="font-weight: 600; color: var(--text-main); font-size: 0.82rem; display: flex; align-items: center; gap: 0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Access Level Guide
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem;">
                    <div>
                        <strong style="color: var(--text-main);">Super Admin:</strong> Full system access automatically. No permission selection required.
                    </div>
                    <div>
                        <strong style="color: var(--text-main);">Admin:</strong> Configurable permissions managed by Super Admin via Roles & Permissions.
                    </div>
                    <div>
                        <strong style="color: var(--text-main);">Staff:</strong> Strictly View Only across core operational modules. No modification rights.
                    </div>
                </div>
            </div>

            <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end;">
                <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.75rem 2rem;">
                    Register Staff Member
                </button>
            </div>
        </form>
    </div>
</div>
@endsection


