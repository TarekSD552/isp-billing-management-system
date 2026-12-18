<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\CustomerCreditTransaction;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Recharge;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\MikroTik\PPPoEService;
use App\Services\Sms\SmsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RechargeService
{
    public const TIMEZONE = 'Asia/Dhaka';

    public function __construct(
        protected ?CustomerNetworkService $networkService = null,
        protected ?SmsService $smsService = null,
        protected ?PPPoEService $pppoeService = null
    ) {
        $this->networkService = $networkService ?? app(CustomerNetworkService::class);
        $this->smsService = $smsService ?? app(SmsService::class);
        $this->pppoeService = $pppoeService ?? app(PPPoEService::class);
    }

    /**
     * Compute authoritative calculation for a customer recharge.
     * Never trusts client-side numbers.
     *
     * @return array{
     *     customer: Customer,
     *     package_name: string,
     *     package_price: float,
     *     daily_rate: float,
     *     duration_days: int,
     *     calculated_charge: float,
     *     actual_charge: float,
     *     is_overridden: bool,
     *     previous_due: float,
     *     available_credit: float,
     *     total_payable: float,
     *     current_expiry: ?Carbon,
     *     new_expiry: Carbon
     * }
     */
    public function calculateRecharge(
        Customer $customer,
        int $durationDays,
        ?float $overriddenAmount = null,
        ?Package $package = null,
        ?float $customMonthlyBill = null
    ): array {
        if ($durationDays < 1) {
            throw new \InvalidArgumentException('Recharge duration must be at least 1 day.');
        }

        $package = $package ?: $customer->package;
        $packagePrice = $customMonthlyBill !== null ? (float) $customMonthlyBill : (float) ($customer->monthly_bill ?: ($package?->price ?? $customer->effective_monthly_bill));
        $packageName = $package?->name ?? ($customer->package?->name ?? 'Custom Plan');

        // Pro-rata rate calculation
        $dailyRate = round($packagePrice / 30, 2);
        $calculatedCharge = ($durationDays === 30) ? $packagePrice : round($dailyRate * $durationDays, 2);

        $isOverridden = false;
        $actualCharge = $calculatedCharge;

        if ($overriddenAmount !== null) {
            $overriddenAmount = round($overriddenAmount, 2);
            if ($overriddenAmount < 0) {
                throw new \InvalidArgumentException('Recharge amount cannot be negative.');
            }
            if (abs($overriddenAmount - $calculatedCharge) > 0.001) {
                $isOverridden = true;
                $actualCharge = $overriddenAmount;
            }
        }

        $previousDue = (float) $customer->calculateTotalDue();
        $availableCredit = (float) ($customer->credit_balance ?? 0.00);
        $totalPayable = round($previousDue + $actualCharge, 2);

        // Expiry calculation
        $today = Carbon::now(self::TIMEZONE)->startOfDay();
        $currentExpiry = $customer->expiry_date ? Carbon::parse($customer->expiry_date, self::TIMEZONE)->startOfDay() : null;

        if ($currentExpiry && $currentExpiry->gte($today)) {
            // Customer is active and expiry is in the future or today
            $newExpiry = $currentExpiry->copy()->addDays($durationDays);
        } else {
            // Expired or not set: extend from current date (or connection date if in future)
            $baseDate = ($customer->connection_date && Carbon::parse($customer->connection_date, self::TIMEZONE)->gt($today))
                ? Carbon::parse($customer->connection_date, self::TIMEZONE)->startOfDay()
                : $today;

            $newExpiry = $baseDate->copy()->addDays($durationDays);
        }

        // Absolute safeguard: Never shorten an existing valid future expiry date
        if ($currentExpiry && $currentExpiry->gt($newExpiry)) {
            $newExpiry = $currentExpiry;
        }

        return [
            'customer' => $customer,
            'package_name' => $packageName,
            'package_price' => $packagePrice,
            'daily_rate' => $dailyRate,
            'duration_days' => $durationDays,
            'calculated_charge' => $calculatedCharge,
            'actual_charge' => $actualCharge,
            'is_overridden' => $isOverridden,
            'previous_due' => $previousDue,
            'available_credit' => $availableCredit,
            'total_payable' => $totalPayable,
            'current_expiry' => $currentExpiry,
            'new_expiry' => $newExpiry,
        ];
    }

    /**
     * Process and commit a subscriber recharge/renewal transaction.
     * Database-transaction safe, idempotent, non-destructive on network/SMS error.
     */
    public function processRecharge(
        Customer $customer,
        int $durationDays,
        float $amountReceived = 0.00,
        float $creditUsed = 0.00,
        string $paymentMethod = 'cash',
        ?string $transactionId = null,
        ?string $senderNumber = null,
        bool $sendSms = true,
        ?float $overriddenAmount = null,
        ?string $overrideReason = null,
        ?string $notes = null,
        ?int $userId = null,
        ?string $newPppoeUsername = null,
        ?int $newPackageId = null,
        ?float $newMonthlyBill = null,
        ?string $customExpiryDate = null,
        ?string $paymentStatus = null
    ): Recharge {
        if ($durationDays < 1) {
            throw new \InvalidArgumentException('Recharge duration must be at least 1 day.');
        }

        $validPaymentMethods = ['cash', 'bkash', 'nagad', 'rocket', 'card', 'bank', 'account_credit'];
        if (! in_array($paymentMethod, $validPaymentMethods)) {
            throw new \InvalidArgumentException("Invalid payment method: {$paymentMethod}");
        }

        if ($paymentStatus === 'due') {
            $amountReceived = 0.00;
        }

        $amountReceived = max(0.00, round($amountReceived, 2));
        $creditUsed = max(0.00, round($creditUsed, 2));

        $previousStatus = $customer->status;
        $oldPppoeUsername = $customer->pppoe_username;
        $oldPackageId = $customer->package_id;

        if (! empty($newPppoeUsername) && $newPppoeUsername !== $oldPppoeUsername) {
            $duplicate = Customer::where('pppoe_username', $newPppoeUsername)
                ->where('id', '!=', $customer->id)
                ->exists();
            if ($duplicate) {
                throw new \InvalidArgumentException("PPPoE username '{$newPppoeUsername}' is already assigned to another subscriber.");
            }
        }

        /** @var Recharge $recharge */
        $recharge = DB::transaction(function () use (
            $customer,
            $durationDays,
            $amountReceived,
            $creditUsed,
            $paymentMethod,
            $transactionId,
            $senderNumber,
            $sendSms,
            $overriddenAmount,
            $overrideReason,
            $notes,
            $userId,
            $previousStatus,
            $newPppoeUsername,
            $newPackageId,
            $newMonthlyBill,
            $customExpiryDate,
            $paymentStatus
        ) {
            // Lock customer row for update to ensure concurrency protection
            $customer = Customer::where('id', $customer->id)->lockForUpdate()->firstOrFail();

            $termsUpdated = false;
            $oldTerms = [];
            $newTerms = [];

            if (! empty($newPppoeUsername) && $newPppoeUsername !== $customer->pppoe_username) {
                $oldTerms['pppoe_username'] = $customer->pppoe_username;
                $newTerms['pppoe_username'] = $newPppoeUsername;
                $customer->pppoe_username = $newPppoeUsername;
                $termsUpdated = true;
            }

            if (! empty($newPackageId) && (int) $newPackageId !== (int) $customer->package_id) {
                $oldTerms['package_id'] = $customer->package_id;
                $newTerms['package_id'] = $newPackageId;
                $customer->package_id = $newPackageId;
                $termsUpdated = true;

                if ($newMonthlyBill === null) {
                    $newPkg = Package::find($newPackageId);
                    if ($newPkg) {
                        $oldTerms['monthly_bill'] = $customer->monthly_bill;
                        $newTerms['monthly_bill'] = $newPkg->price;
                        $customer->monthly_bill = $newPkg->price;
                    }
                }
            }

            if ($newMonthlyBill !== null && abs((float) $newMonthlyBill - (float) ($customer->monthly_bill ?? 0)) > 0.001) {
                $oldTerms['monthly_bill'] = $customer->monthly_bill;
                $newTerms['monthly_bill'] = $newMonthlyBill;
                $customer->monthly_bill = $newMonthlyBill;
                $termsUpdated = true;
            }

            if ($termsUpdated) {
                $customer->save();
                AuditLog::log(
                    'customer_service_term_update',
                    'Customer',
                    $customer->id,
                    $oldTerms,
                    $newTerms,
                    'Updated subscriber service configuration terms during recharge',
                    $userId
                );
            }

            $activePackage = $customer->package_id ? Package::find($customer->package_id) : null;

            // Re-verify calculation server-side with any updated service terms
            $calculation = $this->calculateRecharge($customer, $durationDays, $overriddenAmount, $activePackage, $newMonthlyBill);

            $charge = $calculation['actual_charge'];
            if (! empty($customExpiryDate)) {
                $newExpiry = Carbon::parse($customExpiryDate, self::TIMEZONE)->startOfDay();
            } else {
                $newExpiry = $calculation['new_expiry'];
            }
            $previousExpiry = $customer->expiry_date;
            $previousDue = $calculation['previous_due'];

            // 1. Advance Account Credit Processing
            $availableCredit = (float) ($customer->credit_balance ?? 0.00);
            if ($creditUsed > $availableCredit) {
                throw new \InvalidArgumentException("Requested credit (৳{$creditUsed}) exceeds available credit (৳{$availableCredit}).");
            }

            if ($creditUsed > 0.00) {
                $oldCredit = $availableCredit;
                $newCredit = max(0.00, round($oldCredit - $creditUsed, 2));
                $customer->credit_balance = $newCredit;
                $customer->save();

                CustomerCreditTransaction::create([
                    'customer_id' => $customer->id,
                    'type' => 'debit',
                    'amount' => $creditUsed,
                    'balance_before' => $oldCredit,
                    'balance_after' => $newCredit,
                    'reference' => 'RECHARGE-CREDIT',
                    'notes' => "Applied ৳{$creditUsed} account credit toward {$durationDays}-day recharge",
                    'created_by' => $userId,
                ]);
            }

            // 2. Obtain or Generate Recharge Bill for Current Month
            $billingMonth = date('Y-m');
            $bill = Bill::where('customer_id', $customer->id)
                ->where('billing_month', $billingMonth)
                ->first();

            if ($bill) {
                // Existing monthly bill exists: incorporate recharge charge into existing bill
                $bill->current_bill = round((float) $bill->current_bill + $charge, 2);
                $bill->payable_amount = round((float) $bill->payable_amount + $charge, 2);
                $bill->due_amount = max(0.00, round((float) $bill->payable_amount - (float) $bill->paid_amount, 2));
                $bill->status = ($bill->due_amount <= 0.00) ? 'paid' : (($bill->paid_amount > 0.00) ? 'partial' : 'unpaid');
                if (empty($bill->expiry_date) || Carbon::parse($newExpiry)->gt(Carbon::parse($bill->expiry_date))) {
                    $bill->expiry_date = $newExpiry->toDateString();
                }
                $rechargeNote = "Service recharge +৳{$charge} ({$durationDays} days - {$calculation['package_name']})";
                $bill->notes = $bill->notes ? ($bill->notes.' | '.$rechargeNote) : $rechargeNote;
                $bill->save();
            } else {
                $bill = Bill::create([
                    'bill_number' => Bill::generateBillNumber($billingMonth),
                    'customer_id' => $customer->id,
                    'package_id' => $customer->package_id,
                    'billing_month' => $billingMonth,
                    'billing_date' => now()->toDateString(),
                    'due_date' => now()->addDays(3)->toDateString(),
                    'expiry_date' => $newExpiry->toDateString(),
                    'previous_due' => 0.00,
                    'current_bill' => $charge,
                    'discount' => 0.00,
                    'payable_amount' => $charge,
                    'paid_amount' => 0.00,
                    'due_amount' => $charge,
                    'status' => 'unpaid',
                    'notes' => "Service recharge for {$durationDays} days ({$calculation['package_name']})",
                    'generated_by' => $userId,
                ]);
            }

            // Apply credit to this recharge bill
            if ($creditUsed > 0.00) {
                $applyCredit = min($creditUsed, (float) $bill->due_amount);
                $bill->paid_amount = round((float) $bill->paid_amount + $applyCredit, 2);
                $bill->due_amount = max(0.00, round((float) $bill->payable_amount - (float) $bill->paid_amount, 2));
                $bill->status = ($bill->due_amount <= 0.00) ? 'paid' : (($bill->paid_amount > 0.00) ? 'partial' : 'unpaid');
                $bill->save();
            }

            // 3. Process Received Payment (if amount > 0)
            $payment = null;
            if ($amountReceived > 0.00) {
                $payment = Payment::create([
                    'payment_number' => Payment::generatePaymentNumber(),
                    'customer_id' => $customer->id,
                    'bill_id' => $bill->id,
                    'amount' => $amountReceived,
                    'payment_method' => $paymentMethod,
                    'transaction_id' => $transactionId ?: ('RCH-'.time()),
                    'sender_number' => $senderNumber,
                    'payment_date' => now()->toDateString(),
                    'billing_month' => $billingMonth,
                    'notes' => "Recharge payment for {$durationDays} days ({$calculation['package_name']})",
                    'status' => 'approved',
                    'verified_by' => $userId,
                    'verified_at' => now(),
                    'created_by' => $userId,
                ]);

                $amountRemaining = $amountReceived;

                // Settle recharge bill first
                if ($bill->due_amount > 0.00) {
                    $applyToRecharge = min($amountRemaining, (float) $bill->due_amount);
                    $bill->paid_amount = round((float) $bill->paid_amount + $applyToRecharge, 2);
                    $bill->due_amount = max(0.00, round((float) $bill->payable_amount - (float) $bill->paid_amount, 2));
                    $bill->status = ($bill->due_amount <= 0.00) ? 'paid' : 'partial';
                    $bill->save();

                    $amountRemaining -= $applyToRecharge;
                }

                // If remaining payment exists and prior unpaid bills exist, settle oldest bills
                if ($amountRemaining > 0.00) {
                    $priorUnpaidBills = Bill::where('customer_id', $customer->id)
                        ->where('id', '!=', $bill->id)
                        ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                        ->orderBy('billing_month', 'asc')
                        ->get();

                    foreach ($priorUnpaidBills as $priorBill) {
                        if ($amountRemaining <= 0.00) {
                            break;
                        }
                        $pApply = min($amountRemaining, (float) $priorBill->due_amount);
                        $priorBill->paid_amount = round((float) $priorBill->paid_amount + $pApply, 2);
                        $priorBill->due_amount = max(0.00, round((float) $priorBill->payable_amount - (float) $priorBill->paid_amount, 2));
                        $priorBill->status = ($priorBill->due_amount <= 0.00) ? 'paid' : 'partial';
                        $priorBill->save();

                        $amountRemaining -= $pApply;
                    }
                }

                // If payment exceeds all bills, store remaining as subscriber advance credit
                $unapplied = round($amountRemaining, 2);
                if ($unapplied > 0.00) {
                    $oldCreditVal = (float) ($customer->credit_balance ?? 0.00);
                    $newCreditVal = round($oldCreditVal + $unapplied, 2);
                    $customer->credit_balance = $newCreditVal;
                    $customer->save();

                    CustomerCreditTransaction::create([
                        'customer_id' => $customer->id,
                        'payment_id' => $payment->id,
                        'bill_id' => null,
                        'type' => 'credit',
                        'amount' => $unapplied,
                        'balance_before' => $oldCreditVal,
                        'balance_after' => $newCreditVal,
                        'reference' => $payment->transaction_id ?: $payment->payment_number,
                        'notes' => 'Excess recharge payment credited to subscriber advance balance',
                        'created_by' => $userId,
                    ]);
                }

                // Record income in financial ledger
                if ($paymentMethod !== 'account_credit') {
                    $subscriptionCategory = FinancialCategory::where('name', 'Customer Subscription')
                        ->where('type', 'income')
                        ->first();

                    if (! $subscriptionCategory) {
                        $subscriptionCategory = FinancialCategory::create([
                            'name' => 'Customer Subscription',
                            'type' => 'income',
                            'description' => 'Subscriber bill collections and plan recharges',
                            'is_system' => true,
                        ]);
                    }

                    FinancialTransaction::create([
                        'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
                        'category_id' => $subscriptionCategory->id,
                        'type' => 'income',
                        'customer_id' => $customer->id,
                        'payment_id' => $payment->id,
                        'amount' => $amountReceived,
                        'transaction_date' => now()->toDateString(),
                        'payment_method' => $paymentMethod,
                        'reference' => $transactionId ?: $payment->payment_number,
                        'description' => "Recharge payment received via {$paymentMethod} for {$customer->full_name} ({$durationDays} days validity)",
                        'created_by' => $userId,
                    ]);
                }
            }

            // 4. Update Customer Expiry Date & Account Status
            $customer->expiry_date = $newExpiry->toDateString();

            // Synchronize balance with real bills
            $remainingDue = $customer->syncBalance();

            // If customer was expired or suspended due to billing/expiry, activate them
            if (in_array($previousStatus, ['expired', 'suspended'])) {
                $customer->status = 'active';
                if ($customer->user && $customer->user->status !== 'active') {
                    $customer->user->update(['status' => 'active']);
                }
            }

            $customer->save();

            // Resolve explicit or derived payment status
            if (empty($paymentStatus)) {
                if ($amountReceived <= 0.00 && $creditUsed <= 0.00) {
                    $resolvedPaymentStatus = 'due';
                } elseif (($amountReceived + $creditUsed) >= $charge) {
                    $resolvedPaymentStatus = 'paid';
                } else {
                    $resolvedPaymentStatus = 'partial';
                }
            } else {
                $resolvedPaymentStatus = $paymentStatus;
            }

            // 5. Create Recharge History Entry
            $rechargeRecord = Recharge::create([
                'recharge_number' => Recharge::generateRechargeNumber(),
                'customer_id' => $customer->id,
                'package_id' => $customer->package_id,
                'bill_id' => $bill->id,
                'payment_id' => $payment?->id,
                'duration_days' => $durationDays,
                'package_price' => $calculation['package_price'],
                'daily_rate' => $calculation['daily_rate'],
                'calculated_charge' => $calculation['calculated_charge'],
                'actual_charge' => $charge,
                'amount_received' => $amountReceived,
                'credit_used' => $creditUsed,
                'previous_due' => $previousDue,
                'remaining_due' => $remainingDue,
                'previous_expiry' => $previousExpiry?->toDateString(),
                'new_expiry' => $newExpiry->toDateString(),
                'payment_method' => $paymentMethod,
                'payment_status' => $resolvedPaymentStatus,
                'transaction_id' => $transactionId,
                'sender_number' => $senderNumber,
                'sms_requested' => $sendSms,
                'sms_status' => $sendSms ? 'pending' : 'disabled',
                'network_sync_status' => in_array($previousStatus, ['expired', 'suspended']) ? 'pending' : 'not_applicable',
                'is_overridden' => $calculation['is_overridden'],
                'override_reason' => $calculation['is_overridden'] ? $overrideReason : null,
                'notes' => $notes,
                'created_by' => $userId,
            ]);

            // 6. Security Audit Trail
            AuditLog::log(
                'customer_recharge',
                'Customer',
                $customer->id,
                [
                    'expiry_date' => $previousExpiry?->toDateString(),
                    'due' => $previousDue,
                    'status' => $previousStatus,
                ],
                [
                    'recharge_id' => $rechargeRecord->id,
                    'recharge_number' => $rechargeRecord->recharge_number,
                    'duration_days' => $durationDays,
                    'calculated_charge' => $calculation['calculated_charge'],
                    'actual_charge' => $charge,
                    'amount_received' => $amountReceived,
                    'credit_used' => $creditUsed,
                    'remaining_due' => $remainingDue,
                    'new_expiry' => $newExpiry->toDateString(),
                    'payment_method' => $paymentMethod,
                    'payment_status' => $resolvedPaymentStatus,
                    'is_overridden' => $calculation['is_overridden'],
                    'override_reason' => $overrideReason,
                ],
                "Recharged subscriber {$customer->full_name} for {$durationDays} days ({$resolvedPaymentStatus}). Received ৳{$amountReceived}, new expiry: {$newExpiry->toDateString()}",
                $userId
            );

            return $rechargeRecord;
        });

        // 7. Safe MikroTik Synchronization (Fault-isolated, non-destructive)
        // 7a. PPPoE Username Rename on Router
        if ($customer->router && ! empty($newPppoeUsername) && $newPppoeUsername !== $oldPppoeUsername && ! empty($oldPppoeUsername)) {
            try {
                $syncResult = $this->pppoeService->updateSecret($customer->router, $oldPppoeUsername, ['name' => $newPppoeUsername]);
                if (! ($syncResult['success'] ?? false)) {
                    Log::warning("MikroTik PPPoE username rename failed for customer #{$customer->id}: ".($syncResult['error'] ?? 'Router offline'));
                }
            } catch (\Throwable $e) {
                Log::warning("MikroTik router error renaming PPPoE secret for customer #{$customer->id}: {$e->getMessage()}");
            }
        }

        // 7b. Package Profile Sync on Router
        if ($customer->router && ! empty($newPackageId) && (int) $newPackageId !== (int) $oldPackageId) {
            $updatedPackage = Package::find($newPackageId);
            if ($updatedPackage) {
                try {
                    $this->networkService->syncPackageWithRouter($customer, $updatedPackage, $userId);
                } catch (\Throwable $e) {
                    Log::warning("MikroTik router package profile sync failed for customer #{$customer->id}: {$e->getMessage()}");
                }
            }
        }

        // 7c. Safe MikroTik Restoration (Out of local financial transaction, fault-isolated)
        if (in_array($previousStatus, ['expired', 'suspended'])) {
            try {
                $networkResult = $this->networkService->restoreSubscriber($customer, $userId);
                $isSuccess = $networkResult['success'] ?? false;
                $recharge->update([
                    'network_sync_status' => $isSuccess ? 'synced' : 'failed',
                ]);
            } catch (\Throwable $e) {
                Log::warning("Network restoration skipped or failed for recharged subscriber #{$customer->id}: {$e->getMessage()}");
                $recharge->update([
                    'network_sync_status' => 'failed',
                ]);
            }
        }

        // 8. Safe SMS Notification Dispatch (Fault-isolated)
        if ($sendSms) {
            try {
                $smsLog = $this->smsService->sendEvent('customer_recharge', $customer, [
                    'duration' => $durationDays,
                    'package_name' => $customer->package?->name ?? 'Internet Plan',
                    'payment_amount' => $amountReceived,
                    'due_amount' => $recharge->remaining_due,
                    'expiry_date' => Carbon::parse($recharge->new_expiry)->format('d M, Y'),
                ]);

                $recharge->update([
                    'sms_status' => $smsLog ? $smsLog->status : 'failed',
                    'sms_log_id' => $smsLog?->id,
                ]);
            } catch (\Throwable $e) {
                Log::warning("Recharge SMS notification failed for subscriber #{$customer->id}: {$e->getMessage()}");
                $recharge->update([
                    'sms_status' => 'failed',
                ]);
            }
        }

        return $recharge->fresh(['customer', 'package', 'bill', 'payment', 'smsLog', 'creator']);
    }
}
