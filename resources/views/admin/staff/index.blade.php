@extends('layouts.app')

@section('title', __('settings.staff_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">{{ __('settings.staff_management') }}</h1>
            <p class="rd-page-subtitle">{{ __('settings.staff_subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.roles.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
            </svg>
            <span>{{ __('settings.roles_permissions_matrix') }}</span>
        </a>
        <a href="{{ route('admin.staff.create') }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('settings.add_staff_user') }}</span>
        </a>
    </div>
</div>

<div class="rd-card">
    <div class="rd-table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('settings.staff_name_email') }}</th>
                    <th>{{ __('settings.phone') }}</th>
                    <th>{{ __('settings.user_type') }}</th>
                    <th>{{ __('settings.access_permissions') }}</th>
                    <th>{{ __('settings.last_active') }}</th>
                    <th>{{ __('settings.status') }}</th>
                    <th style="text-align: right;">{{ __('settings.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($staffMembers as $staff)
                <tr>
                    <td>
                        <div style="font-weight: 700; color: var(--text-main);">
                            {{ $staff->name }}
                            @if($staff->id === auth()->id())
                                <span class="rd-badge badge-neutral" style="font-size: 0.68rem; margin-left: 0.25rem;">{{ __('settings.you') }}</span>
                            @endif
                        </div>
                        <div style="font-size: 0.78rem; color: var(--text-dim);">
                            {{ $staff->email }}
                        </div>
                    </td>
                    <td style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--text-muted);">
                        {{ $staff->phone ?: __('settings.none') }}
                    </td>
                    <td>
                        @if($staff->user_type === 'super_admin')
                            <span class="rd-badge badge-primary" style="font-weight: 600;">{{ __('settings.super_admin') }}</span>
                        @elseif($staff->user_type === 'admin')
                            <span class="rd-badge badge-info" style="font-weight: 600;">{{ __('settings.admin') }}</span>
                        @else
                            <span class="rd-badge badge-neutral" style="font-weight: 500;">{{ __('settings.staff') }}</span>
                        @endif
                    </td>
                    <td>
                        @if($staff->user_type === 'super_admin')
                            <span class="rd-badge badge-success" style="font-size: 0.78rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                                {{ __('settings.full_system_access') }}
                            </span>
                        @elseif($staff->user_type === 'admin')
                            <a href="{{ $adminRole ? route('admin.roles.edit', $adminRole) : route('admin.roles.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.76rem; padding: 0.28rem 0.65rem; color: var(--primary); border-color: var(--primary); display: inline-flex; align-items: center; gap: 0.35rem;" title="Configure permissions for Admin role">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                {{ __('settings.manage_permissions') }}
                            </a>
                        @else
                            <span class="rd-badge badge-neutral" style="font-size: 0.78rem; font-weight: 500; display: inline-flex; align-items: center; gap: 0.35rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                {{ __('settings.view_only') }}
                            </span>
                        @endif
                    </td>
                    <td style="font-family: var(--font-mono); font-size: 0.78rem; color: var(--text-dim);">
                        {{ $staff->last_login_at ? $staff->last_login_at->diffForHumans() : __('settings.never') }}
                    </td>
                    <td>
                        @if($staff->status === 'active')
                            <span class="rd-badge badge-success"><span class="pulse-dot"></span>{{ __('settings.active') }}</span>
                        @else
                            <span class="rd-badge badge-danger">{{ __('settings.suspended') }}</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 0.35rem; align-items: center;">
                            @if($staff->isSuperAdmin() && !auth()->user()->isSuperAdmin())
                                <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">{{ __('settings.protected') }}</span>
                            @else
                                <a href="{{ route('admin.staff.edit', $staff) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="{{ __('settings.edit') }}">
                                    {{ __('settings.edit') }}
                                </a>
                                @if($staff->id !== auth()->id())
                                <form action="{{ route('admin.staff.destroy', $staff) }}" method="POST" onsubmit="return confirm('{{ __('settings.confirm_delete_staff', ['name' => $staff->name]) }}');" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm" title="{{ __('settings.delete') }}">
                                        {{ __('settings.delete') }}
                                    </button>
                                </form>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--text-dim); padding: 2rem;">
                        {{ __('settings.no_staff_found') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($staffMembers->hasPages())
    <div class="rd-card-footer">
        {{ $staffMembers->links() }}
    </div>
    @endif
</div>
@endsection
