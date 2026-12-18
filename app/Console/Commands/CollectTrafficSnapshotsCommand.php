<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\MikroTik\NetworkMonitoringService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Console\Command;

class CollectTrafficSnapshotsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'network:collect-traffic';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Capture live interface traffic rates and session snapshots into database for real network graphing';

    /**
     * Execute the console command.
     */
    public function handle(NetworkMonitoringService $monitoringService): int
    {
        $routers = Router::active()->get();

        if ($routers->isEmpty()) {
            $this->line('No active MikroTik routers available to capture snapshots.');

            return Command::SUCCESS;
        }

        $count = 0;
        $tenantContext = app(TenantContext::class);

        foreach ($routers as $router) {
            $snap = $tenantContext->runInTenantContext($router->tenant_id ?: 1, function () use ($monitoringService, $router) {
                return $monitoringService->collectSnapshot($router);
            });
            if ($snap) {
                $count++;
            }
        }

        $this->info("✓ Captured {$count} traffic snapshot(s) from online routers.");

        return Command::SUCCESS;
    }
}
