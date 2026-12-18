@extends('layouts.customer')

@section('title', __('portal.payment_history'))

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-title">{{ __('portal.my_payment_history') }}</h1>
        <p class="page-subtitle">{{ __('portal.payment_history_desc') }}</p>
    </div>
    <a href="{{ route('customer.payments.create') }}" class="btn btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        {{ __('portal.submit_new_payment') }}
    </a>
</div>

<!-- Payments Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">{{ __('portal.transaction_records') }}</h3>
        <span class="text-muted text-sm">{{ __('portal.transactions_count', ['count' => $payments->total()]) }}</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>{{ __('portal.payment_number') }}</th>
                        <th>{{ __('portal.method') }}</th>
                        <th>{{ __('portal.amount') }}</th>
                        <th>{{ __('portal.trx_id') }}</th>
                        <th>{{ __('portal.sender_no') }}</th>
                        <th>{{ __('portal.date') }}</th>
                        <th>{{ __('portal.status') }}</th>
                        <th>{{ __('portal.attached_slip') }}</th>
                        <th class="text-end">{{ __('portal.receipt') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td class="font-mono text-primary fw-bold">{{ $payment->payment_number }}</td>
                            <td>
                                <span class="badge badge-subtle text-uppercase">{{ $payment->payment_method }}</span>
                            </td>
                            <td class="font-mono fw-bold" style="color: var(--text-main);">{{ setting('currency_symbol', '৳') }}{{ number_format($payment->amount, 2) }}</td>
                            <td class="font-mono text-sm" style="color: var(--text-main);">{{ $payment->transaction_id ?: 'Cash' }}</td>
                            <td class="font-mono text-sm text-muted">{{ $payment->sender_number ?: '—' }}</td>
                            <td class="text-sm text-muted">{{ $payment->payment_date->format('d M, Y') }}</td>
                            <td>
                                @if($payment->isApproved())
                                    <span class="badge badge-success">{{ __('portal.approved') }}</span>
                                @elseif($payment->isRejected())
                                    <span class="badge badge-danger" title="Reason: {{ $payment->rejection_reason }}">
                                        {{ __('portal.rejected') }}
                                    </span>
                                @else
                                    <span class="badge badge-warning">{{ __('portal.under_verification') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($payment->screenshot_path)
                                    <a href="{{ route('customer.payments.screenshot', $payment) }}" target="_blank" class="badge badge-subtle text-primary">
                                        {{ __('portal.view_slip') }}
                                    </a>
                                @else
                                    <span class="text-muted text-xs">—</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($payment->isApproved())
                                    <a href="{{ route('customer.payments.receipt', $payment) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="{{ __('portal.print') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.75a1.125 1.125 0 00-1.125-1.125h-8.25A1.125 1.125 0 006.75 3.75v3.456" />
                                        </svg>
                                        {{ __('portal.receipt') }}
                                    </a>
                                @elseif($payment->isRejected())
                                    <span class="text-xs text-danger" title="{{ $payment->rejection_reason }}">
                                        {{ __('portal.declined') }}
                                    </span>
                                @else
                                    <span class="text-xs text-muted">{{ __('portal.processing') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <div class="empty-state">
                                    <h4 class="mb-1" style="color: var(--text-main);">{{ __('portal.no_payments_logged') }}</h4>
                                    <p class="text-muted mb-3">{{ __('portal.no_payments_logged_desc') }}</p>
                                    <a href="{{ route('customer.payments.create') }}" class="btn btn-sm btn-primary">
                                        {{ __('portal.submit_payment_details') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($payments->hasPages())
        <div class="card-footer py-3">
            {{ $payments->links() }}
        </div>
    @endif
</div>
@endsection
