@extends('layouts.app')

@section('title', 'Import Customer — ' . $username)

@section('content')
<!-- Page Header -->
<div class="subscriber-registration-header mb-4">
    <div>
        <nav class="breadcrumb-nav" style="margin-bottom: 0.4rem;">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <span class="breadcrumb-separator">/</span>
            <a href="{{ route('admin.customers.index') }}">Customers</a>
            <span class="breadcrumb-separator">/</span>
            <a href="{{ route('admin.customers.import-mikrotik.index', ['router_id' => $router->id]) }}">MikroTik Import</a>
            <span class="breadcrumb-separator">/</span>
            <span style="color: var(--text-main); font-weight: 600;">{{ $username }}</span>
        </nav>
        <div class="d-flex align-items-center gap-2">
            <h1 class="page-title" style="margin: 0; font-size: 1.65rem; font-weight: 700; letter-spacing: -0.02em;">
                Import &amp; Link Customer
            </h1>
            <span class="rd-badge badge-neutral" style="border-color: rgba(6, 182, 212, 0.4); color: var(--cyan-fiber); font-size: 0.75rem;">
                {{ $username }}
            </span>
            @if($isOnline)
                <span class="rd-badge badge-success">
                    <span class="pulse-dot"></span>Live Online
                </span>
            @else
                <span class="rd-badge badge-neutral">Offline</span>
            @endif
        </div>
        <p class="page-desc" style="margin: 0.35rem 0 0 0; font-size: 0.88rem; color: var(--text-muted);">
            Create local customer billing profile for existing RouterOS account on <strong>{{ $router->name }}</strong>. RouterOS secrets are left untouched.
        </p>
    </div>
    <div>
        <a href="{{ route('admin.customers.import-mikrotik.index', ['router_id' => $router->id]) }}" class="rd-btn rd-btn-outline" style="padding: 0.65rem 1.15rem; gap: 0.5rem; display: inline-flex; align-items: center; font-size: 0.88rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Import List</span>
        </a>
    </div>
</div>

<!-- Safety Notice Banner -->
<div class="reg-card mb-4" style="background: linear-gradient(90deg, rgba(6, 182, 212, 0.1), rgba(16, 185, 129, 0.08)); border-color: rgba(6, 182, 212, 0.35); padding: 1rem 1.25rem;">
    <div class="d-flex align-items-center gap-3">
        <div style="color: var(--cyan-fiber); flex-shrink: 0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
        </div>
        <div style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5;">
            <strong style="color: var(--text-main);">Safe Import Guarantee:</strong>
            This action creates a local subscriber account and establishes the link to the existing PPPoE secret on <strong>{{ $router->name }}</strong>.
            The RouterOS secret, password, and profile <strong>will not be modified or overwritten</strong>.
        </div>
    </div>
</div>

