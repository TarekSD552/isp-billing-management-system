<?php

namespace App\Services\Billing;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionDateService
{
    public const TIMEZONE = 'Asia/Dhaka';

    /**
     * Get a Carbon instance in Asia/Dhaka timezone.
     */
    public function now(?Carbon $now = null): Carbon
    {
        return $now ? $now->copy()->setTimezone(self::TIMEZONE) : Carbon::now(self::TIMEZONE);
    }

    /**
     * Validate whether an expiry date is logically consistent with connection date.
     */
    public function isDateConsistent(?Carbon $connectionDate, ?Carbon $expiryDate): bool
    {
        if (! $connectionDate || ! $expiryDate) {
            return true;
        }

        return $expiryDate->toDateString() >= $connectionDate->toDateString();
    }

    /**
     * Calculate initial subscription expiry date upon customer connection/activation.
     */
    public function calculateInitialExpiry(Customer $customer, ?Package $package = null, ?Carbon $connectionDate = null): Carbon
    {
        $package = $package ?: $customer->package;
        $validityDays = (int) ($package?->validity_days ?: 30);
        if ($validityDays <= 0) {
            $validityDays = 30;
        }

        $baseDate = $connectionDate
            ?: ($customer->connection_date ? Carbon::parse($customer->connection_date, self::TIMEZONE) : $this->now());

        return $baseDate->copy()->addDays($validityDays);
    }

    /**
     * Calculate new subscription expiry date when a bill is paid or renewed.
     * Guaranteed repeat-safe and idempotent.
     */
    public function calculateRenewalExpiry(
        Customer $customer,
        ?Bill $bill = null,
        ?Payment $payment = null,
        ?Package $package = null,
        ?Carbon $now = null
    ): Carbon {
        $now = $this->now($now);
        $package = $package ?: $customer->package;
        $validityDays = (int) ($package?->validity_days ?: 30);
        if ($validityDays <= 0) {
            $validityDays = 30;
        }

        $connDate = $customer->connection_date
            ? Carbon::parse($customer->connection_date, self::TIMEZONE)
            : $now;

        $billingType = $package?->billing_type ?? 'monthly';
        $billingMonth = $bill?->billing_month ?: ($payment?->billing_month ?: null);

        // 1. Fixed Monthly Calendar Billing Cycle
        if ($billingType === 'monthly' || $customer->billing_cycle_day) {
            $cycleDay = (int) ($customer->billing_cycle_day ?: 1);

            if ($billingMonth && preg_match('/^\d{4}-\d{2}$/', $billingMonth)) {
                $monthCarbon = Carbon::createFromFormat('Y-m', $billingMonth, self::TIMEZONE)->startOfMonth();
                // Cycle start for this billing month
                $cycleDayClamped = min($cycleDay, $monthCarbon->daysInMonth);
                $cycleStart = $monthCarbon->copy()->day($cycleDayClamped);

                // Next cycle start date (renewal date)
                $nextMonthCarbon = $monthCarbon->copy()->addMonth();
                $nextCycleDayClamped = min($cycleDay, $nextMonthCarbon->daysInMonth);
                $nextCycleStart = $nextMonthCarbon->copy()->day($nextCycleDayClamped);

                // For a new subscriber connecting mid-cycle during this month:
                // Ensure their initial full validity (e.g. 30 days) is respected
                $validityExpiry = $connDate->copy()->addDays($validityDays);

                $targetExpiry = $validityExpiry->gt($nextCycleStart) ? $validityExpiry : $nextCycleStart;
            } else {
                // If no specific billing month, calculate from connection date + validity
                $targetExpiry = $connDate->copy()->addDays($validityDays);
            }
        } else {
            // 2. Prepaid / Validity-based Package
            // If current expiry is active and in future, extend from current expiry
            if ($customer->expiry_date
                && $customer->expiry_date->toDateString() >= $connDate->toDateString()
                && $customer->expiry_date->toDateString() >= $now->toDateString()
            ) {
                $targetExpiry = Carbon::parse($customer->expiry_date, self::TIMEZONE)->addDays($validityDays);
            } else {
                // Expired or invalid: extend from max(now, connection_date)
                $base = $connDate->gt($now) ? $connDate : $now;
                $targetExpiry = $base->copy()->addDays($validityDays);
            }
        }

        // Absolute safeguard: Expiry must never be before connection date
        if ($targetExpiry->toDateString() < $connDate->toDateString()) {
            $targetExpiry = $connDate->copy()->addDays($validityDays);
        }

        // Do not regress an existing valid future expiry date
        if ($customer->expiry_date
            && $customer->expiry_date->toDateString() >= $connDate->toDateString()
            && $customer->expiry_date->gt($targetExpiry)
        ) {
            $targetExpiry = Carbon::parse($customer->expiry_date, self::TIMEZONE);
        }

        return $targetExpiry;
    }

