@extends('layouts.customer')

@section('title', __('portal.dashboard'))

@section('content')
@php
    $custInitials = \App\Services\MikroTik\NetworkMonitoringService::generateInitials($user->name);
    $custAvatarBg = \App\Services\MikroTik\NetworkMonitoringService::generateAvatarColor($user->name);

    $isNetOnline = ($networkStatus['status'] ?? '') === 'online';
    $overlayTitle = __('portal.overlay_no_router_title');
    $overlayDesc = __('portal.overlay_no_router_desc');
    $overlayIcon = '⚙️';

    if (($networkStatus['status'] ?? '') === 'router_offline') {
        $overlayTitle = __('portal.overlay_router_offline_title');
        $overlayDesc = __('portal.overlay_router_offline_desc');
        $overlayIcon = '📡';
    } elseif (($networkStatus['status'] ?? '') === 'offline') {
        $overlayTitle = __('portal.overlay_offline_title');
        $overlayDesc = __('portal.overlay_offline_desc');
        $overlayIcon = '🔴';
    } elseif (($networkStatus['status'] ?? '') === 'suspended') {
        $overlayTitle = __('portal.overlay_suspended_title');
        $overlayDesc = __('portal.overlay_suspended_desc');
        $overlayIcon = '🚫';
    } elseif (($networkStatus['status'] ?? '') === 'no_binding') {
        $overlayTitle = __('portal.overlay_no_binding_title');
        $overlayDesc = __('portal.overlay_no_binding_desc');
        $overlayIcon = '🔗';
    }
@endphp

<!-- =====================================================================
     ROW 1: WELCOME HEADER / SUBSCRIBER ACTIONS
     ===================================================================== -->
<div class="page-header" style="margin-bottom: 1.75rem; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
    <div style="display: flex; align-items: center; gap: 1rem; min-width: 0;">
        <div style="width: 48px; height: 48px; border-radius: 12px; background: {{ $custAvatarBg }}; color: #ffffff; font-weight: 800; font-family: var(--font-mono); font-size: 1.15rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 14px rgba(0,0,0,0.35); border: 2px solid rgba(255,255,255,0.15); flex-shrink: 0;">
            {{ $custInitials }}
        </div>
        <div style="min-width: 0;">
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.25rem; flex-wrap: wrap;">
                <h1 class="page-title" style="margin: 0; font-size: 1.45rem; font-weight: 800; letter-spacing: -0.02em;">
                    {{ __('portal.welcome') }}, {{ $user->name }}
                </h1>
                <span class="rd-badge {{ $customer->status === 'active' ? 'badge-success' : ($customer->status === 'suspended' ? 'badge-danger' : 'badge-warning') }}" style="font-size: 0.75rem; padding: 0.2rem 0.65rem;">
                    @if($customer->status === 'active')
                        <span class="pulse-dot"></span>
                    @endif
                    {{ __('portal.status_' . $customer->status) }} {{ __('portal.line') }}
                </span>
            </div>
            <p class="page-desc" style="margin: 0; font-size: 0.82rem; color: var(--text-dim); display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span>{{ __('portal.high_speed_broadband') }}</span>
                <span>&bull;</span>
                <span>{{ __('portal.subscriber_id') }}: <strong style="font-family: var(--font-mono); color: var(--cyan-fiber); letter-spacing: 0.04em;">{{ $customer->customer_code }}</strong></span>
                @if($customer->ip_address)
                    <span>&bull;</span>
                    <span>{{ __('portal.assigned_ip') }}: <strong style="font-family: var(--font-mono); color: var(--text-muted);">{{ $customer->ip_address }}</strong></span>
                @endif
            </p>
        </div>
    </div>

    <div style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap;">
        <a href="{{ route('customer.payments.create') }}" class="rd-btn rd-btn-primary" style="padding: 0.55rem 1.15rem; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.45rem; box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ __('portal.pay_bill') }}</span>
        </a>
        <a href="{{ route('customer.tickets.create') }}" class="rd-btn rd-btn-outline" style="padding: 0.55rem 1.15rem; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.45rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
            <span>{{ __('portal.report_issue') }}</span>
        </a>
    </div>
</div>

<!-- =====================================================================
     PROMOTIONAL BANNER CAROUSEL / SLIDER (Phase 7)
     ===================================================================== -->
