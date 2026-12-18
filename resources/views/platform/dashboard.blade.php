@extends('layouts.platform')

@section('title', 'Platform Owner Master SaaS Dashboard')
@section('page_title', 'SaaS Command Center')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Welcome Header Banner with Quick Actions -->
    <div class="rd-card" style="background: linear-gradient(135deg, rgba(79, 70, 229, 0.12), rgba(6, 182, 212, 0.1)); border-color: rgba(99, 102, 241, 0.3);">
        <div class="rd-card-body" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.25rem; padding: 1.5rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                    <span class="platform-badge-owner">Master Control Plane</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Central Tenant Oversight</span>
                </div>
                <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.35rem 0;">
                    SaaS Platform Master Dashboard
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    Platform Owner Command Center &bull; Real-time ISP fleet metrics &bull; Real SaaS rental revenue &bull; Tenant lifecycle oversight
                </p>
            </div>
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                <a href="{{ route('platform.tenants.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ Add New ISP</span>
                </a>
                <a href="{{ route('platform.subscriptions.index') }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                    Subscriptions Fleet
                </a>
                <a href="{{ route('platform.revenue.payments') }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                    Rental Payments
                </a>
                <a href="{{ route('platform.subscriptions.expiring') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="border-color: rgba(245, 158, 11, 0.4); color: #f59e0b;">
                    Expiring Soon
                </a>
            </div>
        </div>
    </div>

    <!-- Commercial SaaS Primary Metrics Grid (Real Data Only) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
        <!-- Card 1: Total ISPs -->
        <div class="rd-card">
            <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.85rem; padding: 1.25rem;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: rgba(99, 102, 241, 0.15); color: var(--primary-light); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Total Tenants (ISPs)</span>
                    <h2 style="font-size: 1.55rem; font-weight: 800; color: var(--text-main); margin: 0.1rem 0 0 0;">
                        {{ $metrics['total_tenants'] }}
                    </h2>
                </div>
            </div>
        </div>

        <!-- Card 2: Active ISPs -->
        <div class="rd-card">
            <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.85rem; padding: 1.25rem;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: rgba(16, 185, 129, 0.15); color: #10b981; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Active Tenants (ISPs)</span>
                    <h2 style="font-size: 1.55rem; font-weight: 800; color: #10b981; margin: 0.1rem 0 0 0;">
                        {{ $metrics['active_tenants'] }}
                    </h2>
                </div>
            </div>
        </div>

        <!-- Card 3: Expired ISPs -->
        <div class="rd-card">
            <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.85rem; padding: 1.25rem;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: rgba(239, 68, 68, 0.15); color: #ef4444; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Expired ISPs</span>
                    <h2 style="font-size: 1.55rem; font-weight: 800; color: #ef4444; margin: 0.1rem 0 0 0;">
                        {{ $metrics['expired_tenants'] }}
                    </h2>
                </div>
            </div>
        </div>

        <!-- Card 4: Suspended ISPs -->
        <div class="rd-card">
            <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.85rem; padding: 1.25rem;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: rgba(245, 158, 11, 0.15); color: #f59e0b; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </div>
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Suspended ISPs</span>
                    <h2 style="font-size: 1.55rem; font-weight: 800; color: #f59e0b; margin: 0.1rem 0 0 0;">
                        {{ $metrics['suspended_tenants'] }}
                    </h2>
                </div>
            </div>
        </div>

        <!-- Card 5: Pending / Scheduled ISPs -->
        <div class="rd-card">
            <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.85rem; padding: 1.25rem;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: rgba(148, 163, 184, 0.15); color: #94a3b8; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Pending / Scheduled</span>
                    <h2 style="font-size: 1.55rem; font-weight: 800; color: #94a3b8; margin: 0.1rem 0 0 0;">
                        {{ $metrics['pending_tenants'] }}
                    </h2>
                </div>
            </div>
        </div>

        <!-- Card 6: Lifetime ISPs -->
        <div class="rd-card">
            <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.85rem; padding: 1.25rem;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: rgba(168, 85, 247, 0.15); color: #c084fc; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                </div>
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Lifetime ISPs</span>
                    <h2 style="font-size: 1.55rem; font-weight: 800; color: #c084fc; margin: 0.1rem 0 0 0;">
                        {{ $metrics['lifetime_tenants'] }}
                    </h2>
                </div>
            </div>
        </div>

        <!-- Card 7: Expiring Soon (30d) -->
        <div class="rd-card">
            <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.85rem; padding: 1.25rem;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: rgba(245, 158, 11, 0.15); color: #f59e0b; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Expiring Soon (&le;30d)</span>
                    <h2 style="font-size: 1.55rem; font-weight: 800; color: #f59e0b; margin: 0.1rem 0 0 0;">
                        {{ $metrics['expiring_soon_30d'] }}
                    </h2>
                </div>
            </div>
        </div>

        <!-- Card 8: Total SaaS Revenue -->
        <div class="rd-card" style="border-color: rgba(6, 182, 212, 0.3);">
            <div class="rd-card-body" style="display: flex; align-items: center; gap: 0.85rem; padding: 1.25rem;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: rgba(6, 182, 212, 0.15); color: #06b6d4; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <span style="font-size: 1.25rem; font-weight: 800;">৳</span>
                </div>
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); font-weight: 600;">Total SaaS Revenue</span>
                    <h2 style="font-size: 1.5rem; font-weight: 800; color: #06b6d4; margin: 0.1rem 0 0 0;">
                        ৳{{ number_format($metrics['total_revenue'], 2) }}
                    </h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Real Metrics Ribbon -->
    <div class="rd-card" style="background: rgba(255, 255, 255, 0.02);">
        <div class="rd-card-body" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; padding: 1rem 1.5rem;">
            <div>
                <span style="font-size: 0.7rem; text-transform: uppercase; color: var(--text-dim); font-weight: 700; letter-spacing: 0.04em;">New ISPs This Month</span>
                <div style="font-size: 1.25rem; font-weight: 800; color: var(--text-main); margin-top: 0.15rem;">
                    {{ $metrics['new_tenants_this_month'] }}
                </div>
            </div>
            <div>
                <span style="font-size: 0.7rem; text-transform: uppercase; color: var(--text-dim); font-weight: 700; letter-spacing: 0.04em;">Renewals This Month</span>
                <div style="font-size: 1.25rem; font-weight: 800; color: #10b981; margin-top: 0.15rem;">
                    {{ $metrics['renewals_this_month'] }}
                </div>
            </div>
            <div>
                <span style="font-size: 0.7rem; text-transform: uppercase; color: var(--text-dim); font-weight: 700; letter-spacing: 0.04em;">Revenue This Month</span>
                <div style="font-size: 1.25rem; font-weight: 800; color: #06b6d4; margin-top: 0.15rem;">
                    ৳{{ number_format($metrics['monthly_revenue'], 2) }}
                </div>
            </div>
            <div>
                <span style="font-size: 0.7rem; text-transform: uppercase; color: var(--text-dim); font-weight: 700; letter-spacing: 0.04em;">Revenue This Year</span>
                <div style="font-size: 1.25rem; font-weight: 800; color: var(--primary-light); margin-top: 0.15rem;">
                    ৳{{ number_format($metrics['yearly_revenue'], 2) }}
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section (Real Database Records Only) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.25rem;">
        <!-- Chart 1: SaaS Monthly Revenue -->
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                    </svg>
                    <span>SaaS Revenue by Month (Last 6 Months)</span>
                </div>
                <span style="font-size: 0.75rem; color: var(--text-dim);">Real Payments Only</span>
            </div>
            <div class="rd-card-body" style="padding: 1.5rem;">
                @php
                    $maxRev = max(1, ...array_column($chartsData['revenue_by_month'], 'amount'));
                    $hasRevenue = array_sum(array_column($chartsData['revenue_by_month'], 'amount')) > 0;
                @endphp

                @if($hasRevenue)
                <div style="display: flex; align-items: flex-end; gap: 1rem; height: 160px; padding-top: 1rem;">
                    @foreach($chartsData['revenue_by_month'] as $bar)
                        @php
                            $heightPct = max(8, round(($bar['amount'] / $maxRev) * 100));
                        @endphp
                        <div style="flex: 1; display: flex; flex-direction: column; align-items: center; height: 100%; justify-content: flex-end; gap: 0.4rem;">
                            <div style="font-size: 0.72rem; font-weight: 700; color: #06b6d4;">
                                @if($bar['amount'] > 0)
                                    ৳{{ number_format($bar['amount'], 0) }}
                                @else
                                    0
                                @endif
                            </div>
                            <div style="width: 100%; max-width: 44px; height: {{ $heightPct }}%; background: linear-gradient(180deg, #06b6d4, rgba(6, 182, 212, 0.35)); border-radius: 6px 6px 0 0; transition: height 0.3s ease;" title="{{ $bar['full_label'] }}: ৳{{ number_format($bar['amount'], 2) }}"></div>
                            <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.2rem;">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                @else
                <div style="text-align: center; padding: 2.5rem 1rem; color: var(--text-dim); font-size: 0.85rem;">
                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem; opacity: 0.5;">📊</div>
                    No SaaS rental payments recorded in the last 6 months.
                </div>
                @endif
            </div>
        </div>

        <!-- Chart 2: Tenant Growth by Month -->
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                    <span>ISP Tenant Registrations by Month</span>
                </div>
                <span style="font-size: 0.75rem; color: var(--text-dim);">Database Registrations</span>
            </div>
            <div class="rd-card-body" style="padding: 1.5rem;">
                @php
                    $maxGrowth = max(1, ...array_column($chartsData['tenant_growth_by_month'], 'count'));
                    $hasGrowth = array_sum(array_column($chartsData['tenant_growth_by_month'], 'count')) > 0;
                @endphp

                @if($hasGrowth)
                <div style="display: flex; align-items: flex-end; gap: 1rem; height: 160px; padding-top: 1rem;">
                    @foreach($chartsData['tenant_growth_by_month'] as $bar)
                        @php
                            $heightPct = max(8, round(($bar['count'] / $maxGrowth) * 100));
                        @endphp
                        <div style="flex: 1; display: flex; flex-direction: column; align-items: center; height: 100%; justify-content: flex-end; gap: 0.4rem;">
                            <div style="font-size: 0.72rem; font-weight: 700; color: var(--primary-light);">
                                {{ $bar['count'] }}
                            </div>
                            <div style="width: 100%; max-width: 44px; height: {{ $heightPct }}%; background: linear-gradient(180deg, #6366f1, rgba(99, 102, 241, 0.35)); border-radius: 6px 6px 0 0; transition: height 0.3s ease;" title="{{ $bar['full_label'] }}: {{ $bar['count'] }} tenants"></div>
                            <span style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.2rem;">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                @else
                <div style="text-align: center; padding: 2.5rem 1rem; color: var(--text-dim); font-size: 0.85rem;">
                    <div style="font-size: 1.5rem; margin-bottom: 0.5rem; opacity: 0.5;">📈</div>
                    No new ISP registrations in the last 6 months.
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent SaaS Activity Stream (Real Audited Records Only) -->
    <div class="rd-card">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Recent Platform Activity</span>
            </div>
            <a href="{{ route('platform.subscriptions.history') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem;">
                View All Audit History &rarr;
            </a>
        </div>
        <div class="rd-card-body" style="padding: 0;">
            <div style="display: flex; flex-direction: column;">
                @forelse($recentActivities as $act)
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.9rem 1.25rem; border-bottom: 1px solid var(--border-subtle); gap: 1rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.85rem; min-width: 0;">
                        <div style="width: 36px; height: 36px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; flex-shrink: 0;
                            @if(str_contains($act['action'], 'renew') || str_contains($act['action'], 'extend'))
                                background: rgba(16, 185, 129, 0.12); color: #10b981;
                            @elseif(str_contains($act['action'], 'suspend') || str_contains($act['action'], 'cancel'))
                                background: rgba(239, 68, 68, 0.12); color: #ef4444;
                            @elseif(str_contains($act['action'], 'payment'))
                                background: rgba(6, 182, 212, 0.12); color: #06b6d4;
                            @else
                                background: rgba(99, 102, 241, 0.12); color: var(--primary-light);
                            @endif
                        ">
                            @if(str_contains($act['action'], 'payment'))
                                <span style="font-size: 1.1rem; font-weight: 800;">৳</span>
                            @elseif(str_contains($act['action'], 'renew') || str_contains($act['action'], 'extend'))
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                            @endif
                        </div>
                        <div style="min-width: 0;">
                            <div style="font-weight: 700; font-size: 0.88rem; color: var(--text-main);">
                                {{ $act['title'] }}
                            </div>
                            <div style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.1rem;">
                                ISP: <strong>{{ $act['tenant_name'] }}</strong>
                                @if(!empty($act['details']))
                                    &bull; <span>{!! strip_tags($act['details']) !!}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.85rem; flex-shrink: 0;">
                        @if(!is_null($act['amount']) && $act['amount'] > 0)
                        <span class="rd-badge badge-success" style="font-size: 0.75rem;">
                            ৳{{ number_format($act['amount'], 2) }}
                        </span>
                        @endif
                        <span style="font-size: 0.75rem; color: var(--text-dim);">
                            {{ $act['timestamp'] ? \Carbon\Carbon::parse($act['timestamp'])->diffForHumans() : '—' }}
                        </span>
                        @if(!empty($act['tenant_id']))
                        <a href="{{ route('platform.tenants.show', $act['tenant_id']) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="padding: 0.2rem 0.5rem; font-size: 0.72rem;">
                            Inspect
                        </a>
                        @endif
                    </div>
                </div>
                @empty
                <div style="padding: 2.5rem; text-align: center; color: var(--text-dim); font-size: 0.85rem;">
                    No recent platform activity recorded.
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Dual Fleet Tables: Recent ISP Tenants & Subscriptions -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.25rem;">
        <!-- Recent Tenants -->
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span>Recently Provisioned ISPs</span>
                </div>
                <a href="{{ route('platform.tenants.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.72rem;">
                    View All &rarr;
                </a>
            </div>
            <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
                <table class="rd-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="padding: 0.75rem 1rem;">ISP Name</th>
                            <th style="padding: 0.75rem 1rem;">Owner</th>
                            <th style="padding: 0.75rem 1rem;">Status</th>
                            <th style="padding: 0.75rem 1rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTenants as $t)
                        <tr>
                            <td style="padding: 0.75rem 1rem;">
                                <a href="{{ route('platform.tenants.show', $t) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                    {{ $t->name }}
                                </a>
                                <div style="font-size: 0.72rem; color: var(--text-dim);">{{ $t->slug }}</div>
                            </td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.82rem;">
                                {{ $t->owner_name ?? '—' }}
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                @if($t->isActive())
                                    <span class="rd-badge badge-success">Active</span>
                                @elseif($t->isSuspended())
                                    <span class="rd-badge badge-warning">Suspended</span>
                                @elseif($t->isPending())
                                    <span class="rd-badge badge-neutral">Pending</span>
                                @else
                                    <span class="rd-badge badge-danger">Expired</span>
                                @endif
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right;">
                                <a href="{{ route('platform.tenants.show', $t) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="padding: 0.2rem 0.5rem; font-size: 0.72rem;">
                                    View
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="padding: 1.5rem; text-align: center; color: var(--text-dim);">No ISPs provisioned yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Subscriptions -->
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #10b981;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                    </svg>
                    <span>Recent Subscription Activations</span>
                </div>
                <a href="{{ route('platform.subscriptions.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.72rem;">
                    View All &rarr;
                </a>
            </div>
            <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
                <table class="rd-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="padding: 0.75rem 1rem;">Tenant</th>
                            <th style="padding: 0.75rem 1rem;">Duration</th>
                            <th style="padding: 0.75rem 1rem;">Status</th>
                            <th style="padding: 0.75rem 1rem; text-align: right;">Expiry</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSubscriptions as $sub)
                        <tr>
                            <td style="padding: 0.75rem 1rem;">
                                <a href="{{ route('platform.subscriptions.show', $sub) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                    {{ $sub->tenant?->name ?? '—' }}
                                </a>
                            </td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.82rem;">
                                @if($sub->isLifetime())
                                    <span style="color: #c084fc; font-weight: 700;">Lifetime Access</span>
                                @else
                                    {{ $sub->duration_value }} {{ $sub->duration_type }}
                                @endif
                            </td>
                            <td style="padding: 0.75rem 1rem;">
                                @if($sub->status === 'active')
                                    <span class="rd-badge badge-success">Active</span>
                                @elseif($sub->status === 'expired')
                                    <span class="rd-badge badge-danger">Expired</span>
                                @elseif($sub->status === 'suspended')
                                    <span class="rd-badge badge-warning">Suspended</span>
                                @else
                                    <span class="rd-badge badge-neutral">{{ ucfirst($sub->status) }}</span>
                                @endif
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; font-size: 0.82rem; color: var(--text-dim);">
                                @if($sub->isLifetime())
                                    Perpetual
                                @else
                                    {{ $sub->expires_at ? $sub->expires_at->format('d M, Y') : '—' }}
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="padding: 1.5rem; text-align: center; color: var(--text-dim);">No subscriptions recorded yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
