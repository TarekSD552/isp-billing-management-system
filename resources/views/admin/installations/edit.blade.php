@extends('layouts.app')

@section('title', 'Edit Installation ' . $installation->installation_code)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Edit Installation</h1>
            <p class="page-desc" style="margin-bottom: 0;">Modify field dispatch details for order {{ $installation->installation_code }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.installations.show', $installation) }}" class="rd-btn rd-btn-outline" id="back-installation-order-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Order</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 900px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
            </svg>
            Edit Order: {{ $installation->installation_code }}
        </h2>
    </div>

    <form action="{{ route('admin.installations.update', $installation) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Customer</label>
                    <input type="text" class="rd-input" value="{{ $installation->customer->full_name }} ({{ $installation->customer->customer_code }})" disabled>
                </div>

                <div>
                    <label class="rd-label">Assigned Technician</label>
                    <select name="technician_id" class="rd-select">
                        <option value="">Leave Unassigned</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}" {{ old('technician_id', $installation->technician_id) == $tech->id ? 'selected' : '' }}>
                                {{ $tech->name }} ({{ $tech->phone }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Internet Package</label>
                    <select name="package_id" class="rd-select">
                        <option value="">Default Package</option>
                        @foreach($packages as $p)
                            <option value="{{ $p->id }}" {{ old('package_id', $installation->package_id) == $p->id ? 'selected' : '' }}>
                                {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Coverage Area</label>
                    <select name="area_id" class="rd-select">
                        <option value="">Default Area</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id', $installation->area_id) == $area->id ? 'selected' : '' }}>
                                {{ $area->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Scheduled Target Date</label>
                    <input type="datetime-local" name="scheduled_date" class="rd-input" value="{{ old('scheduled_date', $installation->scheduled_date ? $installation->scheduled_date->format('Y-m-d\TH:i') : '') }}">
                </div>

                <div>
                    <label class="rd-label">Installation Charge (BDT)</label>
                    <input type="number" step="0.01" name="installation_charge" class="rd-input" value="{{ old('installation_charge', $installation->installation_charge) }}">
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Materials Consumed</label>
                <input type="text" name="materials_used" class="rd-input" value="{{ old('materials_used', $installation->materials_used) }}">
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Field Notes</label>
                <textarea name="notes" class="rd-textarea" rows="2">{{ old('notes', $installation->notes) }}</textarea>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" name="is_charge_collected" id="editChargeCollected" value="1" {{ old('is_charge_collected', $installation->is_charge_collected) ? 'checked' : '' }}>
                <label for="editChargeCollected" style="font-size: 0.9rem; color: var(--text-main); font-weight: 500; cursor: pointer;">
                    Installation fee collected from customer
                </label>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.installations.show', $installation) }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Update Order</button>
        </div>
    </form>
</div>
@endsection
