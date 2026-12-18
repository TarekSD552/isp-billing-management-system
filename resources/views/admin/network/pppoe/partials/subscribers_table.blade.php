@php
    $baseRoute = $baseRoute ?? 'admin.network.pppoe.index';
    $isDashboard = ($baseRoute === 'admin.dashboard');
    $anchor = $isDashboard ? '#pppoe-subscribers-section' : '';
@endphp

<div id="pppoe-subscribers-section" class="{{ $isDashboard ? 'mt-4 pt-3 border-top' : '' }}">
    @if($isDashboard)
    <div class="dashboard-section-header mb-3">
        <div class="dashboard-section-title d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
            <div class="d-flex align-items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>PPPoE Subscriber Management</span>
                <span class="rd-badge badge-primary" style="font-size: 0.72rem;">Live RouterOS PPP</span>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.network.monitoring.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn rd-btn-outline rd-btn-sm" id="dash-active-sessions-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14" style="color: var(--cyan-fiber);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                    </svg>
                    <span>Active Sessions</span>
                </a>
                @if($selectedRouter && auth()->user()?->hasPermission('network.manage'))
                    <a href="{{ route('admin.network.pppoe.create', ['router_id' => $selectedRouter->id]) }}" class="rd-btn rd-btn-primary rd-btn-sm" id="dash-add-pppoe-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Add PPPoE User</span>
                    </a>
                @endif
                <a href="{{ route('admin.network.pppoe.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Open Full PPPoE Management Page">
                    <span>Full Module &rarr;</span>
                </a>
            </div>
        </div>
        <div class="dashboard-section-subtitle">Real RouterOS PPP secret states, online session counters, customer linkages, and live socket controls</div>
    </div>
    @endif

    @if($routers->isEmpty())
        <div class="card p-5 text-center">
            <div class="mb-3 text-muted">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="48" height="48" class="mx-auto opacity-50">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2" />
                </svg>
            </div>
            <h4 class="text-lg font-semibold mb-1">No MikroTik routers configured</h4>
            <p class="text-muted text-sm mb-4">You must add a MikroTik router before you can manage PPPoE secrets or monitor live broadband sessions.</p>
            @if(auth()->user()?->hasPermission('network.manage'))
            <a href="{{ route('admin.routers.create') }}" class="rd-btn rd-btn-primary" id="add-router-pppoe-partial-btn">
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
                    <a href="{{ route($baseRoute, array_filter(['router_id' => $r->id, 'status' => $statusFilter, 'search' => $search])) . $anchor }}"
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
                    <div class="text-xs mt-1">Unable to communicate with RouterOS API. Showing data unavailable.</div>
                </div>
                @if(auth()->user()?->hasPermission('network.manage'))
                <form action="{{ route('admin.routers.test', $selectedRouter) }}" method="POST">
                    @csrf
                    <button type="submit" class="rd-btn" style="padding:.35rem .7rem;font-size:.8rem;">Test Connection</button>
                </form>
                @endif
            </div>
        @endif

        <!-- PPPoE Stats Bar -->
        <div class="stats-grid mb-4">
            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Active PPPoE Online</span>
                    <div class="stat-icon-wrapper text-success">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                </div>
                <div class="stat-value text-success">{{ $onlineCount }}</div>
                <div class="stat-footer text-muted">Real-time live sessions</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Enabled Secrets</span>
                    <div class="stat-icon-wrapper text-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                </div>
                <div class="stat-value">{{ $activeCount }}</div>
                <div class="stat-footer text-muted">Allowed to authenticate</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Disabled Secrets</span>
                    <div class="stat-icon-wrapper text-danger">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                </div>
                <div class="stat-value text-danger">{{ $disabledCount }}</div>
                <div class="stat-footer text-muted">Suspended / blocked</div>
            </div>
        </div>

        <!-- Search & Filter Controls -->
        <div class="card mb-4">
            <div class="card-body p-3">
                <form action="{{ route($baseRoute) . $anchor }}" method="GET" class="d-flex gap-2 flex-wrap">
                    <input type="hidden" name="router_id" value="{{ $selectedRouter?->id }}">

                    <div class="flex-grow-1">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by PPPoE username..." value="{{ $search }}">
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
                        <a href="{{ route($baseRoute, array_filter(['router_id' => $selectedRouter?->id])) . $anchor }}" class="rd-btn" style="padding:.35rem .7rem;font-size:.8rem;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.25);">Clear</a>
                    @endif
                </form>
            </div>
        </div>

        <!-- Secrets Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">PPPoE Secrets on {{ $selectedRouter?->name }}</h3>
                <span class="text-xs text-muted">Total matching: {{ count($secrets) }}</span>
            </div>

            @if(empty($secrets))
                <div class="p-5 text-center text-muted">
                    @if($apiError)
                        <p class="text-danger font-medium">No Data Available &bull; Router is unreachable</p>
                        <p class="text-xs">Cannot fetch PPPoE secrets because the RouterOS API connection failed.</p>
                    @else
                        <p>No PPPoE secrets found on this router matching your criteria.</p>
                        @if(auth()->user()?->hasPermission('network.manage'))
                        <a href="{{ route('admin.network.pppoe.create', ['router_id' => $selectedRouter->id]) }}" class="rd-btn rd-btn-primary" style="margin-top:.5rem;" id="add-pppoe-empty-partial-btn">
                            Add First PPPoE User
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
                                <th>Subscriber Link</th>
                                <th>Profile</th>
                                <th>IP Address</th>
                                <th>MAC / Caller</th>
                                <th>Live State</th>
                                <th>Uptime</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($secrets as $sec)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="status-indicator {{ $sec['is_online'] ? 'bg-success' : ($sec['disabled'] ? 'bg-danger' : 'bg-neutral') }}"></div>
                                            <div>
                                                <a href="{{ route('admin.network.pppoe.show', ['router' => $selectedRouter->id, 'username' => rawurlencode($sec['username'])]) }}" class="font-mono text-sm" style="color: var(--text-main); font-weight: 700; text-decoration: none;" title="View Details & Live Monitor">
                                                    {{ $sec['username'] }}
                                                </a>
                                                @if($sec['comment'])
                                                    <div class="text-xs text-muted">{{ Str::limit($sec['comment'], 25) }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($sec['customer'])
                                            <a href="{{ route('admin.customers.show', $sec['customer']['id']) }}" class="font-semibold text-primary text-sm">
                                                {{ $sec['customer']['full_name'] }}
                                            </a>
                                            <div class="text-xs text-muted">{{ $sec['customer']['customer_code'] }} &bull; {{ $sec['customer']['phone'] }}</div>
                                        @else
                                            <span class="text-xs text-muted italic">Unlinked / Standalone</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-info text-xs">{{ $sec['profile'] }}</span>
                                    </td>
                                    <td>
                                        <span class="font-mono text-xs">{{ $sec['remote_address'] ?: '—' }}</span>
                                    </td>
                                    <td>
                                        <span class="font-mono text-xs">{{ $sec['mac_address'] ?: '—' }}</span>
                                    </td>
                                    <td>
                                        @if($sec['is_online'])
                                            <span class="badge badge-success">
                                                <span class="pulse-dot bg-success"></span> Online
                                            </span>
                                        @elseif($sec['disabled'])
                                            <span class="badge badge-danger">Disabled</span>
                                        @else
                                            <span class="badge badge-neutral">Offline</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="text-xs text-muted">{{ $sec['uptime'] ?: '—' }}</span>
                                    </td>
                                    <td class="text-end">
                                        <div style="display:flex;justify-content:flex-end;gap:.4rem;">
                                            <a href="{{ route('admin.network.pppoe.show', ['router' => $selectedRouter->id, 'username' => rawurlencode($sec['username'])]) }}" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;background:rgba(6,182,212,0.12);color:var(--cyan-fiber);border:1px solid rgba(6,182,212,0.3);" title="Live Monitor & Details">
                                                Monitor
                                            </a>

                                            @if(auth()->user()?->hasPermission('network.manage'))
                                                @if($sec['is_online'])
                                                    <form action="{{ route('admin.network.pppoe.disconnect', ['router' => $selectedRouter->id, 'username' => rawurlencode($sec['username'])]) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to disconnect {{ $sec['username'] }}?\nThe subscriber\'s active PPPoE session will be terminated.')">
                                                        @csrf
                                                        <button type="submit" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.25);" title="Kick Session">
                                                            Kick
                                                        </button>
                                                    </form>
                                                @endif

                                                <form action="{{ route('admin.network.pppoe.toggle', ['router' => $selectedRouter->id, 'username' => rawurlencode($sec['username'])]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="enable" value="{{ $sec['disabled'] ? '1' : '0' }}">
                                                    <button type="submit" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;{{ $sec['disabled'] ? 'color:#34d399;' : 'color:#fbbf24;' }}" title="{{ $sec['disabled'] ? 'Enable User' : 'Disable User' }}">
                                                        {{ $sec['disabled'] ? 'Enable' : 'Disable' }}
                                                    </button>
                                                </form>

                                                <a href="{{ route('admin.network.pppoe.edit', ['router' => $selectedRouter->id, 'username' => rawurlencode($sec['username'])]) }}" class="rd-btn" style="padding:.3rem .65rem;font-size:.75rem;" title="Edit Secret">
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
</div>
