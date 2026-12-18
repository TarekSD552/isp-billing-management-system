@extends('layouts.platform')

@section('title', 'SaaS Rental Payments')
@section('page_title', 'Rental Payments')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1.25rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <h1 style="font-size: 1.2rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.2rem 0;">
                        SaaS Rental Payments Ledger
                    </h1>
                    <div style="font-size: 0.8rem; color: var(--text-dim);">
                        Total Collections: <strong style="color: #10b981; font-size: 0.95rem;">৳{{ number_format($totalCollected, 2) }}</strong>
                    </div>
                </div>
                <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="document.getElementById('recordPaymentModal').style.display='flex';" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ Record New Rental Payment</span>
                </button>
            </div>

            <form action="{{ route('platform.revenue.payments') }}" method="GET" style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center; margin: 0;">
                <div style="min-width: 200px; flex: 1;">
                    <input type="text" name="search" class="rd-input" placeholder="Search reference, notes, ISP..." value="{{ request('search') }}">
                </div>

                <div style="min-width: 170px;">
                    <select name="tenant_id" class="rd-input">
                        <option value="">All ISP Tenants</option>
                        @foreach($tenants as $t)
                            <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="min-width: 140px;">
                    <select name="payment_method" class="rd-input">
                        <option value="">All Methods</option>
                        <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bkash" {{ request('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                        <option value="nagad" {{ request('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                        <option value="rocket" {{ request('payment_method') === 'rocket' ? 'selected' : '' }}>Rocket</option>
                        <option value="bank" {{ request('payment_method') === 'bank' ? 'selected' : '' }}>Bank</option>
                        <option value="other" {{ request('payment_method') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <div>
                    <input type="date" name="date_from" class="rd-input" value="{{ request('date_from') }}" title="Date From">
                </div>

                <div>
                    <input type="date" name="date_to" class="rd-input" value="{{ request('date_to') }}" title="Date To">
                </div>

                <button type="submit" class="rd-btn rd-btn-secondary">Filter</button>

                @if(request()->hasAny(['search', 'tenant_id', 'payment_method', 'date_from', 'date_to']))
                    <a href="{{ route('platform.revenue.payments') }}" class="rd-btn rd-btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Payments Ledger Table -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
            <table class="rd-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem;">Payment Date</th>
                        <th style="padding: 0.85rem 1.15rem;">ISP Tenant</th>
                        <th style="padding: 0.85rem 1.15rem;">Amount</th>
                        <th style="padding: 0.85rem 1.15rem;">Method</th>
                        <th style="padding: 0.85rem 1.15rem;">Transaction Ref</th>
                        <th style="padding: 0.85rem 1.15rem;">Related Subscription</th>
                        <th style="padding: 0.85rem 1.15rem;">Recorded By</th>
                        <th style="padding: 0.85rem 1.15rem;">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $p)
                    <tr>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; font-weight: 600; color: var(--text-main); white-space: nowrap;">
                            {{ \Carbon\Carbon::parse($p->payment_date)->format('d M, Y') }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($p->tenant)
                            <a href="{{ route('platform.tenants.show', $p->tenant) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                {{ $p->tenant->name }}
                            </a>
                            <div style="font-size: 0.72rem; color: var(--text-dim);">{{ $p->tenant->slug }}</div>
                            @else
                            <span style="color: var(--text-dim);">—</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.9rem; font-weight: 800; color: #10b981;">
                            ৳{{ number_format($p->amount, 2) }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span class="rd-badge badge-neutral" style="text-transform: uppercase; font-size: 0.72rem; font-weight: 700;">
                                {{ $p->payment_method }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; font-family: monospace; color: var(--primary-light);">
                            {{ $p->transaction_reference ?? '—' }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; color: var(--text-dim);">
                            @if($p->subscription)
                                <a href="{{ route('platform.subscriptions.show', $p->subscription) }}" style="color: var(--text-main); text-decoration: underline;">
                                    #{{ $p->subscription_id }} ({{ $p->subscription->duration_type === 'lifetime' ? 'Lifetime' : "{$p->subscription->duration_value} {$p->subscription->duration_type}" }})
                                </a>
                            @else
                                Sub #{{ $p->subscription_id ?? '—' }}
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.82rem; color: var(--text-dim);">
                            {{ $p->recordedBy?->name ?? 'Platform Super Owner' }}
                        </td>
                        <td style="padding: 0.85rem 1.15rem; font-size: 0.8rem; color: var(--text-muted); max-width: 220px;">
                            {{ $p->notes ?? '—' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="padding: 2.5rem; text-align: center; color: var(--text-dim);">
                            No SaaS rental payments recorded.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
            {{ $payments->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Modal: Record Rental Payment -->
<div id="recordPaymentModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 100; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="width: 100%; max-width: 520px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);">
        <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between;">
            <div class="rd-card-title">Record SaaS Rental Payment</div>
            <button type="button" onclick="document.getElementById('recordPaymentModal').style.display='none';" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: var(--text-dim);">&times;</button>
        </div>
        <form action="{{ route('platform.revenue.payments.store') }}" method="POST" style="margin: 0;">
            @csrf
            <div class="rd-card-body" style="display: flex; flex-direction: column; gap: 1rem; padding: 1.5rem;">
                <div>
                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">ISP Tenant *</label>
                    <select name="tenant_id" class="rd-input" required>
                        <option value="">Select Tenant</option>
                        @foreach($tenants as $t)
                            <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->slug }})</option>
                        @endforeach
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Amount (BDT) *</label>
                        <input type="number" step="0.01" min="0" name="amount" class="rd-input" required placeholder="0.00">
                    </div>
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Payment Date *</label>
                        <input type="date" name="payment_date" class="rd-input" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Payment Method *</label>
                        <select name="payment_method" class="rd-input" required>
                            <option value="cash">Cash</option>
                            <option value="bkash">bKash</option>
                            <option value="nagad">Nagad</option>
                            <option value="rocket">Rocket</option>
                            <option value="bank">Bank</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Transaction Ref</label>
                        <input type="text" name="transaction_reference" class="rd-input" placeholder="e.g. TRX12345678">
                    </div>
                </div>

                <div>
                    <label class="rd-label" style="font-weight: 700; margin-bottom: 0.25rem; display: block;">Notes / Remarks</label>
                    <textarea name="notes" rows="2" class="rd-input" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="document.getElementById('recordPaymentModal').style.display='none';">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Save Payment Record</button>
            </div>
        </form>
    </div>
</div>
@endsection
