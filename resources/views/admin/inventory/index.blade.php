@extends('layouts.app')

@section('title', __('operations.inventory_title'))

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">{{ __('operations.inventory_management') }}</h1>
            <p class="page-desc" style="margin-bottom: 0;">{{ __('operations.inventory_subtitle') }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.inventory.create') }}" class="rd-btn rd-btn-primary" id="add-asset-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('operations.register_asset') }}</span>
        </a>
    </div>
</div>

<!-- Metrics Cards -->
<div class="stat-grid mb-4">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('operations.catalogued_items') }}</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $counts['total_items'] }}</div>
        <div class="stat-subtext">{{ __('operations.product_skus') }}</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('operations.in_stock') }}</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color: var(--success);">{{ $counts['in_stock'] }}</div>
        <div class="stat-subtext">{{ __('operations.available_for_dispatch') }}</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('operations.low_stock_out') }}</span>
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color: var(--warning);">
            {{ $counts['low_stock'] }} / <span style="color: var(--danger);">{{ $counts['out_of_stock'] }}</span>
        </div>
        <div class="stat-subtext">{{ __('operations.requires_procurement') }}</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('operations.active_deployments') }}</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">{{ $counts['total_assigned'] }}</div>
        <div class="stat-subtext">{{ __('operations.assigned_clients_field') }}</div>
    </div>
</div>

<!-- Filters -->
<div class="rd-card mb-4" style="padding: 1.25rem 1.5rem;">
    <form action="{{ route('admin.inventory.index') }}" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 240px;">
            <input type="text" name="search" class="rd-input" placeholder="{{ __('operations.search_placeholder_inventory') }}" value="{{ request('search') }}">
        </div>

        <div style="min-width: 170px;">
            <select name="category" class="rd-select">
                <option value="">{{ __('operations.all_categories') }}</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <div style="min-width: 150px;">
            <select name="status" class="rd-select">
                <option value="">{{ __('operations.all_statuses') }}</option>
                <option value="in_stock" {{ request('status') === 'in_stock' ? 'selected' : '' }}>{{ __('operations.in_stock') }}</option>
                <option value="low_stock" {{ request('status') === 'low_stock' ? 'selected' : '' }}>{{ __('operations.low_stock_thresh') }}</option>
                <option value="out_of_stock" {{ request('status') === 'out_of_stock' ? 'selected' : '' }}>{{ __('operations.out_of_stock') }}</option>
            </select>
        </div>

        <button type="submit" class="rd-btn rd-btn-secondary">{{ __('common.filter') }}</button>
        @if(request()->hasAny(['search', 'category', 'status']))
            <a href="{{ route('admin.inventory.index') }}" class="rd-btn rd-btn-outline">{{ __('common.reset') }}</a>
        @endif
    </form>
</div>

<!-- Items Table -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
            </svg>
            {{ __('operations.equipment_inventory') }}
        </h2>
        <span class="text-dim" style="font-size: 0.85rem;">{{ __('operations.showing_items', ['count' => $items->count(), 'total' => $items->total()]) }}</span>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('operations.item_code_sku') }}</th>
                    <th>{{ __('operations.equipment_name') }}</th>
                    <th>{{ __('operations.category') }}</th>
                    <th>{{ __('operations.available_stock') }}</th>
                    <th>{{ __('operations.assigned_in_use') }}</th>
                    <th>{{ __('operations.purchase_price') }}</th>
                    <th>{{ __('operations.status') }}</th>
                    <th style="text-align: right;">{{ __('operations.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                <tr>
                    <td>
                        <a href="{{ route('admin.inventory.show', $item) }}" style="font-family: var(--font-mono); font-weight: 700; color: var(--cyan-fiber); text-decoration: none;">
                            {{ $item->item_code }}
                        </a>
                        <div style="font-size: 0.72rem; color: var(--text-dim);">
                            {{ $item->is_serialized ? __('operations.serialized_tracked') : __('operations.bulk_asset') }}
                        </div>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-main);">
                            <a href="{{ route('admin.inventory.show', $item) }}" style="color: inherit; text-decoration: none;">
                                {{ $item->name }}
                            </a>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">
                            {{ $item->brand }} {{ $item->model ? "• {$item->model}" : '' }}
                        </div>
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral">{{ $item->category }}</span>
                    </td>
                    <td>
                        <strong style="font-size: 1.05rem; color: {{ $item->available_quantity > 0 ? 'var(--success)' : 'var(--danger)' }};">
                            {{ $item->available_quantity }}
                        </strong>
                        <span style="font-size: 0.8rem; color: var(--text-dim);">{{ $item->unit }}</span>
                    </td>
                    <td>
                        <strong style="color: var(--text-main);">{{ $item->assigned_quantity }}</strong>
                        <span style="font-size: 0.8rem; color: var(--text-dim);">{{ $item->unit }}</span>
                    </td>
                    <td>
                        ৳{{ number_format($item->purchase_price, 2) }}
                    </td>
                    <td>
                        @if($item->status === 'in_stock')
                            <span class="rd-badge badge-success">{{ __('operations.in_stock') }}</span>
                        @elseif($item->status === 'low_stock')
                            <span class="rd-badge badge-warning">{{ __('operations.low_stock') }}</span>
                        @else
                            <span class="rd-badge badge-danger">{{ __('operations.out_of_stock') }}</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.inventory.show', $item) }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                            {{ __('operations.stock_ledger') }}
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-dim);">
                        {{ __('operations.no_inventory_found') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($items->hasPages())
    <div class="rd-card-footer">
        {{ $items->links() }}
    </div>
    @endif
</div>
@endsection
