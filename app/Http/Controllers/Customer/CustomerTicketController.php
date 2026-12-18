<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintReply;
use App\Services\Support\ComplaintService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomerTicketController extends Controller
{
    public function __construct(
        protected ComplaintService $complaintService
    ) {}

    public function index()
    {
        $customer = auth()->user()->customer;
        if (! $customer) {
            return redirect()->route('customer.dashboard')->with('error', 'Customer profile not found.');
        }

        $tickets = Complaint::where('customer_id', $customer->id)
            ->with(['category', 'technician'])
            ->latest()
            ->paginate(10);

        return view('customer.tickets.index', compact('tickets', 'customer'));
    }

    public function create()
    {
        $customer = auth()->user()->customer;
        $categories = ComplaintCategory::where('is_active', true)->orderBy('name')->get();

        return view('customer.tickets.create', compact('customer', 'categories'));
    }

    public function store(Request $request)
    {
        $customer = auth()->user()->customer;
        if (! $customer) {
            abort(403, 'Customer account required.');
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:complaint_categories,id',
            'subject' => 'required|string|max:255',
            'priority' => 'required|string|in:low,medium,high,urgent',
            'description' => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf,txt|max:5120',
        ]);

        $validated['customer_id'] = $customer->id;

        $ticket = $this->complaintService->createComplaint($validated, $customer, auth()->user());

        return redirect()->route('customer.tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} submitted. Our technical team has been notified.");
    }

    public function show(Complaint $ticket)
    {
        $customer = auth()->user()->customer;

        // Strict isolation: Customer can only view their own ticket
        if (! $customer || $ticket->customer_id !== $customer->id) {
            abort(403, 'Unauthorized. You cannot view another subscriber\'s support ticket.');
        }

        $ticket->load([
            'category',
            'technician',
            'replies' => function ($q) {
                // Customer only sees non-internal replies
                $q->where('is_internal', false)->with('user');
            },
        ]);

        return view('customer.tickets.show', compact('ticket', 'customer'));
    }

    public function reply(Request $request, Complaint $ticket)
    {
        $customer = auth()->user()->customer;

        // Strict isolation
        if (! $customer || $ticket->customer_id !== $customer->id) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'message' => 'required|string',
            'attachment' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf,txt|max:5120',
        ]);

        try {
            $this->complaintService->addReply(
                $ticket,
                auth()->user(),
                $request->message,
                false, // Never internal when posted by customer
                $request->file('attachment')
            );

            return back()->with('success', 'Your reply has been sent to our support team.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function downloadAttachment(ComplaintReply $reply)
    {
        $customer = auth()->user()->customer;
        $ticket = $reply->complaint;

        // Strict isolation
        if (! $customer || $ticket->customer_id !== $customer->id || $reply->is_internal) {
            abort(403, 'Unauthorized access to attachment.');
        }

        if (empty($reply->attachment_path) || ! Storage::disk('local')->exists($reply->attachment_path)) {
            abort(404, 'Attachment file not found.');
        }

        return Storage::disk('local')->download($reply->attachment_path, $reply->attachment_name ?: 'attachment');
    }

    /**
     * Reopen a resolved or closed ticket if problem persists.
     */
    public function reopen(Request $request, Complaint $ticket)
    {
        $customer = auth()->user()->customer;

        // Strict isolation
        if (! $customer || $ticket->customer_id !== $customer->id) {
            abort(403, 'Unauthorized access.');
        }

        if (! in_array($ticket->status, ['resolved', 'closed'])) {
            return back()->with('error', 'Only resolved or closed tickets can be reopened.');
        }

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        try {
            $this->complaintService->updateStatus(
                $ticket,
                'reopened',
                ['internal_notes' => 'Reopened by subscriber: '.$request->reason],
                auth()->user()
            );

            $this->complaintService->addReply(
                $ticket,
                auth()->user(),
                'Ticket reopened by subscriber. Reason: '.$request->reason,
                false
            );

            return back()->with('success', 'Your ticket has been reopened. A support specialist will follow up shortly.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
