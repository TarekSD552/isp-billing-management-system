@extends('layouts.app')

@section('title', __('network.title'))

@section('content')
<div class="rt-page-container">

    {{-- ===== 1. PAGE HEADER ===== --}}
    <div class="rt-page-header">
        <div class="rt-header-left">
            <div class="rt-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('network.management') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">{{ __('network.subtitle') }}</p>
            </div>
        </div>
        <div class="rt-header-actions">
            <a href="{{ route('admin.network.monitoring.index') }}" class="rd-btn rd-btn-outline" id="live-monitor-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16" style="color:#22d3ee;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                </svg>
                <span>{{ __('network.monitoring_title') }}</span>
            </a>
            @if(auth()->user()?->hasPermission('network.manage'))
                <a href="{{ route('admin.routers.create') }}" class="rd-btn rd-btn-primary" id="add-router-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>+ {{ __('network.add_router') }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- ===== 2. ROUTER SUMMARY CARDS (3 COLUMNS) ===== --}}
    <div class="rt-stats-grid mb-4">
        {{-- Card 1: CONFIGURED ROUTERS --}}
        <div class="rd-stat-card rt-card-total">
            <div class="stat-header">
                <span class="stat-title">Configured Routers</span>
                <div class="stat-icon-box accent-cyan">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-cyan">{{ $totalCount ?? $routers->total() }}</div>
            <div class="stat-subtext">
                <span class="rt-pulse-dot accent-cyan-dot"></span>
                <span>Total devices registered</span>
            </div>
        </div>

        {{-- Card 2: API ONLINE --}}
        <div class="rd-stat-card rt-card-online">
            <div class="stat-header">
                <span class="stat-title">API Online</span>
                <div class="stat-icon-box accent-emerald">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-emerald">{{ $onlineCount ?? $routers->where('status', 'online')->count() }}</div>
            <div class="stat-subtext">
                <span class="rt-pulse-dot accent-emerald-dot"></span>
                <span>Active responsive sockets</span>
            </div>
        </div>

        {{-- Card 3: OFFLINE / UNREACHABLE --}}
        <div class="rd-stat-card rt-card-offline">
            <div class="stat-header">
                <span class="stat-title">Offline / Unreachable</span>
                <div class="stat-icon-box accent-coral">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-coral">{{ $offlineCount ?? $routers->where('status', '!=', 'online')->count() }}</div>
            <div class="stat-subtext">
                <span class="rt-pulse-dot accent-coral-dot"></span>
                <span>Requires verification or offline</span>
            </div>
        </div>
    </div>

    {{-- ===== 3. PRODUCTION GATEWAYS CARD ===== --}}
    <div class="rd-card mb-4">
        <div class="rd-card-header rt-card-header-flex">
            <div class="rd-card-title">
                <div class="rt-card-icon-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                    </svg>
                </div>
                <div>
                    <span>Production Gateways</span>
                    <span class="rt-card-subtitle">Configured RouterOS devices and connection status</span>
                </div>
            </div>
            <div class="rt-security-badge" title="Credentials protected with AES-256 encryption at rest">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                <span>Passwords encrypted at rest — never exposed to browser</span>
            </div>
        </div>

        @if($routers->isEmpty())
            {{-- ===== 4. POLISHED EMPTY STATE ===== --}}
            <div class="rd-card-body">
                <div class="rt-empty-state">
                    <div class="empty-icon-wrap">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="34" height="34">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                        </svg>
                    </div>
                    <h4 class="empty-title">No MikroTik routers configured</h4>
                    <p class="empty-desc">Add your MikroTik RouterOS gateway (CCR, RB, or x86) using API port 8728 or API-SSL 8729 to enable live monitoring and PPPoE management.</p>
                    @if(auth()->user()?->hasPermission('network.manage'))
                        <a href="{{ route('admin.routers.create') }}" class="rd-btn rd-btn-primary" id="add-first-router-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>+ Add First Router</span>
                        </a>
                    @endif
                </div>
            </div>
        @else
            {{-- ===== 5. WHEN ROUTERS EXIST: RESPONSIVE TABLE ===== --}}
            <div class="rd-card-body p-0">
                <div class="table-responsive rt-table-responsive">
                    <table class="rt-table">
                        <thead>
                            <tr>
                                <th class="col-rt-name">Router Name</th>
                                <th class="col-rt-ip">Host / IP Address</th>
                                <th class="col-rt-port">API Port</th>
                                <th class="col-rt-sec">Security</th>
                                <th class="col-rt-area">Coverage Area</th>
                                <th class="col-rt-status">Connection Status</th>
                                <th class="col-rt-check">Last Check</th>
                                <th class="col-rt-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($routers as $router)
                                <tr class="rt-table-row">
                                    <td class="col-rt-name">
                                        <div class="rt-name-cell">
                                            <span class="rt-pulse-dot {{ $router->isOnline() ? 'accent-emerald-dot' : 'accent-coral-dot' }}"></span>
                                            <div class="rt-name-info">
                                                <a href="{{ route('admin.routers.show', $router) }}" class="rt-name-link" title="{{ $router->name }}">
                                                    {{ $router->name }}
                                                </a>
                                                @if($router->board_name || $router->identity)
                                                    <div class="rt-sub-info" title="{{ $router->identity ?: $router->board_name }}">
                                                        {{ $router->identity ?: $router->board_name }}
                                                    </div>
                                                @elseif($router->description)
                                                    <div class="rt-sub-info" title="{{ $router->description }}">
                                                        {{ Str::limit($router->description, 26) }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="col-rt-ip">
                                        <code class="rt-ip-code">{{ $router->ip_address }}</code>
                                    </td>
                                    <td class="col-rt-port font-mono text-white">
                                        {{ $router->use_ssl ? ($router->api_ssl_port ?: 8729) : ($router->api_port ?: 8728) }}
                                    </td>
                                    <td class="col-rt-sec">
                                        @if($router->use_ssl)
                                            <span class="rd-badge rt-badge-ssl">API-SSL</span>
                                        @else
                                            <span class="rd-badge badge-neutral">Standard API</span>
                                        @endif
                                    </td>
                                    <td class="col-rt-area">
                                        <span class="text-muted">{{ $router->area?->name ?? 'All Areas' }}</span>
                                    </td>
                                    <td class="col-rt-status">
                                        @if($router->status === 'online')
                                            <span class="rd-badge badge-approved">
                                                <span class="rt-pulse-dot accent-emerald-dot" style="width:5px;height:5px;"></span>
                                                <span>Online</span>
                                            </span>
                                        @elseif($router->status === 'offline')
                                            <span class="rd-badge badge-rejected">Offline</span>
                                        @else
                                            <span class="rd-badge badge-pending">{{ ucfirst($router->status ?? 'Not Configured') }}</span>
                                        @endif

                                        @if($router->last_error)
                                            <div class="rt-error-subtext" title="{{ $router->last_error }}">
                                                {{ Str::limit($router->last_error, 24) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="col-rt-check">
                                        <span class="text-dim" style="font-size:0.8rem;">
                                            {{ $router->last_connection_check ? $router->last_connection_check->diffForHumans() : ($router->last_checked_at ? $router->last_checked_at->diffForHumans() : 'Never tested') }}
                                        </span>
                                    </td>
                                    <td class="col-rt-actions">
                                        <div class="rt-actions-wrap">
                                            @if(auth()->user()?->hasPermission('network.manage'))
                                                <form action="{{ route('admin.routers.test', $router) }}" method="POST" class="d-inline" id="test-router-{{ $router->id }}-form">
                                                    @csrf
                                                    <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm rt-btn-test" title="Test Live API Connection">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="12" height="12">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                        </svg>
                                                        <span>Test</span>
                                                    </button>
                                                </form>
                                            @endif

                                            <a href="{{ route('admin.routers.show', $router) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="View Telemetry">View</a>

                                            @if(auth()->user()?->hasPermission('network.manage'))
                                                <a href="{{ route('admin.routers.edit', $router) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Edit Configuration">Edit</a>

                                                <form action="{{ route('admin.routers.destroy', $router) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to remove this router? Customers assigned to this router will need to be reallocated.')" id="delete-router-{{ $router->id }}-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm rt-btn-delete" title="Delete Router">Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($routers->hasPages())
                <div class="rd-card-footer" style="display:flex;justify-content:flex-end;">
                    {{ $routers->links() }}
                </div>
            @endif
        @endif
    </div>

</div>

{{-- ===== SCOPED STYLES ===== --}}
<style>
/* Page Container */
.rt-page-container {
    max-width: 100%;
}

/* Page Header */
.rt-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.rt-header-left {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.rt-header-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(3, 105, 161, 0.35));
    border: 1px solid rgba(6, 182, 212, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #22d3ee;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(6, 182, 212, 0.2);
}

.rt-header-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    flex-wrap: wrap;
}

.rt-header-actions .rd-btn {
    height: 42px;
    padding: 0 1.15rem;
    font-size: 0.88rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* 3-Column Summary Cards Grid */
.rt-stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.25rem;
}

.rt-card-total   { border-color: rgba(6, 182, 212, 0.25) !important; }
.rt-card-online  { border-color: rgba(16, 185, 129, 0.25) !important; }
.rt-card-offline { border-color: rgba(239, 68, 68, 0.25) !important; }

.rt-card-total:hover   { border-color: rgba(6, 182, 212, 0.45) !important; }
.rt-card-online:hover  { border-color: rgba(16, 185, 129, 0.45) !important; }
.rt-card-offline:hover { border-color: rgba(239, 68, 68, 0.45) !important; }

/* Stat Card Details */
.rd-stat-card {
    background: var(--bg-card);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-lg);
    padding: 1.35rem 1.5rem;
    position: relative;
    overflow: hidden;
    transition: var(--transition-base);
}

.rd-stat-card:hover {
    border-color: rgba(255, 255, 255, 0.18);
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.rd-stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
}

.stat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.85rem;
}

