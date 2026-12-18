<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\Billing\SubscriptionDateService;
use Illuminate\Console\Command;

class RepairCustomerDatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:repair-dates {--dry-run : Check for inconsistent customer dates without applying updates}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely detect and repair inconsistent customer subscription and expiry dates (e.g. expiry < connection date)';

    /**
     * Execute the console command.
     */
    public function handle(SubscriptionDateService $subscriptionDateService): int
    {
        $this->info('Scanning customer database for date anomalies (e.g. expiry_date < connection_date)...');

        $inconsistentCustomers = Customer::whereNotNull('connection_date')
            ->whereNotNull('expiry_date')
            ->whereColumn('expiry_date', '<', 'connection_date')
            ->get();

        if ($inconsistentCustomers->isEmpty()) {
            $this->info('✓ All customer dates are consistent. No repairs required.');

            return Command::SUCCESS;
        }

        $this->warn("Found {$inconsistentCustomers->count()} customer(s) with inconsistent date records:");

        foreach ($inconsistentCustomers as $c) {
            $this->line("  - [{$c->customer_code}] {$c->full_name}: connection={$c->connection_date->toDateString()}, expiry={$c->expiry_date->toDateString()}");
        }

        if ($this->option('dry-run')) {
            $this->info('Dry-run mode: No modifications made to database.');

            return Command::SUCCESS;
        }

        $repaired = $subscriptionDateService->repairInconsistentCustomerDates();

        $this->info("✓ Successfully repaired {$inconsistentCustomers->count()} customer date record(s):");
        foreach ($repaired as $r) {
            $this->line("  - [{$r['customer_code']}] {$r['old_expiry']} -> {$r['new_expiry']} ({$r['reason']})");
        }

        return Command::SUCCESS;
    }
}
