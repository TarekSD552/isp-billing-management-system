<!DOCTYPE html>
<html lang="en" data-theme="{{ request()->cookie('theme', 'dark') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Account Suspended | {{ $tenant->name }}</title>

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
            background: radial-gradient(circle at 50% 25%, rgba(239, 68, 68, 0.12) 0%, transparent 60%),
                        var(--bg-main);
            padding: 1.5rem;
            font-family: var(--font-sans);
        }

        .suspended-card {
            width: 100%;
            max-width: 520px;
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            padding: 2.5rem;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
        }

        .danger-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem auto;
            color: #ef4444;
        }
    </style>
</head>
<body>
    <div class="suspended-card">
        <div class="danger-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
            </svg>
        </div>

        <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.4rem;">
            Account Suspended
        </h1>
        <p style="font-size: 0.88rem; color: var(--text-muted); line-height: 1.5; margin: 0 auto 1.5rem auto; max-width: 420px;">
            The tenant account for <strong>{{ $tenant->name }}</strong> has been suspended by the platform administrator. Access to the administration panel is currently disabled.
        </p>

        <div style="background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); padding: 1rem; margin-bottom: 1.75rem; text-align: left; font-size: 0.84rem; color: var(--text-muted);">
            If you believe this is an error or need to resolve an outstanding operational inquiry, please reach out directly to the platform management team.
        </div>

        <div style="display: flex; gap: 0.75rem; justify-content: center;">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="rd-btn" style="background: var(--bg-card); color: var(--text-main); border: 1px solid var(--border-subtle); padding: 0.65rem 1.5rem;">
                    Sign Out
                </button>
            </form>
        </div>
    </div>
</body>
</html>
