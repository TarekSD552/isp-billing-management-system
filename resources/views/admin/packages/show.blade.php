@extends('layouts.app')

@section('title', 'Package: ' . $package->name)

@section('content')
<!-- Page Header -->
<div class="pkg-header-banner" style="margin-bottom: 1.5rem;">
    <div>
        <nav class="breadcrumb-nav" style="margin-bottom: 0.4rem;">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <span class="breadcrumb-separator">/</span>
            <a href="{{ route('admin.packages.index') }}">Bandwidth Packages</a>
            <span class="breadcrumb-separator">/</span>
            <span style="color: var(--text-main); font-weight: 600;">{{ $package->name }}</span>
        </nav>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <h1 class="page-title" style="margin: 0; font-size: 1.6rem; letter-spacing: -0.02em;">{{ $package->name }}</h1>
            @if($package->is_active)
                <span class="rd-badge badge-success" style="font-size: 0.78rem;">
                    <span class="pulse-dot"></span>Active Plan
                </span>
            @else
                <span class="rd-badge badge-neutral" style="font-size: 0.78rem;">Disabled Plan</span>
            @endif
        </div>
        <p class="page-desc" style="margin: 0.25rem 0 0 0;">
            {{ $package->description ?: 'High-speed broadband optical tier with dedicated SLA.' }}
        </p>
    </div>

    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
        <a href="{{ route('admin.packages.edit', $package) }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
            </svg>
            <span>Edit Plan</span>
        </a>
        <a href="{{ route('admin.packages.index') }}" class="rd-btn rd-btn-outline">
            &larr; Back to Packages
        </a>
    </div>
</div>

<!-- Plan Technical KPI Tiles -->
<div class="pkg-stats-strip" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 1.75rem;">
    <!-- Download Speed -->
    <div class="pkg-stat-card">
        <div class="pkg-stat-icon" style="background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
            </svg>
        </div>
        <div>
            <div class="pkg-stat-label">Download Speed</div>
            <div class="pkg-stat-value" style="color: var(--cyan-fiber);">
                {{ $package->speed_mbps }} <span style="font-size: 0.8rem; color: var(--text-dim);">Mbps</span>
            </div>
        </div>
    </div>

    <!-- Upload Speed -->
    <div class="pkg-stat-card">
        <div class="pkg-stat-icon" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
            </svg>
        </div>
        <div>
            <div class="pkg-stat-label">Upload Speed</div>
            <div class="pkg-stat-value" style="color: var(--success);">
                {{ $package->upload_speed_mbps ?? $package->speed_mbps }} <span style="font-size: 0.8rem; color: var(--text-dim);">Mbps</span>
            </div>
        </div>
    </div>

    <!-- Monthly Tariff -->
    <div class="pkg-stat-card">
        <div class="pkg-stat-icon" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div>
            <div class="pkg-stat-label">Monthly Tariff</div>
            <div class="pkg-stat-value">
                {{ setting('currency_symbol', '৳') }}{{ number_format($package->price, 2) }}
            </div>
        </div>
    </div>

    <!-- Active Customers -->
    <div class="pkg-stat-card">
        <div class="pkg-stat-icon" style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>
        <div>
            <div class="pkg-stat-label">Assigned Customers</div>
            <div class="pkg-stat-value" style="color: var(--warning);">
                {{ $package->customers_count }} <span style="font-size: 0.8rem; color: var(--text-dim);">Users</span>
            </div>
        </div>
    </div>
</div>

