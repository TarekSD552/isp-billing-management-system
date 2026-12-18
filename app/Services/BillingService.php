<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\CustomerCreditTransaction;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use App\Models\User;
use App\Services\Billing\SubscriptionDateService;
use App\Services\MikroTik\CustomerNetworkService;
use App\Services\Notification\NotificationService;
use App\Services\Sms\SmsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillingService
{
    public function __construct(
        protected ?NotificationService $notificationService = null,
        protected ?SmsService $smsService = null
    ) {
        $this->notificationService = $notificationService ?? app(NotificationService::class);
        $this->smsService = $smsService ?? app(SmsService::class);
    }

    /**
     * Generate monthly bills for all active/eligible subscribers.
     * Idempotent: Skips customers who already have a bill for the specified month.
     */
    public function generateMonthlyBills(?string $billingMonth = null, ?int $createdByUserId = null): array
    {
        $billingMonth = $billingMonth ?: date('Y-m');
        $monthCarbon = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();

        $billingDate = $monthCarbon->copy()->toDateString();
        $autoInvoiceDay = (int) setting('auto_invoice_day', 1);
        $graceDays = (int) setting('billing_grace_days', 3);

        $customers = Customer::whereIn('status', ['active', 'pending', 'suspended', 'expired'])
            ->whereNotNull('package_id')
            ->with(['package'])
            ->get();

        $createdCount = 0;
        $skippedCount = 0;
        $totalBilled = 0.00;

        foreach ($customers as $customer) {
            // Check if bill already exists for this customer and month
            $exists = Bill::where('customer_id', $customer->id)
                ->where('billing_month', $billingMonth)
                ->exists();

            if ($exists) {
                $skippedCount++;

                continue;
            }

            // Calculate previous due from the latest previous bill
            $latestPreviousBill = Bill::where('customer_id', $customer->id)
                ->where('billing_month', '<', $billingMonth)
                ->orderByDesc('billing_month')
                ->first();

            $previousDue = $latestPreviousBill ? (float) $latestPreviousBill->due_amount : 0.00;

            // Billing cycle calculation based on customer's individual cycle day
            $cycleDay = (int) ($customer->billing_cycle_day ?: $autoInvoiceDay);
            $billingDate = $monthCarbon->copy()->day(min($cycleDay, $monthCarbon->daysInMonth))->toDateString();
            $dueDay = min($cycleDay + 9, $monthCarbon->daysInMonth);
            $dueDate = $monthCarbon->copy()->day($dueDay)->toDateString();
            $expiryDate = Carbon::parse($dueDate)->addDays($graceDays)->toDateString();

            $currentRate = $customer->effective_monthly_bill;
            $discount = 0.00;
            $payableAmount = $previousDue + $currentRate - $discount;

            $bill = Bill::create([
                'bill_number' => Bill::generateBillNumber($billingMonth),
                'customer_id' => $customer->id,
                'package_id' => $customer->package_id,
                'billing_month' => $billingMonth,
                'billing_date' => $billingDate,
                'due_date' => $dueDate,
                'expiry_date' => $expiryDate,
                'previous_due' => $previousDue,
                'current_bill' => $currentRate,
                'discount' => $discount,
                'payable_amount' => $payableAmount,
                'paid_amount' => 0.00,
                'due_amount' => $payableAmount,
                'status' => 'unpaid',
                'notes' => 'Auto-generated monthly bill for '.$monthCarbon->format('F Y'),
                'generated_by' => $createdByUserId,
            ]);

            $createdCount++;
            $totalBilled += $payableAmount;

            // Auto-apply available subscriber advance credit
            $this->applyCustomerCreditToBill($bill, $createdByUserId);

            // Synchronize customer's account balance
            $customer->syncBalance();

            // Initialize customer expiry date if missing
            if (empty($customer->expiry_date) && in_array($customer->status, ['active', 'pending'])) {
                $subService = app(SubscriptionDateService::class);
                $customer->update(['expiry_date' => $subService->calculateInitialExpiry($customer)->toDateString()]);
            }

            // Audit log
            AuditLog::log(
                'generate_bill',
                'Bill',
                $bill->id,
                null,
                ['bill_number' => $bill->bill_number, 'amount' => $payableAmount, 'customer' => $customer->full_name],
                "Generated bill #{$bill->bill_number} of ৳{$payableAmount} for {$customer->full_name}",
                $createdByUserId
            );

            // Automated SMS & In-App Notification (Safe Fault-Isolated)
            try {
                if ($this->smsService) {
                    $this->smsService->sendEvent('bill_generated', $customer, [
                        'bill_amount' => $payableAmount,
                        'due_date' => Carbon::parse($dueDate)->format('d M, Y'),
                        'billing_date' => Carbon::parse($billingDate)->format('d M, Y'),
                        'due_amount' => $customer->balance,
                    ]);
                }

                if ($this->notificationService && $customer->user) {
                    $this->notificationService->notifyCustomer(
                        $customer->user,
                        'New Bill Generated',
                        "Your monthly internet bill #{$bill->bill_number} of ৳".number_format($payableAmount, 2)." for {$monthCarbon->format('F Y')} is now available.",
                        'billing',
                        route('customer.bills.show', $bill)
                    );
                }
            } catch (\Throwable $e) {
                Log::warning("Bill generation notification/SMS failed for customer {$customer->id}: {$e->getMessage()}");
            }
        }

        return [
            'month' => $billingMonth,
            'created' => $createdCount,
            'skipped' => $skippedCount,
            'total_billed' => $totalBilled,
        ];
    }

    /**
     * Mark unpaid and partial bills as overdue if past their due date.
     */
    public function checkOverdueBills(?Carbon $now = null): int
    {
        $today = ($now ?: Carbon::now('Asia/Dhaka'))->toDateString();

        return Bill::whereIn('status', ['unpaid', 'partial'])
            ->where('due_date', '<', $today)
            ->update(['status' => 'overdue']);
    }

    /**
     * Comprehensive Expiry, Overdue, and Automated Suspension/Restoration Engine.
     * Idempotent, failure-safe, and respects billing grace period & system settings.
     */
    public function processExpiriesAndSuspensions(?Carbon $now = null, ?int $systemUserId = null): array
    {
        $now = $now ?: Carbon::now('Asia/Dhaka');
        $today = $now->toDateString();

        // 1. Mark unpaid and partial bills past due date as overdue
        $overdueCount = $this->checkOverdueBills($now);

        $graceDays = (int) setting('billing_grace_days', 3);
        $autoSuspend = (bool) setting('auto_suspend_unpaid', true);
        $autoRestore = (bool) setting('auto_restore_on_payment', true);

        $networkService = app(CustomerNetworkService::class);

        $expiredCount = 0;
        $suspendedCount = 0;
        $restoredCount = 0;

        // 2. Process Expirations & Suspensions for Unpaid Subscribers
        // Only target customers who actually owe money (balance > 0). Never expire or suspend a paid subscriber!
        $unpaidCustomers = Customer::whereIn('status', ['active', 'expired'])
            ->where('balance', '>', 0)
            ->with(['user', 'package', 'router'])
            ->get();

        foreach ($unpaidCustomers as $customer) {
            if ($customer->calculateTotalDue() <= 0) {
                // Financially clear - skip
                continue;
            }

            // Determine if customer has exceeded their expiry date or overdue bill grace period
            $isPastGrace = false;

            // Check A: Customer's explicit expiry date
            if ($customer->expiry_date && $customer->expiry_date->toDateString() < $today) {
                // Guard: Ignore invalid/corrupted dates (expiry < connection_date)
                if (! $customer->connection_date || $customer->expiry_date->toDateString() >= $customer->connection_date->toDateString()) {
                    $expiryGraceCutoff = $customer->expiry_date->copy()->addDays($graceDays)->toDateString();
                    if ($today > $expiryGraceCutoff) {
                        $isPastGrace = true;
                    }
                }
            }

            // Check B: Latest overdue bill plus grace days
            if (! $isPastGrace) {
                $overdueBill = Bill::where('customer_id', $customer->id)
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->where('due_date', '<', $today)
                    ->orderBy('due_date', 'asc')
                    ->first();

                if ($overdueBill) {
                    $cutoffDate = $overdueBill->expiry_date
                        ? $overdueBill->expiry_date->toDateString()
                        : Carbon::parse($overdueBill->due_date)->addDays($graceDays)->toDateString();

                    if ($today > $cutoffDate) {
                        $isPastGrace = true;
                    }
                }
            }

            if (! $isPastGrace) {
                // Still within active period or allowed grace window
                continue;
            }

            if ($autoSuspend) {
                // If customer is already suspended, skip duplicate command
                if ($customer->status === 'suspended') {
                    continue;
                }

                $previousStatus = $customer->status;

                // Safely update local customer status
                $customer->update(['status' => 'suspended']);
                if ($customer->user && $customer->user->status !== 'suspended') {
                    $customer->user->update(['status' => 'suspended']);
                }

                // Attempt MikroTik disable/suspension only when router is configured and reachable
                $routerResult = ['success' => false, 'message' => 'No router mapped'];
                try {
                    $routerResult = $networkService->suspendSubscriber($customer, $systemUserId, true);
                } catch (\Throwable $e) {
                    Log::warning("Network suspension command exception for customer #{$customer->id}: {$e->getMessage()}");
                    $routerResult = ['success' => false, 'error' => $e->getMessage()];
                }

                $suspendedCount++;

                // Audit Log
                AuditLog::log(
                    'auto_suspend',
                    'Customer',
                    $customer->id,
                    ['status' => $previousStatus],
                    ['status' => 'suspended', 'due_amount' => $customer->balance, 'router_result' => $routerResult['message'] ?? 'completed'],
                    "Automated suspension of {$customer->full_name} due to overdue balance of ৳".number_format($customer->balance, 2).' past grace period',
                    $systemUserId
                );

                // Safe In-App Notification
                try {
                    if ($this->notificationService && $customer->user) {
                        $this->notificationService->notifyCustomer(
                            $customer->user,
                            'Service Suspended',
                            "Dear {$customer->full_name}, your internet service has been suspended due to an overdue balance of ৳".number_format($customer->balance, 2).'. Please clear dues to reactivate.',
                            'billing',
                            route('customer.bills.index')
                        );
                    }
                } catch (\Throwable $e) {
                    Log::warning("Suspension in-app notification failed for customer #{$customer->id}: {$e->getMessage()}");
                }

                // Safe SMS Dispatch
                try {
                    if ($this->smsService) {
                        $this->smsService->sendEvent('service_suspended', $customer, [
                            'due_amount' => $customer->balance,
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Suspension SMS dispatch failed for customer #{$customer->id}: {$e->getMessage()}");
                }
            } else {
                // Auto-suspend disabled: only mark customer as expired
                if ($customer->status !== 'expired') {
                    $previousStatus = $customer->status;
                    $customer->update(['status' => 'expired']);

                    $expiredCount++;

                    AuditLog::log(
                        'auto_expire',
                        'Customer',
                        $customer->id,
                        ['status' => $previousStatus],
                        ['status' => 'expired'],
                        "Customer {$customer->full_name} marked as expired due to unpaid balance past cutoff",
                        $systemUserId
                    );
                }
            }
        }

        // 3. Process Automatic Restoration for Cleared Subscribers
        if ($autoRestore) {
            $eligibleForRestore = Customer::whereIn('status', ['suspended', 'expired'])
                ->with(['user', 'router'])
                ->get();

            foreach ($eligibleForRestore as $cust) {
                if ($cust->calculateTotalDue() <= 0 && (float) $cust->balance <= 0) {
                    $prevStatus = $cust->status;
                    $cust->update(['status' => 'active']);
                    if ($cust->user && $cust->user->status !== 'active') {
                        $cust->user->update(['status' => 'active']);
                    }

                    try {
                        $networkService->restoreSubscriber($cust, $systemUserId);
                    } catch (\Throwable $e) {
                        Log::warning("Auto-restoration router sync skipped/failed for customer #{$cust->id}: {$e->getMessage()}");
                    }

                    $restoredCount++;

                    AuditLog::log(
                        'auto_restore',
                        'Customer',
                        $cust->id,
                        ['status' => $prevStatus],
                        ['status' => 'active'],
                        "Automated restoration of {$cust->full_name} upon cleared balance",
                        $systemUserId
                    );

                    // Notifications
                    try {
                        if ($this->notificationService && $cust->user) {
                            $this->notificationService->notifyCustomer(
                                $cust->user,
                                'Service Restored',
                                "Dear {$cust->full_name}, your internet service has been restored.",
                                'general',
                                route('customer.dashboard')
                            );
                        }

                        if ($this->smsService) {
                            $this->smsService->sendEvent('service_restored', $cust);
                        }
                    } catch (\Throwable $e) {
                        Log::warning("Restoration notification failed for customer #{$cust->id}: {$e->getMessage()}");
                    }
                }
            }
        }

        return [
            'overdue_bills' => $overdueCount,
            'expired_customers' => $expiredCount,
            'suspended_customers' => $suspendedCount,
            'restored_customers' => $restoredCount,
        ];
    }

    /**
     * Approve a pending payment, update customer bills, record financial income, and audit log.
     */
    public function approvePayment(Payment $payment, User $verifier, ?string $adminNotes = null): bool
    {
        if (! $payment->isPending()) {
            throw new \RuntimeException('Payment is not in pending status and cannot be processed again.');
        }

        return DB::transaction(function () use ($payment, $verifier, $adminNotes) {
            $payment->update([
                'status' => 'approved',
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'notes' => $adminNotes ? ($payment->notes ? $payment->notes."\n".$adminNotes : $adminNotes) : $payment->notes,
            ]);

            $amountRemaining = (float) $payment->amount;

            // If a specific bill is linked
            if ($payment->bill_id) {
                $bill = Bill::find($payment->bill_id);
                if ($bill) {
                    $applyAmount = min($amountRemaining, (float) $bill->due_amount);
                    $bill->paid_amount = (float) $bill->paid_amount + $applyAmount;
                    $bill->due_amount = max(0.00, (float) $bill->payable_amount - (float) $bill->paid_amount);
                    $bill->status = ($bill->due_amount <= 0.00) ? 'paid' : 'partial';
                    $bill->save();

                    // If this bill carried forward previous due, also credit the prior unpaid bills
                    if ($bill->previous_due > 0 && $applyAmount > 0) {
                        $priorAmountToApply = min($applyAmount, (float) $bill->previous_due);
                        $priorBills = Bill::where('customer_id', $bill->customer_id)
                            ->where('billing_month', '<', $bill->billing_month)
                            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                            ->orderBy('billing_month', 'asc')
                            ->get();

                        foreach ($priorBills as $priorBill) {
                            if ($priorAmountToApply <= 0) {
                                break;
                            }
                            $pApply = min($priorAmountToApply, (float) $priorBill->due_amount);
                            $priorBill->paid_amount = (float) $priorBill->paid_amount + $pApply;
                            $priorBill->due_amount = max(0.00, (float) $priorBill->payable_amount - (float) $priorBill->paid_amount);
                            $priorBill->status = ($priorBill->due_amount <= 0.00) ? 'paid' : 'partial';
                            $priorBill->save();
                            $priorAmountToApply -= $pApply;
                        }
                    }

                    $amountRemaining -= $applyAmount;
                }
            }

            // If any amount remains and NO specific bill was linked, apply to oldest unpaid bills
            if ($amountRemaining > 0 && empty($payment->bill_id)) {
                $unpaidBills = Bill::where('customer_id', $payment->customer_id)
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->orderBy('billing_month', 'asc')
                    ->lockForUpdate()
                    ->get();

                foreach ($unpaidBills as $unpaidBill) {
                    if ($amountRemaining <= 0) {
                        break;
                    }

                    $apply = min($amountRemaining, max(0.00, (float) $unpaidBill->due_amount));
                    if ($apply > 0) {
                        $unpaidBill->paid_amount = (float) $unpaidBill->paid_amount + $apply;
                        $unpaidBill->due_amount = max(0.00, (float) $unpaidBill->payable_amount - (float) $unpaidBill->paid_amount);
                        $unpaidBill->status = ($unpaidBill->due_amount <= 0.00) ? 'paid' : 'partial';
                        $unpaidBill->save();

                        $amountRemaining -= $apply;
                    }
                }
            }

            // Customer advance credit allocation for remaining amount
            $customer = Customer::where('id', $payment->customer_id)->lockForUpdate()->firstOrFail();
            if ($amountRemaining > 0) {
                $alreadyCredited = CustomerCreditTransaction::where('payment_id', $payment->id)
                    ->where('type', 'credit')
                    ->exists();

                if (! $alreadyCredited) {
                    $oldCredit = (float) ($customer->credit_balance ?? 0.00);
                    $newCredit = round($oldCredit + $amountRemaining, 2);

                    $customer->credit_balance = $newCredit;
                    $customer->save();

                    CustomerCreditTransaction::create([
                        'customer_id' => $customer->id,
                        'payment_id' => $payment->id,
                        'bill_id' => null,
                        'type' => 'credit',
                        'amount' => $amountRemaining,
                        'balance_before' => $oldCredit,
                        'balance_after' => $newCredit,
                        'reference' => $payment->transaction_id ?: $payment->payment_number,
                        'notes' => "Advance credit from payment #{$payment->payment_number}",
                        'created_by' => $verifier->id,
                    ]);
                }
            }

            // Synchronize customer's account balance
            $customer->syncBalance();

            // Record income in financial ledger (idempotent duplicate prevention, and never for credit applications)
            if ($payment->payment_method !== 'account_credit') {
                $existingTxn = FinancialTransaction::where('payment_id', $payment->id)->first();
                if (! $existingTxn) {
                    $subscriptionCategory = FinancialCategory::where('name', 'Customer Subscription')
                        ->where('type', 'income')
                        ->first();

                    if (! $subscriptionCategory) {
                        $subscriptionCategory = FinancialCategory::create([
                            'name' => 'Customer Subscription',
                            'type' => 'income',
                            'description' => 'Monthly internet bill collections from subscribers',
                            'is_system' => true,
                        ]);
                    }

                    FinancialTransaction::create([
                        'transaction_number' => FinancialTransaction::generateTransactionNumber('income'),
                        'category_id' => $subscriptionCategory->id,
                        'type' => 'income',
                        'customer_id' => $payment->customer_id,
                        'payment_id' => $payment->id,
                        'amount' => $payment->amount,
                        'transaction_date' => $payment->payment_date ?: now()->toDateString(),
                        'payment_method' => $payment->payment_method,
                        'reference' => $payment->transaction_id ?: $payment->payment_number,
                        'description' => "Subscription payment received via {$payment->payment_method} for {$customer->full_name} ({$customer->customer_code})",
                        'created_by' => $verifier->id,
                    ]);
                }
            }

            // Audit Log
            AuditLog::log(
                'approve_payment',
                'Payment',
                $payment->id,
                ['status' => 'pending'],
                ['status' => 'approved', 'amount' => $payment->amount, 'method' => $payment->payment_method],
                "Approved payment #{$payment->payment_number} of ৳{$payment->amount} ({$payment->payment_method}) for {$customer->full_name}",
                $verifier->id
            );

            // Update customer subscription expiry safely and idempotently
            $subService = app(SubscriptionDateService::class);
            $subService->updateExpiryOnPayment($payment);

            // Safe service restoration if customer was suspended or expired and balance is cleared
            if (in_array($customer->status, ['suspended', 'expired']) && $customer->calculateTotalDue() <= 0) {
                $customer->update(['status' => 'active']);
                if ($customer->user && $customer->user->status !== 'active') {
                    $customer->user->update(['status' => 'active']);
                }

                try {
                    $networkService = app(CustomerNetworkService::class);
                    $networkService->restoreSubscriber($customer, $verifier->id);
                } catch (\Throwable $e) {
                    Log::warning("Network restoration skipped or deferred for customer {$customer->id}: {$e->getMessage()}");
                }

                try {
                    $this->smsService?->sendEvent('service_restored', $customer);
                    if ($this->notificationService && $customer->user) {
                        $this->notificationService->notifyCustomer(
                            $customer->user,
                            'Service Restored',
                            'Your internet service has been restored upon payment verification.',
                            'general',
                            route('customer.dashboard')
                        );
                    }
                } catch (\Throwable $e) {
                    Log::warning("Service restored notification/SMS skipped: {$e->getMessage()}");
                }
            }

            // Safe subscriber notification & SMS
            if ($this->notificationService && $customer->user) {
                $this->notificationService->notifyCustomer(
                    $customer->user,
                    'Payment Approved',
                    "Your payment #{$payment->payment_number} of ৳".number_format($payment->amount, 2).' has been verified and approved.',
                    'billing',
                    route('customer.payments.index')
                );
            }

            if ($this->smsService) {
                $this->smsService->sendEvent('payment_approved', $customer, [
                    'payment_amount' => $payment->amount,
                    'due_amount' => $customer->calculateTotalDue(),
                ]);
            }

            return true;
        });
    }

    /**
     * Reject a pending payment with a mandatory reason.
     */
    public function rejectPayment(Payment $payment, User $verifier, string $rejectionReason, ?string $adminNotes = null): bool
    {
        if (! $payment->isPending()) {
            throw new \RuntimeException('Payment is not in pending status and cannot be modified.');
        }

        return DB::transaction(function () use ($payment, $verifier, $rejectionReason, $adminNotes) {
            $payment->update([
                'status' => 'rejected',
                'rejection_reason' => $rejectionReason,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'notes' => $adminNotes ? ($payment->notes ? $payment->notes."\n".$adminNotes : $adminNotes) : $payment->notes,
            ]);

            // Audit Log
            AuditLog::log(
                'reject_payment',
                'Payment',
                $payment->id,
                ['status' => 'pending'],
                ['status' => 'rejected', 'reason' => $rejectionReason],
                "Rejected payment #{$payment->payment_number} for {$payment->customer->full_name}. Reason: {$rejectionReason}",
                $verifier->id
            );

            // Safe subscriber notification & SMS
            if ($this->notificationService && $payment->customer->user) {
                $this->notificationService->notifyCustomer(
                    $payment->customer->user,
                    'Payment Verification Rejected',
                    "Your payment #{$payment->payment_number} could not be verified: {$rejectionReason}",
                    'billing',
                    route('customer.payments.index')
                );
            }

            if ($this->smsService) {
                $this->smsService->sendEvent('payment_rejected', $payment->customer, [
                    'payment_amount' => $payment->amount,
                ]);
            }

            return true;
        });
    }

    /**
     * Automatically apply available subscriber credit balance to an invoice.
     * Database-transaction safe, idempotent, prevents overpayment & double income.
     */
    public function applyCustomerCreditToBill(Bill $bill, ?int $userId = null): float
    {
        return DB::transaction(function () use ($bill, $userId) {
            $bill = Bill::where('id', $bill->id)->lockForUpdate()->firstOrFail();
            $customer = Customer::where('id', $bill->customer_id)->lockForUpdate()->firstOrFail();

            $availableCredit = (float) ($customer->credit_balance ?? 0.00);
            $dueAmount = (float) $bill->due_amount;

            if ($availableCredit <= 0.00 || $dueAmount <= 0.00) {
                return 0.00;
            }

            $creditToApply = min($availableCredit, $dueAmount);
            if ($creditToApply <= 0.00) {
                return 0.00;
            }

            // Deduct from subscriber credit balance
            $oldCredit = $availableCredit;
            $newCredit = max(0.00, round($oldCredit - $creditToApply, 2));
            $customer->credit_balance = $newCredit;
            $customer->save();

            // Settle bill
            $bill->paid_amount = (float) $bill->paid_amount + $creditToApply;
            $bill->due_amount = max(0.00, (float) $bill->payable_amount - (float) $bill->paid_amount);
            $bill->status = ($bill->due_amount <= 0.00) ? 'paid' : 'partial';
            $bill->save();

            // Record debit transaction in customer credit ledger
            $creditTxn = CustomerCreditTransaction::create([
                'customer_id' => $customer->id,
                'bill_id' => $bill->id,
                'payment_id' => null,
                'type' => 'debit',
                'amount' => $creditToApply,
                'balance_before' => $oldCredit,
                'balance_after' => $newCredit,
                'reference' => $bill->bill_number,
                'notes' => 'Applied ৳'.number_format($creditToApply, 2)." account credit to invoice #{$bill->bill_number}",
                'created_by' => $userId,
            ]);

            // Create an approved Payment record for invoice history visibility
            // (DOES NOT generate FinancialTransaction income entry to prevent duplicate income)
            $payment = Payment::create([
                'payment_number' => Payment::generatePaymentNumber(),
                'customer_id' => $customer->id,
                'bill_id' => $bill->id,
                'amount' => $creditToApply,
                'payment_method' => 'account_credit',
                'transaction_id' => $creditTxn->transaction_number,
                'payment_date' => now()->toDateString(),
                'billing_month' => $bill->billing_month,
                'notes' => "Settlement via subscriber advance account credit for invoice #{$bill->bill_number}",
                'status' => 'approved',
                'verified_by' => $userId,
                'verified_at' => now(),
                'created_by' => $userId,
            ]);

            // Link payment to credit transaction
            $creditTxn->update(['payment_id' => $payment->id]);

            // Synchronize customer outstanding due balance
            $customer->syncBalance();

            // Audit log
            AuditLog::log(
                'apply_account_credit',
                'Bill',
                $bill->id,
                ['credit_balance_before' => $oldCredit, 'bill_due_before' => $dueAmount],
                ['applied_credit' => $creditToApply, 'credit_balance_after' => $newCredit, 'bill_due_after' => $bill->due_amount],
                'Applied ৳'.number_format($creditToApply, 2)." account credit to bill #{$bill->bill_number} for {$customer->full_name}",
                $userId
            );

            return $creditToApply;
        });
    }

    /**
     * Reconcile subscriber advance credits from approved payments that were not fully applied to invoices.
     * Completely idempotent, transaction-safe, and does not create duplicate ledger or income records.
     */
    public function reconcileCustomerCredits(?Customer $targetCustomer = null): array
    {
        $customers = $targetCustomer ? collect([$targetCustomer]) : Customer::all();
        $reconciledCount = 0;
        $totalCreditReconciled = 0.00;

        foreach ($customers as $customer) {
            DB::transaction(function () use ($customer, &$reconciledCount, &$totalCreditReconciled) {
                $customer = Customer::where('id', $customer->id)->lockForUpdate()->first();
                if (! $customer) {
                    return;
                }

                $payments = Payment::where('customer_id', $customer->id)
                    ->where('status', 'approved')
                    ->where('payment_method', '!=', 'account_credit')
                    ->orderBy('id', 'asc')
                    ->get();

                $bills = Bill::where('customer_id', $customer->id)
                    ->orderBy('billing_month', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();

                $billRemaining = [];
                foreach ($bills as $b) {
                    $billRemaining[$b->id] = (float) $b->payable_amount;
                }

                foreach ($payments as $p) {
                    $rem = (float) $p->amount;

                    if ($p->bill_id && isset($billRemaining[$p->bill_id])) {
                        $applied = min($rem, $billRemaining[$p->bill_id]);
                        $billRemaining[$p->bill_id] -= $applied;
                        $rem -= $applied;
                    }

                    if ($rem > 0) {
                        foreach ($bills as $b) {
                            if ($rem <= 0) {
                                break;
                            }
                            if (($billRemaining[$b->id] ?? 0) > 0) {
                                $applied = min($rem, $billRemaining[$b->id]);
                                $billRemaining[$b->id] -= $applied;
                                $rem -= $applied;
                            }
                        }
                    }

                    $unapplied = round($rem, 2);
                    if ($unapplied > 0) {
                        $existing = CustomerCreditTransaction::where('payment_id', $p->id)
                            ->where('type', 'credit')
                            ->exists();

                        if (! $existing) {
                            $oldCredit = (float) ($customer->credit_balance ?? 0.00);
                            $newCredit = round($oldCredit + $unapplied, 2);
                            $customer->credit_balance = $newCredit;
                            $customer->save();

                            CustomerCreditTransaction::create([
                                'customer_id' => $customer->id,
                                'payment_id' => $p->id,
                                'bill_id' => null,
                                'type' => 'credit',
                                'amount' => $unapplied,
                                'balance_before' => $oldCredit,
                                'balance_after' => $newCredit,
                                'reference' => $p->transaction_id ?: $p->payment_number,
                                'notes' => "Reconciled advance credit from payment #{$p->payment_number}",
                                'created_by' => $p->verified_by ?? $p->created_by,
                            ]);

                            $reconciledCount++;
                            $totalCreditReconciled += $unapplied;
                        }
                    }
                }

                // Settle credit balance = sum(credit) - sum(debit)
                $netCredit = CustomerCreditTransaction::where('customer_id', $customer->id)->where('type', 'credit')->sum('amount')
                    - CustomerCreditTransaction::where('customer_id', $customer->id)->where('type', 'debit')->sum('amount');

                $customer->credit_balance = max(0.00, round($netCredit, 2));
                $customer->save();
            });
        }

        return [
            'customers_checked' => $customers->count(),
            'credits_created' => $reconciledCount,
            'total_credit_reconciled' => $totalCreditReconciled,
        ];
    }
}
