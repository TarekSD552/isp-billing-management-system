@extends('layouts.app')

@section('title', __('network.monitoring_title'))

@section('content')
<div class="mon-page-container">

    {{-- ===== 1. PAGE HEADER ===== --}}
    <div class="mon-page-header">
        <div class="mon-header-left">
            <div class="mon-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('network.monitoring_title') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">{{ __('network.monitoring_subtitle') }}</p>
            </div>
        </div>

        <div class="mon-header-actions">
            @if($summary['has_routers'] && $routers->count() > 1)
                <div class="mon-router-select-wrap">
                    <select id="headerRouterSelect" class="mon-select" onchange="window.location.href='{{ route('admin.network.monitoring.index') }}?router_id=' + this.value">
                        @foreach($routers as $r)
                            <option value="{{ $r->id }}" {{ $selectedRouter?->id === $r->id ? 'selected' : '' }}>
                                {{ $r->name }} ({{ $r->isOnline() ? __('common.online') : __('common.offline') }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <button type="button" class="rd-btn rd-btn-outline" onclick="window.location.reload()" title="{{ __('network.refresh_telemetry') }}">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>{{ __('common.refresh') }}</span>
            </button>

            <a href="{{ route('admin.routers.index') }}" class="rd-btn rd-btn-outline" id="manage-routers-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16" style="color:#22d3ee;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                </svg>
                <span>{{ __('network.title') }}</span>
            </a>

            <a href="{{ route('admin.network.pppoe.index') }}" class="rd-btn rd-btn-outline" id="pppoe-btn">
                <span>PPPoE</span>
            </a>

            <a href="{{ route('admin.network.hotspot.index') }}" class="rd-btn rd-btn-outline" id="hotspot-btn">
                <span>{{ __('network.hotspot_title') }}</span>
            </a>
        </div>
    </div>

    {{-- ===== 2. CONNECTION STATUS PANEL ===== --}}
    <div class="rd-card mb-4 mon-connection-card">
        <div class="mon-conn-inner">
            <div class="mon-conn-left">
                <div class="mon-conn-icon-box {{ !$summary['has_routers'] ? 'conn-unconfigured' : ($selectedRouter?->isOnline() ? 'conn-online' : 'conn-offline') }}">
                    @if(!$summary['has_routers'])
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                    @elseif($selectedRouter?->isOnline())
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    @endif
                </div>

                <div>
                    <div class="mon-conn-title-row">
                        <span class="mon-conn-label">Active Gateway:</span>
                        <span class="mon-conn-name text-white font-semibold">{{ $selectedRouter?->name ?? 'No Router Configured' }}</span>
                        @if($selectedRouter)
                            <code class="rt-ip-code">{{ $selectedRouter->ip_address }}</code>
                        @endif
                    </div>
                    <div class="mon-conn-meta">
                        @if(!$summary['has_routers'])
                            <span class="text-amber">No MikroTik routers configured.</span>
                        @elseif($selectedRouter?->isOnline())
                            <span class="text-emerald">&bull; Responsive API socket connection active</span>
                            @if($selectedRouter->ros_version)
                                <span class="text-muted">| RouterOS {{ $selectedRouter->ros_version }}</span>
                            @endif
                            @if($selectedRouter->board_name)
                                <span class="text-muted">| {{ $selectedRouter->board_name }}</span>
                            @endif
                            @if($selectedRouter->last_checked_at)
                                <span class="text-dim">| Last checked: {{ $selectedRouter->last_checked_at->diffForHumans() }}</span>
                            @endif
                        @else
                            <span class="text-coral">&bull; Router Not Connected: {{ $selectedRouter?->last_error ?: 'Connection failed' }}</span>
                            @if($selectedRouter?->last_connection_check)
                                <span class="text-dim">| Last checked: {{ $selectedRouter->last_connection_check->diffForHumans() }}</span>
                            @endif
                        @endif
                    </div>
                </div>
            </div>

            <div class="mon-conn-right">
                @if(!$summary['has_routers'])
                    <span class="rd-badge badge-pending">MikroTik Not Configured</span>
                @elseif($selectedRouter?->isOnline())
                    <span class="rd-badge badge-approved">
                        <span class="mon-pulse-dot accent-emerald-dot"></span>
                        <span>Connected</span>
                    </span>
                    <span class="rd-badge {{ $selectedRouter->use_ssl ? 'rt-badge-ssl' : 'badge-neutral' }}">
                        {{ $selectedRouter->use_ssl ? 'API-SSL (Port ' . ($selectedRouter->api_ssl_port ?: 8729) . ')' : 'Standard API (Port ' . ($selectedRouter->api_port ?: 8728) . ')' }}
                    </span>
                @else
                    <span class="rd-badge badge-rejected">Router Not Connected</span>
                @endif
            </div>
        </div>
    </div>

    @if(!$summary['has_routers'])
        {{-- ===== PRIMARY NOT-CONFIGURED EMPTY STATE ===== --}}
        <div class="rd-card mb-4">
            <div class="rd-card-body">
                <div class="mon-empty-state">
                    <div class="mon-empty-icon-wrap">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="36" height="36">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                        </svg>
                    </div>
                    <h3 class="mon-empty-title">MikroTik Router Not Configured</h3>
                    <p class="mon-empty-desc">Connect a MikroTik RouterOS gateway to enable live subscriber sessions, bandwidth monitoring, router health, PPPoE, and Hotspot statistics.</p>
                    @if(auth()->user()?->hasPermission('network.manage'))
                    <a href="{{ route('admin.routers.create') }}" class="rd-btn rd-btn-primary" id="configure-router-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Configure MikroTik Router</span>
                    </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ===== 3. PRIMARY LIVE METRIC CARDS (6 CARDS) ===== --}}
    <div class="mon-metrics-grid mb-4">
        {{-- Card 1: Online Users --}}
        <div class="rd-stat-card mon-card-online">
            <div class="stat-header">
                <span class="stat-title">Online Users</span>
                <div class="stat-icon-box accent-emerald">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                </div>
            </div>
            @if(!$summary['has_routers'])
                <div class="stat-value font-mono text-amber">Not Configured</div>
                <div class="stat-subtext">MikroTik gateway required</div>
            @elseif($summary['online_routers'] > 0)
                <div class="stat-value font-mono text-emerald">{{ $summary['total_online'] }}</div>
                <div class="stat-subtext">
                    <span class="mon-pulse-dot accent-emerald-dot"></span>
                    <span>Combined live subscriber sessions</span>
                </div>
            @else
                <div class="stat-value font-mono text-coral" style="font-size:1.35rem;">Router Unreachable</div>
                <div class="stat-subtext text-coral">No Data Available</div>
            @endif
        </div>

        {{-- Card 2: Active PPPoE --}}
        <div class="rd-stat-card mon-card-pppoe">
            <div class="stat-header">
                <span class="stat-title">Active PPPoE</span>
                <div class="stat-icon-box accent-purple">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
            </div>
            @if(!$summary['has_routers'])
                <div class="stat-value font-mono text-amber">Not Configured</div>
                <div class="stat-subtext">PPPoE tunnel leases</div>
            @elseif($summary['online_routers'] > 0)
                <div class="stat-value font-mono text-indigo">{{ $summary['active_pppoe'] }}</div>
                <div class="stat-subtext">
                    <span class="mon-pulse-dot accent-purple-dot"></span>
                    <span>Active tunnel leases</span>
                </div>
            @else
                <div class="stat-value font-mono text-coral" style="font-size:1.35rem;">Router Unreachable</div>
                <div class="stat-subtext text-coral">No Data Available</div>
            @endif
        </div>

        {{-- Card 3: Active Hotspot --}}
        <div class="rd-stat-card mon-card-hotspot">
            <div class="stat-header">
                <span class="stat-title">Active Hotspot</span>
                <div class="stat-icon-box accent-cyan">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                    </svg>
                </div>
            </div>
            @if(!$summary['has_routers'])
                <div class="stat-value font-mono text-amber">Not Configured</div>
                <div class="stat-subtext">Captive portal sessions</div>
            @elseif($summary['online_routers'] > 0)
                <div class="stat-value font-mono text-cyan">{{ $summary['active_hotspot'] }}</div>
                <div class="stat-subtext">
                    <span class="mon-pulse-dot accent-cyan-dot"></span>
                    <span>Captive portal authenticated</span>
                </div>
            @else
                <div class="stat-value font-mono text-coral" style="font-size:1.35rem;">Router Unreachable</div>
                <div class="stat-subtext text-coral">No Data Available</div>
            @endif
        </div>

        {{-- Card 4: Download Traffic --}}
        <div class="rd-stat-card mon-card-rx">
            <div class="stat-header">
                <span class="stat-title">Download Traffic</span>
                <div class="stat-icon-box accent-blue">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" />
                    </svg>
                </div>
            </div>
            @if(!$summary['has_routers'])
                <div class="stat-value font-mono text-amber">Not Configured</div>
                <div class="stat-subtext">Current inbound traffic rate</div>
            @elseif($selectedRouter?->isOnline())
                <div class="stat-value font-mono text-blue" id="kpiRxRate">0.00 Mbps</div>
                <div class="stat-subtext">
                    <span class="mon-pulse-dot accent-blue-dot"></span>
                    <span>Current inbound interface rate</span>
                </div>
            @else
                <div class="stat-value font-mono text-coral" style="font-size:1.35rem;">No Data Available</div>
                <div class="stat-subtext text-coral">Router Unreachable</div>
            @endif
        </div>

        {{-- Card 5: Upload Traffic --}}
        <div class="rd-stat-card mon-card-tx">
            <div class="stat-header">
                <span class="stat-title">Upload Traffic</span>
                <div class="stat-icon-box accent-purple">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                    </svg>
                </div>
            </div>
            @if(!$summary['has_routers'])
                <div class="stat-value font-mono text-amber">Not Configured</div>
                <div class="stat-subtext">Current outbound traffic rate</div>
            @elseif($selectedRouter?->isOnline())
                <div class="stat-value font-mono text-indigo" id="kpiTxRate">0.00 Mbps</div>
                <div class="stat-subtext">
                    <span class="mon-pulse-dot accent-purple-dot"></span>
                    <span>Current outbound interface rate</span>
                </div>
            @else
                <div class="stat-value font-mono text-coral" style="font-size:1.35rem;">No Data Available</div>
                <div class="stat-subtext text-coral">Router Unreachable</div>
            @endif
        </div>

        {{-- Card 6: Router Uptime --}}
        <div class="rd-stat-card mon-card-uptime">
            <div class="stat-header">
                <span class="stat-title">Router Uptime</span>
                <div class="stat-icon-box accent-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            @if(!$summary['has_routers'])
                <div class="stat-value font-mono text-amber">Not Configured</div>
                <div class="stat-subtext">System availability duration</div>
            @elseif($selectedRouter?->isOnline())
                <div class="stat-value font-mono text-amber" style="font-size:1.45rem;">
                    {{ $selectedRouter->uptime ?: 'Online' }}
                </div>
                <div class="stat-subtext">
                    <span class="mon-pulse-dot accent-amber-dot"></span>
                    <span>Continuous operational time</span>
                </div>
            @else
                <div class="stat-value font-mono text-coral" style="font-size:1.35rem;">Unreachable</div>
                <div class="stat-subtext text-coral">Router Unreachable</div>
            @endif
        </div>
    </div>

    {{-- ===== 4. ROUTER HEALTH & REAL-TIME BANDWIDTH TRAFFIC ===== --}}
    @if($summary['has_routers'])
        <div class="mon-two-col-grid mb-4">
            {{-- REAL-TIME BANDWIDTH TRAFFIC CARD --}}
            <div class="rd-card">
                <div class="rd-card-header mon-card-header-flex">
                    <div class="rd-card-title">
                        <div class="mon-card-icon-wrap" style="color:#06b6d4;background:rgba(6,182,212,0.12);border:1px solid rgba(6,182,212,0.25);">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div>
                            <span>Real-Time Bandwidth Traffic</span>
                            <span class="mon-card-subtitle">Direct RouterOS interface telemetry</span>
                        </div>
                    </div>

                    <div class="mon-traffic-controls">
                        @if($selectedRouter?->isOnline())
                            <div class="d-flex align-items-center gap-2">
                                <span class="mon-pulse-dot accent-emerald-dot" id="pollPulse"></span>
                                <select id="pollInterval" class="mon-select mon-select-sm">
                                    <option value="3000">Poll 3s</option>
                                    <option value="5000" selected>Poll 5s</option>
                                    <option value="10000">Poll 10s</option>
                                    <option value="0">Stop Polling</option>
                                </select>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="rd-card-body">
                    {{-- Router & Interface Selection --}}
                    <div class="mon-filter-row mb-3">
                        <div class="mon-filter-field">
                            <label class="rd-label" for="monitorRouter">Selected Router</label>
                            <select id="monitorRouter" class="mon-select" onchange="window.location.href='{{ route('admin.network.monitoring.index') }}?router_id=' + this.value">
                                @foreach($routers as $r)
                                    <option value="{{ $r->id }}" {{ $selectedRouter?->id === $r->id ? 'selected' : '' }}>
                                        {{ $r->name }} ({{ $r->isOnline() ? 'Online' : 'Offline' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mon-filter-field">
                            <label class="rd-label" for="monitorInterface">Monitored Interface</label>
                            <select id="monitorInterface" class="mon-select">
                                @if(empty($interfaces))
                                    <option value="ether1">ether1 (Default)</option>
                                @else
                                    @foreach($interfaces as $iface)
                                        <option value="{{ $iface['name'] }}">{{ $iface['name'] }} ({{ $iface['type'] }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    @if(!$selectedRouter || !$selectedRouter->isOnline())
                        <div class="mon-empty-mini">
                            <p class="text-coral fw-bold mb-1">Router Not Connected</p>
                            <p class="text-muted text-sm mb-0">No live interface telemetry available until the router establishes an API socket connection.</p>
                        </div>
                    @else
                        {{-- Live Rate Gauges --}}
                        <div class="mon-rate-gauges my-3">
                            <div class="mon-gauge-box gauge-rx">
                                <span class="gauge-label">Download (RX Rate)</span>
                                <div class="gauge-val font-mono text-emerald" id="liveRxRate">0.00 Mbps</div>
                                <span class="gauge-sub font-mono text-dim" id="liveRxBytes">0 bps</span>
                            </div>
                            <div class="mon-gauge-box gauge-tx">
                                <span class="gauge-label">Upload (TX Rate)</span>
                                <div class="gauge-val font-mono text-blue" id="liveTxRate">0.00 Mbps</div>
                                <span class="gauge-sub font-mono text-dim" id="liveTxBytes">0 bps</span>
                            </div>
                        </div>

                        <div class="text-xs text-muted text-center mt-2" id="pollStatus">
                            Connected to RouterOS API &bull; Polling live traffic...
                        </div>
                    @endif
                </div>
            </div>

            {{-- ROUTER HEALTH & HISTORICAL BANDWIDTH CARD --}}
            <div class="rd-card">
                <div class="rd-card-header mon-card-header-flex">
                    <div class="rd-card-title">
                        <div class="mon-card-icon-wrap" style="color:#a855f7;background:rgba(168,85,247,0.12);border:1px solid rgba(168,85,247,0.25);">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                        <div>
                            <span>Bandwidth History &amp; Health</span>
                            <span class="mon-card-subtitle">Recorded snapshots and hardware telemetry</span>
                        </div>
                    </div>

                    <div>
                        <select id="graphRange" class="mon-select mon-select-sm" onchange="loadGraphData()">
                            <option value="hour">Last Hour</option>
                            <option value="today" selected>Today</option>
                            <option value="24h">Last 24 Hours</option>
                            <option value="7d">Last 7 Days</option>
                        </select>
                    </div>
                </div>

                <div class="rd-card-body d-flex flex-column justify-content-between">
                    {{-- Historical Traffic Chart --}}
                    <div id="graphContainer" class="mon-graph-container">
                        <canvas id="trafficChart" height="160"></canvas>
                        <div id="noGraphDataNotice" class="mon-empty-mini d-none">
                            <p class="text-white fw-semibold mb-1">No live traffic data available.</p>
                            <p class="text-muted text-xs mb-0">Recorded traffic snapshots from scheduled collectors will visualize here.</p>
                        </div>
                    </div>

                    {{-- Hardware Health Telemetry --}}
                    @if($selectedRouter && $selectedRouter->isOnline())
                        <div class="mon-health-stats mt-3 pt-3 border-top">
                            <div class="health-item">
                                <span class="health-label">CPU Load</span>
                                <span class="health-val font-mono">{{ $selectedRouter->cpu_load !== null ? $selectedRouter->cpu_load . '%' : 'N/A' }}</span>
                            </div>
                            <div class="health-item">
                                <span class="health-label">Board</span>
                                <span class="health-val text-white">{{ $selectedRouter->board_name ?: 'N/A' }}</span>
                            </div>
                            <div class="health-item">
                                <span class="health-label">RouterOS</span>
                                <span class="health-val text-cyan">{{ $selectedRouter->ros_version ?: 'N/A' }}</span>
                            </div>
                            <div class="health-item">
                                <span class="health-label">Uptime</span>
                                <span class="health-val font-mono text-amber">{{ $selectedRouter->uptime ?: 'N/A' }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ===== 6. NETWORK INTERFACES TABLE (IF AVAILABLE) ===== --}}
        @if(!empty($interfaces))
            <div class="rd-card mb-4">
                <div class="rd-card-header">
                    <div class="rd-card-title">
                        <div class="mon-card-icon-wrap" style="color:#22d3ee;background:rgba(6,182,212,0.12);border:1px solid rgba(6,182,212,0.25);">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <span>Network Interfaces ({{ count($interfaces) }})</span>
                    </div>
                </div>

                <div class="rd-card-body p-0">
                    <div class="table-responsive mon-table-responsive">
                        <table class="mon-table">
                            <thead>
                                <tr>
                                    <th style="width:25%;">Interface Name</th>
                                    <th style="width:15%;">Type</th>
                                    <th style="width:15%;">Status</th>
                                    <th style="width:20%;text-align:right;">RX Volume</th>
                                    <th style="width:20%;text-align:right;">TX Volume</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($interfaces as $iface)
                                    <tr class="mon-table-row">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="mon-pulse-dot {{ $iface['running'] ? 'accent-emerald-dot' : 'accent-coral-dot' }}"></span>
                                                <strong class="font-mono text-white">{{ $iface['name'] }}</strong>
                                                @if(!empty($iface['comment']))
                                                    <span class="text-dim text-xs">({{ $iface['comment'] }})</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span class="rd-badge badge-neutral text-xs">{{ $iface['type'] }}</span>
                                        </td>
                                        <td>
                                            @if($iface['running'])
                                                <span class="rd-badge badge-approved text-xs">Running</span>
                                            @elseif($iface['disabled'])
                                                <span class="rd-badge badge-neutral text-xs">Disabled</span>
                                            @else
                                                <span class="rd-badge badge-rejected text-xs">Down</span>
                                            @endif
                                        </td>
                                        <td class="font-mono text-emerald" style="text-align:right;">
                                            {{ round(($iface['rx_byte'] ?? 0) / 1048576, 1) }} MB
                                        </td>
                                        <td class="font-mono text-blue" style="text-align:right;">
                                            {{ round(($iface['tx_byte'] ?? 0) / 1048576, 1) }} MB
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- ===== 7. ACTIVE SUBSCRIBER SESSIONS ===== --}}
    <div class="rd-card mb-4">
        <div class="rd-card-header mon-card-header-flex">
            <div class="rd-card-title">
                <div class="mon-card-icon-wrap" style="color:#6366f1;background:rgba(99,102,241,0.12);border:1px solid rgba(99,102,241,0.25);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <div>
                    <span>Active Subscriber Sessions ({{ count($filteredSessions) }})</span>
                    <span class="mon-card-subtitle">Current PPPoE and Hotspot sessions reported by RouterOS gateways</span>
                </div>
            </div>

            {{-- 8. SESSION SEARCH / FILTER --}}
            <div class="mon-session-filters">
                <form action="{{ route('admin.network.monitoring.index') }}" method="GET" class="mon-session-form">
                    <input type="hidden" name="router_id" value="{{ $selectedRouter?->id }}">
                    
                    <div class="mon-search-wrap">
                        <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <input type="text" name="search" class="mon-input" placeholder="Search user..." value="{{ $sessionSearch }}">
                    </div>

                    <select name="type" class="mon-select mon-select-sm" onchange="this.form.submit()">
                        <option value="">All Types</option>
                        <option value="pppoe" {{ $sessionTypeFilter === 'pppoe' ? 'selected' : '' }}>PPPoE</option>
                        <option value="hotspot" {{ $sessionTypeFilter === 'hotspot' ? 'selected' : '' }}>Hotspot</option>
                    </select>

                    <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm">Filter</button>

                    @if($sessionSearch || $sessionTypeFilter)
                        <a href="{{ route('admin.network.monitoring.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn rd-btn-outline rd-btn-sm mon-btn-clear" title="Clear Filters">Clear</a>
                    @endif
                </form>
            </div>
        </div>

        @if(empty($filteredSessions))
            <div class="rd-card-body">
                <div class="mon-empty-state">
                    <div class="mon-empty-icon-wrap" style="width:52px;height:52px;margin-bottom:0.75rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="28" height="28">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    @if(!$summary['has_routers'])
                        <h4 class="mon-empty-title">No Active Subscriber Sessions</h4>
                        <p class="mon-empty-desc">MikroTik router is not configured. Connect a gateway to view live sessions.</p>
                    @elseif($summary['online_routers'] === 0)
                        <h4 class="mon-empty-title text-coral">Router Unreachable</h4>
                        <p class="mon-empty-desc">No active sessions can be displayed while MikroTik routers are offline.</p>
                    @else
                        <h4 class="mon-empty-title">No Active Subscriber Sessions</h4>
                        <p class="mon-empty-desc">No active PPPoE or Hotspot sessions currently match your filter criteria.</p>
                    @endif
                </div>
            </div>
        @else
            <div class="rd-card-body p-0">
                <div class="table-responsive mon-table-responsive">
                    <table class="mon-table mon-sessions-table">
                        <thead>
                            <tr>
                                <th class="col-ses-user">Username</th>
                                <th class="col-ses-type">Service Type</th>
                                <th class="col-ses-router">Router</th>
                                <th class="col-ses-ip">IP Address</th>
                                <th class="col-ses-mac">MAC / Caller ID</th>
                                <th class="col-ses-time">Session Uptime</th>
                                <th class="col-ses-action">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($filteredSessions as $session)
                                <tr class="mon-table-row">
                                    <td class="col-ses-user">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="mon-pulse-dot accent-emerald-dot"></span>
                                            <strong class="font-mono text-white text-sm">{{ $session['name'] ?? ($session['user'] ?? '—') }}</strong>
                                        </div>
                                    </td>
                                    <td class="col-ses-type">
                                        @if(($session['type'] ?? '') === 'pppoe')
                                            <span class="rd-badge badge-primary text-xs">PPPoE</span>
                                        @else
                                            <span class="rd-badge rt-badge-ssl text-xs">Hotspot</span>
                                        @endif
                                    </td>
                                    <td class="col-ses-router">
                                        <span class="text-sm text-muted">{{ $session['router_name'] ?? 'Gateway' }}</span>
                                    </td>
                                    <td class="col-ses-ip">
                                        <code class="rt-ip-code">{{ $session['address'] ?? '—' }}</code>
                                    </td>
                                    <td class="col-ses-mac">
                                        <span class="font-mono text-xs text-dim">{{ $session['caller-id'] ?? ($session['mac-address'] ?? '—') }}</span>
                                    </td>
                                    <td class="col-ses-time">
                                        <span class="text-xs text-dim font-mono">{{ $session['uptime'] ?? '—' }}</span>
                                    </td>
                                    <td class="col-ses-action">
                                        @if(auth()->user()?->hasPermission('network.manage'))
                                        <form action="{{ route('admin.network.monitoring.disconnect') }}" method="POST" class="d-inline" onsubmit="return confirm('Disconnect live session for {{ $session['name'] ?? ($session['user'] ?? '') }}?')">
                                            @csrf
                                            <input type="hidden" name="router_id" value="{{ $session['router_id'] }}">
                                            <input type="hidden" name="username" value="{{ $session['name'] ?? ($session['user'] ?? '') }}">
                                            <input type="hidden" name="type" value="{{ $session['type'] }}">
                                            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm mon-btn-disconnect" title="Terminate Session">
                                                Disconnect
                                            </button>
                                        </form>
                                        @else
                                        <span class="text-xs text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

</div>

{{-- ===== SCOPED STYLES ===== --}}
<style>
/* Page Container */
.mon-page-container {
    max-width: 100%;
}

/* Page Header */
.mon-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.mon-header-left {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.mon-header-icon-box {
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

.mon-header-actions {
    display: flex;
    gap: 0.65rem;
    align-items: center;
    flex-wrap: wrap;
}

.mon-header-actions .rd-btn {
    height: 40px;
    padding: 0 1rem;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
}

/* Connection Status Card */
.mon-connection-card {
    border-color: rgba(6, 182, 212, 0.25) !important;
}

.mon-conn-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.1rem 1.5rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.mon-conn-left {
    display: flex;
    align-items: center;
    gap: 0.9rem;
}

.mon-conn-icon-box {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.conn-online {
    background: rgba(16, 185, 129, 0.12);
    border: 1px solid rgba(16, 185, 129, 0.3);
    color: #34d399;
}

.conn-offline {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #f87171;
}

.conn-unconfigured {
    background: rgba(245, 158, 11, 0.12);
    border: 1px solid rgba(245, 158, 11, 0.3);
    color: #fbbf24;
}

.mon-conn-title-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.mon-conn-label {
    font-size: 0.78rem;
    color: var(--text-dim);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    font-weight: 600;
}

.mon-conn-name {
    font-size: 1rem;
}

.mon-conn-meta {
    font-size: 0.78rem;
    color: var(--text-dim);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}

.mon-conn-right {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

/* Metric Cards Grid */
.mon-metrics-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.25rem;
}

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

.mon-card-online  { border-color: rgba(16, 185, 129, 0.25) !important; }
.mon-card-pppoe   { border-color: rgba(99, 102, 241, 0.25) !important; }
.mon-card-hotspot { border-color: rgba(6, 182, 212, 0.25) !important; }
.mon-card-rx      { border-color: rgba(59, 130, 246, 0.25) !important; }
.mon-card-tx      { border-color: rgba(168, 85, 247, 0.25) !important; }
.mon-card-uptime  { border-color: rgba(245, 158, 11, 0.25) !important; }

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

.accent-emerald {
    background: rgba(16, 185, 129, 0.12);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.accent-purple {
    background: rgba(99, 102, 241, 0.12);
    color: #818cf8;
    border: 1px solid rgba(99, 102, 241, 0.25);
}

.accent-cyan {
    background: rgba(6, 182, 212, 0.12);
    color: #22d3ee;
    border: 1px solid rgba(6, 182, 212, 0.25);
}

.accent-blue {
    background: rgba(59, 130, 246, 0.12);
    color: #60a5fa;
    border: 1px solid rgba(59, 130, 246, 0.25);
}

.accent-amber {
    background: rgba(245, 158, 11, 0.12);
    color: #fbbf24;
    border: 1px solid rgba(245, 158, 11, 0.28);
}

.stat-value {
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1.15;
    margin-bottom: 0.6rem;
    letter-spacing: -0.02em;
}

.stat-subtext {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.78rem;
    color: var(--text-dim);
}

/* Pulsing Status Dots */
.mon-pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}
.accent-emerald-dot { background: #34d399; box-shadow: 0 0 6px rgba(52, 211, 153, 0.6); }
.accent-purple-dot  { background: #818cf8; box-shadow: 0 0 6px rgba(129, 140, 248, 0.6); }
.accent-cyan-dot    { background: #22d3ee; box-shadow: 0 0 6px rgba(34, 211, 238, 0.6); }
.accent-blue-dot    { background: #60a5fa; box-shadow: 0 0 6px rgba(96, 165, 250, 0.6); }
.accent-amber-dot   { background: #fbbf24; box-shadow: 0 0 6px rgba(251, 191, 36, 0.6); }
.accent-coral-dot   { background: #f87171; box-shadow: 0 0 6px rgba(248, 113, 113, 0.6); }

/* Two Column Grid */
.mon-two-col-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.25rem;
}

.mon-card-header-flex {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.mon-card-icon-wrap {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.mon-card-subtitle {
    display: block;
    font-size: 0.74rem;
    font-weight: 400;
    color: var(--text-dim);
    margin-top: 0.15rem;
}

/* Controls & Selects */
.mon-select {
    background: #0f172a;
    border: 1px solid var(--border-subtle);
    border-radius: 6px;
    color: var(--text-main);
    padding: 0.4rem 0.75rem;
    font-size: 0.82rem;
    outline: none;
}

.mon-select-sm {
    padding: 0.28rem 0.55rem;
    font-size: 0.76rem;
}

.mon-select:focus {
    border-color: var(--primary-light);
}

.mon-filter-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}

.mon-filter-field label {
    font-size: 0.72rem;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--text-dim);
    margin-bottom: 0.35rem;
    display: block;
}

.mon-filter-field select {
    width: 100%;
}

/* Rate Gauges */
.mon-rate-gauges {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}

.mon-gauge-box {
    padding: 0.9rem;
    border-radius: 8px;
    text-align: center;
    background: rgba(15, 23, 42, 0.4);
    border: 1px solid var(--border-subtle);
}

.gauge-rx {
    border-color: rgba(16, 185, 129, 0.25);
    background: rgba(16, 185, 129, 0.03);
}

.gauge-tx {
    border-color: rgba(59, 130, 246, 0.25);
    background: rgba(59, 130, 246, 0.03);
}

.gauge-label {
    font-size: 0.72rem;
    text-transform: uppercase;
    font-weight: 600;
    color: var(--text-dim);
    display: block;
    margin-bottom: 0.35rem;
}

.gauge-val {
    font-size: 1.55rem;
    font-weight: 700;
    line-height: 1.1;
    margin-bottom: 0.25rem;
}

.gauge-sub {
    font-size: 0.72rem;
    display: block;
}

/* Graph Container */
.mon-graph-container {
    min-height: 160px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

.mon-graph-container canvas {
    width: 100%;
    height: 160px;
}

/* Health Stats */
.mon-health-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0.5rem;
    text-align: center;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.health-label {
    font-size: 0.7rem;
    text-transform: uppercase;
    color: var(--text-dim);
    font-weight: 600;
    display: block;
    margin-bottom: 0.2rem;
}

.health-val {
    font-size: 0.85rem;
    font-weight: 700;
}

/* Empty States */
.mon-empty-state {
    padding: 3.5rem 1.5rem;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.mon-empty-icon-wrap {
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

.mon-empty-title {
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--text-main);
    margin: 0 0 0.4rem 0;
}

.mon-empty-desc {
    font-size: 0.85rem;
    color: var(--text-muted);
    max-width: 440px;
    line-height: 1.55;
    margin: 0 0 1.5rem 0;
}

.mon-empty-mini {
    text-align: center;
    padding: 2rem 1rem;
    color: var(--text-muted);
}

/* Session Search & Filter */
.mon-session-filters {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.mon-session-form {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}

.mon-search-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.mon-search-wrap .search-icon {
    position: absolute;
    left: 0.65rem;
    color: var(--text-dim);
    pointer-events: none;
}

.mon-input {
    background: #0f172a;
    border: 1px solid var(--border-subtle);
    border-radius: 6px;
    color: var(--text-main);
    padding: 0.35rem 0.65rem 0.35rem 1.85rem;
    font-size: 0.82rem;
    outline: none;
    width: 150px;
}

.mon-input:focus {
    border-color: var(--primary-light);
}

.mon-btn-clear {
    background: rgba(239, 68, 68, 0.08) !important;
    color: #f87171 !important;
    border-color: rgba(239, 68, 68, 0.25) !important;
}

.mon-btn-clear:hover {
    background: rgba(239, 68, 68, 0.18) !important;
    border-color: rgba(239, 68, 68, 0.45) !important;
}

.mon-btn-disconnect {
    background: rgba(239, 68, 68, 0.08) !important;
    color: #f87171 !important;
    border-color: rgba(239, 68, 68, 0.25) !important;
}

.mon-btn-disconnect:hover {
    background: rgba(239, 68, 68, 0.18) !important;
    border-color: rgba(239, 68, 68, 0.5) !important;
}

/* Tables Styling */
.table-responsive.mon-table-responsive {
    width: 100%;
    max-width: 100%;
}

.mon-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.82rem;
    box-sizing: border-box;
}

.mon-table thead th {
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

.mon-table tbody td {
    padding: 0.7rem 0.65rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
    vertical-align: middle;
    box-sizing: border-box;
}

.mon-table thead th:first-child,
.mon-table tbody td:first-child {
    padding-left: 1.25rem;
}

.mon-table thead th:last-child,
.mon-table tbody td:last-child {
    padding-right: 1.25rem;
}

.mon-table-row:hover td {
    background: rgba(255, 255, 255, 0.025);
}

/* Sessions Table Column Widths (Sum = 100%) */
.col-ses-user   { width: 18.0%; text-align: left; }
.col-ses-type   { width: 13.0%; text-align: left; }
.col-ses-router { width: 14.0%; text-align: left; }
.col-ses-ip     { width: 14.0%; text-align: left; }
.col-ses-mac    { width: 18.0%; text-align: left; }
.col-ses-time   { width: 11.0%; text-align: left; }
.col-ses-action { width: 12.0%; text-align: right; }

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

/* =================================================
   RESPONSIVE QUERIES
   ================================================= */
@media (min-width: 1025px) {
    .table-responsive.mon-table-responsive {
        overflow-x: hidden !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    .mon-table {
        table-layout: fixed !important;
        width: 100% !important;
        max-width: 100% !important;
    }
}

@media (max-width: 1024px) {
    .mon-metrics-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .mon-two-col-grid {
        grid-template-columns: 1fr;
    }

    .table-responsive.mon-table-responsive {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }

    .mon-table {
        table-layout: auto !important;
        width: 100% !important;
        min-width: 860px !important;
    }

    .col-ses-user,
    .col-ses-type,
    .col-ses-router,
    .col-ses-ip,
    .col-ses-mac,
    .col-ses-time,
    .col-ses-action {
        width: auto !important;
    }
}

@media (max-width: 600px) {
    .mon-page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .mon-header-actions {
        width: 100%;
    }

    .mon-header-actions .rd-btn {
        flex: 1;
        justify-content: center;
    }

    .mon-metrics-grid {
        grid-template-columns: 1fr;
    }

    .mon-filter-row {
        grid-template-columns: 1fr;
    }

    .mon-rate-gauges {
        grid-template-columns: 1fr;
    }

    .mon-health-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }
}
</style>

{{-- ===== 8. SCRIPTS ===== --}}
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const routerId = "{{ $selectedRouter?->id }}";
    const isOnline = {{ $selectedRouter?->isOnline() ? 'true' : 'false' }};
    let timer = null;

    // Traffic polling
    function pollTraffic() {
        if (!routerId || !isOnline) return;

        const iface = document.getElementById('monitorInterface')?.value || 'ether1';
        const url = `{{ route('admin.network.monitoring.traffic') }}?router_id=${routerId}&interface=${encodeURIComponent(iface)}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const rxMbps = (data.rx_bps / 1000000).toFixed(2);
                    const txMbps = (data.tx_bps / 1000000).toFixed(2);
                    
                    const rxEl = document.getElementById('liveRxRate');
                    const txEl = document.getElementById('liveTxRate');
                    const rxB = document.getElementById('liveRxBytes');
                    const txB = document.getElementById('liveTxBytes');
                    const kpiRx = document.getElementById('kpiRxRate');
                    const kpiTx = document.getElementById('kpiTxRate');

                    if (rxEl) rxEl.textContent = `${rxMbps} Mbps`;
                    if (txEl) txEl.textContent = `${txMbps} Mbps`;
                    if (rxB) rxB.textContent = data.rx_human;
                    if (txB) txB.textContent = data.tx_human;
                    if (kpiRx) kpiRx.textContent = `${rxMbps} Mbps`;
                    if (kpiTx) kpiTx.textContent = `${txMbps} Mbps`;
                }
            })
            .catch(() => {});
    }

    const intervalSelect = document.getElementById('pollInterval');
    function setupPolling() {
        if (timer) clearInterval(timer);
        const ms = parseInt(intervalSelect?.value || '5000');
        if (ms > 0 && isOnline) {
            pollTraffic();
            timer = setInterval(pollTraffic, ms);
        }
    }

    if (intervalSelect) {
        intervalSelect.addEventListener('change', setupPolling);
        setupPolling();
    }

    const ifaceSelect = document.getElementById('monitorInterface');
    if (ifaceSelect) {
        ifaceSelect.addEventListener('change', function () {
            if (isOnline) pollTraffic();
        });
    }

    // Historical Graph
    window.loadGraphData = function () {
        if (!routerId) return;

        const range = document.getElementById('graphRange')?.value || 'today';
        const url = `{{ route('admin.network.monitoring.graph') }}?router_id=${routerId}&range=${range}`;

        fetch(url)
            .then(res => res.json())
            .then(res => {
                const canvas = document.getElementById('trafficChart');
                const notice = document.getElementById('noGraphDataNotice');

                if (!res.has_data || !res.labels || res.labels.length === 0) {
                    if (canvas) canvas.style.display = 'none';
                    if (notice) notice.classList.remove('d-none');
                } else {
                    if (canvas) canvas.style.display = 'block';
                    if (notice) notice.classList.add('d-none');
                    renderSimpleGraph(canvas, res.labels, res.rx_mbps, res.tx_mbps);
                }
            })
            .catch(() => {});
    };

    function renderSimpleGraph(canvas, labels, rx, tx) {
        const ctx = canvas.getContext('2d');
        const width = canvas.width = canvas.parentElement.clientWidth;
        const height = canvas.height = 160;

        ctx.clearRect(0, 0, width, height);

        const maxVal = Math.max(...rx, ...tx, 1);
        const stepX = (width - 40) / Math.max(labels.length - 1, 1);

        // Draw gridlines
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        ctx.strokeStyle = isLight ? 'rgba(0, 0, 0, 0.08)' : 'rgba(255, 255, 255, 0.05)';
        ctx.lineWidth = 1;
        for (let i = 0; i < 4; i++) {
            const y = 20 + (height - 40) * (i / 3);
            ctx.beginPath();
            ctx.moveTo(30, y);
            ctx.lineTo(width, y);
            ctx.stroke();
        }

        // Draw RX Line (Emerald)
        ctx.strokeStyle = isLight ? '#059669' : '#10B981';
        ctx.lineWidth = 2;
        ctx.beginPath();
        rx.forEach((val, i) => {
            const x = 30 + i * stepX;
            const y = height - 20 - ((val / maxVal) * (height - 40));
            if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
        });
        ctx.stroke();

        // Draw TX Line (Blue)
        ctx.strokeStyle = isLight ? '#2563EB' : '#3B82F6';
        ctx.lineWidth = 2;
        ctx.beginPath();
        tx.forEach((val, i) => {
            const x = 30 + i * stepX;
            const y = height - 20 - ((val / maxVal) * (height - 40));
            if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
        });
        ctx.stroke();
    }

    if (isOnline) {
        loadGraphData();
    } else {
        const canvas = document.getElementById('trafficChart');
        const notice = document.getElementById('noGraphDataNotice');
        if (canvas) canvas.style.display = 'none';
        if (notice) notice.classList.remove('d-none');
    }

    window.addEventListener('theme-changed', function() {
        if (isOnline) {
            loadGraphData();
        }
    });
});
</script>
@endpush
@endsection
