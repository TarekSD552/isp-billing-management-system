@extends('layouts.app')

@section('title', __('navigation.manager_balance_log'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.manager_balance_log') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Audit log of credit additions, deductions, and allocations to manager accounts</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.managers.balance') }}" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Adjust Manager Balance</span>
            </a>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.manager-balance-log') }}" class="row g-2 align-items-end">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Transaction Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types (Credit &amp; Debit)</option>
                        <option value="credit" {{ request('type') === 'credit' ? 'selected' : '' }}>Credit Added</option>
                        <option value="debit" {{ request('type') === 'debit' ? 'selected' : '' }}>Debit Deducted</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm w-100" id="filter-mgr-log-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter Logs</span>
                    </button>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <a href="{{ route('admin.reports.manager-balance-log') }}" class="rd-btn rd-btn-outline rd-btn-sm w-100">Reset Filter</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Logs Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">
                Manager Balance History
                <span class="badge bg-secondary ms-2">{{ $logs->total() }} Entries</span>
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:130px;">Date &amp; Time</th>
                        <th style="min-width:160px;">Manager</th>
                        <th style="min-width:120px;">Type</th>
                        <th style="min-width:120px;" class="text-end">Amount (৳)</th>
                        <th style="min-width:130px;" class="text-end">Balance Before (৳)</th>
                        <th style="min-width:130px;" class="text-end">Balance After (৳)</th>
                        <th style="min-width:180px;">Reference / Notes</th>
                        <th style="min-width:120px;">Authorized By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td class="font-mono small text-muted">
                            {{ $log->created_at ? $log->created_at->format('Y-m-d H:i') : '—' }}
                        </td>
                        <td class="small fw-semibold text-main">
                            {{ $log->manager?->name ?? 'User #' . $log->manager_id }}
                        </td>
                        <td>
                            @if($log->type === 'credit')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Credit Added</span>
                            @else
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Debit Deducted</span>
                            @endif
                        </td>
                        <td class="text-end font-mono fw-bold {{ $log->type === 'credit' ? 'text-success' : 'text-danger' }}">
                            {{ $log->type === 'credit' ? '+' : '-' }}৳{{ number_format($log->amount, 2) }}
                        </td>
                        <td class="text-end font-mono text-muted">
                            ৳{{ number_format($log->balance_before, 2) }}
                        </td>
                        <td class="text-end font-mono fw-bold" style="color:var(--text-main);">
                            ৳{{ number_format($log->balance_after, 2) }}
                        </td>
                        <td class="small text-muted">
                            <div>{{ $log->reference_id ?: '—' }}</div>
                            @if($log->notes)
                                <div style="font-size:0.75rem;">{{ $log->notes }}</div>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ $log->creator?->name ?? 'Admin' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div>No manager balance adjustment logs recorded yet.</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $logs->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
