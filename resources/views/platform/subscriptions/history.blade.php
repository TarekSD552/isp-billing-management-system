@extends('layouts.platform')

@section('title', 'SaaS Subscription Audit History')
@section('page_title', 'Subscription History')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1.25rem;">
            <form action="{{ route('platform.subscriptions.history') }}" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; justify-content: space-between; margin: 0;">
                <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; flex: 1;">
                    <!-- Tenant Filter -->
                    <div style="min-width: 180px;">
                        <select name="tenant_id" class="rd-input">
                            <option value="">All ISP Tenants</option>
                            @foreach($tenants as $t)
                                <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>
                                    {{ $t->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Action Filter -->
                    <div style="min-width: 160px;">
                        <select name="action" class="rd-input">
                            <option value="">All Audit Actions</option>
                            <option value="created" {{ request('action') === 'created' ? 'selected' : '' }}>Created</option>
                            <option value="activated" {{ request('action') === 'activated' ? 'selected' : '' }}>Activated</option>
                            <option value="renewed" {{ request('action') === 'renewed' ? 'selected' : '' }}>Renewed</option>
                            <option value="extended" {{ request('action') === 'extended' ? 'selected' : '' }}>Extended</option>
                            <option value="expired" {{ request('action') === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="suspended" {{ request('action') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="resumed" {{ request('action') === 'resumed' ? 'selected' : '' }}>Resumed</option>
                            <option value="cancelled" {{ request('action') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="converted_to_lifetime" {{ request('action') === 'converted_to_lifetime' ? 'selected' : '' }}>Converted to Lifetime</option>
                        </select>
                    </div>

                    <!-- Date From -->
                    <div>
                        <input type="date" name="date_from" class="rd-input" value="{{ request('date_from') }}" title="Date From">
                    </div>

                    <!-- Date To -->
                    <div>
                        <input type="date" name="date_to" class="rd-input" value="{{ request('date_to') }}" title="Date To">
                    </div>

                    <button type="submit" class="rd-btn rd-btn-secondary">
                        Filter
                    </button>

                    @if(request()->hasAny(['tenant_id', 'action', 'date_from', 'date_to', 'search']))
                    <a href="{{ route('platform.subscriptions.history') }}" class="rd-btn rd-btn-outline">
                        Reset
                    </a>
                    @endif
                </div>

                <a href="{{ route('platform.subscriptions.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">
                    &larr; Subscriptions Fleet
                </a>
            </form>
        </div>
    </div>

    <!-- Audit History Table -->
    <div class="rd-card" style="width: 100%; max-width: 100%; overflow: hidden;">
        <div class="rd-card-body" style="padding: 0; overflow-x: auto; width: 100%; max-width: 100%; -webkit-overflow-scrolling: touch;">
            <table class="rd-table" style="width: 100%; min-width: 880px; margin: 0;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem;">Timestamp</th>
                        <th style="padding: 0.85rem 1.15rem;">ISP Tenant</th>
                        <th style="padding: 0.85rem 1.15rem;">Action</th>
                        <th style="padding: 0.85rem 1.15rem;">Duration</th>
                        <th style="padding: 0.85rem 1.15rem;">Previous Expiry</th>
                        <th style="padding: 0.85rem 1.15rem;">New Expiry</th>
                        <th style="padding: 0.85rem 1.15rem;">Amount</th>
                        <th style="padding: 0.85rem 1.15rem;">Performed By</th>
                        <th style="padding: 0.85rem 1.15rem;">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($histories as $h)
                    @php
                        $actionBadge = match($h->action) {
                            'created', 'activated', 'resumed' => 'badge-success',
                            'renewed', 'extended' => 'badge-info',
                            'converted_to_lifetime' => 'badge-info',
                            'suspended' => 'badge-warning',
                            'expired', 'cancelled' => 'badge-danger',
                            default => 'badge-neutral',
                        };
                    @endphp
                    <tr>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; color: var(--text-dim); white-space: nowrap;">
                            {{ $h->created_at->format('d M, Y H:i:s') }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($h->tenant)
                            <a href="{{ route('platform.tenants.show', $h->tenant) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                {{ $h->tenant->name }}
                            </a>
                            @else
                            <span style="color: var(--text-dim);">—</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span class="rd-badge {{ $actionBadge }}" style="font-size: 0.72rem;">
                                {{ ucfirst(str_replace('_', ' ', $h->action)) }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem;">
                            @if($h->duration_type === 'lifetime')
                                <span style="color: #c084fc; font-weight: 700;">Lifetime</span>
                            @elseif($h->duration_value)
                                {{ $h->duration_value }} {{ $h->duration_type }}
                            @else
                                —
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; color: var(--text-dim);">
                            {{ $h->previous_expires_at ? $h->previous_expires_at->format('d M, Y') : '—' }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; font-weight: 600; color: var(--text-main);">
                            @if($h->duration_type === 'lifetime' || ($h->action === 'converted_to_lifetime'))
                                Perpetual
                            @else
                                {{ $h->new_expires_at ? $h->new_expires_at->format('d M, Y') : '—' }}
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem;">
                            @if($h->amount)
                                <span style="font-weight: 700; color: #10b981;">৳{{ number_format($h->amount, 2) }}</span>
                            @else
                                <span style="color: var(--text-dim);">—</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; color: var(--text-dim);">
                            {{ $h->performedBy?->name ?? 'System Engine' }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; color: var(--text-muted); max-width: 240px;">
                            {{ $h->notes ?? '—' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" style="padding: 2.5rem; text-align: center; color: var(--text-dim);">
                            No subscription audit history records found matching criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($histories->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
            {{ $histories->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
