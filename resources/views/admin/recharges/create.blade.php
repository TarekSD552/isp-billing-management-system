@extends('layouts.app')

@section('title', __('recharge.recharge_customer'))

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-5 flex-wrap gap-3">
    <div>
        <div class="d-flex align-items-center gap-3 mb-1">
            <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,rgba(6,182,212,.25),rgba(99,102,241,.4));border:1px solid rgba(6,182,212,.45);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color:#06b6d4">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0">{{ __('recharge.recharge_customer') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0">{{ __('recharge.subtitle') }}</p>
            </div>
        </div>
    </div>
    <div class="header-actions">
        <a href="{{ route('admin.recharges.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>{{ __('recharge.back_to_recharges') }}</span>
        </a>
    </div>
</div>

<form action="{{ route('admin.recharges.store') }}" method="POST" id="recharge-form" onsubmit="return handleFormSubmit(event)">
    @csrf

    <div style="display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 1.5rem; align-items: start;" class="recharge-grid-layout">

        {{-- LEFT COLUMN: SUBSCRIBER SELECTION & RECHARGE OPTIONS --}}
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">

            {{-- 1. Subscriber Selection & Live Details --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title" style="display: flex; align-items: center; gap: 0.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>{{ __('recharge.customer') }}</span>
                    </h3>
                </div>
                <div class="card-body">
                    <div class="form-group mb-3">
                        <label class="form-label" for="customer_id">{{ __('recharge.select_customer') }} <span style="color:var(--danger)">*</span></label>
                        <select name="customer_id" id="customer_id" class="form-control" required onchange="handleCustomerChange(this.value)">
                            <option value="">-- {{ __('recharge.select_customer') }} --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}"
                                    {{ (old('customer_id', $selectedCustomer?->id) == $c->id) ? 'selected' : '' }}
                                    data-name="{{ $c->full_name }}"
                                    data-code="{{ $c->customer_code }}"
                                    data-phone="{{ $c->phone }}"
                                    data-area="{{ $c->area?->name ?? __('recharge.not_available') }}"
                                    data-status="{{ $c->status }}"
                                    data-package-id="{{ $c->package_id }}"
                                    data-package-name="{{ $c->package?->name ?? 'Custom Plan' }}"
                                    data-package-speed="{{ $c->package?->speed_mbps ? $c->package->speed_mbps . ' Mbps' : __('recharge.not_available') }}"
                                    data-package-price="{{ $c->effective_monthly_bill }}"
                                    data-custom-bill="{{ $c->custom_monthly_bill ?? '' }}"
                                    data-due="{{ $c->calculateTotalDue() }}"
                                    data-credit="{{ (float)($c->credit_balance ?? 0) }}"
                                    data-cycle="{{ $c->billing_cycle_day ? 'Day ' . $c->billing_cycle_day : __('recharge.not_available') }}"
                                    data-expiry="{{ $c->expiry_date ? $c->expiry_date->format('M d, Y') : __('recharge.not_available') }}"
                                    data-expiry-raw="{{ $c->expiry_date ? $c->expiry_date->toDateString() : '' }}"
                                    data-pppoe="{{ $c->pppoe_username ?? '' }}"
                                    data-router="{{ $c->router?->name ?? __('recharge.not_available') }}"
                                >
                                    {{ $c->customer_code }} - {{ $c->full_name }} ({{ $c->phone }})
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id')
                            <div style="color:var(--danger); font-size: 0.8rem; margin-top: 0.25rem;">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Customer Real Profile Snapshot Card --}}
                    <div id="customer-profile-card" style="display: none; background: rgba(15, 23, 42, 0.45); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; margin-top: 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                            <div>
                                <h4 id="disp-cust-name" style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 0;"></h4>
                                <div style="display: flex; gap: 0.65rem; align-items: center; margin-top: 0.2rem; font-size: 0.8rem; color: var(--text-dim); font-family: var(--font-mono);">
                                    <span id="disp-cust-code" style="color: #06b6d4; font-weight: 700;"></span>
                                    <span>&bull;</span>
                                    <span id="disp-cust-phone"></span>
                                </div>
                            </div>
                            <div style="display: flex; gap: 0.4rem; align-items: center;" id="disp-cust-badges">
                                <span id="disp-cust-status" class="rd-badge badge-neutral"></span>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.85rem; font-size: 0.82rem; border-top: 1px solid var(--border-subtle); padding-top: 0.85rem;">
                            <div>
                                <div style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.coverage_area') }}</div>
                                <div id="disp-cust-area" style="font-weight: 600; color: var(--text-main); margin-top: 0.15rem;"></div>
                            </div>
                            <div>
                                <div style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.current_package') }}</div>
                                <div id="disp-cust-pkg" style="font-weight: 600; color: #a78bfa; margin-top: 0.15rem;"></div>
                            </div>
                            <div>
                                <div style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.package_speed') }}</div>
                                <div id="disp-cust-speed" style="font-weight: 600; color: var(--text-main); margin-top: 0.15rem;"></div>
                            </div>
                            <div>
                                <div style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.package_price') }}</div>
                                <div id="disp-cust-price" style="font-weight: 700; color: var(--text-main); margin-top: 0.15rem; font-family: var(--font-mono);"></div>
                            </div>
                            <div>
                                <div style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.current_due') }}</div>
                                <div id="disp-cust-due" style="font-weight: 700; margin-top: 0.15rem; font-family: var(--font-mono);"></div>
                            </div>
                            <div>
                                <div style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.available_credit') }}</div>
                                <div id="disp-cust-credit" style="font-weight: 700; color: #06b6d4; margin-top: 0.15rem; font-family: var(--font-mono);"></div>
                            </div>
                            <div>
                                <div style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.current_expiry') }}</div>
                                <div id="disp-cust-expiry" style="font-weight: 700; margin-top: 0.15rem;"></div>
                            </div>
                            <div>
                                <div style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.billing_cycle') }}</div>
                                <div id="disp-cust-cycle" style="font-weight: 600; color: var(--text-main); margin-top: 0.15rem;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. RECHARGE & SERVICE CONFIGURATION (PHASE 5 CORE) --}}
            <div class="card" id="recharge-service-config-card">
                <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.08), rgba(99, 102, 241, 0.08));">
                    <h3 class="card-title" style="display: flex; align-items: center; gap: 0.5rem; font-size: 1.05rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>{{ __('recharge.recharge_service_config') }}</span>
                    </h3>
                    <span class="rd-badge badge-neutral" style="font-size: 0.72rem; text-transform: uppercase;">Review &amp; Edit Terms</span>
                </div>
                <div class="card-body">
                    {{-- Subtitle Explanation --}}
                    <p style="font-size: 0.8rem; color: var(--text-dim); margin-bottom: 1.25rem;">
                        {{ __('recharge.service_config_help') }}
                    </p>

                    {{-- Service Credentials & Configuration Grid --}}
                    <div style="background: rgba(0, 0, 0, 0.15); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.15rem; margin-bottom: 1.5rem;">
                        <h4 style="font-size: 0.88rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.85rem; display: flex; align-items: center; gap: 0.4rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #a78bfa;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>Customer Service Terms &amp; Router Identity</span>
                        </h4>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                            {{-- PPPoE Username --}}
                            <div class="form-group mb-0">
                                <label class="form-label" for="pppoe_username">
                                    {{ __('recharge.pppoe_username') }}
                                </label>
                                <input type="text" name="pppoe_username" id="pppoe_username" class="form-control" value="{{ old('pppoe_username', $selectedCustomer?->pppoe_username) }}" placeholder="e.g. user_cust101" style="font-family: var(--font-mono); font-weight: 600;">
                                <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem;">
                                    {{ __('recharge.pppoe_username_help') }}
                                </div>
                                @error('pppoe_username')
                                    <div style="color:var(--danger); font-size: 0.78rem; margin-top: 0.25rem;">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Package / Bandwidth Plan --}}
                            <div class="form-group mb-0">
                                <label class="form-label" for="package_id">
                                    {{ __('recharge.package_plan') }}
                                </label>
                                <select name="package_id" id="package_id" class="form-control" onchange="handlePackageChange(this.value)">
                                    <option value="">-- {{ __('recharge.current_package') }} --</option>
                                    @foreach($packages as $pkg)
                                        <option value="{{ $pkg->id }}" data-price="{{ $pkg->price }}" data-name="{{ $pkg->name }}" {{ (old('package_id', $selectedCustomer?->package_id) == $pkg->id) ? 'selected' : '' }}>
                                            {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps) — {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 2) }}
                                        </option>
                                    @endforeach
                                </select>
                                <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem;">
                                    Adjust bandwidth tier or switch plan during this recharge
                                </div>
                            </div>

                            {{-- Custom Monthly Bill / Package Price --}}
                            <div class="form-group mb-0">
                                <label class="form-label" for="monthly_bill">
                                    {{ __('recharge.monthly_bill') }} (৳)
                                </label>
                                <input type="number" step="0.01" min="0" name="monthly_bill" id="monthly_bill" class="form-control" value="{{ old('monthly_bill', $selectedCustomer?->custom_monthly_bill ?? $selectedCustomer?->effective_monthly_bill) }}" placeholder="Default package rate" oninput="handleMonthlyBillChange()" style="font-family: var(--font-mono); font-weight: 600;">
                                <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem;">
                                    {{ __('recharge.monthly_bill_help') }}
                                </div>
                            </div>

                            {{-- Target Expiry Date (Override) --}}
                            <div class="form-group mb-0">
                                <label class="form-label" for="custom_expiry">
                                    {{ __('recharge.custom_expiry') }}
                                </label>
                                <input type="date" name="custom_expiry" id="custom_expiry" class="form-control" value="{{ old('custom_expiry') }}" onchange="handleCustomExpiryChange()">
                                <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem;">
                                    {{ __('recharge.custom_expiry_help') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Flexible Recharge Duration --}}
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0" style="font-weight: 700; color: var(--text-main); display: flex; align-items: center; gap: 0.45rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #f59e0b;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>{{ __('recharge.recharge_duration') }}</span>
                            </label>
                            <span id="display-duration-pill" style="font-size: 0.8rem; font-weight: 700; color: #f59e0b; background: rgba(245, 158, 11, 0.12); padding: 0.2rem 0.65rem; border-radius: 9999px;">
                                30 {{ __('recharge.days') }}
                            </span>
                        </div>

                        {{-- Quick Action Duration Buttons (1, 2, 3, 7, 10, 15, 30 Days) --}}
                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.85rem;">
                            <button type="button" class="rd-btn rd-btn-outline quick-dur-btn" onclick="setDuration(1)" data-days="1">1 {{ __('recharge.day') }}</button>
                            <button type="button" class="rd-btn rd-btn-outline quick-dur-btn" onclick="setDuration(2)" data-days="2">2 {{ __('recharge.days') }}</button>
                            <button type="button" class="rd-btn rd-btn-outline quick-dur-btn" onclick="setDuration(3)" data-days="3">3 {{ __('recharge.days') }}</button>
                            <button type="button" class="rd-btn rd-btn-outline quick-dur-btn" onclick="setDuration(7)" data-days="7">7 {{ __('recharge.days') }}</button>
                            <button type="button" class="rd-btn rd-btn-outline quick-dur-btn" onclick="setDuration(10)" data-days="10">10 {{ __('recharge.days') }}</button>
                            <button type="button" class="rd-btn rd-btn-outline quick-dur-btn" onclick="setDuration(15)" data-days="15">15 {{ __('recharge.days') }}</button>
                            <button type="button" class="rd-btn rd-btn-outline quick-dur-btn active" onclick="setDuration(30)" data-days="30">30 {{ __('recharge.days') }}</button>
                        </div>

                        {{-- Custom Duration Days Input --}}
                        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; background: rgba(255, 255, 255, 0.02); padding: 0.65rem 0.85rem; border-radius: var(--radius-sm); border: 1px dashed var(--border-subtle);">
                            <span style="font-size: 0.82rem; font-weight: 600; color: var(--text-dim);">{{ __('recharge.custom_duration_days') }}:</span>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="number" name="duration_days" id="duration_days" min="1" max="365" value="{{ old('duration_days', 30) }}" class="form-control" style="width: 100px; font-family: var(--font-mono); font-weight: 700; font-size: 0.95rem; text-align: center;" oninput="onDurationChange(this.value)">
                                <span style="font-size: 0.82rem; color: var(--text-dim);">{{ __('recharge.days') }}</span>
                            </div>
                            <span style="font-size: 0.75rem; color: var(--text-dim); margin-left: auto;">(1 to 365 days; pro-rata calculated)</span>
                        </div>
                    </div>

                    {{-- 3. Payment Status & Billing Handling (Paid / Partial / Due) --}}
                    <div class="mb-4">
                        <label class="form-label" style="font-weight: 700; color: var(--text-main); display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.65rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #10b981;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ __('recharge.payment_status') }}</span> <span style="color:var(--danger)">*</span>
                        </label>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 0.75rem;" id="payment-status-selector">
                            <label class="payment-status-btn rd-btn rd-btn-outline active" style="cursor: pointer; text-align: center; justify-content: center; padding: 0.65rem 0.5rem; display: flex; flex-direction: column; gap: 0.2rem; border-color: rgba(16, 185, 129, 0.4);" id="lbl-status-paid">
                                <input type="radio" name="payment_status" value="paid" {{ old('payment_status', 'paid') === 'paid' ? 'checked' : '' }} style="display: none;" onchange="handlePaymentStatusChange('paid')">
                                <span style="font-weight: 700; font-size: 0.88rem; color: #10b981;">✓ {{ __('recharge.status_paid') }}</span>
                                <span style="font-size: 0.7rem; color: var(--text-dim);">Settle balance in full</span>
                            </label>

                            <label class="payment-status-btn rd-btn rd-btn-outline" style="cursor: pointer; text-align: center; justify-content: center; padding: 0.65rem 0.5rem; display: flex; flex-direction: column; gap: 0.2rem;" id="lbl-status-partial">
                                <input type="radio" name="payment_status" value="partial" {{ old('payment_status') === 'partial' ? 'checked' : '' }} style="display: none;" onchange="handlePaymentStatusChange('partial')">
                                <span style="font-weight: 700; font-size: 0.88rem; color: #f59e0b;">⚡ {{ __('recharge.status_partial') }}</span>
                                <span style="font-size: 0.7rem; color: var(--text-dim);">Receive partial amount</span>
                            </label>

                            <label class="payment-status-btn rd-btn rd-btn-outline" style="cursor: pointer; text-align: center; justify-content: center; padding: 0.65rem 0.5rem; display: flex; flex-direction: column; gap: 0.2rem;" id="lbl-status-due">
                                <input type="radio" name="payment_status" value="due" {{ old('payment_status') === 'due' ? 'checked' : '' }} style="display: none;" onchange="handlePaymentStatusChange('due')">
                                <span style="font-weight: 700; font-size: 0.88rem; color: #ef4444;">⏳ {{ __('recharge.status_due') }}</span>
                                <span style="font-size: 0.7rem; color: var(--text-dim);">Postpone, full due (৳0 income)</span>
                            </label>
                        </div>
                    </div>

                    {{-- 4. Payment Method & Transaction Identity --}}
                    <div style="background: rgba(15, 23, 42, 0.45); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.15rem; margin-bottom: 1.25rem;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
                            <div class="form-group mb-0">
                                <label class="form-label" for="payment_method">
                                    {{ __('recharge.payment_method') }} <span style="color:var(--danger)">*</span>
                                </label>
                                <select name="payment_method" id="payment_method" class="form-control" required onchange="toggleMfsFields(this.value)">
                                    <option value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'selected' : '' }}>💵 Cash Collection</option>
                                    <option value="bkash" {{ old('payment_method') === 'bkash' ? 'selected' : '' }}>📱 bKash</option>
                                    <option value="nagad" {{ old('payment_method') === 'nagad' ? 'selected' : '' }}>📱 Nagad</option>
                                    <option value="rocket" {{ old('payment_method') === 'rocket' ? 'selected' : '' }}>📱 Rocket</option>
                                    <option value="card" {{ old('payment_method') === 'card' ? 'selected' : '' }}>💳 Debit / Credit Card</option>
                                    <option value="bank" {{ old('payment_method') === 'bank' ? 'selected' : '' }}>🏦 Bank Transfer</option>
                                    <option value="account_credit" {{ old('payment_method') === 'account_credit' ? 'selected' : '' }}>💎 Account Credit Only</option>
                                </select>
                            </div>

                            <div class="form-group mb-0" id="trx-id-group" style="display: none;">
                                <label class="form-label" for="transaction_id">{{ __('recharge.transaction_id') }}</label>
                                <input type="text" name="transaction_id" id="transaction_id" class="form-control" value="{{ old('transaction_id') }}" placeholder="e.g. 9J4K8L7M">
                            </div>

                            <div class="form-group mb-0" id="sender-number-group" style="display: none;">
                                <label class="form-label" for="sender_number">{{ __('recharge.sender_number') }}</label>
                                <input type="text" name="sender_number" id="sender_number" class="form-control" value="{{ old('sender_number') }}" placeholder="e.g. 017XXXXXXXX">
                            </div>
                        </div>
                    </div>

                    {{-- SMS Notification Toggle --}}
                    <div style="background: rgba(6, 182, 212, 0.08); border: 1px solid rgba(6, 182, 212, 0.25); border-radius: var(--radius-md); padding: 1rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-top: 1rem;">
                        <div>
                            <div style="font-weight: 700; color: var(--text-main); font-size: 0.92rem; display: flex; align-items: center; gap: 0.45rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #38bdf8;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                </svg>
                                <span>{{ __('recharge.sms_notification') }}</span>
                            </div>
                            <div style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.15rem;">
                                {{ __('recharge.send_sms_help') }}
                            </div>
                        </div>

                        <label class="switch-toggle" style="position: relative; display: inline-block; width: 48px; height: 26px; flex-shrink: 0;">
                            <input type="checkbox" name="send_sms" id="send_sms" value="1" {{ old('send_sms', '1') ? 'checked' : '' }} style="opacity: 0; width: 0; height: 0;">
                            <span class="switch-slider" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: var(--border-subtle); transition: .3s; border-radius: 26px;"></span>
                        </label>
                    </div>

                    {{-- Authorized Amount Override --}}
                    @if($canOverride)
                    <div style="margin-top: 1.25rem; border-top: 1px dashed var(--border-subtle); padding-top: 1rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                            <label style="font-size: 0.85rem; font-weight: 600; color: #fbbf24; display: flex; align-items: center; gap: 0.4rem; cursor: pointer;">
                                <input type="checkbox" id="toggle_override" onchange="toggleOverrideSection(this.checked)">
                                <span>{{ __('recharge.override_amount') }}</span>
                            </label>
                            <span class="rd-badge badge-warning" style="font-size: 0.65rem;">Admin Override</span>
                        </div>

                        <div id="override-fields" style="display: none; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.25); border-radius: var(--radius-sm); padding: 1rem; margin-top: 0.5rem;">
                            <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 1rem;">
                                <div class="form-group mb-0">
                                    <label class="form-label" for="actual_charge">{{ __('recharge.recharge_charge') }} (৳)</label>
                                    <input type="number" step="0.01" min="0" name="actual_charge" id="actual_charge" class="form-control" placeholder="Override amount" oninput="handleActualChargeInput()">
                                </div>
                                <div class="form-group mb-0">
                                    <label class="form-label" for="override_reason">{{ __('recharge.override_reason') }}</label>
                                    <input type="text" name="override_reason" id="override_reason" class="form-control" placeholder="e.g. Promotional discount or special waiver">
                                </div>
                            </div>
                            <div style="font-size: 0.72rem; color: #fbbf24; margin-top: 0.35rem;">
                                {{ __('recharge.override_help') }}
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="form-group mt-3 mb-0">
                        <label class="form-label" for="notes">{{ __('recharge.notes') }}</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2" placeholder="Optional internal notes for this recharge..."></textarea>
                    </div>
                </div>
            </div>

        </div>

        {{-- RIGHT COLUMN: AUTHORITATIVE LIVE CALCULATION & SUBMISSION --}}
        <div>
            <div class="card" style="position: sticky; top: 1.5rem; border-color: rgba(6, 182, 212, 0.35); box-shadow: 0 10px 30px -10px rgba(6, 182, 212, 0.15);">
                <div class="card-header" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.12), rgba(99, 102, 241, 0.12));">
                    <h3 class="card-title" style="display: flex; align-items: center; gap: 0.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span>Live Calculation Summary</span>
                    </h3>
                </div>

                <div class="card-body">
                    {{-- Financial Breakdown Table --}}
                    <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.88rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-dim);">{{ __('recharge.current_package') }}</span>
                            <span id="summary-package" style="font-weight: 600; color: var(--text-main);">&mdash;</span>
                        </div>

                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-dim);">{{ __('recharge.package_price') }}</span>
                            <span id="summary-pkg-price" style="font-family: var(--font-mono); font-weight: 600;">৳0.00</span>
                        </div>

                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-dim);">{{ __('recharge.daily_rate') }} (Price / 30)</span>
                            <span id="summary-daily-rate" style="font-family: var(--font-mono); font-weight: 600; color: #a78bfa;">৳0.00</span>
                        </div>

                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-dim);">{{ __('recharge.selected_duration') }}</span>
                            <span id="summary-duration" style="font-weight: 700; color: #f59e0b;">30 {{ __('recharge.days') }}</span>
                        </div>

                        <div style="display: flex; justify-content: space-between; border-top: 1px dashed var(--border-subtle); padding-top: 0.65rem;">
                            <span style="font-weight: 600; color: var(--text-main);">{{ __('recharge.recharge_charge') }}</span>
                            <span id="summary-recharge-charge" style="font-family: var(--font-mono); font-weight: 700; color: #06b6d4; font-size: 1.05rem;">৳0.00</span>
                        </div>

                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-dim);">{{ __('recharge.previous_due') }}</span>
                            <span id="summary-prev-due" style="font-family: var(--font-mono); font-weight: 600; color: var(--danger);">৳0.00</span>
                        </div>

                        <div style="display: flex; justify-content: space-between; background: rgba(255, 255, 255, 0.04); padding: 0.5rem 0.65rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
                            <span style="font-weight: 700; color: var(--text-main);">{{ __('recharge.total_payable') }}</span>
                            <span id="summary-total-payable" style="font-family: var(--font-mono); font-weight: 800; color: #f59e0b; font-size: 1.15rem;">৳0.00</span>
                        </div>

                        {{-- Credit Application Control --}}
                        <div id="credit-control-wrap" style="display: none; background: rgba(6, 182, 212, 0.08); border: 1px solid rgba(6, 182, 212, 0.25); border-radius: var(--radius-sm); padding: 0.75rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                <span style="font-size: 0.78rem; font-weight: 600; color: #06b6d4;">{{ __('recharge.available_credit') }}</span>
                                <span id="summary-avail-credit" style="font-family: var(--font-mono); font-weight: 700; color: #06b6d4;">৳0.00</span>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label" for="credit_used" style="font-size: 0.75rem;">{{ __('recharge.credit_used') }}</label>
                                <input type="number" step="0.01" min="0" name="credit_used" id="credit_used" value="{{ old('credit_used', '0.00') }}" class="form-control" style="font-family: var(--font-mono);" oninput="recalculateTotals()">
                            </div>
                        </div>

                        {{-- Amount Received Input --}}
                        <div class="form-group mb-1">
                            <label class="form-label" for="amount_received" style="font-weight: 700; color: var(--text-main);">
                                {{ __('recharge.amount_received') }} (৳) <span style="color:var(--danger)">*</span>
                            </label>
                            <input type="number" step="0.01" min="0" name="amount_received" id="amount_received" value="{{ old('amount_received', '') }}" class="form-control" required style="font-family: var(--font-mono); font-size: 1.1rem; font-weight: 700; color: #34d399;" oninput="handleAmountReceivedInput()">
                            <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.25rem;">
                                Enter 0 if recharging on full credit/due, or enter collected cash/MFS amount.
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between; border-top: 1px dashed var(--border-subtle); padding-top: 0.65rem;">
                            <span style="font-weight: 600; color: var(--text-main);">{{ __('recharge.remaining_due') }}</span>
                            <span id="summary-remaining-due" style="font-family: var(--font-mono); font-weight: 700; font-size: 1.05rem;">৳0.00</span>
                        </div>

                        {{-- Expiry Shift Display --}}
                        <div style="background: rgba(0, 0, 0, 0.25); border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); padding: 0.75rem; margin-top: 0.5rem;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 0.35rem;">
                                <span style="color: var(--text-dim);">{{ __('recharge.current_expiry') }}:</span>
                                <span id="summary-curr-expiry" style="font-weight: 600; color: var(--text-main);">&mdash;</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.88rem;">
                                <span style="color: #34d399; font-weight: 700;">{{ __('recharge.new_expiry') }}:</span>
                                <span id="summary-new-expiry" style="font-weight: 800; color: #34d399;">&mdash;</span>
                            </div>
                        </div>
                    </div>

                    {{-- Confirmation Trigger Button --}}
                    <button type="button" class="rd-btn rd-btn-primary" id="open-confirm-modal-btn" onclick="openConfirmationModal()" style="width: 100%; margin-top: 1.5rem; justify-content: center; height: 44px; font-weight: 700; font-size: 0.95rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ __('recharge.confirm_recharge') }}</span>
                    </button>
                </div>
            </div>
        </div>

    </div>

    {{-- =========================================================================
         MODAL: RECHARGE CONFIRMATION POPUP (PREVENTS ACCIDENTAL SUBMISSION)
         ========================================================================= --}}
    <div id="recharge-modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.75); backdrop-filter: blur(4px); z-index: 9998;"></div>
    <div id="recharge-confirm-modal" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 92%; max-width: 540px; background: var(--bg-card, #1e293b); border: 1px solid var(--border-subtle); border-radius: var(--radius-lg); z-index: 9999; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center; background: rgba(6, 182, 212, 0.08);">
            <div style="font-weight: 700; font-size: 1.05rem; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ __('recharge.confirm_title') }}</span>
            </div>
            <button type="button" onclick="closeConfirmationModal()" style="background: none; border: none; color: var(--text-dim); cursor: pointer; font-size: 1.25rem;">&times;</button>
        </div>

        <div style="padding: 1.5rem; max-height: 70vh; overflow-y: auto;">
            <p style="font-size: 0.82rem; color: var(--text-dim); margin-bottom: 1.25rem; line-height: 1.4;">
                {{ __('recharge.confirm_subtitle') }}
            </p>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.84rem; background: rgba(0, 0, 0, 0.2); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle);">
                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.customer') }}</span>
                    <div id="modal-cust-name" style="font-weight: 700; color: var(--text-main); margin-top: 0.15rem;"></div>
                    <div id="modal-cust-code" style="font-family: var(--font-mono); font-size: 0.75rem; color: #06b6d4;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">PPPoE Username</span>
                    <div id="modal-pppoe" style="font-weight: 700; color: #38bdf8; font-family: var(--font-mono); margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.current_package') }}</span>
                    <div id="modal-pkg-name" style="font-weight: 700; color: #a78bfa; margin-top: 0.15rem;"></div>
                    <div id="modal-pkg-price" style="font-family: var(--font-mono); font-size: 0.75rem; color: var(--text-dim);"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.recharge_duration') }}</span>
                    <div id="modal-duration" style="font-weight: 800; color: #f59e0b; margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.recharge_charge') }}</span>
                    <div id="modal-charge" style="font-weight: 800; color: #06b6d4; font-family: var(--font-mono); margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.previous_due') }}</span>
                    <div id="modal-prev-due" style="font-weight: 700; color: var(--danger); font-family: var(--font-mono); margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.credit_used') }}</span>
                    <div id="modal-credit-used" style="font-weight: 700; color: #06b6d4; font-family: var(--font-mono); margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.payment_status') }}</span>
                    <div id="modal-pay-status" style="font-weight: 700; margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.amount_received') }}</span>
                    <div id="modal-received" style="font-weight: 800; color: #34d399; font-family: var(--font-mono); margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.remaining_due') }}</span>
                    <div id="modal-rem-due" style="font-weight: 800; font-family: var(--font-mono); margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.current_expiry') }}</span>
                    <div id="modal-curr-expiry" style="font-weight: 600; color: var(--text-main); margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase; color: #34d399;">{{ __('recharge.new_expiry') }}</span>
                    <div id="modal-new-expiry" style="font-weight: 800; color: #34d399; margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.payment_method') }}</span>
                    <div id="modal-pay-method" style="font-weight: 600; text-transform: capitalize; color: var(--text-main); margin-top: 0.15rem;"></div>
                </div>

                <div>
                    <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.send_sms') }}</span>
                    <div id="modal-send-sms" style="font-weight: 700; margin-top: 0.15rem;"></div>
                </div>
            </div>
        </div>

        <div style="padding: 1rem 1.5rem; border-top: 1px solid var(--border-subtle); display: flex; justify-content: flex-end; gap: 0.75rem; background: rgba(0, 0, 0, 0.15);">
            <button type="button" onclick="closeConfirmationModal()" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.5rem 1rem;">
                {{ __('recharge.cancel') }}
            </button>
            <button type="button" id="final-submit-btn" onclick="submitRechargeForm()" class="rd-btn rd-btn-primary rd-btn-sm" style="padding: 0.5rem 1.25rem;">
                {{ __('recharge.yes_confirm') }}
            </button>
        </div>
    </div>
