<?php

namespace App\Services\Support;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintReply;
use App\Models\Customer;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\Sms\SmsService;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ComplaintService
{
    public function __construct(
        protected NotificationService $notificationService,
        protected ?SmsService $smsService = null
    ) {
        $this->smsService = $smsService ?? app(SmsService::class);
    }

    /**
     * Create a new complaint / trouble ticket.
     */
    public function createComplaint(array $data, ?Customer $customer = null, ?User $user = null): Complaint
    {
        return DB::transaction(function () use ($data, $customer, $user) {
            $effectiveCustomer = $customer ?: Customer::findOrFail($data['customer_id']);

            if (! empty($data['technician_id'])) {
                $assignedTech = User::find($data['technician_id']);
                if (! $assignedTech || $assignedTech->status !== 'active') {
                    throw new Exception('Cannot assign an inactive or deactivated technician.');
                }
                if ($effectiveCustomer->tenant_id && $assignedTech->tenant_id && $effectiveCustomer->tenant_id !== $assignedTech->tenant_id) {
                    throw new Exception('Unauthorized. Cross-tenant technician assignment is prohibited.');
                }
            }

            $ticket = Complaint::create([
                'ticket_number' => Complaint::generateTicketNumber(),
                'customer_id' => $effectiveCustomer->id,
                'category_id' => $data['category_id'] ?? null,
                'technician_id' => $data['technician_id'] ?? null,
                'assigned_by' => ! empty($data['technician_id']) ? ($user?->id ?? auth()->id()) : null,
                'subject' => $data['subject'],
                'description' => $data['description'],
                'priority' => $data['priority'] ?? 'medium',
                'status' => ! empty($data['technician_id']) ? 'assigned' : 'pending',
            ]);

            // Handle optional initial attachment
            if (! empty($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
                $this->addReply($ticket, $user ?? $effectiveCustomer->user, $data['description'], false, $data['attachment']);
            }

            AuditLog::record(
                'complaint.created',
                "Created trouble ticket {$ticket->ticket_number} for customer {$effectiveCustomer->full_name} - {$ticket->subject}",
                $ticket,
                ['priority' => $ticket->priority, 'customer_id' => $effectiveCustomer->id]
            );

            // Notify technician or admins
            if ($ticket->technician_id) {
                $this->notificationService->send(
                    $ticket->technician_id,
                    'New Trouble Ticket Assigned',
                    "You have been assigned ticket {$ticket->ticket_number}: {$ticket->subject}",
                    'complaint',
                    route('admin.tickets.show', $ticket)
                );
            } else {
                $this->notificationService->notifyAdmins(
                    'New Customer Complaint Filed',
                    "New complaint #{$ticket->ticket_number} from {$effectiveCustomer->full_name}: {$ticket->subject}",
                    'complaint',
                    route('admin.tickets.show', $ticket)
                );
            }

            // Customer SMS & In-App Notification (Safe Fault-Isolated)
            try {
                if ($this->smsService) {
                    $this->smsService->sendEvent('ticket_created', $effectiveCustomer, [
                        'ticket_number' => $ticket->ticket_number,
                    ]);
                }

                if ($effectiveCustomer->user) {
                    $this->notificationService->notifyCustomer(
                        $effectiveCustomer->user,
                        "Support Ticket Created: #{$ticket->ticket_number}",
                        "Your support ticket #{$ticket->ticket_number} ({$ticket->subject}) has been registered.",
                        'complaint',
                        route('customer.tickets.show', $ticket)
                    );
                }
            } catch (\Throwable $e) {
                Log::warning("Complaint creation notification/SMS skipped: {$e->getMessage()}");
            }

            return $ticket;
        });
    }

    /**
     * Add reply or internal note to a complaint.
     */
    public function addReply(
        Complaint $complaint,
        User $user,
        string $message,
        bool $isInternal = false,
        ?UploadedFile $attachment = null
    ): ComplaintReply {
        return DB::transaction(function () use ($complaint, $user, $message, $isInternal, $attachment) {
            $attachmentData = [];

            if ($attachment) {
                $this->validateAttachment($attachment);

                $filename = Str::uuid().'.'.$attachment->getClientOriginalExtension();
                $path = $attachment->storeAs('complaints/'.$complaint->id, $filename, 'local');

                $attachmentData = [
                    'attachment_path' => $path,
                    'attachment_name' => $attachment->getClientOriginalName(),
                    'attachment_mime' => $attachment->getMimeType(),
                ];
            }

            $reply = ComplaintReply::create(array_merge([
                'complaint_id' => $complaint->id,
                'user_id' => $user->id,
                'message' => $message,
                'is_internal' => $isInternal,
            ], $attachmentData));

            // If customer replied and ticket was resolved or closed, can reopen
            if ($user->isCustomer() && in_array($complaint->status, ['resolved', 'closed'])) {
                $complaint->update(['status' => 'reopened']);
            } elseif (! $user->isCustomer() && ! $isInternal && $complaint->status === 'pending') {
                $complaint->update(['status' => 'processing']);
            }

            AuditLog::record(
                'complaint.replied',
                "New reply posted on ticket {$complaint->ticket_number} by {$user->name}".($isInternal ? ' [Internal]' : ''),
                $complaint
            );

            // Notify the other party if not internal
            if (! $isInternal) {
                if ($user->isCustomer()) {
                    if ($complaint->technician_id) {
                        $this->notificationService->send(
                            $complaint->technician_id,
                            "New reply on ticket {$complaint->ticket_number}",
                            'Customer replied: '.Str::limit($message, 100),
                            'complaint',
                            route('admin.tickets.show', $complaint)
                        );
                    }
                } else {
                    if ($complaint->customer?->user_id) {
                        $this->notificationService->send(
                            $complaint->customer->user_id,
                            "Support Response: {$complaint->ticket_number}",
                            'Support replied: '.Str::limit($message, 100),
                            'complaint',
                            route('customer.tickets.show', $complaint)
                        );
                    }

                    try {
                        if ($this->smsService && $complaint->customer) {
                            $this->smsService->sendEvent('ticket_reply', $complaint->customer, [
                                'ticket_number' => $complaint->ticket_number,
                            ]);
                        }
                    } catch (\Throwable $e) {
                        Log::warning("Ticket reply SMS skipped: {$e->getMessage()}");
                    }
                }
            }

            return $reply;
        });
    }

    /**
     * Assign a technician to the complaint.
     */
    public function assignTechnician(Complaint $complaint, User $technician, ?User $assigner = null): Complaint
    {
        if ($technician->status !== 'active') {
            throw new Exception('Cannot assign an inactive or deactivated technician.');
        }

        if ($complaint->tenant_id && $technician->tenant_id && $complaint->tenant_id !== $technician->tenant_id) {
            throw new Exception('Unauthorized. Cross-tenant technician assignment is prohibited.');
        }

        $complaint->update([
            'technician_id' => $technician->id,
            'assigned_by' => $assigner?->id ?? auth()->id(),
            'status' => in_array($complaint->status, ['pending', 'processing']) ? 'assigned' : $complaint->status,
        ]);

        AuditLog::record(
            'complaint.assigned',
            "Assigned ticket {$complaint->ticket_number} to technician {$technician->name}",
            $complaint,
            ['technician_id' => $technician->id]
        );

        $this->notificationService->send(
            $technician->id,
            'Ticket Assigned to You',
            "You have been assigned ticket {$complaint->ticket_number}: {$complaint->subject}",
            'complaint',
            route('admin.tickets.show', $complaint)
        );

        return $complaint;
    }

    /**
     * Resolve the complaint with resolution notes.
     */
    public function resolveComplaint(Complaint $complaint, string $resolutionNotes, ?User $user = null): Complaint
    {
        $complaint->update([
            'status' => 'resolved',
            'resolution_notes' => $resolutionNotes,
            'resolved_at' => now(),
        ]);

        AuditLog::record(
            'complaint.resolved',
            "Resolved ticket {$complaint->ticket_number}: {$resolutionNotes}",
            $complaint
        );

        if ($complaint->customer?->user_id) {
            $this->notificationService->send(
                $complaint->customer->user_id,
                "Ticket Resolved: {$complaint->ticket_number}",
                "Your ticket {$complaint->ticket_number} has been marked as resolved: {$resolutionNotes}",
                'complaint',
                route('customer.tickets.show', $complaint)
            );
        }

        try {
            if ($this->smsService && $complaint->customer) {
                $this->smsService->sendEvent('ticket_update', $complaint->customer, [
                    'ticket_number' => $complaint->ticket_number,
                    'status' => 'Resolved',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("Ticket resolved SMS skipped: {$e->getMessage()}");
        }

        return $complaint;
    }

    /**
     * Close the complaint.
     */
    public function closeComplaint(Complaint $complaint, ?User $user = null): Complaint
    {
        $complaint->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        AuditLog::record(
            'complaint.closed',
            "Closed ticket {$complaint->ticket_number}",
            $complaint
        );

        return $complaint;
    }

    /**
     * Update status of complaint with audit logging.
     */
    public function updateStatus(Complaint $complaint, string $status, array $extraData = [], ?User $user = null): Complaint
    {
        $oldStatus = $complaint->status;
        $updateData = ['status' => $status];

        if ($status === 'resolved') {
            $updateData['resolved_at'] = now();
            if (! empty($extraData['resolution_notes'])) {
                $updateData['resolution_notes'] = $extraData['resolution_notes'];
            }
        } elseif ($status === 'closed') {
            $updateData['closed_at'] = now();
        } elseif ($status === 'reopened') {
            $updateData['closed_at'] = null;
        }

        $complaint->update($updateData);

        AuditLog::record(
            'complaint.status_updated',
            "Updated ticket {$complaint->ticket_number} status from {$oldStatus} to {$status}",
            $complaint,
            ['old_status' => $oldStatus, 'new_status' => $status]
        );

        if ($oldStatus !== $status && $complaint->customer) {
            try {
                if ($this->smsService) {
                    $this->smsService->sendEvent('ticket_update', $complaint->customer, [
                        'ticket_number' => $complaint->ticket_number,
                        'status' => ucfirst($status),
                    ]);
                }

                if ($complaint->customer->user) {
                    $this->notificationService->notifyCustomer(
                        $complaint->customer->user,
                        "Ticket Update: {$complaint->ticket_number}",
                        "Your ticket {$complaint->ticket_number} status is updated to ".strtoupper($status).'.',
                        'complaint',
                        route('customer.tickets.show', $complaint)
                    );
                }
            } catch (\Throwable $e) {
                Log::warning("Ticket status SMS/Notification skipped: {$e->getMessage()}");
            }
        }

        return $complaint;
    }

    /**
     * Validate attachment security (MIME type, extension, size, and content safety).
     */
    public function validateAttachment(UploadedFile $file): void
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'text/plain'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'txt'];
        $maxSizeBytes = 5 * 1024 * 1024; // 5 MB

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $allowedExtensions, true)) {
            throw new Exception("Invalid file extension (.{$extension}). Allowed extensions: jpg, jpeg, png, webp, pdf, txt.");
        }

        if (! in_array($file->getMimeType(), $allowedMimes, true)) {
            throw new Exception("Invalid file type ({$file->getMimeType()}). Only JPG, PNG, WebP, PDF, and TXT files are permitted.");
        }

        if ($file->getSize() > $maxSizeBytes) {
            throw new Exception('File is too large! Maximum allowed upload size is 5MB.');
        }

        // Reject dangerous executable tags in files
        $contents = @file_get_contents($file->getRealPath());
        if ($contents !== false && preg_match('/<\?php|<\?=|eval\(|base64_decode\(|<script/i', $contents)) {
            throw new Exception('Malicious or executable script detected in attachment.');
        }
    }
}
