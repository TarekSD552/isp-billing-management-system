@extends('layouts.guest')

@section('title', 'Login')

@section('content')
{{-- Orbital Network Space Backdrop --}}
<div class="auth-scenic-backdrop" aria-hidden="true">
    <div class="scenic-ambient-glow"></div>
    <svg class="auth-scenic-svg" viewBox="0 0 1920 1080" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
        <defs>
            {{-- Deep space gradient --}}
            <radialGradient id="spaceGrad" cx="50%" cy="50%" r="70%">
                <stop offset="0%"   stop-color="#0f1f4a"/>
                <stop offset="45%"  stop-color="#060d20"/>
                <stop offset="100%" stop-color="#020610"/>
            </radialGradient>

            {{-- Indigo ring gradient --}}
            <linearGradient id="ringGradIndigo" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%"   stop-color="#6366F1" stop-opacity="0.5"/>
                <stop offset="50%"  stop-color="#4F46E5" stop-opacity="0.3"/>
                <stop offset="100%" stop-color="#6366F1" stop-opacity="0.1"/>
            </linearGradient>

            {{-- Cyan ring gradient --}}
            <linearGradient id="ringGradCyan" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%"   stop-color="#06B6D4" stop-opacity="0.4"/>
                <stop offset="100%" stop-color="#0284C7" stop-opacity="0.15"/>
            </linearGradient>

            {{-- Fiber data-stream gradients --}}
            <linearGradient id="fiberGrad1" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%"   stop-color="#06B6D4" stop-opacity="0"/>
                <stop offset="30%"  stop-color="#06B6D4" stop-opacity="0.7"/>
                <stop offset="70%"  stop-color="#6366F1" stop-opacity="0.7"/>
                <stop offset="100%" stop-color="#6366F1" stop-opacity="0"/>
            </linearGradient>
            <linearGradient id="fiberGrad2" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%"   stop-color="#38BDF8" stop-opacity="0"/>
                <stop offset="40%"  stop-color="#38BDF8" stop-opacity="0.5"/>
                <stop offset="100%" stop-color="#38BDF8" stop-opacity="0"/>
            </linearGradient>

            {{-- Radial node glows --}}
            <radialGradient id="nodeGlowIndigo" cx="50%" cy="50%" r="50%">
                <stop offset="0%"   stop-color="#818CF8" stop-opacity="1"/>
                <stop offset="100%" stop-color="#6366F1" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="nodeGlowCyan" cx="50%" cy="50%" r="50%">
                <stop offset="0%"   stop-color="#67E8F9" stop-opacity="1"/>
                <stop offset="100%" stop-color="#06B6D4" stop-opacity="0"/>
            </radialGradient>

            {{-- Central core glow --}}
            <radialGradient id="coreGlow" cx="50%" cy="50%" r="50%">
                <stop offset="0%"   stop-color="#6366F1" stop-opacity="0.25"/>
                <stop offset="50%"  stop-color="#06B6D4" stop-opacity="0.12"/>
                <stop offset="100%" stop-color="#6366F1" stop-opacity="0"/>
            </radialGradient>

            {{-- Clip path for rings (avoid overflow) --}}
            <clipPath id="ringClip">
                <rect width="1920" height="1080"/>
            </clipPath>
        </defs>

        {{-- Space base --}}
        <rect width="1920" height="1080" fill="url(#spaceGrad)"/>

        {{-- Star field (subtle dots) --}}
        <g fill="#FFFFFF" opacity="0.5">
            <circle cx="145"  cy="88"  r="1"/>
            <circle cx="380"  cy="152" r="1.2"/>
            <circle cx="620"  cy="55"  r="0.8"/>
            <circle cx="890"  cy="130" r="1"/>
            <circle cx="1050" cy="68"  r="1.2"/>
            <circle cx="1280" cy="112" r="0.8"/>
            <circle cx="1520" cy="48"  r="1"/>
            <circle cx="1760" cy="138" r="1.2"/>
            <circle cx="72"   cy="230" r="0.9"/>
            <circle cx="310"  cy="310" r="1"/>
            <circle cx="540"  cy="255" r="0.7"/>
            <circle cx="780"  cy="300" r="1.1"/>
            <circle cx="1120" cy="285" r="0.8"/>
            <circle cx="1380" cy="265" r="1"/>
            <circle cx="1640" cy="295" r="0.9"/>
            <circle cx="1870" cy="232" r="1.1"/>
            <circle cx="200"  cy="780" r="0.9"/>
            <circle cx="1720" cy="850" r="1"/>
            <circle cx="95"   cy="920" r="0.8"/>
            <circle cx="1840" cy="940" r="1.1"/>
        </g>

        {{-- Single Subtle Secondary Halo (Focal hero: the central circular login portal) --}}
        <g clip-path="url(#ringClip)">
            <g class="auth-ring-inner">
                <circle cx="960" cy="540" r="245" stroke="url(#ringGradCyan)" stroke-width="0.8" stroke-dasharray="4 14" fill="none" class="auth-orbit-dash"/>
            </g>
        </g>

        {{-- Central soft glow core --}}
        <ellipse cx="960" cy="540" rx="260" ry="260" fill="url(#coreGlow)"/>

        {{-- Subtle fiber data-stream lines --}}
        <path d="M-60,320 C280,240 580,480 960,400 C1340,320 1640,480 1980,380"
              stroke="url(#fiberGrad1)" stroke-width="1" fill="none" class="scenic-fiber-stream"/>
        <path d="M-40,720 C360,660 660,800 1060,720 C1460,640 1700,760 1980,700"
              stroke="url(#fiberGrad2)" stroke-width="0.8" fill="none" class="scenic-fiber-stream-cyan"/>

        {{-- Tiny ambient network particles orbiting near the single halo --}}
        <circle cx="1133" cy="713" r="2.2" fill="url(#nodeGlowCyan)" class="auth-node-pulse"/>
        <circle cx="1133" cy="713" r="6" fill="#06B6D4" fill-opacity="0.08"/>
        <circle cx="787"  cy="713" r="2.2" fill="url(#nodeGlowIndigo)" class="auth-node-pulse-2"/>
        <circle cx="787"  cy="713" r="6" fill="#8B5CF6" fill-opacity="0.08"/>
        <circle cx="787"  cy="367" r="2.2" fill="url(#nodeGlowCyan)" class="auth-node-pulse-3"/>
        <circle cx="787"  cy="367" r="6" fill="#06B6D4" fill-opacity="0.08"/>
        <circle cx="1133" cy="367" r="2.2" fill="url(#nodeGlowIndigo)" class="auth-node-pulse"/>
        <circle cx="1133" cy="367" r="6" fill="#8B5CF6" fill-opacity="0.08"/>
    </svg>
