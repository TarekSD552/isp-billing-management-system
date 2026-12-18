<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Services\Backup\BackupService;
use App\Services\SettingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RunSystemBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'system:backup 
        {--scheduled : Run as scheduled background task with idempotency controls} 
        {--manual : Explicit on-demand manual backup execution}
        {--force : Force backup creation even if already run for current scheduled cycle}
        {--clean-invalid : Safely prune confirmed invalid or test placeholder files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perform scheduled or manual database backup with idempotency, validation, and retention cleanup';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService, SettingService $settingService): int
    {
        if ($this->option('clean-invalid')) {
            $this->info('Scanning backup repository for invalid or placeholder test artifacts...');
            $result = $backupService->pruneInvalidBackups(dryRun: false);
            $this->info("✓ Safely pruned {$result['count']} invalid/test placeholder file(s). Preserved genuine backups: {$result['preserved_count']}.");

            return Command::SUCCESS;
        }

        $isManual = (bool) $this->option('manual');
        $force = (bool) $this->option('force');
        // Any execution without --manual or --force is treated as automated/scheduled by default
        $isScheduled = (bool) $this->option('scheduled') || (! $isManual && ! $force);

        if ($isScheduled && ! $force) {
            $backupEnabled = (bool) $settingService->get('backup_enabled', true);
            if (! $backupEnabled) {
                $this->info('Scheduled system backup is disabled in settings. Skipping.');

                return Command::SUCCESS;
            }

            // In real runtime outside automated test runs, strictly verify schedule execution window
            if (! app()->environment('testing')) {
                $nowDhaka = now('Asia/Dhaka');
                $currentHour = $nowDhaka->format('H');
                $scheduledHour = '02'; // Configured policy: Daily at 02:00 AM Asia/Dhaka

                if ($currentHour !== $scheduledHour) {
                    $this->info("Scheduled automatic backup is configured for {$scheduledHour}:00 Asia/Dhaka. Current time ({$nowDhaka->format('H:i:s')}) is outside the scheduled 02:00 AM execution window. Skipping.");

                    return Command::SUCCESS;
                }
            }

            // Daily idempotency: ensure scheduled backup runs only once per cycle (Asia/Dhaka)
            $today = now('Asia/Dhaka')->toDateString();

            // 1. Persistent check in database settings table
            $persistedDate = (string) $settingService->get('backup_last_scheduled_date', '');
            if ($persistedDate === $today) {
                $this->info("Scheduled backup already completed for today ({$today}). Skipping duplicate run.");

                return Command::SUCCESS;
            }

            // 2. Persistent check in cache store
            $cacheKey = 'system_backup_last_scheduled_date';
            $lastRunDate = Cache::get($cacheKey);
            if ($lastRunDate === $today) {
                $this->info("Scheduled backup already completed for today ({$today}). Skipping duplicate run.");

                return Command::SUCCESS;
            }

            // 3. Persistent check in audit log trail
            $alreadyLogged = AuditLog::where('event', 'scheduled_backup_created')
                ->whereDate('created_at', $today)
                ->exists();
            if ($alreadyLogged) {
                $settingService->set('backup_last_scheduled_date', $today);
                Cache::forever($cacheKey, $today);
                $this->info("Scheduled backup already completed for today ({$today}). Skipping duplicate run.");

                return Command::SUCCESS;
            }
        }

        // Prevent overlapping backup executions
        $lock = Cache::lock('scheduled_backup_guard_lock', 120);
        if (! $lock->get()) {
            $this->warn('Another backup operation is currently in progress. Skipping overlapping run.');

            return Command::SUCCESS;
        }

        try {
            $this->info('Starting Rongdhonu.net system backup...');

            $triggerSource = $this->option('scheduled') ? 'laravel_scheduler' : ($isManual ? 'cli_manual' : 'cli_automated');
            $result = $backupService->runBackup(userId: null, isManual: $isManual, triggerSource: $triggerSource);

            if ($result['success']) {
                if ($isScheduled) {
                    $today = now('Asia/Dhaka')->toDateString();
                    $settingService->set('backup_last_scheduled_date', $today);
                    Cache::forever('system_backup_last_scheduled_date', $today);
                }

                $this->info("✓ Backup created successfully: {$result['filename']} ({$result['size_formatted']})");

                return Command::SUCCESS;
            }

            $this->error('✗ Backup failed: '.($result['error'] ?? 'Unknown error'));

            return Command::FAILURE;
        } finally {
            $lock->release();
        }
    }
}
