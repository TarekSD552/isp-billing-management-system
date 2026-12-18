@extends('layouts.app')

@section('title', 'Register New OLT')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Register OLT</h1>
            <p class="page-desc" style="margin-bottom: 0;">Connect and provision a new Optical Line Terminal hardware device</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.olt.index') }}" class="rd-btn rd-btn-outline" id="back-olt-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to OLTs</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 900px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            OLT Hardware & Management Configuration
        </h2>
    </div>

    <form action="{{ route('admin.olt.store') }}" method="POST">
        @csrf
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">OLT Device Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="name" class="rd-input" placeholder="e.g. Core-OLT-Dhanmondi" value="{{ old('name') }}" required>
                    @error('name')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Vendor / Driver <span style="color: var(--danger);">*</span></label>
                    <select name="vendor" class="rd-select" required>
                        @foreach($vendors as $v)
                            <option value="{{ $v }}" {{ old('vendor') === $v ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                    @error('vendor')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Hardware Model</label>
                    <input type="text" name="model" class="rd-input" placeholder="e.g. V1600D4-DP / MA5608T" value="{{ old('model') }}">
                </div>

                <div>
                    <label class="rd-label">IP Address / Hostname <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="ip_address" class="rd-input" placeholder="e.g. 192.168.10.1" value="{{ old('ip_address') }}" required>
                    @error('ip_address')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Primary Management Protocol <span style="color: var(--danger);">*</span></label>
                    <select name="protocol" class="rd-select" required>
                        @foreach($protocols as $val => $label)
                            <option value="{{ $val }}" {{ old('protocol', 'snmp') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Total PON Ports</label>
                    <input type="number" name="total_pons" class="rd-input" min="1" max="64" value="{{ old('total_pons', 8) }}">
                    <span style="font-size: 0.75rem; color: var(--text-dim);">Default PON ports will be created automatically.</span>
                </div>

                <div>
                    <label class="rd-label">Coverage Area</label>
                    <select name="area_id" class="rd-select">
                        <option value="">Unassigned</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Physical Location / Pop Rack</label>
                    <input type="text" name="location" class="rd-input" placeholder="e.g. Pop Server Room Rack 2" value="{{ old('location') }}">
                </div>
            </div>

            <!-- Credentials Section -->
            <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--border-subtle);">
                <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--cyan-fiber); margin-bottom: 1rem;">
                    SNMP & Secure Management Credentials
                </h3>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                    All credentials and SNMP community strings are encrypted in database storage using AES-256 and never exposed publicly.
                </p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                    <div>
                        <label class="rd-label">SNMP Community String</label>
                        <div class="pw-toggle-wrap">
                            <input type="password" name="snmp_community" id="snmp_community" class="rd-input pw-toggle-input" placeholder="e.g. public / private" value="{{ old('snmp_community') }}">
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
                        <label class="rd-label">SNMP Port</label>
                        <input type="number" name="snmp_port" class="rd-input" value="{{ old('snmp_port', 161) }}">
                    </div>

                    <div>
                        <label class="rd-label">SNMP Version</label>
                        <select name="snmp_version" class="rd-select">
                            <option value="v2c" {{ old('snmp_version') === 'v2c' ? 'selected' : '' }}>v2c (Recommended)</option>
                            <option value="v1" {{ old('snmp_version') === 'v1' ? 'selected' : '' }}>v1</option>
                            <option value="v3" {{ old('snmp_version') === 'v3' ? 'selected' : '' }}>v3</option>
                        </select>
                    </div>

                    <div>
                        <label class="rd-label">Management CLI/API Username</label>
                        <input type="text" name="username" class="rd-input" placeholder="e.g. admin" value="{{ old('username') }}">
                    </div>

                    <div>
                        <label class="rd-label">Management CLI/API Password</label>
                        <div class="pw-toggle-wrap">
                            <input type="password" name="password" id="password" class="rd-input pw-toggle-input" placeholder="Hardware password">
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
                        <label class="rd-label">Management Port</label>
                        <input type="number" name="management_port" class="rd-input" value="{{ old('management_port', 23) }}">
                    </div>
                </div>
            </div>

            <div style="margin-top: 1.5rem;">
                <label class="rd-label">Notes & Operational Details</label>
                <textarea name="description" class="rd-textarea" rows="2" placeholder="Uplink details, SFP modules, splitters...">{{ old('description') }}</textarea>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" name="is_active" id="isActive" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                <label for="isActive" style="font-size: 0.9rem; color: var(--text-main); font-weight: 500; cursor: pointer;">
                    Enable this OLT unit for polling and customer provisioning
                </label>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.olt.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Save and Initialize OLT</button>
        </div>
    </form>
</div>
@endsection
