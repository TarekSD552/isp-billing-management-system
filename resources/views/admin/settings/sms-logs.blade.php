@extends('layouts.app')

@section('title', 'SMS Delivery Logs')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">SMS Delivery & Audit Logs</h1>
            <p class="rd-page-subtitle">Complete immutable record of all outbound customer text messages and delivery statuses</p>
        </div>
    </div>

    <div class="rd-header-actions">
        <a href="{{ route('admin.sms.settings') }}" class="rd-btn rd-btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
            </svg>
            <span>SMS Settings</span>
        </a>
    </div>
</div>

<!-- Stats Counter -->
<div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 1.5rem;">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Total Dispatched</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem;">{{ number_format($stats['total']) }}</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Delivered Successfully</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem; color: var(--success);">{{ number_format($stats['sent']) }}</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Failed / Provider Errors</span>
            <div class="stat-icon danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem; color: var(--danger);">{{ number_format($stats['failed']) }}</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Suppressed / Disabled</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem; color: var(--text-muted);">{{ number_format($stats['disabled']) }}</div>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="rd-card" style="margin-bottom: 1.5rem;">
    <div class="rd-card-body" style="padding: 1.25rem;">
        <form action="{{ route('admin.sms.logs') }}" method="GET" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin: 0; min-width: 220px; flex: 1;">
                <label class="form-label">Search Phone or Message</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Search numbers or text...">
            </div>

            <div class="form-group" style="margin: 0; min-width: 150px;">
                <label class="form-label">Delivery Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Sent</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="disabled" {{ request('status') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                    <option value="not_configured" {{ request('status') === 'not_configured' ? 'selected' : '' }}>Not Configured</option>
                </select>
            </div>

            <div class="form-group" style="margin: 0; min-width: 160px;">
                <label class="form-label">Event Trigger</label>
                <select name="event_type" class="form-control">
                    <option value="">All Events</option>
                    <option value="registration" {{ request('event_type') === 'registration' ? 'selected' : '' }}>Registration</option>
                    <option value="account_credentials" {{ request('event_type') === 'account_credentials' ? 'selected' : '' }}>Account Credentials</option>
                    <option value="bill_generated" {{ request('event_type') === 'bill_generated' ? 'selected' : '' }}>Bill Generated</option>
                    <option value="due_reminder" {{ request('event_type') === 'due_reminder' ? 'selected' : '' }}>Due Reminder</option>
                    <option value="upcoming_expiry" {{ request('event_type') === 'upcoming_expiry' ? 'selected' : '' }}>Upcoming Expiry</option>
                    <option value="payment_received" {{ request('event_type') === 'payment_received' ? 'selected' : '' }}>Payment Received</option>
                    <option value="payment_approved" {{ request('event_type') === 'payment_approved' ? 'selected' : '' }}>Payment Approved</option>
                    <option value="payment_rejected" {{ request('event_type') === 'payment_rejected' ? 'selected' : '' }}>Payment Rejected</option>
                    <option value="service_suspended" {{ request('event_type') === 'service_suspended' ? 'selected' : '' }}>Service Suspended</option>
                    <option value="service_restored" {{ request('event_type') === 'service_restored' ? 'selected' : '' }}>Service Restored</option>
                    <option value="package_changed" {{ request('event_type') === 'package_changed' ? 'selected' : '' }}>Package Changed</option>
                    <option value="ticket_created" {{ request('event_type') === 'ticket_created' ? 'selected' : '' }}>Ticket Created</option>
                    <option value="ticket_update" {{ request('event_type') === 'ticket_update' ? 'selected' : '' }}>Ticket Update</option>
                    <option value="installation_update" {{ request('event_type') === 'installation_update' ? 'selected' : '' }}>Installation Update</option>
                    <option value="test_dispatch" {{ request('event_type') === 'test_dispatch' ? 'selected' : '' }}>Test Dispatch</option>
                </select>
            </div>

            <button type="submit" class="rd-btn rd-btn-primary">Filter Logs</button>
            <a href="{{ route('admin.sms.logs') }}" class="rd-btn rd-btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="rd-card">
    <div class="rd-card-body" style="padding: 0;">
        @if($logs->isEmpty())
            <div style="text-align: center; padding: 3.5rem 1.5rem; color: var(--text-muted);">
                <p style="margin: 0; font-size: 1rem;">No SMS delivery logs recorded matching your search.</p>
            </div>
        @else
            <div class="rd-table-wrapper">
                <table class="rd-table">
                    <thead>
                        <tr>
                            <th style="white-space: nowrap;">Date &amp; Time</th>
                            <th style="white-space: nowrap;">Recipient (Masked)</th>
                            <th>Event</th>
                            <th>Message</th>
                            <th>Provider</th>
                            <th>Status</th>
                            <th>Response / Error</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                        <tr>
                            <td style="font-size: 0.82rem; white-space: nowrap; color: var(--text-muted);">
                                {{ $log->created_at->format('d M, Y h:i A') }}
                            </td>
                            <td style="white-space: nowrap;">
                                <span style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main);">{{ $log->masked_phone }}</span>
                                @if($log->customer)
                                    <div style="font-size: 0.72rem; color: var(--cyan-fiber);">{{ $log->customer->full_name }}</div>
                                @endif
                            </td>
                            <td><span class="rd-badge badge-neutral" style="font-size: 0.72rem; white-space: nowrap;">{{ strtoupper(str_replace('_', ' ', $log->event_type)) }}</span></td>
                            <td style="font-size: 0.82rem; max-width: 320px; min-width: 200px; line-height: 1.35;">{{ $log->message }}</td>
                            <td style="font-size: 0.8rem; color: var(--text-muted); white-space: nowrap;">{{ $log->provider ?: 'Internal' }}</td>
                            <td style="white-space: nowrap;">
                                @if($log->status === 'sent')
                                    <span class="rd-badge badge-success">Delivered</span>
                                @elseif($log->status === 'failed')
                                    <span class="rd-badge badge-danger">Failed</span>
                                @elseif($log->status === 'disabled')
                                    <span class="rd-badge badge-neutral">Disabled</span>
                                @else
                                    <span class="rd-badge badge-warning">Not Configured</span>
                                @endif
                            </td>
                            <td style="font-size: 0.75rem; color: var(--text-muted); max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                {{ $log->error_message ?: ($log->response_code ? 'Code: ' . $log->response_code : 'N/A') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding: 1.25rem;">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
