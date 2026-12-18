@extends('layouts.app')

@section('title', __('navigation.due_amount_by_month'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.due_amount_by_month') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Monthly customer dues audit, receivables tracking, and outstanding balance collections</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.bills.index', ['month' => $selectedMonth, 'status' => 'unpaid']) }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span>View Unpaid Bills</span>
            </a>
        </div>
    </div>

    {{-- Month Selector and Filters --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.due-by-month') }}" class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-3 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Billing Month</label>
                    <input type="month" name="month" class="form-control form-control-sm font-mono" value="{{ $selectedMonth }}">
                </div>
                <div class="col-lg-3 col-md-3 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Status Filter</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Unsettled Dues</option>
                        <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Completely Unpaid</option>
                        <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partially Paid</option>
                    </select>
                </div>
                <div class="col-lg-4 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Customer, Phone, Bill #</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, code, phone, bill #..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-2 col-md-2 col-sm-6 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-due-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('admin.reports.due-by-month') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-4 col-md-4 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid var(--primary); border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-muted">Month Total Invoiced</span>
                    <span class="badge" style="background:rgba(99,102,241,0.12); color:var(--primary-light);">Billed</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono fw-bold" style="color:var(--text-main); font-size:1.55rem;">৳{{ number_format($totalMonthBilled, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Billed for {{ Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #10b981; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-success">Month Total Collected</span>
                    <span class="badge" style="background:rgba(16,185,129,0.12); color:#10b981;">Settled</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-success fw-bold" style="font-size:1.55rem;">৳{{ number_format($totalMonthCollected, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Settled payments in cycle</span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #ef4444; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-danger">Remaining Total Due</span>
                    <span class="badge" style="background:rgba(239,68,68,0.12); color:#ef4444;">Receivable</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-danger fw-bold" style="font-size:1.55rem;">৳{{ number_format($totalMonthDue, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Outstanding across {{ $dueBills->total() }} customer accounts</span>
            </div>
        </div>
    </div>

    {{-- Outstanding Bills Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">
                Customers with Outstanding Due for {{ Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}
                <span class="badge bg-danger ms-2">{{ $dueBills->total() }} Due Invoices</span>
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:130px;">Invoice #</th>
                        <th style="min-width:180px;">Customer</th>
                        <th style="min-width:120px;">Mobile</th>
                        <th style="min-width:130px;">Package</th>
                        <th style="min-width:110px;" class="text-end">Payable (৳)</th>
                        <th style="min-width:110px;" class="text-end">Paid (৳)</th>
                        <th style="min-width:110px;" class="text-end">Due (৳)</th>
                        <th style="min-width:100px;">Status</th>
                        <th style="min-width:110px;">Due Date</th>
                        <th style="min-width:90px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dueBills as $bill)
                    <tr>
                        <td class="font-mono small fw-semibold text-primary">
                            <a href="{{ route('admin.bills.show', $bill) }}" class="text-decoration-none">
                                {{ $bill->bill_number }}
                            </a>
                        </td>
                        <td>
                            <div class="fw-semibold small text-main">{{ $bill->customer?->full_name ?? 'N/A' }}</div>
                            <div class="text-muted font-mono" style="font-size:0.72rem;">{{ $bill->customer?->customer_code }}</div>
                        </td>
                        <td class="font-mono small">{{ $bill->customer?->phone ?? '—' }}</td>
                        <td class="small">{{ $bill->package?->name ?? 'Standard' }}</td>
                        <td class="text-end font-mono">৳{{ number_format($bill->payable_amount, 2) }}</td>
                        <td class="text-end font-mono text-success">৳{{ number_format($bill->paid_amount, 2) }}</td>
                        <td class="text-end font-mono text-danger fw-bold">৳{{ number_format($bill->due_amount, 2) }}</td>
                        <td>
                            @if($bill->status === 'partial')
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);">Partial</span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Unpaid</span>
                            @endif
                        </td>
                        <td class="font-mono small text-muted">
                            {{ $bill->due_date ? Carbon\Carbon::parse($bill->due_date)->format('Y-m-d') : '—' }}
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.payments.create', ['bill_id' => $bill->id, 'customer_id' => $bill->customer_id]) }}" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" title="Record Payment">
                                Collect
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="mb-2 text-success" style="opacity:0.6;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div class="fw-semibold text-main">Zero Outstanding Dues</div>
                                <p class="mb-0 small text-muted mt-1">All customer invoices for {{ Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }} are settled.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($dueBills->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $dueBills->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
