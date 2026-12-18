@extends('layouts.app')

@section('title', __('navigation.manager_list'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.manager_list') }}</h1>
            <p class="page-desc">Zone managers, branch heads, wallet balance, and operational staff hierarchy.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.managers.balance') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182" />
            </svg>
            <span>{{ __('navigation.manager_balance') }}</span>
        </a>
        <a href="{{ route('admin.managers.create') }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('navigation.add_manager') }}</span>
        </a>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Managers</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['total_managers'] }}</div>
        <div class="stat-subtext">
            <span class="rd-badge badge-success">{{ $stats['active_managers'] }} Active</span>
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Allocated Balance</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ currency_symbol() }} {{ number_format($stats['total_allocated_balance'], 2) }}</div>
        <div class="stat-subtext">Across manager recharge wallets</div>
    </div>
</div>

<!-- Table Card -->
<div class="rd-card" style="margin-top: 1.5rem;">
    <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
        <h2 class="rd-card-title">Managers Directory</h2>
        <form method="GET" action="{{ route('admin.managers.index') }}" style="display: flex; gap: 0.5rem;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, phone..." class="rd-form-input" style="width: 250px; padding: 0.45rem 0.75rem;">
            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm">Search</button>
            @if(request('search'))
                <a href="{{ route('admin.managers.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">Clear</a>
            @endif
        </form>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        <div class="rd-table-responsive">
            <table class="rd-table">
                <thead>
                    <tr>
                        <th>Manager Name</th>
                        <th>Email & Phone</th>
                        <th>Role / Type</th>
                        <th>Wallet Balance</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($managers as $manager)
                    <tr>
                        <td>
                            <div style="font-weight: 700; color: var(--text-main);">{{ $manager->name }}</div>
                            <span class="rd-badge badge-neutral" style="font-size: 0.75rem;">ID: #{{ $manager->id }}</span>
                        </td>
                        <td>
                            <div style="color: var(--text-main); font-size: 0.85rem;">{{ $manager->email }}</div>
                            <div style="color: var(--text-muted); font-size: 0.8rem;">{{ $manager->phone }}</div>
                        </td>
                        <td>
                            <span class="rd-badge badge-info" style="text-transform: capitalize;">
                                {{ str_replace('_', ' ', $manager->user_type) }}
                            </span>
                        </td>
                        <td>
                            @php $bal = $balances[$manager->id]->current_balance ?? 0.00; @endphp
                            <span style="font-weight: 700; color: var(--success); font-size: 0.95rem;">
                                {{ currency_symbol() }} {{ number_format($bal, 2) }}
                            </span>
                        </td>
                        <td>
                            @if($manager->status === 'active')
                                <span class="rd-badge badge-success">Active</span>
                            @else
                                <span class="rd-badge badge-danger">Disabled</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-size: 0.82rem;">{{ $manager->created_at->format('M d, Y') }}</span>
                        </td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 0.35rem;">
                                <a href="{{ route('admin.staff.edit', $manager) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                                    Edit
                                </a>
                                <a href="{{ route('admin.managers.balance', ['manager_id' => $manager->id]) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                                    Wallet
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
                            <div style="font-size: 1.1rem; margin-bottom: 0.5rem;">No managers found.</div>
                            <a href="{{ route('admin.managers.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                                + Add Manager
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($managers->hasPages())
        <div style="padding: 1rem;">
            {{ $managers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
