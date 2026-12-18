@extends('layouts.app')

@section('title', __('navigation.sub_manager_list'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.sub_manager_list') }}</h1>
            <p class="page-desc">Field coordinators, assistant supervisors, and sub-area operational staff.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.managers.index') }}" class="rd-btn rd-btn-outline">
            &larr; Managers List
        </a>
        <a href="{{ route('admin.staff.create') }}" class="rd-btn rd-btn-primary">
            + Add Staff / Sub-Manager
        </a>
    </div>
</div>

<div class="rd-card" style="margin-top: 1.5rem;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">Sub-Manager & Field Staff Directory</h2>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        <div class="rd-table-responsive">
            <table class="rd-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email & Phone</th>
                        <th>Assigned Roles</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subManagers as $staff)
                    <tr>
                        <td>
                            <div style="font-weight: 700; color: var(--text-main);">{{ $staff->name }}</div>
                            <span class="rd-badge badge-neutral" style="font-size: 0.75rem;">Staff ID: #{{ $staff->id }}</span>
                        </td>
                        <td>
                            <div style="font-size: 0.85rem; color: var(--text-main);">{{ $staff->email }}</div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);">{{ $staff->phone }}</div>
                        </td>
                        <td>
                            @forelse($staff->roles as $role)
                                <span class="rd-badge badge-info" style="margin-right: 0.25rem;">{{ $role->name }}</span>
                            @empty
                                <span class="rd-badge badge-neutral">Standard Staff</span>
                            @endforelse
                        </td>
                        <td>
                            @if($staff->status === 'active')
                                <span class="rd-badge badge-success">Active</span>
                            @else
                                <span class="rd-badge badge-danger">Disabled</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-size: 0.82rem;">{{ $staff->created_at->format('M d, Y') }}</span>
                        </td>
                        <td style="text-align: right;">
                            <a href="{{ route('admin.staff.edit', $staff) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                                Edit Staff
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
                            No sub-managers or field staff registered yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($subManagers->hasPages())
        <div style="padding: 1rem;">
            {{ $subManagers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
