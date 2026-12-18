@extends('layouts.app')

@section('title', 'Bill #' . $bill->bill_number)

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" />
            </svg>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="rd-page-title font-mono">{{ $bill->bill_number }}</h1>
                @if($bill->status === 'paid')
                    <span class="rd-badge badge-approved"><span class="pulse-dot" style="background:#10b981;width:6px;height:6px;"></span> Paid</span>
                @elseif($bill->status === 'partial')
                    <span class="rd-badge badge-pending">Partial</span>
                @elseif($bill->status === 'overdue')
                    <span class="rd-badge badge-rejected">Overdue</span>
                @elseif($bill->status === 'cancelled')
                    <span class="rd-badge badge-neutral">Cancelled</span>
                @else
                    <span class="rd-badge badge-rejected">Unpaid</span>
                @endif
            </div>
            <p class="rd-page-subtitle">Billing Month: <strong>{{ date('F Y', strtotime($bill->billing_month . '-01')) }}</strong></p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.bills.print', $bill) }}" target="_blank" class="rd-btn rd-btn-outline" id="print-invoice-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.75a1.125 1.125 0 00-1.125-1.125h-8.25A1.125 1.125 0 006.75 3.75v3.456" />
            </svg>
            <span>Print Invoice</span>
        </a>
        @if($bill->due_amount > 0)
            <a href="{{ route('admin.payments.create', ['customer_id' => $bill->customer_id, 'bill_id' => $bill->id]) }}" class="rd-btn rd-btn-primary" id="collect-payment-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Collect Payment</span>
            </a>
        @endif
        <a href="{{ route('admin.bills.index') }}" class="rd-btn rd-btn-outline" id="back-to-bills-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back</span>
        </a>
    </div>
</div>

