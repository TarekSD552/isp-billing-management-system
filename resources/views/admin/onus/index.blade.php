@extends('layouts.app')

@section('title', 'ONU Management')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">ONU Directory</h1>
            <p class="page-desc" style="margin-bottom: 0;">Provision optical network units, assign customers, and monitor optical signal health</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.olt.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>OLT Hardware</span>
        </a>
        <a href="{{ route('admin.onus.create') }}" class="rd-btn rd-btn-primary" id="add-onu-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Register New ONU</span>
        </a>
    </div>
</div>

<!-- Filters -->
<div class="rd-card mb-4" style="padding: 1.25rem 1.5rem;">
    <form action="{{ route('admin.onus.index') }}" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 240px;">
            <input type="text" name="search" class="rd-input" placeholder="Search by Serial, MAC, customer name or username..." value="{{ request('search') }}">
        </div>

        <div style="min-width: 180px;">
            <select name="olt_id" class="rd-select">
                <option value="">All OLTs</option>
                @foreach($olts as $olt)
                    <option value="{{ $olt->id }}" {{ request('olt_id') == $olt->id ? 'selected' : '' }}>{{ $olt->name }}</option>
                @endforeach
            </select>
        </div>

        <div style="min-width: 150px;">
            <select name="status" class="rd-select">
                <option value="">All Statuses</option>
                <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Offline</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="disabled" {{ request('status') === 'disabled' ? 'selected' : '' }}>Disabled</option>
            </select>
        </div>

        <div style="min-width: 160px;">
            <select name="area_id" class="rd-select">
                <option value="">All Areas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="rd-btn rd-btn-secondary">Filter</button>
        @if(request()->hasAny(['search', 'olt_id', 'status', 'area_id']))
            <a href="{{ route('admin.onus.index') }}" class="rd-btn rd-btn-outline">Reset</a>
        @endif
    </form>
</div>

<!-- ONUs Table -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
            </svg>
            Registered ONUs
        </h2>
        <span class="text-dim" style="font-size: 0.85rem;">Total {{ $onus->total() }} devices</span>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Serial Number</th>
                    <th>Assigned Customer</th>
                    <th>OLT & PON Port</th>
                    <th>Brand / Model</th>
                    <th>Rx Power (dBm)</th>
                    <th>Signal Health</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($onus as $onu)
                <tr>
                    <td>
                        <div style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber);">
                            <a href="{{ route('admin.onus.show', $onu) }}" style="color: inherit; text-decoration: none;">
                                {{ $onu->serial_number }}
                            </a>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">
                            MAC: {{ $onu->mac_address ?: 'N/A' }}
                        </div>
                    </td>
                    <td>
                        @if($onu->customer)
                            <div>
                                <a href="{{ route('admin.customers.show', $onu->customer) }}" style="color: var(--text-main); font-weight: 600; text-decoration: none;">
                                    {{ $onu->customer->full_name }}
                                </a>
                            </div>
                            <div style="font-size: 0.75rem; color: var(--text-dim);">
                                {{ $onu->customer->customer_code }} • {{ $onu->customer->pppoe_username }}
                            </div>
                        @else
                            <span class="rd-badge badge-neutral">Unassigned</span>
                        @endif
                    </td>
                    <td>
                        @if($onu->olt)
                            <div style="font-weight: 600;">{{ $onu->olt->name }}</div>
                            <div style="font-size: 0.75rem; font-family: var(--font-mono); color: var(--cyan-fiber);">
                                {{ $onu->pon_port_name ?: 'PON Unassigned' }}
                            </div>
                        @else
                            <span class="text-dim">No OLT Linked</span>
                        @endif
                    </td>
                    <td>
                        <div>{{ $onu->brand ?: 'Generic' }}</div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $onu->model ?: 'ONU' }}</div>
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
                            <span class="rd-badge badge-success">
                                <span class="pulse-dot"></span> Online
                            </span>
                        @elseif($onu->status === 'active')
                            <span class="rd-badge badge-info">Active</span>
                        @elseif($onu->status === 'disabled')
                            <span class="rd-badge badge-danger">Disabled</span>
                        @else
                            <span class="rd-badge badge-neutral">Offline</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.onus.show', $onu) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                            Details
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: var(--text-dim);">
                        No ONUs found matching the search criteria.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($onus->hasPages())
    <div class="rd-card-footer">
        {{ $onus->links() }}
    </div>
    @endif
</div>
@endsection
