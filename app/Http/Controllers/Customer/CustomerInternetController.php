<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\MikroTik\CustomerNetworkService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerInternetController extends Controller
{
    public function __construct(
        protected CustomerNetworkService $networkService
    ) {}

    /**
     * Show subscriber's dedicated internet connection status page.
     */
    public function status(): View
    {
        $customer = Auth::user()->customer;
        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $customer->load(['package', 'area', 'router', 'olt', 'onu']);

        // Query real-time network state via network service
        $network = $this->networkService->getCustomerNetworkStatus($customer);

        return view('customer.internet.status', compact('customer', 'network'));
    }
}
