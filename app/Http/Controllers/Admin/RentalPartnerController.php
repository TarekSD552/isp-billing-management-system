<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RentalBill;
use App\Models\RentalPartner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RentalPartnerController extends Controller
{
    protected function authorizeRental(): void
    {
        if (! auth()->user()->hasPermission('olt.manage') && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized. Rental Partners management requires olt.manage permission.');
        }
    }

    public function index(Request $request): View
    {
        $this->authorizeRental();

        $query = RentalPartner::with('bills')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $partners = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => RentalPartner::count(),
            'active' => RentalPartner::where('status', 'active')->count(),
            'monthly_revenue' => RentalPartner::where('status', 'active')->sum('monthly_charge'),
            'total_due' => RentalBill::whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->sum('due_amount'),
        ];

        return view('admin.rentals.partners.index', compact('partners', 'stats'));
    }

    public function create(): View
    {
        $this->authorizeRental();

        return view('admin.rentals.partners.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRental();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'service_type' => ['required', 'string', 'in:fiber_core,olt_port,bandwidth_sharing,rack_space'],
            'cores_or_ports' => ['required', 'integer', 'min:1'],
            'monthly_charge' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', 'string', 'in:monthly,quarterly,yearly'],
            'status' => ['required', 'string', 'in:active,inactive,suspended'],
            'agreement_start' => ['nullable', 'date'],
            'agreement_end' => ['nullable', 'date', 'after_or_equal:agreement_start'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['created_by'] = auth()->id();

        $partner = RentalPartner::create($validated);

        AuditLog::record(
            'rental_partner_created',
            "Registered new rental partner: {$partner->name} ({$partner->service_type})",
            $partner,
            $validated
        );

        return redirect()->route('admin.rentals.partners.index')->with('success', "Rental Partner {$partner->name} registered successfully.");
    }

    public function edit(RentalPartner $partner): View
    {
        $this->authorizeRental();

        return view('admin.rentals.partners.edit', compact('partner'));
    }

    public function update(Request $request, RentalPartner $partner): RedirectResponse
    {
        $this->authorizeRental();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'service_type' => ['required', 'string', 'in:fiber_core,olt_port,bandwidth_sharing,rack_space'],
            'cores_or_ports' => ['required', 'integer', 'min:1'],
            'monthly_charge' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', 'string', 'in:monthly,quarterly,yearly'],
            'status' => ['required', 'string', 'in:active,inactive,suspended'],
            'agreement_start' => ['nullable', 'date'],
            'agreement_end' => ['nullable', 'date', 'after_or_equal:agreement_start'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $partner->update($validated);

        AuditLog::record(
            'rental_partner_updated',
            "Updated rental partner details: {$partner->name}",
            $partner,
            $validated
        );

        return redirect()->route('admin.rentals.partners.index')->with('success', "Rental Partner {$partner->name} updated successfully.");
    }

    public function destroy(RentalPartner $partner): RedirectResponse
    {
        $this->authorizeRental();

        $name = $partner->name;
        $partner->delete();

        AuditLog::record(
            'rental_partner_deleted',
            "Deleted rental partner: {$name}",
            null
        );

        return redirect()->route('admin.rentals.partners.index')->with('success', "Rental Partner {$name} removed successfully.");
    }
}