@if(isset($banners) && $banners->isNotEmpty())
<div class="promotional-banner-wrapper" style="margin-bottom: 2rem; position: relative; width: 100%;">
    <style>
        .promo-slider-container {
            position: relative;
            width: 100%;
            height: auto;
            aspect-ratio: 1920 / 600;
            border-radius: var(--radius-lg, 16px);
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
            border: 1px solid var(--border-subtle);
            background: var(--bg-card);
        }
        .promo-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            z-index: 10;
        }
        .promo-nav-btn:hover {
            background: rgba(99, 102, 241, 0.9) !important;
            transform: translateY(-50%) scale(1.08) !important;
        }
        .promo-prev-btn { left: 1rem; }
        .promo-next-btn { right: 1rem; }
        .promo-dot {
            height: 8px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 0;
        }
        @media (max-width: 640px) {
            .promo-nav-btn {
                width: 28px !important;
                height: 28px !important;
            }
            .promo-prev-btn { left: 0.35rem !important; }
            .promo-next-btn { right: 0.35rem !important; }
            .promo-nav-btn svg {
                width: 14px !important;
                height: 14px !important;
            }
            .promo-dots {
                bottom: 0.5rem !important;
                gap: 0.35rem !important;
                padding: 0.2rem 0.5rem !important;
            }
        }
    </style>
    <div id="promotionalBannerSlider" class="promo-slider promo-slider-container">
        <!-- Slides Track -->
        <div class="promo-slides-track" id="promoSlidesTrack" style="display: flex; width: 100%; height: 100%; transition: transform 0.5s cubic-bezier(0.25, 1, 0.5, 1);">
            @foreach($banners as $index => $banner)
                <div class="promo-slide" style="flex: 0 0 100%; width: 100%; height: 100%; position: relative; overflow: hidden;" data-index="{{ $index }}">
                    @if($banner->hasLink())
                        <a href="{{ $banner->link_url }}" target="_blank" rel="noopener noreferrer" class="promo-slide-link" style="display: block; width: 100%; height: 100%; text-decoration: none; position: relative;" title="{{ $banner->title }}">
                            <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" style="width: 100%; height: 100%; object-fit: cover; object-position: center; display: block;" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                        </a>
                    @else
                        <div class="promo-slide-item" style="width: 100%; height: 100%; position: relative;">
                            <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" style="width: 100%; height: 100%; object-fit: cover; object-position: center; display: block;" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if($banners->count() > 1)
            <!-- Navigation Controls (Only if multiple banners) -->
            <button type="button" class="promo-nav-btn promo-prev-btn" id="promoPrevBtn" aria-label="Previous Slide">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <button type="button" class="promo-nav-btn promo-next-btn" id="promoNextBtn" aria-label="Next Slide">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                </svg>
            </button>

            <!-- Pagination Dots -->
            <div class="promo-dots" id="promoDots" style="position: absolute; bottom: 0.85rem; left: 50%; transform: translateX(-50%); display: flex; gap: 0.5rem; z-index: 10; padding: 0.35rem 0.65rem; border-radius: 20px; background: rgba(15, 23, 42, 0.45); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);">
                @foreach($banners as $index => $banner)
                    <button type="button" class="promo-dot {{ $index === 0 ? 'active' : '' }}" data-slide="{{ $index }}" aria-label="Slide {{ $index + 1 }}" style="width: {{ $index === 0 ? '22px' : '8px' }}; background: {{ $index === 0 ? 'var(--primary, #6366f1)' : 'rgba(255, 255, 255, 0.4)' }};"></button>
                @endforeach
            </div>
        @endif
    </div>
</div>

@if($banners->count() > 1)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const slider = document.getElementById('promotionalBannerSlider');
    const track = document.getElementById('promoSlidesTrack');
    const prevBtn = document.getElementById('promoPrevBtn');
    const nextBtn = document.getElementById('promoNextBtn');
    const dots = document.querySelectorAll('.promo-dot');
    const totalSlides = {{ $banners->count() }};
    let currentIndex = 0;
    let autoplayTimer = null;
    const AUTOPLAY_INTERVAL = 3000;

    function updateSlider(index) {
        currentIndex = (index + totalSlides) % totalSlides;
        if (track) {
            track.style.transform = `translateX(-${currentIndex * 100}%)`;
        }

        dots.forEach((dot, i) => {
            if (i === currentIndex) {
                dot.classList.add('active');
                dot.style.width = '22px';
                dot.style.background = 'var(--primary, #6366f1)';
            } else {
                dot.classList.remove('active');
                dot.style.width = '8px';
                dot.style.background = 'rgba(255, 255, 255, 0.4)';
            }
        });
    }

    function startAutoplay() {
        stopAutoplay();
        autoplayTimer = setInterval(function () {
            updateSlider(currentIndex + 1);
        }, AUTOPLAY_INTERVAL);
    }

    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function (e) {
            e.preventDefault();
            updateSlider(currentIndex + 1);
            startAutoplay();
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function (e) {
            e.preventDefault();
            updateSlider(currentIndex - 1);
            startAutoplay();
        });
    }

    dots.forEach((dot) => {
        dot.addEventListener('click', function () {
            const slideIndex = parseInt(this.getAttribute('data-slide'), 10);
            updateSlider(slideIndex);
            startAutoplay();
        });
    });

    if (slider) {
        slider.addEventListener('mouseenter', stopAutoplay);
        slider.addEventListener('mouseleave', startAutoplay);

        // Touch & Swipe gesture handling
        let touchStartX = 0;
        let touchEndX = 0;

        slider.addEventListener('touchstart', function (e) {
            touchStartX = e.touches[0].clientX;
            stopAutoplay();
        }, { passive: true });

        slider.addEventListener('touchmove', function (e) {
            touchEndX = e.touches[0].clientX;
        }, { passive: true });

        slider.addEventListener('touchend', function () {
            const diffX = touchStartX - touchEndX;
            if (Math.abs(diffX) > 40 && touchEndX !== 0) {
                if (diffX > 0) {
                    updateSlider(currentIndex + 1);
                } else {
                    updateSlider(currentIndex - 1);
                }
            }
            touchStartX = 0;
            touchEndX = 0;
            startAutoplay();
        });
    }

    // Pause autoplay when tab is hidden, resume when tab is active
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stopAutoplay();
        } else {
            startAutoplay();
        }
    });

    // Start autoplay initially
    startAutoplay();
});
</script>
@endif
@endif

<!-- =====================================================================
     ROW 2: TOP SUMMARY CARDS (Balanced 4-Card Responsive Grid)
     Desktop: 4 in a row | Tablet: 2x2 | Mobile: 1 per row
     ===================================================================== -->
