@extends('layouts.app')

@section('title', __('navigation.advanced_balance'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.advanced_balance') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Enterprise balance sheet: Operating results, liquidity across channels, invoicing, and category breakdown</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.finance.summary') }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                </svg>
                <span>Financial Summary</span>
            </a>
        </div>
    </div>

    {{-- Date Filter Bar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.advanced-balance') }}" class="row g-2 align-items-end">
                <div class="col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate->format('Y-m-d') }}">
                </div>
                <div class="col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate->format('Y-m-d') }}">
                </div>
                <div class="col-md-4 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-adv-balance-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Apply Date Range</span>
                    </button>
                    <a href="{{ route('admin.reports.advanced-balance') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Primary Balance KPI Metrics (Row 1: Operations) --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #10b981; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-success">Total Period Income</span>
                    <span class="badge" style="background:rgba(16,185,129,0.12); color:#10b981;">Revenue</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-success fw-bold" style="font-size:1.6rem;">৳{{ number_format($totalIncome, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Recorded customer &amp; auxiliary revenues</span>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #ef4444; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-danger">Total Period Expense</span>
                    <span class="badge" style="background:rgba(239,68,68,0.12); color:#ef4444;">Outflow</span>
                </div>
                <h3 class="mt-1 mb-1 font-mono text-danger fw-bold" style="font-size:1.6rem;">৳{{ number_format($totalExpense, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Bandwidth, operations, infrastructure</span>
            </div>
        </div>
        <div class="col-lg-4 col-md-12 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid {{ $netResult >= 0 ? '#10b981' : '#ef4444' }}; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-muted">Net Operating Result</span>
                    <span class="badge" style="background:{{ $netResult >= 0 ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)' }}; color:{{ $netResult >= 0 ? '#10b981' : '#ef4444' }};">
                        {{ $netResult >= 0 ? 'Surplus' : 'Deficit' }}
                    </span>
                </div>
                <h3 class="mt-1 mb-1 font-mono fw-bold {{ $netResult >= 0 ? 'text-success' : 'text-danger' }}" style="font-size:1.6rem;">
                    {{ $netResult >= 0 ? '+' : '' }}৳{{ number_format($netResult, 2) }}
                </h3>
                <span class="text-muted" style="font-size:0.75rem;">Total revenue minus operational expenses</span>
            </div>
        </div>
    </div>

    {{-- Invoicing & Collection Breakdown (Row 2: Billing) --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-4 col-md-4 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid var(--primary); border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-muted">Total Invoiced (Billed)</span>
                    <span class="badge" style="background:rgba(99,102,241,0.12); color:var(--primary-light);">Invoiced</span>
                </div>
                <h4 class="mt-1 mb-1 font-mono fw-bold" style="color:var(--text-main); font-size:1.45rem;">৳{{ number_format($totalInvoiced, 2) }}</h4>
                <span class="text-muted" style="font-size:0.75rem;">Customer invoices generated in period</span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #3b82f6; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-primary">Total Collected</span>
                    <span class="badge" style="background:rgba(59,130,246,0.12); color:#3b82f6;">Settled</span>
                </div>
                <h4 class="mt-1 mb-1 font-mono text-primary fw-bold" style="font-size:1.45rem;">৳{{ number_format($totalCollected, 2) }}</h4>
                <span class="text-muted" style="font-size:0.75rem;">Approved customer payments</span>
            </div>
        </div>
        <div class="col-lg-4 col-md-4 col-12">
            <div class="card h-100 p-3" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-top:3px solid #f59e0b; border-radius:12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-warning">Period Outstanding Due</span>
                    <span class="badge" style="background:rgba(245,158,11,0.12); color:#f59e0b;">Unsettled</span>
                </div>
                <h4 class="mt-1 mb-1 font-mono text-warning fw-bold" style="font-size:1.45rem;">৳{{ number_format($totalOutstandingDue, 2) }}</h4>
                <span class="text-muted" style="font-size:0.75rem;">Unpaid / partial bill amounts</span>
            </div>
        </div>
    </div>

    {{-- Channel Liquidity Balances --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <div>
                <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">Account Liquidity Balances by Channel</h5>
                <p class="text-muted small mb-0 mt-1">Real-time cumulative net position per financial channel</p>
            </div>
        </div>
        <div class="card-body p-3">
            @php
                $channelMeta = [
                    'cash' => [
                        'label' => 'Cash in Hand',
                        'accent' => '#10b981',
                        'bg' => 'rgba(16, 185, 129, 0.1)',
                        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>',
                    ],
                    'bank' => [
                        'label' => 'Bank Account',
                        'accent' => '#3b82f6',
                        'bg' => 'rgba(59, 130, 246, 0.1)',
                        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" /></svg>',
                    ],
                    'bkash' => [
                        'label' => 'bKash',
                        'accent' => '#e2136e',
                        'bg' => 'rgba(226, 19, 110, 0.1)',
                        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>',
                    ],
                    'nagad' => [
                        'label' => 'Nagad',
                        'accent' => '#f7941d',
                        'bg' => 'rgba(247, 148, 29, 0.1)',
                        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" /></svg>',
                    ],
                    'rocket' => [
                        'label' => 'Rocket',
                        'accent' => '#8c3494',
                        'bg' => 'rgba(140, 52, 148, 0.1)',
                        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>',
                    ],
                ];
            @endphp
            <div class="row g-3">
                @foreach($channelBalances as $channel => $balance)
                @php
                    $meta = $channelMeta[$channel] ?? [
                        'label' => ucfirst($channel),
                        'accent' => '#6366f1',
                        'bg' => 'rgba(99, 102, 241, 0.1)',
                        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>',
                    ];
                    $isNegative = ($balance < 0);
                @endphp
                <div class="col-lg-2-4 col-md-4 col-sm-6 col-12">
                    <div class="p-3 rounded h-100 d-flex flex-column justify-content-between" style="background:var(--bg-surface-elevated, rgba(255,255,255,0.03)); border:1px solid {{ $isNegative ? 'rgba(239, 68, 68, 0.4)' : 'var(--border-subtle)' }}; border-radius:10px;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-semibold text-main">{{ $meta['label'] }}</span>
                            <div style="width:28px; height:28px; border-radius:6px; background:{{ $meta['bg'] }}; color:{{ $meta['accent'] }}; display:flex; align-items:center; justify-content:center;">
                                {!! $meta['icon'] !!}
                            </div>
                        </div>
                        <div>
                            <div class="font-mono fw-bold {{ $isNegative ? 'text-danger' : 'text-main' }}" style="font-size:1.15rem; letter-spacing:-0.01em;">
                                ৳{{ number_format($balance, 2) }}
                            </div>
                            <div class="mt-1" style="font-size:0.72rem;">
                                @if($isNegative)
                                    <span class="text-danger fw-semibold">Overdrawn / Deficit</span>
                                @else
                                    <span class="text-muted">Available Liquidity</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Categories Breakdown Grid --}}
    <div class="row g-3">
        <div class="col-md-6 col-12">
            <div class="card h-100" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
                    <h5 class="card-title mb-0 text-success" style="font-size:0.98rem; font-weight:600;">
                        Income by Category
                    </h5>
                    <span class="badge bg-success-subtle text-success">{{ $incomeCategories->count() }} Categories</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0" style="font-size:0.84rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th class="text-end">Amount (৳)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($incomeCategories as $ic)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-main">{{ $ic->category?->name ?? 'Uncategorized' }}</div>
                                </td>
                                <td class="text-end font-mono text-success fw-bold">৳{{ number_format($ic->total_amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-4">No income categorized in this period.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-12">
            <div class="card h-100" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
                    <h5 class="card-title mb-0 text-danger" style="font-size:0.98rem; font-weight:600;">
                        Expense by Category
                    </h5>
                    <span class="badge bg-danger-subtle text-danger">{{ $expenseCategories->count() }} Categories</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0" style="font-size:0.84rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th class="text-end">Amount (৳)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenseCategories as $ec)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-main">{{ $ec->category?->name ?? 'Uncategorized' }}</div>
                                </td>
                                <td class="text-end font-mono text-danger fw-bold">৳{{ number_format($ec->total_amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-4">No expenses categorized in this period.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
