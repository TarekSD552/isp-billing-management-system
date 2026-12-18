@extends('layouts.onboarding', ['currentStep' => 1])

@section('title', 'Step 1: ISP Profile & Branding')

@section('content')
<div class="rd-card" style="background: var(--onboard-card); border: 1px solid var(--onboard-border); border-radius: 1rem; overflow: hidden;">
    <div style="padding: 1.5rem; border-bottom: 1px solid var(--onboard-border);">
        <h2 style="font-size: 1.25rem; font-weight: 700; color: #f8fafc; margin: 0 0 0.25rem 0;">
            Configure Your ISP Profile &amp; Brand Identity
        </h2>
        <p style="font-size: 0.85rem; color: #94a3b8; margin: 0;">
            Customize your company name, custom logo, favicon, and customer-facing contact details.
        </p>
    </div>

    <div style="padding: 1.5rem;">
        <form action="{{ route('onboarding.step.1.save') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                <!-- ISP / Company Name -->
                <div class="rd-form-group">
                    <label class="rd-label" for="isp_name" style="color: #e2e8f0;">Official ISP Brand Name <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="isp_name" id="isp_name" class="rd-input" value="{{ old('isp_name', $settings['isp_name'] ?? $tenant->name) }}" required placeholder="e.g. Apex Broadband Network">
                </div>

                <!-- Tagline -->
                <div class="rd-form-group">
                    <label class="rd-label" for="tagline" style="color: #e2e8f0;">Brand Tagline / Slogan</label>
                    <input type="text" name="tagline" id="tagline" class="rd-input" value="{{ old('tagline', $settings['tagline'] ?? 'High Speed Optical Fiber Internet') }}" placeholder="e.g. Ultra-Fast Reliable Connectivity">
                </div>

                <!-- Support Email -->
                <div class="rd-form-group">
                    <label class="rd-label" for="email" style="color: #e2e8f0;">Official Support Email <span style="color: #ef4444;">*</span></label>
                    <input type="email" name="email" id="email" class="rd-input" value="{{ old('email', $settings['email'] ?? $tenant->email) }}" required placeholder="support@myisp.net">
                </div>

                <!-- Helpline Phone -->
                <div class="rd-form-group">
                    <label class="rd-label" for="phone" style="color: #e2e8f0;">Helpline / Support Phone <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="phone" id="phone" class="rd-input" value="{{ old('phone', $settings['phone'] ?? $tenant->phone) }}" required placeholder="+880 1700-000000">
                </div>

                <!-- Alternate Support Phone -->
                <div class="rd-form-group">
                    <label class="rd-label" for="support_phone" style="color: #e2e8f0;">Emergency Hotline</label>
                    <input type="text" name="support_phone" id="support_phone" class="rd-input" value="{{ old('support_phone', $settings['support_phone'] ?? '') }}" placeholder="+880 1800-000000">
                </div>

                <!-- Website -->
                <div class="rd-form-group">
                    <label class="rd-label" for="website" style="color: #e2e8f0;">Official Website URL</label>
                    <input type="url" name="website" id="website" class="rd-input" value="{{ old('website', $settings['website'] ?? '') }}" placeholder="https://myisp.net">
                </div>

                <!-- Office Address -->
                <div class="rd-form-group" style="grid-column: 1 / -1;">
                    <label class="rd-label" for="address" style="color: #e2e8f0;">Central Office Address</label>
                    <textarea name="address" id="address" class="rd-input" rows="2" placeholder="House, Road, Area, City...">{{ old('address', $settings['address'] ?? $tenant->address) }}</textarea>
                </div>

                <!-- Custom Logo Upload -->
                <div class="rd-form-group">
                    <label class="rd-label" for="logo" style="color: #e2e8f0;">Custom ISP Logo</label>
                    <input type="file" name="logo" id="logo" class="rd-input" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                    <span style="font-size: 0.72rem; color: #94a3b8; margin-top: 0.25rem; display: block;">Recommended format: Transparent PNG, SVG, or WEBP (Max: 2MB).</span>
                    @if(isp_logo())
                        <div style="margin-top: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="font-size: 0.75rem; color: #94a3b8;">Current Logo:</span>
                            <img src="{{ isp_logo() }}" alt="Current Logo" style="max-height: 28px; border-radius: 4px; background: rgba(255,255,255,0.05); padding: 2px;">
                        </div>
                    @endif
                </div>

                <!-- Custom Favicon Upload -->
                <div class="rd-form-group">
                    <label class="rd-label" for="favicon" style="color: #e2e8f0;">Custom Browser Favicon</label>
                    <input type="file" name="favicon" id="favicon" class="rd-input" accept="image/png,image/x-icon,image/svg+xml,image/vnd.microsoft.icon">
                    <span style="font-size: 0.72rem; color: #94a3b8; margin-top: 0.25rem; display: block;">Square ICO or PNG (32x32 or 64x64, Max: 2MB).</span>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--onboard-border);">
                <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.75rem 2rem; font-weight: 600;">
                    Save Profile &amp; Continue to Payments &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
