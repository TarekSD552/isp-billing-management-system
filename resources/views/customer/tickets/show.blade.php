@extends('layouts.customer')

@section('title', __('portal.ticket_number') . ' ' . $ticket->ticket_number)

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <h1 style="font-size: 1.6rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main);">
                {{ $ticket->ticket_number }}
            </h1>
            @if($ticket->status === 'resolved')
                <span class="rd-badge badge-success">{{ __('portal.resolved') }}</span>
            @elseif($ticket->status === 'closed')
                <span class="rd-badge badge-neutral">{{ __('portal.closed') }}</span>
            @elseif($ticket->status === 'in_progress' || $ticket->status === 'processing')
                <span class="rd-badge badge-warning">
                    <span class="pulse-dot"></span> {{ __('portal.in_progress') }}
                </span>
            @else
                <span class="rd-badge badge-info">{{ __('portal.open') }}</span>
            @endif

            <span class="rd-badge badge-neutral">{{ $ticket->category?->name ?? 'General' }}</span>
        </div>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 0.25rem;">{{ $ticket->subject }}</p>
    </div>

    <div>
        <a href="{{ route('customer.tickets.index') }}" class="rd-btn rd-btn-outline">
            &larr; {{ __('portal.back_to_tickets') }}
        </a>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
    <!-- Conversation Thread -->
    <div>
        <!-- Original Issue -->
        <div class="rd-card mb-4">
            <div class="rd-card-header">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--cyan-fiber); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem;">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <div>
                        <strong style="color: var(--text-main);">{{ __('portal.you_subscriber') }}</strong>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">{{ __('portal.original_complaint') }}</div>
                    </div>
                </div>
                <span style="font-size: 0.78rem; color: var(--text-dim);">{{ $ticket->created_at->format('M d, Y H:i') }}</span>
            </div>
            <div class="rd-card-body">
                <p style="color: var(--text-main); font-size: 0.95rem; line-height: 1.6; white-space: pre-wrap;">{{ $ticket->description }}</p>
            </div>
        </div>

        <!-- Resolution Notice if Resolved -->
        @if($ticket->status === 'resolved' && $ticket->resolution_notes)
        <div class="rd-card mb-4" style="background: rgba(16, 185, 129, 0.08); border-color: rgba(16, 185, 129, 0.3);">
            <div class="rd-card-header">
                <h3 class="rd-card-title" style="color: var(--success);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ __('portal.ticket_resolved') }}
                </h3>
            </div>
            <div class="rd-card-body">
                <p style="color: var(--text-main); font-size: 0.92rem; line-height: 1.5;">{{ $ticket->resolution_notes }}</p>
                <div style="margin-top: 0.5rem; font-size: 0.78rem; color: var(--text-dim);">
                    {{ __('portal.resolved_notice', ['date' => $ticket->resolved_at ? $ticket->resolved_at->format('M d, Y H:i') : '']) }}
                </div>
            </div>
        </div>
        @endif

        <!-- Replies List (Strictly Customer & Public Staff Replies only) -->
        @foreach($ticket->replies as $reply)
        <div class="rd-card mb-4">
            <div class="rd-card-header">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 30px; height: 30px; border-radius: 50%; background: {{ $reply->user->id === auth()->id() ? 'var(--cyan-fiber)' : 'var(--primary)' }}; color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.75rem;">
                        {{ substr($reply->user->name, 0, 1) }}
                    </div>
                    <div>
                        <strong style="color: var(--text-main); font-size: 0.92rem;">
                            {{ $reply->user->id === auth()->id() ? __('portal.you') : $reply->user->name }}
                        </strong>
                        <span class="rd-badge {{ $reply->user->id === auth()->id() ? 'badge-neutral' : 'badge-info' }}" style="margin-left: 0.4rem; font-size: 0.68rem;">
                            {{ $reply->user->id === auth()->id() ? __('portal.subscriber') : __('portal.technical_support') }}
                        </span>
                    </div>
                </div>
                <span style="font-size: 0.78rem; color: var(--text-dim);">{{ $reply->created_at->format('M d, H:i') }}</span>
            </div>
            <div class="rd-card-body">
                <p style="color: var(--text-main); font-size: 0.92rem; line-height: 1.5; white-space: pre-wrap;">{{ $reply->message }}</p>

                @if($reply->attachment_path)
                <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle);">
                    <a href="{{ route('customer.tickets.attachment', $reply) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                        </svg>
                        <span>{{ __('portal.download_attachment', ['filename' => $reply->attachment_name ?: 'Attachment']) }}</span>
                    </a>
                </div>
                @endif
            </div>
        </div>
        @endforeach

        <!-- Customer Reply Box -->
        <div class="rd-card">
            <div class="rd-card-header">
                <h3 class="rd-card-title">{{ __('portal.send_reply_box') }}</h3>
            </div>
            <form action="{{ route('customer.tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="rd-card-body">
                    <div style="margin-bottom: 1rem;">
                        <textarea name="message" class="rd-textarea" rows="3" placeholder="{{ __('portal.reply_placeholder') }}" required></textarea>
                    </div>

                    <div>
                        <label class="rd-label" style="font-size: 0.8rem;">{{ __('portal.attach_file') }}</label>
                        <input type="file" name="attachment" class="rd-input" style="font-size: 0.82rem;" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt">
                    </div>
                </div>
                <div class="rd-card-footer" style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="rd-btn rd-btn-primary">{{ __('portal.send_reply') }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ticket Sidebar / Status Card -->
    <div>
        <div class="rd-card">
            <div class="rd-card-header">
                <h3 class="rd-card-title">{{ __('portal.ticket_information') }}</h3>
            </div>
            <div class="rd-card-body" style="font-size: 0.88rem;">
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">{{ __('portal.status') }}:</span>
                        @if($ticket->status === 'resolved')
                            <span class="rd-badge badge-success">{{ __('portal.resolved') }}</span>
                        @elseif($ticket->status === 'closed')
                            <span class="rd-badge badge-neutral">{{ __('portal.closed') }}</span>
                        @elseif($ticket->status === 'in_progress')
                            <span class="rd-badge badge-warning">{{ __('portal.in_progress') }}</span>
                        @else
                            <span class="rd-badge badge-info">{{ __('portal.open') }}</span>
                        @endif
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">{{ __('portal.priority') }}:</span>
                        <span>{{ ucfirst($ticket->priority) }}</span>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">{{ __('portal.assigned_tech') }}</span>
                        <strong style="color: var(--text-main);">{{ $ticket->technician?->name ?? __('portal.helpdesk_pool') }}</strong>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">{{ __('portal.opened_date') }}</span>
                        <span>{{ $ticket->created_at->format('M d, Y H:i') }}</span>
                    </div>

                    <div style="display: flex; justify-content: space-between;">
                        <span class="text-dim">{{ __('portal.last_updated') }}</span>
                        <span>{{ $ticket->updated_at->diffForHumans() }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