</form>

<style>
.switch-toggle input:checked + .switch-slider {
    background-color: #06b6d4;
}
.switch-slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: .3s;
    border-radius: 50%;
}
.switch-toggle input:checked + .switch-slider:before {
    transform: translateX(22px);
}
.quick-dur-btn.active {
    background: #06b6d4 !important;
    color: #fff !important;
    border-color: #06b6d4 !important;
}
.payment-status-btn.active {
    background: rgba(16, 185, 129, 0.14) !important;
    border-color: #10b981 !important;
    box-shadow: 0 0 0 1px #10b981;
}
#lbl-status-partial.active {
    background: rgba(245, 158, 11, 0.14) !important;
    border-color: #f59e0b !important;
    box-shadow: 0 0 0 1px #f59e0b;
}
#lbl-status-due.active {
    background: rgba(239, 68, 68, 0.14) !important;
    border-color: #ef4444 !important;
    box-shadow: 0 0 0 1px #ef4444;
}
@media (max-width: 900px) {
    .recharge-grid-layout {
        grid-template-columns: 1fr !important;
    }
}
</style>

<script>
let currentCalculation = null;
let isAmountManuallyEdited = {{ old('amount_received') !== null ? 'true' : 'false' }};

function getSelectedPaymentStatus() {
    const rad = document.querySelector('input[name="payment_status"]:checked');
    return rad ? rad.value : 'paid';
}

