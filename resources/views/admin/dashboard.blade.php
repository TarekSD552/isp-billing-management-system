@extends('layouts.app')

@section('title', __('dashboard.title'))

@section('content')
<!-- Page Header / Command Center -->
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                <h1 class="rd-page-title" style="margin-bottom: 0;">{{ tenant('name') ?? setting('isp_name', 'Rongdhonu.net') }} {{ __('dashboard.command_center') }}</h1>
                <span class="rd-badge {{ $networkStats['online_routers'] > 0 ? 'badge-success' : 'badge-primary' }}" style="font-size: 0.72rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.15rem 0.5rem;">
                    <span class="pulse-dot"></span>{{ __('dashboard.system_operational') ?? 'System Operational' }}
                </span>
            </div>
            <p class="rd-page-subtitle">{{ __('dashboard.subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('customers.create'))
        <a href="{{ route('admin.customers.create') }}" class="rd-btn rd-btn-primary" id="dashboard-register-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('dashboard.register_subscriber') }}</span>
        </a>
        @endif
        <a href="{{ route('admin.customers.index') }}" class="rd-btn rd-btn-outline" id="dashboard-subscribers-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
            </svg>
            <span>{{ __('dashboard.subscribers') }} ({{ number_format($customerStats['total']) }})</span>
        </a>
    </div>
</div>

<!-- =========================================================================
     SECTION 2 — LIVE NETWORK TRAFFIC (REPOSITIONED TO TOP COMMAND CENTER)
     Polls /admin/network/aggregate-traffic every 5 seconds.
     Zero Fake Data: All bps values come from live RouterOS queries.
     ========================================================================= -->
<div class="mb-4" id="dashboard-live-traffic-section">
    <div class="dashboard-section-header">
        <div class="dashboard-section-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span>{{ __('dashboard.live_network_traffic') }}</span>
            <span class="pulse-dot" style="background: #10b981; width: 6px; height: 6px;"></span>
        </div>
        <div class="dashboard-section-subtitle">{{ __('dashboard.live_network_subtitle') }}</div>
    </div>

    <div class="rd-card" style="padding: 0; overflow: hidden;">
        <!-- Header Row -->
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.85rem 1.35rem; border-bottom: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <span id="agg-status-badge" class="rd-badge badge-neutral">{{ __('dashboard.connecting') }}</span>
                <span id="agg-last-updated" style="font-size: 0.72rem; color: var(--text-muted);"></span>
            </div>
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('network.view'))
            <a href="{{ route('admin.network.monitoring.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.78rem;">
                {{ __('dashboard.full_network_monitor') }} &rarr;
            </a>
            @endif
        </div>

        <div style="padding: 1.15rem 1.35rem;">
            <!-- Aggregate Gauges -->
            <div class="lbw-gauges" style="margin-bottom: 1.15rem;">
                <div class="lbw-gauge lbw-gauge-down">
                    <div class="lbw-gauge-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1v13zm0 0v3"/>
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div class="lbw-gauge-label">{{ __('dashboard.total_download') }}</div>
                        <div class="lbw-gauge-value" id="agg-dl-human">&mdash;</div>
                        <div class="lbw-gauge-bar-wrap"><div class="lbw-gauge-bar lbw-gauge-bar-down" id="agg-dl-bar" style="width:0%"></div></div>
                    </div>
                </div>
                <div class="lbw-gauge lbw-gauge-up">
                    <div class="lbw-gauge-icon" style="color: #a78bfa;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8s1 1 4 1 5-2 8-2 4 1 4 1V21s-1-1-4-1-5 2-8 2-4-1-4-1V8zm0 0V5"/>
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div class="lbw-gauge-label">{{ __('dashboard.total_upload') }}</div>
                        <div class="lbw-gauge-value lbw-gauge-value-up" id="agg-ul-human">&mdash;</div>
                        <div class="lbw-gauge-bar-wrap"><div class="lbw-gauge-bar lbw-gauge-bar-up" id="agg-ul-bar" style="width:0%"></div></div>
                    </div>
                </div>
                <div class="lbw-gauge">
                    <div class="lbw-gauge-icon" style="color: #34d399;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18" />
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div class="lbw-gauge-label" style="display: flex; align-items: center; justify-content: space-between;">
                            <span>{{ __('dashboard.router_status') }}</span>
                            @if(($networkStats['online_routers'] ?? 0) > 0)
                            <span class="pulse-dot" style="background:#10b981; width:5px; height:5px;"></span>
                            @endif
                        </div>
                        <div id="agg-router-summary" class="lbw-session-info">
                            <span style="color: var(--text-muted); font-size: 0.82rem;">{{ __('dashboard.querying_routers') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chart -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                <span style="font-size: 0.75rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em;">{{ __('dashboard.aggregate_traffic') }}</span>
                <div style="display: flex; gap: 0.85rem; font-size: 0.72rem;">
                    <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width:10px;height:3px;background:#06b6d4;display:inline-block;border-radius:2px;"></span> {{ __('dashboard.download') }}</span>
                    <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width:10px;height:3px;background:#a78bfa;display:inline-block;border-radius:2px;"></span> {{ __('dashboard.upload') }}</span>
                </div>
            </div>
            <div style="position:relative; width:100%; height:135px;">
                <canvas id="aggTrafficChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     SECTION 3 — CORE SUBSCRIBER KPIs (Balanced 4x2 Grid)
     ========================================================================= -->
<div class="dashboard-section-header">
    <div class="dashboard-section-title">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
        </svg>
        <span>{{ __('dashboard.telemetry_overview') }}</span>
    </div>
    <div class="dashboard-section-subtitle">{{ __('dashboard.telemetry_subtitle') }}</div>
</div>

<!-- Row 1: Primary Lifecycle Metrics (4 Cards) -->
<div class="stat-grid" style="margin-bottom: 1.25rem;">
    <!-- 1. Total Subscribers -->
    <a href="{{ route('admin.customers.index') }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.total_subscribers') }}</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value">{{ number_format($customerStats['total']) }}</div>
            <svg width="68" height="28" viewBox="0 0 74 32" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                <defs>
                    <linearGradient id="sparkPurple" x1="0" y1="0" x2="0" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#818CF8" stop-opacity="0.4"/>
                        <stop offset="1" stop-color="#818CF8" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>
                <path d="M0 22C10 22 18 16 28 17C38 18 44 8 54 9C64 10 68 4 74 4V32H0V22Z" fill="url(#sparkPurple)"/>
                <path d="M0 22C10 22 18 16 28 17C38 18 44 8 54 9C64 10 68 4 74 4" stroke="#818CF8" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="stat-subtext">
            <span style="color: var(--success); font-weight: 600;">+{{ $customerStats['new_today'] }} {{ __('dashboard.new_today') }}</span> &bull; 
            <span style="color: var(--primary-light); font-weight: 600;">+{{ $customerStats['new_this_month'] }} {{ __('dashboard.new_this_month') }}</span> &bull;
            <span>{{ $customerStats['pending'] }} {{ __('common.pending') }}</span>
        </div>
    </a>

    <!-- 2. Active Subscribers -->
    <a href="{{ route('admin.customers.index', ['status' => 'active']) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.active_subscribers') }}</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--success);">{{ number_format($customerStats['active']) }}</div>
            <svg width="68" height="28" viewBox="0 0 74 32" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                <defs>
                    <linearGradient id="sparkGreen" x1="0" y1="0" x2="0" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#10B981" stop-opacity="0.4"/>
                        <stop offset="1" stop-color="#10B981" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>
                <path d="M0 24C12 24 16 14 26 15C36 16 42 6 52 7C62 8 66 2 74 2V32H0V24Z" fill="url(#sparkGreen)"/>
                <path d="M0 24C12 24 16 14 26 15C36 16 42 6 52 7C62 8 66 2 74 2" stroke="#10B981" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="stat-subtext">
            <span style="color: var(--success); font-weight: 600;"><span class="pulse-dot"></span>{{ $customerStats['online'] }} {{ __('common.online') }}</span> &bull;
            <span>{{ $customerStats['offline'] }} {{ __('common.offline') }}</span> &bull;
            <span>{{ $customerStats['inactive'] }} {{ __('common.inactive') }}</span>
        </div>
    </a>

    <!-- 3. New Customers Today -->
    <a href="{{ route('admin.customers.index', ['created_at' => now('Asia/Dhaka')->toDateString()]) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card" id="dashboard-new-customers-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.new_customers_today') }}</span>
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.25);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.765z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: #10b981;">{{ number_format($customerStats['new_today']) }}</div>
            <svg width="68" height="28" viewBox="0 0 74 32" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                <defs>
                    <linearGradient id="sparkEmerald" x1="0" y1="0" x2="0" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#10B981" stop-opacity="0.4"/>
                        <stop offset="1" stop-color="#10B981" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>
                <path d="M0 24C12 24 16 14 26 15C36 16 42 6 52 7C62 8 66 2 74 2V32H0V24Z" fill="url(#sparkEmerald)"/>
                <path d="M0 24C12 24 16 14 26 15C36 16 42 6 52 7C62 8 66 2 74 2" stroke="#10B981" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="stat-subtext">
            <span style="color: var(--primary-light); font-weight: 600;">+{{ $customerStats['new_this_month'] }} {{ __('dashboard.new_this_month') }}</span> &bull;
            <span>{{ __('dashboard.subscribers') }}</span>
        </div>
    </a>

    <!-- 4. Suspended Lines -->
    <a href="{{ route('admin.customers.index', ['status' => 'suspended']) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.suspended_lines') }}</span>
            <div class="stat-icon danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--danger);">{{ number_format($customerStats['suspended']) }}</div>
            <svg width="68" height="28" viewBox="0 0 74 32" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                <defs>
                    <linearGradient id="sparkRed" x1="0" y1="0" x2="0" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#EF4444" stop-opacity="0.35"/>
                        <stop offset="1" stop-color="#EF4444" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>
                <path d="M0 10C12 10 20 18 30 16C40 14 48 24 58 22C66 20 70 26 74 26V32H0V10Z" fill="url(#sparkRed)"/>
                <path d="M0 10C12 10 20 18 30 16C40 14 48 24 58 22C66 20 70 26 74 26" stroke="#EF4444" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="stat-subtext">
            <span>{{ __('dashboard.suspended_desc') }}</span>
        </div>
    </a>
</div>

<!-- Row 2: Secondary Operational Status Metrics (4 Cards) -->
<div class="stat-grid" style="margin-bottom: 1.5rem;">
    <!-- 5. Expired Lines -->
    <a href="{{ route('admin.customers.index', ['status' => 'expired']) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.expired_lines') }}</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--warning);">{{ number_format($customerStats['expired']) }}</div>
            <svg width="68" height="28" viewBox="0 0 74 32" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                <defs>
                    <linearGradient id="sparkAmber" x1="0" y1="0" x2="0" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#F59E0B" stop-opacity="0.35"/>
                        <stop offset="1" stop-color="#F59E0B" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>
                <path d="M0 16C12 16 20 22 30 20C40 18 48 24 58 22C66 20 70 14 74 14V32H0V16Z" fill="url(#sparkAmber)"/>
                <path d="M0 16C12 16 20 22 30 20C40 18 48 24 58 22C66 20 70 14 74 14" stroke="#F59E0B" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="stat-subtext">
            <span>{{ __('dashboard.today') }}: <strong>{{ $customerStats['expired_today'] }}</strong></span> &bull; 
            <span>1d: <strong>{{ $customerStats['expired_1_day'] }}</strong></span> &bull; 
            <span>2d: <strong>{{ $customerStats['expired_2_days'] }}</strong></span> &bull; 
            <span>7d: <strong>{{ $customerStats['expired_7_days'] }}</strong></span>
        </div>
    </a>

    <!-- 6. Expiring Soon (7 Days) -->
    <a href="{{ route('admin.customers.index', ['expiry' => 'expiring_7_days']) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.expiring_soon') ?? 'Expiring Soon (7d)' }}</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--cyan-fiber);">{{ number_format($customerStats['expiring_7_days']) }}</div>
            <svg width="68" height="28" viewBox="0 0 74 32" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                <defs>
                    <linearGradient id="sparkCyan" x1="0" y1="0" x2="0" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#06B6D4" stop-opacity="0.35"/>
                        <stop offset="1" stop-color="#06B6D4" stop-opacity="0.0"/>
                    </linearGradient>
                </defs>
                <path d="M0 24C12 24 20 16 30 18C40 20 48 10 58 12C66 14 70 6 74 6V32H0V24Z" fill="url(#sparkCyan)"/>
                <path d="M0 24C12 24 20 16 30 18C40 20 48 10 58 12C66 14 70 6 74 6" stroke="#06B6D4" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="stat-subtext">
            <span>{{ __('dashboard.today') }}: <strong>{{ $customerStats['expiring_today'] }}</strong></span> &bull; 
            <span>+1d: <strong>{{ $customerStats['expiring_tomorrow'] }}</strong></span> &bull; 
            <span>+2d: <strong>{{ $customerStats['expiring_2_days'] }}</strong></span> &bull; 
            <span>+3d: <strong>{{ $customerStats['expiring_3_days'] }}</strong></span>
        </div>
    </a>

    <!-- 7. Pending Activations -->
    <a href="{{ route('admin.customers.index', ['status' => 'pending']) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.pending_activations') ?? 'Pending Activations' }}</span>
            <div class="stat-icon" style="background: rgba(148, 163, 184, 0.12); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--text-main);">{{ number_format($customerStats['pending']) }}</div>
            <div class="rd-badge badge-neutral" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;">{{ __('common.pending') }}</div>
        </div>
        <div class="stat-subtext">
            <span>Customers awaiting line provisioning or first recharge</span>
        </div>
    </a>

    <!-- 8. Open Complaints -->
    <a href="{{ route('admin.tickets.index') }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.open_complaints_count') ?? 'Open Complaints' }}</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: {{ $openComplaintsCount > 0 ? 'var(--warning)' : 'var(--success)' }};">
                {{ number_format($openComplaintsCount) }}
            </div>
            <div class="rd-badge {{ $openComplaintsCount > 0 ? 'badge-warning' : 'badge-success' }}" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;">
                {{ $openComplaintsCount > 0 ? 'Active Issues' : 'All Clear' }}
            </div>
        </div>
        <div class="stat-subtext">
            <span>Customer support tickets requiring technical resolution</span>
        </div>
    </a>
</div>

<!-- =========================================================================
     SECTION 4 — CUSTOMER EXPIRY TELEMETRY RADAR (Compact Dual-Group Widget)
     ========================================================================= -->
<div class="expiry-radar-card telemetry-radar-card">
    <div class="expiry-radar-header">
        <div style="display: flex; align-items: center; gap: 0.55rem;">
            <div class="radar-header-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <strong style="font-size: 0.92rem; color: var(--text-main); font-weight: 700;">{{ __('dashboard.expiry_telemetry_radar') }}</strong>
                <span class="sr-only">Subscription Expiry Telemetry Radar</span>
                <span style="font-size: 0.73rem; color: var(--text-dim); margin-left: 0.4rem;">{{ __('dashboard.timezone_note') }}</span>
            </div>
        </div>
        <div style="display: flex; gap: 0.75rem; font-size: 0.75rem; align-items: center;">
            <span style="color: var(--danger); font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--danger);"></span>
                {{ __('dashboard.past_expirations') }}
            </span>
            <span style="color: var(--text-dim);">&bull;</span>
            <span style="color: var(--cyan-fiber); font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--cyan-fiber);"></span>
                {{ __('dashboard.upcoming_expirations') }}
            </span>
        </div>
    </div>

    <div class="expiry-dual-grid">
        <!-- Group 1: Past Expirations -->
        <div class="expiry-group past-group">
            <div class="expiry-group-header">
                <span style="font-size: 0.72rem; font-weight: 700; color: var(--danger); text-transform: uppercase; letter-spacing: 0.05em;">
                    {{ __('dashboard.past_expirations_group') ?? 'Past Expirations' }}
                </span>
                <span class="rd-badge badge-danger" style="font-size: 0.68rem; padding: 0.1rem 0.45rem; font-weight: 700;">
                    {{ $customerStats['total_expired'] }} {{ __('common.total') }}
                </span>
            </div>
            <div class="expiry-mini-grid">
                <a href="{{ route('admin.customers.index', ['expiry' => 'expired_today']) }}" class="expiry-mini-box past-danger">
                    <span class="expiry-mini-label">{{ __('dashboard.expired_today') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expired_today'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expired_1_day']) }}" class="expiry-mini-box past-danger">
                    <span class="expiry-mini-label">{{ __('dashboard.day_ago') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expired_1_day'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expired_2_days']) }}" class="expiry-mini-box past-danger">
                    <span class="expiry-mini-label">{{ __('dashboard.days_ago_2') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expired_2_days'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expired_3_days']) }}" class="expiry-mini-box past-danger">
                    <span class="expiry-mini-label">{{ __('dashboard.days_ago_3') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expired_3_days'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expired_7_days']) }}" class="expiry-mini-box past-danger">
                    <span class="expiry-mini-label">{{ __('dashboard.days_ago_7') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expired_7_days'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expired_this_month']) }}" class="expiry-mini-box past-warning">
                    <span class="expiry-mini-label">{{ __('dashboard.month_expired') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expired_this_month'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'total_expired']) }}" class="expiry-mini-box past-warning">
                    <span class="expiry-mini-label">{{ __('dashboard.total_expired') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['total_expired'] }}</span>
                </a>
            </div>
        </div>

        <!-- Group 2: Upcoming Expirations -->
        <div class="expiry-group upcoming-group">
            <div class="expiry-group-header">
                <span style="font-size: 0.72rem; font-weight: 700; color: var(--cyan-fiber); text-transform: uppercase; letter-spacing: 0.05em;">
                    {{ __('dashboard.upcoming_expirations_group') ?? 'Upcoming Expirations' }}
                </span>
                <span class="rd-badge badge-info" style="font-size: 0.68rem; padding: 0.1rem 0.45rem; font-weight: 700;">
                    {{ $customerStats['expiring_7_days'] }} in 7d
                </span>
            </div>
            <div class="expiry-mini-grid">
                <a href="{{ route('admin.customers.index', ['expiry' => 'expiring_today']) }}" class="expiry-mini-box upcoming-cyan">
                    <span class="expiry-mini-label">{{ __('dashboard.expiring_today') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expiring_today'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expiring_tomorrow']) }}" class="expiry-mini-box upcoming-cyan">
                    <span class="expiry-mini-label">{{ __('dashboard.tomorrow') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expiring_tomorrow'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expiring_2_days']) }}" class="expiry-mini-box upcoming-cyan">
                    <span class="expiry-mini-label">{{ __('dashboard.in_2_days') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expiring_2_days'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expiring_3_days']) }}" class="expiry-mini-box upcoming-cyan">
                    <span class="expiry-mini-label">{{ __('dashboard.in_3_days') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expiring_3_days'] }}</span>
                </a>
                <a href="{{ route('admin.customers.index', ['expiry' => 'expiring_7_days']) }}" class="expiry-mini-box upcoming-cyan">
                    <span class="expiry-mini-label">{{ __('dashboard.in_7_days') }}</span>
                    <span class="expiry-mini-value">{{ $customerStats['expiring_7_days'] }}</span>
                </a>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()?->hasPermission('finance.view') || auth()->user()?->hasPermission('billing.view'))
<!-- =========================================================================
     SECTION 5 — FINANCIAL KPI ROW (Balanced 4x2 Grid)
     ========================================================================= -->
<div class="dashboard-section-header">
    <div class="dashboard-section-title">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ __('dashboard.financial_summary') ?? 'Financial Overview' }}</span>
    </div>
    <div class="dashboard-section-subtitle">{{ __('dashboard.financial_summary_sub') ?? 'Real revenue collections, ledger transactions, and cash flow' }}</div>
