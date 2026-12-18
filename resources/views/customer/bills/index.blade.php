@extends('layouts.customer')

@section('title', __('portal.invoices_bills'))

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-title">{{ __('portal.my_invoices_history') }}</h1>
        <p class="page-subtitle">{{ __('portal.invoices_desc') }}</p>
    </div>
    <a href="{{ route('customer.payments.create') }}" class="btn btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        {{ __('portal.submit_payment') }}
    </a>
</div>

<!-- Balance Banner -->
<div class="card mb-4 {{ $totalDue > 0 ? 'border-warning' : (($customer->credit_balance ?? 0) > 0 ? 'border-info' : 'border-success') }}">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-4">
        <div class="d-flex flex-wrap align-items-center gap-4">
            <div>
                <span class="text-xs text-uppercase fw-bold text-muted d-block mb-1">{{ __('portal.current_due_balance') }}</span>
                <div class="h2 mb-0 font-mono fw-bold {{ $totalDue > 0 ? 'text-danger' : 'text-success' }}">
                    {{ setting('currency_symbol', '৳') }}{{ number_format($totalDue, 2) }}
                </div>
                <p class="text-xs text-muted mb-0 mt-1">
                    @if($totalDue > 0)
                        {{ __('portal.settle_due_notice') }}
                    @else
                        {{ __('portal.all_dues_cleared') }}
                    @endif
                </p>
            </div>
            <div style="border-left: 1px solid var(--border-subtle); padding-left: 1.5rem;">
                <span class="text-xs text-uppercase fw-bold text-muted d-block mb-1">{{ __('portal.account_credit') }}</span>
                <div class="h2 mb-0 font-mono fw-bold" style="color: {{ ($customer->credit_balance ?? 0) > 0 ? 'var(--cyan-fiber, #06b6d4)' : 'var(--text-muted)' }};">
                    {{ setting('currency_symbol', '৳') }}{{ number_format($customer->credit_balance ?? 0, 2) }}
                </div>
                <p class="text-xs text-muted mb-0 mt-1">
                    @if(($customer->credit_balance ?? 0) > 0)
                        <span style="color: var(--cyan-fiber, #06b6d4);">{{ __('portal.available_next_settlement') }}</span>
                    @else
                        {{ __('portal.no_advance_credit') }}
                    @endif
                </p>
            </div>
        </div>
        <div>
            <a href="{{ route('customer.payments.create') }}" class="btn {{ $totalDue > 0 ? 'btn-primary' : 'btn-secondary' }}">
                {{ $totalDue > 0 ? __('portal.pay_outstanding_bill') : __('portal.make_advance_payment') }}
            </a>
        </div>
    </div>
</div>

<!-- Bills Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ __('portal.invoices_directory') }}</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>{{ __('portal.invoice_number') }}</th>
                        <th>{{ __('portal.billing_cycle') }}</th>
                        <th>{{ __('portal.plan') }}</th>
                        <th>{{ __('portal.amount') }}</th>
                        <th>{{ __('portal.paid') }}</th>
                        <th>{{ __('portal.due_amount') }}</th>
                        <th>{{ __('portal.due_date') }}</th>
                        <th>{{ __('portal.status') }}</th>
                        <th class="text-end">{{ __('portal.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bills as $bill)
                        <tr>
                            <td>
                                <a href="{{ route('customer.bills.show', $bill) }}" class="font-mono text-primary fw-bold">
                                    {{ $bill->bill_number }}
                                </a>
                            </td>
                            <td>
                                <span class="badge badge-subtle">{{ date('F Y', strtotime($bill->billing_month . '-01')) }}</span>
                            </td>
                            <td>{{ $bill->package->name ?? __('portal.standard_package') }}</td>
                            <td class="font-mono fw-bold" style="color: var(--text-main);">{{ setting('currency_symbol', '৳') }}{{ number_format($bill->payable_amount, 2) }}</td>
                            <td class="font-mono text-success">{{ setting('currency_symbol', '৳') }}{{ number_format($bill->paid_amount, 2) }}</td>
                            <td class="font-mono fw-bold {{ $bill->due_amount > 0 ? 'text-danger' : 'text-muted' }}">
                                {{ setting('currency_symbol', '৳') }}{{ number_format($bill->due_amount, 2) }}
                            </td>
                            <td class="text-sm text-muted">{{ $bill->due_date->format('d M, Y') }}</td>
                            <td>
                                @if($bill->status === 'paid')
                                    <span class="badge badge-success">{{ __('portal.paid') }}</span>
                                @elseif($bill->status === 'partial')
                                    <span class="badge badge-warning">{{ __('portal.partial') }}</span>
                                @elseif($bill->status === 'overdue')
                                    <span class="badge badge-danger">{{ __('portal.overdue') }}</span>
                                @else
                                    <span class="badge badge-danger">{{ __('portal.unpaid') }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('customer.bills.show', $bill) }}" class="btn btn-sm btn-secondary">
                                        {{ __('portal.view') }}
                                    </a>
                                    <a href="{{ route('customer.bills.print', $bill) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="{{ __('portal.print_invoice') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="14" height="14">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.75a1.125 1.125 0 00-1.125-1.125h-8.25A1.125 1.125 0 006.75 3.75v3.456" />
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                {{ __('portal.no_invoices_found') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($bills->hasPages())
        <div class="card-footer py-3">
            {{ $bills->links() }}
        </div>
    @endif
</div>
@endsection
