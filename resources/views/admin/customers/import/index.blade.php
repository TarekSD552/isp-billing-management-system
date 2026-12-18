@extends('layouts.app')

@section('title', 'Import MikroTik PPPoE Customer')

@section('content')
<!-- Page Header -->
<div class="rd-page-header d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div class="rd-header-left d-flex align-items-center gap-3">
        <a href="{{ route('admin.customers.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Back to Customers">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Customers</span>
        </a>

        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
        </div>

        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="page-title" style="margin-bottom: 0.15rem;">Import from MikroTik</h1>
                <span class="rd-badge badge-neutral" style="border-color: rgba(16, 185, 129, 0.35); color: #34d399; font-size: 0.72rem; letter-spacing: 0.04em;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin-right: 0.25rem;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    READ-ONLY MODE (SAFE)
                </span>
            </div>
            <p class="page-subtitle" style="margin-bottom: 0;">
                Discover and link existing MikroTik PPPoE accounts into local ISP customer billing records without altering RouterOS secrets.
            </p>
        </div>
    </div>

    <div class="rd-header-actions d-flex gap-2 align-items-center">
        <a href="{{ route('admin.customers.create') }}" class="rd-btn rd-btn-outline" style="font-size: 0.85rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Register New (Provision)</span>
        </a>
    </div>
</div>

<!-- Safety Notice Banner -->
<div class="reg-card mb-4" style="background: linear-gradient(90deg, rgba(6, 182, 212, 0.08), rgba(99, 102, 241, 0.05)); border-color: rgba(6, 182, 212, 0.25); padding: 0.9rem 1.25rem;">
    <div class="d-flex align-items-center gap-3">
        <div style="color: var(--cyan-fiber); flex-shrink: 0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.45;">
            <strong style="color: var(--text-main);">Safe Import Guarantee:</strong>
            This discovery tool executes <strong>only read queries</strong> (<code>/ppp/secret/print</code> &amp; <code>/ppp/active/print</code>). It will <strong>NEVER</strong> add, delete, edit, disable, or kick any subscriber on your live MikroTik router.
        </div>
    </div>
</div>

