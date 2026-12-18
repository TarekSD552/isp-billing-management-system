@extends('layouts.app')

@section('title', __('navigation.rental_partners'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.rental_partners') }}</h1>
            <p class="page-desc">Manage infrastructure rental partners, fiber core sharing, and OLT port leases.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.rentals.billing.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
            </svg>
            <span>{{ __('navigation.rental_billing') }}</span>
        </a>
        <a href="{{ route('admin.rentals.partners.create') }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Add Rental Partner</span>
        </a>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Partners</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['total'] }}</div>
        <div class="stat-subtext">
            <span class="rd-badge badge-success">{{ $stats['active'] }} Active</span>
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Monthly Rental Revenue</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['monthly_revenue'], 2) }}</div>
        <div class="stat-subtext">Expected recurring monthly</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Outstanding Due</span>
            <div class="stat-icon danger">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['total_due'], 2) }}</div>
        <div class="stat-subtext">Unpaid rental invoices</div>
    </div>
</div>

<!-- Table Card -->
<div class="rd-card" style="margin-top: 1.5rem;">
    <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
        <h2 class="rd-card-title">Partners Directory</h2>
        <form method="GET" action="{{ route('admin.rentals.partners.index') }}" style="display: flex; gap: 0.5rem;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search partner, company, phone..." class="rd-form-input" style="width: 250px; padding: 0.45rem 0.75rem;">
            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm">Search</button>
            @if(request('search'))
                <a href="{{ route('admin.rentals.partners.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">Clear</a>
            @endif
        </form>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        <div class="rd-table-responsive">
            <table class="rd-table">
                <thead>
                    <tr>
                        <th>Partner</th>
                        <th>Service Type</th>
                        <th>Cores / Ports</th>
                        <th>Monthly Fee</th>
                        <th>Cycle</th>
                        <th>Status</th>
                        <th>Total Due</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($partners as $partner)
                    <tr>
                        <td>
                            <div style="font-weight: 600; color: var(--text-main);">{{ $partner->name }}</div>
                            @if($partner->company_name)
                                <div style="font-size: 0.78rem; color: var(--text-dim);">{{ $partner->company_name }}</div>
                            @endif
                            <div style="font-size: 0.78rem; color: var(--text-muted);">{{ $partner->phone }}</div>
                        </td>
                        <td>
                            <span class="rd-badge badge-neutral" style="text-transform: capitalize;">
                                {{ str_replace('_', ' ', $partner->service_type) }}
                            </span>
                        </td>
                        <td>
                            <span style="font-weight: 600; color: var(--text-main);">{{ $partner->cores_or_ports }}</span>
                        </td>
                        <td>
                            <span style="font-weight: 700; color: var(--primary);">{{ currency_symbol() }} {{ number_format($partner->monthly_charge, 2) }}</span>
                        </td>
                        <td>
                            <span style="text-transform: capitalize; font-size: 0.82rem;">{{ $partner->billing_cycle }}</span>
                        </td>
                        <td>
                            @if($partner->status === 'active')
                                <span class="rd-badge badge-success">Active</span>
                            @elseif($partner->status === 'suspended')
                                <span class="rd-badge badge-danger">Suspended</span>
                            @else
                                <span class="rd-badge badge-neutral">Inactive</span>
                            @endif
                        </td>
                        <td>
                            @php $due = $partner->totalDue(); @endphp
                            @if($due > 0)
                                <span style="font-weight: 700; color: var(--danger);">{{ currency_symbol() }} {{ number_format($due, 2) }}</span>
                            @else
                                <span class="rd-badge badge-success">Clear</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 0.35rem;">
                                <a href="{{ route('admin.rentals.partners.edit', $partner) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Edit">
                                    Edit
                                </a>
                                <form action="{{ route('admin.rentals.partners.destroy', $partner) }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this partner?');" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="color: var(--danger); border-color: rgba(239, 68, 68, 0.3);">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
                            <div style="font-size: 1.1rem; margin-bottom: 0.5rem;">No rental partners registered yet.</div>
                            <p style="font-size: 0.85rem; color: var(--text-dim);">Register partner ISPs or sub-operators renting fiber cores and OLT PON ports.</p>
                            <a href="{{ route('admin.rentals.partners.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="margin-top: 0.75rem;">
                                + Add First Partner
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($partners->hasPages())
        <div style="padding: 1rem;">
            {{ $partners->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
