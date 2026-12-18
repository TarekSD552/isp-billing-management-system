@extends('layouts.app')

@section('title', __('navigation.admin') . ' - ' . __('navigation.marketing_users'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(217, 119, 6, 0.35)); border-color: rgba(245, 158, 11, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #f59e0b;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.admin') }} — {{ __('navigation.marketing_users') }}</h1>
            <p class="page-desc">Marketing executives, territory sales representatives, and lead acquisition field agents.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.users.create') }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Add Marketing User</span>
        </a>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Marketing Personnel</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['total_marketers'] }}</div>
        <div class="stat-subtext">Registered field sales agents</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Active Field Marketers</span>
            <div class="stat-icon emerald">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $stats['active_marketers'] }}</div>
        <div class="stat-subtext">Active territory accounts</div>
    </div>
</div>

<!-- Table Card -->
<div class="rd-card" style="margin-top: 1.5rem;">
    <div class="rd-table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Marketing Rep</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($marketingUsers as $user)
                <tr>
                    <td>
                        <div style="font-weight: 600; color: var(--text-heading);">{{ $user->name }}</div>
                    </td>
                    <td><code>{{ $user->username }}</code></td>
                    <td>
                        <span class="rd-badge badge-warning">{{ $user->role?->name ?? 'Marketing' }}</span>
                    </td>
                    <td>{{ $user->email ?? '—' }}</td>
                    <td>{{ $user->phone ?? '—' }}</td>
                    <td>
                        @if($user->status === 'active' || $user->status === 1)
                            <span class="rd-badge badge-success">Active</span>
                        @else
                            <span class="rd-badge badge-danger">Inactive</span>
                        @endif
                    </td>
                    <td>{{ $user->created_at ? $user->created_at->format('d M, Y') : '—' }}</td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.staff.edit', $user) }}" class="rd-btn rd-btn-xs rd-btn-secondary">
                            Edit
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                        No marketing personnel designated yet. Users with roles containing "marketing", "sales", or permissions will display here.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1rem;">
        {{ $marketingUsers->links() }}
    </div>
</div>
@endsection
