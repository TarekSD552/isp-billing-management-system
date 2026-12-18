@extends('layouts.platform')

@section('title', 'Tenant Resource Limits')
@section('page_title', 'Tenant Resource Limits')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Summary Card -->
    <div class="rd-card" style="border-color: rgba(6, 182, 212, 0.3); background: rgba(6, 182, 212, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner" style="background: rgba(6, 182, 212, 0.15); color: #06b6d4;">Capacity Quotas</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Real-time Usage vs Configured Limits</span>
                </div>
                <h1 style="font-size: 1.35rem; font-weight: 800; color: #06b6d4; margin: 0 0 0.25rem 0;">
                    Tenant Resource Limits
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    Set capacity thresholds for subscriber accounts, internal operators, MikroTik routers, and coverage areas. Leave empty or 0 for Unlimited capacity.
                </p>
            </div>
            <a href="{{ route('platform.tenant-control.modules') }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                &larr; Module &amp; Feature Access
            </a>
        </div>
    </div>

    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.tenant-control.limits') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 250px; max-width: 400px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search ISP tenant, slug, owner..." value="{{ request('search') }}">
                </div>
                <button type="submit" class="rd-btn rd-btn-secondary">Search</button>
                @if(request('search'))
                    <a href="{{ route('platform.tenant-control.limits') }}" class="rd-btn rd-btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Tenants Limit Cards List -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        @forelse($tenantsData as $row)
        @php
            $tenant = $row['tenant'];
            $limits = $row['limits'];
            $usage = $row['usage'];
        @endphp
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 1.15rem 1.4rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div class="brand-icon-box" style="width: 36px; height: 36px; font-size: 1rem; background: linear-gradient(135deg, #06b6d4, #3b82f6);">
                        {{ strtoupper(substr($tenant->name, 0, 1)) }}
                    </div>
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin: 0;">{{ $tenant->name }}</h2>
                            <span class="platform-badge-active" style="font-size: 0.7rem;">{{ ucfirst($tenant->status) }}</span>
                        </div>
                        <span style="font-size: 0.72rem; color: var(--text-dim);">slug: {{ $tenant->slug }} &bull; plan: {{ ucfirst($tenant->plan ?? 'Standard') }} &bull; owner: {{ $tenant->owner_name ?? '—' }}</span>
                    </div>
                </div>
                <div style="font-size: 0.8rem; color: var(--text-muted);">
                    Tenant ID: <code>#{{ $tenant->id }}</code>
                </div>
            </div>

            <div class="rd-card-body" style="padding: 1.5rem;">
                <!-- Real Current Usage Overview -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3" style="margin-bottom: 1.5rem;">
                    <!-- Subscribers -->
                    <div style="padding: 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-hover);">
                        <span style="font-size: 0.72rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Subscribers</span>
                        <div style="font-size: 1.25rem; font-weight: 800; color: var(--text-main); margin-top: 0.15rem;">
                            {{ $usage['subscribers'] }}
                            <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">/ {{ $limits['max_subscribers'] ?: 'Unlimited' }}</span>
                        </div>
                    </div>

                    <!-- Staff -->
                    <div style="padding: 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-hover);">
                        <span style="font-size: 0.72rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Staff Users</span>
                        <div style="font-size: 1.25rem; font-weight: 800; color: var(--text-main); margin-top: 0.15rem;">
                            {{ $usage['staff'] }}
                            <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">/ {{ $limits['max_staff'] ?: 'Unlimited' }}</span>
                        </div>
                    </div>

                    <!-- Routers -->
                    <div style="padding: 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-hover);">
                        <span style="font-size: 0.72rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">MikroTik Routers</span>
                        <div style="font-size: 1.25rem; font-weight: 800; color: var(--text-main); margin-top: 0.15rem;">
                            {{ $usage['routers'] }}
                            <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">/ {{ $limits['max_routers'] ?: 'Unlimited' }}</span>
                        </div>
                    </div>

                    <!-- Areas -->
                    <div style="padding: 0.85rem; border-radius: var(--radius-md); border: 1px solid var(--border-subtle); background: var(--bg-hover);">
                        <span style="font-size: 0.72rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase;">Coverage Areas</span>
                        <div style="font-size: 1.25rem; font-weight: 800; color: var(--text-main); margin-top: 0.15rem;">
                            {{ $usage['areas'] }}
                            <span style="font-size: 0.78rem; font-weight: 600; color: var(--text-muted);">/ {{ $limits['max_areas'] ?: 'Unlimited' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Limits Config Form -->
                <form action="{{ route('platform.tenant-control.limits.update', $tenant) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4" style="margin-bottom: 1.25rem;">
                        <div class="rd-form-group" style="margin-bottom: 0;">
                            <label for="max_subscribers_{{ $tenant->id }}" class="rd-label" style="font-size: 0.78rem; font-weight: 700;">
                                Max Subscribers
                            </label>
                            <input type="number" min="0" name="max_subscribers" id="max_subscribers_{{ $tenant->id }}"
                                   value="{{ old('max_subscribers', $limits['max_subscribers']) }}"
                                   class="rd-input" placeholder="Blank = Unlimited">
                        </div>

                        <div class="rd-form-group" style="margin-bottom: 0;">
                            <label for="max_staff_{{ $tenant->id }}" class="rd-label" style="font-size: 0.78rem; font-weight: 700;">
                                Max Staff Accounts
                            </label>
                            <input type="number" min="0" name="max_staff" id="max_staff_{{ $tenant->id }}"
                                   value="{{ old('max_staff', $limits['max_staff']) }}"
                                   class="rd-input" placeholder="Blank = Unlimited">
                        </div>

                        <div class="rd-form-group" style="margin-bottom: 0;">
                            <label for="max_routers_{{ $tenant->id }}" class="rd-label" style="font-size: 0.78rem; font-weight: 700;">
                                Max MikroTik Routers
                            </label>
                            <input type="number" min="0" name="max_routers" id="max_routers_{{ $tenant->id }}"
                                   value="{{ old('max_routers', $limits['max_routers']) }}"
                                   class="rd-input" placeholder="Blank = Unlimited">
                        </div>

                        <div class="rd-form-group" style="margin-bottom: 0;">
                            <label for="max_areas_{{ $tenant->id }}" class="rd-label" style="font-size: 0.78rem; font-weight: 700;">
                                Max Coverage Areas
                            </label>
                            <input type="number" min="0" name="max_areas" id="max_areas_{{ $tenant->id }}"
                                   value="{{ old('max_areas', $limits['max_areas']) }}"
                                   class="rd-input" placeholder="Blank = Unlimited">
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                        <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.8rem; padding: 0.5rem 1.25rem;">
                            Save Limits for {{ $tenant->name }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @empty
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 3rem 1rem; text-align: center; color: var(--text-dim);">
                <div style="font-size: 1.1rem; font-weight: 600;">No ISP tenants found</div>
                <span style="font-size: 0.82rem;">Create an ISP workspace to configure resource limits.</span>
            </div>
        </div>
        @endforelse
    </div>

    @if($tenants->hasPages())
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            {{ $tenants->links() }}
        </div>
    </div>
    @endif
</div>
@endsection
