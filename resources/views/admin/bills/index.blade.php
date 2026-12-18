@extends('layouts.app')

@section('title', __('billing.title'))

@section('content')
<div class="billing-page-container">
    {{-- ===== PAGE HEADER ===== --}}
    <div class="billing-page-header">
        <div class="header-branding-wrap">
            <div class="billing-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title">{{ __('billing.management') }}</h1>
                <p class="page-subtitle">{{ __('billing.subtitle') }}</p>
            </div>
        </div>
        <div class="header-actions">
            @if(auth()->user()?->hasPermission('billing.create'))
            <button type="button" class="rd-btn rd-btn-outline" onclick="openGenerateModal()" id="generate-bills-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 00-3.7-3.7 48.678 48.678 0 00-7.324 0 4.006 4.006 0 00-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3l-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 003.7 3.7 48.656 48.656 0 007.324 0 4.006 4.006 0 003.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3l-3 3" />
                </svg>
                <span>{{ __('billing.generate_bills') }}</span>
            </button>
            <a href="{{ route('admin.bills.create') }}" class="rd-btn rd-btn-primary" id="create-bill-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('billing.create_bill') }}</span>
            </a>
            @endif
        </div>
    </div>

    {{-- ===== BILLING SUMMARY METRIC CARDS (4 COLUMNS) ===== --}}
    <div class="billing-stats-grid mb-4">
        {{-- Card 1: BILLED FOR CURRENT MONTH --}}
        <div class="rd-stat-card billing-card-billed">
            <div class="stat-header">
                <span class="stat-title">{{ __('billing.billed_month') }}</span>
                <div class="stat-icon-box accent-purple">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono">৳{{ number_format($totalBilledMonth, 2) }}</div>
            <div class="stat-subtext">{{ __('billing.total_payable_period') }}</div>
        </div>

        {{-- Card 2: COLLECTED --}}
        <div class="rd-stat-card billing-card-collected">
            <div class="stat-header">
                <span class="stat-title">{{ __('billing.collected') }}</span>
                <div class="stat-icon-box accent-green">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-emerald">৳{{ number_format($totalCollectedMonth, 2) }}</div>
            <div class="stat-subtext">{{ __('billing.real_payments_credited') }}</div>
        </div>

        {{-- Card 3: PERIOD DUE AMOUNT --}}
        <div class="rd-stat-card billing-card-due">
            <div class="stat-header">
                <span class="stat-title">{{ __('billing.due_amount') }}</span>
                <div class="stat-icon-box accent-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-amber">৳{{ number_format($totalDueMonth, 2) }}</div>
            <div class="stat-subtext">{{ __('billing.remaining_uncollected') }}</div>
        </div>

        {{-- Card 4: UNPAID / OVERDUE BILLS --}}
        <div class="rd-stat-card billing-card-overdue">
            <div class="stat-header">
                <span class="stat-title">{{ __('billing.unpaid_overdue') }}</span>
                <div class="stat-icon-box accent-rose">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="stat-value font-mono text-rose">{{ number_format($unpaidCount) }}</div>
            <div class="stat-subtext text-rose-sub">
                <span class="pulse-dot" style="background:#ef4444;width:6px;height:6px;"></span>
                <span>{{ __('billing.subscribers_pending') }}</span>
            </div>
        </div>
    </div>

    {{-- ===== FILTER CARD ===== --}}
    <div class="rd-card mb-4">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                </svg>
                <span>{{ __('billing.title') }}</span>
            </div>
            @if(request()->hasAny(['search','month','status']))
                <a href="{{ route('admin.bills.index') }}" class="rd-btn rd-btn-outline rd-btn-sm filter-reset-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>{{ __('common.reset') }}</span>
                </a>
            @endif
        </div>
        <div class="rd-card-body filter-card-body">
            <form method="GET" action="{{ route('admin.bills.index') }}" id="bill-filter-form" class="billing-filter-form">
                <div class="filter-field-search">
                    <label class="rd-label" for="search">{{ __('common.search') }}</label>
                    <div class="search-input-wrap">
                        <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <input type="text" id="search" name="search" value="{{ request('search') }}" class="rd-input" placeholder="{{ __('billing.search_placeholder') }}">
                    </div>
                </div>
                <div class="filter-field-month">
                    <label class="rd-label" for="month">{{ __('billing.billing_month') }}</label>
                    <input type="month" id="month" name="month" value="{{ request('month', $currentMonth) }}" class="rd-input font-mono">
                </div>
                <div class="filter-field-status">
                    <label class="rd-label" for="status">{{ __('common.status') }}</label>
                    <select id="status" name="status" class="rd-select">
                        <option value="">{{ __('customers.all_statuses') }}</option>
                        <option value="unpaid"    {{ request('status')==='unpaid'    ? 'selected' : '' }}>{{ __('common.unpaid') }}</option>
                        <option value="partial"   {{ request('status')==='partial'   ? 'selected' : '' }}>{{ __('common.partial') }}</option>
                        <option value="paid"      {{ request('status')==='paid'      ? 'selected' : '' }}>{{ __('common.paid') }}</option>
                        <option value="overdue"   {{ request('status')==='overdue'   ? 'selected' : '' }}>{{ __('common.overdue') }}</option>
                        <option value="cancelled" {{ request('status')==='cancelled' ? 'selected' : '' }}>{{ __('common.cancelled') }}</option>
                    </select>
                </div>
                <div class="filter-actions-wrap">
                    <button type="submit" class="rd-btn rd-btn-primary" id="bill-filter-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>{{ __('common.filter') }}</span>
                    </button>
                    @if(request()->hasAny(['search','month','status']))
                        <a href="{{ route('admin.bills.index') }}" class="rd-btn rd-btn-outline" title="{{ __('common.clear') }}">
                            {{ __('common.clear') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ===== BILLS TABLE CARD ===== --}}
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                <span>{{ __('billing.title') }}</span>
            </div>
            <span class="rd-badge badge-neutral" style="font-size:0.78rem;font-family:var(--font-mono);">
                {{ number_format($bills->total()) }} {{ __('common.results') }}
            </span>
        </div>
        <div class="rd-table-responsive">
            <table class="rd-table billing-table">
                <colgroup>
                    <col class="col-bill-num">
                    <col class="col-subscriber">
                    <col class="col-period">
                    <col class="col-package">
                    <col class="col-money">
                    <col class="col-money">
                    <col class="col-money">
                    <col class="col-money">
                    <col class="col-money">
                    <col class="col-duedate">
                    <col class="col-status">
                    <col class="col-actions">
                </colgroup>
                <thead>
                    <tr>
                        <th>{{ __('billing.invoice_no') }}</th>
                        <th>{{ __('billing.subscriber') }}</th>
                        <th>{{ __('billing.billing_month') }}</th>
                        <th>{{ __('customers.package') }}</th>
                        <th>{{ __('billing.package_rate') }}</th>
                        <th>{{ __('billing.discount_adjustment') }}</th>
                        <th>{{ __('billing.total_amount') }}</th>
                        <th>{{ __('billing.paid_amount') }}</th>
                        <th>{{ __('billing.due') }}</th>
                        <th>{{ __('common.date') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th style="text-align:right;">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bills as $bill)
                        <tr class="bill-row" id="bill-row-{{ $bill->id }}">
                            <td>
                                <a href="{{ route('admin.bills.show', $bill) }}" class="bill-number-link">
                                    {{ $bill->bill_number }}
                                </a>
                            </td>
                            <td>
                                <div class="subscriber-name">{{ $bill->customer->full_name ?? 'N/A' }}</div>
                                <div class="subscriber-meta">
                                    <span>{{ $bill->customer->customer_code ?? '' }}</span>
                                    @if(!empty($bill->customer->phone))
                                        <span class="meta-sep">&bull;</span>
                                        <span>{{ $bill->customer->phone }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="rd-badge badge-neutral font-mono" style="font-size:0.74rem;">
                                    {{ date('M Y', strtotime($bill->billing_month . '-01')) }}
                                </span>
                            </td>
                            <td>
                                <span class="package-name">{{ $bill->package->name ?? 'Custom Rate' }}</span>
                            </td>
                            <td class="font-mono text-muted-val">৳{{ number_format($bill->current_bill, 2) }}</td>
                            <td class="font-mono text-muted-val">৳{{ number_format($bill->previous_due, 2) }}</td>
                            <td class="font-mono font-bold text-main">৳{{ number_format($bill->payable_amount, 2) }}</td>
                            <td class="font-mono text-emerald font-semibold">৳{{ number_format($bill->paid_amount, 2) }}</td>
                            <td class="font-mono font-bold {{ $bill->due_amount > 0 ? 'text-rose' : 'text-dim' }}">
                                ৳{{ number_format($bill->due_amount, 2) }}
                            </td>
                            <td>
                                <span class="due-date-cell {{ $bill->status === 'overdue' ? 'due-overdue' : '' }}">
                                    {{ $bill->due_date->format('d M, Y') }}
                                </span>
                            </td>
                            <td>
                                @if($bill->status === 'paid')
                                    <span class="rd-badge badge-success">
                                        <span class="pulse-dot" style="background:#10b981;width:6px;height:6px;"></span>
                                        {{ __('common.paid') }}
                                    </span>
                                @elseif($bill->status === 'partial')
                                    <span class="rd-badge badge-warning">{{ __('common.partial') }}</span>
                                @elseif($bill->status === 'overdue')
                                    <span class="rd-badge badge-danger">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="10" height="10">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                        </svg>
                                        {{ __('common.overdue') }}
                                    </span>
                                @elseif($bill->status === 'cancelled')
                                    <span class="rd-badge badge-neutral">{{ __('common.cancelled') }}</span>
                                @else
                                    <span class="rd-badge badge-danger">{{ __('common.unpaid') }}</span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <div class="billing-row-actions">
                                    <a href="{{ route('admin.bills.show', $bill) }}" class="rd-btn rd-btn-outline rd-btn-sm action-view-btn" title="{{ __('common.view') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span class="btn-label">{{ __('common.view') }}</span>
                                    </a>
                                    <a href="{{ route('admin.bills.print', $bill) }}" target="_blank" class="rd-btn rd-btn-outline rd-btn-sm action-print-btn" title="{{ __('billing.print_invoice') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.75a1.125 1.125 0 00-1.125-1.125h-8.25A1.125 1.125 0 006.75 3.75v3.456" />
                                        </svg>
                                        <span class="btn-label">{{ __('billing.print_invoice') }}</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" style="padding:4rem 1.5rem;text-align:center;">
                                <div class="billing-empty-state">
                                    <div class="empty-icon-wrap">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="38" height="38">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                        </svg>
                                    </div>
                                    <h4 class="empty-title">{{ __('billing.no_bills_found') }}</h4>
                                    <p class="empty-desc">{{ __('billing.no_bills_found') }}</p>
                                    @if(auth()->user()?->hasPermission('billing.create'))
                                    <button type="button" class="rd-btn rd-btn-primary" onclick="openGenerateModal()">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                        <span>{{ __('billing.generate_bills') }}</span>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bills->hasPages())
            <div class="rd-card-footer" style="display:flex;justify-content:flex-end;">
                {{ $bills->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
</div>

{{-- ===== MODAL: GENERATE MONTHLY BILLS ===== --}}
@if(auth()->user()?->hasPermission('billing.create'))
<div id="generateBillsModal" class="billing-modal-backdrop" style="display:none;" onclick="if(event.target === this) closeGenerateModal();">
    <div class="billing-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="billing-modal-header">
            <div class="d-flex align-items-center gap-3">
                <div class="modal-icon-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 00-3.7-3.7 48.678 48.678 0 00-7.324 0 4.006 4.006 0 00-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3l-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 003.7 3.7 48.656 48.656 0 007.324 0 4.006 4.006 0 003.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3l-3 3" />
                    </svg>
                </div>
                <div>
                    <h3 class="modal-title" id="modal-title">Generate Monthly Customer Bills</h3>
                    <p class="modal-subtitle">Automated monthly billing batch generation</p>
                </div>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeGenerateModal()" aria-label="Close modal">✕</button>
        </div>
        <form action="{{ route('admin.bills.generate') }}" method="POST" id="generate-bills-form" onsubmit="handleGenerateSubmit(event)">
            @csrf
            <div class="billing-modal-body">
                <p class="modal-instruction-text">
                    This automated job generates monthly invoices for all eligible active and suspended customers across your network.
                </p>

                <div class="rd-form-group mb-3">
                    <label class="rd-label" for="modal_billing_month">
                        Billing Month <span class="text-danger">*</span>
                    </label>
                    <input type="month" id="modal_billing_month" name="billing_month" value="{{ date('Y-m') }}" class="rd-input font-mono" required>
                </div>

                <div class="modal-warning-box mb-3">
                    <div class="warning-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div class="warning-content">
                        <strong>Duplicate Protection:</strong> Existing bills for the selected billing cycle will be safely skipped to prevent duplicate billing.
                    </div>
                </div>

                <div class="modal-info-box">
                    <div class="info-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                    </div>
                    <div class="info-content">
                        <strong>Previous Dues:</strong> Outstanding unpaid amounts from uncollected previous invoices will be automatically carried forward.
                    </div>
                </div>
            </div>
            <div class="billing-modal-footer">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeGenerateModal()">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary" id="start-generation-btn">
                    <svg class="btn-spinner" id="generate-spinner" style="display:none;animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" width="16" height="16">
                        <circle style="opacity:0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity:0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span id="generate-btn-text">Start Generation</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<style>
/* Page Layout */
.billing-page-container {
    max-width: 100%;
}

.billing-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.header-branding-wrap {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.billing-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35));
    border: 1px solid rgba(99, 102, 241, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-light);
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
}

.header-actions {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    flex-wrap: wrap;
}

.header-actions .rd-btn {
    height: 42px;
    padding: 0 1.15rem;
    font-size: 0.88rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* 4-Column Summary Cards Grid */
.billing-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.25rem;
    margin-bottom: 2rem;
}

@media (max-width: 1200px) {
    .billing-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 640px) {
    .billing-stats-grid {
        grid-template-columns: 1fr;
    }
}

.billing-card-billed {
    border-color: rgba(99, 102, 241, 0.25);
}

.billing-card-collected {
    border-color: rgba(16, 185, 129, 0.25);
}

.billing-card-due {
    border-color: rgba(245, 158, 11, 0.25);
}

.billing-card-overdue {
    border-color: rgba(239, 68, 68, 0.25);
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

.accent-purple {
    background: rgba(99, 102, 241, 0.15);
    color: #818cf8;
    border: 1px solid rgba(99, 102, 241, 0.25);
}

.accent-green {
    background: rgba(16, 185, 129, 0.15);
    color: #10b981;
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.accent-amber {
    background: rgba(245, 158, 11, 0.15);
    color: #f59e0b;
    border: 1px solid rgba(245, 158, 11, 0.25);
}

.accent-rose {
    background: rgba(239, 68, 68, 0.15);
    color: #ef4444;
    border: 1px solid rgba(239, 68, 68, 0.25);
}

.text-emerald {
    color: #34d399 !important;
}

.text-amber {
    color: #fbbf24 !important;
}

.text-rose {
    color: #f87171 !important;
}

.text-rose-sub {
    color: #f87171 !important;
}

.text-muted-val {
    color: var(--text-muted);
    font-size: 0.8rem;
}

/* Filter Card */
.filter-card-body {
    padding: 1.25rem 1.5rem;
}

.billing-filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto;
    gap: 1rem;
    align-items: flex-end;
}

@media (max-width: 960px) {
    .billing-filter-form {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .billing-filter-form {
        grid-template-columns: 1fr;
    }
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
    padding-left: 2.4rem;
    height: 42px;
}

.billing-filter-form .rd-input,
.billing-filter-form .rd-select {
    height: 42px;
}

.filter-actions-wrap {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.filter-actions-wrap .rd-btn {
    height: 42px;
    padding: 0 1.15rem;
}

.filter-reset-btn {
    color: #f87171 !important;
    border-color: rgba(239, 68, 68, 0.3) !important;
    background: rgba(239, 68, 68, 0.08) !important;
    padding: 0.25rem 0.65rem;
    gap: 0.35rem;
}

.filter-reset-btn:hover {
    background: rgba(239, 68, 68, 0.18) !important;
    color: #ffffff !important;
}


/* ============================================================
   Directory Table — Percentage-Based Fit for Desktop
   Target: ~1042px content area at 1366px viewport
   Sidebar=260px, Padding=64px, Card-border≈4px → ~1040px
   ============================================================ */

/*
  Column distribution (totals 100%):
  Bill#    10% | Subscriber 15% | Period  7% | Package 10%
  Bill      7% | Prev Due    7% | Payable  7% | Paid    7%
  Due       7% | Due Date    8% | Status  7% | Actions 8%
*/
.col-bill-num   { width: 10%; min-width: 0; }
.col-subscriber { width: 15%; min-width: 0; }
.col-period     { width: 7%;  min-width: 0; }
.col-package    { width: 10%; min-width: 0; }
.col-money      { width: 7%;  min-width: 0; }
.col-duedate    { width: 8%;  min-width: 0; }
.col-status     { width: 7%;  min-width: 0; }
.col-actions    { width: 8%;  min-width: 0; }

/* Desktop: fixed layout forces columns to respect widths, fills 100% */
@media (min-width: 1025px) {
    .billing-table {
        table-layout: fixed;
        width: 100%;
    }
}

/* Compact cell padding — tighter than default rd-table */
.billing-table th,
.billing-table td {
    padding: 0.45rem 0.5rem;
    font-size: 0.8rem;
    vertical-align: middle;
    overflow: hidden;
}

.billing-table th {
    white-space: nowrap;
    font-size: 0.72rem;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Bill number — single line, ellipsis overflow */
.bill-number-link {
    font-family: var(--font-mono);
    font-weight: 700;
    color: var(--primary-light);
    text-decoration: none;
    font-size: 0.78rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: block;
    transition: color 0.15s;
}

.bill-number-link:hover {
    color: #ffffff;
    text-decoration: underline;
}

/* Subscriber — name on line 1, code+phone on line 2 */
.subscriber-name {
    font-weight: 600;
    color: var(--text-main);
    font-size: 0.8rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: block;
}

.subscriber-meta {
    font-family: var(--font-mono);
    font-size: 0.67rem;
    color: var(--text-dim);
    display: flex;
    align-items: center;
    gap: 0.25rem;
    margin-top: 0.08rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.meta-sep {
    color: rgba(255, 255, 255, 0.2);
    flex-shrink: 0;
}

/* Package — allow 1–2 line break within column */
.package-name {
    color: var(--text-muted);
    font-size: 0.75rem;
    line-height: 1.3;
    overflow-wrap: break-word;
    word-break: break-word;
    display: block;
}

/* Monetary cells — must stay on one line */
.billing-table td.font-mono {
    white-space: nowrap;
    font-size: 0.78rem;
    overflow: hidden;
    text-overflow: ellipsis;
}

.text-muted-val {
    color: var(--text-muted);
    font-size: 0.78rem;
}

/* Due date — single line */
.due-date-cell {
    font-size: 0.76rem;
    color: var(--text-dim);
    white-space: nowrap;
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
}

.due-date-cell.due-overdue {
    color: #f87171;
    font-weight: 700;
}

/* ── Action buttons: icon-only on ALL desktop widths ── */
.billing-row-actions {
    display: flex;
    gap: 0.3rem;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: nowrap;
}

/* Hide the text label span inside action buttons on desktop */
@media (min-width: 1025px) {
    .action-view-btn .btn-label,
    .action-print-btn .btn-label {
        display: none;
    }
}

.action-view-btn {
    padding: 0.3rem 0.4rem;
    font-size: 0.74rem;
    background: rgba(99, 102, 241, 0.1);
    color: #a5b4fc;
    border-color: rgba(99, 102, 241, 0.3);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    white-space: nowrap;
    border-radius: 6px;
    flex-shrink: 0;
}

.action-view-btn:hover {
    background: rgba(99, 102, 241, 0.25);
    color: #ffffff;
    border-color: rgba(99, 102, 241, 0.5);
}

.action-print-btn {
    padding: 0.3rem 0.4rem;
    font-size: 0.74rem;
    background: rgba(16, 185, 129, 0.08);
    color: #34d399;
    border-color: rgba(16, 185, 129, 0.3);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    white-space: nowrap;
    border-radius: 6px;
    flex-shrink: 0;
}

.action-print-btn:hover {
    background: rgba(16, 185, 129, 0.2);
    color: #ffffff;
    border-color: rgba(16, 185, 129, 0.5);
}

/* On tablet/mobile: revert to auto layout with horizontal scroll,
   restore natural text wrapping and show button labels */
@media (max-width: 1024px) {
    .billing-table {
        table-layout: auto;
        width: auto;
        min-width: 900px;
    }
    .col-bill-num, .col-subscriber, .col-period, .col-package,
    .col-money, .col-duedate, .col-status, .col-actions {
        width: auto;
        min-width: unset;
    }
    .bill-number-link,
    .subscriber-name,
    .subscriber-meta,
    .due-date-cell {
        white-space: normal;
        text-overflow: unset;
        overflow: visible;
    }
    .action-view-btn .btn-label,
    .action-print-btn .btn-label {
        display: inline;
    }
    .action-view-btn,
    .action-print-btn {
        padding: 0.28rem 0.55rem;
    }
}

/* Empty State */
.billing-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    max-width: 440px;
    margin: 0 auto;
}

.empty-icon-wrap {
    width: 68px;
    height: 68px;
    border-radius: 18px;
    background: rgba(99, 102, 241, 0.08);
    border: 1px solid rgba(99, 102, 241, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-light);
    margin-bottom: 1rem;
}

.empty-title {
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--text-main);
    margin-bottom: 0.4rem;
}

.empty-desc {
    font-size: 0.85rem;
    color: var(--text-muted);
    margin-bottom: 1.25rem;
    line-height: 1.5;
}

/* Polished Modal */
.billing-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(5, 8, 20, 0.78);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
}

.billing-modal-dialog {
    background: var(--bg-surface, #0f172a);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
    border-radius: 18px;
    max-width: 490px;
    width: 100%;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
    overflow: hidden;
    animation: modalScaleIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes modalScaleIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.billing-modal-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: rgba(15, 23, 42, 0.5);
}

.modal-icon-badge {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: rgba(99, 102, 241, 0.15);
    border: 1px solid rgba(99, 102, 241, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-light);
    flex-shrink: 0;
}

.modal-title {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--text-main);
}

.modal-subtitle {
    margin: 0.15rem 0 0;
    font-size: 0.78rem;
    color: var(--text-muted);
}

.modal-close-btn {
    background: transparent;
    border: 1px solid transparent;
    color: var(--text-dim);
    border-radius: 8px;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 1rem;
    transition: all 0.15s;
}

.modal-close-btn:hover {
    background: rgba(255, 255, 255, 0.08);
    color: var(--text-main);
}

.billing-modal-body {
    padding: 1.5rem;
}

.modal-instruction-text {
    font-size: 0.85rem;
    color: var(--text-muted);
    line-height: 1.6;
    margin-bottom: 1.25rem;
}

.modal-warning-box {
    background: rgba(245, 158, 11, 0.08);
    border: 1px solid rgba(245, 158, 11, 0.22);
    border-radius: 10px;
    padding: 0.85rem 1rem;
    display: flex;
    gap: 0.75rem;
    align-items: flex-start;
    font-size: 0.82rem;
    color: #fde68a;
    line-height: 1.5;
}

.modal-info-box {
    background: rgba(99, 102, 241, 0.08);
    border: 1px solid rgba(99, 102, 241, 0.22);
    border-radius: 10px;
    padding: 0.85rem 1rem;
    display: flex;
    gap: 0.75rem;
    align-items: flex-start;
    font-size: 0.82rem;
    color: #c7d2fe;
    line-height: 1.5;
}

.warning-icon {
    color: var(--warning);
    flex-shrink: 0;
    margin-top: 0.1rem;
}

.info-icon {
    color: var(--primary-light);
    flex-shrink: 0;
    margin-top: 0.1rem;
}

.billing-modal-footer {
    padding: 1.15rem 1.5rem;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(10, 15, 29, 0.45);
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>

<script>
    function openGenerateModal() {
        const modal = document.getElementById('generateBillsModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            setTimeout(() => {
                const input = document.getElementById('modal_billing_month');
                if (input) input.focus();
            }, 50);
        }
    }

    function closeGenerateModal() {
        const modal = document.getElementById('generateBillsModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }

    // Backward compatibility aliases for existing helpers
    function openModal(id) {
        if (id === 'generateBillsModal') {
            openGenerateModal();
        } else {
            const el = document.getElementById(id);
            if (el) el.classList.add('active');
        }
    }

    function closeModal(id) {
        if (id === 'generateBillsModal') {
            closeGenerateModal();
        } else {
            const el = document.getElementById(id);
            if (el) el.classList.remove('active');
        }
    }

    // Close on Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeGenerateModal();
        }
    });

    // Double submission prevention & spinner loading state
    function handleGenerateSubmit(event) {
        const btn = document.getElementById('start-generation-btn');
        const spinner = document.getElementById('generate-spinner');
        const text = document.getElementById('generate-btn-text');
        
        if (btn && btn.disabled) {
            event.preventDefault();
            return false;
        }

        if (btn) {
            btn.disabled = true;
            btn.style.opacity = '0.75';
            btn.style.cursor = 'not-allowed';
        }
        if (spinner) {
            spinner.style.display = 'inline-block';
        }
        if (text) {
            text.textContent = 'Generating Invoices...';
        }

        return true;
    }
</script>
@endsection