</div>

<!-- Center Floating Glassmorphism Authentication Card -->
<main class="auth-main-wrapper">
    <div class="auth-glass-card">
        <!-- Card Header: Title & Dynamic Branding -->
        <div class="auth-card-top">
            <div class="auth-brand-badge-wrap">
                @if(isp_logo())
                    <img src="{{ isp_logo() }}" alt="{{ isp_name() }}" class="auth-logo-img" onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='flex';}">
                    <div class="auth-brand-monogram" aria-hidden="true" style="display: none;">
                        <span>{{ strtoupper(substr(isp_name(), 0, 1)) }}</span>
                    </div>
                @else
                    <div class="auth-brand-monogram" aria-hidden="true">
                        <span>{{ strtoupper(substr(isp_name(), 0, 1)) }}</span>
                    </div>
                @endif
            </div>

            <!-- Main Heading (Login) -->
            <h1 class="auth-main-title">Login</h1>
            @php
                $isTenant = (bool) tenant();
                $platformLoginTitle = ! $isTenant ? \App\Models\Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_login_title')->value('value') : null;
                $platformLoginSubtitle = ! $isTenant ? \App\Models\Setting::withoutGlobalScopes()->whereNull('tenant_id')->where('key', 'platform_login_subtitle')->value('value') : null;
            @endphp
            <div class="auth-tagline-text">{{ $platformLoginTitle ?: setting('tagline', 'Ultra Fast Optical Fiber Internet Service') }}</div>
            <p class="auth-portal-subtext" id="authPortalDesc">
                {{ $platformLoginSubtitle ?: 'Sign in to access your account & services' }}
            </p>
        </div>

        <!-- In-Card Clean Alerts UX -->
        @if($errors->any() || session('error'))
            <div class="auth-card-alert auth-alert-danger" role="alert" aria-live="assertive">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                    @if(session('error'))
                        <span>{{ session('error') }}</span>
                    @else
                        <span>{{ $errors->first() }}</span>
                    @endif
                </div>
            </div>
        @endif

        @if(session('info'))
            <div class="auth-card-alert auth-alert-info" role="status">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>{{ session('info') }}</div>
            </div>
        @endif

        @if(session('success'))
            <div class="auth-card-alert auth-alert-success" role="status">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        <!-- Single Unified Authentication Form for ALL Normal Users -->
        <form action="{{ route('login') }}" method="POST" id="authLoginForm" autocomplete="on">
            @csrf

            <!-- Username Input -->
            <div class="auth-input-group">
                <label class="auth-input-label" for="login" id="loginLabel">
                    Username
                </label>
                <div class="auth-input-field-wrap">
                    <input 
                        type="text" 
                        name="login" 
                        id="login" 
                        class="auth-input-glass {{ $errors->has('login') ? 'is-invalid' : '' }}" 
                        placeholder="e.g. tarek or rng1005" 
                        value="{{ old('login') }}" 
                        required 
                        autofocus 
                        autocomplete="username"
                        spellcheck="false"
                    >
                    <!-- Right-aligned User Icon -->
                    <svg class="auth-input-right-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                @if($errors->has('login'))
                    <div class="auth-input-error-msg">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ $errors->first('login') }}</span>
                    </div>
                @endif
            </div>

            <!-- Password Field with Accessible Show/Hide Toggle -->
            <div class="auth-input-group">
                <label class="auth-input-label" for="password">Password</label>
                <div class="auth-input-field-wrap">
                    <input 
                        type="password" 
                        name="password" 
                        id="password" 
                        class="auth-input-glass {{ $errors->has('password') ? 'is-invalid' : '' }}" 
                        placeholder="••••••••" 
                        required 
                        autocomplete="current-password"
                    >
                    <button 
                        type="button" 
                        id="togglePasswordBtn" 
                        class="auth-pass-toggle-btn pw-toggle-btn" 
                        onclick="togglePasswordVisibility()" 
                        data-pw-click-bound="true"
                        aria-label="Show password" 
                        title="Show password"
                        aria-pressed="false"
                        tabindex="0"
                    >
                        <!-- Eye Icon (Password hidden) -->
                        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z"/>
                            <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/>
                        </svg>
                        <!-- Eye Slash Icon (Password visible) -->
                        <svg id="eyeSlashIcon" style="display: none !important;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                        </svg>
                    </button>
                </div>
                @if($errors->has('password'))
                    <div class="auth-input-error-msg">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ $errors->first('password') }}</span>
                    </div>
                @endif
            </div>

            <!-- Options Row: Remember Me & Support Assistance -->
            <div class="auth-options-row">
                <label class="auth-checkbox-wrap">
                    <input 
                        type="checkbox" 
                        name="remember" 
                        id="remember" 
                        class="auth-checkbox-box" 
                        value="1" 
                        checked
                    >
                    <span>Remember me</span>
                </label>
                <div class="auth-support-contact">
                    <span>Support: </span>
                    <a href="tel:{{ isp_support_phone() }}">{{ isp_support_phone() }}</a>
                </div>
            </div>

            <!-- Primary Action Button -->
            <button type="submit" id="submitBtn" class="auth-pill-btn">
                <span class="auth-btn-spinner" aria-hidden="true"></span>
                <svg class="auth-pill-btn-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
                <span id="btnText">Sign In</span>
                <span class="sr-only">Sign In to Account</span>
            </button>
        </form>

        <!-- Compact Bottom Operations Status -->
        <div class="auth-card-footer-note">
            <span>Enterprise Network Operations • Secure Access</span>
        </div>
    </div>

    <!-- Outer Footer Credit -->
    <div class="auth-outer-footer">
        <div class="auth-outer-footer-line">
            <span>© {{ date('Y') }} {{ isp_name() }}</span>
            <span class="auth-outer-dot">•</span>
            <span>All Rights Reserved</span>
        </div>
        <div class="auth-outer-footer-line">
            <x-developer-credit />
        </div>
    </div>
</main>

@push('scripts')
<script>
    /**
     * Form Submission UX: Loading State & Duplicate Submission Prevention
     */
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('authLoginForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');

        if (form && submitBtn) {
            form.addEventListener('submit', function (e) {
                if (!form.checkValidity()) {
                    return;
                }

                // Prevent multiple clicks
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                if (btnText) {
                    btnText.textContent = 'Authenticating...';
                }
            });
        }
    });
</script>
@endpush
@endsection
