@extends('layouts.app')

@section('title', 'Router Details — ' . $router->name)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(3, 105, 161, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #22d3ee;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <h1 class="rd-page-title">{{ $router->name }}</h1>
                @if($router->status === 'online')
                    <span class="rd-badge badge-approved"><span class="pulse-dot" style="background: #10b981; width: 6px; height: 6px;"></span> Online</span>
                @elseif($router->status === 'offline')
                    <span class="rd-badge badge-rejected">Connection Failed</span>
                @else
                    <span class="rd-badge badge-pending">{{ ucfirst($router->status) }}</span>
                @endif
            </div>
            <p class="rd-page-subtitle">IP: {{ $router->ip_address }} &bull; Port: {{ $router->use_ssl ? $router->api_ssl_port : $router->api_port }} ({{ $router->use_ssl ? 'SSL' : 'API' }}) &bull; Area: {{ $router->area?->name ?? 'All Areas' }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        @if(auth()->user()?->hasPermission('network.manage'))
            <form action="{{ route('admin.routers.test', $router) }}" method="POST" style="margin: 0;" id="sync-router-form">
                @csrf
                <button type="submit" class="rd-btn rd-btn-outline" id="sync-router-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>Sync Status</span>
                </button>
            </form>
        @endif
        <a href="{{ route('admin.network.pppoe.index', ['router_id' => $router->id]) }}" class="rd-btn rd-btn-outline" id="pppoe-users-btn">PPPoE Users</a>
        <a href="{{ route('admin.network.hotspot.index', ['router_id' => $router->id]) }}" class="rd-btn rd-btn-outline" id="hotspot-users-btn">Hotspot Users</a>
        <a href="{{ route('admin.network.monitoring.index', ['router_id' => $router->id]) }}" class="rd-btn rd-btn-primary" id="live-traffic-btn">Live Traffic</a>
        @if(!auth()->user()?->isStaff() && (auth()->user()?->isSuperAdmin() || auth()->user()?->hasPermission('network.manage')) && $router->safe_remote_management_url)
            <a href="{{ $router->safe_remote_management_url }}" target="_blank" rel="noopener noreferrer" class="rd-btn rd-btn-outline" style="color: var(--cyan-fiber); border-color: rgba(6, 182, 212, 0.4);" id="router-webfig-btn" title="Open WebFig / Browser Management in new tab">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
                <span>WebFig Remote</span>
            </a>
        @endif
        @if(auth()->user()?->hasPermission('network.manage'))
            <a href="{{ route('admin.routers.profile-mappings.index', $router) }}" class="rd-btn rd-btn-outline" id="profile-mappings-btn">Profile Mappings</a>
            <a href="{{ route('admin.routers.edit', $router) }}" class="rd-btn rd-btn-outline" id="edit-router-btn">Edit</a>
        @endif
    </div>
</div>

<!-- Hardware Telemetry Cards -->
<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">RouterOS Identity</span>
            <div class="stat-icon-wrapper text-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                </svg>
            </div>
        </div>
        @if($telemetry)
            <div class="stat-value text-base font-semibold">{{ $telemetry['identity'] ?? 'MikroTik' }}</div>
            <div class="stat-footer text-muted">Version: {{ $telemetry['version'] ?? 'N/A' }}</div>
        @else
            <div class="stat-value text-sm text-muted">Not Connected</div>
            <div class="stat-footer text-danger">No Data Available</div>
        @endif
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">CPU Load</span>
            <div class="stat-icon-wrapper text-info">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                </svg>
            </div>
        </div>
        @if($telemetry && isset($telemetry['cpu_load']))
            <div class="stat-value text-info">{{ $telemetry['cpu_load'] }}%</div>
            <div class="stat-footer text-muted">{{ $telemetry['cpu_count'] ?? 1 }} Cores ({{ $telemetry['board_name'] ?? 'RouterOS' }})</div>
        @else
            <div class="stat-value text-sm text-muted">Not Connected</div>
            <div class="stat-footer text-danger">No Data Available</div>
        @endif
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">RAM Usage</span>
            <div class="stat-icon-wrapper text-warning">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7z" />
                </svg>
            </div>
        </div>
        @if($telemetry && isset($telemetry['free_memory_mb']) && isset($telemetry['total_memory_mb']))
            @php
                $usedMb = $telemetry['total_memory_mb'] - $telemetry['free_memory_mb'];
                $usedPct = $telemetry['total_memory_mb'] > 0 ? round(($usedMb / $telemetry['total_memory_mb']) * 100) : 0;
            @endphp
            <div class="stat-value text-warning">{{ $usedMb }} MB <span class="text-xs text-muted font-normal">/ {{ $telemetry['total_memory_mb'] }} MB</span></div>
            <div class="stat-footer text-muted">{{ $usedPct }}% Memory Utilized</div>
        @else
            <div class="stat-value text-sm text-muted">Not Connected</div>
            <div class="stat-footer text-danger">No Data Available</div>
        @endif
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-title">System Uptime</span>
            <div class="stat-icon-wrapper text-success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        @if($telemetry && isset($telemetry['uptime']))
            <div class="stat-value text-success text-base font-semibold">{{ $telemetry['uptime'] }}</div>
            <div class="stat-footer text-muted">Last sync: {{ $router->last_successful_connection ? $router->last_successful_connection->diffForHumans() : 'Just now' }}</div>
        @else
            <div class="stat-value text-sm text-muted">Not Connected</div>
            <div class="stat-footer text-danger">No Data Available</div>
        @endif
    </div>
</div>

@if($router->last_error)
    <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;">
        <div>
            <strong style="color:#f87171;">MikroTik Connection Notice:</strong>
            <span style="color:var(--text-muted);font-size:.9rem;"> {{ $router->last_error }}</span>
        </div>
        @if(auth()->user()?->hasPermission('network.manage'))
        <form action="{{ route('admin.routers.test', $router) }}" method="POST" id="retry-connection-form">
            @csrf
            <button type="submit" class="rd-btn" style="padding:.35rem .8rem;font-size:.8rem;background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.3);">Retry Connection</button>
        </form>
        @endif
    </div>
@endif

<!-- Interfaces Card -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h3 class="card-title">Network Interfaces</h3>
            <p class="text-xs text-muted">Physical and logical ports reported directly by RouterOS API</p>
        </div>
        <a href="{{ route('admin.network.monitoring.index', ['router_id' => $router->id]) }}" class="rd-btn" style="padding:.35rem .8rem;font-size:.78rem;">
            Open Real-Time Traffic Monitor
        </a>
    </div>

    @if(empty($interfaces))
        <div class="p-4 text-center text-muted">
            @if($router->isOnline())
                <p>No interfaces retrieved from router.</p>
            @else
                <p class="text-danger font-medium">Router Not Connected &bull; No Interface Data Available</p>
                <p class="text-xs">Ensure MikroTik API service is enabled (<code>/ip service enable api</code>) and the firewall allows access on port {{ $router->api_port }}.</p>
            @endif
        </div>
    @else
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Interface Name</th>
                        <th>Type</th>
                        <th>Link Status</th>
                        <th>Total RX Bytes</th>
                        <th>Total TX Bytes</th>
                        <th>Comment</th>
                        <th class="text-end">Monitor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($interfaces as $iface)
                        <tr>
                            <td>
                                <strong class="font-mono" style="color:var(--text-main);">{{ $iface['name'] }}</strong>
                            </td>
                            <td>
                                <span class="rd-badge badge-neutral" style="font-size:.74rem;">{{ $iface['type'] }}</span>
                            </td>
                            <td>
                                @if($iface['running'])
                                    <span class="rd-badge badge-approved" style="font-size:.74rem;">Running</span>
                                @elseif($iface['disabled'])
                                    <span class="rd-badge badge-rejected" style="font-size:.74rem;">Disabled</span>
                                @else
                                    <span class="rd-badge badge-pending" style="font-size:.74rem;">Link Down</span>
                                @endif
                            </td>
                            <td style="font-family:var(--font-mono);font-size:.8rem;color:var(--text-muted);">
                                {{ number_format($iface['rx_byte'] / 1048576, 2) }} MB
                            </td>
                            <td style="font-family:var(--font-mono);font-size:.8rem;color:var(--text-muted);">
                                {{ number_format($iface['tx_byte'] / 1048576, 2) }} MB
                            </td>
                            <td style="font-size:.8rem;color:var(--text-muted);">
                                {{ $iface['comment'] ?: '—' }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.network.monitoring.index', ['router_id' => $router->id, 'interface' => $iface['name']]) }}" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;">
                                    Monitor Live
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- RouterOS PPP Profile Mappings Card -->
<div class="card mb-4" id="profile-mappings-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h3 class="card-title">RouterOS PPP Profile Mappings ({{ count($profilesWithMappings ?? []) }})</h3>
            <p class="text-xs text-muted">Map RouterOS profiles on {{ $router->name }} to local ISP packages for automated billing</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-xs text-muted" style="background: rgba(16,185,129,0.1); color: #34d399; padding: 0.2rem 0.5rem; border-radius: 4px; border: 1px solid rgba(16,185,129,0.2);">Read-Only Queries</span>
            @if(auth()->user()?->hasPermission('network.manage'))
            <a href="{{ route('admin.routers.profile-mappings.index', $router) }}" class="rd-btn" style="padding:.35rem .8rem;font-size:.78rem;">
                Manage Mappings
            </a>
            @endif
        </div>
    </div>

    @if(empty($profilesWithMappings))
        <div class="p-4 text-center text-muted">
            <p>No PPP profiles discovered on this router. Verify that the router is online.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>RouterOS Profile</th>
                        <th>Rate Limit</th>
                        <th>Mapped Local Package</th>
                        <th>Speed</th>
                        <th>Monthly Rate</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($profilesWithMappings as $item)
                        @php
                            $m = $item['mapping'];
                            $pkg = $item['package'];
                        @endphp
                        <tr>
                            <td>
                                <span class="font-mono font-bold" style="color: var(--cyan-fiber); font-size: 0.88rem;">
                                    {{ $item['profile_name'] }}
                                </span>
                            </td>
                            <td>
                                <span class="font-mono text-xs text-muted">
                                    {{ $item['rate_limit'] ?: 'None' }}
                                </span>
                            </td>
                            <td>
                                @if($pkg)
                                    <a href="{{ route('admin.packages.show', $pkg) }}" class="font-semibold text-primary" style="text-decoration: none;">
                                        {{ $pkg->name }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($pkg)
                                    <span style="font-size: 0.85rem; color: var(--text-main); font-family: var(--font-mono);">
                                        {{ $pkg->speed_mbps }} Mbps
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($pkg)
                                    <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-main); font-family: var(--font-mono);">
                                        {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 2) }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="rd-badge {{ $item['badge_class'] }}" style="font-size: 0.74rem;">
                                    {{ $item['status_label'] }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2 align-items-center">
                                    @if(auth()->user()?->hasPermission('network.manage'))
                                        @if($m)
                                            <button 
                                                type="button" 
                                                class="rd-btn rd-btn-outline" 
                                                style="padding: 0.28rem 0.65rem; font-size: 0.75rem;"
                                                onclick="openMappingModal('{{ e($item['profile_name']) }}', '{{ $m->package_id }}', '{{ e($m->notes ?? '') }}')"
                                            >
                                                Change Mapping
                                            </button>
                                            <form 
                                                action="{{ route('admin.routers.profile-mappings.destroy', [$router, $m]) }}" 
                                                method="POST" 
                                                onsubmit="return confirm('Remove local mapping for profile \'{{ $item['profile_name'] }}\'? This removes the local link only; RouterOS profile will not be deleted.')"
                                                style="margin: 0;"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button 
                                                    type="submit" 
                                                    class="rd-btn" 
                                                    style="padding: 0.28rem 0.65rem; font-size: 0.75rem; background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.3);"
                                                >
                                                    Remove
                                                </button>
                                            </form>
                                        @else
                                            <button 
                                                type="button" 
                                                class="rd-btn rd-btn-primary" 
                                                style="padding: 0.28rem 0.75rem; font-size: 0.75rem;"
                                                onclick="openMappingModal('{{ e($item['profile_name']) }}', '', '')"
                                            >
                                                Map Package
                                            </button>
                                        @endif
                                    @else
                                        <span class="text-muted text-xs">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Customers on Router Card -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h3 class="card-title">Assigned Customers ({{ $router->customers->count() }})</h3>
            <p class="text-xs text-muted">Customers configured with this router as primary access gateway</p>
        </div>
        <a href="{{ route('admin.customers.index') }}" class="rd-btn" style="padding:.35rem .8rem;font-size:.78rem;">
            View All Customers
        </a>
    </div>

    @if($router->customers->isEmpty())
        <div class="p-4 text-center text-muted">
            <p>No customers have been assigned to this router yet.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>PPPoE User</th>
                        <th>Package</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($router->customers->take(10) as $cust)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $cust) }}" class="font-semibold text-primary">
                                    {{ $cust->full_name }}
                                </a>
                                <div class="text-xs text-muted">{{ $cust->customer_code }}</div>
                            </td>
                            <td>
                                <code>{{ $cust->pppoe_username ?: '—' }}</code>
                            </td>
                            <td>
                                {{ $cust->package?->name ?? 'None' }}
                            </td>
                            <td>
                                <span class="rd-badge {{ $cust->status === 'active' ? 'badge-approved' : 'badge-neutral' }}" style="font-size:.74rem;">
                                    {{ ucfirst($cust->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.customers.show', $cust) }}" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;">
                                    Profile
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@if(auth()->user()?->hasPermission('network.reboot') || auth()->user()?->hasPermission('network.manage'))
{{-- ===== DANGER ZONE ===== --}}
<div class="card" style="border-color:rgba(239,68,68,.3);">
    <div class="card-header" style="border-bottom-color:rgba(239,68,68,.2);">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;color:#f87171;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
            Router Control & Danger Zone
        </h3>
        <span style="font-size:.8rem;color:var(--text-muted);">Administrative actions executed directly on RouterOS hardware via API</span>
    </div>
    <div class="card-body" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;">
        <div>
            <strong style="font-size:.95rem;color:var(--text-main);">Reboot MikroTik Hardware</strong>
            <p style="font-size:.82rem;color:var(--text-muted);margin:.25rem 0 0;">Sends <code style="font-family:var(--font-mono);font-size:.8rem;">/system/reboot</code> to RouterOS. All connected subscriber sessions will be momentarily terminated.</p>
        </div>
        <form action="{{ route('admin.routers.reboot', $router) }}" method="POST" onsubmit="return confirm('WARNING: Are you sure you want to REBOOT {{ $router->name }}? All active PPPoE and Hotspot connections will be disconnected.')" id="reboot-router-form">
            @csrf
            <button type="submit" class="rd-btn" style="background:rgba(239,68,68,.15);color:#f87171;border:1px solid rgba(239,68,68,.3);padding:.5rem 1rem;" id="reboot-router-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Reboot Router
            </button>
        </form>
    </div>
</div>
@endif

<!-- ==================================================== -->
<!-- MODAL: Map RouterOS Profile to Local Billing Package -->
<!-- ==================================================== -->
@if(auth()->user()?->hasPermission('network.manage'))
<div id="mappingModalBackdrop" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); backdrop-filter: blur(4px); z-index: 1050; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: var(--bg-surface, #1e293b); border: 1px solid rgba(255,255,255,0.12); border-radius: var(--radius-md, 12px); max-width: 520px; width: 100%; box-shadow: 0 20px 40px rgba(0,0,0,0.6); overflow: hidden;">
        
        <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(6, 182, 212, 0.15); border: 1px solid rgba(6, 182, 212, 0.3); display: flex; align-items: center; justify-content: center; color: var(--cyan-fiber);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--text-main);">Map RouterOS Profile</h3>
                    <p style="margin: 0; font-size: 0.75rem; color: var(--text-muted);">Router: {{ $router->name }}</p>
                </div>
            </div>
            <button type="button" onclick="closeMappingModal()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 1.25rem; line-height: 1;">&times;</button>
        </div>

        <form action="{{ route('admin.routers.profile-mappings.store', $router) }}" method="POST" id="mappingForm">
            @csrf
            <div style="padding: 1.35rem 1.5rem; display: flex; flex-direction: column; gap: 1.15rem;">
                
                <!-- RouterOS Profile Display -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                        RouterOS Profile Name
                    </label>
                    <input 
                        type="text" 
                        name="routeros_profile" 
                        id="modal_profile_name" 
                        class="reg-input font-mono" 
                        readonly 
                        required
                        style="background: rgba(0, 0, 0, 0.35); color: var(--cyan-fiber); font-weight: 700; cursor: not-allowed;"
                    >
                    <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                        The exact profile name defined on {{ $router->name }}
                    </span>
                </div>

                <!-- Select Local Package -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                        Select Local ISP Package <span style="color: #f87171;">*</span>
                    </label>
                    <select name="package_id" id="modal_package_select" class="reg-select" required onchange="onModalPackageChange(this)">
                        <option value="">-- Choose Local Billing Package --</option>
                        @foreach($availablePackages ?? [] as $pkg)
                            <option 
                                value="{{ $pkg->id }}" 
                                data-speed="{{ $pkg->speed_mbps }}" 
                                data-upload="{{ $pkg->upload_speed_mbps ?? $pkg->speed_mbps }}"
                                data-price="{{ $pkg->price }}"
                                data-name="{{ $pkg->name }}"
                            >
                                {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps) — {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 2) }}/mo
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Selected Package Live Preview Box -->
                <div id="modal_pkg_preview" style="display: none; padding: 0.85rem 1rem; background: rgba(0, 0, 0, 0.25); border: 1px solid rgba(255,255,255,0.08); border-radius: var(--radius-sm); font-size: 0.82rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                        <span style="color: var(--text-dim); font-weight: 600;">Package Summary</span>
                        <span id="preview_pkg_name" style="font-weight: 700; color: var(--cyan-fiber);"></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: var(--text-muted);">Bandwidth: <strong id="preview_pkg_speed" style="color: var(--text-main);"></strong></span>
                        <span style="color: var(--text-muted);">Monthly: <strong id="preview_pkg_price" style="color: #34d399; font-family: var(--font-mono);"></strong></span>
                    </div>
                </div>

                <!-- Notes (Optional) -->
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                        Mapping Notes (Optional)
                    </label>
                    <textarea 
                        name="notes" 
                        id="modal_notes" 
                        rows="2" 
                        class="reg-textarea" 
                        placeholder="Internal documentation or special conditions regarding this profile mapping"
                    ></textarea>
                </div>

                <!-- Safety Notice -->
                <div style="padding: 0.65rem 0.85rem; background: rgba(16, 185, 129, 0.06); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: var(--radius-sm); font-size: 0.76rem; color: #34d399; line-height: 1.4;">
                    <strong>Safe Action:</strong> Saving creates or updates records in the local billing database only. Zero write commands will be sent to the MikroTik router.
                </div>

            </div>

            <div style="padding: 1rem 1.5rem; background: rgba(0,0,0,0.2); border-top: 1px solid rgba(255,255,255,0.06); display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeMappingModal()">
                    Cancel
                </button>
                <button type="submit" class="rd-btn rd-btn-primary" id="save-mapping-btn">
                    Save Mapping
                </button>
            </div>
        </form>

    </div>
