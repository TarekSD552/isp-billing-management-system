@extends('layouts.app')

@section('title', __('navigation.alert_sms'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(217, 119, 6, 0.35)); border-color: rgba(245, 158, 11, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--warning);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.alert_sms') }} Broadcasts</h1>
            <p class="page-desc">Automated alerts for billing dues, upcoming expiration, and area-wide service notifications.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.sms.send') }}" class="rd-btn rd-btn-outline">
            Quick Send
        </a>
        <a href="{{ route('admin.sms.logs') }}" class="rd-btn rd-btn-outline">
            SMS Logs
        </a>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">
    <!-- Due Reminder Alert Campaign -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">Due Bill Reminder Alert</h2>
        </div>
        <div class="rd-card-body">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                Broadcast an automated due bill reminder to all customers with pending or overdue bills.
            </p>
            <div style="background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.2); padding: 0.75rem 1rem; border-radius: var(--radius-md); margin-bottom: 1.25rem;">
                <span style="font-weight: 700; color: var(--danger); font-size: 1.1rem;">{{ $dueCustomersCount }}</span>
                <span style="font-size: 0.85rem; color: var(--text-main); margin-left: 0.35rem;">customers currently have unpaid bills</span>
            </div>

            <form action="{{ route('admin.sms.alerts.dispatch') }}" method="POST" onsubmit="return confirm('Send due reminder to {{ $dueCustomersCount }} customers?');">
                @csrf
                <input type="hidden" name="alert_type" value="due_reminder">

                <div class="rd-form-group">
                    <label class="rd-form-label">Custom Message (Optional)</label>
                    <textarea name="custom_message" rows="3" class="rd-form-input" placeholder="Leave blank to use system default due reminder template..."></textarea>
                </div>

                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; margin-top: 1rem;" {{ $dueCustomersCount === 0 ? 'disabled' : '' }}>
                    Broadcast Due Alerts ({{ $dueCustomersCount }})
                </button>
            </form>
        </div>
    </div>

    <!-- Expiry in 3 Days Alert Campaign -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">Upcoming Expiration Alert</h2>
        </div>
        <div class="rd-card-body">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                Notify customers whose validity or billing cycle is expiring within the next 3 days.
            </p>
            <div style="background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.2); padding: 0.75rem 1rem; border-radius: var(--radius-md); margin-bottom: 1.25rem;">
                <span style="font-weight: 700; color: var(--warning); font-size: 1.1rem;">{{ $expiringCustomersCount }}</span>
                <span style="font-size: 0.85rem; color: var(--text-main); margin-left: 0.35rem;">customers expiring in the next 3 days</span>
            </div>

            <form action="{{ route('admin.sms.alerts.dispatch') }}" method="POST" onsubmit="return confirm('Send expiration notice to {{ $expiringCustomersCount }} customers?');">
                @csrf
                <input type="hidden" name="alert_type" value="upcoming_expiry">

                <div class="rd-form-group">
                    <label class="rd-form-label">Custom Message (Optional)</label>
                    <textarea name="custom_message" rows="3" class="rd-form-input" placeholder="Leave blank to use system default expiry template..."></textarea>
                </div>

                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; margin-top: 1rem;" {{ $expiringCustomersCount === 0 ? 'disabled' : '' }}>
                    Broadcast Expiry Alerts ({{ $expiringCustomersCount }})
                </button>
            </form>
        </div>
    </div>

    <!-- Service Maintenance Alert Campaign -->
    <div class="rd-card">
        <div class="rd-card-header">
            <h2 class="rd-card-title">Network Maintenance / Area Alert</h2>
        </div>
        <div class="rd-card-body">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                Broadcast an emergency notice or planned fiber maintenance notification to customers in an area.
            </p>

            <form action="{{ route('admin.sms.alerts.dispatch') }}" method="POST" onsubmit="return confirm('Broadcast maintenance alert to selected customers?');">
                @csrf
                <input type="hidden" name="alert_type" value="service_notice">

                <div class="rd-form-group">
                    <label class="rd-form-label">Target Area</label>
                    <select name="area_id" class="rd-form-select">
                        <option value="">All Areas (Entire Network)</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="rd-form-group" style="margin-top: 1rem;">
                    <label class="rd-form-label">Maintenance Notice Text <span style="color: var(--danger);">*</span></label>
                    <textarea name="custom_message" rows="3" class="rd-form-input" placeholder="e.g. Upstream optical fiber maintenance today from 2AM to 4AM. Internet may experience temporary drops." required></textarea>
                </div>

                <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; margin-top: 1rem;">
                    Send Maintenance Alert
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
