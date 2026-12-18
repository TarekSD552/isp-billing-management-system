@extends('layouts.customer')

@section('title', __('portal.my_profile'))

@section('content')
<!-- =========================================================================
     1. SUBSCRIBER PROFILE - PREMIUM COVER & CENTERED IDENTITY HERO
     ========================================================================= -->
<div class="saas-profile-header-card saas-profile-hero">
    {{-- Premium Abstract Network Cover Banner --}}
    <div class="saas-profile-cover">
        <div class="saas-cover-top-bar">
            {{-- Breadcrumb Pill --}}
            <div class="saas-cover-breadcrumbs saas-hero-breadcrumbs">
                <a href="{{ route('customer.dashboard') }}">{{ __('portal.dashboard') }}</a>
                <span>/</span>
                <span style="color: var(--text-main); font-weight: 600;">{{ __('portal.my_profile') }}</span>
                <span>/</span>
                <span style="color: var(--cyan-fiber); font-family: var(--font-mono);">{{ $customer->customer_code }}</span>
            </div>

            {{-- Floating Actions --}}
            <div class="saas-cover-actions saas-hero-right">
                <a href="{{ route('customer.dashboard') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="{{ __('portal.back_to_dashboard') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>{{ __('portal.dashboard') }}</span>
                </a>
                <a href="{{ route('customer.internet.status') }}" class="rd-btn rd-btn-primary rd-btn-sm" title="{{ __('portal.internet_status') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z" />
                    </svg>
                    <span>{{ __('portal.internet_status') }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Horizontally Centered Avatar Overlapping the Cover Edge --}}
    <div class="saas-avatar-centered-wrap">
        @include('partials.subscriber-avatar', ['customer' => $customer])
    </div>

    {{-- Centered Customer Identity & Status Details --}}
    <div class="saas-identity-centered-body">
        <h1 class="saas-centered-name saas-hero-name" style="word-break: break-word;">{{ $customer->full_name }}</h1>
        <span class="saas-centered-code saas-hero-code">{{ $customer->customer_code }}</span>

        <div class="saas-centered-badges">
            {{-- Account Status Badge --}}
            @if($customer->status === 'active')
                <span class="rd-badge badge-success"><span class="pulse-dot"></span>{{ __('portal.active_line') }}</span>
            @elseif($customer->status === 'suspended')
                <span class="rd-badge badge-danger">{{ __('portal.status_suspended') }}</span>
            @elseif($customer->status === 'expired')
                <span class="rd-badge badge-warning">{{ __('portal.status_expired') }}</span>
            @else
                <span class="rd-badge badge-neutral">{{ __('portal.pending_installation') }}</span>
            @endif

            {{-- Real-Time Internet Connectivity Badge --}}
            @php $netState = $networkStatus['status'] ?? 'offline'; @endphp
            @if($netState === 'online')
                <span class="rd-badge badge-success"><span class="pulse-dot"></span>{{ __('portal.online') }}</span>
            @elseif($netState === 'suspended')
                <span class="rd-badge badge-danger">{{ __('portal.status_suspended') }}</span>
            @elseif($netState === 'not_configured')
                <span class="rd-badge badge-neutral">{{ __('portal.not_configured') }}</span>
            @elseif($netState === 'not_connected')
                <span class="rd-badge badge-warning">{{ __('portal.router_offline') }}</span>
            @else
                <span class="rd-badge badge-neutral">{{ __('portal.offline') }}</span>
            @endif

            {{-- Service Connection Type --}}
            <span class="rd-badge badge-neutral" style="text-transform: uppercase; font-family: var(--font-mono); font-size: 0.72rem;">
                {{ $customer->connection_type ?? 'PPPoE' }}
            </span>

            {{-- Self-Service Protection Badge --}}
            <span class="rd-badge badge-neutral" style="font-size: 0.72rem; color: var(--cyan-fiber); border-color: rgba(6, 182, 212, 0.3);">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: inline-block; vertical-align: -1px; margin-right: 3px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                {{ __('portal.self_service_badge') }}
            </span>
        </div>

        <div class="saas-centered-submeta">
            <span>{{ __('portal.my_package') }}: <strong>{{ $customer->package?->name ?? __('portal.no_plan_assigned') }}</strong></span>
            <span>&bull;</span>
            <span>{{ __('portal.coverage_area') }}: <strong>{{ $customer->area->name ?? __('portal.default_area') }}</strong></span>
            <span>&bull;</span>
            <span>{{ __('portal.connected') }}: <strong>{{ $customer->connection_date ? $customer->connection_date->format('M d, Y') : ($customer->created_at ? $customer->created_at->format('M d, Y') : __('portal.not_set')) }}</strong></span>
        </div>
    </div>
</div>

<!-- =========================================================================
     2. CUSTOMER ACCOUNT SUMMARY CARDS (TOP KPI SUMMARY ROW)
     ========================================================================= -->
<div class="saas-kpi-grid">
    <!-- 1. Active Bandwidth Plan -->
    <div class="saas-kpi-card" style="--kpi-accent: #06b6d4; --kpi-icon-bg: rgba(6, 182, 212, 0.12);">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">{{ __('portal.active_bandwidth_plan') }}</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value" title="{{ $customer->package?->name ?? __('portal.no_plan_assigned') }}" style="word-break: break-word;">
            @if($customer->package)
                <span style="color: var(--cyan-fiber);">{{ $customer->package->name }}</span>
            @else
                <span style="color: var(--text-dim);">{{ __('portal.no_plan_assigned') }}</span>
            @endif
        </div>
        <div class="saas-kpi-sub">
            @if($customer->package)
                {{ $customer->package->speed_mbps ?? 0 }} Mbps &bull; <span style="font-family: var(--font-mono); color: var(--cyan-fiber);">{{ $customer->package->mikrotik_profile ?: 'Standard' }}</span>
            @else
                <span style="color: var(--text-dim);">{{ __('portal.not_set') }}</span>
            @endif
        </div>
    </div>

    <!-- 2. Monthly Rate -->
    <div class="saas-kpi-card" style="--kpi-accent: #818cf8; --kpi-icon-bg: rgba(129, 140, 248, 0.12);">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">{{ __('portal.monthly_rate') }}</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value" style="font-family: var(--font-mono);">
            {{ setting('currency_symbol', '৳') }}{{ number_format($customer->effective_monthly_bill, 2) }}
            <span style="font-size: 0.72rem; color: var(--text-dim); font-weight: normal;">/mo</span>
        </div>
        <div class="saas-kpi-sub">
            @if($customer->monthly_bill !== null && (float)$customer->monthly_bill !== (float)($customer->package?->price ?? 0))
                <span class="rd-badge badge-neutral" style="font-size: 0.68rem; padding: 0.1rem 0.4rem;">{{ __('portal.custom_rate') }}</span>
            @else
                <span style="color: var(--text-dim);">{{ __('portal.monthly_billing_rate') }}</span>
            @endif
        </div>
    </div>

    <!-- 3. Current Due Balance -->
    @php $dueAmount = $customer->calculateTotalDue(); @endphp
    <div class="saas-kpi-card" style="--kpi-accent: {{ $dueAmount > 0 ? '#ef4444' : '#10b981' }}; --kpi-icon-bg: {{ $dueAmount > 0 ? 'rgba(239, 68, 68, 0.12)' : 'rgba(16, 185, 129, 0.12)' }};">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">{{ __('portal.current_due_balance') }}</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value" style="font-family: var(--font-mono); color: {{ $dueAmount > 0 ? 'var(--danger)' : 'var(--success)' }};">
            {{ setting('currency_symbol', '৳') }}{{ number_format($dueAmount, 2) }}
        </div>
        <div class="saas-kpi-sub" style="color: {{ $dueAmount > 0 ? 'var(--danger)' : 'var(--text-dim)' }};">
            {{ $dueAmount > 0 ? __('portal.payment_due') : __('portal.all_dues_cleared') }}
        </div>
    </div>

    <!-- 4. Account Credit -->
    <div class="saas-kpi-card" style="--kpi-accent: #06b6d4; --kpi-icon-bg: rgba(6, 182, 212, 0.12);">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">{{ __('portal.account_credit') }}</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value" style="font-family: var(--font-mono); color: {{ ($customer->account_credit ?? 0) > 0 ? 'var(--cyan-fiber)' : 'var(--text-dim)' }};">
            {{ setting('currency_symbol', '৳') }}{{ number_format($customer->account_credit ?? 0, 2) }}
        </div>
        <div class="saas-kpi-sub">
            {{ ($customer->account_credit ?? 0) > 0 ? __('portal.advance_credit_balance') : __('portal.no_advance_credit') }}
        </div>
    </div>

    <!-- 5. Billing Cycle & Expiry -->
    <div class="saas-kpi-card" style="--kpi-accent: #f59e0b; --kpi-icon-bg: rgba(245, 158, 11, 0.12);">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">{{ __('portal.billing_cycle_and_expiry') }}</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value">
            {{ $customer->billing_cycle_day ? __('portal.cycle_day') . ' ' . $customer->billing_cycle_day : __('portal.not_set') }}
        </div>
        <div class="saas-kpi-sub">
            {{ __('portal.expires') }}:
            @if(!$customer->expiry_date)
                <strong style="color: var(--text-muted);">{{ __('portal.not_set') }}</strong>
            @elseif($customer->connection_date && $customer->expiry_date->toDateString() < $customer->connection_date->toDateString())
                <strong style="color: var(--warning);">{{ __('portal.pending_recalculation') }}</strong>
            @else
                <strong style="color: {{ $customer->expiry_date->isPast() ? 'var(--danger)' : 'var(--text-main)' }};">
                    {{ $customer->expiry_date->format('M d, Y') }}
                </strong>
            @endif
        </div>
    </div>
</div>

<!-- =========================================================================
     2.5 LIVE INTERNET USAGE / REAL-TIME NETWORK TELEMETRY
     Strict Zero Fake Data: All metrics come directly from MikroTik RouterOS API.
     Polls /customer/live-traffic every 5 seconds (auto-pauses when tab is hidden).
     ========================================================================= -->
<div style="margin-bottom: 2rem;">
    <div class="rd-card lbw-card" id="profile-live-bandwidth-card" style="padding: 0; overflow: hidden; position: relative; border: 1px solid rgba(6, 182, 212, 0.25); box-shadow: 0 12px 32px -8px rgba(0, 0, 0, 0.55), 0 0 20px -5px rgba(6, 182, 212, 0.12);">
        
        <!-- Header Row -->
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 1.15rem 1.5rem; border-bottom: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 34px; height: 34px; border-radius: 9px; background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(99, 102, 241, 0.2)); border: 1px solid rgba(6, 182, 212, 0.35); display: flex; align-items: center; justify-content: center; color: var(--cyan-fiber);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span style="font-weight: 800; font-size: 1.05rem; color: var(--text-main); letter-spacing: -0.01em;">{{ __('portal.live_internet_usage') }}</span>
                        <span id="prof-lbw-badge" class="rd-badge {{ ($networkStatus['status'] ?? '') === 'online' ? 'badge-success' : 'badge-neutral' }}" style="font-size: 0.72rem; padding: 0.15rem 0.5rem;">
                            {{ ($networkStatus['status'] ?? '') === 'online' ? __('portal.online') : ($networkStatus['label'] ?? __('portal.querying_router')) }}
                        </span>
                    </div>
                    <span style="font-size: 0.72rem; color: var(--text-dim); display: block; margin-top: 1px;">
                        {{ __('portal.live_traffic_analytics_desc') }} &bull; {{ __('portal.auto_refreshing') }}
                    </span>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 1rem; font-size: 0.75rem;">
                <span id="prof-lbw-updated" style="color: var(--text-muted); font-family: var(--font-mono);">{{ __('portal.last_live_update') }}: {{ now()->format('H:i:s') }}</span>
                <span id="prof-refresh-indicator" style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--cyan-fiber); font-size: 0.72rem; font-weight: 600;">
                    <span class="pulse-dot" style="width: 7px; height: 7px; background: var(--cyan-fiber); box-shadow: 0 0 8px var(--cyan-fiber);"></span>
                    <span>{{ __('portal.live_5s') }}</span>
                </span>
            </div>
        </div>

        <div style="padding: 1.35rem 1.5rem;">
            <!-- Real-time Metric Gauges Row (Download, Upload, Session Usage Totals) -->
            <div class="lbw-gauges" style="margin-bottom: 1.25rem;">
                <!-- 1. Download Speed Gauge -->
                <div class="lbw-gauge lbw-gauge-down" style="position: relative;">
                    <div class="lbw-gauge-icon" style="color: #06b6d4; background: rgba(6, 182, 212, 0.1); width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <span class="lbw-gauge-label">{{ __('portal.download_speed') }}</span>
                            <span id="prof-dl-peak" style="font-size: 0.7rem; color: var(--text-dim); font-family: var(--font-mono);">{{ __('portal.peak') }}: —</span>
                        </div>
                        <div class="lbw-gauge-value" id="prof-dl-human">—</div>
                        <div class="lbw-gauge-bar-wrap">
                            <div class="lbw-gauge-bar lbw-gauge-bar-down" id="prof-dl-bar" style="width: 0%;"></div>
                        </div>
                    </div>
                </div>

                <!-- 2. Upload Speed Gauge -->
                <div class="lbw-gauge lbw-gauge-up" style="position: relative;">
                    <div class="lbw-gauge-icon" style="color: #a78bfa; background: rgba(167, 139, 250, 0.1); width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <span class="lbw-gauge-label">{{ __('portal.upload_speed') }}</span>
                            <span id="prof-ul-peak" style="font-size: 0.7rem; color: var(--text-dim); font-family: var(--font-mono);">{{ __('portal.peak') }}: —</span>
                        </div>
                        <div class="lbw-gauge-value lbw-gauge-value-up" id="prof-ul-human">—</div>
                        <div class="lbw-gauge-bar-wrap">
                            <div class="lbw-gauge-bar lbw-gauge-bar-up" id="prof-ul-bar" style="width: 0%;"></div>
                        </div>
                    </div>
                </div>

                <!-- 3. Cumulative Session Usage Totals (Real RouterOS byte counters) -->
                <div class="lbw-gauge" id="prof-usage-gauge" style="position: relative;">
                    <div class="lbw-gauge-icon" style="color: #10b981; background: rgba(16, 185, 129, 0.1); width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7zm0 4h16M8 4v4m8-4v4" />
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <span class="lbw-gauge-label">{{ __('portal.session_usage_totals') }}</span>
                            <span id="prof-total-usage-val" style="font-size: 0.75rem; color: #10b981; font-family: var(--font-mono); font-weight: 700;">—</span>
                        </div>
                        <div id="prof-session-usage-breakdown" class="lbw-session-info" style="margin-top: 0.35rem;">
                            <div>
                                <span class="lbw-si-label">{{ __('portal.downloaded_this_session') }}:</span>
                                <span class="lbw-si-val" id="prof-session-dl" style="color: #06b6d4;">—</span>
                            </div>
                            <div>
                                <span class="lbw-si-label">{{ __('portal.uploaded_this_session') }}:</span>
                                <span class="lbw-si-val" id="prof-session-ul" style="color: #a78bfa;">—</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Professional Live Bandwidth Graph -->
            <div class="lbw-chart-wrap" style="position: relative; border-radius: 12px; padding: 1rem 1.25rem; background: var(--bg-app); border: 1px solid var(--border-subtle); margin-bottom: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem; flex-wrap: wrap; gap: 0.5rem;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.06em;">
                        {{ __('portal.live_bandwidth_graph') }}
                    </span>
                    <div style="display: flex; gap: 1rem; font-size: 0.74rem; align-items: center; flex-wrap: wrap;">
                        <span style="display: flex; align-items: center; gap: 0.35rem; color: var(--text-muted);">
                            <span style="width: 10px; height: 3px; background: #06b6d4; display: inline-block; border-radius: 2px;"></span>
                            {{ __('portal.download') }} (<strong id="prof-chart-dl-val" style="color: #06b6d4; font-family: var(--font-mono);">0 bps</strong>)
                        </span>
                        <span style="display: flex; align-items: center; gap: 0.35rem; color: var(--text-muted);">
                            <span style="width: 10px; height: 3px; background: #a78bfa; display: inline-block; border-radius: 2px;"></span>
                            {{ __('portal.upload') }} (<strong id="prof-chart-ul-val" style="color: #a78bfa; font-family: var(--font-mono);">0 bps</strong>)
                        </span>
                    </div>
                </div>

                <!-- Canvas -->
                <div style="position: relative; width: 100%; height: 210px;">
                    <canvas id="profLbwChart"></canvas>
                </div>

                <!-- Status Overlay (Shown when MikroTik not configured / router offline / PPPoE offline) -->
                <div id="prof-chart-overlay" class="lbw-status-overlay" style="display: none; border-radius: 10px;">
                    <div id="prof-overlay-icon" class="lbw-overlay-icon">📡</div>
                    <div id="prof-overlay-title" class="lbw-overlay-title">{{ __('portal.no_live_data_available') }}</div>
                    <div id="prof-overlay-desc" class="lbw-overlay-desc">
                        {{ __('portal.no_live_data_desc') }}
                    </div>
                </div>
            </div>

            <!-- Session & Connection Telemetry Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem; background: rgba(15, 23, 42, 0.25); padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid var(--border-subtle); font-size: 0.8rem;">
                <div>
                    <span style="color: var(--text-dim); display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em;">Portal Login Username</span>
                    <strong style="color: #38bdf8; font-family: var(--font-mono);">{{ $user->username ?? $customer->customer_code }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-dim); display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em;">{{ __('portal.pppoe_username') }}</span>
                    <strong style="color: var(--cyan-fiber); font-family: var(--font-mono);">{{ $customer->pppoe_username ?: ($customer->hotspot_username ?: __('portal.awaiting_binding')) }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-dim); display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em;">{{ __('portal.assigned_ip_address') }}</span>
                    <strong id="prof-telemetry-ip" style="color: var(--text-main); font-family: var(--font-mono);">{{ $networkStatus['ip'] ?? ($customer->ip_address ?: '—') }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-dim); display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em;">{{ __('portal.mac_caller_id') }}</span>
                    <strong id="prof-telemetry-mac" style="color: var(--text-main); font-family: var(--font-mono);">{{ $networkStatus['mac'] ?? ($customer->mac_address ?: '—') }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-dim); display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em;">{{ __('portal.session_duration') }}</span>
                    <strong id="prof-telemetry-uptime" style="color: var(--text-main); font-family: var(--font-mono);">{{ $networkStatus['uptime'] ?? '—' }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-dim); display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em;">{{ __('portal.router_equipment') }}</span>
                    <strong id="prof-telemetry-router" style="color: var(--text-main); font-family: var(--font-mono);">{{ $customer->router?->name ?? ($networkStatus['router_name'] ?? __('portal.not_set')) }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-dim); display: block; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em;">{{ __('portal.assigned_plan') }}</span>
                    <strong style="color: var(--text-main);">{{ $customer->package ? $customer->package->name . ' (' . ($customer->package->speed_mbps ?? 0) . ' Mbps)' : __('portal.no_plan_assigned') }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     3. TWO-COLUMN MAIN DETAILS & SELF-SERVICE MANAGEMENT
     ========================================================================= -->
<div class="rd-grid-responsive rd-grid-2col">
    <!-- Left Column: Technical Network Telemetry + Contact Information -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        
        <!-- Card A: Read-Only Technical Network Information -->
        <div class="rd-card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.18);">
            <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    <span>{{ __('portal.connection_internet_info') }}</span>
                </div>
                <span class="rd-badge badge-neutral" style="font-size: 0.72rem; color: var(--text-dim); display: inline-flex; align-items: center; gap: 0.3rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    {{ __('portal.read_only_badge') }}
                </span>
            </div>
            <div class="rd-card-body" style="padding: 0;">
                <div style="display: flex; flex-direction: column;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.pppoe_username') }}</span>
                        <span style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); font-size: 0.88rem; word-break: break-all;">
                            {{ $customer->pppoe_username ?: '—' }}
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.assigned_ip') }}</span>
                        <span style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); font-size: 0.88rem; word-break: break-all;">
                            {{ $networkStatus['ip'] ?? ($customer->ip_address ?: '—') }}
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.mac_binding') }}</span>
                        <span style="font-family: var(--font-mono); font-weight: 600; color: var(--text-muted); font-size: 0.85rem; word-break: break-all;">
                            {{ $networkStatus['mac'] ?? ($customer->mac_address ?: '—') }}
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.live_connectivity') }}</span>
                        <div>
                            @if(($networkStatus['status'] ?? '') === 'online')
                                <span class="rd-badge badge-success"><span class="pulse-dot"></span>{{ __('portal.online') }}</span>
                            @elseif(($networkStatus['status'] ?? '') === 'suspended')
                                <span class="rd-badge badge-danger">{{ __('portal.status_suspended') }}</span>
                            @elseif(($networkStatus['status'] ?? '') === 'not_configured')
                                <span class="rd-badge badge-neutral">{{ __('portal.not_configured') }}</span>
                            @elseif(($networkStatus['status'] ?? '') === 'not_connected')
                                <span class="rd-badge badge-warning">{{ __('portal.router_offline') }}</span>
                            @else
                                <span class="rd-badge badge-neutral">{{ __('portal.offline') }}</span>
                            @endif
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.router_gateway') }}</span>
                        <span style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">
                            {{ $customer->router?->name ?? ($networkStatus['router_name'] ?? '—') }}
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.session_uptime') }}</span>
                        <span style="font-family: var(--font-mono); font-weight: 600; color: var(--text-main); font-size: 0.85rem;">
                            {{ $networkStatus['uptime'] ?? '—' }}
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.service_type') }}</span>
                        <span style="text-transform: uppercase; font-family: var(--font-mono); font-weight: 700; color: var(--text-main); font-size: 0.85rem;">
                            {{ $customer->connection_type ?? 'PPPoE' }}
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; flex-wrap: wrap; gap: 0.5rem;">
                        <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.allocated_bandwidth') }}</span>
                        <span style="font-weight: 700; color: var(--cyan-fiber); font-size: 0.88rem;">
                            {{ $customer->package?->speed_mbps ?? 0 }} Mbps ({{ $customer->package?->name ?? 'Standard' }})
                        </span>
                    </div>
                </div>

                {{-- Security & Infrastructure Notice Footer --}}
                <div style="padding: 1rem 1.25rem; background: var(--bg-surface-elevated); border-top: 1px solid var(--border-subtle); border-radius: 0 0 var(--radius-lg) var(--radius-lg);">
                    <div style="display: flex; align-items: flex-start; gap: 0.65rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber); flex-shrink: 0; margin-top: 0.15rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <p style="margin: 0; font-size: 0.78rem; color: var(--text-muted); line-height: 1.45;">
                            {{ __('portal.protected_credential_notice') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card B: Personal & Contact Information (Self-Service Editable) -->
        <div class="rd-card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.18);">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                    </svg>
                    <span>{{ __('portal.personal_contact_info') }}</span>
                </div>
                <span class="rd-badge badge-neutral" style="font-size: 0.72rem; color: var(--cyan-fiber); border-color: rgba(6, 182, 212, 0.3);">
                    {{ __('portal.self_service_badge') }}
                </span>
            </div>
            <div class="rd-card-body" style="padding: 1.5rem;">
                <p style="margin-top: 0; margin-bottom: 1.25rem; font-size: 0.85rem; color: var(--text-muted);">
                    {{ __('portal.personal_contact_desc') }}
                </p>

                {{-- Read-Only Protected Identity Information Box --}}
                <div style="background: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1rem 1.15rem; margin-bottom: 1.25rem;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.85rem;">
                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-dim); text-transform: uppercase; font-weight: 600; margin-bottom: 0.2rem;">
                                {{ __('portal.customer_id') }}
                            </div>
                            <div style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); font-size: 0.9rem;">
                                {{ $customer->customer_code }}
                            </div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--text-dim); text-transform: uppercase; font-weight: 600; margin-bottom: 0.2rem;">
                                {{ __('portal.registered_mobile') }}
                            </div>
                            <div style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); font-size: 0.9rem;">
                                {{ $customer->mobile }}
                            </div>
                        </div>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.65rem; border-top: 1px dashed var(--border-subtle); padding-top: 0.5rem;">
                        🔒 {{ __('portal.primary_mobile_protected') }}
                    </div>
                </div>

                {{-- Permitted Self-Service Form --}}
                <form action="{{ route('customer.profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label class="form-label" style="display: flex; align-items: center; justify-content: space-between;">
                            <span>{{ __('portal.email_address') }}</span>
                        </label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" placeholder="customer@example.com">
                        @error('email') <span style="color: var(--danger); font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label class="form-label">{{ __('portal.alt_phone') }}</label>
                        <input type="text" name="alt_phone" class="form-control" value="{{ old('alt_phone', $customer->alt_phone) }}" placeholder="e.g. 01800-000000">
                        @error('alt_phone') <span style="color: var(--danger); font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="form-label">{{ __('portal.billing_address') }}</label>
                        <textarea name="billing_address" class="form-control" rows="3" placeholder="House, Road, Apartment, Area...">{{ old('billing_address', $customer->billing_address) }}</textarea>
                        @error('billing_address') <span style="color: var(--danger); font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; justify-content: center; min-height: 44px; font-weight: 700;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ __('portal.save_contact_details') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Account Security & Authentication Management -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        
        <!-- Card C: Account Security & Password Management -->
        <div class="rd-card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.18);">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    <span>{{ __('portal.account_security') }}</span>
                </div>
                <span class="rd-badge badge-neutral" style="font-size: 0.72rem; color: var(--cyan-fiber); border-color: rgba(6, 182, 212, 0.3);">
                    {{ __('portal.self_service_badge') }}
                </span>
            </div>
            <div class="rd-card-body" style="padding: 1.5rem;">
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0; margin-bottom: 1.5rem; line-height: 1.5;">
                    {{ __('portal.password_hint') }}
                </p>

                <form action="{{ route('customer.profile.change-password') }}" method="POST">
                    @csrf

                    {{-- Current Password --}}
                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label class="form-label" for="input_current_password">{{ __('portal.current_password') }}</label>
                        <div class="pw-toggle-wrap">
                            <input type="password" 
                                   id="input_current_password" 
                                   name="current_password" 
                                   class="form-control pw-toggle-input" 
                                   required 
                                   placeholder="{{ __('portal.current_password_placeholder') }}">
                            <button type="button" 
                                     class="pw-toggle-btn" 
                                     onclick="togglePasswordVisibility('input_current_password', this)" 
                                     title="{{ __('portal.show_password') }}" 
                                     aria-label="{{ __('portal.show_password') }}"
                                     tabindex="-1">
                                <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        @error('current_password') <span style="color: var(--danger); font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    {{-- New Password --}}
                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label class="form-label" for="input_password">{{ __('portal.new_password') }}</label>
                        <div class="pw-toggle-wrap">
                            <input type="password" 
                                   id="input_password" 
                                   name="password" 
                                   class="form-control pw-toggle-input" 
                                   required 
                                   placeholder="{{ __('portal.new_password_placeholder') }}">
                            <button type="button" 
                                     class="pw-toggle-btn" 
                                     onclick="togglePasswordVisibility('input_password', this)" 
                                     title="{{ __('portal.show_password') }}" 
                                     aria-label="{{ __('portal.show_password') }}"
                                     tabindex="-1">
                                <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        @error('password') <span style="color: var(--danger); font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    {{-- Confirm New Password --}}
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="form-label" for="input_password_confirmation">{{ __('portal.confirm_new_password') }}</label>
                        <div class="pw-toggle-wrap">
                            <input type="password" 
                                   id="input_password_confirmation" 
                                   name="password_confirmation" 
                                   class="form-control pw-toggle-input" 
                                   required 
                                   placeholder="{{ __('portal.confirm_password_placeholder') }}">
                            <button type="button" 
                                     class="pw-toggle-btn" 
                                     onclick="togglePasswordVisibility('input_password_confirmation', this)" 
                                     title="{{ __('portal.show_password') }}" 
                                     aria-label="{{ __('portal.show_password') }}"
                                     tabindex="-1">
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

                    <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; justify-content: center; min-height: 44px; font-weight: 700;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>{{ __('portal.update_password') }}</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Card D: Support & Administrative Shifting Assistance Box -->
        <div class="rd-card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.18); border-left: 3px solid var(--cyan-fiber);">
            <div class="rd-card-body" style="padding: 1.35rem 1.5rem;">
                <div style="display: flex; gap: 0.85rem; align-items: flex-start;">
                    <div class="reg-icon-box" style="background: rgba(6, 182, 212, 0.12); color: var(--cyan-fiber); width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 0.95rem; color: var(--text-main); margin-bottom: 0.25rem;">
                            {{ __('portal.need_help_heading') }}
                        </div>
                        <p style="margin: 0 0 1rem 0; font-size: 0.82rem; color: var(--text-muted); line-height: 1.5;">
                            {{ __('portal.need_help_desc') }}
                        </p>
                        <a href="{{ route('customer.tickets.create') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.8rem; font-weight: 600;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>{{ __('portal.contact_support_btn') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>


