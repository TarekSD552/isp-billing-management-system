@extends('layouts.app')

@section('title', 'Generate Manual Bill')

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="mbill-page-header">
    <div class="mbill-header-left">
        <div class="mbill-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom:0;">Generate Manual Bill</h1>
            <p class="page-subtitle" style="margin-bottom:0;">Issue an individual or ad-hoc invoice for a specific customer</p>
        </div>
    </div>
    <a href="{{ route('admin.bills.index') }}" class="rd-btn rd-btn-outline" id="back-to-bills-btn">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        Back to Invoices
    </a>
</div>

{{-- ===== TWO-COLUMN LAYOUT ===== --}}
<div class="mbill-layout">

    {{-- ===== LEFT: FORM CARD ===== --}}
    <div class="mbill-form-col">
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                    </svg>
                    Invoice Configuration
                </div>
            </div>

            <div class="rd-card-body">
                {{-- Validation Errors --}}
                @if ($errors->any())
                    <div class="mbill-error-box mb-4">
                        <div class="mbill-error-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div>
                            <p class="mbill-error-title">Please correct the following errors:</p>
                            <ul class="mbill-error-list">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form action="{{ route('admin.bills.store') }}" method="POST" id="create-bill-form">
                    @csrf

                    {{-- CUSTOMER SELECT --}}
                    <div class="rd-form-group">
                        <label class="rd-label" for="customer_id">
                            Select Customer <span class="mbill-required">*</span>
                        </label>
                        <div class="mbill-select-wrap">
                            <svg class="mbill-select-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                            <select id="customer_id" name="customer_id" class="rd-select mbill-select-padded" required onchange="handleCustomerSelect(this)">
                                <option value="">— Choose Customer —</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}"
                                        data-monthly-bill="{{ $c->effective_monthly_bill }}"
                                        data-prev-due="{{ $c->calculateTotalDue() }}"
                                        {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->customer_code }} — {{ $c->full_name }} ({{ $c->phone }}) [{{ $c->package->name ?? 'No Package' }}]
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- SECTION DIVIDER --}}
                    <div class="mbill-section-label">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                        </svg>
                        Billing Period
                    </div>

                    {{-- BILLING DATES ROW --}}
                    <div class="mbill-3col-grid">
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="billing_month">
                                Billing Month <span class="mbill-required">*</span>
                            </label>
                            <input type="month" id="billing_month" name="billing_month"
                                value="{{ old('billing_month', date('Y-m')) }}"
                                class="rd-input font-mono" required>
                        </div>
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="billing_date">
                                Billing Date <span class="mbill-required">*</span>
                            </label>
                            <input type="date" id="billing_date" name="billing_date"
                                value="{{ old('billing_date', date('Y-m-01')) }}"
                                class="rd-input font-mono" required>
                        </div>
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="due_date">
                                Due Date <span class="mbill-required">*</span>
                            </label>
                            <input type="date" id="due_date" name="due_date"
                                value="{{ old('due_date', date('Y-m-10')) }}"
                                class="rd-input font-mono" required>
                        </div>
                    </div>

                    {{-- SECTION DIVIDER --}}
                    <div class="mbill-section-label">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Charge Breakdown
                    </div>

                    {{-- CHARGE ROW --}}
                    <div class="mbill-3col-grid">
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="current_bill">
                                Package / Current Charge (৳) <span class="mbill-required">*</span>
                            </label>
                            <div class="mbill-currency-wrap">
                                <span class="mbill-currency-badge">৳</span>
                                <input type="number" step="0.01" min="0" id="current_bill" name="current_bill"
                                    value="{{ old('current_bill', '0.00') }}"
                                    class="rd-input mbill-currency-input font-mono" required oninput="calculateTotal()">
                            </div>
                        </div>
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="previous_due">
                                Previous Outstanding Due (৳)
                            </label>
                            <div class="mbill-currency-wrap">
                                <span class="mbill-currency-badge">৳</span>
                                <input type="number" step="0.01" min="0" id="previous_due" name="previous_due"
                                    value="{{ old('previous_due', '0.00') }}"
                                    class="rd-input mbill-currency-input font-mono" oninput="calculateTotal()">
                            </div>
                        </div>
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="discount">
                                Discount (৳)
                            </label>
                            <div class="mbill-currency-wrap">
                                <span class="mbill-currency-badge mbill-currency-badge--discount">−</span>
                                <input type="number" step="0.01" min="0" id="discount" name="discount"
                                    value="{{ old('discount', '0.00') }}"
                                    class="rd-input mbill-currency-input font-mono" oninput="calculateTotal()">
                            </div>
                        </div>
                    </div>

                    {{-- TOTAL PAYABLE SUMMARY --}}
                    <div class="mbill-total-box">
                        <div class="mbill-total-left">
                            <div class="mbill-total-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" />
                                </svg>
                            </div>
                            <div>
                                <div class="mbill-total-label">Calculated Total Payable</div>
                                <div class="mbill-total-formula">Current Charge + Previous Due − Discount</div>
                            </div>
                        </div>
                        <div class="mbill-total-right">
                            <span class="font-mono mbill-total-amount" id="payableDisplay">৳0.00</span>
                        </div>
                    </div>

                    {{-- NOTES --}}
                    <div class="rd-form-group mb-0">
                        <label class="rd-label" for="notes">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13" style="display:inline-block;vertical-align:-1px;margin-right:3px;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                            Internal Remarks / Notes
                        </label>
                        <textarea id="notes" name="notes" rows="4" class="rd-textarea"
                            placeholder="Optional invoice notes, manual adjustments, or context for this bill...">{{ old('notes') }}</textarea>
                    </div>
                </form>
            </div>

            {{-- ACTION FOOTER --}}
            <div class="rd-card-footer mbill-action-footer">
                <a href="{{ route('admin.bills.index') }}" class="rd-btn rd-btn-ghost">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Cancel
                </a>
                <button type="submit" form="create-bill-form" class="rd-btn rd-btn-primary" id="submit-bill-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    Create and Issue Bill
                </button>
            </div>
        </div>
    </div>

    {{-- ===== RIGHT: BILLING RULES PANEL ===== --}}
    <div class="mbill-rules-col">

        {{-- Quick Summary Card --}}
        <div class="rd-card mbill-summary-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                    Invoice Preview
                </div>
            </div>
            <div class="rd-card-body" style="padding:1.25rem 1.5rem;">
                <div class="mbill-preview-row">
                    <span class="mbill-preview-label">Customer</span>
                    <span class="mbill-preview-val" id="preview-subscriber">—</span>
                </div>
                <div class="mbill-preview-row">
                    <span class="mbill-preview-label">Current Charge</span>
                    <span class="mbill-preview-val font-mono" id="preview-charge">৳0.00</span>
                </div>
                <div class="mbill-preview-row">
                    <span class="mbill-preview-label">Previous Due</span>
                    <span class="mbill-preview-val font-mono" id="preview-prev">৳0.00</span>
                </div>
                <div class="mbill-preview-row">
                    <span class="mbill-preview-label">Discount</span>
                    <span class="mbill-preview-val font-mono mbill-discount-val" id="preview-discount">−৳0.00</span>
                </div>
                <div class="mbill-preview-divider"></div>
                <div class="mbill-preview-row mbill-preview-total-row">
                    <span class="mbill-preview-total-label">Total Payable</span>
                    <span class="mbill-preview-total-amount font-mono" id="preview-total">৳0.00</span>
                </div>
            </div>
        </div>

        {{-- Billing Rules Card --}}
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    Billing Rules
                </div>
            </div>
            <div class="rd-card-body" style="padding:1.25rem 1.5rem;">
                <div class="mbill-rule-item">
                    <div class="mbill-rule-icon mbill-rule-icon--purple">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="mbill-rule-text">
                        <div class="mbill-rule-title">Idempotency</div>
                        <div class="mbill-rule-desc">A customer can only have one bill generated per calendar month. Duplicate generation is prevented.</div>
                    </div>
                </div>

                <div class="mbill-rule-item">
                    <div class="mbill-rule-icon mbill-rule-icon--amber">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="mbill-rule-text">
                        <div class="mbill-rule-title">Grace Period</div>
                        <div class="mbill-rule-desc">Default grace period of <strong>{{ setting('billing_grace_days', 3) }} days</strong> is applied automatically after the due date.</div>
                    </div>
                </div>

                <div class="mbill-rule-item" style="margin-bottom:0;">
                    <div class="mbill-rule-icon mbill-rule-icon--emerald">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                        </svg>
                    </div>
                    <div class="mbill-rule-text">
                        <div class="mbill-rule-title">Payment Application</div>
                        <div class="mbill-rule-desc">When payments are received, they are applied directly to reduce this bill's due amount and any unpaid arrears.</div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
