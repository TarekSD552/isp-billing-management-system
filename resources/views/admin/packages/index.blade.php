@extends('layouts.app')

@section('title', __('packages.title'))

@section('content')
<!-- Ambient Header Banner -->
<div class="pkg-header-banner">
    <div>
        <nav class="breadcrumb-nav" style="margin-bottom: 0.4rem;">
            <a href="{{ route('admin.dashboard') }}">{{ __('navigation.dashboard') }}</a>
            <span class="breadcrumb-separator">/</span>
            <span style="color: var(--text-dim);">{{ __('navigation.network') }}</span>
            <span class="breadcrumb-separator">/</span>
            <span style="color: var(--text-main); font-weight: 600;">{{ __('packages.title') }}</span>
        </nav>
        <h1 class="page-title" style="margin: 0; font-size: 1.6rem; letter-spacing: -0.02em;">{{ __('packages.management') }}</h1>
        <p class="page-desc" style="margin: 0.25rem 0 0 0;">{{ __('packages.subtitle') }}</p>
    </div>
    <div>
        <a href="{{ route('admin.packages.create') }}" class="pkg-create-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('packages.create_new') }}</span>
        </a>
    </div>
</div>

<!-- Top Summary Stats Strip -->
<div class="pkg-stats-strip">
    <div class="pkg-stat-card">
        <div class="pkg-stat-icon" style="background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
        </div>
        <div>
            <div class="pkg-stat-label">{{ __('packages.total_packages') }}</div>
            <div class="pkg-stat-value">{{ $packages->total() }}</div>
        </div>
    </div>

    <div class="pkg-stat-card">
        <div class="pkg-stat-icon" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div>
            <div class="pkg-stat-label">{{ __('packages.active_tiers') }}</div>
            <div class="pkg-stat-value" style="color: var(--success);">{{ $packages->where('is_active', true)->count() }}</div>
        </div>
    </div>

    <div class="pkg-stat-card">
        <div class="pkg-stat-icon" style="background: linear-gradient(135deg, #0891b2 0%, #06b6d4 100%); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>
        <div>
            <div class="pkg-stat-label">{{ __('packages.assigned_subscribers') }}</div>
            <div class="pkg-stat-value" style="color: var(--cyan-fiber);">{{ $packages->sum('customers_count') }}</div>
        </div>
    </div>

    <div class="pkg-stat-card">
        <div class="pkg-stat-icon" style="background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
        </div>
        <div>
            <div class="pkg-stat-label">{{ __('packages.peak_speed_tier') }}</div>
            <div class="pkg-stat-value" style="color: var(--warning);">{{ $packages->max('speed_mbps') ?? 0 }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--text-dim);">Mbps</span></div>
        </div>
    </div>
</div>

<!-- Search & Filtering Toolbar -->
<div class="pkg-filter-bar">
    <form action="{{ route('admin.packages.index') }}" method="GET" class="pkg-filter-form">
        <!-- Search -->
        <div class="pkg-search-wrap" style="position: relative; flex: 1 1 240px; min-width: min(100%, 220px);">
            <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: var(--text-dim); pointer-events: none; display: flex;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </span>
            <input 
                type="text" 
                name="search" 
                value="{{ request('search') }}" 
                class="reg-input font-mono" 
                placeholder="{{ __('packages.search_placeholder') }}" 
                style="padding-left: 2.45rem; height: 38px; font-size: 0.85rem; width: 100%; box-sizing: border-box;"
            >
        </div>

        <!-- Status Filter -->
        <div class="pkg-status-select-wrap" style="flex: 0 1 150px; min-width: min(100%, 130px);">
            <select name="status" class="reg-input" style="height: 38px; font-size: 0.85rem; width: 100%;">
                <option value="">{{ __('packages.all_statuses') }}</option>
                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>{{ __('common.active') }}</option>
                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>{{ __('common.disabled') }}</option>
            </select>
        </div>

        <!-- Action Buttons -->
        <div class="pkg-filter-actions" style="display: inline-flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
            <button type="submit" class="rd-btn rd-btn-primary rd-btn-sm" style="height: 38px; padding: 0 1.1rem; display: inline-flex; align-items: center; gap: 0.4rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                </svg>
                <span>{{ __('common.filter') }}</span>
            </button>

            @if(request()->filled('search') || request()->has('status') && request('status') !== '')
            <a href="{{ route('admin.packages.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="height: 38px; display: inline-flex; align-items: center;">
                {{ __('common.reset') }}
            </a>
            @endif
        </div>
    </form>

    <!-- Layout Switcher (Cards vs Table) -->
    <div class="pkg-view-switcher" style="display: inline-flex; background: rgba(11, 17, 33, 0.7); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: var(--radius-sm); padding: 0.2rem; gap: 0.2rem; flex-shrink: 0;">
        <button 
            type="button" 
            id="viewCardsBtn" 
            onclick="switchView('cards')" 
            title="{{ __('common.cards') }}"
            style="background: var(--primary); color: #fff; border: none; padding: 0.4rem 0.65rem; border-radius: 4px; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; font-size: 0.78rem; font-weight: 600;"
        >
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span>{{ __('common.cards') }}</span>
        </button>
        <button 
            type="button" 
            id="viewTableBtn" 
            onclick="switchView('table')" 
            title="{{ __('common.table') }}"
            style="background: transparent; color: var(--text-muted); border: none; padding: 0.4rem 0.65rem; border-radius: 4px; cursor: pointer; display: flex; align-items: center; gap: 0.35rem; font-size: 0.78rem; font-weight: 600;"
        >
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
            </svg>
            <span>{{ __('common.table') }}</span>
        </button>
    </div>
