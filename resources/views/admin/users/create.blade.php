@extends('layouts.app')

@section('title', __('navigation.admin') . ' - ' . __('navigation.add_user'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(14, 165, 233, 0.2), rgba(2, 132, 199, 0.35)); border-color: rgba(14, 165, 233, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #0284c7;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.admin') }} — {{ __('navigation.add_user') }}</h1>
            <p class="page-desc">Create a new administrative user or staff member with explicit role assignment and credentials.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.users.index') }}" class="rd-btn rd-btn-secondary">
            Back to Users
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 680px; margin: 0 auto;">
    <form action="{{ route('admin.users.store') }}" method="POST">
        @csrf

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem;">
            <div>
                <label class="rd-label">Full Name *</label>
                <input type="text" name="name" class="rd-form-control" required value="{{ old('name') }}" placeholder="e.g. Tanvir Ahmed">
                @error('name') <span style="color: var(--danger); font-size: 0.8rem;">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="rd-label">Username *</label>
                <input type="text" name="username" class="rd-form-control" required value="{{ old('username') }}" placeholder="e.g. tanvir.noc">
                @error('username') <span style="color: var(--danger); font-size: 0.8rem;">{{ $message }}</span> @enderror
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem;">
            <div>
                <label class="rd-label">Email Address (Optional)</label>
                <input type="email" name="email" class="rd-form-control" value="{{ old('email') }}" placeholder="tanvir@isp.net">
                @error('email') <span style="color: var(--danger); font-size: 0.8rem;">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="rd-label">Phone Number</label>
                <input type="text" name="phone" class="rd-form-control" value="{{ old('phone') }}" placeholder="e.g. 01700000000">
                @error('phone') <span style="color: var(--danger); font-size: 0.8rem;">{{ $message }}</span> @enderror
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem;">
            <div>
                <label class="rd-label">Assign Role *</label>
                <select name="role_id" class="rd-form-control" required>
                    <option value="">Select Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                @error('role_id') <span style="color: var(--danger); font-size: 0.8rem;">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="rd-label">Account Status *</label>
                <select name="status" class="rd-form-control" required>
                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status') <span style="color: var(--danger); font-size: 0.8rem;">{{ $message }}</span> @enderror
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.75rem;">
            <div>
                <label class="rd-label">Password *</label>
                <div class="pw-toggle-wrap">
                    <input type="password" name="password" id="password" class="rd-form-control pw-toggle-input" required placeholder="Minimum 6 characters">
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
                @error('password') <span style="color: var(--danger); font-size: 0.8rem;">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="rd-label">Confirm Password *</label>
                <div class="pw-toggle-wrap">
                    <input type="password" name="password_confirmation" id="password_confirmation" class="rd-form-control pw-toggle-input" required placeholder="Re-type password">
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
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.users.index') }}" class="rd-btn rd-btn-secondary">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Create User</button>
        </div>
    </form>
</div>
@endsection
