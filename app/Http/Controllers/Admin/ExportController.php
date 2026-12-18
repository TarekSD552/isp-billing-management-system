<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BandwidthPurchaseBill;
use App\Models\BandwidthSaleInvoice;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ExportController extends Controller
{
    protected function authorizeExport(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('reports.view') || $user->hasPermission('finance.view'))) {
            return;
        }

        abort(403, 'Unauthorized access to File & Data Export.');
    }

    public function index(Request $request): View
    {
        $this->authorizeExport();

        $tenantId = tenant('id') ?? auth()->user()->tenant_id;

        $stats = [
            'total_customers' => Customer::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->count(),
            'total_bills' => Bill::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->count(),
            'total_payments' => Payment::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->count(),
            'total_bandwidth_bills' => BandwidthPurchaseBill::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->count(),
            'total_bandwidth_invoices' => BandwidthSaleInvoice::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->count(),
            'total_audit_logs' => AuditLog::count(),
        ];

        return view('admin.exports.index', compact('stats'));
    }

    public function download(Request $request): Response
    {
        $this->authorizeExport();

        $tenantId = tenant('id') ?? auth()->user()->tenant_id;
        $type = strtolower(trim((string) $request->input('type', 'customers')));
        $filename = "{$type}_export_".date('Ymd_His').'.csv';
        $csvContent = '';

        switch ($type) {
            case 'customers':
                $customers = Customer::with(['area', 'package'])
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->orderBy('id')
                    ->get();
                $csvContent = "Customer ID,Full Name,Phone,Email,Area,Package,Monthly Bill,Status,Expiry Date,Balance\n";
                foreach ($customers as $c) {
                    $csvContent .= sprintf(
                        '"%s","%s","%s","%s","%s","%s",%.2f,"%s","%s",%.2f'."\n",
                        $c->customer_code,
                        str_replace('"', '""', $c->full_name),
                        $c->phone,
                        $c->email ?? '',
                        str_replace('"', '""', $c->area?->name ?? 'Unassigned'),
                        str_replace('"', '""', $c->package?->name ?? 'Custom'),
                        $c->effective_monthly_bill,
                        $c->status,
                        $c->expiry_date?->format('Y-m-d') ?? '',
                        $c->balance
                    );
                }
                break;

            case 'bills':
            case 'invoices':
                $bills = Bill::with('customer')
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->orderByDesc('id')
                    ->limit(5000)
                    ->get();
                $csvContent = "Invoice No,Customer Code,Customer Name,Billing Month,Amount,Paid Amount,Due Amount,Status,Created At\n";
                foreach ($bills as $b) {
                    $csvContent .= sprintf(
                        '"%s","%s","%s","%s",%.2f,%.2f,%.2f,"%s","%s"'."\n",
                        $b->bill_number,
                        $b->customer?->customer_code ?? 'N/A',
                        str_replace('"', '""', $b->customer?->full_name ?? 'N/A'),
                        $b->billing_month,
                        $b->payable_amount ?? $b->amount,
                        $b->paid_amount,
                        $b->due_amount,
                        strtoupper($b->status),
                        $b->created_at?->format('Y-m-d H:i') ?? ''
                    );
                }
                break;

            case 'payments':
                $payments = Payment::with('customer')
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->orderByDesc('id')
                    ->limit(5000)
                    ->get();
                $csvContent = "Payment No,Customer Code,Customer Name,Amount,Method,Transaction ID,Sender Number,Status,Date\n";
                foreach ($payments as $p) {
                    $csvContent .= sprintf(
                        '"%s","%s","%s",%.2f,"%s","%s","%s","%s","%s"'."\n",
                        $p->payment_number ?? ('PAY-'.$p->id),
                        $p->customer?->customer_code ?? 'N/A',
                        str_replace('"', '""', $p->customer?->full_name ?? 'N/A'),
                        $p->amount,
                        strtoupper($p->payment_method ?? 'CASH'),
                        $p->transaction_id ?? '',
                        $p->sender_number ?? '',
                        strtoupper($p->status),
                        $p->payment_date?->format('Y-m-d') ?? ($p->created_at?->format('Y-m-d') ?? '')
                    );
                }
                break;

            case 'bandwidth_procurement':
            case 'bandwidth_purchases':
                $bills = BandwidthPurchaseBill::with(['provider', 'service'])
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->orderByDesc('id')
                    ->get();
                $csvContent = "Bill No,Provider,Service,Billing Month,Bill Date,Amount,Paid,Due,Status,Reference\n";
                foreach ($bills as $b) {
                    $csvContent .= sprintf(
                        '"%s","%s","%s","%s","%s",%.2f,%.2f,%.2f,"%s","%s"'."\n",
                        $b->bill_number,
                        str_replace('"', '""', $b->provider?->name ?? 'N/A'),
                        str_replace('"', '""', $b->service?->service_name ?? 'Custom'),
                        $b->billing_month,
                        $b->bill_date?->format('Y-m-d') ?? '',
                        $b->amount,
                        $b->paid_amount,
                        $b->due_amount,
                        strtoupper($b->status),
                        $b->reference_no ?? ''
                    );
                }
                break;

            case 'bandwidth_sales':
                $invoices = BandwidthSaleInvoice::with('customer')
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->orderByDesc('id')
                    ->get();
                $csvContent = "Invoice No,Customer,Capacity (Mbps),Period Start,Period End,Total Amount,Paid,Due,Status\n";
                foreach ($invoices as $inv) {
                    $csvContent .= sprintf(
                        '"%s","%s",%d,"%s","%s",%.2f,%.2f,%.2f,"%s"'."\n",
                        $inv->invoice_number,
                        str_replace('"', '""', $inv->customer?->company_name ?? 'N/A'),
                        $inv->capacity_mbps,
                        $inv->billing_period_start?->format('Y-m-d') ?? '',
                        $inv->billing_period_end?->format('Y-m-d') ?? '',
                        $inv->total_amount,
                        $inv->paid_amount,
                        $inv->due_amount,
                        strtoupper($inv->status)
                    );
                }
                break;

            case 'financial_ledger':
            case 'general_ledger':
                $txns = FinancialTransaction::with(['category', 'creator'])
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->orderByDesc('transaction_date')
                    ->limit(5000)
                    ->get();
                $csvContent = "Txn Number,Type,Category,Amount,Date,Method,Reference,Description\n";
                foreach ($txns as $t) {
                    $csvContent .= sprintf(
                        '"%s","%s","%s",%.2f,"%s","%s","%s","%s"'."\n",
                        $t->transaction_number,
                        strtoupper($t->type),
                        str_replace('"', '""', $t->category?->name ?? 'General'),
                        $t->amount,
                        $t->transaction_date?->format('Y-m-d') ?? '',
                        $t->payment_method ?? 'N/A',
                        $t->reference ?? '',
                        str_replace('"', '""', $t->description ?? '')
                    );
                }
                break;

            default:
                abort(400, 'Invalid export type requested.');
        }

        AuditLog::record('file_exported', "Exported {$type} CSV file ({$filename})", null);

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