</div>

<!-- Financial Row 1: Collections & Dues (4 Cards) -->
<div class="stat-grid" style="margin-bottom: 1.25rem;">
    <!-- Today Collection -->
    <a href="{{ route('admin.payments.index', ['date' => now('Asia/Dhaka')->toDateString()]) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.today_collections') }}</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--success); font-family: var(--font-mono);">
                {{ currency_symbol() }}{{ number_format($billingStats['today_collection'], 2) }}
            </div>
        </div>
        <div class="stat-subtext">
            <span>{{ $billingStats['today_payment_customers'] }} {{ __('dashboard.subscribers_paid_today') }}</span>
        </div>
    </a>

    <!-- Monthly Collection -->
    <a href="{{ route('admin.payments.index') }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.collections') }} ({{ date('F Y') }})</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--primary-light); font-family: var(--font-mono);">
                {{ currency_symbol() }}{{ number_format($billingStats['monthly_collection'], 2) }}
            </div>
        </div>
        <div class="stat-subtext">
            <span>{{ $billingStats['monthly_payment_customers'] }} {{ __('dashboard.paying_subscribers') }}</span>
        </div>
    </a>

    <!-- Outstanding Subscriber Dues -->
    <a href="{{ route('admin.bills.index', ['status' => 'unpaid']) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.outstanding_dues') }}</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--warning); font-family: var(--font-mono);">
                {{ currency_symbol() }}{{ number_format($billingStats['total_due'], 2) }}
            </div>
        </div>
        <div class="stat-subtext">
            <span>{{ __('dashboard.uncollected_arrears') }}</span>
        </div>
    </a>

    <!-- Payment Verification Slips -->
    <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.payment_slips') }}</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-2.18 7.37a9.38 9.38 0 01-4.07 0 9.06 9.06 0 01-3.66-1.53 9.06 9.06 0 01-2.48-2.92 9.03 9.03 0 010-7.34 9.06 9.06 0 012.48-2.92 9.06 9.06 0 013.66-1.53 9.38 9.38 0 014.07 0 9.06 9.06 0 013.66 1.53 9.06 9.06 0 012.48-2.92 9.03 9.03 0 010 7.34 9.06 9.06 0 01-2.48 2.92 9.06 9.06 0 01-3.66 1.53z" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--cyan-fiber);">
                {{ number_format($billingStats['pending_payments']) }}
            </div>
        </div>
        <div class="stat-subtext">
            <span style="color: var(--success);">{{ $billingStats['approved_payments'] }} {{ __('common.approved') }}</span> &bull; 
            <span style="color: var(--danger);">{{ $billingStats['rejected_payments'] }} {{ __('common.rejected') }}</span> &bull;
            <span style="color: var(--cyan-fiber);">{{ __('dashboard.verify') }} &rarr;</span>
        </div>
    </a>
</div>

<!-- Financial Row 2: Recharge, Income, Expense, Net Cash Flow (4 Cards) -->
<div class="stat-grid" style="margin-bottom: 1.5rem;">
    <!-- Today's Recharge Activity -->
    <a href="{{ route('admin.recharges.index', ['date' => now('Asia/Dhaka')->toDateString()]) }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card" id="dashboard-today-recharged-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.today_recharged_customers') ?? "Today's Recharged Customers" }}</span>
            <div class="stat-icon" style="background: rgba(6, 182, 212, 0.12); color: #06b6d4; border: 1px solid rgba(6, 182, 212, 0.25);">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: #06b6d4; font-family: var(--font-mono);">
                {{ number_format($billingStats['today_recharged_customers'] ?? 0) }}
            </div>
        </div>
        <div class="stat-subtext">
            <span>{{ $billingStats['today_total_recharges'] ?? 0 }} {{ __('dashboard.total_recharges') }} &bull; {{ currency_symbol() }}{{ number_format($billingStats['today_recharge_amount'] ?? 0, 2) }}</span>
        </div>
    </a>

    <!-- Today's Income -->
    <a href="{{ route('admin.income.index') }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.today_income') ?? "Today's Income" }}</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--success); font-family: var(--font-mono);">
                {{ currency_symbol() }}{{ number_format($billingStats['today_income'] ?? 0, 2) }}
            </div>
        </div>
        <div class="stat-subtext">
            <span>{{ __('dashboard.ledger_income') ?? 'Recorded ledger income today' }}</span>
        </div>
    </a>

    <!-- Today's Expense -->
    <a href="{{ route('admin.expense.index') }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.today_expense') ?? "Today's Expense" }}</span>
            <div class="stat-icon danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            <div class="stat-value" style="color: var(--danger); font-family: var(--font-mono);">
                {{ currency_symbol() }}{{ number_format($billingStats['today_expense'] ?? 0, 2) }}
            </div>
        </div>
        <div class="stat-subtext">
            <span>{{ __('dashboard.ledger_expense') ?? 'Recorded ledger expenses today' }}</span>
        </div>
    </a>

    <!-- Net Cash Flow -->
    <a href="{{ route('admin.finance.summary') }}" style="text-decoration: none; color: inherit; display: block;" class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('dashboard.net_cash_flow') ?? 'Net Cash Flow' }}</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M3 12h18M3 18h18" />
                </svg>
            </div>
        </div>
        <div class="stat-card-main">
            @php $netCash = $billingStats['today_net_cash_flow'] ?? 0; @endphp
            <div class="stat-value" style="color: {{ $netCash >= 0 ? 'var(--primary-light)' : 'var(--danger)' }}; font-family: var(--font-mono);">
                {{ currency_symbol() }}{{ number_format($netCash, 2) }}
            </div>
        </div>
        <div class="stat-subtext">
            <span>{{ __('dashboard.net_balance') ?? 'Today income minus expense' }}</span>
        </div>
    </a>
