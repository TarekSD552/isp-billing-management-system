@extends('layouts.app')

@section('title', 'Installation ' . $installation->installation_code)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091.49.091 1.01-.07 1.503z" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h1 class="page-title" style="font-family: var(--font-mono); margin-bottom: 0;">{{ $installation->installation_code }}</h1>
                @if($installation->status === 'completed')
                    <span class="rd-badge badge-success">Completed</span>
                @elseif($installation->status === 'in_progress')
                    <span class="rd-badge badge-warning">
                        <span class="pulse-dot"></span> In Progress
                    </span>
                @elseif($installation->status === 'assigned')
                    <span class="rd-badge badge-info">Assigned</span>
                @elseif($installation->status === 'scheduled')
                    <span class="rd-badge badge-info">Scheduled</span>
                @elseif($installation->status === 'cancelled')
                    <span class="rd-badge badge-danger">Cancelled</span>
                @else
                    <span class="rd-badge badge-neutral">Pending</span>
                @endif
            </div>
            <p class="page-desc" style="margin-top: 0.25rem; margin-bottom: 0;">Customer: <strong>{{ $installation->customer->full_name }}</strong> | Created: {{ $installation->created_at->format('M d, Y H:i') }}</p>
        </div>
    </div>

    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        @if(auth()->user()->hasPermission('installations.manage'))
            @if($installation->status !== 'completed')
                <a href="{{ route('admin.installations.edit', $installation) }}" class="rd-btn rd-btn-outline">Edit Order</a>
            @endif

            @if($installation->status !== 'completed' && $installation->equipmentAssignments->where('status', 'active')->isEmpty())
                <form action="{{ route('admin.installations.destroy', $installation) }}" method="POST" onsubmit="return confirm('Delete this installation record?');" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rd-btn rd-btn-danger">Delete</button>
                </form>
            @endif
        @endif
    </div>
</div>

