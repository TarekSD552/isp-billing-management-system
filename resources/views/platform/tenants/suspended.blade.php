@extends('layouts.platform')

@section('title', 'Suspended ISP Tenants')
@section('page_title', 'Suspended ISPs')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Summary Card -->
    <div class="rd-card" style="border-color: rgba(245, 158, 11, 0.3); background: rgba(245, 158, 11, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.25rem; font-weight: 800; color: #f59e0b; margin: 0 0 0.25rem 0;">
                    Suspended ISP Fleet
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    ISPs placed under manual administrative suspension. Operational SaaS access is blocked. Customer PPPoE sessions and MikroTik configurations remain untouched.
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
            <form action="{{ route('platform.tenants.suspended') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0;">
                <div style="flex: 1; max-width: 400px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search suspended ISP, owner, slug..." value="{{ request('search') }}">
                </div>
                <button type="submit" class="rd-btn rd-btn-secondary">Search</button>
                @if(request('search'))
                    <a href="{{ route('platform.tenants.suspended') }}" class="rd-btn rd-btn-outline">Reset</a>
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
                        <th style="padding: 0.85rem 1.15rem;">Suspended Date</th>
                        <th style="padding: 0.85rem 1.15rem;">Recorded Reason</th>
                        <th style="padding: 0.85rem 1.15rem;">Subscription State</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenants as $tenant)
                    @php
                        $sub = $tenant->currentSubscription();
                        $lastSuspension = $tenant->subscriptionHistories->first();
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
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; color: #f59e0b; font-weight: 600;">
                            {{ $lastSuspension ? $lastSuspension->created_at->format('d M, Y H:i') : $tenant->updated_at->format('d M, Y') }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; color: var(--text-muted); max-width: 260px;">
                            {{ $lastSuspension?->notes ?? ($tenant->notes ?? 'Administrative manual suspension') }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem;">
                            @if($tenant->isLifetime())
                                <span class="rd-badge badge-info">Lifetime Access</span>
                            @elseif($sub)
                                <span class="rd-badge {{ $sub->status === 'active' ? 'badge-success' : 'badge-warning' }}">{{ ucfirst($sub->status) }}</span>
                            @else
                                <span class="rd-badge badge-neutral">No Sub</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <a href="{{ route('platform.tenants.show', $tenant) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                    View
                                </a>
                                <form action="{{ route('platform.tenants.activate', $tenant) }}" method="POST" style="margin: 0; display: inline;">
                                    @csrf
                                    <button type="submit" class="rd-btn rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem; background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);">
                                        Resume Access
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="padding: 2.5rem; text-align: center; color: var(--text-dim);">
                            No suspended ISP tenants found. All active tenants operational.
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
