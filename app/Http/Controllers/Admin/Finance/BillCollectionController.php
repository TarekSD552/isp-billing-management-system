<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillCollectionController extends Controller
{
    /**
     * Authorize collection viewing.
     */
    protected function authorizeBillingView(): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission('billing.view') || $user->hasPermission('finance.view'))) {
            return;
        }

        abort(403, 'Unauthorized access to bill collections.');
    }

    /**
     * Display unified bill collection directory.
     */
    public function index(Request $request): View
    {
        $this->authorizeBillingView();

        $query = Payment::with(['customer.package', 'bill', 'verifier', 'creator'])
            ->where('status', 'approved')
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        // Filters
        if ($request->filled('channel')) {
            $query->where('payment_method', $request->channel);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('payment_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('payment_date', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhere('sender_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('bill', function ($bq) use ($search) {
                        $bq->where('bill_number', 'like', "%{$search}%");
                    });
            });
        }

        $totalCollectedFiltered = (float) (clone $query)->sum('amount');
        $collections = $query->paginate(20)->withQueryString();

        // Real Summary Metrics
        $todayCollection = (float) Payment::where('status', 'approved')
            ->whereDate('payment_date', today())
            ->sum('amount');

        $thisMonthCollection = (float) Payment::where('status', 'approved')
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('amount');

        $totalApprovedPaymentsCount = Payment::where('status', 'approved')->count();

        return view('admin.finance.collections', compact(
            'collections',
            'todayCollection',
            'thisMonthCollection',
            'totalApprovedPaymentsCount',
            'totalCollectedFiltered'
        ));
    }

    /**
     * Export bill collections to CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorizeBillingView();

        $query = Payment::with(['customer.package', 'bill', 'verifier'])
            ->where('status', 'approved')
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        if ($request->filled('channel')) {
            $query->where('payment_method', $request->channel);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('payment_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('payment_date', '<=', $request->end_date);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhere('sender_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $filename = 'bill_collections_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Collection / Receipt #',
                'Customer Code',
                'Customer Name',
                'Mobile Phone',
                'Invoice / Bill #',
                'Billing Month',
                'Collected Amount (৳)',
                'Payment Channel',
                'Transaction ID',
                'Collection Date',
                'Verified By',
                'Verification Status',
            ]);

            $query->chunk(200, function ($payments) use ($handle) {
                foreach ($payments as $payment) {
                    fputcsv($handle, [
                        $payment->payment_number,
                        $payment->customer?->customer_code ?? 'N/A',
                        $payment->customer?->full_name ?? 'N/A',
                        $payment->customer?->phone ?? 'N/A',
                        $payment->bill?->bill_number ?? 'General Advance/Credit',
                        $payment->billing_month ?: ($payment->bill?->billing_month ?? '—'),
                        number_format($payment->amount, 2, '.', ''),
                        strtoupper($payment->payment_method),
                        $payment->transaction_id ?: '—',
                        $payment->payment_date ? $payment->payment_date->format('Y-m-d') : '—',
                        $payment->verifier?->name ?? 'System',
                        strtoupper($payment->status),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
