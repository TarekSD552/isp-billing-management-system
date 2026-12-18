@extends('layouts.app')

@section('title', 'Add POP Distribution Node')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div>
            <h1 class="page-title">Add POP Node</h1>
            <p class="page-desc">Register a new Point of Presence distribution hub or fiber aggregation node.</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.pop.index') }}" class="rd-btn rd-btn-outline">
            &larr; Back to POP List
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 800px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">POP Node Configuration</h2>
    </div>
    <div class="rd-card-body">
        <form action="{{ route('admin.pop.store') }}" method="POST">
            @csrf

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                <div class="rd-form-group">
                    <label class="rd-form-label">POP Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="name" class="rd-form-input @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g. Uttara Sector 4 Distribution Hub" required>
                    @error('name') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Node Code <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="code" class="rd-form-input @error('code') is-invalid @enderror" value="{{ old('code') }}" placeholder="e.g. POP-UTR-04" required>
                    @error('code') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group" style="grid-column: 1 / -1;">
                    <label class="rd-form-label">Physical Location / Address <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="location" class="rd-form-input @error('location') is-invalid @enderror" value="{{ old('location') }}" placeholder="e.g. House 12, Road 5, Sector 4, Uttara, Dhaka" required>
                    @error('location') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Coverage Area</label>
                    <select name="area_id" class="rd-form-select @error('area_id') is-invalid @enderror">
                        <option value="">Select Area</option>
                        @foreach($areas as $a)
                            <option value="{{ $a->id }}" {{ old('area_id') == $a->id ? 'selected' : '' }}>{{ $a->name }}</option>
                        @endforeach
                    </select>
                    @error('area_id') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Attached MikroTik Router</label>
                    <select name="router_id" class="rd-form-select @error('router_id') is-invalid @enderror">
                        <option value="">Select Router (Optional)</option>
                        @foreach($routers as $r)
                            <option value="{{ $r->id }}" {{ old('router_id') == $r->id ? 'selected' : '' }}>{{ $r->name }} ({{ $r->ip_address }})</option>
                        @endforeach
                    </select>
                    @error('router_id') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Attached OLT</label>
                    <select name="olt_id" class="rd-form-select @error('olt_id') is-invalid @enderror">
                        <option value="">Select OLT (Optional)</option>
                        @foreach($olts as $o)
                            <option value="{{ $o->id }}" {{ old('olt_id') == $o->id ? 'selected' : '' }}>{{ $o->name }} ({{ $o->ip_address }})</option>
                        @endforeach
                    </select>
                    @error('olt_id') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Upstream Bandwidth Provider</label>
                    <input type="text" name="upstream_provider" class="rd-form-input @error('upstream_provider') is-invalid @enderror" value="{{ old('upstream_provider') }}" placeholder="e.g. NTTN / Summit / Fiber@Home">
                    @error('upstream_provider') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Throughput Capacity (Mbps) <span style="color: var(--danger);">*</span></label>
                    <input type="number" name="capacity_mbps" class="rd-form-input @error('capacity_mbps') is-invalid @enderror" value="{{ old('capacity_mbps', 1000) }}" min="10" required>
                    @error('capacity_mbps') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Backup Power System <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="backup_power" class="rd-form-input @error('backup_power') is-invalid @enderror" value="{{ old('backup_power', 'Online UPS (4 Hours)') }}" required>
                    @error('backup_power') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Operational Status <span style="color: var(--danger);">*</span></label>
                    <select name="status" class="rd-form-select @error('status') is-invalid @enderror" required>
                        <option value="operational" {{ old('status', 'operational') == 'operational' ? 'selected' : '' }}>Operational</option>
                        <option value="degraded" {{ old('status') == 'degraded' ? 'selected' : '' }}>Degraded</option>
                        <option value="maintenance" {{ old('status') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        <option value="down" {{ old('status') == 'down' ? 'selected' : '' }}>Down / Offline</option>
                    </select>
                    @error('status') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">In-Charge Contact Person</label>
                    <input type="text" name="contact_person" class="rd-form-input @error('contact_person') is-invalid @enderror" value="{{ old('contact_person') }}">
                    @error('contact_person') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Emergency Phone</label>
                    <input type="text" name="contact_phone" class="rd-form-input @error('contact_phone') is-invalid @enderror" value="{{ old('contact_phone') }}">
                    @error('contact_phone') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="rd-form-group" style="margin-top: 1rem;">
                <label class="rd-form-label">Rack & Splice Notes</label>
                <textarea name="notes" rows="3" class="rd-form-input @error('notes') is-invalid @enderror" placeholder="Rack unit, optical patch panel ports, generator contact...">{{ old('notes') }}</textarea>
                @error('notes') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
            </div>

            <div style="margin-top: 1.5rem; display: flex; gap: 0.75rem; justify-content: flex-end;">
                <a href="{{ route('admin.pop.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
                <button type="submit" class="rd-btn rd-btn-primary">Save POP Node</button>
            </div>
        </form>
    </div>
</div>
@endsection
