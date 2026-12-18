{{--
    PAGE 2: PPPoE Subscriber Technical Network Card
    "ONU / Fiber & Customer CPE Details"
    Placed directly BELOW existing PPPoE information on admin.network.pppoe.show
--}}
<div class="reg-card mb-4" id="pppoe-fiber-cpe-technical-card" style="border-color: rgba(6, 182, 212, 0.4); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.35);">
    <div class="reg-card-header" style="background: linear-gradient(90deg, rgba(6, 182, 212, 0.12), transparent); border-bottom-color: rgba(6, 182, 212, 0.2);">
        <div class="reg-card-title-group">
            <div class="reg-icon-box" style="background: linear-gradient(135deg, #06b6d4, #0e7490); color: #fff;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
            </div>
            <div>
                <h3 class="reg-card-title" style="color: var(--cyan-fiber, #06b6d4);">
                    {{ __('network.onu_fiber_cpe_details') ?? 'ONU / Fiber & Customer CPE Details' }}
                </h3>
                <p class="reg-card-subtitle">
                    {{ __('network.onu_fiber_cpe_subtitle') ?? 'Technical optical distribution link, OLT PON port parameters, ONU diagnostic telemetry, and subscriber CPE router specifications' }}
                </p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            @php
                $onuStatus = $fiberInfo['onu']['status'] ?? 'not_configured';
                $onuBadgeClass = match($onuStatus) {
                    'online' => 'badge-success',
                    'los', 'offline' => 'badge-danger',
                    'disabled', 'warning' => 'badge-warning',
                    default => 'badge-neutral',
                };
            @endphp
            <span class="rd-badge {{ $onuBadgeClass }}" id="pppoe-fiber-status-badge">
                <span class="pulse-dot" style="background: {{ $onuStatus === 'online' ? '#10b981' : ($onuStatus === 'los' || $onuStatus === 'offline' ? '#ef4444' : '#64748b') }};"></span>
                <span>ONU: {{ $fiberInfo['onu']['status_label'] }}</span>
            </span>

            @if($fiberInfo['customer'] && auth()->user()?->hasPermission('customers.view'))
                <a href="{{ route('admin.customers.show', $fiberInfo['customer']) }}#infrastructure" class="rd-btn rd-btn-outline rd-btn-sm" title="View Customer Profile">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                    <span>Subscriber Profile</span>
                </a>
            @endif
        </div>
    </div>

    <div class="reg-card-body">
        {{-- 1. TECHNICAL CONNECTION TOPOLOGY --}}
        @include('admin.network.partials.connection-topology', ['topology' => $fiberInfo['topology']])

        {{-- 2 & 3. OLT & ONU TECHNICAL DETAILS GRID --}}
        <div class="row g-4 mb-4">
            {{-- OLT Technical Card --}}
            <div class="col-lg-6">
                <div class="saas-card h-100" style="padding: 1.25rem; border-radius: var(--radius-md, 10px); border: 1px solid var(--border-subtle, rgba(255,255,255,0.08)); background: var(--bg-surface, #1e293b);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle, rgba(255,255,255,0.06));">
                        <h4 style="font-size: 0.92rem; font-weight: 700; color: #10b981; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                            <span>{{ __('network.olt_technical_details') ?? 'OLT Technical Details' }}</span>
                        </h4>
                        <span class="rd-badge {{ $fiberInfo['olt']['status_badge'] }}">
                            {{ $fiberInfo['olt']['status_label'] }}
                        </span>
                    </div>

                    @if($fiberInfo['olt']['configured'])
                        <div class="reg-form-grid-2">
                            <div>
                                <span class="reg-meta-label">OLT Name</span>
                                <div style="font-weight: 700; color: var(--text-main); margin-top: 0.2rem;">
                                    @if($fiberInfo['olt']['instance'] && auth()->user()?->hasPermission('olt.view'))
                                        <a href="{{ route('admin.olt.show', $fiberInfo['olt']['instance']) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                                            {{ $fiberInfo['olt']['name'] }}
                                        </a>
                                    @else
                                        {{ $fiberInfo['olt']['name'] }}
                                    @endif
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">OLT IP / Host</span>
                                <div style="font-family: var(--font-mono); font-size: 0.9rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['olt']['ip_address'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Vendor / Model</span>
                                <div style="font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['olt']['vendor'] }} &bull; {{ $fiberInfo['olt']['model'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">POP / Location</span>
                                <div style="font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['olt']['pop_name'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Board / Slot / Port</span>
                                <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    Board: {{ $fiberInfo['olt']['board'] }} &bull; Slot: {{ $fiberInfo['olt']['slot'] }} &bull; Port: {{ $fiberInfo['olt']['port_number'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">PON Port / Interface</span>
                                <div style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); margin-top: 0.2rem;">
                                    {{ $fiberInfo['olt']['pon_port'] }}
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-3 text-center" style="color: var(--text-dim);">
                            <div style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.2rem;">OLT Not Configured</div>
                            <p style="font-size: 0.8rem; margin: 0;">No optical line terminal or distribution port is associated with this subscriber profile.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ONU / ONT Technical Card --}}
            <div class="col-lg-6">
                <div class="saas-card h-100" style="padding: 1.25rem; border-radius: var(--radius-md, 10px); border: 1px solid var(--border-subtle, rgba(255,255,255,0.08)); background: var(--bg-surface, #1e293b);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle, rgba(255,255,255,0.06));">
                        <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--cyan-fiber, #06b6d4); margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                            <span>{{ __('network.onu_technical_details') ?? 'ONU / ONT Technical Details' }}</span>
                        </h4>
                        <span class="rd-badge {{ $fiberInfo['onu']['status_badge'] }}">
                            {{ $fiberInfo['onu']['status_label'] }}
                        </span>
                    </div>

                    @if($fiberInfo['onu']['configured'])
                        <div class="reg-form-grid-2">
                            <div>
                                <span class="reg-meta-label">ONU Name / ID</span>
                                <div style="font-weight: 700; color: var(--text-main); margin-top: 0.2rem;">
                                    @if($fiberInfo['onu']['instance'] && auth()->user()?->hasPermission('olt.view'))
                                        <a href="{{ route('admin.onus.show', $fiberInfo['onu']['instance']) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                                            {{ $fiberInfo['onu']['name'] }}
                                        </a>
                                    @else
                                        {{ $fiberInfo['onu']['name'] }}
                                    @endif
                                    <span style="font-size: 0.75rem; color: var(--text-dim); font-family: var(--font-mono);">({{ $fiberInfo['onu']['loid'] }})</span>
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Serial Number</span>
                                <div style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); margin-top: 0.2rem;">
                                    {{ $fiberInfo['onu']['serial_number'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">MAC Address</span>
                                <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['onu']['mac_address'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Vendor / Model</span>
                                <div style="font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['onu']['vendor'] }} {{ $fiberInfo['onu']['model'] ? '(' . $fiberInfo['onu']['model'] . ')' : '' }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Registration / Operational Status</span>
                                <div style="font-size: 0.85rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['onu']['registration_status'] }} &bull; {{ $fiberInfo['onu']['operational_status'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">PON Interface</span>
                                <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--cyan-fiber); margin-top: 0.2rem;">
                                    {{ $fiberInfo['onu']['pon_interface'] }} ({{ $fiberInfo['onu']['board_slot_port'] }})
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Fiber Distance</span>
                                <div style="font-family: var(--font-mono); font-weight: 700; font-size: 0.95rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['onu']['formatted_distance'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Uptime / Last Seen</span>
                                <div style="font-size: 0.82rem; color: var(--text-dim); margin-top: 0.2rem;">
                                    {{ $fiberInfo['onu']['uptime'] }} &bull; {{ $fiberInfo['onu']['last_seen_formatted'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Firmware Version</span>
                                <div style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['onu']['firmware_version'] }}
                                </div>
                            </div>
                        </div>

                        {{-- Live Optical Diagnostics Sub-Panel --}}
                        <div style="margin-top: 1rem; padding: 0.85rem; border-radius: var(--radius-sm, 8px); background: rgba(0, 0, 0, 0.25); border: 1px solid rgba(167, 139, 250, 0.2);">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem;">
                                <span style="font-size: 0.78rem; font-weight: 700; color: #a78bfa; text-transform: uppercase; letter-spacing: 0.04em;">
                                    {{ __('network.optical_diagnostics') ?? 'Live Optical Diagnostics' }}
                                </span>
                                @if($fiberInfo['onu']['is_live'])
                                    <span class="rd-badge badge-success" style="font-size: 0.65rem;">Live Telemetry Active</span>
                                @else
                                    <span class="rd-badge badge-neutral" style="font-size: 0.65rem;">Stored Metric Snapshot</span>
                                @endif
                            </div>

                            <div class="row g-2">
                                <div class="col-sm-6 col-md-3">
                                    <span style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase;">RX Power</span>
                                    <div style="font-family: var(--font-mono); font-weight: 700; font-size: 1rem; color: {{ $fiberInfo['onu']['rx_power'] !== null ? ($fiberInfo['onu']['rx_power'] < -27 ? '#ef4444' : ($fiberInfo['onu']['rx_power'] < -24 ? '#06b6d4' : '#10b981')) : 'var(--text-dim)' }};">
                                        {{ $fiberInfo['onu']['rx_power'] !== null ? number_format($fiberInfo['onu']['rx_power'], 2) . ' dBm' : '—' }}
                                    </div>
                                    @if($fiberInfo['onu']['rx_power'] !== null)
                                        <span class="rd-badge {{ $fiberInfo['onu']['signal_quality'] === 'Critical' ? 'badge-danger' : ($fiberInfo['onu']['signal_quality'] === 'Warning' ? 'badge-warning' : 'badge-success') }}" style="font-size: 0.65rem; margin-top: 0.15rem;">
                                            {{ $fiberInfo['onu']['signal_quality'] }}
                                        </span>
                                    @endif
                                </div>

                                <div class="col-sm-6 col-md-3">
                                    <span style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase;">TX Power</span>
                                    <div style="font-family: var(--font-mono); font-weight: 700; font-size: 1rem; color: var(--text-main);">
                                        {{ $fiberInfo['onu']['tx_power'] !== null ? number_format($fiberInfo['onu']['tx_power'], 2) . ' dBm' : '—' }}
                                    </div>
                                </div>

                                <div class="col-sm-6 col-md-3">
                                    <span style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase;">Temperature</span>
                                    <div style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main);">
                                        {{ $fiberInfo['onu']['temperature'] !== null ? number_format($fiberInfo['onu']['temperature'], 1) . ' °C' : '—' }}
                                    </div>
                                </div>

                                <div class="col-sm-6 col-md-3">
                                    <span style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase;">Voltage</span>
                                    <div style="font-family: var(--font-mono); font-size: 0.92rem; color: var(--text-main);">
                                        {{ $fiberInfo['onu']['voltage'] !== null ? number_format($fiberInfo['onu']['voltage'], 2) . ' V' : '—' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-3 text-center" style="color: var(--text-dim);">
                            <div style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.2rem;">ONU Not Configured</div>
                            <p style="font-size: 0.8rem; margin: 0;">No client optical network terminal hardware is mapped to this subscriber line.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- 4 & 5. CUSTOMER ROUTER / CPE & ISP CORE MIKROTIK GRID --}}
        <div class="row g-4">
            {{-- Customer Router / CPE Card --}}
            <div class="col-lg-6">
                <div class="saas-card h-100" style="padding: 1.25rem; border-radius: var(--radius-md, 10px); border: 1px solid var(--border-subtle, rgba(255,255,255,0.08)); background: var(--bg-surface, #1e293b);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle, rgba(255,255,255,0.06));">
                        <div>
                            <h4 style="font-size: 0.92rem; font-weight: 700; color: #f59e0b; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                                </svg>
                                <span>{{ __('network.customer_cpe_details') ?? 'Customer Router / CPE Technical Details' }}</span>
                            </h4>
                            <p style="font-size: 0.75rem; color: var(--text-dim); margin: 0.15rem 0 0 0;">
                                WiFi Router / Gateway hardware installed at subscriber premises
                            </p>
                        </div>
                        <span class="rd-badge {{ $fiberInfo['cpe']['status_badge'] }}">
                            {{ $fiberInfo['cpe']['status_label'] }}
                        </span>
                    </div>

                    @if($fiberInfo['cpe']['configured'])
                        <div class="reg-form-grid-2">
                            <div>
                                <span class="reg-meta-label">Device Name</span>
                                <div style="font-weight: 700; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['device_name'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Brand / Model</span>
                                <div style="font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['brand'] }} &bull; {{ $fiberInfo['cpe']['model'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Device Type</span>
                                <div style="font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['device_type'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Serial Number</span>
                                <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--cyan-fiber); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['serial_number'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">WAN MAC</span>
                                <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['wan_mac'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">LAN MAC</span>
                                <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--text-dim); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['lan_mac'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">WAN IP</span>
                                <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--cyan-fiber); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['wan_ip'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">LAN IP / Management IP</span>
                                <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['management_ip'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">WiFi SSID</span>
                                <div style="font-weight: 600; color: #a78bfa; margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['wifi_ssid'] }}
                                </div>
                            </div>

                            <div>
                                <span class="reg-meta-label">Connection Type</span>
                                <div style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--text-main); margin-top: 0.2rem; text-transform: uppercase;">
                                    {{ $fiberInfo['cpe']['connection_type'] }}
                                </div>
                            </div>

                            <div style="grid-column: span 2;">
                                <span class="reg-meta-label">Installation Location</span>
                                <div style="font-size: 0.85rem; color: var(--text-dim); margin-top: 0.2rem;">
                                    {{ $fiberInfo['cpe']['installation_location'] }}
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-3 text-center" style="color: var(--text-dim);">
                            <div style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.2rem;">Customer Router / CPE Not Configured</div>
                            <p style="font-size: 0.8rem; margin: 0;">
                                No customer-premises equipment (CPE) or home WiFi router assignment is recorded in inventory for this subscriber.
                            </p>
                            @if(auth()->user()?->hasPermission('inventory.manage'))
                                <div style="margin-top: 0.75rem;">
                                    <a href="{{ route('admin.inventory.index', ['category' => 'Router']) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem;">
                                        Assign Router from Inventory
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- ISP Core MikroTik Card --}}
            <div class="col-lg-6">
                <div class="saas-card h-100" style="padding: 1.25rem; border-radius: var(--radius-md, 10px); border: 1px solid var(--border-subtle, rgba(255,255,255,0.08)); background: var(--bg-surface, #1e293b);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle, rgba(255,255,255,0.06));">
                        <div>
                            <h4 style="font-size: 0.92rem; font-weight: 700; color: #38bdf8; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                                </svg>
                                <span>{{ __('network.core_mikrotik_details') ?? 'ISP / Core MikroTik Gateway' }}</span>
                            </h4>
                            <p style="font-size: 0.75rem; color: var(--text-dim); margin: 0.15rem 0 0 0;">
                                Central ISP aggregation concentrator (Not Customer Home CPE)
                            </p>
                        </div>
                        <span class="rd-badge {{ $fiberInfo['core_router']['status_badge'] }}">
                            {{ $fiberInfo['core_router']['status_label'] }}
                        </span>
                    </div>

                    <div class="reg-form-grid-2">
                        <div>
                            <span class="reg-meta-label">Router Identity / Name</span>
                            <div style="font-weight: 700; color: var(--cyan-fiber); margin-top: 0.2rem;">
                                @if($fiberInfo['core_router']['instance'] && auth()->user()?->hasPermission('network.view'))
                                    <a href="{{ route('admin.routers.show', $fiberInfo['core_router']['instance']) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                                        {{ $fiberInfo['core_router']['name'] }}
                                    </a>
                                @else
                                    {{ $fiberInfo['core_router']['name'] }}
                                @endif
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Management IP</span>
                            <div style="font-family: var(--font-mono); font-size: 0.9rem; color: var(--text-main); margin-top: 0.2rem;">
                                {{ $fiberInfo['core_router']['ip_address'] }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">Board / Hardware</span>
                            <div style="font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                {{ $fiberInfo['core_router']['board_name'] }}
                            </div>
                        </div>

                        <div>
                            <span class="reg-meta-label">RouterOS Version</span>
                            <div style="font-family: var(--font-mono); font-size: 0.88rem; color: var(--text-main); margin-top: 0.2rem;">
                                {{ $fiberInfo['core_router']['ros_version'] }}
                            </div>
                        </div>

                        <div style="grid-column: span 2;">
                            <div class="p-2 text-xs" style="background: rgba(6, 182, 212, 0.08); border-left: 3px solid var(--cyan-fiber); border-radius: var(--radius-sm); color: var(--text-dim); line-height: 1.45;">
                                <strong>Topology Context:</strong> This core MikroTik terminates the subscriber's PPPoE tunnel (<code>{{ $username }}</code>) and applies traffic shaping queues. Physical customer fiber feeds through OLT &rarr; PON &rarr; ONU &rarr; Customer Router.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
