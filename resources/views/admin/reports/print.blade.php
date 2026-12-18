<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ucfirst($type) }} Report | {{ isp_name() }}</title>
    @if(isp_favicon())
    <link rel="icon" href="{{ isp_favicon() }}">
    @endif
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #111827;
        }
        body {
            background: #fff;
            padding: 30px;
            font-size: 13px;
            line-height: 1.5;
        }
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0284c7;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }
        .isp-brand {
            font-size: 24px;
            font-weight: 800;
            color: #0284c7;
            letter-spacing: -0.5px;
        }
        .isp-contact {
            color: #4b5563;
            font-size: 12px;
            margin-top: 4px;
        }
        .report-meta {
            text-align: right;
        }
        .report-title {
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            color: #1f2937;
        }
        .meta-line {
            font-size: 11px;
            color: #6b7280;
            margin-top: 2px;
        }
        .summary-boxes {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }
        .summary-box {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 12px;
            background: #f9fafb;
        }
        .summary-box-title {
            font-size: 11px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 600;
        }
        .summary-box-value {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 12px;
        }
        th, td {
            border: 1px solid #e5e7eb;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background-color: #f3f4f6;
            font-weight: 600;
            color: #374151;
            text-transform: uppercase;
            font-size: 11px;
        }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
        .report-footer {
            margin-top: 40px;
            border-top: 1px solid #e5e7eb;
            padding-top: 12px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #6b7280;
        }
        .print-btn-bar {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            background: rgba(255, 255, 255, 0.95);
            padding: 10px 16px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border: 1px solid #cbd5e1;
        }
        .btn {
            background: #0284c7;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 13px;
        }
        .btn-secondary {
            background: #64748b;
        }
        @media print {
            body { padding: 0; }
            .print-btn-bar { display: none !important; }
            @page { margin: 1.5cm; }
        }
    </style>
