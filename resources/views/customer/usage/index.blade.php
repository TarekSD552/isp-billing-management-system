@extends('layouts.customer')

@section('title', __('portal.internet_usage'))

@section('content')
<div class="page-header" style="margin-bottom: 2rem;">
    <div>
        <h1 class="page-title">{{ __('portal.internet_usage') }}</h1>
        <p class="page-desc">{{ __('portal.usage_desc') }}</p>
    </div>

    <a href="{{ route('customer.dashboard') }}" class="rd-btn rd-btn-outline">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        {{ __('portal.back_to_dashboard') }}
    </a>
</div>

<!-- =========================================================================
     1. PERSISTENT INTERNET USAGE SUMMARY CARDS (TODAY & THIS MONTH)
     ========================================================================= -->
<div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); margin-bottom: 1.75rem;">
    <!-- Today's Usage Card -->
    <div class="rd-stat-card" style="position: relative; overflow: hidden;">
        <div class="stat-header">
            <div>
                <span class="stat-title" style="text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.78rem;">
                    {{ __('portal.todays_usage') }}
                </span>
                <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.15rem;">
                    {{ \Carbon\Carbon::now()->format('d M, Y') }}
                </div>
            </div>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.5rem; font-family: var(--font-mono); color: var(--cyan-fiber); margin: 0.5rem 0;">
            {{ $todayUsage['total_human'] }}
        </div>
        <div class="stat-subtext" style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-subtle); padding-top: 0.5rem; font-size: 0.78rem;">
            <span>
                <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#06b6d4; margin-right:4px;"></span>
                {{ __('portal.download') }}: <strong style="font-family: var(--font-mono);">{{ $todayUsage['download_human'] }}</strong>
            </span>
            <span>
                <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#a78bfa; margin-right:4px;"></span>
                {{ __('portal.upload') }}: <strong style="font-family: var(--font-mono);">{{ $todayUsage['upload_human'] }}</strong>
            </span>
        </div>
    </div>

    <!-- Selected Month's Usage Card -->
    <div class="rd-stat-card" style="position: relative; overflow: hidden;">
        <div class="stat-header">
            <div>
                <span class="stat-title" style="text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.78rem;">
                    {{ __('portal.this_month_usage') }}
                </span>
                <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.15rem;">
                    {{ $selectedMonthUsage['month_name'] }}
                </div>
            </div>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.5rem; font-family: var(--font-mono); color: #34d399; margin: 0.5rem 0;">
            {{ $selectedMonthUsage['total_human'] }}
        </div>
        <div class="stat-subtext" style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-subtle); padding-top: 0.5rem; font-size: 0.78rem;">
            <span>
                <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#06b6d4; margin-right:4px;"></span>
                {{ __('portal.download') }}: <strong style="font-family: var(--font-mono);">{{ $selectedMonthUsage['download_human'] }}</strong>
            </span>
            <span>
                <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#a78bfa; margin-right:4px;"></span>
                {{ __('portal.upload') }}: <strong style="font-family: var(--font-mono);">{{ $selectedMonthUsage['upload_human'] }}</strong>
            </span>
        </div>
    </div>
</div>

<!-- =========================================================================
     2. DAILY USAGE TREND CHART & MONTH SELECTOR
     ========================================================================= -->
<div class="rd-card" style="margin-bottom: 2rem;">
    <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5M9 11.25v1.5M12 9v3.75m3-6v6" />
            </svg>
            <span>{{ __('portal.daily_usage_chart') }} ({{ $selectedMonthUsage['month_name'] }})</span>
        </div>

        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <!-- Month Selection Dropdown -->
            <form method="GET" action="{{ route('customer.usage.index') }}" style="display: flex; align-items: center; gap: 0.5rem;">
                <label for="month-select" style="font-size: 0.78rem; color: var(--text-dim);">{{ __('portal.select_month') }}:</label>
                <select name="month" id="month-select" class="form-control" onchange="this.form.submit()" style="padding: 0.25rem 0.6rem; font-size: 0.8rem; border-radius: var(--radius-sm); font-family: var(--font-mono);">
                    @foreach($availableMonths as $m)
                        <option value="{{ $m['value'] }}" {{ $selectedMonth === $m['value'] ? 'selected' : '' }}>
                            {{ $m['label'] }}
                        </option>
                    @endforeach
                </select>
            </form>

            <div style="display: flex; gap: 0.75rem; font-size: 0.74rem;">
                <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width:10px;height:3px;background:#06b6d4;display:inline-block;border-radius:2px;"></span> {{ __('portal.download') }} (MB)</span>
                <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width:10px;height:3px;background:#a78bfa;display:inline-block;border-radius:2px;"></span> {{ __('portal.upload') }} (MB)</span>
            </div>
        </div>
    </div>
    <div class="rd-card-body" style="padding: 1.25rem;">
        <div style="position: relative; width: 100%; height: 200px;">
            <canvas id="customerPortalUsageChart"></canvas>
        </div>
    </div>
</div>

<!-- =========================================================================
     3. DAILY USAGE BREAKDOWN TABLE
     ========================================================================= -->