</div>
@endif

<script>
function openMappingModal(profileName, packageId, notes) {
    document.getElementById('modal_profile_name').value = profileName;
    const select = document.getElementById('modal_package_select');
    select.value = packageId || '';
    document.getElementById('modal_notes').value = notes || '';
    
    onModalPackageChange(select);

    const backdrop = document.getElementById('mappingModalBackdrop');
    backdrop.style.display = 'flex';
}

function closeMappingModal() {
    const backdrop = document.getElementById('mappingModalBackdrop');
    backdrop.style.display = 'none';
}

function onModalPackageChange(select) {
    const preview = document.getElementById('modal_pkg_preview');
    const selectedOption = select.options[select.selectedIndex];
    
    if (select.value && selectedOption) {
        const name = selectedOption.getAttribute('data-name');
        const speed = selectedOption.getAttribute('data-speed');
        const upload = selectedOption.getAttribute('data-upload');
        const price = selectedOption.getAttribute('data-price');

        document.getElementById('preview_pkg_name').textContent = name;
        document.getElementById('preview_pkg_speed').textContent = speed + ' Mbps (↓' + speed + 'M / ↑' + upload + 'M)';
        document.getElementById('preview_pkg_price').textContent = '{{ setting("currency_symbol", "৳") }}' + parseFloat(price).toFixed(2) + '/mo';
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

window.addEventListener('click', function(e) {
    const backdrop = document.getElementById('mappingModalBackdrop');
    if (e.target === backdrop) {
        closeMappingModal();
    }
});
</script>
@endsection
