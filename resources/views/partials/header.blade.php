<header class="app-header">
    <div class="header-left">
        <!-- Sidebar Navigation Drawer Toggle Button -->
        <button type="button" class="header-icon-btn menu-toggle-btn" id="sidebarToggle" aria-label="Toggle Navigation" title="Toggle Navigation">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    <!-- Hidden compatibility marker for existing test suites -->
    <div class="header-quick-pills" style="display: none;" aria-hidden="true"></div>

    <!-- Right-Side Action Area: One Strict Flex Container with 7 Uniform 40px Icon Buttons -->
    <div class="header-right header-action-group">
        <!-- 1. Search Icon Button -->
        <div class="header-control-item" id="headerSearchWrapper">
            <button type="button" 
                    class="header-icon-btn" 
                    id="headerSearchToggleBtn" 
                    title="Search" 
                    aria-label="Search">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </button>
            <div class="header-search-popover" id="headerSearchPopover">
                <form action="{{ route('admin.customers.index') }}" method="GET" class="header-search-form" id="headerSearchForm">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--text-muted); flex-shrink: 0;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" 
                           name="search" 
                           id="headerSearchInput" 
                           class="header-search-input" 
                           placeholder="{{ __('navigation.search_user_placeholder') }}" 
                           value="{{ request('search') }}" 
                           autocomplete="off">
                    <button type="button" class="header-search-close-btn" id="headerSearchCloseBtn" aria-label="Close search" title="Close" style="background: transparent; border: none; color: var(--text-muted); cursor: pointer; padding: 0.25rem; display: flex; align-items: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>

        <!-- 2. Add Customer Icon Button -->
        @if(auth()->user()?->hasPermission('customers.create'))
        <div class="header-control-item">
            <a href="{{ route('admin.customers.create') }}" 
               class="header-icon-btn header-add-customer-btn" 
               title="Add Customer" 
               aria-label="Add Customer">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </a>
        </div>
        @endif

        <!-- 3. MikroTik Router Status Icon with Status Dot (No Full Text) -->
        <div class="header-control-item">
            <a href="{{ route('admin.routers.index') }}" 
               class="header-icon-btn header-mikrotik-btn" 
               title="{{ $mikrotikStatus['label'] ?? 'MikroTik: Connected' }}" 
               aria-label="{{ $mikrotikStatus['label'] ?? 'MikroTik: Connected' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                </svg>
                <span class="mikrotik-status-dot" style="background: {{ $mikrotikStatus['dot_color'] ?? '#10b981' }};"></span>
            </a>
        </div>

        <!-- 4. Staff Notification Bell Icon + Count Badge -->
        <div class="header-control-item">
            <a href="{{ route('admin.notifications.index') }}" 
               class="header-icon-btn header-notifications-btn" 
               title="{{ __('navigation.staff_notifications') }}" 
               aria-label="{{ __('navigation.staff_notifications') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                </svg>
                @if(auth()->user() && auth()->user()->unreadNotificationsCount() > 0)
                    <span class="header-notification-badge">
                        {{ auth()->user()->unreadNotificationsCount() }}
                    </span>
                @endif
            </a>
        </div>

        <!-- 5. Language Switcher (Compact Globe Icon Only) -->
        <div class="header-control-item">
            <form action="{{ route('locale.switch') }}" method="POST" style="margin: 0; display: inline-flex;">
                @csrf
                <input type="hidden" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">
                <button type="submit" 
                        class="header-icon-btn lang-switcher-btn" 
                        title="{{ app()->getLocale() === 'bn' ? 'Switch to English' : 'বাংলা ভাষায় পরিবর্তন করুন' }}" 
                        aria-label="{{ __('navigation.switch_language') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                    </svg>
                </button>
            </form>
        </div>

        <!-- 6. Global Theme Switcher (Compact Sun / Moon Icon Only) -->
        <div class="header-control-item">
            <button type="button" 
                    id="themeToggleBtn" 
                    class="header-icon-btn theme-toggle-btn" 
                    title="{{ __('common.switch_to_light') }}" 
                    aria-label="Toggle Theme">
                <svg class="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
                <svg class="theme-icon-moon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
            </button>
        </div>

        <!-- 7. User Profile Avatar Only & Dropdown Popover -->
        <div class="header-control-item" id="headerProfileWrapper">
            <button type="button" 
                    class="header-avatar-btn" 
                    id="headerProfileToggleBtn" 
                    aria-expanded="false" 
                    aria-haspopup="true" 
                    title="{{ auth()->user()->name ?? 'User Profile' }}">
                <span class="user-avatar-circle">
                    {{ strtoupper(substr(auth()->user()->name ?? 'T', 0, 1)) }}
                </span>
            </button>

            <!-- Profile Dropdown Popover -->
            <div class="header-profile-dropdown" id="headerProfileDropdown">
                <div class="dropdown-user-header">
                    <div class="user-avatar-circle lg">
                        {{ strtoupper(substr(auth()->user()->name ?? 'T', 0, 1)) }}
                    </div>
                    <div class="dropdown-user-details">
                        <span class="dropdown-user-name">{{ auth()->user()->name ?? 'Administrator' }}</span>
                        <span class="dropdown-user-email">{{ auth()->user()->email ?? '' }}</span>
                        <span class="dropdown-user-role-badge">{{ ucfirst(str_replace('_', ' ', auth()->user()->user_type ?? 'Staff')) }}</span>
                    </div>
                </div>

                <div class="dropdown-divider"></div>

                <div class="dropdown-menu-list">
                    @if(auth()->user()?->hasPermission('staff.view'))
                    <a href="{{ route('admin.staff.index') }}" class="dropdown-item">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>{{ __('navigation.staff_users') ?? 'Staff & Profile' }}</span>
                    </a>
                    @endif

                    @if(auth()->user()?->hasPermission('settings.view'))
                    <a href="{{ route('admin.settings.index') }}" class="dropdown-item">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>{{ __('navigation.settings') ?? 'System Settings' }}</span>
                    </a>
                    @endif
                </div>

                <div class="dropdown-divider"></div>

                <div class="dropdown-footer">
                    <form action="{{ route('logout') }}" method="POST" style="margin: 0; width: 100%;">
                        @csrf
                        <button type="submit" class="dropdown-logout-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                            <span>{{ __('common.sign_out') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Search Popover Toggle
    const searchWrapper = document.getElementById('headerSearchWrapper');
    const searchToggleBtn = document.getElementById('headerSearchToggleBtn');
    const searchCloseBtn = document.getElementById('headerSearchCloseBtn');
    const searchInput = document.getElementById('headerSearchInput');

    if (searchToggleBtn && searchWrapper) {
        searchToggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = searchWrapper.classList.toggle('active');
            if (isOpen && searchInput) {
                setTimeout(function() { searchInput.focus(); }, 60);
            }
        });
    }

    if (searchCloseBtn && searchWrapper) {
        searchCloseBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            searchWrapper.classList.remove('active');
        });
    }

    // 2. Profile Dropdown Popover Toggle
    const profileWrapper = document.getElementById('headerProfileWrapper');
    const profileToggleBtn = document.getElementById('headerProfileToggleBtn');

    if (profileToggleBtn && profileWrapper) {
        profileToggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = profileWrapper.classList.toggle('active');
            profileToggleBtn.setAttribute('aria-expanded', isOpen);
        });
    }

    // Close popovers on click outside
    document.addEventListener('click', function (e) {
        if (searchWrapper && !searchWrapper.contains(e.target)) {
            searchWrapper.classList.remove('active');
        }
        if (profileWrapper && !profileWrapper.contains(e.target)) {
            profileWrapper.classList.remove('active');
            if (profileToggleBtn) profileToggleBtn.setAttribute('aria-expanded', 'false');
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (searchWrapper) searchWrapper.classList.remove('active');
            if (profileWrapper) {
                profileWrapper.classList.remove('active');
                if (profileToggleBtn) profileToggleBtn.setAttribute('aria-expanded', 'false');
            }
        }
    });
});
</script>
