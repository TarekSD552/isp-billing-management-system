@extends('layouts.app')

@section('title', 'Audit Event #' . $log->id)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
            </svg>
        </div>
        <div>
            <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
                <h1 class="rd-page-title font-mono" style="font-size:1.5rem;">Audit Event #{{ $log->id }}</h1>
                @php
                    $ac = strtolower($log->action ?? $log->event ?? '');
                    $badgeStyle = (str_contains($ac, 'creat') || str_contains($ac, 'approv') || str_contains($ac, 'restor')) ? 'badge-approved' :
                        ((str_contains($ac, 'delet') || str_contains($ac, 'reject') || str_contains($ac, 'suspend')) ? 'badge-rejected' :
                        ((str_contains($ac, 'updat') || str_contains($ac, 'edit') || str_contains($ac, 'sync')) ? 'badge-pending' : 'badge-neutral'));
                @endphp
                <span class="rd-badge {{ $badgeStyle }}" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;">
                    {{ $log->action ?? $log->event ?? 'unknown' }}
                </span>
            </div>
            <p class="rd-page-subtitle">
                Recorded on {{ $log->created_at ? $log->created_at->format('d M, Y \a\t h:i:s A') : 'N/A' }}
            </p>
        </div>
    </div>
    <div class="rd-header-actions">
        @if($log->subject_url)
            <a href="{{ $log->subject_url }}" class="rd-btn rd-btn-primary" style="padding:.45rem .85rem;font-size:.8rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                </svg>
                <span>Inspect Subject</span>
            </a>
        @endif
        <a href="{{ route('admin.audit-logs.index') }}" class="rd-btn rd-btn-outline" id="back-to-audit-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back to Audit Trail</span>
        </a>
    </div>
</div>

