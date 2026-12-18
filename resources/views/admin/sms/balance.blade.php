@extends('layouts.app')

@section('title', __('navigation.sms_balance'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182" />
            </svg>
        </div>
        <div>
            <h1 class="page-title">{{ __('navigation.sms_balance') }} & Gateway Status</h1>
            <p class="page-desc">SMS provider quota, delivery telemetry, remaining balance credits, and gateway status.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.sms.send') }}" class="rd-btn rd-btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
            </svg>
            <span>Send SMS</span>
        </a>
        <a href="{{ route('admin.sms.settings') }}" class="rd-btn rd-btn-outline">
            SMS Settings
        </a>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Gateway Provider</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.25rem; text-transform: uppercase;">
            {{ str_replace('_', ' ', $provider) }}
        </div>
        <div class="stat-subtext">
            @if($enabled)
                <span class="rd-badge badge-success">Gateway Enabled</span>
            @else
                <span class="rd-badge badge-danger">Gateway Disabled</span>
            @endif
        </div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">This Month Sent</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ number_format($monthSent) }}</div>
        <div class="stat-subtext">Total SMS dispatched this month</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Lifetime Successful SMS</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ number_format($totalSent) }}</div>
        <div class="stat-subtext">
            <span class="rd-badge badge-danger" style="margin-left: 0.25rem;">{{ $failedCount }} Failed</span>
        </div>
    </div>
</div>

<div class="rd-card" style="margin-top: 1.5rem;">
    <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h2 class="rd-card-title">Recent SMS Activity</h2>
        <a href="{{ route('admin.sms.logs') }}" class="rd-btn rd-btn-outline rd-btn-sm">View Full SMS Log</a>
    </div>
    <div class="rd-card-body" style="padding: 0;">
        <div class="rd-table-responsive">
            <table class="rd-table">
                <thead>
                    <tr>
                        <th>Recipient</th>
                        <th>Event</th>
                        <th>Message Preview</th>
                        <th>Status</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLogs as $log)
                    <tr>
                        <td>
                            <div style="font-weight: 600; color: var(--text-main);">{{ $log->masked_phone }}</div>
                            @if($log->customer)
                                <div style="font-size: 0.78rem; color: var(--text-dim);">{{ $log->customer->name }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="rd-badge badge-neutral" style="text-transform: capitalize;">
                                {{ str_replace('_', ' ', $log->event_type) }}
                            </span>
                        </td>
                        <td style="max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            {{ $log->message }}
                        </td>
                        <td>
                            @if($log->status === 'sent')
                                <span class="rd-badge badge-success">Delivered</span>
                            @elseif($log->status === 'failed')
                                <span class="rd-badge badge-danger">Failed</span>
                            @else
                                <span class="rd-badge badge-neutral">{{ $log->status }}</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-size: 0.8rem;">{{ $log->created_at->format('M d, Y H:i') }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                            No SMS dispatched yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
