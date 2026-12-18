<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Tenant;
use App\Services\BillingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Console\Command;

class ReconcileCustomerCreditsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:reconcile-credits {--customer= : Optional customer code or ID to reconcile} {--tenant= : Optional tenant ID or slug}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Idempotently reconcile unapplied advance payments into subscriber account credits';

    /**
     * Execute the console command.
     */
    public function handle(BillingService $billingService, TenantContext $tenantContext): int
    {
        $tenantOpt = $this->option('tenant');
        $customerOpt = $this->option('customer');

        if ($tenantOpt) {
            $tenants = Tenant::where('id', $tenantOpt)->orWhere('slug', $tenantOpt)->get();
        } else {
            $tenants = Tenant::where('status', 'active')->get();
        }

        if ($tenants->isEmpty()) {
            $this->warn('No active tenant(s) found.');

            return 0;
        }

        foreach ($tenants as $tenant) {
            $tenantContext->runInTenantContext($tenant, function () use ($billingService, $customerOpt, $tenant) {
                $targetCustomer = null;
                if ($customerOpt) {
                    $targetCustomer = Customer::where('id', $customerOpt)
                        ->orWhere('customer_code', $customerOpt)
                        ->first();

                    if (! $targetCustomer) {
                        return;
                    }
                }

                $this->info("Reconciling credits for Tenant [{$tenant->id}] {$tenant->name}...");
                $result = $billingService->reconcileCustomerCredits($targetCustomer);
                $this->info("  ✓ Checked: {$result['customers_checked']}, Credits: {$result['credits_created']}, Total: ৳".number_format($result['total_credit_reconciled'], 2));
            });
        }

        return 0;
    }
}