.stat-title {
    font-size: 0.78rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-dim);
}

.stat-icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.accent-cyan {
    background: rgba(6, 182, 212, 0.12);
    color: #22d3ee;
    border: 1px solid rgba(6, 182, 212, 0.25);
}

.accent-emerald {
    background: rgba(16, 185, 129, 0.12);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.accent-coral {
    background: rgba(239, 68, 68, 0.12);
    color: #f87171;
    border: 1px solid rgba(239, 68, 68, 0.28);
}

.stat-value {
    font-size: 1.85rem;
    font-weight: 700;
    line-height: 1.15;
    margin-bottom: 0.6rem;
    letter-spacing: -0.02em;
}

.text-cyan    { color: #22d3ee !important; }
.text-emerald { color: #34d399 !important; }
.text-coral   { color: #f87171 !important; }

.stat-subtext {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.78rem;
    color: var(--text-dim);
}

/* Pulsing Status Dots */
.rt-pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}
.accent-cyan-dot    { background: #22d3ee; box-shadow: 0 0 6px rgba(34, 211, 238, 0.6); }
.accent-emerald-dot { background: #34d399; box-shadow: 0 0 6px rgba(52, 211, 153, 0.6); }
.accent-coral-dot   { background: #f87171; box-shadow: 0 0 6px rgba(248, 113, 113, 0.6); }

/* Production Gateways Card Header */
.rt-card-header-flex {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.rt-card-icon-wrap {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(6, 182, 212, 0.12);
    border: 1px solid rgba(6, 182, 212, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #22d3ee;
    flex-shrink: 0;
}

.rt-card-subtitle {
    display: block;
    font-size: 0.74rem;
    font-weight: 400;
    color: var(--text-dim);
    margin-top: 0.15rem;
}

/* Security Badge */
.rt-security-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: rgba(6, 182, 212, 0.08);
    border: 1px solid rgba(6, 182, 212, 0.25);
    border-radius: 9999px;
    padding: 0.35rem 0.8rem;
    color: #22d3ee;
    font-size: 0.75rem;
    font-weight: 500;
}

/* Empty State */
.rt-empty-state {
    padding: 3.5rem 1.5rem;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.empty-icon-wrap {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: rgba(6, 182, 212, 0.08);
    border: 1px solid rgba(6, 182, 212, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #22d3ee;
    margin-bottom: 1rem;
}

.empty-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--text-main);
    margin: 0 0 0.4rem 0;
}

.empty-desc {
    font-size: 0.85rem;
    color: var(--text-muted);
    max-width: 440px;
    line-height: 1.55;
    margin: 0 0 1.5rem 0;
}

/* Table Styling */
.table-responsive.rt-table-responsive {
    width: 100%;
    max-width: 100%;
}

.rt-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.82rem;
    box-sizing: border-box;
}

.rt-table thead th {
    background: rgba(15, 23, 42, 0.75);
    color: var(--text-dim);
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.7rem 0.65rem;
    border-bottom: 1px solid var(--border-subtle);
    white-space: nowrap;
    box-sizing: border-box;
}

.rt-table tbody td {
    padding: 0.7rem 0.65rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
    vertical-align: middle;
    box-sizing: border-box;
}

.rt-table thead th:first-child,
.rt-table tbody td:first-child {
    padding-left: 1.25rem;
}

.rt-table thead th:last-child,
.rt-table tbody td:last-child {
    padding-right: 1.25rem;
}

.rt-table-row:hover td {
    background: rgba(255, 255, 255, 0.025);
}

/* Table Column Widths on Desktop (Sum = 100%) */
.col-rt-name    { width: 18.0%; text-align: left; }
.col-rt-ip      { width: 14.0%; text-align: left; }
.col-rt-port    { width: 8.0%;  text-align: left; }
.col-rt-sec     { width: 11.0%; text-align: left; }
.col-rt-area    { width: 11.0%; text-align: left; }
.col-rt-status  { width: 13.0%; text-align: left; }
.col-rt-check   { width: 11.0%; text-align: left; }
.col-rt-actions { width: 14.0%; text-align: right; }

.rt-name-cell {
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

.rt-name-info {
    overflow: hidden;
}

.rt-name-link {
    font-weight: 700;
    color: var(--primary-light);
    text-decoration: none;
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.rt-name-link:hover {
    color: #fff;
    text-decoration: underline;
}

.rt-sub-info {
    font-size: 0.74rem;
    color: var(--text-dim);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-top: 0.1rem;
}

.rt-ip-code {
    font-family: var(--font-mono);
    font-size: 0.8rem;
    background: rgba(99, 102, 241, 0.1);
    color: #a5b4fc;
    padding: 0.2rem 0.5rem;
    border-radius: 5px;
    border: 1px solid rgba(99, 102, 241, 0.25);
}

.rt-badge-ssl {
    background: rgba(6, 182, 212, 0.12);
    border: 1px solid rgba(6, 182, 212, 0.35);
    color: #22d3ee;
}

.rt-error-subtext {
    font-size: 0.72rem;
    color: #f87171;
    margin-top: 0.25rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.rt-actions-wrap {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 0.4rem;
}

.rt-btn-test {
    background: rgba(6, 182, 212, 0.08) !important;
    color: #22d3ee !important;
    border-color: rgba(6, 182, 212, 0.3) !important;
}

.rt-btn-test:hover {
    background: rgba(6, 182, 212, 0.18) !important;
    border-color: rgba(6, 182, 212, 0.5) !important;
}

.rt-btn-delete {
    background: rgba(239, 68, 68, 0.08) !important;
    color: #f87171 !important;
    border-color: rgba(239, 68, 68, 0.25) !important;
}

.rt-btn-delete:hover {
    background: rgba(239, 68, 68, 0.18) !important;
    border-color: rgba(239, 68, 68, 0.5) !important;
}

/* =================================================
   RESPONSIVE QUERIES
   ================================================= */
@media (min-width: 1025px) {
    .table-responsive.rt-table-responsive {
        overflow-x: hidden !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    .rt-table {
        table-layout: fixed !important;
        width: 100% !important;
        max-width: 100% !important;
    }
}

@media (max-width: 1024px) {
    .table-responsive.rt-table-responsive {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }

    .rt-table {
        table-layout: auto !important;
        width: 100% !important;
        min-width: 860px !important;
    }

    .col-rt-name,
    .col-rt-ip,
    .col-rt-port,
    .col-rt-sec,
    .col-rt-area,
    .col-rt-status,
    .col-rt-check,
    .col-rt-actions {
        width: auto !important;
    }
}

@media (max-width: 900px) {
    .rt-stats-grid {
        grid-template-columns: 1fr;
    }

    .rt-card-header-flex {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 600px) {
    .rt-page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .rt-header-actions {
        width: 100%;
    }

    .rt-header-actions .rd-btn {
        flex: 1;
        justify-content: center;
    }
}
</style>
@endsection
