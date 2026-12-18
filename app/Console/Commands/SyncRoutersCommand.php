<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Console\Command;

class SyncRoutersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'routers:sync';

    /**
     * The console command aliases.
     *
     * @var array
     */
    protected $aliases = ['network:sync-routers'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Poll active MikroTik routers to test API connectivity, CPU load, and uptime';

    /**
     * Maximum connection attempts per router before persisting Offline status.
     * A retry absorbs transient blips (brief TCP timeout, NAT expiry) without
     * permanently latching the router as Offline for the full sync interval.
     */
    protected int $maxAttempts = 2;

    /**
     * Seconds to wait between retry attempts.
     */
    protected int $retryPauseSeconds = 3;

    /**
     * Execute the console command.
     */
    public function handle(RouterConnectionService $connectionService): int
    {
        $routers = Router::active()->get();

        if ($routers->isEmpty()) {
            $this->line('No active MikroTik routers found in database.');

            return Command::SUCCESS;
        }

        $this->info("Testing connection to {$routers->count()} active router(s)...");

        $tenantContext = app(TenantContext::class);

        foreach ($routers as $router) {
            $tenantContext->runInTenantContext($router->tenant_id ?: 1, function () use ($connectionService, $router) {
                $res = null;

                for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
                    $persistOnFail = ($attempt === $this->maxAttempts);

                    $connectionService->forgetClient($router->id);

                    $res = $connectionService->testConnection($router, $persistOnFail);

                    if ($res['success']) {
                        break;
                    }

                    if ($attempt < $this->maxAttempts) {
                        $this->warn("  ↺ Attempt {$attempt} failed for {$router->name}. Retrying in {$this->retryPauseSeconds}s...");
                        sleep($this->retryPauseSeconds);
                    }
                }

                if ($res['success']) {
                    $this->info("✓ [ONLINE]  {$router->name} ({$router->ip_address}) - CPU: {$router->cpu_load}%, Uptime: {$router->uptime}");
                } else {
                    $this->warn("✗ [OFFLINE] {$router->name} ({$router->ip_address}) - Error: {$res['message']}");
                }
            });
        }

        return Command::SUCCESS;
    }
}
