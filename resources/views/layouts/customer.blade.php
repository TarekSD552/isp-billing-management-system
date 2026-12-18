<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ request()->cookie('theme', 'dark') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('portal.subscriber_portal')) | {{ isp_name() }}</title>
    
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
            var theme = stored || '{{ request()->cookie('theme', 'dark') }}' || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
            if (theme === 'light') {
                document.documentElement.classList.add('theme-light');
            } else {
                document.documentElement.classList.remove('theme-light');
            }
        })();
    </script>

    <link rel="stylesheet" href="{{ asset('css/rongdhonu.css') }}">
    @stack('styles')
</head>
<body>
    <div class="app-container">
        <!-- Customer Left Sidebar Navigation -->
        @include('partials.customer-sidebar')

        <!-- Mobile & Tablet Off-Canvas Drawer Backdrop -->
        <div class="sidebar-backdrop" id="customerSidebarBackdrop"></div>

        <!-- Main Content Area Wrapper -->
        <div class="main-wrapper">
            <!-- Customer Top Header -->
            @include('partials.customer-header')

            <!-- Main Content Area -->
            <main class="app-content">
                @yield('content')
            </main>

            <!-- Customer Footer -->
            @include('partials.footer')
        </div>
    </div>

    <!-- Toast Notifications -->
    @include('partials.toast')

    <!-- Interactive Sidebar Drawer & UI Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('customerSidebarToggle');
            const closeBtn  = document.getElementById('customerSidebarClose');
            const sidebar   = document.getElementById('customerSidebar');
            const backdrop  = document.getElementById('customerSidebarBackdrop');

            function openSidebar() {
                if (sidebar) sidebar.classList.add('show');
                if (backdrop) backdrop.classList.add('show');
                document.body.style.overflow = 'hidden';
            }

            function closeSidebar() {
                if (sidebar) sidebar.classList.remove('show');
                if (backdrop) backdrop.classList.remove('show');
                document.body.style.overflow = '';
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (sidebar && sidebar.classList.contains('show')) {
                        closeSidebar();
                    } else {
                        openSidebar();
                    }
                });
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    closeSidebar();
                });
            }

            if (backdrop) {
                backdrop.addEventListener('click', closeSidebar);
            }

            // Keyboard Escape key to close
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
                    closeSidebar();
                }
            });

            // Automatically close drawer when a nav link is clicked on smaller screens
            if (sidebar) {
                const navLinks = sidebar.querySelectorAll('.nav-link');
                navLinks.forEach(function (link) {
                    link.addEventListener('click', function () {
                        if (window.innerWidth <= 1024) {
                            closeSidebar();
                        }
                    });
                });
            }
        });
    </script>
    <!-- Theme System Script -->
    <script src="{{ asset('js/theme.js') }}"></script>
    <script src="{{ asset('js/password-toggle.js') }}"></script>
    @stack('scripts')
</body>
</html>
