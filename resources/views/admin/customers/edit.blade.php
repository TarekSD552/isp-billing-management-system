@extends('layouts.app')

@section('title', 'Edit Customer: ' . $customer->customer_code)

@section('content')
<!-- Page Header -->
<div class="subscriber-registration-header">
    <div style="position: relative; z-index: 1;">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; font-size: 0.82rem; color: var(--text-dim);">
            <a href="{{ route('admin.dashboard') }}" style="color: var(--text-dim); text-decoration: none;">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.customers.index') }}" style="color: var(--text-dim); text-decoration: none;">Customers</a>
            <span>/</span>
            <a href="{{ route('admin.customers.show', $customer) }}" style="color: var(--text-dim); text-decoration: none;">{{ $customer->customer_code }}</a>
            <span>/</span>
            <span style="color: var(--text-muted);">Edit</span>
        </div>
        <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
            <h1 class="page-title" style="margin-bottom: 0;">Edit Customer Profile</h1>
            <span style="font-family: var(--font-mono); font-size: 1.05rem; color: var(--primary-light); font-weight: 700; background: rgba(99, 102, 241, 0.12); padding: 0.2rem 0.65rem; border-radius: 6px; border: 1px solid rgba(99, 102, 241, 0.25);">
                {{ $customer->customer_code }}
            </span>
        </div>
        <p class="page-desc" style="margin-top: 0.35rem; margin-bottom: 0;">
            Modify {{ $customer->full_name }}'s profile, connection parameters, bandwidth plan, and billing terms.
        </p>
    </div>

    <div style="display: flex; gap: 0.75rem; position: relative; z-index: 1; flex-wrap: wrap;">
        <a href="{{ route('admin.customers.show', $customer) }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <span>View Profile</span>
        </a>
        <a href="{{ route('admin.customers.index') }}" class="rd-btn rd-btn-outline">
            &larr; Back to Directory
        </a>
    </div>
</div>

