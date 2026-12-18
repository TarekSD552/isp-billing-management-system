@extends('layouts.app')

@section('title', $olt->name . ' - OLT Details')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a3 3 0 012.4-1.35h7.7a3 3 0 012.4 1.35l2.1 3.45a4.5 4.5 0 01.9 2.7m-16.5 0h16.5" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h1 class="page-title" style="margin-bottom: 0;">{{ $olt->name }}</h1>
                @if($olt->status === 'online')
                    <span class="rd-badge badge-success">
                        <span class="pulse-dot"></span> Online
                    </span>
                @elseif($olt->status === 'offline')
                    <span class="rd-badge badge-danger">Offline</span>
                @elseif($olt->status === 'error')
                    <span class="rd-badge badge-warning">Error</span>
                @else
                    <span class="rd-badge badge-neutral">Not Configured</span>
                @endif
            </div>
            <p class="page-desc" style="margin-top: 0.25rem; margin-bottom: 0;">Vendor: <strong>{{ $olt->vendor }}</strong> | Model: {{ $olt->model ?: 'N/A' }} | Host: <span style="font-family: var(--font-mono);">{{ $olt->ip_address }}</span></p>
        </div>
    </div>
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <form action="{{ route('admin.olt.test', $olt) }}" method="POST" style="display: inline;">
            @csrf
            <button type="submit" class="rd-btn rd-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Test Connection</span>
            </button>
        </form>

        <form action="{{ route('admin.olt.sync-pons', $olt) }}" method="POST" style="display: inline;">
            @csrf
            <button type="submit" class="rd-btn rd-btn-secondary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                </svg>
                <span>Sync PON Ports</span>
            </button>
        </form>

        <a href="{{ route('admin.olt.edit', $olt) }}" class="rd-btn rd-btn-outline">
            Edit
        </a>

        <form action="{{ route('admin.olt.destroy', $olt) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this OLT?');" style="display: inline;">
            @csrf
            @method('DELETE')
            <button type="submit" class="rd-btn rd-btn-danger">Delete</button>
        </form>
    </div>
</div>

<!-- Last error alert if present -->
@if($olt->last_error)
<div class="rd-card mb-4" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.3); padding: 1rem 1.25rem;">
    <div style="display: flex; gap: 0.75rem; align-items: flex-start;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--danger); flex-shrink: 0;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
        </svg>
        <div>
            <div style="font-weight: 700; color: var(--danger); font-size: 0.92rem;">Connection Notice</div>
            <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">{{ $olt->last_error }}</div>
        </div>
    </div>
</div>
@endif

<!-- OLT Overview Cards -->
<div class="stat-grid mb-4">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Area / Zone</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.3rem;">{{ $olt->area?->name ?? 'Unassigned Area' }}</div>
        <div class="stat-subtext">{{ $olt->location ?: 'No physical address' }}</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">PON Ports</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $olt->ponPorts->count() }}</div>
        <div class="stat-subtext">Configured optical ports</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Connected ONUs</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $olt->onus->count() }}</div>
        <div class="stat-subtext">
            <span class="rd-badge badge-success">{{ $olt->online_onus_count }} Online</span>
            <span class="rd-badge badge-neutral" style="margin-left: 0.25rem;">{{ $olt->offline_onus_count }} Offline</span>
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Last Hardware Poll</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.15rem;">
            {{ $olt->last_checked_at ? $olt->last_checked_at->format('M d, H:i') : 'Never' }}
        </div>
        <div class="stat-subtext">
            Sync: {{ $olt->last_synced_at ? $olt->last_synced_at->diffForHumans() : 'Never' }}
        </div>
    </div>
</div>

