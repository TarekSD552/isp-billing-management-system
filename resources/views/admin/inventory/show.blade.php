@extends('layouts.app')

@section('title', $inventory->name . ' - Inventory Details')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <h1 class="page-title" style="margin-bottom: 0;">{{ $inventory->name }}</h1>
                @if($inventory->status === 'in_stock')
                    <span class="rd-badge badge-success">In Stock</span>
                @elseif($inventory->status === 'low_stock')
                    <span class="rd-badge badge-warning">Low Stock</span>
                @else
                    <span class="rd-badge badge-danger">Out of Stock</span>
                @endif
                @if($inventory->is_serialized)
                    <span class="rd-badge badge-primary" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="13" height="13">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                        </svg>
                        Serial / MAC Tracked
                    </span>
                @endif
            </div>
            <p class="page-desc" style="margin-top: 0.25rem; margin-bottom: 0;">
                SKU: <strong style="font-family: var(--font-mono); color: var(--cyan-fiber, #06b6d4);">{{ $inventory->item_code }}</strong> 
                | Category: {{ $inventory->category }} 
                | Brand: {{ $inventory->brand ?: 'N/A' }} 
                | Model: {{ $inventory->model ?: 'N/A' }}
            </p>
        </div>
    </div>

    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <button type="button" class="rd-btn rd-btn-primary" onclick="openModal('stockInModal')">
            + Stock In
        </button>
        <button type="button" class="rd-btn rd-btn-secondary" onclick="openModal('assignModal')">
            Assign Equipment
        </button>
        <button type="button" class="rd-btn rd-btn-outline" onclick="openModal('stockOutModal')">
            Stock Out
        </button>
        <button type="button" class="rd-btn rd-btn-outline" style="color: var(--danger); border-color: rgba(239, 68, 68, 0.4);" onclick="openModal('markDamagedModal')">
            Mark Damaged
        </button>
        @if($inventory->damaged_quantity > 0 || ($inventory->is_serialized && $inventory->devices->where('status', 'damaged')->count() > 0))
        <button type="button" class="rd-btn rd-btn-outline" style="color: var(--success); border-color: rgba(34, 197, 94, 0.4);" onclick="openModal('repairModal')">
            Restore Repaired
        </button>
        @endif
        <a href="{{ route('admin.inventory.edit', $inventory) }}" class="rd-btn rd-btn-outline">Edit</a>
    </div>
</div>

@if($inventory->is_serialized && $inventory->unregistered_count > 0)
<!-- Legacy Stock Reconciliation Alert -->
<div style="background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 8px; padding: 1.1rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.85rem;">
        <div style="color: #f59e0b; display: flex; align-items: center;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="26" height="26">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <div>
            <strong style="color: #f59e0b; font-size: 0.95rem;">Legacy Tracked Units Require Identification</strong>
            <p style="margin: 0.2rem 0 0 0; font-size: 0.83rem; color: var(--text-muted);">
                This item has <strong style="color: var(--text-main);">{{ $inventory->unregistered_count }}</strong> tracked {{ $inventory->unregistered_count === 1 ? 'unit' : 'units' }} in stock created before individual physical device registration. Register Serial/MAC identities to enable exact device tracking.
            </p>
        </div>
    </div>
    <button type="button" class="rd-btn rd-btn-warning rd-btn-sm" onclick="openModal('reconcileModal')">
        Register Serial / MAC ({{ $inventory->unregistered_count }} Remaining)
    </button>
</div>
@endif

<!-- Stock Quantities KPI Cards -->
<div class="stat-grid mb-4">
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Available in Stock</span>
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color: {{ $inventory->available_quantity > 0 ? 'var(--success)' : 'var(--danger)' }};">
            {{ $inventory->available_quantity }} <span style="font-size: 0.9rem; font-weight: 500;">{{ $inventory->unit }}</span>
        </div>
        <div class="stat-subtext">Ready for immediate dispatch</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Assigned / In Use</span>
            <div class="stat-icon cyan">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 002.25-2.25V5.25a2.25 2.25 0 00-2.25-2.25H6.75A2.25 2.25 0 004.5 5.25v13.5A2.25 2.25 0 006.75 21z" />
                </svg>
            </div>
        </div>
        <div class="stat-value">
            {{ $inventory->assigned_quantity }} <span style="font-size: 0.9rem; font-weight: 500;">{{ $inventory->unit }}</span>
        </div>
        <div class="stat-subtext">Currently deployed in field</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Damaged / Defective</span>
            <div class="stat-icon danger">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="color: var(--danger);">
            {{ $inventory->damaged_quantity }} <span style="font-size: 0.9rem; font-weight: 500;">{{ $inventory->unit }}</span>
        </div>
        <div class="stat-subtext">Written off / defective</div>
    </div>

    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">Purchase Price</span>
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <div class="stat-value" style="font-size: 1.4rem;">
            ৳{{ number_format($inventory->purchase_price, 2) }}
        </div>
        <div class="stat-subtext">Selling: ৳{{ number_format($inventory->selling_price, 2) }}</div>
    </div>
