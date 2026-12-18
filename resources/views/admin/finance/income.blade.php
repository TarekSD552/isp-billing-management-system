@extends('layouts.app')

@section('title', __('billing.income_ledger'))

@section('content')
<div class="inc-page-container">

    {{-- ===== 1. PAGE HEADER ===== --}}
    <div class="inc-page-header">
        <div class="inc-header-left">
            <div class="inc-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('billing.income_ledger') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">{{ __('billing.income_ledger_subtitle') }}</p>
            </div>
        </div>
        <div class="inc-header-actions">
            @if(auth()->user()?->hasPermission('finance.manage'))
            <button type="button" class="rd-btn rd-btn-primary" onclick="openModal('recordIncomeModal')" id="record-income-btn">
                <span>+ {{ __('billing.add_income') }}</span>
            </button>
            @endif
            <a href="{{ route('admin.finance.summary') }}" class="rd-btn rd-btn-outline" id="view-summary-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
                <span>{{ __('billing.financial_summary') }}</span>
            </a>
        </div>
    </div>

    {{-- ===== 2. INCOME SUMMARY CARDS (3 COLUMNS) ===== --}}
    <div class="inc-stats-grid mb-4">
        {{-- Card 1: TODAY'S INCOME --}}
        <div class="rd-stat-card inc-card-today">
            <div class="stat-header">
                <span class="stat-title">Today's Income</span>
                <div class="stat-icon-box accent-green">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-emerald">৳{{ number_format($todayIncome, 2) }}</div>
            <div class="stat-subtext">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13" style="opacity:0.7;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                </svg>
                <span>{{ date('d M, Y') }}</span>
            </div>
        </div>

        {{-- Card 2: MONTH-TO-DATE --}}
        <div class="rd-stat-card inc-card-month">
            <div class="stat-header">
                <span class="stat-title">Month-to-Date</span>
                <div class="stat-icon-box accent-purple">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-white">৳{{ number_format($monthIncome, 2) }}</div>
            <div class="stat-subtext">
                <span class="inc-pulse-dot accent-purple-dot"></span>
                <span>{{ date('F Y') }} total revenue</span>
            </div>
        </div>

        {{-- Card 3: YEAR-TO-DATE --}}
        <div class="rd-stat-card inc-card-year">
            <div class="stat-header">
                <span class="stat-title">Year-to-Date</span>
                <div class="stat-icon-box accent-cyan">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-cyan">৳{{ number_format($yearIncome, 2) }}</div>
            <div class="stat-subtext">
                <span class="inc-pulse-dot accent-cyan-dot"></span>
                <span>Annual collections ({{ date('Y') }})</span>
            </div>
        </div>
    </div>

    {{-- ===== 3. FILTER CARD ===== --}}
    <div class="rd-card mb-4">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                </svg>
                <span>Filter Income</span>
            </div>
            @if(request()->hasAny(['search','category_id','method','start_date','end_date']))
                <a href="{{ route('admin.income.index') }}" class="rd-btn rd-btn-outline rd-btn-sm filter-reset-btn" id="clear-filters-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Reset</span>
                </a>
            @endif
        </div>
        <div class="rd-card-body filter-card-body">
            <form method="GET" action="{{ route('admin.income.index') }}" id="income-filter-form" class="inc-filter-form">
                <div class="filter-field-search">
                    <label class="rd-label" for="search">Search</label>
                    <div class="search-input-wrap">
                        <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <input type="text" id="search" name="search" value="{{ request('search') }}" class="rd-input" placeholder="Txn #, reference, description, customer...">
                    </div>
                </div>
                <div class="filter-field-cat">
                    <label class="rd-label" for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="rd-select">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field-method">
                    <label class="rd-label" for="method">Payment Method</label>
                    <select id="method" name="method" class="rd-select">
                        <option value="">All Methods</option>
                        <option value="cash"   {{ request('method')==='cash'   ? 'selected':'' }}>Cash</option>
                        <option value="bkash"  {{ request('method')==='bkash'  ? 'selected':'' }}>bKash</option>
                        <option value="nagad"  {{ request('method')==='nagad'  ? 'selected':'' }}>Nagad</option>
                        <option value="rocket" {{ request('method')==='rocket' ? 'selected':'' }}>Rocket</option>
                        <option value="bank"   {{ request('method')==='bank'   ? 'selected':'' }}>Bank</option>
                    </select>
                </div>
                <div class="filter-field-date">
                    <label class="rd-label" for="start_date">From Date</label>
                    <input type="date" id="start_date" name="start_date" value="{{ request('start_date') }}" class="rd-input font-mono">
                </div>
                <div class="filter-field-date">
                    <label class="rd-label" for="end_date">To Date</label>
                    <input type="date" id="end_date" name="end_date" value="{{ request('end_date') }}" class="rd-input font-mono">
                </div>
                <div class="filter-field-actions">
                    <button type="submit" class="rd-btn rd-btn-primary" id="income-filter-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    @if(request()->hasAny(['search','category_id','method','start_date','end_date']))
                        <a href="{{ route('admin.income.index') }}" class="rd-btn rd-btn-outline filter-reset-icon-btn" title="Reset Filters">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ===== 4. INCOME TRANSACTIONS TABLE ===== --}}
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:#34d399;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" />
                </svg>
                <span>Income Transactions</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if(request()->hasAny(['search','category_id','method','start_date','end_date']))
                    <span class="inc-count-pill inc-count-pill-filtered">
                        Filtered: ৳{{ number_format($totalFiltered, 2) }}
                    </span>
                @endif
                <span class="inc-count-pill">
                    {{ number_format($incomes->total()) }} record(s)
                </span>
            </div>
        </div>
        <div class="rd-card-body p-0">
            <div class="table-responsive inc-table-responsive">
                <table class="inc-table">
                    <colgroup>
                        <col class="col-inc-txnid">
                        <col class="col-inc-cat">
                        <col class="col-inc-sub">
                        <col class="col-inc-method">
                        <col class="col-inc-ref">
                        <col class="col-inc-desc">
                        <col class="col-inc-date">
                        <col class="col-inc-amount">
                        <col class="col-inc-actions">
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="col-inc-txnid">Txn #</th>
                            <th class="col-inc-cat">Category</th>
                            <th class="col-inc-sub">Customer / Source</th>
                            <th class="col-inc-method">Method</th>
                            <th class="col-inc-ref">Reference</th>
                            <th class="col-inc-desc">Description</th>
                            <th class="col-inc-date">Date</th>
                            <th class="col-inc-amount text-end">Amount</th>
                            <th class="col-inc-actions text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomes as $inc)
                            <tr class="inc-table-row">
                                <td class="font-mono inc-cell-txnid" title="{{ $inc->transaction_number }}">
                                    <span>{{ $inc->transaction_number }}</span>
                                </td>
                                <td>
                                    @php
                                        $catName = $inc->category->name ?? 'General';
                                        $isSub = str_contains(strtolower($catName), 'subscription');
                                        $catBadgeClass = $isSub ? 'inc-cat-subscription' : 'inc-cat-other';
                                    @endphp
                                    <span class="inc-badge {{ $catBadgeClass }}" title="{{ $catName }}">
                                        {{ $catName }}
                                    </span>
                                </td>
                                <td>
                                    @if($inc->customer)
                                        <div class="inc-cust-name" title="{{ $inc->customer->full_name }}">{{ $inc->customer->full_name }}</div>
                                        <div class="inc-cust-code font-mono" title="{{ $inc->customer->customer_code }}">{{ $inc->customer->customer_code }}</div>
                                    @else
                                        <span class="inc-direct-source" title="Direct Income Entry">Direct Entry</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $m = strtolower($inc->payment_method);
                                        $mc = match($m) {
                                            'bkash' => 'pay-method-bkash',
                                            'nagad' => 'pay-method-nagad',
                                            'rocket' => 'pay-method-rocket',
                                            'bank' => 'pay-method-bank',
                                            default => 'pay-method-cash'
                                        };
                                    @endphp
                                    <span class="rd-badge {{ $mc }} inc-method-badge" title="Payment Method: {{ $inc->payment_method }}">{{ $inc->payment_method }}</span>
                                </td>
                                <td class="font-mono inc-cell-ref" title="{{ $inc->reference ?: '—' }}">
                                    <span>{{ $inc->reference ?: '—' }}</span>
                                </td>
                                <td class="inc-cell-desc" title="{{ $inc->description ?: '—' }}">
                                    <span>{{ $inc->description ?: '—' }}</span>
                                </td>
                                <td class="inc-cell-date" title="{{ $inc->transaction_date ? $inc->transaction_date->format('d M, Y') : '—' }}">
                                    {{ $inc->transaction_date ? $inc->transaction_date->format('d M, Y') : '—' }}
                                </td>
                                <td class="inc-cell-amount font-mono" title="৳{{ number_format($inc->amount, 2) }}">
                                    +৳{{ number_format($inc->amount, 2) }}
                                </td>
                                <td class="text-end inc-cell-actions">
                                    @if($inc->payment_id)
                                        <span class="inc-protected-badge" title="Customer payment entry cannot be deleted directly. Void payment instead.">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="11" height="11">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                            </svg>
                                            <span>Protected</span>
                                        </span>
                                    @else
                                        @if(auth()->user()?->hasPermission('finance.manage'))
                                        <form action="{{ route('admin.income.destroy', $inc) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this income record? This cannot be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm inc-delete-btn" title="Delete Income Record">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                </svg>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                        @else
                                        <span class="text-xs text-muted">—</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="inc-empty-cell">
                                    <div class="inc-empty-state">
                                        <div class="empty-icon-wrap">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="38" height="38">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.4" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </div>
                                        <h4 class="empty-title">No Income Records Found</h4>
                                        <p class="empty-desc">No financial transactions match your current search and filter criteria.</p>
                                        @if(request()->hasAny(['search','category_id','method','start_date','end_date']))
                                            <a href="{{ route('admin.income.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="margin-top:0.5rem;">
                                                Clear Active Filters
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($incomes->hasPages())
            <div class="rd-card-footer" style="display:flex;justify-content:flex-end;">
                {{ $incomes->appends(request()->query())->links() }}
            </div>
        @endif
    </div>

