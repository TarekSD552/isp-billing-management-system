@extends('layouts.app')

@section('title', __('navigation.btrc_customer_export'))

@section('content')
<div class="fin-page-container">

    {{-- Page Header --}}
    <div class="fin-page-header">
        <div class="fin-header-left">
            <div class="fin-header-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-.778.099-1.533.284-2.253" />
                </svg>
            </div>
            <div>
                <h1 class="page-title" style="margin-bottom:0;">{{ __('navigation.btrc_customer_export') }}</h1>
                <p class="page-subtitle" style="margin-bottom:0;">Official Bangladesh Telecommunication Regulatory Commission (BTRC) compliance export</p>
            </div>
        </div>
        <div class="fin-header-actions">
            <a href="{{ route('admin.reports.btrc-export.download', request()->query()) }}" class="rd-btn rd-btn-primary" id="download-btrc-csv-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Download Official BTRC CSV</span>
            </a>
        </div>
    </div>

    {{-- Compliance Notice --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-left:4px solid var(--primary); border-radius:12px;">
        <div class="card-body p-3 d-flex align-items-center gap-3">
            <div style="width:36px; height:36px; border-radius:8px; background:rgba(99,102,241,0.12); color:var(--primary); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            <div style="font-size:0.86rem; color:var(--text-main); line-height:1.45;">
                <strong style="color:var(--text-main);">BTRC Regulatory Standards:</strong> All fields are sourced directly from verified customer records in accordance with national ISP licensing requirements. Missing data points (such as NID or static IP when unassigned) are transparently represented as <code style="padding:2px 6px; border-radius:4px; font-size:0.8rem; background:var(--bg-surface-elevated, rgba(255,255,255,0.06)); border:1px solid var(--border-subtle);">N/A</code> or <code style="padding:2px 6px; border-radius:4px; font-size:0.8rem; background:var(--bg-surface-elevated, rgba(255,255,255,0.06)); border:1px solid var(--border-subtle);">Dynamic</code> without artificial data fabrication.
            </div>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card mb-4" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.reports.btrc-export') }}" class="row g-2 align-items-end">
                <div class="col-md-6 col-12">
                    <label class="form-label small text-muted mb-1">Search Customer, NID, PPPoE User, Mobile</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by name, customer code, mobile, NID, or PPPoE login..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <label class="form-label small text-muted mb-1">Subscription Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 col-12 d-flex gap-2">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm flex-grow-1" id="filter-btrc-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter Table</span>
                    </button>
                    <a href="{{ route('admin.reports.btrc-export') }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Reset">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- BTRC Table Preview --}}
    <div class="card" style="background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:12px;">
        <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
            <h5 class="card-title mb-0" style="font-size:1.05rem; font-weight:600; color:var(--text-main);">
                BTRC Customer Compliance Directory
                <span class="badge bg-secondary ms-2">{{ $customers->total() }} Customers</span>
            </h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:110px;">Client ID</th>
                        <th style="min-width:180px;">Customer Name</th>
                        <th style="min-width:120px;">PPPoE / Login</th>
                        <th style="min-width:110px;">Assigned IP</th>
                        <th style="min-width:130px;">NID / Passport</th>
                        <th style="min-width:120px;">Mobile</th>
                        <th style="min-width:120px;">District / Area</th>
                        <th style="min-width:110px;">Bandwidth</th>
                        <th style="min-width:110px;" class="text-end">Monthly Bill</th>
                        <th style="min-width:100px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $c)
                    <tr>
                        <td class="font-mono fw-semibold text-primary">{{ $c->customer_code ?: 'N/A' }}</td>
                        <td>
                            <div class="fw-semibold text-main">{{ $c->full_name }}</div>
                            <div class="text-muted" style="font-size:0.75rem;">{{ Str::limit($c->installation_address ?: $c->address, 32) ?: 'N/A' }}</div>
                        </td>
                        <td class="font-mono text-muted">{{ $c->pppoe_username ?: 'N/A' }}</td>
                        <td class="font-mono text-muted">{{ $c->ip_address ?: 'Dynamic' }}</td>
                        <td class="font-mono">
                            @if($c->nid_number)
                                {{ $c->nid_number }}
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </td>
                        <td class="font-mono">{{ $c->phone ?: 'N/A' }}</td>
                        <td>{{ $c->area?->name ?? 'N/A' }}</td>
                        <td>
                            @if($c->package && $c->package->speed_mbps)
                                <span class="badge bg-light text-dark border">{{ $c->package->speed_mbps }} Mbps</span>
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </td>
                        <td class="text-end font-mono fw-bold">
                            ৳{{ number_format($c->effective_monthly_bill, 2) }}
                        </td>
                        <td>
                            @if($c->status === 'active')
                                <span class="badge" style="background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">Active</span>
                            @elseif($c->status === 'suspended')
                                <span class="badge" style="background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">Suspended</span>
                            @elseif($c->status === 'expired')
                                <span class="badge" style="background:rgba(245,158,11,0.15); color:#f59e0b; border:1px solid rgba(245,158,11,0.3);">Expired</span>
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($c->status) }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="text-muted mb-2" style="opacity:0.4;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <div>No customer records match the criteria.</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($customers->hasPages())
        <div class="card-footer bg-transparent py-3">
            {{ $customers->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
