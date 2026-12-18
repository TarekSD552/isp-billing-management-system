@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">RBAC Roles & Permissions Matrix</h1>
            <p class="rd-page-subtitle">Define functional privileges, operational scopes, and access restrictions</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.staff.index') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back to Staff</span>
        </a>
    </div>
</div>

<div class="rd-card">
    <div class="rd-table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Role Title</th>
                    <th>Slug Identifier</th>
                    <th>Role Description</th>
                    <th>Assigned Operators</th>
                    <th>Permissions Granted</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($roles as $role)
                <tr>
                    <td style="font-weight: 700; color: var(--text-main); font-size: 0.95rem;">
                        {{ $role->name }}
                    </td>
                    <td style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--primary-light);">
                        {{ $role->slug }}
                    </td>
                    <td style="font-size: 0.82rem; color: var(--text-muted); max-width: 320px;">
                        {{ $role->description }}
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-family: var(--font-mono);">
                            {{ $role->users_count }} users
                        </span>
                    </td>
                    <td>
                        @if($role->slug === 'super-admin')
                            <span class="rd-badge badge-success" style="font-family: var(--font-mono); font-size: 0.75rem;">
                                Full System Access
                            </span>
                        @elseif($role->slug === 'staff')
                            <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-size: 0.75rem;">
                                View Only (Fixed)
                            </span>
                        @else
                            <span class="rd-badge badge-info" style="font-family: var(--font-mono); font-size: 0.75rem;">
                                {{ $role->permissions_count }} privileges
                            </span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($role->slug === 'super-admin')
                            <span class="rd-badge badge-primary" style="font-size: 0.75rem; font-weight: 600;">Full System Access</span>
                        @elseif($role->slug === 'staff')
                            <span class="rd-badge badge-neutral" style="font-size: 0.75rem; font-weight: 500;">View Only</span>
                        @else
                            <a href="{{ route('admin.roles.edit', $role) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.76rem; padding: 0.35rem 0.8rem;">
                                Configure Permissions
                            </a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
