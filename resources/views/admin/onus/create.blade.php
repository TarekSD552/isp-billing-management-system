@extends('layouts.app')

@section('title', 'Register New ONU')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Register ONU</h1>
            <p class="page-desc" style="margin-bottom: 0;">Provision a new optical network unit and bind it to a customer or PON port</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.onus.index') }}" class="rd-btn rd-btn-outline" id="back-onus-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to ONUs</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 900px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            ONU Identity & Customer Binding
        </h2>
    </div>

    <form action="{{ route('admin.onus.store') }}" method="POST">
        @csrf
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Serial Number (SN) <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="serial_number" class="rd-input" placeholder="e.g. HWTC12345678 or VSOL87654321" value="{{ old('serial_number') }}" required>
                    @error('serial_number')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">MAC Address</label>
                    <input type="text" name="mac_address" class="rd-input" placeholder="e.g. AA:BB:CC:DD:EE:FF" value="{{ old('mac_address') }}">
                    @error('mac_address')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">Custom Device Name / Label</label>
                    <input type="text" name="name" class="rd-input" placeholder="e.g. ONU-Gulshan-Customer" value="{{ old('name') }}">
                </div>

                <div>
                    <label class="rd-label">Brand / Manufacturer</label>
                    <input type="text" name="brand" class="rd-input" placeholder="e.g. Huawei, ZTE, VSOL, BDCOM" value="{{ old('brand') }}">
                </div>

                <div>
                    <label class="rd-label">Model</label>
                    <input type="text" name="model" class="rd-input" placeholder="e.g. HG8310M / F601" value="{{ old('model') }}">
                </div>

                <div>
                    <label class="rd-label">Initial Status <span style="color: var(--danger);">*</span></label>
                    <select name="status" class="rd-select" required>
                        <option value="offline" {{ old('status') === 'offline' ? 'selected' : '' }}>Offline</option>
                        <option value="online" {{ old('status') === 'online' ? 'selected' : '' }}>Online</option>
                        <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="pending" {{ old('status', 'pending') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="disabled" {{ old('status') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                    </select>
                </div>

                <div>
                    <label class="rd-label">Assign to OLT</label>
                    <select name="olt_id" id="oltSelect" class="rd-select">
                        <option value="">No OLT Assigned</option>
                        @foreach($olts as $olt)
                            <option value="{{ $olt->id }}" {{ old('olt_id') == $olt->id ? 'selected' : '' }}>{{ $olt->name }} ({{ $olt->vendor }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">PON Port Identifier</label>
                    <input type="text" name="pon_port_name" class="rd-input" placeholder="e.g. EPON0/1 or GPON 0/1/2" value="{{ old('pon_port_name') }}">
                </div>

                <div>
                    <label class="rd-label">Assign Customer</label>
                    <select name="customer_id" class="rd-select">
                        <option value="">Unassigned</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                {{ $customer->full_name }} ({{ $customer->customer_code }} - {{ $customer->pppoe_username }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Coverage Area</label>
                    <select name="area_id" class="rd-select">
                        <option value="">Unassigned Area</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="margin-top: 1.5rem;">
                <label class="rd-label">Notes & Field Installation Details</label>
                <textarea name="notes" class="rd-textarea" rows="2" placeholder="Splice tray, box number, drop cable length...">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.onus.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Register ONU</button>
        </div>
    </form>
</div>
@endsection
