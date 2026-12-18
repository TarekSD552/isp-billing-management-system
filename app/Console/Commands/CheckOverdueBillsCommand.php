<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\BillingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Console\Command;

class CheckOverdueBillsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:check-overdue {--only-bills : Only update overdue bills status without processing customer expirations or auto-suspensions} {--tenant= : Optional tenant ID or slug}';

    /**
     * Console command aliases.
     *
     * @var array
     */
    protected $aliases = ['billing:process-expiry', 'billing:process-suspension'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Detect overdue bills, process subscriber expirations, and perform automated suspensions/restorations';

    /**
     * Execute the console command.
     */
    public function handle(BillingService $billingService, TenantContext $tenantContext): int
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

        $this->info("Scanning for overdue bills across {$tenants->count()} tenant(s)...");

        foreach ($tenants as $tenant) {
            $tenantContext->runInTenantContext($tenant, function () use ($billingService, $tenant) {
                $this->line("Tenant [{$tenant->id}] {$tenant->name}:");
                if ($this->option('only-bills')) {
                    $count = $billingService->checkOverdueBills();
                    $this->info("  ✓ Marked {$count} bill(s) as overdue.");

                    return;
                }

                $result = $billingService->processExpiriesAndSuspensions();
                $this->info('  ✓ Automation processing completed:');
                $this->line("    - Marked Overdue Bills: {$result['overdue_bills']}");
                $this->line("    - Expired Subscribers: {$result['expired_customers']}");
                $this->line("    - Suspended Subscribers: {$result['suspended_customers']}");
                $this->line("    - Auto-Restored Subscribers: {$result['restored_customers']}");
            });
        }

        return Command::SUCCESS;
    }
}
