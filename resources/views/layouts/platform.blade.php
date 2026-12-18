@php
    $platformName = platform_name();
    $platformSubtitle = platform_subtitle();
    $platformLogoUrl = platform_logo_url();
    $platformFaviconUrl = platform_favicon_url();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ request()->cookie('theme', 'light') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Platform Command Center') | {{ $platformName }}</title>

    <link rel="icon" href="{{ $platformFaviconUrl }}">

    <!-- Anti-Flash Theme Initializer -->
    <script>
        (function() {
            var stored = null;
            try { stored = localStorage.getItem('theme'); } catch(e) {}
            var theme = stored || '{{ request()->cookie('theme', 'light') }}' || 'light';
            document.documentElement.setAttribute('data-theme', theme);
            if (theme === 'light') {
                document.documentElement.classList.add('theme-light');
            } else {
                document.documentElement.classList.remove('theme-light');
            }
        })();
    </script>

    <!-- Rongdhonu Premium Design System -->
    <link rel="stylesheet" href="{{ asset('css/rongdhonu.css') }}">

    <style>
        .platform-badge-owner {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.2rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.18), rgba(6, 182, 212, 0.18));
            color: var(--primary-light);
            border: 1px solid rgba(99, 102, 241, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .platform-nav-group-title {
            padding: 0.85rem 1rem 0.35rem 1rem;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-dim);
        }

        .platform-sidebar {
            width: 255px;
            background: var(--bg-surface);
            border-right: 1px solid var(--border-subtle);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 50;
            transition: var(--transition-base);
        }

        .platform-main {
            margin-left: 255px;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            flex: 1;
            min-width: 0;
            max-width: calc(100vw - 255px);
            background: var(--bg-main);
            overflow-x: hidden;
        }

        .platform-header {
            height: var(--header-height);
            background: var(--bg-surface);
            border-bottom: 1px solid var(--border-subtle);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.75rem;
            position: sticky;
            top: 0;
            z-index: 40;
        }

        .platform-content {
            flex: 1;
            padding: 1.5rem 1.75rem;
            min-width: 0;
            max-width: 100%;
            box-sizing: border-box;
        }

        /* SVG Sizing Safety & Normalization */
        svg {
            max-width: 100%;
            vertical-align: middle;
            flex-shrink: 0;
        }
        svg:not([width]):not([height]) {
            width: 1.125rem;
            height: 1.125rem;
        }
        svg.w-3, .w-3 { width: 0.75rem !important; height: 0.75rem !important; }
        svg.w-3\.5, .w-3\.5 { width: 0.875rem !important; height: 0.875rem !important; }
        svg.w-4, .w-4 { width: 1rem !important; height: 1rem !important; }
        svg.w-4\.5, .w-4\.5 { width: 1.125rem !important; height: 1.125rem !important; }
        svg.w-5, .w-5 { width: 1.25rem !important; height: 1.25rem !important; }
        svg.w-6, .w-6 { width: 1.5rem !important; height: 1.5rem !important; }
        svg.w-7, .w-7 { width: 1.75rem !important; height: 1.75rem !important; }
        svg.w-8, .w-8 { width: 2rem !important; height: 2rem !important; }
        .h-3 { height: 0.75rem !important; }
        .h-3\.5 { height: 0.875rem !important; }
        .h-4 { height: 1rem !important; }
        .h-4\.5 { height: 1.125rem !important; }
        .h-5 { height: 1.25rem !important; }
        .h-6 { height: 1.5rem !important; }
        .h-7 { height: 1.75rem !important; }
        .h-8 { height: 2rem !important; }

        /* Utility & Grid Layout Helpers */
        .space-y-4 > * + * { margin-top: 1rem; }
        .space-y-5 > * + * { margin-top: 1.25rem; }
        .space-y-6 > * + * { margin-top: 1.5rem; }
        .space-x-1 > * + * { margin-left: 0.25rem; }
        .space-x-2 > * + * { margin-left: 0.5rem; }

        .grid { display: grid; }
        .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .gap-2 { gap: 0.5rem; }
        .gap-3 { gap: 0.75rem; }
        .gap-4 { gap: 1rem; }
        .gap-5 { gap: 1.25rem; }
        .gap-6 { gap: 1.5rem; }

        @media (min-width: 768px) {
            .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
            .md\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
            .md\:flex-row { flex-direction: row !important; }
        }

        @media (min-width: 1024px) {
            .lg\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
            .lg\:grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; }
        }

        /* Platform Form & Color Theme Safety */
        .bg-slate-900\/60, .bg-slate-900 {
            background: var(--bg-card) !important;
        }
        .border-slate-800\/80, .border-slate-800\/40, .border-slate-800 {
            border-color: var(--border-subtle) !important;
        }
        .bg-slate-800\/80, .bg-slate-800 {
            background: var(--bg-surface-elevated) !important;
        }
        .border-slate-700\/80, .border-slate-700\/50, .border-slate-700 {
            border-color: var(--border-subtle) !important;
        }
        .text-slate-200 { color: var(--text-main) !important; }
        .text-slate-300 { color: var(--text-main) !important; }
        .text-slate-400 { color: var(--text-muted) !important; }
        .text-slate-500 { color: var(--text-dim) !important; }
        html[data-theme="light"] .text-white { color: var(--text-main) !important; }

        .form-input, .form-select, .form-textarea {
            width: 100%;
            background: var(--bg-surface) !important;
            border: 1px solid var(--border-subtle) !important;
            color: var(--text-main) !important;
            border-radius: var(--radius-md) !important;
            padding: 0.6rem 0.85rem;
            font-size: 0.85rem;
            box-sizing: border-box;
            transition: var(--transition-base);
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            border-color: var(--primary) !important;
            outline: none;
            box-shadow: 0 0 0 3px var(--primary-glow);
        }

        /* Accordion navigation styles */
        .platform-sidebar .nav-group {
            margin-bottom: 0.25rem;
        }
        .platform-sidebar .nav-group-toggle {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 0.85rem;
            border-radius: var(--radius-md);
            color: var(--text-muted);
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 0.82rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .platform-sidebar .nav-group-toggle:hover {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.04);
        }
        .platform-sidebar .nav-group.open .nav-group-toggle {
            color: var(--primary-light);
            background: rgba(99, 102, 241, 0.08);
        }
        .platform-sidebar .nav-chevron {
            width: 14px;
            height: 14px;
            transition: transform 0.2s ease;
        }
        .platform-sidebar .nav-group.open .nav-chevron {
            transform: rotate(180deg);
        }
        .platform-sidebar .nav-submenu {
            display: none;
            flex-direction: column;
            padding: 0.2rem 0 0.4rem 1.75rem;
            gap: 0.15rem;
        }
        .platform-sidebar .nav-group.open .nav-submenu {
            display: flex;
        }
        .platform-sidebar .nav-sub-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.75rem;
            font-size: 0.8rem;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: var(--radius-sm);
            transition: all 0.15s ease;
        }
        .platform-sidebar .nav-sub-link:hover {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.03);
        }
        .platform-sidebar .nav-sub-link.active {
            color: var(--primary-light);
            font-weight: 700;
            background: rgba(99, 102, 241, 0.12);
        }
        .platform-sidebar .sub-dot {
            font-size: 1.1rem;
            line-height: 0;
            color: var(--primary-light);
        }

        .platform-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 45;
        }

        @media (max-width: 1024px) {
            .platform-sidebar {
                transform: translateX(-100%);
            }
            .platform-sidebar.open {
                transform: translateX(0);
            }
            .platform-main {
                margin-left: 0;
                max-width: 100vw;
                width: 100%;
            }
            .platform-content {
                padding: 1rem;
            }
            #platformMobileToggle {
                display: inline-flex !important;
            }
            .platform-backdrop.open {
                display: block;
            }
        }
    </style>

    @stack('styles')
