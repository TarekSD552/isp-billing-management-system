@extends('layouts.app')

@section('title', __('billing.payments_title'))

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="page-header d-flex justify-content-between align-items-center mb-5">
    <div>
        <div class="d-flex align-items-center gap-3 mb-1">
            <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,rgba(99,102,241,.25),rgba(79,70,229,.4));border:1px solid rgba(99,102,241,.45);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color:#818cf8">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0">{{ __('billing.payments_title') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0">{{ __('billing.payments_subtitle') }}</p>
            </div>
        </div>
    </div>
    <div class="header-actions">
        @if(auth()->user()?->hasPermission('billing.create'))
        <a href="{{ route('admin.payments.create') }}" class="rd-btn rd-btn-primary" id="record-payment-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            {{ __('billing.record_payment') }}
        </a>
        @endif
    </div>
</div>

{{-- ===== KPI METRIC CARDS ===== --}}
<div class="stats-grid mb-5">

    {{-- Pending --}}
    <div class="stat-card" style="border-color:rgba(245,158,11,.22);box-shadow:0 0 30px -8px rgba(245,158,11,.15);">
        <div class="stat-header">
            <span class="stat-title">{{ __('common.pending') }} {{ __('billing.verify') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(245,158,11,.15);color:#f59e0b;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="21" height="21">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color:#f59e0b;">{{ $pendingCount }}</div>
        <div class="stat-footer">
            <span class="d-flex align-items-center gap-1" style="color:#fbbf24;">
                <span class="pulse-dot" style="background:#f59e0b;"></span>
                {{ __('common.pending') }}
            </span>
        </div>
    </div>

    {{-- Approved Today --}}
    <div class="stat-card" style="border-color:rgba(16,185,129,.2);">
        <div class="stat-header">
            <span class="stat-title">{{ __('common.approved') }} Today</span>
            <div class="stat-icon-wrapper" style="background:rgba(16,185,129,.12);color:#10b981;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="21" height="21">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color:#34d399;">৳{{ number_format($approvedToday, 2) }}</div>
        <div class="stat-footer text-muted">{{ __('billing.collected') }}</div>
    </div>

    {{-- Approved This Month --}}
    <div class="stat-card" style="border-color:rgba(99,102,241,.2);">
        <div class="stat-header">
            <span class="stat-title">{{ __('common.approved') }} This Month</span>
            <div class="stat-icon-wrapper" style="background:rgba(99,102,241,.12);color:#818cf8;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="21" height="21">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                </svg>
            </div>
        </div>
        <div class="stat-value text-white">৳{{ number_format($approvedMonth, 2) }}</div>
        <div class="stat-footer text-muted">{{ __('billing.collected') }}</div>
    </div>

</div>

{{-- ===== FILTER CARD ===== --}}
<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
            </svg>
            {{ __('common.filter') }}
        </h3>
        @if(request()->hasAny(['search','status','method']))
            <a href="{{ route('admin.payments.index') }}" class="rd-btn" style="padding:.35rem .8rem;font-size:.78rem;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.3);">
                {{ __('common.clear') }}
            </a>
        @endif
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.payments.index') }}" id="payment-filter-form">
            <div style="display:grid;grid-template-columns:1fr minmax(160px,200px) minmax(145px,185px) auto;gap:1rem;align-items:end;">

                <div class="form-group">
                    <label class="form-label" for="search">{{ __('common.search') }}</label>
                    <div style="position:relative;">
                        <span style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:var(--text-dim);pointer-events:none;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </span>
                        <input type="text" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('billing.search_placeholder') }}" style="padding-left:2.1rem;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">{{ __('common.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('customers.all_statuses') }}</option>
                        <option value="pending"  {{ request('status')==="pending"  ? "selected" : "" }}>{{ __('common.pending') }}</option>
                        <option value="approved" {{ request('status')==="approved" ? "selected" : "" }}>{{ __('common.approved') }}</option>
                        <option value="rejected" {{ request('status')==="rejected" ? "selected" : "" }}>{{ __('common.rejected') }}</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="method">{{ __('billing.payment_method') }}</label>
                    <select id="method" name="method" class="form-control">
                        <option value="">{{ __('common.all') }}</option>
                        <option value="bkash"  {{ request('method')==="bkash"  ? "selected" : "" }}>{{ __('billing.bkash') }}</option>
                        <option value="nagad"  {{ request('method')==="nagad"  ? "selected" : "" }}>{{ __('billing.nagad') }}</option>
                        <option value="rocket" {{ request('method')==="rocket" ? "selected" : "" }}>{{ __('billing.rocket') }}</option>
                        <option value="bank"   {{ request('method')==="bank"   ? "selected" : "" }}>{{ __('billing.bank_transfer') }}</option>
                        <option value="cash"   {{ request('method')==="cash"   ? "selected" : "" }}>{{ __('billing.cash') }}</option>
                    </select>
                </div>

                <div class="form-group d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary" id="apply-filter-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4.5h14.25M3 9h9.75M3 13.5h5.25m5.25-.75L17.25 9m0 0L21 12.75M17.25 9v12" />
                        </svg>
                        {{ __('common.filter') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ===== PAYMENTS TABLE CARD ===== --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z" />
            </svg>
            {{ __('billing.payments_title') }}
        </h3>
        <span class="rd-badge badge-neutral" style="font-size:.78rem;">
            {{ $payments->total() }} {{ __('common.results') }}
        </span>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table" style="min-width:900px;">
                <thead>
                    <tr>
                        <th>{{ __('billing.receipt_no') }}</th>
                        <th>{{ __('billing.subscriber') }}</th>
                        <th>{{ __('billing.payment_method') }}</th>
                        <th>{{ __('common.amount') }}</th>
                        <th>{{ __('billing.transaction_id') }}</th>
                        <th>{{ __('common.date') }}</th>
                        <th>Slip</th>
                        <th>{{ __('common.status') }}</th>
                        <th class="text-end">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php
                            $method = strtolower($payment->payment_method);
                            $methodClass = match($method) {
                                'bkash'  => 'pay-method-bkash',
                                'nagad'  => 'pay-method-nagad',
                                'rocket' => 'pay-method-rocket',
                                'bank'   => 'pay-method-bank',
                                default  => 'pay-method-cash',
                            };
                        @endphp
                        <tr class="pay-table-row" id="payment-row-{{ $payment->id }}">

                            <td>
                                <a href="{{ route('admin.payments.show', $payment) }}" class="font-mono fw-bold" style="color:var(--primary-light);font-size:.85rem;">
                                    {{ $payment->payment_number }}
                                </a>
                            </td>

                            <td>
                                <div style="display:flex;align-items:center;gap:.65rem;">
                                    <div class="pay-avatar" style="width:32px;height:32px;font-size:.8rem;border-radius:8px;flex-shrink:0;">
                                        {{ substr($payment->customer->full_name ?? "?", 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="fw-medium text-white" style="font-size:.88rem;white-space:nowrap;">{{ $payment->customer->full_name ?? "N/A" }}</div>
                                        <div class="font-mono text-muted" style="font-size:.74rem;">{{ $payment->customer->customer_code ?? "" }}</div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="rd-badge {{ $methodClass }}" style="font-size:.74rem;padding:.2rem .55rem;text-transform:uppercase;letter-spacing:.04em;">
                                    {{ $payment->payment_method }}
                                </span>
                            </td>

                            <td>
                                <span class="pay-amount-cell">৳{{ number_format($payment->amount, 2) }}</span>
                            </td>

                            <td>
                                <span class="font-mono text-muted" style="font-size:.82rem;">
                                    {{ $payment->transaction_id ?: ($payment->payment_method === "cash" ? "Direct Cash" : "—") }}
                                </span>
                            </td>

                            <td>
                                <span class="text-muted" style="font-size:.84rem;white-space:nowrap;">
                                    {{ $payment->payment_date->format("d M, Y") }}
                                </span>
                            </td>

                            <td>
                                @if($payment->screenshot_path)
                                    <a href="{{ route('admin.payments.screenshot', $payment) }}" target="_blank"
                                       class="rd-badge badge-info" style="font-size:.73rem;padding:.2rem .5rem;gap:.3rem;"
                                       title="View attached payment slip">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="11" height="11">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                        </svg>
                                        Slip
                                    </a>
                                @else
                                    <span class="text-muted" style="font-size:.8rem;">—</span>
                                @endif
                            </td>

                            <td>
                                @if($payment->isApproved())
                                    <span class="rd-badge badge-approved" style="font-size:.75rem;">
                                        <span class="pulse-dot" style="background:#10b981;width:6px;height:6px;"></span>
                                        {{ __('common.approved') }}
                                    </span>
                                @elseif($payment->isRejected())
                                    <span class="rd-badge badge-rejected" style="font-size:.75rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="10" height="10">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                        {{ __('common.rejected') }}
                                    </span>
                                @else
                                    <span class="rd-badge badge-pending" style="font-size:.75rem;">
                                        <span class="pulse-dot" style="background:#f59e0b;width:6px;height:6px;"></span>
                                        {{ __('common.pending') }}
                                    </span>
                                @endif
                            </td>

                            <td class="text-end">
                                <div style="display:inline-flex;gap:.45rem;align-items:center;">
                                    <a href="{{ route('admin.payments.show', $payment) }}"
                                       class="rd-btn"
                                       style="padding:.35rem .75rem;font-size:.78rem;{{ $payment->isPending() && auth()->user()?->hasPermission('billing.verify_payment') ? 'background:rgba(245,158,11,.12);color:#fbbf24;border-color:rgba(245,158,11,.35);' : 'background:rgba(99,102,241,.1);color:#a5b4fc;border-color:rgba(99,102,241,.3);' }}"
                                       id="payment-action-{{ $payment->id }}">
                                        {{ ($payment->isPending() && auth()->user()?->hasPermission('billing.verify_payment')) ? __('billing.verify') : __('common.view') }}
                                    </a>
                                    @if($payment->isApproved())
                                        <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank"
                                           class="rd-btn" style="padding:.35rem .6rem;font-size:.78rem;background:rgba(16,185,129,.1);color:#34d399;border-color:rgba(16,185,129,.3);"
                                           title="{{ __('billing.print_invoice') }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.75a1.125 1.125 0 00-1.125-1.125h-8.25A1.125 1.125 0 006.75 3.75v3.456" />
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="padding:3.5rem 1.5rem;">
                                <div class="empty-state">
                                    <div class="empty-state-icon text-muted mb-3">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="44" height="44">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.3" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <h4 class="text-white mb-1">{{ __('common.no_records') }}</h4>
                                    <p class="text-muted">{{ __('billing.no_bills_found') }}</p>
                                    @if(request()->hasAny(['search','status','method']))
                                        <a href="{{ route('admin.payments.index') }}" class="rd-btn rd-btn-ghost" style="margin-top:.75rem;font-size:.84rem;">{{ __('common.clear') }}</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($payments->hasPages())
        <div class="card-footer" style="padding:.85rem 1.25rem;">
            {{ $payments->appends(request()->query())->links() }}
        </div>
    @endif
</div>
@endsection
