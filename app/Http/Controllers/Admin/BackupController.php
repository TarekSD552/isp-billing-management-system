<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Backup\BackupService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        protected BackupService $backupService,
        protected SettingService $settingService
    ) {}

    /**
     * Verify that the current user has administrative backup authorization.
     */
    protected function authorizeSettings(): void
    {
        $user = auth()->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if (! $user->isSuperAdmin() && ! $user->hasPermission('settings.manage') && ! $user->hasPermission('backup.manage')) {
            abort(403, 'Unauthorized. Database backup operations require settings.manage or backup.manage permission.');
        }
    }

    /**
     * Display backup overview, status, and historical files.
     */
    public function index(): View
    {
        $this->authorizeSettings();

        $isConfigured = $this->backupService->isConfigured();
        $backupDir = $this->backupService->getBackupDir();
        $rawBackups = $this->backupService->listBackups();

        // Paginate snapshot files (15 per page) to prevent giant vertical table blowout
        $perPage = 15;
        $page = (int) request()->get('page', 1);
        $offset = ($page * $perPage) - $perPage;
        $itemsForCurrentPage = array_slice($rawBackups, $offset, $perPage);
        $backups = new LengthAwarePaginator(
            $itemsForCurrentPage,
            count($rawBackups),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        $settings = [
            'backup_enabled' => (bool) $this->settingService->get('backup_enabled', true),
            'backup_frequency' => $this->settingService->get('backup_frequency', 'daily'),
            'backup_retention_days' => (int) $this->settingService->get('backup_retention_days', 14),
        ];

        return view('admin.settings.backup', compact('isConfigured', 'backupDir', 'backups', 'settings'));
    }

    /**
     * Trigger manual database backup snapshot.
     */
    public function runBackup(): RedirectResponse
    {
        $this->authorizeSettings();

        $result = $this->backupService->runBackup(auth()->id(), isManual: true);

        if ($result['success']) {
            return redirect()->route('admin.settings.backup')
                ->with('success', "Database backup created successfully: {$result['filename']} ({$result['size_formatted']})");
        }

        return redirect()->route('admin.settings.backup')
            ->with('error', $result['error'] ?? 'Backup operation failed.');
    }

    /**
     * Download an existing backup file securely.
     */
    public function download(string $filename): BinaryFileResponse|RedirectResponse
    {
        $this->authorizeSettings();

        $response = $this->backupService->downloadBackup($filename);

        if (! $response) {
            return redirect()->route('admin.settings.backup')
                ->with('error', 'Requested backup file could not be found or security check failed.');
        }

        return $response;
    }

    /**
     * Delete an existing backup file.
     */
    public function destroy(string $filename): RedirectResponse
    {
        $this->authorizeSettings();

        $deleted = $this->backupService->deleteBackup($filename);

        if ($deleted) {
            return redirect()->route('admin.settings.backup')->with('success', "Backup {$filename} removed.");
        }

        return redirect()->route('admin.settings.backup')->with('error', 'Failed to remove backup file or invalid filename.');
    }

    /**
     * Restore database from a selected valid backup.
     */
    public function restore(Request $request, string $filename): RedirectResponse
    {
        $this->authorizeSettings();

        // Require explicit confirmation keyword or confirmation flag
        $confirmed = strtoupper(trim((string) $request->input('confirm_restore', '')));
        $confirmedCheckbox = $request->boolean('confirm_restore_checkbox');

        if ($confirmed !== 'RESTORE' && ! $confirmedCheckbox) {
            return redirect()->route('admin.settings.backup')
                ->with('error', 'Database restore aborted: Explicit confirmation keyword "RESTORE" is required to prevent accidental data loss.');
        }

        $validation = $this->backupService->validateBackupFile($filename);
        if (! $validation['valid']) {
            return redirect()->route('admin.settings.backup')
                ->with('error', "Database restore aborted: The backup file is invalid or suspicious ({$validation['message']}).");
        }

        $result = $this->backupService->restoreBackup($filename);

        if ($result['success']) {
            return redirect()->route('admin.settings.backup')
                ->with('success', $result['message']);
        }

        return redirect()->route('admin.settings.backup')
            ->with('error', $result['error'] ?? 'Database restore failed.');
    }

    /**
     * Upload an external database backup file.
     */
    public function upload(Request $request): RedirectResponse
    {
        $this->authorizeSettings();

        $request->validate([
            'backup_file' => ['required', 'file', 'max:51200'],
        ]);

        $result = $this->backupService->uploadBackup($request->file('backup_file'));

        if ($result['success']) {
            return redirect()->route('admin.settings.backup')
                ->with('success', "Backup file {$result['filename']} uploaded and verified successfully.");
        }

        return redirect()->route('admin.settings.backup')
            ->with('error', $result['error'] ?? 'Backup file upload failed.');
    }

    /**
     * Update backup schedule and retention settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorizeSettings();

        $validated = $request->validate([
            'backup_enabled' => ['required', 'boolean'],
            'backup_frequency' => ['required', 'string', 'in:daily,weekly,monthly'],
            'backup_retention_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $oldSettings = [
            'backup_enabled' => $this->settingService->get('backup_enabled'),
            'backup_frequency' => $this->settingService->get('backup_frequency'),
            'backup_retention_days' => $this->settingService->get('backup_retention_days'),
        ];

        $this->settingService->set('backup_enabled', $validated['backup_enabled']);
        $this->settingService->set('backup_frequency', $validated['backup_frequency']);
        $this->settingService->set('backup_retention_days', $validated['backup_retention_days']);

        AuditLog::record(
            'update_backup_settings',
            'Updated automated backup schedule and retention policy',
            null,
            ['old' => $oldSettings, 'new' => $validated]
        );

        return redirect()->route('admin.settings.backup')->with('success', 'Backup settings updated successfully.');
    }
}