</div>

@if($inventory->is_serialized)
<!-- Tracked Devices (Serialized Units) -->
<div class="rd-card mb-4">
    <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
            </svg>
            Tracked Physical Devices ({{ $inventory->devices->count() }} Registered)
        </h2>
        <div style="font-size: 0.8rem; color: var(--text-muted); display: flex; gap: 0.85rem; flex-wrap: wrap;">
            <span><strong style="color: var(--success);">{{ $inventory->devices->where('status', 'in_stock')->count() }}</strong> In Stock</span>
            <span><strong style="color: var(--cyan-fiber, #06b6d4);">{{ $inventory->devices->where('status', 'assigned')->count() }}</strong> Assigned</span>
            <span><strong style="color: var(--danger);">{{ $inventory->devices->where('status', 'damaged')->count() }}</strong> Damaged</span>
            <span><strong style="color: var(--text-muted);">{{ $inventory->devices->where('status', 'stocked_out')->count() }}</strong> Stocked Out</span>
        </div>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Serial Number (S/N)</th>
                    <th>MAC Address</th>
                    <th>Status</th>
                    <th>Current Assignee</th>
                    <th>Assigned Date</th>
                    <th>Notes</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inventory->devices as $idx => $device)
                <tr>
                    <td style="font-size: 0.82rem; color: var(--text-muted);">{{ $idx + 1 }}</td>
                    <td>
                        <strong style="font-family: var(--font-mono); color: var(--cyan-fiber, #06b6d4);">
                            {{ $device->serial_number }}
                        </strong>
                    </td>
                    <td>
                        @if($device->mac_address)
                            <span style="font-family: var(--font-mono); font-size: 0.85rem; color: var(--text-main);">{{ $device->mac_address }}</span>
                        @else
                            <span style="color: var(--text-dim); font-size: 0.82rem;">None</span>
                        @endif
                    </td>
                    <td>
                        @if($device->status === 'in_stock')
                            <span class="rd-badge badge-success">In Stock</span>
                        @elseif($device->status === 'assigned')
                            <span class="rd-badge badge-info">Assigned</span>
                        @elseif($device->status === 'damaged')
                            <span class="rd-badge badge-danger">Damaged</span>
                        @elseif($device->status === 'stocked_out')
                            <span class="rd-badge badge-neutral">Stocked Out</span>
                        @else
                            <span class="rd-badge badge-neutral">{{ ucfirst($device->status) }}</span>
                        @endif
                    </td>
                    <td>
                        @if($device->currentAssignment && $device->currentAssignment->assignee)
                            <div>
                                <span class="rd-badge badge-neutral" style="font-size: 0.7rem; margin-right: 0.25rem;">{{ class_basename($device->currentAssignment->assignee_type) }}</span>
                                <strong>{{ $device->currentAssignment->assignee->name ?? $device->currentAssignment->assignee->full_name ?? ($device->currentAssignment->assignee->installation_code ?? 'ID #' . $device->currentAssignment->assignee_id) }}</strong>
                            </div>
                        @else
                            <span style="color: var(--text-dim); font-size: 0.82rem;">—</span>
                        @endif
                    </td>
                    <td style="font-size: 0.82rem; color: var(--text-muted);">
                        {{ $device->currentAssignment?->assigned_at ? $device->currentAssignment->assigned_at->format('M d, Y') : '—' }}
                    </td>
                    <td style="font-size: 0.8rem; color: var(--text-muted);">
                        {{ $device->notes ?: '—' }}
                    </td>
                    <td style="text-align: right;">
                        @if($device->status === 'in_stock')
                            <button type="button" class="rd-btn rd-btn-outline rd-btn-xs" style="color: var(--danger); border-color: rgba(239, 68, 68, 0.4);" onclick="openMarkDamagedForDevice({{ $device->id }})">
                                Mark Damaged
                            </button>
                        @elseif($device->status === 'damaged')
                            <button type="button" class="rd-btn rd-btn-outline rd-btn-xs" style="color: var(--success); border-color: rgba(34, 197, 94, 0.4);" onclick="openRepairModalForDevice({{ $device->id }})">
                                Mark Repaired
                            </button>
                        @elseif($device->status === 'assigned')
                            <span class="text-dim" style="font-size: 0.78rem;">In Field</span>
                        @elseif($device->status === 'stocked_out')
                            <span class="text-dim" style="font-size: 0.78rem;">Stocked Out</span>
                        @else
                            <span class="text-dim" style="font-size: 0.78rem;">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-dim);">
                        No physical device identities recorded yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Active Equipment Deployments -->
