@extends('layouts.app')

@section('title', __('navigation.account_statements'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.account_statements') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Comprehensive chronological ledger of real credits, debits, and running balances</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.finance.statements.print', request()->query()) }}" target="_blank" class="rd-btn rd-btn-outline" id="print-statement-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Print Statement</span>
            </a>
            <a href="{{ route('admin.finance.statements.export', request()->query()) }}" class="rd-btn rd-btn-primary" id="export-statement-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.finance.statements') }}" class="row g-2 align-items-end" id="statement-filter-form">
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">Account Channel</label>
                    <select name="method" class="form-select form-select-sm">
                        <option value="">All Accounts</option>
                        @foreach($supportedAccounts as $accKey => $accLabel)
                            <option value="{{ $accKey }}" {{ $method === $accKey ? 'selected' : '' }}>{{ $accLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <label class="form-label small text-muted mb-1">Transaction Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="all" {{ $type === 'all' ? 'selected' : '' }}>All Transactions</option>
                        <option value="customer_payment" {{ $type === 'customer_payment' ? 'selected' : '' }}>Customer Payments</option>
                        <option value="recharge" {{ $type === 'recharge' ? 'selected' : '' }}>Recharges & Renewals</option>
                        <option value="installation" {{ $type === 'installation' ? 'selected' : '' }}>Installation Fees</option>
                        <option value="income" {{ $type === 'income' ? 'selected' : '' }}>All Incomes (Credits)</option>
                        <option value="expense" {{ $type === 'expense' ? 'selected' : '' }}>Operational Expenses (Debits)</option>
                        <option value="transfer" {{ $type === 'transfer' ? 'selected' : '' }}>Fund Transfers</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label small text-muted mb-1">Search Ledger</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-transparent border-end-0" style="border-color:var(--border-subtle); color:var(--text-muted);">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input type="text" name="search" class="form-control form-control-sm border-start-0" placeholder="Txn #, party, notes..." value="{{ $search }}" id="statement-search-input">
                    </div>
                </div>
                <div class="col-lg-1 col-md-2 col-sm-3">
                    <label class="form-label small text-muted mb-1">Per Page</label>
                    <select name="per_page" class="form-select form-select-sm" onchange="document.getElementById('statement-filter-form').submit();">
                        <option value="25" {{ ($perPage ?? 25) == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ ($perPage ?? 25) == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ ($perPage ?? 25) == 100 ? 'selected' : '' }}>100</option>
                    </select>
                </div>
                <div class="col-lg-1 col-md-6 col-sm-3 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100" id="filter-statement-btn" title="Apply Filter">
                        Filter
                    </button>
                    <a href="{{ route('admin.finance.statements') }}" class="btn btn-sm btn-light border" title="Reset Filters">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Statement Financial Balance Metrics --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded h-100" style="background:var(--bg-card); border:1px solid var(--border-subtle); display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <span class="text-muted small fw-semibold">Opening Balance</span>
                    <h3 class="mt-1 mb-0 font-mono" style="color:var(--text-main); font-weight:700;">৳{{ number_format($openingBalance, 2) }}</h3>
                </div>
                <span class="text-muted mt-2" style="font-size:0.75rem;">Prior to {{ Carbon\Carbon::parse($startDate)->format('d M, Y') }}</span>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded h-100" style="background:rgba(16, 185, 129, 0.08); border:1px solid rgba(16, 185, 129, 0.25); display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <span class="text-success small fw-semibold">Total Credit (Inflows)</span>
                    <h3 class="mt-1 mb-0 font-mono text-success" style="font-weight:700;">৳{{ number_format($totalCredit, 2) }}</h3>
                </div>
                <span class="text-muted mt-2" style="font-size:0.75rem;">Revenue &amp; Inflows in period</span>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded h-100" style="background:rgba(239, 68, 68, 0.08); border:1px solid rgba(239, 68, 68, 0.25); display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <span class="text-danger small fw-semibold">Total Debit (Outflows)</span>
                    <h3 class="mt-1 mb-0 font-mono text-danger" style="font-weight:700;">৳{{ number_format($totalDebit, 2) }}</h3>
                </div>
                <span class="text-muted mt-2" style="font-size:0.75rem;">Expenses &amp; Outflows in period</span>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            @if($closingBalance >= 0)
            <div class="p-3 rounded h-100" style="background:rgba(16, 185, 129, 0.08); border:1px solid rgba(16, 185, 129, 0.25); display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <span class="text-success small fw-semibold">Closing Balance</span>
                    <h3 class="mt-1 mb-0 font-mono text-success" style="font-weight:700;">৳{{ number_format($closingBalance, 2) }}</h3>
                </div>
                <span class="text-muted mt-2" style="font-size:0.75rem;">As of {{ Carbon\Carbon::parse($endDate)->format('d M, Y') }}</span>
            </div>
            @else
            <div class="p-3 rounded h-100" style="background:rgba(239, 68, 68, 0.08); border:1px solid rgba(239, 68, 68, 0.25); display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                    <span class="text-danger small fw-semibold">Closing Balance (Deficit)</span>
                    <h3 class="mt-1 mb-0 font-mono text-danger" style="font-weight:700;">৳{{ number_format($closingBalance, 2) }}</h3>
                </div>
                <span class="text-muted mt-2" style="font-size:0.75rem;">As of {{ Carbon\Carbon::parse($endDate)->format('d M, Y') }}</span>
            </div>
            @endif
        </div>
    </div>

    {{-- Statement Transactions Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px; overflow:hidden;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <h5 class="card-title mb-0" style="font-size:1.05rem;">
                Account Activity Ledger
                <span class="badge bg-secondary ms-2">{{ $paginatedTransactions->total() }} Records</span>
            </h5>
            <div class="d-flex align-items-center gap-2">
                @if(!empty($search))
                    <span class="badge bg-info text-dark" style="font-size:0.72rem;">Filtered: "{{ $search }}"</span>
                @endif
                <span class="text-muted" style="font-size:0.78rem;">Chronological Running Balance</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light" style="background:var(--bg-muted); border-bottom:1px solid var(--border-subtle);">
                    <tr>
                        <th style="font-size:0.78rem; width:100px;">Date</th>
                        <th style="font-size:0.78rem;">Txn #</th>
                        <th style="font-size:0.78rem;">Type</th>
                        <th style="font-size:0.78rem;">Party / Customer</th>
                        <th style="font-size:0.78rem;">Channel</th>
                        <th style="font-size:0.78rem;">Ref / Notes</th>
                        <th style="font-size:0.78rem; text-align:right;">Debit (৳)</th>
                        <th style="font-size:0.78rem; text-align:right;">Credit (৳)</th>
                        <th style="font-size:0.78rem; text-align:right;">Running Bal (৳)</th>
                        <th style="font-size:0.78rem; text-align:center; width:90px;">Source</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paginatedTransactions as $tx)
                    <tr>
                        <td class="font-mono small text-muted">{{ $tx['date'] }}</td>
                        <td>
                            <span class="fw-semibold font-mono small text-main">{{ $tx['transaction_number'] }}</span>
                        </td>
                        <td>
                            @if($tx['type'] === 'income')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981;">Income</span>
                            @elseif($tx['type'] === 'customer_payment')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981;">Payment</span>
                            @elseif($tx['type'] === 'recharge')
                                <span class="badge" style="background:rgba(6,182,212,0.15); color:#06b6d4;">Recharge</span>
                            @elseif($tx['type'] === 'installation')
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b;">Installation</span>
                            @elseif($tx['type'] === 'expense')
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444;">Expense</span>
                            @else
                                <span class="badge" style="background:rgba(59,130,246,0.15); color:#3b82f6;">Transfer</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($tx['customer_url']))
                                <a href="{{ $tx['customer_url'] }}" style="text-decoration:none; color:var(--primary-light, #6366f1); font-weight:600;" class="small hover-underline">
                                    {{ $tx['party'] }}
                                </a>
                            @else
                                <div class="small fw-semibold text-main">{{ $tx['party'] }}</div>
                            @endif
                            <div class="text-muted" style="font-size:0.72rem;">{{ $tx['category'] }}</div>
                        </td>
                        <td>
                            <span class="badge" style="background:rgba(255,255,255,0.06); color:var(--text-main); border:1px solid var(--border-subtle); font-size:0.72rem;">
                                {{ strtoupper($tx['method']) }}
                            </span>
                        </td>
                        <td>
                            <div class="text-truncate small" style="max-width:220px;" title="{{ $tx['description'] }}">
                                {{ $tx['description'] }}
                            </div>
                            @if(!empty($tx['reference']) && $tx['reference'] !== '—')
                                <span class="text-muted font-mono" style="font-size:0.7rem;">Ref: {{ $tx['reference'] }}</span>
                            @endif
                        </td>
                        <td class="text-end font-mono">
                            @if($tx['debit'] > 0)
                                <span style="color:#ef4444; font-weight:600;">৳{{ number_format($tx['debit'], 2) }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-end font-mono">
                            @if($tx['credit'] > 0)
                                <span style="color:#10b981; font-weight:600;">৳{{ number_format($tx['credit'], 2) }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-end font-mono">
                            @if($tx['balance'] > 0)
                                <span style="color:#10b981; font-weight:700;">৳{{ number_format($tx['balance'], 2) }}</span>
                            @elseif($tx['balance'] < 0)
                                <span style="color:#ef4444; font-weight:700;">৳{{ number_format($tx['balance'], 2) }}</span>
                            @else
                                <span class="text-muted" style="font-weight:600;">৳0.00</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if(!empty($tx['source_url']))
                                <a href="{{ $tx['source_url'] }}" class="rd-btn rd-btn-outline rd-btn-xs" style="font-size:0.7rem; padding:0.18rem 0.45rem; text-decoration:none; display:inline-flex; align-items:center; gap:0.25rem;" title="View Source Record">
                                    <span>{{ $tx['source_label'] }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            @else
                                <span class="text-muted" style="font-size:0.75rem;">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5">
                            <div class="text-muted">
                                <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="mb-2 opacity-50">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <p class="mb-1 fw-semibold">No financial transactions found.</p>
                                <p class="small text-muted mb-3">No ledger records matched the selected date range, account channel, or search filter.</p>
                                <a href="{{ route('admin.finance.statements') }}" class="rd-btn rd-btn-outline rd-btn-sm">Reset Filters</a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($paginatedTransactions->total() > 0)
        <div class="card-footer bg-transparent py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-muted">
                Showing {{ $paginatedTransactions->firstItem() ?? 0 }} to {{ $paginatedTransactions->lastItem() ?? 0 }} of {{ $paginatedTransactions->total() }} entries
            </div>
            @if($paginatedTransactions->hasPages())
            <div>
                {{ $paginatedTransactions->appends(request()->query())->links() }}
            </div>
            @endif
        </div>
        @endif
    </div>

</div>
@endsection
