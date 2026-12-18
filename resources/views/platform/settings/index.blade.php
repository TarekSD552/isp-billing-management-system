@extends('layouts.platform')

@section('title', 'Platform Settings & Infrastructure')
@section('page_title', 'Platform Settings')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Header Card -->
    <div class="rd-card" style="border-color: rgba(99, 102, 241, 0.3); background: rgba(99, 102, 241, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0;">
                    SaaS Platform Master Settings
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    Global SaaS identity &bull; Isolated from individual tenant ISP branding &bull; System runtime parameters
                </p>
            </div>
            <span class="platform-badge-owner">Global Scope</span>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
        <!-- Left: Editable Global Platform Settings Form -->
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    </svg>
                    <span>Platform Configuration & Defaults</span>
                </div>
            </div>
            <form action="{{ route('platform.settings.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="rd-card-body" style="display: flex; flex-direction: column; gap: 1.15rem; padding: 1.5rem;">
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.35rem; display: block;">Platform Brand Name *</label>
                        <input type="text" name="platform_name" class="rd-input" value="{{ old('platform_name', $platformInfo['platform_name']) }}" required placeholder="e.g. Rongdhonu SaaS Core">
                        <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.2rem; display: block;">Displayed on the Platform Owner control plane and system notifications.</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div>
                            <label class="rd-label" style="font-weight: 700; margin-bottom: 0.35rem; display: block;">Support Contact Email *</label>
                            <input type="email" name="support_email" class="rd-input" value="{{ old('support_email', $platformInfo['support_email']) }}" required placeholder="support@domain.local">
                        </div>
                        <div>
                            <label class="rd-label" style="font-weight: 700; margin-bottom: 0.35rem; display: block;">Support Contact Phone</label>
                            <input type="text" name="support_phone" class="rd-input" value="{{ old('support_phone', $platformInfo['support_phone']) }}" placeholder="+880 1700-000000">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div>
                            <label class="rd-label" style="font-weight: 700; margin-bottom: 0.35rem; display: block;">Default Currency Code *</label>
                            <input type="text" name="default_currency" class="rd-input" value="{{ old('default_currency', $platformInfo['default_currency']) }}" required placeholder="BDT">
                        </div>
                        <div>
                            <label class="rd-label" style="font-weight: 700; margin-bottom: 0.35rem; display: block;">Default Timezone *</label>
                            <select name="default_timezone" class="rd-input" required>
                                <option value="Asia/Dhaka" {{ $platformInfo['default_timezone'] === 'Asia/Dhaka' ? 'selected' : '' }}>Asia/Dhaka (GMT+6)</option>
                                <option value="UTC" {{ $platformInfo['default_timezone'] === 'UTC' ? 'selected' : '' }}>UTC</option>
                            </select>
                        </div>
                    </div>

                    <div style="padding: 0.85rem; border-radius: var(--radius-md); background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.2); font-size: 0.78rem; color: #10b981;">
                        <strong>Branding Isolation Guarantee:</strong> Updating global platform settings will never override individual ISP logos, favicons, contact details, or localized billing settings.
                    </div>
                </div>
                <div class="rd-card-footer" style="padding: 1rem 1.5rem; display: flex; justify-content: flex-end;">
                    <button type="submit" class="rd-btn rd-btn-primary">
                        Save Platform Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Right: Runtime & Infrastructure Status -->
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #10b981;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                    </svg>
                    <span>Runtime Environment & Architecture</span>
                </div>
            </div>
            <div class="rd-card-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
                <div style="display: flex; justify-content: space-between; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle); font-size: 0.85rem;">
                    <span style="color: var(--text-dim);">Platform Core Version:</span>
                    <strong style="color: var(--primary-light);">{{ $platformInfo['platform_version'] }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle); font-size: 0.85rem;">
                    <span style="color: var(--text-dim);">Laravel Framework:</span>
                    <strong style="color: var(--text-main);">v{{ $platformInfo['laravel_version'] }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle); font-size: 0.85rem;">
                    <span style="color: var(--text-dim);">PHP Runtime Engine:</span>
                    <strong style="color: var(--text-main);">v{{ $platformInfo['php_version'] }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle); font-size: 0.85rem;">
                    <span style="color: var(--text-dim);">Database Driver:</span>
                    <strong style="color: var(--text-main); font-family: monospace;">{{ $platformInfo['database_driver'] }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle); font-size: 0.85rem;">
                    <span style="color: var(--text-dim);">Active Provisioned ISPs:</span>
                    <strong style="color: #10b981;">{{ $platformInfo['total_tenants'] }} tenants</strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                    <span style="color: var(--text-dim);">Platform Guard:</span>
                    <strong style="color: var(--primary-light); font-family: monospace;">platform (Session Guard)</strong>
                </div>

                <div style="margin-top: 0.5rem; padding: 0.85rem; border-radius: var(--radius-md); background: rgba(99, 102, 241, 0.08); border: 1px solid rgba(99, 102, 241, 0.2); font-size: 0.78rem; color: var(--text-muted);">
                    <div style="font-weight: 700; color: var(--primary-light); margin-bottom: 0.25rem;">SaaS Tenancy Architecture</div>
                    Phase 1–5 active: Tenant Data Isolation, Commercial Custom-Month Subscriptions, Tenant Provisioning & Onboarding, Master Control Plane.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
