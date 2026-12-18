@extends('layouts.app')

@section('title', 'Edit Technician ' . $technician->name)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Edit Technician</h1>
            <p class="page-desc" style="margin-bottom: 0;">Modify staff profile and duty status for {{ $technician->name }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.technicians.show', $technician) }}" class="rd-btn rd-btn-outline" id="back-technician-profile-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Profile</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 800px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
            </svg>
            Edit Profile: {{ $technician->name }}
        </h2>
    </div>

    @php
        $profile = $technician->technicianProfile;
    @endphp

    <form action="{{ route('admin.technicians.update', $technician) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Full Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="name" class="rd-input" value="{{ old('name', $technician->name) }}" required>
                </div>

                <div>
                    <label class="rd-label">Mobile Number <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="phone" class="rd-input" value="{{ old('phone', $technician->phone) }}" required>
                </div>

                <div>
                    <label class="rd-label">Username <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="username" class="rd-input" value="{{ old('username', $technician->username) }}" required>
                    @error('username')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Email Address (Optional)</label>
                    <input type="email" name="email" class="rd-input" value="{{ old('email', $technician->email) }}">
                    @error('email')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Reset Password (Leave blank to keep current)</label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password" id="password" class="rd-input pw-toggle-input" placeholder="••••••••">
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

                <div>
                    <label class="rd-label">Service Area</label>
                    <select name="area_id" class="rd-select">
                        <option value="">All Areas / Floating</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id', $profile?->area_id) == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Duty Status <span style="color: var(--danger);">*</span></label>
                    <select name="status" class="rd-select" required>
                        <option value="on_duty" {{ old('status', $profile?->status) === 'on_duty' ? 'selected' : '' }}>On Duty (Active)</option>
                        <option value="off_duty" {{ old('status', $profile?->status) === 'off_duty' ? 'selected' : '' }}>Off Duty</option>
                        <option value="active" {{ old('status', $profile?->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $profile?->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Address</label>
                <input type="text" name="address" class="rd-input" value="{{ old('address', $profile?->address) }}">
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Notes</label>
                <textarea name="notes" class="rd-textarea" rows="2">{{ old('notes', $profile?->notes) }}</textarea>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.technicians.show', $technician) }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Update Profile</button>
        </div>
    </form>
</div>
@endsection