function handleCustomerChange(customerId) {
    if (!customerId) {
        document.getElementById('customer-profile-card').style.display = 'none';
        resetSummary();
        return;
    }

    isAmountManuallyEdited = false;

    const select = document.getElementById('customer_id');
    const opt = select.options[select.selectedIndex];

    document.getElementById('disp-cust-name').innerText = opt.getAttribute('data-name');
    document.getElementById('disp-cust-code').innerText = opt.getAttribute('data-code');
    document.getElementById('disp-cust-phone').innerText = opt.getAttribute('data-phone');
    document.getElementById('disp-cust-area').innerText = opt.getAttribute('data-area');
    document.getElementById('disp-cust-pkg').innerText = opt.getAttribute('data-package-name');
    document.getElementById('disp-cust-speed').innerText = opt.getAttribute('data-package-speed');
    document.getElementById('disp-cust-price').innerText = '৳' + parseFloat(opt.getAttribute('data-package-price')).toFixed(2);

    const dueVal = parseFloat(opt.getAttribute('data-due')) || 0;
    const dueEl = document.getElementById('disp-cust-due');
    dueEl.innerText = '৳' + dueVal.toFixed(2);
    dueEl.style.color = dueVal > 0 ? 'var(--danger)' : 'var(--text-muted)';

    const creditVal = parseFloat(opt.getAttribute('data-credit')) || 0;
    document.getElementById('disp-cust-credit').innerText = '৳' + creditVal.toFixed(2);

    const creditBox = document.getElementById('credit-control-wrap');
    if (creditVal > 0) {
        creditBox.style.display = 'block';
        document.getElementById('summary-avail-credit').innerText = '৳' + creditVal.toFixed(2);
    } else {
        creditBox.style.display = 'none';
        document.getElementById('credit_used').value = '0.00';
    }

    document.getElementById('disp-cust-expiry').innerText = opt.getAttribute('data-expiry');
    document.getElementById('disp-cust-cycle').innerText = opt.getAttribute('data-cycle');

    const statusBadge = document.getElementById('disp-cust-status');
    const st = opt.getAttribute('data-status');
    statusBadge.innerText = st.toUpperCase();
    statusBadge.className = 'rd-badge ' + (st === 'active' ? 'badge-success' : (st === 'suspended' ? 'badge-danger' : 'badge-warning'));

    // Populate service configuration fields from selected subscriber
    document.getElementById('pppoe_username').value = opt.getAttribute('data-pppoe') || '';
    if (opt.getAttribute('data-package-id')) {
        document.getElementById('package_id').value = opt.getAttribute('data-package-id');
    }
    const customBill = opt.getAttribute('data-custom-bill');
    document.getElementById('monthly_bill').value = customBill ? customBill : opt.getAttribute('data-package-price');
    document.getElementById('custom_expiry').value = '';

    document.getElementById('customer-profile-card').style.display = 'block';

    fetchCalculation();
}