</div>

<!-- ========================================== -->
<!-- VIEW 1: PREMIUM CARDS GRID (DEFAULT)       -->
<!-- ========================================== -->
<div id="packagesCardsView" class="pkg-grid">
    @php
        $maxSubscribers = $packages->max('customers_count') ?? 0;
        $maxSpeed = $packages->max('speed_mbps') ?? 0;
    @endphp

    @forelse($packages as $pkg)
    @php
        $isPopular = ($maxSubscribers > 0 && $pkg->customers_count == $maxSubscribers) || ($pkg->customers_count >= 5);
        $isTopSpeed = ($maxSpeed > 0 && $pkg->speed_mbps == $maxSpeed);
    @endphp
    <div class="pkg-card {{ $isPopular ? 'is-popular' : '' }} {{ !$pkg->is_active ? 'is-inactive' : '' }}">
        <!-- Card Top Header -->
        <div class="pkg-card-top">
            <div class="pkg-card-header-left">
                <div class="reg-icon-box {{ $isPopular ? 'reg-icon-purple' : ($pkg->speed_mbps >= 30 ? 'reg-icon-cyan' : 'reg-icon-amber') }} pkg-card-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div class="pkg-card-title-group">
                    <h3 class="pkg-card-title" title="{{ $pkg->name }}">
                        {{ $pkg->name }}
                    </h3>
                    @if($pkg->description)
                    <p class="pkg-card-desc" title="{{ $pkg->description }}">
                        {{ $pkg->description }}
                    </p>
                    @else
                    <p class="pkg-card-desc pkg-card-desc-empty" aria-hidden="true">&nbsp;</p>
                    @endif
                </div>
            </div>

            <!-- Status & Highlight Badges -->
            <div class="pkg-card-badge-row">
                @if($isPopular)
                <span class="rd-badge pkg-badge-popular" title="{{ __('packages.popular') }}">
                    ★ {{ __('packages.popular') }}
                </span>
                @elseif($isTopSpeed)
                <span class="rd-badge pkg-badge-peak" title="{{ __('packages.peak_speed_tier') }}">
                    ⚡ {{ __('packages.peak_speed_tier') }}
                </span>
                @endif

                @if($pkg->is_active)
                <span class="rd-badge badge-success pkg-badge-status" title="{{ __('common.active') }}">
                    <span class="pulse-dot"></span>{{ __('common.active') }}
                </span>
                @else
                <span class="rd-badge badge-neutral pkg-badge-status" title="{{ __('common.disabled') }}">
                    {{ __('common.disabled') }}
                </span>
                @endif
            </div>
        </div>

        <!-- Card Body -->
        <div class="pkg-card-body">
            <!-- Bandwidth & Rate Hero -->
            <div class="pkg-speed-hero">
                <div>
                    <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-dim); font-weight: 600; margin-bottom: 0.2rem;">{{ __('packages.speed') }}</div>
                    <div class="pkg-speed-number">
                        {{ $pkg->speed_mbps }}<span class="pkg-speed-unit">Mbps</span>
                    </div>
                    <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.2rem; display: flex; align-items: center; gap: 0.35rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                        <span>Up: {{ $pkg->upload_speed_mbps ?? $pkg->speed_mbps }} Mbps</span>
                    </div>
                </div>

                <div style="text-align: right;">
                    <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-dim); font-weight: 600; margin-bottom: 0.2rem;">{{ __('packages.pricing_tariff') }}</div>
                    <div class="pkg-price-unit">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 0) }}
                    </div>
                    <div style="font-size: 0.72rem; color: var(--text-dim); font-family: var(--font-mono); margin-top: 0.15rem;">
                        / {{ $pkg->validity_days }} {{ __('common.days') ?? 'days' }}
                    </div>
                </div>
            </div>

            <!-- Technical & Network Metadata Grid -->
            <div class="pkg-meta-grid">
                <div class="pkg-meta-item">
                    <span class="pkg-meta-label">{{ __('packages.billing_cycle') }}</span>
                    <span class="pkg-meta-val">{{ ucfirst($pkg->billing_type) }}</span>
                </div>
                <div class="pkg-meta-item">
                    <span class="pkg-meta-label">{{ __('packages.assigned_subscribers') }}</span>
                    <span class="pkg-meta-val" style="color: {{ $pkg->customers_count > 0 ? 'var(--cyan-fiber)' : 'var(--text-dim)' }}; display: flex; align-items: center; gap: 0.3rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>{{ $pkg->customers_count }}</span>
                    </span>
                </div>
                <div class="pkg-meta-item" style="grid-column: span 2;">
                    <span class="pkg-meta-label">{{ __('packages.mikrotik_profile') }}</span>
                    <span class="pkg-meta-val font-mono" style="font-size: 0.76rem; color: var(--primary-light);">
                        {{ $pkg->mikrotik_profile ?: 'default-queue' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Card Actions Footer -->
        <div class="pkg-card-footer" style="gap: 0.5rem;">
            <a href="{{ route('admin.packages.show', $pkg) }}" class="rd-btn rd-btn-primary rd-btn-sm" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem;" title="{{ __('common.view') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span>{{ __('common.view') }}</span>
            </a>

            <a href="{{ route('admin.packages.edit', $pkg) }}" class="rd-btn rd-btn-outline rd-btn-sm" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem;" title="{{ __('common.edit') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                </svg>
                <span>{{ __('common.edit') }}</span>
            </a>

            <form action="{{ route('admin.packages.destroy', $pkg) }}" method="POST" onsubmit="return confirm('{{ __('common.confirm_delete') }}');" style="display: inline;">
                @csrf
                @method('DELETE')
                <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm" style="padding: 0.4rem 0.65rem;" title="{{ __('common.delete') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
    @empty
    <div style="grid-column: 1 / -1;">
        <div class="rd-card" style="padding: 3rem 1.5rem; text-align: center;">
            <div style="width: 56px; height: 56px; border-radius: 14px; background: rgba(99, 102, 241, 0.12); border: 1px solid rgba(99, 102, 241, 0.25); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem auto; color: var(--primary-light);">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.4rem;">{{ __('packages.no_packages_found') }}</h3>
            <p style="font-size: 0.85rem; color: var(--text-muted); max-width: 420px; margin: 0 auto 1.5rem auto;">
                {{ __('packages.subtitle') }}
            </p>
            <a href="{{ route('admin.packages.create') }}" class="pkg-create-btn" style="display: inline-flex;">
                {{ __('packages.create_new') }}
            </a>
        </div>
    </div>
    @endforelse
</div>

<!-- ========================================== -->
<!-- VIEW 2: MODERN SAAS DATA TABLE (OPTIONAL)  -->
<!-- ========================================== -->
<div id="packagesTableView" class="rd-card" style="display: none; margin-bottom: 1.5rem;">
    <div class="rd-table-responsive">
        <table class="rd-table">
            <thead>
                <tr>
                    <th>{{ __('packages.plan_name') }}</th>
                    <th>{{ __('packages.speed') }}</th>
                    <th>{{ __('packages.price') }}</th>
                    <th>{{ __('packages.validity_days') }}</th>
                    <th>{{ __('packages.mikrotik_profile') }}</th>
                    <th>{{ __('packages.assigned_subscribers') }}</th>
                    <th>{{ __('packages.status') }}</th>
                    <th style="text-align: right;">{{ __('packages.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($packages as $pkg)
                <tr>
                    <td>
                        <div style="font-weight: 700; color: var(--text-main); font-size: 0.95rem;">
                            {{ $pkg->name }}
                        </div>
                        @if($pkg->description)
                        <div style="font-size: 0.74rem; color: var(--text-dim); max-width: 280px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $pkg->description }}
                        </div>
                        @endif
                    </td>
                    <td>
                        <div style="font-weight: 700; color: var(--cyan-fiber);">
                            {{ $pkg->speed_mbps }} Mbps
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-dim);">
                            Up: {{ $pkg->upload_speed_mbps ?? $pkg->speed_mbps }} Mbps
                        </div>
                    </td>
                    <td style="font-family: var(--font-mono); font-weight: 700; color: var(--text-main); font-size: 0.95rem;">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($pkg->price, 2) }}
                    </td>
                    <td>
                        <span class="rd-badge badge-neutral" style="font-size: 0.75rem;">
                            {{ $pkg->validity_days }} {{ __('common.days') ?? 'Days' }} ({{ ucfirst($pkg->billing_type) }})
                        </span>
                    </td>
                    <td style="font-family: var(--font-mono); font-size: 0.82rem; color: var(--primary-light);">
                        {{ $pkg->mikrotik_profile ?: 'default' }}
                    </td>
                    <td>
                        <span class="rd-badge {{ $pkg->customers_count > 0 ? 'badge-info' : 'badge-neutral' }}" style="font-family: var(--font-mono); font-weight: 600; font-size: 0.75rem;">
                            {{ $pkg->customers_count }}
                        </span>
                    </td>
                    <td>
                        @if($pkg->is_active)
                            <span class="rd-badge badge-success" style="font-size: 0.72rem;"><span class="pulse-dot"></span>{{ __('common.active') }}</span>
                        @else
                            <span class="rd-badge badge-neutral" style="font-size: 0.72rem;">{{ __('common.disabled') }}</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 0.35rem;">
                            <a href="{{ route('admin.packages.show', $pkg) }}" class="rd-btn rd-btn-primary rd-btn-sm" title="{{ __('common.view') }}">
                                {{ __('common.view') }}
                            </a>
                            <a href="{{ route('admin.packages.edit', $pkg) }}" class="rd-btn rd-btn-outline rd-btn-sm" title="{{ __('common.edit') }}">
                                {{ __('common.edit') }}
                            </a>
                            <form action="{{ route('admin.packages.destroy', $pkg) }}" method="POST" onsubmit="return confirm('{{ __('common.confirm_delete') }}');" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rd-btn rd-btn-danger rd-btn-sm" title="{{ __('common.delete') }}">
                                    {{ __('common.delete') }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8">
                        <div class="rd-empty-state">
                            <div class="empty-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                            </div>
                            <div class="empty-title">{{ __('packages.no_packages_found') }}</div>
                            <p class="empty-desc">{{ __('packages.subtitle') }}</p>
                            <a href="{{ route('admin.packages.create') }}" class="pkg-create-btn rd-btn-sm">
                                {{ __('packages.create_new') }}
                            </a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination Footer -->
@if($packages->hasPages())
<div class="rd-card" style="padding: 1rem 1.5rem; margin-top: 1rem;">
    {{ $packages->links() }}
</div>
@endif

<script>
    function switchView(viewMode) {
        const cardsView = document.getElementById('packagesCardsView');
        const tableView = document.getElementById('packagesTableView');
        const cardsBtn = document.getElementById('viewCardsBtn');
        const tableBtn = document.getElementById('viewTableBtn');

        if (viewMode === 'table') {
            cardsView.style.display = 'none';
            tableView.style.display = 'block';
            tableBtn.style.background = 'var(--primary)';
            tableBtn.style.color = '#fff';
            cardsBtn.style.background = 'transparent';
            cardsBtn.style.color = 'var(--text-muted)';
            localStorage.setItem('rongdhonu_pkg_view', 'table');
        } else {
            cardsView.style.display = 'grid';
            tableView.style.display = 'none';
            cardsBtn.style.background = 'var(--primary)';
            cardsBtn.style.color = '#fff';
            tableBtn.style.background = 'transparent';
            tableBtn.style.color = 'var(--text-muted)';
            localStorage.setItem('rongdhonu_pkg_view', 'cards');
        }
    }

    // Restore saved layout preference
    document.addEventListener('DOMContentLoaded', function() {
        const savedView = localStorage.getItem('rongdhonu_pkg_view');
        if (savedView === 'table') {
            switchView('table');
        }
    });
</script>
@endsection