/* =============================================
   Manual Bill Create — Page-scoped Styles
   ============================================= */

/* Page Header */
.mbill-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.mbill-header-left {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.mbill-icon-box {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    background: linear-gradient(135deg, rgba(99, 102, 241, 0.22), rgba(79, 70, 229, 0.38));
    border: 1px solid rgba(99, 102, 241, 0.42);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #818cf8;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(99, 102, 241, 0.22);
}

/* Two-column layout */
.mbill-layout {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 1.5rem;
    align-items: start;
}

.mbill-form-col,
.mbill-rules-col {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    min-width: 0;
}

/* Tablet: stack */
@media (max-width: 1024px) {
    .mbill-layout {
        grid-template-columns: 1fr;
    }
    .mbill-rules-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
}

@media (max-width: 640px) {
    .mbill-rules-col {
        grid-template-columns: 1fr;
    }
}

/* Error box */
.mbill-error-box {
    display: flex;
    gap: 0.9rem;
    align-items: flex-start;
    background: rgba(239, 68, 68, 0.08);
    border: 1px solid rgba(239, 68, 68, 0.3);
    border-radius: 10px;
    padding: 1rem 1.15rem;
    color: #f87171;
}

.mbill-error-icon {
    color: #f87171;
    flex-shrink: 0;
    margin-top: 0.1rem;
}

.mbill-error-title {
    font-weight: 600;
    font-size: 0.85rem;
    margin: 0 0 0.35rem;
    color: #f87171;
}

.mbill-error-list {
    margin: 0;
    padding-left: 1.15rem;
    font-size: 0.82rem;
    line-height: 1.6;
}

/* Required asterisk */
.mbill-required {
    color: #f87171;
    font-weight: 700;
    margin-left: 1px;
}

/* Subscriber select with icon */
.mbill-select-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.mbill-select-icon {
    position: absolute;
    left: 0.9rem;
    color: var(--text-dim);
    pointer-events: none;
    z-index: 1;
}

.mbill-select-padded {
    padding-left: 2.45rem !important;
}

/* Section sub-labels */
.mbill-section-label {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--text-dim);
    margin: 1.5rem 0 0.85rem;
    padding-bottom: 0.6rem;
    border-bottom: 1px solid var(--border-subtle);
}

