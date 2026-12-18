<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ request()->cookie('theme', 'dark') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ISP Onboarding') | {{ tenant('name') ?? 'ISP Management System' }}</title>

    @if(isp_favicon())
        <link rel="icon" href="{{ isp_favicon() }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('css/rongdhonu.css') }}">

    <style>
        :root {
            --onboard-bg: #090d16;
            --onboard-card: #111827;
            --onboard-border: rgba(255, 255, 255, 0.08);
        }

        body {
            background-color: var(--onboard-bg);
            color: #f1f5f9;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            margin: 0;
            padding: 0;
        }

        .onboard-header {
            background: rgba(17, 24, 39, 0.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--onboard-border);
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stepper-container {
            max-width: 900px;
            margin: 1.5rem auto 1rem auto;
            padding: 0 1rem;
            width: 100%;
        }

        .stepper-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
        }

        .stepper-nav::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 5%;
            right: 5%;
            height: 2px;
            background: rgba(255, 255, 255, 0.1);
            z-index: 1;
        }

        .step-item {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            gap: 0.5rem;
        }

        .step-circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.95rem;
            background: #1e293b;
            color: #94a3b8;
            border: 2px solid rgba(255, 255, 255, 0.1);
            transition: all 0.25s ease;
        }

        .step-item.active .step-circle {
            background: #3b82f6;
            color: #ffffff;
            border-color: #60a5fa;
            box-shadow: 0 0 16px rgba(59, 130, 246, 0.5);
        }

        .step-item.completed .step-circle {
            background: #10b981;
            color: #ffffff;
            border-color: #34d399;
        }

        .step-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: #94a3b8;
            text-align: center;
        }

        .step-item.active .step-title {
            color: #60a5fa;
        }

        .step-item.completed .step-title {
            color: #34d399;
        }

        .onboard-content {
            flex: 1;
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
            padding: 1.5rem 1rem 3rem 1rem;
        }
    </style>
</head>
<body>
    <!-- Top Header -->
    <header class="onboard-header">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <div style="width: 36px; height: 36px; border-radius: 8px; background: linear-gradient(135deg, #3b82f6, #06b6d4); display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: 1.1rem;">
                {{ substr(tenant('name') ?? 'ISP', 0, 1) }}
            </div>
            <div>
                <div style="font-weight: 700; font-size: 1rem; color: #f8fafc;">{{ tenant('name') ?? 'New ISP Setup' }}</div>
                <div style="font-size: 0.72rem; color: #94a3b8;">ISP Management Onboarding &bull; Tenant ID: #{{ tenant('id') }}</div>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 1rem;">
            <div style="text-align: right; display: none; sm:block;">
                <div style="font-size: 0.82rem; font-weight: 600; color: #e2e8f0;">{{ auth()->user()->name }}</div>
                <div style="font-size: 0.72rem; color: #94a3b8;">{{ auth()->user()->email }}</div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="rd-btn rd-btn-secondary rd-btn-sm" style="font-size: 0.75rem; padding: 0.35rem 0.75rem;">
                    Sign Out
                </button>
            </form>
        </div>
    </header>

    <!-- Progress Stepper -->
    @php
        $currentStep = (int) ($currentStep ?? tenant('onboarding_step') ?? 1);
        $highestStep = (int) (tenant('onboarding_step') ?? 1);
    @endphp
    <div class="stepper-container">
        <div class="stepper-nav">
            <!-- Step 1 -->
            <div class="step-item {{ $currentStep === 1 ? 'active' : ($highestStep > 1 ? 'completed' : '') }}">
                <div class="step-circle">
                    @if($highestStep > 1 && $currentStep !== 1) &check; @else 1 @endif
                </div>
                <span class="step-title">ISP Branding</span>
            </div>

            <!-- Step 2 -->
            <div class="step-item {{ $currentStep === 2 ? 'active' : ($highestStep > 2 ? 'completed' : '') }}">
                <div class="step-circle">
                    @if($highestStep > 2 && $currentStep !== 2) &check; @else 2 @endif
                </div>
                <span class="step-title">Payments</span>
            </div>

            <!-- Step 3 -->
            <div class="step-item {{ $currentStep === 3 ? 'active' : ($highestStep > 3 ? 'completed' : '') }}">
                <div class="step-circle">
                    @if($highestStep > 3 && $currentStep !== 3) &check; @else 3 @endif
                </div>
                <span class="step-title">Core Router</span>
            </div>

            <!-- Step 4 -->
            <div class="step-item {{ $currentStep === 4 ? 'active' : '' }}">
                <div class="step-circle">
                    4
                </div>
                <span class="step-title">Launch Console</span>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <main class="onboard-content">
        @if(session('success'))
            <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 8px; padding: 0.85rem 1.25rem; margin-bottom: 1.5rem; color: #34d399; font-size: 0.875rem;">
                {{ session('success') }}
            </div>
        @endif

        @if(session('info'))
            <div style="background: rgba(59, 130, 246, 0.15); border: 1px solid rgba(59, 130, 246, 0.35); border-radius: 8px; padding: 0.85rem 1.25rem; margin-bottom: 1.5rem; color: #60a5fa; font-size: 0.875rem;">
                {{ session('info') }}
            </div>
        @endif

        @if(session('error'))
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 8px; padding: 0.85rem 1.25rem; margin-bottom: 1.5rem; color: #f87171; font-size: 0.875rem;">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 8px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; color: #f87171; font-size: 0.875rem;">
                <div style="font-weight: 600; margin-bottom: 0.35rem;">Please review the errors below:</div>
                <ul style="margin: 0; padding-left: 1.25rem;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="{{ asset('js/password-toggle.js') }}"></script>
    @stack('scripts')
</body>
</html>
