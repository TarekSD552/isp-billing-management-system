@extends('layouts.app')

@section('title', __('navigation.manager_balance'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.manager_balance') }}</h1>
            <p class="page-desc">Manager recharge balances, credit allocations, collection settlements, and ledger audit.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.managers.index') }}" class="rd-btn rd-btn-outline">
            &larr; Managers List
        </a>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Current Outstanding Balance</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['total_balance'], 2) }}</div>
        <div class="stat-subtext">Active manager wallet total</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Lifetime Credit Allocated</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['total_allocated'], 2) }}</div>
        <div class="stat-subtext">Cumulative credit given</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Settlements Collected</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['total_collected'], 2) }}</div>
        <div class="stat-subtext">Recovered into main bank/cash</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 340px; gap: 1.5rem; margin-top: 1.5rem; align-items: start;">
    <!-- Transactions Ledger -->
    <div class="rd-card">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <h2 class="rd-card-title">Balance Ledger Audit</h2>
            <form method="GET" action="{{ route('admin.managers.balance') }}" style="display: flex; gap: 0.5rem;">
                <select name="manager_id" class="rd-form-select" style="width: 170px; padding: 0.4rem 0.6rem;">
                    <option value="">All Managers</option>
                    @foreach($managers as $m)
                        <option value="{{ $m->id }}" {{ request('manager_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm">Filter</button>
            </form>
        </div>
        <div class="rd-card-body" style="padding: 0;">
            <div class="rd-table-responsive">
                <table class="rd-table">
                    <thead>
                        <tr>
                            <th>Manager</th>
                            <th>Action Type</th>
                            <th>Amount</th>
                            <th>Before &rarr; After</th>
                            <th>Reference / Notes</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $txn)
                        <tr>
                            <td>
                                <div style="font-weight: 600; color: var(--text-main);">{{ $txn->manager->name }}</div>
                            </td>
                            <td>
                                @if($txn->type === 'credit_allocation')
                                    <span class="rd-badge badge-success">Credit +</span>
                                @elseif($txn->type === 'collection_settlement')
                                    <span class="rd-badge badge-info">Settlement -</span>
                                @elseif($txn->type === 'recharge_deduction')
                                    <span class="rd-badge badge-warning">Recharge -</span>
                                @else
                                    <span class="rd-badge badge-neutral">Adjustment</span>
                                @endif
                            </td>
                            <td>
                                <span style="font-weight: 700; color: var(--text-main);">
                                    {{ currency_symbol() }} {{ number_format($txn->amount, 2) }}
                                </span>
                            </td>
                            <td>
                                <span style="font-size: 0.8rem; color: var(--text-dim);">{{ number_format($txn->balance_before, 2) }}</span>
                                <span style="color: var(--text-muted);">&rarr;</span>
                                <span style="font-weight: 600; color: var(--text-main); font-size: 0.85rem;">{{ number_format($txn->balance_after, 2) }}</span>
                            </td>
                            <td>
                                <div style="font-size: 0.8rem; color: var(--text-main);">{{ $txn->reference_id ?? 'N/A' }}</div>
                                @if($txn->notes)
                                    <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $txn->notes }}</div>
                                @endif
                            </td>
                            <td>
                                <span style="font-size: 0.78rem;">{{ $txn->created_at->format('M d, H:i') }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted);">
                                No wallet transactions recorded yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
            <div style="padding: 1rem;">
                {{ $transactions->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- Quick Balance Update Action Box -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">Adjust Manager Balance</h2>
        </div>
        <div class="rd-card-body">
            <form action="{{ route('admin.managers.balance.update') }}" method="POST">
                @csrf

                <div class="rd-form-group">
                    <label class="rd-form-label">Select Manager</label>
                    <select name="manager_id" class="rd-form-select" required>
                        <option value="">Select Manager</option>
                        @foreach($managers as $m)
                            <option value="{{ $m->id }}" {{ request('manager_id') == $m->id ? 'selected' : '' }}>
                                {{ $m->name }} ({{ $m->phone }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="rd-form-group" style="margin-top: 1rem;">
                    <label class="rd-form-label">Transaction Type</label>
                    <select name="type" class="rd-form-select" required>
                        <option value="credit_allocation">Allocate Credit (+ Balance)</option>
                        <option value="collection_settlement">Collect Cash Settlement (- Balance)</option>
                        <option value="recharge_deduction">Customer Recharge Deduction (- Balance)</option>
                        <option value="adjustment">Manual Adjustment</option>
                    </select>
                </div>

                <div class="rd-form-group" style="margin-top: 1rem;">
                    <label class="rd-form-label">Amount ({{ currency_symbol() }})</label>
                    <input type="number" step="0.01" name="amount" class="rd-form-input" min="0.01" placeholder="0.00" required>
                </div>

                <div class="rd-form-group" style="margin-top: 1rem;">
                    <label class="rd-form-label">Txn / Reference ID</label>
                    <input type="text" name="reference_id" class="rd-form-input" placeholder="Bank ref, cash receipt #">
                </div>

                <div class="rd-form-group" style="margin-top: 1rem;">
                    <label class="rd-form-label">Notes</label>
                    <textarea name="notes" rows="2" class="rd-form-input" placeholder="Allocation / settlement reason..."></textarea>
                </div>

                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; margin-top: 1.25rem;">
                    Process Transaction
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
