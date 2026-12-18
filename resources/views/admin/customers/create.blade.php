@extends('layouts.app')

@section('title', 'Register Customer')

@section('content')
<!-- Page Header -->
<div class="subscriber-registration-header">
    <div>
        <nav class="breadcrumb-nav" style="margin-bottom: 0.4rem;">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <span class="breadcrumb-separator">/</span>
            <a href="{{ route('admin.customers.index') }}">Customers</a>
            <span class="breadcrumb-separator">/</span>
            <span style="color: var(--text-main); font-weight: 600;">Register Customer</span>
        </nav>
        <h1 class="page-title" style="margin: 0; font-size: 1.65rem; font-weight: 700; letter-spacing: -0.02em;">Register New Customer</h1>
        <p class="page-desc" style="margin: 0.35rem 0 0 0; font-size: 0.88rem; color: var(--text-muted);">Create customer profile, assign bandwidth package, and configure network credentials</p>
    </div>
    <div>
        <a href="{{ route('admin.customers.index') }}" class="rd-btn rd-btn-outline" style="padding: 0.65rem 1.15rem; gap: 0.5rem; display: inline-flex; align-items: center; font-size: 0.88rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Customers</span>
        </a>
    </div>
</div>

<form action="{{ route('admin.customers.store') }}" method="POST" id="registerSubscriberForm">
    @csrf

    <div class="subscriber-registration-grid">
        <!-- ========================================== -->
        <!-- LEFT COLUMN: Profile & Network Credentials -->
        <!-- ========================================== -->
        <div style="display: flex; flex-direction: column; gap: 1.75rem;">
            
            <!-- 1. Subscriber Information Card -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-blue">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <div>
                            <div class="reg-card-title">Customer Information</div>
                            <div class="reg-card-subtitle">Identity details, primary contact points, and installation premises</div>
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
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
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
                                value="{{ old('full_name') }}" 
                                required
                            >
                            @error('full_name')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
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
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Alternative Phone -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="alt_phone">
                                <span>Alternative Phone</span>
                            </label>
                            <input 
                                type="text" 
                                name="alt_phone" 
                                id="alt_phone" 
                                class="reg-input font-mono @error('alt_phone') is-invalid @enderror" 
                                placeholder="018XXXXXXXX" 
                                value="{{ old('alt_phone') }}"
                            >
                            @error('alt_phone')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Email Address -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="email">
                                <span>Email Address</span>
                            </label>
                            <input 
                                type="email" 
                                name="email" 
                                id="email" 
                                class="reg-input @error('email') is-invalid @enderror" 
                                placeholder="subscriber@domain.com" 
                                value="{{ old('email') }}"
                            >
                            @error('email')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- NID / Passport -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="nid_number">
                                <span>National ID (NID) / Passport</span>
                            </label>
                            <input 
                                type="text" 
                                name="nid_number" 
                                id="nid_number" 
                                class="reg-input font-mono @error('nid_number') is-invalid @enderror" 
                                placeholder="10 / 17 digit NID number" 
                                value="{{ old('nid_number') }}"
                            >
                            @error('nid_number')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Installation Address -->
                        <div class="reg-form-group reg-col-span-2">
                            <label class="reg-label" for="installation_address">
                                <span>Physical Installation Address</span>
                            </label>
                            <textarea 
                                name="installation_address" 
                                id="installation_address" 
                                class="reg-textarea @error('installation_address') is-invalid @enderror" 
                                rows="2" 
                                placeholder="House / Flat No., Road No., Sector / Area details..."
                            >{{ old('installation_address') }}</textarea>
                            @error('installation_address')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. PPPoE & Network Credentials Card -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-cyan">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <div class="reg-card-title">PPPoE &amp; Network Credentials</div>
                            <div class="reg-card-subtitle">Customer authentication protocol and IP/MAC network provisioning</div>
                        </div>
                    </div>
                    <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.74rem; color: var(--text-dim);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>AES Encrypted</span>
                    </span>
                </div>

                <div class="reg-card-body">
                    <div class="reg-fields-grid">
                        <!-- Assigned MikroTik Router -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="router_id">
                                <span>Assigned MikroTik Router</span>
                            </label>
                            <select name="router_id" id="router_id" class="reg-input @error('router_id') is-invalid @enderror">
                                <option value="">-- No Router Assigned --</option>
                                @if(isset($routers))
                                    @foreach($routers as $r)
                                        <option value="{{ $r->id }}" {{ old('router_id') == $r->id ? 'selected' : '' }}>
                                            {{ $r->name }} ({{ $r->ip_address }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                            @error('router_id')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Connection Protocol -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="connection_type">
                                <span>Connection Protocol <span class="reg-req">*</span></span>
                            </label>
                            <select name="connection_type" id="connection_type" class="reg-input @error('connection_type') is-invalid @enderror" required onchange="updateLiveOverview()">
                                <option value="pppoe" {{ old('connection_type', 'pppoe') == 'pppoe' ? 'selected' : '' }}>PPPoE (Broadband Dial-Up)</option>
                                <option value="hotspot" {{ old('connection_type') == 'hotspot' ? 'selected' : '' }}>Hotspot (Captive Portal)</option>
                                <option value="static" {{ old('connection_type') == 'static' ? 'selected' : '' }}>Static IP Binding (Dedicated)</option>
                            </select>
                            @error('connection_type')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Billing Cycle Day -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="billing_cycle_day">
                                <span>Billing Cycle Day <span class="reg-req">*</span></span>
                            </label>
                            <input 
                                type="number" 
                                name="billing_cycle_day" 
                                id="billing_cycle_day" 
                                class="reg-input font-mono @error('billing_cycle_day') is-invalid @enderror" 
                                value="{{ old('billing_cycle_day', 1) }}" 
                                min="1" 
                                max="28" 
                                required
                                oninput="updateLiveOverview()"
                            >
                            @error('billing_cycle_day')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- PPPoE Username -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="pppoe_username">
                                <span>PPPoE Username <span class="reg-req">*</span></span>
                            </label>
                            <input 
                                type="text" 
                                name="pppoe_username" 
                                id="pppoe_username" 
                                class="reg-input font-mono @error('pppoe_username') is-invalid @enderror" 
                                placeholder="e.g. rahim_rd01" 
                                value="{{ old('pppoe_username') }}" 
                                required
                                autocomplete="off"
                            >
                            @error('pppoe_username')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- PPPoE Password with Show/Hide Toggle -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="pppoe_password">
                                <span>PPPoE Password <span class="reg-req">*</span></span>
                            </label>
                            <div class="reg-password-wrapper">
                                <input 
                                    type="password" 
                                    name="pppoe_password" 
                                    id="pppoe_password" 
                                    class="reg-input font-mono @error('pppoe_password') is-invalid @enderror" 
                                    placeholder="Secret password" 
                                    value="{{ old('pppoe_password', '123456') }}" 
                                    required
                                    autocomplete="new-password"
                                    style="padding-right: 2.75rem;"
                                >
                                <button 
                                    type="button" 
                                    id="togglePppoePasswordBtn" 
                                    class="reg-password-toggle-btn" 
                                    onclick="togglePw(this)" 
                                    aria-label="Show password" 
                                    title="Show password"
                                    tabindex="-1"
                                >
                                    <svg id="pppoeEyeIcon" class="toggle-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z"/>
                                        <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/>
                                    </svg>
                                    <svg id="pppoeEyeSlashIcon" class="toggle-icon" style="display: none;" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                    </svg>
                                </button>
                            </div>
                            @error('pppoe_password')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Assigned IP -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="ip_address">
                                <span>Assigned IP (Optional)</span>
                            </label>
                            <input 
                                type="text" 
                                name="ip_address" 
                                id="ip_address" 
                                class="reg-input font-mono @error('ip_address') is-invalid @enderror" 
                                placeholder="10.10.X.X or 192.168.X.X" 
                                value="{{ old('ip_address') }}"
                            >
                            @error('ip_address')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- MAC Address -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="mac_address">
                                <span>MAC Address Binding (Optional)</span>
                            </label>
                            <input 
                                type="text" 
                                name="mac_address" 
                                id="mac_address" 
                                class="reg-input font-mono @error('mac_address') is-invalid @enderror" 
                                placeholder="AA:BB:CC:DD:EE:FF" 
                                value="{{ old('mac_address') }}"
                            >
                            @error('mac_address')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- RIGHT COLUMN: Package, Zone & Live Overview -->
        <!-- ============================================== -->
        <div style="display: flex; flex-direction: column; gap: 1.75rem;">
            
            <!-- 3. Package & Zone Card -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-amber">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                            </svg>
                        </div>
                        <div>
                            <div class="reg-card-title">Package &amp; Zone</div>
                            <div class="reg-card-subtitle">Bandwidth tariff, territory POP, and line status</div>
                        </div>
                    </div>
                </div>

                <div class="reg-card-body">
                    <div style="display: flex; flex-direction: column; gap: 1.35rem;">
                        
                        <!-- Select Package -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="package_id">
                                <span>Select Package <span class="reg-req">*</span></span>
                            </label>
                            <select 
                                name="package_id" 
                                id="package_id" 
                                class="reg-input @error('package_id') is-invalid @enderror" 
                                required 
                                onchange="updatePackageRate()"
                            >
                                @foreach($packages as $pkg)
                                <option 
                                    value="{{ $pkg->id }}" 
                                    data-price="{{ $pkg->price }}" 
                                    data-speed="{{ $pkg->speed_mbps }}" 
                                    data-name="{{ $pkg->name }}"
                                    {{ old('package_id') == $pkg->id ? 'selected' : '' }}
                                >
                                    {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps) — {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 0) }}
                                </option>
                                @endforeach
                            </select>
                            @error('package_id')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Custom Monthly Rate -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="monthly_bill">
                                <span>Custom Monthly Rate</span>
                            </label>
                            <input 
                                type="number" 
                                step="0.01" 
                                name="monthly_bill" 
                                id="monthly_bill" 
                                class="reg-input font-mono @error('monthly_bill') is-invalid @enderror" 
                                placeholder="Package rate default"
                                value="{{ old('monthly_bill') }}"
                                oninput="updateLiveOverview()"
                            >
                            @error('monthly_bill')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Coverage POP / Area -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="area_id">
                                <span>Coverage POP / Area <span class="reg-req">*</span></span>
                            </label>
                            <select 
                                name="area_id" 
                                id="area_id" 
                                class="reg-input @error('area_id') is-invalid @enderror" 
                                required
                                onchange="updateLiveOverview()"
                            >
                                @foreach($areas as $area)
                                <option 
                                    value="{{ $area->id }}" 
                                    data-name="{{ $area->name }}"
                                    data-code="{{ $area->code }}"
                                    {{ old('area_id') == $area->id ? 'selected' : '' }}
                                >
                                    {{ $area->name }} ({{ $area->code }})
                                </option>
                                @endforeach
                            </select>
                            @error('area_id')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Initial Status -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="status">
                                <span>Initial Status <span class="reg-req">*</span></span>
                            </label>
                            <select name="status" id="status" class="reg-input @error('status') is-invalid @enderror" required onchange="updateLiveOverview()">
                                <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>● Active Line (Immediate Service)</option>
                                <option value="pending" {{ old('status') == 'pending' ? 'selected' : '' }}>○ Pending Installation</option>
                                <option value="suspended" {{ old('status') == 'suspended' ? 'selected' : '' }}>✕ Suspended Line</option>
                            </select>
                            @error('status')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Date Range (Connection Start & Expiry) -->
                        <div class="reg-fields-grid" style="gap: 1rem;">
                            <div class="reg-form-group">
                                <label class="reg-label" for="connection_date">
                                    <span>Connection Start</span>
                                </label>
                                <input 
                                    type="date" 
                                    name="connection_date" 
                                    id="connection_date" 
                                    class="reg-input font-mono @error('connection_date') is-invalid @enderror" 
                                    value="{{ old('connection_date', date('Y-m-d')) }}"
                                >
                                @error('connection_date')
                                <div class="reg-error-msg">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                    <span>{{ $message }}</span>
                                </div>
                                @enderror
                            </div>

                            <div class="reg-form-group">
                                <label class="reg-label" for="expiry_date">
                                    <span>Billing Expiry</span>
                                </label>
                                <input 
                                    type="date" 
                                    name="expiry_date" 
                                    id="expiry_date" 
                                    class="reg-input font-mono @error('expiry_date') is-invalid @enderror" 
                                    value="{{ old('expiry_date', date('Y-m-d', strtotime('+30 days'))) }}" 
                                    onchange="updateLiveOverview()"
                                >
                                @error('expiry_date')
                                <div class="reg-error-msg">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                    <span>{{ $message }}</span>
                                </div>
                                @enderror
                            </div>
                        </div>

                        <!-- Portal Account Toggle Card -->
                        <div class="reg-portal-card" onclick="document.getElementById('create_portal_account').click()">
                            <div style="display: flex; align-items: center; gap: 0.85rem;">
                                <div style="width: 34px; height: 34px; border-radius: 9px; background: rgba(99, 102, 241, 0.14); border: 1px solid rgba(99, 102, 241, 0.28); display: flex; align-items: center; justify-content: center; color: var(--primary-light);">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <div style="font-size: 0.86rem; font-weight: 600; color: var(--text-main);">Create Customer Portal Account</div>
                                    <div style="font-size: 0.74rem; color: var(--text-dim); margin-top: 0.15rem;">Enables customer self-service login &amp; invoice tracking</div>
                                </div>
                            </div>
                            <input 
                                type="checkbox" 
                                name="create_portal_account" 
                                id="create_portal_account" 
                                value="1" 
                                style="width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer;" 
                                checked
                                onclick="event.stopPropagation(); updateLiveOverview();"
                            >
                        </div>

                        <!-- Internal Notes -->
                        <div class="reg-form-group">
                            <label class="reg-label" for="notes">
                                <span>Internal Notes</span>
                            </label>
                            <textarea 
                                name="notes" 
                                id="notes" 
                                class="reg-textarea @error('notes') is-invalid @enderror" 
                                rows="2" 
                                placeholder="Fiber core, ONU MAC/Serial, technician handover details..."
                            >{{ old('notes') }}</textarea>
                            @error('notes')
                            <div class="reg-error-msg">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                    </div>
                </div>
            </div>

            <!-- 4. Registration Summary & Connection Overview Widget -->
            <div class="reg-summary-card">
                <div class="reg-summary-header">
                    <div class="reg-summary-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Connection Overview</span>
                    </div>
                    <span class="rd-badge badge-success" id="summaryStatusBadge">Active Line</span>
                </div>

                <!-- KPI Tiles -->
                <div class="reg-summary-kpis">
                    <div class="reg-summary-kpi-item">
                        <div class="reg-summary-kpi-label">Monthly Rate</div>
                        <div class="reg-summary-kpi-val" style="color: var(--primary-light);">
                            {{ setting('currency_symbol', '৳') }}<span id="summaryRateDisplay">0</span>
                        </div>
                    </div>
                    <div class="reg-summary-kpi-item">
                        <div class="reg-summary-kpi-label">Allocated Speed</div>
                        <div class="reg-summary-kpi-val" style="color: var(--cyan-fiber);">
                            <span id="summarySpeedDisplay">--</span> <span style="font-size: 0.72rem; font-weight: 600; color: var(--text-dim);">Mbps</span>
                        </div>
                    </div>
                </div>

                <!-- Live Summary Breakdown Rows -->
                <div class="reg-summary-rows">
                    <div class="reg-summary-row">
                        <span class="reg-summary-row-label">Plan</span>
                        <span class="reg-summary-row-val" id="summaryPackageName">--</span>
                    </div>
                    <div class="reg-summary-row">
                        <span class="reg-summary-row-label">Coverage Area</span>
                        <span class="reg-summary-row-val" id="summaryAreaName">--</span>
                    </div>
                    <div class="reg-summary-row">
                        <span class="reg-summary-row-label">Protocol</span>
                        <span class="reg-summary-row-val font-mono" id="summaryProtocolDisplay">PPPoE</span>
                    </div>
                    <div class="reg-summary-row">
                        <span class="reg-summary-row-label">Portal Account</span>
                        <span class="reg-summary-row-val" id="summaryPortalStatus" style="color: var(--success); display: flex; align-items: center; gap: 0.25rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Enabled</span>
                        </span>
                    </div>
                </div>

                <!-- Primary Submit Action CTA -->
                <div style="margin-top: 1.5rem;">
                    <button type="submit" class="reg-submit-btn" id="submitBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Register &amp; Save Customer</span>
                    </button>
                    
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.4rem; margin-top: 0.85rem; font-size: 0.72rem; color: var(--text-dim); text-align: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>Credentials safely synced with AES-256 encrypted security</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</form>

