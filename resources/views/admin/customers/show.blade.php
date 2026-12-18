@extends('layouts.app')

@section('title', 'Customer Profile: ' . $customer->customer_code)

@section('content')
<!-- =========================================================================
     1. ENTERPRISE SAAS CUSTOMER PROFILE - PREMIUM COVER & CENTERED IDENTITY
     ========================================================================= -->
<div class="saas-profile-header-card saas-profile-hero">
    {{-- Premium Abstract Dark Network Cover Banner --}}
    <div class="saas-profile-cover">
        <div class="saas-cover-top-bar">
            {{-- Breadcrumb Pill --}}
            <div class="saas-cover-breadcrumbs saas-hero-breadcrumbs">
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                <span>/</span>
                <a href="{{ route('admin.customers.index') }}">Customers</a>
                <span>/</span>
                <span style="color: var(--text-main); font-family: var(--font-mono);">{{ $customer->customer_code }}</span>
            </div>

            {{-- Floating Actions (Top-Right on Desktop, responsive on Mobile) --}}
            <div class="saas-cover-actions saas-hero-right">
                <a href="{{ route('admin.customers.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Return to Customer Directory">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Back to Directory</span>
                </a>
                @if(auth()->user()?->hasPermission('customers.edit'))
                <a href="{{ route('admin.customers.edit', $customer) }}" class="rd-btn rd-btn-primary rd-btn-sm" title="Edit Customer Details">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Edit Customer</span>
                </a>
                @endif

                {{-- Production-Grade Three-Dot More Actions Menu --}}
                <div class="customer-more-actions-wrap" style="position: relative; display: inline-block;">
                    <button type="button" 
                            class="rd-btn rd-btn-outline rd-btn-sm customer-more-actions-btn" 
                            id="customer-more-actions-btn" 
                            aria-haspopup="true" 
                            aria-expanded="false" 
                            aria-label="{{ __('customers.more_actions') }}" 
                            title="{{ __('customers.more_actions') }}" 
                            onclick="toggleCustomerMoreActions(event)"
                            style="padding: 0.35rem 0.6rem; min-width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 24 24" style="pointer-events: none;">
                            <circle cx="12" cy="5" r="1.75" />
                            <circle cx="12" cy="12" r="1.75" />
                            <circle cx="12" cy="19" r="1.75" />
                        </svg>
                    </button>

                    {{-- RIGHT-SIDE ACTION FLYOUT / POPOVER PANEL & BACKDROP --}}
                    <div id="customer-more-actions-backdrop" 
                         class="customer-more-actions-backdrop" 
                         onclick="closeCustomerMoreActions()" 
                         style="display: none;"></div>

                    <div id="customer-more-actions-dropdown" 
                         class="customer-more-actions-panel" 
                         role="dialog" 
                         aria-modal="true" 
                         aria-labelledby="cma-panel-title" 
                         style="display: none;">
                        
                        {{-- Fixed Sticky Panel Header --}}
                        <div class="cma-panel-header">
                            <div class="cma-header-title-wrap">
                                <svg class="cma-header-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                                <span id="cma-panel-title" class="cma-panel-title">{{ __('customers.more_actions') }}</span>
                            </div>
                            <button type="button" 
                                    class="cma-panel-close-btn" 
                                    aria-label="Close" 
                                    title="{{ __('common.close') ?? 'Close' }}"
                                    onclick="closeCustomerMoreActions()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {{-- Inner Scrollable Action-List Area --}}
                        <div class="cma-panel-body" role="menu">
                            @php
                                $user = auth()->user();
                                $canRecharge = $user?->hasPermission('recharge.create');
                                $canBillingCreate = $user?->hasPermission('billing.create');
                                $canCustomerEdit = $user?->hasPermission('customers.edit');
                                $canCustomerDelete = $user?->hasPermission('customers.delete');
                                $canBillingView = $user?->hasPermission('billing.view') || $user?->hasPermission('customers.view');
                                $assignedOnu = $onu ?? ($customer->assigned_onu ?? null);
                            @endphp

                            {{-- GROUP: CUSTOMER (Recharge & Payment prioritized at top) --}}
                            @if($canRecharge || $canBillingCreate || $canCustomerEdit || $canBillingView)
                            <div class="cma-group">
                                <div class="cma-group-title">{{ __('customers.group_customer') }}</div>

                                {{-- Operational Action: Recharge / Renew --}}
                                @if($canRecharge)
                                <a href="{{ route('admin.recharges.create', ['customer_id' => $customer->id]) }}" class="cma-item" role="menuitem">
                                    <span class="cma-icon" style="color: #06b6d4;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.recharge_renew') }}</span>
                                    </div>
                                </a>
                                @endif

                                {{-- Operational Action: Collect Payment --}}
                                @if($canBillingCreate)
                                <a href="{{ route('admin.payments.create', ['customer_id' => $customer->id]) }}" class="cma-item" role="menuitem">
                                    <span class="cma-icon" style="color: #10b981;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.collect_payment') }}</span>
                                    </div>
                                </a>
                                @endif

                                {{-- Package & Billing Cycle Management --}}
                                @if($canCustomerEdit)
                                <a href="{{ route('admin.customers.edit', $customer) }}#package_id" class="cma-item" role="menuitem">
                                    <span class="cma-icon" style="color: #6366f1;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.change_package') }}</span>
                                    </div>
                                </a>

                                <a href="{{ route('admin.customers.billing-cycle-change', ['search' => $customer->customer_code]) }}" class="cma-item" role="menuitem">
                                    <span class="cma-icon" style="color: #f59e0b;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.change_billing_cycle') }}</span>
                                    </div>
                                </a>
                                @endif

                                {{-- View Billing & Payments History --}}
                                @if($canBillingView)
                                <button type="button" class="cma-item cma-btn-item" role="menuitem" onclick="switchProfileTab('tab-billing');">
                                    <span class="cma-icon" style="color: #38bdf8;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.view_billing_payments') }}</span>
                                    </div>
                                </button>
                                @endif

                                {{-- Edit Profile --}}
                                @if($canCustomerEdit)
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="cma-item" role="menuitem">
                                    <span class="cma-icon" style="color: #818cf8;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.edit_customer_profile') }}</span>
                                    </div>
                                </a>

                                <button type="button" class="cma-item cma-btn-item" role="menuitem" onclick="focusStatusSwitch();">
                                    <span class="cma-icon" style="color: #a78bfa;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.change_customer_status') }}</span>
                                    </div>
                                </button>

                                <button type="button" class="cma-item cma-btn-item" role="menuitem" onclick="focusSmsCard();">
                                    <span class="cma-icon" style="color: #38bdf8;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.send_sms_notice') }}</span>
                                    </div>
                                </button>
                                @endif
                            </div>
                            <div class="cma-divider"></div>
                            @endif

                            {{-- GROUP: NETWORK --}}
                            <div class="cma-group">
                                <div class="cma-group-title">{{ __('customers.group_network') }}</div>
                                @if($customer->router && $customer->pppoe_username)
                                <a href="{{ route('admin.network.pppoe.show', ['router' => $customer->router->id, 'username' => rawurlencode($customer->pppoe_username)]) }}" class="cma-item" role="menuitem">
                                    <span class="cma-icon" style="color: #06b6d4;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.open_live_monitor') }}</span>
                                    </div>
                                </a>
                                @else
                                <button type="button" class="cma-item cma-btn-item" role="menuitem" onclick="document.getElementById('live-bandwidth-card')?.scrollIntoView({behavior: 'smooth'}); closeCustomerMoreActions();">
                                    <span class="cma-icon" style="color: #06b6d4;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.open_live_monitor') }}</span>
                                    </div>
                                </button>
                                @endif

                                <button type="button" class="cma-item cma-btn-item" role="menuitem" onclick="switchProfileTab('tab-network');">
                                    <span class="cma-icon" style="color: #6366f1;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.network_pppoe_details') }}</span>
                                    </div>
                                </button>

                                @if($assignedOnu)
                                <button type="button" class="cma-item cma-btn-item" role="menuitem" onclick="switchProfileTab('tab-infrastructure');">
                                    <span class="cma-icon" style="color: #10b981;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.onu_details') }}</span>
                                    </div>
                                    <span class="cma-badge cma-badge-success">{{ ucfirst($onuTelemetry['status'] ?? $assignedOnu->status ?? 'Bound') }}</span>
                                </button>
                                @else
                                <div class="cma-item cma-item-disabled" role="menuitem" aria-disabled="true" title="{{ __('customers.no_onu_assigned_desc') }}">
                                    <span class="cma-icon" style="color: var(--text-muted, #94a3b8);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.onu_details') }}</span>
                                    </div>
                                    <span class="cma-badge cma-badge-neutral">{{ __('customers.not_configured') }}</span>
                                </div>
                                @endif
                            </div>
                            <div class="cma-divider"></div>

                            {{-- GROUP: PORTAL & SECURITY --}}
                            @if($canCustomerEdit)
                            <div class="cma-group">
                                <div class="cma-group-title">{{ __('customers.group_portal_security') }}</div>
                                <a href="{{ route('admin.customers.edit', $customer) }}#portal-credentials-card" class="cma-item" role="menuitem">
                                    <span class="cma-icon" style="color: #ec4899;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.manage_portal_password') }}</span>
                                    </div>
                                </a>
                            </div>
                            <div class="cma-divider"></div>
                            @endif

                            {{-- GROUP: DOCUMENTS --}}
                            <div class="cma-group">
                                <div class="cma-group-title">{{ __('customers.group_documents') }}</div>
                                <button type="button" class="cma-item cma-btn-item" role="menuitem" onclick="closeCustomerMoreActions(); window.print();">
                                    <span class="cma-icon" style="color: #818cf8;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.print_customer_profile') }}</span>
                                    </div>
                                </button>

                                <a href="{{ route('admin.customers.export', $customer) }}" class="cma-item" role="menuitem" onclick="closeCustomerMoreActions();">
                                    <span class="cma-icon" style="color: #059669;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label">{{ __('customers.export_customer_profile') }}</span>
                                    </div>
                                </a>
                            </div>

                            {{-- GROUP: DANGER ZONE --}}
                            @if($canCustomerDelete)
                            <div class="cma-divider"></div>
                            <div class="cma-group cma-group-danger">
                                <div class="cma-group-title" style="color: rgba(239, 68, 68, 0.85);">{{ __('customers.group_danger') }}</div>
                                <button type="button" class="cma-item cma-btn-item cma-item-danger" role="menuitem" onclick="confirmDeleteCustomer();">
                                    <span class="cma-icon" style="color: #ef4444;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </span>
                                    <div class="cma-item-text">
                                        <span class="cma-item-label" style="color: #ef4444; font-weight: 600;">{{ __('customers.delete_customer') }}</span>
                                    </div>
                                </button>
                            </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Horizontally Centered Avatar Overlapping the Cover Edge --}}
    <div class="saas-avatar-centered-wrap">
        @include('partials.subscriber-avatar', ['customer' => $customer])
    </div>

    {{-- Centered Customer Identity & Status Details --}}
    <div class="saas-identity-centered-body">
        <h1 class="saas-centered-name saas-hero-name">{{ $customer->full_name }}</h1>
        <span class="saas-centered-code saas-hero-code">{{ $customer->customer_code }}</span>

        <div class="saas-centered-badges">
            @if($customer->status === 'active')
                <span class="rd-badge badge-success"><span class="pulse-dot"></span>Active Line</span>
            @elseif($customer->status === 'suspended')
                <span class="rd-badge badge-danger">Suspended</span>
            @elseif($customer->status === 'expired')
                <span class="rd-badge badge-warning">Expired</span>
            @else
                <span class="rd-badge badge-neutral">Pending Installation</span>
            @endif

            {{-- Live Internet / Session Status --}}
            @php
                $isLiveOnline = ($customer->internet_status['state'] ?? '') === 'online' || !empty($mikrotikLiveState['session']);
            @endphp
            @include('partials.customer-connection-badge', ['customer' => $customer])

            <span class="rd-badge badge-neutral" style="text-transform: uppercase; font-family: var(--font-mono); font-size: 0.72rem;">
                {{ $customer->connection_type }}
            </span>

            @if($customer->user && $customer->user->status === 'active')
                <span class="rd-badge badge-success" title="Portal Login ID: {{ $customer->phone }}"><span class="pulse-dot"></span>Portal Active</span>
            @elseif($customer->user)
                <span class="rd-badge badge-warning">Portal Inactive</span>
            @else
                <span class="rd-badge badge-neutral" style="color: #f87171; border-color: rgba(239, 68, 68, 0.25);">Portal Not Created</span>
            @endif
        </div>

        <div class="saas-centered-submeta">
            <span>Package: <strong>{{ $customer->package?->name ?? 'No Plan Assigned' }}</strong></span>
            <span>&bull;</span>
            <span>Area: <strong>{{ $customer->area->name ?? 'Default Area' }}</strong></span>
            <span>&bull;</span>
            <span>Connected: <strong>{{ $customer->connection_date ? $customer->connection_date->format('M d, Y') : ($customer->created_at ? $customer->created_at->format('M d, Y') : 'Not Set') }}</strong></span>
        </div>
    </div>
</div>

<!-- =========================================================================
     2. QUICK CUSTOMER STATISTICS (TOP KPI SUMMARY ROW)
     ========================================================================= -->
<div class="saas-kpi-grid">
    <!-- 1. Active Bandwidth Plan -->
    <div class="saas-kpi-card" style="--kpi-accent: #06b6d4; --kpi-icon-bg: rgba(6, 182, 212, 0.12);">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">Active Bandwidth Plan</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value" title="{{ $customer->package?->name ?? 'No Plan' }}">
            @if($customer->package)
                <a href="{{ route('admin.packages.show', $customer->package) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                    {{ $customer->package->name }}
                </a>
            @else
                <span style="color: var(--text-dim);">No Local Package</span>
            @endif
        </div>
        <div class="saas-kpi-sub">
            @if($customer->package)
                {{ $customer->package->speed_mbps ?? 0 }} Mbps &bull;
                @if($isGloballyMapped)
                    <span style="color: #34d399; font-weight: 600;">Mapping: Matched</span>
                @else
                    <span style="font-family: var(--font-mono); color: var(--primary-light);">{{ $customer->package->mikrotik_profile ?: 'default-queue' }}</span>
                @endif
            @elseif($recommendedPackage)
                <span style="font-family: var(--font-mono); color: #a78bfa;">Profile: {{ $customer->mikrotik_profile }}</span> &bull; <span style="color: #34d399; font-weight: 600;">Recommended Available</span>
            @elseif($customer->mikrotik_profile)
                <span style="font-family: var(--font-mono); color: #a78bfa;">Profile: {{ $customer->mikrotik_profile }}</span> &bull; <span style="color: var(--text-dim);">Unmapped</span>
            @else
                <span style="color: var(--text-dim);">Not Mapped</span>
            @endif
        </div>
    </div>

    <!-- 2. Monthly Rate -->
    <div class="saas-kpi-card" style="--kpi-accent: #818cf8; --kpi-icon-bg: rgba(129, 140, 248, 0.12);">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">Monthly Rate</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value" style="font-family: var(--font-mono);">
            {{ setting('currency_symbol', '৳') }}{{ number_format($customer->effective_monthly_bill, 2) }}
            <span style="font-size: 0.72rem; color: var(--text-dim); font-weight: normal;">/mo</span>
        </div>
        <div class="saas-kpi-sub">
            @if($customer->monthly_bill !== null && (float)$customer->monthly_bill !== (float)($customer->package?->price ?? 0))
                <span class="rd-badge badge-neutral" style="font-size: 0.68rem; padding: 0.1rem 0.4rem;">Custom Rate</span>
            @elseif($customer->package)
                <span style="color: var(--text-dim);">Standard tier price</span>
            @else
                <span style="color: var(--text-dim);">Unmapped rate</span>
            @endif
        </div>
    </div>

    <!-- 3. Current Due Balance -->
    <div class="saas-kpi-card" style="--kpi-accent: {{ $customer->balance > 0 ? '#ef4444' : '#10b981' }}; --kpi-icon-bg: {{ $customer->balance > 0 ? 'rgba(239, 68, 68, 0.12)' : 'rgba(16, 185, 129, 0.12)' }};">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">Current Due Balance</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value" style="font-family: var(--font-mono); color: {{ $customer->balance > 0 ? 'var(--danger)' : 'var(--success)' }};">
            {{ setting('currency_symbol', '৳') }}{{ number_format($customer->balance, 2) }}
        </div>
        <div class="saas-kpi-sub" style="color: {{ $customer->balance > 0 ? 'var(--danger)' : 'var(--text-dim)' }};">
            {{ $customer->balance > 0 ? 'Outstanding payment required' : 'All dues cleared' }}
        </div>
    </div>

    <!-- 4. Account Credit -->
    <div class="saas-kpi-card" style="--kpi-accent: #06b6d4; --kpi-icon-bg: rgba(6, 182, 212, 0.12);">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">Account Credit</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value" style="font-family: var(--font-mono); color: {{ ($customer->credit_balance ?? 0) > 0 ? 'var(--cyan-fiber)' : 'var(--text-dim)' }};">
            {{ setting('currency_symbol', '৳') }}{{ number_format($customer->credit_balance ?? 0, 2) }}
        </div>
        <div class="saas-kpi-sub">
            {{ ($customer->credit_balance ?? 0) > 0 ? 'Advance balance available' : 'No advance credit' }}
        </div>
    </div>

    <!-- 5. Billing Cycle & Expiry -->
    <div class="saas-kpi-card" style="--kpi-accent: #f59e0b; --kpi-icon-bg: rgba(245, 158, 11, 0.12);">
        <div class="saas-kpi-header">
            <span class="saas-kpi-label">Billing Cycle &amp; Expiry</span>
            <div class="saas-kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        </div>
        <div class="saas-kpi-value">
            {{ $customer->billing_cycle_day ? 'Cycle Day ' . $customer->billing_cycle_day : 'Not Set' }}
        </div>
        <div class="saas-kpi-sub">
            Expires:
            @if(!$customer->expiry_date)
                <strong style="color: var(--text-muted);">Not Set</strong>
            @elseif($customer->connection_date && $customer->expiry_date->toDateString() < $customer->connection_date->toDateString())
                <strong style="color: var(--warning);" title="Date inconsistent with connection date">Pending Recalculation</strong>
            @else
                <strong style="color: {{ $customer->expiry_date->isPast() ? 'var(--danger)' : 'var(--text-main)' }};">
                    {{ $customer->expiry_date->format('M d, Y') }}
                </strong>
            @endif
        </div>
    </div>