<div class="rd-card mb-4">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
            </svg>
            Active Equipment Assignments
        </h2>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Serial / Identifier</th>
                    <th>Assignee Type</th>
                    <th>Assignee Name / Details</th>
                    <th>Assigned Date</th>
                    <th>Assigned By</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inventory->assignments as $assign)
                <tr>
                    <td>
                        <strong style="font-family: var(--font-mono); color: var(--cyan-fiber, #06b6d4);">
                            {{ $assign->serial_number ?: 'Bulk Non-Serial' }}
                        </strong>
                        @if($assign->mac_address)
                            <div style="font-size: 0.72rem; color: var(--text-dim);">MAC: {{ $assign->mac_address }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral">{{ class_basename($assign->assignee_type) }}</span>
                    </td>
                    <td>
                        @if($assign->assignee)
                            <strong>{{ $assign->assignee->name ?? $assign->assignee->full_name ?? ($assign->assignee->installation_code ?? 'ID #' . $assign->assignee_id) }}</strong>
                        @else
                            <span class="text-dim">Entity #{{ $assign->assignee_id }}</span>
                        @endif
                    </td>
                    <td style="font-size: 0.85rem;">{{ $assign->assigned_at ? $assign->assigned_at->format('M d, Y') : '—' }}</td>
                    <td style="font-size: 0.82rem; color: var(--text-muted);">{{ $assign->assigner?->name ?? 'System' }}</td>
                    <td>
                        @if($assign->status === 'active')
                            <span class="rd-badge badge-success">Active</span>
                        @elseif($assign->status === 'returned')
                            <span class="rd-badge badge-neutral">Returned</span>
                        @else
                            <span class="rd-badge badge-danger">{{ ucfirst($assign->status) }}</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($assign->status === 'active')
                            <form action="{{ route('admin.equipment.return', $assign) }}" method="POST" onsubmit="return confirm('Return this equipment to available inventory?');" style="display: inline;">
                                @csrf
                                <button type="submit" class="rd-btn rd-btn-outline rd-btn-sm">
                                    Return to Stock
                                </button>
                            </form>
                        @else
                            <span class="text-dim" style="font-size: 0.78rem;">Archived</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-dim);">
                        No assignments recorded for this item.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Stock Movement Ledger Table -->
