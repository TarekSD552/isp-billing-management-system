<?php

namespace App\Http\Controllers\Admin\Bandwidth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BandwidthProvider;
use App\Models\BandwidthPurchaseBill;
use App\Models\BandwidthPurchaseService;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Pop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BandwidthBuyController extends Controller
{
    protected function authorizeView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('finance.view') || $user->hasPermission('network.view'))) {
            return;
        }

        abort(403, 'Unauthorized access to Bandwidth Procurement module.');
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('finance.manage') || $user->hasPermission('network.manage'))) {
            return;
        }

        abort(403, 'Unauthorized. Action requires finance or network management permission.');
    }

    // ==========================================
    // 1. PROVIDERS
    // ==========================================

    public function providerIndex(Request $request): View
    {
        $this->authorizeView();

        $query = BandwidthProvider::withCount(['services', 'bills'])->orderBy('name');

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('provider_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('upstream_type', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $providers = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => BandwidthProvider::count(),
            'total_providers' => BandwidthProvider::count(),
            'active' => BandwidthProvider::where('status', 'active')->count(),
            'active_providers' => BandwidthProvider::where('status', 'active')->count(),
            'total_services' => BandwidthPurchaseService::count(),
            'total_capacity' => BandwidthPurchaseService::where('status', 'active')->sum('capacity_mbps'),
            'total_capacity_mbps' => BandwidthPurchaseService::where('status', 'active')->sum('capacity_mbps'),
        ];

        return view('admin.bandwidth.buy.providers.index', compact('providers', 'stats'));
    }

    public function providerStore(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'provider_code' => ['required', 'string', 'max:50', 'unique:bandwidth_providers,provider_code'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'upstream_type' => ['required', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $provider = BandwidthProvider::create($validated);

        AuditLog::record('bandwidth_provider_created', "Added upstream bandwidth provider {$provider->name} ({$provider->provider_code})", $provider, $validated);

        return redirect()->route('admin.bandwidth-buy.providers.index')
            ->with('success', "Upstream provider '{$provider->name}' registered successfully.");
    }

    public function providerUpdate(Request $request, BandwidthProvider $provider): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'provider_code' => ['required', 'string', 'max:50', 'unique:bandwidth_providers,provider_code,'.$provider->id],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'upstream_type' => ['required', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $provider->update($validated);

        AuditLog::record('bandwidth_provider_updated', "Updated upstream provider {$provider->name}", $provider, $validated);

        return redirect()->route('admin.bandwidth-buy.providers.index')
            ->with('success', "Provider '{$provider->name}' updated successfully.");
    }

    public function providerDestroy(BandwidthProvider $provider): RedirectResponse
    {
        $this->authorizeManage();

        $name = $provider->name;
        $provider->delete();

        AuditLog::record('bandwidth_provider_deleted', "Deleted upstream provider {$name}", null);

        return redirect()->route('admin.bandwidth-buy.providers.index')
            ->with('success', "Provider '{$name}' deleted.");
    }

    // ==========================================
    // 2. SERVICES
    // ==========================================

    public function serviceIndex(Request $request): View
    {
        $this->authorizeView();

        $query = BandwidthPurchaseService::with(['provider', 'pop'])->orderBy('service_name');

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('service_name', 'like', "%{$search}%")
                    ->orWhereHas('provider', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($providerId = $request->input('provider_id')) {
            $query->where('bandwidth_provider_id', $providerId);
        }

        $services = $query->paginate(15)->withQueryString();
        $providers = BandwidthProvider::where('status', 'active')->orderBy('name')->get();
        $pops = Pop::orderBy('name')->get();

        return view('admin.bandwidth.buy.services.index', compact('services', 'providers', 'pops'));
    }

    public function serviceStore(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        if (! $request->has('bandwidth_provider_id') && $request->has('provider_id')) {
            $request->merge(['bandwidth_provider_id' => $request->input('provider_id')]);
        }
        if (! $request->has('delivery_pop_id') && $request->has('pop_id')) {
            $request->merge(['delivery_pop_id' => $request->input('pop_id')]);
        }

        $validated = $request->validate([
            'bandwidth_provider_id' => ['required', 'exists:bandwidth_providers,id'],
            'service_name' => ['required', 'string', 'max:150'],
            'circuit_id' => ['nullable', 'string', 'max:100'],
            'capacity_mbps' => ['required', 'integer', 'min:1'],
            'monthly_cost' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', 'string', 'in:monthly,quarterly,yearly'],
            'delivery_pop_id' => ['nullable', 'exists:pops,id'],
            'allocation_type' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:active,inactive,suspended'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service = BandwidthPurchaseService::create($validated);

        AuditLog::record('bandwidth_service_created', "Created upstream service {$service->service_name} ({$service->capacity_mbps} Mbps)", $service, $validated);

        return redirect()->route('admin.bandwidth-buy.services.index')
            ->with('success', "Upstream service '{$service->service_name}' added successfully.");
    }

    public function serviceUpdate(Request $request, BandwidthPurchaseService $service): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'bandwidth_provider_id' => ['required', 'exists:bandwidth_providers,id'],
            'service_name' => ['required', 'string', 'max:150'],
            'capacity_mbps' => ['required', 'integer', 'min:1'],
            'monthly_cost' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', 'string', 'in:monthly,quarterly,yearly'],
            'delivery_pop_id' => ['nullable', 'exists:pops,id'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->update($validated);

        AuditLog::record('bandwidth_service_updated', "Updated upstream service {$service->service_name}", $service, $validated);

        return redirect()->route('admin.bandwidth-buy.services.index')
            ->with('success', "Service '{$service->service_name}' updated successfully.");
    }

    public function serviceDestroy(BandwidthPurchaseService $service): RedirectResponse
    {
        $this->authorizeManage();

        $name = $service->service_name;
        $service->delete();

        AuditLog::record('bandwidth_service_deleted', "Deleted upstream service {$name}", null);

        return redirect()->route('admin.bandwidth-buy.services.index')
            ->with('success', "Service '{$name}' deleted.");
    }

    // ==========================================
    // 3. PURCHASE BILLS
    // ==========================================

    public function billIndex(Request $request): View
    {
        $this->authorizeView();

        $query = BandwidthPurchaseBill::with(['provider', 'service'])->orderByDesc('bill_date')->orderByDesc('id');

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('provider', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($providerId = $request->input('provider_id')) {
            $query->where('bandwidth_provider_id', $providerId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($month = $request->input('billing_month')) {
            $query->where('billing_month', $month);
        }

        $bills = $query->paginate(15)->withQueryString();

        $providers = BandwidthProvider::orderBy('name')->get();
        $services = BandwidthPurchaseService::where('status', 'active')->orderBy('service_name')->get();

        $stats = [
            'total_billed' => BandwidthPurchaseBill::sum('amount'),
            'total_paid' => BandwidthPurchaseBill::sum('paid_amount'),
            'total_due' => BandwidthPurchaseBill::sum('due_amount'),
            'pending_bills' => BandwidthPurchaseBill::where('status', '!=', 'paid')->count(),
            'unpaid_bills_count' => BandwidthPurchaseBill::where('status', '!=', 'paid')->count(),
        ];

        return view('admin.bandwidth.buy.bills.index', compact('bills', 'providers', 'services', 'stats'));
    }

    public function billStore(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        if (! $request->has('bandwidth_provider_id') && $request->has('provider_id')) {
            $request->merge(['bandwidth_provider_id' => $request->input('provider_id')]);
        }
        if (! $request->has('bandwidth_purchase_service_id') && $request->has('service_id')) {
            $request->merge(['bandwidth_purchase_service_id' => $request->input('service_id')]);
        }
        if (! $request->has('billing_month') && $request->has('billing_period')) {
            $request->merge(['billing_month' => $request->input('billing_period')]);
        }

        $validated = $request->validate([
            'bandwidth_provider_id' => ['required', 'exists:bandwidth_providers,id'],
            'bandwidth_purchase_service_id' => ['nullable', 'exists:bandwidth_purchase_services,id'],
            'billing_month' => ['required', 'string', 'max:20'],
            'bill_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $amount = (float) $validated['amount'];
        $paid = (float) ($validated['paid_amount'] ?? 0);
        $due = max(0, $amount - $paid);
        $status = ($paid >= $amount) ? 'paid' : (($paid > 0) ? 'partial' : 'unpaid');

        $billNumber = $request->input('bill_number') ?: BandwidthPurchaseBill::generateBillNumber();

        $financialTxnId = null;
        if ($paid > 0) {
            $category = FinancialCategory::firstOrCreate(
                ['name' => 'Bandwidth & Upstream Cost', 'type' => 'expense'],
                ['description' => 'Upstream procurement bills and transmission bandwidth', 'is_system' => true]
            );

            $txn = FinancialTransaction::create([
                'transaction_number' => FinancialTransaction::generateTransactionNumber('expense'),
                'category_id' => $category->id,
                'type' => 'expense',
                'amount' => $paid,
                'transaction_date' => $validated['bill_date'],
                'payment_method' => $validated['payment_method'] ?? 'bank_transfer',
                'reference' => $billNumber,
                'description' => "Upstream Bandwidth Bill {$billNumber} Payment",
                'created_by' => auth()->id(),
            ]);
            $financialTxnId = $txn->id;
        }

        $bill = BandwidthPurchaseBill::create([
            'bill_number' => $billNumber,
            'bandwidth_provider_id' => $validated['bandwidth_provider_id'],
            'bandwidth_purchase_service_id' => $validated['bandwidth_purchase_service_id'] ?? null,
            'billing_month' => $validated['billing_month'],
            'bill_date' => $validated['bill_date'],
            'due_date' => $validated['due_date'] ?? null,
            'amount' => $amount,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'status' => $status,
            'payment_method' => $validated['payment_method'] ?? null,
            'payment_date' => ($paid > 0) ? ($validated['bill_date']) : null,
            'reference_no' => $validated['reference_no'] ?? null,
            'financial_transaction_id' => $financialTxnId,
            'created_by' => auth()->id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLog::record('bandwidth_bill_created', "Generated upstream purchase bill {$bill->bill_number} for ৳{$amount}", $bill);

        return redirect()->route('admin.bandwidth-buy.bills.index')
            ->with('success', "Procurement bill {$bill->bill_number} created successfully.");
    }

    public function billPayment(Request $request, BandwidthPurchaseBill $bill): RedirectResponse
    {
        $this->authorizeManage();

        if (! $request->has('payment_amount') && $request->has('amount')) {
            $request->merge(['payment_amount' => $request->input('amount')]);
        }

        $validated = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:0.01', 'max:'.$bill->due_amount],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
        ]);

        $paymentAmount = (float) $validated['payment_amount'];
        $newPaid = (float) $bill->paid_amount + $paymentAmount;
        $newDue = max(0, (float) $bill->amount - $newPaid);
        $newStatus = ($newDue <= 0.001) ? 'paid' : 'partial';

        DB::transaction(function () use ($bill, $newPaid, $newDue, $newStatus, $validated) {
            $category = FinancialCategory::firstOrCreate(
                ['name' => 'Bandwidth & Upstream Cost', 'type' => 'expense'],
                ['description' => 'Upstream procurement bills and transmission bandwidth', 'is_system' => true]
            );

            // Synchronize with FinancialTransaction (Expense Ledger)
            if ($bill->financial_transaction_id && ($existingTxn = FinancialTransaction::find($bill->financial_transaction_id))) {
                $existingTxn->update([
                    'amount' => $newPaid,
                    'transaction_date' => $validated['payment_date'],
                    'payment_method' => $validated['payment_method'],
                    'description' => "Upstream Bandwidth Bill {$bill->bill_number} Total Payment",
                ]);
            } else {
                $txn = FinancialTransaction::create([
                    'transaction_number' => FinancialTransaction::generateTransactionNumber('expense'),
                    'category_id' => $category->id,
                    'type' => 'expense',
                    'amount' => $newPaid,
                    'transaction_date' => $validated['payment_date'],
                    'payment_method' => $validated['payment_method'],
                    'reference' => $bill->bill_number,
                    'description' => "Upstream Bandwidth Bill {$bill->bill_number} Payment",
                    'created_by' => auth()->id(),
                ]);
                $bill->financial_transaction_id = $txn->id;
            }

            $bill->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'status' => $newStatus,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'],
                'reference_no' => $validated['reference_no'] ?? $bill->reference_no,
                'financial_transaction_id' => $bill->financial_transaction_id,
            ]);
        });

        AuditLog::record('bandwidth_bill_paid', "Recorded payment of ৳{$paymentAmount} for bill {$bill->bill_number}", $bill);

        return redirect()->route('admin.bandwidth-buy.bills.index')
            ->with('success', 'Payment of ৳'.number_format($paymentAmount, 2)." recorded for bill {$bill->bill_number}.");
    }

    public function billDestroy(BandwidthPurchaseBill $bill): RedirectResponse
    {
        $this->authorizeManage();

        $num = $bill->bill_number;

        if ($bill->financial_transaction_id && ($txn = FinancialTransaction::find($bill->financial_transaction_id))) {
            $txn->delete();
        }

        $bill->delete();

        AuditLog::record('bandwidth_bill_deleted', "Deleted upstream purchase bill {$num}", null);

        return redirect()->route('admin.bandwidth-buy.bills.index')
            ->with('success', "Bill '{$num}' and linked ledger records deleted.");
    }

    // ==========================================
    // 4. PURCHASE REPORT
    // ==========================================

    public function report(Request $request): View|Response
    {
        $this->authorizeView();

        $query = BandwidthPurchaseBill::with(['provider', 'service'])->orderByDesc('bill_date');

        $startDate = $request->input('start_date') ?: $request->input('from_date');
        if ($startDate) {
            $query->whereDate('bill_date', '>=', $startDate);
        }

        $endDate = $request->input('end_date') ?: $request->input('to_date');
        if ($endDate) {
            $query->whereDate('bill_date', '<=', $endDate);
        }

        if ($providerId = $request->input('provider_id')) {
            $query->where('bandwidth_provider_id', $providerId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($request->input('export') === 'csv') {
            $bills = $query->get();
            $csvData = "Bill Number,Provider,Service,Billing Month,Bill Date,Amount,Paid,Due,Status,Reference\n";
            foreach ($bills as $b) {
                $csvData .= sprintf(
                    '"%s","%s","%s","%s","%s",%.2f,%.2f,%.2f,"%s","%s"'."\n",
                    $b->bill_number,
                    $b->provider?->name ?? 'N/A',
                    $b->service?->service_name ?? 'Custom',
                    $b->billing_month,
                    $b->bill_date?->format('Y-m-d') ?? '',
                    $b->amount,
                    $b->paid_amount,
                    $b->due_amount,
                    strtoupper($b->status),
                    $b->reference_no ?? ''
                );
            }

            return response($csvData, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="bandwidth_procurement_report_'.date('Ymd_His').'.csv"',
            ]);
        }

        $bills = $query->paginate(20)->withQueryString();
        $providers = BandwidthProvider::orderBy('name')->get();

        $aggregates = [
            'total_amount' => (clone $query)->sum('amount'),
            'total_paid' => (clone $query)->sum('paid_amount'),
            'total_due' => (clone $query)->sum('due_amount'),
            'bill_count' => (clone $query)->count(),
        ];

        return view('admin.bandwidth.buy.report', compact('bills', 'providers', 'aggregates'));
    }
}
