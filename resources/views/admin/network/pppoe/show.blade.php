@extends('layouts.app')

@section('title', 'PPPoE Subscriber — ' . $username)

@section('content')
<div class="rd-page-header d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div class="rd-header-left d-flex align-items-center gap-3">
        <a href="{{ route('admin.network.pppoe.index', ['router_id' => $router->id]) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Back to PPPoE List">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>PPPoE List</span>
        </a>

        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
        </div>

        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="page-title" style="margin-bottom: 0.15rem; font-family: var(--font-mono);">
                    {{ $username }}
                </h1>
                <span id="subscriber-live-badge" class="rd-badge {{ !empty($data['session']) ? 'badge-success' : 'badge-neutral' }}">
                    <span class="pulse-dot" id="subscriber-live-dot" style="background: {{ !empty($data['session']) ? 'var(--success, #10b981)' : 'var(--text-dim, #6b7280)' }};"></span>
                    <span id="subscriber-live-text">{{ !empty($data['session']) ? 'Online' : 'Offline' }}</span>
                </span>
            </div>
            <p class="page-subtitle" style="margin-bottom: 0;">
                Router: <a href="{{ route('admin.routers.show', $router) }}" style="color: var(--cyan-fiber); text-decoration: none; font-weight: 600;">{{ $router->name }}</a>
                ({{ $router->ip_address }}) &bull; Real-time RouterOS Telemetry
            </p>
        </div>
    </div>

    <!-- Admin Actions Toolbar -->
    @if(auth()->user()?->hasPermission('network.manage'))
    <div class="rd-header-actions d-flex gap-2 flex-wrap">
        @if(!empty($data['session']))
            <form action="{{ route('admin.network.pppoe.disconnect', ['router' => $router->id, 'username' => rawurlencode($username)]) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to disconnect {{ $username }}?\nThe subscriber\'s active PPPoE session will be terminated.')">
                @csrf
                <button type="submit" class="rd-btn rd-btn-danger" id="disconnect-session-btn" title="Disconnect Session">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                    <span>Disconnect Session</span>
                </button>
            </form>
        @endif

        @if(!empty($data['secret']))
            <form action="{{ route('admin.network.pppoe.toggle', ['router' => $router->id, 'username' => rawurlencode($username)]) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to {{ $data['secret']['disabled'] ? 'enable' : 'disable' }} PPPoE user {{ $username }}?')">
                @csrf
                <input type="hidden" name="enable" value="{{ $data['secret']['disabled'] ? '1' : '0' }}">
                <button type="submit" class="rd-btn rd-btn-outline" title="{{ $data['secret']['disabled'] ? 'Enable User' : 'Disable User' }}" style="{{ $data['secret']['disabled'] ? 'color: var(--success); border-color: rgba(16,185,129,0.3);' : 'color: var(--warning); border-color: rgba(245,158,11,0.3);' }}">
                    <span>{{ $data['secret']['disabled'] ? 'Enable Account' : 'Disable Account' }}</span>
                </button>
            </form>

            <a href="{{ route('admin.network.pppoe.edit', ['router' => $router->id, 'username' => rawurlencode($username)]) }}" class="rd-btn rd-btn-primary" title="Edit Secret Credentials">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                <span>Edit Secret</span>
            </a>
        @endif
    </div>
    @endif
</div>

@if(!$data['success'])
    <div class="alert alert-danger mb-4 d-flex justify-content-between align-items-center">
        <div>
            <strong style="font-size: 0.95rem;">MikroTik Notice:</strong> {{ $data['error'] ?? 'MikroTik Unreachable' }}
            <div class="text-xs mt-1" style="color: rgba(255,255,255,0.7);">
                Unable to query live state directly from router API. Local records and cached bindings are shown below.
            </div>
        </div>
        @if(auth()->user()?->hasPermission('network.manage'))
        <form action="{{ route('admin.routers.test', $router) }}" method="POST">
            @csrf
            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="background: rgba(255,255,255,0.1);">Test Connection</button>
        </form>
        @endif
    </div>
@endif

