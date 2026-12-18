{{-- ONU / ONT Hardware & Optical Signal + Customer Router / CPE Cards --}}
<div class="overview-grid-row" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
    
    {{-- CARD 5: ONU / ONT HARDWARE & OPTICAL SIGNAL --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(168, 85, 247, 0.12); color: #c084fc; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.onu_ont_device') }}
                </h4>
            </div>
            <span class="rd-badge {{ $fiberInfo['onu']['status_badge'] }}" style="font-size: 0.72rem;">
                {{ $fiberInfo['onu']['status_label'] }}
            </span>
        </div>

        @if(!empty($fiberInfo['onu']['configured']))
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; font-size: 0.85rem;">
                <div>
                    <span class="saas-def-label">ONU Serial Number</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber);">
                        {{ $fiberInfo['onu']['serial_number'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">LOID / ONU ID</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono);">
                        {{ $fiberInfo['onu']['loid'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Vendor / Model</span>
                    <div class="saas-def-val">
                        {{ $fiberInfo['onu']['vendor'] }} {{ !empty($fiberInfo['onu']['model']) ? '(' . $fiberInfo['onu']['model'] . ')' : '' }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">MAC Address</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.8rem;">
                        {{ $fiberInfo['onu']['mac_address'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">RX Optical Power</span>
                    <div class="saas-def-val">
                        @if($fiberInfo['onu']['rx_power'] !== null)
                            <span style="font-family: var(--font-mono); font-weight: 700; color: {{ $fiberInfo['onu']['rx_power'] < -27 ? '#ef4444' : ($fiberInfo['onu']['rx_power'] < -24 ? '#06b6d4' : '#10b981') }};">
                                {{ number_format($fiberInfo['onu']['rx_power'], 2) }} dBm
                            </span>
                            <span class="rd-badge {{ $fiberInfo['onu']['signal_quality'] === 'Critical' ? 'badge-danger' : ($fiberInfo['onu']['signal_quality'] === 'Warning' ? 'badge-warning' : 'badge-success') }}" style="font-size: 0.65rem; margin-left: 0.25rem;">
                                {{ $fiberInfo['onu']['signal_quality'] }}
                            </span>
                        @else
                            <span style="color: var(--text-dim);">No Signal Data</span>
                        @endif
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">TX Optical Power</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono);">
                        {{ $fiberInfo['onu']['tx_power'] !== null ? number_format($fiberInfo['onu']['tx_power'], 2) . ' dBm' : '—' }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Fiber Distance</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 600;">
                        {{ $fiberInfo['onu']['formatted_distance'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Voltage &amp; Temp</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.82rem;">
                        {{ $fiberInfo['onu']['voltage'] ? $fiberInfo['onu']['voltage'] . ' V' : '—' }}
                        @if($fiberInfo['onu']['temperature'])
                            &bull; {{ $fiberInfo['onu']['temperature'] }} °C
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div style="padding: 1.5rem 1rem; text-align: center; color: var(--text-dim);">
                <div style="font-size: 1.5rem; margin-bottom: 0.35rem; opacity: 0.6;">📡</div>
                <div style="font-weight: 600; font-size: 0.88rem; color: var(--text-main);">No ONU Hardware Assigned</div>
                <p style="font-size: 0.78rem; margin: 0.25rem 0 0 0; line-height: 1.4;">
                    {{ __('customers.no_onu_assigned_desc') }}
                </p>
            </div>
        @endif

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.75rem; color: var(--text-dim);">
                Last Seen: {{ $fiberInfo['onu']['last_seen_formatted'] }}
            </span>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-infrastructure');" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>Full Diagnostics</span> &rarr;
            </button>
        </div>
    </div>

    {{-- CARD 6: CUSTOMER ROUTER / CPE --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(14, 165, 233, 0.12); color: #38bdf8; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                    </svg>
                </div>
                <div>
                    <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                        {{ __('customers.customer_router_cpe') }}
                    </h4>
                </div>
            </div>
            <span class="rd-badge {{ $fiberInfo['cpe']['status_badge'] }}" style="font-size: 0.72rem;">
                {{ $fiberInfo['cpe']['status_label'] }}
            </span>
        </div>

        @if(!empty($fiberInfo['cpe']['configured']))
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; font-size: 0.85rem;">
                <div>
                    <span class="saas-def-label">Device Name</span>
                    <div class="saas-def-val" style="font-weight: 700; color: var(--text-main);">
                        {{ $fiberInfo['cpe']['device_name'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Brand &amp; Model</span>
                    <div class="saas-def-val">
                        {{ $fiberInfo['cpe']['brand'] }} &bull; {{ $fiberInfo['cpe']['model'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Serial Number</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.82rem;">
                        {{ $fiberInfo['cpe']['serial_number'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">WAN MAC</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.8rem;">
                        {{ $fiberInfo['cpe']['wan_mac'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">LAN / Management IP</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); color: var(--cyan-fiber);">
                        {{ $fiberInfo['cpe']['lan_ip'] !== '—' ? $fiberInfo['cpe']['lan_ip'] : $fiberInfo['cpe']['management_ip'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">WiFi SSID</span>
                    <div class="saas-def-val" style="font-weight: 600; color: #a78bfa;">
                        {{ $fiberInfo['cpe']['wifi_ssid'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Device Type</span>
                    <div class="saas-def-val">
                        {{ $fiberInfo['cpe']['device_type'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Location</span>
                    <div class="saas-def-val" style="font-size: 0.8rem; color: var(--text-muted);">
                        {{ $fiberInfo['cpe']['installation_location'] }}
                    </div>
                </div>
            </div>
        @else
            <div style="padding: 1.5rem 1rem; text-align: center; color: var(--text-dim);">
                <div style="font-size: 1.5rem; margin-bottom: 0.35rem; opacity: 0.6;">📶</div>
                <div style="font-weight: 600; font-size: 0.88rem; color: var(--text-main);">Customer Router / CPE Not Configured</div>
                <p style="font-size: 0.78rem; margin: 0.25rem 0 0 0; line-height: 1.4;">
                    {{ __('customers.cpe_not_configured_desc') }}
                </p>
            </div>
        @endif

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.72rem; color: var(--text-muted);">
                Customer premises home equipment &bull; Secrets protected
            </span>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-infrastructure');" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>Equipment Details</span> &rarr;
            </button>
        </div>
    </div>
</div>
