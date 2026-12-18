<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\Subscription\SubscriptionService;
use Illuminate\View\View;

class PlatformDashboardController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    /**
     * Display the Platform Owner command center dashboard.
     */
    public function index(): View
    {
        $metrics = $this->subscriptionService->getPlatformMetrics();
        $chartsData = $this->subscriptionService->getDashboardChartsData();
        $recentActivities = $this->subscriptionService->getRecentActivities(10);

        $recentTenants = Tenant::withCount('users')
            ->latest()
            ->take(6)
            ->get();

        $recentSubscriptions = Subscription::with(['tenant', 'plan'])
            ->latest()
            ->take(6)
            ->get();

        $planCounts = [
            'enterprise' => Tenant::where('plan', 'enterprise')->count(),
            'pro' => Tenant::where('plan', 'pro')->count(),
            'standard' => Tenant::where('plan', 'standard')->count(),
            'lifetime' => Tenant::where('plan', 'lifetime')->count(),
        ];

        return view('platform.dashboard', compact(
            'metrics',
            'chartsData',
            'recentActivities',
            'recentTenants',
            'recentSubscriptions',
            'planCounts'
        ));
    }
}
