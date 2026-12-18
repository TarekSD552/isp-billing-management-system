@extends('layouts.app')

@section('title', __('network.olt_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a3 3 0 012.4-1.35h7.7a3 3 0 012.4 1.35l2.1 3.45a4.5 4.5 0 01.9 2.7m-16.5 0h16.5" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">{{ __('network.olt_title') }}</h1>
            <p class="page-desc" style="margin-bottom: 0;">{{ __('network.olt_subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.onus.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
            </svg>
            <span>{{ __('network.view_onus') }}</span>
        </a>
        <a href="{{ route('admin.olt.create') }}" class="rd-btn rd-btn-primary" id="add-olt-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('network.add_olt') }}</span>
        </a>
    </div>
</div>

<!-- Real Dashboard Telemetry Stats -->
<div class="stat-grid">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('network.configured_olts') }}</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a3 3 0 012.4-1.35h7.7a3 3 0 012.4 1.35l2.1 3.45a4.5 4.5 0 01.9 2.7m-16.5 0h16.5" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['total_olts'] }}</div>
        <div class="stat-subtext">
            @if($stats['total_olts'] === 0)
                <span class="rd-badge badge-neutral">No OLT configured.</span>
            @else
                <span class="rd-badge badge-success">{{ $stats['online_olts'] }} {{ __('common.online') }}</span>
                <span class="rd-badge badge-danger" style="margin-left: 0.25rem;">{{ $stats['offline_olts'] }} {{ __('common.offline') }}</span>
            @endif
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Active PONs</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['total_pons'] }}</div>
        <div class="stat-subtext">Optical distribution ports</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Configured ONUs</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['total_onus'] }}</div>
        <div class="stat-subtext">
            @if($stats['total_onus'] === 0)
                <span class="text-dim">No ONUs provisioned</span>
            @else
                <span class="rd-badge badge-success">{{ $stats['online_onus'] }} Online</span>
                <span class="rd-badge badge-neutral" style="margin-left: 0.25rem;">{{ $stats['offline_onus'] }} Offline</span>
            @endif
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Optical Signal Status</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem;">
            @if($stats['warning_onus'] > 0 || $stats['critical_onus'] > 0)
                <span style="color: var(--warning);">{{ $stats['warning_onus'] }} Warn</span> /
                <span style="color: var(--danger);">{{ $stats['critical_onus'] }} Crit</span>
            @else
                <span style="color: var(--success); font-size: 1.2rem;">All Healthy</span>
            @endif
        </div>
        <div class="stat-subtext">{{ $stats['message'] }}</div>
    </div>
</div>

<!-- Filter Bar -->
<div class="rd-card mb-4" style="padding: 1.25rem 1.5rem;">
    <form action="{{ route('admin.olt.index') }}" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 240px;">
            <input type="text" name="search" class="rd-input" placeholder="Search OLT by name, IP, vendor, or model..." value="{{ request('search') }}">
        </div>

        <div style="min-width: 180px;">
            <select name="area_id" class="rd-select">
                <option value="">All Coverage Areas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                @endforeach
            </select>
        </div>

        <div style="min-width: 150px;">
            <select name="status" class="rd-select">
                <option value="">All Statuses</option>
                <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Offline</option>
                <option value="error" {{ request('status') === 'error' ? 'selected' : '' }}>Error</option>
                <option value="unconfigured" {{ request('status') === 'unconfigured' ? 'selected' : '' }}>Unconfigured</option>
            </select>
        </div>

        <button type="submit" class="rd-btn rd-btn-secondary">Filter</button>
        @if(request()->hasAny(['search', 'area_id', 'status']))
            <a href="{{ route('admin.olt.index') }}" class="rd-btn rd-btn-outline">Reset</a>
        @endif
    </form>
</div>

<!-- OLTs Table -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
            </svg>
            Configured Optical Line Terminals
        </h2>
        <span class="text-dim" style="font-size: 0.85rem;">Showing {{ $olts->count() }} of {{ $olts->total() }} OLTs</span>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>OLT Name</th>
                    <th>Vendor & Model</th>
                    <th>IP & Protocol</th>
                    <th>Area / Location</th>
                    <th>PONs / ONUs</th>
                    <th>Status</th>
                    <th>Last Check</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($olts as $olt)
                <tr>
                    <td>
                        <div style="font-weight: 700; color: var(--text-main);">
                            <a href="{{ route('admin.olt.show', $olt) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                                {{ $olt->name }}
                            </a>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">
                            {{ $olt->is_active ? 'Active Unit' : 'Disabled' }}
                        </div>
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-weight: 600;">{{ $olt->vendor }}</span>
                        <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">{{ $olt->model ?: 'N/A' }}</div>
                    </td>
                    <td>
                        <div style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--text-main);">{{ $olt->ip_address }}</div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">
                            {{ strtoupper($olt->protocol) }} (Port: {{ $olt->protocol === 'snmp' ? $olt->snmp_port : $olt->management_port }})
                        </div>
                    </td>
                    <td>
                        <div>{{ $olt->area?->name ?? 'Unassigned Area' }}</div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $olt->location ?: 'No physical address' }}</div>
                    </td>
                    <td>
                        <div><strong>{{ $olt->ponPorts->count() }}</strong> PON Ports</div>
                        <div style="font-size: 0.78rem; color: var(--text-muted);">{{ $olt->onus_count }} ONUs registered</div>
                    </td>
                    <td>
                        @if($olt->status === 'online')
                            <span class="rd-badge badge-success">
                                <span class="pulse-dot"></span>
                                Online
                            </span>
                        @elseif($olt->status === 'offline')
                            <span class="rd-badge badge-danger">Offline</span>
                        @elseif($olt->status === 'error')
                            <span class="rd-badge badge-warning">Error</span>
                        @else
                            <span class="rd-badge badge-neutral">Not Configured</span>
                        @endif
                    </td>
                    <td style="font-size: 0.82rem; color: var(--text-muted);">
                        {{ $olt->last_checked_at ? $olt->last_checked_at->diffForHumans() : 'Never checked' }}
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 0.4rem;">
                            <form action="{{ route('admin.olt.test', $olt) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" title="Test Connection">
                                    Test
                                </button>
                            </form>
                            <a href="{{ route('admin.olt.show', $olt) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                                View
                            </a>
                            <a href="{{ route('admin.olt.edit', $olt) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                                Edit
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 3rem 1rem;">
                        <div style="color: var(--text-dim); margin-bottom: 1rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="48" height="48" style="opacity: 0.5;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                            </svg>
                        </div>
                        <h3 style="font-size: 1.1rem; color: var(--text-main); margin-bottom: 0.5rem;">No OLT Configured</h3>
                        <p style="color: var(--text-muted); font-size: 0.88rem; max-width: 400px; margin: 0 auto 1.5rem;">
                            Configure your Huawei, ZTE, VSOL, BDCOM or SNMP-compatible Optical Line Terminal to monitor PON distribution and fiber subscribers.
                        </p>
                        <a href="{{ route('admin.olt.create') }}" class="rd-btn rd-btn-primary">
                            Register Your First OLT
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($olts->hasPages())
    <div class="rd-card-footer">
        {{ $olts->links() }}
    </div>
    @endif
</div>
@endsection
