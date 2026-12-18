@extends('layouts.platform')

@section('title', 'Active ISP Tenants')
@section('page_title', 'Active ISPs')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Summary Card -->
    <div class="rd-card" style="border-color: rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-active" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">Operational</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Live Multi-Tenant Fleet</span>
                </div>
                <h1 style="font-size: 1.35rem; font-weight: 800; color: #10b981; margin: 0 0 0.25rem 0;">
                    Active ISP Tenants ({{ $tenants->total() }})
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    Live ISP workspaces currently operational with verified subscriptions and active tenant access.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <a href="{{ route('platform.tenants.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                    + Add New ISP
                </a>
                <a href="{{ route('platform.tenants.index') }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                    &larr; All ISPs
                </a>
            </div>
        </div>
    </div>

    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.tenants.active') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 260px; max-width: 400px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search active ISP name, owner, email..." value="{{ request('search') }}">
                </div>
                <button type="submit" class="rd-btn rd-btn-secondary">Search</button>
                @if(request('search'))
                    <a href="{{ route('platform.tenants.active') }}" class="rd-btn rd-btn-outline">Reset</a>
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
                        <th style="padding: 0.85rem 1.15rem;">Subscription Plan</th>
                        <th style="padding: 0.85rem 1.15rem;">Staff Users</th>
                        <th style="padding: 0.85rem 1.15rem;">Status</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenants as $tenant)
                    @php
                        $sub = $tenant->currentSubscription();
                    @endphp
                    <tr>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-weight: 700; color: var(--text-main);">{{ $tenant->name }}</div>
                            <span style="font-size: 0.72rem; color: var(--text-dim);">slug: {{ $tenant->slug }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-weight: 600; color: var(--text-main);">{{ $tenant->owner_name ?? '—' }}</div>
                            <span style="font-size: 0.72rem; color: var(--text-dim);">{{ $tenant->email }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($tenant->isLifetime())
                                <span class="platform-badge-owner" style="background: rgba(99, 102, 241, 0.15); color: var(--primary-light);">Lifetime Access</span>
                            @elseif($sub)
                                <div style="font-weight: 600; color: var(--text-main);">{{ $sub->plan_name }}</div>
                                <span style="font-size: 0.72rem; color: var(--text-dim);">Expires: {{ $sub->expires_at?->format('d M, Y') ?? '—' }}</span>
                            @else
                                <span style="font-size: 0.8rem; color: var(--text-dim);">{{ ucfirst($tenant->plan ?? 'Standard') }}</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span style="font-weight: 600; font-size: 0.85rem;">{{ $tenant->users_count ?? $tenant->users()->count() }} users</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span class="platform-badge-active" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">Active</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <a href="{{ route('platform.tenants.show', $tenant) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="View details">
                                    View
                                </a>
                                <a href="{{ route('platform.tenants.edit', $tenant) }}" class="rd-btn rd-btn-secondary rd-btn-sm" title="Edit ISP">
                                    Edit
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="padding: 3rem 1rem; text-align: center; color: var(--text-dim);">
                            <div style="font-size: 1.1rem; font-weight: 600; margin-bottom: 0.25rem;">No active ISP tenants found</div>
                            <span style="font-size: 0.82rem;">ISPs will appear here once they complete onboarding and have an active subscription.</span>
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