</head>
<body>
    <div class="platform-backdrop" id="platformBackdrop"></div>

    <div class="app-container" style="display: flex; min-height: 100vh; width: 100%; max-width: 100vw; overflow-x: hidden;">
        <!-- Platform Owner Sidebar -->
        <aside class="platform-sidebar" id="platformSidebar">
            <div style="height: var(--header-height); display: flex; align-items: center; padding: 0 1.25rem; border-bottom: 1px solid var(--border-subtle); gap: 0.65rem;">
                @if($platformLogoUrl)
                    <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0; max-width: 100%;">
                        <img src="{{ $platformLogoUrl }}" 
                             alt="{{ $platformName }}" 
                             style="max-height: 36px; max-width: 155px; width: auto; height: auto; object-fit: contain; display: block;"
                             onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='flex';}">
                        <div class="brand-fallback-box" style="display: none; align-items: center; gap: 0.65rem;">
                            <div class="brand-icon-box" style="width: 34px; height: 34px; font-size: 1rem; background: linear-gradient(135deg, #4f46e5, #06b6d4); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff;">
                                <span>{{ strtoupper(substr($platformName, 0, 1)) }}</span>
                            </div>
                            <div style="display: flex; flex-direction: column; min-width: 0;">
                                <span style="font-weight: 800; font-size: 0.95rem; color: var(--text-main); line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $platformName }}</span>
                                <span style="font-size: 0.65rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $platformSubtitle }}</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="brand-icon-box" style="width: 34px; height: 34px; font-size: 1rem; background: linear-gradient(135deg, #4f46e5, #06b6d4); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff;">
                        <span>{{ strtoupper(substr($platformName, 0, 1)) }}</span>
                    </div>
                    <div style="display: flex; flex-direction: column; min-width: 0;">
                        <span style="font-weight: 800; font-size: 0.95rem; color: var(--text-main); line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $platformName }}</span>
                        <span style="font-size: 0.65rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $platformSubtitle }}</span>
                    </div>
                @endif
            </div>

            <div style="flex: 1; overflow-y: auto; padding: 0.5rem 0.75rem;">
                <!-- Group 1: Dashboard -->
                <div class="platform-nav-group-title" style="margin-top: 0.25rem;">Dashboard</div>
                <a href="{{ route('platform.dashboard') }}" class="nav-link {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}" style="margin-bottom: 0.5rem;" id="nav-saas-overview">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                    <span>SaaS Overview</span>
                </a>

                <!-- Group 2: ISP Management (Accordion) -->
                @php
                    $isIspActive = request()->routeIs('platform.tenants.*');
                @endphp
                <div class="nav-group {{ $isIspActive ? 'open' : '' }}" id="group-isps">
                    <button type="button" class="nav-group-toggle" aria-expanded="{{ $isIspActive ? 'true' : 'false' }}">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span>ISP Management</span>
                        </div>
                        <svg class="nav-chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="nav-submenu">
                        <a href="{{ route('platform.tenants.index') }}" class="nav-sub-link {{ request()->routeIs('platform.tenants.index') && !request()->has('status') ? 'active' : '' }}" id="nav-all-isps">
                            <span class="sub-dot">&bull;</span>
                            <span>All ISPs</span>
                        </a>
                        <a href="{{ route('platform.tenants.create') }}" class="nav-sub-link {{ request()->routeIs('platform.tenants.create') ? 'active' : '' }}" id="nav-add-isp">
                            <span class="sub-dot">&bull;</span>
                            <span>Add New ISP</span>
                        </a>
                        <a href="{{ route('platform.tenants.active') }}" class="nav-sub-link {{ request()->routeIs('platform.tenants.active') ? 'active' : '' }}" id="nav-active-isps">
                            <span class="sub-dot">&bull;</span>
                            <span>Active ISPs</span>
                        </a>
                        <a href="{{ route('platform.tenants.expired') }}" class="nav-sub-link {{ request()->routeIs('platform.tenants.expired') ? 'active' : '' }}" id="nav-expired-isps">
                            <span class="sub-dot">&bull;</span>
                            <span>Expired ISPs</span>
                        </a>
                        <a href="{{ route('platform.tenants.suspended') }}" class="nav-sub-link {{ request()->routeIs('platform.tenants.suspended') ? 'active' : '' }}" id="nav-suspended-isps">
                            <span class="sub-dot">&bull;</span>
                            <span>Suspended ISPs</span>
                        </a>
                        <a href="{{ route('platform.tenants.pending') }}" class="nav-sub-link {{ request()->routeIs('platform.tenants.pending') ? 'active' : '' }}" id="nav-pending-onboarding">
                            <span class="sub-dot">&bull;</span>
                            <span>Pending Onboarding</span>
                        </a>
                    </div>
                </div>

                <!-- Group 3: Subscriptions (Accordion) -->
                @php
                    $isSubActive = request()->routeIs('platform.subscriptions.*') || request()->routeIs('platform.plans.*');
                @endphp
                <div class="nav-group {{ $isSubActive ? 'open' : '' }}" id="group-subscriptions">
                    <button type="button" class="nav-group-toggle" aria-expanded="{{ $isSubActive ? 'true' : 'false' }}">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                            </svg>
                            <span>Subscriptions</span>
                        </div>
                        <svg class="nav-chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="nav-submenu">
                        <a href="{{ route('platform.subscriptions.index') }}" class="nav-sub-link {{ request()->routeIs('platform.subscriptions.index') ? 'active' : '' }}" id="nav-all-subs">
                            <span class="sub-dot">&bull;</span>
                            <span>All Subscriptions</span>
                        </a>
                        <a href="{{ route('platform.subscriptions.expiring') }}" class="nav-sub-link {{ request()->routeIs('platform.subscriptions.expiring') ? 'active' : '' }}" id="nav-expiring-subs">
                            <span class="sub-dot">&bull;</span>
                            <span>Expiring Soon</span>
                        </a>
                        <a href="{{ route('platform.subscriptions.history') }}" class="nav-sub-link {{ request()->routeIs('platform.subscriptions.history') ? 'active' : '' }}" id="nav-subs-history">
                            <span class="sub-dot">&bull;</span>
                            <span>Subscription History</span>
                        </a>
                        <a href="{{ route('platform.plans.index') }}" class="nav-sub-link {{ request()->routeIs('platform.plans.*') ? 'active' : '' }}" id="nav-plans-templates">
                            <span class="sub-dot">&bull;</span>
                            <span>Plans / Templates</span>
                        </a>
                    </div>
                </div>

                <!-- Group 4: SaaS Accounts (Accordion) -->
                @php
                    $isRevActive = request()->routeIs('platform.revenue.*');
                @endphp
                <div class="nav-group {{ $isRevActive ? 'open' : '' }}" id="group-revenue">
                    <button type="button" class="nav-group-toggle" aria-expanded="{{ $isRevActive ? 'true' : 'false' }}">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>SaaS Accounts</span>
                        </div>
                        <svg class="nav-chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="nav-submenu">
                        <a href="{{ route('platform.revenue.payments') }}" class="nav-sub-link {{ request()->routeIs('platform.revenue.payments') ? 'active' : '' }}" id="nav-rental-payments">
                            <span class="sub-dot">&bull;</span>
                            <span>Rental Payments</span>
                        </a>
                        <a href="{{ route('platform.revenue.index') }}" class="nav-sub-link {{ request()->routeIs('platform.revenue.index') ? 'active' : '' }}" id="nav-revenue-summary">
                            <span class="sub-dot">&bull;</span>
                            <span>Revenue Summary</span>
                        </a>
                        <a href="{{ route('platform.revenue.due') }}" class="nav-sub-link {{ request()->routeIs('platform.revenue.due') ? 'active' : '' }}" id="nav-payment-due">
                            <span class="sub-dot">&bull;</span>
                            <span>Payment Due / Outstanding</span>
                        </a>
                    </div>
                </div>

                <!-- Group 5: Tenant Control (Accordion) -->
                @php
                    $isControlActive = request()->routeIs('platform.tenant-control.*');
                @endphp
                <div class="nav-group {{ $isControlActive ? 'open' : '' }}" id="group-tenant-control">
                    <button type="button" class="nav-group-toggle" aria-expanded="{{ $isControlActive ? 'true' : 'false' }}">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                            </svg>
                            <span>Tenant Control</span>
                        </div>
                        <svg class="nav-chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="nav-submenu">
                        <a href="{{ route('platform.tenant-control.modules') }}" class="nav-sub-link {{ request()->routeIs('platform.tenant-control.modules*') ? 'active' : '' }}" id="nav-module-access">
                            <span class="sub-dot">&bull;</span>
                            <span>Module &amp; Feature Access</span>
                        </a>
                        <a href="{{ route('platform.tenant-control.limits') }}" class="nav-sub-link {{ request()->routeIs('platform.tenant-control.limits*') ? 'active' : '' }}" id="nav-resource-limits">
                            <span class="sub-dot">&bull;</span>
                            <span>Tenant Resource Limits</span>
                        </a>
                    </div>
                </div>

                <!-- Group 6: Platform (Accordion) -->
                @php
                    $isPlatformActive = request()->routeIs('platform.settings*') || request()->routeIs('platform.branding*') || request()->routeIs('platform.profile*') || request()->routeIs('platform.audit-logs*') || request()->routeIs('platform.backup*');
                @endphp
                <div class="nav-group {{ $isPlatformActive ? 'open' : '' }}" id="group-platform">
                    <button type="button" class="nav-group-toggle" aria-expanded="{{ $isPlatformActive ? 'true' : 'false' }}">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Platform</span>
                        </div>
                        <svg class="nav-chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="nav-submenu">
                        <a href="{{ route('platform.settings') }}" class="nav-sub-link {{ request()->routeIs('platform.settings*') ? 'active' : '' }}" id="nav-platform-settings">
                            <span class="sub-dot">&bull;</span>
                            <span>Platform Settings</span>
                        </a>
                        <a href="{{ route('platform.branding') }}" class="nav-sub-link {{ request()->routeIs('platform.branding*') ? 'active' : '' }}" id="nav-platform-branding">
                            <span class="sub-dot">&bull;</span>
                            <span>Branding (Logo &amp; Favicon)</span>
                        </a>
                        <a href="{{ route('platform.profile') }}" id="nav-platform-profile" class="nav-sub-link {{ request()->routeIs('platform.profile') && !request()->routeIs('platform.profile.security') ? 'active' : '' }}">
                            <span class="sub-dot">&bull;</span>
                            <span>My Profile</span>
                        </a>
                        <a href="{{ route('platform.profile.security') }}" id="nav-platform-security" class="nav-sub-link {{ request()->routeIs('platform.profile.security') ? 'active' : '' }}">
                            <span class="sub-dot">&bull;</span>
                            <span>Security / Password</span>
                        </a>
                        <a href="{{ route('platform.audit-logs') }}" class="nav-sub-link {{ request()->routeIs('platform.audit-logs*') ? 'active' : '' }}" id="nav-platform-audit">
                            <span class="sub-dot">&bull;</span>
                            <span>Audit Logs</span>
                        </a>
                        <a href="{{ route('platform.backup') }}" class="nav-sub-link {{ request()->routeIs('platform.backup*') ? 'active' : '' }}" id="nav-platform-backup">
                            <span class="sub-dot">&bull;</span>
                            <span>Backup &amp; Maintenance</span>
                        </a>
                    </div>
                </div>

                <div class="platform-nav-group-title" style="margin-top: 1rem;">Tenant Gateway</div>

                <a href="{{ route('platform.back-to-isp') }}" class="nav-link" id="nav-back-to-isp" style="margin-top: 0.25rem; color: #a5b4fc;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>&larr; {{ __('navigation.back_to_isp') }}</span>
                </a>
            </div>

            <!-- User bottom card -->
            <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; flex-direction: column; min-width: 0;">
                    <span style="font-size: 0.82rem; font-weight: 700; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        {{ auth('platform')->user()?->name ?? 'Platform Owner' }}
                    </span>
                    <span class="platform-badge-owner" style="margin-top: 0.2rem; align-self: flex-start;">Platform Owner</span>
                </div>
                <form action="{{ route('platform.logout') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="header-icon-btn" title="Sign Out" aria-label="Sign Out" style="width: 32px; height: 32px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Body -->
        <div class="platform-main">
            <!-- Header -->
            <header class="platform-header">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <button type="button" class="header-icon-btn menu-toggle-btn" id="platformMobileToggle" style="display: none;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--text-dim);">
                        <span>Platform Engine</span>
                        <span>/</span>
                        <strong style="color: var(--text-main);">@yield('page_title', 'Dashboard')</strong>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 0.85rem;">
                    <!-- Theme Toggle -->
                    <button type="button" class="header-icon-btn" id="themeToggleBtn" title="Toggle Theme" aria-label="Toggle Theme" onclick="toggleThemeGlobal()">
                        <svg class="sun-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </button>

                    <a href="{{ route('platform.tenants.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>New ISP Tenant</span>
                    </a>
                </div>
            </header>

            <!-- Alerts -->
            @if(session('success'))
            <div style="margin: 1.25rem 1.75rem 0 1.75rem; padding: 0.75rem 1rem; border-radius: var(--radius-md); background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981; font-size: 0.85rem; display: flex; align-items: center; gap: 0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            @endif

            @if(session('warning'))
            <div style="margin: 1.25rem 1.75rem 0 1.75rem; padding: 0.75rem 1rem; border-radius: var(--radius-md); background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.3); color: #f59e0b; font-size: 0.85rem; display: flex; align-items: center; gap: 0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ session('warning') }}</span>
            </div>
            @endif

            @if(session('error') || $errors->any())
            <div style="margin: 1.25rem 1.75rem 0 1.75rem; padding: 0.75rem 1rem; border-radius: var(--radius-md); background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.3); color: #ef4444; font-size: 0.85rem; display: flex; align-items: center; gap: 0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>{{ session('error') ?? $errors->first() }}</span>
            </div>
            @endif

            <!-- Content Area -->
            <main class="platform-content">
                @yield('content')
            </main>

            <footer style="padding: 1rem 1.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between; font-size: 0.75rem; color: var(--text-dim); flex-wrap: wrap; gap: 0.75rem;">
                <span>Rongdhonu SaaS Core &bull; Multi-Tenant Platform Engine</span>
                <div style="display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap;">
                    <span>System Architecture: <strong>Phase 5 SaaS Master Dashboard</strong></span>
                    <x-developer-credit />
                </div>
            </footer>
        </div>
    </div>

    <!-- Theme Toggle Helper -->
    <script>
        function toggleThemeGlobal() {
            var curr = document.documentElement.getAttribute('data-theme') || 'light';
            var next = curr === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            if (next === 'light') {
                document.documentElement.classList.add('theme-light');
            } else {
                document.documentElement.classList.remove('theme-light');
            }
            try {
                localStorage.setItem('theme', next);
                document.cookie = 'theme=' + next + '; path=/; max-age=31536000; SameSite=Lax';
            } catch (e) {}
        }

        // Accordion navigation & Mobile drawer logic
        document.addEventListener('DOMContentLoaded', function () {
            const navToggles = document.querySelectorAll('#platformSidebar .nav-group-toggle');
            navToggles.forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    const group = this.closest('.nav-group');
                    if (group) {
                        const isOpen = group.classList.contains('open');
                        const sidebar = document.getElementById('platformSidebar');
                        // True accordion behavior: collapse all other open groups
                        sidebar.querySelectorAll('.nav-group.open').forEach(function (other) {
                            if (other !== group) {
                                other.classList.remove('open');
                                const otherToggle = other.querySelector('.nav-group-toggle');
                                if (otherToggle) otherToggle.setAttribute('aria-expanded', 'false');
                            }
                        });
                        if (isOpen) {
                            group.classList.remove('open');
                            this.setAttribute('aria-expanded', 'false');
                        } else {
                            group.classList.add('open');
                            this.setAttribute('aria-expanded', 'true');
                        }
                    }
                });
            });

            // Mobile toggle
            const mobileBtn = document.getElementById('platformMobileToggle');
            const sidebar = document.getElementById('platformSidebar');
            const backdrop = document.getElementById('platformBackdrop');

            if (mobileBtn && sidebar) {
                mobileBtn.addEventListener('click', function () {
                    sidebar.classList.toggle('open');
                    if (backdrop) backdrop.classList.toggle('open');
                });
            }

            if (backdrop) {
                backdrop.addEventListener('click', function () {
                    if (sidebar) sidebar.classList.remove('open');
                    backdrop.classList.remove('open');
                });
            }

            // Backward compatibility: If an old link points to /platform/profile#security, forward to dedicated page
            if (window.location.pathname.endsWith('/platform/profile') && window.location.hash === '#security') {
                window.location.replace("{{ route('platform.profile.security') }}");
            }
        });
    </script>

    <script src="{{ asset('js/password-toggle.js') }}"></script>
    @stack('scripts')
</body>
</html>
