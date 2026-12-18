@extends('layouts.app')

@section('title', __('navigation.payment_history'))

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
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.payment_history') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Chronological verification log of customer billing payments, channels, and transactions</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.payments.index') }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Payment Verification Queue</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.payment-history') }}" class="row g-2 align-items-end">
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Channel / Method</label>
                    <select name="method" class="form-select form-select-sm">
                        <option value="">All Channels</option>
                        <option value="cash" {{ request('method') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bkash" {{ request('method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="nagad" {{ request('method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="rocket" {{ request('method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        <option value="bank" {{ request('method') === 'bank' ? 'selected' : '' }}>Bank</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Customer/TrxID</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, code, TrxID..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-payment-history-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('admin.reports.payment-history') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary Metric Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid var(--primary); border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Filtered Volume</span>
                    <h3 class="mt-1 mb-0 font-mono text-primary fw-bold" style="font-size:1.65rem;">৳{{ number_format($totalAmount, 2) }}</h3>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(99,102,241,0.12);color:var(--primary);display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #10b981; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Filtered Transactions</span>
                    <h3 class="mt-1 mb-0 font-mono text-success fw-bold" style="font-size:1.65rem;">{{ number_format($payments->total()) }}</h3>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(16,185,129,0.12);color:#10b981;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Payments Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:130px;">Receipt #</th>
                        <th style="min-width:180px;">Customer</th>
                        <th style="min-width:130px;">Invoice #</th>
                        <th style="min-width:100px;">Channel</th>
                        <th style="min-width:140px;">TrxID / Sender</th>
                        <th style="min-width:110px;">Payment Date</th>
                        <th style="min-width:120px;" class="text-end">Amount (৳)</th>
                        <th style="min-width:100px;">Status</th>
                        <th style="min-width:110px;">Verified By</th>
                        <th style="min-width:90px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $p)
                    <tr>
                        <td>
                            <a href="{{ route('admin.payments.show', $p) }}" class="font-mono small fw-semibold text-primary text-decoration-none" title="View Payment Details">
                                {{ $p->payment_number }}
                            </a>
                        </td>
                        <td>
                            @if($p->customer)
                                <a href="{{ route('admin.customers.show', $p->customer) }}" class="fw-semibold small text-decoration-none" style="color:inherit;">
                                    {{ $p->customer->full_name }}
                                </a>
                                <div class="text-muted font-mono" style="font-size:0.72rem;">{{ $p->customer->customer_code }}</div>
                            @else
                                <span class="text-muted small">N/A</span>
                            @endif
                        </td>
                        <td>
                            @if($p->bill)
                                <div class="d-flex align-items-center gap-1">
                                    <a href="{{ route('admin.bills.show', $p->bill) }}" class="font-mono small text-decoration-none">
                                        {{ $p->bill->bill_number }}
                                    </a>
                                    <a href="{{ route('admin.bills.print', $p->bill) }}" target="_blank" class="text-muted" title="{{ __('billing.print_invoice') ?? 'Print Invoice' }}" style="opacity:0.7;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                        </svg>
                                    </a>
                                </div>
                            @else
                                <span class="badge bg-light text-dark border">Advance Credit</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ strtoupper($p->payment_method) }}</span>
                        </td>
                        <td class="font-mono small text-muted">
                            <div>{{ $p->transaction_id ?: '—' }}</div>
                            @if($p->sender_number)
                                <div style="font-size:0.72rem;">{{ $p->sender_number }}</div>
                            @endif
                        </td>
                        <td class="font-mono small text-muted">
                            {{ $p->payment_date ? $p->payment_date->format('Y-m-d') : '—' }}
                        </td>
                        <td class="text-end font-mono fw-bold text-success">
                            ৳{{ number_format($p->amount, 2) }}
                        </td>
                        <td>
                            @if($p->status === 'approved')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Approved</span>
                            @elseif($p->status === 'rejected')
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Rejected</span>
                            @else
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);">Pending</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $p->verifier?->name ?? ($p->creator?->name ?? 'System') }}</td>
                        <td class="text-center">
                            @if($p->isApproved())
                                <a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" title="{{ __('billing.print_invoice') ?? 'Print Receipt' }}" style="display:inline-flex;align-items:center;gap:0.3rem;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                    </svg>
                                    <span>Receipt</span>
                                </a>
                            @elseif($p->isPending())
                                <a href="{{ route('admin.payments.show', $p) }}" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" title="{{ __('billing.verify') }}">
                                    <span>{{ __('billing.verify') }}</span>
                                </a>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>No payment records match the selected criteria.</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $payments->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