    /**
     * Process subscription expiry update upon approved payment.
     * Idempotent: Never accumulates duplicate days if payment verification is retried.
     */
    public function updateExpiryOnPayment(Payment $payment, ?Carbon $now = null): ?Carbon
    {
        $customer = Customer::find($payment->customer_id);
        if (! $customer) {
            return null;
        }

        // Find associated bill
        $bill = null;
        if ($payment->bill_id) {
            $bill = Bill::find($payment->bill_id);
        } elseif ($payment->billing_month) {
            $bill = Bill::where('customer_id', $customer->id)
                ->where('billing_month', $payment->billing_month)
                ->first();
        }

        $newExpiry = $this->calculateRenewalExpiry($customer, $bill, $payment, null, $now);

        $currentExpiryStr = $customer->expiry_date?->toDateString();
        $connDateStr = $customer->connection_date?->toDateString();
        $newExpiryStr = $newExpiry->toDateString();

        $shouldUpdate = false;

        if ($currentExpiryStr === null) {
            $shouldUpdate = true;
        } elseif ($connDateStr && $currentExpiryStr < $connDateStr) {
            // Repaired from corrupted historical date earlier than connection date
            $shouldUpdate = true;
        } elseif ($newExpiryStr > $currentExpiryStr) {
            $shouldUpdate = true;
        }

        if ($shouldUpdate) {
            $customer->update(['expiry_date' => $newExpiryStr]);

            AuditLog::record(
                'subscription_expiry_updated',
                $customer,
                ['expiry_date' => $currentExpiryStr],
                [
                    'expiry_date' => $newExpiryStr,
                    'payment_id' => $payment->id,
                    'payment_number' => $payment->payment_number,
                    'bill_id' => $bill?->id,
                    'description' => "Updated subscription expiry date to {$newExpiryStr} upon approved payment #{$payment->payment_number}",
                ]
            );
        }

        return $customer->fresh()->expiry_date;
    }

    /**
     * Safely and transactionally repair customers with inconsistent dates (e.g. expiry < connection_date).
     *
     * @return array<int, array{customer_id: int, customer_code: string, old_expiry: ?string, new_expiry: string, reason: string}>
     */
    public function repairInconsistentCustomerDates(?int $userId = null): array
    {
        return DB::transaction(function () use ($userId) {
            $repaired = [];

            // Target customers where expiry_date < connection_date
            $inconsistentCustomers = Customer::whereNotNull('connection_date')
                ->whereNotNull('expiry_date')
                ->whereColumn('expiry_date', '<', 'connection_date')
                ->lockForUpdate()
                ->get();

            foreach ($inconsistentCustomers as $customer) {
                $oldExpiry = $customer->expiry_date?->toDateString();

                // Find latest paid bill if any
                $latestPaidBill = $customer->bills()
                    ->where('status', 'paid')
                    ->orderByDesc('billing_month')
                    ->first();

                $targetExpiry = $this->calculateRenewalExpiry($customer, $latestPaidBill);
                $newExpiryStr = $targetExpiry->toDateString();

                $customer->update(['expiry_date' => $newExpiryStr]);

                AuditLog::record(
                    'customer_date_repaired',
                    $customer,
                    ['expiry_date' => $oldExpiry],
                    [
                        'expiry_date' => $newExpiryStr,
                        'connection_date' => $customer->connection_date?->toDateString(),
                        'reason' => "Repaired impossible date: expiry_date ({$oldExpiry}) was earlier than connection_date ({$customer->connection_date?->toDateString()})",
                        'repaired_by' => $userId,
                    ]
                );

                $repaired[] = [
                    'customer_id' => $customer->id,
                    'customer_code' => $customer->customer_code,
                    'old_expiry' => $oldExpiry,
                    'new_expiry' => $newExpiryStr,
                    'reason' => 'expiry_date < connection_date',
                ];

                Log::info("Repaired customer date for {$customer->customer_code}: {$oldExpiry} -> {$newExpiryStr}");
            }

            return $repaired;
        });
    }

    /**
     * Compute standard invoice generation, due date, and grace cutoff dates for a billing cycle.
     *
     * @return array{billing_date: string, due_date: string, grace_cutoff_date: string, period_start: string, period_end: string}
     */
    public function calculateBillDates(int $cycleDay, Carbon $monthCarbon, int $graceDays = 3): array
    {
        $cycleDayClamped = min($cycleDay, $monthCarbon->daysInMonth);
        $billingDate = $monthCarbon->copy()->day($cycleDayClamped)->toDateString();

        $dueDayClamped = min($cycleDay + 9, $monthCarbon->daysInMonth);
        $dueDate = $monthCarbon->copy()->day($dueDayClamped)->toDateString();

        $graceCutoffDate = Carbon::parse($dueDate, self::TIMEZONE)->addDays($graceDays)->toDateString();

        return [
            'billing_date' => $billingDate,
            'due_date' => $dueDate,
            'grace_cutoff_date' => $graceCutoffDate,
            'period_start' => $monthCarbon->copy()->startOfMonth()->toDateString(),
            'period_end' => $monthCarbon->copy()->endOfMonth()->toDateString(),
        ];
    }
}
