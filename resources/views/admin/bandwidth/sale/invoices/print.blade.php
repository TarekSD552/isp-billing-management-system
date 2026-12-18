<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $invoice->invoice_number }}</title>
    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @else
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        body { background: #f1f5f9; color: #1e293b; padding: 2rem; font-size: 14px; }
        .invoice-box { max-width: 800px; margin: auto; padding: 2.5rem; background: #fff; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #e2e8f0; padding-bottom: 1.5rem; margin-bottom: 1.5rem; }
        .brand-title { font-size: 24px; font-weight: 800; color: #0284c7; }
        .brand-sub { color: #64748b; font-size: 12px; margin-top: 2px; }
        .inv-meta { text-align: right; }
        .inv-number { font-size: 20px; font-weight: 700; color: #0f172a; }
        .parties { display: flex; justify-content: space-between; margin-bottom: 2rem; gap: 2rem; }
        .party-box { flex: 1; }
        .party-heading { font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700; margin-bottom: 0.5rem; }
        .party-name { font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 0.25rem; }
        .party-text { color: #475569; line-height: 1.5; font-size: 13px; }
        table.items-table { width: 100%; border-collapse: collapse; margin-bottom: 2rem; }
        table.items-table th { background: #f8fafc; border-bottom: 2px solid #cbd5e1; text-align: left; padding: 10px 12px; font-weight: 600; font-size: 12px; text-transform: uppercase; color: #475569; }
        table.items-table td { padding: 12px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .totals-section { display: flex; justify-content: flex-end; margin-bottom: 2rem; }
        .totals-table { width: 320px; border-collapse: collapse; }
        .totals-table td { padding: 6px 12px; text-align: right; }
        .totals-table .label { color: #64748b; }
        .totals-table .val { font-weight: 600; color: #0f172a; }
        .totals-table .grand-total { border-top: 2px solid #0f172a; font-size: 16px; font-weight: 800; color: #0284c7; padding-top: 8px; }
        .status-stamp { display: inline-block; padding: 6px 16px; border-radius: 4px; font-weight: 700; text-transform: uppercase; font-size: 12px; margin-top: 0.5rem; }
        .status-paid { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .status-partial { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .status-unpaid { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .notes-box { background: #f8fafc; padding: 1rem; border-radius: 6px; border-left: 4px solid #0284c7; margin-bottom: 2rem; font-size: 12px; color: #475569; }
        .footer { text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 1.5rem; }
        .print-btn-bar { max-width: 800px; margin: 0 auto 1.5rem auto; display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13px; cursor: pointer; border: none; }
        .btn-primary { background: #0284c7; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        @media print {
            body { background: #fff; padding: 0; }
            .invoice-box { box-shadow: none; border: none; padding: 0; }
            .print-btn-bar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="print-btn-bar">
        <a href="javascript:history.back()" class="btn btn-secondary">&larr; Back</a>
        <button onclick="window.print()" class="btn btn-primary">&#128438; Print / Save as PDF</button>
    </div>

    <div class="invoice-box">
        <div class="header">
            <div>
                <div class="brand-title">{{ isp_name() }}</div>
                <div class="brand-sub">{{ setting('tagline', 'Internet Service Provider') }}</div>
                <div style="font-size: 12px; color: #475569; margin-top: 6px; line-height: 1.4;">
                    {{ isp_address() }}<br>
                    Phone: {{ isp_phone() }} | Email: {{ isp_email() }}
                </div>
            </div>
            <div class="inv-meta">
                <div class="inv-number">{{ $invoice->invoice_number }}</div>
                <div style="color: #64748b; font-size: 12px; margin-top: 4px;">Billing Period: <strong>{{ $invoice->billing_period }}</strong></div>
                <div style="color: #64748b; font-size: 12px;">Issue Date: {{ $invoice->invoice_date->format('d M, Y') }}</div>
                @if($invoice->due_date)
                    <div style="color: #ef4444; font-size: 12px; font-weight: 600;">Due Date: {{ $invoice->due_date->format('d M, Y') }}</div>
                @endif
                <div>
                    <span class="status-stamp status-{{ $invoice->status }}">{{ strtoupper($invoice->status) }}</span>
                </div>
            </div>
        </div>

        <div class="parties">
            <div class="party-box">
                <div class="party-heading">Billed To (Client):</div>
                <div class="party-name">{{ $invoice->customer?->company_name }}</div>
                <div class="party-text">
                    <strong>Code:</strong> {{ $invoice->customer?->customer_code }}<br>
                    <strong>Contact:</strong> {{ $invoice->customer?->contact_person ?? 'Account Dept' }}<br>
                    <strong>Phone:</strong> {{ $invoice->customer?->phone }}<br>
                    <strong>Address:</strong> {{ $invoice->customer?->address ?? 'On file' }}
                </div>
            </div>
            <div class="party-box" style="text-align: right;">
                <div class="party-heading">Payment Information:</div>
                <div class="party-text">
                    Bank: {{ setting('bank_name', 'Prime Commercial Bank') }}<br>
                    A/C Name: {{ isp_name() }}<br>
                    A/C No: {{ setting('bank_account_no', '102-120-994821') }}<br>
                    Routing: {{ setting('bank_routing', '0922819') }}<br>
                    bKash / Nagad: {{ setting('merchant_mobile', setting('phone')) }}
                </div>
            </div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align: center;">Capacity</th>
                    <th style="text-align: right;">Rate / Mbps</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ $invoice->service_details }}</strong>
                        <div style="font-size: 12px; color: #64748b; margin-top: 2px;">Dedicated upstream lease pipe, low latency IP transit, 99.9% uptime SLA</div>
                    </td>
                    <td style="text-align: center; font-weight: 600;">{{ number_format($invoice->capacity_mbps) }} Mbps</td>
                    <td style="text-align: right;">{{ currency_symbol() }}{{ number_format($invoice->rate_per_mbps, 2) }}</td>
                    <td style="text-align: right; font-weight: 600;">
                        {{ currency_symbol() }}{{ number_format($invoice->capacity_mbps * $invoice->rate_per_mbps, 2) }}
                    </td>
                </tr>
                @if(($invoice->vat_tax ?? 0) > 0)
                <tr>
                    <td>VAT / Tax / Additional Service Fee</td>
                    <td style="text-align: center;">1</td>
                    <td style="text-align: right;">{{ currency_symbol() }}{{ number_format($invoice->vat_tax, 2) }}</td>
                    <td style="text-align: right; font-weight: 600;">{{ currency_symbol() }}{{ number_format($invoice->vat_tax, 2) }}</td>
                </tr>
                @endif
            </tbody>
        </table>

        <div class="totals-section">
            <table class="totals-table">
                <tr>
                    <td class="label">Subtotal:</td>
                    <td class="val">{{ currency_symbol() }}{{ number_format($invoice->subtotal ?? ($invoice->capacity_mbps * $invoice->rate_per_mbps), 2) }}</td>
                </tr>
                @if(($invoice->vat_tax ?? 0) > 0)
                <tr>
                    <td class="label">VAT / Tax:</td>
                    <td class="val">{{ currency_symbol() }}{{ number_format($invoice->vat_tax, 2) }}</td>
                </tr>
                @endif
                @if($invoice->discount > 0)
                <tr>
                    <td class="label" style="color: #ef4444;">Discount:</td>
                    <td class="val" style="color: #ef4444;">- {{ currency_symbol() }}{{ number_format($invoice->discount, 2) }}</td>
                </tr>
                @endif
                <tr>
                    <td class="label grand-total">Total Amount:</td>
                    <td class="val grand-total">{{ currency_symbol() }}{{ number_format($invoice->total_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="label" style="color: #166534;">Paid Amount:</td>
                    <td class="val" style="color: #166534;">{{ currency_symbol() }}{{ number_format($invoice->paid_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="label" style="font-weight: 700; color: #b91c1c;">Outstanding Due:</td>
                    <td class="val" style="font-weight: 700; color: #b91c1c;">{{ currency_symbol() }}{{ number_format($invoice->due_amount, 2) }}</td>
                </tr>
            </table>
        </div>

        @if($invoice->notes)
        <div class="notes-box">
            <strong>Notes / Instructions:</strong><br>
            {{ $invoice->notes }}
        </div>
        @endif

        <div class="footer">
            Thank you for choosing {{ isp_name() }}. This is a computer-generated billing statement.
        </div>
    </div>
</body>
</html>
