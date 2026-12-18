@extends('layouts.customer')

@section('title', __('recharge.recharge_history'))

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-5 flex-wrap gap-3">
    <div>
        <div class="d-flex align-items-center gap-3 mb-1">
            <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,rgba(6,182,212,.25),rgba(99,102,241,.4));border:1px solid rgba(6,182,212,.45);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color:#06b6d4">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0">{{ __('recharge.recharge_history') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0">View your broadband plan renewal history and service validity logs</p>
            </div>
        </div>
    </div>
    <div>
        <a href="{{ route('customer.payments.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>{{ __('portal.pay_now') ?? 'Pay Bill' }}</span>
        </a>
    </div>
</div>

{{-- Real Customer Summary Cards --}}
<div class="stats-grid mb-5">
    <div class="stat-card" style="border-color:rgba(6,182,212,.25);">
        <div class="stat-header">
            <span class="stat-title">{{ __('recharge.current_package') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(6,182,212,.15);color:#06b6d4;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color: #06b6d4; font-size: 1.25rem;">
            {{ $customer->package?->name ?? 'Internet Plan' }}
        </div>
        <div class="stat-footer text-muted">{{ $customer->package?->speed_mbps ?? 0 }} Mbps &bull; {{ setting('currency_symbol', '৳') }}{{ number_format($customer->effective_monthly_bill, 2) }}/mo</div>
    </div>

    <div class="stat-card" style="border-color:rgba(16,185,129,.25);">
        <div class="stat-header">
            <span class="stat-title">{{ __('recharge.current_expiry') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(16,185,129,.15);color:#10b981;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color: {{ ($customer->expiry_date && $customer->expiry_date->isPast()) ? 'var(--danger)' : '#34d399' }}; font-size: 1.25rem;">
            {{ $customer->expiry_date ? $customer->expiry_date->format('M d, Y') : __('recharge.not_available') }}
        </div>
        <div class="stat-footer text-muted">
            @if($customer->expiry_date)
                {{ $customer->expiry_date->isPast() ? 'Expired' : $customer->expiry_date->diffForHumans() }}
            @else
                Valid subscription
            @endif
        </div>
    </div>

    <div class="stat-card" style="border-color:rgba(239,68,68,.2);">
        <div class="stat-header">
            <span class="stat-title">{{ __('recharge.current_due') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(239,68,68,.12);color:#ef4444;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color: {{ $currentDue > 0 ? 'var(--danger)' : 'var(--success)' }}; font-size: 1.25rem;">
            {{ setting('currency_symbol', '৳') }}{{ number_format($currentDue, 2) }}
        </div>
        <div class="stat-footer text-muted">{{ $currentDue > 0 ? 'Outstanding balance' : 'All cleared' }}</div>
    </div>

    <div class="stat-card" style="border-color:rgba(245,158,11,.2);">
        <div class="stat-header">
            <span class="stat-title">{{ __('recharge.last_recharge') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(245,158,11,.12);color:#f59e0b;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color: #fbbf24; font-size: 1.25rem;">
            @if($lastRecharge)
                {{ $lastRecharge->duration_days }} {{ __('recharge.days') }}
            @else
                &mdash;
            @endif
        </div>
        <div class="stat-footer text-muted">
            @if($lastRecharge)
                {{ setting('currency_symbol', '৳') }}{{ number_format($lastRecharge->amount_received, 2) }} &bull; {{ $lastRecharge->created_at->format('M d, Y') }}
            @else
                No recharges on record
            @endif
        </div>
    </div>
</div>

{{-- Recharge History Table --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title" style="display: flex; align-items: center; gap: 0.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: #06b6d4;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            <span>{{ __('recharge.recharge_history') }}</span>
        </h3>
        <span class="rd-badge badge-neutral">{{ $recharges->total() }} Records</span>
    </div>

    <div class="rd-table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('recharge.date') }}</th>
                    <th>{{ __('recharge.recharge_no') }}</th>
                    <th>{{ __('recharge.current_package') }}</th>
                    <th>{{ __('recharge.recharge_duration') }}</th>
                    <th>{{ __('recharge.amount_received') }}</th>
                    <th>{{ __('recharge.new_expiry') }}</th>
                    <th>{{ __('recharge.payment_method') }}</th>
                    <th>{{ __('recharge.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recharges as $rch)
                <tr>
                    <td style="font-size: 0.82rem; color: var(--text-dim); white-space: nowrap;">
                        {{ $rch->created_at->format('M d, Y') }}
                    </td>
                    <td style="font-family: var(--font-mono); font-weight: 700; color: #06b6d4;">
                        {{ $rch->recharge_number }}
                    </td>
                    <td>
                        <span style="font-weight: 600; color: var(--text-main);">{{ $rch->package?->name ?? 'Custom Plan' }}</span>
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-weight: 700;">
                            {{ $rch->duration_days }} {{ __('recharge.days') }}
                        </span>
                    </td>
                    <td style="font-family: var(--font-mono); font-weight: 700; color: var(--success);">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($rch->amount_received, 2) }}
                    </td>
                    <td style="white-space: nowrap;">
                        <strong style="color: {{ $rch->new_expiry->isPast() ? 'var(--danger)' : '#34d399' }};">
                            {{ $rch->new_expiry->format('M d, Y') }}
                        </strong>
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="text-transform: capitalize; font-size: 0.72rem;">
                            {{ str_replace('_', ' ', $rch->payment_method) }}
                        </span>
                    </td>
                    <td>
                        <span class="rd-badge badge-success" style="font-size: 0.7rem;">Active</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; color: var(--text-dim); padding: 3rem 1.5rem;">
                        <div style="font-size: 2rem; margin-bottom: 0.5rem; opacity: 0.5;">⚡</div>
                        <div style="font-weight: 600; margin-bottom: 0.25rem;">No recharge records found</div>
                        <div style="font-size: 0.8rem; color: var(--text-dim);">
                            Your broadband validity extension logs will appear here whenever a renewal occurs.
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($recharges->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center">
        <div style="font-size: 0.8rem; color: var(--text-dim);">
            Showing {{ $recharges->firstItem() }} to {{ $recharges->lastItem() }} of {{ $recharges->total() }} recharges
        </div>
        <div>{{ $recharges->links() }}</div>
    </div>
    @endif
</div>
@endsection
