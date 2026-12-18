@extends('layouts.app')

@section('title', 'Hotspot User Management')

@section('content')
<div class="rd-page-header d-flex justify-content-between align-items-center mb-4">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(180, 83, 9, 0.35)); border-color: rgba(245, 158, 11, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #fbbf24;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">MikroTik Hotspot Users</h1>
            <p class="page-subtitle" style="margin-bottom: 0;">Manage captive portal users, active wireless/LAN sessions, and bandwidth profiles</p>
        </div>
    </div>
    <div class="rd-header-actions d-flex gap-2">
        <a href="{{ route('admin.network.monitoring.index', ['router_id' => $selectedRouter?->id, 'type' => 'hotspot']) }}" class="rd-btn rd-btn-outline" id="active-hotspot-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16" style="color: #fbbf24;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
            </svg>
            <span>Active Hotspot</span>
        </a>
        @if($selectedRouter && auth()->user()?->hasPermission('network.manage'))
            <a href="{{ route('admin.network.hotspot.create', ['router_id' => $selectedRouter->id]) }}" class="rd-btn rd-btn-primary" id="add-hotspot-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Add Hotspot User</span>
            </a>
        @endif
    </div>
</div>

@if($routers->isEmpty())
    <div class="card p-5 text-center">
        <div class="mb-3 text-muted">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="48" height="48" class="mx-auto opacity-50">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
            </svg>
        </div>
        <h4 class="text-lg font-semibold mb-1">No MikroTik routers configured</h4>
        <p class="text-muted text-sm mb-4">Add a MikroTik router running the Hotspot server to manage users and view active portal logins.</p>
        @if(auth()->user()?->hasPermission('network.manage'))
        <a href="{{ route('admin.routers.create') }}" class="rd-btn rd-btn-primary" id="add-router-hotspot-btn">
            Add Router Now
        </a>
        @endif
    </div>
@else
    <!-- Router Selector Tabs -->
    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
        <div class="d-flex gap-2 flex-wrap">
            <span class="text-xs text-muted font-semibold align-self-center me-2">ROUTER:</span>
            @foreach($routers as $r)
                <a href="{{ route('admin.network.hotspot.index', ['router_id' => $r->id, 'status' => $statusFilter, 'search' => $search]) }}"
                   class="rd-btn rd-btn-sm {{ $selectedRouter?->id === $r->id ? 'rd-btn-primary' : 'rd-btn-outline' }}">
                    <span class="pulse-dot" style="background:{{ $r->isOnline() ? '#10b981' : '#ef4444' }};"></span>
                    {{ $r->name }}
                </a>
            @endforeach
        </div>
        @if($selectedRouter)
            <div class="text-xs text-muted">
                Host: <code>{{ $selectedRouter->ip_address }}</code>
            </div>
        @endif
    </div>

    @if($apiError)
        <div class="alert alert-danger mb-4 d-flex justify-content-between align-items-center">
            <div>
                <strong>MikroTik Connection Notice:</strong> {{ $apiError }}
                <div class="text-xs mt-1">Unable to communicate with Hotspot API on {{ $selectedRouter?->name }}. Showing data unavailable.</div>
            </div>
            @if(auth()->user()?->hasPermission('network.manage'))
            <form action="{{ route('admin.routers.test', $selectedRouter) }}" method="POST">
                @csrf
                <button type="submit" class="rd-btn" style="padding:.35rem .7rem;font-size:.8rem;">Test Connection</button>
            </form>
            @endif
        </div>
    @endif

    <!-- Hotspot KPI Cards -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Live Hotspot Sessions</span>
                <div class="stat-icon-wrapper text-success">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value text-success">{{ $onlineCount }}</div>
            <div class="stat-footer text-muted">Logged-in portal users</div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Active Accounts</span>
                <div class="stat-icon-wrapper text-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value">{{ $activeCount }}</div>
            <div class="stat-footer text-muted">Enabled in RouterOS</div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <span class="stat-title">Disabled Accounts</span>
                <div class="stat-icon-wrapper text-danger">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </div>
            </div>
            <div class="stat-value text-danger">{{ $disabledCount }}</div>
            <div class="stat-footer text-muted">Suspended accounts</div>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="card mb-4">
        <div class="card-body p-3">
            <form action="{{ route('admin.network.hotspot.index') }}" method="GET" class="d-flex gap-2 flex-wrap">
                <input type="hidden" name="router_id" value="{{ $selectedRouter?->id }}">

                <div class="flex-grow-1">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by Hotspot username..." value="{{ $search }}">
                </div>

                <div style="min-width: 150px;">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="online" {{ $statusFilter === 'online' ? 'selected' : '' }}>Online Only</option>
                        <option value="offline" {{ $statusFilter === 'offline' ? 'selected' : '' }}>Offline Only</option>
                        <option value="disabled" {{ $statusFilter === 'disabled' ? 'selected' : '' }}>Disabled Only</option>
                        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Enabled Only</option>
                    </select>
                </div>

                <button type="submit" class="rd-btn" style="padding:.35rem .7rem;font-size:.8rem;">Filter</button>
                @if($search || $statusFilter)
                    <a href="{{ route('admin.network.hotspot.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn" style="padding:.35rem .7rem;font-size:.8rem;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.25);">Clear</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Hotspot Users Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Hotspot Accounts on {{ $selectedRouter?->name }}</h3>
            <span class="text-xs text-muted">Total matching: {{ count($users) }}</span>
        </div>

        @if(empty($users))
            <div class="p-5 text-center text-muted">
                @if($apiError)
                    <p class="text-danger font-medium">No Data Available &bull; Router is unreachable</p>
                    <p class="text-xs">Cannot fetch Hotspot accounts because the RouterOS API connection failed.</p>
                @else
                    <p>No Hotspot users found on this router.</p>
                    @if(auth()->user()?->hasPermission('network.manage'))
                    <a href="{{ route('admin.network.hotspot.create', ['router_id' => $selectedRouter->id]) }}" class="rd-btn rd-btn-primary" style="margin-top:.5rem;">
                        Create Hotspot User
                    </a>
                    @endif
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Profile</th>
                            <th>IP Address</th>
                            <th>MAC Address</th>
                            <th>Data Usage (In / Out)</th>
                            <th>Live State</th>
                            <th>Session Uptime</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="status-indicator {{ $u['is_online'] ? 'bg-success' : ($u['disabled'] ? 'bg-danger' : 'bg-neutral') }}"></div>
                                        <div>
                                            <strong class="font-mono text-sm">{{ $u['username'] }}</strong>
                                            @if($u['comment'])
                                                <div class="text-xs text-muted">{{ Str::limit($u['comment'], 25) }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-info text-xs">{{ $u['profile'] }}</span>
                                </td>
                                <td>
                                    <span class="font-mono text-xs">{{ $u['ip_address'] ?: '—' }}</span>
                                </td>
                                <td>
                                    <span class="font-mono text-xs">{{ $u['mac_address'] ?: '—' }}</span>
                                </td>
                                <td class="font-mono text-xs">
                                    {{ number_format(($u['bytes_in'] ?? 0) / 1048576, 1) }} MB / {{ number_format(($u['bytes_out'] ?? 0) / 1048576, 1) }} MB
                                </td>
                                <td>
                                    @if($u['is_online'])
                                        <span class="badge badge-success">
                                            <span class="pulse-dot bg-success"></span> Online
                                        </span>
                                    @elseif($u['disabled'])
                                        <span class="badge badge-danger">Disabled</span>
                                    @else
                                        <span class="badge badge-neutral">Offline</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-xs text-muted">{{ $u['uptime'] ?: '—' }}</span>
                                </td>
                                <td class="text-end">
                                    <div style="display:flex;justify-content:flex-end;gap:.4rem;">
                                        @if(auth()->user()?->hasPermission('network.manage'))
                                            @if($u['is_online'])
                                                <form action="{{ route('admin.network.hotspot.disconnect', ['router' => $selectedRouter->id, 'username' => $u['username']]) }}" method="POST" class="d-inline" onsubmit="return confirm('Disconnect active Hotspot session for {{ $u['username'] }}?')">
                                                    @csrf
                                                    <button type="submit" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.25);" title="Kick Session">
                                                        Kick
                                                    </button>
                                                </form>
                                            @endif

                                            <form action="{{ route('admin.network.hotspot.toggle', ['router' => $selectedRouter->id, 'username' => $u['username']]) }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="enable" value="{{ $u['disabled'] ? '1' : '0' }}">
                                                <button type="submit" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;{{ $u['disabled'] ? 'color:#34d399;' : 'color:#fbbf24;' }}" title="{{ $u['disabled'] ? 'Enable User' : 'Disable User' }}">
                                                    {{ $u['disabled'] ? 'Enable' : 'Disable' }}
                                                </button>
                                            </form>

                                            <a href="{{ route('admin.network.hotspot.edit', ['router' => $selectedRouter->id, 'username' => $u['username']]) }}" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;" title="Edit User">
                                                Edit
                                            </a>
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
@endif
@endsection
