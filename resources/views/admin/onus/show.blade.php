@extends('layouts.app')

@section('title', 'ONU ' . $onu->serial_number . ' Details')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h1 class="page-title" style="font-family: var(--font-mono); margin-bottom: 0;">{{ $onu->serial_number }}</h1>
                @if($onu->status === 'online')
                    <span class="rd-badge badge-success">
                        <span class="pulse-dot"></span> Online
                    </span>
                @elseif($onu->status === 'active')
                    <span class="rd-badge badge-info">Active</span>
                @elseif($onu->status === 'disabled')
                    <span class="rd-badge badge-danger">Disabled</span>
                @else
                    <span class="rd-badge badge-neutral">Offline</span>
                @endif
            </div>
            <p class="page-desc" style="margin-top: 0.25rem; margin-bottom: 0;">{{ $onu->name ?: 'Optical Network Unit' }} | MAC: <span style="font-family: var(--font-mono);">{{ $onu->mac_address ?: 'N/A' }}</span></p>
        </div>
    </div>

    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <form action="{{ route('admin.onus.refresh-optical', $onu) }}" method="POST" style="display: inline;">
            @csrf
            <button type="submit" class="rd-btn rd-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Poll Optical Telemetry</span>
            </button>
        </form>

        <a href="{{ route('admin.onus.edit', $onu) }}" class="rd-btn rd-btn-outline">Edit</a>

        <form action="{{ route('admin.onus.destroy', $onu) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this ONU?');" style="display: inline;">
            @csrf
            @method('DELETE')
            <button type="submit" class="rd-btn rd-btn-danger">Delete</button>
        </form>
    </div>
</div>

