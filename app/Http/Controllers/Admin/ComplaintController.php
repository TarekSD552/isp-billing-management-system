<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReply;
use App\Models\Customer;
use App\Models\User;
use App\Services\Support\ComplaintService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function __construct(
        protected ComplaintService $complaintService
    ) {}

    /**
     * Authorize viewing tickets (admins, support, technicians, staff with tickets.manage).
     */
    protected function authorizeComplaintView(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if (
            $user->isSuperAdmin()
            || $user->hasPermission('tickets.manage')
            || $user->isTechnician()
        ) {
            return;
        }

        abort(403, 'Unauthorized. Access requires tickets.manage permission.');
    }

    /**
     * Authorize administrative ticket management (create, edit, destroy).
     */
    protected function authorizeComplaintManage(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        // Technicians can only view and reply to assigned tickets, not administratively configure or delete
        if ($user->isTechnician() && ! $user->isSuperAdmin() && ! $user->hasRole(['admin', 'administrator'])) {
            abort(403, 'Unauthorized. Technicians cannot create, configure, or delete support tickets.');
        }

        if (
            $user->isSuperAdmin()
            || $user->hasPermission('tickets.manage')
        ) {
            return;
        }

        abort(403, 'Unauthorized. Trouble ticket management requires tickets.manage permission.');
    }

    /**
     * Retrieve active assignable technicians scoped to the current tenant.
     */
    protected function getActiveTechnicians()
    {
        $query = User::where('status', 'active')
            ->where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->where('slug', 'technician');
                })->orWhereHas('technicianProfile', function ($tq) {
                    $tq->where('status', '!=', 'inactive');
                });
            });

        $currentUser = auth()->user();
        if ($currentUser && $currentUser->tenant_id) {
            $query->where('tenant_id', $currentUser->tenant_id);
        }

        return $query->orderBy('name')->get();
    }

    /**
     * Display a listing of trouble tickets with status and priority filters.
     */
    public function index(Request $request): View
    {
        $this->authorizeComplaintView();

        $query = Complaint::with(['customer', 'category', 'technician']);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('technician_id')) {
            $query->where('technician_id', $request->technician_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('customer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        // If logged in as technician, show only their assigned tickets unless admin/superAdmin
        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            $query->where('technician_id', auth()->id());
        }

        $tickets = $query->latest('id')->paginate(15)->withQueryString();

        $categories = ComplaintCategory::where('is_active', true)->orderBy('name')->get();
        $technicians = $this->getActiveTechnicians();
        $totalDatabaseTickets = Complaint::count();

        $baseCountQuery = Complaint::query();
        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && auth()->user()->user_type !== 'admin') {
            $baseCountQuery->where('technician_id', auth()->id());
        }

        $counts = [
            'all' => (clone $baseCountQuery)->count(),
            'pending' => (clone $baseCountQuery)->where('status', 'pending')->count(),
            'processing' => (clone $baseCountQuery)->where('status', 'processing')->count(),
            'assigned' => (clone $baseCountQuery)->where('status', 'assigned')->count(),
            'in_progress' => (clone $baseCountQuery)->where('status', 'in_progress')->count(),
            'resolved' => (clone $baseCountQuery)->where('status', 'resolved')->count(),
            'closed' => (clone $baseCountQuery)->where('status', 'closed')->count(),
        ];

        return view('admin.tickets.index', compact('tickets', 'categories', 'technicians', 'counts', 'totalDatabaseTickets'));
    }

    /**
     * Show form for creating a ticket on behalf of a customer.
     */
    public function create(Request $request): View
    {
        $this->authorizeComplaintManage();

        $customers = Customer::orderBy('full_name')->get();
        $categories = ComplaintCategory::where('is_active', true)->orderBy('name')->get();
        $technicians = $this->getActiveTechnicians();

        $selectedCustomer = $request->filled('customer_id') ? Customer::find($request->customer_id) : null;

        return view('admin.tickets.create', compact('customers', 'categories', 'technicians', 'selectedCustomer'));
    }

    /**
     * Store a newly created trouble ticket.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeComplaintManage();

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'category_id' => 'required|exists:complaint_categories,id',
            'technician_id' => 'nullable|exists:users,id',
            'subject' => 'required|string|max:255',
            'priority' => 'required|string|in:low,medium,high,urgent',
            'description' => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf,txt|max:5120',
        ]);

        $ticket = $this->complaintService->createComplaint($validated, null, auth()->user());

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} created successfully.");
    }

    /**
     * Display trouble ticket details and message thread.
     */
    public function show(Complaint $ticket): View
    {
        $this->authorizeComplaintView();

        // Enforce technician access: technician can only view if assigned to them or if admin
        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            if ($ticket->technician_id !== auth()->id()) {
                abort(403, 'Unauthorized. This ticket is not assigned to you.');
            }
        }

        $ticket->load(['customer.package', 'customer.area', 'customer.router', 'category', 'technician', 'assigner', 'replies.user']);

        $technicians = $this->getActiveTechnicians();
        $categories = ComplaintCategory::where('is_active', true)->orderBy('name')->get();

        return view('admin.tickets.show', compact('ticket', 'technicians', 'categories'));
    }

    /**
     * Show form for editing ticket parameters.
     */
    public function edit(Complaint $ticket): View
    {
        $this->authorizeComplaintManage();

        $categories = ComplaintCategory::where('is_active', true)->orderBy('name')->get();

        return view('admin.tickets.edit', compact('ticket', 'categories'));
    }

    /**
     * Update ticket parameters.
     */
    public function update(Request $request, Complaint $ticket): RedirectResponse
    {
        $this->authorizeComplaintManage();

        $validated = $request->validate([
            'category_id' => 'required|exists:complaint_categories,id',
            'priority' => 'required|string|in:low,medium,high,urgent',
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        $ticket->update($validated);

        AuditLog::record(
            'complaint.updated',
            "Updated trouble ticket {$ticket->ticket_number} parameters",
            $ticket
        );

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} updated successfully.");
    }

    /**
     * Post a reply or internal note to the ticket.
     */
    public function reply(Request $request, Complaint $ticket): RedirectResponse
    {
        $this->authorizeComplaintView();

        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            if ($ticket->technician_id !== auth()->id()) {
                abort(403, 'Unauthorized. You can only reply to tickets assigned to you.');
            }
        }

        $request->validate([
            'message' => 'required|string',
            'is_internal' => 'nullable|boolean',
            'attachment' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf,txt|max:5120',
        ]);

        try {
            $this->complaintService->addReply(
                $ticket,
                auth()->user(),
                $request->message,
                $request->has('is_internal'),
                $request->file('attachment')
            );

            return back()->with('success', 'Reply posted successfully.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Assign field technician to the trouble ticket.
     */
    public function assignTechnician(Request $request, Complaint $ticket): RedirectResponse
    {
        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            abort(403, 'Unauthorized. Technicians cannot assign tickets.');
        }

        $this->authorizeComplaintView();

        $request->validate([
            'technician_id' => 'required|exists:users,id',
        ]);

        $technician = User::findOrFail($request->technician_id);
        if ($technician->status !== 'active') {
            return back()->with('error', 'Cannot assign an inactive or deactivated technician.');
        }

        if ($ticket->tenant_id && $technician->tenant_id && $ticket->tenant_id !== $technician->tenant_id) {
            abort(403, 'Unauthorized. Cross-tenant technician assignment is prohibited.');
        }

        try {
            $this->complaintService->assignTechnician($ticket, $technician, auth()->user());

            return back()->with('success', "Ticket assigned to {$technician->name}.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update trouble ticket lifecycle status.
     */
    public function updateStatus(Request $request, Complaint $ticket): RedirectResponse
    {
        $this->authorizeComplaintView();

        if (auth()->user()->isTechnician() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->hasRole(['admin', 'administrator'])) {
            if ($ticket->technician_id !== auth()->id()) {
                abort(403, 'Unauthorized. You can only update tickets assigned to you.');
            }
        }

        $request->validate([
            'status' => 'required|string|in:pending,processing,assigned,in_progress,resolved,closed,reopened',
            'resolution_notes' => 'nullable|string',
        ]);

        // Lifecycle rules: Closed tickets cannot revert to pending/processing without reopening
        if ($ticket->status === 'closed' && in_array($request->status, ['pending', 'processing'])) {
            return back()->with('error', 'Closed tickets cannot be reset to pending or processing. Please reopen the ticket instead.');
        }

        // Assigned status requires an assigned technician
        if ($request->status === 'assigned' && empty($ticket->technician_id)) {
            return back()->with('error', 'Cannot set ticket status to Assigned without assigning a technician.');
        }

        if ($request->status === 'resolved') {
            $this->complaintService->resolveComplaint(
                $ticket,
                $request->resolution_notes ?: 'Resolved by support officer',
                auth()->user()
            );
        } elseif ($request->status === 'closed') {
            $this->complaintService->closeComplaint($ticket, auth()->user());
        } else {
            $this->complaintService->updateStatus(
                $ticket,
                $request->status,
                ['resolution_notes' => $request->resolution_notes],
                auth()->user()
            );
        }

        return back()->with('success', 'Status updated to '.strtoupper($request->status));
    }

    /**
     * Safely delete a trouble ticket with status safeguards and storage cleanup.
     */
    public function destroy(Complaint $ticket): RedirectResponse
    {
        $this->authorizeComplaintManage();

        // Guard against deleting active, assigned, or in-progress tickets
        if (in_array($ticket->status, ['assigned', 'processing', 'in_progress'])) {
            return back()->with('error', 'Cannot delete an active or in-progress trouble ticket. Please resolve or close the ticket first.');
        }

        $ticketNum = $ticket->ticket_number;

        AuditLog::record('complaint.deleted', "Deleted trouble ticket {$ticketNum}", $ticket);

        // Clean up storage directory if exists
        Storage::disk('local')->deleteDirectory('complaints/'.$ticket->id);

        $ticket->replies()->delete();
        $ticket->delete();

        return redirect()->route('admin.tickets.index')
            ->with('success', "Ticket {$ticketNum} deleted successfully.");
    }

    /**
     * Download secure ticket attachment.
     */
    public function downloadAttachment(ComplaintReply $reply)
    {
        $this->authorizeComplaintView();

        if (empty($reply->attachment_path) || ! Storage::disk('local')->exists($reply->attachment_path)) {
            abort(404, 'Attachment file not found.');
        }

        // Authorization check: Admin/staff, or ticket customer
        $user = auth()->user();
        $ticket = $reply->complaint;

        if ($user->tenant_id && $ticket->tenant_id && $user->tenant_id !== $ticket->tenant_id) {
            abort(403, 'Unauthorized cross-tenant attachment access.');
        }

        if ($user->isTechnician() && ! $user->isSuperAdmin() && ! $user->hasRole(['admin', 'administrator'])) {
            if ($ticket->technician_id !== $user->id) {
                abort(403, 'Unauthorized. This ticket is not assigned to you.');
            }
        }

        if ($user->isCustomer() && $ticket->customer?->user_id !== $user->id) {
            abort(403, 'Unauthorized access to ticket attachment.');
        }

        return Storage::disk('local')->download($reply->attachment_path, $reply->attachment_name ?: 'attachment');
    }
}
