@extends('layouts.app')

@section('title', __('navigation.cash_in_hand'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.cash_in_hand') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Physical register liquidity: Cash inflows, payments, vault transfers &amp; real-time till balance</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.finance.statements', ['method' => 'cash']) }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Full Cash Statement</span>
            </a>
            <a href="{{ route('admin.finance.transfers.index') }}" class="rd-btn rd-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                </svg>
                <span>Transfer Cash / Bank</span>
            </a>
        </div>
    </div>

    {{-- Date Filter Bar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.cash-in-hand') }}" class="row g-2 align-items-end">
                <div class="col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate->format('Y-m-d') }}">
                </div>
                <div class="col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate->format('Y-m-d') }}">
                </div>
                <div class="col-md-4 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-cash-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span>Calculate Cash Balance</span>
                    </button>
                    <a href="{{ route('admin.reports.cash-in-hand') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Real Cash Balance Formula Metrics (3 cards per row responsive grid) --}}
    <div class="row g-3 mb-4">
        {{-- 1. Opening Cash --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid var(--text-dim); border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-muted">Opening Cash</span>
                    <span class="badge bg-secondary">Prior Balance</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono fw-bold" style="font-size:1.55rem; color:var(--text-main);">
                    ৳{{ number_format($openingCashBalance, 2) }}
                </h3>
                <span class="text-muted" style="font-size:0.75rem;">Cumulative cash prior to {{ $startDate->format('d M Y') }}</span>
            </div>
        </div>

        {{-- 2. Cash Inflows --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #10b981; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-success">+ Cash Inflows</span>
                    <span class="badge" style="background:rgba(16,185,129,0.12); color:#10b981;">Collections</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-success fw-bold" style="font-size:1.55rem;">
                    ৳{{ number_format($cashReceived, 2) }}
                </h3>
                <span class="text-muted" style="font-size:0.75rem;">Direct customer collections &amp; manual receipts</span>
            </div>
        </div>

        {{-- 3. Transfers In --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #3b82f6; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-primary">+ Transfers In</span>
                    <span class="badge" style="background:rgba(59,130,246,0.12); color:#3b82f6;">From Bank/MFS</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-primary fw-bold" style="font-size:1.55rem;">
                    ৳{{ number_format($cashTransfersIn, 2) }}
                </h3>
                <span class="text-muted" style="font-size:0.75rem;">Funds transferred into physical cash register</span>
            </div>
        </div>

        {{-- 4. Cash Outflows --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #ef4444; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-danger">- Cash Outflows</span>
                    <span class="badge" style="background:rgba(239,68,68,0.12); color:#ef4444;">Expenses</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-danger fw-bold" style="font-size:1.55rem;">
                    ৳{{ number_format($cashPaid, 2) }}
                </h3>
                <span class="text-muted" style="font-size:0.75rem;">Direct operational expenses paid in physical cash</span>
            </div>
        </div>

        {{-- 5. Transfers Out --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #f59e0b; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-warning">- Transfers Out</span>
                    <span class="badge" style="background:rgba(245,158,11,0.12); color:#f59e0b;">Deposited</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-warning fw-bold" style="font-size:1.55rem;">
                    ৳{{ number_format($cashTransfersOut, 2) }}
                </h3>
                <span class="text-muted" style="font-size:0.75rem;">Cash deposited to bank accounts or digital wallets</span>
            </div>
        </div>

        {{-- 6. Cash In Hand (Final Balance) --}}
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid {{ $currentCashBalance >= 0 ? '#10b981' : '#ef4444' }}; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold {{ $currentCashBalance >= 0 ? 'text-success' : 'text-danger' }}">= Cash in Hand</span>
                    <span class="badge" style="background:{{ $currentCashBalance >= 0 ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' }}; color:{{ $currentCashBalance >= 0 ? '#10b981' : '#ef4444' }};">
                        Physical Till
                    </span>
                </div>
                <h3 class="mt-1 mb-1 font-mono fw-bold {{ $currentCashBalance >= 0 ? 'text-success' : 'text-danger' }}" style="font-size:1.65rem;">
                    ৳{{ number_format($currentCashBalance, 2) }}
                </h3>
                <span class="text-muted" style="font-size:0.75rem;">
                    {{ $currentCashBalance >= 0 ? 'Net physical vault / cash register balance' : 'Negative till balance — audit required' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Real Cash Ledger Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">
                Cash Register Movement Audit
                <span class="badge bg-secondary ms-2">{{ $ledgerEntries->count() }} Entries</span>
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:100px;">Date</th>
                        <th style="min-width:130px;">Voucher / Txn #</th>
                        <th style="min-width:120px;">Category</th>
                        <th style="min-width:200px;">Description / Party</th>
                        <th style="min-width:120px;" class="text-end">Cash Received (৳)</th>
                        <th style="min-width:120px;" class="text-end">Cash Paid (৳)</th>
                        <th style="min-width:120px;" class="text-end">Till Balance (৳)</th>
                        <th style="min-width:110px;">Operator</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ledgerEntries as $entry)
                    <tr>
                        <td class="font-mono small text-muted">{{ $entry['date'] }}</td>
                        <td>
                            <span class="font-mono small fw-semibold text-primary">{{ $entry['txn_number'] }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $entry['category'] }}</span>
                        </td>
                        <td style="max-width:300px; word-break:break-word;">
                            <span class="small text-main">{{ $entry['description'] }}</span>
                        </td>
                        <td class="text-end font-mono {{ $entry['inflow'] > 0 ? 'text-success fw-bold' : 'text-muted' }}">
                            {{ $entry['inflow'] > 0 ? '৳' . number_format($entry['inflow'], 2) : '—' }}
                        </td>
                        <td class="text-end font-mono {{ $entry['outflow'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                            {{ $entry['outflow'] > 0 ? '৳' . number_format($entry['outflow'], 2) : '—' }}
                        </td>
                        <td class="text-end font-mono fw-bold {{ $entry['balance'] >= 0 ? 'text-main' : 'text-danger' }}">
                            ৳{{ number_format($entry['balance'], 2) }}
                        </td>
                        <td class="small text-muted">{{ $entry['operator'] }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>No cash movements found in the selected period.</div>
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