function handlePackageChange(packageId) {
    const pkgSelect = document.getElementById('package_id');
    const opt = pkgSelect.options[pkgSelect.selectedIndex];
    if (opt && opt.getAttribute('data-price')) {
        document.getElementById('monthly_bill').value = parseFloat(opt.getAttribute('data-price')).toFixed(2);
    }
    fetchCalculation();
}

function handleMonthlyBillChange() {
    fetchCalculation();
}

function handleCustomExpiryChange() {
    fetchCalculation();
}

function setDuration(days) {
    document.getElementById('duration_days').value = days;
    onDurationChange(days);
}

function onDurationChange(days) {
    isAmountManuallyEdited = false;

    document.querySelectorAll('.quick-dur-btn').forEach(btn => {
        if (parseInt(btn.getAttribute('data-days')) === parseInt(days)) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });

    document.getElementById('display-duration-pill').innerText = days + ' {{ __('recharge.days') }}';
    fetchCalculation();
}

function handlePaymentStatusChange(status) {
    const amountInput = document.getElementById('amount_received');
    document.querySelectorAll('.payment-status-btn').forEach(b => b.classList.remove('active'));

    const activeLbl = document.getElementById('lbl-status-' + status);
    if (activeLbl) activeLbl.classList.add('active');

    if (status === 'paid') {
        amountInput.readOnly = false;
        if (currentCalculation) {
            amountInput.value = parseFloat(currentCalculation.actual_charge).toFixed(2);
        }
    } else if (status === 'partial') {
        amountInput.readOnly = false;
        amountInput.focus();
    } else if (status === 'due') {
        amountInput.value = '0.00';
        amountInput.readOnly = true;
    }

    recalculateTotals();
}

