<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\MikroTik\CustomerNetworkService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerDashboardController extends Controller
{
    public function __construct(
        protected CustomerNetworkService $networkService
    ) {}

    /**
     * Display the subscriber self-service dashboard with real database & live metrics.
     */
    public function index(): View
    {
        $user = Auth::user();
        $customer = $user->customer;

        if (! $customer) {
            abort(403, 'No subscriber profile is linked to this account.');
        }

        // Live network telemetry
        $networkStatus = $this->networkService->getCustomerNetworkStatus($customer);

        // Financial & Billing metrics
        $currentDue = $customer->calculateTotalDue();
        $totalPaid = (float) $customer->payments()->where('status', 'approved')->sum('amount');
        $lastPayment = $customer->payments()->orderByDesc('payment_date')->orderByDesc('id')->first();
        $latestBill = $customer->bills()->orderByDesc('billing_month')->first();

        // Remaining Days calculation based on billing due date or package cycle
        $remainingDays = null;
        if ($customer->billing_due_date) {
            $today = Carbon::today();
            $dueDay = (int) $customer->billing_due_date;
            $currentMonthDue = Carbon::createFromDate($today->year, $today->month, min($dueDay, $today->daysInMonth));

            if ($currentMonthDue->isPast()) {
                $currentMonthDue->addMonth();
            }
            $remainingDays = max(0, $today->diffInDays($currentMonthDue, false));
        }

        // Recent records
        $recentPayments = $customer->payments()->with('bill')->orderByDesc('id')->limit(5)->get();
        $recentComplaints = $customer->complaints()->with('category')->orderByDesc('id')->limit(5)->get();
        $recentNotifications = $user->notifications()->limit(5)->get();

        // Active Promotional Banners (Phase 7)
        $banners = Banner::active()->get();

        return view('customer.dashboard', compact(
            'user',
            'customer',
            'networkStatus',
            'currentDue',
            'totalPaid',
            'lastPayment',
            'latestBill',
            'remainingDays',
            'recentPayments',
            'recentComplaints',
            'recentNotifications',
            'banners'
        ));
    }
}
