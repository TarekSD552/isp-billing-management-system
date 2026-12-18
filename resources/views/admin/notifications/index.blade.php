@extends('layouts.app')

@section('title', 'Staff Notification Center')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">Operations Notification Center</h1>
            <p class="rd-page-subtitle">Real-time alerts for customer payments, support tickets, plan upgrades, and network dispatch</p>
        </div>
    </div>

    @if($unreadCount > 0)
    <div class="rd-header-actions">
        <form action="{{ route('admin.notifications.read-all') }}" method="POST" style="margin: 0;">
            @csrf
            <button type="submit" class="rd-btn rd-btn-outline">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
                <span>Mark All as Read ({{ $unreadCount }})</span>
            </button>
        </form>
    </div>
    @endif
</div>

<div class="rd-card" style="margin-bottom: 1.5rem;">
    <div class="rd-card-body" style="padding: 1rem 1.5rem; display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
        <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Filter:</span>
        <a href="{{ route('admin.notifications.index') }}" class="rd-btn rd-btn-sm {{ !request('filter') ? 'rd-btn-primary' : 'rd-btn-outline' }}">
            All Notifications
        </a>
        <a href="{{ route('admin.notifications.index', ['filter' => 'unread']) }}" class="rd-btn rd-btn-sm {{ request('filter') === 'unread' ? 'rd-btn-primary' : 'rd-btn-outline' }}">
            Unread Only ({{ $unreadCount }})
        </a>
    </div>
</div>

<div class="rd-card">
    <div class="rd-card-body" style="padding: 0;">
        @if($notifications->isEmpty())
            <div style="text-align: center; padding: 4rem 1.5rem; color: var(--text-muted);">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--bg-hover); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem auto;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.35rem 0;">No Notifications</h3>
                <p style="margin: 0; font-size: 0.85rem;">You have caught up with all operational alerts.</p>
            </div>
        @else
            <div style="display: flex; flex-direction: column;">
                @foreach($notifications as $notif)
                <div style="display: flex; justify-content: space-between; align-items: flex-start; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-subtle); background: {{ $notif->is_read ? 'transparent' : 'rgba(56, 189, 248, 0.04)' }}; gap: 1rem;">
                    <div style="display: flex; gap: 1rem; align-items: flex-start;">
                        <div style="width: 38px; height: 38px; border-radius: 50%; background: {{ $notif->is_read ? 'var(--bg-hover)' : 'rgba(14, 165, 233, 0.15)' }}; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: {{ $notif->is_read ? 'var(--text-muted)' : 'var(--cyan-fiber)' }};">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                        </div>

                        <div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                <span style="font-weight: 700; color: var(--text-main); font-size: 0.95rem;">{{ $notif->title }}</span>
                                <span class="rd-badge badge-secondary" style="font-size: 0.65rem;">{{ strtoupper($notif->type) }}</span>
                                @if(! $notif->is_read)
                                    <span class="rd-badge badge-primary" style="font-size: 0.65rem; padding: 0.1rem 0.4rem;">New</span>
                                @endif
                            </div>
                            <p style="margin: 0 0 0.35rem 0; font-size: 0.85rem; color: var(--text-muted);">{{ $notif->message }}</p>
                            <span style="font-size: 0.75rem; color: var(--text-muted); font-family: var(--font-mono);">{{ $notif->created_at->format('d M, Y h:i A') }} ({{ $notif->created_at->diffForHumans() }})</span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                        @if(! $notif->is_read)
                        <form action="{{ route('admin.notifications.read', $notif) }}" method="POST">
                            @csrf
                            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                                Mark Read
                            </button>
                        </form>
                        @endif

                        @if($notif->action_url)
                        <a href="{{ $notif->action_url }}" class="rd-btn rd-btn-primary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                            View Action
                        </a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            <div style="padding: 1.25rem;">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
