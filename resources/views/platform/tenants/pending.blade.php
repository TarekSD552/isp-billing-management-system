@extends('layouts.platform')

@section('title', 'Pending Onboarding ISPs')
@section('page_title', 'Pending Onboarding')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Summary Card -->
    <div class="rd-card" style="border-color: rgba(99, 102, 241, 0.3); background: rgba(99, 102, 241, 0.04);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner" style="background: rgba(99, 102, 241, 0.15); color: var(--primary-light);">Provisioning Pipeline</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Real Incomplete ISP Setups</span>
                </div>
                <h1 style="font-size: 1.35rem; font-weight: 800; color: var(--primary-light); margin: 0 0 0.25rem 0;">
                    Pending Onboarding ISPs ({{ $tenants->total() }})
                </h1>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0;">
                    ISP tenants currently undergoing initial workspace setup, billing profile configuration, staff assignment, or network provisioning.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <a href="{{ route('platform.tenants.create') }}" class="rd-btn rd-btn-primary rd-btn-sm">
                    + Provision New ISP
                </a>
                <a href="{{ route('platform.tenants.index') }}" class="rd-btn rd-btn-secondary rd-btn-sm">
                    &larr; All ISPs
                </a>
            </div>
        </div>
    </div>

    <!-- Controls Bar -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            <form action="{{ route('platform.tenants.pending') }}" method="GET" style="display: flex; gap: 0.75rem; align-items: center; margin: 0; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 260px; max-width: 400px;">
                    <input type="text" name="search" class="rd-input" placeholder="Search pending ISP, owner, email..." value="{{ request('search') }}">
                </div>
                <button type="submit" class="rd-btn rd-btn-secondary">Search</button>
                @if(request('search'))
                    <a href="{{ route('platform.tenants.pending') }}" class="rd-btn rd-btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="rd-card">
        <div class="rd-card-body" style="padding: 0; overflow-x: auto;">
            <table class="rd-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="padding: 0.85rem 1.15rem;">ISP Company Name</th>
                        <th style="padding: 0.85rem 1.15rem;">Owner</th>
                        <th style="padding: 0.85rem 1.15rem;">Provisioning Status</th>
                        <th style="padding: 0.85rem 1.15rem; min-width: 200px;">Onboarding Progress</th>
                        <th style="padding: 0.85rem 1.15rem;">Creation Date</th>
                        <th style="padding: 0.85rem 1.15rem; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenants as $tenant)
                    @php
                        $step = (int) ($tenant->onboarding_step ?? 1);
                        $stepLabels = [
                            1 => 'Step 1/4: Profile & Identity',
                            2 => 'Step 2/4: Billing & Policies',
                            3 => 'Step 3/4: Staff & Admin Account',
                            4 => 'Step 4/4: Network & Router Setup',
                        ];
                        $progressPercent = match($step) {
                            1 => 25,
                            2 => 50,
                            3 => 75,
                            4 => 90,
                            default => 25,
                        };
                        $stepLabel = $stepLabels[$step] ?? "Step {$step}/4";
                    @endphp
                    <tr>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-weight: 700; color: var(--text-main); font-size: 0.95rem;">{{ $tenant->name }}</div>
                            <span style="font-size: 0.72rem; color: var(--text-dim);">slug: {{ $tenant->slug }} &bull; plan: {{ ucfirst($tenant->plan ?? 'standard') }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-weight: 600; color: var(--text-main);">{{ $tenant->owner_name ?: ($tenant->owner()?->name ?? 'Unassigned') }}</div>
                            <span style="font-size: 0.72rem; color: var(--text-dim);">{{ $tenant->email }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            @if($tenant->status === 'pending')
                                <span class="platform-badge-owner" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b;">Pending Setup</span>
                            @elseif($tenant->status === 'active')
                                <span class="platform-badge-active" style="background: rgba(16, 185, 129, 0.15); color: #10b981;">Provisioned</span>
                            @else
                                <span class="platform-badge-owner" style="background: rgba(100, 116, 139, 0.15); color: #94a3b8;">{{ ucfirst($tenant->status) }}</span>
                            @endif
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                                <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.75rem;">
                                    <span style="color: var(--text-main); font-weight: 600;">{{ $stepLabel }}</span>
                                    <span style="color: var(--primary-light); font-weight: 700;">{{ $progressPercent }}%</span>
                                </div>
                                <div style="height: 6px; width: 100%; background: var(--border-subtle); border-radius: 9999px; overflow: hidden;">
                                    <div style="height: 100%; width: {{ $progressPercent }}%; background: linear-gradient(90deg, #6366f1, #06b6d4); border-radius: 9999px;"></div>
                                </div>
                            </div>
                        </td>
                        <td style="padding: 0.85rem 1.15rem;">
                            <div style="font-size: 0.82rem; color: var(--text-main);">{{ $tenant->created_at?->format('M d, Y') ?? '—' }}</div>
                            <span style="font-size: 0.7rem; color: var(--text-dim);">{{ $tenant->created_at?->format('h:i A') }}</span>
                        </td>
                        <td style="padding: 0.85rem 1.15rem; text-align: right;">
                            <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <a href="{{ route('platform.tenants.show', $tenant) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.78rem;">
                                    View / Continue Setup &rarr;
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="padding: 3.5rem 1rem; text-align: center; color: var(--text-dim);">
                            <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(16, 185, 129, 0.12); color: #10b981; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.25rem;">
                                All ISP Workspaces Completed
                            </div>
                            <span style="font-size: 0.82rem;">Every provisioned ISP has fully concluded the initial onboarding workflow.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tenants->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--border-subtle);">
            {{ $tenants->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
