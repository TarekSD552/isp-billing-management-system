@extends('layouts.customer')

@section('title', __('portal.support_tickets'))

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">{{ __('portal.support_tickets') }}</h1>
        <p style="color: var(--text-muted); font-size: 0.88rem;">{{ __('portal.ticket_help_desc') }}</p>
    </div>
    <div>
        <a href="{{ route('customer.tickets.create') }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('portal.open_new_ticket') }}</span>
        </a>
    </div>
</div>

<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
            {{ __('portal.my_submitted_tickets') }}
        </h2>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('portal.ticket_number') }}</th>
                    <th>{{ __('portal.category_subject') }}</th>
                    <th>{{ __('portal.priority') }}</th>
                    <th>{{ __('portal.assigned_support') }}</th>
                    <th>{{ __('portal.status') }}</th>
                    <th>{{ __('portal.submitted') }}</th>
                    <th style="text-align: right;">{{ __('portal.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                <tr>
                    <td>
                        <a href="{{ route('customer.tickets.show', $ticket) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); text-decoration: none;">
                            {{ $ticket->ticket_number }}
                        </a>
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-size: 0.7rem;">{{ $ticket->category?->name ?? 'Technical' }}</span>
                        <div style="font-weight: 600; color: var(--text-main); margin-top: 0.2rem;">
                            <a href="{{ route('customer.tickets.show', $ticket) }}" style="color: inherit; text-decoration: none;">
                                {{ $ticket->subject }}
                            </a>
                        </div>
                    </td>
                    <td>
                        @if($ticket->priority === 'urgent')
                            <span class="rd-badge badge-danger">Urgent</span>
                        @elseif($ticket->priority === 'high')
                            <span class="rd-badge badge-warning">High</span>
                        @else
                            <span class="rd-badge badge-info">{{ ucfirst($ticket->priority) }}</span>
                        @endif
                    </td>
                    <td>
                        @if($ticket->technician)
                            <span style="color: var(--text-main); font-weight: 500;">{{ $ticket->technician->name }}</span>
                        @else
                            <span class="text-dim">{{ __('portal.queue_pending') }}</span>
                        @endif
                    </td>
                    <td>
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
                    </td>
                    <td style="font-size: 0.82rem; color: var(--text-muted);">
                        {{ $ticket->created_at->diffForHumans() }}
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('customer.tickets.show', $ticket) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                            {{ __('portal.view_conversation') }}
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 3rem 1rem;">
                        <div style="color: var(--text-dim); margin-bottom: 1rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="48" height="48" style="opacity: 0.5;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 style="font-size: 1.05rem; color: var(--text-main); margin-bottom: 0.5rem;">{{ __('portal.no_tickets_found') }}</h3>
                        <p style="color: var(--text-muted); font-size: 0.85rem; max-width: 380px; margin: 0 auto 1.5rem;">
                            {{ __('portal.no_tickets_desc') }}
                        </p>
                        <a href="{{ route('customer.tickets.create') }}" class="rd-btn rd-btn-primary">
                            {{ __('portal.submit_complaint') }}
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tickets->hasPages())
    <div class="rd-card-footer">
        {{ $tickets->links() }}
    </div>
    @endif
</div>
@endsection
