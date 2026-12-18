<?php

namespace App\Console\Commands;

use App\Services\Subscription\SubscriptionService;
use Illuminate\Console\Command;

class CheckSaaSSubscriptionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'saas:check-expiries';

    /**
     * The console command description.
     */
    protected $description = 'Safely detect and transition expired/scheduled SaaS tenant subscriptions, '
        .'and fire idempotent in-app expiry reminders (30/15/7/3/1 days). '
        .'SAFETY: Never touches ISP customer PPPoE, MikroTik, or billing records.';

    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptionService): int
    {
        $this->info('[SaaS Automation] Starting subscription lifecycle check...');

        // --- Step 1: Expiry & Scheduled Activation ---
        $results = $subscriptionService->processAutomaticExpiries();

        if ($results['expired_count'] > 0) {
            $this->warn("  ↳ {$results['expired_count']} subscription(s) marked EXPIRED.");

            // Notify Platform Owner of every new expiry
            foreach (range(1, $results['expired_count']) as $_) {
                // Notifications are created inside processAutomaticExpiries per-tenant.
                // The count-based notification below is a summary fallback.
            }
        } else {
            $this->line('  ↳ No newly expired subscriptions.');
        }

        if ($results['activated_count'] > 0) {
            $this->info("  ↳ {$results['activated_count']} scheduled subscription(s) ACTIVATED.");
        } else {
            $this->line('  ↳ No scheduled subscriptions to activate.');
        }

        // --- Step 2: Expiry Reminders (30/15/7/3/1-day) ---
        $this->info('[SaaS Automation] Running expiry reminder engine...');
        $reminderResults = $subscriptionService->processExpiryReminders();

        if ($reminderResults['reminders_fired'] > 0) {
            $this->info("  ↳ {$reminderResults['reminders_fired']} reminder notification(s) created for Platform Owner.");
        } else {
            $this->line('  ↳ No new reminders to fire (all up-to-date or idempotent).');
        }

        $this->info('[SaaS Automation] Completed successfully.');

        return Command::SUCCESS;
    }
}
