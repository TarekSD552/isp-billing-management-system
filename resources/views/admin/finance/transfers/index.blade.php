@extends('layouts.app')

@section('title', __('navigation.fund_transfer'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.fund_transfer') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Safe internal asset transfers between cash registers and bank/MFS accounts</p>
            </div>
        </div>
        <div class="fin-header-actions">
            @if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasPermission('finance.manage'))
            <button type="button" class="rd-btn rd-btn-primary" data-bs-toggle="modal" data-bs-target="#newTransferModal" id="open-transfer-modal-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>New Fund Transfer</span>
            </button>
            @endif
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Financial Integrity Notice --}}
    <div class="alert alert-info py-2 px-3 mb-4 d-flex align-items-center" style="font-size:0.85rem; background:rgba(59,130,246,0.08); border:1px solid rgba(59,130,246,0.2); border-radius:8px; color:var(--text-main);">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="me-2 text-primary">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>
            <strong>Financial Integrity:</strong> Internal fund transfers reallocate balances between internal liquidity channels. They do <strong>not</strong> inflate revenue or expense ledgers and are strictly recorded in the system audit trail.
        </span>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="p-3 rounded" style="background:var(--bg-card); border:1px solid var(--border-subtle);">
                <span class="text-muted small">Transferred Today</span>
                <h3 class="mt-1 mb-0 font-mono text-primary" style="font-weight:700;">৳{{ number_format($todayTransferTotal, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Recorded today ({{ date('d M, Y') }})</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-3 rounded" style="background:var(--bg-card); border:1px solid var(--border-subtle);">
                <span class="text-muted small">Transferred This Month</span>
                <h3 class="mt-1 mb-0 font-mono" style="font-weight:700; color:var(--text-main);">৳{{ number_format($monthTransferTotal, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Current month ({{ date('F Y') }})</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-3 rounded" style="background:var(--bg-card); border:1px solid var(--border-subtle);">
                <span class="text-muted small">Filtered Total Transfers</span>
                <h3 class="mt-1 mb-0 font-mono text-success" style="font-weight:700;">৳{{ number_format($totalTransferredFiltered, 2) }}</h3>
                <span class="text-muted" style="font-size:0.75rem;">Across {{ $transfers->total() }} records</span>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.finance.transfers.index') }}" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">From Account</label>
                    <select name="from_account" class="form-select form-select-sm">
                        <option value="">All Source Accounts</option>
                        @foreach($supportedAccounts as $k => $label)
                            <option value="{{ $k }}" {{ request('from_account') === $k ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">To Account</label>
                    <select name="to_account" class="form-select form-select-sm">
                        <option value="">All Dest Accounts</option>
                        @foreach($supportedAccounts as $k => $label)
                            <option value="{{ $k }}" {{ request('to_account') === $k ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Search Reference / Notes</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Ref #, notes..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100" id="filter-transfers-btn">
                        Filter
                    </button>
                    <a href="{{ route('admin.finance.transfers.index') }}" class="btn btn-sm btn-light border" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Transfers Table --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light" style="background:var(--bg-muted); border-bottom:1px solid var(--border-subtle);">
                    <tr>
                        <th style="font-size:0.8rem;">Date</th>
                        <th style="font-size:0.8rem;">Transfer #</th>
                        <th style="font-size:0.8rem;">From (Source)</th>
                        <th style="font-size:0.8rem; text-align:center;">Transfer Route</th>
                        <th style="font-size:0.8rem;">To (Destination)</th>
                        <th style="font-size:0.8rem; text-align:right;">Amount (৳)</th>
                        <th style="font-size:0.8rem;">Reference</th>
                        <th style="font-size:0.8rem;">Operator</th>
                        <th style="font-size:0.8rem; text-align:center;">Proof</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfers as $trf)
                    <tr>
                        <td class="font-mono small">{{ $trf->transfer_date ? $trf->transfer_date->format('Y-m-d') : '—' }}</td>
                        <td>
                            <span class="font-mono small fw-semibold text-primary">{{ $trf->transfer_number }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $supportedAccounts[$trf->from_account] ?? strtoupper($trf->from_account) }}</span>
                        </td>
                        <td class="text-center text-muted">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-primary">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $supportedAccounts[$trf->to_account] ?? strtoupper($trf->to_account) }}</span>
                        </td>
                        <td class="text-end font-mono fw-bold" style="color:var(--text-main);">
                            ৳{{ number_format($trf->amount, 2) }}
                        </td>
                        <td class="small">
                            @if($trf->reference_no)
                                <div class="font-mono text-muted">{{ $trf->reference_no }}</div>
                            @endif
                            @if($trf->notes)
                                <div class="text-truncate" style="max-width:180px;" title="{{ $trf->notes }}">{{ $trf->notes }}</div>
                            @endif
                            @if(!$trf->reference_no && !$trf->notes)
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="small">
                            {{ $trf->creator?->name ?? 'System' }}
                        </td>
                        <td class="text-center">
                            @if($trf->attachment_path)
                                <a href="{{ route('admin.finance.transfers.attachment', $trf) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="View Attachment">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                    </svg>
                                    View
                                </a>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5">
                            <div class="text-muted">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="mb-2 opacity-50">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                </svg>
                                <p class="mb-0">No internal fund transfers recorded yet.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transfers->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $transfers->links() }}
        </div>
        @endif
    </div>

</div>

{{-- New Fund Transfer Modal --}}
@if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasPermission('finance.manage'))
<div class="modal fade" id="newTransferModal" tabindex="-1" aria-labelledby="newTransferModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.finance.transfers.store') }}" enctype="multipart/form-data" class="modal-content" style="background:var(--bg-card); color:var(--text-main); border:1px solid var(--border-subtle); border-radius:12px;">
            @csrf
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fs-6 fw-bold" id="newTransferModalLabel">Record Internal Fund Transfer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Source Account (From) <span class="text-danger">*</span></label>
                        <select name="from_account" class="form-select form-select-sm" required id="transfer-from-select">
                            <option value="">Select Source Account</option>
                            @foreach($supportedAccounts as $k => $label)
                                <option value="{{ $k }}" {{ old('from_account') === $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Destination Account (To) <span class="text-danger">*</span></label>
                        <select name="to_account" class="form-select form-select-sm" required id="transfer-to-select">
                            <option value="">Select Destination Account</option>
                            @foreach($supportedAccounts as $k => $label)
                                <option value="{{ $k }}" {{ old('to_account') === $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Transfer Amount (৳) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm font-mono" placeholder="0.00" value="{{ old('amount') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Transfer Date <span class="text-danger">*</span></label>
                        <input type="date" name="transfer_date" class="form-control form-control-sm" value="{{ old('transfer_date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Reference / Slip #</label>
                        <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="e.g. Bank Deposit Slip #, Cheque #, TrxID" value="{{ old('reference_no') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes / Purpose</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="e.g. Daily cash deposit to Bank / MFS cash-out to main vault">{{ old('notes') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deposit Slip / Receipt Attachment</label>
                        <input type="file" name="attachment" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                        <div class="text-muted" style="font-size:0.75rem;">Supported formats: JPG, PNG, PDF (Max 5MB)</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary" id="submit-transfer-btn">
                    Confirm &amp; Record Transfer
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const fromSel = document.getElementById('transfer-from-select');
    const toSel = document.getElementById('transfer-to-select');

    function checkAccounts() {
        if (fromSel.value && toSel.value && fromSel.value === toSel.value) {
            alert('Source and destination accounts must be different!');
            toSel.value = '';
        }
    }

    if (fromSel && toSel) {
        fromSel.addEventListener('change', checkAccounts);
        toSel.addEventListener('change', checkAccounts);
    }
});
</script>
@endsection
