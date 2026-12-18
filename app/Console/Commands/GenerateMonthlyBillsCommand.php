<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\BillingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Console\Command;

class GenerateMonthlyBillsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:generate-monthly {--month= : The billing month in YYYY-MM format} {--tenant= : Optional tenant ID or slug}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate monthly bills for all active internet subscribers across active tenants';

    /**
     * Execute the console command.
     */
    public function handle(BillingService $billingService, TenantContext $tenantContext): int
    {
        $month = $this->option('month') ?: date('Y-m');
        $tenantOpt = $this->option('tenant');

        if ($tenantOpt) {
            $tenants = Tenant::where('id', $tenantOpt)->orWhere('slug', $tenantOpt)->get();
        } else {
            $tenants = Tenant::where('status', 'active')->get();
        }

        if ($tenants->isEmpty()) {
            $this->warn('No matching active tenant(s) found.');

            return Command::SUCCESS;
        }

        $this->info("Generating monthly bills for period: {$month} across {$tenants->count()} tenant(s)...");

        foreach ($tenants as $tenant) {
            $tenantContext->runInTenantContext($tenant, function () use ($billingService, $month, $tenant) {
                $this->line("Processing tenant: [{$tenant->id}] {$tenant->name}...");
                $result = $billingService->generateMonthlyBills($month);
                $this->info("  ✓ Created: {$result['created']}, Skipped: {$result['skipped']}, Billed: ৳".number_format($result['total_billed'], 2));
            });
        }

        return Command::SUCCESS;
    }
}
