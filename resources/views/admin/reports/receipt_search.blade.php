@extends('layouts.app')

@section('title', __('navigation.search_money_receipt'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.search_money_receipt') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Instant lookup of customer payment vouchers, invoices, and official printable receipts</p>
            </div>
        </div>
    </div>

    {{-- Search Card --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-4 text-center">
            <h5 class="fw-bold mb-2 text-main">Find Payment Voucher or Receipt</h5>
            <p class="text-muted small mb-3">Search by Receipt # (e.g. <code>PAY-202610-0001</code>), Invoice # (e.g. <code>BILL-202610-0001</code>), Customer Code, Name, Mobile, or Transaction ID</p>
            <form method="GET" action="{{ route('admin.reports.receipt-search') }}" class="d-flex justify-content-center">
                <div class="input-group" style="max-width: 620px;">
                    <span class="input-group-text border-end-0" style="background:var(--bg-surface-elevated, rgba(255,255,255,0.06)); border-color:var(--border-subtle); color:var(--text-muted);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </span>
                    <input type="text" name="query" class="form-control form-control-lg border-start-0" style="border-color:var(--border-subtle); background:var(--bg-surface-elevated, rgba(255,255,255,0.06)); color:var(--text-main);" placeholder="Enter receipt #, invoice #, phone, TrxID..." value="{{ $search }}" autofocus required>
                    <button class="rd-btn rd-btn-primary px-4 fw-semibold" type="submit" id="search-receipt-btn">Search</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Search Results --}}
    @if($search !== '')
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">
                Search Results for "<span class="text-primary">{{ $search }}</span>"
                <span class="badge bg-secondary ms-2">{{ $receipts->count() }} Found</span>
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:130px;">Receipt #</th>
                        <th style="min-width:180px;">Customer Name</th>
                        <th style="min-width:120px;">Mobile</th>
                        <th style="min-width:130px;">Invoice / Bill #</th>
                        <th style="min-width:100px;">Channel</th>
                        <th style="min-width:130px;">TrxID</th>
                        <th style="min-width:110px;">Payment Date</th>
                        <th style="min-width:110px;" class="text-end">Amount (৳)</th>
                        <th style="min-width:100px;">Status</th>
                        <th style="min-width:140px;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $r)
                    <tr>
                        <td class="font-mono small fw-semibold text-primary">
                            {{ $r->payment_number }}
                        </td>
                        <td>
                            <div class="fw-semibold small text-main">{{ $r->customer?->full_name ?? 'N/A' }}</div>
                            <div class="text-muted font-mono" style="font-size:0.72rem;">{{ $r->customer?->customer_code }}</div>
                        </td>
                        <td class="font-mono small">{{ $r->customer?->phone ?? '—' }}</td>
                        <td>
                            @if($r->bill)
                                <a href="{{ route('admin.bills.show', $r->bill) }}" class="font-mono small text-decoration-none">
                                    {{ $r->bill->bill_number }}
                                </a>
                            @else
                                <span class="badge bg-light text-dark border">Advance Credit</span>
                            @endif
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ strtoupper($r->payment_method) }}</span></td>
                        <td class="font-mono small text-muted">{{ $r->transaction_id ?: '—' }}</td>
                        <td class="font-mono small text-muted">
                            {{ $r->payment_date ? $r->payment_date->format('Y-m-d') : '—' }}
                        </td>
                        <td class="text-end font-mono fw-bold text-success">
                            ৳{{ number_format($r->amount, 2) }}
                        </td>
                        <td>
                            @if($r->status === 'approved')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Approved</span>
                            @elseif($r->status === 'rejected')
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Rejected</span>
                            @else
                                <span class="badge bg-warning text-dark">Pending</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($r->status === 'approved')
                            <a href="{{ route('admin.payments.receipt', $r) }}" target="_blank" class="rd-btn rd-btn-primary rd-btn-sm py-1 px-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                <span>Receipt</span>
                            </a>
                            @else
                            <a href="{{ route('admin.payments.show', $r) }}" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2">
                                <span>Verify</span>
                            </a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <p class="mb-0">No money receipts found matching "<strong>{{ $search }}</strong>". Please check the number and try again.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

</div>
@endsection
