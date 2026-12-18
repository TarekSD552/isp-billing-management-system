@extends('layouts.app')

@section('title', __('recharge.recharge_details') . ': ' . $recharge->recharge_number)

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-5 flex-wrap gap-3">
    <div>
        <div class="d-flex align-items-center gap-3 mb-1">
            <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,rgba(6,182,212,.25),rgba(99,102,241,.4));border:1px solid rgba(6,182,212,.45);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color:#06b6d4">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <h1 class="page-title" style="margin-bottom:0">{{ $recharge->recharge_number }}</h1>
                    <span class="rd-badge badge-success">Completed</span>
                </div>
                <p class="page-subtitle" style="margin-bottom:0">{{ __('recharge.recharge_details') }} &bull; {{ $recharge->created_at->format('M d, Y H:i:s') }}</p>
            </div>
        </div>
    </div>
    <div class="header-actions" style="display: flex; gap: 0.65rem;">
        <a href="{{ route('admin.recharges.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>{{ __('recharge.back_to_recharges') }}</span>
        </a>
        <a href="{{ route('admin.customers.show', $recharge->customer) }}" class="rd-btn rd-btn-outline rd-btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            <span>{{ __('recharge.view_customer_profile') }}</span>
        </a>
        <a href="{{ route('admin.recharges.create', ['customer_id' => $recharge->customer_id]) }}" class="rd-btn rd-btn-primary rd-btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('recharge.new_recharge') }}</span>
        </a>
    </div>
</div>

