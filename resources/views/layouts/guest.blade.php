<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') | {{ isp_name() }}</title>
    
    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @else
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <!-- Design System Typography & Tokens -->
    <link rel="stylesheet" href="{{ asset('css/rongdhonu.css') }}">
    <!-- Production Authentication Interface -->
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">

    @stack('styles')
</head>
<body class="auth-viewport">
    @yield('content')

    @include('partials.toast')
    <script src="{{ asset('js/password-toggle.js') }}"></script>
    @stack('scripts')
</body>
</html>
