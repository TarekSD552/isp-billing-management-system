@extends('layouts.app')

@section('title', __('operations.installations_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091.49.091 1.01-.07 1.503z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">{{ __('operations.installations_management') }}</h1>
            <p class="page-desc" style="margin-bottom: 0;">{{ __('operations.installations_subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.installations.create') }}" class="rd-btn rd-btn-primary" id="book-installation-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('operations.book_installation') }}</span>
        </a>
    </div>
</div>

<!-- Status Tabs Bar -->
<div style="display: flex; gap: 0.5rem; overflow-x: auto; margin-bottom: 1.5rem; padding-bottom: 0.25rem;">
    @php
        $currStatus = request('status', 'all');
        $tabs = [
            'all' => ['label' => __('operations.all_orders'), 'count' => $counts['all']],
            'pending' => ['label' => __('operations.pending'), 'count' => $counts['pending']],
            'scheduled' => ['label' => __('operations.scheduled'), 'count' => $counts['scheduled']],
            'assigned' => ['label' => __('operations.assigned'), 'count' => $counts['assigned']],
            'in_progress' => ['label' => __('operations.in_progress'), 'count' => $counts['in_progress']],
            'completed' => ['label' => __('operations.completed'), 'count' => $counts['completed']],
            'cancelled' => ['label' => __('operations.cancelled'), 'count' => $counts['cancelled']],
        ];
    @endphp

    @foreach($tabs as $key => $tab)
        <a href="{{ route('admin.installations.index', array_merge(request()->query(), ['status' => $key])) }}"
           style="text-decoration: none; padding: 0.5rem 1rem; border-radius: var(--radius-md); font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.4rem; white-space: nowrap; transition: var(--transition-base); {{ $currStatus === $key ? 'background: var(--primary); color: white; box-shadow: var(--shadow-glow);' : 'background: var(--bg-card); color: var(--text-muted); border: 1px solid var(--border-subtle);' }}">
            <span>{{ $tab['label'] }}</span>
            <span style="font-size: 0.72rem; padding: 0.1rem 0.4rem; border-radius: var(--radius-full); {{ $currStatus === $key ? 'background: rgba(255, 255, 255, 0.2); color: white;' : 'background: rgba(255, 255, 255, 0.05); color: var(--text-dim);' }}">
                {{ $tab['count'] }}
            </span>
        </a>
    @endforeach
</div>

<!-- Filters -->
<div class="rd-card mb-4" style="padding: 1.25rem 1.5rem;">
    <form action="{{ route('admin.installations.index') }}" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <input type="hidden" name="status" value="{{ request('status', 'all') }}">

        <div style="flex: 1; min-width: 240px;">
            <input type="text" name="search" class="rd-input" placeholder="{{ __('operations.search_placeholder_installations') }}" value="{{ request('search') }}">
        </div>

        <div style="min-width: 180px;">
            <select name="technician_id" class="rd-select">
                <option value="">{{ __('operations.all_technicians') }}</option>
                @foreach($technicians as $tech)
                    <option value="{{ $tech->id }}" {{ request('technician_id') == $tech->id ? 'selected' : '' }}>{{ $tech->name }}</option>
                @endforeach
            </select>
        </div>

        <div style="min-width: 160px;">
            <select name="area_id" class="rd-select">
                <option value="">{{ __('operations.all_areas') }}</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="rd-btn rd-btn-secondary">{{ __('common.filter') }}</button>
        @if(request()->hasAny(['search', 'technician_id', 'area_id']))
            <a href="{{ route('admin.installations.index', ['status' => request('status', 'all')]) }}" class="rd-btn rd-btn-outline">{{ __('common.reset') }}</a>
        @endif
    </form>
</div>

