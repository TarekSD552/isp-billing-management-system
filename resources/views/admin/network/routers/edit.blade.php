@extends('layouts.app')

@section('title', 'Edit Router — ' . $router->name)

@section('content')
{{-- ===== PAGE HEADER ===== --}}
<div class="rd-page-header">
    <div class="rd-header-left">
        <div class="rd-header-icon-box" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(3, 105, 161, 0.35)); border-color: rgba(6, 182, 212, 0.4);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="22" height="22" style="color: #22d3ee;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2" />
            </svg>
        </div>
        <div>
            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <h1 class="rd-page-title">Edit Router: <span style="color: var(--primary-light);">{{ $router->name }}</span></h1>
                @if($router->status === 'online')
                    <span class="rd-badge badge-approved"><span class="pulse-dot" style="background: #10b981; width: 6px; height: 6px;"></span> Online</span>
                @elseif($router->status === 'offline')
                    <span class="rd-badge badge-rejected">Offline</span>
                @endif
            </div>
            <p class="rd-page-subtitle">Update RouterOS network credentials, security modes, and assignment</p>
        </div>
    </div>
    <div class="rd-header-actions">
        <a href="{{ route('admin.routers.show', $router) }}" class="rd-btn rd-btn-outline" id="view-router-btn">View Details</a>
        <a href="{{ route('admin.routers.index') }}" class="rd-btn rd-btn-outline" id="back-to-routers-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back to Routers</span>
        </a>
    </div>
</div>

<div class="card" style="max-width:800px;margin:0 auto;">
    <div class="card-header">
        <h3 class="card-title" style="display:flex;align-items:center;gap:.6rem;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17" style="color:var(--text-dim)">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
            Configuration Details
        </h3>
        <span style="font-size:.8rem;color:var(--text-muted);">Password kept encrypted — only fill if you wish to change it</span>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.routers.update', $router) }}" method="POST" id="edit-router-form">
            @csrf
            @method('PUT')

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">
                <div class="form-group">
                    <label class="form-label" for="name">Router Name / Identifier <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $router->name) }}" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="area_id">Coverage Area</label>
                    <select name="area_id" id="area_id" class="form-control @error('area_id') is-invalid @enderror">
                        <option value="">All / Core Network</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ old('area_id', $router->area_id) == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                    @error('area_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">
                <div class="form-group">
                    <label class="form-label" for="ip_address">Host / IP Address <span style="color:#f87171;">*</span></label>
                    <input type="text" name="ip_address" id="ip_address" class="form-control @error('ip_address') is-invalid @enderror" value="{{ old('ip_address', $router->ip_address) }}" required>
                    @error('ip_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="api_port">API Port <span style="color:#f87171;">*</span></label>
                    <input type="number" name="api_port" id="api_port" class="form-control @error('api_port') is-invalid @enderror" value="{{ old('api_port', $router->api_port) }}" required>
                    @error('api_port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="api_ssl_port">SSL Port <span style="color:#f87171;">*</span></label>
                    <input type="number" name="api_ssl_port" id="api_ssl_port" class="form-control @error('api_ssl_port') is-invalid @enderror" value="{{ old('api_ssl_port', $router->api_ssl_port) }}" required>
                    @error('api_ssl_port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div style="margin-bottom:1.25rem;padding:.875rem 1rem;background:rgba(6,182,212,.06);border:1px solid rgba(6,182,212,.2);border-radius:10px;">
                <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;margin:0;">
                    <input type="checkbox" name="use_ssl" id="use_ssl" value="1" {{ old('use_ssl', $router->use_ssl) ? 'checked' : '' }} style="width:16px;height:16px;accent-color:#06b6d4;">
                    <span style="font-weight:600;color:var(--text-main);font-size:.9rem;">Enable TLS / SSL Connection</span>
                </label>
                <p style="margin:.25rem 0 0 1.6rem;font-size:.8rem;color:var(--text-muted);">Requires a valid TLS certificate imported on the MikroTik RouterOS device.</p>
            </div>

            <div class="form-group" style="margin-bottom:1.25rem;">
                <label class="form-label" for="remote_management_url">
                    Remote Management URL
                    <span style="font-size:0.78rem;color:var(--text-muted);font-weight:400;">(Optional WebFig / WinBox Web URL)</span>
                </label>
                <input type="url" name="remote_management_url" id="remote_management_url" class="form-control @error('remote_management_url') is-invalid @enderror" value="{{ old('remote_management_url', $router->remote_management_url) }}" placeholder="https://router.example.com:8443 or http://103.x.x.x:8080">
                @error('remote_management_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <span style="font-size:.78rem;color:var(--text-dim);">Optional browser-accessible WebFig/remote management URL. This is separate from the RouterOS API endpoint.</span>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">
                <div class="form-group">
                    <label class="form-label" for="username">API Username <span style="color:#f87171;">*</span></label>
                    <input type="text" name="username" id="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $router->username) }}" required autocomplete="off">
                    @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">New API Password <span style="font-size:.78rem;color:var(--text-muted);font-weight:400;">(optional)</span></label>
                    <div class="pw-toggle-wrap">
                        <input type="password" name="password" id="password" class="form-control pw-toggle-input @error('password') is-invalid @enderror" autocomplete="new-password" placeholder="Leave blank to keep current">
                        <button type="button" class="pw-toggle-btn" onclick="togglePw(this)" aria-label="Show password" title="Show password" tabindex="-1">
                            <svg class="pw-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="pw-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="display:none;" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.08-3.352M6.52 6.52A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.966 9.966 0 01-4.293 5.327M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.12.88M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <span style="font-size:.78rem;color:var(--text-dim);">Leave empty to keep current encrypted password.</span>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:1.25rem;">
                <label class="form-label" for="description">Description / Notes</label>
                <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $router->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div style="margin-bottom:1.5rem;padding:.875rem 1rem;background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.2);border-radius:10px;">
                <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;margin:0;">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $router->is_active) ? 'checked' : '' }} style="width:16px;height:16px;accent-color:#10b981;">
                    <span style="font-weight:600;color:var(--text-main);font-size:.9rem;">Enable active provisioning & health checks</span>
                </label>
                <p style="margin:.25rem 0 0 1.6rem;font-size:.8rem;color:var(--text-muted);">Background health checks and PPPoE provisioning will be run on this router.</p>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:.75rem;padding-top:1.25rem;border-top:1px solid var(--border-subtle);">
                <a href="{{ route('admin.routers.index') }}" class="rd-btn rd-btn-ghost">Cancel</a>
                <button type="submit" class="rd-btn rd-btn-primary" id="update-router-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Update Router Configuration
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
