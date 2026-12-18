<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerRechargeController extends Controller
{
    /**
     * Display the subscriber's own recharge and validity history (Read-Only).
     * Strictly protected against IDOR: always scoped to authenticated subscriber.
     */
    public function index(): View
    {
        $user = Auth::user();
        $customer = $user->customer;

        if (! $customer) {
            abort(403, 'No subscriber profile is linked to this account.');
        }

        $recharges = $customer->recharges()
            ->with(['package', 'payment'])
            ->paginate(15);

        $lastRecharge = $customer->recharges()->first();
        $currentDue = $customer->calculateTotalDue();

        return view('customer.recharges.index', compact(
            'customer',
            'recharges',
            'lastRecharge',
            'currentDue'
        ));
    }
}
