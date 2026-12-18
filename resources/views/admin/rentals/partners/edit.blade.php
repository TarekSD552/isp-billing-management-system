@extends('layouts.app')

@section('title', 'Edit Rental Partner')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div>
            <h1 class="page-title">Edit Rental Partner</h1>
            <p class="page-desc">Modify details for {{ $partner->name }}</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.rentals.partners.index') }}" class="rd-btn rd-btn-outline">
            &larr; Back to Partners
        </a>
    </div>
</div>

<div class="rd-card" style="max-width: 800px; margin: 0 auto;">
    <div class="rd-card-header">
        <h2 class="rd-card-title">Update Partner Details</h2>
    </div>
    <div class="rd-card-body">
        <form action="{{ route('admin.rentals.partners.update', $partner) }}" method="POST">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                <div class="rd-form-group">
                    <label class="rd-form-label">Contact Person / Name <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="name" class="rd-form-input @error('name') is-invalid @enderror" value="{{ old('name', $partner->name) }}" required>
                    @error('name') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Company / ISP Name</label>
                    <input type="text" name="company_name" class="rd-form-input @error('company_name') is-invalid @enderror" value="{{ old('company_name', $partner->company_name) }}">
                    @error('company_name') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Phone Number <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="phone" class="rd-form-input @error('phone') is-invalid @enderror" value="{{ old('phone', $partner->phone) }}" required>
                    @error('phone') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Email Address</label>
                    <input type="email" name="email" class="rd-form-input @error('email') is-invalid @enderror" value="{{ old('email', $partner->email) }}">
                    @error('email') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Service Type <span style="color: var(--danger);">*</span></label>
                    <select name="service_type" class="rd-form-select @error('service_type') is-invalid @enderror" required>
                        <option value="fiber_core" {{ old('service_type', $partner->service_type) == 'fiber_core' ? 'selected' : '' }}>Fiber Core Rental (Dark Fiber)</option>
                        <option value="olt_port" {{ old('service_type', $partner->service_type) == 'olt_port' ? 'selected' : '' }}>OLT PON Port Sharing</option>
                        <option value="bandwidth_sharing" {{ old('service_type', $partner->service_type) == 'bandwidth_sharing' ? 'selected' : '' }}>Bandwidth Transit / Sharing</option>
                        <option value="rack_space" {{ old('service_type', $partner->service_type) == 'rack_space' ? 'selected' : '' }}>Colocation / Rack Space</option>
                    </select>
                    @error('service_type') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Cores / Ports Leased <span style="color: var(--danger);">*</span></label>
                    <input type="number" name="cores_or_ports" class="rd-form-input @error('cores_or_ports') is-invalid @enderror" value="{{ old('cores_or_ports', $partner->cores_or_ports) }}" min="1" required>
                    @error('cores_or_ports') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Monthly Rental Charge ({{ currency_symbol() }}) <span style="color: var(--danger);">*</span></label>
                    <input type="number" step="0.01" name="monthly_charge" class="rd-form-input @error('monthly_charge') is-invalid @enderror" value="{{ old('monthly_charge', $partner->monthly_charge) }}" required>
                    @error('monthly_charge') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Billing Cycle <span style="color: var(--danger);">*</span></label>
                    <select name="billing_cycle" class="rd-form-select @error('billing_cycle') is-invalid @enderror" required>
                        <option value="monthly" {{ old('billing_cycle', $partner->billing_cycle) == 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="quarterly" {{ old('billing_cycle', $partner->billing_cycle) == 'quarterly' ? 'selected' : '' }}>Quarterly (3 Months)</option>
                        <option value="yearly" {{ old('billing_cycle', $partner->billing_cycle) == 'yearly' ? 'selected' : '' }}>Yearly (12 Months)</option>
                    </select>
                    @error('billing_cycle') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Status <span style="color: var(--danger);">*</span></label>
                    <select name="status" class="rd-form-select @error('status') is-invalid @enderror" required>
                        <option value="active" {{ old('status', $partner->status) == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $partner->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="suspended" {{ old('status', $partner->status) == 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                    @error('status') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Agreement Start Date</label>
                    <input type="date" name="agreement_start" class="rd-form-input @error('agreement_start') is-invalid @enderror" value="{{ old('agreement_start', optional($partner->agreement_start)->format('Y-m-d')) }}">
                    @error('agreement_start') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>

                <div class="rd-form-group">
                    <label class="rd-form-label">Agreement End Date</label>
                    <input type="date" name="agreement_end" class="rd-form-input @error('agreement_end') is-invalid @enderror" value="{{ old('agreement_end', optional($partner->agreement_end)->format('Y-m-d')) }}">
                    @error('agreement_end') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="rd-form-group" style="margin-top: 1rem;">
                <label class="rd-form-label">Notes & Technical Details</label>
                <textarea name="notes" rows="3" class="rd-form-input @error('notes') is-invalid @enderror">{{ old('notes', $partner->notes) }}</textarea>
                @error('notes') <span class="form-error-msg" style="color: var(--danger); font-size: 0.78rem;">{{ $message }}</span> @enderror
            </div>

            <div style="margin-top: 1.5rem; display: flex; gap: 0.75rem; justify-content: flex-end;">
                <a href="{{ route('admin.rentals.partners.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
                <button type="submit" class="rd-btn rd-btn-primary">Update Partner</button>
            </div>
        </form>
    </div>
</div>
@endsection
