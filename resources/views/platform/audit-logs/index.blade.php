@extends('layouts.platform')

@section('title', 'Platform Audit Logs')
@section('page_title', 'Platform Audit Logs')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Banner Card -->
    <div class="rd-card" style="border-color: rgba(99, 102, 241, 0.3); background: rgba(99, 102, 241, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner">Platform Security Trail</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Immutable System Activity Log</span>
                </div>
                <h1 style="font-size: 1.35rem; font-weight: 800; color: var(--primary-light); margin: 0 0 0.25rem 0;">
                    Platform Audit Logs ({{ $logs->total() }})
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    Tracks SaaS tenant lifecycle events, subscription mutations, rental payment entries, branding updates, and platform security operations.
                </p>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.audit-logs') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 220px; max-width: 320px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search event, IP, details..." value="{{ request('search') }}">
                </div>

                <select name="event" class="rd-input" style="width: auto; min-width: 170px;">
                    <option value="">All Platform Events</option>
                    @foreach($events as $ev)
                        <option value="{{ $ev }}" {{ request('event') === $ev ? 'selected' : '' }}>{{ $ev }}</option>
                    @endforeach
                </select>

                <select name="tenant_id" class="rd-input" style="width: auto; min-width: 170px;">
                    <option value="">All Target Tenants</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>

                <input type="date" name="date_from" class="rd-input" style="width: auto;" value="{{ request('date_from') }}" title="Date From">
                <input type="date" name="date_to" class="rd-input" style="width: auto;" value="{{ request('date_to') }}" title="Date To">

                <button type="submit" class="rd-btn rd-btn-secondary">Filter</button>
                @if(request('search') || request('event') || request('tenant_id') || request('date_from') || request('date_to'))
                    <a href="{{ route('platform.audit-logs') }}" class="rd-btn rd-btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Audit Logs Table -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
            <table class="rd-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem; width: 170px;">Timestamp</th>
                        <th style="padding: 0.85rem 1.15rem; width: 140px;">Actor</th>
                        <th style="padding: 0.85rem 1.15rem; width: 180px;">Action / Event</th>
                        <th style="padding: 0.85rem 1.15rem; width: 160px;">Target Tenant</th>
                        <th style="padding: 0.85rem 1.15rem;">Safe Details</th>
                        <th style="padding: 0.85rem 1.15rem; width: 130px; text-align: right;">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php
                        $targetTenant = $log->tenant_id ? \App\Models\Tenant::find($log->tenant_id) : null;
                        $actorName = $log->user?->name ?? 'Platform Super Owner';
                    @endphp
                    <tr>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; white-space: nowrap;">
                            <div style="font-weight: 600; color: var(--text-main);">{{ $log->created_at?->format('d M, Y') }}</div>
                            <span style="font-size: 0.72rem; color: var(--text-dim);">{{ $log->created_at?->format('h:i:s A') }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span class="platform-badge-owner" style="font-size: 0.72rem;">{{ $actorName }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span style="font-weight: 700; font-size: 0.82rem; color: var(--primary-light); font-family: monospace;">
                                {{ $log->event }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($targetTenant)
                                <div style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">{{ $targetTenant->name }}</div>
                                <span style="font-size: 0.7rem; color: var(--text-dim);">slug: {{ $targetTenant->slug }}</span>
                            @else
                                <span style="color: var(--text-dim); font-size: 0.8rem;">Global Platform</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.78rem;">
                            @if(is_array($log->new_values) && count($log->new_values) > 0)
                                <div style="display: flex; flex-direction: column; gap: 0.2rem; max-width: 450px;">
                                    @foreach($log->new_values as $k => $v)
                                        @if(!in_array(strtolower($k), ['password', 'password_confirmation', 'token', 'secret', 'hash', 'key'], true))
                                            <div>
                                                <strong style="color: var(--text-main);">{{ ucfirst(str_replace('_', ' ', $k)) }}:</strong>
                                                <span style="color: var(--text-muted);">{{ is_array($v) ? json_encode($v) : Str::limit((string)$v, 60) }}</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @elseif($log->auditable_type)
                                <span style="color: var(--text-muted);">Entity: {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</span>
                            @else
                                <span style="color: var(--text-dim);">—</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; text-align: right; font-family: monospace; font-size: 0.78rem; color: var(--text-dim);">
                            {{ $log->ip_address ?: '127.0.0.1' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="padding: 3.5rem 1rem; text-align: center; color: var(--text-dim);">
                            <div style="font-size: 1.1rem; font-weight: 600; margin-bottom: 0.25rem;">No platform audit logs recorded yet</div>
                            <span style="font-size: 0.82rem;">Operations performed by Platform Owners will be captured here in real-time.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
            {{ $logs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
