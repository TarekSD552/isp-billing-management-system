@extends('layouts.app')

@section('title', __('areas.title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">{!! __('areas.management') !!}</h1>
            <p class="page-desc" style="margin-bottom: 0;">{{ __('areas.subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.areas.create') }}" class="rd-btn rd-btn-primary" id="add-area-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('areas.create_new') }}</span>
        </a>
    </div>
</div>

<!-- Quick Statistics Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--primary-light);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            {{ __('areas.total_areas') }}
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ $stats['total_areas'] }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            {{ __('areas.configured_service_zones') }}
        </div>
    </div>

    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--success);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            {{ __('areas.active_zones') }}
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--success); margin-top: 0.25rem;">
            {{ $stats['active_areas'] }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            {{ __('areas.online_distribution_pops') }}
        </div>
    </div>

    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid var(--cyan-fiber);">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            {{ __('areas.total_subscribers') }}
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ $stats['total_subscribers'] }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            {{ __('areas.assigned_all_zones') }}
        </div>
    </div>

    <div class="rd-card" style="padding: 1.15rem 1.25rem; border-left: 3px solid #8b5cf6;">
        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-dim); letter-spacing: 0.05em;">
            {{ __('areas.mapped_routers') }}
        </div>
        <div style="font-size: 1.75rem; font-weight: 800; font-family: var(--font-mono); color: var(--text-main); margin-top: 0.25rem;">
            {{ $stats['assigned_routers'] }}
        </div>
        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
            {{ __('areas.core_pop_gateways') }}
        </div>
    </div>
</div>

<!-- Search & Filtering Card -->
<div class="rd-card" style="margin-bottom: 1.5rem;">
    <div class="rd-card-body" style="padding: 1rem 1.25rem;">
        <form action="{{ route('admin.areas.index') }}" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <div style="flex: 2; min-width: 200px;">
                <input type="text" name="search" class="rd-input" placeholder="{{ __('areas.search_placeholder') }}" value="{{ request('search') }}">
            </div>

            <div style="flex: 1; min-width: 140px;">
                <select name="status" class="rd-select">
                    <option value="">{{ __('customers.all_statuses') }}</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('common.active') }}</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('common.inactive') }}</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 160px;">
                <select name="parent_id" class="rd-select">
                    <option value="">{{ __('common.all') }}</option>
                    <option value="primary" {{ request('parent_id') === 'primary' ? 'selected' : '' }}>Primary Zones Only</option>
                    @foreach($parentAreas as $pArea)
                        <option value="{{ $pArea->id }}" {{ request('parent_id') == $pArea->id ? 'selected' : '' }}>
                            Sub-zones of {{ $pArea->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem;">
                <button type="submit" class="rd-btn rd-btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span>{{ __('common.filter') }}</span>
                </button>
                @if(request('search') || request('status') || request('parent_id'))
                <a href="{{ route('admin.areas.index') }}" class="rd-btn rd-btn-outline">
                    {{ __('common.reset') }}
                </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Areas Table -->
<div class="rd-card">
    <div class="rd-table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('areas.area_code') }}</th>
                    <th>{{ __('areas.area_name') }}</th>
                    <th>{{ __('areas.total_customers') }}</th>
                    <th>{{ __('common.active') }}</th>
                    <th>{{ __('common.expired') }}</th>
                    <th>{{ __('areas.network_pops') }}</th>
                    <th>{{ __('common.status') }}</th>
                    <th style="text-align: right;">{{ __('common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($areas as $area)
                <tr>
                    <td style="font-family: var(--font-mono); font-weight: 700; color: var(--primary-light);">
                        <a href="{{ route('admin.areas.show', $area) }}" style="color: var(--primary-light); text-decoration: none;">
                            {{ $area->code }}
                        </a>
                    </td>
                    <td>
                        <div style="font-weight: 700; color: var(--text-main); font-size: 0.95rem;">
                            <a href="{{ route('admin.areas.show', $area) }}" style="color: var(--text-main); text-decoration: none;">
                                {{ $area->name }}
                            </a>
                        </div>
                        @if($area->parent)
                        <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem;">
                            Sub-zone of: <strong style="color: var(--primary-light);">{{ $area->parent->name }}</strong>
                        </div>
                        @else
                        <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.15rem;">
                            Primary Regional Zone
                        </div>
                        @endif
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-family: var(--font-mono); font-weight: 600;">
                            {{ $area->customers_count }} total
                        </span>
                        @if($area->children_count > 0)
                        <div style="font-size: 0.72rem; color: var(--text-dim); margin-top: 0.2rem;">
                            +{{ $area->children_count }} sub-zones
                        </div>
                        @endif
                    </td>
                    <td>
                        <span class="rd-badge badge-success" style="font-family: var(--font-mono); font-weight: 600;">
                            {{ $area->active_customers_count }} {{ __('common.active') }}
                        </span>
                    </td>
                    <td>
                        <span class="rd-badge {{ $area->expired_customers_count > 0 ? 'badge-warning' : 'badge-neutral' }}" style="font-family: var(--font-mono);">
                            {{ $area->expired_customers_count }} {{ __('common.expired') }}
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 0.4rem; font-size: 0.78rem;">
                            <span class="rd-badge badge-neutral" title="Assigned Routers">
                                {{ $area->routers_count }} Routers
                            </span>
                            <span class="rd-badge badge-neutral" title="Assigned OLTs">
                                {{ $area->olts_count }} OLTs
                            </span>
                        </div>
                    </td>
                    <td>
                        @if($area->status === 'active')
                            <span class="rd-badge badge-success"><span class="pulse-dot"></span>{{ __('common.active') }}</span>
                        @else
                            <span class="rd-badge badge-neutral">{{ __('common.inactive') }}</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 0.35rem;">
                            <a href="{{ route('admin.areas.show', $area) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.78rem;" title="{{ __('common.view') }}">
                                {{ __('common.view') }}
                            </a>
                            <a href="{{ route('admin.areas.edit', $area) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.78rem;" title="{{ __('common.edit') }}">
                                {{ __('common.edit') }}
                            </a>
                            <form action="{{ route('admin.areas.destroy', $area) }}" method="POST" onsubmit="return confirm('{{ __('common.confirm_delete') }}');" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm" style="padding: 0.25rem 0.6rem; font-size: 0.78rem;" title="{{ __('common.delete') }}">
                                    {{ __('common.delete') }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="rd-empty-state">
                            <div class="empty-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                </svg>
                            </div>
                            <div class="empty-title">{{ __('areas.no_areas_found') }}</div>
                            <p class="empty-desc">
                                @if(request('search') || request('status') || request('parent_id'))
                                    {{ __('areas.no_areas_filter_desc') }}
                                @else
                                    {{ __('areas.subtitle') }}
                                @endif
                            </p>
                            @if(request('search') || request('status') || request('parent_id'))
                                <a href="{{ route('admin.areas.index') }}" class="rd-btn rd-btn-outline rd-btn-sm">
                                    {{ __('common.reset') }}
                                </a>
                            @else
                                <a href="{{ route('admin.areas.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                                    {{ __('areas.create_new') }}
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($areas->hasPages())
    <div class="rd-card-footer">
        {{ $areas->links() }}
    </div>
    @endif
</div>
@endsection
