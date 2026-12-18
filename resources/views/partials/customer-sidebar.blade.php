<aside class="app-sidebar" id="customerSidebar">
    <!-- Brand Logo / Name (Dynamic from SettingService) -->
    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border-subtle); padding-right: 0.85rem;">
        <a href="{{ route('customer.dashboard') }}" class="sidebar-brand" style="border-bottom: none; flex: 1; padding-right: 0.5rem;">
            @if(isp_logo())
                <img src="{{ isp_logo() }}" alt="{{ isp_name() }}" class="brand-logo-img" style="max-height: 38px; max-width: 44px; object-fit: contain; border-radius: 6px;" onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='flex';}">
                <div class="brand-icon-box" style="display: none;">
                    <span>{{ strtoupper(substr(isp_name(), 0, 1)) }}</span>
                </div>
            @else
                <div class="brand-icon-box">
                    <span>{{ strtoupper(substr(isp_name(), 0, 1)) }}</span>
                </div>
            @endif
            <div class="brand-text">
                <span class="brand-title">{{ isp_name() }}</span>
            </div>
        </a>
        <!-- Close Button (Mobile/Tablet Drawer Only) -->
        <button type="button" class="sidebar-close-btn" id="customerSidebarClose" aria-label="Close Navigation" title="Close Menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <div class="sidebar-nav">
        <!-- 1. CUSTOMER PORTAL -->
        <div class="nav-section-title">{{ __('portal.portal') }}</div>

        <a href="{{ route('customer.dashboard') }}" class="nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
            </svg>
            <span>{{ __('portal.dashboard') }}</span>
        </a>

        <a href="{{ route('customer.internet.status') }}" class="nav-link {{ request()->routeIs('customer.internet.*') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z" />
            </svg>
            <span>{{ __('portal.internet_status') }}</span>
        </a>

        <a href="{{ route('customer.profile.index') }}" class="nav-link {{ request()->routeIs('customer.profile.*') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
            <span>{{ __('portal.my_profile') }}</span>
        </a>

        <a href="{{ route('customer.packages.index') }}" class="nav-link {{ request()->routeIs('customer.packages.*') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
            </svg>
            <span>{{ __('portal.my_package') }}</span>
        </a>

        <!-- 2. BILLING & PAYMENTS -->
        <div class="nav-section-title">{{ __('portal.billing_payments') }}</div>

        <a href="{{ route('customer.bills.index') }}" class="nav-link {{ request()->routeIs('customer.bills.*') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
            <span>{{ __('portal.invoices_bills') }}</span>
        </a>

        <a href="{{ route('customer.payments.create') }}" class="nav-link {{ request()->routeIs('customer.payments.create') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
            </svg>
            <span>{{ __('portal.payment') }}</span>
        </a>

        <a href="{{ route('customer.payments.index') }}" class="nav-link {{ (request()->routeIs('customer.payments.*') && !request()->routeIs('customer.payments.create')) ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ __('portal.payment_history') }}</span>
        </a>

        <a href="{{ route('customer.recharges.index') }}" class="nav-link {{ request()->routeIs('customer.recharges.*') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            <span>{{ __('recharge.recharge_history') }}</span>
        </a>

        <!-- 3. NETWORK & SUPPORT -->
        <div class="nav-section-title">{{ __('portal.network_support') }}</div>

        <a href="{{ route('customer.usage.index') }}" class="nav-link {{ request()->routeIs('customer.usage.*') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
            </svg>
            <span>{{ __('portal.usage') }}</span>
        </a>

        <a href="{{ route('customer.tickets.index') }}" class="nav-link {{ request()->routeIs('customer.tickets.*') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
            <span>{{ __('portal.support_tickets') }}</span>
        </a>

        <a href="{{ route('customer.notifications.index') }}" class="nav-link {{ request()->routeIs('customer.notifications.*') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
            </svg>
            <span>{{ __('portal.notifications') }}</span>
            @php $notifCount = auth()->user()?->unreadNotificationsCount() ?? 0; @endphp
            @if($notifCount > 0)
                <span class="nav-badge" style="background: var(--danger); color: #fff; font-size: 0.65rem; padding: 0.1rem 0.45rem; border-radius: 999px; font-weight: 700; margin-left: auto;">
                    {{ $notifCount }}
                </span>
            @endif
        </a>

        <!-- 4. ACCOUNT -->
        <div class="nav-section-title">{{ __('portal.account') }}</div>

        <form action="{{ route('logout') }}" method="POST" style="margin-top: 0.25rem;">
            @csrf
            <button type="submit" class="nav-link" style="width: 100%; background: transparent; border: none; text-align: left; cursor: pointer; color: var(--danger); display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0.85rem; font-family: inherit;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--danger);">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                </svg>
                <span>{{ __('portal.logout') }}</span>
            </button>
        </form>
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer" style="padding: 0.85rem 1.15rem; font-size: 0.72rem; color: var(--text-dim); display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--border-subtle); background: var(--bg-surface-elevated);">
        <div style="display: flex; align-items: center; gap: 0.45rem;">
            <span style="width: 7px; height: 7px; border-radius: 50%; background: var(--cyan-fiber); display: inline-block; box-shadow: 0 0 6px var(--cyan-fiber);"></span>
            <span style="font-weight: 600; color: var(--text-muted);">{{ __('portal.broadband_portal') }}</span>
        </div>
        <span style="font-family: var(--font-mono); font-size: 0.68rem; color: var(--cyan-fiber); font-weight: 600;">
            {{ auth()->user()->customer?->customer_code ?? 'CUSTOMER' }}
        </span>
    </div>
</aside>
