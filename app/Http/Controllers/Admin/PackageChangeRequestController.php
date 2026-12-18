<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PackageChangeRequest;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\Notification\NotificationService;
use App\Services\Sms\SmsService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PackageChangeRequestController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService,
        protected SmsService $smsService
    ) {}

    protected function authorizePermission(string $permission = 'packages.manage'): void
    {
        $user = auth()->user();
        if ($user && ($user->isSuperAdmin() || $user->hasPermission($permission))) {
            return;
        }

        abort(403, "Unauthorized. You do not have the [{$permission}] permission to perform this action.");
    }

    /**
     * Display all customer package change requests.
     */
    public function index(Request $request): View
    {
        $this->authorizePermission('packages.manage');

        $status = $request->get('status');

        $query = PackageChangeRequest::with(['customer.user', 'customer.area', 'customer.router', 'currentPackage', 'requestedPackage', 'reviewer'])
            ->orderByDesc('id');

        if ($status && in_array($status, ['pending', 'approved', 'rejected', 'cancelled'])) {
            $query->where('status', $status);
        }

        $requests = $query->paginate(15)->withQueryString();
        $pendingCount = PackageChangeRequest::pending()->count();

        return view('admin.package-requests.index', compact('requests', 'pendingCount', 'status'));
    }

    /**
     * Approve subscriber's package change request.
     */
    public function approve(Request $request, PackageChangeRequest $packageChangeRequest): RedirectResponse
    {
        $this->authorizePermission('packages.manage');

        if ($packageChangeRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be approved.');
        }

        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $admin = Auth::user();
        $customer = $packageChangeRequest->customer;
        $newPackage = $packageChangeRequest->requestedPackage;

        try {
            DB::transaction(function () use ($packageChangeRequest, $customer, $newPackage, $admin, $validated) {
                $oldPackageId = $customer->package_id;

                // 1. Update customer's active plan and monthly billing rate for future cycles
                $customer->package_id = $newPackage->id;
                $customer->monthly_bill = $newPackage->price;
                $customer->save();

                // 2. Update change request record
                $packageChangeRequest->update([
                    'status' => 'approved',
                    'admin_notes' => $validated['admin_notes'] ?? 'Approved by administrative billing department',
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);

                // 3. Audit log
                AuditLog::record(
                    'package_request.approved',
                    $packageChangeRequest,
                    ['previous_package_id' => $oldPackageId],
                    ['new_package_id' => $newPackage->id, 'new_rate' => $newPackage->price]
                );
            });

            // 4. MikroTik RouterOS Profile Synchronization (Failure-Safe)
            $routerSync = ['success' => false, 'status' => 'not_configured', 'message' => 'No router mapped'];
            try {
                $networkService = app(CustomerNetworkService::class);
                $routerSync = $networkService->syncSubscriberPackage($customer, $newPackage, $admin->id);
            } catch (\Throwable $e) {
                Log::warning("Package router sync error: {$e->getMessage()}");
                $routerSync = ['success' => false, 'status' => 'error', 'message' => $e->getMessage()];
            }

            // 5. Notify customer via in-app notification
            if ($customer->user) {
                $this->notificationService->notifyCustomer(
                    $customer->user,
                    'Package Upgrade Approved!',
                    "Your request to change your plan to '{$newPackage->name}' has been approved. New rate: ৳".number_format($newPackage->price, 2).'/mo.',
                    'package',
                    route('customer.packages.index')
                );
            }

            // 6. Send event SMS safely (preserving truthful reporting)
            $this->smsService->sendEvent('package_changed', $customer, [
                'package_name' => $newPackage->name,
                'package_price' => $newPackage->price,
            ]);

            // 7. Compile truthful feedback message
            $feedback = "Package change request #{$packageChangeRequest->id} approved. Customer {$customer->full_name} is now on {$newPackage->name}.";
            if ($routerSync['status'] === 'synced') {
                $feedback .= " MikroTik profile '{$newPackage->mikrotik_profile}' was synchronized.";
            } elseif ($routerSync['status'] === 'not_configured') {
                $feedback .= ' (Router sync skipped: No router mapped).';
            } elseif ($routerSync['status'] === 'not_connected') {
                $feedback .= " (Router sync deferred: {$routerSync['message']}).";
            } elseif ($routerSync['status'] === 'no_profile') {
                $feedback .= ' (No MikroTik profile configured on package).';
            }

            return redirect()->route('admin.package-requests.index')->with('success', $feedback);
        } catch (Exception $e) {
            return back()->with('error', 'Error approving request: '.$e->getMessage());
        }
    }

    /**
     * Reject subscriber's package change request.
     */
    public function reject(Request $request, PackageChangeRequest $packageChangeRequest): RedirectResponse
    {
        $this->authorizePermission('packages.manage');

        if ($packageChangeRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be rejected.');
        }

        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:500'],
        ]);

        $admin = Auth::user();
        $customer = $packageChangeRequest->customer;

        $packageChangeRequest->update([
            'status' => 'rejected',
            'admin_notes' => $validated['admin_notes'],
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        AuditLog::record(
            'package_request.rejected',
            $packageChangeRequest,
            ['status' => 'pending'],
            ['status' => 'rejected', 'reason' => $validated['admin_notes']]
        );

        if ($customer->user) {
            $this->notificationService->notifyCustomer(
                $customer->user,
                'Package Change Request Update',
                "Your package change request was reviewed: {$validated['admin_notes']}",
                'package',
                route('customer.packages.index')
            );
        }

        $this->smsService->sendEvent('package_change_rejected', $customer, [
            'reason' => $validated['admin_notes'],
        ]);

        return redirect()->route('admin.package-requests.index')
            ->with('success', "Package change request #{$packageChangeRequest->id} has been marked as rejected.");
    }
}
