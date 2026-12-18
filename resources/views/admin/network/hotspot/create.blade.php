@extends('layouts.app')

@section('title', 'Add Hotspot User')

@section('content')
<div class="rd-page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-title">Create Hotspot User</h1>
        <p class="page-subtitle">Provision a captive portal subscriber or temporary guest account on RouterOS</p>
    </div>
    <div>
        <a href="{{ route('admin.network.hotspot.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn rd-btn-ghost" id="back-hotspot-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Back to Hotspot
        </a>
    </div>
</div>

<div class="card max-w-2xl mx-auto">
    <div class="card-header">
        <h3 class="card-title">Hotspot Account Details</h3>
        <p class="text-xs text-muted">Created directly on {{ $selectedRouter?->name }} using <code>/ip/hotspot/user/add</code>.</p>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.network.hotspot.store') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-12">
                    <div class="form-group mb-3">
                        <label class="form-label required" for="router_id">Target MikroTik Router</label>
                        <select name="router_id" id="router_id" class="form-select @error('router_id') is-invalid @enderror" required onchange="window.location.href='{{ route('admin.network.hotspot.create') }}?router_id=' + this.value">
                            @foreach($routers as $r)
                                <option value="{{ $r->id }}" {{ ($selectedRouter?->id == $r->id) ? 'selected' : '' }}>
                                    {{ $r->name }} ({{ $r->ip_address }})
                                </option>
                            @endforeach
                        </select>
                        @error('router_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label required" for="username">Username / Voucher Code</label>
                        <input type="text" name="username" id="username" class="form-control font-mono @error('username') is-invalid @enderror" value="{{ old('username') }}" placeholder="e.g. guest_9281" required autocomplete="off">
                        @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label required" for="password">Password</label>
                        <input type="text" name="password" id="password" class="form-control font-mono @error('password') is-invalid @enderror" value="{{ old('password') }}" placeholder="Password / PIN" required autocomplete="new-password">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label required" for="profile">User Profile</label>
                        <select name="profile" id="profile" class="form-select @error('profile') is-invalid @enderror">
                            @foreach($profiles as $prof)
                                <option value="{{ $prof }}" {{ old('profile', 'default') == $prof ? 'selected' : '' }}>{{ $prof }}</option>
                            @endforeach
                        </select>
                        @error('profile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="time_limit">Uptime Limit (Optional)</label>
                        <input type="text" name="time_limit" id="time_limit" class="form-control @error('time_limit') is-invalid @enderror" value="{{ old('time_limit') }}" placeholder="e.g. 1h, 1d, 30m">
                        @error('time_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <span class="text-xs text-muted">Time expiration limit (limit-uptime).</span>
                    </div>
                </div>

                <div class="col-12">
                    <div class="form-group mb-3">
                        <label class="form-label" for="comment">Comment</label>
                        <input type="text" name="comment" id="comment" class="form-control @error('comment') is-invalid @enderror" value="{{ old('comment') }}" placeholder="e.g. 1-Hour Guest Pass">
                        @error('comment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-12 mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="disabled" id="disabled" value="1" {{ old('disabled') ? 'checked' : '' }}>
                        <label class="form-check-label font-medium" for="disabled">
                            Disabled (Inactive until manually enabled)
                        </label>
                    </div>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:.75rem;padding-top:1.25rem;border-top:1px solid var(--border-subtle);">
                <a href="{{ route('admin.network.hotspot.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn rd-btn-ghost" id="cancel-hotspot-btn">Cancel</a>
                <button type="submit" class="rd-btn rd-btn-primary" id="create-hotspot-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Create Hotspot User
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
