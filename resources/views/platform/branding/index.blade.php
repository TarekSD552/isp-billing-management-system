@extends('layouts.platform')

@section('title', 'Branding (Logo & Favicon)')
@section('page_title', 'Branding (Logo & Favicon)')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem; max-width: 950px; margin: 0 auto;">
    <!-- Welcome Header Banner -->
    <div class="rd-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.08), rgba(236, 72, 153, 0.06)); border-color: rgba(99, 102, 241, 0.25);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner">Global SaaS Identity</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Master Platform Branding</span>
                </div>
                <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0; letter-spacing: -0.01em;">
                    Branding Management
                </h1>
                <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0;">
                    Configure global SaaS Master logos, favicons, portal identity, and login branding. Does not alter tenant-specific branding.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <form action="{{ route('platform.branding.reset') }}" method="POST" onsubmit="return confirm('Are you sure you want to restore default SaaS branding? Custom uploaded assets will be removed.')">
                    @csrf
                    <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.4);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Restore Defaults</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Main Branding Form -->
    <form action="{{ route('platform.branding.update') }}" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 1.5rem; margin: 0;">
        @csrf

        <!-- Platform Identity Card -->
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; align-items: center; gap: 0.75rem; padding: 1.15rem 1.4rem;">
                <div style="width: 36px; height: 36px; border-radius: var(--radius-md); background: rgba(99, 102, 241, 0.15); color: var(--primary-light); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div>
                    <h2 class="rd-card-title" style="font-size: 1.05rem; margin: 0;">Platform Identity &amp; Titles</h2>
                    <span style="font-size: 0.72rem; color: var(--text-dim);">Global platform names shown in the control plane sidebar and headers</span>
                </div>
            </div>

            <div class="rd-card-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rd-form-group" style="margin-bottom: 0;">
                        <label for="platform_name" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                            Platform Display Name <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="text" name="platform_name" id="platform_name" required
                               value="{{ old('platform_name', $branding['platform_name']) }}"
                               class="rd-input @error('platform_name') is-invalid @enderror"
                               placeholder="e.g. Rongdhonu SaaS Master">
                        @error('platform_name')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="rd-form-group" style="margin-bottom: 0;">
                        <label for="platform_subtitle" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                            Platform Subtitle
                        </label>
                        <input type="text" name="platform_subtitle" id="platform_subtitle"
                               value="{{ old('platform_subtitle', $branding['platform_subtitle']) }}"
                               class="rd-input @error('platform_subtitle') is-invalid @enderror"
                               placeholder="e.g. Multi-Tenant ISP Control Plane">
                        @error('platform_subtitle')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" style="border-top: 1px solid var(--border-subtle); padding-top: 1.25rem;">
                    <div class="rd-form-group" style="margin-bottom: 0;">
                        <label for="platform_login_title" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                            Login Page Title
                        </label>
                        <input type="text" name="platform_login_title" id="platform_login_title"
                               value="{{ old('platform_login_title', $branding['platform_login_title']) }}"
                               class="rd-input @error('platform_login_title') is-invalid @enderror"
                               placeholder="e.g. Platform Owner Portal">
                        <span style="display: block; font-size: 0.72rem; color: var(--text-dim); margin-top: 0.35rem;">
                            Displayed on public authentication header when accessing master administration.
                        </span>
                    </div>

                    <div class="rd-form-group" style="margin-bottom: 0;">
                        <label for="platform_login_subtitle" class="rd-label" style="font-size: 0.8rem; font-weight: 700;">
                            Login Page Subtitle
                        </label>
                        <input type="text" name="platform_login_subtitle" id="platform_login_subtitle"
                               value="{{ old('platform_login_subtitle', $branding['platform_login_subtitle']) }}"
                               class="rd-input @error('platform_login_subtitle') is-invalid @enderror"
                               placeholder="e.g. Unified SaaS Administration">
                        <span style="display: block; font-size: 0.72rem; color: var(--text-dim); margin-top: 0.35rem;">
                            Descriptive tagline underneath the login header.
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Logo & Favicon Assets Card -->
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; align-items: center; gap: 0.75rem; padding: 1.15rem 1.4rem;">
                <div style="width: 36px; height: 36px; border-radius: var(--radius-md); background: rgba(236, 72, 153, 0.15); color: #ec4899; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="rd-card-title" style="font-size: 1.05rem; margin: 0;">Brand Visual Assets (Logo &amp; Favicon)</h2>
                    <span style="font-size: 0.72rem; color: var(--text-dim);">Upload custom PNG, WebP, SVG, or ICO files. Max 2MB per asset.</span>
                </div>
            </div>

            <div class="rd-card-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Logo Upload & Preview -->
                    <div style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; background: var(--bg-hover);">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                            <label class="rd-label" style="font-size: 0.82rem; font-weight: 700; margin: 0;">SaaS Master Logo</label>
                            @if($branding['logo_url'])
                                <button type="button" onclick="document.getElementById('removeLogoForm').submit();" class="rd-btn rd-btn-outline rd-btn-sm" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.3); font-size: 0.72rem; padding: 0.2rem 0.5rem;">
                                    Remove Logo
                                </button>
                            @endif
                        </div>

                        <!-- Preview Box -->
                        <div id="logoPreviewContainer" style="height: 90px; border-radius: var(--radius-sm); background: var(--bg-card); border: 1px dashed var(--border-subtle); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; overflow: hidden; padding: 0.5rem; position: relative;">
                            @if($branding['logo_url'])
                                <img id="logoPreviewImg" src="{{ $branding['logo_url'] }}" alt="Platform Logo" style="max-height: 100%; max-width: 100%; object-fit: contain;" onerror="this.style.display='none'; document.getElementById('logoFallbackBox').style.display='flex';">
                                <div id="logoFallbackBox" style="display: none; align-items: center; gap: 0.5rem; color: var(--text-dim); font-size: 0.8rem;">
                                    <div class="brand-icon-box" style="width: 32px; height: 32px; font-size: 0.9rem; background: linear-gradient(135deg, #4f46e5, #06b6d4); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff;">P</div>
                                    <span>Default SaaS Master Icon</span>
                                </div>
                            @else
                                <img id="logoPreviewImg" src="" alt="Platform Logo" style="max-height: 100%; max-width: 100%; object-fit: contain; display: none;" onerror="this.style.display='none'; document.getElementById('logoFallbackBox').style.display='flex';">
                                <div id="logoFallbackBox" style="display: flex; align-items: center; gap: 0.5rem; color: var(--text-dim); font-size: 0.8rem;">
                                    <div class="brand-icon-box" style="width: 32px; height: 32px; font-size: 0.9rem; background: linear-gradient(135deg, #4f46e5, #06b6d4); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff;">P</div>
                                    <span>Default SaaS Master Icon</span>
                                </div>
                            @endif
                        </div>

                        <input type="file" name="logo" id="logo" accept=".png,.jpg,.jpeg,.webp,.svg" class="rd-input" style="font-size: 0.8rem; padding: 0.4rem;" onchange="handleLogoSelect(this)">
                        
                        <div id="logoFileInfo" style="display: none; margin-top: 0.4rem; font-size: 0.72rem; color: var(--primary-light); background: rgba(99, 102, 241, 0.1); border-radius: 4px; padding: 0.2rem 0.5rem;">
                            Selected: <strong id="logoFileName"></strong> (<span id="logoFileSize"></span>)
                        </div>

                        <span style="display: block; font-size: 0.7rem; color: var(--text-dim); margin-top: 0.35rem;">
                            Recommended: Horizontal logo (min height 40px, transparent background). Max 2MB.
                        </span>
                        @error('logo')
                            <span class="invalid-feedback" style="display: block; margin-top: 0.25rem;">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Favicon Upload & Preview -->
                    <div style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; background: var(--bg-hover);">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                            <label class="rd-label" style="font-size: 0.82rem; font-weight: 700; margin: 0;">Browser Favicon</label>
                            @if($branding['favicon_url'])
                                <button type="button" onclick="document.getElementById('removeFaviconForm').submit();" class="rd-btn rd-btn-outline rd-btn-sm" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.3); font-size: 0.72rem; padding: 0.2rem 0.5rem;">
                                    Remove Favicon
                                </button>
                            @endif
                        </div>

                        <!-- Preview Box -->
                        <div id="faviconPreviewContainer" style="height: 90px; border-radius: var(--radius-sm); background: var(--bg-card); border: 1px dashed var(--border-subtle); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; overflow: hidden; padding: 0.5rem; position: relative;">
                            @if($branding['favicon_url'])
                                <img id="faviconPreviewImg" src="{{ $branding['favicon_url'] }}" alt="Platform Favicon" style="width: 32px; height: 32px; object-fit: contain;" onerror="this.style.display='none'; document.getElementById('faviconFallbackBox').style.display='flex';">
                                <div id="faviconFallbackBox" style="display: none; align-items: center; gap: 0.5rem; color: var(--text-dim); font-size: 0.8rem;">
                                    <div style="width: 32px; height: 32px; border-radius: 6px; background: rgba(99, 102, 241, 0.2); color: var(--primary-light); display: flex; align-items: center; justify-content: center; font-weight: 700;">ICO</div>
                                    <span>Default Browser Favicon</span>
                                </div>
                            @else
                                <img id="faviconPreviewImg" src="" alt="Platform Favicon" style="width: 32px; height: 32px; object-fit: contain; display: none;" onerror="this.style.display='none'; document.getElementById('faviconFallbackBox').style.display='flex';">
                                <div id="faviconFallbackBox" style="display: flex; align-items: center; gap: 0.5rem; color: var(--text-dim); font-size: 0.8rem;">
                                    <div style="width: 32px; height: 32px; border-radius: 6px; background: rgba(99, 102, 241, 0.2); color: var(--primary-light); display: flex; align-items: center; justify-content: center; font-weight: 700;">ICO</div>
                                    <span>Default Browser Favicon</span>
                                </div>
                            @endif
                        </div>

                        <input type="file" name="favicon" id="favicon" accept=".png,.ico,.svg,.webp" class="rd-input" style="font-size: 0.8rem; padding: 0.4rem;" onchange="handleFaviconSelect(this)">
                        
                        <div id="faviconFileInfo" style="display: none; margin-top: 0.4rem; font-size: 0.72rem; color: var(--primary-light); background: rgba(99, 102, 241, 0.1); border-radius: 4px; padding: 0.2rem 0.5rem;">
                            Selected: <strong id="faviconFileName"></strong> (<span id="faviconFileSize"></span>)
                        </div>

                        <span style="display: block; font-size: 0.7rem; color: var(--text-dim); margin-top: 0.35rem;">
                            Recommended: Square icon 32x32px or 64x64px (.ico, .png, or .svg). Max 1MB.
                        </span>
                        @error('favicon')
                            <span class="invalid-feedback" style="display: block; margin-top: 0.25rem;">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div style="padding-top: 0.5rem; display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                    <button type="submit" class="rd-btn rd-btn-primary" style="font-size: 0.85rem; padding: 0.65rem 1.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Save Branding Settings</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Standalone Remove Forms -->
