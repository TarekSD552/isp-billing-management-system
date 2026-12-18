<header class="app-header">
    <div class="header-left">
        <!-- Mobile/Tablet Drawer Toggle Button -->
        <button type="button" class="menu-toggle-btn" id="customerSidebarToggle" aria-label="Toggle Navigation" title="Toggle Navigation Menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <!-- Breadcrumbs / Current Page Title -->
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="{{ route('customer.dashboard') }}" class="breadcrumb-home">{{ __('portal.portal') }}</a>
            <span class="breadcrumb-separator">/</span>
            <span style="color: var(--text-main); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 260px;">
                @yield('title', __('portal.subscriber_portal'))
            </span>
        </nav>
    </div>

    <div class="header-right">
        @php
            $headerCust = auth()->user()?->customer;
            $custStatus = $headerCust?->status ?? 'active';
            $custName   = auth()->user()?->name ?? 'Customer';
            $initials   = \App\Services\MikroTik\NetworkMonitoringService::generateInitials($custName);
            $avatarBg   = \App\Services\MikroTik\NetworkMonitoringService::generateAvatarColor($custName);
            $unreadNotifs = auth()->user()?->unreadNotificationsCount() ?? 0;
        @endphp

        <!-- Customer Line Status Indicator -->
        <div class="rd-badge {{ $custStatus === 'active' ? 'badge-success' : ($custStatus === 'suspended' ? 'badge-danger' : 'badge-warning') }}" title="Customer Line Status">
            @if($custStatus === 'active')
                <span class="pulse-dot"></span>
            @endif
            <span class="mikrotik-status-text">{{ __('portal.line') }}: {{ __('portal.status_' . $custStatus) }}</span>
        </div>

        <!-- Notification Bell Icon -->
        <a href="{{ route('customer.notifications.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="position: relative; padding: 0.4rem 0.65rem; border-color: var(--border-subtle); color: var(--text-main); display: flex; align-items: center;" title="{{ __('portal.notifications') }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
            </svg>
            @if($unreadNotifs > 0)
                <span style="position: absolute; top: -5px; right: -5px; background: var(--danger); color: #fff; font-size: 0.68rem; font-weight: 800; border-radius: 999px; padding: 0.1rem 0.38rem; min-width: 18px; text-align: center; box-shadow: 0 0 6px rgba(239, 68, 68, 0.8);">
                    {{ $unreadNotifs }}
                </span>
            @endif
        </a>

        <!-- Global Language Switcher (EN | বাংলা) -->
        <form action="{{ route('locale.switch') }}" method="POST" class="lang-switcher-form" style="margin: 0; display: inline-flex;">
            @csrf
            <input type="hidden" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">
            <button type="submit" 
                    class="rd-btn rd-btn-outline rd-btn-sm lang-switcher-btn" 
                    title="{{ app()->getLocale() === 'bn' ? 'Switch to English' : 'বাংলা ভাষায় পরিবর্তন করুন' }}" 
                    aria-label="{{ __('navigation.switch_language') }}"
                    style="padding: 0.38rem 0.65rem; border-color: var(--border-subtle); color: var(--text-main); display: inline-flex; align-items: center; gap: 0.38rem; font-size: 0.8rem; cursor: pointer; transition: var(--transition-base); background: var(--bg-card); border-radius: var(--radius-sm);">
                <span style="font-size: 0.95rem; line-height: 1;" aria-hidden="true">🌐</span>
                <span class="lang-pill" style="display: inline-flex; align-items: center; gap: 0.25rem;">
                    <span style="{{ app()->getLocale() === 'en' ? 'color: var(--primary); font-weight: 800;' : 'color: var(--text-muted); opacity: 0.65;' }}">EN</span>
                    <span style="color: var(--border-subtle); font-size: 0.7rem;">|</span>
                    <span style="{{ app()->getLocale() === 'bn' ? 'color: var(--primary); font-weight: 800;' : 'color: var(--text-muted); opacity: 0.65;' }}">বাংলা</span>
                </span>
            </button>
        </form>

        <!-- Global Dark / Light Mode Switcher -->
        <button type="button" 
                id="customerThemeToggleBtn" 
                class="rd-btn rd-btn-outline rd-btn-sm theme-toggle-btn" 
                title="{{ __('common.switch_to_light') }}" 
                aria-label="Toggle Theme"
                style="padding: 0.4rem 0.65rem; border-color: var(--border-subtle); color: var(--text-main); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: var(--transition-base);">
            <!-- Sun Icon (Shown in Dark Mode to switch to Light) -->
            <svg class="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
            </svg>
            <!-- Moon Icon (Shown in Light Mode to switch to Dark) -->
            <svg class="theme-icon-moon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
            </svg>
        </button>

        <!-- Customer Profile & Exit Control -->
        <div class="user-menu-btn" style="position: relative;">
            <div class="user-avatar" style="background: {{ $avatarBg }}; color: #ffffff; font-weight: 800; font-family: var(--font-mono); font-size: 0.82rem; width: 34px; height: 34px; border: 1.5px solid rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; border-radius: 50%; box-shadow: 0 2px 6px rgba(0,0,0,0.3);">
                {{ $initials }}
            </div>
            <div class="user-info">
                <span class="user-name" title="{{ $custName }}">{{ $custName }}</span>
                <span class="user-role" style="color: var(--cyan-fiber); font-family: var(--font-mono); font-weight: 600;">
                    {{ $headerCust?->customer_code ? $headerCust->customer_code : 'Customer' }}
                </span>
            </div>

            <form action="{{ route('logout') }}" method="POST" style="margin-left: 0.5rem;">
                @csrf
                <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" title="{{ __('portal.logout') }}" style="padding: 0.35rem 0.6rem; border-radius: var(--radius-sm); border-color: var(--border-subtle); color: var(--text-muted);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</header>
