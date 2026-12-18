@extends('layouts.app')

@section('title', __('recharge.title'))

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="page-header d-flex justify-content-between align-items-center mb-5 flex-wrap gap-3">
    <div>
        <div class="d-flex align-items-center gap-3 mb-1">
            <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,rgba(6,182,212,.25),rgba(99,102,241,.4));border:1px solid rgba(6,182,212,.45);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color:#06b6d4">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0">{{ __('recharge.title') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0">{{ __('recharge.subtitle') }}</p>
            </div>
        </div>
    </div>
    <div class="header-actions">
        @if(auth()->user()?->hasPermission('recharge.create'))
            <a href="{{ route('admin.recharges.create') }}" class="rd-btn rd-btn-primary" id="new-recharge-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                {{ __('recharge.new_recharge') }}
            </a>
        @endif
    </div>
</div>

{{-- ===== KPI METRIC CARDS (REAL DATABASE ONLY) ===== --}}
<div class="stats-grid mb-5">
    {{-- Today's Recharges --}}
    <div class="stat-card" style="border-color:rgba(6,182,212,.25);box-shadow:0 0 30px -8px rgba(6,182,212,.15);">
        <div class="stat-header">
            <span class="stat-title">{{ __('recharge.today_recharges') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(6,182,212,.15);color:#06b6d4;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="21" height="21">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color:#06b6d4;">{{ $todayRecharges }}</div>
        <div class="stat-footer text-muted">{{ date('d M, Y') }}</div>
    </div>

    {{-- Today's Collection --}}
    <div class="stat-card" style="border-color:rgba(16,185,129,.2);">
        <div class="stat-header">
            <span class="stat-title">{{ __('recharge.today_collection') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(16,185,129,.12);color:#10b981;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="21" height="21">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color:#34d399;">{{ setting('currency_symbol', '৳') }}{{ number_format($todayCollection, 2) }}</div>
        <div class="stat-footer text-muted">{{ __('billing.real_payments_credited') }}</div>
    </div>

    {{-- This Month's Recharges --}}
    <div class="stat-card" style="border-color:rgba(99,102,241,.2);">
        <div class="stat-header">
            <span class="stat-title">{{ __('recharge.month_recharges') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(99,102,241,.12);color:#818cf8;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="21" height="21">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        </div>
        <div class="stat-value text-white">{{ $monthRecharges }}</div>
        <div class="stat-footer text-muted">{{ date('F Y') }}</div>
    </div>

    {{-- This Month's Collection --}}
    <div class="stat-card" style="border-color:rgba(245,158,11,.2);">
        <div class="stat-header">
            <span class="stat-title">{{ __('recharge.month_collection') }}</span>
            <div class="stat-icon-wrapper" style="background:rgba(245,158,11,.12);color:#f59e0b;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="21" height="21">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color:#fbbf24;">{{ setting('currency_symbol', '৳') }}{{ number_format($monthCollection, 2) }}</div>
        <div class="stat-footer text-muted">{{ date('F Y') }}</div>
    </div>
</div>

{{-- ===== FILTER CARD ===== --}}
<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
            </svg>
            {{ __('common.filter') }}
        </h3>
        @if(request()->hasAny(['search','date','package_id','payment_method','created_by']))
            <a href="{{ route('admin.recharges.index') }}" class="rd-btn" style="padding:.35rem .8rem;font-size:.78rem;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.3);">
                {{ __('common.clear') }}
            </a>
        @endif
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.recharges.index') }}" id="recharge-filter-form">
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)) auto;gap:1rem;align-items:end;">
                <div class="form-group">
                    <label class="form-label" for="search">{{ __('common.search') }}</label>
                    <div style="position:relative;">
                        <span style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:var(--text-dim);pointer-events:none;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </span>
                        <input type="text" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search ID, name, code, phone..." style="padding-left:2.1rem;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="date">{{ __('recharge.date') }}</label>
                    <input type="date" id="date" name="date" value="{{ request('date') }}" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="package_id">{{ __('recharge.current_package') }}</label>
                    <select id="package_id" name="package_id" class="form-control">
                        <option value="">All Packages</option>
                        @foreach($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ request('package_id') == $pkg->id ? 'selected' : '' }}>
                                {{ $pkg->name }} ({{ $pkg->speed_mbps }} Mbps)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="payment_method">{{ __('recharge.payment_method') }}</label>
                    <select id="payment_method" name="payment_method" class="form-control">
                        <option value="">All Methods</option>
                        <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bkash" {{ request('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="nagad" {{ request('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="rocket" {{ request('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        <option value="bank" {{ request('payment_method') === 'bank' ? 'selected' : '' }}>Bank</option>
                        <option value="account_credit" {{ request('payment_method') === 'account_credit' ? 'selected' : '' }}>Account Credit</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="created_by">{{ __('recharge.performed_by') }}</label>
                    <select id="created_by" name="created_by" class="form-control">
                        <option value="">All Staff</option>
                        @foreach($staffUsers as $st)
                            <option value="{{ $st->id }}" {{ request('created_by') == $st->id ? 'selected' : '' }}>
                                {{ $st->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <button type="submit" class="rd-btn rd-btn-primary" style="height:40px;width:100%;justify-content:center;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        {{ __('common.search') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ===== RECHARGES TABLE ===== --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color:#06b6d4;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            {{ __('recharge.recharge_history') }}
        </h3>
        <span class="rd-badge badge-neutral">{{ $recharges->total() }} Records</span>
    </div>

    <div class="rd-table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('recharge.recharge_no') }}</th>
                    <th>{{ __('recharge.date') }}</th>
                    <th>{{ __('recharge.customer') }}</th>
                    <th>{{ __('recharge.current_package') }}</th>
                    <th>{{ __('recharge.recharge_duration') }}</th>
                    <th>{{ __('recharge.recharge_charge') }}</th>
                    <th>{{ __('recharge.amount_received') }}</th>
                    <th>{{ __('recharge.remaining_due') }}</th>
                    <th>{{ __('recharge.new_expiry') }}</th>
                    <th>{{ __('recharge.payment_method') }}</th>
                    <th>{{ __('recharge.sms_status') }}</th>
                    <th>{{ __('recharge.performed_by') }}</th>
                    <th style="text-align: right;">{{ __('common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recharges as $rch)
                <tr>
                    <td style="font-family: var(--font-mono); font-weight: 700; color: #06b6d4;">
                        <a href="{{ route('admin.recharges.show', $rch) }}" style="color: inherit; text-decoration: none;">
                            {{ $rch->recharge_number }}
                        </a>
                    </td>
                    <td style="font-size: 0.8rem; color: var(--text-dim); white-space: nowrap;">
                        {{ $rch->created_at->format('M d, Y H:i') }}
                    </td>
                    <td>
                        <a href="{{ route('admin.customers.show', $rch->customer) }}" style="text-decoration:none; color:inherit;">
                            <div style="font-weight: 600; color: var(--text-main);">{{ $rch->customer->full_name }}</div>
                            <div style="font-size: 0.75rem; color: var(--text-dim); font-family: var(--font-mono);">
                                {{ $rch->customer->customer_code }} &bull; {{ $rch->customer->phone }}
                            </div>
                        </a>
                    </td>
                    <td>
                        <span style="font-weight: 600; color: var(--text-main);">{{ $rch->package?->name ?? 'Custom Plan' }}</span>
                        @if($rch->package)
                            <div style="font-size: 0.72rem; color: var(--text-dim);">{{ $rch->package->speed_mbps }} Mbps</div>
                        @endif
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-weight: 700; font-family: var(--font-mono); font-size: 0.78rem;">
                            {{ $rch->duration_days }} {{ __('recharge.days') }}
                        </span>
                    </td>
                    <td style="font-family: var(--font-mono); font-weight: 600;">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($rch->actual_charge, 2) }}
                        @if($rch->is_overridden)
                            <span class="rd-badge badge-warning" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;" title="Amount overridden: original ৳{{ number_format($rch->calculated_charge, 2) }}">
                                Override
                            </span>
                        @endif
                    </td>
                    <td style="font-family: var(--font-mono); font-weight: 700; color: var(--success);">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($rch->amount_received, 2) }}
                    </td>
                    <td style="font-family: var(--font-mono); font-weight: 600; color: {{ $rch->remaining_due > 0 ? 'var(--danger)' : 'var(--text-muted)' }};">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($rch->remaining_due, 2) }}
                    </td>
                    <td style="white-space: nowrap;">
                        <strong style="color: {{ $rch->new_expiry->isPast() ? 'var(--danger)' : 'var(--text-main)' }}; font-size: 0.84rem;">
                            {{ $rch->new_expiry->format('M d, Y') }}
                        </strong>
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="text-transform: capitalize; font-size: 0.75rem;">
                            {{ str_replace('_', ' ', $rch->payment_method) }}
                        </span>
                    </td>
                    <td>
                        @if($rch->sms_status === 'sent')
                            <span class="rd-badge badge-success" style="font-size: 0.7rem;">Sent</span>
                        @elseif($rch->sms_status === 'failed')
                            <span class="rd-badge badge-danger" style="font-size: 0.7rem;">Failed</span>
                        @elseif($rch->sms_status === 'pending')
                            <span class="rd-badge badge-warning" style="font-size: 0.7rem;">Pending</span>
                        @else
                            <span class="rd-badge badge-neutral" style="font-size: 0.7rem;">Off</span>
                        @endif
                    </td>
                    <td style="font-size: 0.8rem; color: var(--text-dim);">
                        {{ $rch->creator?->name ?? 'System' }}
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.recharges.show', $rch) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem; padding: 0.3rem 0.65rem;">
                            {{ __('common.view') }}
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="13" style="text-align: center; color: var(--text-dim); padding: 3rem 1.5rem;">
                        <div style="font-size: 2.2rem; margin-bottom: 0.5rem; opacity: 0.5;">⚡</div>
                        <div style="font-weight: 600; font-size: 0.95rem; margin-bottom: 0.25rem;">{{ __('recharge.no_recharges_found') }}</div>
                        <div style="font-size: 0.82rem; color: var(--text-dim); max-width: 400px; margin: 0 auto 1rem;">
                            No subscriber recharge or renewal transactions match your current filters.
                        </div>
                        @if(auth()->user()?->hasPermission('recharge.create'))
                            <a href="{{ route('admin.recharges.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                                {{ __('recharge.new_recharge') }}
                            </a>
                        @endif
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