</div>

<!-- =========================================================================
     3. COMPACT CONNECTION STATUS & LIVE NETWORK TELEMETRY PANEL
     Polls /admin/network/subscriber-traffic/{id} every 4 seconds.
     Zero Fake Data: All data comes directly from real RouterOS.
     ========================================================================= -->
<div class="saas-network-panel lbw-card" id="live-bandwidth-card">
    <div class="saas-network-panel-header">
        <div class="saas-network-panel-title">
            <div class="reg-icon-box" style="background: linear-gradient(135deg, #06b6d4 0%, #6366f1 100%); color: #fff; width: 34px; height: 34px; border-radius: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <div>
                <div style="font-weight: 700; font-size: 0.95rem; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                    <span>Live Network Telemetry</span>
                    @if($customer->router)
                        <span style="font-size: 0.8rem; font-weight: normal; color: var(--text-dim);">({{ $customer->router->name }})</span>
                    @endif
                </div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">Real-time bandwidth from RouterOS API &bull; Polled every 4s</div>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <span id="lbw-status-badge" class="rd-badge badge-neutral">Connecting&hellip;</span>
            <span id="lbw-last-updated" style="font-size: 0.72rem; color: var(--text-muted); font-family: var(--font-mono);"></span>

            @if($customer->router && $customer->pppoe_username)
                <a href="{{ route('admin.network.pppoe.show', ['router' => $customer->router->id, 'username' => rawurlencode($customer->pppoe_username)]) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.78rem; padding: 0.3rem 0.65rem;" title="View Detailed PPPoE Session Monitor">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <span>Open Live Monitor</span>
                </a>
            @endif

            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" id="toggle-traffic-chart-btn" onclick="toggleTrafficGraph()" style="font-size: 0.78rem; padding: 0.3rem 0.65rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                </svg>
                <span id="toggle-traffic-chart-text">Show Graph</span>
            </button>
        </div>
    </div>

    <div class="saas-network-panel-body">
        <!-- Compact 3-Gauges Row -->
        <div class="lbw-gauges" style="margin-bottom: 0;">
            <!-- Download -->
            <div class="lbw-gauge lbw-gauge-down">
                <div class="lbw-gauge-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1v13zm0 0v3"/>
                    </svg>
                </div>
                <div>
                    <div class="lbw-gauge-label">Download Speed</div>
                    <div class="lbw-gauge-value" id="lbw-download-human">&mdash;</div>
                    <div class="lbw-gauge-bar-wrap"><div class="lbw-gauge-bar lbw-gauge-bar-down" id="lbw-download-bar" style="width:0%"></div></div>
                </div>
            </div>

            <!-- Upload -->
            <div class="lbw-gauge lbw-gauge-up">
                <div class="lbw-gauge-icon" style="color: #a78bfa;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8s1 1 4 1 5-2 8-2 4 1 4 1V21s-1-1-4-1-5 2-8 2-4-1-4-1V8zm0 0V5"/>
                    </svg>
                </div>
                <div>
                    <div class="lbw-gauge-label">Upload Speed</div>
                    <div class="lbw-gauge-value lbw-gauge-value-up" id="lbw-upload-human">&mdash;</div>
                    <div class="lbw-gauge-bar-wrap"><div class="lbw-gauge-bar lbw-gauge-bar-up" id="lbw-upload-bar" style="width:0%"></div></div>
                </div>
            </div>

            <!-- Session Details -->
            <div class="lbw-gauge">
                <div class="lbw-gauge-icon" style="color: #34d399;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <div class="lbw-gauge-label">Active Session State</div>
                    <div class="lbw-session-info" id="lbw-session-info">
                        <span style="color: var(--text-muted); font-size: 0.82rem;">Connecting to router&hellip;</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Collapsible Real-time Chart -->
        <div class="lbw-chart-wrap" id="lbw-chart-wrapper" style="display: none; margin-top: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <span style="font-size: 0.75rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em;">Live Traffic Graph (Last 60 Samples)</span>
                <div style="display: flex; gap: 1rem; font-size: 0.72rem;">
                    <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width:10px;height:3px;background:#06b6d4;display:inline-block;border-radius:2px;"></span> Download</span>
                    <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width:10px;height:3px;background:#a78bfa;display:inline-block;border-radius:2px;"></span> Upload</span>
                </div>
            </div>
            <div id="lbw-chart-container" style="position:relative; width:100%; height:130px;">
                <canvas id="lbwChart"></canvas>
            </div>
        </div>

        <!-- Clean, Non-Intrusive Offline State Overlay -->
        <div id="lbw-status-overlay" class="lbw-status-overlay" style="display:none; padding: 1rem; border-radius: var(--radius-md); background: rgba(15, 23, 42, 0.92);">
            <div id="lbw-status-overlay-icon" class="lbw-overlay-icon" style="font-size: 1.5rem;">⚡</div>
            <div id="lbw-status-overlay-title" class="lbw-overlay-title" style="font-size: 0.92rem; font-weight: 700;">Connecting&hellip;</div>
            <div id="lbw-status-overlay-desc" class="lbw-overlay-desc" style="font-size: 0.78rem;"></div>
        </div>
    </div>
</div>

<!-- =========================================================================
     4. MAIN 2-COLUMN RESPONSIVE LAYOUT
     Left (68%): Tabbed Management Hub
     Right (32%): Quick Action & Operations Sidebar
     ========================================================================= -->
