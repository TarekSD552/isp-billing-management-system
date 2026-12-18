@extends('layouts.app')

@section('title', 'ISP Reports & Analytics')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">ISP Analytics & Reports</h1>
            <p class="rd-page-subtitle">Production-grade operational summaries, financial metrics, and data exports</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.reports.print', request()->all()) }}" target="_blank" class="rd-btn rd-btn-outline" id="print-report-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.75A2.25 2.25 0 0015 1.5H9a2.25 2.25 0 00-2.25 2.25v3.956" />
            </svg>
            <span>Print Layout</span>
        </a>
        @if(in_array($type, ['customers', 'billing', 'payments', 'finance', 'expiry', 'complaints', 'installations']))
        <a href="{{ route('admin.reports.export', request()->all()) }}" class="rd-btn rd-btn-primary" id="export-csv-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Export CSV / Excel</span>
        </a>
        @endif
    </div>
</div>

<!-- Report Navigation Tabs -->
<div class="card mb-4" style="border-radius: 12px; overflow: hidden;">
    <div style="display: flex; overflow-x: auto; background: var(--bg-card, #1e293b); padding: 8px 12px; gap: 8px; border-bottom: 1px solid var(--border-color, #334155);">
        @php
            $tabs = [
                'customers'     => 'Customers',
                'billing'       => 'Billing & Due',
                'payments'      => 'Payments',
                'finance'       => 'Finance & P&L',
                'network'       => 'Network',
                'packages'      => 'Packages',
                'areas'         => 'Areas',
                'expiry'        => 'Expiry / Suspend',
                'complaints'    => 'Complaints',
                'installations' => 'Installations',
                'inventory'     => 'Inventory',
                'olt'           => 'OLT / ONU',
            ];
        @endphp
        @foreach($tabs as $tabKey => $tabLabel)
            <a href="{{ route('admin.reports.index', ['type' => $tabKey]) }}"
               class="rd-btn rd-btn-sm {{ $type === $tabKey ? 'rd-btn-primary' : 'rd-btn-outline' }}"
               style="white-space:nowrap;">
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    @if(in_array($type, ['customers', 'billing', 'payments', 'finance', 'complaints', 'installations', 'expiry']))
    <!-- Date & Parameter Filters -->
    <div class="card-body report-filter-bar">
        <form action="{{ route('admin.reports.index') }}" method="GET" class="d-flex flex-wrap align-items-end gap-3">
            <input type="hidden" name="type" value="{{ $type }}">

            <div>
                <label class="form-label text-muted small mb-1">Date Preset</label>
                <div class="d-flex flex-wrap gap-1">
                    @foreach(['today' => 'Today', 'yesterday' => 'Yesterday', 'this_week' => 'This Week', 'this_month' => 'This Month', 'last_month' => 'Last Month', 'this_year' => 'This Year'] as $presetKey => $presetLabel)
                        <a href="{{ route('admin.reports.index', array_merge(request()->all(), ['type' => $type, 'preset' => $presetKey, 'start_date' => null, 'end_date' => null])) }}"
                           class="rd-btn rd-btn-sm {{ ($filters['preset'] ?? 'this_month') === $presetKey ? 'rd-btn-primary' : 'rd-btn-outline' }}"
                           style="white-space:nowrap;">
                            {{ $presetLabel }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div style="min-width: 150px;">
                <label class="form-label text-muted small mb-1">From Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] ?? ($data['range']['start_formatted'] ?? '') }}">
            </div>

            <div style="min-width: 150px;">
                <label class="form-label text-muted small mb-1">To Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] ?? ($data['range']['end_formatted'] ?? '') }}">
            </div>

            @if($type === 'customers')
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Area</label>
                    <select name="area_id" class="form-select form-select-sm">
                        <option value="">All Areas</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ ($filters['area_id'] ?? '') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Package</label>
                    <select name="package_id" class="form-select form-select-sm">
                        <option value="">All Packages</option>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ ($filters['package_id'] ?? '') == $pkg->id ? 'selected' : '' }}>{{ $pkg->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="min-width: 130px;">
                    <label class="form-label text-muted small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="expired" {{ ($filters['status'] ?? '') === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>
            @elseif($type === 'billing')
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="paid" {{ ($filters['status'] ?? '') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid" {{ ($filters['status'] ?? '') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="partial" {{ ($filters['status'] ?? '') === 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="overdue" {{ ($filters['status'] ?? '') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                    </select>
                </div>
            @elseif($type === 'payments')
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Method</label>
                    <select name="payment_method" class="form-select form-select-sm">
                        <option value="">All Methods</option>
                        <option value="bkash" {{ ($filters['payment_method'] ?? '') === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="nagad" {{ ($filters['payment_method'] ?? '') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="rocket" {{ ($filters['payment_method'] ?? '') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        <option value="bank" {{ ($filters['payment_method'] ?? '') === 'bank' ? 'selected' : '' }}>Bank</option>
                        <option value="cash" {{ ($filters['payment_method'] ?? '') === 'cash' ? 'selected' : '' }}>Cash</option>
                    </select>
                </div>
                <div style="min-width: 130px;">
                    <label class="form-label text-muted small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="approved" {{ ($filters['status'] ?? '') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
            @elseif($type === 'finance')
                <div style="min-width: 130px;">
                    <label class="form-label text-muted small mb-1">Type</label>
                    {{-- Use 'finance_type' to avoid collision with the tab 'type' param --}}
                    <select name="finance_type" class="form-select form-select-sm">
                        <option value="">Income & Expense</option>
                        <option value="income" {{ ($filters['finance_type'] ?? '') === 'income' ? 'selected' : '' }}>Income Only</option>
                        <option value="expense" {{ ($filters['finance_type'] ?? '') === 'expense' ? 'selected' : '' }}>Expense Only</option>
                    </select>
                </div>
            @elseif($type === 'expiry')
                <div style="min-width: 200px;">
                    <label class="form-label text-muted small mb-1">Expiry Window</label>
                    <select name="expiry_preset" class="form-select form-select-sm">
                        <option value="today"     {{ ($filters['expiry_preset'] ?? 'today') === 'today'      ? 'selected' : '' }}>Expired Today</option>
                        <option value="1day"      {{ ($filters['expiry_preset'] ?? '') === '1day'            ? 'selected' : '' }}>Expired ≤ 1 Day</option>
                        <option value="3days"     {{ ($filters['expiry_preset'] ?? '') === '3days'           ? 'selected' : '' }}>Expired ≤ 3 Days</option>
                        <option value="7days"     {{ ($filters['expiry_preset'] ?? '') === '7days'           ? 'selected' : '' }}>Expired ≤ 7 Days</option>
                        <option value="upcoming_3" {{ ($filters['expiry_preset'] ?? '') === 'upcoming_3'     ? 'selected' : '' }}>Expiring Next 3 Days</option>
                        <option value="upcoming_7" {{ ($filters['expiry_preset'] ?? '') === 'upcoming_7'     ? 'selected' : '' }}>Expiring Next 7 Days</option>
                        <option value="suspended" {{ ($filters['expiry_preset'] ?? '') === 'suspended'       ? 'selected' : '' }}>Suspended</option>
                    </select>
                </div>
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Area</label>
                    <select name="area_id" class="form-select form-select-sm">
                        <option value="">All Areas</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ ($filters['area_id'] ?? '') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Package</label>
                    <select name="package_id" class="form-select form-select-sm">
                        <option value="">All Packages</option>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ ($filters['package_id'] ?? '') == $pkg->id ? 'selected' : '' }}>{{ $pkg->name }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif($type === 'complaints')
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Technician</label>
                    <select name="technician_id" class="form-select form-select-sm">
                        <option value="">All Technicians</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}" {{ ($filters['technician_id'] ?? '') == $tech->id ? 'selected' : '' }}>{{ $tech->name }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif($type === 'installations')
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="pending"    {{ ($filters['status'] ?? '') === 'pending'    ? 'selected' : '' }}>Pending</option>
                        <option value="assigned"   {{ ($filters['status'] ?? '') === 'assigned'   ? 'selected' : '' }}>Assigned</option>
                        <option value="in_progress" {{ ($filters['status'] ?? '') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="completed"  {{ ($filters['status'] ?? '') === 'completed'  ? 'selected' : '' }}>Completed</option>
                        <option value="cancelled"  {{ ($filters['status'] ?? '') === 'cancelled'  ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div style="min-width: 140px;">
                    <label class="form-label text-muted small mb-1">Technician</label>
                    <select name="technician_id" class="form-select form-select-sm">
                        <option value="">All Technicians</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}" {{ ($filters['technician_id'] ?? '') == $tech->id ? 'selected' : '' }}>{{ $tech->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="d-flex gap-2">
                <button type="submit" class="rd-btn" style="padding:.4rem .85rem;font-size:.82rem;">Apply Filter</button>
                <a href="{{ route('admin.reports.index', ['type' => $type]) }}" class="rd-btn" style="padding:.4rem .85rem;font-size:.82rem;background:rgba(239,68,68,.08);color:#f87171;border:1px solid rgba(239,68,68,.25);">Reset</a>
            </div>
        </form>
    </div>
    @endif
</div>

<!-- REPORT TAB CONTENT -->

@if($type === 'customers')
    <!-- Customer Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Total Customers</span>
            <div class="stat-value">{{ number_format($data['metrics']['total']) }}</div>
            <div class="stat-footer text-muted">All registered clients</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Active Clients</span>
            <div class="stat-value text-success">{{ number_format($data['metrics']['active']) }}</div>
            <div class="stat-footer text-muted">Connected & billable</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Suspended</span>
            <div class="stat-value text-warning">{{ number_format($data['metrics']['suspended']) }}</div>
            <div class="stat-footer text-muted">Overdue or requested</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">New ({{ $data['range']['label'] }})</span>
            <div class="stat-value text-primary">+{{ number_format($data['metrics']['new_in_range']) }}</div>
            <div class="stat-footer text-muted">Growth in selected period</div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Top Areas by Customer Count</div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Area</th>
                                <th class="text-end">Customers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data['area_distribution'] as $area)
                                <tr>
                                    <td>{{ $area->name }}</td>
                                    <td class="text-end font-monospace">{{ $area->customers_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted p-3">No areas configured</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Top Packages by Customer Count</div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Package</th>
                                <th class="text-end">Customers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data['package_distribution'] as $pkg)
                                <tr>
                                    <td>{{ $pkg->name }}</td>
                                    <td class="text-end font-monospace">{{ $pkg->customers_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted p-3">No packages configured</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Filtered Customer Records</span>
            <span class="text-muted small">Showing {{ $data['customers']->firstItem() ?? 0 }} to {{ $data['customers']->lastItem() ?? 0 }} of {{ $data['customers']->total() }}</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Area</th>
                        <th>Package</th>
                        <th class="text-end">Rate</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['customers'] as $c)
                        <tr>
                            <td class="font-monospace"><a href="{{ route('admin.customers.show', $c) }}">{{ $c->customer_code }}</a></td>
                            <td>{{ $c->full_name }}</td>
                            <td>{{ $c->phone }}</td>
                            <td>{{ $c->area?->name ?? '—' }}</td>
                            <td>{{ $c->package?->name ?? '—' }}</td>
                            <td class="text-end">৳{{ number_format($c->effective_monthly_bill, 2) }}</td>
                            <td>
                                <span class="badge badge-{{ $c->status === 'active' ? 'success' : ($c->status === 'suspended' ? 'warning' : 'secondary') }}">
                                    {{ ucfirst($c->status) }}
                                </span>
                            </td>
                            <td>{{ $c->created_at->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted p-4">No customers found matching the filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['customers']->hasPages())
            <div class="card-footer">{{ $data['customers']->links() }}</div>
        @endif
    </div>

@elseif($type === 'billing')
    <!-- Billing Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Invoiced Payable</span>
            <div class="stat-value text-primary">৳{{ number_format($data['metrics']['total_payable'], 2) }}</div>
            <div class="stat-footer text-muted">{{ $data['metrics']['total_count'] }} bills generated</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Total Collected</span>
            <div class="stat-value text-success">৳{{ number_format($data['metrics']['total_collected'], 2) }}</div>
            <div class="stat-footer text-muted">{{ $data['metrics']['paid_count'] }} bills fully cleared</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Outstanding Due</span>
            <div class="stat-value text-danger">৳{{ number_format($data['metrics']['total_due'], 2) }}</div>
            <div class="stat-footer text-muted">{{ $data['metrics']['unpaid_count'] }} unpaid / {{ $data['metrics']['partial_count'] }} partial</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Overdue Invoices</span>
            <div class="stat-value text-warning">{{ number_format($data['metrics']['overdue_count']) }}</div>
            <div class="stat-footer text-muted">Past grace period</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Invoices ({{ $data['range']['label'] }})</span>
            <span class="text-muted small">Total: {{ $data['bills']->total() }}</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Bill #</th>
                        <th>Customer</th>
                        <th>Month</th>
                        <th class="text-end">Payable</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Due</th>
                        <th>Status</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['bills'] as $b)
                        <tr>
                            <td class="font-monospace"><a href="{{ route('admin.bills.show', $b) }}">{{ $b->bill_number }}</a></td>
                            <td>{{ $b->customer?->full_name }} ({{ $b->customer?->customer_code }})</td>
                            <td>{{ $b->billing_month }}</td>
                            <td class="text-end font-monospace">৳{{ number_format($b->payable_amount, 2) }}</td>
                            <td class="text-end font-monospace text-success">৳{{ number_format($b->paid_amount, 2) }}</td>
                            <td class="text-end font-monospace text-danger">৳{{ number_format($b->due_amount, 2) }}</td>
                            <td>
                                <span class="badge badge-{{ $b->status === 'paid' ? 'success' : ($b->status === 'partial' ? 'info' : ($b->status === 'overdue' ? 'danger' : 'warning')) }}">
                                    {{ ucfirst($b->status) }}
                                </span>
                            </td>
                            <td>{{ $b->due_date?->format('M d, Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted p-4">No billing records found for the period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['bills']->hasPages())
            <div class="card-footer">{{ $data['bills']->links() }}</div>
        @endif
    </div>

@elseif($type === 'payments')
    <!-- Payments Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Approved Collections</span>
            <div class="stat-value text-success">৳{{ number_format($data['metrics']['approved_amount'], 2) }}</div>
            <div class="stat-footer text-muted">Verified into revenue</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Pending Verification</span>
            <div class="stat-value text-warning">৳{{ number_format($data['metrics']['pending_amount'], 2) }}</div>
            <div class="stat-footer text-muted">Awaiting accounts approval</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Rejected Submissions</span>
            <div class="stat-value text-danger">৳{{ number_format($data['metrics']['rejected_amount'], 2) }}</div>
            <div class="stat-footer text-muted">Declined / invalid TxnID</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Total Submissions</span>
            <div class="stat-value">{{ number_format($data['metrics']['total_count']) }}</div>
            <div class="stat-footer text-muted">{{ $data['range']['label'] }}</div>
        </div>
    </div>

    <!-- Payment Channels Breakdown -->
    <div class="card mb-4">
        <div class="card-header">Payment Channel Share (Approved)</div>
        <div class="card-body">
            <div class="row g-3">
                @foreach($data['channel_stats'] as $channel => $stats)
                    <div class="col">
                        <div class="p-3 border rounded text-center" style="background: rgba(255,255,255,0.02);">
                            <div class="text-muted small text-uppercase">{{ $channel }}</div>
                            <div class="fw-bold mt-1">৳{{ number_format($stats['total'], 2) }}</div>
                            <div class="text-muted small">{{ $stats['count'] }} Txns</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Payment Transactions</span>
            <span class="text-muted small">Total: {{ $data['payments']->total() }}</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Receipt #</th>
                        <th>Customer</th>
                        <th>Method</th>
                        <th>Txn ID</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                        <th>Verified By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['payments'] as $p)
                        <tr>
                            <td class="font-monospace"><a href="{{ route('admin.payments.show', $p) }}">{{ $p->payment_number }}</a></td>
                            <td>{{ $p->customer?->full_name }} ({{ $p->customer?->customer_code }})</td>
                            <td><span class="badge badge-secondary text-uppercase">{{ $p->payment_method }}</span></td>
                            <td class="font-monospace small">{{ $p->transaction_id ?? '—' }}</td>
                            <td class="text-end font-monospace fw-bold">৳{{ number_format($p->amount, 2) }}</td>
                            <td>
                                <span class="badge badge-{{ $p->status === 'approved' ? 'success' : ($p->status === 'pending' ? 'warning' : 'danger') }}">
                                    {{ ucfirst($p->status) }}
                                </span>
                            </td>
                            <td>{{ $p->verifier?->name ?? '—' }}</td>
                            <td>{{ $p->payment_date?->format('M d, Y') ?? $p->created_at->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted p-4">No payment transactions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['payments']->hasPages())
            <div class="card-footer">{{ $data['payments']->links() }}</div>
        @endif
    </div>

@elseif($type === 'finance')
    <!-- Finance & P&L Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Operating Revenue</span>
            <div class="stat-value text-success">৳{{ number_format($data['metrics']['income'], 2) }}</div>
            <div class="stat-footer text-muted">{{ $data['range']['label'] }}</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Operating Expenses</span>
            <div class="stat-value text-danger">৳{{ number_format($data['metrics']['expense'], 2) }}</div>
            <div class="stat-footer text-muted">{{ $data['range']['label'] }}</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Net Profit / Loss</span>
            <div class="stat-value {{ $data['metrics']['net_profit'] >= 0 ? 'text-primary' : 'text-danger' }}">
                ৳{{ number_format($data['metrics']['net_profit'], 2) }}
            </div>
            <div class="stat-footer text-muted">Income minus expenses</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Financial Ledger Records</span>
            <span class="text-muted small">Total: {{ $data['transactions']->total() }}</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Txn #</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Customer / Source</th>
                        <th class="text-end">Amount</th>
                        <th>Method</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['transactions'] as $t)
                        <tr>
                            <td class="font-monospace">{{ $t->transaction_number }}</td>
                            <td>
                                <span class="badge badge-{{ $t->type === 'income' ? 'success' : 'danger' }}">
                                    {{ strtoupper($t->type) }}
                                </span>
                            </td>
                            <td>{{ $t->category?->name ?? 'General' }}</td>
                            <td>{{ $t->customer?->full_name ?? 'Internal Operation' }}</td>
                            <td class="text-end font-monospace fw-bold {{ $t->type === 'income' ? 'text-success' : 'text-danger' }}">
                                {{ $t->type === 'income' ? '+' : '-' }}৳{{ number_format($t->amount, 2) }}
                            </td>
                            <td><span class="badge badge-secondary text-uppercase">{{ $t->payment_method ?? 'CASH' }}</span></td>
                            <td>{{ $t->transaction_date?->format('M d, Y') ?? $t->created_at->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted p-4">No ledger transactions in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['transactions']->hasPages())
            <div class="card-footer">{{ $data['transactions']->links() }}</div>
        @endif
    </div>

@elseif($type === 'network')
    <!-- Network Infrastructure Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Managed MikroTik Routers</span>
            <div class="stat-value">{{ number_format($data['total_routers']) }}</div>
            <div class="stat-footer text-muted">Configured gateways</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Active Gateway Status</span>
            <div class="stat-value text-success">{{ number_format($data['active_routers']) }}</div>
            <div class="stat-footer text-muted">Configured active</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">MikroTik Router Network Inventory</div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Router Name</th>
                        <th>IP Address</th>
                        <th>API Port</th>
                        <th>Customers Assigned</th>
                        <th>Status</th>
                        <th>Last Sync</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['routers'] as $r)
                        <tr>
                            <td class="fw-bold"><a href="{{ route('admin.routers.show', $r) }}">{{ $r->name }}</a></td>
                            <td class="font-monospace">{{ $r->ip_address }}</td>
                            <td class="font-monospace">{{ $r->api_port }}</td>
                            <td class="font-monospace">{{ $r->customers_count }}</td>
                            <td>
                                <span class="badge badge-{{ $r->status === 'active' ? 'success' : 'danger' }}">
                                    {{ ucfirst($r->status) }}
                                </span>
                            </td>
                            <td>{{ $r->last_synced_at?->diffForHumans() ?? 'Never' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted p-4">No MikroTik routers configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($type === 'packages')
    <!-- Package Performance Report -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Bandwidth Package Portfolio</span>
            <span class="text-muted small">Total: {{ $data['total_packages'] }}</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Package Name</th>
                        <th>Speed</th>
                        <th class="text-end">Monthly Price</th>
                        <th class="text-center">Active Clients</th>
                        <th class="text-center">Total Assigned</th>
                        <th class="text-end">Est. Monthly Revenue</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['packages'] as $p)
                        <tr>
                            <td class="fw-bold">{{ $p->name }}</td>
                            <td>{{ $p->speed }}</td>
                            <td class="text-end font-monospace">৳{{ number_format($p->price, 2) }}</td>
                            <td class="text-center font-monospace text-success">{{ $p->active_customers_count }}</td>
                            <td class="text-center font-monospace">{{ $p->customers_count }}</td>
                            <td class="text-end font-monospace fw-bold text-primary">৳{{ number_format($p->estimated_monthly_revenue, 2) }}</td>
                            <td>
                                <span class="badge badge-{{ $p->status === 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($p->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted p-4">No packages defined.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($type === 'areas')
    <!-- Areas Demographics Report -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Geographic Distribution & Coverage</span>
            <span class="text-muted small">Total: {{ $data['total_areas'] }}</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Area Name</th>
                        <th class="text-center">Total Customers</th>
                        <th class="text-center">Active</th>
                        <th class="text-center">Suspended</th>
                        <th class="text-center">Expired</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['areas'] as $a)
                        <tr>
                            <td class="fw-bold">{{ $a->name }}</td>
                            <td class="text-center font-monospace">{{ $a->customers_count }}</td>
                            <td class="text-center font-monospace text-success">{{ $a->active_customers_count }}</td>
                            <td class="text-center font-monospace text-warning">{{ $a->suspended_customers_count }}</td>
                            <td class="text-center font-monospace text-danger">{{ $a->expired_customers_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted p-4">No operational areas configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($type === 'complaints')
    <!-- Complaints Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Total Tickets</span>
            <div class="stat-value">{{ number_format($data['metrics']['total']) }}</div>
            <div class="stat-footer text-muted">{{ $data['range']['label'] }}</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Pending</span>
            <div class="stat-value text-danger">{{ number_format($data['metrics']['pending']) }}</div>
            <div class="stat-footer text-muted">Awaiting assignment</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">In Progress</span>
            <div class="stat-value text-warning">{{ number_format($data['metrics']['in_progress']) }}</div>
            <div class="stat-footer text-muted">Technician dispatched</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Resolved & Closed</span>
            <div class="stat-value text-success">{{ number_format($data['metrics']['resolved'] + $data['metrics']['closed']) }}</div>
            <div class="stat-footer text-muted">Completed tickets</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Service Tickets</span>
            <span class="text-muted small">Total: {{ $data['complaints']->total() }}</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Customer</th>
                        <th>Category</th>
                        <th>Subject</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['complaints'] as $c)
                        <tr>
                            <td class="font-monospace"><a href="{{ route('admin.tickets.show', $c) }}">{{ $c->ticket_number }}</a></td>
                            <td>{{ $c->customer?->full_name }}</td>
                            <td>{{ $c->category?->name ?? 'General' }}</td>
                            <td>{{ $c->subject }}</td>
                            <td><span class="badge badge-{{ $c->priority === 'urgent' ? 'danger' : ($c->priority === 'high' ? 'warning' : 'info') }}">{{ ucfirst($c->priority) }}</span></td>
                            <td><span class="badge badge-{{ $c->status === 'resolved' || $c->status === 'closed' ? 'success' : 'secondary' }}">{{ ucfirst($c->status) }}</span></td>
                            <td>{{ $c->created_at->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted p-4">No support complaints registered.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['complaints']->hasPages())
            <div class="card-footer">{{ $data['complaints']->links() }}</div>
        @endif
    </div>

@elseif($type === 'installations')
    <!-- Installations Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Total Orders</span>
            <div class="stat-value">{{ number_format($data['metrics']['total']) }}</div>
            <div class="stat-footer text-muted">{{ $data['range']['label'] }}</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Pending</span>
            <div class="stat-value text-warning">{{ number_format($data['metrics']['pending']) }}</div>
            <div class="stat-footer text-muted">Awaiting connection</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Completed</span>
            <div class="stat-value text-success">{{ number_format($data['metrics']['completed']) }}</div>
            <div class="stat-footer text-muted">Successfully wired</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Charges Collected</span>
            <div class="stat-value text-primary">৳{{ number_format($data['metrics']['charges_collected'], 2) }}</div>
            <div class="stat-footer text-muted">OTC Installation fees</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Installation Work Orders</span>
            <span class="text-muted small">Total: {{ $data['installations']->total() }}</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Customer</th>
                        <th>Area</th>
                        <th>Package</th>
                        <th class="text-end">Charge</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['installations'] as $inst)
                        <tr>
                            <td class="font-monospace"><a href="{{ route('admin.installations.show', $inst) }}">{{ $inst->installation_code }}</a></td>
                            <td>{{ $inst->customer?->full_name }}</td>
                            <td>{{ $inst->area?->name ?? '—' }}</td>
                            <td>{{ $inst->package?->name ?? '—' }}</td>
                            <td class="text-end font-monospace">৳{{ number_format($inst->installation_charge, 2) }}</td>
                            <td><span class="badge badge-{{ $inst->status === 'completed' ? 'success' : 'warning' }}">{{ ucfirst($inst->status) }}</span></td>
                            <td>{{ $inst->created_at->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted p-4">No field installation records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['installations']->hasPages())
            <div class="card-footer">{{ $data['installations']->links() }}</div>
        @endif
    </div>

@elseif($type === 'inventory')
    <!-- Inventory Valuation Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Total Catalog Items</span>
            <div class="stat-value">{{ number_format($data['metrics']['total_items']) }}</div>
            <div class="stat-footer text-muted">Hardware SKUs</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Units in Stock</span>
            <div class="stat-value text-success">{{ number_format($data['metrics']['available_quantity']) }}</div>
            <div class="stat-footer text-muted">Available in warehouse</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Assigned to Field</span>
            <div class="stat-value text-primary">{{ number_format($data['metrics']['assigned_quantity']) }}</div>
            <div class="stat-footer text-muted">Customers & Techs</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Inventory Valuation</span>
            <div class="stat-value text-info">৳{{ number_format($data['metrics']['stock_valuation'], 2) }}</div>
            <div class="stat-footer text-muted">Available stock at purchase cost</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Hardware Stock Status</span>
            @if($data['low_stock_count'] > 0)
                <span class="badge badge-danger">{{ $data['low_stock_count'] }} Low Stock Alert(s)</span>
            @endif
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Item Code</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-center">Total</th>
                        <th class="text-center">Available</th>
                        <th class="text-center">Assigned</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['items'] as $item)
                        <tr>
                            <td class="font-monospace"><a href="{{ route('admin.inventory.show', $item) }}">{{ $item->item_code }}</a></td>
                            <td class="fw-bold">{{ $item->name }}</td>
                            <td>{{ $item->category }}</td>
                            <td class="text-end font-monospace">৳{{ number_format($item->purchase_price, 2) }}</td>
                            <td class="text-center font-monospace">{{ $item->quantity }}</td>
                            <td class="text-center font-monospace {{ $item->available_quantity <= 5 ? 'text-danger fw-bold' : 'text-success' }}">
                                {{ $item->available_quantity }}
                            </td>
                            <td class="text-center font-monospace">{{ $item->assigned_quantity }}</td>
                            <td>
                                <span class="badge badge-{{ $item->available_quantity <= 5 ? 'danger' : 'success' }}">
                                    {{ $item->available_quantity <= 5 ? 'Low Stock' : 'In Stock' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted p-4">No inventory items recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($type === 'olt')
    <!-- OLT / ONU Optical Report -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">OLT Concentrators</span>
            <div class="stat-value">{{ number_format($data['metrics']['total_olts']) }}</div>
            <div class="stat-footer text-muted">{{ $data['metrics']['active_olts'] }} online</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Total ONUs Deployed</span>
            <div class="stat-value text-primary">{{ number_format($data['metrics']['total_onus']) }}</div>
            <div class="stat-footer text-muted">Optical subscriber units</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Online ONUs</span>
            <div class="stat-value text-success">{{ number_format($data['metrics']['online_onus']) }}</div>
            <div class="stat-footer text-muted">Communicating optical signal</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Offline ONUs</span>
            <div class="stat-value text-danger">{{ number_format($data['metrics']['offline_onus']) }}</div>
            <div class="stat-footer text-muted">LOS or powered down</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Deployed Optical Network Units (ONU)</div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>ONU MAC / Serial</th>
                        <th>Customer</th>
                        <th>OLT</th>
                        <th>PON Port</th>
                        <th>Optical Rx (dBm)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['onus'] as $onu)
                        <tr>
                            <td class="font-monospace fw-bold"><a href="{{ route('admin.onus.show', $onu) }}">{{ $onu->mac_address ?? $onu->serial_number }}</a></td>
                            <td>{{ $onu->customer?->full_name ?? 'Unassigned' }}</td>
                            <td>{{ $onu->olt?->name ?? '—' }}</td>
                            <td class="font-monospace">{{ $onu->pon_port ?? '—' }}</td>
                            <td class="font-monospace">{{ $onu->rx_power ? $onu->rx_power . ' dBm' : 'N/A' }}</td>
                            <td>
                                <span class="badge badge-{{ $onu->status === 'online' ? 'success' : 'danger' }}">
                                    {{ ucfirst($onu->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted p-4">No ONUs provisioned in optical plant.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@elseif($type === 'expiry')
    {{-- Expiry & Suspension Alert Report --}}
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <span class="stat-title">Expired Today</span>
            <div class="stat-value text-danger">{{ number_format($data['metrics']['expired_today']) }}</div>
            <div class="stat-footer text-muted">Billing expired on {{ now()->format('M d, Y') }}</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Expired Last 7 Days</span>
            <div class="stat-value text-warning">{{ number_format($data['metrics']['expired_7days']) }}</div>
            <div class="stat-footer text-muted">Recent lapsed customers</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Expiring in 3 Days</span>
            <div class="stat-value text-info">{{ number_format($data['metrics']['expiring_3days']) }}</div>
            <div class="stat-footer text-muted">Upcoming renewal alerts</div>
        </div>
        <div class="stat-card">
            <span class="stat-title">Currently Suspended</span>
            <div class="stat-value text-danger">{{ number_format($data['metrics']['suspended']) }}</div>
            <div class="stat-footer text-muted">Access restricted</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>{{ $data['label'] }}</span>
            <div class="d-flex gap-2 align-items-center">
                <span class="text-muted small">Total: {{ $data['customers']->total() }}</span>
                <a href="{{ route('admin.reports.export', request()->all()) }}" class="rd-btn rd-btn-sm" style="font-size:.75rem;padding:.25rem .6rem;">
                    Export CSV
                </a>
            </div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Area</th>
                        <th>Package</th>
                        <th>Status</th>
                        <th>Expiry Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['customers'] as $c)
                        <tr>
                            <td class="font-monospace"><a href="{{ route('admin.customers.show', $c) }}">{{ $c->customer_code }}</a></td>
                            <td>{{ $c->full_name }}</td>
                            <td>{{ $c->phone }}</td>
                            <td>{{ $c->area?->name ?? '—' }}</td>
                            <td>{{ $c->package?->name ?? '—' }}</td>
                            <td>
                                <span class="badge badge-{{ $c->status === 'active' ? 'success' : ($c->status === 'suspended' ? 'warning' : 'danger') }}">
                                    {{ ucfirst($c->status) }}
                                </span>
                            </td>
                            <td class="font-monospace {{ $c->expiry_date && $c->expiry_date->isPast() ? 'text-danger' : '' }}">
                                {{ $c->expiry_date?->format('M d, Y') ?? 'N/A' }}
                            </td>
                            <td><a href="{{ route('admin.customers.show', $c) }}" class="text-muted">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted p-4">No customers match the selected expiry window.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['customers']->hasPages())
            <div class="card-footer">{{ $data['customers']->links() }}</div>
        @endif
    </div>

@endif

@endsection
