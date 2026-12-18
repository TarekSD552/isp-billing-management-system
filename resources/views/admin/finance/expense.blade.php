@extends('layouts.app')

@section('title', __('billing.expense_ledger'))

@section('content')
<div class="exp-page-container">

    {{-- ===== 1. PAGE HEADER ===== --}}
    <div class="exp-page-header">
        <div class="exp-header-left">
            <div class="exp-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 12h-15m0 0l6.75 6.75M4.5 12l6.75-6.75" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('billing.expense_ledger') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">{{ __('billing.expense_ledger_subtitle') }}</p>
            </div>
        </div>
        <div class="exp-header-actions">
            @if(auth()->user()?->hasPermission('finance.manage'))
            <button type="button" class="rd-btn rd-btn-primary" onclick="openExpenseForm()" id="record-expense-btn">
                <span>+ {{ __('billing.add_expense') }}</span>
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

    {{-- ===== 2. EXPENSE SUMMARY CARDS (3 COLUMNS) ===== --}}
    <div class="exp-stats-grid mb-4">
        {{-- Card 1: TODAY'S EXPENDITURE --}}
        <div class="rd-stat-card exp-card-today">
            <div class="stat-header">
                <span class="stat-title">Today's Expenditure</span>
                <div class="stat-icon-box accent-coral">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 12h-15m0 0l6.75 6.75M4.5 12l6.75-6.75" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-coral">৳{{ number_format($todayExpense, 2) }}</div>
            <div class="stat-subtext">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13" style="opacity:0.7;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                </svg>
                <span>{{ date('d M, Y') }}</span>
            </div>
        </div>

        {{-- Card 2: MONTH-TO-DATE --}}
        <div class="rd-stat-card exp-card-month">
            <div class="stat-header">
                <span class="stat-title">Month-to-Date</span>
                <div class="stat-icon-box accent-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-white">৳{{ number_format($monthExpense, 2) }}</div>
            <div class="stat-subtext">
                <span class="exp-pulse-dot accent-amber-dot"></span>
                <span>{{ date('F Y') }} total outlays</span>
            </div>
        </div>

        {{-- Card 3: YEAR-TO-DATE --}}
        <div class="rd-stat-card exp-card-year">
            <div class="stat-header">
                <span class="stat-title">Year-to-Date</span>
                <div class="stat-icon-box accent-rose">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-rose">৳{{ number_format($yearExpense, 2) }}</div>
            <div class="stat-subtext">
                <span class="exp-pulse-dot accent-rose-dot"></span>
                <span>Annual expenditure ({{ date('Y') }})</span>
            </div>
        </div>
    </div>

    {{-- ===== 3. FILTER CARD ===== --}}
    <div class="rd-card mb-4">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:#f87171;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                </svg>
                <span>Filter Expenses</span>
            </div>
            @if(request()->hasAny(['search','category_id','method','start_date','end_date']))
                <a href="{{ route('admin.expense.index') }}" class="rd-btn rd-btn-outline rd-btn-sm filter-reset-btn" id="clear-filters-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Reset</span>
                </a>
            @endif
        </div>
        <div class="rd-card-body filter-card-body">
            <form method="GET" action="{{ route('admin.expense.index') }}" id="expense-filter-form" class="exp-filter-form">
                <div class="filter-field-search">
                    <label class="rd-label" for="search">Search</label>
                    <div class="search-input-wrap">
                        <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <input type="text" id="search" name="search" value="{{ request('search') }}" class="rd-input" placeholder="Txn #, vendor, reference, description...">
                    </div>
                </div>

                <div class="filter-field-cat">
                    <label class="rd-label" for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="rd-select">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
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

                <div class="filter-field-action">
                    <label class="rd-label">&nbsp;</label>
                    <button type="submit" class="rd-btn rd-btn-primary w-100" id="expense-filter-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===== 4. EXPENSE TRANSACTIONS CARD ===== --}}
    <div class="rd-card mb-4" id="expense-table-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:#f87171;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" />
                </svg>
                <span>Expense Transactions</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if(request()->hasAny(['search','category_id','method','start_date','end_date']))
                    <span class="exp-count-pill exp-count-pill-filtered">
                        Filtered: ৳{{ number_format($totalFiltered, 2) }}
                    </span>
                @endif
                <span class="exp-count-pill">
                    {{ number_format($expenses->total()) }} record(s)
                </span>
            </div>
        </div>
        <div class="rd-card-body p-0">
            <div class="table-responsive exp-table-responsive">
                <table class="exp-table">
                    <colgroup>
                        <col class="col-exp-txnid">
                        <col class="col-exp-cat">
                        <col class="col-exp-vendor">
                        <col class="col-exp-ref">
                        <col class="col-exp-desc">
                        <col class="col-exp-date">
                        <col class="col-exp-amount">
                        <col class="col-exp-actions">
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="col-exp-txnid">Txn #</th>
                            <th class="col-exp-cat">Category</th>
                            <th class="col-exp-vendor">Vendor / Payee</th>
                            <th class="col-exp-ref">Reference</th>
                            <th class="col-exp-desc">Description</th>
                            <th class="col-exp-date">Date</th>
                            <th class="col-exp-amount text-end">Amount</th>
                            <th class="col-exp-actions text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $exp)
                            <tr class="exp-table-row">
                                <td class="font-mono exp-cell-txnid" title="{{ $exp->transaction_number }}">
                                    <span>{{ $exp->transaction_number }}</span>
                                </td>
                                <td>
                                    @php
                                        $catName = $exp->category->name ?? 'General';
                                    @endphp
                                    <span class="exp-badge exp-cat-badge" title="{{ $catName }}">
                                        {{ $catName }}
                                    </span>
                                </td>
                                <td>
                                    <div class="exp-vendor-name" title="{{ $exp->vendor ?? '—' }}">
                                        {{ $exp->vendor ?? '—' }}
                                    </div>
                                </td>
                                <td class="font-mono exp-cell-ref" title="{{ $exp->reference ?: '—' }}">
                                    <span>{{ $exp->reference ?: '—' }}</span>
                                </td>
                                <td class="exp-cell-desc" title="{{ $exp->description ?: '—' }}">
                                    <span>{{ preg_replace('/^Payee:\s*[^|;]+[|;]\s*/i', '', $exp->description ?? '—') }}</span>
                                </td>
                                <td class="exp-cell-date" title="{{ $exp->transaction_date ? $exp->transaction_date->format('d M, Y') : '—' }}">
                                    {{ $exp->transaction_date ? $exp->transaction_date->format('d M, Y') : '—' }}
                                </td>
                                <td class="exp-cell-amount font-mono" title="-৳{{ number_format($exp->amount, 2) }}">
                                    -৳{{ number_format($exp->amount, 2) }}
                                </td>
                                <td class="text-end exp-cell-actions">
                                    @if($exp->receipt_path)
                                        <a href="{{ route('admin.expense.receipt', $exp) }}" target="_blank" class="rd-btn rd-btn-outline rd-btn-sm" style="color:var(--text-main); margin-right:0.25rem;" title="View Receipt Proof">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                            </svg>
                                            <span>Proof</span>
                                        </a>
                                    @endif
                                    @if(auth()->user()?->hasPermission('finance.manage'))
                                    <form action="{{ route('admin.expense.destroy', $exp) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this expense record? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm exp-delete-btn" title="Delete Expense Record">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                            </svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="exp-empty-cell">
                                    <div class="exp-empty-state">
                                        <div class="empty-icon-wrap accent-rose">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="38" height="38">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                            </svg>
                                        </div>
                                        <h4 class="empty-title">No Expense Transactions Found</h4>
                                        <p class="empty-desc">No expenses match the selected criteria. Record an expense or adjust the filters.</p>
                                        <div class="empty-actions mt-3">
                                            @if(auth()->user()?->hasPermission('finance.manage'))
                                            <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="openExpenseForm()">
                                                <span>+ Record Expense</span>
                                            </button>
                                            @endif
                                            @if(request()->hasAny(['search','category_id','method','start_date','end_date']))
                                                <a href="{{ route('admin.expense.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="margin-left:0.5rem;">
                                                    Clear Filters
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($expenses->hasPages())
            <div class="rd-card-footer">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>

    {{-- ===== 5. RECORD OPERATING EXPENSE FORM CARD ===== --}}
    @if(auth()->user()?->hasPermission('finance.manage'))
    <div class="rd-card mb-4" id="recordExpenseModal">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <div class="exp-form-icon-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:#f87171;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </div>
                <div>
                    <span style="display:block;font-size:1.05rem;font-weight:700;color:var(--text-main);">Record Operating Expense</span>
                    <span style="display:block;font-size:0.8rem;color:var(--text-dim);font-weight:400;">Add a verified business operating expense to the financial ledger.</span>
                </div>
            </div>
        </div>

        <form action="{{ route('admin.expense.store') }}" method="POST" enctype="multipart/form-data" id="record-expense-form">
            @csrf
            <div class="rd-card-body">
                @if($errors->any())
                    <div class="exp-error-banner mb-4">
                        <svg class="exp-error-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                        <div>
                            <div class="exp-error-title">Please correct the following errors:</div>
                            <ul class="exp-error-list">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <div class="exp-form-grid">
                    {{-- Row 1: Expense Category & Amount --}}
                    <div class="rd-form-group">
                        <label class="rd-label" for="modal_exp_category">
                            Expense Category <span class="exp-required">*</span>
                        </label>
                        <select id="modal_exp_category" name="category_id" class="rd-select" required>
                            <option value="">Select Expense Category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="rd-form-group">
                        <label class="rd-label" for="modal_exp_amount">
                            Amount (৳) <span class="exp-required">*</span>
                        </label>
                        <div class="exp-currency-wrap">
                            <span class="exp-currency-badge">৳</span>
                            <input type="number" step="0.01" min="0.01" id="modal_exp_amount" name="amount"
                                value="{{ old('amount') }}"
                                class="rd-input exp-currency-input font-mono"
                                placeholder="0.00" required>
                        </div>
                    </div>

                    {{-- Row 2: Vendor / Payee & Date --}}
                    <div class="rd-form-group">
                        <label class="rd-label" for="modal_exp_vendor">Vendor / Payee</label>
                        <input type="text" id="modal_exp_vendor" name="vendor"
                            value="{{ old('vendor') }}"
                            class="rd-input"
                            placeholder="e.g. Dhaka Fiber Net Ltd, Cisco, DESCO...">
                    </div>

                    <div class="rd-form-group">
                        <label class="rd-label" for="modal_exp_date">
                            Date <span class="exp-required">*</span>
                        </label>
                        <input type="date" id="modal_exp_date" name="transaction_date"
                            value="{{ old('transaction_date', date('Y-m-d')) }}"
                            class="rd-input font-mono" required>
                    </div>

                    {{-- Row 3: Payment Method & Reference --}}
                    <div class="rd-form-group">
                        <label class="rd-label" for="modal_exp_method">
                            Payment Method <span class="exp-required">*</span>
                        </label>
                        <select id="modal_exp_method" name="payment_method" class="rd-select" required>
                            <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="bank" {{ old('payment_method') === 'bank' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="bkash" {{ old('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                            <option value="nagad" {{ old('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                            <option value="rocket" {{ old('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        </select>
                    </div>

                    <div class="rd-form-group">
                        <label class="rd-label" for="modal_exp_ref">Reference / Receipt #</label>
                        <input type="text" id="modal_exp_ref" name="reference"
                            value="{{ old('reference') }}"
                            class="rd-input font-mono"
                            placeholder="e.g. INV-2026-904, voucher, or cheque #">
                    </div>

                    {{-- Row 4: Description / Particulars (Full width) --}}
                    <div class="rd-form-group exp-col-span-2">
                        <label class="rd-label" for="modal_exp_desc">Description / Particulars</label>
                        <textarea id="modal_exp_desc" name="description" rows="2" class="rd-textarea"
                            placeholder="Detailed remarks, e.g. Upstream bandwidth charges for September 2026...">{{ old('description') }}</textarea>
                    </div>

                    {{-- Row 5: Receipt Document / Proof Attachment --}}
                    <div class="rd-form-group exp-col-span-2 mb-0">
                        <label class="rd-label" for="modal_exp_receipt">Attachment / Proof (Optional)</label>
                        <input type="file" id="modal_exp_receipt" name="receipt" class="rd-input" accept=".jpg,.jpeg,.png,.pdf">
                        <span style="font-size:0.75rem; color:var(--text-dim);">Supported formats: JPG, PNG, PDF (Max 5MB)</span>
                    </div>
                </div>
            </div>

            {{-- Card Footer --}}
            <div class="exp-form-footer">
                <button type="button" class="rd-btn rd-btn-ghost" onclick="cancelExpenseForm()">
                    Cancel
                </button>
                <button type="submit" class="rd-btn rd-btn-danger" id="save-expense-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>Save Expense</span>
                </button>
            </div>
        </form>
    </div>
    @endif

</div>

{{-- ===== PAGE-SCOPED STYLES ===== --}}
<style>
/* Page Container */
.exp-page-container {
    max-width: 100%;
}

/* Page Header */
.exp-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.75rem;
    gap: 1.25rem;
    flex-wrap: wrap;
}

.exp-header-left {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.exp-header-icon-box {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.22), rgba(185, 28, 28, 0.32));
    border: 1px solid rgba(239, 68, 68, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: #f87171;
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);
}

.exp-header-actions {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.exp-header-actions .rd-btn {
    height: 42px;
    padding: 0 1.2rem;
    font-size: 0.88rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    border-radius: var(--radius-md);
}

/* 3-Column Summary Stats Grid */
.exp-stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.25rem;
}

.rd-stat-card {
    background: var(--bg-card);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid var(--border-subtle);
    border-radius: var(--radius-lg);
    padding: 1.35rem 1.5rem;
    position: relative;
    overflow: hidden;
    transition: var(--transition-base);
}

.rd-stat-card:hover {
    border-color: rgba(255, 255, 255, 0.18);
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.rd-stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
}

/* Card accent borders on hover */
.exp-card-today:hover {
    border-color: rgba(239, 68, 68, 0.4);
}

.exp-card-month:hover {
    border-color: rgba(245, 158, 11, 0.4);
}

.exp-card-year:hover {
    border-color: rgba(244, 63, 94, 0.4);
}

.stat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.85rem;
}

.stat-title {
    font-size: 0.82rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-dim);
}

.stat-icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-icon-box.accent-coral {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.28);
    color: #f87171;
}

.stat-icon-box.accent-amber {
    background: rgba(245, 158, 11, 0.12);
    border: 1px solid rgba(245, 158, 11, 0.28);
    color: #fbbf24;
}

.stat-icon-box.accent-rose {
    background: rgba(244, 63, 94, 0.12);
    border: 1px solid rgba(244, 63, 94, 0.28);
    color: #fb7185;
}

.stat-value {
    font-size: 1.85rem;
    font-weight: 700;
    line-height: 1.15;
    margin-bottom: 0.6rem;
    letter-spacing: -0.02em;
}

.text-coral {
    color: #f87171 !important;
}

.text-rose {
    color: #fb7185 !important;
}

.stat-subtext {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.78rem;
    color: var(--text-dim);
}

/* Pulsing Dots */
.exp-pulse-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
}

.accent-amber-dot {
    background: #f59e0b;
    box-shadow: 0 0 8px rgba(245, 158, 11, 0.6);
}

.accent-rose-dot {
    background: #f43f5e;
    box-shadow: 0 0 8px rgba(244, 63, 94, 0.6);
}

/* Filter Card */
.filter-card-body {
    padding: 1.25rem 1.5rem;
}

.exp-filter-form {
    display: grid;
    grid-template-columns: 2fr 1.2fr 1fr 1fr auto;
    gap: 1rem;
    align-items: flex-end;
}

.search-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.search-icon {
    position: absolute;
    left: 0.9rem;
    color: var(--text-dim);
    pointer-events: none;
}

.search-input-wrap .rd-input {
    padding-left: 2.5rem;
}

.filter-reset-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.76rem;
    padding: 0.28rem 0.65rem;
    height: 30px;
    border-color: rgba(239, 68, 68, 0.3);
    color: #f87171;
    background: rgba(239, 68, 68, 0.08);
}

.filter-reset-btn:hover {
    background: rgba(239, 68, 68, 0.18);
    color: #ffffff;
    border-color: rgba(239, 68, 68, 0.5);
}

/* Header count pill */
.exp-count-pill {
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--text-muted);
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.25rem 0.65rem;
    border-radius: 9999px;
}

.exp-count-pill-filtered {
    background: rgba(239, 68, 68, 0.1);
    border-color: rgba(239, 68, 68, 0.25);
    color: #f87171;
}

/* Card Body Flush for Table */
.rd-card-body.p-0 {
    padding: 0 !important;
}

.table-responsive.exp-table-responsive {
    width: 100%;
    max-width: 100%;
}

/* Column Distribution (Totals exactly 100.0%)
   Txn# 14.5% | Category 12.5% | Vendor 15.5% | Ref 10.0%
   Desc 16.0% | Date 10.0% | Amount 12.0% | Actions 9.5%
*/
.col-exp-txnid   { width: 14.5%; }
.col-exp-cat     { width: 12.5%; }
.col-exp-vendor  { width: 15.5%; }
.col-exp-ref     { width: 10.0%; }
.col-exp-desc    { width: 16.0%; }
.col-exp-date    { width: 10.0%; }
.col-exp-amount  { width: 12.0%; text-align: right; }
.col-exp-actions { width: 9.5%; text-align: right; }

/* Desktop Viewport Rules (min-width: 1025px) */
@media (min-width: 1025px) {
    .table-responsive.exp-table-responsive {
        overflow-x: hidden !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    .exp-table {
        table-layout: fixed !important;
        width: 100% !important;
        max-width: 100% !important;
    }
}

/* Expense Table */
.exp-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.82rem;
    box-sizing: border-box;
}

.exp-table thead th {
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

.exp-table thead th.col-exp-actions {
    overflow: visible;
    text-overflow: clip;
}

.exp-table tbody td {
    padding: 0.55rem 0.45rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
    vertical-align: middle;
    overflow: hidden;
    box-sizing: border-box;
}

.exp-table thead th:first-child,
.exp-table tbody td:first-child {
    padding-left: 0.85rem;
}

.exp-table thead th:last-child,
.exp-table tbody td:last-child {
    padding-right: 0.85rem;
}

.exp-table-row:hover td {
    background: rgba(255, 255, 255, 0.025);
}

.exp-cell-txnid {
    font-weight: 600;
    color: #f87171;
    font-size: 0.78rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.exp-cell-txnid span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.exp-badge {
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

.exp-cat-badge {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #fca5a5;
}

.exp-vendor-name {
    font-weight: 600;
    color: var(--text-main);
    font-size: 0.8rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
    display: block;
}

.exp-cell-ref {
    color: var(--text-muted);
    font-size: 0.76rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.exp-cell-ref span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.exp-cell-desc {
    color: var(--text-muted);
    font-size: 0.78rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.exp-cell-desc span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.exp-cell-date {
    color: var(--text-muted);
    font-size: 0.76rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.exp-cell-amount {
    font-size: 0.86rem;
    font-weight: 700;
    color: #f87171 !important;
    text-align: right;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.exp-cell-actions {
    text-align: right;
    white-space: nowrap;
}

.exp-delete-btn {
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
    transition: var(--transition-base);
}

.exp-delete-btn:hover {
    background: rgba(239, 68, 68, 0.18) !important;
    border-color: rgba(239, 68, 68, 0.55) !important;
    color: #ffffff !important;
}

.text-end {
    text-align: right !important;
}

/* Empty State */
.exp-empty-cell {
    padding: 4rem 1.5rem !important;
    text-align: center;
}

.exp-empty-state {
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
    margin-bottom: 0.5rem;
}

.empty-icon-wrap.accent-rose {
    background: rgba(239, 68, 68, 0.08);
    border-color: rgba(239, 68, 68, 0.25);
    color: #f87171;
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
    max-width: 380px;
    margin: 0;
    line-height: 1.5;
}

.empty-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

/* =================================================
   RECORD OPERATING EXPENSE FORM CARD
   ================================================= */
.exp-form-icon-wrap {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(239, 68, 68, 0.15);
    border: 1px solid rgba(239, 68, 68, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.exp-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.25rem;
}

.exp-col-span-2 {
    grid-column: 1 / -1;
}

.exp-required {
    color: #f87171;
    font-weight: 700;
    margin-left: 2px;
}

.exp-currency-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.exp-currency-badge {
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
    color: #f87171;
    background: rgba(239, 68, 68, 0.12);
    border-right: 1px solid rgba(239, 68, 68, 0.25);
    border-top-left-radius: var(--radius-md);
    border-bottom-left-radius: var(--radius-md);
    pointer-events: none;
}

.exp-currency-input {
    padding-left: 2.85rem !important;
}

.exp-form-footer {
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
    padding: 1.25rem 1.5rem;
    border-top: 1px solid var(--border-subtle);
    background: rgba(10, 15, 29, 0.4);
}

.exp-form-footer .rd-btn {
    height: 40px;
    padding: 0 1.25rem;
    font-size: 0.88rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    border-radius: var(--radius-md);
}

/* Primary Action: Red/Coral Button */
.rd-btn-danger {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: #ffffff !important;
    border: 1px solid rgba(239, 68, 68, 0.5);
    box-shadow: 0 4px 14px rgba(239, 68, 68, 0.28);
}

.rd-btn-danger:hover {
    background: linear-gradient(135deg, #dc2626, #b91c1c);
    border-color: rgba(239, 68, 68, 0.7);
    box-shadow: 0 6px 20px rgba(239, 68, 68, 0.38);
    transform: translateY(-1px);
}

/* Error banner */
.exp-error-banner {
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

.exp-error-icon {
    flex-shrink: 0;
    margin-top: 0.1rem;
}

.exp-error-title {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.exp-error-list {
    margin: 0;
    padding-left: 1.1rem;
    line-height: 1.5;
}

/* Card highlight pulse on trigger */
.exp-card-highlight {
    animation: expPulseBorder 1.5s ease-out;
}

@keyframes expPulseBorder {
    0% {
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.6), 0 0 25px rgba(239, 68, 68, 0.3);
        border-color: #ef4444;
    }
    50% {
        box-shadow: 0 0 0 8px rgba(239, 68, 68, 0), 0 0 35px rgba(239, 68, 68, 0.4);
        border-color: #f87171;
    }
    100% {
        box-shadow: none;
        border-color: var(--border-subtle);
    }
}

/* =================================================
   RESPONSIVE QUERIES
   ================================================= */
@media (max-width: 1200px) {
    .exp-filter-form {
        grid-template-columns: 1.5fr 1fr 1fr;
    }
}

@media (max-width: 1024px) {
    .table-responsive.exp-table-responsive {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }
    
    .exp-table {
        table-layout: auto !important;
        width: 100% !important;
        min-width: 860px !important;
    }
    
    .col-exp-txnid,
    .col-exp-cat,
    .col-exp-vendor,
    .col-exp-ref,
    .col-exp-desc,
    .col-exp-date,
    .col-exp-amount,
    .col-exp-actions {
        width: auto !important;
    }
}

@media (max-width: 900px) {
    .exp-stats-grid {
        grid-template-columns: 1fr;
    }
    
    .exp-filter-form {
        grid-template-columns: 1fr 1fr;
    }

    .exp-form-grid {
        grid-template-columns: 1fr;
    }

    .exp-col-span-2 {
        grid-column: span 1;
    }
}

@media (max-width: 600px) {
    .exp-page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .exp-header-actions {
        width: 100%;
    }
    
    .exp-header-actions .rd-btn {
        flex: 1;
        justify-content: center;
    }
    
    .exp-filter-form {
        grid-template-columns: 1fr;
    }
}
</style>

{{-- ===== JAVASCRIPT ===== --}}
<script>
function openExpenseForm() {
    const formCard = document.getElementById('recordExpenseModal');
    if (formCard) {
        formCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        formCard.classList.add('exp-card-highlight');
        setTimeout(() => {
            const firstInput = document.getElementById('modal_exp_category');
            if (firstInput) firstInput.focus();
        }, 350);
        setTimeout(() => {
            formCard.classList.remove('exp-card-highlight');
        }, 1600);
    }
}

// Backward compatibility alias for openModal
function openModal(id) {
    openExpenseForm();
}

function cancelExpenseForm() {
    const form = document.getElementById('record-expense-form');
    if (form) form.reset();
    const tableCard = document.getElementById('expense-table-card');
    if (tableCard) {
        tableCard.scrollIntoView({ behavior: 'smooth' });
    }
}

// Auto-scroll to form card if validation errors exist
@if($errors->any())
document.addEventListener('DOMContentLoaded', function() {
    openExpenseForm();
});
@endif
</script>
@endsection