<div style="display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 1.5rem; align-items: start;" class="recharge-grid-layout">

    {{-- LEFT COLUMN: SUBSCRIBER & FINANCIAL BREAKDOWN --}}
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        {{-- Subscriber Identity Card --}}
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Customer Details</span>
                </h3>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.25rem;">
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-dim); text-transform: uppercase;">{{ __('recharge.customer') }}</div>
                        <div style="font-weight: 700; font-size: 1.05rem; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $recharge->customer->full_name }}
                        </div>
                        <div style="font-family: var(--font-mono); font-size: 0.8rem; color: #06b6d4; font-weight: 700;">
                            {{ $recharge->customer->customer_code }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-dim); text-transform: uppercase;">{{ __('recharge.mobile_number') }}</div>
                        <div style="font-weight: 700; font-size: 0.95rem; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.2rem;">
                            {{ $recharge->customer->phone }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-dim); text-transform: uppercase;">{{ __('recharge.coverage_area') }}</div>
                        <div style="font-weight: 600; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $recharge->customer->area->name ?? __('recharge.not_available') }}
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-dim); text-transform: uppercase;">Router Gateway</div>
                        <div style="font-weight: 600; color: var(--text-main); margin-top: 0.2rem;">
                            {{ $recharge->customer->router->name ?? __('recharge.not_available') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Financial Transaction Breakdown Card --}}
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #10b981;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Financial Settlement Breakdown</span>
                </h3>
            </div>
            <div class="card-body">
                <div class="rd-table-responsive" style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md);">
                    <table class="rd-table">
                        <tbody>
                            <tr>
                                <td style="color: var(--text-dim);">Package Fee / Rate</td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 600;">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($recharge->package_price, 2) }} / mo
                                </td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-dim);">Daily Rate (Rate / 30)</td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 600; color: #a78bfa;">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($recharge->daily_rate, 2) }} / day
                                </td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-dim);">Selected Duration</td>
                                <td style="text-align: right; font-weight: 700; color: #f59e0b;">
                                    {{ $recharge->duration_days }} {{ __('recharge.days') }}
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 700; color: var(--text-main);">Recharge Charge</td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 800; color: #06b6d4; font-size: 1.05rem;">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($recharge->actual_charge, 2) }}
                                    @if($recharge->is_overridden)
                                        <span class="rd-badge badge-warning" style="font-size: 0.65rem;" title="Original: ৳{{ number_format($recharge->calculated_charge, 2) }}">
                                            Overridden
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-dim);">Previous Outstanding Due</td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 600; color: var(--danger);">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($recharge->previous_due, 2) }}
                                </td>
                            </tr>
                            <tr style="background: rgba(255, 255, 255, 0.03);">
                                <td style="font-weight: 700; color: var(--text-main);">Total Payable Amount</td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 800; color: #f59e0b; font-size: 1.1rem;">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($recharge->previous_due + $recharge->actual_charge, 2) }}
                                </td>
                            </tr>
                            @if($recharge->credit_used > 0)
                            <tr>
                                <td style="color: #06b6d4;">Account Credit Applied</td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 700; color: #06b6d4;">
                                    -{{ setting('currency_symbol', '৳') }}{{ number_format($recharge->credit_used, 2) }}
                                </td>
                            </tr>
                            @endif
                            <tr>
                                <td style="font-weight: 700; color: var(--success);">Payment Amount Received</td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 800; color: var(--success); font-size: 1.1rem;">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($recharge->amount_received, 2) }}
                                </td>
                            </tr>
                            <tr style="border-top: 2px solid var(--border-subtle);">
                                <td style="font-weight: 700; color: var(--text-main);">Current Remaining Due</td>
                                <td style="text-align: right; font-family: var(--font-mono); font-weight: 800; color: {{ $recharge->remaining_due > 0 ? 'var(--danger)' : 'var(--success)' }}; font-size: 1.15rem;">
                                    {{ setting('currency_symbol', '৳') }}{{ number_format($recharge->remaining_due, 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Payment Method & TrxID details --}}
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-top: 1.25rem; font-size: 0.85rem;">
                    <div>
                        <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.payment_method') }}</span>
                        <div style="font-weight: 700; text-transform: capitalize; color: var(--text-main); margin-top: 0.15rem;">
                            {{ str_replace('_', ' ', $recharge->payment_method) }}
                        </div>
                    </div>

                    @if($recharge->transaction_id)
                    <div>
                        <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.transaction_id') }}</span>
                        <div style="font-family: var(--font-mono); font-weight: 700; color: #06b6d4; margin-top: 0.15rem;">
                            {{ $recharge->transaction_id }}
                        </div>
                    </div>
                    @endif

                    @if($recharge->sender_number)
                    <div>
                        <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">{{ __('recharge.sender_number') }}</span>
                        <div style="font-family: var(--font-mono); color: var(--text-main); margin-top: 0.15rem;">
                            {{ $recharge->sender_number }}
                        </div>
                    </div>
                    @endif

                    @if($recharge->bill)
                    <div>
                        <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">Generated Invoice</span>
                        <div style="margin-top: 0.15rem;">
                            <a href="{{ route('admin.bills.show', $recharge->bill) }}" style="font-family: var(--font-mono); font-weight: 700; color: #818cf8; text-decoration: none;">
                                {{ $recharge->bill->bill_number }}
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($recharge->payment)
                    <div>
                        <span style="color: var(--text-dim); font-size: 0.72rem; text-transform: uppercase;">Payment Receipt</span>
                        <div style="margin-top: 0.15rem;">
                            <a href="{{ route('admin.payments.receipt', $recharge->payment) }}" target="_blank" style="font-family: var(--font-mono); font-weight: 700; color: #34d399; text-decoration: none;">
                                {{ $recharge->payment->payment_number }}
                            </a>
                        </div>
                    </div>
                    @endif
                </div>

                @if($recharge->notes)
                <div style="margin-top: 1.25rem; padding: 0.85rem 1rem; background: rgba(0, 0, 0, 0.25); border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); font-size: 0.85rem; color: var(--text-muted);">
                    <strong style="color: var(--text-main);">{{ __('recharge.notes') }}:</strong> {{ $recharge->notes }}
                </div>
                @endif

                @if($recharge->override_reason)
                <div style="margin-top: 0.85rem; padding: 0.85rem 1rem; background: rgba(245, 158, 11, 0.08); border-radius: var(--radius-sm); border: 1px solid rgba(245, 158, 11, 0.25); font-size: 0.85rem; color: #fbbf24;">
                    <strong>{{ __('recharge.override_reason') }}:</strong> {{ $recharge->override_reason }}
                </div>
                @endif
            </div>
        </div>

    </div>

    {{-- RIGHT COLUMN: VALIDITY EXTENSION & INTEGRATION TELEMETRY --}}
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        {{-- Validity & Expiry Timeline Card --}}
        <div class="card" style="border-color: rgba(6, 182, 212, 0.35);">
            <div class="card-header" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.12), rgba(99, 102, 241, 0.12));">
                <h3 class="card-title" style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Validity &amp; Expiry Shift</span>
                </h3>
            </div>
            <div class="card-body">
                <div style="padding: 1.25rem; background: rgba(0, 0, 0, 0.25); border-radius: var(--radius-md); border: 1px solid var(--border-subtle); display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <div style="font-size: 0.72rem; color: var(--text-dim); text-transform: uppercase;">{{ __('recharge.current_package') }}</div>
                        <div style="font-weight: 700; color: #a78bfa; font-size: 1rem; margin-top: 0.15rem;">
                            {{ $recharge->package?->name ?? 'Custom Plan' }} ({{ $recharge->package?->speed_mbps ?? 0 }} Mbps)
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed var(--border-subtle); padding-top: 0.75rem;">
                        <span style="color: var(--text-dim); font-size: 0.85rem;">{{ __('recharge.recharge_duration') }}:</span>
                        <span class="rd-badge badge-neutral" style="font-weight: 800; font-size: 0.88rem; color: #f59e0b;">
                            +{{ $recharge->duration_days }} {{ __('recharge.days') }}
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="color: var(--text-dim); font-size: 0.85rem;">{{ __('recharge.previous_expiry') }}:</span>
                        <span style="font-weight: 600; color: var(--text-muted); font-size: 0.88rem;">
                            {{ $recharge->previous_expiry ? $recharge->previous_expiry->format('M d, Y') : __('recharge.not_available') }}
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25); padding: 0.75rem; border-radius: var(--radius-sm);">
                        <span style="font-weight: 700; color: #34d399; font-size: 0.88rem;">{{ __('recharge.new_expiry') }}:</span>
                        <span style="font-weight: 900; color: #34d399; font-size: 1.05rem;">
                            {{ $recharge->new_expiry->format('M d, Y') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Integration Telemetry Card (MikroTik & SMS) --}}
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #38bdf8;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>System Integrations</span>
                </h3>
            </div>
            <div class="card-body" style="display: flex; flex-direction: column; gap: 1rem;">
                {{-- Network Sync Status --}}
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: rgba(0, 0, 0, 0.15);">
                    <div>
                        <div style="font-weight: 700; font-size: 0.88rem; color: var(--text-main);">MikroTik Core Restoration</div>
                        <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.1rem;">
                            PPPoE secret unlock on router
                        </div>
                    </div>
                    <div>
                        @if($recharge->network_sync_status === 'synced')
                            <span class="rd-badge badge-success"><span class="pulse-dot"></span>Restored</span>
                        @elseif($recharge->network_sync_status === 'failed')
                            <span class="rd-badge badge-danger">Sync Deferred</span>
                        @elseif($recharge->network_sync_status === 'pending')
                            <span class="rd-badge badge-warning">Pending</span>
                        @else
                            <span class="rd-badge badge-neutral">Already Active</span>
                        @endif
                    </div>
                </div>

                {{-- SMS Notification Status --}}
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle); background: rgba(0, 0, 0, 0.15);">
                    <div>
                        <div style="font-weight: 700; font-size: 0.88rem; color: var(--text-main);">SMS Notification</div>
                        <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 0.1rem;">
                            Recharge confirmation SMS
                        </div>
                    </div>
                    <div>
                        @if($recharge->sms_status === 'sent')
                            <span class="rd-badge badge-success">Delivered</span>
                        @elseif($recharge->sms_status === 'failed')
                            <span class="rd-badge badge-danger">Gateway Failed</span>
                        @elseif($recharge->sms_status === 'pending')
                            <span class="rd-badge badge-warning">Queued</span>
                        @else
                            <span class="rd-badge badge-neutral">SMS Off</span>
                        @endif
                    </div>
                </div>

                {{-- Operator Audit --}}
                <div style="border-top: 1px solid var(--border-subtle); padding-top: 0.85rem; font-size: 0.82rem; color: var(--text-dim);">
                    <div>Recorded by: <strong style="color: var(--text-main);">{{ $recharge->creator?->name ?? 'System' }}</strong></div>
                    <div style="margin-top: 0.2rem;">Timestamp: <strong style="color: var(--text-main);">{{ $recharge->created_at->format('M d, Y H:i:s') }}</strong></div>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
