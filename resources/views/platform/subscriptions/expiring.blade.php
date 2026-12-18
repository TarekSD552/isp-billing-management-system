@extends('layouts.platform')

@section('title', 'Subscriptions Expiring Soon')
@section('page_title', 'Expiring Soon')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Summary Card -->
    <div class="rd-card" style="border-color: rgba(245, 158, 11, 0.3); background: rgba(245, 158, 11, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.25rem; font-weight: 800; color: #f59e0b; margin: 0 0 0.25rem 0;">
                    Expiring Subscriptions Oversight
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    ISPs requiring upcoming subscription renewal. Perpetual lifetime licenses are strictly excluded.
                </p>
            </div>
            <!-- Range Selector Pills -->
            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <a href="{{ route('platform.subscriptions.expiring', ['days' => 7]) }}" class="rd-btn {{ $days == 7 ? 'rd-btn-primary' : 'rd-btn-outline' }} rd-btn-sm">
                    Next 7 Days ({{ $metrics['expiring_soon_7d'] }})
                </a>
                <a href="{{ route('platform.subscriptions.expiring', ['days' => 15]) }}" class="rd-btn {{ $days == 15 ? 'rd-btn-primary' : 'rd-btn-outline' }} rd-btn-sm">
                    Next 15 Days ({{ $metrics['expiring_soon_15d'] }})
                </a>
                <a href="{{ route('platform.subscriptions.expiring', ['days' => 30]) }}" class="rd-btn {{ $days == 30 ? 'rd-btn-primary' : 'rd-btn-outline' }} rd-btn-sm">
                    Next 30 Days ({{ $metrics['expiring_soon_30d'] }})
                </a>
            </div>
        </div>
    </div>

    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.subscriptions.expiring') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0;">
                <input type="hidden" name="days" value="{{ $days }}">
                <div style="flex: 1; max-width: 400px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search ISP name, owner, slug..." value="{{ request('search') }}">
                </div>
                <button type="submit" class="rd-btn rd-btn-secondary">Search</button>
                @if(request('search'))
                    <a href="{{ route('platform.subscriptions.expiring', ['days' => $days]) }}" class="rd-btn rd-btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
            <table class="rd-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem;">ISP Name</th>
                        <th style="padding: 0.85rem 1.15rem;">Owner</th>
                        <th style="padding: 0.85rem 1.15rem;">Phone / Contact</th>
                        <th style="padding: 0.85rem 1.15rem;">Current Expiry</th>
                        <th style="padding: 0.85rem 1.15rem;">Remaining Days</th>
                        <th style="padding: 0.85rem 1.15rem;">Subscription Amount</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscriptions as $sub)
                    @php
                        $tenant = $sub->tenant;
                        $remDays = $sub->remainingDays();
                    @endphp
                    <tr>
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($tenant)
                            <a href="{{ route('platform.tenants.show', $tenant) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                {{ $tenant->name }}
                            </a>
                            <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $tenant->slug }}</div>
                            @else
                            <span style="color: var(--text-dim);">Unknown Tenant</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.85rem;">
                            {{ $tenant?->owner_name ?? '—' }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; color: var(--text-dim);">
                            <div>{{ $tenant?->phone ?? '—' }}</div>
                            <div style="font-size: 0.75rem;">{{ $tenant?->email ?? '' }}</div>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.85rem; font-weight: 600; color: var(--text-main);">
                            {{ $sub->expires_at ? $sub->expires_at->format('d M, Y') : '—' }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span class="rd-badge {{ $remDays <= 7 ? 'badge-danger' : 'badge-warning' }}" style="font-weight: 700;">
                                {{ $remDays }} {{ Str::plural('day', $remDays) }} left
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.85rem; font-weight: 700; color: #10b981;">
                            ৳{{ number_format($sub->amount, 2) }}
                            <span style="font-size: 0.72rem; color: var(--text-dim); font-weight: normal;">/ {{ $sub->duration_value }} {{ $sub->duration_type }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                @if($tenant)
                                <a href="{{ route('platform.tenants.show', $tenant) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                    View ISP
                                </a>
                                @endif
                                <a href="{{ route('platform.subscriptions.show', $sub) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                    Renew / Extend
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="padding: 2.5rem; text-align: center; color: var(--text-dim);">
                            No active subscriptions expiring within the next {{ $days }} days.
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