<div class="saas-profile-layout">

    <!-- =====================================================================
         MAIN COLUMN: SUBSCRIBER OPERATIONS DASHBOARD
         ===================================================================== -->
    <div class="saas-main-col">
        <div class="saas-tabs-container">
            {{-- Tabs Navigation Bar (Hidden visually for Single-Page Operations Dashboard) --}}
            <nav class="saas-tabs-nav" id="subscriber-tabs-nav" aria-label="Customer Profile Tabs" style="display: none !important;" aria-hidden="true">
                <button type="button" class="saas-tab-btn active" data-tab="tab-overview">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Overview</span>
                </button>

                <button type="button" class="saas-tab-btn" data-tab="tab-network">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Network & PPPoE</span>
                </button>

                <button type="button" class="saas-tab-btn" data-tab="tab-billing">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                    </svg>
                    <span>Billing & Payments</span>
                    <span class="saas-tab-badge">{{ $customer->bills->count() }}</span>
                </button>

                <button type="button" class="saas-tab-btn" data-tab="tab-infrastructure" id="tab-btn-infrastructure">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                    </svg>
                    <span>{{ __('customers.onu_details') }}</span>
                    @if($onu)
                        <span class="saas-tab-badge" style="background: rgba(16, 185, 129, 0.2); color: #34d399;">ONU</span>
                    @endif
                </button>

                <button type="button" class="saas-tab-btn" data-tab="tab-contact">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Customer Information</span>
                </button>

                <button type="button" class="saas-tab-btn" data-tab="tab-activity">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Activity</span>
                    <span class="saas-tab-badge">{{ $audits->count() }}</span>
                </button>
            </nav>

            {{-- Tabs Content Container --}}
            <div class="saas-tab-content">

                <!-- -------------------------------------------------------------
                     TAB 1: OVERVIEW (SINGLE-PAGE SUBSCRIBER OPERATIONS DASHBOARD)
                     ------------------------------------------------------------- -->
                <div class="saas-tab-pane active" id="tab-overview">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
                        <div>
                            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                                <span>{{ __('customers.operational_snapshot') }}</span>
                            </h3>
                            <p style="font-size: 0.8rem; color: var(--text-dim); margin-top: 0.15rem;">{{ __('customers.operational_snapshot_desc') }}</p>
                        </div>
                        <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-size: 0.75rem;">
                            {{ $customer->customer_code }}
                        </span>
                    </div>

                    <!-- Operations Quick Actions Toolbar -->
                    <div style="background: rgba(15, 23, 42, 0.45); border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); padding: 0.65rem 0.85rem; margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.65rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <span style="font-size: 0.76rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em; margin-right: 0.25rem;">
                                Quick Operations:
                            </span>

                            @if(auth()->user()?->hasPermission('recharge.create'))
                            <a href="{{ route('admin.recharges.create', ['customer_id' => $customer->id]) }}" class="rd-btn rd-btn-sm" style="background: linear-gradient(135deg, #06b6d4 0%, #6366f1 100%); color: #fff; font-weight: 700; border: none; box-shadow: 0 2px 8px rgba(6, 182, 212, 0.35); font-size: 0.78rem; padding: 0.35rem 0.75rem; gap: 0.35rem;" id="customer-profile-recharge-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>{{ __('customers.recharge_renew') }}</span>
                            </a>
                            @endif

                            @if(auth()->user()?->hasPermission('billing.create'))
                            <a href="{{ route('admin.payments.create', ['customer_id' => $customer->id]) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.75rem; gap: 0.35rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Collect Payment</span>
                            </a>
                            @endif

                            @if($customer->router && $customer->pppoe_username)
                            <a href="{{ route('admin.network.pppoe.show', ['router' => $customer->router->id, 'username' => rawurlencode($customer->pppoe_username)]) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.75rem; gap: 0.35rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>Open Live Monitor</span>
                            </a>
                            @endif

                            @php
                                $canAccessRemoteRouter = auth()->check()
                                    && !auth()->user()->isCustomer()
                                    && auth()->user()->user_type !== 'staff'
                                    && (auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('network.manage') || auth()->user()->hasPermission('customers.edit'));
                            @endphp

                            @if($canAccessRemoteRouter)
                                @if($customer->router && $customer->router->safe_remote_management_url)
                                    <a href="{{ $customer->router->safe_remote_management_url }}" target="_blank" rel="noopener noreferrer" class="rd-btn rd-btn-outline rd-btn-sm" style="border-color: rgba(6, 182, 212, 0.45); color: var(--cyan-fiber); font-size: 0.78rem; padding: 0.35rem 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem;" id="customer-remote-router-access-btn" title="{{ __('customers.remote_router_access') }} ({{ $customer->router->name }})">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                        <span>{{ __('customers.remote_router_access') }}</span>
                                        @if($customer->router->status === 'online')
                                            <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background-color: #10b981;" title="Router: Online"></span>
                                        @elseif($customer->router->status === 'offline')
                                            <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background-color: #ef4444;" title="Router: Offline"></span>
                                        @endif
                                    </a>
                                @elseif($customer->router)
                                    <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" style="opacity: 0.6; cursor: not-allowed; border-color: rgba(148, 163, 184, 0.3); color: var(--text-dim); font-size: 0.78rem; padding: 0.35rem 0.75rem; gap: 0.35rem;" disabled title="{{ __('customers.remote_access_not_configured_desc') }}" id="customer-remote-router-access-btn-disabled">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                        </svg>
                                        <span>{{ __('customers.remote_access_not_configured') }}</span>
                                    </button>
                                @else
                                    <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" style="opacity: 0.45; cursor: not-allowed; border-color: rgba(148, 163, 184, 0.25); color: var(--text-muted); font-size: 0.78rem; padding: 0.35rem 0.75rem; gap: 0.35rem;" disabled id="customer-remote-router-access-btn-unassigned">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <span>{{ __('customers.router_not_assigned') }}</span>
                                    </button>
                                @endif
                            @endif

                            <button type="button" onclick="document.getElementById('card-onu-ont-hardware')?.scrollIntoView({behavior: 'smooth'}) || switchProfileTab('tab-infrastructure');" class="rd-btn rd-btn-outline rd-btn-sm" style="border-color: rgba(99, 102, 241, 0.35); color: #818cf8; font-size: 0.78rem; padding: 0.35rem 0.75rem; gap: 0.35rem;" id="customer-quick-action-onu-btn" title="{{ __('customers.onu_details') }}">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                                </svg>
                                <span>{{ __('customers.onu_details') }}</span>
                                @if($onu)
                                    <span style="font-size: 0.68rem; padding: 0.05rem 0.35rem; border-radius: 4px; background: rgba(99, 102, 241, 0.15); color: #a5b4fc;">
                                        {{ ucfirst($onuTelemetry['status'] ?? $onu->status ?? 'Bound') }}
                                    </span>
                                @else
                                    <span style="font-size: 0.68rem; padding: 0.05rem 0.35rem; border-radius: 4px; background: rgba(148, 163, 184, 0.15); color: var(--text-dim);">
                                        {{ __('customers.not_configured') }}
                                    </span>
                                @endif
                            </button>
                        </div>

                        @if(auth()->user()?->hasPermission('customers.edit'))
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <button type="button" onclick="document.getElementById('quick-status-card')?.scrollIntoView({behavior: 'smooth'}); document.getElementById('new_status')?.focus();" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.75rem; gap: 0.35rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                                </svg>
                                <span>Change Status</span>
                            </button>

                            <button type="button" onclick="document.getElementById('send-sms-card')?.scrollIntoView({behavior: 'smooth'}); document.getElementById('sms_notice_text')?.focus();" class="rd-btn rd-btn-outline rd-btn-sm" style="border-color: rgba(56, 189, 248, 0.35); color: #38bdf8; font-size: 0.78rem; padding: 0.35rem 0.75rem; gap: 0.35rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                                </svg>
                                <span>Send SMS</span>
                            </button>
                        </div>
                        @endif
                    </div>

                    {{-- 1. Full Visual Connection Path Topology --}}
                    @if(!empty($fiberInfo['topology']))
                        <div style="margin-bottom: 1.25rem;">
                            @include('admin.network.partials.connection-topology', ['topology' => $fiberInfo['topology']])
                        </div>
                    @endif

                    {{-- 2. Service & Subscription + Billing & Financial Status --}}
                    @include('admin.customers.partials.overview-subscription-financial')

                    {{-- 3. PPPoE & Core MikroTik + Fiber Infrastructure / OLT Uplink --}}
                    @include('admin.customers.partials.overview-network-fiber')

                    {{-- 4. ONU / ONT Hardware & Optical Signal + Customer Router / CPE --}}
                    @include('admin.customers.partials.overview-onu-cpe')

                    <!-- =========================================================
                         PERSISTENT INTERNET USAGE SECTION (ZERO FAKE DATA)
                         ========================================================= -->
                    <div class="saas-card" style="margin-top: 1.5rem; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.6rem;">
                                <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(6, 182, 212, 0.12); border: 1px solid rgba(6, 182, 212, 0.25); display: flex; align-items: center; justify-content: center; color: var(--cyan-fiber);">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                    </svg>
                                </div>
                                <div>
                                    <h4 style="font-size: 1rem; font-weight: 700; color: var(--text-main); margin: 0;">{{ __('customers.internet_usage') }}</h4>
                                    <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.1rem;">Persistent RouterOS byte counters & daily accounting</p>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                @if(isset($accountingStatus))
                                    <span class="rd-badge {{ $accountingStatus['badge_class'] ?? 'badge-neutral' }}" style="font-size: 0.72rem; padding: 0.2rem 0.55rem;" title="{{ $accountingStatus['message'] ?? '' }}">
                                        {{ $accountingStatus['label'] ?? '' }}
                                    </span>
                                @endif
                                <span class="rd-badge badge-neutral" style="font-size: 0.72rem; padding: 0.2rem 0.55rem;">
                                    {{ $thisMonthUsage['month_name'] }}
                                </span>
                                @can('customers.edit')
                                @if($accountingStatus['can_sync'] ?? false)
                                <button type="button" id="btnSyncCustomerUsage" class="btn btn-xs" style="font-size: 0.72rem; padding: 0.25rem 0.65rem; background: rgba(6, 182, 212, 0.12); color: var(--cyan-fiber); border: 1px solid rgba(6, 182, 212, 0.3); border-radius: var(--radius-sm); cursor: pointer; display: inline-flex; align-items: center; gap: 0.35rem;" onclick="syncSubscriberUsage()">
                                    <svg id="syncUsageSpinner" xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span id="syncUsageBtnText">{{ __('customers.sync_now') }}</span>
                                </button>
                                @endif
                                @endcan
                            </div>
                        </div>

                        @if(($accountingStatus['state'] ?? '') === 'not_configured')
                            <div style="background: rgba(100, 116, 139, 0.08); border: 1px dashed var(--border-subtle); border-radius: var(--radius-sm); padding: 1.25rem; text-align: center; margin-bottom: 1.25rem;">
                                <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.4rem;">
                                    <span class="rd-badge badge-neutral" style="font-size: 0.75rem;">{{ __('customers.not_configured') }}</span>
                                    <span style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">{{ __('customers.no_usage_data_available') }}</span>
                                </div>
                                <p style="color: var(--text-dim); font-size: 0.8rem; margin: 0; max-width: 540px; margin: 0 auto;">
                                    {{ $accountingStatus['message'] }}
                                </p>
                            </div>
                        @elseif(($accountingStatus['state'] ?? '') === 'router_offline')
                            <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.25); border-radius: var(--radius-sm); padding: 0.65rem 0.9rem; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.6rem; font-size: 0.8rem; color: #f59e0b;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span>{{ $accountingStatus['message'] }} @if(!empty($accountingStatus['last_synced_human'])) &bull; Last synchronized: {{ $accountingStatus['last_synced_human'] }} @endif</span>
                            </div>
                        @elseif(!empty($accountingStatus['last_synced_human']))
                            <div style="font-size: 0.72rem; color: var(--text-dim); margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                                <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #10b981;"></span>
                                <span>Last synchronized: <strong>{{ $accountingStatus['last_synced_human'] }}</strong></span>
                                @if(!empty($accountingStatus['interface_name']))
                                    <span>&bull; Interface: <code style="font-size: 0.72rem; color: var(--cyan-fiber);">{{ $accountingStatus['interface_name'] }}</code></span>
                                @endif
                            </div>
                        @endif

                        <!-- Today's Usage Box (This Month summary card removed as required) -->
                        <div style="background: rgba(15, 23, 42, 0.35); border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); padding: 0.85rem 1rem; margin-bottom: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.5rem;">
                                <span style="font-weight: 700; font-size: 0.82rem; color: var(--text-main); text-transform: uppercase; letter-spacing: 0.05em;">{{ __('customers.todays_usage') }}</span>
                                <span style="font-family: var(--font-mono); font-weight: 800; color: var(--cyan-fiber); font-size: 0.95rem;">
                                    {{ $todayUsage['total_human'] }}
                                </span>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.8rem;">
                                <div>
                                    <div style="color: var(--text-dim); font-size: 0.72rem; display: flex; align-items: center; gap: 0.3rem;">
                                        <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#06b6d4;"></span>
                                        {{ __('customers.download') }}
                                    </div>
                                    <div style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); margin-top: 0.2rem;">
                                        {{ $todayUsage['download_human'] }}
                                    </div>
                                </div>
                                <div>
                                    <div style="color: var(--text-dim); font-size: 0.72rem; display: flex; align-items: center; gap: 0.3rem;">
                                        <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#a78bfa;"></span>
                                        {{ __('customers.upload') }}
                                    </div>
                                    <div style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); margin-top: 0.2rem;">
                                        {{ $todayUsage['upload_human'] }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Daily Usage Trend Chart -->
                        <div style="background: rgba(15, 23, 42, 0.25); border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); padding: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem; flex-wrap: wrap; gap: 0.5rem;">
                                <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.04em;">
                                    {{ __('customers.daily_usage_chart') }}
                                </span>
                                <div style="display: flex; gap: 0.85rem; font-size: 0.72rem;">
                                    <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width:10px;height:3px;background:#06b6d4;display:inline-block;border-radius:2px;"></span> {{ __('customers.download') }} (MB)</span>
                                    <span style="display: flex; align-items: center; gap: 0.3rem;"><span style="width:10px;height:3px;background:#a78bfa;display:inline-block;border-radius:2px;"></span> {{ __('customers.upload') }} (MB)</span>
                                </div>
                            </div>
                            <div style="position: relative; width: 100%; height: 160px;">
                                <canvas id="customerDailyUsageChart"></canvas>
                            </div>
                        </div>
                    </div>

                    {{-- 6. Installation & Location + Customer Portal & Contact --}}
                    @include('admin.customers.partials.overview-location-portal')

                    {{-- 7. Recent Invoices & Payments + Recharge & Renewal Summary --}}
                    @include('admin.customers.partials.overview-billing-recharge')

                    {{-- 8. Support Tickets & Complaints + Assigned Inventory Hardware --}}
                    @include('admin.customers.partials.overview-support-equipment')

                    {{-- 9. Quick Status Switch + Direct SMS Notice Dispatch --}}
                    @if(auth()->user()?->hasPermission('customers.edit'))
                    <div class="overview-grid-row" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-top: 1.25rem; margin-bottom: 1.25rem;">
                        <!-- Quick Status Switch Card -->
                        <div class="overview-card" id="quick-status-card" style="background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; display: flex; flex-direction: column;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-subtle);">
                                <div style="display: flex; align-items: center; gap: 0.6rem;">
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(99, 102, 241, 0.15); display: flex; align-items: center; justify-content: center; color: var(--primary-light);">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                                        </svg>
                                    </div>
                                    <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                                        Quick Status Switch
                                    </h4>
                                </div>
                                <span class="rd-badge {{ $customer->status === 'active' ? 'badge-approved' : ($customer->status === 'suspended' ? 'badge-danger' : 'badge-neutral') }}" style="font-size: 0.7rem; text-transform: uppercase;">
                                    Current: {{ ucfirst($customer->status) }}
                                </span>
                            </div>

                            <form action="{{ route('admin.customers.status', $customer) }}" method="POST" style="margin: 0; display: flex; flex-direction: column; flex: 1;">
                                @csrf
                                <div class="reg-field">
                                    <label class="reg-label" for="new_status" style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.35rem; display: block;">Account Status</label>
                                    <select name="status" id="new_status" class="reg-select" style="width: 100%;">
                                        <option value="active" {{ $customer->status === 'active' ? 'selected' : '' }}>Active (Connected)</option>
                                        <option value="suspended" {{ $customer->status === 'suspended' ? 'selected' : '' }}>Suspended (Cut off)</option>
                                        <option value="expired" {{ $customer->status === 'expired' ? 'selected' : '' }}>Expired (Overdue)</option>
                                        <option value="pending" {{ $customer->status === 'pending' ? 'selected' : '' }}>Pending Installation</option>
                                    </select>
                                </div>

                                <div class="reg-field" style="margin-top: 0.85rem;">
                                    <label class="reg-label" for="reason" style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.35rem; display: block;">Status Change Reason (Optional)</label>
                                    <input type="text" name="reason" id="reason" class="reg-input" style="width: 100%;" placeholder="e.g. Unpaid bill cutoff or payment confirmed">
                                </div>

                                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; margin-top: 1rem; justify-content: center; font-size: 0.82rem; padding: 0.5rem 1rem;">
                                    Update Customer Status
                                </button>
                            </form>

                            @if($recommendedPackage)
                            <div style="padding: 0.85rem 1rem; background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); border-radius: var(--radius-sm); margin-top: 1rem;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                                    <span style="font-size: 0.76rem; font-weight: 700; color: #34d399; text-transform: uppercase; letter-spacing: 0.05em;">
                                        Recommended Package Available
                                    </span>
                                    <span class="rd-badge badge-approved" style="font-size: 0.65rem; padding: 0.1rem 0.4rem;">Router Mapping Found</span>
                                </div>
                                <div style="font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.2rem;">
                                    RouterOS Profile: <strong style="color: var(--cyan-fiber); font-family: var(--font-mono);">{{ $customer->mikrotik_profile }}</strong>
                                </div>
                                <div style="font-size: 0.82rem; color: var(--text-main); font-weight: 600; margin-bottom: 0.65rem;">
                                    Mapped Package: <strong style="color: #34d399;">{{ $recommendedPackage->name }}</strong> ({{ $recommendedPackage->speed_mbps }} Mbps &bull; {{ setting('currency_symbol', '৳') }}{{ number_format($recommendedPackage->price, 2) }}/mo)
                                </div>
                                <form action="{{ route('admin.customers.apply-mapped-package', $customer) }}" method="POST" onsubmit="return confirm('Apply mapped package \'{{ $recommendedPackage->name }}\' to {{ $customer->full_name }}? This updates the local billing record only and will not alter RouterOS.')">
                                    @csrf
                                    <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.4rem 0.85rem; font-size: 0.78rem; width: 100%; justify-content: center; gap: 0.4rem;" id="apply-mapped-package-btn">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Apply Mapped Package</span>
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>

                        <!-- Direct SMS Notice Dispatch Card -->
                        <div class="overview-card" id="send-sms-card" style="background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; display: flex; flex-direction: column;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-subtle);">
                                <div style="display: flex; align-items: center; gap: 0.6rem;">
                                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(56, 189, 248, 0.15); display: flex; align-items: center; justify-content: center; color: #38bdf8;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                                        </svg>
                                    </div>
                                    <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--text-main); margin: 0; text-transform: uppercase; letter-spacing: 0.04em;">
                                        Send SMS Notice
                                    </h4>
                                </div>
                                <span style="font-size: 0.72rem; color: var(--text-dim); font-family: var(--font-mono); background: rgba(15, 23, 42, 0.4); padding: 0.2rem 0.5rem; border-radius: 4px; border: 1px solid var(--border-subtle);">
                                    {{ \App\Models\SmsLog::mask($customer->phone) }}
                                </span>
                            </div>

                            <form action="{{ route('admin.customers.send-sms', $customer) }}" method="POST" style="margin: 0; display: flex; flex-direction: column; flex: 1;">
                                @csrf
                                <div class="reg-field" style="flex: 1; display: flex; flex-direction: column;">
                                    <label class="reg-label" for="sms_notice_text" style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.35rem; display: block;">Message Content</label>
                                    <textarea name="message" id="sms_notice_text" class="reg-input" rows="4" required placeholder="Type custom SMS notice, billing alert, or maintenance reminder for customer..." style="width: 100%; flex: 1; min-height: 95px;"></textarea>
                                </div>

                                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; margin-top: 1rem; justify-content: center; font-size: 0.82rem; padding: 0.5rem 1rem; gap: 0.4rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                    </svg>
                                    <span>Dispatch Notice SMS</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endif

                    {{-- 10. Danger Zone / Irreversible Removal (Full-Width at Very Bottom) --}}
                    @if(auth()->user()?->hasPermission('customers.delete'))
                    <div class="saas-danger-card" style="margin-top: 1.5rem; width: 100%; border: 1px solid rgba(239, 68, 68, 0.35); border-radius: var(--radius-md); background: linear-gradient(180deg, rgba(239, 68, 68, 0.05) 0%, rgba(15, 23, 42, 0.4) 100%);">
                        <div class="saas-danger-header" style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; border-bottom: 1px solid rgba(239, 68, 68, 0.2);">
                            <h4 class="saas-danger-title" style="font-size: 0.95rem; font-weight: 700; color: #ef4444; margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>Danger Zone</span>
                            </h4>
                            <span class="rd-badge badge-danger" style="font-size: 0.65rem; padding: 0.1rem 0.45rem;">Irreversible</span>
                        </div>

                        <div class="saas-danger-body" style="padding: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                            <div style="max-width: 650px;">
                                <div style="font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 0.25rem;">Permanent Subscriber Deletion</div>
                                <p style="font-size: 0.78rem; color: var(--text-dim); margin: 0; line-height: 1.45;">
                                    Permanently delete this customer record, disconnect and unbind optical hardware, and revoke portal access. This action cannot be reversed.
                                </p>
                            </div>

                            <form action="{{ route('admin.customers.destroy', $customer) }}" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete customer {{ $customer->full_name }} ({{ $customer->customer_code }})? This action cannot be reversed.');" style="margin: 0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rd-btn rd-btn-danger" style="justify-content: center; font-size: 0.82rem; padding: 0.5rem 1.15rem; gap: 0.4rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>Delete Customer Permanently</span>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endif
                </div>

                <!-- -------------------------------------------------------------
                     TAB 2: NETWORK & PPPOE
                     ------------------------------------------------------------- -->
                <div class="saas-tab-pane" id="tab-network">
                    <div style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; background: rgba(15, 23, 42, 0.45); padding: 0.65rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="font-size: 0.82rem; color: var(--text-dim); font-weight: 600;">Detailed Network &amp; PPPoE Inspection</span>
                        <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-overview');" style="font-size: 0.78rem; gap: 0.35rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Back to Operations Dashboard</span>
                        </button>
                    </div>

                    <!-- SECTION: MIKROTIK CONNECTION -->
                    @if($customer->router || $customer->pppoe_username)
                    <div style="margin-bottom: 2rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--cyan-fiber); margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                    MikroTik Connection
                                </h3>
                                <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.15rem;">Direct router binding and live PPPoE subscriber state</p>
                            </div>

                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span class="rd-badge badge-success">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin-right: 0.2rem;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                    </svg>
                                    Relationship: Linked
                                </span>

                                @if($customer->router && $customer->pppoe_username)
                                    <a href="{{ route('admin.network.pppoe.show', ['router' => $customer->router->id, 'username' => rawurlencode($customer->pppoe_username)]) }}" class="rd-btn rd-btn-sm rd-btn-primary" style="font-size: 0.78rem; padding: 0.35rem 0.75rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Open Live Monitor</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        @php
                            $secretData = $mikrotikLiveState['secret'] ?? null;
                            $sessionData = $mikrotikLiveState['session'] ?? null;
                            $profileName = $customer->mikrotik_profile ?: ($secretData['profile'] ?? ($customer->package?->name ?? 'Default'));
                            $assignedIpVal = $sessionData['address'] ?? ($customer->ip_address ?: ($secretData['remote_address'] ?? 'No Data Available'));
                            $callerIdVal = $sessionData['caller_id'] ?? ($customer->mac_address ?: ($secretData['caller_id'] ?? 'No Data Available'));
                            $sessionUptimeVal = $sessionData['uptime'] ?? ($isLiveOnline ? 'Active' : 'No Data Available');
                        @endphp

                        @if(isset($mikrotikLiveState['success']) && !$mikrotikLiveState['success'])
                        <div style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.22); border-radius: var(--radius-md); padding: 0.75rem 1rem; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem;">
                            <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(239, 68, 68, 0.15); color: #f87171; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div>
                                <div style="font-weight: 700; color: #f87171; font-size: 0.88rem;">Router Unreachable</div>
                                <div style="font-size: 0.78rem; color: var(--text-dim);">Live network information is temporarily unavailable. Showing local configuration records.</div>
                            </div>
                        </div>
                        @endif

                        <div class="saas-def-grid-2 cust-network-info-box" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid rgba(6, 182, 212, 0.2);">
                            <div class="saas-def-item">
                                <span class="saas-def-label">Router</span>
                                <div class="saas-def-val">
                                    @if($customer->router)
                                        <a href="{{ route('admin.routers.show', $customer->router) }}" style="color: var(--cyan-fiber); font-weight: 700;">
                                            {{ $customer->router->name }}
                                        </a>
                                        <span style="font-size: 0.8rem; color: var(--text-dim);">({{ $customer->router->ip_address }})</span>
                                    @else
                                        <span style="color: var(--text-dim);">Not Assigned</span>
                                    @endif
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">PPPoE Username</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber);">
                                    {{ $customer->pppoe_username ?: 'None' }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">MikroTik Profile</span>
                                <div class="saas-def-val">
                                    <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-weight: 700; font-size: 0.82rem; color: #a78bfa;">
                                        {{ $profileName }}
                                    </span>
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Live State</span>
                                <div class="saas-def-val">
                                    @if(isset($mikrotikLiveState['success']) && !$mikrotikLiveState['success'])
                                        <span class="rd-badge badge-danger">Router Unreachable</span>
                                    @elseif($isLiveOnline)
                                        <span class="rd-badge badge-success"><span class="pulse-dot"></span>Online</span>
                                    @else
                                        <span class="rd-badge badge-neutral">Offline</span>
                                    @endif
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Assigned IP</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono);">
                                    {{ $assignedIpVal }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">MAC / Caller ID</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono);">
                                    {{ $callerIdVal }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Session Uptime</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: {{ $isLiveOnline ? 'var(--success)' : 'var(--text-dim)' }};">
                                    {{ $sessionUptimeVal }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Relationship</span>
                                <div class="saas-def-val">
                                    <span class="rd-badge badge-success">Linked</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- SECTION: PPPOE CREDENTIALS & SECRETS -->
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 0;">PPPoE Credentials &amp; Network Configuration</h3>
                                <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.15rem;">Customer authentication, IP assignment and zone binding</p>
                            </div>
                            <span class="rd-badge badge-neutral" style="text-transform: uppercase; font-family: var(--font-mono); font-size: 0.72rem;">
                                {{ $customer->connection_type }}
                            </span>
                        </div>

                        <div class="saas-def-grid-2">
                            <div class="saas-def-item">
                                <span class="saas-def-label">PPPoE Username</span>
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem;">
                                    <span style="font-family: var(--font-mono); font-size: 1.05rem; font-weight: 700; color: var(--cyan-fiber);" id="pppoe-user-val">
                                        {{ $customer->pppoe_username ?: 'Not Set' }}
                                    </span>
                                    @if($customer->pppoe_username)
                                        <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="copyToClipboard('{{ $customer->pppoe_username }}', this)" title="Copy Username" style="padding: 0.2rem 0.45rem; font-size: 0.7rem;">
                                            Copy
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">PPPoE Password</span>
                                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem;">
                                    @if(!empty($customer->decrypted_pppoe_password))
                                        <span id="pppoe-password-display" style="font-family: var(--font-mono); font-size: 1.05rem; font-weight: 700; color: var(--primary-light); letter-spacing: 2px;" data-secret="{{ $customer->decrypted_pppoe_password }}" data-masked="true">
                                            &bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;
                                        </span>
                                        <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" id="toggle-password-btn" onclick="togglePasswordVisibility()" title="Show/Hide Password" style="padding: 0.2rem 0.5rem; font-size: 0.7rem;">
                                            <svg id="toggle-password-icon" xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span id="toggle-password-text">Show</span>
                                        </button>
                                        <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="copyToClipboard('{{ $customer->decrypted_pppoe_password }}', this)" title="Copy Password" style="padding: 0.2rem 0.45rem; font-size: 0.7rem;">
                                            Copy
                                        </button>
                                    @else
                                        <span style="font-size: 0.82rem; font-weight: 600; color: #a78bfa;">
                                            Existing RouterOS Credential — Not Modified
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Assigned IP Address</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono);">
                                    {{ $customer->ip_address ?: 'Dynamic / Auto DHCP' }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">MAC Address Binding</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono);">
                                    {{ $customer->mac_address ?: 'Unrestricted (No Lock)' }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Coverage Zone</span>
                                <div class="saas-def-val">
                                    @if($customer->area)
                                        <a href="{{ route('admin.areas.show', $customer->area) }}" style="color: var(--primary-light); text-decoration: none;">
                                            {{ $customer->area->name }}
                                        </a>
                                        @if($customer->area->code)
                                            <span style="font-family: var(--font-mono); font-size: 0.78rem; color: var(--text-dim);">({{ $customer->area->code }})</span>
                                        @endif
                                    @else
                                        <span style="color: var(--text-dim);">Unassigned Area</span>
                                    @endif
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Installation Address</span>
                                <div class="saas-def-val" style="color: var(--text-muted); font-size: 0.88rem;">
                                    {{ $customer->installation_address ?: 'No physical address specified' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- -------------------------------------------------------------
                     TAB 3: BILLING & PAYMENTS
                     ------------------------------------------------------------- -->
                <div class="saas-tab-pane" id="tab-billing">
                    <div style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; background: rgba(15, 23, 42, 0.45); padding: 0.65rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="font-size: 0.82rem; color: var(--text-dim); font-weight: 600;">Detailed Billing &amp; Payment History</span>
                        <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-overview');" style="font-size: 0.78rem; gap: 0.35rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Back to Operations Dashboard</span>
                        </button>
                    </div>

                    <!-- Invoices Section -->
                    <div style="margin-bottom: 2.25rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--warning);">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                                    </svg>
                                    Recent Invoices &amp; Billing History
                                </h3>
                                <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.15rem;">Monthly invoices, payable dues and settlement status</p>
                            </div>

                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span class="rd-badge badge-neutral">{{ $customer->bills->count() }} Invoices</span>
                                @if(auth()->user()?->hasPermission('billing.create'))
                                <a href="{{ route('admin.payments.create', ['customer_id' => $customer->id]) }}" class="rd-btn rd-btn-sm rd-btn-primary" style="font-size: 0.78rem; padding: 0.35rem 0.75rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Collect Payment</span>
                                </a>
                                @endif
                            </div>
                        </div>

                        <div class="rd-table-responsive" style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md);">
                            <table class="rd-table">
                                <thead>
                                    <tr>
                                        <th>Bill #</th>
                                        <th>Month</th>
                                        <th>Payable</th>
                                        <th>Paid</th>
                                        <th>Due</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th style="text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customer->bills as $bill)
                                    <tr>
                                        <td style="font-family: var(--font-mono); font-weight: 700; color: var(--primary-light);">
                                            <a href="{{ route('admin.bills.show', $bill) }}" style="color: inherit; text-decoration: none;">
                                                {{ $bill->bill_number }}
                                            </a>
                                        </td>
                                        <td>{{ $bill->billing_month }}</td>
                                        <td style="font-family: var(--font-mono);">
                                            {{ setting('currency_symbol', '৳') }}{{ number_format($bill->payable_amount, 2) }}
                                        </td>
                                        <td style="font-family: var(--font-mono); color: var(--success);">
                                            {{ setting('currency_symbol', '৳') }}{{ number_format($bill->paid_amount, 2) }}
                                        </td>
                                        <td style="font-family: var(--font-mono); font-weight: 700; color: {{ $bill->due_amount > 0 ? 'var(--danger)' : 'var(--text-muted)' }};">
                                            {{ setting('currency_symbol', '৳') }}{{ number_format($bill->due_amount, 2) }}
                                        </td>
                                        <td style="font-size: 0.82rem; color: var(--text-dim);">
                                            {{ $bill->due_date ? $bill->due_date->format('M d, Y') : 'N/A' }}
                                        </td>
                                        <td>
                                            @if($bill->status === 'paid')
                                                <span class="rd-badge badge-success">Paid</span>
                                            @elseif($bill->status === 'partial')
                                                <span class="rd-badge badge-warning">Partial</span>
                                            @elseif($bill->status === 'overdue')
                                                <span class="rd-badge badge-danger">Overdue</span>
                                            @else
                                                <span class="rd-badge badge-neutral">Unpaid</span>
                                            @endif
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; gap: 0.35rem;">
                                                <a href="{{ route('admin.bills.show', $bill) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="View Bill Details" style="padding: 0.25rem 0.5rem; font-size: 0.72rem;">
                                                    View
                                                </a>
                                                <a href="{{ route('admin.bills.print', $bill) }}" target="_blank" class="rd-btn rd-btn-outline rd-btn-sm" title="Print Invoice" style="padding: 0.25rem 0.5rem; font-size: 0.72rem;">
                                                    Print
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: var(--text-dim); padding: 1.5rem;">
                                            No billing records found for this customer.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Payments Section -->
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success);">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    Payment Collections &amp; History
                                </h3>
                                <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.15rem;">Recorded manual and gateway transaction history</p>
                            </div>
                            <span class="rd-badge badge-neutral">{{ $customer->payments->count() }} Payments</span>
                        </div>

                        <div class="rd-table-responsive" style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md);">
                            <table class="rd-table">
                                <thead>
                                    <tr>
                                        <th>Receipt #</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>TxID</th>
                                        <th>Status</th>
                                        <th style="text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customer->payments as $payment)
                                    <tr>
                                        <td style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber);">
                                            {{ $payment->payment_number }}
                                        </td>
                                        <td style="font-size: 0.85rem;">
                                            {{ $payment->payment_date ? $payment->payment_date->format('M d, Y') : $payment->created_at->format('M d, Y') }}
                                        </td>
                                        <td style="font-family: var(--font-mono); font-weight: 700; color: var(--success);">
                                            {{ setting('currency_symbol', '৳') }}{{ number_format($payment->amount, 2) }}
                                        </td>
                                        <td style="text-transform: capitalize;">
                                            {{ $payment->payment_method }}
                                        </td>
                                        <td style="font-family: var(--font-mono); font-size: 0.82rem; color: var(--text-dim);">
                                            {{ $payment->transaction_id ?: 'Cash Record' }}
                                        </td>
                                        <td>
                                            @if($payment->status === 'approved')
                                                <span class="rd-badge badge-success">Approved</span>
                                            @elseif($payment->status === 'rejected')
                                                <span class="rd-badge badge-danger">Rejected</span>
                                            @else
                                                <span class="rd-badge badge-warning">Pending</span>
                                            @endif
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" class="rd-btn rd-btn-outline rd-btn-sm" title="View Receipt" style="padding: 0.25rem 0.5rem; font-size: 0.72rem;">
                                                Receipt
                                            </a>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-dim); padding: 1.5rem;">
                                            No payment records logged for this customer yet.
                                        </td>
                                    </tr>
                                    @endforelse
                    <!-- Recharge & Renewal History Section -->
                    <div style="margin-top: 2.25rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 0; display: flex; align-items: center; gap: 0.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    {{ __('recharge.recharge_history') }}
                                </h3>
                                <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.15rem;">Custom duration validity renewals, daily pro-rata charges and settlement</p>
                            </div>

                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span class="rd-badge badge-neutral">{{ $customer->recharges->count() }} {{ __('recharge.recharges') ?? 'Recharges' }}</span>
                                @if(auth()->user()?->hasPermission('recharge.create'))
                                <a href="{{ route('admin.recharges.create', ['customer_id' => $customer->id]) }}" class="rd-btn rd-btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.75rem; background: linear-gradient(135deg, #06b6d4 0%, #6366f1 100%); color: #fff; border: none; font-weight: 600;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Recharge / Renew</span>
                                </a>
                                @endif
                            </div>
                        </div>

                        @if($customer->latestRecharge)
                        @php
                            $lr = $customer->latestRecharge;
                            $lrStatus = $lr->payment_status;
                            if (!$lrStatus) {
                                if ($lr->is_paid) {
                                    $lrStatus = 'paid';
                                } elseif ($lr->amount_received > 0 && $lr->remaining_due > 0) {
                                    $lrStatus = 'partial';
                                } else {
                                    $lrStatus = 'due';
                                }
                            }
                        @endphp
                        <div class="saas-last-recharge-card" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.06) 0%, rgba(99, 102, 241, 0.06) 100%); border: 1px solid rgba(6, 182, 212, 0.28); border-radius: var(--radius-md); padding: 1.15rem 1.25rem; margin-bottom: 1.25rem;">
                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.85rem; border-bottom: 1px dashed rgba(6, 182, 212, 0.25); padding-bottom: 0.65rem;">
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 6px; background: rgba(6, 182, 212, 0.18); color: #06b6d4;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                        </svg>
                                    </span>
                                    <div>
                                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--text-main); display: flex; align-items: center; gap: 0.4rem;">
                                            <span>{{ __('recharge.last_recharge') ?? 'Last Recharge' }}:</span>
                                            <a href="{{ route('admin.recharges.show', $lr) }}" style="color: #06b6d4; text-decoration: none; font-family: var(--font-mono);">
                                                {{ $lr->recharge_number }}
                                            </a>
                                        </h4>
                                        <span style="font-size: 0.75rem; color: var(--text-dim);">{{ $lr->created_at->format('M d, Y h:i A') }}</span>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    @if($lrStatus === 'paid')
                                        <span class="rd-badge badge-success"><span class="pulse-dot"></span>{{ __('recharge.status_paid') ?? 'Fully Paid' }}</span>
                                    @elseif($lrStatus === 'partial')
                                        <span class="rd-badge badge-warning">{{ __('recharge.status_partial') ?? 'Partial Payment' }}</span>
                                    @else
                                        <span class="rd-badge badge-danger">{{ __('recharge.status_due') ?? 'Due / Unpaid' }}</span>
                                    @endif
                                    <a href="{{ route('admin.recharges.show', $lr) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.72rem; padding: 0.2rem 0.55rem;">
                                        {{ __('common.details') ?? 'Details' }}
                                    </a>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.85rem;">
                                <div>
                                    <span style="display: block; font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; font-weight: 600; letter-spacing: 0.03em;">{{ __('recharge.recharge_duration') }}</span>
                                    <span style="font-size: 0.88rem; font-weight: 700; color: var(--text-main); font-family: var(--font-mono);">{{ $lr->duration_days }} {{ __('recharge.days') }}</span>
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; font-weight: 600; letter-spacing: 0.03em;">{{ __('recharge.package') ?? 'Package' }}</span>
                                    <span style="font-size: 0.88rem; font-weight: 700; color: var(--text-main);">{{ $lr->package?->name ?? 'Custom Plan' }}</span>
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; font-weight: 600; letter-spacing: 0.03em;">{{ __('recharge.amount') ?? 'Amount' }}</span>
                                    <span style="font-size: 0.88rem; font-weight: 700; color: var(--text-main); font-family: var(--font-mono);">
                                        {{ setting('currency_symbol', '৳') }}{{ number_format($lr->actual_charge, 2) }}
                                        @if($lr->amount_received < $lr->actual_charge)
                                            <span style="font-size: 0.72rem; font-weight: normal; color: var(--text-dim);">(Rec: {{ setting('currency_symbol', '৳') }}{{ number_format($lr->amount_received, 2) }})</span>
                                        @endif
                                    </span>
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; font-weight: 600; letter-spacing: 0.03em;">{{ __('recharge.payment_method') }}</span>
                                    <span style="font-size: 0.88rem; font-weight: 700; color: var(--text-main); text-transform: capitalize;">
                                        {{ str_replace('_', ' ', $lr->payment_method) }}
                                    </span>
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; font-weight: 600; letter-spacing: 0.03em;">{{ __('recharge.new_expiry') }}</span>
                                    <span style="font-size: 0.88rem; font-weight: 700; color: #10b981; font-family: var(--font-mono);">
                                        {{ $lr->new_expiry ? $lr->new_expiry->format('M d, Y') : 'N/A' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div class="rd-table-responsive" style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md);">
                            <table class="rd-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('recharge.date') }}</th>
                                        <th>{{ __('recharge.recharge_no') }}</th>
                                        <th>{{ __('recharge.current_package') }}</th>
                                        <th>{{ __('recharge.recharge_duration') }}</th>
                                        <th>{{ __('recharge.recharge_charge') }}</th>
                                        <th>{{ __('recharge.amount_received') }}</th>
                                        <th>{{ __('recharge.previous_due') }}</th>
                                        <th>{{ __('recharge.remaining_due') }}</th>
                                        <th>{{ __('recharge.previous_expiry') }}</th>
                                        <th>{{ __('recharge.new_expiry') }}</th>
                                        <th>{{ __('recharge.payment_method') }}</th>
                                        <th>{{ __('recharge.sms_status') }}</th>
                                        <th>{{ __('recharge.performed_by') }}</th>
                                        <th style="text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customer->recharges as $rch)
                                    <tr>
                                        <td style="font-size: 0.8rem; color: var(--text-dim); white-space: nowrap;">
                                            {{ $rch->created_at->format('M d, Y') }}
                                        </td>
                                        <td style="font-family: var(--font-mono); font-weight: 700; color: #06b6d4;">
                                            <a href="{{ route('admin.recharges.show', $rch) }}" style="color: inherit; text-decoration: none;">
                                                {{ $rch->recharge_number }}
                                            </a>
                                        </td>
                                        <td>
                                            <span style="font-weight: 600; color: var(--text-main);">{{ $rch->package?->name ?? 'Custom Plan' }}</span>
                                        </td>
                                        <td>
                                            <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-weight: 700;">
                                                {{ $rch->duration_days }} {{ __('recharge.days') }}
                                            </span>
                                        </td>
                                        <td style="font-family: var(--font-mono); font-weight: 600;">
                                            {{ setting('currency_symbol', '৳') }}{{ number_format($rch->actual_charge, 2) }}
                                        </td>
                                        <td style="font-family: var(--font-mono); font-weight: 700; color: var(--success);">
                                            {{ setting('currency_symbol', '৳') }}{{ number_format($rch->amount_received, 2) }}
                                        </td>
                                        <td style="font-family: var(--font-mono); font-size: 0.82rem; color: var(--text-muted);">
                                            {{ setting('currency_symbol', '৳') }}{{ number_format($rch->previous_due, 2) }}
                                        </td>
                                        <td style="font-family: var(--font-mono); font-weight: 700; color: {{ $rch->remaining_due > 0 ? 'var(--danger)' : 'var(--success)' }};">
                                            {{ setting('currency_symbol', '৳') }}{{ number_format($rch->remaining_due, 2) }}
                                        </td>
                                        <td style="font-size: 0.8rem; color: var(--text-muted); white-space: nowrap;">
                                            {{ $rch->previous_expiry ? $rch->previous_expiry->format('M d, Y') : __('recharge.not_available') }}
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <strong style="color: {{ $rch->new_expiry->isPast() ? 'var(--danger)' : '#34d399' }};">
                                                {{ $rch->new_expiry->format('M d, Y') }}
                                            </strong>
                                        </td>
                                        <td>
                                            <span class="rd-badge badge-neutral" style="text-transform: capitalize; font-size: 0.72rem;">
                                                {{ str_replace('_', ' ', $rch->payment_method) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($rch->sms_status === 'sent')
                                                <span class="rd-badge badge-success" style="font-size: 0.68rem;">Sent</span>
                                            @elseif($rch->sms_status === 'failed')
                                                <span class="rd-badge badge-danger" style="font-size: 0.68rem;">Failed</span>
                                            @else
                                                <span class="rd-badge badge-neutral" style="font-size: 0.68rem;">Off</span>
                                            @endif
                                        </td>
                                        <td style="font-size: 0.8rem; color: var(--text-dim);">
                                            {{ $rch->creator?->name ?? 'System' }}
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('admin.recharges.show', $rch) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.72rem; padding: 0.2rem 0.5rem;">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="14" style="text-align: center; color: var(--text-dim); padding: 1.5rem;">
                                            No recharge records logged for this customer yet.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- -------------------------------------------------------------
                     TAB 4: INFRASTRUCTURE
                     ------------------------------------------------------------- -->
                <!-- -------------------------------------------------------------
                     TAB 4: INFRASTRUCTURE & ONU DETAILS
                     ------------------------------------------------------------- -->
                <div class="saas-tab-pane" id="tab-infrastructure">
                    <div style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; background: rgba(15, 23, 42, 0.45); padding: 0.65rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="font-size: 0.82rem; color: var(--text-dim); font-weight: 600;">Detailed Fiber &amp; OLT Infrastructure</span>
                        <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-overview');" style="font-size: 0.78rem; gap: 0.35rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Back to Operations Dashboard</span>
                        </button>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem;">
                        <div>
                            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0;">
                                {{ __('customers.fiber_connection_title') ?? 'ONU / Fiber Connection' }}
                            </h3>
                            <p style="font-size: 0.8rem; color: var(--text-dim); margin-top: 0.15rem;">
                                {{ __('customers.onu_telemetry_subtitle') }}
                            </p>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="rd-badge {{ $fiberInfo['onu']['status_badge'] ?? 'badge-neutral' }}" id="onu-header-status-badge">
                                @if(($fiberInfo['onu']['status'] ?? '') === 'online' || ($fiberInfo['onu']['status'] ?? '') === 'los')
                                    <span class="pulse-dot"></span>
                                @endif
                                {{ $fiberInfo['onu']['status_label'] ?? 'Not Configured' }}
                            </span>

                            @if(($fiberInfo['onu']['configured'] ?? false) && !auth()->user()?->isStaff() && (auth()->user()?->hasPermission('customers.edit') || auth()->user()?->hasPermission('network.manage')))
                            <form action="{{ route('admin.customers.refresh-onu', $customer) }}" method="POST" style="margin: 0;" id="onu-refresh-form">
                                @csrf
                                <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" id="btn-refresh-onu" title="{{ __('customers.refresh_onu_data') }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>{{ __('customers.refresh_onu_data') }}</span>
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>

                    {{-- 1. Visual Connection Path Topology --}}
                    @if(!empty($fiberInfo['topology']))
                        @include('admin.network.partials.connection-topology', ['topology' => $fiberInfo['topology']])
                    @endif

                    @if(!empty($fiberInfo['onu']['configured']))
                        {{-- Connection Diagnosis Alert Box --}}
                        @php
                            $diag = $fiberInfo['onu']['diagnosis'] ?? ['condition' => 'Unknown', 'severity' => 'neutral', 'detail' => 'No diagnostic condition reported.'];
                            $diagBorder = match($diag['severity'] ?? 'neutral') {
                                'success' => 'rgba(16, 185, 129, 0.35)',
                                'danger' => 'rgba(239, 68, 68, 0.45)',
                                'warning' => 'rgba(245, 158, 11, 0.4)',
                                default => 'var(--border-subtle)',
                            };
                            $diagBg = match($diag['severity'] ?? 'neutral') {
                                'success' => 'rgba(16, 185, 129, 0.06)',
                                'danger' => 'rgba(239, 68, 68, 0.08)',
                                'warning' => 'rgba(245, 158, 11, 0.06)',
                                default => 'rgba(255, 255, 255, 0.02)',
                            };
                            $diagBadge = match($diag['severity'] ?? 'neutral') {
                                'success' => 'badge-success',
                                'danger' => 'badge-danger',
                                'warning' => 'badge-warning',
                                default => 'badge-neutral',
                            };
                        @endphp
                        <div id="onu-diagnosis-container" style="padding: 1.1rem 1.35rem; margin-bottom: 1.5rem; border-radius: var(--radius-md); border: 1px solid {{ $diagBorder }}; background: {{ $diagBg }};">
                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.45rem;">
                                <div style="display: flex; align-items: center; gap: 0.55rem;">
                                    <span style="font-size: 1.15rem;">
                                        @if(($diag['severity'] ?? '') === 'success') 🟢
                                        @elseif(($diag['severity'] ?? '') === 'danger') 🚨
                                        @elseif(($diag['severity'] ?? '') === 'warning') ⚠️
                                        @else 📡 @endif
                                    </span>
                                    <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--text-main); margin: 0;">
                                        {{ __('customers.connection_diagnosis') }}
                                    </h4>
                                </div>
                                <span class="rd-badge {{ $diagBadge }}" id="onu-diagnosis-condition" style="font-size: 0.8rem; font-weight: 700;">
                                    {{ $diag['condition'] ?? 'Unknown' }}
                                </span>
                            </div>
                            <p id="onu-diagnosis-detail" style="font-size: 0.83rem; color: var(--text-main); margin: 0 0 0.35rem 0; line-height: 1.45;">
                                {{ $diag['detail'] ?? 'No detailed telemetry reported by OLT.' }}
                            </p>
                            <div style="font-size: 0.72rem; color: var(--text-dim); display: flex; align-items: center; gap: 0.35rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Real OLT query results only. No synthetic/estimated failure reasons applied.</span>
                            </div>
                        </div>

                        {{-- Summary Cards Grid --}}
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                            {{-- Card 1: OLT Summary --}}
                            <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
                                <h4 style="font-size: 0.88rem; font-weight: 700; color: #10b981; margin: 0 0 1rem 0; display: flex; align-items: center; gap: 0.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                    <span>{{ __('customers.olt_information') }}</span>
                                </h4>
                                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                    <div>
                                        <span class="saas-def-label">{{ __('customers.olt_name') }}</span>
                                        <div class="saas-def-val">
                                            @if(($fiberInfo['olt']['configured'] ?? false) && ($fiberInfo['olt']['instance'] ?? null) && auth()->user()?->hasPermission('olt.view'))
                                                <a href="{{ route('admin.olt.show', $fiberInfo['olt']['instance']) }}" style="color: var(--cyan-fiber); font-weight: 700; text-decoration: none;">
                                                    {{ $fiberInfo['olt']['name'] }}
                                                </a>
                                            @else
                                                <span style="font-weight: 600;">{{ $fiberInfo['olt']['name'] ?? 'Not Configured' }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">{{ __('customers.olt_vendor') }} / {{ __('customers.olt_model') }}</span>
                                        <div class="saas-def-val" style="font-size: 0.85rem;">
                                            {{ $fiberInfo['olt']['vendor'] ?? 'Generic' }} &bull; {{ $fiberInfo['olt']['model'] ?? '—' }}
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">OLT Location / POP</span>
                                        <div class="saas-def-val" style="font-size: 0.85rem;">
                                            {{ $fiberInfo['olt']['location'] ?? '—' }} &bull; {{ $fiberInfo['olt']['pop_name'] ?? '—' }}
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">OLT Status</span>
                                        <div class="saas-def-val">
                                            <span class="rd-badge {{ $fiberInfo['olt']['status_badge'] ?? 'badge-neutral' }}" style="font-size: 0.72rem;">
                                                {{ $fiberInfo['olt']['status_label'] ?? 'Not Configured' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">{{ __('customers.pon_port') }} / Interface</span>
                                        <div class="saas-def-val" id="onu-val-pon-port" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber);">
                                            {{ $fiberInfo['olt']['pon_port'] ?? 'Not Assigned' }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Card 2: ONU Summary --}}
                            <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
                                <h4 style="font-size: 0.88rem; font-weight: 700; color: #f59e0b; margin: 0 0 1rem 0; display: flex; align-items: center; gap: 0.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                    </svg>
                                    <span>{{ __('customers.onu_hardware') }}</span>
                                </h4>
                                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                    <div>
                                        <span class="saas-def-label">ONU Name / Identifier</span>
                                        <div class="saas-def-val" style="font-weight: 700;">
                                            {{ $fiberInfo['onu']['name'] }}
                                            <span style="font-size: 0.75rem; color: var(--text-dim); font-family: var(--font-mono);">({{ $fiberInfo['onu']['loid'] }})</span>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">Serial Number</span>
                                        <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber);">
                                            {{ $fiberInfo['onu']['serial_number'] }}
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">MAC Address</span>
                                        <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.85rem;">
                                            {{ $fiberInfo['onu']['mac_address'] }}
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">Vendor / Model</span>
                                        <div class="saas-def-val" style="font-size: 0.85rem;">
                                            {{ $fiberInfo['onu']['vendor'] }} {{ !empty($fiberInfo['onu']['model']) ? '(' . $fiberInfo['onu']['model'] . ')' : '' }}
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">Status / Last Seen</span>
                                        <div class="saas-def-val" style="font-size: 0.85rem;">
                                            <span class="rd-badge {{ $fiberInfo['onu']['status_badge'] }}" style="font-size: 0.72rem; margin-right: 0.35rem;">
                                                {{ $fiberInfo['onu']['status_label'] }}
                                            </span>
                                            <span style="font-size: 0.78rem; color: var(--text-dim);">{{ $fiberInfo['onu']['last_seen_formatted'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Card 3: Optical Signal Information --}}
                            <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
                                <h4 style="font-size: 0.88rem; font-weight: 700; color: #a78bfa; margin: 0 0 1rem 0; display: flex; align-items: center; gap: 0.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ __('customers.optical_signal') }}</span>
                                </h4>
                                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                    <div>
                                        <span class="saas-def-label">{{ __('customers.rx_optical_power') }}</span>
                                        <div class="saas-def-val" id="onu-val-rx-power">
                                            @if($fiberInfo['onu']['rx_power'] !== null)
                                                <span style="font-family: var(--font-mono); font-weight: 700; font-size: 1.05rem; color: {{ $fiberInfo['onu']['rx_power'] < -27 ? '#ef4444' : ($fiberInfo['onu']['rx_power'] < -24 ? '#06b6d4' : '#10b981') }};">
                                                    {{ number_format($fiberInfo['onu']['rx_power'], 2) }} dBm
                                                </span>
                                                <span class="rd-badge {{ $fiberInfo['onu']['signal_quality'] === 'Critical' ? 'badge-danger' : ($fiberInfo['onu']['signal_quality'] === 'Warning' ? 'badge-warning' : 'badge-success') }}" style="font-size: 0.7rem; margin-left: 0.35rem;">
                                                    {{ $fiberInfo['onu']['signal_quality'] }}
                                                </span>
                                            @else
                                                <span style="color: var(--text-dim); font-size: 0.85rem;">No Signal Data</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">{{ __('customers.tx_optical_power') }}</span>
                                        <div class="saas-def-val" id="onu-val-tx-power" style="font-family: var(--font-mono); font-size: 0.85rem;">
                                            {{ $fiberInfo['onu']['tx_power'] !== null ? number_format($fiberInfo['onu']['tx_power'], 2) . ' dBm' : 'No Data Available' }}
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">{{ __('customers.distance') }}</span>
                                        <div class="saas-def-val" id="onu-val-distance" style="font-family: var(--font-mono); font-weight: 700; font-size: 0.9rem;">
                                            {{ $fiberInfo['onu']['formatted_distance'] }}
                                        </div>
                                    </div>
                                    <div style="display: flex; gap: 1rem;">
                                        <div>
                                            <span class="saas-def-label">{{ __('customers.onu_voltage') }}</span>
                                            <div class="saas-def-val" id="onu-val-voltage" style="font-family: var(--font-mono); font-size: 0.85rem;">
                                                {{ $fiberInfo['onu']['voltage'] !== null ? ($fiberInfo['onu']['voltage'] . ' V') : 'No Data Available' }}
                                            </div>
                                        </div>
                                        <div>
                                            <span class="saas-def-label">{{ __('customers.temperature') }}</span>
                                            <div class="saas-def-val" id="onu-val-temperature" style="font-family: var(--font-mono); font-size: 0.85rem;">
                                                {{ $fiberInfo['onu']['temperature'] !== null ? ($fiberInfo['onu']['temperature'] . ' °C') : 'No Data Available' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="saas-def-label">{{ __('customers.onu_uptime') }}</span>
                                        <div class="saas-def-val" id="onu-val-uptime" style="font-family: var(--font-mono); font-size: 0.82rem; color: var(--text-dim);">
                                            {{ $fiberInfo['onu']['uptime'] }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Card 4: Customer Router / CPE Summary --}}
                            <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
                                <h4 style="font-size: 0.88rem; font-weight: 700; color: #38bdf8; margin: 0 0 1rem 0; display: flex; align-items: center; gap: 0.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0" />
                                    </svg>
                                    <span>{{ __('customers.customer_router_cpe') ?? 'Customer Router / CPE' }}</span>
                                </h4>
                                @if(!empty($fiberInfo['cpe']['configured']))
                                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                        <div>
                                            <span class="saas-def-label">Device Name</span>
                                            <div class="saas-def-val" style="font-weight: 700; color: var(--text-main);">
                                                {{ $fiberInfo['cpe']['device_name'] }}
                                            </div>
                                        </div>
                                        <div>
                                            <span class="saas-def-label">Brand / Model</span>
                                            <div class="saas-def-val" style="font-size: 0.85rem;">
                                                {{ $fiberInfo['cpe']['brand'] }} &bull; {{ $fiberInfo['cpe']['model'] }}
                                            </div>
                                        </div>
                                        <div>
                                            <span class="saas-def-label">Serial Number</span>
                                            <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.85rem;">
                                                {{ $fiberInfo['cpe']['serial_number'] }}
                                            </div>
                                        </div>
                                        <div>
                                            <span class="saas-def-label">Device Type</span>
                                            <div class="saas-def-val" style="font-size: 0.85rem;">
                                                {{ $fiberInfo['cpe']['device_type'] }}
                                            </div>
                                        </div>
                                        <div>
                                            <span class="saas-def-label">WAN MAC</span>
                                            <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.85rem;">
                                                {{ $fiberInfo['cpe']['wan_mac'] }}
                                            </div>
                                        </div>
                                        <div>
                                            <span class="saas-def-label">WAN IP / Management IP</span>
                                            <div class="saas-def-val" style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--cyan-fiber);">
                                                {{ $fiberInfo['cpe']['wan_ip'] }}
                                            </div>
                                        </div>
                                        <div>
                                            <span class="saas-def-label">WiFi SSID</span>
                                            <div class="saas-def-val" style="font-weight: 600; color: #a78bfa; font-size: 0.85rem;">
                                                {{ $fiberInfo['cpe']['wifi_ssid'] }}
                                            </div>
                                        </div>
                                        <div>
                                            <span class="saas-def-label">Status</span>
                                            <div class="saas-def-val">
                                                <span class="rd-badge {{ $fiberInfo['cpe']['status_badge'] }}" style="font-size: 0.72rem;">
                                                    {{ $fiberInfo['cpe']['status_label'] }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="p-3 text-center" style="color: var(--text-dim);">
                                        <div style="font-size: 0.88rem; font-weight: 600; margin-bottom: 0.2rem;">Customer Router / CPE</div>
                                        <span class="rd-badge badge-neutral" style="font-size: 0.72rem; margin-bottom: 0.5rem;">Not Configured</span>
                                        <p style="font-size: 0.78rem; margin: 0; line-height: 1.4;">
                                            No home WiFi router has been assigned from inventory to this subscriber.
                                        </p>
                                    </div>
                                @endif
                            </div>

                            {{-- Card 5: Inventory & Operations --}}
                            <div class="saas-card" style="padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-surface);">
                                <h4 style="font-size: 0.88rem; font-weight: 700; color: #ec4899; margin: 0 0 1rem 0; display: flex; align-items: center; gap: 0.45rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Inventory &amp; Operations</span>
                                </h4>
                                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                    <div>
                                        <span class="saas-def-label">Administrative Notes</span>
                                        <div class="saas-def-val" style="font-size: 0.82rem; color: var(--text-dim); line-height: 1.4;">
                                            {{ $fiberInfo['onu']['notes'] ?: 'No administrative notes recorded.' }}
                                        </div>
                                    </div>
                                    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-top: 0.5rem;">
                                        @if(($fiberInfo['onu']['instance'] ?? null) && auth()->user()?->hasPermission('olt.view'))
                                        <a href="{{ route('admin.onus.show', $fiberInfo['onu']['instance']) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="justify-content: center; width: 100%;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Open in OLT Inventory</span>
                                        </a>
                                        @endif
                                        @if(($fiberInfo['onu']['instance'] ?? null) && !auth()->user()?->isStaff() && auth()->user()?->hasPermission('olt.manage'))
                                        <a href="{{ route('admin.onus.edit', $fiberInfo['onu']['instance']) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="justify-content: center; width: 100%; border-color: rgba(148, 163, 184, 0.3);">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            <span>Edit ONU Settings</span>
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- Truthful Empty State --}}
                        <div class="cust-empty-dashed-box" style="padding: 3rem 2rem; text-align: center; border: 1px dashed var(--border-subtle); border-radius: var(--radius-md); background: rgba(255, 255, 255, 0.01);">
                            <div style="font-size: 2.5rem; margin-bottom: 0.75rem; opacity: 0.65;">📡</div>
                            <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.35rem;">
                                {{ __('customers.no_onu_assigned') }}
                            </h4>
                            <p style="font-size: 0.85rem; color: var(--text-dim); max-width: 460px; margin: 0 auto 1.25rem auto; line-height: 1.5;">
                                {{ __('customers.no_onu_assigned_desc') }}
                                <span style="display: block; margin-top: 0.25rem; font-size: 0.8rem; color: var(--text-muted);">(No Fiber Hardware Assigned)</span>
                            </p>
                            @if(auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('olt.manage')))
                                <a href="{{ route('admin.onus.create', ['customer_id' => $customer->id]) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Register &amp; Bind ONU</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- -------------------------------------------------------------
                     TAB 5: CUSTOMER INFORMATION
                     ------------------------------------------------------------- -->
                <div class="saas-tab-pane" id="tab-contact">
                    <div style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; background: rgba(15, 23, 42, 0.45); padding: 0.65rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="font-size: 0.82rem; color: var(--text-dim); font-weight: 600;">Detailed Customer Contact &amp; Security</span>
                        <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-overview');" style="font-size: 0.78rem; gap: 0.35rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Back to Operations Dashboard</span>
                        </button>
                    </div>

                    <div style="margin-bottom: 2rem;">
                        <div style="margin-bottom: 1.25rem;">
                            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0;">Customer Contact &amp; Identification</h3>
                            <p style="font-size: 0.8rem; color: var(--text-dim); margin-top: 0.15rem;">Verified personal contact data and national identity information</p>
                        </div>

                        <div class="saas-def-grid-2">
                            <div class="saas-def-item">
                                <span class="saas-def-label">Primary Mobile Phone</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main);">
                                    {{ $customer->phone }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Alternative Phone</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono); color: var(--text-muted);">
                                    {{ $customer->alt_phone ?: 'None' }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Email Address</span>
                                <div class="saas-def-val">
                                    {{ $customer->email ?: 'Not provided' }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">National ID (NID)</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono);">
                                    {{ $customer->nid_number ?: 'Not on record' }}
                                </div>
                            </div>

                            <div class="saas-def-item" style="grid-column: 1 / -1;">
                                <span class="saas-def-label">Installation Address</span>
                                <div class="saas-def-val" style="color: var(--text-muted);">
                                    {{ $customer->installation_address ?: 'No physical address specified' }}
                                </div>
                            </div>

                            @if($customer->notes)
                            <div class="saas-def-item" style="grid-column: 1 / -1;">
                                <span class="saas-def-label">Internal Administrator Notes</span>
                                <div style="font-size: 0.88rem; color: var(--text-muted); background: rgba(0, 0, 0, 0.25); padding: 0.85rem; border-radius: var(--radius-sm); border: 1px solid rgba(255, 255, 255, 0.05); margin-top: 0.25rem;">
                                    {{ $customer->notes }}
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <div class="saas-section-divider"></div>

                    <!-- Customer Portal Account Details -->
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 0;">Customer Portal Access</h3>
                                <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.15rem;">Self-service customer portal account credentials and audit state</p>
                            </div>
                            @if($customer->user)
                                <span class="rd-badge {{ $customer->user->status === 'active' ? 'badge-success' : 'badge-danger' }}">
                                    Portal {{ ucfirst($customer->user->status) }}
                                </span>
                            @else
                                <span class="rd-badge badge-warning">No Portal Account</span>
                            @endif
                        </div>

                        @if($customer->user)
                        <div class="saas-def-grid-2">
                            <div class="saas-def-item">
                                <span class="saas-def-label">Portal Login Identifier / Email</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono); font-weight: 600;">
                                    {{ $customer->user->email }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Portal Role</span>
                                <div class="saas-def-val">
                                    <span class="rd-badge badge-neutral" style="text-transform: capitalize;">
                                        {{ $customer->user->user_type ?? 'Customer' }}
                                    </span>
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Last Login Date</span>
                                <div class="saas-def-val" style="color: var(--text-muted); font-size: 0.88rem;">
                                    {{ $customer->user->last_login_at ? $customer->user->last_login_at->format('M d, Y H:i') : 'Never logged in' }}
                                </div>
                            </div>

                            <div class="saas-def-item">
                                <span class="saas-def-label">Last Login IP</span>
                                <div class="saas-def-val" style="font-family: var(--font-mono); color: var(--text-muted); font-size: 0.88rem;">
                                    {{ $customer->user->last_login_ip ?: 'None' }}
                                </div>
                            </div>
                        </div>
                        @else
                        <div style="padding: 1rem; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.2); border-radius: var(--radius-sm); color: var(--text-muted); font-size: 0.88rem;">
                            No web portal user is currently bound to this customer. Saving customer updates with an email or PPPoE credentials will automatically sync account access.
                        </div>
                        @endif
                    </div>
                </div>

                <!-- -------------------------------------------------------------
                     TAB 6: ACTIVITY
                     ------------------------------------------------------------- -->
                <div class="saas-tab-pane" id="tab-activity">
                    <div style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; background: rgba(15, 23, 42, 0.45); padding: 0.65rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); flex-wrap: wrap; gap: 0.5rem;">
                        <span style="font-size: 0.82rem; color: var(--text-dim); font-weight: 600;">Audit Trail &amp; Activity Log</span>
                        <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="switchProfileTab('tab-overview');" style="font-size: 0.78rem; gap: 0.35rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>Back to Operations Dashboard</span>
                        </button>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
                        <div>
                            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0;">Activity Audit Trail</h3>
                            <p style="font-size: 0.8rem; color: var(--text-dim); margin-top: 0.15rem;">Recent administrative actions, profile updates, and status transitions</p>
                        </div>
                        <span class="rd-badge badge-neutral">{{ $audits->count() }} Events</span>
                    </div>

                    <div class="rd-table-responsive" style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md);">
                        <table class="rd-table">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Action</th>
                                    <th>Operator</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($audits as $audit)
                                <tr>
                                    <td style="font-family: var(--font-mono); font-size: 0.78rem; color: var(--text-dim);">
                                        {{ $audit->created_at->format('M d, Y H:i') }}
                                    </td>
                                    <td>
                                        <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-size: 0.72rem;">
                                            {{ $audit->event }}
                                        </span>
                                    </td>
                                    <td style="font-size: 0.82rem; font-weight: 600;">
                                        {{ $audit->user->name ?? 'System' }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" style="text-align: center; color: var(--text-dim); padding: 1.5rem; font-size: 0.82rem;">
                                        No recent audit events recorded for this customer profile.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     SCRIPTS: TABS, PASSWORD VISIBILITY, COPY & REAL-TIME TRAFFIC POLLING
     ========================================================================= -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
// Tab Switching System with URL Hash Support
document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('.saas-tab-btn');
    const tabPanes = document.querySelectorAll('.saas-tab-pane');

    function activateTab(tabId) {
        tabButtons.forEach(btn => {
            if (btn.getAttribute('data-tab') === tabId) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });

        tabPanes.forEach(pane => {
            if (pane.id === tabId) {
                pane.classList.add('active');
            } else {
                pane.classList.remove('active');
            }
        });

        // Trigger chart resize if needed
        if (window.lbwChartInstance) {
            window.lbwChartInstance.resize();
        }
    }

    window.switchProfileTab = function(tabId) {
        activateTab(tabId);
        try {
            history.replaceState(null, null, '#' + tabId.replace('tab-', ''));
        } catch (e) {}
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetTab = this.getAttribute('data-tab');
            activateTab(targetTab);
            try {
                history.replaceState(null, null, '#' + targetTab.replace('tab-', ''));
            } catch (e) {}
        });
    });

    // Check URL hash on page load
    const hash = window.location.hash.replace('#', '');
    if (hash) {
        const potentialTab = 'tab-' + hash;
        if (document.getElementById(potentialTab)) {
            activateTab(potentialTab);
        }
    }
});

