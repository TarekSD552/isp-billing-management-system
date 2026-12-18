<!DOCTYPE html>
<html lang="en" data-theme="{{ request()->cookie('theme', 'dark') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Subscription Expired | {{ $tenant->name }}</title>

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
            background: radial-gradient(circle at 50% 25%, rgba(245, 158, 11, 0.12) 0%, transparent 60%),
                        var(--bg-main);
            padding: 1.5rem;
            font-family: var(--font-sans);
        }

        .expired-card {
            width: 100%;
            max-width: 520px;
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            padding: 2.5rem;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
        }

        .warning-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem auto;
            color: #f59e0b;
        }

        .info-table {
            width: 100%;
            margin: 1.5rem 0;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.88rem;
            text-align: left;
        }

        .info-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--border-subtle);
        }

        .info-table tr:last-child td {
            border-bottom: none;
        }

        .info-label {
            color: var(--text-muted);
            font-weight: 500;
            width: 40%;
        }

        .info-value {
            color: var(--text-main);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="expired-card">
        <div class="warning-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>

        <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.4rem;">
            Subscription Expired
        </h1>
        <p style="font-size: 0.88rem; color: var(--text-muted); line-height: 1.5; margin: 0 auto; max-width: 420px;">
            Your commercial ISP management platform subscription has reached its expiration date. Operational management access is temporarily locked.
        </p>

        <table class="info-table">
            <tr>
                <td class="info-label">ISP Company:</td>
                <td class="info-value">{{ $tenant->name }}</td>
            </tr>
            <tr>
                <td class="info-label">Status:</td>
                <td class="info-value">
                    <span style="display: inline-block; padding: 0.2rem 0.6rem; border-radius: 4px; background: rgba(239, 68, 68, 0.15); color: #ef4444; font-size: 0.75rem; font-weight: 700;">
                        EXPIRED
                    </span>
                </td>
            </tr>
            <tr>
                <td class="info-label">Expiration Date:</td>
                <td class="info-value">
                    {{ $tenant->subscription_expires_at ? $tenant->subscription_expires_at->format('d M, Y') : ($subscription?->expires_at ? $subscription->expires_at->format('d M, Y') : 'Expired') }}
                </td>
            </tr>
        </table>

        <div style="background: rgba(99, 102, 241, 0.08); border: 1px solid rgba(99, 102, 241, 0.2); border-radius: var(--radius-sm); padding: 0.85rem 1rem; margin-bottom: 1.75rem; text-align: left; font-size: 0.84rem; color: var(--text-main);">
            <strong style="color: var(--primary-light); display: block; margin-bottom: 0.25rem;">Renewal Required:</strong>
            Please contact the SaaS platform provider to renew your rental license. All your customer profiles, network routers, and historical records remain fully preserved and will be instantly available upon renewal.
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
