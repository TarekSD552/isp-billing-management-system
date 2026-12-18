<!DOCTYPE html>
<html lang="en" data-theme="{{ request()->cookie('theme', 'dark') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Service Unavailable | {{ $tenant->name }}</title>

    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @else
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('css/rongdhonu.css') }}">

    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-main);
            padding: 1.5rem;
            font-family: var(--font-sans);
        }

        .portal-card {
            width: 100%;
            max-width: 480px;
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            padding: 2.25rem;
            text-align: center;
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.4);
        }
    </style>
</head>
<body>
    <div class="portal-card">
        <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(99, 102, 241, 0.12); border: 1px solid rgba(99, 102, 241, 0.25); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem auto; color: var(--primary-light);">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>

        <h1 style="font-size: 1.35rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.35rem;">
            Self-Service Portal Unavailable
        </h1>
        <p style="font-size: 0.88rem; color: var(--text-muted); line-height: 1.5; margin: 0 auto 1.5rem auto;">
            The customer online self-service portal for <strong>{{ $tenant->name }}</strong> is temporarily undergoing system maintenance or license renewal.
        </p>

        <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 1.75rem;">
            Please contact your ISP helpdesk or helpline for bill payments and technical support inquiries.
        </p>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="rd-btn" style="background: var(--bg-card); color: var(--text-main); border: 1px solid var(--border-subtle); padding: 0.6rem 1.25rem;">
                Back to Sign In
            </button>
        </form>
    </div>
</body>
</html>
