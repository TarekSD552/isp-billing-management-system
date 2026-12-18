@extends('layouts.app')

@section('title', __('navigation.customer_search'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.customer_search') }}</h1>
            <p class="page-desc">Instant real-time lookup across customer IDs, names, mobile numbers, PPPoE accounts, and IP/MAC bindings.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        @if(auth()->user()?->hasPermission('customers.create'))
        <a href="{{ route('admin.customers.create') }}" class="rd-btn rd-btn-primary" id="search-add-cust-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('navigation.add_customer') }}</span>
        </a>
        @endif
    </div>
</div>

<!-- Search Query Panel -->
<div class="rd-card" style="margin-bottom: 1.5rem;">
    <div class="rd-card-body" style="padding: 1.25rem;">
        <form method="GET" action="{{ route('admin.customers.search') }}" id="customerSearchForm">
            <div style="display: grid; grid-template-columns: 2.5fr 1fr 1fr 1fr auto; gap: 1rem; align-items: end;">
                <div>
                    <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">
                        <span>{{ __('customers.search_label') }}</span>
                        <span style="font-size: 0.72rem; color: var(--text-dim); margin-left: 0.25rem;">(Code, Name, Mobile, PPPoE, IP, MAC)</span>
                    </label>
                    <div style="position: relative;">
                        <input 
                            type="text" 
                            name="search" 
                            id="customerSearchInput"
                            class="rd-input" 
                            placeholder="e.g. RNG-1001, Kamal, 01700..., user_fiber..." 
                            value="{{ request('search') }}"
                            autofocus
                            style="padding-left: 2.25rem;"
                        >
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: var(--text-dim);">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                </div>

                <div>
                    <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">{{ __('customers.filter_area') }}</label>
                    <select name="area_id" class="rd-select">
                        <option value="">{{ __('customers.all_zones') }}</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">{{ __('customers.filter_package') }}</label>
                    <select name="package_id" class="rd-select">
                        <option value="">{{ __('customers.all_packages') }}</option>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ request('package_id') == $pkg->id ? 'selected' : '' }}>{{ $pkg->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">{{ __('customers.filter_status') }}</label>
                    <select name="status" class="rd-select">
                        <option value="">{{ __('customers.all_statuses') }}</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('common.active') }}</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('common.suspended') }}</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>{{ __('common.expired') }}</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('common.pending') }}</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive / Deactivated</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed / Left</option>
                    </select>
                </div>

                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="rd-btn rd-btn-primary" style="white-space: nowrap;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <span>{{ __('common.search') }}</span>
                    </button>
                    @if($hasSearch)
                    <a href="{{ route('admin.customers.search') }}" class="rd-btn rd-btn-outline" style="color: var(--text-dim);" title="{{ __('common.reset') }}">
                        {{ __('common.reset') }}
                    </a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Search Results -->