<!-- SECTION 3: REAL-TIME USER BANDWIDTH & LIVE TRAFFIC MONITOR -->
<div class="reg-card mb-4" style="border-color: rgba(6, 182, 212, 0.35); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.35);">
    <div class="reg-card-header" style="background: linear-gradient(90deg, rgba(6, 182, 212, 0.12), transparent); border-bottom-color: rgba(6, 182, 212, 0.2);">
        <div class="reg-card-title-group">
            <div class="reg-icon-box" style="background: linear-gradient(135deg, #06b6d4, #0891b2); color: #fff;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                </svg>
            </div>
            <div>
                <h3 class="reg-card-title" style="color: var(--cyan-fiber);">Real-Time Bandwidth & Dynamic Interface Monitor</h3>
                <p class="reg-card-subtitle">
                    Live dynamic interface: <code id="traffic-interface-name" style="color: var(--cyan-fiber); font-weight: 700;">{{ $data['interface']['name'] ?? '&lt;pppoe-' . $username . '&gt;' }}</code> &bull; 5-second polling interval
                </p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span id="traffic-poll-status" class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-size: 0.72rem;">
                <span class="pulse-dot" id="traffic-poll-dot" style="background: var(--cyan-fiber);"></span>
                <span id="traffic-poll-text">Polling Live RouterOS</span>
            </span>
            <span id="traffic-last-time" style="font-size: 0.75rem; color: var(--text-dim); font-family: var(--font-mono);"></span>
        </div>
    </div>

    <div class="reg-card-body">
        <!-- Live Gauges Grid -->
        <div class="row g-3 mb-4">
            <!-- Current Download Gauge (Router TX) -->
            <div class="col-md-6 col-lg-3">
                <div style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(6, 182, 212, 0.25); border-radius: var(--radius-sm); padding: 1rem;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600;">Subscriber Download</span>
                        <span class="rd-badge badge-neutral" style="font-size: 0.68rem; color: var(--cyan-fiber); border-color: rgba(6,182,212,0.3);">TX Rate</span>
                    </div>
                    <div id="gauge-download-human" style="font-family: var(--font-mono); font-size: 1.8rem; font-weight: 800; color: var(--cyan-fiber); line-height: 1.2;">
                        0 bps
                    </div>
                    <div class="text-xs mt-1" style="color: var(--text-dim);">
                        Transmitted from router to subscriber
                    </div>
                </div>
            </div>

            <!-- Current Upload Gauge (Router RX) -->
            <div class="col-md-6 col-lg-3">
                <div style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(167, 139, 250, 0.25); border-radius: var(--radius-sm); padding: 1rem;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600;">Subscriber Upload</span>
                        <span class="rd-badge badge-neutral" style="font-size: 0.68rem; color: #a78bfa; border-color: rgba(167,139,250,0.3);">RX Rate</span>
                    </div>
                    <div id="gauge-upload-human" style="font-family: var(--font-mono); font-size: 1.8rem; font-weight: 800; color: #a78bfa; line-height: 1.2;">
                        0 bps
                    </div>
                    <div class="text-xs mt-1" style="color: var(--text-dim);">
                        Received by router from subscriber
                    </div>
                </div>
            </div>

            <!-- Download Volume (Total TX Bytes) -->
            <div class="col-md-6 col-lg-3">
                <div style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: var(--radius-sm); padding: 1rem;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600;">Download Volume</span>
                        <span class="text-xs text-muted font-mono">TX Bytes</span>
                    </div>
                    <div id="gauge-download-bytes" style="font-family: var(--font-mono); font-size: 1.4rem; font-weight: 700; color: var(--text-main); line-height: 1.2;">
                        {{ isset($data['interface']['tx_byte']) ? app(\App\Services\MikroTik\PPPoEService::class)->formatBytes($data['interface']['tx_byte']) : 'No Data' }}
                    </div>
                    <div class="text-xs mt-1" style="color: var(--text-dim);" id="gauge-tx-packets">
                        {{ isset($data['interface']['tx_packet']) ? number_format($data['interface']['tx_packet']) . ' packets' : '—' }}
                    </div>
                </div>
            </div>

            <!-- Upload Volume (Total RX Bytes) -->
            <div class="col-md-6 col-lg-3">
                <div style="background: rgba(0, 0, 0, 0.3); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: var(--radius-sm); padding: 1rem;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 600;">Upload Volume</span>
                        <span class="text-xs text-muted font-mono">RX Bytes</span>
                    </div>
                    <div id="gauge-upload-bytes" style="font-family: var(--font-mono); font-size: 1.4rem; font-weight: 700; color: var(--text-main); line-height: 1.2;">
                        {{ isset($data['interface']['rx_byte']) ? app(\App\Services\MikroTik\PPPoEService::class)->formatBytes($data['interface']['rx_byte']) : 'No Data' }}
                    </div>
                    <div class="text-xs mt-1" style="color: var(--text-dim);" id="gauge-rx-packets">
                        {{ isset($data['interface']['rx_packet']) ? number_format($data['interface']['rx_packet']) . ' packets' : '—' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Real-Time Traffic Chart -->
        <div style="background: rgba(0, 0, 0, 0.25); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: var(--radius-sm); padding: 1.25rem;">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">
                        Traffic Graph (Rolling 60 Samples)
                    </span>
                    <div class="d-flex gap-3" style="font-size: 0.75rem;">
                        <span class="d-flex align-items-center gap-1">
                            <span style="width: 10px; height: 3px; background: #06b6d4; display: inline-block; border-radius: 2px;"></span>
                            <span style="color: var(--text-main); font-weight: 600;">Download (Mbps)</span>
                        </span>
                        <span class="d-flex align-items-center gap-1">
                            <span style="width: 10px; height: 3px; background: #a78bfa; display: inline-block; border-radius: 2px;"></span>
                            <span style="color: var(--text-main); font-weight: 600;">Upload (Mbps)</span>
                        </span>
                    </div>
                </div>
                <div id="chart-live-indicator" style="font-size: 0.75rem; color: var(--cyan-fiber); font-family: var(--font-mono);">
                    &bull; Active Live Polling
                </div>
            </div>

            <!-- Chart Container -->
            <div style="position: relative; width: 100%; height: 220px;">
                <canvas id="pppoeLiveChart"></canvas>

                <!-- Offline Overlay -->
                <div id="chart-offline-overlay" style="display: {{ empty($data['session']) ? 'flex' : 'none' }}; position: absolute; inset: 0; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(4px); border-radius: var(--radius-sm); flex-direction: column; align-items: center; justify-content: center; z-index: 10;">
                    <div style="width: 48px; height: 48px; border-radius: 999px; background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem; color: #ef4444;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L5.636 5.636m12.728 0L5.636 18.364m0 0a9 9 0 010-12.728" />
                        </svg>
                    </div>
                    <h4 id="overlay-msg-title" style="font-size: 1rem; font-weight: 700; color: #f87171; margin-bottom: 0.25rem;">
                        Subscriber Offline — No Live Traffic
                    </h4>
                    <p id="overlay-msg-desc" style="font-size: 0.82rem; color: var(--text-dim); margin-bottom: 0;">
                        No active PPPoE dynamic interface session detected on router {{ $router->name }}.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- LEFT COLUMN: Identity & Local Customer Binding -->
    <div class="col-lg-6 d-flex flex-column gap-4">

        <!-- SECTION 1: USER IDENTITY -->
        <div class="reg-card">
            <div class="reg-card-header">
                <div class="reg-card-title-group">
                    <div class="reg-icon-box reg-icon-cyan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="reg-card-title">User Identity & Secret Profile</h3>
                        <p class="reg-card-subtitle">RouterOS PPPoE secret configuration and parameters</p>
                    </div>
                </div>
                @if(!empty($data['secret']))
                    <span class="rd-badge {{ $data['secret']['disabled'] ? 'badge-danger' : 'badge-success' }}">
                        {{ $data['secret']['disabled'] ? 'Disabled' : 'Enabled' }}
                    </span>
                @endif
            </div>

            <div class="reg-card-body">
                <div class="reg-form-grid-2">
                    <div>
                        <span class="reg-meta-label">PPPoE Username</span>
                        <div style="font-family: var(--font-mono); font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $username }}
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">Router</span>
                        <div style="margin-top: 0.2rem;">
                            <a href="{{ route('admin.routers.show', $router) }}" style="color: var(--cyan-fiber); font-weight: 700; text-decoration: none;">
                                {{ $router->name }}
                            </a>
                            <div class="text-xs text-muted font-mono">{{ $router->identity ?: 'MikroTik' }} &bull; {{ $router->ip_address }}</div>
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">PPPoE Profile</span>
                        <div style="margin-top: 0.2rem;">
                            <span class="rd-badge badge-neutral" style="font-size: 0.85rem; font-family: var(--font-mono); color: var(--cyan-fiber); border-color: rgba(6,182,212,0.3);">
                                {{ $data['secret']['profile'] ?? 'No Data Available' }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">Service Type</span>
                        <div style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main); margin-top: 0.2rem; text-transform: uppercase;">
                            {{ $data['secret']['service'] ?? 'pppoe' }}
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">Remote Address / Assigned IP</span>
                        <div style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $data['session']['address'] ?? ($data['secret']['remote_address'] ?? 'No Data Available') }}
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">Caller ID / MAC Address</span>
                        <div style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $data['session']['caller_id'] ?? ($data['secret']['caller_id'] ?? 'No Data Available') }}
                        </div>
                    </div>

                    <div style="grid-column: 1 / -1;">
                        <span class="reg-meta-label">Comment</span>
                        <div style="color: var(--text-muted); font-size: 0.88rem; margin-top: 0.2rem;">
                            {{ !empty($data['secret']['comment']) ? $data['secret']['comment'] : 'No Data Available' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TASK 3: LINK PPPoE SECRET TO LOCAL CUSTOMER -->
        <div class="reg-card">
            <div class="reg-card-header">
                <div class="reg-card-title-group">
                    <div class="reg-icon-box reg-icon-emerald">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="reg-card-title">Customer Account Relationship</h3>
                        <p class="reg-card-subtitle">Local ISP billing and subscriber model integration</p>
                    </div>
                </div>

                @if(!empty($data['customer']))
                    <span class="rd-badge badge-success">Linked</span>
                @else
                    <span class="rd-badge badge-neutral" style="color: #fbbf24; border-color: rgba(245, 158, 11, 0.3);">Standalone</span>
                @endif
            </div>

            <div class="reg-card-body">
                @if(!empty($data['customer']))
                    <div class="reg-form-grid-2 mb-3">
                        <div>
                            <span class="reg-meta-label">Customer Name</span>
                            <div style="margin-top: 0.2rem;">
                                <a href="{{ route('admin.customers.show', $data['customer']['id']) }}" style="color: var(--cyan-fiber); font-weight: 700; font-size: 1rem; text-decoration: none;">
                                    {{ $data['customer']['full_name'] }}
                                </a>
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Customer ID</span>
                            <div style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); margin-top: 0.2rem;">
                                {{ $data['customer']['customer_code'] }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Package / Profile</span>
                            <div style="font-size: 0.9rem; color: var(--text-main); margin-top: 0.2rem;">
                                {{ $data['customer']['package'] ?: 'Default Package' }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Primary Phone</span>
                            <div style="font-family: var(--font-mono); font-size: 0.9rem; color: var(--text-main); margin-top: 0.2rem;">
                                {{ $data['customer']['phone'] }}
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top" style="border-color: rgba(255,255,255,0.06) !important;">
                        <a href="{{ route('admin.customers.show', $data['customer']['id']) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                            <span>View Customer Profile</span>
                        </a>

                        @if(auth()->user()?->hasPermission('network.manage'))
                        <form action="{{ route('admin.network.pppoe.unlink-customer', ['router' => $router->id, 'username' => rawurlencode($username)]) }}" method="POST" onsubmit="return confirm('Unlink subscriber {{ $data['customer']['full_name'] }} from this PPPoE secret?\n(The secret will remain intact on MikroTik)')">
                            @csrf
                            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="color: var(--danger); border-color: rgba(239, 68, 68, 0.3);">
                                Unlink Customer
                            </button>
                        </form>
                        @endif
                    </div>
                @else
                    <div class="p-3 text-center" style="background: rgba(0, 0, 0, 0.25); border-radius: var(--radius-sm); border: 1px dashed rgba(255, 255, 255, 0.1);">
                        <p style="font-size: 0.88rem; color: var(--text-muted); margin-bottom: 0.85rem;">
                            This MikroTik PPPoE secret is currently <strong>Unlinked / Standalone</strong>.<br>
                            You can link this secret to an existing customer or create a new local customer profile directly from this RouterOS account.
                        </p>
                        <div class="d-flex justify-content-center gap-2 flex-wrap">
                            @if(auth()->user()?->hasPermission('network.manage'))
                            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="openLinkCustomerModal()" id="link-customer-modal-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                </svg>
                                <span>Link to Existing Customer</span>
                            </button>
                            @endif

                            @if(auth()->user()?->hasPermission('customers.create'))
                            <a href="{{ route('admin.customers.import-mikrotik.create', ['router_id' => $router->id, 'username' => rawurlencode($username)]) }}" class="rd-btn rd-btn-primary rd-btn-sm" id="create-customer-from-pppoe-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                                <span>Create Local Customer from this PPPoE User</span>
                            </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- RIGHT COLUMN: Live Session & Dynamic Interface Details -->
    <div class="col-lg-6 d-flex flex-column gap-4">

        <!-- SECTION 2: LIVE SESSION -->
        <div class="reg-card">
            <div class="reg-card-header">
                <div class="reg-card-title-group">
                    <div class="reg-icon-box" style="background: linear-gradient(135deg, #10b981, #059669); color: #fff;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.829a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M13 12a1 1 0 11-2 0 1 1 0 012 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="reg-card-title">Live Active PPPoE Session</h3>
                        <p class="reg-card-subtitle">Real-time session parameters from /ppp/active</p>
                    </div>
                </div>

                <span class="rd-badge {{ !empty($data['session']) ? 'badge-success' : 'badge-neutral' }}" id="live-session-badge">
                    <span class="pulse-dot" style="background: {{ !empty($data['session']) ? 'var(--success, #10b981)' : 'var(--text-dim, #6b7280)' }};"></span>
                    <span id="live-session-badge-text">{{ !empty($data['session']) ? 'Active Session' : 'Offline' }}</span>
                </span>
            </div>

            <div class="reg-card-body">
                @if(!empty($data['session']))
                    <div class="reg-form-grid-2">
                        <div>
                            <span class="reg-meta-label">Session Uptime</span>
                            <div id="live-session-uptime" style="font-family: var(--font-mono); font-size: 1.05rem; font-weight: 700; color: var(--success); margin-top: 0.2rem;">
                                {{ $data['session']['uptime'] ?? 'No Data Available' }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Assigned IP Address</span>
                            <div id="live-session-ip" style="font-family: var(--font-mono); font-size: 1.05rem; font-weight: 700; color: var(--cyan-fiber); margin-top: 0.2rem;">
                                {{ $data['session']['address'] ?? 'No Data Available' }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Caller ID / MAC</span>
                            <div id="live-session-mac" style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main); margin-top: 0.2rem;">
                                {{ $data['session']['caller_id'] ?? 'No Data Available' }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Service</span>
                            <div style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main); margin-top: 0.2rem; text-transform: uppercase;">
                                {{ $data['session']['service'] ?? 'pppoe' }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Session ID</span>
                            <div id="live-session-id" style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-dim); margin-top: 0.2rem;">
                                {{ $data['session']['session_id'] ?? ($data['session']['id'] ?? 'No Data Available') }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">RADIUS Authenticated</span>
                            <div style="font-size: 0.92rem; color: var(--text-main); margin-top: 0.2rem;">
                                {{ !empty($data['session']['radius']) ? 'Yes (RADIUS)' : 'No (Local RouterOS Secret)' }}
                            </div>
                        </div>
                    </div>
                @else
                    <div class="p-4 text-center text-muted" id="session-offline-box">
                        <div style="font-size: 0.95rem; font-weight: 600; color: var(--text-dim); margin-bottom: 0.25rem;">
                            Subscriber Offline
                        </div>
                        <p style="font-size: 0.82rem; margin-bottom: 0;">
                            No active PPP session found for <code>{{ $username }}</code> on router {{ $router->name }}.<br>
                            The subscriber account is provisioned in secrets but not currently connected.
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <!-- SECTION 4: DYNAMIC INTERFACE TELEMETRY -->
        <div class="reg-card">
            <div class="reg-card-header">
                <div class="reg-card-title-group">
                    <div class="reg-icon-box" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: #fff;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="reg-card-title">Virtual PPP Dynamic Interface</h3>
                        <p class="reg-card-subtitle">RouterOS dynamic virtual interface hardware metrics</p>
                    </div>
                </div>

                <span class="rd-badge {{ (!empty($data['interface']['running'])) ? 'badge-success' : 'badge-neutral' }}" id="interface-state-badge">
                    {{ (!empty($data['interface']['running'])) ? 'Interface Running' : 'No Active Interface' }}
                </span>
            </div>

            <div class="reg-card-body">
                <div class="reg-form-grid-2">
                    <div>
                        <span class="reg-meta-label">Interface Name</span>
                        <div id="iface-name-display" style="font-family: var(--font-mono); font-size: 0.95rem; font-weight: 700; color: var(--cyan-fiber); margin-top: 0.2rem;">
                            {{ $data['interface']['name'] ?? '&lt;pppoe-' . $username . '&gt;' }}
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">Interface Type / Flag</span>
                        <div style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $data['interface']['type'] ?? 'pppoe-in' }}
                            @if(!empty($data['interface']['dynamic']))
                                <span class="rd-badge badge-neutral" style="font-size: 0.65rem;">dynamic</span>
                            @endif
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">Actual MTU</span>
                        <div style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $data['interface']['actual_mtu'] ?? '1492' }}
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">Last Link Up Time</span>
                        <div style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $data['interface']['last_link_up'] ?? 'No Data Available' }}
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">RX Rate (Upload)</span>
                        <div id="telemetry-rx-rate" style="font-family: var(--font-mono); font-size: 0.95rem; font-weight: 700; color: #a78bfa; margin-top: 0.2rem;">
                            0 bps
                        </div>
                    </div>

                    <div>
                        <span class="reg-meta-label">TX Rate (Download)</span>
                        <div id="telemetry-tx-rate" style="font-family: var(--font-mono); font-size: 0.95rem; font-weight: 700; color: var(--cyan-fiber); margin-top: 0.2rem;">
                            0 bps
                        </div>
                    </div>
                </div>

                <!-- Direction Explainer Note -->
                <div class="mt-3 p-2 text-xs" style="background: rgba(0, 0, 0, 0.2); border-left: 2px solid var(--cyan-fiber); border-radius: var(--radius-sm); color: var(--text-dim);">
                    <strong>RouterOS Direction Mapping:</strong> TX = Traffic sent by router to subscriber (Subscriber Download). RX = Traffic received by router from subscriber (Subscriber Upload).
                </div>
            </div>
        </div>

    </div>
