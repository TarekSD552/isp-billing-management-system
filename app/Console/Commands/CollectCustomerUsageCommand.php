<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Router;
use App\Services\MikroTik\CustomerUsageService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Console\Command;

class CollectCustomerUsageCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'network:collect-customer-usage {--router= : Specific MikroTik router ID to poll} {--customer= : Specific Customer ID or Code to poll}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Capture persistent PPPoE customer interface byte counters from online MikroTik routers and calculate usage deltas';

    /**
     * Execute the console command.
     */
    public function handle(CustomerUsageService $usageService): int
    {
        $tenantContext = app(TenantContext::class);
        $customerId = $this->option('customer');
        $routerId = $this->option('router');

        if ($customerId) {
            $customer = Customer::withoutTenant()
                ->where('id', $customerId)
                ->orWhere('customer_code', $customerId)
                ->first();

            if (! $customer) {
                $this->error("Customer '{$customerId}' not found.");

                return Command::FAILURE;
            }

            $this->info("Polling usage for subscriber: {$customer->code} ({$customer->pppoe_username})...");
            $result = $tenantContext->runInTenantContext($customer->tenant_id ?: 1, function () use ($usageService, $customer) {
                return $usageService->collectForCustomer($customer);
            });

            if ($result['success']) {
                $this->info("✓ {$result['message']}");
            } else {
                $this->warn("⚠ {$result['message']}");
            }

            return Command::SUCCESS;
        }

        if ($routerId) {
            $router = Router::withoutTenant()->find($routerId);
            if (! $router) {
                $this->error("Router ID #{$routerId} not found.");

                return Command::FAILURE;
            }

            $this->info("Polling customer usage from router: {$router->name} ({$router->ip_address})...");
            $result = $tenantContext->runInTenantContext($router->tenant_id ?: 1, function () use ($usageService, $router) {
                return $usageService->collectFromRouter($router);
            });

            if ($result['success']) {
                $this->info("✓ {$result['message']}");
            } else {
                $this->warn("⚠ {$result['message']}");
            }

            return Command::SUCCESS;
        }

        $this->info('Starting periodic customer internet usage collection from all active routers...');
        $summary = $usageService->collectAllActiveRouters();

        $this->info("✓ Polled {$summary['total_routers']} router(s). Processed {$summary['total_processed']} subscriber usage delta(s).");

        return Command::SUCCESS;
    }
}