</head>
<body>
    <div class="print-btn-bar">
        <button style="background:linear-gradient(135deg,#6366f1,#4f46e5);color:#fff;border:none;padding:.5rem 1.2rem;border-radius:8px;font-weight:600;cursor:pointer;font-size:.9rem;" onclick="window.print()">Print Document</button>
        <button style="background:rgba(255,255,255,.08);color:#64748b;border:1px solid #e2e8f0;padding:.5rem 1.2rem;border-radius:8px;font-weight:600;cursor:pointer;font-size:.9rem;" onclick="window.close()">Close</button>
    </div>

    <header class="report-header">
        <div>
            @if(isp_logo())
                <img src="{{ isp_logo() }}" alt="{{ isp_name() }}" style="max-height: 44px; max-width: 160px; object-fit: contain; margin-bottom: 6px; display: block;">
            @endif
            <div class="isp-brand">{{ isp_name() }}</div>
            <div class="isp-contact">
                {{ isp_address() }} | Phone: {{ isp_phone() }}<br>
                Email: {{ isp_email() }} | Web: {{ isp_website() }}
            </div>
        </div>
        <div class="report-meta">
            <div class="report-title">{{ ucfirst($type) }} Summary Report</div>
            <div class="meta-line">Generated: {{ now()->format('M d, Y h:i A') }}</div>
            @if(isset($data['range']['label']))
                <div class="meta-line">Period: <strong>{{ $data['range']['label'] }}</strong></div>
            @endif
        </div>
    </header>

    @if($type === 'customers')
        <div class="summary-boxes">
            <div class="summary-box">
                <div class="summary-box-title">Total Customers</div>
                <div class="summary-box-value">{{ number_format($data['metrics']['total']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Active Clients</div>
                <div class="summary-box-value">{{ number_format($data['metrics']['active']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Suspended</div>
                <div class="summary-box-value">{{ number_format($data['metrics']['suspended']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">New Added (Period)</div>
                <div class="summary-box-value">+{{ number_format($data['metrics']['new_in_range']) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Customer Code</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Area</th>
                    <th>Package</th>
                    <th class="text-end">Monthly Bill</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['customers'] as $c)
                    <tr>
                        <td class="font-mono">{{ $c->customer_code }}</td>
                        <td>{{ $c->full_name }}</td>
                        <td>{{ $c->phone }}</td>
                        <td>{{ $c->area?->name ?? '—' }}</td>
                        <td>{{ $c->package?->name ?? '—' }}</td>
                        <td class="text-end font-mono">৳{{ number_format($c->effective_monthly_bill, 2) }}</td>
                        <td>{{ ucfirst($c->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">No customer records.</td></tr>
                @endforelse
            </tbody>
        </table>

    @elseif($type === 'billing')
        <div class="summary-boxes">
            <div class="summary-box">
                <div class="summary-box-title">Invoiced Total</div>
                <div class="summary-box-value">৳{{ number_format($data['metrics']['total_payable'], 2) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Collected Total</div>
                <div class="summary-box-value">৳{{ number_format($data['metrics']['total_collected'], 2) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Outstanding Due</div>
                <div class="summary-box-value">৳{{ number_format($data['metrics']['total_due'], 2) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Overdue Invoices</div>
                <div class="summary-box-value">{{ number_format($data['metrics']['overdue_count']) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Bill #</th>
                    <th>Customer</th>
                    <th>Billing Month</th>
                    <th class="text-end">Payable</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Due</th>
                    <th>Status</th>
                    <th>Due Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['bills'] as $b)
                    <tr>
                        <td class="font-mono">{{ $b->bill_number }}</td>
                        <td>{{ $b->customer?->full_name }} ({{ $b->customer?->customer_code }})</td>
                        <td>{{ $b->billing_month }}</td>
                        <td class="text-end font-mono">৳{{ number_format($b->payable_amount, 2) }}</td>
                        <td class="text-end font-mono">৳{{ number_format($b->paid_amount, 2) }}</td>
                        <td class="text-end font-mono">৳{{ number_format($b->due_amount, 2) }}</td>
                        <td>{{ ucfirst($b->status) }}</td>
                        <td>{{ $b->due_date?->format('M d, Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center">No billing records in this period.</td></tr>
                @endforelse
            </tbody>
        </table>

    @elseif($type === 'payments')
        <div class="summary-boxes">
            <div class="summary-box">
                <div class="summary-box-title">Approved Collections</div>
                <div class="summary-box-value">৳{{ number_format($data['metrics']['approved_amount'], 2) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Pending Verification</div>
                <div class="summary-box-value">৳{{ number_format($data['metrics']['pending_amount'], 2) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Total Payments</div>
                <div class="summary-box-value">{{ number_format($data['metrics']['total_count']) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Payment #</th>
                    <th>Customer</th>
                    <th>Channel</th>
                    <th>Transaction ID</th>
                    <th class="text-end">Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['payments'] as $p)
                    <tr>
                        <td class="font-mono">{{ $p->payment_number }}</td>
                        <td>{{ $p->customer?->full_name }}</td>
                        <td>{{ strtoupper($p->payment_method) }}</td>
                        <td class="font-mono">{{ $p->transaction_id ?? '—' }}</td>
                        <td class="text-end font-mono">৳{{ number_format($p->amount, 2) }}</td>
                        <td>{{ ucfirst($p->status) }}</td>
                        <td>{{ $p->payment_date?->format('M d, Y') ?? $p->created_at->format('M d, Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">No payment transactions found.</td></tr>
                @endforelse
            </tbody>
        </table>

    @elseif($type === 'finance')
        <div class="summary-boxes">
            <div class="summary-box">
                <div class="summary-box-title">Operating Revenue</div>
                <div class="summary-box-value">৳{{ number_format($data['metrics']['income'], 2) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Operating Expenses</div>
                <div class="summary-box-value">৳{{ number_format($data['metrics']['expense'], 2) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box-title">Net Operating Profit</div>
                <div class="summary-box-value">৳{{ number_format($data['metrics']['net_profit'], 2) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Txn #</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th>Source / Description</th>
                    <th class="text-end">Amount</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['transactions'] as $t)
                    <tr>
                        <td class="font-mono">{{ $t->transaction_number }}</td>
                        <td>{{ strtoupper($t->type) }}</td>
                        <td>{{ $t->category?->name ?? 'General' }}</td>
                        <td>{{ $t->customer?->full_name ?? $t->description }}</td>
                        <td class="text-end font-mono">৳{{ number_format($t->amount, 2) }}</td>
                        <td>{{ $t->transaction_date?->format('M d, Y') ?? $t->created_at->format('M d, Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">No financial ledger entries found.</td></tr>
                @endforelse
            </tbody>
        </table>

    @else
        <p style="margin: 20px 0; color: #64748b;">Summary view generated for {{ ucfirst($type) }} report.</p>
    @endif

    <footer class="report-footer">
        <div>{{ setting('footer_text', 'Rongdhonu.net ISP Management System') }}</div>
        <div>{{ developer_credit() }} | Page 1 of 1</div>
    </footer>
</body>
</html>