</div>
@endif

<!-- =========================================================================
     SECTION 6 — PAYMENT CHANNEL COLLECTIONS (Real Approved Collections)
     ========================================================================= -->
<div class="rd-card mb-4" style="padding: 1.15rem 1.35rem;" id="dashboard-payment-methods-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem; flex-wrap: wrap; gap: 0.5rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            <div>
                <strong style="font-size: 0.92rem; color: var(--text-main);">{{ __('dashboard.payment_methods_today') ?? 'Payment Channel Collections (Today)' }}</strong>
                <span style="font-size: 0.75rem; color: var(--text-dim); margin-left: 0.4rem;">Real approved customer collections across channels</span>
            </div>
        </div>
        <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">{{ date('d M, Y') }}</span>
    </div>

    @php
        $pm = $billingStats['payment_methods_today'] ?? [];
    @endphp
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.85rem;">
        <!-- Cash Payments -->
        <div style="background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: var(--radius-md); padding: 0.85rem 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                <span style="font-size: 0.78rem; font-weight: 600; color: #10b981;">{{ __('dashboard.cash_payments') ?? 'Cash Collections' }}</span>
                <span class="rd-badge badge-success" style="font-size: 0.68rem; padding: 0.08rem 0.35rem;">{{ $pm['cash']['count'] ?? 0 }}</span>
            </div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main);">
                {{ currency_symbol() }}{{ number_format($pm['cash']['amount'] ?? 0, 2) }}
            </div>
        </div>

        <!-- bKash Payments -->
        <div style="background: rgba(225, 29, 72, 0.05); border: 1px solid rgba(225, 29, 72, 0.2); border-radius: var(--radius-md); padding: 0.85rem 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                <span style="font-size: 0.78rem; font-weight: 600; color: #f43f5e;">{{ __('dashboard.bkash_payments') ?? 'bKash Collections' }}</span>
                <span class="rd-badge" style="background: rgba(225, 29, 72, 0.15); color: #fb7185; font-size: 0.68rem; padding: 0.08rem 0.35rem;">{{ $pm['bkash']['count'] ?? 0 }}</span>
            </div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main);">
                {{ currency_symbol() }}{{ number_format($pm['bkash']['amount'] ?? 0, 2) }}
            </div>
        </div>

        <!-- Nagad Payments -->
        <div style="background: rgba(249, 115, 22, 0.05); border: 1px solid rgba(249, 115, 22, 0.2); border-radius: var(--radius-md); padding: 0.85rem 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                <span style="font-size: 0.78rem; font-weight: 600; color: #fb923c;">{{ __('dashboard.nagad_payments') ?? 'Nagad Collections' }}</span>
                <span class="rd-badge" style="background: rgba(249, 115, 22, 0.15); color: #fb923c; font-size: 0.68rem; padding: 0.08rem 0.35rem;">{{ $pm['nagad']['count'] ?? 0 }}</span>
            </div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main);">
                {{ currency_symbol() }}{{ number_format($pm['nagad']['amount'] ?? 0, 2) }}
            </div>
        </div>

        <!-- Rocket Payments -->
        <div style="background: rgba(147, 51, 234, 0.05); border: 1px solid rgba(147, 51, 234, 0.2); border-radius: var(--radius-md); padding: 0.85rem 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                <span style="font-size: 0.78rem; font-weight: 600; color: #c084fc;">{{ __('dashboard.rocket_payments') ?? 'Rocket Collections' }}</span>
                <span class="rd-badge" style="background: rgba(147, 51, 234, 0.15); color: #c084fc; font-size: 0.68rem; padding: 0.08rem 0.35rem;">{{ $pm['rocket']['count'] ?? 0 }}</span>
            </div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main);">
                {{ currency_symbol() }}{{ number_format($pm['rocket']['amount'] ?? 0, 2) }}
            </div>
        </div>

        <!-- Card Payments -->
        <div style="background: rgba(6, 182, 212, 0.05); border: 1px solid rgba(6, 182, 212, 0.2); border-radius: var(--radius-md); padding: 0.85rem 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                <span style="font-size: 0.78rem; font-weight: 600; color: #06b6d4;">{{ __('dashboard.card_payments') ?? 'Card Payments' }}</span>
                <span class="rd-badge badge-info" style="font-size: 0.68rem; padding: 0.08rem 0.35rem;">{{ $pm['card']['count'] ?? 0 }}</span>
            </div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main);">
                {{ currency_symbol() }}{{ number_format($pm['card']['amount'] ?? 0, 2) }}
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     SECTION 7 — VISUAL TELEMETRY & REVENUE TRENDS (Financial Analytics)
     ========================================================================= -->
<div class="dashboard-section-header">
    <div class="dashboard-section-title">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
        </svg>
        <span>{{ __('dashboard.visual_analytics') }}</span>
    </div>
    <div class="dashboard-section-subtitle">{{ __('dashboard.visual_subtitle') }}</div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.25rem; margin-bottom: 1.75rem;">
    <!-- Chart 1: 14-Day Daily Revenue Collection Trend -->
    <div class="rd-card" style="display: flex; flex-direction: column;">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.281m5.94 2.28l-.008 6.368" />
                </svg>
                <span>{{ __('dashboard.daily_collections_trend') }}</span>
            </div>
            <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">{{ __('dashboard.timeline_14_day') }}</span>
        </div>
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; flex: 1; display: flex; flex-direction: column; justify-content: center;">
            <div style="height: 220px; position: relative;">
                <canvas id="paymentTrendCanvas" height="220"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart 2: Bill Status Breakdown (Paid / Partial / Due) -->
    <div class="rd-card" style="display: flex; flex-direction: column;">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--warning);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" />
                </svg>
                <span>{{ __('dashboard.bill_settlement_ratio') }}</span>
            </div>
            <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">{{ $chartData['bills_breakdown']['total'] }} {{ __('dashboard.invoices') }}</span>
        </div>
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;">
            @php
                $paidCount = $chartData['bills_breakdown']['paid'];
                $partialCount = $chartData['bills_breakdown']['partial'];
                $unpaidCount = $chartData['bills_breakdown']['unpaid'];
                $totalBillsCount = $paidCount + $partialCount + $unpaidCount;
                $paidRatio = $totalBillsCount > 0 ? round(($paidCount / $totalBillsCount) * 100) : 0;
            @endphp

            @if($totalBillsCount > 0)
            <div style="position: relative; width: 130px; height: 130px; margin-bottom: 1rem;">
                <svg width="130" height="130" viewBox="0 0 130 130">
                    <circle cx="65" cy="65" r="50" fill="none" stroke="rgba(255, 255, 255, 0.06)" stroke-width="14"/>
                    <circle cx="65" cy="65" r="50" fill="none" stroke="#10B981" stroke-width="14"
                            stroke-dasharray="{{ ($paidCount / $totalBillsCount) * 314.15 }} 314.15"
                            stroke-linecap="round" style="transform: rotate(-90deg); transform-origin: 50% 50%;"/>
                    <circle cx="65" cy="65" r="50" fill="none" stroke="#F59E0B" stroke-width="14"
                            stroke-dasharray="{{ ($partialCount / $totalBillsCount) * 314.15 }} 314.15"
                            stroke-dashoffset="-{{ ($paidCount / $totalBillsCount) * 314.15 }}"
                            stroke-linecap="round" style="transform: rotate(-90deg); transform-origin: 50% 50%;"/>
                    <circle cx="65" cy="65" r="50" fill="none" stroke="#EF4444" stroke-width="14"
                            stroke-dasharray="{{ ($unpaidCount / $totalBillsCount) * 314.15 }} 314.15"
                            stroke-dashoffset="-{{ (($paidCount + $partialCount) / $totalBillsCount) * 314.15 }}"
                            stroke-linecap="round" style="transform: rotate(-90deg); transform-origin: 50% 50%;"/>
                </svg>
                <div style="position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                    <span style="font-size: 1.35rem; font-weight: 800; color: #FFFFFF;">{{ $paidRatio }}%</span>
                    <span style="font-size: 0.65rem; color: var(--text-dim); text-transform: uppercase;">{{ __('common.paid') }}</span>
                </div>
            </div>
            <div style="width: 100%; display: flex; justify-content: space-around; font-size: 0.78rem;">
                <div style="text-align: center;">
                    <div style="color: #10B981; font-weight: 700;">{{ $paidCount }}</div>
                    <div style="color: var(--text-muted); font-size: 0.7rem;">{{ __('common.paid') }}</div>
                </div>
                <div style="text-align: center;">
                    <div style="color: #F59E0B; font-weight: 700;">{{ $partialCount }}</div>
                    <div style="color: var(--text-muted); font-size: 0.7rem;">{{ __('common.partial') }}</div>
                </div>
                <div style="text-align: center;">
                    <div style="color: #EF4444; font-weight: 700;">{{ $unpaidCount }}</div>
                    <div style="color: var(--text-muted); font-size: 0.7rem;">{{ __('common.unpaid') }}</div>
                </div>
            </div>
            @else
            <div class="rd-empty-state" style="padding: 1.5rem 0.5rem;">
                <p class="empty-desc" style="font-size: 0.82rem; margin-bottom: 0;">No invoice records generated yet.</p>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- =========================================================================
     SECTION 8 — MIKROTIK & FIBER INFRASTRUCTURE
     ========================================================================= -->