</div>

{{-- ===== 5. RECORD NON-SUBSCRIPTION INCOME MODAL ===== --}}
@if(auth()->user()?->hasPermission('finance.manage'))
<div class="inc-modal-backdrop" id="recordIncomeModal" onclick="handleBackdropClick(event, 'recordIncomeModal')">
    <div class="inc-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-income-title">
        
        {{-- Modal Header --}}
        <div class="inc-modal-header">
            <div class="d-flex align-items-center gap-3">
                <div class="inc-modal-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="modal-title" id="modal-income-title" style="margin-bottom:0.15rem;font-size:1.1rem;font-weight:700;color:var(--text-main);">Record Non-Subscription Income</h3>
                    <p class="modal-subtitle" style="margin:0;font-size:0.78rem;color:var(--text-dim);">Log router sales, optical cable charges, or miscellaneous income</p>
                </div>
            </div>
            <button type="button" class="inc-modal-close-btn" onclick="closeModal('recordIncomeModal')" aria-label="Close dialog">&times;</button>
        </div>

        {{-- Form --}}
        <form action="{{ route('admin.income.store') }}" method="POST" id="record-income-form">
            @csrf
            
            <div class="inc-modal-body">
                {{-- Form Validation Errors --}}
                @if ($errors->any())
                    <div class="inc-error-banner mb-3">
                        <div class="inc-error-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div style="flex:1;">
                            <div class="inc-error-title">Please correct the following errors:</div>
                            <ul class="inc-error-list">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                {{-- Income Category --}}
                <div class="rd-form-group mb-3">
                    <label class="rd-label" for="modal_inc_category">
                        Income Category <span class="inc-required">*</span>
                    </label>
                    <div class="inc-select-wrap">
                        <select id="modal_inc_category" name="category_id" class="rd-select" required>
                            <option value="">— Select Category —</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Amount (৳) --}}
                <div class="rd-form-group mb-3">
                    <label class="rd-label" for="modal_inc_amount">
                        Amount (৳) <span class="inc-required">*</span>
                    </label>
                    <div class="inc-currency-wrap">
                        <span class="inc-currency-badge">৳</span>
                        <input type="number" step="0.01" min="0.01" id="modal_inc_amount" name="amount"
                            value="{{ old('amount') }}"
                            class="rd-input inc-currency-input font-mono"
                            placeholder="0.00" required>
                    </div>
                </div>

                {{-- Two-column Grid: Payment Channel & Date --}}
                <div class="inc-modal-grid-2 mb-3">
                    <div class="rd-form-group mb-0">
                        <label class="rd-label" for="modal_inc_method">
                            Payment Channel <span class="inc-required">*</span>
                        </label>
                        <select id="modal_inc_method" name="payment_method" class="rd-select" required>
                            <option value="cash"   {{ old('payment_method') === 'cash'   ? 'selected' : '' }}>Cash Collection</option>
                            <option value="bkash"  {{ old('payment_method') === 'bkash'  ? 'selected' : '' }}>bKash</option>
                            <option value="nagad"  {{ old('payment_method') === 'nagad'  ? 'selected' : '' }}>Nagad</option>
                            <option value="rocket" {{ old('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                            <option value="bank"   {{ old('payment_method') === 'bank'   ? 'selected' : '' }}>Bank Deposit</option>
                        </select>
                    </div>
                    <div class="rd-form-group mb-0">
                        <label class="rd-label" for="modal_inc_date">
                            Payment Date <span class="inc-required">*</span>
                        </label>
                        <input type="date" id="modal_inc_date" name="transaction_date"
                            value="{{ old('transaction_date', date('Y-m-d')) }}"
                            class="rd-input font-mono" required>
                    </div>
                </div>

                {{-- Reference / Receipt # --}}
                <div class="rd-form-group mb-3">
                    <label class="rd-label" for="modal_inc_ref">Reference / Receipt #</label>
                    <input type="text" id="modal_inc_ref" name="reference"
                        value="{{ old('reference') }}"
                        class="rd-input font-mono"
                        placeholder="e.g. REC-2026-0042, voucher, or bank ref">
                </div>

                {{-- Description / Particulars --}}
                <div class="rd-form-group mb-0">
                    <label class="rd-label" for="modal_inc_desc">Description / Particulars</label>
                    <textarea id="modal_inc_desc" name="description" rows="2" class="rd-textarea"
                        placeholder="Optional remarks, e.g. Sold TP-Link Archer C6 router or drop fiber patch cable...">{{ old('description') }}</textarea>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="inc-modal-footer">
                <button type="button" class="rd-btn rd-btn-ghost" onclick="closeModal('recordIncomeModal')">
                    Cancel
                </button>
                <button type="submit" class="rd-btn rd-btn-success" id="save-income-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>Save Income Record</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ===== PAGE-SCOPED STYLES ===== --}}
<style>
/* Page Container */
.inc-page-container {
    max-width: 100%;
}

/* Page Header */
.inc-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.inc-header-left {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.inc-header-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35));
    border: 1px solid rgba(16, 185, 129, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #34d399;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(16, 185, 129, 0.2);
}

.inc-header-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    flex-wrap: wrap;
}

.inc-header-actions .rd-btn {
    height: 42px;
    padding: 0 1.15rem;
    font-size: 0.88rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* 3-Column Summary Cards Grid */
.inc-stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.25rem;
}

.inc-card-today  { border-color: rgba(16, 185, 129, 0.25) !important; }
.inc-card-month  { border-color: rgba(99, 102, 241, 0.25) !important; }
.inc-card-year   { border-color: rgba(6, 182, 212, 0.25) !important; }

.accent-green {
    background: rgba(16, 185, 129, 0.12);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.accent-purple {
    background: rgba(99, 102, 241, 0.12);
    color: #818cf8;
    border: 1px solid rgba(99, 102, 241, 0.25);
}

.accent-cyan {
    background: rgba(6, 182, 212, 0.12);
    color: #22d3ee;
    border: 1px solid rgba(6, 182, 212, 0.25);
}

.text-cyan { color: #22d3ee !important; }

.inc-pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}
.accent-purple-dot { background: #818cf8; box-shadow: 0 0 6px rgba(129, 140, 248, 0.6); }
.accent-cyan-dot   { background: #22d3ee; box-shadow: 0 0 6px rgba(34, 211, 238, 0.6); }

/* Filter Layout */
.filter-card-body {
    padding: 1.25rem 1.5rem;
}

.inc-filter-form {
    display: grid;
    grid-template-columns: 2fr 1.2fr 1.1fr 1fr 1fr auto;
    gap: 0.85rem;
    align-items: flex-end;
}

.search-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.search-icon {
    position: absolute;
    left: 0.85rem;
    color: var(--text-dim);
    pointer-events: none;
}

.search-input-wrap .rd-input {
    padding-left: 2.35rem;
}

.filter-field-actions {
    display: flex;
    gap: 0.4rem;
    align-items: center;
}

.filter-field-actions .rd-btn {
    height: 38px;
    padding: 0 1rem;
    font-size: 0.84rem;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.filter-reset-icon-btn {
    padding: 0 0.65rem !important;
    color: #f87171 !important;
    border-color: rgba(239, 68, 68, 0.3) !important;
    background: rgba(239, 68, 68, 0.08) !important;
}

.filter-reset-icon-btn:hover {
    background: rgba(239, 68, 68, 0.18) !important;
    border-color: rgba(239, 68, 68, 0.5) !important;
}

.filter-reset-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.25rem 0.65rem;
    font-size: 0.76rem;
    color: #f87171 !important;
    border-color: rgba(239, 68, 68, 0.3) !important;
    background: rgba(239, 68, 68, 0.08) !important;
}

/* Header count pill */
.inc-count-pill {
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--text-muted);
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.25rem 0.65rem;
    border-radius: 9999px;
}

.inc-count-pill-filtered {
    background: rgba(16, 185, 129, 0.1);
    border-color: rgba(16, 185, 129, 0.25);
    color: #34d399;
}

/* Card Body Flush for Table */
.rd-card-body.p-0 {
    padding: 0 !important;
}

.table-responsive.inc-table-responsive {
    width: 100%;
    max-width: 100%;
}

/* Column Distribution (Totals exactly 100%) */
.col-inc-txnid   { width: 13.5%; }
.col-inc-cat     { width: 11.0%; }
.col-inc-sub     { width: 15.0%; }
.col-inc-method  { width: 7.5%; }
.col-inc-ref     { width: 9.0%; }
.col-inc-desc    { width: 13.5%; }
.col-inc-date    { width: 9.5%; }
.col-inc-amount  { width: 9.5%; text-align: right; }
.col-inc-actions { width: 11.5%; text-align: right; }

/* Desktop Viewport Rules (min-width: 1025px) */
@media (min-width: 1025px) {
    .table-responsive.inc-table-responsive {
        overflow-x: hidden !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    .inc-table {
        table-layout: fixed !important;
        width: 100% !important;
        max-width: 100% !important;
    }
}

/* Income Table */
.inc-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.82rem;
    box-sizing: border-box;
}

.inc-table thead th {
    background: rgba(15, 23, 42, 0.75);
    color: var(--text-dim);
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.65rem 0.45rem;
    border-bottom: 1px solid var(--border-subtle);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    box-sizing: border-box;
}

.inc-table thead th.col-inc-actions {
    overflow: visible;
    text-overflow: clip;
}

.inc-table tbody td {
    padding: 0.55rem 0.45rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
    vertical-align: middle;
    overflow: hidden;
    box-sizing: border-box;
}

.inc-table thead th:first-child,
.inc-table tbody td:first-child {
    padding-left: 0.85rem;
}

.inc-table thead th:last-child,
.inc-table tbody td:last-child {
    padding-right: 0.85rem;
}

.inc-table-row:hover td {
    background: rgba(255, 255, 255, 0.025);
}

.inc-cell-txnid {
    font-weight: 600;
    color: var(--primary-light);
    font-size: 0.78rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.inc-cell-txnid span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.inc-badge {
    display: inline-block;
    padding: 0.18rem 0.45rem;
    font-size: 0.7rem;
    font-weight: 600;
    border-radius: 5px;
    letter-spacing: 0.02em;
    white-space: nowrap;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    vertical-align: middle;
}

.inc-cat-subscription {
    background: rgba(99, 102, 241, 0.12);
    border: 1px solid rgba(99, 102, 241, 0.3);
    color: #a5b4fc;
}

.inc-cat-other {
    background: rgba(6, 182, 212, 0.12);
    border: 1px solid rgba(6, 182, 212, 0.3);
    color: #67e8f9;
}

.inc-cust-name {
    font-weight: 600;
    color: var(--text-main);
    font-size: 0.8rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
    display: block;
}

.inc-cust-code {
    font-size: 0.69rem;
    color: var(--text-dim);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
    display: block;
}

.inc-direct-source {
    font-size: 0.78rem;
    color: var(--text-dim);
    font-style: italic;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
    display: block;
}

.inc-method-badge {
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 0.18rem 0.45rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
    display: inline-block;
}

.inc-cell-ref {
    color: var(--text-muted);
    font-size: 0.76rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.inc-cell-ref span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.inc-cell-desc {
    color: var(--text-muted);
    font-size: 0.78rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.inc-cell-desc span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.inc-cell-date {
    color: var(--text-muted);
    font-size: 0.76rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.inc-cell-amount {
    font-size: 0.84rem;
    font-weight: 700;
    color: #34d399 !important;
    text-align: right;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.inc-cell-actions {
    text-align: right;
    white-space: nowrap;
}

.inc-protected-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    font-size: 0.68rem;
    font-weight: 600;
    color: #94a3b8;
    background: rgba(148, 163, 184, 0.08);
    border: 1px solid rgba(148, 163, 184, 0.22);
    border-radius: 5px;
    padding: 0.18rem 0.4rem;
    white-space: nowrap;
}

.inc-delete-btn {
    padding: 0.18rem 0.45rem;
    font-size: 0.72rem;
    color: #f87171 !important;
    border-color: rgba(239, 68, 68, 0.3) !important;
    background: rgba(239, 68, 68, 0.06) !important;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    white-space: nowrap;
    border-radius: 5px;
}

.inc-delete-btn:hover {
    background: rgba(239, 68, 68, 0.16) !important;
    border-color: rgba(239, 68, 68, 0.5) !important;
}

.text-end {
    text-align: right !important;
}

.inc-empty-cell {
    padding: 4rem 1.5rem !important;
    text-align: center;
}

.inc-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
}

.empty-icon-wrap {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid var(--border-subtle);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-dim);
    margin-bottom: 0.5rem;
}

.empty-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--text-main);
    margin: 0;
}

.empty-desc {
    font-size: 0.82rem;
    color: var(--text-dim);
    max-width: 360px;
    margin: 0;
}

/* =================================================
   MODAL STYLES
   ================================================= */
.inc-modal-backdrop {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(7, 11, 20, 0.8);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 1050;
    align-items: center;
    justify-content: center;
    padding: 1.25rem;
    opacity: 0;
    transition: opacity 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.inc-modal-backdrop.active {
    display: flex;
    opacity: 1;
}

.inc-modal-dialog {
    background: #0f172a;
    border: 1px solid rgba(99, 102, 241, 0.3);
    border-radius: 16px;
    width: 100%;
    max-width: 500px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7), 0 0 30px rgba(99, 102, 241, 0.15);
    transform: scale(0.96);
    transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
}

.inc-modal-backdrop.active .inc-modal-dialog {
    transform: scale(1);
}

.inc-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--border-subtle);
    background: rgba(15, 23, 42, 0.5);
}

.inc-modal-icon-badge {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.18), rgba(5, 150, 105, 0.32));
    border: 1px solid rgba(16, 185, 129, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #34d399;
    flex-shrink: 0;
}

.inc-modal-close-btn {
    background: none;
    border: none;
    color: var(--text-dim);
    font-size: 1.4rem;
    cursor: pointer;
    line-height: 1;
    padding: 0.25rem 0.5rem;
    border-radius: 6px;
    transition: var(--transition-base);
}

.inc-modal-close-btn:hover {
    color: var(--text-main);
    background: rgba(255, 255, 255, 0.08);
}

.inc-modal-body {
    padding: 1.25rem 1.5rem;
}

.inc-modal-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.85rem;
}

.inc-currency-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.inc-currency-badge {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    font-weight: 700;
    color: #34d399;
    background: rgba(16, 185, 129, 0.12);
    border-right: 1px solid rgba(16, 185, 129, 0.25);
    border-top-left-radius: var(--radius-md);
    border-bottom-left-radius: var(--radius-md);
    pointer-events: none;
}

.inc-currency-input {
    padding-left: 2.85rem !important;
}

.inc-required {
    color: #f87171;
    font-weight: 700;
    margin-left: 2px;
}

.inc-error-banner {
    display: flex;
    gap: 0.75rem;
    align-items: flex-start;
    background: rgba(239, 68, 68, 0.08);
    border: 1px solid rgba(239, 68, 68, 0.3);
    border-radius: 8px;
    padding: 0.75rem 1rem;
    color: #f87171;
    font-size: 0.82rem;
}

.inc-error-icon {
    flex-shrink: 0;
    margin-top: 0.1rem;
}

.inc-error-title {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.inc-error-list {
    margin: 0;
    padding-left: 1.1rem;
    line-height: 1.5;
}

.inc-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
    border-top: 1px solid var(--border-subtle);
    background: rgba(10, 15, 29, 0.4);
}

.inc-modal-footer .rd-btn {
    height: 40px;
    padding: 0 1.25rem;
    font-size: 0.88rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* =================================================
   RESPONSIVE QUERIES
   ================================================= */
@media (max-width: 1200px) {
    .inc-filter-form {
        grid-template-columns: 1.5fr 1fr 1fr;
    }
}

@media (max-width: 1024px) {
    .table-responsive.inc-table-responsive {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }
    
    .inc-table {
        table-layout: auto !important;
        width: 100% !important;
        min-width: 860px !important;
    }
    
    .col-inc-txnid,
    .col-inc-cat,
    .col-inc-sub,
    .col-inc-method,
    .col-inc-ref,
    .col-inc-desc,
    .col-inc-date,
    .col-inc-amount,
    .col-inc-actions {
        width: auto !important;
    }
}

@media (max-width: 900px) {
    .inc-stats-grid {
        grid-template-columns: 1fr;
    }
    
    .inc-filter-form {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .inc-page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .inc-header-actions {
        width: 100%;
    }
    
    .inc-header-actions .rd-btn {
        flex: 1;
        justify-content: center;
    }
    
    .inc-filter-form {
        grid-template-columns: 1fr;
    }
    
    .inc-modal-grid-2 {
        grid-template-columns: 1fr;
    }
}
</style>

{{-- ===== JAVASCRIPT ===== --}}
<script>
function openModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) {
        el.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function handleBackdropClick(event, id) {
    if (event.target === document.getElementById(id)) {
        closeModal(id);
    }
}

// ESC key to close modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal('recordIncomeModal');
    }
});

// Auto-open modal if validation errors exist
@if($errors->any())
document.addEventListener('DOMContentLoaded', function() {
    openModal('recordIncomeModal');
});
@endif
</script>
@endsection