function toggleMfsFields(method) {
    const trxGroup = document.getElementById('trx-id-group');
    const senderGroup = document.getElementById('sender-number-group');
    if (['bkash', 'nagad', 'rocket', 'card', 'bank'].includes(method)) {
        trxGroup.style.display = 'block';
        senderGroup.style.display = 'block';
    } else {
        trxGroup.style.display = 'none';
        senderGroup.style.display = 'none';
    }
}

function toggleOverrideSection(checked) {
    const fields = document.getElementById('override-fields');
    if (checked) {
        fields.style.display = 'block';
    } else {
        fields.style.display = 'none';
        document.getElementById('actual_charge').value = '';
        document.getElementById('override_reason').value = '';
        isAmountManuallyEdited = false;
        fetchCalculation();
    }
}

function handleActualChargeInput() {
    if (!isAmountManuallyEdited) {
        const val = parseFloat(document.getElementById('actual_charge')?.value);
        if (!isNaN(val) && val >= 0) {
            if (getSelectedPaymentStatus() !== 'due') {
                document.getElementById('amount_received').value = val.toFixed(2);
            }
        } else if (currentCalculation && getSelectedPaymentStatus() !== 'due') {
            document.getElementById('amount_received').value = parseFloat(currentCalculation.actual_charge).toFixed(2);
        }
    }
    recalculateTotals();
}

