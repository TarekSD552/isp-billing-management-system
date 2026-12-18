<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Backup\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PlatformBackupController extends Controller
{
    public function __construct(
        protected BackupService $backupService
    ) {}

    /**
     * Display Platform Backup Status, History, and Maintenance Diagnostics.
     */
    public function index(Request $request): View
    {
        $isConfigured = $this->backupService->isConfigured();
        $backupDir = $this->backupService->getBackupDir();
        $rawBackups = $this->backupService->listBackups();

        // Paginate snapshot files (15 per page)
        $perPage = 15;
        $page = (int) $request->input('page', 1);
        $offset = ($page * $perPage) - $perPage;
        $itemsForCurrentPage = array_slice($rawBackups, $offset, $perPage);
        $backups = new LengthAwarePaginator(
            $itemsForCurrentPage,
            count($rawBackups),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $totalSize = array_sum(array_column($rawBackups, 'size_bytes'));
        $latestBackup = ! empty($rawBackups) ? $rawBackups[0] : null;

        $maintenanceInfo = [
            'app_environment' => config('app.env'),
            'app_debug' => config('app.debug') ? 'Enabled (Dev Mode)' : 'Disabled (Production Safe)',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database_driver' => config('database.default'),
            'cache_driver' => config('cache.default'),
            'queue_connection' => config('queue.default'),
            'session_driver' => config('session.driver'),
            'timezone' => config('app.timezone', 'Asia/Dhaka'),
            'server_time' => now()->timezone(config('app.timezone', 'Asia/Dhaka'))->format('Y-m-d H:i:s T'),
            'server_os' => PHP_OS_FAMILY,
        ];

        return view('platform.backup.index', compact(
            'isConfigured',
            'backupDir',
            'backups',
            'totalSize',
            'latestBackup',
            'maintenanceInfo'
        ));
    }

    /**
     * Safe manual platform database snapshot creation.
     */
    public function create(Request $request): RedirectResponse
    {
        $result = $this->backupService->runBackup(
            userId: auth('platform')->id(),
            isManual: true,
            triggerSource: 'platform_owner'
        );

        if (! empty($result['success'])) {
            AuditLog::create([
                'user_id' => auth('platform')->id(),
                'event' => 'platform_backup_created',
                'auditable_type' => null,
                'auditable_id' => null,
                'new_values' => [
                    'filename' => $result['filename'] ?? 'snapshot',
                    'size_bytes' => $result['size_bytes'] ?? 0,
                    'is_manual' => true,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
                'tenant_id' => null,
            ]);

            return back()->with('success', 'Platform database snapshot created successfully: '.($result['filename'] ?? 'snapshot.sqlite'));
        }

        return back()->with('error', 'Database backup failed: '.($result['message'] ?? 'Unknown error occurred.'));
    }

    /**
     * Download an existing verified backup snapshot.
     */
    public function download(string $filename): BinaryFileResponse|RedirectResponse
    {
        if (! $this->backupService->isValidFilename($filename)) {
            return back()->with('error', 'Security rejected: Invalid backup filename format.');
        }

        $response = $this->backupService->downloadBackup($filename);

        if (! $response) {
            return back()->with('error', 'Requested backup file could not be found or security check failed.');
        }

        return $response;
    }
}
