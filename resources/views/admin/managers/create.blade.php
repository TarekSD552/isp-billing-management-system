@extends('layouts.app')

@section('title', __('navigation.add_manager'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div>
            <h1 class="page-title">{{ __('navigation.add_manager') }}</h1>
            <p class="page-desc">Create a new branch manager or operations account with an optional initial wallet balance.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.managers.index') }}" class="rd-btn rd-btn-outline">
            &larr; Back to Managers
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 750px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">Manager Details</h2>
    </div>
    <div class="rd-card-body">
        <form action="{{ route('admin.managers.store') }}" method="POST">
            @csrf

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                <div class="rd-form-group">
                    <label class="rd-form-label">Full Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="name" class="rd-form-input @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                    @error('name') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Username <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="username" class="rd-form-input @error('username') is-invalid @enderror" value="{{ old('username') }}" placeholder="e.g. manager_dhanmondi" required>
                    @error('username') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Email Address (Optional)</label>
                    <input type="email" name="email" class="rd-form-input @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="manager@rongdhonu.net">
                    @error('email') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Mobile Phone Number <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="phone" class="rd-form-input @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required>
                    @error('phone') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Password <span style="color: var(--danger);">*</span></label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password" id="password" class="rd-form-input pw-toggle-input @error('password') is-invalid @enderror" required>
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
                    @error('password') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Manager Role Type <span style="color: var(--danger);">*</span></label>
                    <select name="user_type" class="rd-form-select @error('user_type') is-invalid @enderror" required>
                        <option value="manager" {{ old('user_type') == 'manager' ? 'selected' : '' }}>Manager</option>
                        <option value="branch_manager" {{ old('user_type') == 'branch_manager' ? 'selected' : '' }}>Branch Manager</option>
                        <option value="admin" {{ old('user_type') == 'admin' ? 'selected' : '' }}>Administrator</option>
                        <option value="staff" {{ old('user_type') == 'staff' ? 'selected' : '' }}>Staff</option>
                    </select>
                    @error('user_type') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Initial Wallet Balance ({{ currency_symbol() }})</label>
                    <input type="number" step="0.01" name="initial_balance" class="rd-form-input @error('initial_balance') is-invalid @enderror" value="{{ old('initial_balance', 0.00) }}">
                    @error('initial_balance') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="rd-form-group" style="margin-top: 1rem;">
                <label class="rd-form-label">Assigned RBAC Roles</label>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    @foreach($roles as $role)
                        <label style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.88rem; cursor: pointer;">
                            <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" {{ in_array($role->id, old('role_ids', [])) ? 'checked' : '' }}>
                            <span>{{ $role->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div style="margin-top: 1.5rem; display: flex; gap: 0.75rem; justify-content: flex-end;">
                <a href="{{ route('admin.managers.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
                <button type="submit" class="rd-btn rd-btn-primary">Create Manager</button>
            </div>
        </form>
    </div>
</div>
@endsection