<div class="pay-detail-grid" style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;align-items:start;">
    <div>
        <!-- Event Details Card -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    Event Specifications
                </h3>
            </div>
            <div class="card-body">
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Action Identifier</span>
                    <span class="pay-detail-value font-mono" style="color:var(--primary-light);">{{ $log->event }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Description</span>
                    <span class="pay-detail-value" style="font-size:.85rem;max-width:420px;text-align:right;">{{ $log->description ?? $log->event ?? '—' }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Subject Target</span>
                    <span class="pay-detail-value">
                        @if($log->subject_type)
                            @if($log->subject_url)
                                <a href="{{ $log->subject_url }}" style="color:var(--primary-light);text-decoration:none;font-weight:600;">
                                    {{ class_basename($log->subject_type) }} #{{ $log->subject_id }} &rarr;
                                </a>
                            @else
                                <span class="font-mono text-white">{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</span>
                            @endif
                        @else
                            <span class="text-muted">System Framework</span>
                        @endif
                    </span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">IP Address</span>
                    <span class="pay-detail-value font-mono">{{ $log->ip_address ?? '127.0.0.1' }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">User Agent</span>
                    <span class="pay-detail-value" style="font-size:.78rem;max-width:380px;text-align:right;color:var(--text-dim);line-height:1.4;">{{ $log->user_agent ?? '—' }}</span>
                </div>
                <div class="pay-detail-row">
                    <span class="pay-detail-label">Exact Timestamp</span>
                    <span class="pay-detail-value">{{ $log->created_at ? $log->created_at->format('d M, Y h:i:s A') : '—' }}</span>
                </div>
            </div>
        </div>

        <!-- Before & After State Changes Diff -->
        @php
            $oldVals = is_array($log->old_values) ? $log->old_values : [];
            $newVals = is_array($log->new_values) ? $log->new_values : [];
            $allKeys = array_unique(array_merge(array_keys($oldVals), array_keys($newVals)));
        @endphp

        @if(!empty($allKeys))
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                        </svg>
                        State Changes &amp; Attribute Diff
                    </h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table" style="margin:0;">
                            <thead>
                                <tr>
                                    <th style="width:25%;">Attribute</th>
                                    <th style="width:37.5%;">Previous State (Before)</th>
                                    <th style="width:37.5%;">Updated State (After)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allKeys as $key)
                                    @php
                                        $hasOld = array_key_exists($key, $oldVals);
                                        $hasNew = array_key_exists($key, $newVals);
                                        $valOld = $hasOld ? (is_array($oldVals[$key]) ? json_encode($oldVals[$key]) : (string)$oldVals[$key]) : null;
                                        $valNew = $hasNew ? (is_array($newVals[$key]) ? json_encode($newVals[$key]) : (string)$newVals[$key]) : null;
                                        $isChanged = $hasOld && $hasNew && $valOld !== $valNew;
                                    @endphp
                                    <tr style="{{ $isChanged ? 'background:rgba(99,102,241,.06);' : '' }}">
                                        <td class="font-mono text-muted" style="font-size:.82rem;font-weight:600;">
                                            {{ $key }}
                                        </td>
                                        <td>
                                            @if($hasOld)
                                                <span class="font-mono" style="font-size:.8rem;color:{{ $isChanged ? '#f87171' : 'var(--text-dim)' }};word-break:break-all;">
                                                    {{ $valOld !== '' ? $valOld : '(empty)' }}
                                                </span>
                                            @else
                                                <span class="text-muted" style="font-size:.78rem;font-style:italic;">— not present —</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($hasNew)
                                                <span class="font-mono" style="font-size:.8rem;color:{{ $isChanged ? '#4ade80' : 'var(--text-main)' }};font-weight:{{ $isChanged ? '700' : '400' }};word-break:break-all;">
                                                    {{ $valNew !== '' ? $valNew : '(empty)' }}
                                                </span>
                                            @else
                                                <span class="text-muted" style="font-size:.78rem;font-style:italic;">— removed —</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <!-- Raw JSON Technical Payload -->
        @if($log->properties && count($log->properties))
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" />
                        </svg>
                        Raw Payload JSON
                    </h3>
                </div>
                <div class="card-body">
                    <pre style="background:rgba(8,12,24,.8);border:1px solid rgba(255,255,255,.08);border-radius:var(--radius-md);padding:1rem;font-size:.78rem;color:#94a3b8;overflow-x:auto;white-space:pre-wrap;word-break:break-word;margin:0;">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            </div>
        @endif
    </div>

    <!-- Right Column: Operator Card -->
    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                    Operator Context
                </h3>
            </div>
            <div class="card-body">
                @if($log->user)
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="pay-avatar" style="background:linear-gradient(135deg,#0284c7,#0ea5e9);">
                            {{ strtoupper(substr($log->user->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-bold text-white" style="font-size:1rem;">{{ $log->user->name }}</div>
                            <span class="rd-badge badge-info" style="font-size:.73rem;margin-top:.2rem;">
                                {{ ucfirst($log->user->user_type ?? 'staff') }}
                            </span>
                        </div>
                    </div>
                    <div class="pay-detail-row">
                        <span class="pay-detail-label">Email</span>
                        <span class="pay-detail-value" style="font-size:.84rem;">{{ $log->user->email }}</span>
                    </div>
                    <div class="pay-detail-row">
                        <span class="pay-detail-label">User ID</span>
                        <span class="pay-detail-value font-mono">#{{ $log->user_id }}</span>
                    </div>
                    @if($log->user->phone)
                    <div class="pay-detail-row">
                        <span class="pay-detail-label">Contact</span>
                        <span class="pay-detail-value font-mono">{{ $log->user->phone }}</span>
                    </div>
                    @endif
                    @if($log->user->roles && $log->user->roles->count())
                    <div class="pay-detail-row">
                        <span class="pay-detail-label">Roles</span>
                        <span class="pay-detail-value">
                            @foreach($log->user->roles as $role)
                                <span class="rd-badge badge-neutral" style="font-size:.7rem;">{{ $role->name }}</span>
                            @endforeach
                        </span>
                    </div>
                    @endif
                @else
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="pay-avatar" style="background:linear-gradient(135deg,#475569,#334155);">
                            SYS
                        </div>
                        <div>
                            <div class="fw-bold text-white" style="font-size:1rem;">System Core</div>
                            <span class="rd-badge badge-neutral" style="font-size:.73rem;margin-top:.2rem;">Automated Cron / CLI</span>
                        </div>
                    </div>
                    <p class="text-muted" style="font-size:.82rem;line-height:1.4;">
                        This event was triggered automatically by system background automation, scheduler tasks, or console commands without an interactive staff session.
                    </p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
