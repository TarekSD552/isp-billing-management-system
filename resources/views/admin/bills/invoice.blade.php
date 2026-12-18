<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $bill->bill_number }} - {{ isp_name() }}</title>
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
        .invoice-wrapper {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            overflow: hidden;
            padding: 40px;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 25px;
            margin-bottom: 25px;
        }
        .brand-title {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
        }
        .brand-subtitle {
            font-size: 12px;
            color: #64748b;
        }
        .invoice-title {
            font-size: 26px;
            font-weight: 800;
            color: #0284c7;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-align: right;
        }
        .meta-group {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .meta-col {
            flex: 1;
        }
        .meta-col.text-right {
            text-align: right;
        }
        .meta-label {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 4px;
        }
        .meta-value {
            font-size: 14px;
            font-weight: 600;
            color: #0f172a;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px 14px;
            border-bottom: 2px solid #cbd5e1;
            text-align: left;
        }
        .table td {
            padding: 12px 14px;
            border-bottom: 1px solid #e2e8f0;
            color: #334155;
        }
        .table th.text-right, .table td.text-right {
            text-align: right;
        }
        .summary-box {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 30px;
        }
        .summary-table {
            width: 320px;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 6px 12px;
            font-size: 13px;
        }
        .summary-table tr.total-row td {
            border-top: 2px solid #0f172a;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            padding-top: 10px;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            border-radius: 4px;
        }
        .badge-paid {
            background: #dcfce7;
            color: #166534;
        }
        .badge-unpaid {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge-partial {
            background: #fef3c7;
            color: #92400e;
        }
        .instructions-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 30px;
            font-size: 12px;
            color: #475569;
        }
        .invoice-footer {
            border-top: 1px solid #e2e8f0;
            padding-top: 20px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
        }
        .print-actions {
            max-width: 800px;
            margin: 0 auto 20px auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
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
                background-color: #ffffff;
                padding: 0;
            }
            .invoice-wrapper {
                box-shadow: none;
                border-radius: 0;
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
        <button onclick="window.print()" style="background:linear-gradient(135deg,#6366f1,#4f46e5);color:#fff;border:none;padding:.55rem 1.25rem;border-radius:8px;font-weight:600;cursor:pointer;font-size:.9rem;">
            Print Invoice
        </button>
        <button onclick="window.close()" style="background:rgba(255,255,255,.08);color:#64748b;border:1px solid #e2e8f0;padding:.55rem 1.25rem;border-radius:8px;font-weight:600;cursor:pointer;font-size:.9rem;">
            Close
        </button>
    </div>

    <div class="invoice-wrapper">
        <!-- Header -->
        <div class="invoice-header">
            <div>
                @if(isp_logo())
                    <img src="{{ isp_logo() }}" alt="{{ isp_name() }}" style="max-height: 48px; max-width: 180px; object-fit: contain; margin-bottom: 6px; display: block;">
                @endif
                <h1 class="brand-title">{{ isp_name() }}</h1>
                <div class="brand-subtitle">{{ setting('tagline', 'Ultra Fast Optical Fiber Internet Service') }}</div>
                <div style="margin-top: 6px; font-size: 12px; color: #64748b;">
                    {{ isp_address() }}<br>
                    Phone: {{ isp_phone() }} | Email: {{ isp_email() }}
                </div>
            </div>
            <div>
                <div class="invoice-title">INVOICE</div>
                <div class="font-mono" style="font-size: 13px; font-weight: 600; color: #334155; text-align: right; margin-top: 4px;">
                    #{{ $bill->bill_number }}
                </div>
                <div style="text-align: right; margin-top: 6px;">
                    @if($bill->status === 'paid')
                        <span class="badge badge-paid">PAID</span>
                    @elseif($bill->status === 'partial')
                        <span class="badge badge-partial">PARTIALLY PAID</span>
                    @else
                        <span class="badge badge-unpaid">UNPAID</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Meta Info -->
        <div class="meta-group">
            <div class="meta-col">
                <div class="meta-label">Billed To</div>
                <div class="meta-value">{{ $bill->customer->full_name }}</div>
                <div style="font-size: 12px; color: #475569; margin-top: 2px;">
                    <strong>ID:</strong> <span class="font-mono">{{ $bill->customer->customer_code }}</span><br>
                    <strong>Phone:</strong> {{ $bill->customer->phone }}<br>
                    <strong>Area:</strong> {{ $bill->customer->area->name ?? 'Default Area' }}<br>
                    <strong>Address:</strong> {{ $bill->customer->installation_address ?? 'Not specified' }}
                </div>
            </div>
            <div class="meta-col text-right">
                <div class="meta-label">Billing Details</div>
                <div style="font-size: 12px; color: #475569;">
                    <strong>Billing Period:</strong> {{ date('F Y', strtotime($bill->billing_month . '-01')) }}<br>
                    <strong>Invoice Date:</strong> {{ $bill->billing_date->format('d M, Y') }}<br>
                    <strong>Due Date:</strong> <span style="color: #dc2626; font-weight: 600;">{{ $bill->due_date->format('d M, Y') }}</span><br>
                    <strong>Plan:</strong> {{ $bill->package->name ?? 'Custom Broadband Plan' }} ({{ $bill->package->speed_mbps ?? 0 }} Mbps)
                </div>
            </div>
        </div>

        <!-- Line Items Table -->
        <table class="table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="text-right">Billing Cycle</th>
                    <th class="text-right">Rate</th>
                    <th class="text-right">Amount (BDT)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Monthly Internet Subscription</strong><br>
                        <span style="font-size: 12px; color: #64748b;">
                            {{ $bill->package->name ?? 'High Speed Fiber' }} • Connection Type: {{ strtoupper($bill->customer->connection_type) }}
                        </span>
                    </td>
                    <td class="text-right">{{ date('M Y', strtotime($bill->billing_month . '-01')) }}</td>
                    <td class="text-right font-mono">৳{{ number_format($bill->current_bill, 2) }}</td>
                    <td class="text-right font-mono fw-bold">৳{{ number_format($bill->current_bill, 2) }}</td>
                </tr>
                @if($bill->previous_due > 0)
                    <tr>
                        <td>
                            <strong>Previous Unpaid Arrears</strong><br>
                            <span style="font-size: 12px; color: #64748b;">Carried forward from previous billing cycles</span>
                        </td>
                        <td class="text-right">Previous</td>
                        <td class="text-right font-mono">৳{{ number_format($bill->previous_due, 2) }}</td>
                        <td class="text-right font-mono">৳{{ number_format($bill->previous_due, 2) }}</td>
                    </tr>
                @endif
                @if($bill->discount > 0)
                    <tr>
                        <td>
                            <strong>Special Concession / Discount</strong>
                        </td>
                        <td class="text-right">-</td>
                        <td class="text-right font-mono">-৳{{ number_format($bill->discount, 2) }}</td>
                        <td class="text-right font-mono" style="color: #16a34a;">-৳{{ number_format($bill->discount, 2) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- Summary Totals -->
        <div class="summary-box">
            <table class="summary-table">
                <tr>
                    <td class="text-right" style="color: #64748b;">Total Payable:</td>
                    <td class="text-right font-mono" style="font-weight: 700;">৳{{ number_format($bill->payable_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="text-right" style="color: #16a34a; font-weight: 600;">Amount Paid:</td>
                    <td class="text-right font-mono" style="color: #16a34a; font-weight: 700;">৳{{ number_format($bill->paid_amount, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td class="text-right">Balance Due:</td>
                    <td class="text-right font-mono" style="color: {{ $bill->due_amount > 0 ? '#dc2626' : '#16a34a' }};">
                        ৳{{ number_format($bill->due_amount, 2) }}
                    </td>
                </tr>
            </table>
        </div>

        @if($bill->payments->isNotEmpty())
        <div style="margin-bottom: 25px;">
            <div class="meta-label" style="margin-bottom: 8px;">Payments Credited</div>
            <table class="table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th>Receipt #</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Transaction ID</th>
                        <th class="text-right">Amount (BDT)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bill->payments as $payment)
                    <tr>
                        <td class="font-mono" style="font-weight: 600;">{{ $payment->payment_number }}</td>
                        <td>{{ $payment->payment_date ? $payment->payment_date->format('d M, Y') : $payment->created_at->format('d M, Y') }}</td>
                        <td style="text-transform: uppercase;">{{ $payment->payment_method }}</td>
                        <td class="font-mono" style="color: #64748b;">{{ $payment->transaction_id ?: 'Cash / Manual' }}</td>
                        <td class="text-right font-mono" style="color: #16a34a; font-weight: 700;">৳{{ number_format($payment->amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- Payment Instructions -->
        <div class="instructions-box">
            <strong style="color: #0f172a; display: block; margin-bottom: 6px;">Payment Instructions:</strong>
            • <strong>bKash:</strong> {{ setting('bkash_merchant_number', '01700000000') }} (Send Money / Payment)<br>
            • <strong>Nagad:</strong> {{ setting('nagad_merchant_number', '01700000000') }}<br>
            • <strong>Rocket:</strong> {{ setting('rocket_merchant_number', '017000000008') }}<br>
            • <strong>Bank:</strong> {{ setting('bank_payment_instructions', 'Contact office for bank transfer') }}<br>
            • Please specify your Customer ID (<span class="font-mono">{{ $bill->customer->customer_code }}</span>) in the reference.
        </div>

        <!-- Footer -->
        <div class="invoice-footer">
            {{ setting('footer_text', 'Thank you for choosing ' . isp_name()) }}<br>
            Developed by {{ developer_credit() }}
        </div>
    </div>

</body>
</html>
