@extends('layouts.app')

@section('title', 'Edit ONU ' . $onu->serial_number)

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(14, 116, 144, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--cyan-fiber);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Edit ONU</h1>
            <p class="page-desc" style="margin-bottom: 0;">Modify provisioned parameters for ONU {{ $onu->serial_number }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.onus.show', $onu) }}" class="rd-btn rd-btn-outline" id="back-onu-details-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to ONU Details</span>
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 900px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
            </svg>
            Edit ONU: {{ $onu->serial_number }}
        </h2>
    </div>

    <form action="{{ route('admin.onus.update', $onu) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="rd-card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                <div>
                    <label class="rd-label">Serial Number (SN) <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="serial_number" class="rd-input" value="{{ old('serial_number', $onu->serial_number) }}" required>
                    @error('serial_number')<span style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="rd-label">MAC Address</label>
                    <input type="text" name="mac_address" class="rd-input" value="{{ old('mac_address', $onu->mac_address) }}">
                </div>

                <div>
                    <label class="rd-label">Device Name / Tag</label>
                    <input type="text" name="name" class="rd-input" value="{{ old('name', $onu->name) }}">
                </div>

                <div>
                    <label class="rd-label">Brand</label>
                    <input type="text" name="brand" class="rd-input" value="{{ old('brand', $onu->brand) }}">
                </div>

                <div>
                    <label class="rd-label">Model</label>
                    <input type="text" name="model" class="rd-input" value="{{ old('model', $onu->model) }}">
                </div>

                <div>
                    <label class="rd-label">Status <span style="color: var(--danger);">*</span></label>
                    <select name="status" class="rd-select" required>
                        <option value="offline" {{ old('status', $onu->status) === 'offline' ? 'selected' : '' }}>Offline</option>
                        <option value="online" {{ old('status', $onu->status) === 'online' ? 'selected' : '' }}>Online</option>
                        <option value="active" {{ old('status', $onu->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="pending" {{ old('status', $onu->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="disabled" {{ old('status', $onu->status) === 'disabled' ? 'selected' : '' }}>Disabled</option>
                    </select>
                </div>

                <div>
                    <label class="rd-label">Assigned OLT</label>
                    <select name="olt_id" class="rd-select">
                        <option value="">No OLT Assigned</option>
                        @foreach($olts as $olt)
                            <option value="{{ $olt->id }}" {{ old('olt_id', $onu->olt_id) == $olt->id ? 'selected' : '' }}>{{ $olt->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">PON Port Name</label>
                    <input type="text" name="pon_port_name" class="rd-input" value="{{ old('pon_port_name', $onu->pon_port_name) }}">
                </div>

                <div>
                    <label class="rd-label">Assigned Customer</label>
                    <select name="customer_id" class="rd-select">
                        <option value="">Unassigned</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ old('customer_id', $onu->customer_id) == $customer->id ? 'selected' : '' }}>
                                {{ $customer->full_name }} ({{ $customer->customer_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="rd-label">Coverage Area</label>
                    <select name="area_id" class="rd-select">
                        <option value="">Unassigned</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id', $onu->area_id) == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="margin-top: 1.5rem;">
                <label class="rd-label">Notes</label>
                <textarea name="notes" class="rd-textarea" rows="2">{{ old('notes', $onu->notes) }}</textarea>
            </div>
        </div>

        <div class="rd-card-footer" style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <a href="{{ route('admin.onus.show', $onu) }}" class="rd-btn rd-btn-outline">Cancel</a>
            <button type="submit" class="rd-btn rd-btn-primary">Update ONU</button>
        </div>
    </form>
</div>
@endsection