<div class="dashboard-network-widget mb-4" style="border-left: 3px solid {{ $networkStats['online_routers'] > 0 ? 'var(--success)' : ($networkStats['total_routers'] > 0 ? 'var(--danger)' : 'var(--warning)') }};">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding: 1.15rem 1.35rem;">
        <div style="display: flex; align-items: center; gap: 0.9rem; min-width: 0;">
            <div style="width: 42px; height: 42px; border-radius: 12px; background: rgba(6, 182, 212, 0.12); border: 1px solid rgba(6, 182, 212, 0.25); display: flex; align-items: center; justify-content: center; color: var(--cyan-fiber); flex-shrink: 0; box-shadow: 0 0 16px rgba(6, 182, 212, 0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a3 3 0 012.4-1.35h7.7a3 3 0 012.4 1.35l2.1 3.45a4.5 4.5 0 01.9 2.7m-16.5 0h16.5" />
                </svg>
            </div>
            <div style="min-width: 0;">
                <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                    <span style="font-weight: 700; font-size: 0.98rem; color: var(--text-main);">{{ __('dashboard.mikrotik_fiber_infrastructure') }}</span>
                    <span class="rd-badge {{ $networkStats['online_routers'] > 0 ? 'badge-success' : ($networkStats['total_routers'] > 0 ? 'badge-danger' : 'badge-neutral') }}">
                        <span class="pulse-dot"></span>{{ $networkStats['router_status_label'] }}
                    </span>
                    <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">
                        OLT: {{ $networkStats['olt_status_label'] }}
                    </span>
                </div>
                <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                    {{ $networkStats['router_message'] }} &bull; {{ __('dashboard.allocated_bandwidth') }}: <strong style="color: var(--cyan-fiber);">{{ $networkStats['total_bandwidth_mbps'] }} Mbps</strong>
                </div>
            </div>
        </div>
        <div style="display: flex; gap: 0.55rem; flex-wrap: wrap;">
            <a href="{{ route('admin.routers.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">
                {{ __('dashboard.routers') }} ({{ $networkStats['online_routers'] }}/{{ $networkStats['total_routers'] }})
            </a>
            <a href="{{ route('admin.olt.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">
                {{ __('navigation.olt_onu_fiber') }} ({{ $networkStats['online_olts'] }}/{{ $networkStats['total_olts'] }})
            </a>
            <a href="{{ route('admin.network.monitoring.index') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                {{ __('dashboard.live_traffic_monitor') }} &rarr;
            </a>
        </div>
    </div>

    <!-- =========================================================================
         FOUR REAL MIKROTIK MONITORING CARDS
         CPU Usage &bull; Router Memory &bull; Router Uptime &bull; Router Temperature
         Real RouterOS data only. Zero fake values. Truthful unavailable indicators.
         ========================================================================= -->
    @php
        $hardwareTelemetry = $hardwareTelemetry ?? [];
    @endphp
    <div style="padding: 0.5rem 1.35rem 0.85rem 1.35rem; border-bottom: 1px solid var(--border-subtle, rgba(148, 163, 184, 0.12)); margin-bottom: 0.75rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <span style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim);">
                    {{ __('dashboard.mikrotik_hardware_health') }}
                </span>
                @if($selectedRouter)
                    <span class="text-xs" style="color: var(--cyan-fiber); font-family: var(--font-mono); font-weight: 600;">[{{ $selectedRouter->name }}]</span>
                @endif
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span id="telemetry-last-sync" style="font-size: 0.72rem; color: var(--text-muted);">Live</span>
                <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" id="btn-refresh-telemetry" onclick="refreshHardwareTelemetry()" style="padding: 0.2rem 0.55rem; font-size: 0.72rem; cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>Refresh</span>
                </button>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.75rem;" id="dashboard-mikrotik-telemetry-grid">
            <!-- 1. CPU Usage -->
            <div class="rd-card" style="padding: 0.85rem 1rem; margin-bottom: 0; background: var(--bg-card, rgba(15, 23, 42, 0.45)); border: 1px solid var(--border-subtle, rgba(148, 163, 184, 0.15)); border-radius: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                    <span style="font-size: 0.75rem; font-weight: 600; color: var(--text-muted);">{{ __('dashboard.cpu_usage') }}</span>
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(6, 182, 212, 0.12); color: var(--cyan-fiber); display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                        </svg>
                    </div>
                </div>
                <div id="telemetry-cpu-val" style="font-size: 1.35rem; font-weight: 800; font-family: var(--font-mono); color: {{ isset($hardwareTelemetry['cpu_load']) && $hardwareTelemetry['cpu_load'] !== null ? ($hardwareTelemetry['cpu_load'] > 80 ? 'var(--danger)' : ($hardwareTelemetry['cpu_load'] > 50 ? 'var(--warning)' : 'var(--cyan-fiber)')) : 'var(--text-muted)' }};">
                    {{ isset($hardwareTelemetry['cpu_load']) && $hardwareTelemetry['cpu_load'] !== null ? $hardwareTelemetry['cpu_load'].'%' : 'Unavailable' }}
                </div>
                <!-- CPU Bar -->
                <div style="height: 5px; background: rgba(148, 163, 184, 0.15); border-radius: 9999px; margin: 0.45rem 0 0.35rem 0; overflow: hidden;">
                    <div id="telemetry-cpu-bar" style="height: 100%; width: {{ isset($hardwareTelemetry['cpu_load']) && $hardwareTelemetry['cpu_load'] !== null ? min(100, $hardwareTelemetry['cpu_load']) : 0 }}%; background: {{ isset($hardwareTelemetry['cpu_load']) && $hardwareTelemetry['cpu_load'] > 80 ? '#ef4444' : '#06b6d4' }}; transition: width 0.3s ease;"></div>
                </div>
                <div id="telemetry-cpu-sub" style="font-size: 0.72rem; color: var(--text-dim); display: flex; justify-content: space-between;">
                    <span>{{ $hardwareTelemetry['cpu_count'] ?? 1 }} {{ Str::plural('Core', $hardwareTelemetry['cpu_count'] ?? 1) }}</span>
                    <span>{{ !empty($hardwareTelemetry['cpu_frequency']) ? $hardwareTelemetry['cpu_frequency'].' MHz' : ($hardwareTelemetry['board_name'] ?? 'RouterOS') }}</span>
                </div>
            </div>

            <!-- 2. Router Memory -->
            <div class="rd-card" style="padding: 0.85rem 1rem; margin-bottom: 0; background: var(--bg-card, rgba(15, 23, 42, 0.45)); border: 1px solid var(--border-subtle, rgba(148, 163, 184, 0.15)); border-radius: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                    <span style="font-size: 0.75rem; font-weight: 600; color: var(--text-muted);">{{ __('dashboard.router_memory') }}</span>
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(167, 139, 250, 0.12); color: #a78bfa; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z" />
                        </svg>
                    </div>
                </div>
                <div id="telemetry-mem-val" style="font-size: 1.35rem; font-weight: 800; font-family: var(--font-mono); color: #a78bfa;">
                    @if(!empty($hardwareTelemetry['used_memory']))
                        {{ $hardwareTelemetry['used_memory'] }}
                    @elseif(!empty($hardwareTelemetry['total_memory']))
                        {{ $hardwareTelemetry['total_memory'] }}
                    @else
                        <span style="color: var(--text-muted); font-size: 1.1rem;">Unavailable</span>
                    @endif
                </div>
                <!-- RAM Bar -->
                <div style="height: 5px; background: rgba(148, 163, 184, 0.15); border-radius: 9999px; margin: 0.45rem 0 0.35rem 0; overflow: hidden;">
                    <div id="telemetry-mem-bar" style="height: 100%; width: {{ $hardwareTelemetry['memory_usage_percent'] ?? 0 }}%; background: #a78bfa; transition: width 0.3s ease;"></div>
                </div>
                <div id="telemetry-mem-sub" style="font-size: 0.72rem; color: var(--text-dim); display: flex; justify-content: space-between;">
                    <span>{{ !empty($hardwareTelemetry['memory_usage_percent']) ? $hardwareTelemetry['memory_usage_percent'].'% Used' : 'No Data' }}</span>
                    <span>Free: {{ $hardwareTelemetry['free_memory'] ?? '—' }}</span>
                </div>
            </div>

            <!-- 3. Router Uptime -->
            <div class="rd-card" style="padding: 0.85rem 1rem; margin-bottom: 0; background: var(--bg-card, rgba(15, 23, 42, 0.45)); border: 1px solid var(--border-subtle, rgba(148, 163, 184, 0.15)); border-radius: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                    <span style="font-size: 0.75rem; font-weight: 600; color: var(--text-muted);">{{ __('dashboard.router_uptime') }}</span>
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(16, 185, 129, 0.12); color: #10b981; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div id="telemetry-uptime-val" style="font-size: 1.25rem; font-weight: 800; font-family: var(--font-mono); color: {{ !empty($hardwareTelemetry['uptime']) ? '#10b981' : 'var(--text-muted)' }}; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $hardwareTelemetry['uptime'] ?? 'Unavailable' }}">
                    {{ $hardwareTelemetry['uptime'] ?: 'Unavailable' }}
                </div>
                <div style="margin: 0.45rem 0 0.35rem 0;">
                    @if(!empty($hardwareTelemetry['is_online']))
                        <span class="rd-badge badge-success" style="font-size: 0.68rem; padding: 0.1rem 0.45rem;"><span class="pulse-dot"></span> Online</span>
                    @else
                        <span class="rd-badge badge-neutral" style="font-size: 0.68rem; padding: 0.1rem 0.45rem;">Offline / Unreachable</span>
                    @endif
                </div>
                <div id="telemetry-uptime-sub" style="font-size: 0.72rem; color: var(--text-dim); display: flex; justify-content: space-between;">
                    <span>OS v{{ $hardwareTelemetry['version'] ?? '—' }}</span>
                    <span>{{ $hardwareTelemetry['identity'] ?? ($selectedRouter?->name ?? 'Router') }}</span>
                </div>
            </div>

            <!-- 4. Router Temperature (Real RouterOS Data / Truthful Unavailable) -->
            <div class="rd-card" style="padding: 0.85rem 1rem; margin-bottom: 0; background: var(--bg-card, rgba(15, 23, 42, 0.45)); border: 1px solid var(--border-subtle, rgba(148, 163, 184, 0.15)); border-radius: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                    <span style="font-size: 0.75rem; font-weight: 600; color: var(--text-muted);">{{ __('dashboard.router_temperature') }}</span>
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(245, 158, 11, 0.12); color: #f59e0b; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                </div>
                <div id="telemetry-temp-val" style="font-size: 1.35rem; font-weight: 800; font-family: var(--font-mono); color: {{ !empty($hardwareTelemetry['temperature_supported']) && $hardwareTelemetry['temperature'] !== null ? '#f59e0b' : 'var(--text-muted)' }};">
                    @if(!empty($hardwareTelemetry['temperature_supported']) && $hardwareTelemetry['temperature'] !== null)
                        {{ $hardwareTelemetry['temperature'] }}°C
                    @else
                        Unavailable
                    @endif
                </div>
                <div style="margin: 0.45rem 0 0.35rem 0;">
                    @if(!empty($hardwareTelemetry['temperature_supported']) && $hardwareTelemetry['temperature'] !== null)
                        <span class="rd-badge badge-success" style="font-size: 0.68rem; padding: 0.1rem 0.45rem;">Sensor Active</span>
                    @elseif(!empty($hardwareTelemetry['is_online']))
                        <span class="rd-badge badge-neutral" style="font-size: 0.68rem; padding: 0.1rem 0.45rem;" title="Hardware does not have a RouterOS thermal sensor">Not Supported on Hardware</span>
                    @else
                        <span class="rd-badge badge-danger" style="font-size: 0.68rem; padding: 0.1rem 0.45rem;">Router Offline</span>
                    @endif
                </div>
                <div id="telemetry-temp-sub" style="font-size: 0.72rem; color: var(--text-dim);">
                    @if(!empty($hardwareTelemetry['temperature_supported']))
                        <span>Thermal sensor healthy</span>
                    @elseif(!empty($hardwareTelemetry['board_name']))
                        <span>No sensor on {{ $hardwareTelemetry['board_name'] }}</span>
                    @else
                        <span>Metric Unavailable</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Explicit Hardware Node Statistics Grid (Total/Online/Offline Routers & OLTs) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.65rem; padding: 0.25rem 1.35rem 0.85rem 1.35rem;" id="dashboard-network-nodes-grid">
        <!-- Total Routers -->
        <a href="{{ route('admin.routers.index') }}" style="text-decoration: none; color: inherit; display: block; background: rgba(99, 102, 241, 0.06); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: var(--radius-md); padding: 0.65rem 0.85rem;">
            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">{{ __('dashboard.total_routers') }}</div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: var(--primary-light); margin-top: 0.15rem;" id="dash-stat-total-routers">
                {{ number_format($networkStats['total_routers']) }}
            </div>
        </a>

        <!-- Online Routers -->
        <a href="{{ route('admin.routers.index', ['status' => 'online']) }}" style="text-decoration: none; color: inherit; display: block; background: rgba(16, 185, 129, 0.06); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: var(--radius-md); padding: 0.65rem 0.85rem;">
            <div style="font-size: 0.72rem; color: #10b981; font-weight: 600;">{{ __('dashboard.online_routers') }}</div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: #10b981; margin-top: 0.15rem;" id="dash-stat-online-routers">
                {{ number_format($networkStats['online_routers']) }}
            </div>
        </a>

        <!-- Offline Routers -->
        <a href="{{ route('admin.routers.index', ['status' => 'offline']) }}" style="text-decoration: none; color: inherit; display: block; background: rgba(239, 68, 68, 0.06); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: var(--radius-md); padding: 0.65rem 0.85rem;">
            <div style="font-size: 0.72rem; color: #ef4444; font-weight: 600;">{{ __('dashboard.offline_routers') }}</div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: #ef4444; margin-top: 0.15rem;" id="dash-stat-offline-routers">
                {{ number_format($networkStats['offline_routers']) }}
            </div>
        </a>

        <!-- Total OLT -->
        <a href="{{ route('admin.olt.index') }}" style="text-decoration: none; color: inherit; display: block; background: rgba(6, 182, 212, 0.06); border: 1px solid rgba(6, 182, 212, 0.2); border-radius: var(--radius-md); padding: 0.65rem 0.85rem;">
            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 600;">{{ __('dashboard.total_olts') }}</div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: #06b6d4; margin-top: 0.15rem;" id="dash-stat-total-olts">
                {{ number_format($networkStats['total_olts']) }}
            </div>
        </a>

        <!-- Online OLT -->
        <a href="{{ route('admin.olt.index', ['status' => 'online']) }}" style="text-decoration: none; color: inherit; display: block; background: rgba(16, 185, 129, 0.06); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: var(--radius-md); padding: 0.65rem 0.85rem;">
            <div style="font-size: 0.72rem; color: #10b981; font-weight: 600;">{{ __('dashboard.online_olts') }}</div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: #10b981; margin-top: 0.15rem;" id="dash-stat-online-olts">
                {{ number_format($networkStats['online_olts']) }}
            </div>
        </a>

        <!-- Offline OLT -->
        <a href="{{ route('admin.olt.index', ['status' => 'offline']) }}" style="text-decoration: none; color: inherit; display: block; background: rgba(239, 68, 68, 0.06); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: var(--radius-md); padding: 0.65rem 0.85rem;">
            <div style="font-size: 0.72rem; color: #ef4444; font-weight: 600;">{{ __('dashboard.offline_olts') }}</div>
            <div style="font-size: 1.15rem; font-weight: 800; font-family: var(--font-mono); color: #ef4444; margin-top: 0.15rem;" id="dash-stat-offline-olts">
                {{ number_format($networkStats['offline_olts'] ?? 0) }}
            </div>
        </a>
    </div>

    <!-- Quick Operational Telemetry Strip -->
    <div class="dashboard-telemetry-strip">
        <a href="{{ route('admin.network.pppoe.index') }}" class="telemetry-item" title="PPPoE Subscriber Sockets">
            <div class="telemetry-icon" style="background: rgba(99, 102, 241, 0.12); color: var(--primary-light);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                </svg>
            </div>
            <div class="telemetry-info">
                <div class="telemetry-label">{{ __('dashboard.pppoe_sockets') }}</div>
                <div class="telemetry-value">{{ $networkStats['active_pppoe'] }} {{ __('dashboard.active_sessions') }}</div>
            </div>
        </a>

        <a href="{{ route('admin.network.hotspot.index') }}" class="telemetry-item" title="Hotspot Gateway Management">
            <div class="telemetry-icon" style="background: rgba(6, 182, 212, 0.12); color: var(--cyan-fiber);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z" />
                </svg>
            </div>
            <div class="telemetry-info">
                <div class="telemetry-label">{{ __('dashboard.hotspot_active') }}</div>
                <div class="telemetry-value">{{ $networkStats['active_hotspot'] }} {{ __('dashboard.users') }}</div>
            </div>
        </a>

        <a href="{{ route('admin.packages.index') }}" class="telemetry-item" title="Active Bandwidth Profiles">
            <div class="telemetry-icon" style="background: rgba(245, 158, 11, 0.12); color: var(--warning);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                </svg>
            </div>
            <div class="telemetry-info">
                <div class="telemetry-label">{{ __('dashboard.bandwidth_plans') }}</div>
                <div class="telemetry-value">{{ $totalPackages }} {{ __('dashboard.configured') }}</div>
            </div>
        </a>

        <a href="{{ route('admin.areas.index') }}" class="telemetry-item" title="Distribution Coverage Zones">
            <div class="telemetry-icon" style="background: rgba(16, 185, 129, 0.12); color: var(--success);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>
            </div>
            <div class="telemetry-info">
                <div class="telemetry-label">{{ __('dashboard.coverage_zones') }}</div>
                <div class="telemetry-value">{{ $totalAreas }} {{ __('dashboard.active_sectors') }}</div>
            </div>
        </a>
    </div>