<!-- Technical Details & Router Profile Mapping -->
<div class="rd-card" style="margin-bottom: 2rem;">
    <div class="rd-card-header">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
            </svg>
            <span>Network & Provisioning Configuration</span>
        </div>
    </div>
    <div class="rd-card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem;">
            <div>
                <span class="reg-meta-label">MikroTik Profile Target</span>
                <div style="margin-top: 0.35rem; display: flex; align-items: center; gap: 0.5rem;">
                    <span style="font-family: var(--font-mono); font-weight: 700; font-size: 1rem; color: var(--primary-light);">
                        {{ $package->mikrotik_profile ?: 'None (default)' }}
                    </span>
                    @if($package->mikrotik_profile)
                        <span class="rd-badge badge-info" style="font-size: 0.72rem;">Mapped</span>
                    @else
                        <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">Unmapped</span>
                    @endif
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem;">
                    Applied to PPPoE secret profile upon customer assignment or request approval.
                </div>
            </div>

            <div>
                <span class="reg-meta-label">Billing Cycle Policy</span>
                <div style="margin-top: 0.35rem; font-size: 0.95rem; font-weight: 600; color: var(--text-main);">
                    {{ ucfirst($package->billing_type) }} ({{ $package->validity_days }} Days Validity)
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem;">
                    Renews automatically on monthly billing schedule or individual cycle date.
                </div>
            </div>

            <div>
                <span class="reg-meta-label">Pending Change Requests</span>
                <div style="margin-top: 0.35rem;">
                    @if($pendingRequestsCount > 0)
                        <a href="{{ route('admin.package-requests.index', ['status' => 'pending']) }}" class="rd-badge badge-warning" style="text-decoration: none; font-size: 0.85rem;">
                            {{ $pendingRequestsCount }} Pending Request(s)
                        </a>
                    @else
                        <span class="rd-badge badge-neutral" style="font-size: 0.85rem;">0 Pending</span>
                    @endif
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem;">
                    Customers requesting switch to this plan.
                </div>
            </div>

            <div>
                <span class="reg-meta-label">Core Router Availability</span>
                <div style="margin-top: 0.35rem; font-size: 0.95rem; font-weight: 600; color: var(--text-main);">
                    @if($onlineRoutersCount > 0)
                        <span class="rd-badge badge-success"><span class="pulse-dot"></span>{{ $onlineRoutersCount }} Router(s) Online</span>
                    @else
                        <span class="rd-badge badge-neutral">No Routers Online</span>
                    @endif
                </div>
                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.25rem;">
                    Live RouterOS API connection readiness.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Customers Roster Table -->
<div class="rd-card">
    <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <span>Assigned Customers ({{ $package->customers_count }})</span>
        </div>
        <div>
            <a href="{{ route('admin.customers.create') }}" class="rd-btn rd-btn-sm rd-btn-outline">
                + Add Customer
            </a>
        </div>
    </div>

    <div class="rd-card-body" style="padding: 0;">
        @if($customers->isEmpty())
            <div style="text-align: center; padding: 3.5rem 1.5rem; color: var(--text-muted);">
                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin-bottom: 0.75rem; opacity: 0.4;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <p style="margin: 0; font-size: 1rem; font-weight: 600;">No customers currently assigned to this plan.</p>
                <p style="margin: 0.35rem 0 0 0; font-size: 0.85rem; color: var(--text-dim);">New customers can be assigned to this tier during registration or package upgrade.</p>
            </div>
        @else
            <div class="rd-table-responsive">
                <table class="rd-table">
                    <thead>
                        <tr>
                            <th>Customer ID</th>
                            <th>Name & Contact</th>
                            <th>Zone / Area</th>
                            <th>PPPoE Login</th>
                            <th>Custom Monthly Bill</th>
                            <th>Due Balance</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customers as $cust)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $cust) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); text-decoration: none;">
                                    {{ $cust->customer_code }}
                                </a>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--text-main);">{{ $cust->full_name }}</div>
                                <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $cust->phone }}</div>
                            </td>
                            <td>
                                <span class="rd-badge badge-neutral" style="font-size: 0.75rem;">
                                    {{ $cust->area->name ?? 'Standard Area' }}
                                </span>
                            </td>
                            <td style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--text-main);">
                                {{ $cust->pppoe_username }}
                            </td>
                            <td style="font-family: var(--font-mono); font-size: 0.9rem; font-weight: 600;">
                                {{ setting('currency_symbol', '৳') }}{{ number_format($cust->effective_monthly_bill, 2) }}
                            </td>
                            <td style="font-family: var(--font-mono); font-size: 0.9rem; font-weight: 700; color: {{ $cust->balance > 0 ? 'var(--danger)' : 'var(--success)' }};">
                                {{ setting('currency_symbol', '৳') }}{{ number_format($cust->balance, 2) }}
                            </td>
                            <td>
                                @if($cust->status === 'active')
                                    <span class="rd-badge badge-success"><span class="pulse-dot"></span>Active</span>
                                @elseif($cust->status === 'suspended')
                                    <span class="rd-badge badge-danger">Suspended</span>
                                @elseif($cust->status === 'expired')
                                    <span class="rd-badge badge-warning">Expired</span>
                                @else
                                    <span class="rd-badge badge-neutral">{{ ucfirst($cust->status) }}</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('admin.customers.show', $cust) }}" class="rd-btn rd-btn-sm rd-btn-outline" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                                    View Profile
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding: 1.25rem;">
                {{ $customers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