function toggleTrafficGraph() {
    const wrapper = document.getElementById('lbw-chart-wrapper');
    const text = document.getElementById('toggle-traffic-chart-text');
    if (wrapper.style.display === 'none' || !wrapper.style.display) {
        wrapper.style.display = 'block';
        text.textContent = 'Hide Graph';
        if (window.lbwChartInstance) {
            window.lbwChartInstance.resize();
        }
    } else {
        wrapper.style.display = 'none';
        text.textContent = 'Show Graph';
    }
}

function togglePasswordVisibility() {
    const display = document.getElementById('pppoe-password-display');
    const icon = document.getElementById('toggle-password-icon');
    const text = document.getElementById('toggle-password-text');
    if (!display) return;
    const isMasked = display.getAttribute('data-masked') === 'true';

    if (isMasked) {
        display.textContent = display.getAttribute('data-secret');
        display.style.letterSpacing = 'normal';
        display.setAttribute('data-masked', 'false');
        if (text) text.textContent = 'Hide';
        if (icon) icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />';
    } else {
        display.innerHTML = '&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;';
        display.style.letterSpacing = '2px';
        display.setAttribute('data-masked', 'true');
        if (text) text.textContent = 'Show';
        if (icon) icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
    }
}

function copyToClipboard(text, btn) {
    if (!text) return;
    navigator.clipboard.writeText(text).then(function() {
        const originalHtml = btn.innerHTML;
        btn.textContent = 'Copied!';
        setTimeout(function() {
            btn.innerHTML = originalHtml;
        }, 1500);
    });
}

