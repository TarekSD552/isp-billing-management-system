@extends('layouts.app')

@section('title', __('navigation.bandwidth_sale') . ' - ' . __('navigation.sale_invoice'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.15), rgba(79, 70, 229, 0.25)); border-color: rgba(99, 102, 241, 0.3); color: #6366f1;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.bandwidth_sale') }} — {{ __('navigation.sale_invoice') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Wholesale bandwidth billing, printable customer invoices, payment recording and automated Income Ledger synchronization</p>
            </div>
        </div>
        <div class="fin-header-actions">
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('customers.create'))
            <a href="{{ route('admin.bandwidth-sale.invoices.create') }}" class="rd-btn rd-btn-primary" id="create-sale-invoice-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Create Sale Invoice</span>
            </a>
            @endif
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-sm-6 col-12">
            <div class="card p-3 h-100 d-flex flex-row justify-content-between align-items-center" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid var(--primary); border-radius:12px;">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Invoiced</span>
                    <h3 class="mt-1 mb-0 font-mono text-primary fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($stats['total_billed'] ?? $stats['total_sales'] ?? 0, 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Gross bandwidth sales value</div>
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
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Total Collected</span>
                    <h3 class="mt-1 mb-0 font-mono text-success fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($stats['total_paid'] ?? 0, 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Posted to Income Ledger</div>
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
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Outstanding Receivable</span>
                    <h3 class="mt-1 mb-0 font-mono text-danger fw-bold" style="font-size:1.5rem;">{{ currency_symbol() }}{{ number_format($stats['total_due'] ?? 0, 2) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Remaining uncollected balance</div>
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
                    <span class="text-muted small text-uppercase fw-semibold" style="letter-spacing:0.5px;">Pending Invoices</span>
                    <h3 class="mt-1 mb-0 font-mono text-warning fw-bold" style="font-size:1.5rem;">{{ number_format($stats['pending_invoices'] ?? $stats['unpaid_invoices_count'] ?? $stats['unpaid_count'] ?? 0) }}</h3>
                    <div class="text-muted" style="font-size:0.75rem; margin-top:2px;">Unpaid or partial invoices</div>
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
            <form action="{{ route('admin.bandwidth-sale.invoices.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-lg-4 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Invoice</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search invoice #, customer name..." value="{{ request('search') }}">
                </div>
                <div class="col-lg-3 col-md-6 col-12">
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
                <div class="col-lg-3 col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Payment Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" title="Filter">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                    @if(request()->anyFilled(['search', 'customer_id', 'status']))
                        <a href="{{ route('admin.bandwidth-sale.invoices.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Invoices Table Card --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px; overflow:hidden;">
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="color:var(--text-main);">
                <thead style="background:var(--bg-surface-secondary); border-bottom:1px solid var(--border-subtle); font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px;">
                    <tr>
                        <th class="py-3 px-3">Invoice #</th>
                        <th class="py-3 px-3">Customer</th>
                        <th class="py-3 px-3">Service / Circuit</th>
                        <th class="py-3 px-3 text-center">Capacity</th>
                        <th class="py-3 px-3">Period</th>
                        <th class="py-3 px-3 text-end">Total Amount</th>
                        <th class="py-3 px-3 text-end">Paid Amount</th>
                        <th class="py-3 px-3 text-end">Due Amount</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                    <tr style="border-bottom:1px solid var(--border-subtle);">
                        <td class="py-3 px-3">
                            <strong class="font-mono text-primary">{{ $inv->invoice_number }}</strong>
                            <div class="text-muted small" style="font-size: 0.72rem;">{{ $inv->invoice_date?->format('d M, Y') }}</div>
                        </td>
                        <td class="py-3 px-3">
                            <div class="fw-semibold text-main">{{ $inv->customer?->company_name ?? '—' }}</div>
                            <div class="text-muted small font-mono" style="font-size: 0.72rem;">{{ $inv->customer?->phone }}</div>
                        </td>
                        <td class="py-3 px-3 small">{{ $inv->service_details }}</td>
                        <td class="py-3 px-3 text-center">
                            <strong class="text-main">{{ number_format($inv->capacity_mbps) }} Mbps</strong>
                            <div class="text-muted font-mono" style="font-size: 0.72rem;">@ {{ currency_symbol() }}{{ number_format($inv->rate_per_mbps, 2) }}</div>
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
                        <td class="py-3 px-3 text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.bandwidth-sale.invoices.print', $inv) }}" target="_blank" class="rd-btn rd-btn-outline rd-btn-sm py-1 px-2" title="Print Invoice Statement">
                                    Print
                                </a>
                                @if($inv->status !== 'paid' && (auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('customers.create')))
                                <button type="button" class="rd-btn rd-btn-primary rd-btn-sm py-1 px-2"
                                    onclick='openPaymentModal(@json($inv))' title="Collect Payment">
                                    Collect
                                </button>
                                @endif
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage'))
                                <form action="{{ route('admin.bandwidth-sale.invoices.destroy', $inv) }}" method="POST" style="display: inline-block;" onsubmit="return confirm('Delete this sale invoice and reverse linked revenue ledger records?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm py-1 px-2" title="Delete Invoice">Delete</button>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <h6 class="fw-semibold text-main mb-1">No Sale Invoices Recorded</h6>
                                <p class="text-muted small mb-3">No wholesale billing invoices match your filters. Click "Create Sale Invoice" to bill your corporate clients.</p>
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('finance.manage') || auth()->user()->hasPermission('customers.create'))
                                <a href="{{ route('admin.bandwidth-sale.invoices.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                                    <span>Create Sale Invoice</span>
                                </a>
                                @endif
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

{{-- Modal Collect Payment --}}
<div id="paymentModal" class="rd-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div class="card" style="width: 100%; max-width: 500px; background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 14px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3);">
        <div class="card-header d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid var(--border-subtle); background: transparent;">
            <h5 class="mb-0 fw-bold text-main">Collect Customer Payment</h5>
            <button type="button" class="btn-close" onclick="closePaymentModal()" style="filter: var(--btn-close-filter);"></button>
        </div>

        <form id="paymentForm" method="POST" class="p-3">
            @csrf
            <p id="payModalSubtitle" class="small text-muted mb-3"></p>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Collected Amount ({{ currency_symbol() }}) *</label>
                <input type="number" step="0.01" min="0.01" name="amount" id="pay_amount" class="form-control form-control-sm font-mono" required>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Collection Date *</label>
                    <input type="date" name="payment_date" class="form-control form-control-sm" required value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Payment Method *</label>
                    <select name="payment_method" class="form-select form-select-sm" required>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cash">Cash</option>
                        <option value="cheque">Cheque</option>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Reference / Cheque #</label>
                <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="e.g. TR-28192">
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Remarks</label>
                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Income Ledger credit remark">
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2" style="border-top:1px solid var(--border-subtle);">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closePaymentModal()">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Post Revenue Collection</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPaymentModal(inv) {
    document.getElementById('payModalSubtitle').innerText = 'Invoice: ' + inv.invoice_number + ' | Current Due: {{ currency_symbol() }}' + parseFloat(inv.due_amount).toFixed(2);
    document.getElementById('pay_amount').value = inv.due_amount;
    document.getElementById('pay_amount').max = inv.due_amount;
    document.getElementById('paymentForm').action = "/admin/bandwidth-sale/invoices/" + inv.id + "/payment";
    document.getElementById('paymentModal').style.display = 'flex';
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}
</script>
@endsection
