@extends('layouts.app')

@section('title', 'Create Bandwidth Plan')

@section('content')
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(79, 70, 229, 0.35)); border-color: rgba(99, 102, 241, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: var(--primary-light);">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom: 0.15rem;">Create Bandwidth Plan</h1>
            <p class="page-desc" style="margin-bottom: 0;">Define speed limits, monthly billing tariffs, and MikroTik queue profile</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.packages.index') }}" class="rd-btn rd-btn-outline" id="back-packages-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Back to Packages</span>
        </a>
    </div>
</div>

<form action="{{ route('admin.packages.store') }}" method="POST" id="create-package-form">
    @csrf

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
        {{-- Card 1: Plan Identity & Speed Specifications --}}
        <div class="rd-card">
            <div class="rd-card-header">
                <h3 class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color: var(--cyan-fiber);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Speed &amp; Identity</span>
                </h3>
            </div>
            <div class="rd-card-body">
                <div class="rd-form-group">
                    <label class="rd-label" for="name">Package Display Name <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" id="name" class="rd-input @error('name') is-invalid @enderror" placeholder="e.g. 25M Ultra Streamer" value="{{ old('name') }}" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="rd-form-group">
                        <label class="rd-label" for="speed_mbps">Download (Mbps) <span style="color:#f87171;">*</span></label>
                        <input type="number" name="speed_mbps" id="speed_mbps" class="rd-input font-mono @error('speed_mbps') is-invalid @enderror" placeholder="25" value="{{ old('speed_mbps', 20) }}" min="1" required>
                        @error('speed_mbps') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="rd-form-group">
                        <label class="rd-label" for="upload_speed_mbps">Upload (Mbps)</label>
                        <input type="number" name="upload_speed_mbps" id="upload_speed_mbps" class="rd-input font-mono @error('upload_speed_mbps') is-invalid @enderror" placeholder="25" value="{{ old('upload_speed_mbps') }}">
                        @error('upload_speed_mbps') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="description">Package Description</label>
                    <textarea name="description" id="description" class="rd-textarea" rows="3" placeholder="SLA details, streaming features, public IP inclusion...">{{ old('description') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Card 2: Tariff & Network Profile --}}
        <div class="rd-card">
            <div class="rd-card-header">
                <h3 class="rd-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="18" height="18" style="color: var(--success);">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Billing &amp; MikroTik Binding</span>
                </h3>
            </div>
            <div class="rd-card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="rd-form-group">
                        <label class="rd-label" for="price">Monthly Rate ({{ setting('currency_symbol', '৳') }}) <span style="color:#f87171;">*</span></label>
                        <input type="number" step="0.01" name="price" id="price" class="rd-input font-mono @error('price') is-invalid @enderror" placeholder="800.00" value="{{ old('price') }}" required>
                        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="rd-form-group">
                        <label class="rd-label" for="validity_days">Validity (Days) <span style="color:#f87171;">*</span></label>
                        <input type="number" name="validity_days" id="validity_days" class="rd-input font-mono @error('validity_days') is-invalid @enderror" value="{{ old('validity_days', 30) }}" min="1" max="365" required>
                        @error('validity_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="billing_type">Billing Cycle Type <span style="color:#f87171;">*</span></label>
                    <select name="billing_type" id="billing_type" class="rd-select" required>
                        <option value="monthly" selected>Monthly Calendar Cycle</option>
                        <option value="daily">Daily / Flexible Expiry</option>
                    </select>
                </div>

                <div class="rd-form-group">
                    <label class="rd-label" for="mikrotik_profile">MikroTik Profile Name</label>
                    <input type="text" name="mikrotik_profile" id="mikrotik_profile" class="rd-input font-mono @error('mikrotik_profile') is-invalid @enderror" placeholder="e.g. 25M-HighSpeed" value="{{ old('mikrotik_profile') }}">
                    <span style="font-size: 0.76rem; color: var(--text-dim); display: block; margin-top: 0.35rem;">Must match PPP Profile / Queue type on your MikroTik routers.</span>
                    @error('mikrotik_profile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-check" style="margin-top: 1rem;">
                    <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1" checked>
                    <label class="form-check-label" for="is_active">
                        Enable this plan for customer registration and renewals
                    </label>
                </div>
            </div>
        </div>
    </div>

    {{-- Form Footer Actions --}}
    <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 1rem;">
        <a href="{{ route('admin.packages.index') }}" class="rd-btn rd-btn-outline">Cancel</a>
        <button type="submit" class="rd-btn rd-btn-primary" style="padding: 0.7rem 2rem;">
            Save Bandwidth Plan
        </button>
    </div>
</form>
@endsection
