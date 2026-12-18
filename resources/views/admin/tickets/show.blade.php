@extends('layouts.app')

@section('title', 'Ticket #' . $ticket->ticket_number)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(185, 28, 28, 0.35)); border-color: rgba(239, 68, 68, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #f87171;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <h1 class="page-title" style="font-family: var(--font-mono); margin-bottom: 0;">{{ $ticket->ticket_number }}</h1>
                @if($ticket->status === 'resolved')
                    <span class="rd-badge badge-success">Resolved</span>
                @elseif($ticket->status === 'closed')
                    <span class="rd-badge badge-neutral">Closed</span>
                @elseif($ticket->status === 'in_progress')
                    <span class="rd-badge badge-warning">
                        <span class="pulse-dot"></span> In Progress
                    </span>
                @elseif($ticket->status === 'assigned')
                    <span class="rd-badge badge-info">Assigned</span>
                @elseif($ticket->status === 'processing')
                    <span class="rd-badge badge-info">Processing</span>
                @else
                    <span class="rd-badge badge-danger">Pending</span>
                @endif

                @if($ticket->priority === 'urgent')
                    <span class="rd-badge badge-danger">Urgent Priority</span>
                @elseif($ticket->priority === 'high')
                    <span class="rd-badge badge-warning">High Priority</span>
                @else
                    <span class="rd-badge badge-info">{{ ucfirst($ticket->priority) }} Priority</span>
                @endif

                <span class="rd-badge badge-neutral">{{ $ticket->category?->name ?? 'General' }}</span>
            </div>
            <p class="page-desc" style="margin-top: 0.25rem; margin-bottom: 0;">{{ $ticket->subject }}</p>
        </div>
    </div>

    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        @if(auth()->user()->hasPermission('tickets.manage'))
            <a href="{{ route('admin.tickets.edit', $ticket) }}" class="rd-btn rd-btn-outline">
                Edit Ticket
            </a>

            <button type="button" class="rd-btn rd-btn-secondary" onclick="openModal('assignModal')">
                {{ $ticket->technician_id ? 'Reassign Staff' : 'Assign Staff' }}
            </button>

            @if($ticket->status !== 'resolved' && $ticket->status !== 'closed')
                <button type="button" class="rd-btn rd-btn-primary" onclick="openModal('resolveModal')">
                    Resolve Ticket
                </button>
            @endif

            @if($ticket->status === 'resolved')
                <form action="{{ route('admin.tickets.status', $ticket) }}" method="POST" style="display: inline;">
                    @csrf
                    <input type="hidden" name="status" value="closed">
                    <button type="submit" class="rd-btn rd-btn-outline">Close Ticket</button>
                </form>
            @endif

            @if($ticket->status === 'closed')
                <form action="{{ route('admin.tickets.status', $ticket) }}" method="POST" style="display: inline;">
                    @csrf
                    <input type="hidden" name="status" value="reopened">
                    <button type="submit" class="rd-btn rd-btn-secondary">Reopen Ticket</button>
                </form>
            @endif

            @if(in_array($ticket->status, ['closed', 'cancelled']) || ($ticket->status === 'pending' && is_null($ticket->technician_id)))
                <form action="{{ route('admin.tickets.destroy', $ticket) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to permanently delete this ticket and all attachments? This action cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rd-btn rd-btn-outline" style="color: var(--danger); border-color: rgba(239, 68, 68, 0.4);">Delete Ticket</button>
                </form>
            @endif
        @endif
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
    <!-- Left Column: Discussion Thread & Reply Box -->
    <div>
        <!-- Original Issue Box -->
        <div class="rd-card mb-4">
            <div class="rd-card-header" style="background: rgba(99, 102, 241, 0.05);">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--cyan-fiber); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem;">
                        {{ substr($ticket->customer->full_name, 0, 1) }}
                    </div>
                    <div>
                        <strong style="color: var(--text-main);">{{ $ticket->customer->full_name }}</strong>
                        <span style="font-size: 0.78rem; color: var(--text-dim); margin-left: 0.5rem;">Original Complaint</span>
                    </div>
                </div>
                <span style="font-size: 0.78rem; color: var(--text-dim);">{{ $ticket->created_at->format('M d, Y H:i') }}</span>
            </div>
            <div class="rd-card-body">
                <p style="color: var(--text-main); font-size: 0.95rem; line-height: 1.6; white-space: pre-wrap;">{{ $ticket->description }}</p>
            </div>
        </div>

        <!-- Resolution Notes Notice if resolved -->
        @if($ticket->resolution_notes)
        <div class="rd-card mb-4" style="background: rgba(16, 185, 129, 0.08); border-color: rgba(16, 185, 129, 0.3);">
            <div class="rd-card-header">
                <h3 class="rd-card-title" style="color: var(--success);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Resolution Summary (Resolved {{ $ticket->resolved_at ? $ticket->resolved_at->diffForHumans() : '' }})
                </h3>
            </div>
            <div class="rd-card-body">
                <p style="color: var(--text-main); font-size: 0.92rem; line-height: 1.5;">{{ $ticket->resolution_notes }}</p>
            </div>
        </div>
        @endif

        <!-- Replies Timeline -->
        @foreach($ticket->replies as $reply)
        <div class="rd-card mb-4" style="{{ $reply->is_internal ? 'background: rgba(245, 158, 11, 0.05); border-color: rgba(245, 158, 11, 0.25);' : '' }}">
            <div class="rd-card-header">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 30px; height: 30px; border-radius: 50%; background: {{ $reply->user->isCustomer() ? 'var(--cyan-fiber)' : 'var(--primary)' }}; color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.75rem;">
                        {{ substr($reply->user->name, 0, 1) }}
                    </div>
                    <div>
                        <strong style="color: var(--text-main); font-size: 0.92rem;">{{ $reply->user->name }}</strong>
                        @if($reply->is_internal)
                            <span class="rd-badge badge-warning" style="margin-left: 0.4rem; font-size: 0.68rem;">Internal Note (Staff Only)</span>
                        @elseif($reply->user->isCustomer())
                            <span class="rd-badge badge-neutral" style="margin-left: 0.4rem; font-size: 0.68rem;">Customer</span>
                        @else
                            <span class="rd-badge badge-info" style="margin-left: 0.4rem; font-size: 0.68rem;">Support Officer</span>
                        @endif
                    </div>
                </div>
                <span style="font-size: 0.78rem; color: var(--text-dim);">{{ $reply->created_at->format('M d, H:i') }}</span>
            </div>
            <div class="rd-card-body">
                <p style="color: var(--text-main); font-size: 0.92rem; line-height: 1.5; white-space: pre-wrap;">{{ $reply->message }}</p>

                @if($reply->attachment_path)
                <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle);">
                    <a href="{{ route('admin.tickets.attachment', $reply) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                        </svg>
                        <span>Download: {{ $reply->attachment_name ?: 'Attachment' }}</span>
                    </a>
                </div>
                @endif
            </div>
        </div>
        @endforeach

        <!-- Reply Input Card -->
        <div class="rd-card">
            <div class="rd-card-header">
                <h3 class="rd-card-title">Post Reply / Internal Staff Note</h3>
            </div>
            <form action="{{ route('admin.tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="rd-card-body">
                    <div style="margin-bottom: 1rem;">
                        <textarea name="message" class="rd-textarea" rows="4" placeholder="Write official response or internal note..." required></textarea>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <input type="file" name="attachment" class="rd-input" style="font-size: 0.82rem;" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt">
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <input type="checkbox" name="is_internal" id="isInternalCheck" value="1">
                            <label for="isInternalCheck" style="font-size: 0.85rem; color: var(--warning); font-weight: 600; cursor: pointer;">
                                Internal note (Hidden from customer)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="rd-card-footer" style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="rd-btn rd-btn-primary">Post Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Customer & Equipment Context -->
    <div>
        <div class="rd-card mb-4">
            <div class="rd-card-header">
                <h3 class="rd-card-title">Customer Profile</h3>
            </div>
            <div class="rd-card-body" style="font-size: 0.88rem;">
                <div style="font-size: 1.1rem; font-weight: 700; color: var(--text-main);">
                    <a href="{{ route('admin.customers.show', $ticket->customer) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                        {{ $ticket->customer->full_name }}
                    </a>
                </div>
                <div style="font-size: 0.8rem; color: var(--text-dim); margin-top: 0.2rem;">
                    {{ $ticket->customer->customer_code }}
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.65rem; margin-top: 1rem;">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">Phone:</span>
                        <strong>{{ $ticket->customer->phone }}</strong>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">PPPoE User:</span>
                        <span style="font-family: var(--font-mono); font-weight: 600;">{{ $ticket->customer->pppoe_username }}</span>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">Package:</span>
                        <strong style="color: var(--cyan-fiber);">{{ $ticket->customer->package?->name ?? 'None' }}</strong>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">Area:</span>
                        <span>{{ $ticket->customer->area?->name ?? 'Unassigned' }}</span>
                    </div>

                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">MikroTik Router:</span>
                        <span>{{ $ticket->customer->router?->name ?? 'None' }}</span>
                    </div>

                    @if($ticket->customer->onu)
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                        <span class="text-dim">ONU Device:</span>
                        <a href="{{ route('admin.onus.show', $ticket->customer->onu) }}" style="color: var(--cyan-fiber); text-decoration: none; font-family: var(--font-mono); font-weight: 600;">
                            {{ $ticket->customer->onu->serial_number }}
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="rd-card">
            <div class="rd-card-header">
                <h3 class="rd-card-title">Assigned Support Staff</h3>
            </div>
            <div class="rd-card-body" style="font-size: 0.88rem;">
                @if($ticket->technician)
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700;">
                            {{ substr($ticket->technician->name, 0, 1) }}
                        </div>
                        <div>
                            <div style="font-weight: 700; color: var(--text-main);">
                                <a href="{{ route('admin.technicians.show', $ticket->technician) }}" style="color: inherit; text-decoration: none;">
                                    {{ $ticket->technician->name }}
                                </a>
                            </div>
                            <div style="font-size: 0.78rem; color: var(--text-dim);">{{ $ticket->technician->phone }}</div>
                        </div>
                    </div>
                @else
                    <p style="color: var(--text-dim); margin-bottom: 0.75rem;">No staff or technician currently assigned.</p>
                    <button type="button" class="rd-btn rd-btn-secondary rd-btn-sm" style="width: 100%;" onclick="openModal('assignModal')">
                        Assign Staff
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal: Assign Technician -->
<div id="assignModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 450px; width: 100%;">
        <div class="rd-card-header">
            <h3 class="rd-card-title">Assign Support Technician</h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="closeModal('assignModal')">✕</button>
        </div>
        <form action="{{ route('admin.tickets.assign', $ticket) }}" method="POST">
            @csrf
            <div class="rd-card-body">
                <label class="rd-label">Select Technician / Staff Member <span style="color: var(--danger);">*</span></label>
                <select name="technician_id" class="rd-select" required>
                    @foreach($technicians as $t)
                        <option value="{{ $t->id }}" {{ $ticket->technician_id == $t->id ? 'selected' : '' }}>
                            {{ $t->name }} ({{ $t->phone }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('assignModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Assign Technician</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Resolve Ticket -->
<div id="resolveModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 480px; width: 100%;">
        <div class="rd-card-header">
            <h3 class="rd-card-title" style="color: var(--success);">Resolve Trouble Ticket</h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="closeModal('resolveModal')">✕</button>
        </div>
        <form action="{{ route('admin.tickets.status', $ticket) }}" method="POST">
            @csrf
            <input type="hidden" name="status" value="resolved">
            <div class="rd-card-body">
                <div>
                    <label class="rd-label">Resolution Summary & Fix Details <span style="color: var(--danger);">*</span></label>
                    <textarea name="resolution_notes" class="rd-textarea" rows="3" placeholder="Explain what was fixed (e.g. Spliced cut fiber at pole 14, rebooted ONU, cleared MAC lock)..." required></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('resolveModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Confirm Resolution</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        document.getElementById(id).style.display = 'flex';
    }
    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }
</script>
@endsection