@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const CUST_API_URL   = '{{ route("customer.live-traffic") }}';
    const PKG_SPEED_MBPS = {{ (int) ($customer->package?->speed_mbps ?? 50) }};
    const MAX_BPS        = PKG_SPEED_MBPS * 1000000;
    const MAX_POINTS     = 60; // 60 points rolling history
    const POLL_MS        = 30000; // Lightweight 30-second polling interval (optimized)

    const labels = Array(MAX_POINTS).fill('');
    const dlData = Array(MAX_POINTS).fill(null);
    const ulData = Array(MAX_POINTS).fill(null);

    let peakDlBps = 0;
    let peakUlBps = 0;
    let isRequesting = false;
    let pollTimer = null;

    const canvas = document.getElementById('profLbwChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    // Chart.js Gradients
    const gradDl = ctx.createLinearGradient(0, 0, 0, 210);
    gradDl.addColorStop(0, 'rgba(6, 182, 212, 0.25)');
    gradDl.addColorStop(1, 'rgba(6, 182, 212, 0.0)');

    const gradUl = ctx.createLinearGradient(0, 0, 0, 210);
    gradUl.addColorStop(0, 'rgba(167, 139, 250, 0.20)');
    gradUl.addColorStop(1, 'rgba(167, 139, 250, 0.0)');

    function formatBpsAuto(bps) {
        if (!bps || bps <= 0) return '0 bps';
        if (bps >= 1000000000) return (bps / 1000000000).toFixed(2) + ' Gbps';
        if (bps >= 1000000) return (bps / 1000000).toFixed(2) + ' Mbps';
        if (bps >= 1000) return (bps / 1000).toFixed(1) + ' Kbps';
        return bps + ' bps';
    }

    const profChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: @json(__('portal.download')),
                    data: dlData,
                    borderColor: '#06b6d4',
                    backgroundColor: gradDl,
                    borderWidth: 2,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    tension: 0.35,
                    fill: true
                },
                {
                    label: @json(__('portal.upload')),
                    data: ulData,
                    borderColor: '#a78bfa',
                    backgroundColor: gradUl,
                    borderWidth: 2,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    tension: 0.35,
                    fill: true
                },
            ]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                    titleColor: '#e2e8f0',
                    bodyColor: '#94a3b8',
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1,
                    padding: 9,
                    displayColors: true,
                    callbacks: {
                        label: function (ctx) {
                            const valMbps = ctx.parsed.y !== null ? ctx.parsed.y : 0;
                            return ctx.dataset.label + ': ' + formatBpsAuto(valMbps * 1000000);
                        }
                    }
                }
            },
            scales: {
                x: {
                    display: false,
                    grid: { display: false }
                },
                y: {
                    min: 0,
                    suggestedMax: Math.max(5, PKG_SPEED_MBPS),
                    grid: {
                        color: document.documentElement.getAttribute('data-theme') === 'light' ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.04)'
                    },
                    ticks: {
                        color: document.documentElement.getAttribute('data-theme') === 'light' ? '#475569' : '#64748b',
                        font: { size: 10, family: 'monospace' },
                        callback: function(v) {
                            if (v === 0) return '0';
                            if (v >= 1000) return (v / 1000).toFixed(1) + ' Gbps';
                            if (v >= 1) return v + ' Mbps';
                            return (v * 1000).toFixed(0) + ' Kbps';
                        }
                    }
                }
            }
        }
    });

    // Dynamic light/dark theme listener
    window.addEventListener('theme-changed', function (e) {
        const isLight = e.detail.theme === 'light';
        if (profChart && profChart.options && profChart.options.scales && profChart.options.scales.y) {
            profChart.options.scales.y.grid.color = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.04)';
            profChart.options.scales.y.ticks.color = isLight ? '#475569' : '#64748b';
            profChart.update('none');
        }
    });

    const badge       = document.getElementById('prof-lbw-badge');
    const updated     = document.getElementById('prof-lbw-updated');
    const dlH         = document.getElementById('prof-dl-human');
    const ulH         = document.getElementById('prof-ul-human');
    const dlBar       = document.getElementById('prof-dl-bar');
    const ulBar       = document.getElementById('prof-ul-bar');
    const dlPeakEl    = document.getElementById('prof-dl-peak');
    const ulPeakEl    = document.getElementById('prof-ul-peak');
    const chartDlVal  = document.getElementById('prof-chart-dl-val');
    const chartUlVal  = document.getElementById('prof-chart-ul-val');
    const totalUsageEl= document.getElementById('prof-total-usage-val');
    const sessionDlEl = document.getElementById('prof-session-dl');
    const sessionUlEl = document.getElementById('prof-session-ul');
    const overlay     = document.getElementById('prof-chart-overlay');
    const overlayIcon = document.getElementById('prof-overlay-icon');
    const overlayTitle= document.getElementById('prof-overlay-title');
    const overlayDesc = document.getElementById('prof-overlay-desc');
    const telIp       = document.getElementById('prof-telemetry-ip');
    const telMac      = document.getElementById('prof-telemetry-mac');
    const telUptime   = document.getElementById('prof-telemetry-uptime');
    const telRouter   = document.getElementById('prof-telemetry-router');

    function fmtTime() {
        const d = new Date();
        return d.getHours().toString().padStart(2,'0') + ':'
             + d.getMinutes().toString().padStart(2,'0') + ':'
             + d.getSeconds().toString().padStart(2,'0');
    }

    function barPct(bps) {
        return MAX_BPS > 0 ? Math.min(100, (bps / MAX_BPS) * 100).toFixed(1) + '%' : '0%';
    }

    function pushChart(dlBps, ulBps) {
        labels.push(fmtTime()); labels.shift();
        const dlMbps = parseFloat((dlBps / 1000000).toFixed(3));
        const ulMbps = parseFloat((ulBps / 1000000).toFixed(3));
        dlData.push(dlMbps); dlData.shift();
        ulData.push(ulMbps); ulData.shift();
        if (chartDlVal) chartDlVal.textContent = formatBpsAuto(dlBps);
        if (chartUlVal) chartUlVal.textContent = formatBpsAuto(ulBps);
        profChart.update('none');
    }

    const STATUS_MAP = {
        online:           { badge: 'badge-success',   icon: '🟢', title: null },
        offline:          { badge: 'badge-secondary', icon: '🔴', title: @json(__('portal.subscriber_offline')), desc: @json(__('portal.pppoe_line_disconnected')) },
        suspended:        { badge: 'badge-danger',    icon: '🚫', title: @json(__('portal.service_suspended')), desc: @json(__('portal.subscriber_line_disconnected')) },
        not_configured:   { badge: 'badge-neutral',   icon: '⚙️', title: @json(__('portal.mikrotik_not_configured')), desc: @json(__('portal.no_router_mapped_desc')) },
        router_offline:   { badge: 'badge-warning',   icon: '📡', title: @json(__('portal.router_offline_live')), desc: @json(__('portal.router_offline_desc')) },
        no_binding:       { badge: 'badge-neutral',   icon: '🔗', title: @json(__('portal.no_network_binding')), desc: @json(__('portal.no_binding_desc')) },
        data_unavailable: { badge: 'badge-warning',   icon: '⚠️', title: @json(__('portal.no_live_data_available')), desc: @json(__('portal.no_live_data_desc')) }
    };

    function updateOverlay(status, customDetails) {
        const cfg = STATUS_MAP[status] || { badge: 'badge-neutral', icon: '❓', title: @json(__('portal.no_live_data_available')), desc: customDetails || '' };
        if (badge) {
            badge.className = 'rd-badge ' + cfg.badge;
            badge.textContent = cfg.title ? (status === 'not_configured' ? @json(__('portal.not_configured')) : cfg.title.split('/')[0].trim()) : @json(__('portal.online'));
        }

        if (status === 'online') {
            if (overlay) overlay.style.display = 'none';
        } else {
            if (overlayIcon)  overlayIcon.textContent  = cfg.icon;
            if (overlayTitle) overlayTitle.textContent = cfg.title || @json(__('portal.no_live_data_available'));
            if (overlayDesc)  overlayDesc.textContent  = customDetails || cfg.desc || @json(__('portal.no_live_data_desc'));
            if (overlay)      overlay.style.display    = 'flex';
        }
    }

    async function poll() {
        if (isRequesting || document.hidden) return;
        isRequesting = true;

        try {
            const r = await fetch(CUST_API_URL, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!r.ok) throw new Error('HTTP ' + r.status);
            const d = await r.json();

            if (updated) updated.textContent = @json(__('portal.last_live_update')) + ': ' + fmtTime();
            updateOverlay(d.status, d.details);

            if (d.status === 'online') {
                const dl = d.download_bps || 0;
                const ul = d.upload_bps   || 0;

                if (dlH) dlH.textContent = d.download_human || formatBpsAuto(dl);
                if (ulH) ulH.textContent = d.upload_human   || formatBpsAuto(ul);
                if (dlBar) dlBar.style.width = barPct(dl);
                if (ulBar) ulBar.style.width = barPct(ul);

                if (dl > peakDlBps) {
                    peakDlBps = dl;
                    if (dlPeakEl) dlPeakEl.textContent = @json(__('portal.peak')) + ': ' + (d.download_human || formatBpsAuto(peakDlBps));
                }
                if (ul > peakUlBps) {
                    peakUlBps = ul;
                    if (ulPeakEl) ulPeakEl.textContent = @json(__('portal.peak')) + ': ' + (d.upload_human || formatBpsAuto(peakUlBps));
                }

                // Cumulative Session Usage Totals (Real RouterOS counters)
                if (d.total_bytes_human) {
                    if (totalUsageEl) totalUsageEl.textContent = d.total_bytes_human;
                    if (sessionDlEl)  sessionDlEl.textContent  = d.download_bytes_human || '—';
                    if (sessionUlEl)  sessionUlEl.textContent  = d.upload_bytes_human || '—';
                } else if (d.total_bytes > 0) {
                    if (totalUsageEl) totalUsageEl.textContent = (d.total_bytes / (1024*1024)).toFixed(2) + ' MB';
                    if (sessionDlEl)  sessionDlEl.textContent  = (d.download_bytes / (1024*1024)).toFixed(2) + ' MB';
                    if (sessionUlEl)  sessionUlEl.textContent  = (d.upload_bytes / (1024*1024)).toFixed(2) + ' MB';
                } else {
                    if (totalUsageEl) totalUsageEl.textContent = '—';
                    if (sessionDlEl)  sessionDlEl.textContent  = '—';
                    if (sessionUlEl)  sessionUlEl.textContent  = '—';
                }

                // Real Connection Telemetry
                const s = d.session || {};
                if (telIp && s.ip) telIp.textContent = s.ip;
                if (telMac && s.mac) telMac.textContent = s.mac;
                if (telUptime && s.uptime) telUptime.textContent = s.uptime;
                if (telRouter && d.router_name) telRouter.textContent = d.router_name;

                pushChart(dl, ul);
            } else {
                if (dlH) dlH.textContent = '—';
                if (ulH) ulH.textContent = '—';
                if (dlBar) dlBar.style.width = '0%';
                if (ulBar) ulBar.style.width = '0%';
                if (totalUsageEl) totalUsageEl.textContent = '—';
                if (sessionDlEl)  sessionDlEl.textContent  = '—';
                if (sessionUlEl)  sessionUlEl.textContent  = '—';
                pushChart(0, 0);
            }
        } catch (e) {
            if (badge) {
                badge.className = 'rd-badge badge-warning';
                badge.textContent = @json(__('portal.telemetry_unavailable'));
            }
            if (updated) updated.textContent = @json(__('portal.last_live_update')) + ': ' + fmtTime();
            updateOverlay('data_unavailable', @json(__('portal.no_live_data_desc')));
            pushChart(0, 0);
        } finally {
            isRequesting = false;
        }
    }

    // Initial poll
    poll();

    // Start recurring timer
    pollTimer = setInterval(poll, POLL_MS);

    // Pause polling when browser tab is inactive, resume immediately on visible
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            poll();
        }
    });

    // Cleanup on window unload
    window.addEventListener('beforeunload', function () {
        if (pollTimer) clearInterval(pollTimer);
    });
})();
</script>
@endpush