</div>

<!-- =========================================================================
     SECTION 9 — SYSTEM & AUTOMATION HEALTH
     Real automated backend states only (Zero fake statuses)
     ========================================================================= -->
<div class="rd-card" style="margin-bottom: 1.5rem;" id="dashboard-system-health-section">
    <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-2.18 7.37a9.38 9.38 0 01-4.07 0 9.06 9.06 0 01-3.66-1.53 9.06 9.06 0 01-2.48-2.92 9.03 9.03 0 010-7.34 9.06 9.06 0 012.48-2.92 9.06 9.06 0 013.66-1.53 9.38 9.38 0 014.07 0 9.06 9.06 0 013.66 1.53 9.06 9.06 0 012.48-2.92 9.03 9.03 0 010 7.34 9.06 9.06 0 01-2.48 2.92 9.06 9.06 0 01-3.66 1.53z" />
            </svg>
            <span>{{ __('dashboard.system_automation_health') ?? 'System & Automation Health' }}</span>
        </div>
        <span style="font-size: 0.72rem; color: var(--text-dim); font-weight: 500;">
            <span class="pulse-dot" style="background:#10b981;"></span> {{ __('dashboard.system_operational') ?? 'Operational Telemetry' }}
        </span>
    </div>
    <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.85rem;">
            @foreach($systemHealth as $key => $service)
            @if($key === 'backup' && !(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('backup.manage') || auth()->user()->hasPermission('settings.manage')))
                @continue
            @endif
            <div style="background: rgba(255, 255, 255, 0.025); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 0.85rem 1rem; display: flex; flex-direction: column; justify-content: space-between; min-height: 90px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.35rem;">
                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-main);">{{ $service['name'] }}</span>
                    <span class="rd-badge {{ $service['badge'] }}" style="font-size: 0.68rem; padding: 0.1rem 0.45rem;">
                        @if($service['status'] === 'healthy')
                        <span class="pulse-dot" style="background: #10b981; width: 5px; height: 5px; margin-right: 0.25rem;"></span>
                        @endif
                        {{ $service['label'] }}
                    </span>
                </div>
                <div style="display: flex; align-items: baseline; justify-content: space-between; font-size: 0.72rem; color: var(--text-muted); margin-top: auto; border-top: 1px solid rgba(255, 255, 255, 0.04); padding-top: 0.4rem;">
                    <span title="{{ $service['note'] ?? '' }}" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 130px;">
                        {{ $service['note'] ?? 'Verified' }}
                    </span>
                    <span style="font-family: var(--font-mono); color: var(--text-dim); font-size: 0.7rem;">
                        {{ $service['last_run'] }}
                    </span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<!-- =========================================================================
     SECTION 10 — BANDWIDTH ALLOCATION & REGIONAL COVERAGE (2-Column Grid)
     ========================================================================= -->
<div class="dashboard-analytics-grid" style="margin-bottom: 1.75rem;">
    <!-- Card A: Bandwidth Plan Donut Segment Visualization -->
    <div class="rd-card" style="display: flex; flex-direction: column;">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" />
                </svg>
                <span>{{ __('dashboard.bandwidth_allocation') }}</span>
            </div>
            <a href="{{ route('admin.packages.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">{{ __('dashboard.manage_plans') }}</a>
        </div>
        <div class="rd-card-body" style="padding: 1.15rem 1.35rem; flex: 1; display: flex; flex-direction: column; justify-content: center;">
            @php
                $palette = ['#6366F1', '#06B6D4', '#10B981', '#F59E0B', '#EC4899', '#8B5CF6'];
                $circumference = 376.99;
                $cumulative = 0;
            @endphp

            @if($customerStats['total'] > 0 && $packageStats->isNotEmpty())
            <div class="donut-chart-wrapper">
                <div class="donut-relative">
                    <svg width="135" height="135" viewBox="0 0 140 140">
                        <circle class="donut-bg-circle" cx="70" cy="70" r="54" fill="none" stroke="rgba(255, 255, 255, 0.05)" stroke-width="15"/>
                        @foreach($packageStats as $idx => $pkg)
                            @php
                                $pkgRatio = $customerStats['total'] > 0 ? ($pkg->customers_count / $customerStats['total']) : 0;
                                $dashVal = $pkgRatio * $circumference;
                                $offsetVal = -$cumulative;
                                $cumulative += $dashVal;
                                $segColor = $palette[$idx % count($palette)];
                            @endphp
                            @if($pkg->customers_count > 0)
                            <circle cx="70" cy="70" r="54" fill="none"
                                    stroke="{{ $segColor }}"
                                    stroke-width="15"
                                    stroke-dasharray="{{ $dashVal }} {{ $circumference }}"
                                    stroke-dashoffset="{{ $offsetVal }}"
                                    stroke-linecap="round"/>
                            @endif
                        @endforeach
                    </svg>
                    <div style="position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                        <div class="donut-center-pct" style="font-size: 1.35rem; font-weight: 800; color: var(--text-main, #FFFFFF); line-height: 1;">
                            {{ $customerStats['total'] > 0 ? round(($customerStats['active'] / $customerStats['total']) * 100) : 0 }}%
                        </div>
                        <div style="font-size: 0.65rem; text-transform: uppercase; color: var(--text-dim); margin-top: 0.2rem; font-weight: 700; letter-spacing: 0.05em;">
                            {{ __('dashboard.active_share') }}
                        </div>
                    </div>
                </div>

                <div class="donut-legend">
                    @foreach($packageStats->take(5) as $idx => $pkg)
                    @php $itemColor = $palette[$idx % count($palette)]; @endphp
                    <div class="donut-legend-item">
                        <div class="donut-legend-left">
                            <span class="donut-legend-dot" style="background: {{ $itemColor }}; box-shadow: 0 0 8px {{ $itemColor }};"></span>
                            <span style="font-weight: 600; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 110px;" title="{{ $pkg->name }}">{{ $pkg->name }}</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.35rem; font-family: var(--font-mono); font-size: 0.75rem;">
                            <span style="color: var(--cyan-fiber);">{{ $pkg->speed_mbps }}M</span>
                            <span class="rd-badge badge-neutral" style="font-size: 0.68rem; padding: 0.12rem 0.4rem;">{{ $pkg->customers_count }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @else
            <div class="rd-empty-state" style="padding: 2rem 1rem;">
                <p class="empty-desc" style="font-size: 0.85rem; margin-bottom: 0.5rem;">{{ __('dashboard.no_allocations') }}</p>
                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('packages.manage'))
                <a href="{{ route('admin.packages.create') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem;">{{ __('dashboard.create_plan') }}</a>
                @endif
            </div>
            @endif
        </div>
    </div>

    <!-- Card B: Regional Coverage Saturation Lanes -->
    <div class="rd-card" style="display: flex; flex-direction: column;">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>
                <span>{{ __('dashboard.regional_coverage') }}</span>
            </div>
            <a href="{{ route('admin.areas.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;">{{ __('dashboard.manage_areas') }}</a>
        </div>
        <div class="rd-card-body" style="padding: 1rem 1.35rem; flex: 1; display: flex; flex-direction: column; justify-content: center;">
            @forelse($areaStats->take(5) as $idx => $area)
            @php
                $areaPct = $customerStats['total'] > 0 ? round(($area->customers_count / $customerStats['total']) * 100) : 0;
                $laneGradients = [
                    'linear-gradient(90deg, #6366F1, #818CF8)',
                    'linear-gradient(90deg, #06B6D4, #22D3EE)',
                    'linear-gradient(90deg, #10B981, #34D399)',
                    'linear-gradient(90deg, #F59E0B, #FBBF24)',
                    'linear-gradient(90deg, #EC4899, #F472B6)'
                ];
                $laneGrad = $laneGradients[$idx % count($laneGradients)];
            @endphp
            <div class="saturation-lane" style="margin-bottom: 0.65rem;">
                <div class="saturation-header" style="margin-bottom: 0.25rem;">
                    <div style="display: flex; align-items: center; gap: 0.45rem; min-width: 0;">
                        <span style="font-weight: 600; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 150px; font-size: 0.82rem;" title="{{ $area->name }}">{{ $area->name }}</span>
                        @if($area->city)
                        <span style="font-size: 0.72rem; color: var(--text-dim);">&bull; {{ $area->city }}</span>
                        @endif
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.45rem; font-family: var(--font-mono); font-size: 0.75rem;">
                        <span style="color: var(--text-dim);">{{ $areaPct }}%</span>
                        <span class="rd-badge badge-neutral" style="font-size: 0.68rem; padding: 0.1rem 0.4rem;">{{ $area->customers_count }} {{ __('dashboard.lines') }}</span>
                    </div>
                </div>
                <div class="saturation-track" style="height: 6px;">
                    <div class="saturation-fill" style="width: {{ max($areaPct, 4) }}%; background: {{ $laneGrad }};"></div>
                </div>
            </div>
            @empty
            <div class="rd-empty-state" style="padding: 2rem 1rem;">
                <p class="empty-desc" style="font-size: 0.85rem; margin-bottom: 0.5rem;">{{ __('dashboard.no_areas') }}</p>
                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('areas.manage'))
                <a href="{{ route('admin.areas.create') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem;">{{ __('dashboard.add_area') }}</a>
                @endif
            </div>
            @endforelse
        </div>
    </div>
