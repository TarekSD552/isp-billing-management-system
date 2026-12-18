@extends('layouts.app')

@section('title', __('navigation.bandwidth_sale') . ' - ' . __('navigation.sale_report'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(5, 150, 105, 0.25)); border-color: rgba(16, 185, 129, 0.3); color: #10b981;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.bandwidth_sale') }} — {{ __('navigation.sale_report') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Wholesale revenue analytics, corporate receivables, customer breakdown, and CSV data export</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="rd-btn rd-btn-secondary" id="export-bandwidth-sale-csv-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form action="{{ route('admin.bandwidth-sale.report') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">From Date</label>
                    <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date', request('start_date')) }}">
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">To Date</label>
                    <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date', request('end_date')) }}">
                </div>
                <div class="col-lg-3 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Customer</label>
                    <select name="customer_id" class="form-select form-select-sm">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->company_name }} ({{ $c->customer_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Payment Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-8 col-sm-12 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" title="Filter">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    @if(request()->anyFilled(['from_date', 'start_date', 'to_date', 'end_date', 'customer_id', 'status']))
                        <a href="{{ route('admin.bandwidth-sale.report') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid var(--primary); border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Matching Invoices</span>
                    <h3 class="mt-1 mb-0 font-mono text-primary fw-bold" style="font-size:1.5rem;">{{ number_format($aggregates['invoice_count'] ?? $aggregates['count'] ?? 0) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Sale invoices in range</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(99,102,241,0.12);color:var(--primary);display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #06b6d4; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Sold</span>
                    <h3 class="mt-1 mb-0 font-mono text-info fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($aggregates['total_amount'] ?? $aggregates['total_sales'] ?? 0, 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Gross billed revenue</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(6,182,212,0.12);color:#06b6d4;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #10b981; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Collected</span>
                    <h3 class="mt-1 mb-0 font-mono text-success fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($aggregates['total_paid'] ?? 0, 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Settled revenue</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(16,185,129,0.12);color:#10b981;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #ef4444; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Remaining Due</span>
                    <h3 class="mt-1 mb-0 font-mono text-danger fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($aggregates['total_due'] ?? 0, 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Outstanding client dues</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(239,68,68,0.12);color:#ef4444;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Report Table Card --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px; overflow:hidden;">
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="color:var(--text-main);">
                <thead style="background:var(--bg-surface-secondary); border-bottom:1px solid var(--border-subtle); font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px;">
                    <tr>
                        <th class="py-3 px-3">Date</th>
                        <th class="py-3 px-3">Invoice #</th>
                        <th class="py-3 px-3">Customer</th>
                        <th class="py-3 px-3 text-center">Capacity</th>
                        <th class="py-3 px-3">Period</th>
                        <th class="py-3 px-3 text-end">Billed Amount</th>
                        <th class="py-3 px-3 text-end">Paid Amount</th>
                        <th class="py-3 px-3 text-end">Due Amount</th>
                        <th class="py-3 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                    <tr style="border-bottom:1px solid var(--border-subtle);">
                        <td class="py-3 px-3 small font-mono">{{ $inv->invoice_date?->format('d M, Y') }}</td>
                        <td class="py-3 px-3">
                            <strong class="font-mono text-primary">{{ $inv->invoice_number }}</strong>
                        </td>
                        <td class="py-3 px-3">
                            <div class="fw-semibold text-main">{{ $inv->customer?->company_name ?? '—' }}</div>
                        </td>
                        <td class="py-3 px-3 text-center">
                            <span class="badge" style="background:rgba(99,102,241,0.12); color:var(--primary); font-weight:600;">
                                {{ number_format($inv->capacity_mbps) }} Mbps
                            </span>
                        </td>
                        <td class="py-3 px-3 small">
                            <span class="badge bg-light text-dark border">{{ $inv->billing_period }}</span>
                        </td>
                        <td class="py-3 px-3 text-end font-mono fw-semibold">
                            {{ currency_symbol() }}{{ number_format($inv->total_amount, 2) }}
                        </td>
                        <td class="py-3 px-3 text-end font-mono text-success">
                            {{ currency_symbol() }}{{ number_format($inv->paid_amount, 2) }}
                        </td>
                        <td class="py-3 px-3 text-end font-mono">
                            @if($inv->due_amount > 0)
                                <strong class="text-danger">{{ currency_symbol() }}{{ number_format($inv->due_amount, 2) }}</strong>
                            @else
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Cleared</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($inv->status === 'paid')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Paid</span>
                            @elseif($inv->status === 'partial')
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);">Partial</span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Unpaid</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                </svg>
                                <h6 class="fw-semibold text-main mb-1">No Bandwidth Sales Found</h6>
                                <p class="text-muted small mb-0">No sales match the specified date range and filter criteria.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($invoices->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $invoices->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
