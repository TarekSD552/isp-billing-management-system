<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\MikroTik\CustomerNetworkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function __construct(
        protected CustomerNetworkService $networkService
    ) {}

    /**
     * Show subscriber account profile and security management view.
     */
    public function index(): View
    {
        $user = Auth::user();
        $customer = $user->customer;

        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $customer->load(['package', 'area', 'router']);

        $networkStatus = $this->networkService->getCustomerNetworkStatus($customer);

        return view('customer.profile.index', compact('user', 'customer', 'networkStatus'));
    }

    /**
     * Update permitted profile fields.
     * Restricts modification of administrative/billing fields.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $customer = $user->customer;

        if (! $customer) {
            abort(403, 'Subscriber profile not associated with this account.');
        }

        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:100', 'unique:users,email,'.$user->id],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'billing_address' => ['nullable', 'string', 'max:500'],
        ]);

        $oldUser = ['email' => $user->email];
        $oldCustomer = [
            'alt_phone' => $customer->alt_phone,
            'billing_address' => $customer->billing_address,
        ];

        // Update user email if changed
        if (! empty($validated['email']) && $validated['email'] !== $user->email) {
            $user->email = $validated['email'];
            $user->save();
        }

        // Update customer profile permitted fields only
        $customer->update([
            'alt_phone' => $validated['alt_phone'] ?? $customer->alt_phone,
            'billing_address' => $validated['billing_address'] ?? $customer->billing_address,
        ]);

        AuditLog::record(
            'customer_profile_updated',
            "Subscriber {$customer->customer_code} updated their contact profile details",
            $customer,
            ['old' => array_merge($oldUser, $oldCustomer)]
        );

        return redirect()->route('customer.profile.index')
            ->with('success', __('portal.profile_updated_success'));
    }

    /**
     * Change account login password with current-password verification.
     */
    public function changePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'The provided current password does not match our records.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        AuditLog::record(
            'customer_password_changed',
            "Subscriber {$user->name} changed their portal password",
            $user
        );

        return redirect()->route('customer.profile.index')
            ->with('success', __('portal.password_updated_success'));
    }
}
