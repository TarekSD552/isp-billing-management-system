@extends('layouts.app')

@section('title', __('customers.title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title" style="margin-bottom:0.15rem;">{{ __('customers.management') }}</h1>
            <p class="rd-page-subtitle" style="margin-bottom:0;">{{ __('customers.subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions" style="display: flex; gap: 0.75rem; align-items: center;">
        @if(auth()->user()?->hasPermission('customers.create'))
        <a href="{{ route('admin.customers.import-mikrotik.index') }}" class="rd-btn" id="import-mikrotik-btn" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.15), rgba(14, 116, 144, 0.3)); border: 1px solid rgba(6, 182, 212, 0.45); color: var(--cyan-fiber); font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; transition: all 0.2s ease;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span>{{ __('customers.import_mikrotik') }}</span>
        </a>
        <a href="{{ route('admin.customers.create') }}" class="rd-btn rd-btn-primary" id="add-customer-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('customers.register_new') }}</span>
        </a>
        @endif
    </div>
</div>

@if(!empty($filterTitle))
<div style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; background: var(--bg-surface); border: 1px solid var(--border-subtle); border-left: 4px solid var(--brand-accent); border-radius: 8px; padding: 0.85rem 1.25rem;">
    <div style="display: flex; align-items: center; gap: 0.75rem;">
        <span class="rd-badge badge-primary" style="font-size: 0.8rem; text-transform: uppercase; font-weight: 700;">Filtered View</span>
        <span style="font-weight: 600; font-size: 1rem; color: var(--text-main);">{{ $filterTitle }}</span>
        <span style="color: var(--text-dim); font-size: 0.85rem;">({{ $customers->total() }} Customers)</span>
    </div>
    <a href="{{ route('admin.customers.index') }}" class="rd-btn rd-btn-outline" style="font-size: 0.8rem; padding: 0.3rem 0.75rem;">
        View All Customers
    </a>
</div>
@endif

<!-- Search & Filter Card -->
<div class="rd-card" style="margin-bottom: 1.5rem;">
    <div class="rd-card-body" style="padding: 1.25rem;">
        <form method="GET" action="{{ route('admin.customers.index') }}" style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 1rem; align-items: end;">
            @if(request('filter'))
                <input type="hidden" name="filter" value="{{ request('filter') }}">
            @endif
            @if(request('expiry'))
                <input type="hidden" name="expiry" value="{{ request('expiry') }}">
            @endif
            @if(request('created'))
                <input type="hidden" name="created" value="{{ request('created') }}">
            @endif
            @if(request('connection'))
                <input type="hidden" name="connection" value="{{ request('connection') }}">
            @endif

            <div>
                <label class="rd-label" style="font-size: 0.75rem;">{{ __('customers.search_label') }}</label>
                <input 
                    type="text" 
                    name="search" 
                    class="rd-input" 
                    placeholder="{{ __('customers.search_placeholder') }}" 
                    value="{{ request('search') }}"
                >
            </div>

            <div>
                <label class="rd-label" style="font-size: 0.75rem;">{{ __('customers.filter_status') }}</label>
                <select name="status" class="rd-select">
                    <option value="">{{ __('customers.all_statuses') }}</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('common.active') }}</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('common.suspended') }}</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>{{ __('common.expired') }}</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('common.pending') }}</option>
                </select>
            </div>

            <div>
                <label class="rd-label" style="font-size: 0.75rem;">{{ __('customers.filter_area') }}</label>
                <select name="area_id" class="rd-select">
                    <option value="">{{ __('customers.all_zones') }}</option>
                    @foreach($areas as $area)
                    <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>
                        {{ $area->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="rd-label" style="font-size: 0.75rem;">{{ __('customers.filter_package') }}</label>
                <select name="package_id" class="rd-select">
                    <option value="">{{ __('customers.all_packages') }}</option>
                    @foreach($packages as $package)
                    <option value="{{ $package->id }}" {{ request('package_id') == $package->id ? 'selected' : '' }}>
                        {{ $package->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="rd-btn rd-btn-outline" title="{{ __('common.apply_filter') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <span>{{ __('common.filter') }}</span>
                </button>
                @if(request()->hasAny(['search', 'status', 'area_id', 'package_id']))
                <a href="{{ request('filter') ? route('admin.customers.index', ['filter' => request('filter')]) : route('admin.customers.index') }}" class="rd-btn rd-btn-outline" title="{{ __('common.reset') }}" style="color: var(--text-dim);">
                    {{ __('common.reset') }}
                </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Subscribers Data Table -->
<div class="rd-card">
    <div class="rd-table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('customers.customer_id') }}</th>
                    <th>{{ __('customers.subscriber_details') }}</th>
                    <th>{{ __('customers.pppoe_account') }}</th>
                    <th>{{ __('customers.mac_address') }}</th>
                    <th>{{ __('customers.router_ip') }}</th>
                    <th>{{ __('customers.bandwidth_plan') }}</th>
                    <th>{{ __('customers.coverage_zone') }}</th>
                    <th>{{ __('customers.recharge_date') }}</th>
                    <th>{{ __('customers.recharge_expiry') }}</th>
                    <th>{{ __('customers.remaining_days') }}</th>
                    <th>{{ __('customers.due_balance') }}</th>
                    <th>{{ __('customers.online_offline') }}</th>
                    <th style="text-align: center; white-space: nowrap;">{{ __('customers.client_connection') ?: 'Client Connection' }}</th>
                    <th style="text-align: right;">{{ __('customers.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                <tr>
                    {{-- 1. Customer ID --}}
                    <td style="font-family: var(--font-mono); font-weight: 700; color: var(--primary-light); white-space: nowrap;">
                        <a href="{{ route('admin.customers.show', $customer) }}" style="color: inherit; text-decoration: none;">
                            {{ $customer->customer_code }}
                        </a>
                    </td>

                    {{-- 2. Customer Name & Phone --}}
                    <td style="min-width: 150px;">
                        <div style="font-weight: 600; color: var(--text-main);">
                            <a href="{{ route('admin.customers.show', $customer) }}" style="color: inherit; text-decoration: none;">
                                {{ $customer->full_name }}
                            </a>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--text-dim); display: flex; align-items: center; gap: 0.3rem; margin-top: 0.15rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                            <span>{{ $customer->phone ?: 'Not Available' }}</span>
                        </div>
                    </td>

                    {{-- 3. PPPoE Username --}}
                    <td style="white-space: nowrap;">
                        @if(!empty($customer->pppoe_username))
                            <div style="font-family: var(--font-mono); font-size: 0.84rem; color: {{ ($customer->pppoe_configured ?? true) ? 'var(--cyan-fiber)' : 'var(--warning)' }}; font-weight: 600;">
                                {{ $customer->pppoe_username }}
                            </div>
                            @if(isset($customer->pppoe_configured) && ! $customer->pppoe_configured)
                                <div style="margin-top: 0.15rem;">
                                    <span class="rd-badge badge-warning" style="font-size: 0.65rem; padding: 0.08rem 0.35rem; font-weight: 700;">
                                        PPPoE Not Configured
                                    </span>
                                </div>
                            @else
                                <div style="font-size: 0.70rem; color: var(--text-dim);">
                                    {{ strtoupper($customer->connection_type ?: 'PPPOE') }}
                                </div>
                            @endif
                        @else
                            <span class="rd-badge badge-neutral" style="font-size: 0.68rem; color: var(--text-dim); font-style: italic;">
                                PPPoE Not Configured
                            </span>
                        @endif
                    </td>

                    {{-- 4. MAC Address --}}
                    <td style="white-space: nowrap;">
                        @php
                            $mac = $customer->internet_status['mac'] 
                                ?? ($customer->mac_address 
                                ?? ($customer->onu?->mac_address 
                                ?? ($customer->onu?->sn 
                                ?? ($customer->assigned_customer_router?->device?->mac_address ?? null))));
                        @endphp
                        @if(!empty($mac))
                            <span style="font-family: var(--font-mono); font-size: 0.78rem; color: var(--text-muted); background: rgba(255, 255, 255, 0.05); padding: 0.18rem 0.45rem; border-radius: 4px; border: 1px solid var(--border-subtle); display: inline-block;">
                                {{ strtoupper($mac) }}
                            </span>
                        @else
                            <span style="font-size: 0.78rem; color: var(--text-dim); font-style: italic;">
                                Not Available
                            </span>
                        @endif
                    </td>

                    {{-- 5. Router IP Address & Subscriber IP --}}
                    <td style="min-width: 140px;">
                        @php
                            $subscriberIp = $customer->internet_status['ip'] ?? $customer->ip_address;
                            $routerModel = $customer->router;
                            $routerIp = $routerModel?->ip_address;
                            $routerName = $routerModel?->name ?? ($customer->internet_status['router_name'] ?? null);
                        @endphp
                        @if(!empty($subscriberIp))
                            <div style="font-family: var(--font-mono); font-size: 0.82rem; font-weight: 600; color: var(--text-main); display: inline-flex; align-items: center; gap: 0.3rem;">
                                <span>{{ $subscriberIp }}</span>
                                @if(!empty($customer->internet_status['ip']))
                                    <span class="rd-badge badge-success" style="font-size: 0.60rem; padding: 0.05rem 0.3rem;">Live</span>
                                @endif
                            </div>
                        @else
                            <div style="font-size: 0.76rem; color: var(--text-dim); font-style: italic;">
                                Subscriber: Not Configured
                            </div>
                        @endif
                        <div style="font-size: 0.71rem; color: var(--text-dim); margin-top: 0.2rem;">
                            @if(!empty($routerIp))
                                <span>Router: <span style="font-family: var(--font-mono); color: var(--cyan-fiber);">{{ $routerIp }}</span>@if($routerName) ({{ $routerName }})@endif</span>
                            @elseif($routerName)
                                <span>Router: {{ $routerName }}</span>
                            @else
                                <span>Router: Not Configured</span>
                            @endif
                        </div>
                    </td>

                    {{-- 6. Bandwidth Package --}}
                    <td style="white-space: nowrap;">
                        <span class="rd-badge badge-neutral" style="font-weight: 600;">
                            {{ $customer->package->name ?? 'Standard' }}
                        </span>
                        <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.15rem; font-family: var(--font-mono);">
                            {{ setting('currency_symbol', '৳') }}{{ number_format($customer->effective_monthly_bill, 0) }}/mo
                        </div>
                    </td>

                    {{-- 7. Coverage Area --}}
                    <td style="font-size: 0.82rem; color: var(--text-muted); white-space: nowrap;">
                        {{ $customer->area->name ?? 'Not Available' }}
                    </td>

                    {{-- 8. Recharge Date --}}
                    <td style="white-space: nowrap;">
                        @php
                            $latestRecharge = $customer->latestRecharge;
                            $rechargeAt = $latestRecharge?->created_at;
                        @endphp
                        @if($rechargeAt)
                            <div style="font-size: 0.82rem; font-weight: 600; color: var(--text-main);" title="{{ $latestRecharge->recharge_number ?? '' }}">
                                {{ $rechargeAt->timezone('Asia/Dhaka')->format('d M, Y') }}
                            </div>
                            <div style="font-size: 0.70rem; color: var(--text-dim);">
                                {{ $rechargeAt->timezone('Asia/Dhaka')->format('h:i A') }}
                            </div>
                        @elseif($customer->connection_date)
                            <div style="font-size: 0.82rem; color: var(--text-muted);">
                                {{ \Carbon\Carbon::parse($customer->connection_date, 'Asia/Dhaka')->format('d M, Y') }}
                            </div>
                            <div style="font-size: 0.70rem; color: var(--text-dim);">
                                (Initial Setup)
                            </div>
                        @else
                            <span style="font-size: 0.78rem; color: var(--text-dim); font-style: italic;">
                                Not Available
                            </span>
                        @endif
                    </td>

                    {{-- 9. Recharge End Date / Expiry Date --}}
                    <td style="white-space: nowrap;">
                        @if($customer->expiry_date)
                            <div style="font-size: 0.82rem; font-weight: 600; color: var(--text-main);">
                                {{ \Carbon\Carbon::parse($customer->expiry_date, 'Asia/Dhaka')->format('d M, Y') }}
                            </div>
                        @else
                            <span style="font-size: 0.78rem; color: var(--text-dim); font-style: italic;">
                                Not Configured
                            </span>
                        @endif
                    </td>

                    {{-- 10. Remaining Days --}}
                    <td style="white-space: nowrap;">
                        @if($customer->expiry_date)
                            @php
                                $nowDhaka = \Carbon\Carbon::now('Asia/Dhaka')->startOfDay();
                                $expDhaka = \Carbon\Carbon::parse($customer->expiry_date, 'Asia/Dhaka')->startOfDay();
                                $diffDays = (int) $nowDhaka->diffInDays($expDhaka, false);
                            @endphp
                            @if($diffDays < 0 || $customer->status === 'expired')
                                <span class="rd-badge badge-danger" style="font-size: 0.70rem; font-weight: 700;">
                                    {{ __('common.expired') ?: 'Expired' }}
                                </span>
                            @elseif($diffDays === 0)
                                <span class="rd-badge badge-warning" style="font-size: 0.70rem; font-weight: 700;">
                                    Today
                                </span>
                            @elseif($diffDays <= 3)
                                <span class="rd-badge badge-warning" style="font-size: 0.70rem; font-weight: 700;">
                                    {{ $diffDays }} {{ \Illuminate\Support\Str::plural('Day', $diffDays) }}
                                </span>
                            @else
                                <span class="rd-badge badge-neutral" style="font-size: 0.70rem; font-weight: 600;">
                                    {{ $diffDays }} {{ \Illuminate\Support\Str::plural('Day', $diffDays) }}
                                </span>
                            @endif
                        @else
                            <span style="font-size: 0.78rem; color: var(--text-dim); font-style: italic;">
                                Not Configured
                            </span>
                        @endif
                    </td>

                    {{-- 11. Due Balance --}}
                    <td style="font-family: var(--font-mono); font-weight: 700; font-size: 0.85rem; color: {{ $customer->balance > 0 ? 'var(--danger)' : 'var(--success)' }}; white-space: nowrap;">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($customer->balance, 2) }}
                    </td>

                    {{-- 12. Online / Offline Status --}}
                    <td style="white-space: nowrap;">
                        @include('partials.customer-connection-badge', ['customer' => $customer])
                    </td>

                    {{-- 13. Client Connection Toggle Switch Column --}}
                    <td style="text-align: center; white-space: nowrap;" class="col-client-connection">
                        @php
                            $isConnOn = $customer->isConnectionEnabled();
                            $hasPppoe = ($customer->pppoe_configured ?? (! empty($customer->pppoe_username) && ! empty($customer->router_id)));
                        @endphp
                        @if(auth()->user()?->isSuperAdmin())
                            @if($hasPppoe)
                                <div class="rd-toggle-wrapper">
                                    <button type="button"
                                            role="switch"
                                            aria-checked="{{ $isConnOn ? 'true' : 'false' }}"
                                            class="rd-switch {{ $isConnOn ? 'is-enabled' : 'is-disabled' }}"
                                            data-customer-id="{{ $customer->id }}"
                                            data-endpoint="{{ route('admin.customers.toggle-connection', $customer) }}"
                                            data-action="{{ $isConnOn ? 'off' : 'on' }}"
                                            data-enabled="{{ $isConnOn ? '1' : '0' }}"
                                            data-title-on="{{ __('customers.switch_turn_off') ?: 'Switch connection OFF (Disable PPPoE on router)' }}"
                                            data-title-off="{{ __('customers.switch_turn_on') ?: 'Switch connection ON (Enable PPPoE on router)' }}"
                                            title="{{ $isConnOn ? (__('customers.switch_turn_off') ?: 'Switch connection OFF (Disable PPPoE on router)') : (__('customers.switch_turn_on') ?: 'Switch connection ON (Enable PPPoE on router)') }}">
                                        <span class="rd-switch-track">
                                            <span class="rd-switch-thumb">
                                                <span class="rd-switch-spinner"></span>
                                            </span>
                                        </span>
                                        <span class="rd-switch-label">{{ $isConnOn ? (__('customers.connection_on') ?: 'Connection ON') : (__('customers.connection_off') ?: 'Connection OFF') }}</span>
                                    </button>
                                </div>
                            @else
                                <div class="rd-toggle-wrapper">
                                    <button type="button"
                                            role="switch"
                                            disabled
                                            aria-disabled="true"
                                            class="rd-switch is-unconfigured"
                                            title="{{ __('customers.pppoe_not_configured') ?: 'PPPoE Not Configured' }}">
                                        <span class="rd-switch-track">
                                            <span class="rd-switch-thumb"></span>
                                        </span>
                                        <span class="rd-switch-label is-unconfigured-label">{{ __('customers.pppoe_not_configured') ?: 'PPPoE Not Configured' }}</span>
                                    </button>
                                </div>
                            @endif
                        @else
                            <div class="rd-toggle-wrapper">
                                <button type="button"
                                        role="switch"
                                        disabled
                                        aria-disabled="true"
                                        class="rd-switch {{ $isConnOn ? 'is-enabled' : 'is-disabled' }} is-readonly"
                                        title="{{ __('customers.super_admin_required') ?: 'Super Admin access required' }}">
                                    <span class="rd-switch-track">
                                        <span class="rd-switch-thumb"></span>
                                    </span>
                                    <span class="rd-switch-label">{{ $isConnOn ? (__('customers.connection_on') ?: 'Connection ON') : (__('customers.connection_off') ?: 'Connection OFF') }}</span>
                                </button>
                            </div>
                        @endif
                    </td>
                    {{-- 14. Actions: View and Edit ONLY (Delete Removed) --}}
                    <td style="text-align: right; white-space: nowrap;">
                        <div style="display: inline-flex; gap: 0.35rem;">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="{{ __('common.view') }}">
                                {{ __('common.view') }}
                            </a>
                            @if(auth()->user()?->hasPermission('customers.edit'))
                            <a href="{{ route('admin.customers.edit', $customer) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="{{ __('common.edit') }}">
                                {{ __('common.edit') }}
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="14">
                        <div class="rd-empty-state">
                            <div class="empty-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                </svg>
                            </div>
                            <div class="empty-title">
                                @if(!empty($filterTitle))
                                    {{ __('customers.no_category_subscribers_found', ['category' => $filterTitle]) }}
                                @else
                                    {{ __('customers.no_subscribers_found') }}
                                @endif
                            </div>
                            <p class="empty-desc">
                                @if(($totalDatabaseCustomers ?? 0) > 0)
                                    @if(!empty($filterTitle))
                                        {{ __('customers.no_category_subscribers_desc') }}
                                    @else
                                        {{ __('customers.no_subscribers_desc') }}
                                    @endif
                                @else
                                    {{ __('customers.empty_database') }}
                                @endif
                            </p>
                            @if(auth()->user()?->hasPermission('customers.create'))
                            <a href="{{ route('admin.customers.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                                {{ __('customers.register_new') }}
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
    <div class="rd-card-footer" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.5rem;">
        <span style="font-size: 0.82rem; color: var(--text-dim);">
            {{ __('customers.showing_subscribers', ['from' => $customers->firstItem(), 'to' => $customers->lastItem(), 'total' => $customers->total()]) }}
        </span>
        <div style="display: flex; gap: 0.5rem;">
            @if($customers->onFirstPage())
                <button class="rd-btn rd-btn-outline rd-btn-sm" disabled style="opacity: 0.5;">{{ __('common.previous') }}</button>
            @else
                <a href="{{ $customers->previousPageUrl() }}" class="rd-btn rd-btn-outline rd-btn-sm">{{ __('common.previous') }}</a>
            @endif

            @if($customers->hasMorePages())
                <a href="{{ $customers->nextPageUrl() }}" class="rd-btn rd-btn-outline rd-btn-sm">{{ __('common.next') }}</a>
            @else
                <button class="rd-btn rd-btn-outline rd-btn-sm" disabled style="opacity: 0.5;">{{ __('common.next') }}</button>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<style>
@keyframes rd-spin {
    to { transform: rotate(360deg); }
}

/* Premium SaaS Toggle Switch Component */
.rd-toggle-wrapper {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    vertical-align: middle;
}

.rd-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    background: transparent;
    border: none;
    padding: 0.2rem 0.35rem;
    margin: 0;
    cursor: pointer;
    font-family: inherit;
    border-radius: 9999px;
    outline: none;
    user-select: none;
    -webkit-tap-highlight-color: transparent;
    transition: opacity 0.2s ease, transform 0.15s ease;
}

.rd-switch:focus-visible {
    box-shadow: 0 0 0 2px var(--primary-light, #3b82f6);
}

.rd-switch-track {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
    border-radius: 9999px;
    background-color: #cbd5e1;
    transition: background-color 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s ease, border-color 0.25s ease;
    flex-shrink: 0;
    box-sizing: border-box;
    border: 1px solid rgba(0, 0, 0, 0.08);
}

.rd-switch-thumb {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background-color: #ffffff;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2), 0 1px 2px rgba(0, 0, 0, 0.1);
    transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    box-sizing: border-box;
}

/* Spinner inside thumb during loading */
.rd-switch-spinner {
    display: none;
    width: 10px;
    height: 10px;
    border: 2px solid #64748b;
    border-right-color: transparent;
    border-radius: 50%;
    animation: rd-spin 0.65s linear infinite;
}

/* ENABLED STATE (Toggle RIGHT, Green) */
.rd-switch.is-enabled .rd-switch-track {
    background-color: #10b981;
    border-color: rgba(16, 185, 129, 0.35);
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.35);
}

.rd-switch.is-enabled .rd-switch-thumb {
    transform: translateX(20px);
}

.rd-switch.is-enabled .rd-switch-spinner {
    border-color: #059669;
    border-right-color: transparent;
}

/* DISABLED STATE (Toggle LEFT, Red) */
.rd-switch.is-disabled .rd-switch-track {
    background-color: #ef4444;
    border-color: rgba(239, 68, 68, 0.35);
    box-shadow: 0 0 10px rgba(239, 68, 68, 0.35);
}

.rd-switch.is-disabled .rd-switch-thumb {
    transform: translateX(0px);
}

.rd-switch.is-disabled .rd-switch-spinner {
    border-color: #dc2626;
    border-right-color: transparent;
}

/* LABEL STYLES */
.rd-switch-label {
    font-size: 0.76rem;
    font-weight: 700;
    line-height: 1;
    letter-spacing: 0.025em;
    min-width: 32px;
    text-align: left;
    transition: color 0.2s ease;
    white-space: nowrap;
}

.rd-switch.is-enabled .rd-switch-label {
    color: #059669;
}

.rd-switch.is-disabled .rd-switch-label {
    color: #dc2626;
}

/* Dark Mode Overrides */
html:not(.theme-light) .rd-switch-track {
    border-color: rgba(255, 255, 255, 0.12);
}

html:not(.theme-light) .rd-switch.is-enabled .rd-switch-track {
    background-color: #059669;
    box-shadow: 0 0 12px rgba(16, 185, 129, 0.45);
}

html:not(.theme-light) .rd-switch.is-enabled .rd-switch-label {
    color: #34d399;
}

html:not(.theme-light) .rd-switch.is-disabled .rd-switch-track {
    background-color: #dc2626;
    box-shadow: 0 0 12px rgba(239, 68, 68, 0.45);
}

html:not(.theme-light) .rd-switch.is-disabled .rd-switch-label {
    color: #f87171;
}

/* UNCONFIGURED / DISABLED / READONLY STATES */
.rd-switch.is-unconfigured,
.rd-switch.is-readonly,
.rd-switch:disabled {
    cursor: not-allowed;
    opacity: 0.65;
}

.rd-switch.is-unconfigured .rd-switch-track {
    background-color: #94a3b8;
    border-style: dashed;
    box-shadow: none;
}

.rd-switch.is-unconfigured .rd-switch-thumb {
    transform: translateX(0px);
    background-color: #e2e8f0;
    box-shadow: none;
}

.rd-switch.is-unconfigured .rd-switch-label {
    color: var(--text-dim, #94a3b8);
    font-size: 0.72rem;
    font-weight: 600;
}

/* LOADING / PENDING STATE */
.rd-switch.is-loading {
    cursor: wait !important;
    pointer-events: none;
}

.rd-switch.is-loading .rd-switch-spinner {
    display: block;
}

.rd-switch:hover:not(:disabled):not(.is-loading):not(.is-unconfigured):not(.is-readonly) .rd-switch-track {
    filter: brightness(1.08);
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    function showNotificationToast(message, type = 'success') {
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            container.id = 'toastContainer';
            document.body.appendChild(container);
        }
        const toast = document.createElement('div');
        toast.className = `rd-toast toast-${type}`;
        toast.style.cursor = 'pointer';
        toast.onclick = function() { toast.remove(); };

        const iconSvg = type === 'success' 
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success); flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--danger); flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>';

        toast.innerHTML = `${iconSvg}<span style="font-size: 0.88rem; font-weight: 500;">${message}</span>`;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-6px)';
            setTimeout(() => toast.remove(), 400);
        }, 5000);
    }

    function updateSwitchUI(switchBtn, isEnabled) {
        const label = switchBtn.querySelector('.rd-switch-label');
        if (isEnabled) {
            switchBtn.classList.remove('is-disabled');
            switchBtn.classList.add('is-enabled');
            switchBtn.setAttribute('aria-checked', 'true');
            switchBtn.dataset.enabled = '1';
            switchBtn.dataset.action = 'off';
            switchBtn.title = switchBtn.dataset.titleOn || '{{ __("customers.switch_turn_off") ?: "Switch connection OFF (Disable PPPoE on router)" }}';
            if (label) {
                label.textContent = '{{ __("customers.connection_on") ?: "Connection ON" }}';
            }
        } else {
            switchBtn.classList.remove('is-enabled');
            switchBtn.classList.add('is-disabled');
            switchBtn.setAttribute('aria-checked', 'false');
            switchBtn.dataset.enabled = '0';
            switchBtn.dataset.action = 'on';
            switchBtn.title = switchBtn.dataset.titleOff || '{{ __("customers.switch_turn_on") ?: "Switch connection ON (Enable PPPoE on router)" }}';
            if (label) {
                label.textContent = '{{ __("customers.connection_off") ?: "Connection OFF" }}';
            }
        }
    }

    document.querySelectorAll('.rd-switch:not(:disabled):not(.is-unconfigured):not(.is-readonly)').forEach(function (switchBtn) {
        switchBtn.addEventListener('click', function (e) {
            e.preventDefault();

            if (switchBtn.disabled || switchBtn.classList.contains('is-loading')) {
                return false;
            }

            const row = switchBtn.closest('tr');
            const targetUrl = switchBtn.dataset.endpoint;

            if (!targetUrl || typeof targetUrl !== 'string' || targetUrl.indexOf('[object') !== -1) {
                console.error('Invalid endpoint on switch button:', targetUrl);
                showNotificationToast('Error: Malformed route URL detected. Please refresh the page.', 'error');
                return false;
            }

            const currentEnabled = switchBtn.classList.contains('is-enabled') || switchBtn.getAttribute('aria-checked') === 'true';
            const requestedAction = currentEnabled ? 'off' : 'on';

            // Show immediate loading state & lock button
            switchBtn.classList.add('is-loading');

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            const payload = new FormData();
            payload.append('action', requestedAction);
            payload.append('connection_action', requestedAction);
            payload.append('_token', csrfToken);

            fetch(targetUrl, {
                method: 'POST',
                body: payload,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(async response => {
                const data = await response.json().catch(() => null);
                if (!response.ok || !data || !data.success) {
                    const errorMsg = (data && (data.message || data.error)) 
                        ? (data.message || data.error) 
                        : 'Server returned an error while toggling connection.';
                    throw new Error(errorMsg);
                }
                return data;
            })
            .then(data => {
                showNotificationToast(data.message, 'success');

                const isNowEnabled = !!data.is_connection_enabled;
                updateSwitchUI(switchBtn, isNowEnabled);

                // If switched OFF, terminate session: update session badge in column 12 to Offline
                if (!isNowEnabled && row) {
                    const connBadge = row.querySelector('.conn-badge');
                    if (connBadge) {
                        connBadge.className = 'rd-badge badge-danger conn-badge conn-badge-offline';
                        connBadge.title = 'No active MikroTik session detected.';
                        const dot = connBadge.querySelector('.pulse-dot, .conn-dot-static');
                        if (dot) {
                            dot.className = 'conn-dot-static conn-dot-offline';
                            dot.style.boxShadow = 'none';
                        }
                        const badgeText = connBadge.querySelector('span:last-child');
                        if (badgeText) {
                            badgeText.textContent = 'Offline';
                        }
                    }
                }
            })
            .catch(error => {
                showNotificationToast(error.message || 'Operation failed', 'error');

                // Rollback switch to previous state
                updateSwitchUI(switchBtn, currentEnabled);
            })
            .finally(() => {
                switchBtn.classList.remove('is-loading');
            });
        });
    });
});
</script>
@endpush
