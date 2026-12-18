<!DOCTYPE html>
<html lang="en" data-theme="{{ request()->cookie('theme', 'dark') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Platform Owner Access | SaaS Core</title>

    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @else
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('css/rongdhonu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="auth-viewport">
    {{-- Orbital Network Space Backdrop --}}
    <div class="auth-scenic-backdrop" aria-hidden="true">
        <div class="scenic-ambient-glow"></div>
        <svg class="auth-scenic-svg" viewBox="0 0 1920 1080" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
            <defs>
                {{-- Deep space gradient --}}
                <radialGradient id="spaceGradPlatform" cx="50%" cy="50%" r="70%">
                    <stop offset="0%"   stop-color="#0f1f4a"/>
                    <stop offset="45%"  stop-color="#060d20"/>
                    <stop offset="100%" stop-color="#020610"/>
                </radialGradient>

                {{-- Indigo ring gradient --}}
                <linearGradient id="ringGradIndigoPlatform" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%"   stop-color="#6366F1" stop-opacity="0.5"/>
                    <stop offset="50%"  stop-color="#4F46E5" stop-opacity="0.3"/>
                    <stop offset="100%" stop-color="#6366F1" stop-opacity="0.1"/>
                </linearGradient>

                {{-- Cyan ring gradient --}}
                <linearGradient id="ringGradCyanPlatform" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%"   stop-color="#06B6D4" stop-opacity="0.4"/>
                    <stop offset="100%" stop-color="#0284C7" stop-opacity="0.15"/>
                </linearGradient>

                {{-- Fiber data-stream gradients --}}
                <linearGradient id="fiberGrad1Platform" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%"   stop-color="#06B6D4" stop-opacity="0"/>
                    <stop offset="30%"  stop-color="#06B6D4" stop-opacity="0.7"/>
                    <stop offset="70%"  stop-color="#6366F1" stop-opacity="0.7"/>
                    <stop offset="100%" stop-color="#6366F1" stop-opacity="0"/>
                </linearGradient>
                <linearGradient id="fiberGrad2Platform" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%"   stop-color="#38BDF8" stop-opacity="0"/>
                    <stop offset="40%"  stop-color="#38BDF8" stop-opacity="0.5"/>
                    <stop offset="100%" stop-color="#38BDF8" stop-opacity="0"/>
                </linearGradient>

                {{-- Radial node glows --}}
                <radialGradient id="nodeGlowIndigoPlatform" cx="50%" cy="50%" r="50%">
                    <stop offset="0%"   stop-color="#818CF8" stop-opacity="1"/>
                    <stop offset="100%" stop-color="#6366F1" stop-opacity="0"/>
                </radialGradient>
                <radialGradient id="nodeGlowCyanPlatform" cx="50%" cy="50%" r="50%">
                    <stop offset="0%"   stop-color="#67E8F9" stop-opacity="1"/>
                    <stop offset="100%" stop-color="#06B6D4" stop-opacity="0"/>
                </radialGradient>

                {{-- Central core glow --}}
                <radialGradient id="coreGlowPlatform" cx="50%" cy="50%" r="50%">
                    <stop offset="0%"   stop-color="#6366F1" stop-opacity="0.25"/>
                    <stop offset="50%"  stop-color="#06B6D4" stop-opacity="0.12"/>
                    <stop offset="100%" stop-color="#6366F1" stop-opacity="0"/>
                </radialGradient>

                <clipPath id="ringClipPlatform">
                    <rect width="1920" height="1080"/>
                </clipPath>
            </defs>

            {{-- Space base --}}
            <rect width="1920" height="1080" fill="url(#spaceGradPlatform)"/>

            {{-- Star field --}}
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
            <g clip-path="url(#ringClipPlatform)">
                <g class="auth-ring-inner">
                    <circle cx="960" cy="540" r="245" stroke="url(#ringGradCyanPlatform)" stroke-width="0.8" stroke-dasharray="4 14" fill="none" class="auth-orbit-dash"/>
                </g>
            </g>

            <ellipse cx="960" cy="540" rx="260" ry="260" fill="url(#coreGlowPlatform)"/>

            {{-- Subtle fiber data-stream lines --}}
            <path d="M-60,320 C280,240 580,480 960,400 C1340,320 1640,480 1980,380"
                  stroke="url(#fiberGrad1Platform)" stroke-width="1" fill="none" class="scenic-fiber-stream"/>
            <path d="M-40,720 C360,660 660,800 1060,720 C1460,640 1700,760 1980,700"
                  stroke="url(#fiberGrad2Platform)" stroke-width="0.8" fill="none" class="scenic-fiber-stream-cyan"/>

            {{-- Tiny ambient network particles orbiting near the single halo --}}
            <circle cx="1133" cy="713" r="2.2" fill="url(#nodeGlowCyanPlatform)" class="auth-node-pulse"/>
            <circle cx="1133" cy="713" r="6" fill="#06B6D4" fill-opacity="0.08"/>
            <circle cx="787"  cy="713" r="2.2" fill="url(#nodeGlowIndigoPlatform)" class="auth-node-pulse-2"/>
            <circle cx="787"  cy="713" r="6" fill="#8B5CF6" fill-opacity="0.08"/>
            <circle cx="787"  cy="367" r="2.2" fill="url(#nodeGlowCyanPlatform)" class="auth-node-pulse-3"/>
            <circle cx="787"  cy="367" r="6" fill="#06B6D4" fill-opacity="0.08"/>
            <circle cx="1133" cy="367" r="2.2" fill="url(#nodeGlowIndigoPlatform)" class="auth-node-pulse"/>
            <circle cx="1133" cy="367" r="6" fill="#8B5CF6" fill-opacity="0.08"/>
        </svg>
    </div>

    <!-- Center Floating Glassmorphism Authentication Card -->
    <main class="auth-main-wrapper">
        <div class="auth-glass-card platform-login-card">
            <!-- Card Header: Title & Dynamic Branding -->
            <div class="auth-card-top">
                <div class="auth-brand-badge-wrap">
                    <div class="auth-brand-monogram" aria-hidden="true" style="background: linear-gradient(135deg, #4f46e5 0%, #06b6d4 100%);">
                        <span>P</span>
                    </div>
                </div>

                <h1 class="auth-main-title">Platform Owner Portal</h1>
                <div class="auth-tagline-text">SaaS Multi-Tenant ISP Management Engine</div>
                <p class="auth-portal-subtext">
                    Enterprise Infrastructure &amp; Core Control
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

            <!-- Platform Owner Authentication Form -->
            <form action="{{ route('platform.login.submit') }}" method="POST" id="platformLoginForm" autocomplete="on">
                @csrf

                <!-- Platform Owner Username Input -->
                <div class="auth-input-group">
                    <label class="auth-input-label" for="username">Platform Owner Username</label>
                    <div class="auth-input-field-wrap">
                        <input 
                            type="text" 
                            name="username" 
                            id="username" 
                            class="auth-input-glass {{ ($errors->has('username') || $errors->has('login')) ? 'is-invalid' : '' }}" 
                            value="{{ old('username', old('login', '')) }}" 
                            required 
                            autofocus 
                            autocomplete="username" 
                            placeholder="e.g. RongdhonuSaas"
                        >
                        <svg class="auth-input-right-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    @if($errors->has('username') || $errors->has('login'))
                        <div class="auth-input-error-msg">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ $errors->first('username') ?: $errors->first('login') }}</span>
                        </div>
                    @endif
                </div>

                <!-- Security Password with Eye Toggle -->
                <div class="auth-input-group">
                    <label class="auth-input-label" for="password">Security Password</label>
                    <div class="auth-input-field-wrap pw-toggle-wrap">
                        <input 
                            type="password" 
                            name="password" 
                            id="password" 
                            class="auth-input-glass pw-toggle-input {{ $errors->has('password') ? 'is-invalid' : '' }}" 
                            required 
                            autocomplete="current-password" 
                            placeholder="••••••••••••"
                        >
                        <button 
                            type="button" 
                            class="auth-pass-toggle-btn pw-toggle-btn" 
                            onclick="togglePw(this)" 
                            aria-label="Show password" 
                            title="Show password" 
                            tabindex="0"
                        >
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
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

                <!-- Remember Session Option -->
                <div class="auth-options-row">
                    <label class="auth-checkbox-wrap">
                        <input 
                            type="checkbox" 
                            name="remember" 
                            id="remember" 
                            class="auth-checkbox-box" 
                            value="1"
                        >
                        <span>Remember Platform Session</span>
                    </label>
                    <div style="font-size: 0.74rem; color: #10b981; display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 500;">
                        <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #10b981; box-shadow: 0 0 6px #10b981;"></span>
                        <span>Core Isolated</span>
                    </div>
                </div>

                <!-- Primary Action Button -->
                <button type="submit" id="submitBtn" class="auth-pill-btn">
                    <span class="auth-btn-spinner" aria-hidden="true"></span>
                    <span id="btnText">Enter Platform Core &rarr;</span>
                </button>
            </form>

            <!-- Switch to Standard Operational Panel -->
            <div class="auth-card-footer-note" style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid rgba(99, 102, 241, 0.15);">
                <a href="{{ route('login') }}" style="color: #94A3B8; font-size: 0.8rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; transition: color 0.2s ease;">
                    &larr; Switch to Standard ISP Operational Panel
                </a>
            </div>
        </div>

        <!-- Outer Footer Credit -->
        <div class="auth-outer-footer">
            <div class="auth-outer-footer-line">
                <span>© {{ date('Y') }} Rongdhonu SaaS Platform Engine</span>
                <span class="auth-outer-dot">•</span>
                <span>All Rights Reserved</span>
            </div>
            <div class="auth-outer-footer-line">
                <x-developer-credit />
            </div>
        </div>
    </main>

    <script src="{{ asset('js/password-toggle.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('platformLoginForm');
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');

            if (form && submitBtn) {
                form.addEventListener('submit', function (e) {
                    if (!form.checkValidity()) {
                        return;
                    }
                    submitBtn.disabled = true;
                    submitBtn.classList.add('is-loading');
                    if (btnText) {
                        btnText.textContent = 'Connecting Core...';
                    }
                });
            }
        });
    </script>
</body>
</html>