function handleAmountReceivedInput() {
    isAmountManuallyEdited = true;
    recalculateTotals();
}

function fetchCalculation() {
    const custId = document.getElementById('customer_id').value;
    const duration = document.getElementById('duration_days').value;
    const actualCharge = (document.getElementById('toggle_override')?.checked && document.getElementById('actual_charge')?.value)
        ? parseFloat(document.getElementById('actual_charge').value)
        : null;
    const packageId = document.getElementById('package_id')?.value;
    const monthlyBill = document.getElementById('monthly_bill')?.value;
    const customExpiry = document.getElementById('custom_expiry')?.value;

    if (!custId || !duration) return;

    fetch('{{ route('admin.recharges.calculate') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            customer_id: custId,
            duration_days: duration,
            actual_charge: actualCharge,
            package_id: packageId || null,
            monthly_bill: monthlyBill ? parseFloat(monthlyBill) : null,
            custom_expiry: customExpiry || null
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            currentCalculation = data;
            renderCalculation(data);
        }
    })
    .catch(err => console.error('Calculation fetch error:', err));
}

function renderCalculation(data) {
    document.getElementById('summary-package').innerText = data.package_name;
    document.getElementById('summary-pkg-price').innerText = '৳' + parseFloat(data.package_price).toFixed(2);
    document.getElementById('summary-daily-rate').innerText = '৳' + parseFloat(data.daily_rate).toFixed(2);
    document.getElementById('summary-duration').innerText = data.duration_days + ' {{ __('recharge.days') }}';
    document.getElementById('summary-recharge-charge').innerText = '৳' + parseFloat(data.actual_charge).toFixed(2);
    document.getElementById('summary-prev-due').innerText = '৳' + parseFloat(data.previous_due).toFixed(2);
    document.getElementById('summary-curr-expiry').innerText = data.current_expiry || '{{ __('recharge.not_available') }}';
    document.getElementById('summary-new-expiry').innerText = data.new_expiry;

    const status = getSelectedPaymentStatus();
    const amountInput = document.getElementById('amount_received');

    if (status === 'due') {
        amountInput.value = '0.00';
        amountInput.readOnly = true;
    } else if (status === 'paid') {
        if (!isAmountManuallyEdited || !amountInput.value) {
            amountInput.value = parseFloat(data.actual_charge).toFixed(2);
        }
    }

    recalculateTotals();
}

