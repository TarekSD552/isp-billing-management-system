@extends('layouts.app')

@section('title', 'Verify Payment #' . $payment->payment_number)

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="page-header d-flex justify-content-between align-items-center mb-5">
    <div>
        <div class="d-flex align-items-center gap-3">
            <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,rgba(99,102,241,.25),rgba(79,70,229,.4));border:1px solid rgba(99,102,241,.45);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="21" height="21" style="color:#818cf8">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h1 class="page-title font-mono" style="margin-bottom:0;">{{ $payment->payment_number }}</h1>
                    @if($payment->isApproved())
                        <span class="rd-badge badge-approved"><span class="pulse-dot" style="background:#10b981;width:6px;height:6px;"></span> Approved</span>
                    @elseif($payment->isRejected())
                        <span class="rd-badge badge-rejected">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="10" height="10"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                            Rejected
                        </span>
                    @else
                        <span class="rd-badge badge-pending"><span class="pulse-dot" style="background:#f59e0b;width:6px;height:6px;"></span> Pending Review</span>
                    @endif
                </div>
                <p class="page-subtitle" style="margin-bottom:0;">Submitted {{ $payment->payment_date->format('d M, Y') }} via <strong>{{ strtoupper($payment->payment_method) }}</strong></p>
            </div>
        </div>
    </div>
    <div class="header-actions d-flex gap-2">
        @if($payment->isApproved())
            @if(auth()->user()?->hasPermission('billing.verify_payment'))
                <form action="{{ route('admin.payments.send-receipt-sms', $payment) }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="rd-btn rd-btn-outline" title="Send Payment Receipt via SMS">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        Send Receipt SMS
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" class="rd-btn rd-btn-ghost" id="print-receipt-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.75a1.125 1.125 0 00-1.125-1.125h-8.25A1.125 1.125 0 006.75 3.75v3.456" />
                </svg>
                Print Receipt
            </a>
        @endif
        <a href="{{ route('admin.payments.index') }}" class="rd-btn rd-btn-ghost" id="back-to-payments-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Back to Payments
        </a>
    </div>
</div>

