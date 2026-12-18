@extends('layouts.app')

@section('title', 'Add PPPoE User')

@section('content')
<div class="rd-page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-title">Provision PPPoE User</h1>
        <p class="page-subtitle">Create a new PPPoE broadband secret directly on RouterOS gateway</p>
    </div>
    <div>
        <a href="{{ route('admin.network.pppoe.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn rd-btn-ghost" id="back-pppoe-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Back to PPPoE
        </a>
    </div>
</div>

<div class="card max-w-3xl mx-auto">
    <div class="card-header">
        <h3 class="card-title">PPPoE Secret Configuration</h3>
        <p class="text-xs text-muted">This secret will be committed to the router via RouterOS API (<code>/ppp/secret/add</code>).</p>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.network.pppoe.store') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label required" for="router_id">Target MikroTik Router</label>
                        <select name="router_id" id="router_id" class="form-select @error('router_id') is-invalid @enderror" required onchange="window.location.href='{{ route('admin.network.pppoe.create') }}?router_id=' + this.value">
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
                        <label class="form-label" for="customer_id">Bind to Customer (Optional)</label>
                        <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror">
                            <option value="">-- Standalone Secret (No customer bound) --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                    {{ $c->full_name }} ({{ $c->customer_code }})
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <span class="text-xs text-muted">Links credentials directly to the customer's profile.</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label required" for="username">PPPoE Username</label>
                        <input type="text" name="username" id="username" class="form-control font-mono @error('username') is-invalid @enderror" value="{{ old('username') }}" placeholder="e.g. user_uttara_01" required autocomplete="off">
                        @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label required" for="password">PPPoE Password</label>
                        <input type="text" name="password" id="password" class="form-control font-mono @error('password') is-invalid @enderror" value="{{ old('password') }}" placeholder="Secret password" required autocomplete="new-password">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label required" for="profile">Bandwidth Profile</label>
                        <select name="profile" id="profile" class="form-select @error('profile') is-invalid @enderror">
                            @foreach($profiles as $prof)
                                <option value="{{ $prof }}" {{ old('profile', 'default') == $prof ? 'selected' : '' }}>{{ $prof }}</option>
                            @endforeach
                        </select>
                        @error('profile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <span class="text-xs text-muted">RouterOS PPP profile (controls speed limits and local pool).</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label class="form-label" for="remote_address">Static Remote IP (Optional)</label>
                        <input type="text" name="remote_address" id="remote_address" class="form-control font-mono @error('remote_address') is-invalid @enderror" value="{{ old('remote_address') }}" placeholder="e.g. 10.10.20.50">
                        @error('remote_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <span class="text-xs text-muted">Leave empty to use the profile's dynamic IP pool.</span>
                    </div>
                </div>

                <div class="col-12">
                    <div class="form-group mb-3">
                        <label class="form-label" for="comment">Comment / Notes</label>
                        <input type="text" name="comment" id="comment" class="form-control @error('comment') is-invalid @enderror" value="{{ old('comment') }}" placeholder="e.g. Rongdhonu.net - Fiber Home Package">
                        @error('comment') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-12 mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="disabled" id="disabled" value="1" {{ old('disabled') ? 'checked' : '' }}>
                        <label class="form-check-label font-medium" for="disabled">
                            Create as Disabled (Cannot authenticate until enabled)
                        </label>
                    </div>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:.75rem;padding-top:1.25rem;border-top:1px solid var(--border-subtle);">
                <a href="{{ route('admin.network.pppoe.index', ['router_id' => $selectedRouter?->id]) }}" class="rd-btn rd-btn-ghost" id="cancel-pppoe-btn">Cancel</a>
                <button type="submit" class="rd-btn rd-btn-primary" id="provision-pppoe-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Provision on Router
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