</div>

<!-- SECTION 5: ONU / FIBBER & CUSTOMER CPE TECHNICAL DETAILS -->
@include('admin.network.partials.pppoe-fiber-technical-card')

<!-- MODAL: LINK CUSTOMER -->
@if(auth()->user()?->hasPermission('network.manage'))
<div id="linkCustomerModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(4px); z-index:9999; align-items:center; justify-content:center; padding:1rem;">
    <div style="background:var(--bg-surface, #1e293b); border:1px solid var(--border-subtle, rgba(255,255,255,0.1)); border-radius:var(--radius-md, 12px); max-width:520px; width:100%; box-shadow:0 20px 40px rgba(0,0,0,0.6); overflow:hidden;">
        <div style="padding:1.25rem 1.5rem; border-bottom:1px solid var(--border-subtle, rgba(255,255,255,0.1)); display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h4 style="font-size:1.1rem; font-weight:700; color:var(--text-main, #fff); margin:0;">Link PPPoE Secret to Customer</h4>
                <p style="font-size:0.8rem; color:var(--text-dim, #94a3b8); margin:0.2rem 0 0 0;">Bind MikroTik user <code>{{ $username }}</code> to a subscriber profile</p>
            </div>
            <button type="button" onclick="closeLinkCustomerModal()" style="background:transparent; border:none; color:var(--text-dim, #94a3b8); cursor:pointer; font-size:1.3rem;">&times;</button>
        </div>

        <form action="{{ route('admin.network.pppoe.link-customer', ['router' => $router->id, 'username' => rawurlencode($username)]) }}" method="POST">
            @csrf
            <div style="padding:1.5rem;">
                <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom:1.25rem;">
                    Select an existing customer from your directory to link with this MikroTik PPPoE account. This only updates the local database record and does not alter the credentials on RouterOS.
                </p>

                <div class="mb-3">
                    <label class="form-label" style="font-size:0.85rem; font-weight:600; color:var(--text-main);">Choose Customer</label>
                    <select name="customer_id" class="form-select form-select-sm" required style="width:100%;">
                        <option value="">-- Select Customer --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ $c->pppoe_username === $username ? 'selected' : '' }}>
                                {{ $c->full_name }} ({{ $c->customer_code }}) &bull; {{ $c->phone }} {{ $c->package ? '[' . $c->package->name . ']' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="padding:1rem 1.5rem; background:rgba(0,0,0,0.25); border-top:1px solid var(--border-subtle, rgba(255,255,255,0.08)); display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" onclick="closeLinkCustomerModal()" class="rd-btn rd-btn-outline rd-btn-sm">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm">Link Customer</button>
            </div>
        </form>
    </div>
</div>
@endif

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    // Global Modal Controls (available for inline onclick handlers)
    window.openLinkCustomerModal = function () {
        const modal = document.getElementById('linkCustomerModal');
        if (modal) modal.style.display = 'flex';
    };

    window.closeLinkCustomerModal = function () {
        const modal = document.getElementById('linkCustomerModal');
        if (modal) modal.style.display = 'none';
    };

    window.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') window.closeLinkCustomerModal();
    });

    // Real-Time Bandwidth & Dynamic Interface Polling Engine
    (function () {
        const MAX_SAMPLES = 60;
        const pollUrl = "{{ route('admin.network.pppoe.traffic', ['router' => $router->id, 'username' => rawurlencode($username)]) }}";

        const labels = Array(MAX_SAMPLES).fill('');
        const dlData = Array(MAX_SAMPLES).fill(0);
        const ulData = Array(MAX_SAMPLES).fill(0);

        function initChartAndPolling() {
            const canvas = document.getElementById('pppoeLiveChart');
            if (!canvas) return;

            if (typeof Chart === 'undefined') {
                setTimeout(initChartAndPolling, 150);
                return;
            }

            const ctx = canvas.getContext('2d');
            const isLightPppoe = document.documentElement.getAttribute('data-theme') === 'light';

            const pppoeChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Download (Mbps)',
                            data: dlData,
                            borderColor: isLightPppoe ? '#0891b2' : '#06b6d4',
                            backgroundColor: isLightPppoe ? 'rgba(8, 145, 178, 0.12)' : 'rgba(6, 182, 212, 0.12)',
                            borderWidth: 2,
                            pointRadius: 0,
                            tension: 0.35,
                            fill: true,
                        },
                        {
                            label: 'Upload (Mbps)',
                            data: ulData,
                            borderColor: isLightPppoe ? '#7c3aed' : '#a78bfa',
                            backgroundColor: isLightPppoe ? 'rgba(124, 58, 237, 0.08)' : 'rgba(167, 139, 250, 0.08)',
                            borderWidth: 2,
                            pointRadius: 0,
                            tension: 0.35,
                            fill: true,
                        }
                    ]
                },
                options: {
                    animation: false,
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => ctx.dataset.label + ': ' + (ctx.parsed.y !== null ? ctx.parsed.y.toFixed(2) + ' Mbps' : '0 Mbps')
                            }
                        }
                    },
                    scales: {
                        x: { display: false },
                        y: {
                            min: 0,
                            suggestedMax: 2,
                            grid: { color: isLightPppoe ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.05)' },
                            ticks: {
                                color: isLightPppoe ? '#475569' : '#6b7280',
                                font: { size: 10 },
                                callback: function (v) {
                                    if (v >= 1) return v.toFixed(0) + ' Mbps';
                                    if (v > 0) return (v * 1000).toFixed(0) + ' Kbps';
                                    return '0 Mbps';
                                }
                            }
                        }
                    }
                }
            });

            window.addEventListener('theme-changed', function (e) {
                const isLight = e.detail.theme === 'light';
                if (pppoeChart && pppoeChart.options && pppoeChart.options.scales && pppoeChart.options.scales.y) {
                    pppoeChart.options.scales.y.grid.color = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.05)';
                    pppoeChart.options.scales.y.ticks.color = isLight ? '#475569' : '#6b7280';
                    pppoeChart.data.datasets[0].borderColor = isLight ? '#0891b2' : '#06b6d4';
                    pppoeChart.data.datasets[0].backgroundColor = isLight ? 'rgba(8, 145, 178, 0.12)' : 'rgba(6, 182, 212, 0.12)';
                    pppoeChart.data.datasets[1].borderColor = isLight ? '#7c3aed' : '#a78bfa';
                    pppoeChart.data.datasets[1].backgroundColor = isLight ? 'rgba(124, 58, 237, 0.08)' : 'rgba(167, 139, 250, 0.08)';
                    pppoeChart.update('none');
                }
            });

            // DOM References
            const gaugeDlHuman = document.getElementById('gauge-download-human');
            const gaugeUlHuman = document.getElementById('gauge-upload-human');
            const gaugeDlBytes = document.getElementById('gauge-download-bytes');
            const gaugeUlBytes = document.getElementById('gauge-upload-bytes');
            const telemetryRx = document.getElementById('telemetry-rx-rate');
            const telemetryTx = document.getElementById('telemetry-tx-rate');
            const overlay = document.getElementById('chart-offline-overlay');
            const overlayTitle = document.getElementById('overlay-msg-title');
            const overlayDesc = document.getElementById('overlay-msg-desc');
            const pollTime = document.getElementById('traffic-last-time');
            const pollStatusDot = document.getElementById('traffic-poll-dot');
            const pollStatusText = document.getElementById('traffic-poll-text');
            const chartIndicator = document.getElementById('chart-live-indicator');
            const liveBadge = document.getElementById('subscriber-live-badge');
            const liveBadgeDot = document.getElementById('subscriber-live-dot');
            const liveText = document.getElementById('subscriber-live-text');
            const ifaceNameDisplay = document.getElementById('traffic-interface-name');
            const liveSessionUptime = document.getElementById('live-session-uptime');
            const liveSessionIp = document.getElementById('live-session-ip');
            const liveSessionMac = document.getElementById('live-session-mac');

            let pollTimer = null;
            let isPolling = true;

            async function fetchTraffic() {
                if (!isPolling) return;

                try {
                    const response = await fetch(pollUrl, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    const data = await response.json();

                    if (pollTime) {
                        pollTime.textContent = 'Updated ' + (data.timestamp || new Date().toLocaleTimeString());
                    }

                    if (data.status === 'unreachable' || data.status === 'error' || !data.success) {
                        // Telemetry Unavailable (Router offline / API error)
                        if (overlay) overlay.style.display = 'flex';
                        if (overlayTitle) overlayTitle.textContent = 'Live Telemetry Temporarily Unavailable';
                        if (overlayDesc) overlayDesc.textContent = data.message || data.error || 'Unable to communicate with MikroTik RouterOS API. Showing cached records.';

                        if (liveBadge) liveBadge.className = 'rd-badge badge-warning';
                        if (liveBadgeDot) liveBadgeDot.style.background = '#f59e0b';
                        if (liveText) liveText.textContent = 'Unreachable';

                        if (pollStatusDot) pollStatusDot.style.background = '#ef4444';
                        if (pollStatusText) pollStatusText.textContent = 'Telemetry Unavailable';
                        if (chartIndicator) {
                            chartIndicator.style.color = '#f59e0b';
                            chartIndicator.textContent = '• Live telemetry temporarily unavailable';
                        }
                        return;
                    }

                    if (data.is_online) {
                        // Online Active Subscriber State
                        if (overlay) overlay.style.display = 'none';

                        if (liveBadge) liveBadge.className = 'rd-badge badge-success';
                        if (liveBadgeDot) liveBadgeDot.style.background = 'var(--success, #10b981)';
                        if (liveText) liveText.textContent = 'Online';

                        if (pollStatusDot) pollStatusDot.style.background = 'var(--cyan-fiber, #06b6d4)';
                        if (pollStatusText) pollStatusText.textContent = 'Live Active';
                        if (chartIndicator) {
                            chartIndicator.style.color = 'var(--cyan-fiber, #06b6d4)';
                            chartIndicator.textContent = '• Active Live Polling';
                        }

                        // Instantaneous Rate Gauges
                        if (gaugeDlHuman) gaugeDlHuman.textContent = data.download_human || '0 bps';
                        if (gaugeUlHuman) gaugeUlHuman.textContent = data.upload_human || '0 bps';
                        if (telemetryRx) telemetryRx.textContent = data.upload_human || data.rx_rate_human || '0 bps';
                        if (telemetryTx) telemetryTx.textContent = data.download_human || data.tx_rate_human || '0 bps';

                        // Cumulative Volume Counters
                        if (gaugeDlBytes && data.tx_bytes_human) gaugeDlBytes.textContent = data.tx_bytes_human;
                        if (gaugeUlBytes && data.rx_bytes_human) gaugeUlBytes.textContent = data.rx_bytes_human;

                        // Dynamic Interface and Session Parameters
                        if (ifaceNameDisplay && data.interface_name) ifaceNameDisplay.textContent = data.interface_name;
                        if (liveSessionUptime && data.session && data.session.uptime) liveSessionUptime.textContent = data.session.uptime;
                        if (liveSessionIp && data.session && data.session.address) liveSessionIp.textContent = data.session.address;
                        if (liveSessionMac && data.session && data.session.caller_id) liveSessionMac.textContent = data.session.caller_id;

                        // Rolling Chart Sample Injection
                        const dlMbps = parseFloat(((data.download_bps || 0) / 1000000).toFixed(3));
                        const ulMbps = parseFloat(((data.upload_bps || 0) / 1000000).toFixed(3));

                        dlData.shift();
                        dlData.push(dlMbps);
                        ulData.shift();
                        ulData.push(ulMbps);
                        labels.shift();
                        labels.push(data.timestamp || new Date().toLocaleTimeString());

                        const maxRate = Math.max(...dlData, ...ulData);
                        pppoeChart.options.scales.y.suggestedMax = Math.max(1, Math.ceil(maxRate * 1.25));
                        pppoeChart.update('none');

                    } else {
                        // Offline Subscriber State
                        if (overlay) overlay.style.display = 'flex';
                        if (overlayTitle) overlayTitle.textContent = 'Subscriber Offline — No Live Traffic';
                        if (overlayDesc) overlayDesc.textContent = 'No active PPPoE session currently connected on router. Account is provisioned in secrets.';

                        if (liveBadge) liveBadge.className = 'rd-badge badge-neutral';
                        if (liveBadgeDot) liveBadgeDot.style.background = 'var(--text-dim, #6b7280)';
                        if (liveText) liveText.textContent = 'Offline';

                        if (pollStatusDot) pollStatusDot.style.background = '#6b7280';
                        if (pollStatusText) pollStatusText.textContent = 'Subscriber Offline';
                        if (chartIndicator) {
                            chartIndicator.style.color = '#6b7280';
                            chartIndicator.textContent = '• Subscriber Offline';
                        }

                        if (gaugeDlHuman) gaugeDlHuman.textContent = '0 bps';
                        if (gaugeUlHuman) gaugeUlHuman.textContent = '0 bps';
                        if (telemetryRx) telemetryRx.textContent = '0 bps';
                        if (telemetryTx) telemetryTx.textContent = '0 bps';

                        // Still append zero samples to provide a truthful rolling baseline
                        dlData.shift();
                        dlData.push(0);
                        ulData.shift();
                        ulData.push(0);
                        labels.shift();
                        labels.push(data.timestamp || new Date().toLocaleTimeString());
                        pppoeChart.update('none');
                    }

                } catch (err) {
                    if (pollStatusDot) pollStatusDot.style.background = '#ef4444';
                    if (pollStatusText) pollStatusText.textContent = 'Polling Error';
                    if (chartIndicator) {
                        chartIndicator.style.color = '#ef4444';
                        chartIndicator.textContent = '• Telemetry Polling Error';
                    }
                }
            }

            // Execute initial poll immediately on page load
            fetchTraffic();
            pollTimer = setInterval(fetchTraffic, 5000);

            // Pause polling when tab is hidden to prevent unnecessary router API load
            document.addEventListener('visibilitychange', function () {
                if (document.hidden) {
                    isPolling = false;
                } else {
                    isPolling = true;
                    fetchTraffic();
                }
            });

            window.addEventListener('beforeunload', function () {
                isPolling = false;
                if (pollTimer) clearInterval(pollTimer);
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initChartAndPolling);
        } else {
            initChartAndPolling();
        }
    })();
</script>
@endsection
