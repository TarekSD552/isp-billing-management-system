@extends('layouts.onboarding', ['currentStep' => 3])

@section('title', 'Step 3: Optional Core Router (MikroTik)')

@section('content')
<div class="rd-card" style="background: var(--onboard-card); border: 1px solid var(--onboard-border); border-radius: 1rem; overflow: hidden;">
    <div style="padding: 1.5rem; border-bottom: 1px solid var(--onboard-border);">
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 700; color: #f8fafc; margin: 0 0 0.25rem 0;">
                    MikroTik Core Router Configuration
                </h2>
                <p style="font-size: 0.85rem; color: #94a3b8; margin: 0;">
                    Configure your primary MikroTik PPPoE/Bandwidth router now, or skip this step and add routers &amp; OLTs later.
                </p>
            </div>
            <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; padding: 0.25rem 0.75rem; border-radius: 9999px; background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3);">
                Optional Step
            </span>
        </div>
    </div>

    <div style="padding: 1.5rem;">
        @if($existingRouter)
            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 0.75rem; padding: 1.25rem; margin-bottom: 1.5rem;">
                <div style="font-weight: 700; color: #34d399; margin-bottom: 0.25rem;">
                    &check; Router Already Configured: {{ $existingRouter->name }}
                </div>
                <div style="font-size: 0.82rem; color: #cbd5e1;">
                    IP Address: <span class="font-mono text-cyan-400">{{ $existingRouter->ip_address }}</span> &bull; Port: <span class="font-mono">{{ $existingRouter->api_port }}</span> &bull; Status: {{ ucfirst($existingRouter->status) }}
                </div>
            </div>
        @endif

        <form action="{{ route('onboarding.step.3.save') }}" method="POST">
            @csrf

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                <!-- Router Name -->
                <div class="rd-form-group">
                    <label class="rd-label" for="name" style="color: #e2e8f0;">Router Name / Identifier</label>
                    <input type="text" name="name" id="name" class="rd-input" value="{{ old('name', 'Main Core Router') }}" placeholder="e.g. Core CCR-1036">
                </div>

                <!-- Router IP Address -->
                <div class="rd-form-group">
                    <label class="rd-label" for="ip_address" style="color: #e2e8f0;">IP Address (Public / VPN)</label>
                    <input type="text" name="ip_address" id="ip_address" class="rd-input font-mono" value="{{ old('ip_address') }}" placeholder="10.10.10.1 or 103.x.x.x">
                </div>

                <!-- API Port -->
                <div class="rd-form-group">
                    <label class="rd-label" for="api_port" style="color: #e2e8f0;">RouterOS API Port</label>
                    <input type="number" name="api_port" id="api_port" class="rd-input font-mono" value="{{ old('api_port', '8728') }}">
                </div>

                <!-- API Username -->
                <div class="rd-form-group">
                    <label class="rd-label" for="username" style="color: #e2e8f0;">Router API Username</label>
                    <input type="text" name="username" id="username" class="rd-input font-mono" value="{{ old('username', 'admin') }}">
                </div>

                <!-- API Password -->
                <div class="rd-form-group">
                    <label class="rd-label" for="password" style="color: #e2e8f0;">Router API Password</label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password" id="password" class="rd-input font-mono pw-toggle-input" placeholder="Router password">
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

                <!-- Use SSL -->
                <div class="rd-form-group" style="display: flex; align-items: flex-end; padding-bottom: 0.5rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; cursor: pointer; color: #f8fafc;">
                        <input type="checkbox" name="use_ssl" value="1" {{ old('use_ssl') ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: var(--primary);">
                        Enable API SSL (Port 8729)
                    </label>
                </div>

                <!-- Description -->
                <div class="rd-form-group" style="grid-column: 1 / -1;">
                    <label class="rd-label" for="description" style="color: #e2e8f0;">Router Description / Location Notes</label>
                    <input type="text" name="description" id="description" class="rd-input" value="{{ old('description') }}" placeholder="e.g. Central NOC Server Room">
                </div>
            </div>

            <div style="background: rgba(255, 255, 255, 0.03); border: 1px dashed rgba(255, 255, 255, 0.15); border-radius: 0.75rem; padding: 1rem 1.25rem; margin-top: 1.5rem;">
                <div style="font-size: 0.8rem; color: #94a3b8;">
                    <strong>Note:</strong> OLT (EPON/GPON) provisioning and ONT profiles can be registered at any time from your ISP dashboard after finishing onboarding.
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--onboard-border);">
                <a href="{{ route('onboarding.step.2') }}" class="rd-btn rd-btn-secondary">
                    &larr; Back to Payments
                </a>

                <div style="display: flex; gap: 1rem; align-items: center;">
                    <button type="submit" name="skip_step" value="1" class="rd-btn rd-btn-secondary" style="border-color: rgba(255, 255, 255, 0.2);">
                        Skip Router Setup for Now &rarr;
                    </button>
                    <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.75rem 2rem; font-weight: 600;">
                        Save Router &amp; Continue &rarr;
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