<!-- Workflow Action Bar -->
<div class="rd-card mb-4" style="padding: 1.25rem 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <span class="text-dim" style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em;">Lifecycle Transition:</span>
            <div style="font-weight: 600; color: var(--text-main); font-size: 0.95rem; margin-top: 0.2rem;">
                Current state: <span style="color: var(--cyan-fiber); text-transform: uppercase;">{{ str_replace('_', ' ', $installation->status) }}</span>
            </div>
        </div>

        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            @if($installation->status === 'pending')
                <form action="{{ route('admin.installations.status', $installation) }}" method="POST" style="display: inline;">
                    @csrf
                    <input type="hidden" name="status" value="scheduled">
                    <button type="submit" class="rd-btn rd-btn-secondary rd-btn-sm">Schedule Job</button>
                </form>
            @endif

            @if(in_array($installation->status, ['pending', 'scheduled', 'assigned']))
                <form action="{{ route('admin.installations.status', $installation) }}" method="POST" style="display: inline;">
                    @csrf
                    <input type="hidden" name="status" value="in_progress">
                    <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm">
                        <span class="pulse-dot"></span> Mark In-Progress
                    </button>
                </form>
            @endif

            @if($installation->status === 'in_progress')
                <!-- Complete Button triggers Modal -->
                <button type="button" class="rd-btn rd-btn-primary rd-btn-sm" onclick="document.getElementById('completeModal').style.display='flex'">
                    Mark Completed & Collect
                </button>
            @endif

            @if($installation->status !== 'completed' && $installation->status !== 'cancelled')
                <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" style="color: var(--danger); border-color: rgba(239, 68, 68, 0.3);" onclick="document.getElementById('cancelModal').style.display='flex'">
                    Cancel Order
                </button>
            @endif
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">
    <!-- Customer Details -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
                Customer & Premises
            </h2>
        </div>
        <div class="rd-card-body">
            <div style="font-size: 1.15rem; font-weight: 700; color: var(--text-main);">
                <a href="{{ route('admin.customers.show', $installation->customer) }}" style="color: var(--cyan-fiber); text-decoration: none;">
                    {{ $installation->customer->full_name }}
                </a>
            </div>
            <div style="font-size: 0.85rem; color: var(--text-dim); margin-top: 0.2rem;">
                Customer Code: <strong>{{ $installation->customer->customer_code }}</strong>
            </div>

            <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-top: 1.25rem; font-size: 0.88rem;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                    <span class="text-dim">Contact Phone:</span>
                    <strong>{{ $installation->customer->phone }}</strong>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                    <span class="text-dim">Coverage Area:</span>
                    <span>{{ $installation->area?->name ?? 'N/A' }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                    <span class="text-dim">Package:</span>
                    <strong style="color: var(--cyan-fiber);">{{ $installation->package?->name ?? 'N/A' }}</strong>
                </div>

                <div style="border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.4rem;">
                    <span class="text-dim">Installation Address:</span>
                    <div style="margin-top: 0.25rem; color: var(--text-main);">
                        {{ $installation->customer->installation_address ?: 'No specific address recorded' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dispatch & Workload -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091.44.137.9.07 1.348z" />
                </svg>
                Field Dispatch & Schedule
            </h2>
        </div>
        <div class="rd-card-body">
            <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.88rem;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.5rem;">
                    <span class="text-dim">Assigned Technician:</span>
                    @if($installation->technician)
                        <a href="{{ route('admin.technicians.show', $installation->technician) }}" style="color: var(--cyan-fiber); font-weight: 700; text-decoration: none;">
                            {{ $installation->technician->name }}
                        </a>
                    @else
                        <span class="rd-badge badge-neutral">Unassigned</span>
                    @endif
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.5rem;">
                    <span class="text-dim">Scheduled Target:</span>
                    <span>{{ $installation->scheduled_date ? $installation->scheduled_date->format('M d, Y H:i') : 'Not scheduled' }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.5rem;">
                    <span class="text-dim">Completed Date:</span>
                    <span>{{ $installation->completion_date ? $installation->completion_date->format('M d, Y H:i') : 'Pending completion' }}</span>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.5rem;">
                    <span class="text-dim">Installation Fee:</span>
                    <strong>৳{{ number_format($installation->installation_charge, 2) }}</strong>
                </div>

                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.5rem;">
                    <span class="text-dim">Ledger Collection:</span>
                    @if($installation->is_charge_collected)
                        <span class="rd-badge badge-success">Fee Collected (Credited)</span>
                    @else
                        <span class="rd-badge badge-warning">Pending Collection</span>
                    @endif
                </div>

                <div>
                    <span class="text-dim">Materials Used:</span>
                    <div style="margin-top: 0.25rem; background: rgba(255, 255, 255, 0.03); padding: 0.6rem 0.8rem; border-radius: var(--radius-sm);">
                        {{ $installation->materials_used ?: 'No materials recorded yet' }}
                    </div>
                </div>

                @if($installation->cancel_reason)
                <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); padding: 0.6rem 0.8rem; border-radius: var(--radius-sm);">
                    <span style="color: var(--danger); font-size: 0.78rem; font-weight: 700;">Cancellation Reason:</span>
                    <p style="margin-top: 0.2rem; color: var(--text-main); font-size: 0.85rem;">{{ $installation->cancel_reason }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal: Complete Installation -->
<div id="completeModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 500px; width: 100%;">
        <div class="rd-card-header">
            <h3 class="rd-card-title">Complete Installation Job</h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="document.getElementById('completeModal').style.display='none'">✕</button>
        </div>
        <form action="{{ route('admin.installations.status', $installation) }}" method="POST">
            @csrf
            <input type="hidden" name="status" value="completed">
            <div class="rd-card-body">
                <div style="margin-bottom: 1rem;">
                    <label class="rd-label">Materials Consumed (Drop fiber, connectors, etc.)</label>
                    <textarea name="materials_used" class="rd-textarea" rows="2" placeholder="e.g. 120m 2-Core drop cable, 2x SC connectors...">{{ $installation->materials_used }}</textarea>
                </div>

                <div style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <input type="checkbox" name="is_charge_collected" id="modalCollect" value="1" {{ $installation->is_charge_collected ? 'checked' : '' }}>
                    <label for="modalCollect" style="font-size: 0.9rem; color: var(--text-main); font-weight: 600; cursor: pointer;">
                        Collect & Book Fee (৳{{ number_format($installation->installation_charge, 2) }}) into Financial Ledger
                    </label>
                </div>

                <div>
                    <label class="rd-label">Completion Notes</label>
                    <textarea name="notes" class="rd-textarea" rows="2" placeholder="Job completion confirmation notes...">{{ $installation->notes }}</textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="document.getElementById('completeModal').style.display='none'">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Confirm Job Completion</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Cancel Installation -->
<div id="cancelModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 500px; width: 100%;">
        <div class="rd-card-header">
            <h3 class="rd-card-title" style="color: var(--danger);">Cancel Installation Order</h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="document.getElementById('cancelModal').style.display='none'">✕</button>
        </div>
        <form action="{{ route('admin.installations.status', $installation) }}" method="POST">
            @csrf
            <input type="hidden" name="status" value="cancelled">
            <div class="rd-card-body">
                <div>
                    <label class="rd-label">Reason for Cancellation <span style="color: var(--danger);">*</span></label>
                    <textarea name="cancel_reason" class="rd-textarea" rows="3" placeholder="Customer cancelled, no fiber path, permission denied..." required></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="document.getElementById('cancelModal').style.display='none'">Keep Order</button>
                <button type="submit" class="rd-btn rd-btn-danger">Confirm Cancellation</button>
            </div>
        </form>
    </div>
</div>
@endsection
