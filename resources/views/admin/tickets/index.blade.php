@extends('layouts.app')

@section('title', __('operations.tickets_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(185, 28, 28, 0.35)); border-color: rgba(239, 68, 68, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #f87171;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">{{ __('operations.tickets_management') }}</h1>
            <p class="page-desc" style="margin-bottom: 0;">{{ __('operations.tickets_subtitle') }}</p>
        </div>
    </div>
    @if(auth()->user()->hasPermission('tickets.manage'))
    <div class="rd-header-actions">
        <a href="{{ route('admin.tickets.create') }}" class="rd-btn rd-btn-primary" id="open-ticket-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('operations.open_ticket') }}</span>
        </a>
    </div>
    @endif
</div>

<!-- Status Tabs Bar -->
<div style="display: flex; gap: 0.5rem; overflow-x: auto; margin-bottom: 1.5rem; padding-bottom: 0.25rem;">
    @php
        $currStatus = request('status', 'all');
        $tabs = [
            'all' => ['label' => __('operations.all_tickets'), 'count' => $counts['all']],
            'pending' => ['label' => __('operations.pending'), 'count' => $counts['pending']],
            'processing' => ['label' => __('operations.processing'), 'count' => $counts['processing']],
            'assigned' => ['label' => __('operations.assigned'), 'count' => $counts['assigned']],
            'in_progress' => ['label' => __('operations.in_progress'), 'count' => $counts['in_progress']],
            'resolved' => ['label' => __('operations.resolved'), 'count' => $counts['resolved']],
            'closed' => ['label' => __('operations.closed'), 'count' => $counts['closed']],
        ];
    @endphp

    @foreach($tabs as $key => $tab)
        <a href="{{ route('admin.tickets.index', array_merge(request()->query(), ['status' => $key])) }}"
           style="text-decoration: none; padding: 0.5rem 1rem; border-radius: var(--radius-md); font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.4rem; white-space: nowrap; transition: var(--transition-base); {{ $currStatus === $key ? 'background: var(--primary); color: white; box-shadow: var(--shadow-glow);' : 'background: var(--bg-card); color: var(--text-muted); border: 1px solid var(--border-subtle);' }}">
            <span>{{ $tab['label'] }}</span>
            <span style="font-size: 0.72rem; padding: 0.1rem 0.4rem; border-radius: var(--radius-full); {{ $currStatus === $key ? 'background: rgba(255, 255, 255, 0.2); color: white;' : 'background: rgba(255, 255, 255, 0.05); color: var(--text-dim);' }}">
                {{ $tab['count'] }}
            </span>
        </a>
    @endforeach
</div>

<!-- Filters -->
<div class="rd-card mb-4" style="padding: 1.25rem 1.5rem;">
    <form action="{{ route('admin.tickets.index') }}" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <input type="hidden" name="status" value="{{ request('status', 'all') }}">

        <div style="flex: 1; min-width: 240px;">
            <input type="text" name="search" class="rd-input" placeholder="{{ __('operations.search_placeholder_tickets') }}" value="{{ request('search') }}">
        </div>

        <div style="min-width: 170px;">
            <select name="category_id" class="rd-select">
                <option value="">{{ __('operations.all_categories') }}</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <div style="min-width: 140px;">
            <select name="priority" class="rd-select">
                <option value="">{{ __('operations.all_priorities') }}</option>
                <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>{{ __('operations.urgent') }}</option>
                <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>{{ __('operations.high') }}</option>
                <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>{{ __('operations.medium') }}</option>
                <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>{{ __('operations.low') }}</option>
            </select>
        </div>

        <div style="min-width: 170px;">
            <select name="technician_id" class="rd-select">
                <option value="">{{ __('operations.all_technicians') }}</option>
                @foreach($technicians as $tech)
                    <option value="{{ $tech->id }}" {{ request('technician_id') == $tech->id ? 'selected' : '' }}>{{ $tech->name }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="rd-btn rd-btn-secondary">{{ __('common.filter') }}</button>
        @if(request()->hasAny(['search', 'category_id', 'priority', 'technician_id']))
            <a href="{{ route('admin.tickets.index', ['status' => request('status', 'all')]) }}" class="rd-btn rd-btn-outline">{{ __('common.reset') }}</a>
        @endif
    </form>
</div>

<!-- Table -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
            {{ __('operations.ticket_queue') }}
        </h2>
        <span class="text-dim" style="font-size: 0.85rem;">{{ __('operations.showing_tickets', ['count' => $tickets->count(), 'total' => $tickets->total()]) }}</span>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('operations.ticket_no') }}</th>
                    <th>{{ __('operations.subscriber') }}</th>
                    <th>{{ __('operations.category_subject') }}</th>
                    <th>{{ __('operations.priority') }}</th>
                    <th>{{ __('operations.assigned_staff') }}</th>
                    <th>{{ __('operations.status') }}</th>
                    <th>{{ __('operations.created') }}</th>
                    <th style="text-align: right;">{{ __('operations.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                <tr>
                    <td>
                        <a href="{{ route('admin.tickets.show', $ticket) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); text-decoration: none;">
                            {{ $ticket->ticket_number }}
                        </a>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-main);">
                            <a href="{{ route('admin.customers.show', $ticket->customer) }}" style="color: inherit; text-decoration: none;">
                                {{ $ticket->customer->full_name }}
                            </a>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">
                            {{ $ticket->customer->phone }} • {{ $ticket->customer->customer_code }}
                        </div>
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-size: 0.7rem;">{{ $ticket->category?->name ?? __('operations.general_category') }}</span>
                        <div style="font-weight: 600; color: var(--text-main); margin-top: 0.25rem;">
                            <a href="{{ route('admin.tickets.show', $ticket) }}" style="color: inherit; text-decoration: none;">
                                {{ $ticket->subject }}
                            </a>
                        </div>
                    </td>
                    <td>
                        @if($ticket->priority === 'urgent')
                            <span class="rd-badge badge-danger">{{ __('operations.urgent') }}</span>
                        @elseif($ticket->priority === 'high')
                            <span class="rd-badge badge-warning">{{ __('operations.high') }}</span>
                        @elseif($ticket->priority === 'medium')
                            <span class="rd-badge badge-info">{{ __('operations.medium') }}</span>
                        @else
                            <span class="rd-badge badge-neutral">{{ __('operations.low') }}</span>
                        @endif
                    </td>
                    <td>
                        @if($ticket->technician)
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <div style="width: 22px; height: 22px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 0.68rem; font-weight: 700;">
                                    {{ substr($ticket->technician->name, 0, 1) }}
                                </div>
                                <span style="font-size: 0.85rem;">{{ $ticket->technician->name }}</span>
                            </div>
                        @else
                            <span class="rd-badge badge-neutral">{{ __('operations.unassigned') }}</span>
                        @endif
                    </td>
                    <td>
                        @if($ticket->status === 'resolved')
                            <span class="rd-badge badge-success">{{ __('operations.resolved') }}</span>
                        @elseif($ticket->status === 'closed')
                            <span class="rd-badge badge-neutral">{{ __('operations.closed') }}</span>
                        @elseif($ticket->status === 'in_progress')
                            <span class="rd-badge badge-warning">
                                <span class="pulse-dot"></span> {{ __('operations.in_progress') }}
                            </span>
                        @elseif($ticket->status === 'assigned')
                            <span class="rd-badge badge-info">{{ __('operations.assigned') }}</span>
                        @elseif($ticket->status === 'processing')
                            <span class="rd-badge badge-info">{{ __('operations.processing') }}</span>
                        @else
                            <span class="rd-badge badge-danger">{{ __('operations.pending') }}</span>
                        @endif
                    </td>
                    <td style="font-size: 0.82rem; color: var(--text-muted);">
                        {{ $ticket->created_at->diffForHumans() }}
                    </td>
                    <td style="text-align: right;">
                        <div style="display: flex; gap: 0.35rem; justify-content: flex-end;">
                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                                {{ __('operations.open_ticket_action') }}
                            </a>
                            @if(auth()->user()->hasPermission('tickets.manage'))
                                <a href="{{ route('admin.tickets.edit', $ticket) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="Edit Parameters">
                                    {{ __('operations.edit') }}
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="rd-empty-state" style="text-align: center; padding: 3.5rem 1.5rem;">
                            <div class="empty-icon" style="margin-bottom: 1rem; color: var(--text-dim);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </div>
                            <div class="empty-title" style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.4rem;">
                                @if(request('status') && request('status') !== 'all')
                                    {{ __('operations.no_status_tickets_found', ['status' => ucfirst(str_replace('_', ' ', request('status')))]) }}
                                @else
                                    {{ __('operations.no_tickets_found') }}
                                @endif
                            </div>
                            <p class="empty-desc" style="font-size: 0.85rem; color: var(--text-muted); max-width: 420px; margin: 0 auto 1.25rem;">
                                @if(($totalDatabaseTickets ?? 0) > 0)
                                    @if(request('status') && request('status') !== 'all')
                                        {{ __('operations.no_status_tickets_desc') }}
                                    @else
                                        {{ __('operations.no_tickets_desc') }}
                                    @endif
                                @else
                                    {{ __('operations.empty_ticket_queue') }}
                                @endif
                            </p>
                            @if(auth()->user()->hasPermission('tickets.manage'))
                                <a href="{{ route('admin.tickets.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                                    {{ __('operations.open_ticket') }}
                                </a>
                            @endif
                        </div>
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