<script>
    function updatePackageRate() {
        const pkgSelect = document.getElementById('package_id');
        if (!pkgSelect || pkgSelect.selectedIndex < 0) return;
        
        const selectedOption = pkgSelect.options[pkgSelect.selectedIndex];
        const price = selectedOption.getAttribute('data-price') || '0';
        const monthlyBillInput = document.getElementById('monthly_bill');
        
        if (monthlyBillInput && !monthlyBillInput.value) {
            monthlyBillInput.placeholder = 'Package rate: ' + Number(price).toLocaleString();
        }
        
        updateLiveOverview();
    }

    function updateLiveOverview() {
        // 1. Package & Speed
        const pkgSelect = document.getElementById('package_id');
        if (pkgSelect && pkgSelect.selectedIndex >= 0) {
            const selectedPkg = pkgSelect.options[pkgSelect.selectedIndex];
            const pkgName = selectedPkg.getAttribute('data-name') || selectedPkg.text.split('(')[0].trim();
            const pkgSpeed = selectedPkg.getAttribute('data-speed') || '--';
            const defaultPrice = selectedPkg.getAttribute('data-price') || '0';
            
            const nameElem = document.getElementById('summaryPackageName');
            if (nameElem) nameElem.textContent = pkgName;
            
            const speedElem = document.getElementById('summarySpeedDisplay');
            if (speedElem) speedElem.textContent = pkgSpeed;
            
            // Monthly Rate
            const monthlyBillInput = document.getElementById('monthly_bill');
            const finalRate = (monthlyBillInput && monthlyBillInput.value) ? monthlyBillInput.value : defaultPrice;
            const rateElem = document.getElementById('summaryRateDisplay');
            if (rateElem) rateElem.textContent = Number(finalRate).toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 2});
        }

        // 2. Area
        const areaSelect = document.getElementById('area_id');
        if (areaSelect && areaSelect.selectedIndex >= 0) {
            const selectedArea = areaSelect.options[areaSelect.selectedIndex];
            const areaNameElem = document.getElementById('summaryAreaName');
            if (areaNameElem) {
                areaNameElem.textContent = selectedArea.getAttribute('data-name') || selectedArea.text.trim();
            }
        }

        // 3. Protocol
        const protoSelect = document.getElementById('connection_type');
        if (protoSelect) {
            const protoElem = document.getElementById('summaryProtocolDisplay');
            if (protoElem) {
                const map = {
                    'pppoe': 'PPPoE',
                    'hotspot': 'Hotspot',
                    'static': 'Static IP'
                };
                protoElem.textContent = map[protoSelect.value] || protoSelect.value.toUpperCase();
            }
        }

        // 4. Status Badge
        const statusSelect = document.getElementById('status');
        const badgeElem = document.getElementById('summaryStatusBadge');
        if (statusSelect && badgeElem) {
            const val = statusSelect.value;
            if (val === 'active') {
                badgeElem.className = 'rd-badge badge-success';
                badgeElem.textContent = 'Active Line';
            } else if (val === 'pending') {
                badgeElem.className = 'rd-badge badge-warning';
                badgeElem.textContent = 'Pending Setup';
            } else {
                badgeElem.className = 'rd-badge badge-danger';
                badgeElem.textContent = 'Suspended';
            }
        }

        // 5. Portal Account Status
        const portalCheckbox = document.getElementById('create_portal_account');
        const portalStatusElem = document.getElementById('summaryPortalStatus');
        if (portalStatusElem) {
            if (portalCheckbox && portalCheckbox.checked) {
                portalStatusElem.style.color = 'var(--success)';
                portalStatusElem.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><span>Enabled</span>';
            } else {
                portalStatusElem.style.color = 'var(--text-dim)';
                portalStatusElem.innerHTML = '<span>Disabled</span>';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        updatePackageRate();
    });
</script>
@endsection