function recalculateTotals() {
    if (!currentCalculation) return;

    const charge = (document.getElementById('toggle_override')?.checked && document.getElementById('actual_charge')?.value)
        ? parseFloat(document.getElementById('actual_charge').value) || 0
        : currentCalculation.actual_charge;

    document.getElementById('summary-recharge-charge').innerText = '৳' + charge.toFixed(2);

    const prevDue = currentCalculation.previous_due;
    const totalPayable = charge + prevDue;
    document.getElementById('summary-total-payable').innerText = '৳' + totalPayable.toFixed(2);

    const creditUsed = parseFloat(document.getElementById('credit_used')?.value) || 0;
    const amountReceived = parseFloat(document.getElementById('amount_received').value) || 0;

    const effectivePaid = creditUsed + amountReceived;
    const remainingDue = Math.max(0, totalPayable - effectivePaid);

    const remDueEl = document.getElementById('summary-remaining-due');
    remDueEl.innerText = '৳' + remainingDue.toFixed(2);
    remDueEl.style.color = remainingDue > 0 ? 'var(--danger)' : 'var(--success)';
}

function resetSummary() {
    currentCalculation = null;
    isAmountManuallyEdited = false;
    document.getElementById('summary-package').innerText = '—';
    document.getElementById('summary-pkg-price').innerText = '৳0.00';
    document.getElementById('summary-daily-rate').innerText = '৳0.00';
    document.getElementById('summary-recharge-charge').innerText = '৳0.00';
    document.getElementById('summary-prev-due').innerText = '৳0.00';
    document.getElementById('summary-total-payable').innerText = '৳0.00';
    document.getElementById('summary-remaining-due').innerText = '৳0.00';
    document.getElementById('summary-curr-expiry').innerText = '—';
    document.getElementById('summary-new-expiry').innerText = '—';
    const amountInput = document.getElementById('amount_received');
    if (amountInput) {
        amountInput.value = '';
        amountInput.readOnly = false;
    }
}