<!-- Table -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.07a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091.44.137.9.07 1.348z" />
            </svg>
            {{ __('operations.installation_orders') }}
        </h2>
        <span class="text-dim" style="font-size: 0.85rem;">{{ __('operations.showing_records', ['count' => $installations->count(), 'total' => $installations->total()]) }}</span>
    </div>

    <div class="rd-table-wrapper" style="overflow-x: auto; width: 100%; max-width: 100%; -webkit-overflow-scrolling: touch; min-width: 0;">
        <table class="rd-table" style="width: 100%; min-width: 880px;">
            <thead>
                <tr>
                    <th style="min-width: 120px; white-space: nowrap;">{{ __('operations.order_code') }}</th>
                    <th style="min-width: 170px;">{{ __('operations.subscriber_details') }}</th>
                    <th style="min-width: 140px;">{{ __('operations.area_and_package') }}</th>
                    <th style="min-width: 150px;">{{ __('operations.assigned_technician') }}</th>
                    <th style="min-width: 130px; white-space: nowrap;">{{ __('operations.scheduled_date') }}</th>
                    <th style="min-width: 100px; white-space: nowrap;">{{ __('operations.charge_bdt') }}</th>
                    <th style="min-width: 110px; white-space: nowrap;">{{ __('operations.status') }}</th>
                    <th style="min-width: 85px; text-align: right; white-space: nowrap;">{{ __('operations.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($installations as $inst)
                <tr>
                    <td style="white-space: nowrap;">
                        <a href="{{ route('admin.installations.show', $inst) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); text-decoration: none;">
                            {{ $inst->installation_code }}
                        </a>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">
                            {{ $inst->created_at->format('M d, Y') }}
                        </div>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-main);">
                            <a href="{{ route('admin.customers.show', $inst->customer) }}" style="color: inherit; text-decoration: none;">
                                {{ $inst->customer->full_name }}
                            </a>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--text-dim); white-space: nowrap;">
                            {{ $inst->customer->phone }} • {{ $inst->customer->customer_code }}
                        </div>
                    </td>
                    <td>
                        <div style="font-weight: 500;">{{ $inst->area?->name ?? 'N/A' }}</div>
                        <div style="font-size: 0.75rem; color: var(--cyan-fiber);">{{ $inst->package?->name ?? __('operations.no_package') }}</div>
                    </td>
                    <td>
                        @if($inst->technician)
                            <div style="display: flex; align-items: center; gap: 0.4rem; white-space: nowrap;">
                                <div style="width: 24px; height: 24px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 700; flex-shrink: 0;">
                                    {{ substr($inst->technician->name, 0, 1) }}
                                </div>
                                <span style="font-weight: 500;">{{ $inst->technician->name }}</span>
                            </div>
                        @else
                            <span class="rd-badge badge-neutral">{{ __('operations.unassigned') }}</span>
                        @endif
                    </td>
                    <td style="font-size: 0.85rem; white-space: nowrap;">
                        {{ $inst->scheduled_date ? $inst->scheduled_date->format('M d, Y H:i') : __('operations.unscheduled') }}
                    </td>
                    <td style="white-space: nowrap;">
                        <div style="font-weight: 700; color: var(--text-main);">৳{{ number_format($inst->installation_charge, 2) }}</div>
                        <div style="font-size: 0.72rem;">
                            @if($inst->is_charge_collected)
                                <span style="color: var(--success); font-weight: 600;">{{ __('operations.paid') }}</span>
                            @else
                                <span style="color: var(--warning);">{{ __('operations.pending') }}</span>
                            @endif
                        </div>
                    </td>
                    <td style="white-space: nowrap;">
                        @if($inst->status === 'completed')
                            <span class="rd-badge badge-success">{{ __('operations.completed') }}</span>
                        @elseif($inst->status === 'in_progress')
                            <span class="rd-badge badge-warning">
                                <span class="pulse-dot"></span> {{ __('operations.in_progress') }}
                            </span>
                        @elseif($inst->status === 'assigned')
                            <span class="rd-badge badge-info">{{ __('operations.assigned') }}</span>
                        @elseif($inst->status === 'scheduled')
                            <span class="rd-badge badge-info">{{ __('operations.scheduled') }}</span>
                        @elseif($inst->status === 'cancelled')
                            <span class="rd-badge badge-danger">{{ __('operations.cancelled') }}</span>
                        @else
                            <span class="rd-badge badge-neutral">{{ __('operations.pending') }}</span>
                        @endif
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <a href="{{ route('admin.installations.show', $inst) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="white-space: nowrap;">
                            {{ __('operations.manage') }}
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-dim);">
                        {{ __('operations.no_installations_found') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($installations->hasPages())
    <div class="rd-card-footer">
        {{ $installations->links() }}
    </div>
    @endif
</div>
@endsection
