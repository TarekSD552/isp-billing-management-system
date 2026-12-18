@extends('layouts.app')

@section('title', __('navigation.bulk_date_extend'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.bulk_date_extend') }}</h1>
            <p class="page-desc">Safely extend service validity dates for multiple customers with full authorization, validation, and audit trail.</p>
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

<form method="POST" action="{{ route('admin.customers.bulk-date-extend.process') }}" id="bulkDateForm">
    @csrf

    <!-- Action Toolbar Card -->
    <div class="rd-card" style="margin-bottom: 1.5rem; border: 1px solid rgba(16, 185, 129, 0.35);">
        <div class="rd-card-body" style="padding: 1.25rem;">
            <div style="display: grid; grid-template-columns: auto auto 1fr auto; gap: 1.25rem; align-items: end;">
                <div>
                    <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">
                        Extension Method <span style="color: var(--danger);">*</span>
                    </label>
                    <select name="extend_type" id="extendTypeSelect" class="rd-select" required style="font-weight: 600;">
                        <option value="add_days">Add Extra Days to Expiry</option>
                        <option value="fixed_date">Set Fixed Expiration Date</option>
                    </select>
                </div>

                <div id="addDaysBlock">
                    <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">
                        Days to Add <span style="color: var(--danger);">*</span>
                    </label>
                    <select name="days" id="daysInput" class="rd-select" style="min-width: 130px; font-weight: 600;">
                        <option value="1">+1 Day (Emergency Grace)</option>
                        <option value="2">+2 Days</option>
                        <option value="3">+3 Days</option>
                        <option value="5">+5 Days</option>
                        <option value="7" selected>+7 Days (1 Week)</option>
                        <option value="10">+10 Days</option>
                        <option value="15">+15 Days (Half Month)</option>
                        <option value="30">+30 Days (1 Month)</option>
                    </select>
                </div>

                <div id="fixedDateBlock" style="display: none;">
                    <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">
                        Target Date <span style="color: var(--danger);">*</span>
                    </label>
                    <input type="date" name="fixed_date" id="fixedDateInput" class="rd-input" min="{{ date('Y-m-d') }}">
                </div>

                <div>
                    <label class="rd-label" style="font-size: 0.8rem; font-weight: 600;">
                        Reason / Audit Note <span style="color: var(--danger);">*</span>
                    </label>
                    <input type="text" name="reason" class="rd-input" placeholder="e.g. Eid Holiday Grace Period, Network Downtime Relief" required>
                </div>

                <div>
                    <button type="submit" class="rd-btn rd-btn-primary" id="process-extend-btn" style="background: linear-gradient(135deg, #10b981, #059669); border-color: #059669;" onclick="return confirm('Are you sure you want to extend validity dates for all selected customers? This action will be audited.');">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        <span>Confirm Extension</span>
                    </button>
                </div>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; border-top: 1px solid var(--border-subtle); padding-top: 0.75rem;">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.85rem; color: var(--text-main);">
                    <input type="checkbox" name="reactivate" value="1" checked style="accent-color: var(--brand-accent); width: 16px; height: 16px;">
                    <span>Automatically restore <strong>Active</strong> status for customers whose accounts are currently Expired or Suspended.</span>
                </label>
                <div style="font-size: 0.78rem; color: var(--text-dim);">
                    Zero fake operations: Real database transaction with audit trail.
                </div>
            </div>
        </div>
    </div>

    <!-- Subscriber Filters -->
    <div class="rd-card" style="margin-bottom: 1.5rem;">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; justify-content: space-between;">
                <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; flex: 1;">
                    <div style="min-width: 220px; flex: 1;">
                        <label class="rd-label" style="font-size: 0.75rem;">Search Customer</label>
                        <input type="text" form="extendFilterForm" name="search" class="rd-input" placeholder="Code, Name, Mobile, PPPoE..." value="{{ request('search') }}">
                    </div>
                    <div style="min-width: 150px;">
                        <label class="rd-label" style="font-size: 0.75rem;">Area Zone</label>
                        <select form="extendFilterForm" name="area_id" class="rd-select">
                            <option value="">All Zones</option>
                            @foreach($areas as $area)
                                <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 150px;">
                        <label class="rd-label" style="font-size: 0.75rem;">Package</label>
                        <select form="extendFilterForm" name="package_id" class="rd-select">
                            <option value="">All Packages</option>
                            @foreach($packages as $pkg)
                                <option value="{{ $pkg->id }}" {{ request('package_id') == $pkg->id ? 'selected' : '' }}>{{ $pkg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 160px;">
                        <label class="rd-label" style="font-size: 0.75rem;">Expiry Status</label>
                        <select form="extendFilterForm" name="expiry_state" class="rd-select">
                            <option value="">All Customers</option>
                            <option value="expired" {{ request('expiry_state') === 'expired' ? 'selected' : '' }}>Already Expired</option>
                            <option value="expiring_7_days" {{ request('expiry_state') === 'expiring_7_days' ? 'selected' : '' }}>Expiring in 7 Days</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" form="extendFilterForm" class="rd-btn rd-btn-outline" style="white-space: nowrap;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Filter</span>
                        </button>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <button type="button" class="rd-btn rd-btn-outline" id="selectAllExtendBtn" style="font-size: 0.8rem;">Select All on Page</button>
                    <button type="button" class="rd-btn rd-btn-outline" id="clearSelectExtendBtn" style="font-size: 0.8rem; color: var(--text-dim);">Clear</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Subscriber List -->
    <div class="rd-card">
        <div class="table-responsive">
            <table class="rd-table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" id="masterExtendCheckbox" style="cursor: pointer;">
                        </th>
                        <th>Customer Code</th>
                        <th>Customer Name</th>
                        <th>Mobile</th>
                        <th>Coverage Area</th>
                        <th>PPPoE Account</th>
                        <th>Current Expiry Date</th>
                        <th>Status</th>
                        <th>Due Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $c)
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" name="customer_ids[]" value="{{ $c->id }}" class="extend-checkbox" style="cursor: pointer;">
                        </td>
                        <td>
                            <a href="{{ route('admin.customers.show', $c) }}" style="font-family: monospace; font-weight: 700; color: var(--brand-accent); text-decoration: none;">
                                {{ $c->customer_code }}
                            </a>
                        </td>
                        <td style="font-weight: 600; color: var(--text-main);">{{ $c->full_name }}</td>
                        <td>{{ $c->phone }}</td>
                        <td>
                            <span class="rd-badge badge-secondary" style="font-size: 0.72rem;">{{ $c->area?->name ?? 'Unassigned' }}</span>
                        </td>
                        <td>
                            <span style="font-family: monospace; font-size: 0.82rem; color: var(--cyan-fiber);">
                                {{ $c->pppoe_username ?: '—' }}
                            </span>
                        </td>
                        <td>
                            @if($c->expiry_date)
                                <div style="font-size: 0.82rem; font-weight: 600; color: {{ $c->expiry_date->isPast() ? 'var(--danger)' : 'var(--text-main)' }};">
                                    {{ $c->expiry_date->format('d M, Y') }}
                                </div>
                                <div style="font-size: 0.7rem; color: {{ $c->expiry_date->isPast() ? 'var(--danger)' : 'var(--text-dim)' }};">
                                    {{ $c->expiry_date->isPast() ? 'Expired '.$c->expiry_date->diffForHumans() : $c->expiry_date->diffForHumans() }}
                                </div>
                            @else
                                <span style="color: var(--text-dim); font-size: 0.8rem;">Not Set</span>
                            @endif
                        </td>
                        <td>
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
                            <span style="font-weight: 700; color: {{ $c->balance > 0 ? 'var(--danger)' : 'var(--success)' }};">
                                ৳{{ number_format($c->balance, 2) }}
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
<form method="GET" action="{{ route('admin.customers.bulk-date-extend') }}" id="extendFilterForm"></form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var master = document.getElementById('masterExtendCheckbox');
        var checkboxes = document.querySelectorAll('.extend-checkbox');
        var selectAllBtn = document.getElementById('selectAllExtendBtn');
        var clearBtn = document.getElementById('clearSelectExtendBtn');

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

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                checkboxes.forEach(function (cb) { cb.checked = false; });
                if (master) master.checked = false;
            });
        }

        var extendType = document.getElementById('extendTypeSelect');
        var addDaysBlock = document.getElementById('addDaysBlock');
        var fixedDateBlock = document.getElementById('fixedDateBlock');
        var daysInput = document.getElementById('daysInput');
        var fixedDateInput = document.getElementById('fixedDateInput');

        if (extendType) {
            extendType.addEventListener('change', function () {
                if (this.value === 'fixed_date') {
                    addDaysBlock.style.display = 'none';
                    fixedDateBlock.style.display = 'block';
                    fixedDateInput.required = true;
                    daysInput.required = false;
                } else {
                    addDaysBlock.style.display = 'block';
                    fixedDateBlock.style.display = 'none';
                    fixedDateInput.required = false;
                    daysInput.required = true;
                }
            });
        }
    });
</script>
@endpush
@endsection