@if($customers && $customers->count() > 0)
<div class="rd-card">
    <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <span class="rd-card-title">Matching Customers</span>
            <span class="rd-badge badge-primary">{{ $customers->total() }} Found</span>
        </div>
        <div style="font-size: 0.8rem; color: var(--text-dim);">
            Page {{ $customers->currentPage() }} of {{ $customers->lastPage() }}
        </div>
    </div>
    <div class="table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Customer Code</th>
                    <th>Customer Name</th>
                    <th>Phone</th>
                    <th>Coverage Area</th>
                    <th>PPPoE Username</th>
                    <th>Package</th>
                    <th>Online/Offline</th>
                    <th>Status</th>
                    <th>Expiry Date</th>
                    <th>Due Balance</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($customers as $c)
                <tr>
                    <td>
                        <a href="{{ route('admin.customers.show', $c) }}" style="font-family: monospace; font-weight: 700; color: var(--brand-accent); text-decoration: none;">
                            {{ $c->customer_code }}
                        </a>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-main);">{{ $c->full_name }}</div>
                        @if($c->email)
                        <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $c->email }}</div>
                        @endif
                    </td>
                    <td>
                        <a href="tel:{{ $c->phone }}" style="color: var(--text-main); text-decoration: none; font-size: 0.85rem;">
                            {{ $c->phone }}
                        </a>
                    </td>
                    <td>
                        <span class="rd-badge badge-secondary" style="font-size: 0.75rem;">{{ $c->area?->name ?? 'Unassigned' }}</span>
                    </td>
                    <td>
                        <span style="font-family: monospace; font-size: 0.85rem; color: var(--cyan-fiber);">
                            {{ $c->pppoe_username ?: '—' }}
                        </span>
                    </td>
                    <td>
                        <div style="font-weight: 500;">{{ $c->package?->name ?? 'Custom' }}</div>
                        <div style="font-size: 0.72rem; color: var(--text-dim);">৳{{ number_format($c->effective_monthly_bill, 2) }}/mo</div>
                    </td>
                    <td>
                        {{-- Live Internet / MikroTik Session Status --}}
                        @include('partials.customer-connection-badge', ['customer' => $c])
                    </td>
                    <td>
                        {{-- Account / Subscription Lifecycle Status --}}
                        @php
                            $badgeClass = match($c->status) {
                                'active' => 'badge-success',
                                'suspended' => 'badge-danger',
                                'expired' => 'badge-warning',
                                'pending' => 'badge-info',
                                default => 'badge-secondary',
                            };
                        @endphp
                        <span class="rd-badge {{ $badgeClass }}">
                            {{ ucfirst($c->status) }}
                        </span>
                    </td>
                    <td>
                        @if($c->expiry_date)
                            <div style="font-size: 0.82rem; font-weight: 500;">{{ $c->expiry_date->format('d M, Y') }}</div>
                            <div style="font-size: 0.7rem; color: {{ $c->expiry_date->isPast() ? 'var(--danger)' : 'var(--text-dim)' }};">
                                {{ $c->expiry_date->isPast() ? 'Expired '.$c->expiry_date->diffForHumans() : $c->expiry_date->diffForHumans() }}
                            </div>
                        @else
                            <span style="color: var(--text-dim); font-size: 0.8rem;">—</span>
                        @endif
                    </td>
                    <td>
                        <span style="font-weight: 700; color: {{ $c->balance > 0 ? 'var(--danger)' : 'var(--success)' }};">
                            ৳{{ number_format($c->balance, 2) }}
                        </span>
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 0.35rem; align-items: center;">
                            <a href="{{ route('admin.customers.show', $c) }}" class="rd-btn rd-btn-outline" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;" title="View Details">
                                View
                            </a>
                            @if(auth()->user()?->hasPermission('customers.edit'))
                            <a href="{{ route('admin.customers.edit', $c) }}" class="rd-btn rd-btn-outline" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;" title="Edit">
                                Edit
                            </a>
                            @endif
                            @if(auth()->user()?->hasPermission('recharge.create'))
                            <a href="{{ route('admin.recharges.create') }}?customer_id={{ $c->id }}" class="rd-btn" style="padding: 0.25rem 0.6rem; font-size: 0.75rem; background: rgba(16, 185, 129, 0.15); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.3);" title="Recharge Account">
                                Recharge
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
        {{ $customers->links() }}
    </div>
</div>
@elseif($hasSearch)
<div class="rd-card">
    <div class="rd-card-body" style="text-align: center; padding: 3.5rem 1rem;">
        <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--bg-hover); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem; color: var(--text-dim);">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
        </div>
        <h3 style="font-size: 1.15rem; font-weight: 600; color: var(--text-main); margin-bottom: 0.5rem;">No Customers Found</h3>
        <p style="color: var(--text-dim); font-size: 0.88rem; max-width: 480px; margin: 0 auto 1.25rem;">
            No customer accounts matched your query <strong>"{{ request('search') }}"</strong>. Please verify the spelling or check active area and package filters.
        </p>
        <a href="{{ route('admin.customers.search') }}" class="rd-btn rd-btn-outline" style="display: inline-flex;">
            Clear Search Filter
        </a>
    </div>
</div>
@else
<div class="rd-card">
    <div class="rd-card-body" style="text-align: center; padding: 3.5rem 1rem;">
        <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(6, 182, 212, 0.1); border: 1px solid rgba(6, 182, 212, 0.25); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem; color: var(--cyan-fiber);">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
        </div>
        <h3 style="font-size: 1.15rem; font-weight: 600; color: var(--text-main); margin-bottom: 0.5rem;">Global Customer Search</h3>
        <p style="color: var(--text-dim); font-size: 0.88rem; max-width: 480px; margin: 0 auto;">
            Enter a Customer ID, Full Name, Contact Number, PPPoE Username, or MAC Address in the search box above to instantly find customer profiles.
        </p>
    </div>
</div>
@endif

@endsection
