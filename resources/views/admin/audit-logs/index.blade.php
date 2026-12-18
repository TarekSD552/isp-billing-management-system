@extends('layouts.app')

@section('title', __('settings.audit_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
            </svg>
        </div>
        <div>
            <h1 class="rd-page-title">{{ __('settings.audit_management') }}</h1>
            <p class="rd-page-subtitle">{{ __('settings.audit_subtitle') }}</p>
        </div>
    </div>
</div>

{{-- ===== STATS KPI STRIP ===== --}}
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--primary-light);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            {{ __('settings.total_events') }}
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ number_format($stats['total_events']) }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            {{ __('settings.immutable_history') }}
        </div>
    </div>

    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--success);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            {{ __('settings.today_events') }}
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--success); margin-top: 0.25rem;">
            {{ number_format($stats['today_events']) }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            {{ __('settings.operations_today') }}
        </div>
    </div>

    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--cyan-fiber);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            {{ __('settings.staff_actors') }}
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ number_format($stats['active_actors']) }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            {{ __('settings.distinct_operators') }}
        </div>
    </div>

    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid #ec4899;">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            {{ __('settings.security_actions') }}
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: #f472b6; margin-top: 0.25rem;">
            {{ number_format($stats['security_events']) }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            {{ __('settings.security_desc') }}
        </div>
    </div>
</div>

{{-- ===== FILTER CARD ===== --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
            </svg>
            {{ __('settings.filter_audit_events') }}
        </h3>
        @if(request()->hasAny(['search','action','event','user_id','auditable_type','from','to']))
            <a href="{{ route('admin.audit-logs.index') }}" class="rd-btn" style="padding:.35rem .8rem;font-size:.78rem;background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.3);">{{ __('settings.clear_filters') }}</a>
        @endif
    </div>
    <div class="card-body">
        <style>
            @media (max-width: 640px) {
                .audit-search-group { grid-column: span 1 !important; }
            }
        </style>
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" id="audit-filter-form">
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:1rem;align-items:end;">
                <!-- Search -->
                <div class="form-group audit-search-group" style="grid-column: span 2;">
                    <label class="form-label" for="search">{{ __('settings.keyword_search') }}</label>
                    <div style="position:relative;">
                        <span style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:var(--text-dim);pointer-events:none;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                        </span>
                        <input type="text" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('settings.search_audit_placeholder') }}" style="padding-left:2.1rem;">
                    </div>
                </div>

                <!-- Action Type -->
                <div class="form-group">
                    <label class="form-label" for="action">{{ __('settings.action_event') }}</label>
                    <select id="action" name="action" class="form-control">
                        <option value="">{{ __('settings.all_events') }}</option>
                        @if(isset($actions))
                            @foreach($actions as $act)
                                <option value="{{ $act }}" {{ (request('action') === $act || request('event') === $act) ? 'selected' : '' }}>
                                    {{ ucfirst(str_replace('_', ' ', $act)) }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <!-- Entity Type -->
                <div class="form-group">
                    <label class="form-label" for="auditable_type">{{ __('settings.entity_type') }}</label>
                    <select id="auditable_type" name="auditable_type" class="form-control">
                        <option value="">{{ __('settings.all_entities') }}</option>
                        @if(isset($auditableTypes))
                            @foreach($auditableTypes as $type)
                                <option value="{{ $type }}" {{ request('auditable_type') === $type ? 'selected' : '' }}>
                                    {{ class_basename($type) }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <!-- Staff Member -->
                <div class="form-group">
                    <label class="form-label" for="user_id">{{ __('settings.staff_operator') }}</label>
                    <select id="user_id" name="user_id" class="form-control">
                        <option value="">{{ __('settings.all_operators') }}</option>
                        @if(isset($users))
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <!-- Date Range: From -->
                <div class="form-group">
                    <label class="form-label" for="from">{{ __('settings.from_date') }}</label>
                    <input type="date" id="from" name="from" value="{{ request('from') }}" class="form-control">
                </div>

                <!-- Date Range: To -->
                <div class="form-group">
                    <label class="form-label" for="to">{{ __('settings.to_date') }}</label>
                    <input type="date" id="to" name="to" value="{{ request('to') }}" class="form-control">
                </div>

                <!-- Submit Button -->
                <div class="form-group">
                    <button type="submit" class="rd-btn rd-btn-primary" style="width: 100%; justify-content: center;" id="audit-filter-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="15" height="15"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                        {{ __('settings.filter_logs') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ===== AUDIT LOG TABLE ===== --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z" />
            </svg>
            {{ __('settings.audit_events_log') }}
        </h3>
        <span class="rd-badge badge-neutral" style="font-size:.78rem;font-family:var(--font-mono);">
            {{ __('settings.recorded', ['count' => number_format($logs->total())]) }}
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('settings.timestamp') }}</th>
                        <th>{{ __('settings.operator') }}</th>
                        <th>{{ __('settings.action') }}</th>
                        <th>{{ __('settings.subject_entity') }}</th>
                        <th>{{ __('settings.description_diff') }}</th>
                        <th>{{ __('settings.network_ip') }}</th>
                        <th class="text-end">{{ __('settings.details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr class="pay-table-row" id="audit-log-{{ $log->id }}">
                            <td>
                                <span class="text-muted" style="font-size:.81rem;white-space:nowrap;">{{ $log->created_at ? $log->created_at->format('d M, Y') : '—' }}</span>
                                <span class="font-mono text-muted" style="font-size:.74rem;display:block;">{{ $log->created_at ? $log->created_at->format('h:i:s A') : '—' }}</span>
                            </td>
                            <td>
                                @if($log->user)
                                    <div class="fw-medium text-white" style="font-size:.86rem;">{{ $log->user->name }}</div>
                                    <div class="text-muted" style="font-size:.74rem;">{{ $log->user->email }}</div>
                                @else
                                    <span class="rd-badge badge-neutral" style="font-size:.72rem;">{{ __('settings.system_automated') }}</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $ac = strtolower($log->action ?? $log->event ?? '');
                                    $badgeStyle = (str_contains($ac, 'creat') || str_contains($ac, 'approv') || str_contains($ac, 'restor')) ? 'badge-approved' :
                                        ((str_contains($ac, 'delet') || str_contains($ac, 'reject') || str_contains($ac, 'suspend')) ? 'badge-rejected' :
                                        ((str_contains($ac, 'updat') || str_contains($ac, 'edit') || str_contains($ac, 'sync')) ? 'badge-pending' : 'badge-neutral'));
                                @endphp
                                <span class="rd-badge {{ $badgeStyle }}" style="font-size:.73rem;text-transform:uppercase;letter-spacing:.03em;">
                                    {{ $log->action ?? $log->event ?? 'unknown' }}
                                </span>
                            </td>
                            <td>
                                @if($log->subject_type)
                                    @if($log->subject_url)
                                        <a href="{{ $log->subject_url }}" style="color:var(--primary-light);text-decoration:none;font-weight:600;font-size:.84rem;">
                                            {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                        </a>
                                    @else
                                        <span class="text-white" style="font-size:.84rem;">{{ class_basename($log->subject_type) }}</span>
                                        @if($log->subject_id)
                                            <span class="font-mono text-muted" style="font-size:.73rem;display:block;">#{{ $log->subject_id }}</span>
                                        @endif
                                    @endif
                                @else
                                    <span class="text-muted" style="font-size:.82rem;">System Core</span>
                                @endif
                            </td>
                            <td>
                                <span class="text-muted" style="font-size:.83rem;">{{ Str::limit($log->description ?? $log->event ?? '—', 65) }}</span>
                            </td>
                            <td>
                                <span class="font-mono text-muted" style="font-size:.79rem;">{{ $log->ip_address ?? '127.0.0.1' }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.audit-logs.show', $log) }}" class="rd-btn" style="padding:.3rem .65rem;font-size:.76rem;background:rgba(99,102,241,.1);color:#a5b4fc;border:1px solid rgba(99,102,241,.3);" title="Inspect Audit Event #{{ $log->id }}">
                                    {{ __('settings.details') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding:3rem 1.5rem;">
                                <div class="empty-state">
                                    <div class="empty-state-icon text-muted mb-3">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="42" height="42">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.3" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                                        </svg>
                                    </div>
                                    <h4 class="text-white mb-1">{{ __('settings.no_logs_found') }}</h4>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($logs->hasPages())
        <div class="card-footer" style="padding:.85rem 1.25rem;">
            {{ $logs->appends(request()->query())->links() }}
        </div>
    @endif
</div>
@endsection
