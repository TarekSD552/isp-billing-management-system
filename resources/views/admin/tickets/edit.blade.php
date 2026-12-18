@extends('layouts.app')

@section('title', 'Edit Ticket #' . $ticket->ticket_number)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(185, 28, 28, 0.35)); border-color: rgba(239, 68, 68, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #f87171;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Edit Support Ticket</h1>
            <p class="page-desc" style="margin-bottom: 0;">Modify trouble ticket parameters, categorization, or diagnostic details for <strong style="font-family: var(--font-mono);">{{ $ticket->ticket_number }}</strong></p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.tickets.show', $ticket) }}" class="rd-btn rd-btn-outline" id="view-ticket-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <span>View Ticket</span>
        </a>
        <a href="{{ route('admin.tickets.index') }}" class="rd-btn rd-btn-outline" id="back-tickets-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Tickets Index</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 850px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
            </svg>
            Edit Ticket Parameters (#{{ $ticket->ticket_number }})
        </h2>
    </div>

    <form action="{{ route('admin.tickets.update', $ticket) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="rd-card-body">
            <!-- Subscriber Readonly Info -->
            <div style="padding: 0.85rem 1rem; border-radius: 8px; background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.15); margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <span style="font-size: 0.78rem; color: var(--text-dim); display: block;">Customer</span>
                    <strong style="color: var(--text-main);">{{ $ticket->customer?->full_name ?? 'N/A' }}</strong>
                    <span style="font-size: 0.78rem; color: var(--text-dim);">({{ $ticket->customer?->customer_code }} - {{ $ticket->customer?->pppoe_username }})</span>
                </div>
                <div>
                    <span style="font-size: 0.78rem; color: var(--text-dim); display: block;">Status</span>
                    <span class="rd-badge {{ $ticket->status === 'resolved' ? 'badge-success' : ($ticket->status === 'closed' ? 'badge-neutral' : 'badge-info') }}">
                        {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                    </span>
                </div>
                <div>
                    <span style="font-size: 0.78rem; color: var(--text-dim); display: block;">Created At</span>
                    <span style="font-size: 0.82rem; color: var(--text-main);">{{ $ticket->created_at->format('M d, Y H:i') }}</span>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Issue Category <span style="color: var(--danger);">*</span></label>
                    <select name="category_id" class="rd-select" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $ticket->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Priority Level <span style="color: var(--danger);">*</span></label>
                    <select name="priority" class="rd-select" required>
                        <option value="low" {{ old('priority', $ticket->priority) === 'low' ? 'selected' : '' }}>Low (Informational / General query)</option>
                        <option value="medium" {{ old('priority', $ticket->priority) === 'medium' ? 'selected' : '' }}>Medium (Standard speed issue)</option>
                        <option value="high" {{ old('priority', $ticket->priority) === 'high' ? 'selected' : '' }}>High (Intermittent line disconnects)</option>
                        <option value="urgent" {{ old('priority', $ticket->priority) === 'urgent' ? 'selected' : '' }}>Urgent (Fiber cut / Total outage)</option>
                    </select>
                    @error('priority')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Subject / Issue Summary <span style="color: var(--danger);">*</span></label>
                <input type="text" name="subject" class="rd-input" value="{{ old('subject', $ticket->subject) }}" required>
                @error('subject')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Detailed Description of Problem <span style="color: var(--danger);">*</span></label>
                <textarea name="description" class="rd-textarea" rows="5" required>{{ old('description', $ticket->description) }}</textarea>
                @error('description')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.tickets.show', $ticket) }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Update Trouble Ticket</button>
        </div>
    </form>
</div>
@endsection
