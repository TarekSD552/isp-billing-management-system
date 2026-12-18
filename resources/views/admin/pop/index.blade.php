@extends('layouts.app')

@section('title', __('navigation.pop'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(220, 38, 38, 0.35)); border-color: rgba(239, 68, 68, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--danger);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.pop') }} (Point of Presence)</h1>
            <p class="page-desc">Network distribution hubs, core POP nodes, power backup health, and hardware links.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        @if(auth()->user()?->hasPermission('network.manage'))
            <a href="{{ route('admin.pop.create') }}" class="rd-btn rd-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Add POP Node</span>
            </a>
        @endif
    </div>
</div>

<!-- Stats -->
<div class="stat-grid">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total POP Hubs</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 21v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21m0 0h4.5V3.545M12.75 21h7.5V10.75M2.25 21h1.5m18 0h-18M2.25 9l4.5-1.636M18.75 3l-1.5.545m0 6.205l3 1.09" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['total'] }}</div>
        <div class="stat-subtext">
            <span class="rd-badge badge-success">{{ $stats['operational'] }} Operational</span>
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Aggregated Capacity</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ number_format($stats['total_capacity']) }} Mbps</div>
        <div class="stat-subtext">Backbone distribution throughput</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Maintenance / Degraded</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['maintenance'] }}</div>
        <div class="stat-subtext">Scheduled service window</div>
    </div>
</div>

<!-- POP List Table -->
<div class="rd-card" style="margin-top: 1.5rem;">
    <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
        <h2 class="rd-card-title">Network Distribution Nodes</h2>
        <form method="GET" action="{{ route('admin.pop.index') }}" style="display: flex; gap: 0.5rem;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search POP name, code, upstream..." class="rd-form-input" style="width: 250px; padding: 0.45rem 0.75rem;">
            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm">Search</button>
            @if(request('search'))
                <a href="{{ route('admin.pop.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">Clear</a>
            @endif
        </form>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        <div class="rd-table-responsive">
            <table class="rd-table">
                <thead>
                    <tr>
                        <th>Node Name & Code</th>
                        <th>Location & Area</th>
                        <th>Linked Hardware</th>
                        <th>Capacity</th>
                        <th>Backup Power</th>
                        <th>Status</th>
                        <th>Contact</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pops as $pop)
                    <tr>
                        <td>
                            <div style="font-weight: 700; color: var(--text-main);">{{ $pop->name }}</div>
                            <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-size: 0.75rem;">{{ $pop->code }}</span>
                        </td>
                        <td>
                            <div style="font-size: 0.88rem; color: var(--text-main);">{{ $pop->location }}</div>
                            @if($pop->area)
                                <span style="font-size: 0.78rem; color: var(--primary);">Zone: {{ $pop->area->name }}</span>
                            @endif
                        </td>
                        <td>
                            @if($pop->router)
                                <div style="font-size: 0.82rem; color: var(--text-main);">Router: <strong>{{ $pop->router->name }}</strong></div>
                            @endif
                            @if($pop->olt)
                                <div style="font-size: 0.82rem; color: var(--text-muted);">OLT: {{ $pop->olt->name }}</div>
                            @endif
                            @if(!$pop->router && !$pop->olt)
                                <span style="font-size: 0.78rem; color: var(--text-dim);">Standalone POP</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-weight: 700; color: var(--cyan-fiber);">{{ $pop->capacity_mbps }} Mbps</span>
                            @if($pop->upstream_provider)
                                <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $pop->upstream_provider }}</div>
                            @endif
                        </td>
                        <td>
                            <span style="font-size: 0.82rem;">{{ $pop->backup_power }}</span>
                        </td>
                        <td>
                            @if($pop->status === 'operational')
                                <span class="rd-badge badge-success">Operational</span>
                            @elseif($pop->status === 'degraded')
                                <span class="rd-badge badge-warning">Degraded</span>
                            @elseif($pop->status === 'maintenance')
                                <span class="rd-badge badge-info">Maintenance</span>
                            @else
                                <span class="rd-badge badge-danger">Offline</span>
                            @endif
                        </td>
                        <td>
                            @if($pop->contact_person)
                                <div style="font-size: 0.85rem; font-weight: 500;">{{ $pop->contact_person }}</div>
                                <div style="font-size: 0.78rem; color: var(--text-muted);">{{ $pop->contact_phone }}</div>
                            @else
                                <span style="color: var(--text-dim); font-size: 0.8rem;">N/A</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            @if(auth()->user()?->hasPermission('network.manage'))
                                <div style="display: inline-flex; gap: 0.35rem;">
                                    <a href="{{ route('admin.pop.edit', $pop) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.pop.destroy', $pop) }}" method="POST" onsubmit="return confirm('Delete this POP distribution node?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="color: var(--danger); border-color: rgba(239, 68, 68, 0.3);">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span style="color: var(--text-dim); font-size: 0.8rem;">View Only</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
                            <div style="font-size: 1.1rem; margin-bottom: 0.5rem;">No POP distribution hubs registered yet.</div>
                            <p style="font-size: 0.85rem; color: var(--text-dim);">Register your network distribution nodes, core rack rooms, and fiber hubs.</p>
                            @if(auth()->user()?->hasPermission('network.manage'))
                                <a href="{{ route('admin.pop.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="margin-top: 0.75rem;">
                                    + Add First POP Node
                                </a>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pops->hasPages())
        <div style="padding: 1rem;">
            {{ $pops->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
