@extends('layouts.app')

@section('title', __('navigation.billing_cycle_change'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.billing_cycle_change') }}</h1>
            <p class="page-desc">Safely adjust monthly invoice generation day (1–28) for customers without altering historical bills.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.customers.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back to Customers</span>
        </a>
    </div>
</div>

<form method="POST" action="{{ route('admin.customers.billing-cycle-change.update') }}" id="billingCycleForm">
    @csrf

    <!-- Action Toolbar Card -->
    <div class="rd-card" style="margin-bottom: 1.5rem; border: 1px solid rgba(99, 102, 241, 0.35);">
        <div class="rd-card-body" style="padding: 1.25rem;">
            <div style="display: flex; flex-wrap: wrap; gap: 1.25rem; align-items: flex-end; justify-content: space-between;">
                <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; flex: 1; min-width: 280px;">
                    <div style="min-width: 180px;">
                        <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">
                            New Billing Cycle Day <span style="color: var(--danger);">*</span>
                        </label>
                        <select name="billing_cycle_day" class="rd-select" required style="font-weight: 600;">
                            <option value="">Select Day (1 - 28)</option>
                            @for($d = 1; $d <= 28; $d++)
                                <option value="{{ $d }}">{{ $d }}{{ in_array($d, [1, 21, 31]) ? 'st' : (in_array($d, [2, 22]) ? 'nd' : (in_array($d, [3, 23]) ? 'rd' : 'th')) }} of Every Month</option>
                            @endfor
                        </select>
                    </div>

                    <div style="flex: 1; min-width: 220px;">
                        <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">Administrative Reason / Note</label>
                        <input type="text" name="notes" class="rd-input" placeholder="e.g. Customer requested bill alignment with salary date">
                    </div>
                </div>

                <div>
                    <button type="submit" class="rd-btn rd-btn-primary" id="apply-cycle-btn" onclick="return confirm('Are you sure you want to update the billing cycle day for all selected customers?');">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Apply Cycle Update</span>
                    </button>
                </div>
            </div>
            <div style="margin-top: 0.75rem; font-size: 0.78rem; color: var(--text-dim); display: flex; align-items: center; gap: 0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--primary);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Invoice Integrity Guaranteed: Changing a customer's billing cycle day updates future billing dates and does not modify previously paid or posted invoices.</span>
            </div>
        </div>
    </div>

    <!-- Subscriber Selection Filter Card -->
    <div class="rd-card" style="margin-bottom: 1.5rem;">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; justify-content: space-between;">
                <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; flex: 1;">
                    <div style="min-width: 240px; flex: 1;">
                        <label class="rd-label" style="font-size: 0.75rem;">Filter by Customer / Mobile</label>
                        <input type="text" form="filterForm" name="search" class="rd-input" placeholder="Search Code, Name, PPPoE..." value="{{ request('search') }}">
                    </div>
                    <div style="min-width: 160px;">
                        <label class="rd-label" style="font-size: 0.75rem;">Coverage Area</label>
                        <select form="filterForm" name="area_id" class="rd-select">
                            <option value="">All Zones</option>
                            @foreach($areas as $area)
                                <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 140px;">
                        <label class="rd-label" style="font-size: 0.75rem;">Current Cycle Day</label>
                        <select form="filterForm" name="cycle_day" class="rd-select">
                            <option value="">Any Day</option>
                            @for($d = 1; $d <= 28; $d++)
                                <option value="{{ $d }}" {{ request('cycle_day') == $d ? 'selected' : '' }}>Day {{ $d }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <button type="submit" form="filterForm" class="rd-btn rd-btn-outline" style="white-space: nowrap;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Filter</span>
                        </button>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <button type="button" class="rd-btn rd-btn-outline" id="selectAllBtn" style="font-size: 0.8rem;">Select All on Page</button>
                    <button type="button" class="rd-btn rd-btn-outline" id="deselectAllBtn" style="font-size: 0.8rem; color: var(--text-dim);">Clear</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Subscriber Table -->
    <div class="rd-card">
        <div class="table-responsive">
            <table class="rd-table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" id="masterCheckbox" style="cursor: pointer;">
                        </th>
                        <th>Customer ID</th>
                        <th>Name</th>
                        <th>Mobile</th>
                        <th>PPPoE User</th>
                        <th>Coverage Area</th>
                        <th>Package</th>
                        <th>Current Cycle Day</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $c)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" name="customer_ids[]" value="{{ $c->id }}" class="customer-checkbox" style="cursor: pointer;">
                        </td>
                        <td>
                            <a href="{{ route('admin.customers.show', $c) }}" style="font-family: monospace; font-weight: 700; color: var(--brand-accent); text-decoration: none;">
                                {{ $c->customer_code }}
                            </a>
                        </td>
                        <td style="font-weight: 600; color: var(--text-main);">{{ $c->full_name }}</td>
                        <td>{{ $c->phone }}</td>
                        <td>
                            <span style="font-family: monospace; font-size: 0.82rem; color: var(--cyan-fiber);">
                                {{ $c->pppoe_username ?: '—' }}
                            </span>
                        </td>
                        <td>
                            <span class="rd-badge badge-secondary" style="font-size: 0.72rem;">{{ $c->area?->name ?? 'Unassigned' }}</span>
                        </td>
                        <td>{{ $c->package?->name ?? 'Custom' }}</td>
                        <td>
                            <span class="rd-badge badge-primary" style="font-weight: 700;">
                                Day {{ $c->billing_cycle_day }} of Month
                            </span>
                        </td>
                        <td>
                            <span class="rd-badge {{ $c->status === 'active' ? 'badge-success' : ($c->status === 'expired' ? 'badge-warning' : 'badge-danger') }}">
                                {{ ucfirst($c->status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 3rem 1rem; color: var(--text-dim);">
                            No customers found matching the criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
            {{ $customers->links() }}
        </div>
    </div>
</form>

<!-- Separate GET Filter Form to avoid nesting -->
<form method="GET" action="{{ route('admin.customers.billing-cycle-change') }}" id="filterForm"></form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var master = document.getElementById('masterCheckbox');
        var checkboxes = document.querySelectorAll('.customer-checkbox');
        var selectAllBtn = document.getElementById('selectAllBtn');
        var deselectAllBtn = document.getElementById('deselectAllBtn');

        if (master) {
            master.addEventListener('change', function () {
                checkboxes.forEach(function (cb) { cb.checked = master.checked; });
            });
        }

        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function () {
                checkboxes.forEach(function (cb) { cb.checked = true; });
                if (master) master.checked = true;
            });
        }

        if (deselectAllBtn) {
            deselectAllBtn.addEventListener('click', function () {
                checkboxes.forEach(function (cb) { cb.checked = false; });
                if (master) master.checked = false;
            });
        }
    });
</script>
@endpush
@endsection
