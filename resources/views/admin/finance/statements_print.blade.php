<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Account Statement - {{ isp_name() }}</title>
    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @else
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 24px;
            background: #fff;
            font-size: 13px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .brand-title {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }
        .brand-subtitle {
            color: #64748b;
            margin: 4px 0 0 0;
            font-size: 12px;
        }
        .statement-meta {
            text-align: right;
            font-size: 12px;
            color: #475569;
        }
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        .metric-box {
            border: 1px solid #cbd5e1;
            padding: 12px;
            border-radius: 6px;
            background: #f8fafc;
        }
        .metric-title {
            font-size: 11px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 600;
        }
        .metric-value {
            font-size: 18px;
            font-weight: 700;
            font-family: monospace;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        th, td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        th {
            background: #f1f5f9;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: #334155;
        }
        .text-right {
            text-align: right;
        }
        .font-mono {
            font-family: monospace;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 16px;">
        <button onclick="window.print()" style="padding: 8px 16px; background:#0f172a; color:#fff; border:none; border-radius:4px; cursor:pointer;">
            Print / Save as PDF
        </button>
    </div>

    <div class="header">
        <div>
            <h1 class="brand-title">{{ isp_name() }}</h1>
            <p class="brand-subtitle">Financial Account Statement</p>
        </div>
        <div class="statement-meta">
            <div><strong>Period:</strong> {{ $startDate }} to {{ $endDate }}</div>
            <div><strong>Account Channel:</strong> {{ $method ? strtoupper($method) : 'All Accounts' }}</div>
            @if(!empty($type) && $type !== 'all')
                <div><strong>Transaction Type:</strong> {{ ucwords(str_replace('_', ' ', $type)) }}</div>
            @endif
            @if(!empty($search))
                <div><strong>Search Filter:</strong> "{{ $search }}"</div>
            @endif
            <div><strong>Generated At:</strong> {{ now()->format('Y-m-d H:i') }}</div>
        </div>
    </div>

    <div class="metrics-grid">
        <div class="metric-box">
            <div class="metric-title">Opening Balance</div>
            <div class="metric-value">৳{{ number_format($openingBalance, 2) }}</div>
        </div>
        <div class="metric-box">
            <div class="metric-title">Total Credit (Inflow)</div>
            <div class="metric-value" style="color:#059669;">৳{{ number_format($totalCredit, 2) }}</div>
        </div>
        <div class="metric-box">
            <div class="metric-title">Total Debit (Outflow)</div>
            <div class="metric-value" style="color:#dc2626;">৳{{ number_format($totalDebit, 2) }}</div>
        </div>
        <div class="metric-box">
            <div class="metric-title">Closing Balance</div>
            <div class="metric-value" style="color:{{ $closingBalance >= 0 ? '#059669' : '#dc2626' }};">৳{{ number_format($closingBalance, 2) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Txn #</th>
                <th>Type</th>
                <th>Party / Customer</th>
                <th>Channel</th>
                <th>Ref / Notes</th>
                <th class="text-right">Debit (৳)</th>
                <th class="text-right">Credit (৳)</th>
                <th class="text-right">Balance (৳)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rawChronological as $tx)
            <tr>
                <td class="font-mono">{{ $tx['date'] }}</td>
                <td class="font-mono">{{ $tx['transaction_number'] }}</td>
                <td>{{ strtoupper($tx['type']) }}</td>
                <td>{{ $tx['party'] }}</td>
                <td>{{ strtoupper($tx['method']) }}</td>
                <td>{{ $tx['description'] }}</td>
                <td class="text-right font-mono">{{ $tx['debit'] > 0 ? number_format($tx['debit'], 2) : '—' }}</td>
                <td class="text-right font-mono">{{ $tx['credit'] > 0 ? number_format($tx['credit'], 2) : '—' }}</td>
                <td class="text-right font-mono" style="font-weight:700;">৳{{ number_format($tx['balance'], 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align:center; padding: 24px;">No transactions recorded in this period.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 36px; display:flex; justify-content:space-between; font-size:11px; color:#64748b;">
        <div>Prepared by: {{ auth()->user()?->name ?? 'System' }}</div>
        <div>Authorized Signature: _______________________</div>
    </div>
</body>
</html>
