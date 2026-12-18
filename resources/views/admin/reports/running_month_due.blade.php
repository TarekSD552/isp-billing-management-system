@extends('layouts.app')

@section('title', __('navigation.running_month_due'))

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
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.running_month_due') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Active cycle monitoring for {{ Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('F Y') }} outstanding dues</p>
            </div>
        </div>
        <div class="fin-header-actions">
            @if(auth()->user()?->hasPermission('settings.manage') || auth()->user()?->hasPermission('recharge.send_sms'))
            <a href="{{ route('admin.sms.alerts') }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                </svg>
                <span>Send Bill Alert SMS</span>
            </a>
            @endif
        </div>
    </div>

    {{-- Running Month KPI Metrics --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid var(--primary); border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-muted">Total Billed This Month</span>
                    <span class="badge" style="background:rgba(99,102,241,0.12); color:var(--primary-light);">Billed</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono fw-bold" style="color:var(--text-main); font-size:1.55rem;">৳{{ number_format($totalBilled, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Generated for {{ date('F Y') }}</span>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #10b981; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-success">Collected So Far</span>
                    <span class="badge" style="background:rgba(16,185,129,0.12); color:#10b981;">Received</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-success fw-bold" style="font-size:1.55rem;">৳{{ number_format($totalCollected, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Verified collections</span>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #ef4444; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-danger">Current Outstanding</span>
                    <span class="badge" style="background:rgba(239,68,68,0.12); color:#ef4444;">Due</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-danger fw-bold" style="font-size:1.55rem;">৳{{ number_format($totalDue, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Across {{ $overdueBills->total() }} unpaid accounts</span>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #3b82f6; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-primary">Collection Progress</span>
                    <span class="badge" style="background:rgba(59,130,246,0.12); color:#3b82f6;">{{ $collectionRate }}%</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-primary fw-bold" style="font-size:1.55rem;">{{ $collectionRate }}%</h3>
                <div class="progress mt-2" style="height:6px; background:var(--bg-surface-elevated, rgba(255,255,255,0.06)); border-radius:4px; overflow:hidden;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ min(100, $collectionRate) }}%; height:100%;"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.running-month-due') }}" class="row g-2 align-items-end">
                <div class="col-md-9 col-12">
                    <label class="form-label small text-muted mb-1">Search Customer Name, Code, Phone, Bill #</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search overdue customers by name, code, phone, invoice #..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-running-due-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Search</span>
                    </button>
                    <a href="{{ route('admin.reports.running-month-due') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Overdue Bills Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">
                Overdue Customer Invoices for {{ Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('F Y') }}
                <span class="badge bg-danger ms-2">{{ $overdueBills->total() }} Overdue</span>
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:130px;">Invoice #</th>
                        <th style="min-width:180px;">Customer Name</th>
                        <th style="min-width:120px;">Mobile</th>
                        <th style="min-width:120px;">Area</th>
                        <th style="min-width:130px;">Package</th>
                        <th style="min-width:110px;" class="text-end">Payable (৳)</th>
                        <th style="min-width:110px;" class="text-end">Paid (৳)</th>
                        <th style="min-width:110px;" class="text-end">Due (৳)</th>
                        <th style="min-width:110px;">Due Date</th>
                        <th style="min-width:90px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($overdueBills as $bill)
                    <tr>
                        <td class="font-mono small fw-semibold text-primary">
                            <a href="{{ route('admin.bills.show', $bill) }}" class="text-decoration-none">
                                {{ $bill->bill_number }}
                            </a>
                        </td>
                        <td>
                            <div class="fw-semibold small text-main">{{ $bill->customer?->full_name ?? 'N/A' }}</div>
                            <div class="text-muted font-mono" style="font-size:0.75rem;">{{ $bill->customer?->customer_code }}</div>
                        </td>
                        <td class="font-mono small">{{ $bill->customer?->phone ?? '—' }}</td>
                        <td class="small">{{ $bill->customer?->area?->name ?? '—' }}</td>
                        <td class="small">{{ $bill->package?->name ?? 'Standard' }}</td>
                        <td class="text-end font-mono">৳{{ number_format($bill->payable_amount, 2) }}</td>
                        <td class="text-end font-mono text-success">৳{{ number_format($bill->paid_amount, 2) }}</td>
                        <td class="text-end font-mono text-danger fw-bold">৳{{ number_format($bill->due_amount, 2) }}</td>
                        <td class="font-mono small text-muted">
                            {{ $bill->due_date ? Carbon\Carbon::parse($bill->due_date)->format('Y-m-d') : '—' }}
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.payments.create', ['bill_id' => $bill->id, 'customer_id' => $bill->customer_id]) }}" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" title="Collect Payment">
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
                                <div class="fw-semibold text-main">Zero Overdue Bills</div>
                                <p class="mb-0 small text-muted mt-1">All active customers have settled their invoices for {{ Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('F Y') }}!</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($overdueBills->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $overdueBills->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