<div class="rd-card" style="margin-bottom: 2rem;">
    <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
            </svg>
            <span>{{ __('portal.daily_usage_breakdown') }} ({{ $selectedMonthUsage['month_name'] }})</span>
        </div>
        <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">
            {{ $dailyUsages->count() }} {{ __('portal.days') ?? 'Days' }}
        </span>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        @if($dailyUsages->isEmpty())
            <div style="text-align: center; padding: 3rem 1.5rem; color: var(--text-muted);">
                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="opacity: 0.35; margin: 0 auto 0.5rem auto;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                </svg>
                <p style="margin: 0; font-size: 0.88rem; font-weight: 600; color: var(--text-main);">{{ __('portal.no_usage_data_available') }}</p>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.78rem; color: var(--text-dim);">{{ __('portal.no_usage_data_desc') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('portal.date') }}</th>
                            <th style="text-align: right;">{{ __('portal.download') }}</th>
                            <th style="text-align: right;">{{ __('portal.upload') }}</th>
                            <th style="text-align: right;">{{ __('portal.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dailyUsages as $day)
                            <tr>
                                <td style="font-family: var(--font-mono); font-size: 0.85rem; font-weight: 600;">
                                    {{ \Carbon\Carbon::parse($day->usage_date)->format('d M, Y (l)') }}
                                </td>
                                <td style="text-align: right; font-family: var(--font-mono); font-size: 0.85rem; color: #22d3ee;">
                                    {{ format_bytes($day->download_bytes) }}
                                </td>
                                <td style="text-align: right; font-family: var(--font-mono); font-size: 0.85rem; color: #c084fc;">
                                    {{ format_bytes($day->upload_bytes) }}
                                </td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 700; font-size: 0.88rem; color: var(--text-main);">
                                    {{ format_bytes($day->total_bytes) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- =========================================================================
     4. LIVE ACTIVE SESSION METRICS (PRESERVED)
     ========================================================================= -->
@if($isLive && $usageData)
<div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); margin-bottom: 2rem;">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('portal.active_session_uptime') }}</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem; font-family: var(--font-mono); color: var(--cyan-fiber);">
            {{ $usageData['uptime'] }}
        </div>
        <div class="stat-subtext">
            <span>{{ __('portal.continuous_line_connectivity') }}</span>
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('portal.session_download_volume') }}</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem; font-family: var(--font-mono);">
            @if(isset($usageData['tx_bytes']) && $usageData['tx_bytes'] > 0)
                {{ format_bytes($usageData['tx_bytes']) }}
            @else
                0 B
            @endif
        </div>
        <div class="stat-subtext">
            <span>{{ __('portal.server_to_client_bytes') }}</span>
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('portal.session_upload_volume') }}</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem; font-family: var(--font-mono);">
            @if(isset($usageData['rx_bytes']) && $usageData['rx_bytes'] > 0)
                {{ format_bytes($usageData['rx_bytes']) }}
            @else
                0 B
            @endif
        </div>
        <div class="stat-subtext">
            <span>{{ __('portal.client_to_gateway_bytes') }}</span>
        </div>
    </div>
</div>

<div class="rd-card" style="margin-bottom: 2rem;">
    <div class="rd-card-header">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
            </svg>
            <span>{{ __('portal.active_session_interface_details') }}</span>
        </div>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        <div style="display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.pppoe_hotspot_username') }}</span>
                <span style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); font-size: 0.85rem;">{{ $customer->pppoe_username ?: ($customer->hotspot_username ?: 'N/A') }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.live_ip_address') }}</span>
                <span style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); font-size: 0.85rem;">{{ $usageData['ip_address'] }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.mac_caller_id') }}</span>
                <span style="font-family: var(--font-mono); font-weight: 600; color: var(--text-muted); font-size: 0.85rem;">{{ $usageData['mac_address'] }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem;">
                <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.assigned_edge_router') }}</span>
                <span style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">{{ $usageData['router_name'] }}</span>
            </div>
        </div>
    </div>
</div>
@else
<!-- Zero Fake Data Empty State -->
<div class="rd-card" style="margin-bottom: 2rem;">
    <div class="rd-card-body" style="text-align: center; padding: 3rem 2rem;">
        <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(245, 158, 11, 0.1); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem auto;">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="#f59e0b">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
        </div>
        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.4rem 0;">{{ __('portal.no_active_session_title') }}</h3>
        <p style="color: var(--text-muted); font-size: 0.85rem; max-width: 480px; margin: 0 auto;">
            {{ __('portal.no_active_session_desc') }}
        </p>
    </div>
</div>
@endif

@push('scripts')
<script>
(function () {
    const ctx = document.getElementById('customerPortalUsageChart');
    if (!ctx) return;

    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    const labels = @json($dailyChartData['labels'] ?? []);
    const dlData = @json($dailyChartData['download_mb'] ?? []);
    const ulData = @json($dailyChartData['upload_mb'] ?? []);

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: '{{ __("portal.download") }} (MB)',
                    data: dlData,
                    borderColor: isLight ? '#0891b2' : '#06b6d4',
                    backgroundColor: isLight ? 'rgba(8,145,178,0.12)' : 'rgba(6,182,212,0.12)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 4,
                    tension: 0.3,
                    fill: true,
                },
                {
                    label: '{{ __("portal.upload") }} (MB)',
                    data: ulData,
                    borderColor: isLight ? '#7c3aed' : '#a78bfa',
                    backgroundColor: isLight ? 'rgba(124,58,237,0.10)' : 'rgba(167,139,250,0.10)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 4,
                    tension: 0.3,
                    fill: true,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            return ctx.dataset.label + ': ' + (ctx.parsed.y !== null ? ctx.parsed.y.toLocaleString() + ' MB' : '0 MB');
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: isLight ? '#64748b' : '#94a3b8',
                        font: { size: 10, family: 'var(--font-mono)' },
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 14,
                    }
                },
                y: {
                    min: 0,
                    grid: { color: isLight ? 'rgba(0,0,0,0.06)' : 'rgba(255,255,255,0.05)' },
                    ticks: {
                        color: isLight ? '#64748b' : '#94a3b8',
                        font: { size: 10, family: 'var(--font-mono)' },
                        callback: val => val + ' MB'
                    }
                }
            }
        }
    });
})();
</script>
@endpush
@endsection