/* Three-column field grids */
.mbill-3col-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

@media (max-width: 768px) {
    .mbill-3col-grid {
        grid-template-columns: 1fr;
    }
}

/* Currency input wrapper */
.mbill-currency-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.mbill-currency-badge {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--text-dim);
    background: rgba(255, 255, 255, 0.04);
    border-right: 1px solid var(--border-subtle);
    border-radius: var(--radius-md) 0 0 var(--radius-md);
    pointer-events: none;
    font-family: var(--font-mono);
}

.mbill-currency-badge--discount {
    color: #34d399;
}

.mbill-currency-input {
    padding-left: 2.65rem !important;
}

/* Total Payable Summary Box */
.mbill-total-box {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.1rem 1.35rem;
    margin: 1.5rem 0;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(79, 70, 229, 0.06));
    border: 1px solid rgba(99, 102, 241, 0.28);
    gap: 1rem;
}

.mbill-total-left {
    display: flex;
    align-items: center;
    gap: 0.9rem;
}

.mbill-total-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: rgba(99, 102, 241, 0.15);
    border: 1px solid rgba(99, 102, 241, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #818cf8;
    flex-shrink: 0;
}

.mbill-total-label {
    font-weight: 700;
    font-size: 0.9rem;
    color: var(--text-main);
    margin-bottom: 0.15rem;
}

.mbill-total-formula {
    font-size: 0.72rem;
    color: var(--text-dim);
    font-family: var(--font-mono);
}

.mbill-total-amount {
    font-size: 1.55rem;
    font-weight: 800;
    color: #a5b4fc;
    letter-spacing: -0.02em;
    white-space: nowrap;
}

/* Action footer */
.mbill-action-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 0.75rem;
}