</div>

<!-- =========================================================================
     SECTION 11 — QUICK OPERATIONS (Responsive 4-Column Action Cards)
     ========================================================================= -->
<div class="rd-card" style="margin-bottom: 1.5rem;">
    <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
            </svg>
            <span>{{ __('dashboard.quick_operations') ?? 'Quick Operations' }}</span>
        </div>
        <span style="font-size: 0.72rem; color: var(--text-dim); font-weight: 500;">{{ __('dashboard.quick_ops_subtitle') ?? 'Core Actions' }}</span>
    </div>
    <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
        <div class="quick-ops-grid-premium">
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('customers.create'))
            <a href="{{ route('admin.customers.create') }}" class="quick-action-card">
                <div class="quick-action-icon-wrap" style="background: rgba(99, 102, 241, 0.12); color: var(--primary-light);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.765z" />
                    </svg>
                </div>
                <div class="quick-action-info">
                    <div class="quick-action-title">{{ __('dashboard.register_subscriber') }}</div>
                    <div class="quick-action-sub">{{ __('dashboard.sub_register') }}</div>
                </div>
                <div class="quick-action-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('recharge.create'))
            <a href="{{ route('admin.recharges.create') }}" class="quick-action-card">
                <div class="quick-action-icon-wrap" style="background: rgba(6, 182, 212, 0.12); color: var(--cyan-fiber);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </div>
                <div class="quick-action-info">
                    <div class="quick-action-title">{{ __('dashboard.recharge_renew') ?? 'Recharge / Renew' }}</div>
                    <div class="quick-action-sub">{{ __('dashboard.sub_recharge') }}</div>
                </div>
                <div class="quick-action-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('billing.create'))
            <a href="{{ route('admin.payments.create') }}" class="quick-action-card">
                <div class="quick-action-icon-wrap" style="background: rgba(16, 185, 129, 0.12); color: var(--success);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="quick-action-info">
                    <div class="quick-action-title">{{ __('dashboard.collect_bill') ?? 'Collect Payment' }}</div>
                    <div class="quick-action-sub">{{ __('dashboard.sub_collect') }}</div>
                </div>
                <div class="quick-action-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('billing.verify_payment'))
            <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="quick-action-card">
                <div class="quick-action-icon-wrap" style="background: rgba(245, 158, 11, 0.12); color: var(--warning);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-2.18 7.37a9.38 9.38 0 01-4.07 0 9.06 9.06 0 01-3.66-1.53 9.06 9.06 0 01-2.48-2.92 9.03 9.03 0 010-7.34 9.06 9.06 0 012.48-2.92 9.06 9.06 0 013.66-1.53 9.38 9.38 0 014.07 0 9.06 9.06 0 013.66 1.53 9.06 9.06 0 012.48-2.92 9.03 9.03 0 010 7.34 9.06 9.06 0 01-2.48 2.92 9.06 9.06 0 01-3.66 1.53z" />
                    </svg>
                </div>
                <div class="quick-action-info">
                    <div class="quick-action-title">{{ __('dashboard.verify_payments') ?? 'Verify Payments' }}</div>
                    <div class="quick-action-sub">{{ __('dashboard.sub_verify') }}</div>
                </div>
                <div class="quick-action-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage'))
            <a href="{{ route('admin.expense.index') }}" class="quick-action-card">
                <div class="quick-action-icon-wrap" style="background: rgba(239, 68, 68, 0.12); color: var(--danger);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" />
                    </svg>
                </div>
                <div class="quick-action-info">
                    <div class="quick-action-title">{{ __('dashboard.add_expense') ?? 'Add Expense' }}</div>
                    <div class="quick-action-sub">{{ __('dashboard.sub_expense') }}</div>
                </div>
                <div class="quick-action-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('tickets.manage'))
            <a href="{{ route('admin.tickets.create') }}" class="quick-action-card">
                <div class="quick-action-icon-wrap" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="quick-action-info">
                    <div class="quick-action-title">{{ __('dashboard.create_ticket') ?? 'Create Complaint' }}</div>
                    <div class="quick-action-sub">{{ __('dashboard.sub_complaint') }}</div>
                </div>
                <div class="quick-action-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('network.view'))
            <a href="{{ route('admin.routers.index') }}" class="quick-action-card">
                <div class="quick-action-icon-wrap" style="background: rgba(99, 102, 241, 0.12); color: var(--primary-light);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a3 3 0 012.4-1.35h7.7a3 3 0 012.4 1.35l2.1 3.45a4.5 4.5 0 01.9 2.7m-16.5 0h16.5" />
                    </svg>
                </div>
                <div class="quick-action-info">
                    <div class="quick-action-title">{{ __('dashboard.view_routers') ?? 'MikroTik Routers' }}</div>
                    <div class="quick-action-sub">{{ __('dashboard.sub_routers') }}</div>
                </div>
                <div class="quick-action-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('reports.view'))
            <a href="{{ route('admin.reports.index') }}" class="quick-action-card">
                <div class="quick-action-icon-wrap" style="background: rgba(16, 185, 129, 0.12); color: var(--success);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div class="quick-action-info">
                    <div class="quick-action-title">{{ __('dashboard.view_reports') ?? 'Financial Reports' }}</div>
                    <div class="quick-action-sub">{{ __('dashboard.sub_reports') }}</div>
                </div>
                <div class="quick-action-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </div>
            </a>
            @endif
        </div>
    </div>
</div>

<!-- =========================================================================
     SECTION 12 — ATTENTION REQUIRED (Actionable Mini-Cards Grid)
     ========================================================================= -->
