<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ request()->cookie('theme', 'light') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ isp_name() }}</title>
    
    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @else
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <!-- Anti-Flash Theme Initializer (Must run synchronously before rendering) -->
    <script>
        (function() {
            var stored = null;
            try { stored = localStorage.getItem('theme'); } catch(e) {}
            var theme = stored || '{{ request()->cookie('theme', 'light') }}' || 'light';
            document.documentElement.setAttribute('data-theme', theme);
            if (theme === 'light') {
                document.documentElement.classList.add('theme-light');
            } else {
                document.documentElement.classList.remove('theme-light');
            }

            // Synchronous Desktop Sidebar Collapse Initializer (Zero Flash)
            try {
                var collapsed = localStorage.getItem('sidebar_collapsed');
                if (collapsed === null) {
                    collapsed = '{{ request()->cookie('sidebar_collapsed', '0') }}' === '1' ? 'true' : 'false';
                }
                if (collapsed === 'true' && window.innerWidth > 1024) {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch(e) {}
        })();
    </script>

    <!-- Custom Premium Design System -->
    <link rel="stylesheet" href="{{ asset('css/rongdhonu.css') }}">
    
    @stack('styles')
</head>
<body>
    <div class="app-container">
        <!-- Sidebar Backdrop for Mobile/Tablet Off-canvas Only -->
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <!-- Sidebar Navigation -->
        @include('partials.sidebar')

        <!-- Main Wrapper -->
        <div class="main-wrapper">
            <!-- Header Topbar -->
            @include('partials.header')

            <!-- Main Content Area -->
            <main class="app-content">
                @yield('content')
            </main>

            <!-- Footer -->
            @include('partials.footer')
        </div>
    </div>

    <!-- Toast Notifications -->
    @include('partials.toast')

    <!-- Interactive Scripts -->
    <script src="{{ asset('js/theme.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('sidebarToggle');
            const closeBtn = document.getElementById('sidebarCloseBtn');
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            function isDesktop() {
                return window.innerWidth > 1024;
            }

            function openMobileDrawer() {
                if (sidebar) sidebar.classList.add('show');
                if (backdrop) backdrop.classList.add('show');
                document.body.style.overflow = 'hidden';
            }

            function closeMobileDrawer() {
                if (sidebar) sidebar.classList.remove('show');
                if (backdrop) backdrop.classList.remove('show');
                document.body.style.overflow = '';
            }

            function toggleSidebar() {
                if (isDesktop()) {
                    // Desktop: Toggle mini-sidebar (no overlay, no drawer, content expands)
                    const isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                    try {
                        localStorage.setItem('sidebar_collapsed', isCollapsed ? 'true' : 'false');
                        document.cookie = 'sidebar_collapsed=' + (isCollapsed ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';
                    } catch (e) {}
                    // Ensure mobile drawer classes remain off
                    closeMobileDrawer();
                } else {
                    // Mobile/Tablet: Off-canvas drawer with backdrop
                    if (sidebar && sidebar.classList.contains('show')) {
                        closeMobileDrawer();
                    } else {
                        openMobileDrawer();
                    }
                }
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleSidebar();
                });
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    closeMobileDrawer();
                });
            }

            if (backdrop) {
                backdrop.addEventListener('click', function () {
                    closeMobileDrawer();
                });
            }

            // Close on escape key
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    if (sidebar && sidebar.classList.contains('show')) {
                        closeMobileDrawer();
                    }
                }
            });

            // Adjust on window resize
            window.addEventListener('resize', function () {
                if (isDesktop()) {
                    closeMobileDrawer();
                }
            });
        });
    </script>
    <script src="{{ asset('js/password-toggle.js') }}"></script>
    @stack('scripts')
</body>
</html>
