@extends('layouts.platform')

@section('title', 'SaaS Subscriptions & Fleet Rental')
@section('page_title', 'SaaS Subscriptions')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Banner -->
    <div class="rd-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.08), rgba(6, 182, 212, 0.06)); border-color: rgba(99, 102, 241, 0.25);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner">Fleet Rental</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Commercial License Control</span>
                </div>
                <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0; letter-spacing: -0.01em;">
                    SaaS Tenant Subscriptions
                </h1>
                <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0;">
                    Manage commercial rental terms, custom durations, and renewals across your ISP fleet.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                <a href="{{ route('platform.plans.index') }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Plan Templates</span>
                </a>
                <a href="{{ route('platform.subscriptions.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ New Subscription</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Revenue & Fleet Metrics (Responsive Grid) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 0.85rem;">
        <!-- Card 1: Total Fleet -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1rem 1.15rem;">
                <span style="font-size: 0.68rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; display: block;">Total Fleet</span>
                <span style="font-size: 1.55rem; font-weight: 800; color: var(--text-main); margin-top: 0.2rem; display: block;">{{ $metrics['total_tenants'] }}</span>
                <span style="font-size: 0.72rem; color: var(--text-dim);">Registered ISPs</span>
            </div>
        </div>

        <!-- Card 2: Active -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1rem 1.15rem;">
                <span style="font-size: 0.68rem; font-weight: 700; color: #10b981; text-transform: uppercase; letter-spacing: 0.05em; display: block;">Active</span>
                <span style="font-size: 1.55rem; font-weight: 800; color: #10b981; margin-top: 0.2rem; display: block;">{{ $metrics['active_subscriptions'] }}</span>
                <span style="font-size: 0.72rem; color: var(--text-dim);">Unrestricted</span>
            </div>
        </div>

        <!-- Card 3: Lifetime -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1rem 1.15rem;">
                <span style="font-size: 0.68rem; font-weight: 700; color: #a855f7; text-transform: uppercase; letter-spacing: 0.05em; display: block;">Lifetime</span>
                <span style="font-size: 1.55rem; font-weight: 800; color: #a855f7; margin-top: 0.2rem; display: block;">{{ $metrics['lifetime_tenants'] }}</span>
                <span style="font-size: 0.72rem; color: var(--text-dim);">No Expiration</span>
            </div>
        </div>

        <!-- Card 4: Expiring Soon -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1rem 1.15rem;">
                <span style="font-size: 0.68rem; font-weight: 700; color: #f59e0b; text-transform: uppercase; letter-spacing: 0.05em; display: block;">Expiring &le; 15d</span>
                <span style="font-size: 1.55rem; font-weight: 800; color: #f59e0b; margin-top: 0.2rem; display: block;">{{ $metrics['expiring_soon_15d'] }}</span>
                <span style="font-size: 0.72rem; color: var(--text-dim);">Needs Renewal</span>
            </div>
        </div>

        <!-- Card 5: Expired -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1rem 1.15rem;">
                <span style="font-size: 0.68rem; font-weight: 700; color: #ef4444; text-transform: uppercase; letter-spacing: 0.05em; display: block;">Expired</span>
                <span style="font-size: 1.55rem; font-weight: 800; color: #ef4444; margin-top: 0.2rem; display: block;">{{ $metrics['expired_subscriptions'] }}</span>
                <span style="font-size: 0.72rem; color: var(--text-dim);">Access Blocked</span>
            </div>
        </div>

        <!-- Card 6: SaaS Revenue -->
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 1rem 1.15rem;">
                <span style="font-size: 0.68rem; font-weight: 700; color: #06b6d4; text-transform: uppercase; letter-spacing: 0.05em; display: block;">SaaS Revenue</span>
                <span style="font-size: 1.35rem; font-weight: 800; color: #06b6d4; margin-top: 0.2rem; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">৳{{ number_format($metrics['saas_total_revenue'], 0) }}</span>
                <span style="font-size: 0.72rem; color: var(--text-dim);">Total Recorded</span>
            </div>
        </div>
    </div>

    <!-- Filters & Search Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <div style="display: flex; flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.85rem;">
                <!-- Filter Pills -->
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem;">
                    @php
                        $isAll = !request()->has('status') && !request()->has('expiring') && !request()->has('duration_type');
                    @endphp
                    <a href="{{ route('platform.subscriptions.index') }}" 
                       class="rd-btn rd-btn-sm {{ $isAll ? 'rd-btn-primary' : 'rd-btn-outline' }}" 
                       style="font-size: 0.76rem; padding: 0.35rem 0.75rem;">
                        All
                    </a>
                    <a href="{{ route('platform.subscriptions.index', ['status' => 'active']) }}" 
                       class="rd-btn rd-btn-sm {{ request('status') === 'active' ? 'rd-btn-primary' : 'rd-btn-outline' }}" 
                       style="font-size: 0.76rem; padding: 0.35rem 0.75rem; {{ request('status') === 'active' ? 'background: #10b981; border-color: #10b981;' : '' }}">
                        Active
                    </a>
                    <a href="{{ route('platform.subscriptions.index', ['expiring' => '7']) }}" 
                       class="rd-btn rd-btn-sm {{ request('expiring') === '7' ? 'rd-btn-primary' : 'rd-btn-outline' }}" 
                       style="font-size: 0.76rem; padding: 0.35rem 0.75rem; {{ request('expiring') === '7' ? 'background: #f59e0b; border-color: #f59e0b;' : '' }}">
                        Expiring &le; 7d
                    </a>
                    <a href="{{ route('platform.subscriptions.index', ['expiring' => '15']) }}" 
                       class="rd-btn rd-btn-sm {{ request('expiring') === '15' ? 'rd-btn-primary' : 'rd-btn-outline' }}" 
                       style="font-size: 0.76rem; padding: 0.35rem 0.75rem; {{ request('expiring') === '15' ? 'background: #f59e0b; border-color: #f59e0b;' : '' }}">
                        Expiring &le; 15d
                    </a>
                    <a href="{{ route('platform.subscriptions.index', ['status' => 'expired']) }}" 
                       class="rd-btn rd-btn-sm {{ request('status') === 'expired' ? 'rd-btn-primary' : 'rd-btn-outline' }}" 
                       style="font-size: 0.76rem; padding: 0.35rem 0.75rem; {{ request('status') === 'expired' ? 'background: #ef4444; border-color: #ef4444;' : '' }}">
                        Expired
                    </a>
                    <a href="{{ route('platform.subscriptions.index', ['duration_type' => 'lifetime']) }}" 
                       class="rd-btn rd-btn-sm {{ request('duration_type') === 'lifetime' ? 'rd-btn-primary' : 'rd-btn-outline' }}" 
                       style="font-size: 0.76rem; padding: 0.35rem 0.75rem; {{ request('duration_type') === 'lifetime' ? 'background: #a855f7; border-color: #a855f7;' : '' }}">
                        Lifetime
                    </a>
                    <a href="{{ route('platform.subscriptions.index', ['status' => 'suspended']) }}" 
                       class="rd-btn rd-btn-sm {{ request('status') === 'suspended' ? 'rd-btn-primary' : 'rd-btn-outline' }}" 
                       style="font-size: 0.76rem; padding: 0.35rem 0.75rem; {{ request('status') === 'suspended' ? 'background: #ef4444; border-color: #ef4444;' : '' }}">
                        Suspended
                    </a>
                </div>

                <!-- Search Form -->
                <form action="{{ route('platform.subscriptions.index') }}" method="GET" style="display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search ISP name or owner..." class="rd-input rd-input-sm" style="min-width: 220px; font-size: 0.8rem;">
                    <button type="submit" class="rd-btn rd-btn-secondary rd-btn-sm" style="font-size: 0.8rem;">Search</button>
                    @if(request()->anyFilled(['search', 'status', 'expiring', 'duration_type']))
                        <a href="{{ route('platform.subscriptions.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.78rem;">Clear</a>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <!-- Subscriptions Fleet Table -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 0; overflow-x: auto; width: 100%; max-width: 100%;">
            <table class="rd-table" style="width: 100%; min-width: 860px; margin: 0;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem;">ISP Company</th>
                        <th style="padding: 0.85rem 1.15rem;">Status</th>
                        <th style="padding: 0.85rem 1.15rem;">Duration</th>
                        <th style="padding: 0.85rem 1.15rem;">Start Date</th>
                        <th style="padding: 0.85rem 1.15rem;">Expiry Date</th>
                        <th style="padding: 0.85rem 1.15rem;">Remaining</th>
                        <th style="padding: 0.85rem 1.15rem;">Rental Price</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscriptions as $sub)
                        <tr>
                            <td style="padding: 0.85rem 1.15rem;">
                                <div style="font-weight: 700; color: var(--text-main);">
                                    <a href="{{ route('platform.tenants.show', $sub->tenant_id) }}" style="color: var(--text-main); text-decoration: none;">
                                        {{ $sub->tenant?->name ?? 'Unknown ISP' }}
                                    </a>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-dim); font-family: var(--font-mono); margin-top: 0.15rem;">
                                    {{ $sub->tenant?->slug }} &bull; {{ $sub->tenant?->owner_name ?? 'N/A' }}
                                </div>
                            </td>
                            <td style="padding: 0.85rem 1.15rem;">
                                @if($sub->status === 'active')
                                    <span class="rd-badge badge-success" style="font-size: 0.72rem;">
                                        &bull; Active
                                    </span>
                                @elseif($sub->status === 'expired')
                                    <span class="rd-badge badge-danger" style="font-size: 0.72rem;">
                                        &bull; Expired
                                    </span>
                                @elseif($sub->status === 'suspended')
                                    <span class="rd-badge badge-warning" style="font-size: 0.72rem;">
                                        &bull; Suspended
                                    </span>
                                @elseif($sub->status === 'scheduled')
                                    <span class="rd-badge badge-info" style="font-size: 0.72rem;">
                                        &bull; Scheduled
                                    </span>
                                @else
                                    <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">
                                        {{ ucfirst($sub->status) }}
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem;">
                                <span style="font-weight: 600; color: var(--text-main);">{{ $sub->formattedDuration() }}</span>
                                @if($sub->plan)
                                    <div style="font-size: 0.72rem; color: var(--primary-light); margin-top: 0.15rem;">Template: {{ $sub->plan->name }}</div>
                                @endif
                            </td>
                            <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; color: var(--text-dim);">
                                {{ $sub->starts_at ? $sub->starts_at->format('M d, Y') : 'N/A' }}
                            </td>
                            <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; font-family: var(--font-mono);">
                                @if($sub->isLifetime())
                                    <span style="color: #c084fc; font-weight: 700; text-transform: uppercase; font-size: 0.75rem;">Lifetime (None)</span>
                                @elseif($sub->expires_at)
                                    <span style="color: var(--text-main);">{{ $sub->expires_at->format('M d, Y') }}</span>
                                @else
                                    <span style="color: var(--text-dim);">&mdash;</span>
                                @endif
                            </td>
                            <td style="padding: 0.85rem 1.15rem;">
                                @if($sub->isLifetime())
                                    <span style="display: inline-block; padding: 0.15rem 0.5rem; border-radius: var(--radius-sm); font-size: 0.72rem; font-weight: 700; background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3);">
                                        Lifetime
                                    </span>
                                @else
                                    @php $rem = $sub->remainingDays(); @endphp
                                    @if($rem === null)
                                        <span style="font-size: 0.75rem; color: var(--text-dim);">&mdash;</span>
                                    @elseif($rem < 0)
                                        <span class="rd-badge badge-danger" style="font-size: 0.72rem;">Expired</span>
                                    @elseif($rem <= 7)
                                        <span class="rd-badge badge-danger" style="font-size: 0.72rem; font-weight: 800;">{{ $rem }}d left</span>
                                    @elseif($rem <= 15)
                                        <span class="rd-badge badge-warning" style="font-size: 0.72rem; font-weight: 700;">{{ $rem }}d left</span>
                                    @else
                                        <span class="rd-badge badge-success" style="font-size: 0.72rem;">{{ $rem }} days</span>
                                    @endif
                                @endif
                            </td>
                            <td style="padding: 0.85rem 1.15rem; font-size: 0.85rem; font-weight: 600; color: var(--text-main);">
                                @if($sub->amount == 0)
                                    <span style="color: #10b981; font-size: 0.75rem; background: rgba(16, 185, 129, 0.12); padding: 0.15rem 0.5rem; border-radius: var(--radius-sm); border: 1px solid rgba(16, 185, 129, 0.25);">
                                        Free / Complimentary
                                    </span>
                                @else
                                    <span>{{ $sub->currency }} {{ number_format($sub->amount, 2) }}</span>
                                @endif
                            </td>
                            <td style="padding: 0.85rem 1.15rem; text-align: right;">
                                <a href="{{ route('platform.subscriptions.show', $sub) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.75rem;">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem 1.5rem; color: var(--text-dim);">
                                No SaaS subscriptions found matching criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($subscriptions->hasPages())
            <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
                {{ $subscriptions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