function openConfirmationModal() {
    const custId = document.getElementById('customer_id').value;
    if (!custId) {
        alert('Please select a customer first.');
        return;
    }
    if (!currentCalculation) {
        alert('Please wait for the recharge calculation to load.');
        return;
    }

    // Populate confirmation modal fields
    document.getElementById('modal-cust-name').innerText = currentCalculation.customer_name;
    document.getElementById('modal-cust-code').innerText = currentCalculation.customer_code;
    document.getElementById('modal-pppoe').innerText = document.getElementById('pppoe_username').value || 'Unchanged';
    document.getElementById('modal-pkg-name').innerText = currentCalculation.package_name;
    document.getElementById('modal-pkg-price').innerText = '৳' + currentCalculation.package_price.toFixed(2) + ' / mo';
    document.getElementById('modal-duration').innerText = currentCalculation.duration_days + ' Days';
    document.getElementById('modal-charge').innerText = document.getElementById('summary-recharge-charge').innerText;
    document.getElementById('modal-prev-due').innerText = '৳' + currentCalculation.previous_due.toFixed(2);
    document.getElementById('modal-credit-used').innerText = '৳' + (parseFloat(document.getElementById('credit_used')?.value) || 0).toFixed(2);
    
    const status = getSelectedPaymentStatus();
    const statusEl = document.getElementById('modal-pay-status');
    if (status === 'paid') {
        statusEl.innerText = 'Fully Paid';
        statusEl.style.color = '#10b981';
    } else if (status === 'partial') {
        statusEl.innerText = 'Partial Payment';
        statusEl.style.color = '#f59e0b';
    } else {
        statusEl.innerText = 'Due / Unpaid';
        statusEl.style.color = '#ef4444';
    }

    document.getElementById('modal-received').innerText = '৳' + (parseFloat(document.getElementById('amount_received').value) || 0).toFixed(2);
    document.getElementById('modal-rem-due').innerText = document.getElementById('summary-remaining-due').innerText;
    document.getElementById('modal-curr-expiry').innerText = currentCalculation.current_expiry || 'Not Available';
    document.getElementById('modal-new-expiry').innerText = currentCalculation.new_expiry;
    document.getElementById('modal-pay-method').innerText = document.getElementById('payment_method').value.replace('_', ' ');
    document.getElementById('modal-send-sms').innerText = document.getElementById('send_sms').checked ? 'Yes (Automated SMS)' : 'No (SMS Off)';
    document.getElementById('modal-send-sms').style.color = document.getElementById('send_sms').checked ? '#38bdf8' : 'var(--text-dim)';

    document.getElementById('recharge-modal-backdrop').style.display = 'block';
    document.getElementById('recharge-confirm-modal').style.display = 'block';
}

function closeConfirmationModal() {
    document.getElementById('recharge-modal-backdrop').style.display = 'none';
    document.getElementById('recharge-confirm-modal').style.display = 'none';
}

function submitRechargeForm() {
    const btn = document.getElementById('final-submit-btn');
    btn.disabled = true;
    btn.innerText = '{{ __('recharge.processing') }}';
    document.getElementById('recharge-form').submit();
}

function handleFormSubmit(e) {
    const btn = document.getElementById('open-confirm-modal-btn');
    btn.disabled = true;
    btn.innerText = '{{ __('recharge.processing') }}';
    return true;
}

// Auto-initialize if subscriber was pre-selected
document.addEventListener('DOMContentLoaded', function () {
    const custSelect = document.getElementById('customer_id');
    if (custSelect.value) {
        handleCustomerChange(custSelect.value);
    }
});
</script>
@endsection
