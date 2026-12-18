<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\FinancialCategory;
use App\Models\Package;
use App\Models\User;
use App\Services\Report\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Enforce report access. Financial reports additionally require finance.view.
     */
    protected function authorizeReport(?string $type = null): void
    {
        $user = auth()->user();

        if (! $user || (! $user->isSuperAdmin() && ! $user->hasPermission('reports.view'))) {
            abort(403, 'Unauthorized access to reports.');
        }

        // Financial-sensitive tabs require an extra permission gate
        if (in_array($type, ['finance', 'payments', 'billing']) &&
            ! $user->isSuperAdmin() &&
            ! $user->hasPermission('finance.view')) {
            abort(403, 'Insufficient permissions to access financial reports.');
        }
    }

    /**
     * Display unified reporting dashboard with tabbed categorization.
     */
    public function index(Request $request): View
    {
        $type = $request->query('type', 'customers');
        $this->authorizeReport($type);

        $filters = $request->all();

        $data = match ($type) {
            'billing' => $this->reportService->getBillingReport($filters),
            'payments' => $this->reportService->getPaymentReport($filters),
            'finance' => $this->reportService->getFinanceReport($filters),
            'network' => $this->reportService->getNetworkReport(),
            'packages' => $this->reportService->getPackageReport(),
            'areas' => $this->reportService->getAreaReport(),
            'expiry' => $this->reportService->getExpiryReport($filters),
            'complaints' => $this->reportService->getComplaintReport($filters),
            'installations' => $this->reportService->getInstallationReport($filters),
            'inventory' => $this->reportService->getInventoryReport(),
            'olt' => $this->reportService->getOltReport(),
            default => $this->reportService->getCustomerReport($filters),
        };

        $areas = Area::orderBy('name')->get(['id', 'name']);
        $packages = Package::orderBy('name')->get(['id', 'name']);
        $financialCategories = FinancialCategory::orderBy('name')->get(['id', 'name', 'type']);
        $technicians = User::where('user_type', 'technician')->where('status', 'active')
            ->orderBy('name')->get(['id', 'name']);

        return view('admin.reports.index', compact(
            'type', 'data', 'filters', 'areas', 'packages', 'financialCategories', 'technicians'
        ));
    }

    /**
     * Export selected report type to CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $type = $request->query('type', 'customers');
        $this->authorizeReport($type);

        $filters = $request->all();

        return match ($type) {
            'billing' => $this->reportService->streamBillingCsv($filters),
            'payments' => $this->reportService->streamPaymentsCsv($filters),
            'finance' => $this->reportService->streamFinanceCsv($filters),
            'expiry' => $this->reportService->streamExpiryCsv($filters),
            'complaints' => $this->reportService->streamComplaintsCsv($filters),
            'installations' => $this->reportService->streamInstallationsCsv($filters),
            default => $this->reportService->streamCustomersCsv($filters),
        };
    }

    /**
     * Print-friendly clean view of reports.
     */
    public function print(Request $request): View
    {
        $type = $request->query('type', 'customers');
        $this->authorizeReport($type);

        $filters = $request->all();

        $data = match ($type) {
            'billing' => $this->reportService->getBillingReport($filters),
            'payments' => $this->reportService->getPaymentReport($filters),
            'finance' => $this->reportService->getFinanceReport($filters),
            'network' => $this->reportService->getNetworkReport(),
            'packages' => $this->reportService->getPackageReport(),
            'areas' => $this->reportService->getAreaReport(),
            'expiry' => $this->reportService->getExpiryReport($filters),
            'complaints' => $this->reportService->getComplaintReport($filters),
            'installations' => $this->reportService->getInstallationReport($filters),
            'inventory' => $this->reportService->getInventoryReport(),
            'olt' => $this->reportService->getOltReport(),
            default => $this->reportService->getCustomerReport($filters),
        };

        return view('admin.reports.print', compact('type', 'data', 'filters'));
    }
}
