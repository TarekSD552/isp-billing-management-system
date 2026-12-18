@extends('layouts.app')

@section('title', __('operations.technicians_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">{{ __('operations.technicians_management') }}</h1>
            <p class="page-desc" style="margin-bottom: 0;">{{ __('operations.technicians_subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.technicians.create') }}" class="rd-btn rd-btn-primary" id="add-technician-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('operations.add_technician') }}</span>
        </a>
    </div>
</div>

<!-- Search Bar -->
<div class="rd-card mb-4" style="padding: 1.25rem 1.5rem;">
    <form action="{{ route('admin.technicians.index') }}" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 260px;">
            <input type="text" name="search" class="rd-input" placeholder="{{ __('operations.search_placeholder_technicians') }}" value="{{ request('search') }}">
        </div>
        <button type="submit" class="rd-btn rd-btn-secondary">{{ __('common.search') }}</button>
        @if(request()->filled('search'))
            <a href="{{ route('admin.technicians.index') }}" class="rd-btn rd-btn-outline">{{ __('common.reset') }}</a>
        @endif
    </form>
</div>

<!-- Technicians Table -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
            {{ __('operations.technicians_overview') }}
        </h2>
        <span class="text-dim" style="font-size: 0.85rem;">{{ __('operations.total_field_staff', ['total' => $technicians->total()]) }}</span>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('operations.technician') }}</th>
                    <th>{{ __('operations.contact_and_area') }}</th>
                    <th>{{ __('operations.duty_status') }}</th>
                    <th>{{ __('operations.active_installations') }}</th>
                    <th>{{ __('operations.active_tickets') }}</th>
                    <th>{{ __('operations.completed_work') }}</th>
                    <th style="text-align: right;">{{ __('operations.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($technicians as $tech)
                @php
                    $profile = $tech->technicianProfile;
                    $status = $profile?->status ?? ($tech->status === 'active' ? 'on_duty' : 'inactive');
                @endphp
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div style="width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), var(--cyan-fiber)); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.95rem;">
                                {{ strtoupper(substr($tech->name, 0, 1)) }}
                            </div>
                            <div>
                                <a href="{{ route('admin.technicians.show', $tech) }}" style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                    {{ $tech->name }}
                                </a>
                                <div style="font-size: 0.75rem; color: var(--text-dim);">{{ $tech->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight: 600;">{{ $tech->phone }}</div>
                        <div style="font-size: 0.75rem; color: var(--cyan-fiber);">
                            {{ $profile?->area?->name ?? __('operations.all_zones_floating') }}
                        </div>
                    </td>
                    <td>
                        @if($status === 'on_duty' || $status === 'active')
                            <span class="rd-badge badge-success">
                                <span class="pulse-dot"></span> {{ __('operations.on_duty') }}
                            </span>
                        @elseif($status === 'off_duty')
                            <span class="rd-badge badge-info">{{ __('operations.off_duty') }}</span>
                        @else
                            <span class="rd-badge badge-neutral">{{ __('operations.inactive') }}</span>
                        @endif
                    </td>
                    <td>
                        @if($tech->active_installations_count > 0)
                            <span class="rd-badge badge-warning" style="font-weight: 700;">
                                {{ __('operations.active_count', ['count' => $tech->active_installations_count]) }}
                            </span>
                        @else
                            <span class="rd-badge badge-neutral">{{ __('operations.active_count', ['count' => 0]) }}</span>
                        @endif
                    </td>
                    <td>
                        @if($tech->active_complaints_count > 0)
                            <span class="rd-badge badge-danger" style="font-weight: 700;">
                                {{ __('operations.tickets_count', ['count' => $tech->active_complaints_count]) }}
                            </span>
                        @else
                            <span class="rd-badge badge-neutral">{{ __('operations.tickets_count', ['count' => 0]) }}</span>
                        @endif
                    </td>
                    <td>
                        <div style="font-size: 0.85rem; color: var(--text-main);">
                            <strong>{{ __('operations.jobs_done', ['count' => $tech->completed_installations_count + $tech->resolved_complaints_count]) }}</strong>
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-dim);">
                            {{ __('operations.installs_resolved', ['installs' => $tech->completed_installations_count, 'resolved' => $tech->resolved_complaints_count]) }}
                        </div>
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.technicians.show', $tech) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                            {{ __('operations.workload') }}
                        </a>
                        <a href="{{ route('admin.technicians.edit', $tech) }}" class="rd-btn rd-btn-outline rd-btn-sm">
                            {{ __('operations.edit') }}
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 3rem; color: var(--text-dim);">
                        {{ __('operations.no_technicians_found') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($technicians->hasPages())
    <div class="rd-card-footer">
        {{ $technicians->links() }}
    </div>
    @endif
</div>
@endsection
