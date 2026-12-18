@extends('layouts.platform')

@section('title', 'Module & Feature Access')
@section('page_title', 'Module & Feature Access')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Summary Card -->
    <div class="rd-card" style="border-color: rgba(99, 102, 241, 0.3); background: rgba(99, 102, 241, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner">SaaS Tenant Governance</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Module Restrictions &amp; Capabilities</span>
                </div>
                <h1 style="font-size: 1.35rem; font-weight: 800; color: var(--primary-light); margin: 0 0 0.25rem 0;">
                    Module &amp; Feature Access
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    Enable or restrict specific SaaS modules per ISP tenant. Disabled modules are enforced server-side while preserving existing tenant data and MikroTik sessions.
                </p>
            </div>
            <a href="{{ route('platform.tenant-control.limits') }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                Tenant Resource Limits &rarr;
            </a>
        </div>
    </div>

    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.tenant-control.modules') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 250px; max-width: 400px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search ISP tenant name, slug, owner..." value="{{ request('search') }}">
                </div>
                <button type="submit" class="rd-btn rd-btn-secondary">Search</button>
                @if(request('search'))
                    <a href="{{ route('platform.tenant-control.modules') }}" class="rd-btn rd-btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Tenants Module Cards List -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        @forelse($tenantsData as $row)
        @php
            $tenant = $row['tenant'];
            $enabledModules = $row['enabled_modules'];
        @endphp
        <div class="rd-card">
            <div class="rd-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 1.15rem 1.4rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div class="brand-icon-box" style="width: 36px; height: 36px; font-size: 1rem; background: linear-gradient(135deg, #4f46e5, #06b6d4);">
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
                    <strong style="color: var(--primary-light);">{{ count($enabledModules) }}</strong> of {{ count($supportedModules) }} modules enabled
                </div>
            </div>

            <div class="rd-card-body" style="padding: 1.5rem;">
                <form action="{{ route('platform.tenant-control.modules.update', $tenant) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3" style="margin-bottom: 1.25rem;">
                        @foreach($supportedModules as $modKey => $modInfo)
                        @php
                            $isChecked = in_array($modKey, $enabledModules, true);
                        @endphp
                        <label style="display: flex; align-items: flex-start; gap: 0.65rem; padding: 0.75rem 0.85rem; border-radius: var(--radius-md); border: 1px solid {{ $isChecked ? 'rgba(99, 102, 241, 0.3)' : 'var(--border-subtle)' }}; background: {{ $isChecked ? 'rgba(99, 102, 241, 0.04)' : 'var(--bg-hover)' }}; cursor: pointer; transition: all 0.2s ease;">
                            <input type="checkbox" name="modules[]" value="{{ $modKey }}" {{ $isChecked ? 'checked' : '' }} style="margin-top: 0.2rem; cursor: pointer; width: 16px; height: 16px; accent-color: #6366f1;">
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-size: 0.82rem; font-weight: 700; color: {{ $isChecked ? 'var(--text-main)' : 'var(--text-dim)' }};">{{ $modInfo['name'] }}</div>
                                <span style="display: block; font-size: 0.7rem; color: var(--text-dim); line-height: 1.3; margin-top: 0.15rem;">{{ $modInfo['description'] }}</span>
                            </div>
                        </label>
                        @endforeach
                    </div>

                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                        <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.8rem; padding: 0.5rem 1.25rem;">
                            Save Modules for {{ $tenant->name }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @empty
        <div class="rd-card">
            <div class="rd-card-body" style="padding: 3rem 1rem; text-align: center; color: var(--text-dim);">
                <div style="font-size: 1.1rem; font-weight: 600;">No ISP tenants found</div>
                <span style="font-size: 0.82rem;">Create an ISP workspace to manage SaaS module permissions.</span>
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