<div class="rd-card" style="margin-bottom: 2rem;">
    <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--danger);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
            <span>{{ __('dashboard.attention_required') ?? 'Attention Required' }}</span>
        </div>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            @php
                $user = auth()->user();
                $urgentCount = 0;
                if ($user->isSuperAdmin() || $user->hasPermission('billing.view') || $user->hasPermission('billing.manage')) {
                    $urgentCount += ($dueCustomersCount ?? 0);
                }
                if ($user->isSuperAdmin() || $user->hasPermission('tickets.manage') || $user->isStaff() || $user->isTechnician()) {
                    $urgentCount += ($openComplaintsCount ?? 0);
                }
                if ($user->isSuperAdmin() || $user->hasPermission('customers.view')) {
                    $urgentCount += ($customerStats['expired'] ?? 0) + ($customerStats['suspended'] ?? 0);
                }
                if ($user->isSuperAdmin() || $user->hasPermission('billing.verify_payment') || $user->hasPermission('billing.view')) {
                    $urgentCount += ($billingStats['pending_payments'] ?? 0);
                }
                if ($user->isSuperAdmin() || $user->hasPermission('network.view')) {
                    $urgentCount += ($networkStats['offline_routers'] ?? 0) + ($networkStats['offline_olts'] ?? 0);
                }
                if ($user->isSuperAdmin() || $user->hasPermission('installations.manage') || $user->isTechnician()) {
                    $urgentCount += ($pendingInstallationsCount ?? 0);
                }
                if ($user->isSuperAdmin() || $user->hasPermission('inventory.manage')) {
                    $urgentCount += ($lowStockCount ?? 0);
                }
                if ($user->isSuperAdmin() || $user->hasPermission('backup.manage')) {
                    $urgentCount += ($failedBackupsCount ?? 0);
                }
            @endphp
            @if($urgentCount > 0)
            <span class="rd-badge badge-warning" style="font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.5rem;">
                {{ $urgentCount }} Action{{ $urgentCount > 1 ? 's' : '' }} Pending
            </span>
            @else
            <span class="rd-badge badge-success" style="font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.5rem;">
                All Normal
            </span>
            @endif
            <span style="font-size: 0.72rem; color: var(--text-dim); font-weight: 500;">Live System Actions</span>
        </div>
    </div>
    <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
        @if($urgentCount > 0)
        <div class="attention-mini-grid">
            @if(($dueCustomersCount ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('billing.view') || $user->hasPermission('billing.manage')))
            <a href="{{ route('admin.bills.index', ['status' => 'unpaid']) }}" class="attention-card attention-tone-amber">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.due_customers') ?? 'Customers with Due' }}</span>
                </div>
                <div class="attention-card-count">{{ $dueCustomersCount }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_customers') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($openComplaintsCount ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('tickets.manage') || $user->isStaff() || $user->isTechnician()))
            <a href="{{ route('admin.tickets.index') }}" class="attention-card attention-tone-amber">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.support_complaints') }}</span>
                </div>
                <div class="attention-card-count">{{ $openComplaintsCount }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_complaints') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($customerStats['expired'] ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('customers.view')))
            <a href="{{ route('admin.customers.index', ['status' => 'expired']) }}" class="attention-card attention-tone-orange">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.expired_lines') }}</span>
                </div>
                <div class="attention-card-count">{{ $customerStats['expired'] }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_expired') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($customerStats['suspended'] ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('customers.view')))
            <a href="{{ route('admin.customers.index', ['status' => 'suspended']) }}" class="attention-card attention-tone-red">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.suspended_lines') }}</span>
                </div>
                <div class="attention-card-count">{{ $customerStats['suspended'] }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_suspended') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($billingStats['pending_payments'] ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('billing.verify_payment') || $user->hasPermission('billing.view')))
            <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="attention-card attention-tone-cyan">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.payment_slips') }}</span>
                </div>
                <div class="attention-card-count">{{ $billingStats['pending_payments'] }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_payments') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($pendingInstallationsCount ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('installations.manage') || $user->isTechnician()))
            <a href="{{ route('admin.installations.index', ['status' => 'pending']) }}" class="attention-card attention-tone-cyan">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.pending_installations') }}</span>
                </div>
                <div class="attention-card-count">{{ $pendingInstallationsCount }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_installations') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($lowStockCount ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('inventory.manage')))
            <a href="{{ route('admin.inventory.index') }}" class="attention-card attention-tone-orange">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.low_stock_inventory') }}</span>
                </div>
                <div class="attention-card-count">{{ $lowStockCount }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_inventory') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($networkStats['offline_routers'] ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('network.view')))
            <a href="{{ route('admin.routers.index', ['status' => 'offline']) }}" class="attention-card attention-tone-red">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.offline_routers') }}</span>
                </div>
                <div class="attention-card-count">{{ $networkStats['offline_routers'] }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_routers') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($networkStats['offline_olts'] ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('olt.manage') || $user->hasPermission('network.view')))
            <a href="{{ route('admin.olt.index', ['status' => 'offline']) }}" class="attention-card attention-tone-red">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.offline_olts') }}</span>
                </div>
                <div class="attention-card-count">{{ $networkStats['offline_olts'] }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_olts') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif

            @if(($failedBackupsCount ?? 0) > 0 && ($user->isSuperAdmin() || $user->hasPermission('backup.manage')))
            <a href="{{ route('admin.backup.index') }}" class="attention-card attention-tone-red">
                <div class="attention-card-top">
                    <span class="attention-indicator"></span>
                    <span class="attention-card-label">{{ __('dashboard.failed_automations') }}</span>
                </div>
                <div class="attention-card-count">{{ $failedBackupsCount }}</div>
                <div class="attention-card-action">
                    <span>{{ __('dashboard.view_backups') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </div>
            </a>
            @endif
        </div>
        @else
        <div class="attention-empty-state">
            <div class="attention-empty-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <strong style="font-size: 0.95rem; color: var(--text-main);">{{ __('dashboard.all_systems_operational') }}</strong>
            <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.25rem 0 0;">{{ __('dashboard.all_clear_desc') }}</p>
        </div>
        @endif
    </div>
</div>

<!-- =========================================================================
     SECTION 13 — LIVE OPERATIONAL ACTIVITY FEEDS (Structured 2x2 Grid)
     ========================================================================= -->
<div class="dashboard-section-header">
    <div class="dashboard-section-title">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ __('dashboard.operational_feeds') }}</span>
    </div>
    <div class="dashboard-section-subtitle">{{ __('dashboard.operational_feeds_sub') }}</div>
</div>

<div class="dashboard-feeds-grid dashboard-lower-grid">
    <!-- 1. Recent Customer Registrations -->
    <div class="rd-card" style="display: flex; flex-direction: column;">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <div class="card-title-icon primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                </div>
                <span>{{ __('dashboard.new_customers') }}</span>
            </div>
            <a href="{{ route('admin.customers.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="flex-shrink: 0; padding: 0.25rem 0.65rem; font-size: 0.75rem;">{{ __('dashboard.view_all') }}</a>
        </div>

        <div class="dashboard-feed-scroll">
            @forelse($recentCustomers as $customer)
            <div class="customer-activity-row">
                <div class="customer-avatar-box">
                    <span>{{ strtoupper(substr($customer->full_name, 0, 1)) }}</span>
                </div>
                <div class="customer-details">
                    <div class="customer-name-row">
                        <div style="min-width: 0; display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="customer-name-link" title="{{ $customer->full_name }}">
                                {{ $customer->full_name }}
                            </a>
                            @if($customer->status === 'active')
                                <span class="rd-badge badge-success tag-pill"><span class="pulse-dot"></span>{{ __('common.active') }}</span>
                            @elseif($customer->status === 'suspended')
                                <span class="rd-badge badge-danger tag-pill">{{ __('common.suspended') }}</span>
                            @elseif($customer->status === 'expired')
                                <span class="rd-badge badge-warning tag-pill">{{ __('common.expired') }}</span>
                            @else
                                <span class="rd-badge badge-neutral tag-pill">{{ __('common.pending') }}</span>
                            @endif
                        </div>
                        <a href="{{ route('admin.customers.show', $customer) }}" class="rd-btn rd-btn-outline rd-btn-xs customer-view-btn">
                            {{ __('common.view') }}
                        </a>
                    </div>
                    <div class="customer-meta-line">
                        <span class="customer-code">{{ $customer->customer_code }}</span>
                        @if($customer->phone)
                            <span class="meta-separator">&bull;</span>
                            <span class="customer-phone">{{ $customer->phone }}</span>
                        @endif
                        <span class="meta-separator">&bull;</span>
                        <span class="customer-pkg-pill">{{ $customer->package?->name ?? ($customer->mikrotik_profile ?: 'Standard') }}</span>
                        <span class="meta-separator">&bull;</span>
                        <span class="customer-area-text">{{ $customer->area?->name ?? 'Default Area' }}</span>
                    </div>
                </div>
            </div>
            @empty
            <div class="rd-empty-state" style="padding: 2.5rem 1rem;">
                <p class="empty-desc" style="font-size: 0.85rem; margin-bottom: 0.5rem;">{{ __('dashboard.no_customers_yet') }}</p>
            </div>
            @endforelse
        </div>
    </div>

    <!-- 2. Recent Complaints / Support Tickets -->
    <div class="rd-card" style="display: flex; flex-direction: column;">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <div class="card-title-icon warning">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <span>{{ __('dashboard.support_complaints') }}</span>
            </div>
            <a href="{{ route('admin.tickets.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="flex-shrink: 0; padding: 0.25rem 0.65rem; font-size: 0.75rem;">{{ __('dashboard.view_tickets') }}</a>
        </div>

        <div class="dashboard-feed-scroll">
            @forelse($recentActivities['complaints'] as $ticket)
            <div class="customer-activity-row">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.25); display: flex; align-items: center; justify-content: center; color: var(--warning); flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
                <div class="customer-details">
                    <div class="customer-name-row">
                        <span style="font-weight: 600; color: var(--text-main); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 170px;" title="{{ $ticket->subject }}">
                            {{ $ticket->subject }}
                        </span>
                        <span class="rd-badge {{ $ticket->priority === 'urgent' || $ticket->priority === 'high' ? 'badge-danger' : 'badge-neutral' }}" style="font-size: 0.65rem; padding: 0.1rem 0.35rem; text-transform: uppercase;">
                            {{ $ticket->priority }}
                        </span>
                    </div>
                    <div class="customer-meta-line">
                        <span class="customer-code">{{ $ticket->ticket_number }}</span>
                        <span class="meta-separator">&bull;</span>
                        <span>{{ $ticket->customer->full_name ?? 'Customer' }}</span>
                        <span class="meta-separator">&bull;</span>
                        <span class="rd-badge {{ $ticket->status === 'resolved' || $ticket->status === 'closed' ? 'badge-success' : 'badge-warning' }}" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                            {{ ucfirst($ticket->status) }}
                        </span>
                    </div>
                </div>
            </div>
            @empty
            <div class="rd-empty-state" style="padding: 2.5rem 1rem;">
                <p class="empty-desc" style="font-size: 0.85rem;">{{ __('dashboard.no_complaints_yet') }}</p>
            </div>
            @endforelse
        </div>
    </div>

    <!-- 3. Latest Payments -->
    <div class="rd-card" style="display: flex; flex-direction: column;">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <div class="card-title-icon success">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                    </svg>
                </div>
                <span>{{ __('dashboard.latest_payments') }}</span>
            </div>
            <a href="{{ route('admin.payments.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="flex-shrink: 0; padding: 0.25rem 0.65rem; font-size: 0.75rem;">{{ __('dashboard.view_all') }}</a>
        </div>

        <div class="dashboard-feed-scroll">
            @forelse($recentPayments as $payment)
            <div class="customer-activity-row">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.25); display: flex; align-items: center; justify-content: center; color: var(--success); font-weight: 700; flex-shrink: 0;">
                    {{ currency_symbol() }}
                </div>
                <div class="customer-details">
                    <div class="customer-name-row">
                        <span style="font-weight: 600; color: var(--text-main);">
                            {{ $payment->customer->full_name ?? 'Customer' }}
                        </span>
                        <span style="font-family: var(--font-mono); font-weight: 700; color: var(--success);">
                            +{{ currency_symbol() }}{{ number_format($payment->amount, 2) }}
                        </span>
                    </div>
                    <div class="customer-meta-line">
                        <span class="customer-code">{{ $payment->payment_number }}</span>
                        <span class="meta-separator">&bull;</span>
                        <span style="text-transform: uppercase;">{{ $payment->payment_method }}</span>
                        <span class="meta-separator">&bull;</span>
                        <span class="rd-badge {{ $payment->status === 'approved' ? 'badge-success' : ($payment->status === 'pending' ? 'badge-warning' : 'badge-danger') }}" style="font-size: 0.65rem; padding: 0.1rem 0.4rem;">
                            {{ ucfirst($payment->status) }}
                        </span>
                        <span class="meta-separator">&bull;</span>
                        <span>{{ $payment->created_at ? $payment->created_at->format('M d, H:i') : '' }}</span>
                    </div>
                </div>
            </div>
            @empty
            <div class="rd-empty-state" style="padding: 2.5rem 1rem;">
                <p class="empty-desc" style="font-size: 0.85rem;">{{ __('dashboard.no_payments_yet') }}</p>
            </div>
            @endforelse
        </div>
    </div>

    <!-- 4. Live Operational Audit Trail -->
    <div class="rd-card" style="display: flex; flex-direction: column;">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="rd-card-title">
                <div class="card-title-icon emerald">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span>{{ __('dashboard.live_audit_trail') }}</span>
            </div>
            <a href="{{ route('admin.audit-logs.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="flex-shrink: 0; padding: 0.25rem 0.65rem; font-size: 0.75rem;">{{ __('dashboard.full_trail') }}</a>
        </div>
        
        <div class="dashboard-feed-scroll">
            <div class="dashboard-timeline-feed">
                @forelse($recentAudits as $audit)
                <div class="timeline-feed-item {{ $loop->first ? 'is-latest' : '' }}">
                    <div class="timeline-indicator">
                        <div class="timeline-dot {{ $loop->first ? 'latest-dot' : '' }}"></div>
                        <div class="timeline-connector"></div>
                    </div>
                    <div class="timeline-feed-body {{ $loop->first ? 'latest-body' : '' }}">
                        <div class="timeline-feed-header">
                            <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 0;">
                                <span class="timeline-actor">{{ $audit->user->name ?? 'System' }}</span>
                                @if($loop->first)
                                    <span class="rd-badge badge-primary" style="font-size: 0.62rem; padding: 0.08rem 0.35rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.05em;">{{ __('dashboard.latest') }}</span>
                                @endif
                            </div>
                            <span class="timeline-ip">{{ $audit->ip_address ?? '127.0.0.1' }}</span>
                        </div>
                        <div class="timeline-feed-meta">
                            <span class="rd-badge badge-neutral timeline-event-badge">{{ $audit->event }}</span>
                            <span class="timeline-timestamp">{{ $audit->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                    </div>
                </div>
                @empty
                <div class="rd-empty-state" style="padding: 2.5rem 1rem;">
                    <p class="empty-desc" style="font-size: 0.82rem;">{{ __('dashboard.no_audits_yet') }}</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     SECTION 14 — FULL PPPOE SUBSCRIBERS MANAGEMENT INTERFACE (EMBEDDED)
     Preserves router selection, real counters, search, filters, subscriber linkage,
     profiles, IP/MAC, live state, uptime, and authorized Monitor/Kick/Enable/Disable/Edit/Add actions.
     Reuses existing PPPoE module through shared components and services.
     ========================================================================= -->
@include('admin.network.pppoe.partials.subscribers_table', ['baseRoute' => 'admin.dashboard'])

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    function renderPaymentTrend() {
        const trendCanvas = document.getElementById('paymentTrendCanvas');
        if (!trendCanvas) return;
        const ctx = trendCanvas.getContext('2d');
        const parentWidth = trendCanvas.parentElement.clientWidth || 500;
        trendCanvas.width = parentWidth;
        trendCanvas.height = 220;

        const labels = @json($chartData['payment_trend']['labels']);
        const values = @json($chartData['payment_trend']['values']);

        const paddingLeft = 45;
        const paddingBottom = 30;
        const paddingTop = 20;
        const paddingRight = 20;
        const plotWidth = trendCanvas.width - paddingLeft - paddingRight;
        const plotHeight = trendCanvas.height - paddingTop - paddingBottom;

        const maxVal = Math.max(...values, 100);

        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        const gridColor = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.06)';
        const textColor = isLight ? 'rgba(71, 85, 105, 0.85)' : 'rgba(148, 163, 184, 0.6)';

        // Draw horizontal grid lines
        ctx.strokeStyle = gridColor;
        ctx.lineWidth = 1;
        ctx.fillStyle = textColor;
        ctx.font = '10px monospace';
        ctx.textAlign = 'right';

        for (let i = 0; i <= 4; i++) {
            const yVal = (maxVal / 4) * (4 - i);
            const yPos = paddingTop + (plotHeight / 4) * i;

            ctx.beginPath();
            ctx.moveTo(paddingLeft, yPos);
            ctx.lineTo(trendCanvas.width - paddingRight, yPos);
            ctx.stroke();

            ctx.fillText(Math.round(yVal), paddingLeft - 8, yPos + 3);
        }

        // Draw Area Gradient and Line
        const stepX = plotWidth / Math.max(labels.length - 1, 1);

        const grad = ctx.createLinearGradient(0, paddingTop, 0, paddingTop + plotHeight);
        grad.addColorStop(0, isLight ? 'rgba(16, 185, 129, 0.22)' : 'rgba(16, 185, 129, 0.3)');
        grad.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

        ctx.beginPath();
        values.forEach((val, i) => {
            const x = paddingLeft + i * stepX;
            const y = paddingTop + plotHeight - (val / maxVal) * plotHeight;
            if (i === 0) {
                ctx.moveTo(x, y);
            } else {
                ctx.lineTo(x, y);
            }
        });

        // Close area
        ctx.lineTo(paddingLeft + (values.length - 1) * stepX, paddingTop + plotHeight);
        ctx.lineTo(paddingLeft, paddingTop + plotHeight);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();

        // Stroke line
        ctx.beginPath();
        values.forEach((val, i) => {
            const x = paddingLeft + i * stepX;
            const y = paddingTop + plotHeight - (val / maxVal) * plotHeight;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });
        ctx.strokeStyle = isLight ? '#059669' : '#10B981';
        ctx.lineWidth = 2.5;
        ctx.stroke();

        // Draw data points & X labels
        ctx.fillStyle = isLight ? '#059669' : '#10B981';
        ctx.textAlign = 'center';
        values.forEach((val, i) => {
            const x = paddingLeft + i * stepX;
            const y = paddingTop + plotHeight - (val / maxVal) * plotHeight;

            ctx.beginPath();
            ctx.arc(x, y, 3.5, 0, Math.PI * 2);
            ctx.fill();

            // Only show alternate labels to avoid crowding
            if (i % 2 === 0 || i === values.length - 1) {
                ctx.fillStyle = textColor;
                ctx.fillText(labels[i], x, paddingTop + plotHeight + 18);
                ctx.fillStyle = isLight ? '#059669' : '#10B981';
            }
        });
    }

    document.addEventListener('DOMContentLoaded', renderPaymentTrend);
    window.addEventListener('theme-changed', renderPaymentTrend);
    window.addEventListener('resize', renderPaymentTrend);
</script>
<script>
/* =========================================================
   AGGREGATE LIVE NETWORK TRAFFIC — ADMIN DASHBOARD
   ========================================================= */
(function () {
    const AGG_API_URL  = '{{ route("admin.network.aggregate-traffic") }}';
    const MAX_POINTS   = 60;
    const POLL_MS      = 30000; // Lightweight 30-second interval (reduced from 5s to eliminate single-threaded server starvation)
    const AGG_MAX_BPS  = 1000 * 1000000; // 1000 Mbps reference ceiling for gauge bars

    const aggLabels = Array(MAX_POINTS).fill('');
    const aggDl     = Array(MAX_POINTS).fill(null);
    const aggUl     = Array(MAX_POINTS).fill(null);

    const aggCanvas = document.getElementById('aggTrafficChart');
    if (!aggCanvas) return;
    const aggCtx = aggCanvas.getContext('2d');
    const isLightInitial = document.documentElement.getAttribute('data-theme') === 'light';
    const aggChart = new Chart(aggCtx, {
        type: 'line',
        data: {
            labels: aggLabels,
            datasets: [
                { label: 'Download (Mbps)', data: aggDl, borderColor: isLightInitial ? '#0891b2' : '#06b6d4', backgroundColor: isLightInitial ? 'rgba(8,145,178,0.08)' : 'rgba(6,182,212,0.08)', borderWidth: 2, pointRadius: 0, tension: 0.4, fill: true },
                { label: 'Upload (Mbps)',   data: aggUl, borderColor: isLightInitial ? '#7c3aed' : '#a78bfa', backgroundColor: isLightInitial ? 'rgba(124,58,237,0.05)' : 'rgba(167,139,250,0.05)', borderWidth: 2, pointRadius: 0, tension: 0.4, fill: true },
            ]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { display: false },
                y: { min: 0, suggestedMax: 10, grid: { color: isLightInitial ? 'rgba(0,0,0,0.06)' : 'rgba(255,255,255,0.04)' }, ticks: { color: isLightInitial ? '#475569' : '#6b7280', font: { size: 11 }, callback: v => v + ' Mbps' } }
            }
        }
    });

    window.addEventListener('theme-changed', function(e) {
        const isLight = e.detail.theme === 'light';
        if (aggChart && aggChart.options && aggChart.options.scales && aggChart.options.scales.y) {
            aggChart.options.scales.y.grid.color = isLight ? 'rgba(0,0,0,0.06)' : 'rgba(255,255,255,0.04)';
            aggChart.options.scales.y.ticks.color = isLight ? '#475569' : '#6b7280';
            aggChart.data.datasets[0].borderColor = isLight ? '#0891b2' : '#06b6d4';
            aggChart.data.datasets[0].backgroundColor = isLight ? 'rgba(8,145,178,0.08)' : 'rgba(6,182,212,0.08)';
            aggChart.data.datasets[1].borderColor = isLight ? '#7c3aed' : '#a78bfa';
            aggChart.data.datasets[1].backgroundColor = isLight ? 'rgba(124,58,237,0.05)' : 'rgba(167,139,250,0.05)';
            aggChart.update('none');
        }
    });

    const aggBadge   = document.getElementById('agg-status-badge');
    const aggUpdated = document.getElementById('agg-last-updated');
    const aggDlH     = document.getElementById('agg-dl-human');
    const aggUlH     = document.getElementById('agg-ul-human');
    const aggDlBar   = document.getElementById('agg-dl-bar');
    const aggUlBar   = document.getElementById('agg-ul-bar');
    const aggSummary = document.getElementById('agg-router-summary');

    function fmtTime() {
        const d = new Date();
        return d.getHours().toString().padStart(2,'0') + ':' + d.getMinutes().toString().padStart(2,'0') + ':' + d.getSeconds().toString().padStart(2,'0');
    }

    function aggPushChart(dlBps, ulBps) {
        aggLabels.push(fmtTime()); aggLabels.shift();
        aggDl.push(parseFloat((dlBps / 1000000).toFixed(3))); aggDl.shift();
        aggUl.push(parseFloat((ulBps / 1000000).toFixed(3))); aggUl.shift();
        aggChart.update('none');
    }

    function barPct(bps, max) { return Math.min(100, (bps / (max || 1)) * 100).toFixed(1) + '%'; }

    async function aggPoll() {
        if (document.hidden) return; // Pause network polling when tab is hidden to save PC resources
        try {
            const resp = await fetch(AGG_API_URL, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const d = await resp.json();
            aggUpdated.textContent = 'Updated ' + fmtTime();

            if (d.status === 'no_routers') {
                aggBadge.className = 'rd-badge badge-neutral';
                aggBadge.textContent = 'No Routers Configured';
                aggDlH.textContent = '—'; aggUlH.textContent = '—';
                aggSummary.innerHTML = '<span style="color:var(--text-muted);font-size:0.82rem;">No active routers found.</span>';
                aggPushChart(0, 0);
                return;
            }

            const online  = (d.routers || []).filter(r => r.status === 'online').length;
            const total   = (d.routers || []).length;
            aggBadge.className = online > 0 ? 'rd-badge badge-success' : 'rd-badge badge-warning';
            aggBadge.textContent = online + '/' + total + ' Routers Online';

            aggDlH.textContent = d.total_download_human || '0 bps';
            aggUlH.textContent = d.total_upload_human   || '0 bps';
            aggDlBar.style.width = barPct(d.total_download_bps || 0, AGG_MAX_BPS);
            aggUlBar.style.width = barPct(d.total_upload_bps   || 0, AGG_MAX_BPS);

            let rHtml = '';
            (d.routers || []).forEach(r => {
                const dot = r.status === 'online' ? '#34d399' : '#ef4444';
                rHtml += `<div style="display:flex;align-items:center;gap:0.4rem;font-size:0.78rem;"><span style="width:7px;height:7px;border-radius:50%;background:${dot};flex-shrink:0;"></span><span style="color:var(--text-main);font-weight:600;">${r.name}</span>`;
                if (r.status === 'online') rHtml += `<span style="color:var(--text-muted);">↓${r.download_human} ↑${r.upload_human}</span>`;
                else rHtml += `<span style="color:var(--text-muted);">${r.status}</span>`;
                rHtml += `</div>`;
            });
            aggSummary.innerHTML = rHtml || '<span style="color:var(--text-muted);font-size:0.82rem;">No routers</span>';

            aggPushChart(d.total_download_bps || 0, d.total_upload_bps || 0);
        } catch (err) {
            aggBadge.className = 'rd-badge badge-warning';
            aggBadge.textContent = 'API Error';
        }
    }

    aggPoll();
    const aggTimer = setInterval(aggPoll, POLL_MS);
    window.addEventListener('beforeunload', () => clearInterval(aggTimer));
})();

/* =========================================================
   MIKROTIK HARDWARE MONITORING CARDS — LIVE TELEMETRY
   ========================================================= */
function refreshHardwareTelemetry() {
    if (document.hidden) return;
    const syncLabel = document.getElementById('telemetry-last-sync');
    const refreshBtn = document.getElementById('btn-refresh-telemetry');
    if (syncLabel) syncLabel.textContent = 'Updating...';
    if (refreshBtn) refreshBtn.style.opacity = '0.6';

    const routerId = '{{ $selectedRouter?->id }}';
    const url = '{{ route("admin.network.telemetry") }}' + (routerId ? '?router_id=' + routerId + '&refresh=1' : '?refresh=1');

    fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(res => {
            if (syncLabel) {
                const now = new Date();
                syncLabel.textContent = 'Updated ' + now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0') + ':' + now.getSeconds().toString().padStart(2,'0');
            }
            if (refreshBtn) refreshBtn.style.opacity = '1';

            if (!res.success || !res.telemetry) return;
            const t = res.telemetry;

            // CPU
            const cpuVal = document.getElementById('telemetry-cpu-val');
            const cpuBar = document.getElementById('telemetry-cpu-bar');
            if (cpuVal) {
                cpuVal.textContent = t.cpu_load !== null ? t.cpu_load + '%' : 'Unavailable';
                cpuVal.style.color = t.cpu_load > 80 ? 'var(--danger)' : (t.cpu_load > 50 ? 'var(--warning)' : 'var(--cyan-fiber)');
            }
            if (cpuBar) {
                cpuBar.style.width = (t.cpu_load !== null ? Math.min(100, t.cpu_load) : 0) + '%';
                cpuBar.style.background = t.cpu_load > 80 ? '#ef4444' : '#06b6d4';
            }

            // Memory
            const memVal = document.getElementById('telemetry-mem-val');
            const memBar = document.getElementById('telemetry-mem-bar');
            const memSub = document.getElementById('telemetry-mem-sub');
            if (memVal) {
                memVal.textContent = t.used_memory || t.total_memory || 'Unavailable';
            }
            if (memBar) {
                memBar.style.width = (t.memory_usage_percent || 0) + '%';
            }
            if (memSub) {
                memSub.innerHTML = '<span>' + (t.memory_usage_percent ? t.memory_usage_percent + '% Used' : 'No Data') + '</span><span>Free: ' + (t.free_memory || '—') + '</span>';
            }

            // Uptime
            const uptimeVal = document.getElementById('telemetry-uptime-val');
            if (uptimeVal) {
                uptimeVal.textContent = t.uptime || 'Unavailable';
                uptimeVal.style.color = t.uptime ? '#10b981' : 'var(--text-muted)';
            }

            // Temperature (truthful hardware sensing)
            const tempVal = document.getElementById('telemetry-temp-val');
            if (tempVal) {
                tempVal.textContent = (t.temperature_supported && t.temperature !== null) ? t.temperature + '°C' : 'Unavailable';
                tempVal.style.color = (t.temperature_supported && t.temperature !== null) ? '#f59e0b' : 'var(--text-muted)';
            }
        })
        .catch(() => {
            if (syncLabel) syncLabel.textContent = 'Sync Error';
            if (refreshBtn) refreshBtn.style.opacity = '1';
        });
}
setInterval(refreshHardwareTelemetry, 60000);
</script>
@endsection