<div class="stat-grid" style="margin-bottom: 2rem;">
    <!-- 1. Internet Connectivity -->
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('portal.internet_connectivity') }}</span>
            <div class="stat-icon {{ $networkStatus['status'] === 'online' ? 'cyan' : ($networkStatus['status'] === 'suspended' ? 'danger' : 'warning') }}" style="width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z" />
                </svg>
            </div>
        </div>
        <div>
            <div class="stat-value" style="font-size: 1.25rem; display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                @if($networkStatus['status'] === 'online')
                    <span class="pulse-dot"></span>
                    <span style="color: var(--success); font-weight: 800;">{{ __('portal.online') }}</span>
                @elseif($networkStatus['status'] === 'suspended')
                    <span style="color: var(--danger); font-weight: 800;">{{ __('portal.suspended') }}</span>
                @elseif($networkStatus['status'] === 'offline')
                    <span style="color: var(--text-muted); font-weight: 800;">{{ __('portal.offline') }}</span>
                @elseif($networkStatus['status'] === 'not_connected')
                    <span style="color: #f59e0b; font-weight: 800;">{{ __('portal.not_connected') }}</span>
                @elseif($networkStatus['status'] === 'not_configured')
                    <span style="color: var(--text-muted); font-weight: 700; font-size: 1.05rem;">{{ __('portal.not_configured') }}</span>
                @else
                    <span style="color: #f59e0b; font-weight: 700; font-size: 1.05rem;">{{ $networkStatus['label'] ?? __('portal.no_data_available') }}</span>
                @endif
            </div>
            <div class="stat-subtext" style="font-size: 0.76rem; color: var(--text-dim); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $networkStatus['details'] ?? __('portal.line_verified') }}">
                <span>{{ $networkStatus['details'] ?? __('portal.line_verified') }}</span>
            </div>
        </div>
    </div>

    <!-- 2. Subscribed Plan -->
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('portal.subscribed_plan') }}</span>
            <div class="stat-icon cyan" style="width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                </svg>
            </div>
        </div>
        <div>
            <div class="stat-value" style="font-size: 1.15rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $customer->package->name ?? __('portal.standard_package') }}">
                {{ $customer->package->name ?? __('portal.standard_package') }}
            </div>
            <div class="stat-subtext" style="font-size: 0.76rem; color: var(--text-dim); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.25rem;">
                <span>
                    <span style="color: #06b6d4; font-weight: 700;" title="{{ __('portal.download_speed') }}">&darr; {{ $customer->package->speed_mbps ?? 0 }}M</span>
                    <span style="color: var(--text-muted); margin: 0 1px;">/</span>
                    <span style="color: #a78bfa; font-weight: 700;" title="{{ __('portal.upload_speed') }}">&uarr; {{ $customer->package->upload_speed_mbps ?? ($customer->package->speed_mbps ?? 0) }}M</span>
                </span>
                <span style="font-family: var(--font-mono); color: var(--text-muted); font-weight: 600;">{{ setting('currency_symbol', '৳') }}{{ number_format($customer->effective_monthly_bill ?? ($customer->package->price ?? 0), 2) }}/mo</span>
            </div>
        </div>
    </div>

    <!-- 3. Current Outstanding Due & Account Credit -->
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('portal.billing_balance') }}</span>
            <div class="stat-icon {{ $currentDue > 0 ? 'warning' : (($customer->credit_balance ?? 0) > 0 ? 'cyan' : 'emerald') }}" style="width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                </svg>
            </div>
        </div>
        <div>
            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 0.25rem;">
                <div>
                    <span style="font-size: 0.72rem; color: var(--text-dim); display: block;">{{ __('portal.current_due_balance') }}</span>
                    <span class="stat-value" style="font-family: var(--font-mono); font-size: 1.25rem; font-weight: 800; color: {{ $currentDue > 0 ? 'var(--danger)' : 'var(--success)' }};">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($currentDue, 2) }}
                    </span>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 0.72rem; color: var(--text-dim); display: block;">{{ __('portal.account_credit') }}</span>
                    <span class="stat-value" style="font-family: var(--font-mono); font-size: 1.25rem; font-weight: 800; color: {{ ($customer->credit_balance ?? 0) > 0 ? 'var(--cyan-fiber)' : 'var(--text-muted)' }};">
                        {{ setting('currency_symbol', '৳') }}{{ number_format($customer->credit_balance ?? 0, 2) }}
                    </span>
                </div>
            </div>
            <div class="stat-subtext" style="font-size: 0.76rem; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-subtle); padding-top: 0.25rem; margin-top: 0.2rem;">
                @if($currentDue > 0)
                    <a href="{{ route('customer.payments.create') }}" style="color: var(--danger); font-weight: 700; text-decoration: underline;">{{ __('portal.pay_now') }} &rarr;</a>
                @elseif(($customer->credit_balance ?? 0) > 0)
                    <span style="color: var(--cyan-fiber); font-weight: 600;">{{ __('portal.advance_credit_available') }}</span>
                @else
                    <span style="color: var(--success); font-weight: 600;">{{ __('portal.all_dues_cleared') }}</span>
                @endif
                @if($lastPayment)
                    <span style="color: var(--text-dim); font-size: 0.7rem;" title="Last Payment Date">{{ __('portal.last_payment') }}: {{ setting('currency_symbol', '৳') }}{{ number_format($lastPayment->amount, 0) }}</span>
                @endif
            </div>
        </div>
    </div>

    <!-- 4. Billing Cycle & Expiry -->
    <div class="rd-stat-card">
        <div class="stat-header">
            <span class="stat-title">{{ __('portal.billing_cycle') }}</span>
            <div class="stat-icon primary" style="width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center;">
                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.253 3.75h18M4.5 7.5h15a2.25 2.25 0 012.25 2.25v10.5A2.25 2.25 0 0119.5 22.5h-15A2.25 2.25 0 012.25 20.25V9.75A2.25 2.25 0 014.5 7.5z" />
                </svg>
            </div>
        </div>
        <div>
            <div class="stat-value" style="font-size: 1.25rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem;">
                @if($remainingDays !== null)
                    <span style="color: {{ $remainingDays <= 3 ? 'var(--danger)' : 'var(--primary-light)' }};">{{ __('portal.days_left', ['days' => $remainingDays]) }}</span>
                @elseif($customer->expiry_date)
                    <span style="font-size: 1.05rem;">{{ __('portal.exp') }}: {{ $customer->expiry_date->format('d M Y') }}</span>
                @else
                    <span>{{ __('portal.monthly_cycle') }}</span>
                @endif
            </div>
            <div class="stat-subtext" style="font-size: 0.76rem; color: var(--text-dim); display: flex; justify-content: space-between; align-items: center;">
                <span>{{ __('portal.due_day', ['day' => $customer->billing_due_date ?? 10]) }}</span>
                @if($customer->expiry_date)
                    <span style="font-family: var(--font-mono); color: var(--text-muted);" title="Account Expiry">{{ $customer->expiry_date->format('d M') }}</span>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- =====================================================================
     ROW 3: PREMIUM LIVE INTERNET MONITORING (FULL WIDTH)
     Strict Zero Fake Data: All metrics come directly from MikroTik RouterOS API.
     Polls /customer/live-traffic every 5 seconds (auto-pauses when tab is hidden).
     ===================================================================== -->