<!-- SECTION 1: SELECT ROUTER & TELEMETRY STATUS -->
<div class="reg-card mb-4">
    <div class="reg-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="reg-card-title-group">
            <div class="reg-icon-box reg-icon-blue">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                </svg>
            </div>
            <div>
                <h3 class="reg-card-title">Select MikroTik Router</h3>
                <p class="reg-card-subtitle">Choose a configured RouterOS device to scan existing PPPoE secrets</p>
            </div>
        </div>

        @if($selectedRouter)
            <div class="d-flex align-items-center gap-2">
                @if($selectedRouter->isOnline())
                    <span class="rd-badge badge-success">
                        <span class="pulse-dot"></span>Connected &bull; ROS {{ $selectedRouter->ros_version ?? '7.x' }}
                    </span>
                @else
                    <span class="rd-badge badge-danger">
                        Offline / Unreachable
                    </span>
                @endif
            </div>
        @endif
    </div>

    <div class="reg-card-body">
        <form method="GET" action="{{ route('admin.customers.import-mikrotik.index') }}" id="routerSelectForm" class="d-flex flex-wrap gap-3 align-items-end">
            <div style="flex: 1; min-width: 260px;">
                <label class="rd-label" style="font-size: 0.78rem; margin-bottom: 0.35rem;">Configured Router</label>
                <select name="router_id" class="rd-select" onchange="document.getElementById('routerSelectForm').submit()" style="font-size: 0.9rem;">
                    @forelse($routers as $r)
                        <option value="{{ $r->id }}" {{ $selectedRouter && $selectedRouter->id === $r->id ? 'selected' : '' }}>
                            {{ $r->name }} — {{ $r->ip_address }} ({{ $r->status === 'online' ? 'Online' : 'Offline' }})
                        </option>
                    @empty
                        <option value="">No routers configured</option>
                    @endforelse
                </select>
            </div>

            <div style="flex: 1.5; min-width: 240px;">
                <label class="rd-label" style="font-size: 0.78rem; margin-bottom: 0.35rem;">Search Secret</label>
                <div style="position: relative;">
                    <input 
                        type="text" 
                        name="search" 
                        class="rd-input" 
                        placeholder="Search by PPPoE username, profile, IP..." 
                        value="{{ request('search') }}"
                        style="padding-left: 2.2rem; font-size: 0.88rem;"
                    >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: var(--text-dim);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div style="width: 140px;">
                <label class="rd-label" style="font-size: 0.78rem; margin-bottom: 0.35rem;">Status</label>
                <select name="status" class="rd-select" onchange="document.getElementById('routerSelectForm').submit()" style="font-size: 0.85rem;">
                    <option value="">All State</option>
                    <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                    <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Offline</option>
                    <option value="disabled" {{ request('status') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                </select>
            </div>

            <div style="width: 160px;">
                <label class="rd-label" style="font-size: 0.78rem; margin-bottom: 0.35rem;">Link State</label>
                <select name="link_status" class="rd-select" onchange="document.getElementById('routerSelectForm').submit()" style="font-size: 0.85rem;">
                    <option value="">All Records</option>
                    <option value="unlinked" {{ request('link_status') === 'unlinked' ? 'selected' : '' }}>Available to Import</option>
                    <option value="linked" {{ request('link_status') === 'linked' ? 'selected' : '' }}>Already Linked</option>
                </select>
            </div>

            <div>
                <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.55rem 1rem;">Filter</button>
                @if(request('search') || request('status') || request('link_status'))
                    <a href="{{ route('admin.customers.import-mikrotik.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn rd-btn-outline" style="padding: 0.55rem 0.75rem;">Reset</a>
                @endif
            </div>
        </form>

        @if($selectedRouter)
            <!-- Router Quick Info Bar -->
            <div style="margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid rgba(255,255,255,0.06); display: flex; gap: 1.5rem; flex-wrap: wrap; font-size: 0.82rem; color: var(--text-dim);">
                <div>
                    <span style="color: var(--text-muted);">Router Name:</span>
                    <strong style="color: var(--text-main);">{{ $selectedRouter->name }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-muted);">Host / IP:</span>
                    <strong style="color: var(--cyan-fiber); font-family: var(--font-mono);">{{ $selectedRouter->ip_address }}:{{ $selectedRouter->api_port }}</strong>
                </div>
                <div>
                    <span style="color: var(--text-muted);">Board:</span>
                    <span style="color: var(--text-main);">{{ $selectedRouter->board_name ?? 'MikroTik RouterOS' }}</span>
                </div>
                <div>
                    <span style="color: var(--text-muted);">Status:</span>
                    <span style="color: {{ $selectedRouter->isOnline() ? 'var(--success)' : 'var(--danger)' }}; font-weight: 600;">
                        {{ $selectedRouter->isOnline() ? 'Connected' : 'Offline' }}
                    </span>
                </div>
            </div>
        @endif
    </div>
</div>

@if($apiError)
    <div class="alert alert-danger mb-4 d-flex justify-content-between align-items-center">
        <div>
            <strong style="font-size: 0.95rem;">MikroTik Connection Notice:</strong> {{ $apiError }}
            <div class="text-xs mt-1" style="color: rgba(255,255,255,0.7);">
                Unable to query live secrets from router API. Verify that RouterOS API service is enabled on port {{ $selectedRouter?->api_port ?? 8728 }}.
            </div>
        </div>
        @if($selectedRouter)
            <form action="{{ route('admin.routers.test', $selectedRouter) }}" method="POST">
                @csrf
                <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="background: rgba(255,255,255,0.1);">Test Connection</button>
            </form>
        @endif
    </div>
@endif

<!-- METRICS SUMMARY CARDS -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="reg-card p-3">
            <span class="reg-meta-label">Total PPPoE Secrets</span>
            <div style="font-family: var(--font-mono); font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">
                {{ $totalSecrets }}
            </div>
            <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.15rem;">Configured on RouterOS</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="reg-card p-3">
            <span class="reg-meta-label">Online Active Sessions</span>
            <div style="font-family: var(--font-mono); font-size: 1.5rem; font-weight: 800; color: var(--success); margin-top: 0.25rem;">
                {{ $onlineCount }}
            </div>
            <div style="font-size: 0.75rem; color: var(--success); margin-top: 0.15rem;">Currently connected</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="reg-card p-3">
            <span class="reg-meta-label">Available to Import</span>
            <div style="font-family: var(--font-mono); font-size: 1.5rem; font-weight: 800; color: var(--cyan-fiber); margin-top: 0.25rem;">
                {{ $unlinkedCount }}
            </div>
            <div style="font-size: 0.75rem; color: var(--cyan-fiber); margin-top: 0.15rem;">Not yet linked to local customer</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="reg-card p-3">
            <span class="reg-meta-label">Already Linked</span>
            <div style="font-family: var(--font-mono); font-size: 1.5rem; font-weight: 800; color: #a78bfa; margin-top: 0.25rem;">
                {{ $linkedCount }}
            </div>
            <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.15rem;">Integrated with ISP billing</div>
        </div>
    </div>
</div>

<!-- SECTION 2: DISCOVERED PPPoE SECRETS TABLE -->
<div class="reg-card">
    <div class="reg-card-header d-flex justify-content-between align-items-center">
        <div class="reg-card-title-group">
            <div class="reg-icon-box reg-icon-emerald">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </div>
            <div>
                <h3 class="reg-card-title">Discovered PPPoE Secrets</h3>
                <p class="reg-card-subtitle">Showing {{ count($secrets) }} subscriber secrets from {{ $selectedRouter?->name ?? 'router' }}</p>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>PPPoE Username</th>
                    <th>Profile</th>
                    <th>Service</th>
                    <th>Remote Address / IP</th>
                    <th>Caller ID / MAC</th>
                    <th>Status</th>
                    <th>Live State</th>
                    <th>Uptime</th>
                    <th>Local Link Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($secrets as $secret)
                    <tr>
                        <!-- Username -->
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); font-size: 0.95rem;">
                                    {{ $secret['username'] }}
                                </span>
                            </div>
                        </td>

                        <!-- Profile -->
                        <td>
                            <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-size: 0.78rem;">
                                {{ $secret['profile'] ?? 'default' }}
                            </span>
                        </td>

                        <!-- Service -->
                        <td>
                            <span style="font-family: var(--font-mono); font-size: 0.8rem; text-transform: uppercase; color: var(--text-dim);">
                                {{ $secret['service'] ?? 'pppoe' }}
                            </span>
                        </td>

                        <!-- Remote Address / IP -->
                        <td>
                            <span style="font-family: var(--font-mono); font-size: 0.85rem; color: {{ !empty($secret['remote_address']) ? 'var(--text-main)' : 'var(--text-dim)' }};">
                                {{ $secret['remote_address'] ?? 'Dynamic' }}
                            </span>
                        </td>

                        <!-- Caller ID / MAC -->
                        <td>
                            <span style="font-family: var(--font-mono); font-size: 0.8rem; color: {{ !empty($secret['mac_address']) ? 'var(--text-main)' : 'var(--text-dim)' }};">
                                {{ $secret['mac_address'] ?? 'Any / Unrestricted' }}
                            </span>
                        </td>

                        <!-- Enabled/Disabled -->
                        <td>
                            @if($secret['disabled'])
                                <span class="rd-badge badge-danger">Disabled</span>
                            @else
                                <span class="rd-badge badge-success">Enabled</span>
                            @endif
                        </td>

                        <!-- Online/Offline -->
                        <td>
                            @if($secret['is_online'])
                                <span class="rd-badge badge-success">
                                    <span class="pulse-dot"></span>Online
                                </span>
                            @else
                                <span class="rd-badge badge-neutral">Offline</span>
                            @endif
                        </td>

                        <!-- Uptime -->
                        <td>
                            <span style="font-family: var(--font-mono); font-size: 0.82rem; color: {{ $secret['is_online'] ? 'var(--success)' : 'var(--text-dim)' }};">
                                {{ $secret['uptime'] ?? '—' }}
                            </span>
                        </td>

                        <!-- Local Link Status -->
                        <td>
                            @if(!empty($secret['customer']))
                                <a href="{{ route('admin.customers.show', $secret['customer']['id']) }}" style="text-decoration: none;">
                                    <span class="rd-badge badge-success" title="Linked to {{ $secret['customer']['full_name'] }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin-right: 0.2rem;">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Linked: {{ Str::limit($secret['customer']['full_name'], 14) }}
                                    </span>
                                </a>
                            @else
                                <span class="rd-badge badge-neutral" style="color: #fbbf24; border-color: rgba(245, 158, 11, 0.3);">
                                    Standalone
                                </span>
                            @endif
                        </td>

                        <!-- Action -->
                        <td style="text-align: right;">
                            @if(empty($secret['customer']))
                                <a 
                                    href="{{ route('admin.customers.import-mikrotik.create', ['router_id' => $selectedRouter->id, 'username' => rawurlencode($secret['username'])]) }}" 
                                    class="rd-btn rd-btn-sm" 
                                    id="import-btn-{{ Str::slug($secret['username']) }}"
                                    style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.4)); border: 1px solid rgba(6, 182, 212, 0.5); color: var(--cyan-fiber); font-weight: 600; text-decoration: none; padding: 0.35rem 0.75rem;"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                    </svg>
                                    <span>Import / Link</span>
                                </a>
                            @else
                                <a 
                                    href="{{ route('admin.customers.show', $secret['customer']['id']) }}" 
                                    class="rd-btn rd-btn-outline rd-btn-sm"
                                    style="padding: 0.35rem 0.65rem;"
                                >
                                    <span>View Customer</span>
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-5">
                            <div style="color: var(--text-dim); font-size: 0.95rem;">
                                @if($apiError)
                                    MikroTik router is currently unreachable. Check network connectivity.
                                @elseif(!$selectedRouter)
                                    No MikroTik routers configured in the system.
                                @else
                                    No PPPoE secrets found matching your filter criteria.
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
