@extends('layouts.platform')

@section('title', 'Payment Due / Outstanding')
@section('page_title', 'Payment Due / Outstanding')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Metric Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rd-card" style="border-left: 4px solid #ef4444;">
            <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em;">Total Outstanding Due</span>
                <div style="font-size: 1.6rem; font-weight: 800; color: #ef4444; margin-top: 0.25rem;">
                    ৳ {{ number_format($totalOutstanding, 2) }}
                </div>
                <span style="font-size: 0.72rem; color: var(--text-muted);">Uncollected SaaS rental balances across tenants</span>
            </div>
        </div>

        <div class="rd-card" style="border-left: 4px solid #f59e0b;">
            <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em;">Overdue Accounts</span>
                <div style="font-size: 1.6rem; font-weight: 800; color: #f59e0b; margin-top: 0.25rem;">
                    {{ $overdueCount }}
                </div>
                <span style="font-size: 0.72rem; color: var(--text-muted);">Subscriptions expired with unpaid dues</span>
            </div>
        </div>

        <div class="rd-card" style="border-left: 4px solid #06b6d4;">
            <div class="rd-card-body" style="padding: 1.15rem 1.25rem;">
                <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.05em;">Partial Payments</span>
                <div style="font-size: 1.6rem; font-weight: 800; color: #06b6d4; margin-top: 0.25rem;">
                    {{ $partialCount }}
                </div>
                <span style="font-size: 0.72rem; color: var(--text-muted);">Accounts with remaining partial installments</span>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.revenue.due') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 250px; max-width: 380px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search tenant name, slug, owner..." value="{{ request('search') }}">
                </div>
                <select name="status" class="rd-input" style="width: auto; min-width: 160px;">
                    <option value="">All Outstanding Dues</option>
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue Only</option>
                    <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial Dues</option>
                    <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Completely Unpaid</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Fully Settled</option>
                </select>
                <button type="submit" class="rd-btn rd-btn-secondary">Filter</button>
                @if(request('search') || request('status'))
                    <a href="{{ route('platform.revenue.due') }}" class="rd-btn rd-btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
            <table class="rd-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem;">ISP Tenant</th>
                        <th style="padding: 0.85rem 1.15rem;">Subscription Plan</th>
                        <th style="padding: 0.85rem 1.15rem;">Rental Amount</th>
                        <th style="padding: 0.85rem 1.15rem;">Paid So Far</th>
                        <th style="padding: 0.85rem 1.15rem;">Amount Due</th>
                        <th style="padding: 0.85rem 1.15rem;">Due / Expiry Date</th>
                        <th style="padding: 0.85rem 1.15rem;">Status</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscriptions as $item)
                    <tr>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-weight: 700; color: var(--text-main);">{{ $item->tenant?->name ?? '—' }}</div>
                            <span style="font-size: 0.72rem; color: var(--text-dim);">slug: {{ $item->tenant?->slug }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-weight: 600; color: var(--text-main);">{{ $item->plan_name }}</div>
                            <span style="font-size: 0.72rem; color: var(--text-dim);">Sub #{{ $item->subscription->id }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span style="font-weight: 700; color: var(--text-main);">{{ $item->currency }} {{ number_format($item->amount, 2) }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span style="color: #10b981; font-weight: 600;">{{ $item->currency }} {{ number_format($item->paid, 2) }}</span>
                            <div style="font-size: 0.7rem; color: var(--text-dim);">{{ $item->payments->count() }} payments</div>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <span style="font-weight: 800; color: {{ $item->due > 0 ? '#ef4444' : '#10b981' }}; font-size: 0.95rem;">
                                {{ $item->currency }} {{ number_format($item->due, 2) }}
                            </span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-size: 0.82rem; color: var(--text-main);">{{ $item->due_date?->format('M d, Y') ?? '—' }}</div>
                            @if($item->is_overdue)
                                <span style="font-size: 0.7rem; color: #ef4444; font-weight: 700;">Overdue</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($item->status === 'overdue')
                                <span class="platform-badge-owner" style="background: rgba(239, 68, 68, 0.15); color: #ef4444;">Overdue</span>
                            @elseif($item->status === 'partial')
                                <span class="platform-badge-owner" style="background: rgba(6, 182, 212, 0.15); color: #06b6d4;">Partial Paid</span>
                            @elseif($item->status === 'unpaid')
                                <span class="platform-badge-owner" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">Unpaid</span>
                            @else
                                <span class="platform-badge-active" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">Settled</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem; text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <a href="{{ route('platform.subscriptions.show', $item->subscription) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.78rem;">
                                    Record Payment &rarr;
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="padding: 3.5rem 1rem; text-align: center; color: var(--text-dim);">
                            <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(16, 185, 129, 0.12); color: #10b981; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.25rem;">
                                No Outstanding Payments Due
                            </div>
                            <span style="font-size: 0.82rem;">All active subscriptions are fully paid or grandfathered. No overdue accounts found.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($subscriptions->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
            {{ $subscriptions->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
