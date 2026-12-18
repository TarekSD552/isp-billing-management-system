@extends('layouts.customer')

@section('title', __('portal.notifications'))

@section('content')
<div class="page-header" style="margin-bottom: 2rem;">
    <div>
        <h1 class="page-title">{{ __('portal.notification_center') }}</h1>
        <p class="page-desc">{{ __('portal.notification_center_desc') }}</p>
    </div>

    @if($unreadCount > 0)
    <form action="{{ route('customer.notifications.read-all') }}" method="POST">
        @csrf
        <button type="submit" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5" />
            </svg>
            {{ __('portal.mark_all_read') }}
        </button>
    </form>
    @endif
</div>

<div class="rd-card">
    <div class="rd-card-body" style="padding: 0;">
        @if($notifications->isEmpty())
            <div style="text-align: center; padding: 3.5rem 1.5rem; color: var(--text-muted);">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--bg-hover); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem auto;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.35rem 0;">{{ __('portal.no_notifications') }}</h3>
                <p style="margin: 0; font-size: 0.85rem;">{{ __('portal.all_notifications_caught_up') }}</p>
            </div>
        @else
            <div style="display: flex; flex-direction: column;">
                @foreach($notifications as $notif)
                <div style="display: flex; justify-content: space-between; align-items: flex-start; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-subtle); background: {{ $notif->is_read ? 'transparent' : 'rgba(56, 189, 248, 0.04)' }}; gap: 1rem;">
                    <div style="display: flex; gap: 1rem; align-items: flex-start;">
                        <div style="width: 36px; height: 36px; border-radius: 50%; background: {{ $notif->is_read ? 'var(--bg-hover)' : 'rgba(14, 165, 233, 0.15)' }}; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: {{ $notif->is_read ? 'var(--text-muted)' : 'var(--cyan-fiber)' }};">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                        </div>

                        <div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                <span style="font-weight: 700; color: var(--text-main); font-size: 0.95rem;">{{ $notif->title }}</span>
                                @if(! $notif->is_read)
                                    <span class="rd-badge badge-primary" style="font-size: 0.65rem; padding: 0.1rem 0.4rem;">{{ __('portal.new') }}</span>
                                @endif
                            </div>
                            <p style="margin: 0 0 0.35rem 0; font-size: 0.85rem; color: var(--text-muted);">{{ $notif->message }}</p>
                            <span style="font-size: 0.75rem; color: var(--text-muted); font-family: var(--font-mono);">{{ $notif->created_at->format('d M, Y h:i A') }} ({{ $notif->created_at->diffForHumans() }})</span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                        @if(! $notif->is_read)
                        <form action="{{ route('customer.notifications.read', $notif) }}" method="POST">
                            @csrf
                            <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">
                                {{ __('portal.mark_read') }}
                            </button>
                        </form>
                        @endif

                        @if($notif->action_url)
                        <a href="{{ $notif->action_url }}" class="rd-btn rd-btn-primary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.75rem;">
                            {{ __('portal.view') }}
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
