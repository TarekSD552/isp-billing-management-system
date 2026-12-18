@extends('layouts.app')

@section('title', 'Record Manual Payment')

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="mpay-page-header">
    <div class="mpay-header-left">
        <div class="mpay-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom:0;">Record Manual Payment</h1>
            <p class="page-subtitle" style="margin-bottom:0;">Record verified customer payments and update billing records</p>
        </div>
    </div>
    <a href="{{ route('admin.payments.index') }}" class="rd-btn rd-btn-outline" id="back-to-payments-btn">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        Back to Payments
    </a>
</div>

{{-- ===== TWO-COLUMN LAYOUT ===== --}}
<div class="mpay-layout">

    {{-- ===== LEFT: PAYMENT FORM CARD ===== --}}
    <div class="mpay-form-col">
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                    </svg>
                    Payment Transaction Details
                </div>
            </div>

            <div class="rd-card-body">
                {{-- Validation Errors --}}
                @if ($errors->any())
                    <div class="mpay-error-box mb-4">
                        <div class="mpay-error-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div>
                            <p class="mpay-error-title">Please correct the following errors:</p>
                            <ul class="mpay-error-list">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form action="{{ route('admin.payments.store') }}" method="POST" enctype="multipart/form-data" id="payment-create-form">
                    @csrf
                    {{-- ── SECTION 1: SUBSCRIBER & INVOICE ALLOCATION ── --}}
                    <div class="mpay-section-label">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                        Customer &amp; Invoice Allocation
                    </div>

                    <div class="mpay-2col-grid">
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="customer_id">
                                Select Customer <span class="mpay-required">*</span>
                            </label>
                            <div class="mpay-select-wrap">
                                <svg class="mpay-select-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                                <select id="customer_id" name="customer_id" class="rd-select mpay-select-padded" required onchange="handleCustomerSelect(this)">
                                    <option value="">— Select Customer —</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}"
                                            data-total-due="{{ $c->calculateTotalDue() }}"
                                            data-name="{{ $c->full_name }}"
                                            data-code="{{ $c->customer_code }}"
                                            data-channel="{{ old('payment_method', 'cash') }}"
                                            {{ (old('customer_id', $selectedCustomer->id ?? null) == $c->id) ? 'selected' : '' }}>
                                            {{ $c->customer_code }} — {{ $c->full_name }} ({{ $c->phone }}) [Total Due: ৳{{ number_format($c->calculateTotalDue(), 2) }}]
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="bill_id">
                                Allocate to Invoice <span class="mpay-hint" style="font-size:0.75rem; color:var(--text-dim);">(Optional)</span>
                            </label>
                            <div class="mpay-select-wrap">
                                <select id="bill_id" name="bill_id" class="rd-select" onchange="handleBillSelect(this)">
                                    <option value="">— General Account Payment (All Outstanding) —</option>
                                    @if(isset($unpaidBills))
                                        @foreach($unpaidBills as $ub)
                                            <option value="{{ $ub->id }}"
                                                data-due="{{ $ub->due_amount }}"
                                                data-bill-num="{{ $ub->bill_number }}"
                                                data-month="{{ $ub->billing_month }}"
                                                {{ (old('bill_id', $selectedBill->id ?? request('bill_id')) == $ub->id) ? 'selected' : '' }}>
                                                #{{ $ub->bill_number }} ({{ date('M Y', strtotime($ub->billing_month . '-01')) }}) — Due: ৳{{ number_format($ub->due_amount, 2) }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Target Invoice Context Banner --}}
                    <div class="mpay-invoice-banner" id="invoice-context-banner" style="margin-top: 0.85rem; padding: 0.75rem 1rem; border-radius: 8px; background: rgba(59, 130, 246, 0.08); border: 1px solid rgba(59, 130, 246, 0.25); display: {{ $selectedBill ? 'flex' : 'none' }}; align-items: center; justify-content: space-between;">
                        <div style="display:flex; align-items:center; gap:0.6rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <div>
                                <span style="font-weight:600; font-size:0.85rem; color:var(--text-main);" id="banner-invoice-title">
                                    {{ $selectedBill ? 'Target Invoice: #' . $selectedBill->bill_number : 'Target Invoice' }}
                                </span>
                                <span style="font-size:0.78rem; color:var(--text-muted); margin-left:0.5rem;" id="banner-invoice-month">
                                    {{ $selectedBill ? '(' . date('F Y', strtotime($selectedBill->billing_month . '-01')) . ')' : '' }}
                                </span>
                            </div>
                        </div>
                        <div style="font-family:var(--font-mono); font-weight:700; font-size:0.95rem; color:#f87171;" id="banner-invoice-due">
                            {{ $selectedBill ? 'Due: ৳' . number_format($selectedBill->due_amount, 2) : '' }}
                        </div>
                    </div>

                    {{-- ── SECTION 2: PAYMENT DETAILS ── --}}
                    <div class="mpay-section-label">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Payment Details
                    </div>

                    <div class="mpay-2col-grid">
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="amount">
                                Payment Amount (৳) <span class="mpay-required">*</span>
                            </label>
                            <div class="mpay-currency-wrap">
                                <span class="mpay-currency-badge mpay-currency-badge--emerald">৳</span>
                                <input type="number" step="0.01" min="0" id="amount" name="amount"
                                    value="{{ old('amount') }}"
                                    class="rd-input mpay-currency-input font-mono"
                                    placeholder="0.00" required
                                    oninput="updatePaymentPreview()">
                            </div>
                        </div>
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="payment_method">
                                Payment Channel <span class="mpay-required">*</span>
                            </label>
                            <select id="payment_method" name="payment_method" class="rd-select" required onchange="updatePaymentPreview()">
                                <option value="cash"   {{ old('payment_method') === 'cash'   ? 'selected' : '' }}>Cash Collection</option>
                                <option value="bkash"  {{ old('payment_method') === 'bkash'  ? 'selected' : '' }}>bKash</option>
                                <option value="nagad"  {{ old('payment_method') === 'nagad'  ? 'selected' : '' }}>Nagad</option>
                                <option value="rocket" {{ old('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                                <option value="bank"   {{ old('payment_method') === 'bank'   ? 'selected' : '' }}>Bank Deposit / Transfer</option>
                            </select>
                        </div>
                    </div>

                    {{-- ── SECTION 3: TRANSACTION INFO ── --}}
                    <div class="mpay-section-label">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                        </svg>
                        Transaction Information
                    </div>

                    <div class="mpay-2col-grid">
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="transaction_id">Transaction / Reference ID</label>
                            <input type="text" id="transaction_id" name="transaction_id"
                                value="{{ old('transaction_id') }}"
                                class="rd-input font-mono"
                                placeholder="e.g. 9J4K2L8M">
                        </div>
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="sender_number">Sender Phone / Account Number</label>
                            <input type="text" id="sender_number" name="sender_number"
                                value="{{ old('sender_number') }}"
                                class="rd-input font-mono"
                                placeholder="e.g. 01711223344">
                        </div>
                    </div>

                    {{-- ── SECTION 4: DATE & PROOF ── --}}
                    <div class="mpay-section-label">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                        </svg>
                        Payment Date &amp; Proof
                    </div>

                    <div class="mpay-2col-grid">
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="payment_date">
                                Payment Date <span class="mpay-required">*</span>
                            </label>
                            <input type="date" id="payment_date" name="payment_date"
                                value="{{ old('payment_date', date('Y-m-d')) }}"
                                class="rd-input font-mono" required>
                        </div>
                        <div class="rd-form-group mb-0">
                            <label class="rd-label" for="screenshot">Deposit Slip / Screenshot</label>
                            <div class="mpay-upload-box" id="upload-box" onclick="document.getElementById('screenshot').click()">
                                <div class="mpay-upload-inner">
                                    <div class="mpay-upload-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                        </svg>
                                    </div>
                                    <div class="mpay-upload-text">
                                        <span class="mpay-upload-title" id="upload-label">Upload Payment Proof</span>
                                        <span class="mpay-upload-hint">JPG, PNG or PDF &bull; Max 5MB</span>
                                    </div>
                                </div>
                                <input type="file" id="screenshot" name="screenshot" accept="image/*,.pdf"
                                    class="mpay-file-hidden"
                                    onchange="handleFileSelect(this)">
                            </div>
                            <p class="mpay-upload-note">Stored in private protected storage — not publicly accessible.</p>
                        </div>
                    </div>

                    {{-- ── SECTION 5: NOTES ── --}}
                    <div class="mpay-section-label">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        Administrative Notes
                    </div>

                    <div class="rd-form-group mb-0">
                        <label class="rd-label" for="notes">Internal Remarks</label>
                        <textarea id="notes" name="notes" rows="3" class="rd-textarea"
                            placeholder="Optional internal comments, payment verification notes, or additional information...">{{ old('notes') }}</textarea>
                    </div>

                    {{-- ── APPROVE IMMEDIATELY PANEL ── --}}
                    <div class="mpay-approve-panel" id="approve-panel">
                        <input class="mpay-approve-checkbox" type="checkbox"
                            name="auto_approve" value="1" id="auto_approve" checked
                            onchange="toggleApprovePanel(this)">
                        <label for="auto_approve" class="mpay-approve-label">
                            <div class="mpay-approve-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="mpay-approve-text">
                                <span class="mpay-approve-title">Verify and Approve Immediately</span>
                                <span class="mpay-approve-desc">Approve this payment immediately, update the customer balance, invoice due amount, and financial ledger.</span>
                            </div>
                        </label>
                    </div>
                </form>
            </div>

            {{-- ACTION FOOTER --}}
            <div class="rd-card-footer mpay-action-footer">
                <a href="{{ route('admin.payments.index') }}" class="rd-btn rd-btn-ghost">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Cancel
                </a>
                <button type="submit" form="payment-create-form" class="rd-btn rd-btn-success" id="save-payment-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    Save Payment Record
                </button>
            </div>
        </div>
    </div>

    {{-- ===== RIGHT: SUMMARY + VERIFICATION INFO ===== --}}
    <div class="mpay-sidebar-col">

        {{-- Payment Summary Card --}}
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:#34d399;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" />
                    </svg>
                    Payment Summary
                </div>
            </div>
            <div class="rd-card-body" style="padding:1.25rem 1.5rem;">

                <div class="mpay-sum-row">
                    <span class="mpay-sum-label">Customer</span>
                    <span class="mpay-sum-val" id="sum-subscriber">—</span>
                </div>
                <div class="mpay-sum-row">
                    <span class="mpay-sum-label">Customer Code</span>
                    <span class="mpay-sum-val font-mono" id="sum-code">—</span>
                </div>
                <div class="mpay-sum-row" id="sum-target-invoice-row" style="{{ $selectedBill ? '' : 'display:none;' }}">
                    <span class="mpay-sum-label">Target Invoice</span>
                    <span class="mpay-sum-val font-mono" id="sum-target-invoice" style="color:var(--primary-light);">{{ $selectedBill ? '#' . $selectedBill->bill_number : '—' }}</span>
                </div>

                <div class="mpay-sum-divider"></div>

                <div class="mpay-sum-row">
                    <span class="mpay-sum-label">Outstanding Due</span>
                    <span class="mpay-sum-val font-mono mpay-sum-due" id="sum-due">৳0.00</span>
                </div>
                <div class="mpay-sum-row">
                    <span class="mpay-sum-label">Payment Amount</span>
                    <span class="mpay-sum-val font-mono mpay-sum-paid" id="sum-amount">৳0.00</span>
                </div>

                <div class="mpay-sum-divider"></div>

                <div class="mpay-sum-row mpay-sum-remaining-row">
                    <span class="mpay-sum-remaining-label">Remaining Due</span>
                    <span class="mpay-sum-remaining-val font-mono" id="sum-remaining">৳0.00</span>
                </div>

                <div class="mpay-sum-row" style="margin-top:0.5rem;">
                    <span class="mpay-sum-label">Payment Channel</span>
                    <span class="mpay-sum-val" id="sum-channel">Cash Collection</span>
                </div>
            </div>
        </div>

        {{-- Payment Verification Info Card --}}
        <div class="rd-card">
            <div class="rd-card-header">
                <div class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:var(--primary-light);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    Verification Info
                </div>
            </div>
            <div class="rd-card-body" style="padding:1.25rem 1.5rem;">

                <div class="mpay-vinfo-item">
                    <div class="mpay-vinfo-icon mpay-vinfo-icon--emerald">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="mpay-vinfo-text">
                        <div class="mpay-vinfo-title">Immediate Approval</div>
                        <div class="mpay-vinfo-desc">When recording verified cash or bank deposits in person, leave "Verify and Approve Immediately" checked.</div>
                    </div>
                </div>

                <div class="mpay-vinfo-item">
                    <div class="mpay-vinfo-icon mpay-vinfo-icon--purple">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                        </svg>
                    </div>
                    <div class="mpay-vinfo-text">
                        <div class="mpay-vinfo-title">Ledger Impact</div>
                        <div class="mpay-vinfo-desc">Approved payments instantly credit the "Customer Subscription" income ledger and adjust outstanding arrears.</div>
                    </div>
                </div>

                <div class="mpay-vinfo-item" style="margin-bottom:0;">
                    <div class="mpay-vinfo-icon mpay-vinfo-icon--amber">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                        </svg>
                    </div>
                    <div class="mpay-vinfo-text">
                        <div class="mpay-vinfo-title">Attachments</div>
                        <div class="mpay-vinfo-desc">Screenshots and slips are stored on an isolated private volume and cannot be accessed publicly.</div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<style>
/* =============================================
   Record Manual Payment — Page-scoped Styles
   ============================================= */

/* Page Header */
.mpay-page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.mpay-header-left {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.mpay-icon-box {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.18), rgba(5, 150, 105, 0.32));
    border: 1px solid rgba(16, 185, 129, 0.38);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #34d399;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(16, 185, 129, 0.18);
}

/* Two-column layout */
.mpay-layout {
    display: grid;
    grid-template-columns: 1fr 308px;
    gap: 1.5rem;
    align-items: start;
}

.mpay-form-col,
.mpay-sidebar-col {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    min-width: 0;
}

@media (max-width: 1024px) {
    .mpay-layout {
        grid-template-columns: 1fr;
    }
    .mpay-sidebar-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
}

@media (max-width: 640px) {
    .mpay-sidebar-col {
        grid-template-columns: 1fr;
    }
}

/* Error box */
.mpay-error-box {
    display: flex;
    gap: 0.9rem;
    align-items: flex-start;
    background: rgba(239, 68, 68, 0.08);
    border: 1px solid rgba(239, 68, 68, 0.3);
    border-radius: 10px;
    padding: 1rem 1.15rem;
    color: #f87171;
}
.mpay-error-icon { color: #f87171; flex-shrink: 0; margin-top: 0.1rem; }
.mpay-error-title { font-weight: 600; font-size: 0.85rem; margin: 0 0 0.35rem; color: #f87171; }
.mpay-error-list  { margin: 0; padding-left: 1.15rem; font-size: 0.82rem; line-height: 1.6; }

/* Required asterisk */
.mpay-required { color: #f87171; font-weight: 700; margin-left: 1px; }

/* Section sub-labels */
.mpay-section-label {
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
.mpay-section-label:first-of-type { margin-top: 0; }

/* Subscriber select with icon */
.mpay-select-wrap {
    position: relative;
    display: flex;
    align-items: center;
}
.mpay-select-icon {
    position: absolute;
    left: 0.9rem;
    color: var(--text-dim);
    pointer-events: none;
    z-index: 1;
}
.mpay-select-padded { padding-left: 2.45rem !important; }

/* 2-column field grid */
.mpay-2col-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 0;
}
@media (max-width: 640px) {
    .mpay-2col-grid { grid-template-columns: 1fr; }
}

/* Currency input */
.mpay-currency-wrap {
    position: relative;
    display: flex;
    align-items: center;
}
.mpay-currency-badge {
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
.mpay-currency-badge--emerald { color: #34d399; }
.mpay-currency-input { padding-left: 2.65rem !important; }

/* File upload box */
.mpay-upload-box {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    padding: 0.75rem 1rem;
    background: rgba(15, 23, 42, 0.6);
    border: 1px dashed rgba(255, 255, 255, 0.18);
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: all 0.2s;
    min-height: 52px;
}
.mpay-upload-box:hover {
    border-color: rgba(99, 102, 241, 0.45);
    background: rgba(99, 102, 241, 0.06);
}
.mpay-upload-inner {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    width: 100%;
    pointer-events: none;
}
.mpay-upload-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: rgba(99, 102, 241, 0.12);
    border: 1px solid rgba(99, 102, 241, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #818cf8;
    flex-shrink: 0;
}
.mpay-upload-text {
    display: flex;
    flex-direction: column;
    gap: 0.08rem;
    min-width: 0;
}
.mpay-upload-title {
    font-size: 0.83rem;
    font-weight: 600;
    color: var(--text-main);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mpay-upload-hint {
    font-size: 0.72rem;
    color: var(--text-dim);
}
.mpay-file-hidden {
    position: absolute;
    width: 0;
    height: 0;
    opacity: 0;
    pointer-events: none;
}
.mpay-upload-note {
    font-size: 0.72rem;
    color: var(--text-dim);
    margin: 0.3rem 0 0;
    line-height: 1.4;
}

/* Verify & Approve panel */
.mpay-approve-panel {
    display: flex;
    align-items: flex-start;
    gap: 0;
    margin-top: 1.5rem;
    padding: 1.1rem 1.25rem;
    border-radius: 12px;
    background: rgba(16, 185, 129, 0.06);
    border: 1px solid rgba(16, 185, 129, 0.22);
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
}
.mpay-approve-panel.is-checked {
    background: rgba(16, 185, 129, 0.1);
    border-color: rgba(16, 185, 129, 0.4);
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
}
.mpay-approve-checkbox {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}
.mpay-approve-label {
    display: flex;
    align-items: flex-start;
    gap: 0.9rem;
    cursor: pointer;
    width: 100%;
}
.mpay-approve-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.32);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #34d399;
    flex-shrink: 0;
    margin-top: 0.1rem;
    transition: all 0.2s;
}
.mpay-approve-panel.is-checked .mpay-approve-icon {
    background: rgba(16, 185, 129, 0.25);
    border-color: rgba(16, 185, 129, 0.5);
}
.mpay-approve-text {
    display: flex;
    flex-direction: column;
    gap: 0.18rem;
}
.mpay-approve-title {
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--text-main);
    display: block;
}
.mpay-approve-desc {
    font-size: 0.79rem;
    color: var(--text-muted);
    line-height: 1.5;
    display: block;
}

/* Action footer */
.mpay-action-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
}
.mpay-action-footer .rd-btn {
    height: 42px;
    padding: 0 1.25rem;
    font-size: 0.88rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}
@media (max-width: 480px) {
    .mpay-action-footer {
        flex-direction: column-reverse;
    }
    .mpay-action-footer .rd-btn {
        width: 100%;
        justify-content: center;
    }
}

/* Payment Summary card rows */
.mpay-sum-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.4rem 0;
    gap: 0.5rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
}
.mpay-sum-row:last-child { border-bottom: none; }
.mpay-sum-label {
    font-size: 0.78rem;
    color: var(--text-muted);
    white-space: nowrap;
}
.mpay-sum-val {
    font-size: 0.83rem;
    color: var(--text-main);
    text-align: right;
    word-break: break-word;
}
.mpay-sum-due  { color: #f87171 !important; }
.mpay-sum-paid { color: #34d399 !important; }
.mpay-sum-divider {
    height: 1px;
    background: rgba(255, 255, 255, 0.07);
    margin: 0.6rem 0;
}
.mpay-sum-remaining-row { padding-top: 0.5rem; }
.mpay-sum-remaining-label {
    font-size: 0.83rem;
    font-weight: 700;
    color: var(--text-main);
}
.mpay-sum-remaining-val {
    font-size: 1.05rem;
    font-weight: 800;
    color: #f87171;
}
.mpay-sum-remaining-val.cleared { color: #34d399; }

/* Verification info items */
.mpay-vinfo-item {
    display: flex;
    gap: 0.85rem;
    align-items: flex-start;
    margin-bottom: 1.1rem;
}
.mpay-vinfo-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 0.08rem;
}
.mpay-vinfo-icon--emerald {
    background: rgba(16, 185, 129, 0.12);
    border: 1px solid rgba(16, 185, 129, 0.25);
    color: #34d399;
}
.mpay-vinfo-icon--purple {
    background: rgba(99, 102, 241, 0.12);
    border: 1px solid rgba(99, 102, 241, 0.25);
    color: #818cf8;
}
.mpay-vinfo-icon--amber {
    background: rgba(245, 158, 11, 0.12);
    border: 1px solid rgba(245, 158, 11, 0.25);
    color: #f59e0b;
}
.mpay-vinfo-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--text-main);
    margin-bottom: 0.18rem;
}
.mpay-vinfo-desc {
    font-size: 0.77rem;
    color: var(--text-dim);
    line-height: 1.55;
}

/* date input dark color scheme */
input[type="date"].rd-input { color-scheme: dark; }

/* rd-textarea */
.rd-textarea {
    min-height: 100px;
    resize: vertical;
    line-height: 1.6;
}
</style>

<script>
// Channel display labels
const channelLabels = {
    cash:   'Cash Collection',
    bkash:  'bKash',
    nagad:  'Nagad',
    rocket: 'Rocket',
    bank:   'Bank Deposit / Transfer',
};

// Preloaded unpaid bills mapping by customer ID
const unpaidBillsByCustomer = @json($unpaidBillsByCustomer ?? []);

// Preselected bill ID from server
const initialBillId = '{{ old('bill_id', $selectedBill->id ?? request('bill_id', '')) }}';

// Stored outstanding due for current context (invoice or customer)
let currentDue = 0;

function handleBillSelect(billSelect) {
    const selected = billSelect.options[billSelect.selectedIndex];
    const banner = document.getElementById('invoice-context-banner');
    const sumInvoiceRow = document.getElementById('sum-target-invoice-row');
    const sumInvoiceVal = document.getElementById('sum-target-invoice');

    if (selected && selected.value) {
        const billDue = parseFloat(selected.getAttribute('data-due')) || 0;
        const billNum = selected.getAttribute('data-bill-num') || selected.value;
        const billMonth = selected.getAttribute('data-month') || '';
        currentDue = billDue;

        // Auto-fill payment amount with the selected invoice's exact remaining due
        document.getElementById('amount').value = billDue.toFixed(2);

        // Update banner
        if (banner) {
            banner.style.display = 'flex';
            document.getElementById('banner-invoice-title').textContent = 'Target Invoice: #' + billNum;
            document.getElementById('banner-invoice-month').textContent = billMonth ? '(' + billMonth + ')' : '';
            document.getElementById('banner-invoice-due').textContent = 'Due: ৳' + billDue.toFixed(2);
        }

        // Update summary row
        if (sumInvoiceRow) sumInvoiceRow.style.display = '';
        if (sumInvoiceVal) sumInvoiceVal.textContent = '#' + billNum;
    } else {
        // Fallback to customer's total due
        const custSelect = document.getElementById('customer_id');
        const custOption = custSelect ? custSelect.options[custSelect.selectedIndex] : null;
        currentDue = parseFloat(custOption?.getAttribute('data-total-due')) || 0;

        if (currentDue > 0) {
            document.getElementById('amount').value = currentDue.toFixed(2);
        }

        if (banner) banner.style.display = 'none';
        if (sumInvoiceRow) sumInvoiceRow.style.display = 'none';
        if (sumInvoiceVal) sumInvoiceVal.textContent = '—';
    }

    document.getElementById('sum-due').textContent = '৳' + currentDue.toFixed(2);
    updatePaymentPreview();
}

function handleCustomerSelect(select, preserveBillId = null) {
    const selected = select.options[select.selectedIndex];
    const customerId = selected?.value;

    if (customerId) {
        const totalDue = parseFloat(selected.getAttribute('data-total-due')) || 0;
        const name = selected.getAttribute('data-name') || selected.text.split(' — ')[1]?.split(' (')[0] || '—';
        const code = selected.getAttribute('data-code') || '—';

        // Update summary panel
        document.getElementById('sum-subscriber').textContent = name;
        document.getElementById('sum-code').textContent = code;

        // Populate bill selector for this customer
        const billSelect = document.getElementById('bill_id');
        const targetBillId = preserveBillId || (billSelect ? billSelect.value : '');
        const bills = unpaidBillsByCustomer[customerId] || [];

        if (billSelect) {
            billSelect.innerHTML = '<option value="">— General Account Payment (All Outstanding: ৳' + totalDue.toFixed(2) + ') —</option>';
            bills.forEach(function (b) {
                const opt = document.createElement('option');
                opt.value = b.id;
                opt.setAttribute('data-due', b.due_amount);
                opt.setAttribute('data-bill-num', b.bill_number);
                opt.setAttribute('data-month', b.billing_month);
                opt.textContent = '#' + b.bill_number + ' (' + b.billing_month + ') — Due: ৳' + parseFloat(b.due_amount).toFixed(2);
                if (String(targetBillId) === String(b.id)) {
                    opt.selected = true;
                }
                billSelect.appendChild(opt);
            });

            // If a specific bill is selected in the dropdown
            if (billSelect.value) {
                handleBillSelect(billSelect);
                return;
            }
        }

        currentDue = totalDue;
        if (currentDue > 0 && !document.getElementById('amount').value) {
            document.getElementById('amount').value = currentDue.toFixed(2);
        }
        document.getElementById('sum-due').textContent = '৳' + currentDue.toFixed(2);
        const banner = document.getElementById('invoice-context-banner');
        if (banner) banner.style.display = 'none';
        const sumInvoiceRow = document.getElementById('sum-target-invoice-row');
        if (sumInvoiceRow) sumInvoiceRow.style.display = 'none';
        updatePaymentPreview();
    } else {
        currentDue = 0;
        document.getElementById('sum-subscriber').textContent = '—';
        document.getElementById('sum-code').textContent = '—';
        document.getElementById('sum-due').textContent = '৳0.00';
        const billSelect = document.getElementById('bill_id');
        if (billSelect) {
            billSelect.innerHTML = '<option value="">— General Account Payment —</option>';
        }
        const banner = document.getElementById('invoice-context-banner');
        if (banner) banner.style.display = 'none';
        const sumInvoiceRow = document.getElementById('sum-target-invoice-row');
        if (sumInvoiceRow) sumInvoiceRow.style.display = 'none';
        updatePaymentPreview();
    }
}

function updatePaymentPreview() {
    const amount = parseFloat(document.getElementById('amount').value) || 0;
    const remaining = Math.max(0, currentDue - amount);

    document.getElementById('sum-amount').textContent = '৳' + amount.toFixed(2);
    document.getElementById('sum-remaining').textContent = '৳' + remaining.toFixed(2);

    const remEl = document.getElementById('sum-remaining');
    if (remaining <= 0 && amount > 0) {
        remEl.classList.add('cleared');
    } else {
        remEl.classList.remove('cleared');
    }

    // Payment channel label
    const channel = document.getElementById('payment_method');
    if (channel) {
        const label = channelLabels[channel.value] || channel.options[channel.selectedIndex]?.text || '—';
        document.getElementById('sum-channel').textContent = label;
    }
}

function handleFileSelect(input) {
    const label = document.getElementById('upload-label');
    if (input.files && input.files[0]) {
        label.textContent = input.files[0].name;
        label.style.color = '#34d399';
        document.querySelector('.mpay-upload-icon').style.color = '#34d399';
    } else {
        label.textContent = 'Upload Payment Proof';
        label.style.color = '';
        document.querySelector('.mpay-upload-icon').style.color = '';
    }
}

function toggleApprovePanel(checkbox) {
    const panel = document.getElementById('approve-panel');
    if (checkbox.checked) {
        panel.classList.add('is-checked');
    } else {
        panel.classList.remove('is-checked');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Init approve panel state
    const cb = document.getElementById('auto_approve');
    if (cb && cb.checked) {
        document.getElementById('approve-panel').classList.add('is-checked');
    }

    // Init summary from pre-selected subscriber and target invoice
    const sel = document.getElementById('customer_id');
    if (sel && sel.value) {
        handleCustomerSelect(sel, initialBillId);
    } else {
        updatePaymentPreview();
    }
});
</script>
@endsection