<!-- Section: PON Ports Distribution -->
<div class="rd-card mb-4">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
            </svg>
            PON Distribution Ports
        </h2>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Port Name</th>
                    <th>Port Index</th>
                    <th>Status</th>
                    <th>Subscribers / ONUs</th>
                    <th>Max Split Ratio</th>
                    <th>Capacity Load</th>
                </tr>
            </thead>
            <tbody>
                @forelse($olt->ponPorts as $port)
                @php
                    $onusOnPort = $port->onus->count();
                    $maxOnus = $port->max_onus ?: 64;
                    $percent = round(($onusOnPort / $maxOnus) * 100);
                @endphp
                <tr>
                    <td>
                        <strong style="color: var(--cyan-fiber); font-family: var(--font-mono);">{{ $port->port_name }}</strong>
                    </td>
                    <td>#{{ $port->port_index }}</td>
                    <td>
                        @if($port->status === 'up')
                            <span class="rd-badge badge-success">UP</span>
                        @elseif($port->status === 'down')
                            <span class="rd-badge badge-danger">DOWN</span>
                        @else
                            <span class="rd-badge badge-neutral">DISABLED</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $onusOnPort }}</strong> ONUs connected
                    </td>
                    <td>1:{{ $maxOnus }}</td>
                    <td style="min-width: 150px;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <div style="flex: 1; height: 6px; background: rgba(255, 255, 255, 0.1); border-radius: 3px; overflow: hidden;">
                                <div style="width: {{ $percent }}%; height: 100%; background: {{ $percent > 85 ? 'var(--danger)' : ($percent > 65 ? 'var(--warning)' : 'var(--cyan-fiber)') }}; border-radius: 3px;"></div>
                            </div>
                            <span style="font-size: 0.78rem; font-family: var(--font-mono);">{{ $percent }}%</span>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem 1rem; color: var(--text-dim);">
                        No PON ports generated yet. Click "Sync PON Ports" above to initialize.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Section: Attached ONUs -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
            </svg>
            Registered ONUs on this OLT
        </h2>
        <a href="{{ route('admin.onus.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
            Add ONU
        </a>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Serial Number</th>
                    <th>Customer Name</th>
                    <th>PON Port</th>
                    <th>Rx Power (dBm)</th>
                    <th>Signal Health</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($olt->onus as $onu)
                <tr>
                    <td>
                        <a href="{{ route('admin.onus.show', $onu) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); text-decoration: none;">
                            {{ $onu->serial_number }}
                        </a>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $onu->mac_address ?: 'No MAC' }}</div>
                    </td>
                    <td>
                        @if($onu->customer)
                            <a href="{{ route('admin.customers.show', $onu->customer) }}" style="color: var(--text-main); font-weight: 600; text-decoration: none;">
                                {{ $onu->customer->full_name }}
                            </a>
                            <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $onu->customer->customer_code }}</div>
                        @else
                            <span class="rd-badge badge-neutral">Unassigned</span>
                        @endif
                    </td>
                    <td>
                        <span style="font-family: var(--font-mono); font-weight: 600;">{{ $onu->pon_port_name ?: 'N/A' }}</span>
                    </td>
                    <td style="font-family: var(--font-mono);">
                        @if($onu->rx_power !== null)
                            <strong>{{ $onu->rx_power }}</strong> dBm
                        @else
                            <span style="color: var(--text-dim);">N/A</span>
                        @endif
                    </td>
                    <td>
                        @php $quality = $onu->signal_quality; @endphp
                        @if($quality === 'Excellent' || $quality === 'Good')
                            <span class="rd-badge badge-success">{{ $quality }}</span>
                        @elseif($quality === 'Warning')
                            <span class="rd-badge badge-warning">Warning</span>
                        @elseif($quality === 'Critical')
                            <span class="rd-badge badge-danger">Critical</span>
                        @else
                            <span class="rd-badge badge-neutral">No Data</span>
                        @endif
                    </td>
                    <td>
                        @if($onu->status === 'online')
                            <span class="rd-badge badge-success">Online</span>
                        @else
                            <span class="rd-badge badge-neutral">Offline</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.onus.show', $onu) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                            View
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-dim);">
                        No ONUs provisioned on this OLT yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