<div style="margin-bottom: 2rem;">
    <div class="rd-card lbw-card" id="cust-live-bandwidth-card" style="padding: 0; overflow: hidden; position: relative; border: 1px solid rgba(6, 182, 212, 0.25); box-shadow: 0 12px 32px -8px rgba(0, 0, 0, 0.55), 0 0 20px -5px rgba(6, 182, 212, 0.12);">
        
        <!-- Header Row -->
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 1.15rem 1.5rem; border-bottom: 1px solid var(--border-subtle); background: var(--bg-surface-elevated); flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: linear-gradient(135deg, rgba(6, 182, 212, 0.2), rgba(99, 102, 241, 0.2)); border: 1px solid rgba(6, 182, 212, 0.35); display: flex; align-items: center; justify-content: center; color: var(--cyan-fiber);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-weight: 800; font-size: 1rem; color: var(--text-main); letter-spacing: -0.01em;">{{ __('portal.live_internet_usage') }}</span>
                        <span id="cust-lbw-badge" class="rd-badge {{ $networkStatus['status'] === 'online' ? 'badge-success' : ($networkStatus['status'] === 'suspended' ? 'badge-danger' : 'badge-neutral') }}" style="font-size: 0.72rem; padding: 0.15rem 0.5rem;">
                            {{ $networkStatus['status'] === 'online' ? __('portal.online') : ($networkStatus['label'] ?? __('portal.not_configured')) }}
                        </span>
                    </div>
                    <span style="font-size: 0.72rem; color: var(--text-dim); display: block; margin-top: 1px;">{{ __('portal.realtime_router_bandwidth') }} &bull; {{ __('portal.auto_refreshing') }}</span>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 1rem; font-size: 0.75rem;">
                <span id="cust-lbw-updated" style="color: var(--text-muted); font-family: var(--font-mono);">{{ __('portal.verified') }} {{ now()->format('H:i:s') }}</span>
                <span id="cust-refresh-indicator" style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--cyan-fiber); font-size: 0.72rem; font-weight: 600;">
                    <span class="pulse-dot" style="width: 7px; height: 7px; background: var(--cyan-fiber); box-shadow: 0 0 8px var(--cyan-fiber);"></span>
                    <span>{{ __('portal.live_5s') }}</span>
                </span>
            </div>
        </div>

        <div style="padding: 1.35rem 1.5rem;">
            <!-- Real-time Metric Gauges Row -->
            <div class="lbw-gauges" style="margin-bottom: 1.25rem;">
                <!-- 1. Download Speed Gauge -->
                <div class="lbw-gauge lbw-gauge-down" style="position: relative;">
                    <div class="lbw-gauge-icon" style="color: #06b6d4; background: rgba(6, 182, 212, 0.1); width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <span class="lbw-gauge-label">{{ __('portal.download_speed') }}</span>
                            <span id="cust-dl-peak" style="font-size: 0.7rem; color: var(--text-dim); font-family: var(--font-mono);">{{ __('portal.peak') }}: —</span>
                        </div>
                        <div class="lbw-gauge-value" id="cust-dl-human">—</div>
                        <div class="lbw-gauge-bar-wrap">
                            <div class="lbw-gauge-bar lbw-gauge-bar-down" id="cust-dl-bar" style="width: 0%;"></div>
                        </div>
                    </div>
                </div>

                <!-- 2. Upload Speed Gauge -->
                <div class="lbw-gauge lbw-gauge-up" style="position: relative;">
                    <div class="lbw-gauge-icon" style="color: #a78bfa; background: rgba(167, 139, 250, 0.1); width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <span class="lbw-gauge-label">{{ __('portal.upload_speed') }}</span>
                            <span id="cust-ul-peak" style="font-size: 0.7rem; color: var(--text-dim); font-family: var(--font-mono);">{{ __('portal.peak') }}: —</span>
                        </div>
                        <div class="lbw-gauge-value lbw-gauge-value-up" id="cust-ul-human">—</div>
                        <div class="lbw-gauge-bar-wrap">
                            <div class="lbw-gauge-bar lbw-gauge-bar-up" id="cust-ul-bar" style="width: 0%;"></div>
                        </div>
                    </div>
                </div>

                <!-- 3. Session Telemetry -->
                <div class="lbw-gauge" id="cust-session-gauge" style="position: relative;">
                    <div class="lbw-gauge-icon" style="color: #10b981; background: rgba(16, 185, 129, 0.1); width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div class="lbw-gauge-label">{{ __('portal.session_telemetry') }}</div>
                        <div id="cust-session-info" class="lbw-session-info">
                            <div><span class="lbw-si-label">{{ __('portal.user') }}:</span> <span class="lbw-si-val">{{ $customer->pppoe_username ?: ($customer->hotspot_username ?: __('portal.awaiting_binding')) }}</span></div>
                            <div><span class="lbw-si-label">{{ __('portal.status') }}:</span> <span class="lbw-si-val" style="color: var(--text-muted);">{{ __('portal.querying_router') }}&hellip;</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Professional Live Bandwidth Graph -->
            <div class="lbw-chart-wrap" style="position: relative; border-radius: 12px; padding: 1rem 1.25rem; background: var(--bg-app); border: 1px solid var(--border-subtle);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem; flex-wrap: wrap; gap: 0.5rem;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.06em;">
                        {{ __('portal.live_bandwidth_graph') }}
                    </span>
                    <div style="display: flex; gap: 1rem; font-size: 0.74rem; align-items: center;">
                        <span style="display: flex; align-items: center; gap: 0.35rem; color: var(--text-muted);">
                            <span style="width: 10px; height: 3px; background: #06b6d4; display: inline-block; border-radius: 2px;"></span>
                            {{ __('portal.download') }} (<strong id="cust-chart-dl-val" style="color: #06b6d4; font-family: var(--font-mono);">0.0 Mbps</strong>)
                        </span>
                        <span style="display: flex; align-items: center; gap: 0.35rem; color: var(--text-muted);">
                            <span style="width: 10px; height: 3px; background: #a78bfa; display: inline-block; border-radius: 2px;"></span>
                            {{ __('portal.upload') }} (<strong id="cust-chart-ul-val" style="color: #a78bfa; font-family: var(--font-mono);">0.0 Mbps</strong>)
                        </span>
                    </div>
                </div>

                <!-- Canvas -->
                <div style="position: relative; width: 100%; height: 180px;">
                    <canvas id="custLbwChart"></canvas>
                </div>

                <!-- Status Overlay (Shown when MikroTik not configured / router offline) -->
                <div id="cust-chart-overlay" class="lbw-status-overlay" style="{{ $isNetOnline ? 'display: none;' : 'display: flex;' }} border-radius: 10px;">
                    <div id="cust-overlay-icon" class="lbw-overlay-icon">{{ $overlayIcon }}</div>
                    <div id="cust-overlay-title" class="lbw-overlay-title">{{ $overlayTitle }}</div>
                    <div id="cust-overlay-desc" class="lbw-overlay-desc">
                        {{ $overlayDesc }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =====================================================================
     ROW 4: RECENT PAYMENT TRANSACTIONS (FULL WIDTH)
     ===================================================================== -->
<div style="margin-bottom: 2rem;">
    <div class="rd-card">
        <div class="rd-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ __('portal.recent_payments') }}</span>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                <a href="{{ route('customer.payments.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.78rem; padding: 0.25rem 0.65rem;">
                    {{ __('portal.pay_bill') }} &rarr;
                </a>
                <a href="{{ route('customer.payments.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.78rem;">
                    {{ __('portal.view_all') }}
                </a>
            </div>
        </div>
        <div class="rd-card-body" style="padding: 0;">
            @if($recentPayments->isEmpty())
                <div style="text-align: center; padding: 2.75rem 1.5rem; color: var(--text-muted);">
                    <div style="width: 42px; height: 42px; border-radius: 50%; background: var(--bg-surface-elevated); display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem auto; color: var(--text-dim);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <p style="margin: 0; font-size: 0.88rem; color: var(--text-main); font-weight: 600;">{{ __('portal.no_payment_records_yet') }}</p>
                    <p style="margin: 0.25rem 0 0 0; font-size: 0.78rem; color: var(--text-dim);">{{ __('portal.no_payment_records_desc') }}</p>
                </div>
            @else
                <div class="rd-table-wrapper">
                    <table class="rd-table">
                        <thead>
                            <tr>
                                <th>{{ __('portal.date') }}</th>
                                <th>{{ __('portal.method') }}</th>
                                <th>{{ __('portal.amount') }}</th>
                                <th>{{ __('portal.status') }}</th>
                                <th style="text-align: right;">{{ __('portal.receipt') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentPayments as $payment)
                            <tr>
                                <td style="font-size: 0.82rem; white-space: nowrap;">{{ $payment->payment_date->format('d M, Y') }}</td>
                                <td><span class="rd-badge badge-secondary" style="font-size: 0.7rem;">{{ strtoupper($payment->payment_method) }}</span></td>
                                <td style="font-weight: 700; font-family: var(--font-mono); font-size: 0.85rem;">{{ setting('currency_symbol', '৳') }}{{ number_format($payment->amount, 2) }}</td>
                                <td>
                                    @if($payment->status === 'approved')
                                        <span class="rd-badge badge-success" style="font-size: 0.7rem;">{{ __('portal.approved') }}</span>
                                    @elseif($payment->status === 'pending')
                                        <span class="rd-badge badge-warning" style="font-size: 0.7rem;">{{ __('portal.verifying') }}</span>
                                    @else
                                        <span class="rd-badge badge-danger" style="font-size: 0.7rem;">{{ __('portal.rejected') }}</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    @if($payment->status === 'approved')
                                        <a href="{{ route('customer.payments.receipt', $payment) }}" target="_blank" class="rd-btn rd-btn-outline rd-btn-sm" style="padding: 0.2rem 0.5rem; font-size: 0.72rem;">{{ __('portal.print') }}</a>
                                    @else
                                        <span style="color: var(--text-dim); font-size: 0.75rem;">—</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- =====================================================================
     ROW 5: SUPPORT TICKETS & NOTIFICATIONS (2-Column Grid)
     ===================================================================== -->
<div class="rd-grid-responsive rd-grid-2col">
    <!-- Recent Support Tickets -->
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
                <span>{{ __('portal.support_tickets') }}</span>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="{{ route('customer.tickets.create') }}" class="rd-btn rd-btn-primary rd-btn-sm" style="font-size: 0.75rem; padding: 0.25rem 0.55rem;">+ {{ __('portal.new_ticket') }}</a>
                <a href="{{ route('customer.tickets.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem; padding: 0.25rem 0.55rem;">{{ __('portal.view_all') }}</a>
            </div>
        </div>
        <div class="rd-card-body" style="padding: 0;">
            @if($recentComplaints->isEmpty())
                <div style="text-align: center; padding: 2.75rem 1.5rem; color: var(--text-muted);">
                    <div style="width: 42px; height: 42px; border-radius: 50%; background: rgba(16, 185, 129, 0.08); display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem auto; color: var(--success);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <p style="margin: 0; font-size: 0.88rem; color: var(--text-main); font-weight: 600;">{{ __('portal.no_open_tickets') }}</p>
                    <p style="margin: 0.25rem 0 0 0; font-size: 0.78rem; color: var(--text-dim);">{{ __('portal.broadband_running_smoothly') }}</p>
                </div>
            @else
                <div class="rd-table-wrapper">
                    <table class="rd-table">
                        <thead>
                            <tr>
                                <th>{{ __('portal.ticket_num') }}</th>
                                <th>{{ __('portal.subject') }}</th>
                                <th>{{ __('portal.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentComplaints as $ticket)
                            <tr>
                                <td>
                                    <a href="{{ route('customer.tickets.show', $ticket) }}" style="color: var(--cyan-fiber); font-family: var(--font-mono); text-decoration: none; font-weight: 700; font-size: 0.82rem;">
                                        {{ $ticket->ticket_number }}
                                    </a>
                                </td>
                                <td style="font-size: 0.84rem; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <a href="{{ route('customer.tickets.show', $ticket) }}" style="color: var(--text-main); text-decoration: none;">
                                        {{ $ticket->subject }}
                                    </a>
                                </td>
                                <td>
                                    <span class="rd-badge {{ $ticket->status === 'resolved' ? 'badge-success' : ($ticket->status === 'in_progress' ? 'badge-primary' : 'badge-warning') }}" style="font-size: 0.68rem;">
                                        {{ __('portal.ticket_status_' . $ticket->status) ?? ucfirst(str_replace('_', ' ', $ticket->status)) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Recent Notifications -->
    <div class="rd-card">
        <div class="rd-card-header">
            <div class="rd-card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--cyan-fiber);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                </svg>
                <span>{{ __('portal.recent_notifications') }}</span>
            </div>
            <a href="{{ route('customer.notifications.index') }}" class="rd-btn rd-btn-outline rd-btn-sm" style="font-size: 0.75rem;">{{ __('portal.notification_center') }}</a>
        </div>
        <div class="rd-card-body" style="padding: 1rem 1.25rem;">
            @if($recentNotifications->isEmpty())
                <div style="text-align: center; padding: 2.25rem 1.5rem; color: var(--text-muted);">
                    <div style="width: 42px; height: 42px; border-radius: 50%; background: var(--bg-surface-elevated); display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem auto; color: var(--text-dim);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                        </svg>
                    </div>
                    <p style="margin: 0; font-size: 0.88rem; color: var(--text-main); font-weight: 600;">{{ __('portal.no_notifications') }}</p>
                    <p style="margin: 0.25rem 0 0 0; font-size: 0.78rem; color: var(--text-dim);">{{ __('portal.all_caught_up') }}</p>
                </div>
            @else
                <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                    @foreach($recentNotifications as $notif)
                    <div style="padding: 0.65rem 0.85rem; border-radius: var(--radius-sm); background: {{ $notif->is_read ? 'transparent' : 'rgba(6, 182, 212, 0.05)' }}; border-left: 3px solid {{ $notif->is_read ? 'var(--border-subtle)' : 'var(--cyan-fiber)' }};">
                        <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 0.5rem;">
                            <span style="font-weight: 700; font-size: 0.84rem; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $notif->title }}</span>
                            <span style="font-size: 0.7rem; color: var(--text-dim); flex-shrink: 0; font-family: var(--font-mono);">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                        <p style="margin: 0.2rem 0 0 0; font-size: 0.78rem; color: var(--text-muted); line-height: 1.35;">{{ $notif->message }}</p>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<!-- =====================================================================
     SCRIPTS: CHART.JS & REAL-TIME POLLING
     ===================================================================== -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const CUST_API_URL   = '{{ route("customer.live-traffic") }}';
    const PKG_SPEED_MBPS = {{ $customer->package?->speed_mbps ?? 50 }};
    const MAX_BPS        = PKG_SPEED_MBPS * 1000000;
    const MAX_POINTS     = 60;
    const POLL_MS        = 30000; // Lightweight 30-second polling interval (optimized)

    const labels = Array(MAX_POINTS).fill('');
    const dlData = Array(MAX_POINTS).fill(null);
    const ulData = Array(MAX_POINTS).fill(null);

    let peakDlBps = 0;
    let peakUlBps = 0;
    let isRequesting = false;
    let pollTimer = null;

    const canvas = document.getElementById('custLbwChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    // Chart.js Gradients
    const gradDl = ctx.createLinearGradient(0, 0, 0, 180);
    gradDl.addColorStop(0, 'rgba(6, 182, 212, 0.22)');
    gradDl.addColorStop(1, 'rgba(6, 182, 212, 0.0)');

    const gradUl = ctx.createLinearGradient(0, 0, 0, 180);
    gradUl.addColorStop(0, 'rgba(167, 139, 250, 0.18)');
    gradUl.addColorStop(1, 'rgba(167, 139, 250, 0.0)');

    const custChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Download',
                    data: dlData,
                    borderColor: '#06b6d4',
                    backgroundColor: gradDl,
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Upload',
                    data: ulData,
                    borderColor: '#a78bfa',
                    backgroundColor: gradUl,
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: 0.4,
                    fill: true
                },
            ]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                    titleColor: '#e2e8f0',
                    bodyColor: '#94a3b8',
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1,
                    padding: 8,
                    displayColors: true,
                    callbacks: {
                        label: function (ctx) {
                            return ctx.dataset.label + ': ' + (ctx.parsed.y !== null ? ctx.parsed.y.toFixed(2) : '0') + ' Mbps';
                        }
                    }
                }
            },
            scales: {
                x: {
                    display: false,
                    grid: { display: false }
                },
                y: {
                    min: 0,
                    suggestedMax: Math.max(5, PKG_SPEED_MBPS),
                    grid: { color: document.documentElement.getAttribute('data-theme') === 'light' ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.04)' },
                    ticks: {
                        color: document.documentElement.getAttribute('data-theme') === 'light' ? '#475569' : '#64748b',
                        font: { size: 10, family: 'monospace' },
                        callback: v => v + ' Mbps'
                    }
                }
            }
        }
    });

    window.addEventListener('theme-changed', function (e) {
        const isLight = e.detail.theme === 'light';
        if (custChart && custChart.options && custChart.options.scales && custChart.options.scales.y) {
            custChart.options.scales.y.grid.color = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.04)';
            custChart.options.scales.y.ticks.color = isLight ? '#475569' : '#64748b';
            custChart.update('none');
        }
    });

    const badge       = document.getElementById('cust-lbw-badge');
    const updated     = document.getElementById('cust-lbw-updated');
    const dlH         = document.getElementById('cust-dl-human');
    const ulH         = document.getElementById('cust-ul-human');
    const dlBar       = document.getElementById('cust-dl-bar');
    const ulBar       = document.getElementById('cust-ul-bar');
    const dlPeakEl    = document.getElementById('cust-dl-peak');
    const ulPeakEl    = document.getElementById('cust-ul-peak');
    const chartDlVal  = document.getElementById('cust-chart-dl-val');
    const chartUlVal  = document.getElementById('cust-chart-ul-val');
    const sessInfo    = document.getElementById('cust-session-info');
    const overlay     = document.getElementById('cust-chart-overlay');
    const overlayIcon = document.getElementById('cust-overlay-icon');
    const overlayTitle= document.getElementById('cust-overlay-title');
    const overlayDesc = document.getElementById('cust-overlay-desc');

    function fmtTime() {
        const d = new Date();
        return d.getHours().toString().padStart(2,'0') + ':'
             + d.getMinutes().toString().padStart(2,'0') + ':'
             + d.getSeconds().toString().padStart(2,'0');
    }

    function formatBpsHuman(bps) {
        if (!bps || bps <= 0) return '0 bps';
        if (bps >= 1000000000) return (bps / 1000000000).toFixed(2) + ' Gbps';
        if (bps >= 1000000) return (bps / 1000000).toFixed(2) + ' Mbps';
        if (bps >= 1000) return (bps / 1000).toFixed(1) + ' Kbps';
        return bps + ' bps';
    }

    function barPct(bps) {
        return MAX_BPS > 0 ? Math.min(100, (bps / MAX_BPS) * 100).toFixed(1) + '%' : '0%';
    }

    function pushChart(dlBps, ulBps) {
        labels.push(fmtTime()); labels.shift();
        const dlMbps = parseFloat((dlBps / 1000000).toFixed(3));
        const ulMbps = parseFloat((ulBps / 1000000).toFixed(3));
        dlData.push(dlMbps); dlData.shift();
        ulData.push(ulMbps); ulData.shift();
        chartDlVal.textContent = dlMbps.toFixed(2) + ' Mbps';
        chartUlVal.textContent = ulMbps.toFixed(2) + ' Mbps';
        custChart.update('none');
    }

    const STATUS_MAP = {
        online:           { badge: 'badge-success',   icon: '🟢', title: null },
        offline:          { badge: 'badge-secondary', icon: '🔴', title: @json(__('portal.subscriber_offline')), desc: @json(__('portal.pppoe_line_disconnected')) },
        suspended:        { badge: 'badge-danger',    icon: '🚫', title: @json(__('portal.service_suspended')), desc: @json(__('portal.subscriber_line_disconnected')) },
        not_configured:   { badge: 'badge-neutral',   icon: '⚙️', title: @json(__('portal.mikrotik_not_configured')), desc: @json(__('portal.no_router_mapped_desc')) },
        router_offline:   { badge: 'badge-warning',   icon: '📡', title: @json(__('portal.router_offline_live')), desc: @json(__('portal.router_offline_desc')) },
        no_binding:       { badge: 'badge-neutral',   icon: '🔗', title: @json(__('portal.no_network_binding')), desc: @json(__('portal.no_binding_desc')) },
        data_unavailable: { badge: 'badge-warning',   icon: '⚠️', title: @json(__('portal.telemetry_unavailable')), desc: @json(__('portal.telemetry_unavailable_desc')) }
    };

    function updateOverlay(status, customDetails) {
        const cfg = STATUS_MAP[status] || { badge: 'badge-neutral', icon: '❓', title: 'Unknown State', desc: customDetails || '' };
        badge.className = 'rd-badge ' + cfg.badge;
        badge.textContent = cfg.title ? (status === 'not_configured' ? @json(__('portal.not_configured')) : cfg.title.split('/')[0].trim()) : @json(__('portal.online'));

        if (status === 'online') {
            overlay.style.display = 'none';
        } else {
            overlayIcon.textContent  = cfg.icon;
            overlayTitle.textContent = cfg.title;
            overlayDesc.textContent  = customDetails || cfg.desc;
            overlay.style.display    = 'flex';
        }
    }

    async function poll() {
        if (isRequesting || document.hidden) return;
        isRequesting = true;

        try {
            const r = await fetch(CUST_API_URL, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!r.ok) throw new Error('HTTP ' + r.status);
            const d = await r.json();

            updated.textContent = @json(__('portal.verified')) + ' ' + fmtTime();
            updateOverlay(d.status, d.details);

            if (d.status === 'online') {
                const dl = d.download_bps || 0;
                const ul = d.upload_bps   || 0;

                dlH.textContent = d.download_human || formatBpsHuman(dl);
                ulH.textContent = d.upload_human   || formatBpsHuman(ul);
                dlBar.style.width = barPct(dl);
                ulBar.style.width = barPct(ul);

                if (dl > peakDlBps) { peakDlBps = dl; dlPeakEl.textContent = @json(__('portal.peak')) + ': ' + formatBpsHuman(peakDlBps); }
                if (ul > peakUlBps) { peakUlBps = ul; ulPeakEl.textContent = @json(__('portal.peak')) + ': ' + formatBpsHuman(peakUlBps); }

                const s = d.session || {};
                let html = '';
                if (s.ip)     html += `<div><span class="lbw-si-label">IP:</span> <span class="lbw-si-val">${s.ip}</span></div>`;
                if (s.uptime) html += `<div><span class="lbw-si-label">Uptime:</span> <span class="lbw-si-val">${s.uptime}</span></div>`;
                if (s.mac)    html += `<div><span class="lbw-si-label">MAC:</span> <span class="lbw-si-val">${s.mac}</span></div>`;
                sessInfo.innerHTML = html || '<div><span class="lbw-si-label">' + @json(__('portal.state')) + ':</span> <span class="lbw-si-val">' + @json(__('portal.session_active')) + '</span></div>';

                pushChart(dl, ul);
            } else {
                dlH.textContent = '—';
                ulH.textContent = '—';
                dlBar.style.width = '0%';
                ulBar.style.width = '0%';
                sessInfo.innerHTML = '<div><span class="lbw-si-label">' + @json(__('portal.state')) + ':</span> <span class="lbw-si-val" style="color: var(--text-dim);">' + (d.details || @json(__('portal.not_connected'))) + '</span></div>';
                pushChart(0, 0);
            }
        } catch (e) {
            badge.className = 'rd-badge badge-warning';
            badge.textContent = @json(__('portal.telemetry_warning'));
            updated.textContent = @json(__('portal.poll_error'));
            updateOverlay('data_unavailable', @json(__('portal.telemetry_unavailable')));
            pushChart(0, 0);
        } finally {
            isRequesting = false;
        }
    }

    // Initial poll
    poll();

    // Start recurring timer
    pollTimer = setInterval(poll, POLL_MS);

    // Pause polling when browser tab is inactive, resume immediately on visible
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            poll();
        }
    });

    // Cleanup on window unload
    window.addEventListener('beforeunload', function () {
        if (pollTimer) clearInterval(pollTimer);
    });
})();

// Helper to copy payment channel numbers
function copyText(val, btn) {
    if (!val) return;
    navigator.clipboard.writeText(val).then(() => {
        const orig = btn.innerText;
        btn.innerText = @json(__('portal.copied'));
        btn.style.color = '#10B981';
        btn.style.borderColor = '#10B981';
        setTimeout(() => {
            btn.innerText = orig;
            btn.style.color = '';
            btn.style.borderColor = '';
        }, 1800);
    }).catch(() => {});
}
</script>
@endsection