/* =========================================================
   LIVE BANDWIDTH MONITORING — SUBSCRIBER PROFILE
   ========================================================= */
(function () {
    const CUSTOMER_ID      = {{ $customer->id }};
    const API_URL          = '{{ route("admin.network.subscriber-traffic.show", $customer) }}';
    const POLL_INTERVAL_MS = 30000; // Lightweight 30-second polling interval (optimized)
    const MAX_POINTS       = 60;
    const PKG_SPEED_MBPS   = {{ ($customer->package?->speed_mbps ?? 100) }};
    const MAX_BPS          = PKG_SPEED_MBPS * 1000000;

    const labels      = Array(MAX_POINTS).fill('');
    const dlData      = Array(MAX_POINTS).fill(null);
    const ulData      = Array(MAX_POINTS).fill(null);

    const ctx = document.getElementById('lbwChart');
    if (!ctx) return;

    const isLightCust = document.documentElement.getAttribute('data-theme') === 'light';
    const lbwChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Download (Mbps)',
                    data: dlData,
                    borderColor: isLightCust ? '#0891b2' : '#06b6d4',
                    backgroundColor: isLightCust ? 'rgba(8,145,178,0.10)' : 'rgba(6,182,212,0.10)',
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: 0.4,
                    fill: true,
                },
                {
                    label: 'Upload (Mbps)',
                    data: ulData,
                    borderColor: isLightCust ? '#7c3aed' : '#a78bfa',
                    backgroundColor: isLightCust ? 'rgba(124,58,237,0.08)' : 'rgba(167,139,250,0.08)',
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: 0.4,
                    fill: true,
                }
            ]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.dataset.label + ': ' + (ctx.parsed.y !== null ? ctx.parsed.y.toFixed(2) + ' Mbps' : 'N/A')
                    }
                }
            },
            scales: {
                x: { display: false },
                y: {
                    min: 0,
                    suggestedMax: Math.max(1, PKG_SPEED_MBPS),
                    grid: { color: isLightCust ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255,255,255,0.05)' },
                    ticks: {
                        color: isLightCust ? '#475569' : '#6b7280',
                        font: { size: 10 },
                        callback: v => v + ' Mbps'
                    }
                }
            }
        }
    });

    window.addEventListener('theme-changed', function (e) {
        const isLight = e.detail.theme === 'light';
        if (lbwChart && lbwChart.options && lbwChart.options.scales && lbwChart.options.scales.y) {
            lbwChart.options.scales.y.grid.color = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255,255,255,0.05)';
            lbwChart.options.scales.y.ticks.color = isLight ? '#475569' : '#6b7280';
            lbwChart.data.datasets[0].borderColor = isLight ? '#0891b2' : '#06b6d4';
            lbwChart.data.datasets[0].backgroundColor = isLight ? 'rgba(8,145,178,0.10)' : 'rgba(6,182,212,0.10)';
            lbwChart.data.datasets[1].borderColor = isLight ? '#7c3aed' : '#a78bfa';
            lbwChart.data.datasets[1].backgroundColor = isLight ? 'rgba(124,58,237,0.08)' : 'rgba(167,139,250,0.08)';
            lbwChart.update('none');
        }
    });

    window.lbwChartInstance = lbwChart;

    const badge        = document.getElementById('lbw-status-badge');
    const lastUpdated  = document.getElementById('lbw-last-updated');
    const dlHuman      = document.getElementById('lbw-download-human');
    const ulHuman      = document.getElementById('lbw-upload-human');
    const dlBar        = document.getElementById('lbw-download-bar');
    const ulBar        = document.getElementById('lbw-upload-bar');
    const sessionInfo  = document.getElementById('lbw-session-info');
    const overlay      = document.getElementById('lbw-status-overlay');
    const overlayIcon  = document.getElementById('lbw-status-overlay-icon');
    const overlayTitle = document.getElementById('lbw-status-overlay-title');
    const overlayDesc  = document.getElementById('lbw-status-overlay-desc');

    const STATUS_CONFIG = {
        online:           { badge: 'badge-success', icon: '🟢', title: null },
        offline:          { badge: 'badge-secondary', icon: '🔴', title: 'Customer Offline' },
        suspended:        { badge: 'badge-danger',   icon: '🚫', title: 'Suspended' },
        not_configured:   { badge: 'badge-neutral',  icon: '⚙️', title: 'MikroTik Not Configured' },
        router_offline:   { badge: 'badge-warning',  icon: '📡', title: 'Router Unreachable — Live network data is temporarily unavailable' },
        no_binding:       { badge: 'badge-neutral',  icon: '🔗', title: 'No Network Binding Available' },
        data_unavailable: { badge: 'badge-warning',  icon: '⚠️', title: 'Data Unavailable' },
    };

    function updateGaugeBar(barEl, bps, maxBps) {
        if (!barEl) return;
        const pct = maxBps > 0 ? Math.min(100, (bps / maxBps) * 100) : 0;
        barEl.style.width = pct.toFixed(1) + '%';
    }

    function formatTime(date) {
        return date.getHours().toString().padStart(2,'0') + ':'
             + date.getMinutes().toString().padStart(2,'0') + ':'
             + date.getSeconds().toString().padStart(2,'0');
    }

    function pushChartPoint(dlBps, ulBps) {
        const now = formatTime(new Date());
        labels.push(now);   labels.shift();
        dlData.push(parseFloat((dlBps / 1000000).toFixed(3))); dlData.shift();
        ulData.push(parseFloat((ulBps / 1000000).toFixed(3))); ulData.shift();
        lbwChart.update('none');
    }

    function showOverlay(status, details) {
        const cfg = STATUS_CONFIG[status] || { badge: 'badge-neutral', icon: '❓', title: 'Unknown' };
        if (badge) {
            badge.className = 'rd-badge ' + cfg.badge;
            badge.textContent = cfg.title ? (status === 'router_offline' ? 'Router Unreachable' : (cfg.title.length > 25 ? cfg.title.substring(0, 22) + '…' : cfg.title)) : 'Online';
        }

        if (status === 'online') {
            if (overlay) overlay.style.display = 'none';
        } else {
            if (overlayIcon) overlayIcon.textContent  = cfg.icon;
            if (overlayTitle) overlayTitle.textContent = cfg.title || status;
            if (overlayDesc) overlayDesc.textContent  = details || '';
            if (overlay) overlay.style.display = 'flex';
        }
    }

    function applyPoll(data) {
        const now = new Date();
        if (lastUpdated) lastUpdated.textContent = 'Updated ' + formatTime(now);

        showOverlay(data.status, data.details);

        if (data.status === 'online') {
            if (dlHuman) dlHuman.textContent = data.download_human || '0 bps';
            if (ulHuman) ulHuman.textContent = data.upload_human   || '0 bps';
            updateGaugeBar(dlBar, data.download_bps || 0, MAX_BPS);
            updateGaugeBar(ulBar, data.upload_bps   || 0, MAX_BPS);

            const s = data.session || {};
            let html = '';
            if (s.ip)        html += `<div><span class="lbw-si-label">IP:</span> <span class="lbw-si-val">${s.ip}</span></div>`;
            if (s.mac)       html += `<div><span class="lbw-si-label">MAC:</span> <span class="lbw-si-val">${s.mac}</span></div>`;
            if (s.uptime)    html += `<div><span class="lbw-si-label">Uptime:</span> <span class="lbw-si-val">${s.uptime}</span></div>`;
            if (s.interface) html += `<div><span class="lbw-si-label">Interface:</span> <span class="lbw-si-val" style="font-family: var(--font-mono);">${s.interface}</span></div>`;
            if (data.router_name) html += `<div><span class="lbw-si-label">Router:</span> <span class="lbw-si-val">${data.router_name}</span></div>`;
            if (sessionInfo) sessionInfo.innerHTML = html || '<span style="color:var(--text-muted);font-size:0.82rem;">Session active</span>';

            pushChartPoint(data.download_bps || 0, data.upload_bps || 0);
        } else {
            if (dlHuman) dlHuman.textContent = '—';
            if (ulHuman) ulHuman.textContent = '—';
            if (dlBar) dlBar.style.width = '0%';
            if (ulBar) ulBar.style.width = '0%';
            if (sessionInfo) sessionInfo.innerHTML = `<span style="color:var(--text-muted);font-size:0.82rem;">${data.details || 'No session data'}</span>`;
            pushChartPoint(0, 0);
        }
    }

    let isPolling = false;

    async function poll() {
        if (isPolling || document.hidden) return;
        isPolling = true;
        try {
            const resp = await fetch(API_URL, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            applyPoll(data);
        } catch (err) {
            if (badge) {
                badge.className = 'rd-badge badge-warning';
                badge.textContent = 'Connection Error';
            }
            if (lastUpdated) lastUpdated.textContent = 'Poll failed';
        } finally {
            isPolling = false;
        }
    }

    poll();
    const pollTimer = setInterval(poll, POLL_INTERVAL_MS);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            poll();
        }
    });
    window.addEventListener('beforeunload', () => clearInterval(pollTimer));
})();

