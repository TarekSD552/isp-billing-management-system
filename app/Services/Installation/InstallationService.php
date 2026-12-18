<?php

namespace App\Services\Installation;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Installation;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\Sms\SmsService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InstallationService
{
    public function __construct(
        protected NotificationService $notificationService,
        protected ?SmsService $smsService = null
    ) {
        $this->smsService = $smsService ?? app(SmsService::class);
    }

    /**
     * Create a new field installation order.
     */
    public function createInstallation(array $data, ?User $creator = null): Installation
    {
        return DB::transaction(function () use ($data, $creator) {
            $customer = Customer::findOrFail($data['customer_id']);

            if (! empty($data['technician_id'])) {
                $assignedTech = User::find($data['technician_id']);
                if ($assignedTech && $assignedTech->status !== 'active') {
                    throw new Exception('Cannot assign an inactive or deactivated technician.');
                }
            }

            $installation = Installation::create([
                'installation_code' => Installation::generateCode(),
                'customer_id' => $customer->id,
                'area_id' => $data['area_id'] ?? $customer->area_id,
                'package_id' => $data['package_id'] ?? $customer->package_id,
                'technician_id' => $data['technician_id'] ?? null,
                'assigned_by' => ! empty($data['technician_id']) ? ($creator?->id ?? auth()->id()) : null,
                'status' => ! empty($data['technician_id']) ? 'assigned' : (! empty($data['scheduled_date']) ? 'scheduled' : 'pending'),
                'scheduled_date' => $data['scheduled_date'] ?? null,
                'installation_date' => $data['installation_date'] ?? null,
                'installation_charge' => $data['installation_charge'] ?? 0.00,
                'is_charge_collected' => ! empty($data['is_charge_collected']),
                'materials_used' => $data['materials_used'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            AuditLog::record(
                'installation.created',
                "Created installation order {$installation->installation_code} for {$customer->full_name}",
                $installation
            );

            if ($installation->technician_id) {
                $this->notificationService->send(
                    $installation->technician_id,
                    'New Installation Assigned',
                    "You have been assigned installation order {$installation->installation_code} for customer {$customer->full_name}.",
                    'installation',
                    route('admin.installations.show', $installation)
                );
            }

            // Customer SMS & In-App Notification (Safe Fault-Isolated)
            try {
                if ($this->smsService) {
                    $this->smsService->sendEvent('installation_update', $customer, [
                        'installation_date' => $installation->scheduled_date ? Carbon::parse($installation->scheduled_date)->format('d M, Y') : date('d M, Y'),
                    ]);
                }

                if ($customer->user) {
                    $this->notificationService->notifyCustomer(
                        $customer->user,
                        "Installation Order: {$installation->installation_code}",
                        "Your fiber installation order has been scheduled for {$customer->full_name}.",
                        'installation'
                    );
                }
            } catch (\Throwable $e) {
                Log::warning("Installation creation notification/SMS skipped: {$e->getMessage()}");
            }

            return $installation;
        });
    }

    /**
     * Update installation status with state transition checks and financial sync.
     */
    public function updateStatus(Installation $installation, string $newStatus, array $extraData = [], ?User $user = null): Installation
    {
        $allowedTransitions = [
            'pending' => ['scheduled', 'assigned', 'cancelled'],
            'scheduled' => ['assigned', 'in_progress', 'cancelled'],
            'assigned' => ['in_progress', 'scheduled', 'cancelled'],
            'in_progress' => ['completed', 'assigned', 'cancelled'],
            'completed' => [], // Terminal state
            'cancelled' => ['pending', 'scheduled'], // Can be reopened
        ];

        $currentStatus = $installation->status;

        if ($currentStatus === $newStatus) {
            return $installation;
        }

        if (isset($allowedTransitions[$currentStatus]) && ! in_array($newStatus, $allowedTransitions[$currentStatus])) {
            throw new Exception("Invalid status transition from '{$currentStatus}' to '{$newStatus}'.");
        }

        return DB::transaction(function () use ($installation, $newStatus, $extraData, $user) {
            $installation->status = $newStatus;

            if ($newStatus === 'completed') {
                $installation->completion_date = now();
                if (isset($extraData['is_charge_collected'])) {
                    $installation->is_charge_collected = (bool) $extraData['is_charge_collected'];
                }

                if (isset($extraData['materials_used'])) {
                    $installation->materials_used = $extraData['materials_used'];
                }

                // If installation charge is collected, sync to financial income ledger
                if ($installation->is_charge_collected && $installation->installation_charge > 0) {
                    $this->recordInstallationIncome($installation, $user);
                }
            } elseif ($newStatus === 'cancelled') {
                $installation->cancel_reason = $extraData['cancel_reason'] ?? 'Cancelled by administrator';
            }

            if (isset($extraData['notes'])) {
                $installation->notes = $extraData['notes'];
            }

            $installation->save();

            AuditLog::record(
                'installation.status_updated',
                "Updated installation {$installation->installation_code} status to ".strtoupper($newStatus),
                $installation,
                ['previous_status' => $installation->getOriginal('status'), 'new_status' => $newStatus]
            );

            // Notify technician
            if ($installation->technician_id) {
                $this->notificationService->send(
                    $installation->technician_id,
                    'Installation Status Updated',
                    "Installation {$installation->installation_code} status is now: ".strtoupper($newStatus),
                    'installation',
                    route('admin.installations.show', $installation)
                );
            }

            // Customer SMS & In-App Notification (Safe Fault-Isolated)
            try {
                if ($this->smsService && $installation->customer) {
                    $this->smsService->sendEvent('installation_update', $installation->customer, [
                        'installation_date' => $installation->scheduled_date ? Carbon::parse($installation->scheduled_date)->format('d M, Y') : date('d M, Y'),
                        'status' => ucfirst($newStatus),
                    ]);
                }

                if ($installation->customer?->user) {
                    $this->notificationService->notifyCustomer(
                        $installation->customer->user,
                        'Installation Status: '.strtoupper($newStatus),
                        "Installation order {$installation->installation_code} status has been updated to ".strtoupper($newStatus).'.',
                        'installation'
                    );
                }
            } catch (\Throwable $e) {
                Log::warning("Installation status update notification/SMS skipped: {$e->getMessage()}");
            }

            return $installation;
        });
    }

    /**
     * Record installation fee into the financial income ledger without duplication.
     */
    protected function recordInstallationIncome(Installation $installation, ?User $user = null): ?FinancialTransaction
    {
        $refString = "INST-{$installation->id}";

        // Check if already recorded
        $existing = FinancialTransaction::where('reference', $refString)->first();

        if ($existing) {
            return $existing;
        }

        $category = FinancialCategory::firstOrCreate(
            ['name' => 'New Connection / Installation Fee', 'type' => 'income'],
            [
                'name' => 'New Connection / Installation Fee',
                'description' => 'Initial installation and optic fiber drop cable fees',
                'is_system' => true,
            ]
        );

        $customer = $installation->customer;

        return FinancialTransaction::create([
            'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
            'type' => 'income',
            'category_id' => $category->id,
            'customer_id' => $customer?->id,
            'amount' => $installation->installation_charge,
            'payment_method' => 'cash',
            'transaction_date' => now()->toDateString(),
            'reference' => $refString,
            'description' => "Installation fee collected for {$customer?->full_name} ({$customer?->customer_code}) [Order: {$installation->installation_code}]",
            'created_by' => $user?->id ?? auth()->id(),
        ]);
    }
}
