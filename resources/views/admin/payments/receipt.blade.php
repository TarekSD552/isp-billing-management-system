<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - {{ $payment->payment_number }} - {{ isp_name() }}</title>
    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            font-size: 13px;
            line-height: 1.5;
            padding: 30px 15px;
        }
        .receipt-wrapper {
            max-width: 650px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            padding: 35px;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px dashed #cbd5e1;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }
        .brand-title {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
        }
        .receipt-title {
            font-size: 20px;
            font-weight: 800;
            color: #16a34a;
            text-transform: uppercase;
            text-align: right;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        .amount-box {
            background-color: #f0fdf4;
            border: 2px solid #bbf7d0;
            border-radius: 6px;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        .amount-text {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            color: #166534;
        }
        .amount-val {
            font-size: 24px;
            font-weight: 800;
            color: #15803d;
        }
        .footer-note {
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            margin-top: 25px;
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
        }
        .print-actions {
            max-width: 650px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn {
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            border: none;
        }
        .btn-primary {
            background: #0284c7;
            color: #ffffff;
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #334155;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .receipt-wrapper {
                box-shadow: none;
                padding: 0;
            }
            .print-actions {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="print-actions">
        <button onclick="window.print()" style="background:linear-gradient(135deg,#6366f1,#4f46e5);color:#fff;border:none;padding:.55rem 1.25rem;border-radius:8px;font-weight:600;cursor:pointer;font-size:.9rem;">Print Receipt</button>
        <button onclick="window.close()" style="background:rgba(255,255,255,.08);color:#64748b;border:1px solid #e2e8f0;padding:.55rem 1.25rem;border-radius:8px;font-weight:600;cursor:pointer;font-size:.9rem;">Close</button>
    </div>

    <div class="receipt-wrapper">
        <div class="header">
            <div>
                @if(isp_logo())
                    <img src="{{ isp_logo() }}" alt="{{ isp_name() }}" style="max-height: 48px; margin-bottom: 6px; display: block; object-fit: contain;">
                @endif
                <h1 class="brand-title">{{ isp_name() }}</h1>
                <div style="font-size: 11px; color: #64748b;">
                    {{ isp_address() }}<br>
                    Helpline: {{ isp_phone() }}
                </div>
            </div>
            <div>
                <div class="receipt-title">MONEY RECEIPT</div>
                <div class="font-mono" style="font-size: 12px; font-weight: 600; color: #334155; text-align: right;">
                    #{{ $payment->payment_number }}
                </div>
                <div style="text-align: right; font-size: 11px; color: #64748b; margin-top: 2px;">
                    Date: {{ $payment->payment_date->format('d M, Y') }}
                </div>
            </div>
        </div>

        <table class="table">
            <tbody>
                <tr>
                    <td style="width: 35%; color: #64748b; font-weight: 600;">Received From</td>
                    <td style="font-weight: 700; color: #0f172a;">{{ $payment->customer->full_name }}</td>
                </tr>
                <tr>
                    <td style="color: #64748b; font-weight: 600;">Customer ID</td>
                    <td class="font-mono" style="font-weight: 600;">{{ $payment->customer->customer_code }}</td>
                </tr>
                <tr>
                    <td style="color: #64748b; font-weight: 600;">Contact Phone</td>
                    <td class="font-mono">{{ $payment->customer->phone }}</td>
                </tr>
                <tr>
                    <td style="color: #64748b; font-weight: 600;">Coverage Area</td>
                    <td>{{ $payment->customer->area->name ?? 'Default Area' }}</td>
                </tr>
                @if($payment->bill)
                <tr>
                    <td style="color: #64748b; font-weight: 600;">Related Bill / Invoice</td>
                    <td>
                        <span class="font-mono" style="font-weight: 600; color: #0284c7;">#{{ $payment->bill->bill_number }}</span>
                        <span style="color: #64748b; font-size: 11px; margin-left: 6px;">({{ \Carbon\Carbon::parse($payment->bill->billing_month.'-01')->format('F Y') }})</span>
                    </td>
                </tr>
                @if($payment->bill->previous_due > 0)
                <tr>
                    <td style="color: #64748b; font-weight: 600;">Previous Arrears / Due</td>
                    <td class="font-mono" style="color: #d97706; font-weight: 600;">৳{{ number_format($payment->bill->previous_due, 2) }}</td>
                </tr>
                @endif
                @endif
                <tr>
                    <td style="color: #64748b; font-weight: 600;">Payment Method</td>
                    <td style="text-transform: uppercase; font-weight: 600;">{{ strtoupper($payment->payment_method) }}</td>
                </tr>
                @if($payment->transaction_id)
                    <tr>
                        <td style="color: #64748b; font-weight: 600;">Transaction / Ref ID</td>
                        <td class="font-mono" style="font-weight: 600; color: #0284c7;">{{ $payment->transaction_id }}</td>
                    </tr>
                @endif
                @if($payment->sender_number)
                    <tr>
                        <td style="color: #64748b; font-weight: 600;">Sender Account</td>
                        <td class="font-mono">{{ $payment->sender_number }}</td>
                    </tr>
                @endif
                <tr>
                    <td style="color: #64748b; font-weight: 600;">Payment Status</td>
                    <td><strong style="color: #16a34a;">VERIFIED & CREDITED</strong></td>
                </tr>
                <tr>
                    <td style="color: #64748b; font-weight: 600;">Remaining Balance Due</td>
                    <td class="font-mono" style="font-weight: 700; color: {{ $payment->customer->calculateTotalDue() > 0 ? '#dc2626' : '#16a34a' }};">
                        ৳{{ number_format($payment->customer->calculateTotalDue(), 2) }}
                    </td>
                </tr>
                @if($payment->verified_by)
                    <tr>
                        <td style="color: #64748b; font-weight: 600;">Verified By</td>
                        <td>{{ $payment->verifier->name ?? 'System Authorized' }} ({{ $payment->verified_at?->format('d M, Y h:i A') }})</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="amount-box">
            <div class="amount-text">Amount Received in Full</div>
            <div class="amount-val font-mono">৳{{ number_format($payment->amount, 2) }}</div>
        </div>

        <div style="display: flex; justify-content: space-between; margin-top: 40px; padding-top: 10px;">
            <div style="text-align: center; width: 180px; border-top: 1px dashed #94a3b8; font-size: 11px; color: #64748b; padding-top: 4px;">
                Customer Signature
            </div>
            <div style="text-align: center; width: 180px; border-top: 1px dashed #94a3b8; font-size: 11px; color: #64748b; padding-top: 4px;">
                Authorized Officer
            </div>
        </div>

        <div class="footer-note">
            {{ isp_name() }} • {{ setting('tagline', 'Ultra Fast Optical Fiber Internet Service') }}<br>
            {{ developer_credit() }}
        </div>
    </div>

</body>
</html>
