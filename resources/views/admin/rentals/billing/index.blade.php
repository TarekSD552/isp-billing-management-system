@extends('layouts.app')

@section('title', __('navigation.rental_billing'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.rental_billing') }}</h1>
            <p class="page-desc">Generate invoices, collect payments, and track receivables for infrastructure rental partners.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.rentals.partners.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            <span>Partners Directory</span>
        </a>
        <a href="{{ route('admin.rentals.billing.create') }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Generate Rental Bill</span>
        </a>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Billed</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['total_billed'], 2) }}</div>
        <div class="stat-subtext">Lifetime rental invoices</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Collected</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['total_collected'], 2) }}</div>
        <div class="stat-subtext">Received into accounts</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Outstanding Receivable</span>
            <div class="stat-icon danger">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['total_due'], 2) }}</div>
        <div class="stat-subtext">
            <span class="rd-badge badge-danger">{{ $stats['unpaid_count'] }} unpaid bills</span>
        </div>
    </div>
</div>

<!-- Filters & Invoices List -->
<div class="rd-card" style="margin-top: 1.5rem;">
    <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
        <h2 class="rd-card-title">Rental Invoices</h2>
        <form method="GET" action="{{ route('admin.rentals.billing.index') }}" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <select name="partner_id" class="rd-form-select" style="width: 180px; padding: 0.45rem 0.65rem;">
                <option value="">All Partners</option>
                @foreach($partners as $p)
                    <option value="{{ $p->id }}" {{ request('partner_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rd-form-select" style="width: 140px; padding: 0.45rem 0.65rem;">
                <option value="">All Statuses</option>
                <option value="unpaid" {{ request('status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                <option value="partially_paid" {{ request('status') == 'partially_paid' ? 'selected' : '' }}>Partially Paid</option>
                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
            </select>
            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm">Filter</button>
            @if(request('partner_id') || request('status'))
                <a href="{{ route('admin.rentals.billing.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">Reset</a>
            @endif
        </form>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        <div class="rd-table-responsive">
            <table class="rd-table">
                <thead>
                    <tr>
                        <th>Bill #</th>
                        <th>Partner</th>
                        <th>Period</th>
                        <th>Amount</th>
                        <th>Paid</th>
                        <th>Due</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bills as $bill)
                    <tr>
                        <td>
                            <a href="{{ route('admin.rentals.billing.show', $bill) }}" style="font-weight: 700; color: var(--primary); text-decoration: none;">
                                {{ $bill->bill_number }}
                            </a>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-main);">{{ $bill->partner->name }}</div>
                            <div style="font-size: 0.78rem; color: var(--text-dim);">{{ $bill->partner->company_name ?? $bill->partner->phone }}</div>
                        </td>
                        <td>
                            <span class="rd-badge badge-neutral">{{ $bill->billing_period }}</span>
                        </td>
                        <td>
                            <span style="font-weight: 600; color: var(--text-main);">{{ currency_symbol() }} {{ number_format($bill->amount, 2) }}</span>
                        </td>
                        <td>
                            <span style="color: var(--success); font-weight: 600;">{{ currency_symbol() }} {{ number_format($bill->paid_amount, 2) }}</span>
                        </td>
                        <td>
                            @if($bill->due_amount > 0)
                                <span style="color: var(--danger); font-weight: 700;">{{ currency_symbol() }} {{ number_format($bill->due_amount, 2) }}</span>
                            @else
                                <span style="color: var(--text-muted);">0.00</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-size: 0.82rem;">{{ $bill->due_date->format('M d, Y') }}</span>
                        </td>
                        <td>
                            @if($bill->status === 'paid')
                                <span class="rd-badge badge-success">Paid</span>
                            @elseif($bill->status === 'partially_paid')
                                <span class="rd-badge badge-warning">Partial</span>
                            @else
                                <span class="rd-badge badge-danger">Unpaid</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 0.35rem;">
                                <a href="{{ route('admin.rentals.billing.show', $bill) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                                    View / Pay
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
                            <div style="font-size: 1.1rem; margin-bottom: 0.5rem;">No rental bills found.</div>
                            <p style="font-size: 0.85rem; color: var(--text-dim);">Generate monthly invoices for fiber core and port rental partners.</p>
                            <a href="{{ route('admin.rentals.billing.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="margin-top: 0.75rem;">
                                + Generate First Bill
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bills->hasPages())
        <div style="padding: 1rem;">
            {{ $bills->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
