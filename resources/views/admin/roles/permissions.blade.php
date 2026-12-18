@extends('layouts.app')

@section('title', __('navigation.admin') . ' - ' . __('navigation.permissions'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.admin') }} — {{ __('navigation.permissions') }} Matrix</h1>
            <p class="page-desc">Comprehensive system permissions index across all security roles in the organization.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.roles.index') }}" class="rd-btn rd-btn-secondary">
            <span>Roles Overview</span>
        </a>
        <a href="{{ route('admin.roles.create') }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('navigation.add_role') }}</span>
        </a>
    </div>
</div>

<div class="rd-card">
    <div class="rd-table-responsive">
        <table class="rd-table" style="vertical-align: middle;">
            <thead>
                <tr>
                    <th style="min-width: 320px; padding: 1rem 1.25rem;">Permission Scope &amp; Capability</th>
                    @foreach($roles as $role)
                        <th style="text-align: center; min-width: 140px; padding: 1rem 0.75rem;">
                            <a href="{{ route('admin.roles.edit', $role) }}" style="color: inherit; text-decoration: none; display: inline-flex; flex-direction: column; align-items: center; gap: 0.25rem;">
                                <div style="font-weight: 700; font-size: 0.92rem; color: var(--text-heading);">{{ $role->name }}</div>
                                <span class="rd-badge badge-neutral" style="font-size: 0.68rem; padding: 0.15rem 0.45rem;">Configure</span>
                            </a>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($allPermissions as $group => $perms)
                <tr style="background: var(--bg-surface-secondary, rgba(0,0,0,0.03)); border-top: 2px solid var(--border-subtle); border-bottom: 1px solid var(--border-subtle);">
                    <td colspan="{{ count($roles) + 1 }}" style="font-weight: 700; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-heading); padding: 0.75rem 1.25rem;">
                        {{ $group }}
                        <span class="rd-badge badge-neutral" style="font-size: 0.68rem; margin-left: 0.4rem; font-weight: normal;">{{ count($perms) }} permissions</span>
                    </td>
                </tr>
                @foreach($perms as $perm)
                <tr>
                    <td style="padding: 0.85rem 1.25rem;">
                        <div style="font-weight: 600; color: var(--text-heading); font-size: 0.88rem;">{{ $perm->name }}</div>
                        @if($perm->description)
                            <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem; line-height: 1.35;">{{ $perm->description }}</div>
                        @endif
                        <code style="font-size: 0.7rem; color: var(--text-dim); display: inline-block; margin-top: 0.2rem;">{{ $perm->slug }}</code>
                    </td>
                    @foreach($roles as $role)
                    <td style="text-align: center; padding: 0.85rem 0.75rem;">
                        @if($role->slug === 'super-admin')
                            <span class="rd-badge badge-success" style="font-size: 0.74rem; font-weight: 600; padding: 0.2rem 0.55rem;">Full Access</span>
                        @elseif($role->slug === 'staff')
                            @if($role->permissions->contains('id', $perm->id) || $role->hasPermission($perm->slug))
                                <span class="rd-badge badge-info" style="font-size: 0.74rem; font-weight: 500; padding: 0.2rem 0.55rem;">View Only</span>
                            @else
                                <span style="color: var(--text-dim); font-size: 0.95rem;">&mdash;</span>
                            @endif
                        @else
                            @if($role->permissions->contains('id', $perm->id) || $role->hasPermission($perm->slug))
                                <span style="color: var(--success); font-weight: 700; font-size: 1.15rem; line-height: 1;" title="Granted">&#10003;</span>
                            @else
                                <span style="color: var(--text-dim); font-size: 0.95rem;">&mdash;</span>
                            @endif
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
