@extends('layouts.app')

@section('title', __('navigation.bill_generate'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.bill_generate') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Monthly billing cycle readiness audit, invoice forecast, and idempotent bill generation control</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.bills.index') }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span>View All Invoices</span>
            </a>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Idempotent Protection Notice Banner --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid var(--info); border-radius:12px;">
        <div class="card-body p-3 d-flex align-items-center gap-3">
            <div style="width:36px; height:36px; border-radius:8px; background:rgba(59,130,246,0.12); color:var(--info); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            <div style="font-size:0.86rem; color:var(--text-main); line-height:1.45;">
                <strong style="color:var(--text-main);">Idempotent Duplicate Protection:</strong> Running bill generation evaluates each subscriber individually and will <strong>never</strong> generate duplicate invoices for any customer who already has an invoice for target cycle <code>{{ $selectedMonth }}</code>.
            </div>
        </div>
    </div>

    {{-- Month Selector and Action Card --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <div class="row g-3 align-items-end">
                <div class="col-lg-6 col-md-7 col-12">
                    <form method="GET" action="{{ route('admin.reports.bill-generate') }}" class="d-flex flex-wrap align-items-end gap-2">
                        <div class="flex-grow-1" style="min-width: 200px;">
                            <label class="form-label small text-muted mb-1">Target Billing Month</label>
                            <input type="month" name="billing_month" class="form-control form-control-sm font-mono" value="{{ $selectedMonth }}" onchange="this.form.submit()">
                        </div>
                        <div>
                            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="height:35px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Refresh Stats</span>
                            </button>
                        </div>
                    </form>
                </div>
                <div class="col-lg-6 col-md-5 col-12 text-md-end">
                    @if(auth()->user()?->hasPermission('billing.create') || auth()->user()?->isSuperAdmin())
                    <form method="POST" action="{{ route('admin.bills.generate') }}" onsubmit="return confirm('Generate monthly customer bills for {{ $selectedMonth }}? Existing invoices will be safely preserved.');" class="d-inline">
                        @csrf
                        <input type="hidden" name="billing_month" value="{{ $selectedMonth }}">
                        <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm px-3" style="height:35px;" id="trigger-bill-gen-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <span>Generate Missing Bills ({{ Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('M Y') }})</span>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Customer Invoicing Readiness Metrics (Equal Heights) --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid var(--text-dim); border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-muted">Eligible Customers</span>
                    <span class="badge bg-secondary">Total Scope</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono fw-bold" style="color:var(--text-main); font-size:1.55rem;">{{ $totalSubscribers }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Active, pending &amp; suspended accounts</span>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #10b981; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-success">Already Invoiced</span>
                    <span class="badge" style="background:rgba(16,185,129,0.12); color:#10b981;">Generated</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-success fw-bold" style="font-size:1.55rem;">{{ $alreadyBilledCount }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Invoices created for {{ $selectedMonth }}</span>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #f59e0b; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-warning">Pending to Invoice</span>
                    <span class="badge" style="background:rgba(245,158,11,0.12); color:#f59e0b;">Waiting</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-warning fw-bold" style="font-size:1.55rem;">{{ $unbilledCount }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Subscribers with no invoice for {{ $selectedMonth }}</span>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid var(--primary); border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-primary">Forecasted Billing</span>
                    <span class="badge" style="background:rgba(99,102,241,0.12); color:var(--primary-light);">Projected</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-primary fw-bold" style="font-size:1.55rem;">৳{{ number_format($totalBilledAmount + $estimatedUnbilledAmount, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Generated: ৳{{ number_format($totalBilledAmount, 2) }}</span>
            </div>
        </div>
    </div>

    {{-- Recent Bills Generated Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">
                Recent Invoices for {{ Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}
                <span class="badge bg-secondary ms-2">{{ $recentGeneratedBills->count() }} of {{ $alreadyBilledCount }}</span>
            </h5>
            <a href="{{ route('admin.bills.index', ['month' => $selectedMonth]) }}" class="small text-decoration-none fw-semibold text-primary">
                View All {{ $alreadyBilledCount }} Invoices &rarr;
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:130px;">Bill #</th>
                        <th style="min-width:180px;">Customer</th>
                        <th style="min-width:130px;">Package</th>
                        <th style="min-width:90px;">Month</th>
                        <th style="min-width:110px;" class="text-end">Payable (৳)</th>
                        <th style="min-width:110px;" class="text-end">Paid (৳)</th>
                        <th style="min-width:110px;" class="text-end">Due (৳)</th>
                        <th style="min-width:100px;">Status</th>
                        <th style="min-width:80px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentGeneratedBills as $bill)
                    <tr>
                        <td class="font-mono small fw-semibold text-primary">
                            <a href="{{ route('admin.bills.show', $bill) }}" class="text-decoration-none">
                                {{ $bill->bill_number }}
                            </a>
                        </td>
                        <td>
                            <div class="small fw-semibold text-main">{{ $bill->customer?->full_name ?? 'N/A' }}</div>
                            <div class="text-muted font-mono" style="font-size:0.75rem;">{{ $bill->customer?->customer_code }}</div>
                        </td>
                        <td class="small">{{ $bill->package?->name ?? 'Standard' }}</td>
                        <td class="font-mono small text-muted">{{ $bill->billing_month }}</td>
                        <td class="text-end font-mono">৳{{ number_format($bill->payable_amount, 2) }}</td>
                        <td class="text-end font-mono text-success">৳{{ number_format($bill->paid_amount, 2) }}</td>
                        <td class="text-end font-mono {{ $bill->due_amount > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                            ৳{{ number_format($bill->due_amount, 2) }}
                        </td>
                        <td>
                            @if($bill->status === 'paid')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Paid</span>
                            @elseif($bill->status === 'partial')
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);">Partial</span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Unpaid</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.bills.show', $bill) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="View Invoice">
                                View
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <div>No bills generated yet for {{ Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}.</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
