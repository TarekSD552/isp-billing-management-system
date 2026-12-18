@extends('layouts.app')

@section('title', __('navigation.expense_report'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 12h-15m0 0l6.75 6.75M4.5 12l6.75-6.75" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.expense_report') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Operational, infrastructure, vendor, and bandwidth expenditure analytics</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.expense.index') }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Record New Expense</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.expenses') }}" class="row g-2 align-items-end">
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate->format('Y-m-d') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate->format('Y-m-d') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Category</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Payment Method</label>
                    <select name="method" class="form-select form-select-sm">
                        <option value="">All Methods</option>
                        <option value="cash" {{ request('method') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bank" {{ request('method') === 'bank' ? 'selected' : '' }}>Bank</option>
                        <option value="bkash" {{ request('method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="nagad" {{ request('method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="rocket" {{ request('method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Payee/Ref</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Vendor, payee, ref..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-expense-rep-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('admin.reports.expenses') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Expense Metric Header --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card p-3 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #ef4444; border-radius:12px;">
                <div>
                    <span class="text-danger small fw-semibold">Total Filtered Operational Expenses</span>
                    <h3 class="mt-1 mb-0 font-mono text-danger fw-bold" style="font-size:1.65rem;">৳{{ number_format($totalExpense, 2) }}</h3>
                </div>
                <span class="badge bg-danger fs-6">{{ $expenses->total() }} Records</span>
            </div>
        </div>
    </div>

    {{-- Expense Ledger Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:100px;">Date</th>
                        <th style="min-width:130px;">Voucher #</th>
                        <th style="min-width:130px;">Category</th>
                        <th style="min-width:160px;">Vendor / Payee</th>
                        <th style="min-width:200px;">Description / Purpose</th>
                        <th style="min-width:100px;">Method</th>
                        <th style="min-width:120px;" class="text-end">Amount (৳)</th>
                        <th style="min-width:110px;">Operator</th>
                        <th style="min-width:80px;" class="text-center">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $exp)
                    <tr>
                        <td class="font-mono small text-muted">{{ $exp->transaction_date ? $exp->transaction_date->format('Y-m-d') : '—' }}</td>
                        <td><span class="font-mono small fw-semibold text-danger">{{ $exp->transaction_number }}</span></td>
                        <td><span class="badge bg-light text-dark border">{{ $exp->category?->name ?? 'Uncategorized' }}</span></td>
                        <td class="small fw-semibold text-main">{{ $exp->vendor ?: 'Direct Expense' }}</td>
                        <td class="small text-muted">
                            <div class="text-truncate" style="max-width:240px;" title="{{ $exp->description }}">{{ $exp->description ?: '—' }}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ strtoupper($exp->payment_method) }}</span></td>
                        <td class="text-end font-mono fw-bold text-danger">৳{{ number_format($exp->amount, 2) }}</td>
                        <td class="small text-muted">{{ $exp->creator?->name ?? 'System' }}</td>
                        <td class="text-center">
                            @if($exp->receipt_path)
                                <a href="{{ route('admin.expense.receipt', $exp) }}" target="_blank" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2">
                                    Proof
                                </a>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <div>No expense records match the selected criteria.</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($expenses->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $expenses->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
