@extends('layouts.app')

@section('title', __('navigation.bill_collection'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.bill_collection') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Consolidated directory of verified customer bill collections and payment receipts</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.payments.create') }}" class="rd-btn rd-btn-outline" id="record-payment-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Record Payment</span>
            </a>
            <a href="{{ route('admin.finance.collections.export', request()->query()) }}" class="rd-btn rd-btn-primary" id="export-collections-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    {{-- Collection Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="p-3 rounded" style="background:var(--bg-card); border:1px solid var(--border-subtle);">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Today's Collection</span>
                    <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981;">Realtime</span>
                </div>
                <h3 class="mt-2 mb-0 font-mono text-success" style="font-weight:700;">৳{{ number_format($todayCollection, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Recorded today ({{ date('d M, Y') }})</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-3 rounded" style="background:var(--bg-card); border:1px solid var(--border-subtle);">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small">This Month's Collection</span>
                    <span class="badge bg-light text-dark border">{{ date('F Y') }}</span>
                </div>
                <h3 class="mt-2 mb-0 font-mono text-primary" style="font-weight:700;">৳{{ number_format($thisMonthCollection, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Verified monthly inflow</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-3 rounded" style="background:var(--bg-card); border:1px solid var(--border-subtle);">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Total Collections in Filter</span>
                    <span class="badge bg-secondary">{{ $collections->total() }} Records</span>
                </div>
                <h3 class="mt-2 mb-0 font-mono" style="font-weight:700; color:var(--text-main);">৳{{ number_format($totalCollectedFiltered, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Across {{ $collections->total() }} approved transactions</span>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.finance.collections') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Search Customer / TrxID / Invoice</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, code, phone, bill #..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Channel / Method</label>
                    <select name="channel" class="form-select form-select-sm">
                        <option value="">All Channels</option>
                        <option value="cash" {{ request('channel') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bkash" {{ request('channel') === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="nagad" {{ request('channel') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="rocket" {{ request('channel') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        <option value="bank" {{ request('channel') === 'bank' ? 'selected' : '' }}>Bank</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100" id="filter-collections-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Filter
                    </button>
                    <a href="{{ route('admin.finance.collections') }}" class="btn btn-sm btn-light border" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Collections Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light" style="background:var(--bg-muted); border-bottom:1px solid var(--border-subtle);">
                    <tr>
                        <th style="font-size:0.8rem;">Receipt / Vch #</th>
                        <th style="font-size:0.8rem;">Customer</th>
                        <th style="font-size:0.8rem;">Invoice #</th>
                        <th style="font-size:0.8rem;">Channel</th>
                        <th style="font-size:0.8rem;">TrxID / Mobile</th>
                        <th style="font-size:0.8rem;">Date</th>
                        <th style="font-size:0.8rem; text-align:right;">Amount (৳)</th>
                        <th style="font-size:0.8rem;">Verified By</th>
                        <th style="font-size:0.8rem; text-align:center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($collections as $col)
                    <tr>
                        <td>
                            <a href="{{ route('admin.payments.receipt', $col) }}" target="_blank" class="font-mono small fw-semibold text-primary" title="View Official Money Receipt">
                                {{ $col->payment_number }}
                            </a>
                        </td>
                        <td>
                            @if($col->customer)
                                <div class="fw-semibold small">
                                    <a href="{{ route('admin.customers.show', $col->customer) }}" class="text-decoration-none" style="color:var(--text-main);">
                                        {{ $col->customer->full_name }}
                                    </a>
                                </div>
                                <div class="text-muted" style="font-size:0.75rem;">
                                    <span class="font-mono">{{ $col->customer->customer_code }}</span> | {{ $col->customer->phone }}
                                </div>
                            @else
                                <span class="text-muted small">N/A</span>
                            @endif
                        </td>
                        <td>
                            @if($col->bill)
                                <a href="{{ route('admin.bills.show', $col->bill) }}" class="font-mono small text-decoration-none">
                                    {{ $col->bill->bill_number }}
                                </a>
                                <div class="text-muted" style="font-size:0.72rem;">{{ $col->bill->billing_month }}</div>
                            @else
                                <span class="badge bg-light text-dark border" style="font-size:0.75rem;">Advance / Credit</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ strtoupper($col->payment_method) }}</span>
                        </td>
                        <td class="font-mono small">
                            @if($col->transaction_id)
                                <div>{{ $col->transaction_id }}</div>
                            @endif
                            @if($col->sender_number)
                                <div class="text-muted" style="font-size:0.72rem;">From: {{ $col->sender_number }}</div>
                            @endif
                            @if(!$col->transaction_id && !$col->sender_number)
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="font-mono small text-muted">
                            {{ $col->payment_date ? $col->payment_date->format('Y-m-d') : '—' }}
                        </td>
                        <td class="text-end font-mono fw-bold text-success">
                            ৳{{ number_format($col->amount, 2) }}
                        </td>
                        <td>
                            <div class="small">{{ $col->verifier?->name ?? 'System' }}</div>
                            <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; font-size:0.7rem;">Verified</span>
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.payments.receipt', $col) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Print Receipt">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                Receipt
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <div class="text-muted">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="mb-2 opacity-50">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <p class="mb-0">No verified collections found matching your criteria.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($collections->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $collections->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