.mbill-action-footer .rd-btn {
    height: 42px;
    padding: 0 1.25rem;
    font-size: 0.88rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* Invoice Preview card */
.mbill-preview-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.4rem 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
    gap: 0.5rem;
}

.mbill-preview-row:last-child {
    border-bottom: none;
}

.mbill-preview-label {
    font-size: 0.78rem;
    color: var(--text-muted);
    white-space: nowrap;
}

.mbill-preview-val {
    font-size: 0.82rem;
    color: var(--text-main);
    text-align: right;
    word-break: break-all;
}

.mbill-discount-val {
    color: #34d399;
}

.mbill-preview-divider {
    height: 1px;
    background: rgba(99, 102, 241, 0.2);
    margin: 0.6rem 0;
}

.mbill-preview-total-row {
    padding: 0.5rem 0 0;
}

.mbill-preview-total-label {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--text-main);
}

.mbill-preview-total-amount {
    font-size: 1.1rem;
    font-weight: 800;
    color: #a5b4fc;
}

/* Billing Rules items */
.mbill-rule-item {
    display: flex;
    gap: 0.85rem;
    align-items: flex-start;
    margin-bottom: 1.15rem;
}

.mbill-rule-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 0.1rem;
}

.mbill-rule-icon--purple {
    background: rgba(99, 102, 241, 0.15);
    border: 1px solid rgba(99, 102, 241, 0.3);
    color: #818cf8;
}

.mbill-rule-icon--amber {
    background: rgba(245, 158, 11, 0.12);
    border: 1px solid rgba(245, 158, 11, 0.25);
    color: #f59e0b;
}

.mbill-rule-icon--emerald {
    background: rgba(16, 185, 129, 0.12);
    border: 1px solid rgba(16, 185, 129, 0.25);
    color: #10b981;
}

.mbill-rule-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--text-main);
    margin-bottom: 0.2rem;
}

.mbill-rule-desc {
    font-size: 0.78rem;
    color: var(--text-dim);
    line-height: 1.55;
}

/* rd-textarea height override for notes */
.rd-textarea {
    min-height: 100px;
    resize: vertical;
    line-height: 1.6;
}

/* Ensure date/month inputs are styled properly */
input[type="date"].rd-input,
input[type="month"].rd-input {
    color-scheme: dark;
}
</style>

<script>
function handleCustomerSelect(select) {
    const selected = select.options[select.selectedIndex];
    if (selected && selected.value) {
        const rate    = selected.getAttribute('data-monthly-bill') || '0.00';
        const prevDue = selected.getAttribute('data-prev-due') || '0.00';
        document.getElementById('current_bill').value  = parseFloat(rate).toFixed(2);
        document.getElementById('previous_due').value  = parseFloat(prevDue).toFixed(2);
        // Update preview subscriber name
        document.getElementById('preview-subscriber').textContent =
            selected.text.split(' — ')[1]?.split(' (')[0] || selected.text;
        calculateTotal();
    } else {
        document.getElementById('preview-subscriber').textContent = '—';
    }
}

function calculateTotal() {
    const current = parseFloat(document.getElementById('current_bill').value) || 0;
    const prev    = parseFloat(document.getElementById('previous_due').value) || 0;
    const disc    = parseFloat(document.getElementById('discount').value) || 0;
    const total   = Math.max(0, current + prev - disc);

    const fmt = v => '৳' + v.toFixed(2);

    // Main payable display (in-form summary box)
    document.getElementById('payableDisplay').innerText = fmt(total);

    // Right-panel preview
    document.getElementById('preview-charge').textContent   = fmt(current);
    document.getElementById('preview-prev').textContent     = fmt(prev);
    document.getElementById('preview-discount').textContent = '−' + fmt(disc);
    document.getElementById('preview-total').textContent    = fmt(total);
}

document.addEventListener('DOMContentLoaded', function () {
    calculateTotal();
    // Restore subscriber preview if form had old values (after validation failure)
    const sel = document.getElementById('customer_id');
    if (sel && sel.value) {
        const opt = sel.options[sel.selectedIndex];
        if (opt) {
            document.getElementById('preview-subscriber').textContent =
                opt.text.split(' — ')[1]?.split(' (')[0] || opt.text;
        }
    }
});
</script>
@endsection
