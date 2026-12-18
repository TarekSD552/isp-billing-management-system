@extends('layouts.customer')

@section('title', __('portal.internet_status_title'))

@section('content')
<div class="page-header" style="margin-bottom: 2rem;">
    <div>
        <h1 class="page-title">{{ __('portal.internet_status_title') }}</h1>
        <p class="page-desc">{{ __('portal.internet_status_desc') }}</p>
    </div>

    <a href="{{ route('customer.dashboard') }}" class="rd-btn rd-btn-outline">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        {{ __('portal.back_to_dashboard') }}
    </a>
</div>

<!-- Main Diagnostic Banner -->
<div class="rd-card" style="margin-bottom: 1.5rem; background: var(--bg-card); border-left: 4px solid {{ $network['status'] === 'online' ? 'var(--success)' : ($network['status'] === 'suspended' ? 'var(--danger)' : '#f59e0b') }};">
    <div class="rd-card-body" style="display: flex; justify-content: space-between; align-items: center; padding: 1.75rem 2rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.35rem;">
                @if($network['status'] === 'online')
                    <span class="pulse-dot"></span>
                    <span style="font-size: 1.5rem; font-weight: 800; color: var(--success);">{{ __('portal.broadband_line_online') }}</span>
                @elseif($network['status'] === 'suspended')
                    <span style="font-size: 1.5rem; font-weight: 800; color: var(--danger);">{{ __('portal.line_admin_suspended') }}</span>
                @elseif($network['status'] === 'offline')
                    <span style="font-size: 1.5rem; font-weight: 800; color: var(--text-muted);">{{ __('portal.subscriber_offline') }}</span>
                @elseif($network['status'] === 'not_connected')
                    <span style="font-size: 1.5rem; font-weight: 800; color: #f59e0b;">{{ __('portal.not_connected') }}</span>
                @elseif($network['status'] === 'not_configured')
                    <span style="font-size: 1.5rem; font-weight: 800; color: var(--text-muted);">{{ __('portal.not_configured') }}</span>
                @else
                    <span style="font-size: 1.5rem; font-weight: 800; color: #f59e0b;">{{ $network['label'] ?? __('portal.no_data_available') }}</span>
                @endif
                <span class="rd-badge {{ $network['badge'] ?? 'badge-secondary' }}">{{ $network['label'] ?? 'Unknown' }}</span>
            </div>
            <p style="margin: 0; color: var(--text-muted); font-size: 0.9rem;">{{ $network['details'] ?? __('portal.diagnostic_queried') }}</p>
        </div>

        @if($network['status'] === 'online' && !empty($network['uptime']))
        <div style="text-align: right;">
            <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.05em;">{{ __('portal.session_uptime') }}</span>
            <div style="font-family: var(--font-mono); font-size: 1.35rem; font-weight: 700; color: var(--cyan-fiber);">{{ $network['uptime'] }}</div>
        </div>
        @endif
    </div>
</div>

<!-- Grid with Network Parameters & Optical Connection -->
<div class="rd-grid-responsive rd-grid-2col">
    <!-- Gateway & Credentials -->
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a1.5 1.5 0 011.2-.6h10.1a1.5 1.5 0 011.2.6l2.6 3.45a4.5 4.5 0 01.9 2.7" />
                </svg>
                <span>{{ __('portal.gateway_credentials') }}</span>
            </div>
        </div>
        <div class="rd-card-body" style="padding: 0;">
            <div style="display: flex; flex-direction: column;">
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.connection_type') }}</span>
                    <span style="font-weight: 700; color: var(--text-main); font-size: 0.85rem;">{{ strtoupper($customer->connection_type ?: 'PPPoE') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.pppoe_hotspot_username') }}</span>
                    <span style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); font-size: 0.85rem;">{{ $customer->pppoe_username ?: ($customer->hotspot_username ?: __('portal.not_configured')) }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.live_ip_address') }}</span>
                    <span style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); font-size: 0.85rem;">{{ $network['ip'] ?? ($customer->ip_address ?: 'Not Connected / Dynamic') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.mac_caller_id') }}</span>
                    <span style="font-family: var(--font-mono); font-weight: 600; color: var(--text-muted); font-size: 0.85rem;">{{ $network['mac'] ?? ($customer->mac_address ?: 'N/A') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.assigned_edge_router') }}</span>
                    <span style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">{{ $customer->router->name ?? ($network['router_name'] ?? __('portal.not_configured')) }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem;">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.coverage_zone_area') }}</span>
                    <span style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">{{ $customer->area->name ?? 'Standard Zone' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Fiber Optical Infrastructure Card -->
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
                </svg>
                <span>{{ __('portal.optical_fiber_equipment') }}</span>
            </div>
        </div>
        <div class="rd-card-body" style="padding: 0;">
            <div style="display: flex; flex-direction: column;">
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.upstream_olt_device') }}</span>
                    <span style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">{{ $customer->olt->name ?? __('portal.not_configured') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.pon_fiber_port') }}</span>
                    <span style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); font-size: 0.85rem;">{{ $customer->pon_port ?: __('portal.not_configured') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.onu_serial_number') }}</span>
                    <span style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); font-size: 0.85rem;">{{ $customer->onu->serial_number ?? __('portal.not_configured') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-subtle);">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.optical_rx_power') }}</span>
                    <span style="font-family: var(--font-mono); font-weight: 600; color: {{ isset($customer->onu->rx_power) ? 'var(--success)' : 'var(--text-muted)' }}; font-size: 0.85rem;">
                        {{ isset($customer->onu->rx_power) ? $customer->onu->rx_power . ' dBm' : __('portal.no_data_available') }}
                    </span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 0.85rem 1.25rem;">
                    <span style="color: var(--text-muted); font-size: 0.85rem;">{{ __('portal.optical_tx_power') }}</span>
                    <span style="font-family: var(--font-mono); font-weight: 600; color: {{ isset($customer->onu->tx_power) ? 'var(--cyan-fiber)' : 'var(--text-muted)' }}; font-size: 0.85rem;">
                        {{ isset($customer->onu->tx_power) ? $customer->onu->tx_power . ' dBm' : __('portal.no_data_available') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
