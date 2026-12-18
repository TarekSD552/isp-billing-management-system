@extends('layouts.platform')

@section('title', 'All ISP / Tenant Fleet Management')
@section('page_title', 'ISP Tenants Directory')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1.25rem;">
            <form action="{{ route('platform.tenants.index') }}" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; justify-content: space-between; margin: 0;">
                <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; flex: 1;">
                    <!-- Search Input -->
                    <div style="min-width: 240px; flex: 1;">
                        <input type="text" name="search" class="rd-input" placeholder="Search ISP name, slug, owner, email, phone..." value="{{ request('search') }}">
                    </div>

                    <!-- Tenant Status Filter -->
                    <div style="min-width: 130px;">
                        <select name="status" class="rd-input">
                            <option value="">Tenant Status</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                        </select>
                    </div>

                    <!-- Subscription Status Filter -->
                    <div style="min-width: 140px;">
                        <select name="subscription_status" class="rd-input">
                            <option value="">Subscription</option>
                            <option value="active" {{ request('subscription_status') === 'active' ? 'selected' : '' }}>Sub: Active</option>
                            <option value="lifetime" {{ request('subscription_status') === 'lifetime' ? 'selected' : '' }}>Sub: Lifetime</option>
                            <option value="expired" {{ request('subscription_status') === 'expired' ? 'selected' : '' }}>Sub: Expired</option>
                            <option value="suspended" {{ request('subscription_status') === 'suspended' ? 'selected' : '' }}>Sub: Suspended</option>
                            <option value="scheduled" {{ request('subscription_status') === 'scheduled' ? 'selected' : '' }}>Sub: Scheduled</option>
                        </select>
                    </div>

                    <!-- Onboarding Filter -->
                    <div style="min-width: 130px;">
                        <select name="onboarding" class="rd-input">
                            <option value="">Onboarding</option>
                            <option value="completed" {{ request('onboarding') === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="pending" {{ request('onboarding') === 'pending' ? 'selected' : '' }}>Pending</option>
                        </select>
                    </div>

                    <button type="submit" class="rd-btn rd-btn-secondary">
                        Filter
                    </button>

                    @if(request()->hasAny(['search', 'status', 'subscription_status', 'onboarding', 'plan']))
                    <a href="{{ route('platform.tenants.index') }}" class="rd-btn rd-btn-outline">
                        Reset
                    </a>
                    @endif
                </div>

                <a href="{{ route('platform.tenants.create') }}" class="rd-btn rd-btn-primary" style="white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ Add New ISP</span>
                </a>
            </form>
        </div>
    </div>

    <!-- Tenants Fleet Table -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
            <table class="rd-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem;">ISP Name & Slug</th>
                        <th style="padding: 0.85rem 1.15rem;">Owner & Contact</th>
                        <th style="padding: 0.85rem 1.15rem;">Tenant Status</th>
                        <th style="padding: 0.85rem 1.15rem;">Subscription</th>
                        <th style="padding: 0.85rem 1.15rem;">Start Date</th>
                        <th style="padding: 0.85rem 1.15rem;">Expiry / Remaining</th>
                        <th style="padding: 0.85rem 1.15rem;">Onboarding</th>
                        <th style="padding: 0.85rem 1.15rem;">Created</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenants as $tenant)
                    @php
                        $sub = $tenant->currentSubscription();
                        $isLifetime = $tenant->isLifetime();
                        $remDays = $tenant->subscriptionRemainingDays();
                    @endphp
                    <tr>
                        <!-- ISP Name & Slug -->
                        <td style="padding: 0.85rem 1.15rem;">
                            <a href="{{ route('platform.tenants.show', $tenant) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                {{ $tenant->name }}
                            </a>
                            <div style="font-size: 0.75rem; color: var(--primary-light); font-family: monospace;">{{ $tenant->slug }}</div>
                        </td>

                        <!-- Owner & Contact -->
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem;">
                            <div style="font-weight: 600; color: var(--text-main);">{{ $tenant->owner_name ?? '—' }}</div>
                            <div style="color: var(--text-dim); font-size: 0.78rem;">{{ $tenant->email ?? ($tenant->phone ?? '—') }}</div>
                        </td>

                        <!-- Tenant Status -->
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($tenant->isActive())
                                <span class="rd-badge badge-success">Active</span>
                            @elseif($tenant->isSuspended())
                                <span class="rd-badge badge-warning">Suspended</span>
                            @elseif($tenant->isPending())
                                <span class="rd-badge badge-neutral">Pending</span>
                            @else
                                <span class="rd-badge badge-danger">Expired</span>
                            @endif
                        </td>

                        <!-- Subscription Status -->
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($isLifetime)
                                <span class="rd-badge badge-info" style="background: rgba(168, 85, 247, 0.15); color: #c084fc; border-color: rgba(168, 85, 247, 0.3);">Lifetime</span>
                            @elseif($sub)
                                @if($sub->status === 'active')
                                    <span class="rd-badge badge-success">Active</span>
                                @elseif($sub->status === 'expired')
                                    <span class="rd-badge badge-danger">Expired</span>
                                @elseif($sub->status === 'suspended')
                                    <span class="rd-badge badge-warning">Suspended</span>
                                @elseif($sub->status === 'scheduled')
                                    <span class="rd-badge badge-neutral">Scheduled</span>
                                @else
                                    <span class="rd-badge badge-neutral">{{ ucfirst($sub->status) }}</span>
                                @endif
                            @else
                                <span class="rd-badge badge-neutral">No Sub</span>
                            @endif
                        </td>

                        <!-- Start Date -->
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; color: var(--text-dim);">
                            @if($sub && $sub->starts_at)
                                {{ $sub->starts_at->format('d M, Y') }}
                            @elseif($tenant->subscription_starts_at)
                                {{ $tenant->subscription_starts_at->format('d M, Y') }}
                            @else
                                —
                            @endif
                        </td>

                        <!-- Expiry / Remaining -->
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem;">
                            @if($isLifetime)
                                <span style="color: #c084fc; font-weight: 700;">Perpetual</span>
                            @elseif($sub && $sub->expires_at)
                                <div style="font-weight: 600; color: var(--text-main);">{{ $sub->expires_at->format('d M, Y') }}</div>
                                @if($remDays !== null)
                                    @if($remDays > 0)
                                        <div style="font-size: 0.72rem; color: {{ $remDays <= 15 ? '#f59e0b' : '#10b981' }}; font-weight: 600;">
                                            {{ $remDays }} {{ Str::plural('day', $remDays) }} left
                                        </div>
                                    @else
                                        <div style="font-size: 0.72rem; color: #ef4444; font-weight: 600;">
                                            Expired
                                        </div>
                                    @endif
                                @endif
                            @else
                                <span style="color: var(--text-dim);">—</span>
                            @endif
                        </td>

                        <!-- Onboarding Status -->
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem;">
                            @if($tenant->isOnboardingCompleted())
                                <span class="rd-badge badge-success" style="font-size: 0.72rem;">Done</span>
                            @else
                                <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">Step {{ $tenant->onboarding_step ?? 1 }}/4</span>
                            @endif
                        </td>

                        <!-- Created Date -->
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; color: var(--text-dim);">
                            {{ $tenant->created_at->format('d M, Y') }}
                        </td>

                        <!-- Actions -->
                        <td style="padding: 0.85rem 1.15rem; text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                <a href="{{ route('platform.tenants.show', $tenant) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.75rem;" title="View Details">
                                    View
                                </a>
                                <a href="{{ route('platform.tenants.edit', $tenant) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.75rem;" title="Edit ISP">
                                    Edit
                                </a>
                                @if($tenant->isActive())
                                <form action="{{ route('platform.tenants.suspend', $tenant) }}" method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Suspend {{ $tenant->name }}? This will block their SaaS access while preserving all data.');">
                                    @csrf
                                    <button type="submit" class="rd-btn rd-btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.75rem; background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);" title="Suspend Access">
                                        Suspend
                                    </button>
                                </form>
                                @else
                                <form action="{{ route('platform.tenants.activate', $tenant) }}" method="POST" style="margin: 0; display: inline;">
                                    @csrf
                                    <button type="submit" class="rd-btn rd-btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.75rem; background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);" title="Activate Access">
                                        Activate
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" style="padding: 2.5rem; text-align: center; color: var(--text-dim);">
                            No matching ISP tenants found.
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
