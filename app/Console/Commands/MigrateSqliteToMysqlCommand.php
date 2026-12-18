<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MigrateSqliteToMysqlCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'isp:migrate-sqlite-to-mysql
                            {--source=sqlite : The source database connection name}
                            {--destination=mysql : The destination database connection name}
                            {--chunk=250 : Chunk size for transferring records}
                            {--force : Overwrite/truncate destination tables if they already contain data}
                            {--mode=clean : Transfer mode: clean (truncate target with --force), upsert (update existing or insert new), or skip (skip existing records)}
                            {--dry-run : Simulate transfer and inspect counts without inserting into destination}
                            {--verify : Automatically run verification after migration}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely transfer all data from SQLite to MySQL/MariaDB preserving IDs, timestamps, and relationships';

    /**
     * Ephemeral / runtime framework tables that should never be copied to production.
     *
     * @var array<int, string>
     */
    protected array $runtimeTables = [
        'cache',
        'cache_locks',
        'sessions',
        'jobs',
        'job_batches',
        'failed_jobs',
        'password_reset_tokens',
    ];

    /**
     * Ordered business tables respecting foreign key hierarchy.
     *
     * @var array<int, string>
     */
    protected array $tableOrder = [
        // 1. Migrations & Users
        'migrations',
        'users',

        // 2. Roles, Permissions, Global Settings
        'roles',
        'permissions',
        'permission_role',
        'role_user',
        'settings',

        // 3. Network Infrastructure & Areas
        'areas',
        'packages',
        'routers',
        'router_traffic_snapshots',
        'olts',
        'olt_pon_ports',
        'onus',

        // 4. Customers & Subscribers
        'customers',

        // 5. Field Operations & Support
        'technician_profiles',
        'installations',
        'complaint_categories',
        'complaints',
        'complaint_replies',

        // 6. Billing, Payments & Accounting
        'bills',
        'payments',
        'customer_credit_transactions',
        'financial_categories',
        'financial_transactions',

        // 7. Inventory & Assets
        'inventory_items',
        'inventory_transactions',
        'equipment_assignments',

        // 8. Notifications, Logs & Requests
        'system_notifications',
        'sms_logs',
        'package_change_requests',
        'audit_logs',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $sourceConn = (string) $this->option('source');
        $destConn = (string) $this->option('destination');
        $chunkSize = max(50, (int) $this->option('chunk'));
        $force = (bool) $this->option('force');
        $mode = strtolower((string) $this->option('mode'));
        if (! in_array($mode, ['clean', 'upsert', 'skip'], true)) {
            $mode = 'clean';
        }
        $dryRun = (bool) $this->option('dry-run');
        $autoVerify = (bool) $this->option('verify');

        $this->newLine();
        $this->alert('ISP MANAGEMENT SYSTEM — SQLITE TO MYSQL MIGRATION');
        $this->line(" Source Connection      : <fg=cyan>{$sourceConn}</>");
        $this->line(" Destination Connection : <fg=cyan>{$destConn}</>");
        $this->line(" Chunk Size             : <fg=yellow>{$chunkSize}</>");
        $this->line(" Mode                   : <fg=yellow>{$mode}</>".($force ? ' <fg=red>(FORCE)</>' : ''));
        $this->line(' Execution State        : '.($dryRun ? '<fg=magenta;options=bold>DRY RUN (Simulate only)</>' : '<fg=green;options=bold>LIVE TRANSFER</>'));
        $this->newLine();

        // 1. Connection identity safety check
        if ($sourceConn === $destConn) {
            $this->error("CRITICAL SAFETY ERROR: Source and destination connections are identical ('{$sourceConn}'). Aborting.");

            return Command::FAILURE;
        }

        // 2. Test Source Connection
        try {
            DB::connection($sourceConn)->getPdo();
            $this->info("✓ Source connection [{$sourceConn}] verified successfully.");
        } catch (Throwable $e) {
            $this->error("Cannot connect to source connection [{$sourceConn}]: ".$e->getMessage());

            return Command::FAILURE;
        }

        // 3. Test Destination Connection
        try {
            DB::connection($destConn)->getPdo();
            $this->info("✓ Destination connection [{$destConn}] verified successfully.");
        } catch (Throwable $e) {
            $this->error("Cannot connect to destination connection [{$destConn}].");
            $this->line('<fg=yellow>Details:</> Please verify database host, port, database name, and credentials.');

            return Command::FAILURE;
        }

        // 4. Ensure destination schema exists
        if (! Schema::connection($destConn)->hasTable('users') || ! Schema::connection($destConn)->hasTable('migrations')) {
            $this->error('Destination database does not have required tables yet.');
            $this->line('Please run the migrations on the destination database first:');
            $this->line("  <fg=yellow>php artisan migrate --database={$destConn} --force</>");

            return Command::FAILURE;
        }

        // 5. Check if destination tables already contain data (excluding migrations, migration-seeded permissions, and runtime tables)
        $existingRowsFound = [];
        $migrationSeededTables = ['migrations', 'permissions', 'permission_role'];
        foreach ($this->tableOrder as $table) {
            if (in_array($table, $migrationSeededTables, true) || in_array($table, $this->runtimeTables, true)) {
                continue;
            }
            if (Schema::connection($destConn)->hasTable($table)) {
                $count = DB::connection($destConn)->table($table)->count();
                if ($count > 0) {
                    $existingRowsFound[$table] = $count;
                }
            }
        }

        if (! empty($existingRowsFound) && ! $force && $mode === 'clean' && ! $dryRun) {
            $this->error('Destination database already contains business data!');
            $this->line('Tables with existing data:');
            foreach ($existingRowsFound as $tbl => $cnt) {
                $this->line("  - {$tbl}: {$cnt} rows");
            }
            $this->newLine();
            $this->warn('Aborting to protect existing data. If you wish to truncate destination tables and re-import, pass the --force flag:');
            $this->line('  <fg=yellow>php artisan isp:migrate-sqlite-to-mysql --force</>');
            $this->line('To safely update/sync without creating duplicates, pass:');
            $this->line('  <fg=yellow>php artisan isp:migrate-sqlite-to-mysql --mode=upsert</>');
            $this->line('To only import missing rows without modifying existing rows, pass:');
            $this->line('  <fg=yellow>php artisan isp:migrate-sqlite-to-mysql --mode=skip</>');

            return Command::FAILURE;
        }

        // 6. If --force or clean mode on existing data, clear destination tables in reverse foreign key order
        if (! empty($existingRowsFound) && $force && ! $dryRun) {
            $this->warn('Truncating destination business tables because --force was specified...');
            $this->disableForeignKeys($destConn);
            try {
                $reverseTables = array_reverse($this->tableOrder);
                foreach ($reverseTables as $table) {
                    if ($table === 'migrations' || in_array($table, $this->runtimeTables, true)) {
                        continue;
                    }
                    if (Schema::connection($destConn)->hasTable($table)) {
                        DB::connection($destConn)->table($table)->truncate();
                    }
                }
                $this->info('✓ Destination tables cleared successfully.');
            } finally {
                $this->enableForeignKeys($destConn);
            }
        }

        // 7. Perform Data Transfer
        // If clean destination without existing business data, clear migration-seeded tables so canonical source records are preserved
        if (empty($existingRowsFound) && ! $dryRun && $mode === 'clean') {
            foreach ($migrationSeededTables as $mTable) {
                if ($mTable === 'migrations') {
                    continue;
                }
                if (Schema::connection($destConn)->hasTable($mTable)) {
                    DB::connection($destConn)->table($mTable)->delete();
                }
            }
        }

        $this->disableForeignKeys($destConn);
        $totalTransferred = 0;
        $totalTablesMigrated = 0;
        $startTime = microtime(true);

        try {
            foreach ($this->tableOrder as $table) {
                if (in_array($table, $this->runtimeTables, true)) {
                    $this->line(sprintf('  <fg=gray>[EXCLUDED-RUNTIME]</> %-28s : skipped', $table));

                    continue;
                }

                if (! Schema::connection($sourceConn)->hasTable($table)) {
                    continue;
                }

                if (! Schema::connection($destConn)->hasTable($table)) {
                    $this->warn("Skipping table '{$table}' (does not exist on destination).");

                    continue;
                }

                $sourceCount = DB::connection($sourceConn)->table($table)->count();
                if ($sourceCount === 0) {
                    $this->line(sprintf('  <fg=gray>[EMPTY]</> %-32s : 0 records', $table));

                    continue;
                }

                if ($table === 'migrations') {
                    $dstCount = DB::connection($destConn)->table('migrations')->count();
                    if ($dstCount >= $sourceCount) {
                        $this->line(sprintf('  <fg=gray>[EXISTS]</> %-32s : %d records (from artisan migrate)', $table, $dstCount));

                        continue;
                    }
                }

                $this->output->write(sprintf('  <fg=cyan>[MIGRATING]</> %-28s : %d records ', $table, $sourceCount));

                if (! $dryRun) {
                    $tableTransferred = 0;
                    $primaryKey = $this->getPrimaryKey($sourceConn, $table);
                    $uniqueKeys = $this->getUniqueColumns($destConn, $table);

                    DB::connection($sourceConn)->table($table)->orderBy($primaryKey)->chunk($chunkSize, function ($rows) use ($destConn, $table, $mode, $uniqueKeys, &$tableTransferred) {
                        $payload = [];
                        foreach ($rows as $row) {
                            $payload[] = (array) $row;
                        }

                        if (empty($payload)) {
                            return;
                        }

                        if ($mode === 'upsert' && ! empty($uniqueKeys)) {
                            $firstRowCols = array_keys($payload[0]);
                            $updateCols = array_values(array_diff($firstRowCols, $uniqueKeys, ['id', 'created_at']));
                            if (! empty($updateCols)) {
                                DB::connection($destConn)->table($table)->upsert($payload, $uniqueKeys, $updateCols);
                            } else {
                                DB::connection($destConn)->table($table)->insertOrIgnore($payload);
                            }
                            $tableTransferred += count($payload);
                        } elseif ($mode === 'skip') {
                            $inserted = DB::connection($destConn)->table($table)->insertOrIgnore($payload);
                            $tableTransferred += is_numeric($inserted) ? (int) $inserted : count($payload);
                        } else {
                            // clean or forced insert
                            DB::connection($destConn)->table($table)->insertOrIgnore($payload);
                            $tableTransferred += count($payload);
                        }
                    });

                    $this->output->writeln("<fg=green>✓ DONE</> ({$tableTransferred} processed)");
                    $totalTransferred += $tableTransferred;
                } else {
                    $this->output->writeln('<fg=magenta>✓ DRY RUN OK</>');
                    $totalTransferred += $sourceCount;
                }

                $totalTablesMigrated++;
            }
        } catch (Throwable $e) {
            $this->newLine();
            $this->error("CRITICAL ERROR during data transfer on table '{$table}': ".$e->getMessage());

            return Command::FAILURE;
        } finally {
            $this->enableForeignKeys($destConn);
        }

        $duration = round(microtime(true) - $startTime, 2);
        $this->newLine();
        $this->info('================================================================================');
        if ($dryRun) {
            $this->info("✓ DRY RUN COMPLETED: {$totalTransferred} records across {$totalTablesMigrated} tables verified for transfer ({$duration}s).");
        } else {
            $this->info("✓ MIGRATION COMPLETED: {$totalTransferred} records processed across {$totalTablesMigrated} tables in {$duration}s.");
        }
        $this->info('================================================================================');

        // 8. Auto verify if requested
        if ($autoVerify && ! $dryRun) {
            $this->call('isp:verify-sqlite-to-mysql', [
                '--source' => $sourceConn,
                '--destination' => $destConn,
            ]);
        }

        return Command::SUCCESS;
    }

    /**
     * Disable foreign key checks on destination connection.
     */
    protected function disableForeignKeys(string $connection): void
    {
        $driver = DB::connection($connection)->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::connection($connection)->statement('SET FOREIGN_KEY_CHECKS=0;');
        } elseif ($driver === 'sqlite') {
            DB::connection($connection)->statement('PRAGMA foreign_keys = OFF;');
        }
    }

    /**
     * Enable foreign key checks on destination connection.
     */
    protected function enableForeignKeys(string $connection): void
    {
        $driver = DB::connection($connection)->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::connection($connection)->statement('SET FOREIGN_KEY_CHECKS=1;');
        } elseif ($driver === 'sqlite') {
            DB::connection($connection)->statement('PRAGMA foreign_keys = ON;');
        }
    }

    /**
     * Unique key columns for table upsert / conflict resolution.
     *
     * @return array<int, string>
     */
    protected function getUniqueColumns(string $connection, string $table): array
    {
        $hasTenantId = Schema::connection($connection)->hasColumn($table, 'tenant_id');

        return match ($table) {
            'permission_role' => ['permission_id', 'role_id'],
            'role_user' => ['role_id', 'user_id'],
            'settings' => $hasTenantId ? ['tenant_id', 'key'] : ['key'],
            'users' => ['email'],
            'roles' => ['slug'],
            'permissions' => ['slug'],
            'areas' => $hasTenantId ? ['tenant_id', 'code'] : ['code'],
            'packages' => ['id'],
            'routers' => ['name'],
            'customers' => ['customer_code'],
            'bills' => ['bill_number'],
            'payments' => ['payment_number'],
            'financial_transactions' => $hasTenantId ? ['tenant_id', 'transaction_number'] : ['transaction_number'],
            'customer_credit_transactions' => $hasTenantId ? ['tenant_id', 'transaction_number'] : ['transaction_number'],
            'installations' => $hasTenantId ? ['tenant_id', 'installation_code'] : ['installation_code'],
            'complaints' => $hasTenantId ? ['tenant_id', 'ticket_number'] : ['ticket_number'],
            'complaint_categories' => ['slug'],
            'inventory_items' => $hasTenantId ? ['tenant_id', 'item_code'] : ['item_code'],
            'onus' => ['serial_number'],
            default => ['id'],
        };
    }

    /**
     * Determine primary key column for consistent chunk ordering.
     */
    protected function getPrimaryKey(string $connection, string $table): string
    {
        if (Schema::connection($connection)->hasColumn($table, 'id')) {
            return 'id';
        }

        if (Schema::connection($connection)->hasColumn($table, 'key')) {
            return 'key';
        }

        if (Schema::connection($connection)->hasColumn($table, 'email')) {
            return 'email';
        }

        if (Schema::connection($connection)->hasColumn($table, 'role_id')) {
            return 'role_id';
        }

        if (Schema::connection($connection)->hasColumn($table, 'permission_id')) {
            return 'permission_id';
        }

        return Schema::connection($connection)->getColumnListing($table)[0] ?? 'id';
    }
}
