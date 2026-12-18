@extends('layouts.app')

@section('title', 'Edit PPPoE Secret — ' . $username)

@section('content')
<div class="rd-page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="page-title">Edit PPPoE User: {{ $username }}</h1>
        <p class="page-subtitle">Update credentials and bandwidth profile on {{ $router->name }}</p>
    </div>
    <div>
        <a href="{{ route('admin.network.pppoe.index', ['router_id' => $router->id]) }}" class="rd-btn rd-btn-ghost" id="back-pppoe-edit-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="16" height="16">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Back to PPPoE
        </a>
    </div>
</div>

<div class="card max-w-2xl mx-auto">
    <div class="card-header">
        <h3 class="card-title">Secret Parameters</h3>
        <p class="text-xs text-muted">Updates are immediately synced to RouterOS via API.</p>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.network.pppoe.update', ['router' => $router->id, 'username' => $username]) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" class="form-control font-mono" value="{{ $username }}" readonly disabled>
                <span class="text-xs text-muted">MikroTik secret username cannot be renamed.</span>
            </div>

            @if($customer)
                <div class="alert alert-info mb-3">
                    <strong>Linked Customer:</strong> {{ $customer->full_name }} ({{ $customer->customer_code }})
                </div>
            @endif

            <div class="mb-3">
                <label class="form-label" for="password">New Password</label>
                <input type="text" name="password" id="password" class="form-control font-mono @error('password') is-invalid @enderror" placeholder="Leave empty to retain existing password">
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="profile">Bandwidth Profile</label>
                <select name="profile" id="profile" class="form-select @error('profile') is-invalid @enderror">
                    @foreach($profiles as $prof)
                        <option value="{{ $prof }}">{{ $prof }}</option>
                    @endforeach
                </select>
                @error('profile') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="comment">Comment</label>
                <input type="text" name="comment" id="comment" class="form-control @error('comment') is-invalid @enderror" placeholder="Optional comment">
                @error('comment') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="disabled" id="disabled" value="1">
                    <label class="form-check-label font-medium" for="disabled">
                        Disable Secret (Immediately terminates session if online)
                    </label>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:.75rem;padding-top:1.25rem;border-top:1px solid var(--border-subtle);">
                <a href="{{ route('admin.network.pppoe.index', ['router_id' => $router->id]) }}" class="rd-btn rd-btn-ghost" id="cancel-pppoe-edit-btn">Cancel</a>
                <button type="submit" class="rd-btn rd-btn-primary" id="update-pppoe-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="17" height="17">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Update PPPoE Secret
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
