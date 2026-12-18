@extends('layouts.app')

@section('title', 'Coverage Area: ' . $area->name)

@section('content')
<!-- Page Header -->
<div class="pkg-header-banner" style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
    <div>
        <nav class="breadcrumb-nav" style="margin-bottom: 0.4rem; font-size: 0.85rem; color: var(--text-dim);">
            <a href="{{ route('admin.dashboard') }}" style="color: var(--text-muted); text-decoration: none;">Dashboard</a>
            <span class="breadcrumb-separator" style="margin: 0 0.4rem;">/</span>
            <a href="{{ route('admin.areas.index') }}" style="color: var(--text-muted); text-decoration: none;">Coverage Areas</a>
            <span class="breadcrumb-separator" style="margin: 0 0.4rem;">/</span>
            <span style="color: var(--text-main); font-weight: 600;">{{ $area->name }}</span>
        </nav>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <h1 class="page-title" style="margin: 0; font-size: 1.6rem; letter-spacing: -0.02em;">{{ $area->name }}</h1>
            <span class="rd-badge" style="background: rgba(14, 165, 233, 0.15); color: var(--primary-light); font-family: var(--font-mono); font-weight: 700; border: 1px solid rgba(14, 165, 233, 0.3);">
                {{ $area->code }}
            </span>
            @if($area->status === 'active')
                <span class="rd-badge badge-success" style="font-size: 0.78rem;">
                    <span class="pulse-dot"></span>Active Zone
                </span>
            @else
                <span class="rd-badge badge-neutral" style="font-size: 0.78rem;">Inactive Zone</span>
            @endif
        </div>
        <p class="page-desc" style="margin: 0.25rem 0 0 0;">
            {{ $area->description ?: 'Physical fiber distribution loop and subscriber concentration POP.' }}
        </p>
    </div>

    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
        <a href="{{ route('admin.areas.edit', $area) }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
            </svg>
            <span>Edit Area</span>
        </a>
        <a href="{{ route('admin.areas.index') }}" class="rd-btn rd-btn-outline">
            &larr; Back to Areas
        </a>
    </div>
</div>

<!-- Zone Technical KPI Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.75rem;">
    <!-- Total Customers -->
    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--primary-light);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            Total Customers
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ $area->customers_count }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            Registered in zone
        </div>
    </div>

    <!-- Active Subscribers -->
    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--success);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            Active Lines
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--success); margin-top: 0.25rem;">
            {{ $area->active_customers_count }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            Online & in-service
        </div>
    </div>

    <!-- Expired / Due -->
    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--warning);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            Expired / Overdue
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: {{ $area->expired_customers_count > 0 ? 'var(--warning)' : 'var(--text-main)' }}; margin-top: 0.25rem;">
            {{ $area->expired_customers_count }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            Requiring collection
        </div>
    </div>

    <!-- Core Routers -->
    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid #8b5cf6;">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            Gateways / Routers
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ $area->routers_count }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            Core MikroTik POPs
        </div>
    </div>

    <!-- OLT Optical Plants -->
    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--cyan-fiber);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            OLT Devices
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ $area->olts_count }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            Optical line terminals
        </div>
    </div>

    <!-- Assigned Field Technicians -->
    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid #ec4899;">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            Technicians
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ $area->technicians_count }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            Field operations staff
        </div>
    </div>
</div>