{{-- ===== TWO-COLUMN DETAIL GRID ===== --}}
<div class="pay-detail-grid">

    {{-- ===== LEFT COLUMN ===== --}}
    <div>

        {{-- Transaction Information Card --}}
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                    </svg>
                    Transaction Information
                </h3>
            </div>
            <div class="card-body">
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Payment Number</span>
                    <span class="pay-detail-value font-mono" style="color:var(--primary-light);">{{ $payment->payment_number }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Claimed Amount</span>
                    <span class="pay-detail-value font-mono" style="font-size:1.1rem;color:#e2e8f0;">৳{{ number_format($payment->amount, 2) }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Payment Channel</span>
                    <span class="pay-detail-value">
                        @php
                            $m = strtolower($payment->payment_method);
                            $mc = match($m) { 'bkash' => 'pay-method-bkash', 'nagad' => 'pay-method-nagad', 'rocket' => 'pay-method-rocket', 'bank' => 'pay-method-bank', default => 'pay-method-cash' };
                        @endphp
                        <span class="rd-badge {{ $mc }}" style="text-transform:uppercase;letter-spacing:.04em;font-size:.77rem;">{{ $payment->payment_method }}</span>
                    </span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Transaction / Ref ID</span>
                    <span class="pay-detail-value font-mono" style="color:var(--primary-light);">{{ $payment->transaction_id ?: 'None / Cash' }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Sender Number</span>
                    <span class="pay-detail-value font-mono">{{ $payment->sender_number ?: 'N/A' }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Payment Date</span>
                    <span class="pay-detail-value">{{ $payment->payment_date->format('d M, Y') }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Submitted At</span>
                    <span class="pay-detail-value" style="color:var(--text-dim);">{{ $payment->created_at->format('d M, Y h:i A') }}</span>
                </div>
                @if($payment->notes)
                    <div class="pay-detail-row">
                        <span class="pay-detail-label">Customer Notes</span>
                        <span class="pay-detail-value" style="color:#cbd5e1;font-style:italic;">{{ $payment->notes }}</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- ===== VERIFICATION ACTION / OUTCOME ===== --}}
        @if($payment->isPending())
            @if(auth()->user()?->hasPermission('billing.verify_payment'))
                <div class="card mb-4" style="border-color:rgba(245,158,11,.3);box-shadow:0 0 30px -8px rgba(245,158,11,.12);">
                    <div class="card-header" style="border-bottom-color:rgba(245,158,11,.2);">
                        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;color:#f59e0b;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                            Verification Action Required
                        </h3>
                    </div>
                    <div class="card-body">
                        <p class="text-muted" style="font-size:.84rem;margin-bottom:1.15rem;line-height:1.6;">
                            Cross-check the transaction reference and slip attachment against your MFS merchant statement or bank portal before approving.
                        </p>
                        <div class="pay-actions-row">

                        {{-- Approve Panel --}}
                        <div class="pay-action-panel approve-panel">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:#34d399;flex-shrink:0;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <h4 style="color:#34d399;margin:0;font-size:.95rem;">Approve Payment</h4>
                                </div>
                                <p style="font-size:.78rem;color:var(--text-dim);margin-bottom:.75rem;line-height:1.5;">
                                    Credits ৳{{ number_format($payment->amount, 2) }} to customer account, reduces outstanding balance, and creates an income ledger entry.
                                </p>
                            </div>
                            <form action="{{ route('admin.payments.approve', $payment) }}" method="POST" id="approve-form">
                                @csrf
                                <div class="form-group mb-2">
                                    <input type="text" name="admin_notes" class="form-control" style="font-size:.83rem;" placeholder="Optional admin notes...">
                                </div>
                                <button type="submit" class="rd-btn rd-btn-success w-100" id="approve-payment-btn"
                                    onclick="return confirm('Approve payment of ৳{{ number_format($payment->amount, 2) }}? This will credit the customer account.')">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                    Approve &amp; Credit Account
                                </button>
                            </form>
                        </div>

                        {{-- Reject Panel --}}
                        <div class="pay-action-panel reject-panel">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:#f87171;flex-shrink:0;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <h4 style="color:#f87171;margin:0;font-size:.95rem;">Reject Payment</h4>
                                </div>
                                <p style="font-size:.78rem;color:var(--text-dim);margin-bottom:.75rem;line-height:1.5;">
                                    Declines the transaction. Customer balance remains unchanged and rejection reason is recorded.
                                </p>
                            </div>
                            <form action="{{ route('admin.payments.reject', $payment) }}" method="POST" id="reject-form">
                                @csrf
                                <div class="form-group mb-2">
                                    <input type="text" name="rejection_reason" class="form-control" style="font-size:.83rem;" placeholder="Reason (e.g. Invalid TrxID, Fake slip)" required>
                                </div>
                                <button type="submit" class="rd-btn rd-btn-reject w-100" id="reject-payment-btn"
                                    onclick="return confirm('Reject this payment submission?')">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                    Reject Payment
                                </button>
                            </form>
                        </div>

                        </div>
                    </div>
                </div>
            @else
                <div class="card mb-4" style="border-color:rgba(245,158,11,.3);box-shadow:0 0 30px -8px rgba(245,158,11,.12);">
                    <div class="card-header" style="border-bottom-color:rgba(245,158,11,.2);">
                        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;color:#f59e0b;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                            Pending Verification
                        </h3>
                    </div>
                    <div class="card-body">
                        <p class="text-muted" style="font-size:.84rem;margin-bottom:0;line-height:1.6;">
                            This payment is pending review and approval by an authorized billing officer.
                        </p>
                    </div>
                </div>
            @endif
        @else
            {{-- Already Processed Banner --}}
            @if($payment->isApproved())
                <div class="pay-outcome-banner approved mb-4" id="payment-outcome-banner">
                    <div class="pay-outcome-icon" style="background:rgba(16,185,129,.15);">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color:#34d399;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="fw-bold text-white mb-1">Payment Verified &amp; Approved</div>
                        <div class="text-muted" style="font-size:.82rem;">
                            Approved by <strong style="color:#94a3b8;">{{ $payment->verifier->name ?? 'Administrator' }}</strong>
                            on {{ $payment->verified_at?->format('d M, Y h:i A') ?? '—' }}
                        </div>
                        @if($payment->admin_notes)
                            <div class="text-muted mt-1" style="font-size:.8rem;font-style:italic;">Note: {{ $payment->admin_notes }}</div>
                        @endif
                    </div>
                </div>
            @else
                <div class="pay-outcome-banner rejected mb-4" id="payment-outcome-banner">
                    <div class="pay-outcome-icon" style="background:rgba(239,68,68,.15);">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color:#f87171;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div>
                        <div class="fw-bold" style="color:#f87171;margin-bottom:.2rem;">Payment Rejected</div>
                        <div style="font-size:.85rem;color:#e2e8f0;margin-bottom:.2rem;">Reason: {{ $payment->rejection_reason }}</div>
                        <div class="text-muted" style="font-size:.82rem;">
                            Reviewed by <strong style="color:#94a3b8;">{{ $payment->verifier->name ?? 'Administrator' }}</strong>
                            on {{ $payment->verified_at?->format('d M, Y h:i A') ?? '—' }}
                        </div>
                    </div>
                </div>
            @endif
        @endif

    </div>

    {{-- ===== RIGHT COLUMN ===== --}}
    <div>

        {{-- Customer Profile Card --}}
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                    Customer Profile
                </h3>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="pay-avatar">{{ substr($payment->customer->full_name ?? '?', 0, 1) }}</div>
                    <div>
                        <div class="fw-bold text-white" style="font-size:1rem;">{{ $payment->customer->full_name }}</div>
                        <span class="font-mono rd-badge badge-info" style="font-size:.74rem;margin-top:.2rem;">{{ $payment->customer->customer_code }}</span>
                    </div>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Phone</span>
                    <span class="pay-detail-value font-mono">{{ $payment->customer->phone }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Coverage Zone</span>
                    <span class="pay-detail-value">{{ $payment->customer->area->name ?? 'Unassigned' }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Current Total Due</span>
                    <span class="pay-detail-value font-mono" style="color:#f87171;font-size:1rem;">৳{{ number_format($payment->customer->calculateTotalDue(), 2) }}</span>
                </div>
                <div style="margin-top:1rem;">
                    <a href="{{ route('admin.customers.show', $payment->customer) }}" class="rd-btn rd-btn-ghost w-100" id="view-subscriber-btn" style="font-size:.84rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                        View Customer Profile
                    </a>
                </div>
            </div>
        </div>

        {{-- Payment Slip Attachment --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                    </svg>
                    Payment Slip
                </h3>
                @if($payment->screenshot_path)
                    <a href="{{ route('admin.payments.screenshot', $payment) }}" target="_blank" class="rd-badge badge-info" style="font-size:.75rem;" id="open-slip-btn">
                        Open Full Size
                    </a>
                @endif
            </div>
            <div class="card-body">
                @if($payment->screenshot_path)
                    <div class="pay-screenshot-container mb-2">
                        <img src="{{ route('admin.payments.screenshot', $payment) }}" alt="Payment Slip Screenshot" id="payment-slip-preview">
                    </div>
                    <p class="text-center text-muted" style="font-size:.74rem;margin-top:.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="12" height="12" style="vertical-align:middle;margin-right:3px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        Securely streamed via authenticated route
                    </p>
                @else
                    <div class="empty-state py-4">
                        <div class="empty-state-icon text-muted mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="38" height="38">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.3" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                            </svg>
                        </div>
                        <p class="text-muted" style="font-size:.84rem;margin:0;">No slip attachment uploaded with this transaction.</p>
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
