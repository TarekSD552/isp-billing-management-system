<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\PackageChangeRequest;
use App\Services\Notification\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerPackageController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Display current subscribed package, available upgrade plans, and request history.
     */
    public function index(): View
    {
        $customer = Auth::user()->customer;
        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $customer->load('package');
        $availablePackages = Package::where('is_active', true)
            ->where('id', '!=', $customer->package_id)
            ->orderBy('price')
            ->get();

        $requests = $customer->packageChangeRequests()
            ->with(['currentPackage', 'requestedPackage'])
            ->orderByDesc('id')
            ->paginate(10);

        $pendingRequest = $customer->packageChangeRequests()->pending()->first();

        return view('customer.packages.index', compact('customer', 'availablePackages', 'requests', 'pendingRequest'));
    }

    /**
     * Submit a new package change / upgrade request.
     */
    public function requestChange(Request $request): RedirectResponse
    {
        $customer = Auth::user()->customer;
        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        // Prevent duplicate pending requests
        if ($customer->packageChangeRequests()->pending()->exists()) {
            return back()->with('error', 'You already have an active pending package change request. Please wait for billing review.');
        }

        $validated = $request->validate([
            'requested_package_id' => ['required', Rule::exists('packages', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['requested_package_id'] == $customer->package_id) {
            return back()->with('error', 'You are already subscribed to this package.');
        }

        $changeRequest = PackageChangeRequest::create([
            'customer_id' => $customer->id,
            'current_package_id' => $customer->package_id,
            'requested_package_id' => $validated['requested_package_id'],
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        $requestedPackage = Package::find($validated['requested_package_id']);

        // Notify staff with packages.manage permission
        $this->notificationService->notifyStaffWithPermission(
            'packages.manage',
            'Package Change Request',
            "Subscriber {$customer->full_name} ({$customer->customer_code}) requested upgrade to {$requestedPackage->name}.",
            'package',
            route('admin.package-requests.index')
        );

        AuditLog::record(
            'package_request.created',
            "Subscriber {$customer->customer_code} submitted package change request to {$requestedPackage->name}",
            $changeRequest
        );

        return redirect()->route('customer.packages.index')
            ->with('success', "Your request to change package to {$requestedPackage->name} has been submitted for billing review.");
    }

    /**
     * Cancel an existing pending package request.
     */
    public function cancel(PackageChangeRequest $packageChangeRequest): RedirectResponse
    {
        $customer = Auth::user()->customer;
        if (! $customer || $packageChangeRequest->customer_id !== $customer->id) {
            abort(403, 'Unauthorized access to package request.');
        }

        if ($packageChangeRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be cancelled.');
        }

        $packageChangeRequest->update([
            'status' => 'cancelled',
        ]);

        AuditLog::record(
            'package_request.cancelled',
            "Subscriber {$customer->customer_code} cancelled package request #{$packageChangeRequest->id}",
            $packageChangeRequest
        );

        return redirect()->route('customer.packages.index')
            ->with('success', 'Your package change request was successfully cancelled.');
    }
}
