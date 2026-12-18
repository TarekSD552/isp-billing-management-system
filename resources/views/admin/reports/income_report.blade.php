@extends('layouts.app')

@section('title', __('navigation.income_report'))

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
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.income_report') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Customer subscriptions, recharges, bandwidth sales, and manual revenue analytics</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.income.index') }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Income Ledger</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.incomes') }}" class="row g-2 align-items-end">
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate->format('Y-m-d') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate->format('Y-m-d') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Revenue Stream</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Revenue Categories</option>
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
                        <option value="bkash" {{ request('method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="nagad" {{ request('method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="rocket" {{ request('method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        <option value="bank" {{ request('method') === 'bank' ? 'selected' : '' }}>Bank</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Customer / Ref</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Customer, phone, ref..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-income-rep-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('admin.reports.incomes') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Income Metric Header --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card p-3 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #10b981; border-radius:12px;">
                <div>
                    <span class="text-success small fw-semibold">Total Filtered Revenue</span>
                    <h3 class="mt-1 mb-0 font-mono text-success fw-bold" style="font-size:1.65rem;">৳{{ number_format($totalIncome, 2) }}</h3>
                </div>
                <span class="badge bg-success fs-6">{{ $incomes->total() }} Records</span>
            </div>
        </div>
    </div>

    {{-- Income Ledger Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:100px;">Date</th>
                        <th style="min-width:130px;">Voucher #</th>
                        <th style="min-width:130px;">Category</th>
                        <th style="min-width:180px;">Customer / Source</th>
                        <th style="min-width:100px;">Channel</th>
                        <th style="min-width:180px;">Reference / Notes</th>
                        <th style="min-width:120px;" class="text-end">Amount (৳)</th>
                        <th style="min-width:110px;">Operator</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($incomes as $inc)
                    <tr>
                        <td class="font-mono small text-muted">{{ $inc->transaction_date ? $inc->transaction_date->format('Y-m-d') : '—' }}</td>
                        <td><span class="font-mono small fw-semibold text-success">{{ $inc->transaction_number }}</span></td>
                        <td><span class="badge bg-light text-dark border">{{ $inc->category?->name ?? 'Operating Revenue' }}</span></td>
                        <td>
                            @if($inc->customer)
                                <div class="small fw-semibold text-main">{{ $inc->customer->full_name }}</div>
                                <div class="text-muted font-mono" style="font-size:0.72rem;">{{ $inc->customer->customer_code }}</div>
                            @else
                                <div class="small text-muted">{{ $inc->description ?: 'Direct Inflow' }}</div>
                            @endif
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ strtoupper($inc->payment_method) }}</span></td>
                        <td class="small text-muted">
                            <div>{{ $inc->reference ?: '—' }}</div>
                            @if($inc->customer && $inc->description)
                                <div style="font-size:0.72rem;">{{ Str::limit($inc->description, 30) }}</div>
                            @endif
                        </td>
                        <td class="text-end font-mono fw-bold text-success">৳{{ number_format($inc->amount, 2) }}</td>
                        <td class="small text-muted">{{ $inc->creator?->name ?? 'System' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>No revenue records match the selected criteria.</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($incomes->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $incomes->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
