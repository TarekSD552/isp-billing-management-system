@extends('layouts.app')

@section('title', 'Technician: ' . $technician->name)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <h1 class="page-title" style="margin-bottom: 0;">{{ $technician->name }}</h1>
                @php
                    $profile = $technician->technicianProfile;
                    $status = $profile?->status ?? ($technician->status === 'active' ? 'on_duty' : 'inactive');
                @endphp
                @if($status === 'on_duty' || $status === 'active')
                    <span class="rd-badge badge-success">
                        <span class="pulse-dot"></span> On Duty
                    </span>
                @elseif($status === 'off_duty')
                    <span class="rd-badge badge-info">Off Duty</span>
                @else
                    <span class="rd-badge badge-neutral">Inactive</span>
                @endif
            </div>
            <p class="page-desc" style="margin-top: 0.25rem; margin-bottom: 0;">Field Technician | Phone: {{ $technician->phone }} | Email: {{ $technician->email }}</p>
        </div>
    </div>

    <div style="display: flex; gap: 0.5rem;">
        <a href="{{ route('admin.technicians.edit', $technician) }}" class="rd-btn rd-btn-outline">Edit Profile</a>
        <form action="{{ route('admin.technicians.destroy', $technician) }}" method="POST" onsubmit="return confirm('Deactivate this technician?');" style="display: inline;">
            @csrf
            @method('DELETE')
            <button type="submit" class="rd-btn rd-btn-danger">Deactivate</button>
        </form>
    </div>
</div>

<!-- Workload KPI Cards -->
<div class="stat-grid mb-4">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Active Installations</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091.44.137.9.07 1.348z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $activeInstallations->count() }}</div>
        <div class="stat-subtext">Assigned / In-progress setups</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Active Complaints</span>
            <div class="stat-icon danger">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $activeComplaints->count() }}</div>
        <div class="stat-subtext">Open trouble tickets</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Completed Jobs</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $completedInstallations->count() + $resolvedComplaints->count() }}</div>
        <div class="stat-subtext">Lifetime successfully completed</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Assigned Zone</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.3rem;">{{ $profile?->area?->name ?? 'All Zones' }}</div>
        <div class="stat-subtext">{{ $profile?->address ?: 'No home base recorded' }}</div>
    </div>
</div>

<!-- Active Assigned Installations -->
<div class="rd-card mb-4">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091.44.137.9.07 1.348z" />
            </svg>
            Active Assigned Installations ({{ $activeInstallations->count() }})
        </h2>
    </div>
    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Customer</th>
                    <th>Package & Area</th>
                    <th>Scheduled Date</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activeInstallations as $inst)
                <tr>
                    <td>
                        <a href="{{ route('admin.installations.show', $inst) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); text-decoration: none;">
                            {{ $inst->installation_code }}
                        </a>
                    </td>
                    <td>
                        <strong>{{ $inst->customer->full_name }}</strong>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $inst->customer->phone }}</div>
                    </td>
                    <td>
                        <div>{{ $inst->package?->name ?? 'None' }}</div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $inst->area?->name ?? 'N/A' }}</div>
                    </td>
                    <td>{{ $inst->scheduled_date ? $inst->scheduled_date->format('M d, H:i') : 'Unscheduled' }}</td>
                    <td>
                        <span class="rd-badge {{ $inst->status === 'in_progress' ? 'badge-warning' : 'badge-info' }}">
                            {{ ucfirst(str_replace('_', ' ', $inst->status)) }}
                        </span>
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.installations.show', $inst) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                            Manage
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-dim);">
                        No pending installations currently assigned to this technician.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Active Assigned Complaints -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
            Active Trouble Tickets ({{ $activeComplaints->count() }})
        </h2>
    </div>
    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Ticket #</th>
                    <th>Customer</th>
                    <th>Category & Subject</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($activeComplaints as $ticket)
                <tr>
                    <td>
                        <a href="{{ route('admin.tickets.show', $ticket) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); text-decoration: none;">
                            {{ $ticket->ticket_number }}
                        </a>
                    </td>
                    <td>
                        <strong>{{ $ticket->customer->full_name }}</strong>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $ticket->customer->phone }}</div>
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-size: 0.7rem;">{{ $ticket->category?->name ?? 'General' }}</span>
                        <div style="margin-top: 0.2rem; font-weight: 500;">{{ $ticket->subject }}</div>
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
                        <span class="rd-badge badge-warning">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.tickets.show', $ticket) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                            Open Ticket
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-dim);">
                        No active trouble tickets assigned to this technician.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
