@extends('layouts.platform')

@section('title', 'SaaS Plan Templates')
@section('page_title', 'Plan Templates')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Header Banner -->
    <div class="rd-card" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.08), rgba(6, 182, 212, 0.06)); border-color: rgba(99, 102, 241, 0.25);">
        <div class="rd-card-body" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="platform-badge-owner">Plan Presets</span>
                    <span style="font-size: 0.75rem; color: var(--text-dim);">&bull; Onboarding Templates</span>
                </div>
                <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0; letter-spacing: -0.01em;">
                    Reusable Plan Templates
                </h1>
                <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0;">
                    Pricing and duration presets for quick tenant onboarding. Templates never restrict custom duration or pricing.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                <a href="{{ route('platform.subscriptions.index') }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <span>&larr; Back to Subscriptions</span>
                </a>
                <a href="{{ route('platform.plans.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ New Plan Template</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Plans Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.25rem;">
        @forelse($plans as $plan)
            <div class="rd-card" style="display: flex; flex-direction: column; justify-content: space-between; {{ !$plan->is_active ? 'opacity: 0.75;' : '' }}">
                <div class="rd-card-body" style="padding: 1.35rem; display: flex; flex-direction: column; gap: 0.85rem;">
                    <!-- Card Top: Name & Status -->
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem;">
                        <div>
                            <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--text-main); margin: 0 0 0.25rem 0;">
                                {{ $plan->name }}
                            </h2>
                            <span style="font-size: 0.72rem; color: var(--text-dim); font-family: var(--font-mono);">
                                {{ $plan->slug }}
                            </span>
                        </div>
                        @if($plan->is_active)
                            <span class="rd-badge badge-success" style="font-size: 0.7rem;">Active</span>
                        @else
                            <span class="rd-badge badge-neutral" style="font-size: 0.7rem;">Inactive</span>
                        @endif
                    </div>

                    <!-- Description -->
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin: 0; min-height: 2.2rem; line-height: 1.4;">
                        {{ $plan->description ?? 'Standard commercial SaaS rental package template.' }}
                    </p>

                    <!-- Key Details Box -->
                    <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.8rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--text-dim);">Duration:</span>
                            <span style="font-weight: 700; color: var(--text-main);">{{ $plan->formattedDuration() }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--text-dim);">Default Price:</span>
                            <span style="font-weight: 800; color: #10b981;">{{ $plan->currency }} {{ number_format($plan->price, 2) }}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--text-dim);">Active Subscriptions:</span>
                            <span style="font-weight: 700; font-family: var(--font-mono); color: var(--text-main);">{{ $plan->subscriptions_count }}</span>
                        </div>
                    </div>
                </div>

                <!-- Card Footer Actions -->
                <div style="padding: 0.85rem 1.35rem; border-top: 1px solid var(--border-subtle); background: rgba(0, 0, 0, 0.05); display: flex; align-items: center; justify-content: flex-end; gap: 0.65rem;">
                    <a href="{{ route('platform.plans.edit', $plan) }}" class="rd-btn rd-btn-secondary rd-btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.85rem;">
                        Edit
                    </a>
                    <form action="{{ route('platform.plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('Delete this plan template?');" style="margin: 0;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm" style="font-size: 0.78rem; padding: 0.35rem 0.85rem;">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="rd-card" style="grid-column: 1 / -1;">
                <div class="rd-card-body" style="text-align: center; padding: 3rem 1.5rem; color: var(--text-dim);">
                    No reusable plan templates configured yet.
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
