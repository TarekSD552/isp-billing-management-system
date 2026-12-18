<?php

namespace App\Http\Controllers\Admin\Bandwidth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BandwidthCustomer;
use App\Models\BandwidthSaleInvoice;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BandwidthSaleController extends Controller
{
    protected function authorizeView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('finance.view') || $user->hasPermission('customers.view'))) {
            return;
        }

        abort(403, 'Unauthorized access to Bandwidth Sale module.');
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('finance.manage') || $user->hasPermission('customers.create'))) {
            return;
        }

        abort(403, 'Unauthorized. Action requires finance or customer management permission.');
    }

    // ==========================================
    // 1. CUSTOMERS
    // ==========================================

    public function customerIndex(Request $request): View
    {
        $this->authorizeView();

        $query = BandwidthCustomer::withCount('invoices')->orderBy('company_name');

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $customers = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => BandwidthCustomer::count(),
            'total_customers' => BandwidthCustomer::count(),
            'active' => BandwidthCustomer::where('status', 'active')->count(),
            'active_customers' => BandwidthCustomer::where('status', 'active')->count(),
            'total_capacity' => (int) BandwidthCustomer::where('status', 'active')->sum('allocated_bandwidth_mbps'),
            'total_capacity_mbps' => (int) BandwidthCustomer::where('status', 'active')->sum('allocated_bandwidth_mbps'),
            'total_committed_mbps' => (int) BandwidthCustomer::where('status', 'active')->sum('allocated_bandwidth_mbps'),
            'total_revenue' => (float) BandwidthSaleInvoice::sum('paid_amount'),
            'total_paid' => (float) BandwidthSaleInvoice::sum('paid_amount'),
            'total_receivables' => (float) BandwidthSaleInvoice::sum('due_amount'),
            'total_due' => (float) BandwidthSaleInvoice::sum('due_amount'),
        ];

        return view('admin.bandwidth.sale.customers.index', compact('customers', 'stats'));
    }

    public function customerStore(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        if (! $request->has('allocated_bandwidth_mbps') && $request->has('committed_bandwidth_mbps')) {
            $request->merge(['allocated_bandwidth_mbps' => $request->input('committed_bandwidth_mbps')]);
        }
        if (! $request->filled('customer_code')) {
            $request->merge(['customer_code' => BandwidthCustomer::generateCustomerCode()]);
        }

        $validated = $request->validate([
            'customer_code' => ['required', 'string', 'max:50', 'unique:bandwidth_customers,customer_code'],
            'company_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'allocated_bandwidth_mbps' => ['required', 'integer', 'min:0'],
            'rate_per_mbps' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'in:active,suspended,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = BandwidthCustomer::create($validated);

        AuditLog::record('bandwidth_customer_created', "Registered wholesale bandwidth client {$customer->company_name} ({$customer->customer_code})", $customer);

        return redirect()->route('admin.bandwidth-sale.customers.index')
            ->with('success', "Bandwidth client '{$customer->company_name}' registered successfully.");
    }

    public function customerUpdate(Request $request, BandwidthCustomer $customer): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'customer_code' => ['required', 'string', 'max:50', 'unique:bandwidth_customers,customer_code,'.$customer->id],
            'company_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'allocated_bandwidth_mbps' => ['required', 'integer', 'min:0'],
            'rate_per_mbps' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'in:active,suspended,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer->update($validated);

        AuditLog::record('bandwidth_customer_updated', "Updated wholesale client {$customer->company_name}", $customer);

        return redirect()->route('admin.bandwidth-sale.customers.index')
            ->with('success', "Client '{$customer->company_name}' updated successfully.");
    }

    public function customerDestroy(BandwidthCustomer $customer): RedirectResponse
    {
        $this->authorizeManage();

        $name = $customer->company_name;
        $customer->delete();

        AuditLog::record('bandwidth_customer_deleted', "Deleted bandwidth client {$name}", null);

        return redirect()->route('admin.bandwidth-sale.customers.index')
            ->with('success', "Client '{$name}' deleted.");
    }

    // ==========================================
    // 2. SALE INVOICES
    // ==========================================

    public function invoiceIndex(Request $request): View
    {
        $this->authorizeView();

        $query = BandwidthSaleInvoice::with('customer')->orderByDesc('invoice_date')->orderByDesc('id');

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('bandwidth_customer_id', $customerId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $invoices = $query->paginate(15)->withQueryString();
        $customers = BandwidthCustomer::where('status', 'active')->orderBy('company_name')->get();

        $stats = [
            'total_sales' => (float) BandwidthSaleInvoice::sum('total_amount'),
            'total_billed' => (float) BandwidthSaleInvoice::sum('total_amount'),
            'total_paid' => (float) BandwidthSaleInvoice::sum('paid_amount'),
            'total_due' => (float) BandwidthSaleInvoice::sum('due_amount'),
            'unpaid_count' => BandwidthSaleInvoice::where('status', '!=', 'paid')->count(),
            'unpaid_invoices_count' => BandwidthSaleInvoice::where('status', '!=', 'paid')->count(),
            'pending_invoices' => BandwidthSaleInvoice::where('status', '!=', 'paid')->count(),
        ];

        return view('admin.bandwidth.sale.invoices.index', compact('invoices', 'customers', 'stats'));
    }

    public function invoiceCreate(): View
    {
        $this->authorizeManage();

        $customers = BandwidthCustomer::where('status', 'active')->orderBy('company_name')->get();
        $suggestedNumber = BandwidthSaleInvoice::generateInvoiceNumber();

        return view('admin.bandwidth.sale.invoices.create', compact('customers', 'suggestedNumber'));
    }

    public function invoiceStore(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        if (! $request->has('bandwidth_customer_id') && $request->has('customer_id')) {
            $request->merge(['bandwidth_customer_id' => $request->input('customer_id')]);
        }
        if (! $request->has('billing_period_start') && $request->filled('billing_period')) {
            $period = $request->input('billing_period');
            $start = Carbon::parse($period.'-01')->toDateString();
            $end = Carbon::parse($start)->endOfMonth()->toDateString();
            $request->merge([
                'billing_period_start' => $start,
                'billing_period_end' => $end,
            ]);
        }
        if ($request->has('additional_charges') && ! $request->has('vat_tax')) {
            $request->merge(['vat_tax' => $request->input('additional_charges')]);
        }

        $validated = $request->validate([
            'bandwidth_customer_id' => ['required', 'exists:bandwidth_customers,id'],
            'billing_period_start' => ['required', 'date'],
            'billing_period_end' => ['required', 'date', 'after_or_equal:billing_period_start'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'service_details' => ['required', 'string', 'max:255'],
            'capacity_mbps' => ['required', 'integer', 'min:1'],
            'rate_per_mbps' => ['required', 'numeric', 'min:0'],
            'vat_tax' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $capacity = (int) $validated['capacity_mbps'];
        $rate = (float) $validated['rate_per_mbps'];
        $subtotal = $capacity * $rate;
        $vat = (float) ($validated['vat_tax'] ?? 0);
        $discount = (float) ($validated['discount'] ?? 0);
        $total = max(0, $subtotal + $vat - $discount);
        $paid = (float) ($validated['paid_amount'] ?? 0);
        $due = max(0, $total - $paid);
        $status = ($paid >= $total) ? 'paid' : (($paid > 0) ? 'partial' : 'unpaid');

        $invoiceNumber = $request->input('invoice_number') ?: BandwidthSaleInvoice::generateInvoiceNumber();

        $financialTxnId = null;
        if ($paid > 0) {
            $category = FinancialCategory::firstOrCreate(
                ['name' => 'Bandwidth Wholesale / Sale', 'type' => 'income'],
                ['description' => 'Revenue from sub-ISP and corporate bandwidth sales', 'is_system' => true]
            );

            $txn = FinancialTransaction::create([
                'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
                'category_id' => $category->id,
                'type' => 'income',
                'amount' => $paid,
                'transaction_date' => $validated['invoice_date'],
                'payment_method' => $validated['payment_method'] ?? 'bank_transfer',
                'reference' => $invoiceNumber,
                'description' => "Bandwidth Sale Invoice {$invoiceNumber} Initial Collection",
                'created_by' => auth()->id(),
            ]);
            $financialTxnId = $txn->id;
        }

        $invoice = BandwidthSaleInvoice::create([
            'invoice_number' => $invoiceNumber,
            'bandwidth_customer_id' => $validated['bandwidth_customer_id'],
            'billing_period_start' => $validated['billing_period_start'],
            'billing_period_end' => $validated['billing_period_end'],
            'invoice_date' => $validated['invoice_date'],
            'due_date' => $validated['due_date'] ?? null,
            'service_details' => $validated['service_details'],
            'capacity_mbps' => $capacity,
            'rate_per_mbps' => $rate,
            'subtotal' => $subtotal,
            'vat_tax' => $vat,
            'discount' => $discount,
            'total_amount' => $total,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'status' => $status,
            'payment_method' => $validated['payment_method'] ?? null,
            'payment_date' => ($paid > 0) ? ($validated['invoice_date']) : null,
            'financial_transaction_id' => $financialTxnId,
            'created_by' => auth()->id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLog::record('bandwidth_sale_invoice_created', "Created bandwidth invoice {$invoice->invoice_number} for ৳{$total}", $invoice);

        return redirect()->route('admin.bandwidth-sale.invoices.index')
            ->with('success', "Sale invoice {$invoice->invoice_number} created successfully.");
    }

    public function invoicePayment(Request $request, BandwidthSaleInvoice $invoice): RedirectResponse
    {
        $this->authorizeManage();

        if (! $request->has('payment_amount') && $request->has('amount')) {
            $request->merge(['payment_amount' => $request->input('amount')]);
        }

        $validated = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:0.01', 'max:'.$invoice->due_amount],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
        ]);

        $paymentAmount = (float) $validated['payment_amount'];
        $newPaid = (float) $invoice->paid_amount + $paymentAmount;
        $newDue = max(0, (float) $invoice->total_amount - $newPaid);
        $newStatus = ($newDue <= 0.001) ? 'paid' : 'partial';

        DB::transaction(function () use ($invoice, $newPaid, $newDue, $newStatus, $validated) {
            $category = FinancialCategory::firstOrCreate(
                ['name' => 'Bandwidth Wholesale / Sale', 'type' => 'income'],
                ['description' => 'Revenue from sub-ISP and corporate bandwidth sales', 'is_system' => true]
            );

            // Synchronize with FinancialTransaction (Income Ledger)
            if ($invoice->financial_transaction_id && ($existingTxn = FinancialTransaction::find($invoice->financial_transaction_id))) {
                $existingTxn->update([
                    'amount' => $newPaid,
                    'transaction_date' => $validated['payment_date'],
                    'payment_method' => $validated['payment_method'],
                    'description' => "Bandwidth Sale Invoice {$invoice->invoice_number} Total Collection",
                ]);
            } else {
                $txn = FinancialTransaction::create([
                    'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
                    'category_id' => $category->id,
                    'type' => 'income',
                    'amount' => $newPaid,
                    'transaction_date' => $validated['payment_date'],
                    'payment_method' => $validated['payment_method'],
                    'reference' => $invoice->invoice_number,
                    'description' => "Bandwidth Sale Invoice {$invoice->invoice_number} Collection",
                    'created_by' => auth()->id(),
                ]);
                $invoice->financial_transaction_id = $txn->id;
            }

            $invoice->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'status' => $newStatus,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'],
                'financial_transaction_id' => $invoice->financial_transaction_id,
            ]);
        });

        AuditLog::record('bandwidth_sale_invoice_paid', "Recorded collection of ৳{$paymentAmount} for invoice {$invoice->invoice_number}", $invoice);

        return redirect()->route('admin.bandwidth-sale.invoices.index')
            ->with('success', 'Payment of ৳'.number_format($paymentAmount, 2)." recorded for invoice {$invoice->invoice_number}.");
    }

    public function invoicePrint(BandwidthSaleInvoice $invoice): View
    {
        $this->authorizeView();

        $invoice->load('customer');

        return view('admin.bandwidth.sale.invoices.print', compact('invoice'));
    }

    public function invoiceDestroy(BandwidthSaleInvoice $invoice): RedirectResponse
    {
        $this->authorizeManage();

        $num = $invoice->invoice_number;

        if ($invoice->financial_transaction_id && ($txn = FinancialTransaction::find($invoice->financial_transaction_id))) {
            $txn->delete();
        }

        $invoice->delete();

        AuditLog::record('bandwidth_sale_invoice_deleted', "Deleted bandwidth sale invoice {$num}", null);

        return redirect()->route('admin.bandwidth-sale.invoices.index')
            ->with('success', "Invoice '{$num}' and linked ledger records deleted.");
    }

    // ==========================================
    // 3. SALE REPORT
    // ==========================================

    public function report(Request $request): View|Response
    {
        $this->authorizeView();

        $query = BandwidthSaleInvoice::with('customer')->orderByDesc('invoice_date');

        $startDate = $request->input('start_date') ?: $request->input('from_date');
        if ($startDate) {
            $query->whereDate('invoice_date', '>=', $startDate);
        }

        $endDate = $request->input('end_date') ?: $request->input('to_date');
        if ($endDate) {
            $query->whereDate('invoice_date', '<=', $endDate);
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('bandwidth_customer_id', $customerId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($request->input('export') === 'csv') {
            $invoices = $query->get();
            $csvData = "Invoice Number,Customer,Capacity (Mbps),Period,Invoice Date,Subtotal,Total Amount,Paid,Due,Status\n";
            foreach ($invoices as $inv) {
                $csvData .= sprintf(
                    '"%s","%s",%d,"%s to %s","%s",%.2f,%.2f,%.2f,%.2f,"%s"'."\n",
                    $inv->invoice_number,
                    $inv->customer?->company_name ?? 'N/A',
                    $inv->capacity_mbps,
                    $inv->billing_period_start?->format('Y-m-d') ?? '',
                    $inv->billing_period_end?->format('Y-m-d') ?? '',
                    $inv->invoice_date?->format('Y-m-d') ?? '',
                    $inv->subtotal,
                    $inv->total_amount,
                    $inv->paid_amount,
                    $inv->due_amount,
                    strtoupper($inv->status)
                );
            }

            return response($csvData, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="bandwidth_sales_report_'.date('Ymd_His').'.csv"',
            ]);
        }

        $invoices = $query->paginate(20)->withQueryString();
        $customers = BandwidthCustomer::orderBy('company_name')->get();

        $aggregates = [
            'total_sales' => (clone $query)->sum('total_amount'),
            'total_amount' => (clone $query)->sum('total_amount'),
            'total_paid' => (clone $query)->sum('paid_amount'),
            'total_due' => (clone $query)->sum('due_amount'),
            'total_capacity' => (clone $query)->sum('capacity_mbps'),
            'count' => (clone $query)->count(),
            'invoice_count' => (clone $query)->count(),
        ];

        return view('admin.bandwidth.sale.report', compact('invoices', 'customers', 'aggregates'));
    }
}
