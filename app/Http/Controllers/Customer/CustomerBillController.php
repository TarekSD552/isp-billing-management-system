<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use Illuminate\Support\Facades\Auth;

class CustomerBillController extends Controller
{
    /**
     * Display customer bills and invoices.
     */
    public function index()
    {
        $customer = Auth::user()->customer;
        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $bills = $customer->bills()
            ->with(['package', 'payments'])
            ->orderByDesc('billing_month')
            ->paginate(12);

        $totalDue = $customer->calculateTotalDue();
        $latestBill = $customer->bills()->orderByDesc('billing_month')->first();

        return view('customer.bills.index', compact('customer', 'bills', 'totalDue', 'latestBill'));
    }

    /**
     * Show detailed bill invoice for customer.
     */
    public function show(Bill $bill)
    {
        $customer = Auth::user()->customer;
        if (! $customer || $bill->customer_id !== $customer->id) {
            abort(403, 'Unauthorized access to invoice. You can only view your own bills.');
        }

        $bill->load(['customer.area', 'package', 'payments.verifier']);

        return view('customer.bills.show', compact('customer', 'bill'));
    }

    /**
     * Printable view of customer invoice.
     */
    public function print(Bill $bill)
    {
        $customer = Auth::user()->customer;
        if (! $customer || $bill->customer_id !== $customer->id) {
            abort(403, 'Unauthorized access to invoice. You can only view your own bills.');
        }

        $bill->load(['customer.area', 'package', 'payments.verifier']);

        return view('admin.bills.invoice', compact('bill'));
    }
}