<!-- Main Content Grid -->
<div style="display: grid; grid-template-columns: 1fr 340px; gap: 1.5rem; align-items: start; margin-bottom: 2rem;">
    <!-- Left Column: Subscribers Roster Table -->
    <div>
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 0;">
                        Zone Customers Roster
                    </h3>
                    <p style="font-size: 0.78rem; color: var(--text-dim); margin: 0.2rem 0 0 0;">
                        Customers currently mapped to this geographical zone
                    </p>
                </div>
                <span class="rd-badge badge-neutral" style="font-family: var(--font-mono);">
                    {{ $subscribers->total() }} Listed
                </span>
            </div>

            <!-- Filter Controls -->
            <div style="padding: 0.85rem 1.25rem; border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.1);">
                <form action="{{ route('admin.areas.show', $area) }}" method="GET" style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
                    <div style="flex: 1; min-width: 180px;">
                        <input type="text" name="subscriber_search" class="rd-input" placeholder="Search by name, code, phone, PPPoE..." value="{{ request('subscriber_search') }}" style="font-size: 0.85rem; padding: 0.45rem 0.75rem;">
                    </div>
                    <div style="width: 140px;">
                        <select name="subscriber_status" class="rd-select" style="font-size: 0.85rem; padding: 0.45rem 0.75rem;">
                            <option value="">All Statuses</option>
                            <option value="active" {{ request('subscriber_status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="expired" {{ request('subscriber_status') === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="suspended" {{ request('subscriber_status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="inactive" {{ request('subscriber_status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm" style="padding: 0.45rem 0.85rem;">
                        Filter
                    </button>
                    @if(request('subscriber_search') || request('subscriber_status'))
                    <a href="{{ route('admin.areas.show', $area) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.45rem 0.75rem;">
                        Reset
                    </a>
                    @endif
                </form>
            </div>

            <div class="rd-table-responsive">
                <table class="rd-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>PPPoE Secret</th>
                            <th>Bandwidth Plan</th>
                            <th>Status</th>
                            <th>Monthly Bill</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscribers as $customer)
                        <tr>
                            <td>
                                <div style="font-weight: 700; color: var(--text-main); font-size: 0.9rem;">
                                    <a href="{{ route('admin.customers.show', $customer) }}" style="color: var(--text-main); text-decoration: none;">
                                        {{ $customer->full_name ?: ($customer->name ?: 'Customer #' . $customer->id) }}
                                    </a>
                                </div>
                                <div style="font-family: var(--font-mono); font-size: 0.75rem; color: var(--text-dim);">
                                    {{ $customer->customer_code }} &bull; {{ $customer->phone }}
                                </div>
                            </td>
                            <td>
                                <span style="font-family: var(--font-mono); font-weight: 600; color: var(--cyan-fiber); font-size: 0.85rem;">
                                    {{ $customer->pppoe_username }}
                                </span>
                            </td>
                            <td>
                                @if($customer->package)
                                <a href="{{ route('admin.packages.show', $customer->package) }}" style="color: var(--primary-light); text-decoration: none; font-weight: 600; font-size: 0.85rem;">
                                    {{ $customer->package->name }}
                                </a>
                                @else
                                <span style="color: var(--text-dim); font-size: 0.85rem;">Custom</span>
                                @endif
                            </td>
                            <td>
                                @if($customer->status === 'active')
                                    <span class="rd-badge badge-success"><span class="pulse-dot"></span>Active</span>
                                @elseif($customer->status === 'expired')
                                    <span class="rd-badge badge-warning">Expired</span>
                                @elseif($customer->status === 'suspended')
                                    <span class="rd-badge badge-danger">Suspended</span>
                                @else
                                    <span class="rd-badge badge-neutral">Inactive</span>
                                @endif
                            </td>
                            <td style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); font-size: 0.88rem;">
                                ৳{{ number_format($customer->monthly_bill, 2) }}
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.75rem;">
                                    View
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6">
                                <div class="rd-empty-state" style="padding: 2.5rem 1rem;">
                                    <div class="empty-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </div>
                                    @if(request('subscriber_search') || request('subscriber_status'))
                                        <div class="empty-title">No Matching Customers Found</div>
                                        <p class="empty-desc">No customers in {{ $area->name }} match your search or filter criteria.</p>
                                    @else
                                        <div class="empty-title">No Customers In This Area</div>
                                        <p class="empty-desc">There are no customers currently assigned to coverage area {{ $area->name }}.</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($subscribers->hasPages())
            <div class="rd-card-footer">
                {{ $subscribers->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- Right Column: Infrastructure & Logistics -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Area Details & POP Logistics -->
        <div class="rd-card">
            <div class="rd-card-header">
                <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--text-main); margin: 0;">
                    Area & Hub Logistics
                </h4>
            </div>
            <div class="rd-card-body" style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.88rem;">
                <div>
                    <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); display: block;">Zone Code</span>
                    <span style="font-family: var(--font-mono); font-weight: 700; color: var(--primary-light);">{{ $area->code }}</span>
                </div>
                <div>
                    <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); display: block;">Parent Distribution Hub</span>
                    @if($area->parent)
                        <a href="{{ route('admin.areas.show', $area->parent) }}" style="color: var(--primary-light); text-decoration: none; font-weight: 600;">
                            {{ $area->parent->name }} ({{ $area->parent->code }})
                        </a>
                    @else
                        <span style="color: var(--text-muted);">None (Primary Regional POP)</span>
                    @endif
                </div>
                <div>
                    <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); display: block;">Created At</span>
                    <span style="color: var(--text-main);">{{ $area->created_at ? $area->created_at->format('M d, Y') : 'N/A' }}</span>
                </div>
                @if($area->description)
                <div>
                    <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); display: block;">Coverage Notes</span>
                    <span style="color: var(--text-muted); font-size: 0.82rem; line-height: 1.4;">{{ $area->description }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Sub-Zones (Children) -->
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--text-main); margin: 0;">
                    Sub-Zones / Sub-POPs
                </h4>
                <span class="rd-badge badge-neutral" style="font-family: var(--font-mono);">
                    {{ $area->children->count() }}
                </span>
            </div>
            <div class="rd-card-body" style="padding: 0;">
                @forelse($area->children as $child)
                <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <a href="{{ route('admin.areas.show', $child) }}" style="font-weight: 600; color: var(--text-main); text-decoration: none; font-size: 0.88rem;">
                            {{ $child->name }}
                        </a>
                        <div style="font-family: var(--font-mono); font-size: 0.72rem; color: var(--text-dim);">
                            {{ $child->code }}
                        </div>
                    </div>
                    <span class="rd-badge badge-neutral" style="font-size: 0.75rem;">
                        {{ $child->customers_count }} Subs
                    </span>
                </div>
                @empty
                <div style="padding: 1.25rem; text-align: center; color: var(--text-dim); font-size: 0.82rem;">
                    No child sub-areas configured under this hub.
                </div>
                @endforelse
            </div>
        </div>

        <!-- Assigned Network Hardware (Routers & OLTs) -->
        <div class="rd-card">
            <div class="rd-card-header">
                <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--text-main); margin: 0;">
                    Network Infrastructure
                </h4>
            </div>
            <div class="rd-card-body" style="padding: 0;">
                <!-- Routers -->
                <div style="padding: 0.5rem 1.25rem; background: rgba(0,0,0,0.15); font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim);">
                    MikroTik Gateways ({{ $area->routers->count() }})
                </div>
                @forelse($area->routers as $router)
                <div style="padding: 0.65rem 1.25rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">
                            {{ $router->name }}
                        </div>
                        <div style="font-family: var(--font-mono); font-size: 0.72rem; color: var(--text-dim);">
                            {{ $router->ip_address }} &bull; {{ $router->model ?: 'RouterOS' }}
                        </div>
                    </div>
                    <span class="rd-badge {{ $router->status === 'online' ? 'badge-success' : 'badge-neutral' }}" style="font-size: 0.72rem;">
                        {{ ucfirst($router->status ?? 'unknown') }}
                    </span>
                </div>
                @empty
                <div style="padding: 0.75rem 1.25rem; font-size: 0.8rem; color: var(--text-dim);">
                    No core routers mapped directly to this zone.
                </div>
                @endforelse

                <!-- OLTs -->
                <div style="padding: 0.5rem 1.25rem; background: rgba(0,0,0,0.15); font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); margin-top: 0.5rem;">
                    Optical Line Terminals ({{ $area->olts->count() }})
                </div>
                @forelse($area->olts as $olt)
                <div style="padding: 0.65rem 1.25rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">
                            {{ $olt->name }}
                        </div>
                        <div style="font-family: var(--font-mono); font-size: 0.72rem; color: var(--text-dim);">
                            {{ $olt->ip_address }} &bull; {{ $olt->pon_ports }} PON Ports
                        </div>
                    </div>
                    <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">
                        {{ strtoupper($olt->type ?? 'GPON') }}
                    </span>
                </div>
                @empty
                <div style="padding: 0.75rem 1.25rem; font-size: 0.8rem; color: var(--text-dim);">
                    No OLT devices mapped directly to this zone.
                </div>
                @endforelse
            </div>
        </div>

        <!-- Field Technicians -->
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--text-main); margin: 0;">
                    Assigned Technicians
                </h4>
                <span class="rd-badge badge-neutral" style="font-family: var(--font-mono);">
                    {{ $area->technicians->count() }}
                </span>
            </div>
            <div class="rd-card-body" style="padding: 0;">
                @forelse($area->technicians as $tech)
                <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">
                            {{ $tech->user->name ?? 'Technician #' . $tech->id }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-dim);">
                            {{ $tech->user->phone ?? 'No phone' }}
                        </div>
                    </div>
                    <span class="rd-badge {{ $tech->status === 'active' ? 'badge-success' : 'badge-neutral' }}" style="font-size: 0.72rem;">
                        {{ ucfirst($tech->status ?? 'active') }}
                    </span>
                </div>
                @empty
                <div style="padding: 1.25rem; text-align: center; color: var(--text-dim); font-size: 0.82rem;">
                    No field technicians assigned to this zone.
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