<div class="pay-detail-grid">

    {{-- ===== LEFT: BILL BREAKDOWN + PAYMENTS ===== --}}
    <div>
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
                    </svg>
                    Bill Calculation Summary
                </h3>
            </div>
            <div class="card-body">
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Billing Cycle</span>
                    <span class="pay-detail-value">{{ date('F Y', strtotime($bill->billing_month . '-01')) }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Issue Date</span>
                    <span class="pay-detail-value">{{ $bill->billing_date->format('d M, Y') }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Payment Due Date</span>
                    <span class="pay-detail-value" style="{{ $bill->due_date->isPast() && $bill->due_amount > 0 ? 'color:#f87171;font-weight:700;' : '' }}">
                        {{ $bill->due_date->format('d M, Y') }}
                    </span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Current Monthly Rate</span>
                    <span class="pay-detail-value font-mono">৳{{ number_format($bill->current_bill, 2) }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Previous Outstanding Arrears</span>
                    <span class="pay-detail-value font-mono" style="color:var(--text-dim);">৳{{ number_format($bill->previous_due, 2) }}</span>
                </div>
                @if($bill->discount > 0)
                    <div class="pay-detail-row">
                        <span class="pay-detail-label">Discount / Promotional Concession</span>
                        <span class="pay-detail-value font-mono" style="color:#34d399;">-৳{{ number_format($bill->discount, 2) }}</span>
                    </div>
                @endif
                <div class="pay-detail-row" style="border-top:1px solid rgba(255,255,255,.1);margin-top:.5rem;padding-top:.9rem;">
                    <span class="pay-detail-label fw-bold" style="color:var(--text-main);">Net Payable Amount</span>
                    <span class="pay-detail-value font-mono" style="font-size:1.15rem;color:#e2e8f0;">৳{{ number_format($bill->payable_amount, 2) }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label fw-bold" style="color:#34d399;">Total Amount Paid</span>
                    <span class="pay-detail-value font-mono fw-bold" style="color:#34d399;">৳{{ number_format($bill->paid_amount, 2) }}</span>
                </div>
                <div class="pay-detail-row" style="border-bottom:none;">
                    <span class="pay-detail-label fw-bold" style="color:#f87171;">Current Due Amount</span>
                    <span class="pay-detail-value font-mono" style="font-size:1.15rem;color:#f87171;">৳{{ number_format($bill->due_amount, 2) }}</span>
                </div>

                @if($bill->notes)
                    <div style="margin-top:1rem;padding:.85rem 1rem;border-radius:var(--radius-md);background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.18);">
                        <span class="text-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;font-weight:700;display:block;margin-bottom:.3rem;">Notes</span>
                        <span style="font-size:.85rem;color:#cbd5e1;">{{ $bill->notes }}</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- Payments credited --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                    </svg>
                    Payments Received
                </h3>
                <span class="rd-badge badge-neutral" style="font-size:.77rem;">{{ $bill->payments->count() }} transaction(s)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table" style="min-width:520px;">
                        <thead>
                            <tr>
                                <th>Payment #</th>
                                <th>Channel</th>
                                <th>Trx ID</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bill->payments as $payment)
                                @php
                                    $m = strtolower($payment->payment_method);
                                    $mc = match($m) { 'bkash'=>'pay-method-bkash','nagad'=>'pay-method-nagad','rocket'=>'pay-method-rocket','bank'=>'pay-method-bank',default=>'pay-method-cash' };
                                @endphp
                                <tr class="pay-table-row">
                                    <td>
                                        <a href="{{ route('admin.payments.show', $payment) }}" class="font-mono fw-bold" style="color:var(--primary-light);font-size:.84rem;">
                                            {{ $payment->payment_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="rd-badge {{ $mc }}" style="font-size:.73rem;text-transform:uppercase;">{{ $payment->payment_method }}</span>
                                    </td>
                                    <td class="font-mono text-muted" style="font-size:.81rem;">{{ $payment->transaction_id ?? 'Cash' }}</td>
                                    <td class="text-muted" style="font-size:.83rem;">{{ $payment->payment_date->format('d M, Y') }}</td>
                                    <td class="font-mono fw-bold" style="color:#34d399;font-size:.9rem;">৳{{ number_format($payment->amount, 2) }}</td>
                                    <td>
                                        @if($payment->isApproved())
                                            <span class="rd-badge badge-approved" style="font-size:.73rem;"><span class="pulse-dot" style="background:#10b981;width:5px;height:5px;"></span>Approved</span>
                                        @elseif($payment->isRejected())
                                            <span class="rd-badge badge-rejected" style="font-size:.73rem;">Rejected</span>
                                        @else
                                            <span class="rd-badge badge-pending" style="font-size:.73rem;">Pending</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.payments.show', $payment) }}" class="rd-btn" style="padding:.3rem .65rem;font-size:.76rem;background:rgba(99,102,241,.1);color:#a5b4fc;border-color:rgba(99,102,241,.3);">Details</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted" style="padding:2rem;">No payments recorded yet for this invoice.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== RIGHT: SUBSCRIBER PROFILE ===== --}}
    <div>
        <div class="card">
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
                    <div class="pay-avatar">{{ substr($bill->customer->full_name, 0, 1) }}</div>
                    <div>
                        <div class="fw-bold text-white" style="font-size:1rem;">{{ $bill->customer->full_name }}</div>
                        <span class="font-mono rd-badge badge-info" style="font-size:.74rem;margin-top:.2rem;">{{ $bill->customer->customer_code }}</span>
                    </div>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Contact Phone</span>
                    <span class="pay-detail-value font-mono">{{ $bill->customer->phone }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Coverage Area</span>
                    <span class="pay-detail-value">{{ $bill->customer->area->name ?? 'Unassigned' }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Assigned Package</span>
                    <span class="pay-detail-value">{{ $bill->package->name ?? 'None' }} ({{ $bill->package->speed_mbps ?? 0 }} Mbps)</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Installation Address</span>
                    <span class="pay-detail-value" style="font-size:.83rem;">{{ $bill->customer->installation_address ?? 'Not specified' }}</span>
                </div>
                <div style="margin-top:1.25rem;">
                    <a href="{{ route('admin.customers.show', $bill->customer) }}" class="rd-btn rd-btn-ghost w-100" id="view-customer-btn" style="font-size:.84rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                        View Full Customer Profile
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
