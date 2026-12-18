@extends('layouts.app')

@section('title', __('navigation.bandwidth_buy') . ' - ' . __('navigation.purchase_bill'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(220, 38, 38, 0.25)); border-color: rgba(239, 68, 68, 0.3); color: #ef4444;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.bandwidth_buy') }} — {{ __('navigation.purchase_bill') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Procurement invoices from upstream bandwidth carriers, expense ledger sync, and payable tracking</p>
            </div>
        </div>
        <div class="fin-header-actions">
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage'))
            <button type="button" class="rd-btn rd-btn-primary" onclick="openAddBillModal()" id="create-purchase-bill-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Create Purchase Bill</span>
            </button>
            @endif
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid var(--primary); border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Invoiced</span>
                    <h3 class="mt-1 mb-0 font-mono text-primary fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($stats['total_billed'], 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Upstream purchase total</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(99,102,241,0.12);color:var(--primary);display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #10b981; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Paid (Expense)</span>
                    <h3 class="mt-1 mb-0 font-mono text-success fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($stats['total_paid'], 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Posted to Expense Ledger</div>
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
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Outstanding Payable</span>
                    <h3 class="mt-1 mb-0 font-mono text-danger fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($stats['total_due'], 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Total due remaining</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(239,68,68,0.12);color:#ef4444;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid #f59e0b; border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Pending Bills</span>
                    <h3 class="mt-1 mb-0 font-mono text-warning fw-bold" style="font-size:1.5rem;">{{ number_format($stats['pending_bills'] ?? $stats['unpaid_bills_count'] ?? 0) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Unpaid or partial bills</div>
                </div>
                <div style="width:42px;height:42px;border-radius:10px;background:rgba(245,158,11,0.12);color:#f59e0b;display:flex;align-items:center;justify-content:center;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form action="{{ route('admin.bandwidth-buy.bills.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-lg-4 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Bill</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search bill #, reference..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Provider</label>
                    <select name="provider_id" class="form-select form-select-sm">
                        <option value="">All Providers</option>
                        @foreach($providers as $provider)
                            <option value="{{ $provider->id }}" {{ request('provider_id') == $provider->id ? 'selected' : '' }}>
                                {{ $provider->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Billing Month</label>
                    <input type="month" name="billing_month" class="form-control form-control-sm" value="{{ request('billing_month') }}">
                </div>
                <div class="col-lg-1 col-md-4 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" title="Filter">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                    </button>
                    @if(request()->anyFilled(['search', 'provider_id', 'status', 'billing_month']))
                        <a href="{{ route('admin.bandwidth-buy.bills.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:130px;">Bill Number</th>
                        <th style="min-width:150px;">Provider</th>
                        <th style="min-width:150px;">Service / Circuit</th>
                        <th style="min-width:90px;">Period</th>
                        <th style="min-width:110px;">Bill Date</th>
                        <th style="min-width:120px;" class="text-end">Total Amount</th>
                        <th style="min-width:110px;" class="text-end">Paid Amount</th>
                        <th style="min-width:110px;" class="text-end">Due Amount</th>
                        <th style="min-width:90px;">Status</th>
                        <th style="min-width:120px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bills as $bill)
                    <tr>
                        <td>
                            <strong class="text-primary font-mono">{{ $bill->bill_number }}</strong>
                            @if($bill->reference_no)
                                <div class="text-muted font-mono" style="font-size: 0.72rem;">Ref: {{ $bill->reference_no }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="fw-semibold text-main">{{ $bill->provider?->name ?? '—' }}</span>
                        </td>
                        <td>
                            <span class="small">{{ $bill->service?->service_name ?? 'Multiple / Consolidated' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border font-mono">{{ $bill->billing_period }}</span>
                        </td>
                        <td class="font-mono small text-muted">
                            {{ $bill->bill_date ? $bill->bill_date->format('Y-m-d') : '—' }}
                        </td>
                        <td class="text-end font-mono fw-bold">
                            {{ currency_symbol() }}{{ number_format($bill->amount, 2) }}
                        </td>
                        <td class="text-end font-mono text-success">
                            {{ currency_symbol() }}{{ number_format($bill->paid_amount, 2) }}
                        </td>
                        <td class="text-end font-mono">
                            @if($bill->due_amount > 0)
                                <strong class="text-danger">{{ currency_symbol() }}{{ number_format($bill->due_amount, 2) }}</strong>
                            @else
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Cleared</span>
                            @endif
                        </td>
                        <td>
                            @if($bill->status === 'paid')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Paid</span>
                            @elseif($bill->status === 'partial')
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);">Partial</span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Unpaid</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if($bill->status !== 'paid' && (auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage')))
                                <button type="button" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2"
                                    onclick='openPaymentModal(@json($bill))' title="Pay Bill">
                                    <span>Pay</span>
                                </button>
                                @endif
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage'))
                                <form action="{{ route('admin.bandwidth-buy.bills.destroy', $bill) }}" method="POST" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to delete this bill and reverse linked expense transactions?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm py-1 px-2" title="Delete Bill">Delete</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                                <h6 class="fw-semibold text-main mb-1">No Purchase Bills Recorded</h6>
                                <p class="text-muted small mb-3">No upstream bandwidth procurement bills match the selected filter criteria.</p>
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('network.manage'))
                                <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="openAddBillModal()">
                                    <span>Create Purchase Bill</span>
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
        <div class="card-footer bg-transparent py-3">
            {{ $bills->links() }}
        </div>
        @endif
    </div>

</div>

{{-- Modal Create Bill --}}
<div id="billModal" class="rd-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div class="card" style="width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 14px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3);">
        <div class="card-header d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-subtle); background: transparent;">
            <h5 class="mb-0 fw-bold text-main">Record Upstream Purchase Bill</h5>
            <button type="button" class="btn-close" onclick="closeAddBillModal()" style="filter: var(--btn-close-filter);"></button>
        </div>
        
        <form action="{{ route('admin.bandwidth-buy.bills.store') }}" method="POST" class="p-3">
            @csrf

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Provider *</label>
                    <select name="provider_id" id="new_bill_provider" class="form-select form-select-sm" required onchange="filterServicesByProvider(this.value)">
                        <option value="">Select Provider</option>
                        @foreach($providers as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Upstream Service (Optional)</label>
                    <select name="service_id" id="new_bill_service" class="form-select form-select-sm">
                        <option value="">Consolidated / Whole Contract</option>
                        @foreach($services as $s)
                            <option value="{{ $s->id }}" data-provider="{{ $s->bandwidth_provider_id ?? $s->provider_id }}">{{ $s->service_name }} ({{ number_format($s->capacity_mbps) }} Mbps)</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Bill Number (Optional)</label>
                    <input type="text" name="bill_number" class="form-control form-control-sm" placeholder="Auto-generated if empty">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Billing Period (YYYY-MM) *</label>
                    <input type="text" name="billing_period" class="form-control form-control-sm" required value="{{ date('Y-m') }}" placeholder="e.g. 2026-10">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Bill Date *</label>
                    <input type="date" name="bill_date" class="form-control form-control-sm" required value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Due Date</label>
                    <input type="date" name="due_date" class="form-control form-control-sm" value="{{ date('Y-m-d', strtotime('+10 days')) }}">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Total Invoiced Amount ({{ currency_symbol() }}) *</label>
                    <input type="number" step="0.01" name="amount" id="bill_total_amount" class="form-control form-control-sm font-mono" required placeholder="0.00">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Initial Paid Amount ({{ currency_symbol() }})</label>
                    <input type="number" step="0.01" name="paid_amount" class="form-control form-control-sm font-mono" value="0.00">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Payment Method (If Paying Now)</label>
                    <select name="payment_method" class="form-select form-select-sm">
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cheque">Cheque</option>
                        <option value="cash">Cash</option>
                        <option value="bkash">bKash Merchant</option>
                        <option value="nagad">Nagad</option>
                    </select>
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Voucher / Bank Ref #</label>
                    <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="Cheque # / TXN ID">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Notes & Ledger Remarks</label>
                <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Notes for expense ledger..."></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2" style="border-top:1px solid var(--border-subtle);">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeAddBillModal()">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Record Bill</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Record Payment --}}
<div id="paymentModal" class="rd-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div class="card" style="width: 100%; max-width: 500px; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 14px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3);">
        <div class="card-header d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-subtle); background: transparent;">
            <div>
                <h5 class="mb-0 fw-bold text-main">Pay Purchase Bill</h5>
                <p id="payModalSubtitle" class="text-muted small mb-0 mt-1"></p>
            </div>
            <button type="button" class="btn-close" onclick="closePaymentModal()" style="filter: var(--btn-close-filter);"></button>
        </div>

        <form id="paymentForm" method="POST" class="p-3">
            @csrf
            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Payment Amount ({{ currency_symbol() }}) *</label>
                <input type="number" step="0.01" name="amount" id="pay_amount" class="form-control form-control-sm font-mono fw-bold text-success" required>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Payment Date *</label>
                    <input type="date" name="payment_date" class="form-control form-control-sm" required value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Payment Method *</label>
                    <select name="payment_method" class="form-select form-select-sm" required>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cheque">Cheque</option>
                        <option value="cash">Cash</option>
                        <option value="bkash">bKash Merchant</option>
                        <option value="nagad">Nagad</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Voucher / Bank Ref #</label>
                <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="e.g. TR-994821">
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Remarks</label>
                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Expense ledger transaction remarks">
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2" style="border-top:1px solid var(--border-subtle);">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closePaymentModal()">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Post Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddBillModal() {
    document.getElementById('billModal').style.display = 'flex';
}
function closeAddBillModal() {
    document.getElementById('billModal').style.display = 'none';
}

function filterServicesByProvider(providerId) {
    const serviceSelect = document.getElementById('new_bill_service');
    const options = serviceSelect.querySelectorAll('option');
    options.forEach(opt => {
        const prov = opt.getAttribute('data-provider');
        if (!prov || prov === providerId) {
            opt.style.display = '';
        } else {
            opt.style.display = 'none';
        }
    });
}

function openPaymentModal(bill) {
    document.getElementById('payModalSubtitle').innerText = 'Bill: ' + bill.bill_number + ' | Current Due: ৳' + parseFloat(bill.due_amount).toFixed(2);
    document.getElementById('pay_amount').value = bill.due_amount;
    document.getElementById('pay_amount').max = bill.due_amount;
    document.getElementById('paymentForm').action = "/admin/bandwidth-buy/bills/" + bill.id + "/payment";
    document.getElementById('paymentModal').style.display = 'flex';
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}
</script>
@endsection
