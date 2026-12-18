@extends('layouts.app')

@section('title', __('navigation.expired_extended_customers'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.expired_extended_customers') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Monitoring customers with expired validity, upcoming disconnects, and temporary grace extensions</p>
            </div>
        </div>
        <div class="fin-header-actions">
            @if(auth()->user()?->hasPermission('customers.edit'))
            <a href="{{ route('admin.customers.bulk-date-extend') }}" class="rd-btn rd-btn-outline" id="bulk-extend-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Bulk Date Extend</span>
            </a>
            @endif
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.expired-extended') }}" class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-4 col-12">
                    <label class="form-label small text-muted mb-1">Filter Scope</label>
                    <select name="filter" class="form-select form-select-sm">
                        <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Expired &amp; Expiring Soon</option>
                        <option value="expired" {{ $filter === 'expired' ? 'selected' : '' }}>Already Expired</option>
                        <option value="extended" {{ $filter === 'extended' ? 'selected' : '' }}>Extended Grace Validity</option>
                    </select>
                </div>
                <div class="col-lg-6 col-md-5 col-12">
                    <label class="form-label small text-muted mb-1">Search Customer Name, Phone, PPPoE User</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by name, customer code, phone, PPPoE username..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-3 col-md-3 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-expiry-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('admin.reports.expired-extended') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #ef4444; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-danger">Total Overdue / Expired Customers</span>
                    <span class="badge" style="background:rgba(239,68,68,0.12); color:#ef4444;">Expired</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-danger fw-bold" style="font-size:1.55rem;">{{ $expiredCount }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Requiring recharge or service suspension</span>
            </div>
        </div>
        <div class="col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #f59e0b; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-warning">Expiring Within 3 Days</span>
                    <span class="badge" style="background:rgba(245,158,11,0.12); color:#f59e0b;">Expiring Soon</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-warning fw-bold" style="font-size:1.55rem;">{{ $expiringIn3Days }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Expiration warning SMS alerts recommended</span>
            </div>
        </div>
    </div>

    {{-- Customers Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">
                Expired &amp; Extended Validity Subscribers
                <span class="badge bg-secondary ms-2">{{ $customers->total() }} Customers</span>
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:120px;">Client ID</th>
                        <th style="min-width:180px;">Customer Name</th>
                        <th style="min-width:130px;">PPPoE Login</th>
                        <th style="min-width:130px;">Package</th>
                        <th style="min-width:140px;">Expiry Date</th>
                        <th style="min-width:100px;">Status</th>
                        <th style="min-width:200px;">Validity Note / Extension</th>
                        <th style="min-width:100px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $c)
                    @php
                        $isPast = $c->expiry_date && Carbon\Carbon::parse($c->expiry_date)->isPast();
                        $daysDiff = $c->expiry_date ? Carbon\Carbon::parse($c->expiry_date)->diffInDays(today(), false) : 0;
                    @endphp
                    <tr>
                        <td class="font-mono small fw-semibold text-primary">
                            <a href="{{ route('admin.customers.show', $c) }}" class="text-decoration-none">
                                {{ $c->customer_code }}
                            </a>
                        </td>
                        <td>
                            <div class="fw-semibold small text-main">{{ $c->full_name }}</div>
                            <div class="text-muted font-mono" style="font-size:0.72rem;">{{ $c->phone }}</div>
                        </td>
                        <td class="font-mono small text-muted">{{ $c->pppoe_username ?: '—' }}</td>
                        <td class="small">{{ $c->package?->name ?? 'Standard' }}</td>
                        <td class="font-mono small {{ $isPast ? 'text-danger fw-bold' : 'text-main' }}">
                            {{ $c->expiry_date ? Carbon\Carbon::parse($c->expiry_date)->format('Y-m-d') : 'Not Set' }}
                            @if($isPast)
                                <span class="badge bg-danger ms-1" style="font-size:0.68rem;">{{ abs($daysDiff) }}d Overdue</span>
                            @elseif($c->expiry_date)
                                <span class="badge bg-warning text-dark ms-1" style="font-size:0.68rem;">In {{ $daysDiff }}d</span>
                            @endif
                        </td>
                        <td>
                            @if($c->status === 'expired')
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Expired</span>
                            @elseif($c->status === 'active')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Active</span>
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($c->status) }}</span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            <div class="text-truncate" style="max-width:250px;" title="{{ $c->notes }}">
                                {{ $c->notes ?: 'Standard billing validity' }}
                            </div>
                        </td>
                        <td class="text-center">
                            @if(auth()->user()?->hasPermission('recharge.create') || auth()->user()?->hasPermission('billing.view'))
                            <a href="{{ route('admin.recharges.create', ['customer_id' => $c->id]) }}" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" title="Recharge Account">
                                Recharge
                            </a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>No expired or extended customers found matching the criteria.</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($customers->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $customers->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