/* =========================================================
   HISTORICAL DAILY USAGE CHART — ADMIN CUSTOMER PROFILE
   ========================================================= */
(function () {
    const usageCtx = document.getElementById('customerDailyUsageChart');
    if (!usageCtx) return;

    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    const labels = @json($dailyUsageChartData['labels'] ?? []);
    const dlData = @json($dailyUsageChartData['download_mb'] ?? []);
    const ulData = @json($dailyUsageChartData['upload_mb'] ?? []);

    new Chart(usageCtx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: '{{ __("customers.download") }} (MB)',
                    data: dlData,
                    borderColor: isLight ? '#0891b2' : '#06b6d4',
                    backgroundColor: isLight ? 'rgba(8,145,178,0.12)' : 'rgba(6,182,212,0.12)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 4,
                    tension: 0.3,
                    fill: true,
                },
                {
                    label: '{{ __("customers.upload") }} (MB)',
                    data: ulData,
                    borderColor: isLight ? '#7c3aed' : '#a78bfa',
                    backgroundColor: isLight ? 'rgba(124,58,237,0.10)' : 'rgba(167,139,250,0.10)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 4,
                    tension: 0.3,
                    fill: true,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            return ctx.dataset.label + ': ' + (ctx.parsed.y !== null ? ctx.parsed.y.toLocaleString() + ' MB' : '0 MB');
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: isLight ? '#64748b' : '#94a3b8',
                        font: { size: 10, family: 'var(--font-mono)' },
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 12,
                    }
                },
                y: {
                    min: 0,
                    grid: { color: isLight ? 'rgba(0,0,0,0.06)' : 'rgba(255,255,255,0.05)' },
                    ticks: {
                        color: isLight ? '#64748b' : '#94a3b8',
                        font: { size: 10, family: 'var(--font-mono)' },
                        callback: val => val + ' MB'
                    }
                }
            }
        }
    });

    // Live ONU Telemetry Async Refresh
    const onuRefreshForm = document.getElementById('onu-refresh-form');
    if (onuRefreshForm) {
        onuRefreshForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = document.getElementById('btn-refresh-onu');
            if (!btn) return;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<svg class="animate-spin" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" style="opacity:0.25"></circle><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M4 12a8 8 0 018-8"></path></svg> <span>Updating...</span>`;

            fetch(onuRefreshForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.telemetry) {
                    const t = data.telemetry;
                    if (t.diagnosis) {
                        const diagCond = document.getElementById('onu-diagnosis-condition');
                        const diagDetail = document.getElementById('onu-diagnosis-detail');
                        if (diagCond) diagCond.textContent = t.diagnosis.condition || 'Unknown';
                        if (diagDetail) diagDetail.textContent = t.diagnosis.detail || '';
                    }
                    const statusBadge = document.getElementById('onu-header-status-badge');
                    if (statusBadge && t.status) {
                        statusBadge.textContent = t.status.charAt(0).toUpperCase() + t.status.slice(1);
                    }
                    if (t.rx_power !== null && document.getElementById('onu-val-rx-power')) {
                        document.getElementById('onu-val-rx-power').innerHTML = `<span style="font-family: var(--font-mono); font-weight: 700; font-size: 1.05rem; color: ${t.rx_power < -27 ? '#ef4444' : (t.rx_power < -24 ? '#06b6d4' : '#10b981')}">${t.rx_power} dBm</span>`;
                    }
                    if (t.tx_power !== null && document.getElementById('onu-val-tx-power')) {
                        document.getElementById('onu-val-tx-power').textContent = t.tx_power + ' dBm';
                    }
                    if (t.voltage !== null && document.getElementById('onu-val-voltage')) {
                        document.getElementById('onu-val-voltage').textContent = t.voltage + ' V';
                    }
                    if (t.temperature !== null && document.getElementById('onu-val-temperature')) {
                        document.getElementById('onu-val-temperature').textContent = t.temperature + ' °C';
                    }
                    if (t.formatted_distance && document.getElementById('onu-val-distance')) {
                        document.getElementById('onu-val-distance').textContent = t.formatted_distance;
                    }
                    if (t.uptime && document.getElementById('onu-val-uptime')) {
                        document.getElementById('onu-val-uptime').textContent = t.uptime;
                    }
                }
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            })
            .catch(() => {
                onuRefreshForm.submit();
            });
        });
    }
})();

function syncSubscriberUsage() {
    const btn = document.getElementById('btnSyncCustomerUsage');
    const spinner = document.getElementById('syncUsageSpinner');
    const btnText = document.getElementById('syncUsageBtnText');
    if (!btn || btn.disabled) return;

    btn.disabled = true;
    if (spinner) spinner.style.animation = 'spin 1s linear infinite';
    if (btnText) btnText.textContent = 'Syncing...';

    fetch('{{ route("admin.customers.sync-usage", $customer) }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert(data.message || 'Usage sync could not be completed.');
            btn.disabled = false;
            if (spinner) spinner.style.animation = '';
            if (btnText) btnText.textContent = '{{ __("customers.sync_now") }}';
        }
    })
    .catch(err => {
        console.error('Usage sync error:', err);
        btn.disabled = false;
        if (spinner) spinner.style.animation = '';
        if (btnText) btnText.textContent = '{{ __("customers.sync_now") }}';
    });
}

// =========================================================================
// MORE ACTIONS RIGHT-SIDE ACTION FLYOUT / POPOVER PANEL SYSTEM
// =========================================================================
window.positionCustomerMoreActions = function () {
    // Flyout panel uses viewport-anchored fixed positioning
};

window.toggleCustomerMoreActions = function (event) {
    if (event) {
        event.stopPropagation();
    }
    const panel = document.getElementById('customer-more-actions-dropdown');
    const backdrop = document.getElementById('customer-more-actions-backdrop');
    const btn = document.getElementById('customer-more-actions-btn');
    if (!panel) return;

    // Ensure flyout elements are attached to document.body to eliminate parent overflow/containing-block conflicts
    if (backdrop && backdrop.parentElement !== document.body) {
        document.body.appendChild(backdrop);
    }
    if (panel.parentElement !== document.body) {
        document.body.appendChild(panel);
    }

    const isHidden = panel.style.display === 'none' || !panel.style.display;
    if (isHidden) {
        panel.style.display = 'flex';
        if (backdrop) backdrop.style.display = 'block';
        if (btn) btn.setAttribute('aria-expanded', 'true');
        const body = panel.querySelector('.cma-panel-body');
        if (body) body.scrollTop = 0;
    } else {
        closeCustomerMoreActions();
    }
};

window.closeCustomerMoreActions = function () {
    const panel = document.getElementById('customer-more-actions-dropdown');
    const backdrop = document.getElementById('customer-more-actions-backdrop');
    const btn = document.getElementById('customer-more-actions-btn');
    if (panel) {
        panel.style.display = 'none';
    }
    if (backdrop) {
        backdrop.style.display = 'none';
    }
    if (btn) {
        btn.setAttribute('aria-expanded', 'false');
    }
};

window.switchProfileTab = function (tabId) {
    closeCustomerMoreActions();
    const tabBtn = document.querySelector(`.saas-tab-btn[data-tab="${tabId}"]`);
    if (tabBtn) {
        tabBtn.click();
    }
    const tabPane = document.getElementById(tabId);
    if (tabPane) {
        tabPane.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

window.focusStatusSwitch = function () {
    closeCustomerMoreActions();
    const statusSelect = document.getElementById('new_status');
    const statusCard = document.getElementById('quick-status-card');
    if (statusCard) {
        statusCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (statusSelect) {
        setTimeout(() => {
            statusSelect.focus();
            statusSelect.style.transition = 'box-shadow 0.3s ease';
            statusSelect.style.boxShadow = '0 0 0 3px rgba(99, 102, 241, 0.4)';
            setTimeout(() => { statusSelect.style.boxShadow = ''; }, 1600);
        }, 300);
    }
};

window.focusSmsCard = function () {
    closeCustomerMoreActions();
    const smsTextarea = document.getElementById('sms_notice_text');
    const smsCard = document.getElementById('send-sms-card');
    if (smsCard) {
        smsCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (smsTextarea) {
        setTimeout(() => {
            smsTextarea.focus();
            smsTextarea.style.transition = 'box-shadow 0.3s ease';
            smsTextarea.style.boxShadow = '0 0 0 3px rgba(56, 189, 248, 0.4)';
            setTimeout(() => { smsTextarea.style.boxShadow = ''; }, 1600);
        }, 300);
    }
};

window.confirmDeleteCustomer = function () {
    closeCustomerMoreActions();
    const dangerCard = document.querySelector('.saas-danger-card');
    if (dangerCard) {
        dangerCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    const dangerForm = document.querySelector('.saas-danger-card form');
    if (dangerForm) {
        const confirmed = confirm('Are you sure you want to permanently delete customer {{ $customer->full_name }} ({{ $customer->customer_code }})? This action cannot be reversed.');
        if (confirmed) {
            dangerForm.submit();
        }
    }
};

// Auto-teleport to document.body on DOM ready
document.addEventListener('DOMContentLoaded', function () {
    const backdrop = document.getElementById('customer-more-actions-backdrop');
    const panel = document.getElementById('customer-more-actions-dropdown');
    if (backdrop && backdrop.parentElement !== document.body) {
        document.body.appendChild(backdrop);
    }
    if (panel && panel.parentElement !== document.body) {
        document.body.appendChild(panel);
    }
});

// Route wheel events anywhere over the panel into the action list
document.addEventListener('wheel', function (event) {
    const panel = document.getElementById('customer-more-actions-dropdown');
    if (!panel || panel.style.display === 'none') return;
    if (panel.contains(event.target)) {
        const body = panel.querySelector('.cma-panel-body');
        if (body && !body.contains(event.target)) {
            body.scrollTop += event.deltaY;
        }
    }
}, { passive: true });

document.addEventListener('click', function (event) {
    const panel = document.getElementById('customer-more-actions-dropdown');
    const btn = document.getElementById('customer-more-actions-btn');
    if (panel && panel.style.display !== 'none') {
        if (!panel.contains(event.target) && !btn.contains(event.target)) {
            closeCustomerMoreActions();
        }
    }
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closeCustomerMoreActions();
    }
});
</script>

<style>
/* =========================================================================
   MORE ACTIONS RIGHT-SIDE ACTION FLYOUT / POPOVER PANEL STYLES
   ========================================================================= */
.customer-more-actions-wrap {
    position: relative;
    display: inline-block;
}

.saas-profile-header-card {
    overflow: visible !important;
}

.customer-more-actions-btn {
    border-radius: 8px;
    border: 1px solid var(--border-color, rgba(148, 163, 184, 0.2));
    background: var(--card-bg, #1e293b);
    color: var(--text-main, #f8fafc);
    cursor: pointer;
    transition: all 0.2s ease;
}

.customer-more-actions-btn:hover,
.customer-more-actions-btn:focus-visible {
    border-color: var(--primary, #6366f1);
    color: var(--primary-light, #818cf8);
    background: rgba(99, 102, 241, 0.1);
    outline: none;
}

/* Subtle UX Backdrop (Dismiss on click) */
.customer-more-actions-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.25);
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
    z-index: 2090;
    transition: opacity 0.2s ease;
}

/* Right-Side Action Flyout / Popover Panel */
.customer-more-actions-panel {
    position: fixed;
    top: 76px;
    right: 24px;
    bottom: 24px;
    width: 320px;
    height: auto;
    max-height: calc(100vh - 100px);
    max-height: calc(100dvh - 100px);
    display: flex;
    flex-direction: column;
    border-radius: 14px;
    z-index: 2100;
    overflow: hidden; /* Sticky header, only action body scrolls */
    border: 1px solid var(--border-color, rgba(148, 163, 184, 0.18));
    background: var(--card-bg, #1e293b);
    box-shadow: 0 20px 45px -10px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    animation: cmaFlyoutSlideIn 0.18s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes cmaFlyoutSlideIn {
    from {
        opacity: 0;
        transform: translateX(12px) scale(0.98);
    }
    to {
        opacity: 1;
        transform: translateX(0) scale(1);
    }
}

/* Fixed / Sticky Panel Header */
.cma-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.8rem 1rem;
    border-bottom: 1px solid var(--border-color, rgba(148, 163, 184, 0.12));
    background: inherit;
    flex: 0 0 auto;
}

.cma-header-title-wrap {
    display: flex;
    align-items: center;
    gap: 0.55rem;
}

.cma-header-icon {
    color: var(--primary, #6366f1);
}

.cma-panel-title {
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--text-main, #f8fafc);
    letter-spacing: -0.01em;
}

.cma-panel-close-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    border-radius: 6px;
    border: 1px solid transparent;
    background: transparent;
    color: var(--text-muted, #94a3b8);
    cursor: pointer;
    transition: all 0.15s ease;
}

.cma-panel-close-btn:hover {
    background: rgba(148, 163, 184, 0.15);
    color: var(--text-main, #f8fafc);
}

/* Inner Scrollable Action-List Area */
.cma-panel-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
    padding: 0.45rem 0.5rem;
    scrollbar-width: thin;
    scrollbar-color: var(--primary, #6366f1) transparent;
}

/* Clean Thin Custom Scrollbar inside panel body */
.cma-panel-body::-webkit-scrollbar,
.customer-more-actions-panel::-webkit-scrollbar {
    width: 5px;
}
.cma-panel-body::-webkit-scrollbar-track,
.customer-more-actions-panel::-webkit-scrollbar-track {
    background: transparent;
    margin: 4px 0;
}
.cma-panel-body::-webkit-scrollbar-thumb,
.customer-more-actions-panel::-webkit-scrollbar-thumb {
    background: rgba(148, 163, 184, 0.3);
    border-radius: 9999px;
    transition: background 0.2s ease;
}
.cma-panel-body::-webkit-scrollbar-thumb:hover,
.customer-more-actions-panel::-webkit-scrollbar-thumb:hover {
    background: var(--primary, #6366f1);
}

.cma-group {
    padding: 0.2rem 0.35rem;
}
.cma-group-title {
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--text-muted, #94a3b8);
    padding: 0.35rem 0.65rem 0.2rem;
}
.cma-divider {
    height: 1px;
    background: var(--border-color, rgba(148, 163, 184, 0.12));
    margin: 0.25rem 0;
}
.cma-item {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.42rem 0.65rem;
    border-radius: 6px;
    color: var(--text-main, #f8fafc);
    text-decoration: none;
    font-size: 0.82rem;
    font-weight: 500;
    width: 100%;
    box-sizing: border-box;
    background: transparent;
    border: none;
    text-align: left;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease;
}
.cma-item:hover,
.cma-item:focus-visible {
    background: rgba(99, 102, 241, 0.12);
    color: var(--primary-light, #818cf8);
    outline: none;
}
.cma-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}
.cma-item-text {
    flex-grow: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.cma-item-label {
    display: block;
    line-height: 1.25;
}
.cma-badge {
    font-size: 0.68rem;
    padding: 0.1rem 0.4rem;
    border-radius: 4px;
    font-weight: 600;
    margin-left: auto;
}
.cma-badge-success {
    background: rgba(16, 185, 129, 0.15);
    color: #34d399;
}
.cma-badge-neutral {
    background: rgba(148, 163, 184, 0.15);
    color: var(--text-dim, #94a3b8);
}
.cma-item-disabled {
    opacity: 0.55;
    cursor: not-allowed;
    background: transparent !important;
}

/* Destructive Action Style */
.cma-group-danger {
    margin-top: 0.2rem;
}
.cma-item-danger:hover,
.cma-item-danger:focus-visible {
    background: rgba(239, 68, 68, 0.12) !important;
    color: #ef4444 !important;
}

/* Light Mode Overrides */
html[data-theme="light"] .customer-more-actions-panel,
body.theme-light .customer-more-actions-panel {
    background: #ffffff !important;
    border-color: #e2e8f0 !important;
    box-shadow: 0 20px 45px -10px rgba(15, 23, 42, 0.16), 0 0 0 1px #e2e8f0 !important;
}
html[data-theme="light"] .cma-panel-header,
body.theme-light .cma-panel-header {
    border-color: #f1f5f9 !important;
}
html[data-theme="light"] .cma-panel-title,
body.theme-light .cma-panel-title {
    color: #0f172a !important;
}
html[data-theme="light"] .cma-item,
body.theme-light .cma-item {
    color: #1e293b !important;
}
html[data-theme="light"] .cma-item:hover,
html[data-theme="light"] .cma-item:focus-visible,
body.theme-light .cma-item:hover,
body.theme-light .cma-item:focus-visible {
    background: rgba(99, 102, 241, 0.08) !important;
    color: #4f46e5 !important;
}
html[data-theme="light"] .cma-group-title,
body.theme-light .cma-group-title {
    color: #64748b !important;
}
html[data-theme="light"] .cma-divider,
body.theme-light .cma-divider {
    background: #f1f5f9 !important;
}
html[data-theme="light"] .cma-panel-body::-webkit-scrollbar-thumb,
body.theme-light .cma-panel-body::-webkit-scrollbar-thumb {
    background: #cbd5e1;
}
html[data-theme="light"] .cma-panel-body::-webkit-scrollbar-thumb:hover,
body.theme-light .cma-panel-body::-webkit-scrollbar-thumb:hover {
    background: #4f46e5;
}
html[data-theme="light"] .customer-more-actions-backdrop,
body.theme-light .customer-more-actions-backdrop {
    background: rgba(15, 23, 42, 0.18);
}

/* Dark Mode Overrides */
html[data-theme="dark"] .customer-more-actions-panel {
    background: #0f172a !important;
    border-color: rgba(255, 255, 255, 0.1) !important;
    box-shadow: 0 24px 48px -12px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(255, 255, 255, 0.08) !important;
}
html[data-theme="dark"] .cma-panel-header {
    border-color: rgba(255, 255, 255, 0.08) !important;
}
html[data-theme="dark"] .cma-panel-title {
    color: #f8fafc !important;
}
html[data-theme="dark"] .cma-item {
    color: #f8fafc !important;
}
html[data-theme="dark"] .cma-item:hover,
html[data-theme="dark"] .cma-item:focus-visible {
    background: rgba(99, 102, 241, 0.16) !important;
    color: #818cf8 !important;
}
html[data-theme="dark"] .cma-group-title {
    color: #94a3b8 !important;
}
html[data-theme="dark"] .cma-divider {
    background: rgba(255, 255, 255, 0.08) !important;
}
html[data-theme="dark"] .cma-panel-body::-webkit-scrollbar-thumb {
    background: rgba(148, 163, 184, 0.3);
}
html[data-theme="dark"] .cma-panel-body::-webkit-scrollbar-thumb:hover {
    background: #818cf8;
}
html[data-theme="dark"] .customer-more-actions-backdrop {
    background: rgba(0, 0, 0, 0.4);
}

/* Responsive Mobile/Tablet Drawer Behavior */
@media (max-width: 640px) {
    .customer-more-actions-panel {
        top: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: min(340px, 86vw) !important;
        max-height: 100vh !important;
        border-radius: 16px 0 0 16px !important;
    }
    .customer-more-actions-backdrop {
        background: rgba(15, 23, 42, 0.5) !important;
    }
}

/* Single-Page Customer Operations Dashboard Layout Overrides */
.saas-profile-layout {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    grid-template-columns: 1fr !important;
}

.saas-main-col {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
}

.saas-side-col {
    display: none !important;
}

.saas-tabs-container {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    padding: 0 !important;
}

.saas-tabs-nav {
    display: none !important;
}

.saas-tab-content {
    padding: 0 !important;
}

/* =========================================================================
   COMPACT PREMIUM SAAS CUSTOMER PROFILE LAYOUT
   Reduces excessive whitespace and oversized cards while preserving all sections
   ========================================================================= */
.saas-profile-cover {
    height: 110px !important;
    padding: 0.75rem 1.25rem !important;
    border-radius: 12px 12px 0 0 !important;
}

.saas-profile-header-card {
    border-radius: 12px !important;
    margin-bottom: 1rem !important;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25) !important;
}

.saas-avatar-centered-wrap {
    margin-top: -36px !important;
}

.saas-avatar-centered-wrap .subscriber-avatar,
.saas-avatar-centered-wrap .saas-avatar-circle {
    width: 72px !important;
    height: 72px !important;
    font-size: 1.5rem !important;
    border-width: 3px !important;
}

.saas-identity-centered-body {
    padding: 0.35rem 1.25rem 0.95rem !important;
}

.saas-centered-name {
    font-size: 1.45rem !important;
    margin: 0.15rem 0 0.25rem !important;
}

.saas-centered-code {
    font-size: 0.85rem !important;
    padding: 0.15rem 0.65rem !important;
    margin-bottom: 0.45rem !important;
}

.saas-centered-badges {
    gap: 0.45rem !important;
    margin-bottom: 0.45rem !important;
}

.saas-centered-submeta {
    font-size: 0.82rem !important;
    gap: 0.6rem !important;
}

/* Compact KPI row */
.saas-kpi-grid {
    gap: 0.65rem !important;
    margin-bottom: 1rem !important;
}

.saas-kpi-card {
    padding: 0.75rem 0.95rem !important;
    border-radius: 10px !important;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.18) !important;
}

.saas-kpi-label {
    font-size: 0.68rem !important;
}

.saas-kpi-icon {
    width: 24px !important;
    height: 24px !important;
}

.saas-kpi-icon svg {
    width: 14px !important;
    height: 14px !important;
}

.saas-kpi-value {
    font-size: 1.18rem !important;
    margin-bottom: 0.15rem !important;
}

.saas-kpi-sub {
    font-size: 0.72rem !important;
}

/* Compact Live Network panel */
.saas-network-panel {
    margin-bottom: 1rem !important;
    border-radius: 12px !important;
}

.saas-network-panel-header {
    padding: 0.65rem 1.15rem !important;
}

.saas-network-panel-body {
    padding: 0.85rem 1.15rem !important;
}

/* Responsive Grid Rows for Overview NOC Cards */
.overview-grid-row {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    gap: 0.75rem !important;
    margin-bottom: 0.75rem !important;
}

.overview-grid-row .saas-card {
    padding: 0.85rem 1.05rem !important;
    border-radius: 10px !important;
}

.overview-grid-row .saas-card h4 {
    font-size: 0.85rem !important;
}

.saas-def-label {
    font-size: 0.7rem !important;
    color: var(--text-dim) !important;
    text-transform: uppercase !important;
    letter-spacing: 0.04em !important;
}

.saas-def-val {
    font-size: 0.85rem !important;
    margin-top: 0.15rem !important;
}

@media (max-width: 900px) {
    .overview-grid-row {
        grid-template-columns: 1fr !important;
    }
    .saas-kpi-grid {
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) !important;
    }
}

@media print {
    body * {
        visibility: hidden;
    }
    .saas-profile-hero,
    .saas-profile-hero *,
    #tab-overview,
    #tab-overview * {
        visibility: visible;
    }
    .saas-profile-hero {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: #fff !important;
        color: #000 !important;
        box-shadow: none !important;
        border: none !important;
    }
    .saas-cover-actions,
    .customer-more-actions-wrap,
    .saas-network-panel,
    .saas-layout-side,
    .saas-tabs-nav,
    .rd-btn,
    header,
    nav,
    aside {
        display: none !important;
    }
}
</style>
@endsection

