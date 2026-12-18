{{-- PPPoE & Core MikroTik + Fiber Infrastructure / OLT Uplink Cards --}}
<div class="overview-grid-row" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
    
    {{-- CARD 3: PPPOE & CORE MIKROTIK --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(6, 182, 212, 0.12); color: var(--cyan-fiber); display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div>
                    <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                        {{ __('customers.pppoe_core_connection') }}
                    </h4>
                </div>
            </div>
            @php
                $hasActiveSession = !empty($mikrotikLiveState['session']);
            @endphp
            <span class="rd-badge {{ $hasActiveSession ? 'badge-success' : ($customer->router ? 'badge-neutral' : 'badge-danger') }}" style="font-size: 0.72rem;">
                {{ $hasActiveSession ? 'Live Active Session' : ($customer->router ? 'Secret Configured' : 'No Router Bound') }}
            </span>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; font-size: 0.85rem;">
            <div>
                <span class="saas-def-label">PPPoE Username</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber);">
                    {{ $customer->pppoe_username ?: 'None Assigned' }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">PPPoE Profile</span>
                <div class="saas-def-val" style="font-family: var(--font-mono);">
                    {{ $customer->mikrotik_profile ?: ($customer->package?->name ?? 'Default') }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">{{ __('customers.core_mikrotik_router') }}</span>
                <div class="saas-def-val">
                    @if($customer->router)
                        <a href="{{ route('admin.routers.show', $customer->router) }}" style="color: var(--primary-light); text-decoration: none; font-weight: 700;">
                            {{ $customer->router->name }}
                        </a>
                        <div style="font-family: var(--font-mono); font-size: 0.75rem; color: var(--text-dim);">
                            Host: {{ $customer->router->ip_address }}
                        </div>
                    @else
                        <span style="color: var(--text-dim);">Unassigned Router</span>
                    @endif
                </div>
            </div>

            <div>
                <span class="saas-def-label">Core Router Status</span>
                <div class="saas-def-val">
                    @if($customer->router)
                        <span class="rd-badge badge-success" style="font-size: 0.72rem;">Online / Linked</span>
                    @else
                        <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">Not Configured</span>
                    @endif
                </div>
            </div>

            <div>
                <span class="saas-def-label">Assigned / Framed IP</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 600;">
                    {{ $mikrotikLiveState['session']['address'] ?? ($customer->ip_address ?: 'Dynamic / Auto DHCP') }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">Caller ID / MAC Binding</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.8rem;">
                    {{ $mikrotikLiveState['session']['caller_id'] ?? ($customer->mac_address ?: 'Unrestricted (No Lock)') }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">Dynamic PPP Interface</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.8rem; color: var(--text-muted);">
                    {{ $mikrotikLiveState['session']['interface'] ?? ('<pppoe-' . ($customer->pppoe_username ?: 'sub') . '>') }}
                </div>
            </div>

            <div>
                <span class="saas-def-label">Session Uptime</span>
                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 600; color: {{ $hasActiveSession ? '#10b981' : 'var(--text-dim)' }};">
                    {{ $mikrotikLiveState['session']['uptime'] ?? 'Offline / No Active Session' }}
                </div>
            </div>
        </div>

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.75rem; color: var(--text-dim);">
                Live Subscriber Polling Active
            </span>
            @if($customer->router && $customer->pppoe_username)
            <a href="{{ route('admin.network.pppoe.show', ['router' => $customer->router->id, 'username' => rawurlencode($customer->pppoe_username)]) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span>{{ __('customers.open_live_monitor') }}</span>
            </a>
            @endif
        </div>
    </div>

    {{-- CARD 4: FIBER INFRASTRUCTURE / OLT --}}
    <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(59, 130, 246, 0.12); color: #60a5fa; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ __('customers.fiber_infrastructure_olt') }}
                </h4>
            </div>
            <span class="rd-badge {{ $fiberInfo['olt']['status_badge'] }}" style="font-size: 0.72rem;">
                {{ $fiberInfo['olt']['status_label'] }}
            </span>
        </div>

        @if(!empty($fiberInfo['olt']['configured']))
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; font-size: 0.85rem;">
                <div>
                    <span class="saas-def-label">OLT Name</span>
                    <div class="saas-def-val" style="font-weight: 700; color: var(--cyan-fiber);">
                        @if($fiberInfo['olt']['instance'])
                            <a href="{{ route('admin.olt.show', $fiberInfo['olt']['instance']) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                                {{ $fiberInfo['olt']['name'] }}
                            </a>
                        @else
                            {{ $fiberInfo['olt']['name'] }}
                        @endif
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">OLT Host / IP</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono);">
                        {{ $fiberInfo['olt']['ip_address'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Vendor &amp; Model</span>
                    <div class="saas-def-val">
                        {{ $fiberInfo['olt']['vendor'] }} {{ !empty($fiberInfo['olt']['model']) ? '(' . $fiberInfo['olt']['model'] . ')' : '' }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">PON Port / Interface</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main);">
                        {{ $fiberInfo['olt']['pon_port'] }}
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">Board / Slot / Port</span>
                    <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.82rem;">
                        @php 
                            $bsp = $fiberInfo['olt']['board_slot_port'] ?? null; 
                            $bspSlot = $bsp['slot'] ?? ($fiberInfo['olt']['slot'] ?? null);
                            $bspPort = $bsp['port'] ?? ($fiberInfo['olt']['port_number'] ?? null);
                            $bspBoard = $bsp['board'] ?? ($fiberInfo['olt']['board'] ?? null);
                        @endphp
                        @if(!empty($bspSlot) && $bspSlot !== '—' && !empty($bspPort) && $bspPort !== '—')
                            @if(!empty($bspBoard) && $bspBoard !== '—')Board {{ $bspBoard }} / @endif Slot {{ $bspSlot }} / Port {{ $bspPort }}
                        @else
                            {{ $fiberInfo['olt']['pon_port'] ?? 'Not Assigned' }}
                        @endif
                    </div>
                </div>

                <div>
                    <span class="saas-def-label">POP Location</span>
                    <div class="saas-def-val">
                        {{ $fiberInfo['olt']['pop'] ?? ($fiberInfo['olt']['pop_name'] ?? '—') }}
                    </div>
                </div>
            </div>
        @else
            <div style="padding: 1.5rem 1rem; text-align: center; color: var(--text-dim);">
                <div style="font-size: 1.5rem; margin-bottom: 0.35rem; opacity: 0.6;">🌐</div>
                <div style="font-weight: 600; font-size: 0.88rem; color: var(--text-main);">OLT Uplink Not Configured</div>
                <p style="font-size: 0.78rem; margin: 0.25rem 0 0 0; line-height: 1.4;">
                    No Optical Line Terminal (OLT) or PON port has been bound to this subscriber line.
                </p>
            </div>
        @endif

        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
            <span style="font-size: 0.75rem; color: var(--text-dim);">
                {{ !empty($fiberInfo['olt']['configured']) ? 'Physical GPON/EPON uplink' : 'Fiber terminal unassigned' }}
            </span>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-infrastructure');" style="font-size: 0.76rem; padding: 0.2rem 0.6rem;">
                <span>{{ __('customers.onu_details') }}</span> &rarr;
            </button>
        </div>
    </div>
</div>
