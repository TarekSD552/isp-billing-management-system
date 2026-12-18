@extends('layouts.app')

@section('title', __('navigation.bandwidth_sale') . ' - Create Invoice')

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.15), rgba(79, 70, 229, 0.25)); border-color: rgba(99, 102, 241, 0.3); color: #6366f1;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">Generate Bandwidth Sale Invoice</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Bill wholesale/corporate clients for dedicated bandwidth pipes, IP transit, and transmission</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.bandwidth-sale.invoices.index') }}" class="rd-btn rd-btn-outline">
                Back to Invoices
            </a>
        </div>
    </div>

    {{-- Form Card --}}
    <div class="card" style="max-width: 860px; margin: 0 auto; background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:14px; overflow:hidden;">
        <div class="card-body p-4">
            <form action="{{ route('admin.bandwidth-sale.invoices.store') }}" method="POST">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-md-6 col-12">
                        <label class="form-label small text-muted mb-1">Select Customer *</label>
                        <select name="customer_id" id="inv_customer" class="form-select form-select-sm" required onchange="handleCustomerSelect(this)">
                            <option value="">Choose Bandwidth Customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" 
                                    data-mbps="{{ $c->allocated_bandwidth_mbps }}" 
                                    data-rate="{{ $c->rate_per_mbps }}">
                                    {{ $c->company_name }} ({{ $c->customer_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-12">
                        <label class="form-label small text-muted mb-1">Invoice Number *</label>
                        <input type="text" name="invoice_number" class="form-control form-control-sm font-mono" value="{{ $suggestedNumber }}" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4 col-12">
                        <label class="form-label small text-muted mb-1">Billing Period (YYYY-MM) *</label>
                        <input type="month" name="billing_period" class="form-control form-control-sm" value="{{ date('Y-m') }}" required>
                    </div>
                    <div class="col-md-4 col-12">
                        <label class="form-label small text-muted mb-1">Invoice Date *</label>
                        <input type="date" name="invoice_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-4 col-12">
                        <label class="form-label small text-muted mb-1">Due Date</label>
                        <input type="date" name="due_date" class="form-control form-control-sm" value="{{ date('Y-m-d', strtotime('+10 days')) }}">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small text-muted mb-1">Service Description / Line Item *</label>
                    <input type="text" name="service_details" id="inv_details" class="form-control form-control-sm" required value="Dedicated Bandwidth Link (Internet & BDIX)">
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3 col-6">
                        <label class="form-label small text-muted mb-1">Capacity (Mbps) *</label>
                        <input type="number" step="1" min="1" name="capacity_mbps" id="calc_mbps" class="form-control form-control-sm font-mono" required placeholder="0" oninput="recalculateTotal()">
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label small text-muted mb-1">Rate / Mbps ({{ currency_symbol() }}) *</label>
                        <input type="number" step="0.01" min="0" name="rate_per_mbps" id="calc_rate" class="form-control form-control-sm font-mono" required placeholder="0.00" oninput="recalculateTotal()">
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label small text-muted mb-1">VAT / Tax ({{ currency_symbol() }})</label>
                        <input type="number" step="0.01" min="0" name="vat_tax" id="calc_add" class="form-control form-control-sm font-mono" value="0.00" oninput="recalculateTotal()">
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label small text-muted mb-1">Discount ({{ currency_symbol() }})</label>
                        <input type="number" step="0.01" min="0" name="discount" id="calc_disc" class="form-control form-control-sm font-mono" value="0.00" oninput="recalculateTotal()">
                    </div>
                </div>

                <!-- Calculated Summary Box -->
                <div class="p-3 mb-4 rounded-3 d-flex justify-content-between align-items-center" style="background: var(--bg-surface-secondary); border: 1px solid var(--border-subtle);">
                    <div>
                        <div class="text-muted small">Net Payable Calculation</div>
                        <div class="small fw-semibold text-main">(Capacity × Rate) + VAT/Tax - Discount</div>
                    </div>
                    <div class="text-end">
                        <div class="text-muted small">Total Invoice Amount</div>
                        <div id="display_total" class="h4 mb-0 fw-bold font-mono text-primary">{{ currency_symbol() }}0.00</div>
                    </div>
                </div>

                <div class="pt-3 mb-3" style="border-top: 1px dashed var(--border-subtle);">
                    <h6 class="fw-bold text-main mb-3">Initial Payment Collection at Issuance (Optional)</h6>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4 col-12">
                            <label class="form-label small text-muted mb-1">Paid Amount ({{ currency_symbol() }})</label>
                            <input type="number" step="0.01" min="0" name="paid_amount" class="form-control form-control-sm font-mono" value="0.00">
                        </div>
                        <div class="col-md-4 col-12">
                            <label class="form-label small text-muted mb-1">Payment Method</label>
                            <select name="payment_method" class="form-select form-select-sm">
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-12">
                            <label class="form-label small text-muted mb-1">Payment Ref #</label>
                            <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="TXN ID / Cheque #">
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small text-muted mb-1">Invoice Remarks / Bank Details to Print</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Bank account numbers, payment terms, or remarks to display on the invoice voucher..."></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2" style="border-top:1px solid var(--border-subtle);">
                    <a href="{{ route('admin.bandwidth-sale.invoices.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
                    <button type="submit" class="rd-btn rd-btn-primary">Generate Invoice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function handleCustomerSelect(select) {
    const selected = select.options[select.selectedIndex];
    if (selected && selected.value) {
        const mbps = selected.getAttribute('data-mbps');
        const rate = selected.getAttribute('data-rate');

        if (mbps) document.getElementById('calc_mbps').value = mbps;
        if (rate) document.getElementById('calc_rate').value = rate;
        recalculateTotal();
    }
}

function recalculateTotal() {
    const mbps = parseFloat(document.getElementById('calc_mbps').value) || 0;
    const rate = parseFloat(document.getElementById('calc_rate').value) || 0;
    const add = parseFloat(document.getElementById('calc_add').value) || 0;
    const disc = parseFloat(document.getElementById('calc_disc').value) || 0;

    const total = Math.max(0, (mbps * rate) + add - disc);
    document.getElementById('display_total').innerText = '{{ currency_symbol() }}' + total.toFixed(2);
}
</script>
@endsection
