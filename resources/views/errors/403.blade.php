<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden | {{ isp_name() }}</title>
    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/rongdhonu.css') }}">
    <style>
        body {
            background-color: #0b1120;
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
            margin: 0;
            padding: 20px;
        }
        .error-card {
            background: rgba(30, 41, 59, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 48px;
            max-width: 520px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            backdrop-filter: blur(12px);
        }
        .error-code {
            font-size: 80px;
            font-weight: 900;
            background: linear-gradient(135deg, #f59e0b, #ef4444);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
            margin-bottom: 16px;
        }
        .error-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .error-desc {
            color: #94a3b8;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 28px;
        }
        .btn-home {
            display: inline-block;
            background: #0284c7;
            color: white;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-home:hover { background: #0369a1; }
        .branding-footer {
            margin-top: 24px;
            color: #64748b;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .branding-footer a.developer-credit-link {
            color: #38bdf8;
            text-decoration: none;
            position: relative;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 2px;
            transition: color 0.2s ease, transform 0.2s ease;
        }
        .branding-footer a.developer-credit-link:hover {
            color: #06b6d4;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-code">403</div>
        <div class="error-title">Access Forbidden</div>
        <div class="error-desc">
            You do not have the required administrative role or privileges to access this secure resource. If you believe this is an error, please contact your ISP administrator.
        </div>
        <a href="{{ url('/') }}" class="btn-home">Return to Dashboard</a>
        <div class="branding-footer">
            <span>{{ setting('isp_name', 'Rongdhonu.net') }} &bull;</span>
            <x-developer-credit />
        </div>
    </div>
</body>
</html>
