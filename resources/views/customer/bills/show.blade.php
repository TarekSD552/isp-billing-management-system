@extends('layouts.customer')

@section('title', __('portal.invoice_number') . ' ' . $bill->bill_number)

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h1 class="page-title font-mono">{{ $bill->bill_number }}</h1>
            @if($bill->status === 'paid')
                <span class="badge badge-success">{{ __('portal.paid') }}</span>
            @elseif($bill->status === 'partial')
                <span class="badge badge-warning">{{ __('portal.partial') }}</span>
            @elseif($bill->status === 'overdue')
                <span class="badge badge-danger">{{ __('portal.overdue') }}</span>
            @else
                <span class="badge badge-danger">{{ __('portal.unpaid') }}</span>
            @endif
        </div>
        <p class="page-subtitle">{{ __('portal.billing_period') }}: {{ date('F Y', strtotime($bill->billing_month . '-01')) }}</p>
    </div>
    <div class="header-actions d-flex gap-2">
        <a href="{{ route('customer.bills.print', $bill) }}" target="_blank" class="btn btn-secondary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.75a1.125 1.125 0 00-1.125-1.125h-8.25A1.125 1.125 0 006.75 3.75v3.456" />
            </svg>
            {{ __('portal.print_invoice') }}
        </a>
        @if($bill->due_amount > 0)
            <a href="{{ route('customer.payments.create', ['bill_id' => $bill->id]) }}" class="btn btn-primary">
                {{ __('portal.pay_this_bill') }}
            </a>
        @endif
        <a href="{{ route('customer.bills.index') }}" class="btn btn-secondary">
            &larr; {{ __('portal.back_to_invoices') }}
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">{{ __('portal.invoice_particulars') }}</h3>
            </div>
            <div class="card-body">
                <table class="table mb-0">
                    <tbody>
                        <tr>
                            <td class="text-muted">{{ __('portal.billing_period') }}</td>
                            <td class="text-end fw-medium" style="color: var(--text-main);">{{ date('F Y', strtotime($bill->billing_month . '-01')) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ __('portal.issue_date') }}</td>
                            <td class="text-end" style="color: var(--text-main);">{{ $bill->billing_date->format('d M, Y') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ __('portal.due_date') }}</td>
                            <td class="text-end {{ $bill->due_date->isPast() && $bill->due_amount > 0 ? 'text-danger fw-bold' : '' }}" style="{{ !($bill->due_date->isPast() && $bill->due_amount > 0) ? 'color: var(--text-main);' : '' }}">
                                {{ $bill->due_date->format('d M, Y') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ __('portal.internet_plan_rate') }}</td>
                            <td class="text-end font-mono" style="color: var(--text-main);">{{ setting('currency_symbol', '৳') }}{{ number_format($bill->current_bill, 2) }}</td>
                        </tr>
                        @if($bill->previous_due > 0)
                            <tr>
                                <td class="text-muted">{{ __('portal.previous_dues') }}</td>
                                <td class="text-end font-mono text-muted">{{ setting('currency_symbol', '৳') }}{{ number_format($bill->previous_due, 2) }}</td>
                            </tr>
                        @endif
                        @if($bill->discount > 0)
                            <tr>
                                <td class="text-muted">{{ __('portal.discount') }}</td>
                                <td class="text-end font-mono text-success">-{{ setting('currency_symbol', '৳') }}{{ number_format($bill->discount, 2) }}</td>
                            </tr>
                        @endif
                        <tr class="table-active">
                            <td class="fw-bold" style="color: var(--text-main);">{{ __('portal.total_payable') }}</td>
                            <td class="text-end font-mono fw-bold fs-5" style="color: var(--text-main);">{{ setting('currency_symbol', '৳') }}{{ number_format($bill->payable_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="fw-bold text-success">{{ __('portal.total_paid') }}</td>
                            <td class="text-end font-mono fw-bold text-success">{{ setting('currency_symbol', '৳') }}{{ number_format($bill->paid_amount, 2) }}</td>
                        </tr>
                        <tr class="table-active">
                            <td class="fw-bold text-danger">{{ __('portal.remaining_balance_due') }}</td>
                            <td class="text-end font-mono fw-bold text-danger fs-5">{{ setting('currency_symbol', '৳') }}{{ number_format($bill->due_amount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payments Credited to this Bill -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('portal.payment_history_invoice') }}</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('portal.payment_number') }}</th>
                                <th>{{ __('portal.method') }}</th>
                                <th>{{ __('portal.trx_id') }}</th>
                                <th>{{ __('portal.date') }}</th>
                                <th>{{ __('portal.amount') }}</th>
                                <th>{{ __('portal.status') }}</th>
                                <th class="text-end">{{ __('portal.receipt') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bill->payments as $payment)
                                <tr>
                                    <td class="font-mono text-primary fw-medium">{{ $payment->payment_number }}</td>
                                    <td><span class="badge badge-subtle text-uppercase">{{ $payment->payment_method }}</span></td>
                                    <td class="font-mono text-sm">{{ $payment->transaction_id ?? 'Cash' }}</td>
                                    <td class="text-sm text-muted">{{ $payment->payment_date->format('d M, Y') }}</td>
                                    <td class="font-mono fw-bold text-success">{{ setting('currency_symbol', '৳') }}{{ number_format($payment->amount, 2) }}</td>
                                    <td>
                                        @if($payment->isApproved())
                                            <span class="badge badge-success">{{ __('portal.approved') }}</span>
                                        @elseif($payment->isRejected())
                                            <span class="badge badge-danger">{{ __('portal.rejected') }}</span>
                                        @else
                                            <span class="badge badge-warning">{{ __('portal.pending_review') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($payment->isApproved())
                                            <a href="{{ route('customer.payments.receipt', $payment) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                {{ __('portal.receipt') }}
                                            </a>
                                        @else
                                            <span class="text-xs text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        {{ __('portal.no_payments_for_invoice') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Quick Payment Instructions Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">{{ __('portal.how_to_pay') }}</h3>
            </div>
            <div class="card-body text-sm">
                @if(setting('bkash_enabled', true))
                <div class="mb-3">
                    <strong class="d-block mb-1" style="color: var(--text-main);">bKash ({{ setting('bkash_account_type', 'Personal') }})</strong>
                    <span class="font-mono text-primary">{{ setting('bkash_merchant_number', '01700000000') }}</span>
                </div>
                @endif
                @if(setting('nagad_enabled', true))
                <div class="mb-3">
                    <strong class="d-block mb-1" style="color: var(--text-main);">Nagad ({{ setting('nagad_account_type', 'Personal') }})</strong>
                    <span class="font-mono text-primary">{{ setting('nagad_merchant_number', '01700000000') }}</span>
                </div>
                @endif
                @if(setting('rocket_enabled', true))
                <div class="mb-3">
                    <strong class="d-block mb-1" style="color: var(--text-main);">Rocket ({{ setting('rocket_account_type', 'Personal') }})</strong>
                    <span class="font-mono text-primary">{{ setting('rocket_merchant_number', '017000000008') }}</span>
                </div>
                @endif
                @if(setting('bank_enabled', true))
                <div class="mb-3">
                    <strong class="d-block mb-1" style="color: var(--text-main);">{{ __('portal.bank_transfer_instructions') }}</strong>
                    <span class="text-muted text-xs">{{ setting('bank_payment_instructions', 'Contact office') }}</span>
                </div>
                @endif

                <a href="{{ route('customer.payments.create') }}" class="btn btn-primary w-100 mt-2">
                    {{ __('portal.submit_payment_details') }}
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