<div class="rd-card">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Stock Movement History
        </h2>
    </div>

    <div class="rd-table-wrapper">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Unit Cost</th>
                    <th>Total Value</th>
                    <th>Performed By</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inventory->transactions as $txn)
                <tr>
                    <td style="font-size: 0.85rem;">{{ $txn->created_at->format('M d, Y H:i') }}</td>
                    <td>
                        @if($txn->transaction_type === 'stock_in')
                            <span class="rd-badge badge-success">+ Stock In</span>
                        @elseif($txn->transaction_type === 'stock_out')
                            <span class="rd-badge badge-warning">- Stock Out</span>
                        @elseif($txn->transaction_type === 'assigned')
                            <span class="rd-badge badge-info">Assigned</span>
                        @elseif($txn->transaction_type === 'returned')
                            <span class="rd-badge badge-success">Returned</span>
                        @elseif($txn->transaction_type === 'damaged')
                            <span class="rd-badge badge-danger">Damaged</span>
                        @elseif($txn->transaction_type === 'repaired')
                            <span class="rd-badge badge-success">Repaired</span>
                        @else
                            <span class="rd-badge badge-neutral">{{ ucfirst($txn->transaction_type) }}</span>
                        @endif
                    </td>
                    <td>
                        <strong style="font-family: var(--font-mono);">{{ $txn->quantity }}</strong> {{ $inventory->unit }}
                    </td>
                    <td>৳{{ number_format($txn->unit_price, 2) }}</td>
                    <td>৳{{ number_format($txn->total_price, 2) }}</td>
                    <td>{{ $txn->performer?->name ?? 'System' }}</td>
                    <td style="font-size: 0.82rem; color: var(--text-muted);">{{ $txn->notes ?: '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-dim);">
                        No stock transactions recorded yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Stock In -->
<div id="stockInModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 580px; width: 100%; max-height: 90vh; display: flex; flex-direction: column;">
        <div class="rd-card-header">
            <h3 class="rd-card-title">+ Stock In: {{ $inventory->name }}</h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="closeModal('stockInModal')">✕</button>
        </div>
        <form action="{{ route('admin.inventory.transaction', $inventory) }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden;">
            @csrf
            <input type="hidden" name="transaction_type" value="stock_in">
            <div class="rd-card-body" style="overflow-y: auto;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div>
                        <label class="rd-label">Quantity to Add ({{ $inventory->unit }}) <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="quantity" id="stockInQtyInput" class="rd-input" min="1" value="1" required>
                    </div>
                    <div>
                        <label class="rd-label">Unit Purchase Price (BDT)</label>
                        <input type="number" step="0.01" name="unit_price" class="rd-input" value="{{ $inventory->purchase_price }}">
                    </div>
                </div>

                @if($inventory->is_serialized)
                <div id="stockInDevicesContainer" style="margin-bottom: 1rem; background: var(--bg-hover, rgba(255, 255, 255, 0.03)); border: 1px solid var(--border-color); border-radius: 8px; padding: 1rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem;">
                        <h4 style="font-size: 0.88rem; font-weight: 600; margin: 0; color: var(--text-main);">
                            Physical Device S/N & MAC
                        </h4>
                        <span id="stockInDeviceCountBadge" class="rd-badge badge-primary">1 Device</span>
                    </div>
                    <div id="stockInDeviceRows" style="display: flex; flex-direction: column; gap: 0.6rem; max-height: 250px; overflow-y: auto; padding-right: 0.25rem;">
                        <!-- dynamic rows -->
                    </div>
                </div>
                @endif

                <div>
                    <label class="rd-label">Transaction Notes / Supplier Invoice</label>
                    <textarea name="notes" class="rd-textarea" rows="2" placeholder="Purchase invoice number, supplier batch..."></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('stockInModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Add to Stock</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Stock Out -->
<div id="stockOutModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 550px; width: 100%; max-height: 90vh; display: flex; flex-direction: column;">
        <div class="rd-card-header">
            <h3 class="rd-card-title">- Stock Out: {{ $inventory->name }}</h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="closeModal('stockOutModal')">✕</button>
        </div>
        <form action="{{ route('admin.inventory.transaction', $inventory) }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden;">
            @csrf
            <input type="hidden" name="transaction_type" value="stock_out">
            <div class="rd-card-body" style="overflow-y: auto;">
                @if($inventory->is_serialized)
                    @if($inventory->inStockDevices->count() > 0)
                    <div style="margin-bottom: 1rem;">
                        <label class="rd-label">Select Physical Device(s) to Remove <span style="color: var(--danger);">*</span></label>
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0; margin-bottom: 0.5rem;">
                            Only devices currently in stock can be stocked out.
                        </p>
                        <input type="hidden" name="quantity" id="stockOutQtySerialized" value="0">
                        <div style="display: flex; flex-direction: column; gap: 0.5rem; max-height: 220px; overflow-y: auto; background: var(--bg-hover, rgba(255, 255, 255, 0.02)); border: 1px solid var(--border-color); border-radius: 6px; padding: 0.75rem;">
                            @foreach($inventory->inStockDevices as $dev)
                            <label style="display: flex; align-items: center; gap: 0.65rem; padding: 0.45rem 0.65rem; border-radius: 4px; cursor: pointer; background: var(--card-bg, #1e293b); border: 1px solid var(--border-color);">
                                <input type="checkbox" name="device_ids[]" value="{{ $dev->id }}" class="stock-out-dev-cb" onchange="updateStockOutCount()">
                                <div style="display: flex; flex-direction: column;">
                                    <span style="font-family: var(--font-mono); font-size: 0.88rem; font-weight: 600; color: var(--cyan-fiber, #06b6d4);">
                                        S/N: {{ $dev->serial_number }}
                                    </span>
                                    @if($dev->mac_address)
                                    <span style="font-family: var(--font-mono); font-size: 0.75rem; color: var(--text-muted);">
                                        MAC: {{ $dev->mac_address }}
                                    </span>
                                    @endif
                                </div>
                            </label>
                            @endforeach
                        </div>
                        <div style="margin-top: 0.5rem; font-size: 0.82rem; color: var(--text-muted);">
                            Selected: <strong id="stockOutSelectedCount" style="color: var(--primary-light);">0</strong> {{ $inventory->unit }}
                        </div>
                    </div>
                    @else
                    <div style="margin-bottom: 1rem; padding: 1rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 6px; color: var(--danger); font-size: 0.88rem;">
                        No physical devices are currently in stock to remove.
                    </div>
                    @endif
                @else
                    <div style="margin-bottom: 1rem;">
                        <label class="rd-label">Quantity to Remove (Available: {{ $inventory->available_quantity }} {{ $inventory->unit }}) <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="quantity" class="rd-input" min="1" max="{{ $inventory->available_quantity }}" value="1" required>
                    </div>
                @endif

                <div>
                    <label class="rd-label">Reason / Notes <span style="color: var(--danger);">*</span></label>
                    <textarea name="notes" class="rd-textarea" rows="2" placeholder="Internal use, office setup, testing..." required></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('stockOutModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary" @if($inventory->is_serialized && $inventory->inStockDevices->count() === 0) disabled @endif>Remove from Stock</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Assign Equipment -->
<div id="assignModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 520px; width: 100%;">
        <div class="rd-card-header">
            <h3 class="rd-card-title">Assign Equipment</h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="closeModal('assignModal')">✕</button>
        </div>
        <form action="{{ route('admin.inventory.assign', $inventory) }}" method="POST">
            @csrf
            <div class="rd-card-body">
                <div style="margin-bottom: 1rem;">
                    <label class="rd-label">Assignee Target Type <span style="color: var(--danger);">*</span></label>
                    <select name="assignee_type" id="assigneeTypeSelect" class="rd-select" onchange="toggleAssigneeFields(this.value)" required>
                        <option value="customer">Customer</option>
                        <option value="technician">Field Technician</option>
                        <option value="installation">Installation Order</option>
                        <option value="area">Coverage Area / Pop</option>
                    </select>
                </div>

                <div id="customerPicker" style="margin-bottom: 1rem;">
                    <label class="rd-label">Select Customer</label>
                    <select name="customer_target" class="rd-select">
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->full_name }} ({{ $c->customer_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div id="technicianPicker" style="margin-bottom: 1rem; display: none;">
                    <label class="rd-label">Select Technician</label>
                    <select name="technician_target" class="rd-select">
                        @foreach($technicians as $t)
                            <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->phone }})</option>
                        @endforeach
                    </select>
                </div>

                <div id="installationPicker" style="margin-bottom: 1rem; display: none;">
                    <label class="rd-label">Select Installation Order</label>
                    <select name="installation_target" class="rd-select">
                        @foreach($installations as $inst)
                            <option value="{{ $inst->id }}">{{ $inst->installation_code }} - {{ $inst->customer->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="areaPicker" style="margin-bottom: 1rem; display: none;">
                    <label class="rd-label">Select Coverage Area</label>
                    <select name="area_target" class="rd-select">
                        @foreach($areas as $a)
                            <option value="{{ $a->id }}">{{ $a->name }}</option>
                        @endforeach
                    </select>
                </div>

                <input type="hidden" name="assignee_id" id="assigneeIdInput" value="{{ $customers->first()?->id }}">

                @if($inventory->is_serialized)
                <div style="margin-bottom: 1rem;">
                    <label class="rd-label">Select Physical Device from Stock <span style="color: var(--danger);">*</span></label>
                    @if($inventory->inStockDevices->count() > 0)
                    <select name="device_id" id="assignDeviceIdSelect" class="rd-select" required onchange="handleDeviceSelectChange(this)">
                        <option value="">-- Choose Available Physical Device --</option>
                        @foreach($inventory->inStockDevices as $dev)
                            <option value="{{ $dev->id }}" data-sn="{{ $dev->serial_number }}" data-mac="{{ $dev->mac_address }}">
                                S/N: {{ $dev->serial_number }} @if($dev->mac_address) | MAC: {{ $dev->mac_address }} @endif
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="serial_number" id="assignSelectedSn">
                    <input type="hidden" name="mac_address" id="assignSelectedMac">
                    @else
                    <div style="padding: 0.75rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 6px; color: var(--danger); font-size: 0.85rem; margin-bottom: 0.5rem;">
                        No physical devices are currently in stock for assignment.
                    </div>
                    @endif
                </div>
                @else
                <div style="margin-bottom: 1rem;">
                    <label class="rd-label">Serial Number (Optional for bulk)</label>
                    <input type="text" name="serial_number" class="rd-input" placeholder="Device serial number">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label class="rd-label">MAC Address (Optional)</label>
                    <input type="text" name="mac_address" class="rd-input" placeholder="e.g. AA:BB:CC:DD:EE:FF">
                </div>
                @endif

                <div>
                    <label class="rd-label">Assignment Notes</label>
                    <textarea name="notes" class="rd-textarea" rows="2" placeholder="Handover confirmation, drop cable length, remarks..."></textarea>
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('assignModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary" @if($inventory->is_serialized && $inventory->inStockDevices->count() === 0) disabled @endif>Confirm Assignment</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Mark Damaged -->
<div id="markDamagedModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 540px; width: 100%; max-height: 90vh; display: flex; flex-direction: column;">
        <div class="rd-card-header" style="border-bottom: 1px solid rgba(239, 68, 68, 0.3);">
            <h3 class="rd-card-title" style="color: var(--danger); display: flex; align-items: center; gap: 0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                Mark Equipment Damaged / Defective
            </h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="closeModal('markDamagedModal')">✕</button>
        </div>
        <form action="{{ route('admin.inventory.transaction', $inventory) }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden;">
            @csrf
            <input type="hidden" name="transaction_type" value="damaged">
            <div class="rd-card-body" style="overflow-y: auto;">
                @if($inventory->is_serialized)
                    @if($inventory->inStockDevices->count() > 0)
                    <div style="margin-bottom: 1rem;">
                        <label class="rd-label">Select Physical Device from Stock <span style="color: var(--danger);">*</span></label>
                        <select name="device_id" id="markDamagedDeviceIdSelect" class="rd-select" required>
                            <option value="">-- Choose In-Stock Physical Device --</option>
                            @foreach($inventory->inStockDevices as $dev)
                                <option value="{{ $dev->id }}">
                                    S/N: {{ $dev->serial_number }} @if($dev->mac_address) | MAC: {{ $dev->mac_address }} @endif
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="quantity" value="1">
                        <span style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.25rem; display: block;">Only devices currently in stock can be marked damaged. (Assigned units must be returned first).</span>
                    </div>
                    @else
                    <div style="padding: 0.75rem 1rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 6px; color: var(--danger); font-size: 0.85rem; margin-bottom: 1rem;">
                        No physical devices are currently in stock to mark as damaged. (Devices assigned in the field must be returned to stock first).
                    </div>
                    @endif
                @else
                    <div style="margin-bottom: 1rem;">
                        <label class="rd-label">Quantity to Mark Damaged (Available: {{ $inventory->available_quantity }} {{ $inventory->unit }}) <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="quantity" class="rd-input" min="1" max="{{ $inventory->available_quantity }}" value="1" required>
                    </div>
                @endif

                <div style="margin-bottom: 0.5rem;">
                    <label class="rd-label">Defect Reason / Failure Description <span style="color: var(--danger);">*</span></label>
                    <textarea name="notes" id="markDamagedNotes" class="rd-textarea" rows="2" placeholder="e.g. Optical port damaged, power surge, broken casing, hardware failure..." required></textarea>
                </div>

                <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.5rem 0 0 0;">
                    Marking this equipment as damaged moves it out of Available Stock into the Damaged/Defective count. The physical device identity and complete audit history remain permanently traceable.
                </p>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('markDamagedModal')">Cancel</button>
                <button type="submit" class="rd-btn" style="background: var(--danger); color: #fff; border: none; font-weight: 500;" @if($inventory->is_serialized && $inventory->inStockDevices->count() === 0) disabled @endif>
                    Confirm Damaged
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Mark Repaired / Restore to Stock -->
<div id="repairModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 540px; width: 100%; max-height: 90vh; display: flex; flex-direction: column;">
        <div class="rd-card-header" style="border-bottom: 1px solid rgba(34, 197, 94, 0.3);">
            <h3 class="rd-card-title" style="color: var(--success); display: flex; align-items: center; gap: 0.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Restore Repaired Equipment to Stock
            </h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="closeModal('repairModal')">✕</button>
        </div>
        <form action="{{ route('admin.inventory.repair', $inventory) }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden;">
            @csrf
            <div class="rd-card-body" style="overflow-y: auto;">
                @if($inventory->is_serialized)
                    @if($inventory->devices->where('status', 'damaged')->count() > 0)
                    <div style="margin-bottom: 1rem;">
                        <label class="rd-label">Select Damaged Device to Restore <span style="color: var(--danger);">*</span></label>
                        <select name="device_id" id="repairDeviceIdSelect" class="rd-select" required>
                            <option value="">-- Choose Damaged Physical Device --</option>
                            @foreach($inventory->devices->where('status', 'damaged') as $dev)
                                <option value="{{ $dev->id }}">
                                    S/N: {{ $dev->serial_number }} @if($dev->mac_address) | MAC: {{ $dev->mac_address }} @endif
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="quantity" value="1">
                    </div>
                    @else
                    <div style="padding: 0.75rem 1rem; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 6px; color: #f59e0b; font-size: 0.85rem; margin-bottom: 1rem;">
                        No physical devices are currently recorded as damaged for this item.
                    </div>
                    @endif
                @else
                    <div style="margin-bottom: 1rem;">
                        <label class="rd-label">Quantity Repaired / Restored (Damaged: {{ $inventory->damaged_quantity }} {{ $inventory->unit }}) <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="quantity" class="rd-input" min="1" max="{{ $inventory->damaged_quantity }}" value="1" required>
                    </div>
                @endif

                <div style="margin-bottom: 0.5rem;">
                    <label class="rd-label">Repair / Resolution Details <span style="color: var(--danger);">*</span></label>
                    <textarea name="notes" class="rd-textarea" rows="2" placeholder="e.g. Optical connector cleaned, vendor warranty replacement completed, firmware reflashed..." required></textarea>
                </div>

                <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0.5rem 0 0 0;">
                    Restoring this equipment decreases Damaged count and increases Available in Stock. The physical device will become immediately available for assignment.
                </p>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('repairModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary" @if($inventory->is_serialized && $inventory->devices->where('status', 'damaged')->count() === 0) disabled @endif>
                    Restore to Available Stock
                </button>
            </div>
        </form>
    </div>
</div>

@if($inventory->is_serialized && $inventory->unregistered_count > 0)
<!-- Modal: Reconcile Legacy Serialized Units -->
<div id="reconcileModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(8px); z-index: 999; align-items: center; justify-content: center; padding: 1.5rem;">
    <div class="rd-card" style="max-width: 600px; width: 100%; max-height: 85vh; display: flex; flex-direction: column;">
        <div class="rd-card-header">
            <h3 class="rd-card-title">Register Physical Device Identities</h3>
            <button type="button" class="rd-btn rd-btn-outline rd-btn-sm" onclick="closeModal('reconcileModal')">✕</button>
        </div>
        <form action="{{ route('admin.inventory.reconcile', $inventory) }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden;">
            @csrf
            <div class="rd-card-body" style="overflow-y: auto;">
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0; margin-bottom: 1rem;">
                    Please enter the physical Serial Number and optional MAC Address for each of the <strong>{{ $inventory->unregistered_count }}</strong> existing {{ $inventory->unregistered_count === 1 ? 'unit' : 'units' }}.
                </p>
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @for($i = 0; $i < $inventory->unregistered_count; $i++)
                    <div style="display: grid; grid-template-columns: 80px 1fr 1fr; gap: 0.75rem; align-items: center; background: var(--card-bg, #1e293b); padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: 6px;">
                        <span style="font-weight: 600; font-size: 0.82rem; color: var(--text-muted);">Unit #{{ $i + 1 }}</span>
                        <div>
                            <input type="text" name="devices[{{ $i }}][serial_number]" class="rd-input" style="padding: 0.45rem 0.65rem; font-size: 0.85rem; font-family: var(--font-mono);" placeholder="Serial Number *" required>
                        </div>
                        <div>
                            <input type="text" name="devices[{{ $i }}][mac_address]" class="rd-input" style="padding: 0.45rem 0.65rem; font-size: 0.85rem; font-family: var(--font-mono);" placeholder="MAC (Optional)">
                        </div>
                    </div>
                    @endfor
                </div>
            </div>
            <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="rd-btn rd-btn-outline" onclick="closeModal('reconcileModal')">Cancel</button>
                <button type="submit" class="rd-btn rd-btn-primary">Register {{ $inventory->unregistered_count }} Devices</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.style.display = 'flex';
        }
    }
    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.style.display = 'none';
        }
    }

    function openMarkDamagedForDevice(deviceId) {
        const select = document.getElementById('markDamagedDeviceIdSelect');
        if (select) {
            select.value = deviceId;
        }
        openModal('markDamagedModal');
    }

    function openRepairModalForDevice(deviceId) {
        const select = document.getElementById('repairDeviceIdSelect');
        if (select) {
            select.value = deviceId;
        }
        openModal('repairModal');
    }

    function toggleAssigneeFields(type) {
        document.getElementById('customerPicker').style.display = type === 'customer' ? 'block' : 'none';
        document.getElementById('technicianPicker').style.display = type === 'technician' ? 'block' : 'none';
        document.getElementById('installationPicker').style.display = type === 'installation' ? 'block' : 'none';
        document.getElementById('areaPicker').style.display = type === 'area' ? 'block' : 'none';
        syncAssigneeId();
    }

    function syncAssigneeId() {
        const type = document.getElementById('assigneeTypeSelect').value;
        let select;
        if (type === 'customer') select = document.querySelector('select[name="customer_target"]');
        else if (type === 'technician') select = document.querySelector('select[name="technician_target"]');
        else if (type === 'installation') select = document.querySelector('select[name="installation_target"]');
        else select = document.querySelector('select[name="area_target"]');
        
        if (select) {
            document.getElementById('assigneeIdInput').value = select.value;
        }
    }

    function handleDeviceSelectChange(select) {
        const opt = select.options[select.selectedIndex];
        if (opt && opt.value) {
            const sn = opt.getAttribute('data-sn') || '';
            const mac = opt.getAttribute('data-mac') || '';
            const snInput = document.getElementById('assignSelectedSn');
            const macInput = document.getElementById('assignSelectedMac');
            if (snInput) snInput.value = sn;
            if (macInput) macInput.value = mac;
        }
    }

    function updateStockOutCount() {
        const checked = document.querySelectorAll('.stock-out-dev-cb:checked');
        const countSpan = document.getElementById('stockOutSelectedCount');
        const qtyHidden = document.getElementById('stockOutQtySerialized');
        if (countSpan) countSpan.textContent = checked.length;
        if (qtyHidden) qtyHidden.value = checked.length;
    }

    // Dynamic rows for Stock In Modal
    document.addEventListener('DOMContentLoaded', function() {
        const isSerialized = {{ $inventory->is_serialized ? 'true' : 'false' }};
        const stockInQtyInput = document.getElementById('stockInQtyInput');
        const stockInRowsContainer = document.getElementById('stockInDeviceRows');
        const stockInCountBadge = document.getElementById('stockInDeviceCountBadge');

        function renderStockInRows() {
            if (!isSerialized || !stockInRowsContainer || !stockInQtyInput) return;
            const qty = parseInt(stockInQtyInput.value, 10) || 0;
            if (stockInCountBadge) {
                stockInCountBadge.textContent = `${qty} ${qty === 1 ? 'Device' : 'Devices'}`;
            }

            const currentVals = [];
            stockInRowsContainer.querySelectorAll('.stock-in-dev-row').forEach(row => {
                const snInput = row.querySelector('.stock-in-sn');
                const macInput = row.querySelector('.stock-in-mac');
                if (snInput) {
                    currentVals.push({ sn: snInput.value, mac: macInput ? macInput.value : '' });
                }
            });

            stockInRowsContainer.innerHTML = '';
            for (let i = 0; i < qty; i++) {
                const snVal = currentVals[i] ? currentVals[i].sn : '';
                const macVal = currentVals[i] ? currentVals[i].mac : '';

                const rowDiv = document.createElement('div');
                rowDiv.className = 'stock-in-dev-row';
                rowDiv.style.cssText = 'display: grid; grid-template-columns: 75px 1fr 1fr; gap: 0.65rem; align-items: center; background: var(--card-bg, #1e293b); padding: 0.5rem 0.75rem; border: 1px solid var(--border-color); border-radius: 6px;';
                rowDiv.innerHTML = `
                    <span style="font-weight: 600; font-size: 0.8rem; color: var(--text-muted);">#${i + 1}</span>
                    <div>
                        <input type="text" name="devices[${i}][serial_number]" class="rd-input stock-in-sn" style="padding: 0.4rem 0.6rem; font-size: 0.82rem; font-family: var(--font-mono);" placeholder="Serial Number *" value="${escapeHtml(snVal)}" required>
                    </div>
                    <div>
                        <input type="text" name="devices[${i}][mac_address]" class="rd-input stock-in-mac" style="padding: 0.4rem 0.6rem; font-size: 0.82rem; font-family: var(--font-mono);" placeholder="MAC (Optional)" value="${escapeHtml(macVal)}">
                    </div>
                `;
                stockInRowsContainer.appendChild(rowDiv);
            }
        }

        function escapeHtml(text) {
            if (!text) return '';
            return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        if (stockInQtyInput) {
            stockInQtyInput.addEventListener('input', renderStockInRows);
            renderStockInRows();
        }

        document.querySelectorAll('select[name$="_target"]').forEach(sel => {
            sel.addEventListener('change', syncAssigneeId);
        });

        // Sync initial device select if already selected
        const devSel = document.getElementById('assignDeviceIdSelect');
        if (devSel) {
            handleDeviceSelectChange(devSel);
        }
    });
</script>
@endsection
