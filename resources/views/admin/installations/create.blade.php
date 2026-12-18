@extends('layouts.app')

@section('title', 'Book Field Installation')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.35)); border-color: rgba(16, 185, 129, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--success);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Book Installation</h1>
            <p class="page-desc" style="margin-bottom: 0;">Create a new on-site fiber installation order and dispatch a field technician</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.installations.index') }}" class="rd-btn rd-btn-outline" id="back-installations-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Installations</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 900px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Installation Order Details
        </h2>
    </div>

    <form action="{{ route('admin.installations.store') }}" method="POST">
        @csrf
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Customer <span style="color: var(--danger);">*</span></label>
                    <select name="customer_id" class="rd-select" required>
                        <option value="">Choose customer...</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ (old('customer_id') == $c->id || ($selectedCustomer && $selectedCustomer->id == $c->id)) ? 'selected' : '' }}>
                                {{ $c->full_name }} ({{ $c->customer_code }} - {{ $c->phone }})
                            </option>
                        @endforeach
                    </select>
                    @error('customer_id')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Assign Field Technician</label>
                    <select name="technician_id" class="rd-select">
                        <option value="">Leave Unassigned</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}" {{ old('technician_id') == $tech->id ? 'selected' : '' }}>
                                {{ $tech->name }} ({{ $tech->phone }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Internet Package</label>
                    <select name="package_id" class="rd-select">
                        <option value="">Use customer default package</option>
                        @foreach($packages as $p)
                            <option value="{{ $p->id }}" {{ old('package_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->name }} (৳{{ number_format($p->price, 0) }} / {{ $p->speed }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Coverage Area</label>
                    <select name="area_id" class="rd-select">
                        <option value="">Use customer area</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Scheduled Date & Time</label>
                    <input type="datetime-local" name="scheduled_date" class="rd-input" value="{{ old('scheduled_date') }}">
                </div>

                <div>
                    <label class="rd-label">Installation Charge (BDT)</label>
                    <input type="number" step="0.01" name="installation_charge" class="rd-input" value="{{ old('installation_charge', '1000.00') }}">
                </div>
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Estimated Materials / Fiber Drop Length</label>
                <input type="text" name="materials_used" class="rd-input" placeholder="e.g. 150m 2-Core Drop Fiber, 2x SC Fast Connectors, 1x Optical Rosette Box" value="{{ old('materials_used') }}">
            </div>

            <div style="margin-top: 1.25rem;">
                <label class="rd-label">Field Notes & Access Instructions</label>
                <textarea name="notes" class="rd-textarea" rows="2" placeholder="Building floor, roof permission, contact person...">{{ old('notes') }}</textarea>
            </div>

            <div style="margin-top: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" name="is_charge_collected" id="chargeCollected" value="1" {{ old('is_charge_collected') ? 'checked' : '' }}>
                <label for="chargeCollected" style="font-size: 0.9rem; color: var(--text-main); font-weight: 500; cursor: pointer;">
                    Installation fee already collected upfront from customer
                </label>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.installations.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Book Installation</button>
        </div>
    </form>
</div>
@endsection
