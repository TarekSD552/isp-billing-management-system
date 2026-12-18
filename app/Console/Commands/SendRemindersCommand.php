<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\SmsLog;
use App\Models\Tenant;
use App\Services\Notification\NotificationService;
use App\Services\Sms\SmsService;
use App\Services\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:send-reminders {--type=all : Reminder category: all, due, upcoming_due, expiry} {--tenant= : Optional tenant ID or slug}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch idempotent upcoming due, due balance, and package expiry reminders via SMS and In-App notifications';

    /**
     * Execute the console command.
     */
    public function handle(SmsService $smsService, NotificationService $notificationService, TenantContext $tenantContext): int
    {
        $tenantOpt = $this->option('tenant');

        if ($tenantOpt) {
            $tenants = Tenant::where('id', $tenantOpt)->orWhere('slug', $tenantOpt)->get();
        } else {
            $tenants = Tenant::where('status', 'active')->get();
        }

        if ($tenants->isEmpty()) {
            $this->warn('No active tenant(s) found.');

            return Command::SUCCESS;
        }

        $type = $this->option('type') ?: 'all';
        $today = Carbon::today('Asia/Dhaka')->toDateString();

        foreach ($tenants as $tenant) {
            $tenantContext->runInTenantContext($tenant, function () use ($smsService, $notificationService, $tenant, $type, $today) {
                $this->info("Processing reminders for Tenant [{$tenant->id}] {$tenant->name}...");
                $dueSent = 0;
                $dueSkipped = 0;
                $upcomingDueSent = 0;
                $upcomingDueSkipped = 0;
                $expirySent = 0;
                $expirySkipped = 0;

                // 1. Process Upcoming Due Reminders (X days before invoice due date)
                if (in_array($type, ['all', 'upcoming_due'])) {
                    $reminderDays = (int) setting('reminder_days_before_due', 2);
                    $targetDueDate = Carbon::today('Asia/Dhaka')->addDays($reminderDays)->toDateString();

                    $this->info("Scanning for subscribers with bills due in {$reminderDays} days ({$targetDueDate})...");

                    $upcomingDueBills = Bill::whereIn('status', ['unpaid', 'partial'])
                        ->where('due_date', '>=', $today)
                        ->where('due_date', '<=', $targetDueDate)
                        ->with(['customer.user', 'customer.package'])
                        ->get();

                    foreach ($upcomingDueBills as $bill) {
                        $customer = $bill->customer;
                        if (! $customer || (float) $customer->balance <= 0) {
                            continue;
                        }

                        // Idempotency check: avoid duplicate upcoming due reminders on the same day
                        $alreadySentToday = SmsLog::where('customer_id', $customer->id)
                            ->where('event_type', 'upcoming_due')
                            ->whereDate('created_at', $today)
                            ->exists();

                        if ($alreadySentToday) {
                            $upcomingDueSkipped++;

                            continue;
                        }

                        try {
                            $smsService->sendEvent('due_reminder', $customer, [
                                'due_amount' => $customer->balance,
                                'due_date' => $bill->due_date?->format('d M, Y') ?? date('d M, Y'),
                                'bill_amount' => $bill->due_amount,
                            ]);

                            if ($customer->user) {
                                $notificationService->notifyCustomer(
                                    $customer->user,
                                    'Upcoming Bill Due Date',
                                    "Dear {$customer->full_name}, your internet bill #{$bill->bill_number} of ৳".number_format((float) $bill->due_amount, 2)." is due on {$bill->due_date?->format('d M, Y')}. Please clear dues to ensure uninterrupted service.",
                                    'billing',
                                    route('customer.bills.show', $bill)
                                );
                            }

                            // Record an idempotent event flag in SmsLog if not sent by sendEvent
                            SmsLog::firstOrCreate([
                                'customer_id' => $customer->id,
                                'event_type' => 'upcoming_due',
                                'recipient_phone' => $customer->phone,
                            ], [
                                'message' => "Upcoming due reminder for bill #{$bill->bill_number}",
                                'status' => 'sent',
                            ]);

                            $upcomingDueSent++;
                        } catch (\Throwable $e) {
                            Log::warning("Upcoming due reminder failed for customer #{$customer->id}: {$e->getMessage()}");
                        }
                    }

                    $this->line("  ✓ Upcoming due notices: {$upcomingDueSent} dispatched, {$upcomingDueSkipped} skipped (already sent today).");
                }

                // 2. Process Due Balance Reminders (Overdue balances)
                if (in_array($type, ['all', 'due'])) {
                    $this->info('Scanning for subscribers with overdue balances...');

                    $dueCustomers = Customer::whereIn('status', ['active', 'suspended', 'expired'])
                        ->where('balance', '>', 0)
                        ->with(['user', 'package'])
                        ->get();

                    foreach ($dueCustomers as $customer) {
                        // Idempotency check: avoid multiple due reminders in the same calendar day
                        $alreadySentToday = SmsLog::where('customer_id', $customer->id)
                            ->where('event_type', 'due_reminder')
                            ->whereDate('created_at', $today)
                            ->exists();

                        if ($alreadySentToday) {
                            $dueSkipped++;

                            continue;
                        }

                        try {
                            $smsService->sendEvent('due_reminder', $customer, [
                                'due_amount' => $customer->balance,
                            ]);

                            if ($customer->user) {
                                $notificationService->notifyCustomer(
                                    $customer->user,
                                    'Overdue Balance Reminder',
                                    "Dear {$customer->full_name}, your balance of ৳".number_format((float) $customer->balance, 2).' is overdue. Please clear dues to avoid service interruption.',
                                    'billing',
                                    route('customer.bills.index')
                                );
                            }

                            $dueSent++;
                        } catch (\Throwable $e) {
                            Log::warning("Due reminder dispatch failed for customer #{$customer->id}: {$e->getMessage()}");
                        }
                    }

                    $this->line("  ✓ Due reminders: {$dueSent} dispatched, {$dueSkipped} skipped (already sent today).");
                }

                // 3. Process Upcoming Expiry Reminders (Within next 3 days)
                if (in_array($type, ['all', 'expiry'])) {
                    $this->info('Scanning for subscribers nearing expiration...');

                    $threeDaysLater = Carbon::today('Asia/Dhaka')->addDays(3)->toDateString();

                    $expiringCustomers = Customer::whereIn('status', ['active', 'expired'])
                        ->whereNotNull('expiry_date')
                        ->where('expiry_date', '>=', $today)
                        ->where('expiry_date', '<=', $threeDaysLater)
                        ->where('balance', '>', 0)
                        ->with(['user', 'package'])
                        ->get();

                    foreach ($expiringCustomers as $customer) {
                        // Idempotency check: avoid duplicate expiry reminders on the same day
                        $alreadySentToday = SmsLog::where('customer_id', $customer->id)
                            ->where('event_type', 'upcoming_expiry')
                            ->whereDate('created_at', $today)
                            ->exists();

                        if ($alreadySentToday) {
                            $expirySkipped++;

                            continue;
                        }

                        try {
                            $smsService->sendEvent('upcoming_expiry', $customer, [
                                'expiry_date' => $customer->expiry_date?->format('d M, Y') ?? date('d M, Y'),
                                'bill_amount' => $customer->effective_monthly_bill,
                                'due_amount' => $customer->balance,
                            ]);

                            if ($customer->user) {
                                $notificationService->notifyCustomer(
                                    $customer->user,
                                    'Plan Expiry Notice',
                                    "Dear {$customer->full_name}, your internet plan expires on {$customer->expiry_date?->format('d M, Y')}. Please renew your plan to ensure uninterrupted connectivity.",
                                    'billing',
                                    route('customer.bills.index')
                                );
                            }

                            $expirySent++;
                        } catch (\Throwable $e) {
                            Log::warning("Expiry reminder dispatch failed for customer #{$customer->id}: {$e->getMessage()}");
                        }
                    }

                    $this->line("  ✓ Expiry notices: {$expirySent} dispatched, {$expirySkipped} skipped (already sent today).");
                }
            });
        }

        $this->info('✓ Reminder processing completed successfully.');

        return Command::SUCCESS;
    }
}