<form action="{{ route('admin.customers.import-mikrotik.store') }}" method="POST" id="importCustomerForm">
    @csrf

    <input type="hidden" name="router_id" value="{{ $router->id }}">
    <input type="hidden" name="pppoe_username" value="{{ $username }}">
    <input type="hidden" name="mikrotik_profile" value="{{ $mikrotikProfile }}">

    <div class="subscriber-registration-grid">
        <!-- ========================================== -->
        <!-- LEFT COLUMN: MikroTik Telemetry & Identity -->
        <!-- ========================================== -->
        <div style="display: flex; flex-direction: column; gap: 1.75rem;">
            
            <!-- 1. LIVE MIKROTIK PPPoE TELEMETRY (READ-ONLY) -->
            <div class="reg-card">
                <div class="reg-card-header d-flex justify-content-between align-items-center">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-cyan">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div>
                            <div class="reg-card-title">Live RouterOS PPPoE Telemetry</div>
                            <div class="reg-card-subtitle">Existing credentials safely discovered from MikroTik (Read-Only)</div>
                        </div>
                    </div>
                    <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-size: 0.75rem;">
                        {{ $router->name }}
                    </span>
                </div>

                <div class="reg-card-body">
                    <div class="reg-fields-grid">
                        <!-- PPPoE Username -->
                        <div class="reg-form-group">
                            <label class="reg-label">PPPoE Username</label>
                            <input 
                                type="text" 
                                class="reg-input font-mono" 
                                value="{{ $username }}" 
                                readonly 
                                style="background: rgba(0, 0, 0, 0.35); color: var(--cyan-fiber); font-weight: 700; cursor: not-allowed;"
                            >
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                                Retrieved from <code>/ppp/secret</code> on {{ $router->name }}
                            </span>
                        </div>

                        <!-- MikroTik Profile -->
                        <div class="reg-form-group">
                            <label class="reg-label">MikroTik RouterOS Profile</label>
                            <input 
                                type="text" 
                                class="reg-input font-mono" 
                                value="{{ $mikrotikProfile }}" 
                                readonly 
                                style="background: rgba(0, 0, 0, 0.35); color: var(--text-main); font-weight: 600; cursor: not-allowed;"
                            >
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                                Active profile assigned on the router
                            </span>
                        </div>

                        <!-- Assigned / Remote IP -->
                        <div class="reg-form-group">
                            <label class="reg-label">Assigned / Remote IP Address</label>
                            <input 
                                type="text" 
                                name="ip_address" 
                                class="reg-input font-mono" 
                                value="{{ old('ip_address', $assignedIp) }}" 
                                placeholder="Dynamic / Auto DHCP"
                            >
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                                Pre-filled from live session (editable for local records)
                            </span>
                        </div>

                        <!-- MAC / Caller ID -->
                        <div class="reg-form-group">
                            <label class="reg-label">MAC / Caller ID</label>
                            <input 
                                type="text" 
                                name="mac_address" 
                                class="reg-input font-mono" 
                                value="{{ old('mac_address', $macAddress) }}" 
                                placeholder="Any / Unrestricted"
                            >
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                                Pre-filled from active session
                            </span>
                        </div>

                        <!-- Live Connection State -->
                        <div class="reg-form-group">
                            <label class="reg-label">Live Connection State</label>
                            <div style="padding: 0.65rem 0.85rem; background: rgba(0,0,0,0.25); border-radius: var(--radius-sm); border: 1px solid rgba(255,255,255,0.06); display: flex; align-items: center; justify-content: space-between;">
                                <div class="d-flex align-items-center gap-2">
                                    @if($isOnline)
                                        <span class="rd-badge badge-success"><span class="pulse-dot"></span>Online</span>
                                        <span style="font-size: 0.8rem; color: var(--text-muted); font-family: var(--font-mono);">
                                            Uptime: {{ $sessionUptime ?? 'Active' }}
                                        </span>
                                    @else
                                        <span class="rd-badge badge-neutral">Offline</span>
                                        <span style="font-size: 0.8rem; color: var(--text-dim);">No active session</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- PPPoE Password Safety Display -->
                        <div class="reg-form-group">
                            <label class="reg-label">MikroTik PPPoE Password</label>
                            <div style="padding: 0.65rem 0.85rem; background: rgba(0,0,0,0.25); border-radius: var(--radius-sm); border: 1px solid rgba(255,255,255,0.06); display: flex; align-items: center; gap: 0.5rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <span style="font-size: 0.85rem; font-weight: 600; color: #a78bfa;">
                                    Existing RouterOS Credential — Not Modified
                                </span>
                            </div>
                            <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                                RouterOS password is kept intact. No re-entry or replacement required.
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. LOCAL SUBSCRIBER IDENTITY & CONTACT -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-blue">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div>
                            <div class="reg-card-title">Local Customer Information</div>
                            <div class="reg-card-subtitle">Customer contact info and installation premises (Local ISP Database Only)</div>
                        </div>
                    </div>
                </div>

                <div class="reg-card-body">
                    <div class="reg-fields-grid">
                        <!-- Customer Code -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="customer_code">
                                <span>Customer ID / Code <span class="reg-req">*</span></span>
                            </label>
                            <input 
                                type="text" 
                                name="customer_code" 
                                id="customer_code" 
                                class="reg-input font-mono @error('customer_code') is-invalid @enderror" 
                                value="{{ old('customer_code', $suggestedCode) }}" 
                                required
                                placeholder="RNG-1001"
                                style="font-weight: 700; letter-spacing: 0.04em;"
                            >
                            @error('customer_code')
                            <div class="reg-error-msg"><span>{{ $message }}</span></div>
                            @enderror
                        </div>

                        <!-- Full Name -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="full_name">
                                <span>Full Name <span class="reg-req">*</span></span>
                            </label>
                            <input 
                                type="text" 
                                name="full_name" 
                                id="full_name" 
                                class="reg-input @error('full_name') is-invalid @enderror" 
                                placeholder="e.g. Mohammad Rahim" 
                                value="{{ old('full_name', $secret['comment'] ?? $username) }}" 
                                required
                            >
                            @error('full_name')
                            <div class="reg-error-msg"><span>{{ $message }}</span></div>
                            @enderror
                        </div>

                        <!-- Primary Mobile -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="phone">
                                <span>Primary Mobile <span class="reg-req">*</span></span>
                            </label>
                            <input 
                                type="text" 
                                name="phone" 
                                id="phone" 
                                class="reg-input font-mono @error('phone') is-invalid @enderror" 
                                placeholder="017XXXXXXXX" 
                                value="{{ old('phone') }}" 
                                required
                            >
                            @error('phone')
                            <div class="reg-error-msg"><span>{{ $message }}</span></div>
                            @enderror
                        </div>

                        <!-- Alternative Phone -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="alt_phone">Alternative Phone</label>
                            <input 
                                type="text" 
                                name="alt_phone" 
                                id="alt_phone" 
                                class="reg-input font-mono @error('alt_phone') is-invalid @enderror" 
                                placeholder="Optional secondary number" 
                                value="{{ old('alt_phone') }}"
                            >
                        </div>

                        <!-- Email -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="email">Email Address</label>
                            <input 
                                type="email" 
                                name="email" 
                                id="email" 
                                class="reg-input @error('email') is-invalid @enderror" 
                                placeholder="subscriber@example.com" 
                                value="{{ old('email') }}"
                            >
                        </div>

                        <!-- NID / Passport -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="nid_number">NID / Passport Number</label>
                            <input 
                                type="text" 
                                name="nid_number" 
                                id="nid_number" 
                                class="reg-input font-mono @error('nid_number') is-invalid @enderror" 
                                placeholder="National ID / Passport" 
                                value="{{ old('nid_number') }}"
                            >
                        </div>

                        <!-- Coverage Area -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="area_id">
                                <span>Coverage Area / Zone <span class="reg-req">*</span></span>
                            </label>
                            <select name="area_id" id="area_id" class="reg-select @error('area_id') is-invalid @enderror" required>
                                <option value="">-- Select Distribution Zone --</option>
                                @foreach($areas as $area)
                                    <option value="{{ $area->id }}" {{ old('area_id') == $area->id ? 'selected' : '' }}>
                                        {{ $area->name }} {{ $area->code ? "({$area->code})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('area_id')
                            <div class="reg-error-msg"><span>{{ $message }}</span></div>
                            @enderror
                        </div>

                        <!-- Installation Address -->
                        <div class="reg-form-group full-width">
                            <label class="reg-label" for="installation_address">Physical Installation Address</label>
                            <textarea 
                                name="installation_address" 
                                id="installation_address" 
                                rows="2" 
                                class="reg-textarea @error('installation_address') is-invalid @enderror" 
                                placeholder="Apartment / Road / House / Floor details"
                            >{{ old('installation_address') }}</textarea>
                        </div>

                        <!-- Internal Notes -->
                        <div class="reg-form-group full-width">
                            <label class="reg-label" for="notes">Internal Notes</label>
                            <textarea 
                                name="notes" 
                                id="notes" 
                                rows="2" 
                                class="reg-textarea @error('notes') is-invalid @enderror" 
                                placeholder="Any operational or billing notes regarding this imported customer"
                            >{{ old('notes', 'Imported from MikroTik router: ' . $router->name . ' on ' . now()->format('Y-m-d')) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ========================================== -->
        <!-- RIGHT COLUMN: Package Mapping & Billing    -->
        <!-- ========================================== -->
        <div style="display: flex; flex-direction: column; gap: 1.75rem;">

            <!-- 3. PACKAGE / MIKROTIK PROFILE MAPPING -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-emerald">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                        <div>
                            <div class="reg-card-title">Package &amp; Profile Mapping</div>
                            <div class="reg-card-subtitle">Map MikroTik bandwidth profile to local ISP billing plan</div>
                        </div>
                    </div>
                </div>

                <div class="reg-card-body">
                    <!-- Profile vs Package Detection Alert -->
                    <div class="p-3 mb-3" style="background: rgba(0, 0, 0, 0.25); border-radius: var(--radius-sm); border: 1px solid rgba(255, 255, 255, 0.08);">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span style="font-size: 0.8rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">RouterOS Profile</span>
                            <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); font-size: 0.82rem;">
                                {{ $mikrotikProfile }}
                            </span>
                        </div>

                        @if($isAutoMatched && $matchedPackage)
                            <div class="d-flex align-items-center gap-2 mt-2 pt-2 border-top" style="border-color: rgba(255,255,255,0.06) !important;">
                                <span class="rd-badge badge-success" style="font-size: 0.72rem;">✓ Auto Matched</span>
                                <span style="font-size: 0.82rem; color: var(--text-main);">
                                    Local Billing Package: <strong>{{ $matchedPackage->name }}</strong> ({{ $matchedPackage->speed_mbps }} Mbps &bull; {{ setting('currency_symbol', '৳') }}{{ number_format($matchedPackage->price, 0) }})
                                </span>
                            </div>
                        @else
                            <div class="d-flex align-items-center gap-2 mt-2 pt-2 border-top" style="border-color: rgba(255,255,255,0.06) !important;">
                                <span class="rd-badge badge-neutral" style="color: #fbbf24; border-color: rgba(245,158,11,0.3); font-size: 0.72rem;">No Auto-Match</span>
                                <span style="font-size: 0.82rem; color: var(--text-muted);">
                                    No local package mapping exists for RouterOS profile <strong>"{{ $mikrotikProfile }}"</strong>. Select a local billing package or leave it unmapped.
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Explicit Profile Safety Notice -->
                    <div class="p-2.5 mb-3" style="background: rgba(245, 158, 11, 0.08); border-radius: var(--radius-sm); border: 1px solid rgba(245, 158, 11, 0.25); font-size: 0.8rem; color: #fbbf24; line-height: 1.45;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: inline; vertical-align: -2px; margin-right: 0.25rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <strong>Notice:</strong> Selecting a local billing package during import affects local billing records only. The existing MikroTik profile will not be modified.
                    </div>

                    <!-- Local Package Selector -->
                    <div class="reg-form-group mb-3">
                        <label class="reg-label" for="package_id">
                            <span>Local Billing Package</span>
                        </label>
                        <select name="package_id" id="package_id" class="reg-select" onchange="onPackageChange(this)">
                            <option value="">-- Leave Unmapped Temporarily --</option>
                            @foreach($packages as $pkg)
                                <option 
                                    value="{{ $pkg->id }}" 
                                    data-price="{{ $pkg->price }}" 
                                    data-speed="{{ $pkg->speed_mbps }}"
                                    {{ old('package_id', $matchedPackage?->id) == $pkg->id ? 'selected' : '' }}
                                >
                                    {{ $pkg->name }} — {{ $pkg->speed_mbps }} Mbps ({{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 2) }}/mo)
                                </option>
                            @endforeach
                        </select>
                        <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                            You may map a billing package now or leave it unmapped for later.
                        </span>
                    </div>

                    @if(! $isAutoMatched)
                    <!-- Optional Future Mapping Checkbox (Requirement 6) -->
                    <div class="reg-form-group mb-3" id="future-mapping-group" style="display: {{ old('package_id') ? 'block' : 'none' }};">
                        <label style="display: flex; align-items: flex-start; gap: 0.6rem; cursor: pointer; padding: 0.65rem 0.85rem; background: rgba(0,0,0,0.25); border-radius: var(--radius-sm); border: 1px solid rgba(255,255,255,0.08);">
                            <input type="checkbox" name="save_future_mapping" id="save_future_mapping" value="1" {{ old('save_future_mapping') ? 'checked' : '' }} style="accent-color: var(--primary); margin-top: 0.2rem;">
                            <span style="font-size: 0.82rem; color: var(--text-main); line-height: 1.4;">
                                Use this package automatically for future <strong>"{{ $mikrotikProfile }}"</strong> imports on this router
                            </span>
                        </label>
                    </div>
                    @endif

                    <!-- Custom Monthly Rate -->
                    <div class="reg-form-group mb-3">
                        <label class="reg-label" for="monthly_bill">
                            <span>Monthly Rate ({{ setting('currency_symbol', '৳') }})</span>
                        </label>
                        <input 
                            type="number" 
                            step="0.01" 
                            name="monthly_bill" 
                            id="monthly_bill" 
                            class="reg-input font-mono" 
                            value="{{ old('monthly_bill', $matchedPackage?->price) }}" 
                            placeholder="0.00"
                        >
                        <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                            Leave blank to automatically use package price.
                        </span>
                    </div>

                    <!-- Billing Cycle Day -->
                    <div class="reg-form-group mb-3">
                        <label class="reg-label" for="billing_cycle_day">
                            <span>Billing Cycle Day (1–28) <span class="reg-req">*</span></span>
                        </label>
                        <input 
                            type="number" 
                            name="billing_cycle_day" 
                            id="billing_cycle_day" 
                            class="reg-input font-mono" 
                            min="1" 
                            max="28" 
                            value="{{ old('billing_cycle_day', 1) }}" 
                            required
                        >
                    </div>

                    <!-- Dates Row -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="reg-label" for="connection_date">Connection Date</label>
                            <input 
                                type="date" 
                                name="connection_date" 
                                id="connection_date" 
                                class="reg-input font-mono" 
                                value="{{ old('connection_date', date('Y-m-d')) }}"
                            >
                        </div>
                        <div class="col-6">
                            <label class="reg-label" for="expiry_date">Billing Expiry</label>
                            <input 
                                type="date" 
                                name="expiry_date" 
                                id="expiry_date" 
                                class="reg-input font-mono" 
                                value="{{ old('expiry_date', date('Y-m-d', strtotime('+1 month'))) }}"
                            >
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. SUBSCRIBER SELF-SERVICE PORTAL ACCESS -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-cyan">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                        </div>
                        <div>
                            <div class="reg-card-title">Customer Portal Account</div>
                            <div class="reg-card-subtitle">Optional self-service web login for bill payments and invoices</div>
                        </div>
                    </div>
                </div>

                <div class="reg-card-body">
                    <div class="mb-3">
                        <label class="d-flex align-items-center gap-2" style="cursor: pointer;">
                            <input type="checkbox" name="create_portal_account" value="1" id="create_portal_account" onchange="togglePortalPass(this)" {{ old('create_portal_account') ? 'checked' : '' }}>
                            <span style="font-size: 0.88rem; color: var(--text-main); font-weight: 600;">Enable Self-Service Customer Portal Account</span>
                        </label>
                        <span style="font-size: 0.75rem; color: var(--text-dim); display: block; margin-top: 0.25rem;">
                            Allows customer to log in at <code>/login</code> to view bills and pay online.
                        </span>
                    </div>

                    <div id="portal-password-group" style="display: {{ old('create_portal_account') ? 'block' : 'none' }};">
                        <label class="reg-label" for="portal_password">Portal Web Login Password</label>
                        <div class="pw-toggle-wrap">
                            <input 
                                type="password" 
                                name="portal_password" 
                                id="portal_password" 
                                class="reg-input pw-toggle-input" 
                                placeholder="Optional: leave blank to auto-generate"
                            >
                            <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show password" title="Show password" tabindex="-1">
                                <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        <span style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">
                            This is ONLY for the web portal. It does NOT touch MikroTik PPPoE.
                        </span>
                    </div>
                </div>
            </div>

            <!-- 5. FINAL SUBMIT ACTION -->
            <div class="reg-card p-3" style="border-color: rgba(6, 182, 212, 0.35); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);">
                <div class="d-flex flex-column gap-2">
                    <button 
                        type="submit" 
                        class="rd-btn rd-btn-primary w-100 justify-content-center" 
                        id="import-submit-btn"
                        style="padding: 0.85rem 1.5rem; font-size: 1rem; font-weight: 700; gap: 0.6rem;"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                        </svg>
                        <span>Import &amp; Link Customer</span>
                    </button>

                    <div style="font-size: 0.75rem; color: var(--text-dim); text-align: center; line-height: 1.4;">
                        Safe Action &bull; No write operations will be performed against RouterOS
                    </div>
                </div>
            </div>

        </div>
    </div>
</form>

<script>
function onPackageChange(select) {
    const selectedOption = select.options[select.selectedIndex];
    const price = selectedOption.getAttribute('data-price');
    const monthlyBillInput = document.getElementById('monthly_bill');
    if (price && monthlyBillInput) {
        monthlyBillInput.value = price;
    }
    const futureGroup = document.getElementById('future-mapping-group');
    if (futureGroup) {
        futureGroup.style.display = select.value ? 'block' : 'none';
    }
}

function togglePortalPass(checkbox) {
    const group = document.getElementById('portal-password-group');
    if (group) {
        group.style.display = checkbox.checked ? 'block' : 'none';
    }
}
</script>
@endsection
