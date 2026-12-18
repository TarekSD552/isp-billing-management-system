@extends('layouts.app')

@section('title', 'Generate Rental Bill')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div>
            <h1 class="page-title">Generate Rental Invoice</h1>
            <p class="page-desc">Issue an infrastructure rental invoice for a partner.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.rentals.billing.index') }}" class="rd-btn rd-btn-outline">
            &larr; Back to Invoices
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 650px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">Invoice Details</h2>
    </div>
    <div class="rd-card-body">
        <form action="{{ route('admin.rentals.billing.store') }}" method="POST">
            @csrf

            <div class="rd-form-group">
                <label class="rd-form-label">Rental Partner <span style="color: var(--danger);">*</span></label>
                <select name="partner_id" id="partner_id" class="rd-form-select @error('partner_id') is-invalid @enderror" required onchange="updateAmount(this)">
                    <option value="">Select Partner</option>
                    @foreach($partners as $p)
                        <option value="{{ $p->id }}" data-charge="{{ $p->monthly_charge }}" {{ old('partner_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->name }} {{ $p->company_name ? "({$p->company_name})" : '' }} — {{ currency_symbol() }} {{ number_format($p->monthly_charge, 2) }}/mo
                        </option>
                    @endforeach
                </select>
                @error('partner_id') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                <div class="rd-form-group">
                    <label class="rd-form-label">Billing Period <span style="color: var(--danger);">*</span></label>
                    <input type="month" name="billing_period" class="rd-form-input @error('billing_period') is-invalid @enderror" value="{{ old('billing_period', date('Y-m')) }}" required>
                    @error('billing_period') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Amount ({{ currency_symbol() }}) <span style="color: var(--danger);">*</span></label>
                    <input type="number" step="0.01" name="amount" id="bill_amount" class="rd-form-input @error('amount') is-invalid @enderror" value="{{ old('amount', 0.00) }}" required>
                    @error('amount') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="rd-form-group" style="margin-top: 1rem;">
                <label class="rd-form-label">Payment Due Date <span style="color: var(--danger);">*</span></label>
                <input type="date" name="due_date" class="rd-form-input @error('due_date') is-invalid @enderror" value="{{ old('due_date', date('Y-m-10', strtotime('+10 days'))) }}" required>
                @error('due_date') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
            </div>

            <div class="rd-form-group" style="margin-top: 1rem;">
                <label class="rd-form-label">Notes / Breakdown</label>
                <textarea name="notes" rows="3" class="rd-form-input @error('notes') is-invalid @enderror" placeholder="Optional notes for invoice printout...">{{ old('notes') }}</textarea>
                @error('notes') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
            </div>

            <div style="margin-top: 1.5rem; display: flex; gap: 0.75rem; justify-content: flex-end;">
                <a href="{{ route('admin.rentals.billing.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
                <button type="submit" class="rd-btn rd-btn-primary">Generate Invoice</button>
            </div>
        </form>
    </div>
</div>

<script>
function updateAmount(select) {
    var option = select.options[select.selectedIndex];
    var charge = option.getAttribute('data-charge');
    if (charge) {
        document.getElementById('bill_amount').value = parseFloat(charge).toFixed(2);
    }
}
</script>
@endsection