<!-- Optical Health KPI Cards -->
<div class="stat-grid mb-4">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">RX Optical Power</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.5rem;">
            @if($onu->rx_power !== null)
                {{ $onu->rx_power }} <span style="font-size: 0.9rem; font-weight: 500;">dBm</span>
            @else
                <span style="color: var(--text-dim); font-size: 1.1rem;">No Data Available</span>
            @endif
        </div>
        <div class="stat-subtext">
            @php $q = $onu->signal_quality; @endphp
            @if($q === 'Excellent' || $q === 'Good')
                <span class="rd-badge badge-success">{{ $q }} (-15 to -24 dBm)</span>
            @elseif($q === 'Warning')
                <span class="rd-badge badge-warning">Warning Signal (-25 to -27 dBm)</span>
            @elseif($q === 'Critical')
                <span class="rd-badge badge-danger">Critical Signal</span>
            @else
                <span class="text-dim">Telemetry not synced</span>
            @endif
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">TX Optical Power</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.5rem;">
            @if($onu->tx_power !== null)
                {{ $onu->tx_power }} <span style="font-size: 0.9rem; font-weight: 500;">dBm</span>
            @else
                <span style="color: var(--text-dim); font-size: 1.1rem;">Not Available</span>
            @endif
        </div>
        <div class="stat-subtext">Laser transmit level</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Hardware Telemetry</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.25rem;">
            @if($onu->temperature !== null)
                {{ $onu->temperature }}°C
            @else
                <span style="color: var(--text-dim); font-size: 1.05rem;">N/A</span>
            @endif
            <span style="color: var(--text-dim); font-size: 0.9rem; font-weight: 400; margin-left: 0.5rem;">
                {{ $onu->voltage !== null ? "({$onu->voltage}V)" : '' }}
            </span>
        </div>
        <div class="stat-subtext">
            Distance: {{ $onu->distance_meters !== null ? "{$onu->distance_meters}m" : 'No Data' }}
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Last Activity</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.15rem;">
            {{ $onu->last_seen_at ? $onu->last_seen_at->diffForHumans() : 'Never Polled' }}
        </div>
        <div class="stat-subtext">
            Uptime: {{ $onu->uptime ?: 'N/A' }}
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">
    <!-- Subscriber Binding Card -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
                Assigned Customer
            </h2>
        </div>
        <div class="rd-card-body">
            @if($onu->customer)
                <div style="margin-bottom: 1.25rem;">
                    <div style="font-size: 1.15rem; font-weight: 700; color: var(--text-main);">
                        <a href="{{ route('admin.customers.show', $onu->customer) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                            {{ $onu->customer->full_name }}
                        </a>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                        ID: <strong>{{ $onu->customer->customer_code }}</strong> | Phone: {{ $onu->customer->phone }}
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.85rem; background: rgba(255, 255, 255, 0.03); padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.25rem;">
                    <div>
                        <span class="text-dim">PPPoE User:</span><br>
                        <strong style="font-family: var(--font-mono);">{{ $onu->customer->pppoe_username }}</strong>
                    </div>
                    <div>
                        <span class="text-dim">Line Status:</span><br>
                        <span class="rd-badge {{ $onu->customer->status === 'active' ? 'badge-success' : 'badge-danger' }}">
                            {{ ucfirst($onu->customer->status) }}
                        </span>
                    </div>
                    <div>
                        <span class="text-dim">Internet Package:</span><br>
                        <strong>{{ $onu->customer->package?->name ?? 'None' }}</strong>
                    </div>
                    <div>
                        <span class="text-dim">Installation Addr:</span><br>
                        <span>{{ $onu->customer->installation_address ?: 'Not specified' }}</span>
                    </div>
                </div>

                <form action="{{ route('admin.onus.unassign', $onu) }}" method="POST" onsubmit="return confirm('Disconnect this ONU from the customer?');">
                    @csrf
                    <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="width: 100%;">
                        Unassign Customer
                    </button>
                </form>
            @else
                <p style="color: var(--text-muted); font-size: 0.88rem; margin-bottom: 1.25rem;">
                    This ONU is not currently bound to any active customer. Select a customer below to bind:
                </p>

                <form action="{{ route('admin.onus.assign', $onu) }}" method="POST">
                    @csrf
                    <div style="margin-bottom: 1rem;">
                        <label class="rd-label">Select Customer</label>
                        <select name="customer_id" class="rd-select" required>
                            <option value="">Choose customer...</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">
                                    {{ $c->full_name }} ({{ $c->customer_code }} - {{ $c->pppoe_username }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <label class="rd-label">Override PON Port (Optional)</label>
                        <input type="text" name="pon_port_name" class="rd-input" placeholder="e.g. EPON0/2" value="{{ $onu->pon_port_name }}">
                    </div>
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm" style="width: 100%;">
                        Assign to Selected Customer
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- OLT & PON Uplink Card -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                </svg>
                OLT & Distribution Info
            </h2>
        </div>
        <div class="rd-card-body">
            <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.88rem;">
                <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                    <span class="text-dim">Assigned OLT:</span>
                    @if($onu->olt)
                        <a href="{{ route('admin.olt.show', $onu->olt) }}" style="color: var(--cyan-fiber); font-weight: 700; text-decoration: none;">
                            {{ $onu->olt->name }} ({{ $onu->olt->vendor }})
                        </a>
                    @else
                        <span class="text-dim">None</span>
                    @endif
                </div>

                <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                    <span class="text-dim">PON Port Name:</span>
                    <strong style="font-family: var(--font-mono); color: var(--text-main);">{{ $onu->pon_port_name ?: 'N/A' }}</strong>
                </div>

                <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                    <span class="text-dim">Coverage Area:</span>
                    <span>{{ $onu->area?->name ?? 'Unassigned Area' }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                    <span class="text-dim">Device Model:</span>
                    <span>{{ $onu->brand ?: 'Generic' }} {{ $onu->model }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-subtle);">
                    <span class="text-dim">Firmware Version:</span>
                    <span>{{ $onu->firmware_version ?: 'N/A' }}</span>
                </div>

                @if($onu->notes)
                <div style="margin-top: 0.5rem; background: rgba(255, 255, 255, 0.02); padding: 0.75rem; border-radius: var(--radius-sm);">
                    <span class="text-dim" style="font-size: 0.78rem;">Field Notes:</span>
                    <p style="margin-top: 0.25rem; font-size: 0.85rem; color: var(--text-muted);">{{ $onu->notes }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
