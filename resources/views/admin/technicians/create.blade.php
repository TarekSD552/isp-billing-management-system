@extends('layouts.app')

@section('title', 'Onboard Field Technician')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Add Field Technician</h1>
            <p class="page-desc" style="margin-bottom: 0;">Create staff credentials with technician privileges and assigned service zones</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.technicians.index') }}" class="rd-btn rd-btn-outline" id="back-technicians-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Technicians</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 800px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z" />
            </svg>
            Technician Profile & Access Account
        </h2>
    </div>

    <form action="{{ route('admin.technicians.store') }}" method="POST">
        @csrf
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Full Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="name" class="rd-input" placeholder="e.g. Rafiqul Islam" value="{{ old('name') }}" required>
                    @error('name')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Mobile Number <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="phone" class="rd-input" placeholder="e.g. 01712345678" value="{{ old('phone') }}" required>
                    @error('phone')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Username <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="username" class="rd-input" placeholder="e.g. rafiq_tech" value="{{ old('username') }}" required>
                    @error('username')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Email Address (Optional)</label>
                    <input type="email" name="email" class="rd-input" placeholder="e.g. rafiq@isp.net" value="{{ old('email') }}">
                    @error('email')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Initial Password <span style="color: var(--danger);">*</span></label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password" id="password" class="rd-input pw-toggle-input" placeholder="At least 6 characters" required>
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
                    @error('password')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Primary Service Area</label>
                    <select name="area_id" class="rd-select">
                        <option value="">Floating / All Areas</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Duty Status <span style="color: var(--danger);">*</span></label>
                    <select name="status" class="rd-select" required>
                        <option value="on_duty" {{ old('status', 'on_duty') === 'on_duty' ? 'selected' : '' }}>On Duty (Active)</option>
                        <option value="off_duty" {{ old('status') === 'off_duty' ? 'selected' : '' }}>Off Duty</option>
                        <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Residential Address / Base Location</label>
                <input type="text" name="address" class="rd-input" placeholder="e.g. Road 4, Sector 7, Uttara, Dhaka" value="{{ old('address') }}">
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Internal Staff Notes</label>
                <textarea name="notes" class="rd-textarea" rows="2" placeholder="Skill specialization: Fiber splicing, MikroTik config, rooftop cabling...">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.technicians.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Create Technician Account</button>
        </div>
    </form>
</div>
@endsection