<form id="removeLogoForm" action="{{ route('platform.branding.logo.destroy') }}" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
<form id="removeFaviconForm" action="{{ route('platform.branding.favicon.destroy') }}" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<script>
    function formatFileSize(bytes) {
        if (!bytes || bytes === 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    function handleLogoSelect(input) {
        const file = input.files && input.files[0];
        const previewImg = document.getElementById('logoPreviewImg');
        const fallbackBox = document.getElementById('logoFallbackBox');
        const infoBox = document.getElementById('logoFileInfo');
        const nameSpan = document.getElementById('logoFileName');
        const sizeSpan = document.getElementById('logoFileSize');

        if (file) {
            nameSpan.textContent = file.name;
            sizeSpan.textContent = formatFileSize(file.size);
            infoBox.style.display = 'block';

            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                if (fallbackBox) fallbackBox.style.display = 'none';
            };
            reader.readAsDataURL(file);
        } else {
            infoBox.style.display = 'none';
        }
    }

    function handleFaviconSelect(input) {
        const file = input.files && input.files[0];
        const previewImg = document.getElementById('faviconPreviewImg');
        const fallbackBox = document.getElementById('faviconFallbackBox');
        const infoBox = document.getElementById('faviconFileInfo');
        const nameSpan = document.getElementById('faviconFileName');
        const sizeSpan = document.getElementById('faviconFileSize');

        if (file) {
            nameSpan.textContent = file.name;
            sizeSpan.textContent = formatFileSize(file.size);
            infoBox.style.display = 'block';

            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                if (fallbackBox) fallbackBox.style.display = 'none';
            };
            reader.readAsDataURL(file);
        } else {
            infoBox.style.display = 'none';
        }
    }
</script>
@endsection
