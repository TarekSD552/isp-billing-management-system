@extends('layouts.platform')

@section('title', 'Expired ISP Tenants')
@section('page_title', 'Expired ISPs')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Summary Card -->
    <div class="rd-card" style="border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.25rem; font-weight: 800; color: #ef4444; margin: 0 0 0.25rem 0;">
                    Expired ISP Fleet
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    ISPs with elapsed subscriptions. All customer and billing data is strictly preserved. Platform Owner can renew at any time.
                </p>
            </div>
            <a href="{{ route('platform.tenants.index') }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                &larr; Back to All ISPs
            </a>
        </div>
    </div>

    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.tenants.expired') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0;">
                <div style="flex: 1; max-width: 400px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search expired ISP, owner, slug..." value="{{ request('search') }}">
                </div>
                <button type="submit" class="rd-btn rd-btn-secondary">Search</button>
                @if(request('search'))
                    <a href="{{ route('platform.tenants.expired') }}" class="rd-btn rd-btn-outline">Reset</a>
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
                        <th style="padding: 0.85rem 1.15rem;">Expired Date</th>
                        <th style="padding: 0.85rem 1.15rem;">Days Since Expiry</th>
                        <th style="padding: 0.85rem 1.15rem;">Previous Duration</th>
                        <th style="padding: 0.85rem 1.15rem;">Last Payment</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenants as $tenant)
                    @php
                        $sub = $tenant->currentSubscription();
                        $lastPayment = $tenant->subscriptionPayments->first();
                        $expiryDate = $sub?->expires_at ?? $tenant->subscription_expires_at;
                        $daysAgo = $expiryDate ? ceil(abs(now('Asia/Dhaka')->diffInDays($expiryDate, false))) : null;
                    @endphp
                    <tr>
                        <td style="padding: 0.85rem 1.15rem;">
                            <a href="{{ route('platform.tenants.show', $tenant) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                {{ $tenant->name }}
                            </a>
                            <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $tenant->slug }}</div>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.85rem;">
                            <div>{{ $tenant->owner_name ?? '—' }}</div>
                            <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $tenant->phone ?? $tenant->email }}</div>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.85rem; font-weight: 600; color: #ef4444;">
                            {{ $expiryDate ? $expiryDate->format('d M, Y') : 'Expired' }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.85rem;">
                            @if($daysAgo !== null)
                                <span class="rd-badge badge-danger">{{ $daysAgo }} {{ Str::plural('day', $daysAgo) }} ago</span>
                            @else
                                <span class="rd-badge badge-danger">Expired</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; color: var(--text-dim);">
                            {{ $sub ? "{$sub->duration_value} {$sub->duration_type}" : ucfirst($tenant->billing_interval ?? 'Monthly') }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem;">
                            @if($lastPayment)
                                <div style="font-weight: 700; color: #10b981;">৳{{ number_format($lastPayment->amount, 2) }}</div>
                                <div style="font-size: 0.72rem; color: var(--text-dim);">{{ \Carbon\Carbon::parse($lastPayment->payment_date)->format('d M, Y') }}</div>
                            @else
                                <span style="color: var(--text-dim);">No record</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <a href="{{ route('platform.tenants.show', $tenant) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                    View
                                </a>
                                <a href="{{ route('platform.tenants.show', $tenant) }}#subscription" class="rd-btn rd-btn-primary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                    Renew / Extend
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="padding: 2.5rem; text-align: center; color: var(--text-dim);">
                            No expired ISP tenants found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tenants->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
            {{ $tenants->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