<form action="{{ route('admin.customers.update', $customer) }}" method="POST" id="editCustomerForm">
    @csrf
    @method('PUT')

    <div class="subscriber-registration-grid">
        <!-- Left Column: Identity, Contact & Connection Secrets -->
        <div style="display: flex; flex-direction: column; gap: 1.75rem;">
            
            <!-- Card 1: Customer Identity & Contact -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-blue">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="reg-card-title">Identity & Contact Information</h3>
                            <p class="reg-card-subtitle">Customer personal identification and address details</p>
                        </div>
                    </div>
                </div>

                <div class="reg-card-body">
                    <div class="reg-form-grid-2">
                        <!-- Customer Code -->
                        <div class="reg-field">
                            <label class="reg-label" for="customer_code">Customer ID / Code *</label>
                            <input 
                                type="text" 
                                name="customer_code" 
                                id="customer_code" 
                                class="reg-input @error('customer_code') is-invalid @enderror" 
                                value="{{ old('customer_code', $customer->customer_code) }}" 
                                required 
                                style="font-family: var(--font-mono); font-weight: 700;"
                            >
                            @error('customer_code')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Full Name -->
                        <div class="reg-field">
                            <label class="reg-label" for="full_name">Full Name *</label>
                            <input 
                                type="text" 
                                name="full_name" 
                                id="full_name" 
                                class="reg-input @error('full_name') is-invalid @enderror" 
                                value="{{ old('full_name', $customer->full_name) }}" 
                                required
                            >
                            @error('full_name')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Primary Phone -->
                        <div class="reg-field">
                            <label class="reg-label" for="phone">Primary Phone *</label>
                            <input 
                                type="text" 
                                name="phone" 
                                id="phone" 
                                class="reg-input @error('phone') is-invalid @enderror" 
                                value="{{ old('phone', $customer->phone) }}" 
                                required 
                                style="font-family: var(--font-mono);"
                            >
                            @error('phone')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Alternative Phone -->
                        <div class="reg-field">
                            <label class="reg-label" for="alt_phone">Alternative Phone</label>
                            <input 
                                type="text" 
                                name="alt_phone" 
                                id="alt_phone" 
                                class="reg-input @error('alt_phone') is-invalid @enderror" 
                                value="{{ old('alt_phone', $customer->alt_phone) }}" 
                                style="font-family: var(--font-mono);"
                            >
                            @error('alt_phone')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Email Address -->
                        <div class="reg-field">
                            <label class="reg-label" for="email">Email Address</label>
                            <input 
                                type="email" 
                                name="email" 
                                id="email" 
                                class="reg-input @error('email') is-invalid @enderror" 
                                value="{{ old('email', $customer->email) }}" 
                                placeholder="client@domain.com"
                            >
                            @error('email')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- National ID -->
                        <div class="reg-field">
                            <label class="reg-label" for="nid_number">National ID (NID)</label>
                            <input 
                                type="text" 
                                name="nid_number" 
                                id="nid_number" 
                                class="reg-input @error('nid_number') is-invalid @enderror" 
                                value="{{ old('nid_number', $customer->nid_number) }}" 
                                style="font-family: var(--font-mono);"
                            >
                            @error('nid_number')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Installation Address -->
                        <div class="reg-field" style="grid-column: 1 / -1;">
                            <label class="reg-label" for="installation_address">Installation Physical Address</label>
                            <textarea 
                                name="installation_address" 
                                id="installation_address" 
                                class="reg-textarea @error('installation_address') is-invalid @enderror" 
                                rows="2" 
                                placeholder="House, Road, Area details"
                            >{{ old('installation_address', $customer->installation_address) }}</textarea>
                            @error('installation_address')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Network & Connection Configuration -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-cyan">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="reg-card-title">Network & PPPoE Credentials</h3>
                            <p class="reg-card-subtitle">Router access, IP assignment and authentication secrets</p>
                        </div>
                    </div>
                </div>

                <div class="reg-card-body">
                    <div class="reg-form-grid-2">
                        <!-- Assigned MikroTik Router -->
                        <div class="reg-field">
                            <label class="reg-label" for="router_id">Assigned MikroTik Router</label>
                            <select name="router_id" id="router_id" class="reg-select @error('router_id') is-invalid @enderror">
                                <option value="">-- No Router Assigned --</option>
                                @if(isset($routers))
                                    @foreach($routers as $r)
                                        <option value="{{ $r->id }}" {{ old('router_id', $customer->router_id) == $r->id ? 'selected' : '' }}>
                                            {{ $r->name }} ({{ $r->ip_address }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                            @error('router_id')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Connection Protocol -->
                        <div class="reg-field">
                            <label class="reg-label" for="connection_type">Protocol Type *</label>
                            <select name="connection_type" id="connection_type" class="reg-select @error('connection_type') is-invalid @enderror" required>
                                <option value="pppoe" {{ old('connection_type', $customer->connection_type) === 'pppoe' ? 'selected' : '' }}>PPPoE Dial-Up</option>
                                <option value="hotspot" {{ old('connection_type', $customer->connection_type) === 'hotspot' ? 'selected' : '' }}>Hotspot Client</option>
                                <option value="static" {{ old('connection_type', $customer->connection_type) === 'static' ? 'selected' : '' }}>Static IP Route</option>
                            </select>
                            @error('connection_type')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- PPPoE Username -->
                        <div class="reg-field">
                            <label class="reg-label" for="pppoe_username">PPPoE Username *</label>
                            <input 
                                type="text" 
                                name="pppoe_username" 
                                id="pppoe_username" 
                                class="reg-input @error('pppoe_username') is-invalid @enderror" 
                                value="{{ old('pppoe_username', $customer->pppoe_username) }}" 
                                required 
                                style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber);"
                            >
                            @error('pppoe_username')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- PPPoE Password with Show/Hide Toggle -->
                        <div class="reg-field">
                            <label class="reg-label" for="pppoe_password">
                                PPPoE Password
                                <span style="font-weight: normal; font-size: 0.75rem; color: var(--text-dim);">(Leave blank to keep unchanged)</span>
                            </label>
                            <div class="reg-password-wrapper">
                                <input 
                                    type="password" 
                                    name="pppoe_password" 
                                    id="pppoe_password" 
                                    class="reg-input @error('pppoe_password') is-invalid @enderror" 
                                    placeholder="Enter new password to overwrite" 
                                    style="font-family: var(--font-mono);"
                                >
                                <button 
                                    type="button" 
                                    class="reg-password-toggle" 
                                    id="pppoe-toggle-btn"
                                    onclick="togglePw(this)" 
                                    aria-label="Toggle password visibility"
                                    title="Show/Hide password"
                                    tabindex="-1"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>
                            @error('pppoe_password')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Static IP -->
                        <div class="reg-field">
                            <label class="reg-label" for="ip_address">Static IP Address</label>
                            <input 
                                type="text" 
                                name="ip_address" 
                                id="ip_address" 
                                class="reg-input @error('ip_address') is-invalid @enderror" 
                                value="{{ old('ip_address', $customer->ip_address) }}" 
                                placeholder="10.x.x.x (optional)" 
                                style="font-family: var(--font-mono);"
                            >
                            @error('ip_address')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- MAC Address -->
                        <div class="reg-field">
                            <label class="reg-label" for="mac_address">MAC Address Binding</label>
                            <input 
                                type="text" 
                                name="mac_address" 
                                id="mac_address" 
                                class="reg-input @error('mac_address') is-invalid @enderror" 
                                value="{{ old('mac_address', $customer->mac_address) }}" 
                                placeholder="00:1A:2B:3C:4D:5E" 
                                style="font-family: var(--font-mono);"
                            >
                            @error('mac_address')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Admin Notes -->
                        <div class="reg-field" style="grid-column: 1 / -1;">
                            <label class="reg-label" for="notes">Internal Admin Notes</label>
                            <textarea 
                                name="notes" 
                                id="notes" 
                                class="reg-textarea @error('notes') is-invalid @enderror" 
                                rows="2" 
                                placeholder="Special routing rules, client requirements, or notes"
                            >{{ old('notes', $customer->notes) }}</textarea>
                            @error('notes')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 3: Customer Portal Login Credentials -->
            <div class="reg-card">
                <div class="reg-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem;">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-emerald">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="reg-card-title">{{ __('customers.customer_portal_credentials') }}</h3>
                            <p class="reg-card-subtitle">{{ __('customers.portal_credentials_subtitle') }}</p>
                        </div>
                    </div>

                    <!-- Portal Account Status Badge -->
                    <div>
                        @if($customer->user && $customer->user->status === 'active')
                            <span class="badge" style="background: rgba(16, 185, 129, 0.15); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.3); font-weight: 600; padding: 0.35rem 0.75rem; border-radius: 9999px; display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8rem;">
                                <span style="width: 8px; height: 8px; border-radius: 50%; background: #10B981; display: inline-block;"></span>
                                {{ __('customers.portal_account_active') }}
                            </span>
                        @elseif($customer->user)
                            <span class="badge" style="background: rgba(245, 158, 11, 0.15); color: #F59E0B; border: 1px solid rgba(245, 158, 11, 0.3); font-weight: 600; padding: 0.35rem 0.75rem; border-radius: 9999px; display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8rem;">
                                <span style="width: 8px; height: 8px; border-radius: 50%; background: #F59E0B; display: inline-block;"></span>
                                {{ __('customers.portal_account_inactive') }} ({{ ucfirst($customer->user->status) }})
                            </span>
                        @else
                            <span class="badge" style="background: rgba(239, 68, 68, 0.15); color: #EF4444; border: 1px solid rgba(239, 68, 68, 0.3); font-weight: 600; padding: 0.35rem 0.75rem; border-radius: 9999px; display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8rem;">
                                <span style="width: 8px; height: 8px; border-radius: 50%; background: #EF4444; display: inline-block;"></span>
                                {{ __('customers.portal_account_not_created') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="reg-card-body">
                    <!-- Login Identifier Information Banner -->
                    <div style="background: var(--bg-hover, rgba(255, 255, 255, 0.03)); border: 1px solid var(--border-subtle, rgba(255, 255, 255, 0.08)); border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                        <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); margin-bottom: 0.4rem; font-weight: 600;">
                            {{ __('customers.portal_login_id') }}
                        </div>
                        <div style="display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap;">
                            <div>
                                <span style="font-size: 0.78rem; color: var(--text-muted);">Primary Phone: </span>
                                <strong style="font-family: var(--font-mono); color: #10B981; font-size: 0.95rem;">{{ $customer->phone }}</strong>
                            </div>
                            <div>
                                <span style="font-size: 0.78rem; color: var(--text-muted);">Customer Code: </span>
                                <strong style="font-family: var(--font-mono); color: var(--text-main);">{{ $customer->customer_code }}</strong>
                            </div>
                            <div>
                                <span style="font-size: 0.78rem; color: var(--text-muted);">PPPoE: </span>
                                <strong style="font-family: var(--font-mono); color: var(--cyan-fiber, #06B6D4);">{{ $customer->pppoe_username }}</strong>
                            </div>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--text-dim); margin-top: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ __('customers.portal_credential_notice') }}</span>
                        </div>
                    </div>

                    <div class="reg-form-grid-2">
                        <!-- New Portal Password -->
                        <div class="reg-field">
                            <label class="reg-label" for="portal_password">
                                {{ __('customers.new_portal_password') }}
                                <span style="font-weight: normal; font-size: 0.75rem; color: var(--text-dim);">
                                    ({{ $customer->user ? __('customers.leave_blank_to_keep_current') : __('customers.enter_password_to_create_portal') }})
                                </span>
                            </label>
                            <div class="reg-password-wrapper">
                                <input 
                                    type="password" 
                                    name="portal_password" 
                                    id="portal_password" 
                                    class="reg-input @error('portal_password') is-invalid @enderror" 
                                    placeholder="{{ $customer->user ? '••••••••' : 'Enter initial portal password' }}" 
                                    style="font-family: var(--font-mono);"
                                    autocomplete="new-password"
                                >
                                <button 
                                    type="button" 
                                    class="reg-password-toggle" 
                                    id="portal-toggle-btn"
                                    onclick="togglePw(this)" 
                                    aria-label="Toggle password visibility"
                                    title="Show/Hide password"
                                    tabindex="-1"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>
                            @error('portal_password')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Confirm Portal Password -->
                        <div class="reg-field">
                            <label class="reg-label" for="portal_password_confirmation">
                                {{ __('customers.confirm_portal_password') }}
                            </label>
                            <div class="reg-password-wrapper">
                                <input 
                                    type="password" 
                                    name="portal_password_confirmation" 
                                    id="portal_password_confirmation" 
                                    class="reg-input @error('portal_password_confirmation') is-invalid @enderror" 
                                    placeholder="{{ $customer->user ? '••••••••' : 'Re-enter to confirm' }}" 
                                    style="font-family: var(--font-mono);"
                                    autocomplete="new-password"
                                >
                                <button 
                                    type="button" 
                                    class="reg-password-toggle" 
                                    id="portal-confirm-toggle-btn"
                                    onclick="togglePw(this)" 
                                    aria-label="Toggle password visibility"
                                    title="Show/Hide password"
                                    tabindex="-1"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>
                            @error('portal_password_confirmation')
                                <span class="rd-input-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <!-- Password Generator Action Row -->
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed var(--border-subtle, rgba(255, 255, 255, 0.08));">
                        <button 
                            type="button" 
                            class="rd-btn rd-btn-outline" 
                            style="font-size: 0.82rem; padding: 0.35rem 0.85rem;"
                            onclick="generateTemporaryPortalPassword()"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                            <span>{{ __('customers.generate_temporary_password') }}</span>
                        </button>
                        <span style="font-size: 0.75rem; color: var(--text-dim);">
                            {{ __('customers.portal_password_security_note') }}
                        </span>
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column: Package, Financials & Lifecycle -->
        <div style="display: flex; flex-direction: column; gap: 1.75rem;">
            
            <!-- Card 1: Package & Billing Rules -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-amber">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="reg-card-title">Bandwidth & Billing Terms</h3>
                            <p class="reg-card-subtitle">Assigned plan, custom rates, and cycle dates</p>
                        </div>
                    </div>
                </div>

                <div class="reg-card-body">
                    <!-- Package Selection -->
                    <div class="reg-field">
                        <label class="reg-label" for="package_id">Bandwidth Package</label>
                        <select name="package_id" id="package_id" class="reg-select @error('package_id') is-invalid @enderror">
                            <option value="" {{ old('package_id', $customer->package_id) === null ? 'selected' : '' }}>-- No Local Package (Unmapped) --</option>
                            @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ old('package_id', $customer->package_id) == $pkg->id ? 'selected' : '' }}>
                                {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps) - {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 0) }}
                            </option>
                            @endforeach
                        </select>
                        @error('package_id')
                            <span class="rd-input-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Custom Monthly Fee -->
                    <div class="reg-field" style="margin-top: 1rem;">
                        <label class="reg-label" for="monthly_bill">
                            Custom Monthly Fee
                            <span style="font-weight: normal; font-size: 0.75rem; color: var(--text-dim);">(Leave empty to use package rate)</span>
                        </label>
                        <input 
                            type="number" 
                            step="0.01" 
                            name="monthly_bill" 
                            id="monthly_bill" 
                            class="reg-input @error('monthly_bill') is-invalid @enderror" 
                            value="{{ old('monthly_bill', $customer->monthly_bill) }}" 
                            placeholder="e.g. 1200.00" 
                            style="font-family: var(--font-mono);"
                        >
                        @error('monthly_bill')
                            <span class="rd-input-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Distribution Zone -->
                    <div class="reg-field" style="margin-top: 1rem;">
                        <label class="reg-label" for="area_id">Distribution Area / Zone *</label>
                        <select name="area_id" id="area_id" class="reg-select @error('area_id') is-invalid @enderror" required>
                            @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id', $customer->area_id) == $area->id ? 'selected' : '' }}>
                                {{ $area->name }} ({{ $area->code }})
                            </option>
                            @endforeach
                        </select>
                        @error('area_id')
                            <span class="rd-input-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Billing Cycle Day -->
                    <div class="reg-field" style="margin-top: 1rem;">
                        <label class="reg-label" for="billing_cycle_day">Billing Cycle Day * (1 - 28)</label>
                        <input 
                            type="number" 
                            name="billing_cycle_day" 
                            id="billing_cycle_day" 
                            class="reg-input @error('billing_cycle_day') is-invalid @enderror" 
                            value="{{ old('billing_cycle_day', $customer->billing_cycle_day) }}" 
                            min="1" 
                            max="28" 
                            required
                        >
                        @error('billing_cycle_day')
                            <span class="rd-input-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Connection Date -->
                    <div class="reg-field" style="margin-top: 1rem;">
                        <label class="reg-label" for="connection_date">Connection Start Date</label>
                        <input 
                            type="date" 
                            name="connection_date" 
                            id="connection_date" 
                            class="reg-input @error('connection_date') is-invalid @enderror" 
                            value="{{ old('connection_date', $customer->connection_date ? $customer->connection_date->format('Y-m-d') : '') }}"
                        >
                        @error('connection_date')
                            <span class="rd-input-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Billing Expiry Date -->
                    <div class="reg-field" style="margin-top: 1rem;">
                        <label class="reg-label" for="expiry_date">Billing Expiry Date</label>
                        <input 
                            type="date" 
                            name="expiry_date" 
                            id="expiry_date" 
                            class="reg-input @error('expiry_date') is-invalid @enderror" 
                            value="{{ old('expiry_date', $customer->expiry_date ? $customer->expiry_date->format('Y-m-d') : '') }}"
                        >
                        @error('expiry_date')
                            <span class="rd-input-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Card 2: Account Status & Balance -->
            <div class="reg-card">
                <div class="reg-card-header">
                    <div class="reg-card-title-group">
                        <div class="reg-icon-box reg-icon-emerald">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="reg-card-title">Status & Account Balance</h3>
                            <p class="reg-card-subtitle">Active line status and outstanding due</p>
                        </div>
                    </div>
                </div>

                <div class="reg-card-body">
                    <!-- Status -->
                    <div class="reg-field">
                        <label class="reg-label" for="status">Account Status *</label>
                        <select name="status" id="status" class="reg-select @error('status') is-invalid @enderror" required>
                            <option value="active" {{ old('status', $customer->status) === 'active' ? 'selected' : '' }}>Active (Connected)</option>
                            <option value="suspended" {{ old('status', $customer->status) === 'suspended' ? 'selected' : '' }}>Suspended (Cut off)</option>
                            <option value="expired" {{ old('status', $customer->status) === 'expired' ? 'selected' : '' }}>Expired (Overdue)</option>
                            <option value="pending" {{ old('status', $customer->status) === 'pending' ? 'selected' : '' }}>Pending Installation</option>
                        </select>
                        @error('status')
                            <span class="rd-input-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Balance -->
                    <div class="reg-field" style="margin-top: 1rem;">
                        <label class="reg-label" for="balance">Current Outstanding Balance *</label>
                        <input 
                            type="number" 
                            step="0.01" 
                            name="balance" 
                            id="balance" 
                            class="reg-input @error('balance') is-invalid @enderror" 
                            value="{{ old('balance', $customer->balance) }}" 
                            required 
                            style="font-family: var(--font-mono); font-weight: 700;"
                        >
                        @error('balance')
                            <span class="rd-input-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Actions -->
                    <div style="margin-top: 1.5rem; display: flex; flex-direction: column; gap: 0.75rem;">
                        <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; justify-content: center; padding: 0.85rem; font-size: 0.95rem; font-weight: 700;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Save Changes</span>
                        </button>
                        <a href="{{ route('admin.customers.show', $customer) }}" class="rd-btn rd-btn-outline" style="width: 100%; justify-content: center;">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</form>

<script>
function generateTemporaryPortalPassword() {
    const chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz#@!';
    let pwd = '';
    const array = new Uint32Array(11);
    window.crypto.getRandomValues(array);
    for (let i = 0; i < 11; i++) {
        pwd += chars[array[i] % chars.length];
    }

    const pInput = document.getElementById('portal_password');
    const cInput = document.getElementById('portal_password_confirmation');
    const pBtn = document.getElementById('portal-toggle-btn');
    const cBtn = document.getElementById('portal-confirm-toggle-btn');

    if (pInput && cInput) {
        pInput.value = pwd;
        cInput.value = pwd;

        // Switch to visible text mode so admin can view and note the new password
        pInput.type = 'text';
        cInput.type = 'text';

        const eyeSlashSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>';
        if (pBtn) pBtn.innerHTML = eyeSlashSvg;
        if (cBtn) cBtn.innerHTML = eyeSlashSvg;
    }
}
</script>
@endsection
