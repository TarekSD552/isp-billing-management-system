@extends('layouts.app')

@section('title', "Rental Invoice {$bill->bill_number}")

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div>
            <h1 class="page-title">Invoice #{{ $bill->bill_number }}</h1>
            <p class="page-desc">Partner: {{ $bill->partner->name }} (Period: {{ $bill->billing_period }})</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.rentals.billing.index') }}" class="rd-btn rd-btn-outline">
            &larr; Back to Invoices
        </a>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 340px; gap: 1.5rem; align-items: start;">
    <!-- Invoice Preview Card -->
    <div class="rd-card">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h2 class="rd-card-title">Invoice Statement</h2>
            @if($bill->status === 'paid')
                <span class="rd-badge badge-success" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">PAID IN FULL</span>
            @elseif($bill->status === 'partially_paid')
                <span class="rd-badge badge-warning" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">PARTIAL PAYMENT</span>
            @else
                <span class="rd-badge badge-danger" style="font-size: 0.85rem; padding: 0.35rem 0.75rem;">UNPAID</span>
            @endif
        </div>
        <div class="rd-card-body">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 1.25rem;">
                <div>
                    <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--text-main);">{{ isp_name() }}</h3>
                    <p style="font-size: 0.82rem; color: var(--text-dim); margin-top: 0.25rem;">Infrastructure & Fiber Operations</p>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.82rem; color: var(--text-dim);">Due Date</div>
                    <div style="font-weight: 700; color: var(--text-main);">{{ $bill->due_date->format('M d, Y') }}</div>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; margin-top: 1.25rem;">
                <div>
                    <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim);">Billed To</div>
                    <div style="font-weight: 700; color: var(--text-main); font-size: 1rem; margin-top: 0.25rem;">{{ $bill->partner->name }}</div>
                    @if($bill->partner->company_name)
                        <div style="font-size: 0.85rem; color: var(--text-muted);">{{ $bill->partner->company_name }}</div>
                    @endif
                    <div style="font-size: 0.85rem; color: var(--text-muted);">{{ $bill->partner->phone }}</div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim);">Service Leased</div>
                    <div style="font-weight: 700; color: var(--primary); font-size: 0.95rem; margin-top: 0.25rem; text-transform: capitalize;">
                        {{ str_replace('_', ' ', $bill->partner->service_type) }}
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Quantity: {{ $bill->partner->cores_or_ports }} unit(s)</div>
                </div>
            </div>

            <div class="rd-table-responsive" style="margin-top: 1.5rem;">
                <table class="rd-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th style="text-align: right;">Period</th>
                            <th style="text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div style="font-weight: 600; color: var(--text-main);">Infrastructure Lease & Bandwidth Transit</div>
                                <div style="font-size: 0.78rem; color: var(--text-dim);">{{ $bill->notes ?? 'Standard monthly rental charges' }}</div>
                            </td>
                            <td style="text-align: right;">{{ $bill->billing_period }}</td>
                            <td style="text-align: right; font-weight: 700; color: var(--text-main);">{{ currency_symbol() }} {{ number_format($bill->amount, 2) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" style="text-align: right; font-weight: 600;">Total Billed:</td>
                            <td style="text-align: right; font-weight: 700; color: var(--text-main);">{{ currency_symbol() }} {{ number_format($bill->amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="2" style="text-align: right; font-weight: 600;">Total Paid:</td>
                            <td style="text-align: right; font-weight: 700; color: var(--success);">{{ currency_symbol() }} {{ number_format($bill->paid_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="2" style="text-align: right; font-weight: 700; font-size: 1.05rem;">Due Receivable:</td>
                            <td style="text-align: right; font-weight: 800; font-size: 1.1rem; color: {{ $bill->due_amount > 0 ? 'var(--danger)' : 'var(--success)' }};">
                                {{ currency_symbol() }} {{ number_format($bill->due_amount, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Collect Payment Box -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">Record Payment</h2>
        </div>
        <div class="rd-card-body">
            @if($bill->due_amount > 0)
            <form action="{{ route('admin.rentals.billing.payment', $bill) }}" method="POST">
                @csrf
                <div class="rd-form-group">
                    <label class="rd-form-label">Payment Amount ({{ currency_symbol() }})</label>
                    <input type="number" step="0.01" name="payment_amount" class="rd-form-input" value="{{ $bill->due_amount }}" max="{{ $bill->due_amount }}" required>
                </div>

                <div class="rd-form-group" style="margin-top: 1rem;">
                    <label class="rd-form-label">Payment Method</label>
                    <select name="payment_method" class="rd-form-select" required>
                        <option value="cash">Cash</option>
                        <option value="bank">Bank Wire / Transfer</option>
                        <option value="bkash">bKash</option>
                        <option value="nagad">Nagad</option>
                        <option value="rocket">Rocket</option>
                    </select>
                </div>

                <div class="rd-form-group" style="margin-top: 1rem;">
                    <label class="rd-form-label">Reference / Txn ID</label>
                    <input type="text" name="transaction_reference" class="rd-form-input" placeholder="Bank check, bKash TrxID...">
                </div>

                <div class="rd-form-group" style="margin-top: 1rem;">
                    <label class="rd-form-label">Notes</label>
                    <textarea name="notes" rows="2" class="rd-form-input" placeholder="Receipt notes..."></textarea>
                </div>

                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; margin-top: 1.25rem;">
                    Receive Payment
                </button>
            </form>
            @else
            <div style="text-align: center; padding: 2rem 1rem;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="48" height="48" style="color: var(--success); margin: 0 auto 0.75rem;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div style="font-weight: 700; color: var(--text-main);">Settled in Full</div>
                <p style="font-size: 0.82rem; color: var(--text-dim); margin-top: 0.25rem;">
                    Paid at {{ optional($bill->paid_at)->format('M d, Y H:i') }} via {{ ucfirst($bill->payment_method ?? 'cash') }}.
                </p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
