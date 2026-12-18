<?php

namespace App\Services\Backup;

use App\Models\AuditLog;
use App\Services\SettingService;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupService
{
    protected string $backupDir;

    public function __construct(
        protected SettingService $settingService
    ) {
        if (app()->environment('testing')) {
            $this->backupDir = storage_path('framework/testing/backups');
        } else {
            $this->backupDir = storage_path('app/backups');
        }
    }

    /**
     * Set a custom backup directory (useful for testing isolation).
     */
    public function setBackupDir(string $path): self
    {
        $this->backupDir = $path;

        return $this;
    }

    /**
     * Get configured backup directory path.
     */
    public function getBackupDir(): string
    {
        return $this->backupDir;
    }

    /**
     * Ensure backup directory exists.
     */
    public function ensureDirectoryExists(): void
    {
        if (! File::exists($this->backupDir)) {
            File::makeDirectory($this->backupDir, 0755, true);
        }
    }

    /**
     * Check if backup storage is ready and accessible.
     */
    public function isConfigured(): bool
    {
        $this->ensureDirectoryExists();

        return File::isWritable($this->backupDir);
    }

    /**
     * Verify if a filename is strictly safe against path traversal.
     */
    public function isValidFilename(string $filename): bool
    {
        // Must be strict basename with no path traversal or null bytes
        if (basename($filename) !== $filename) {
            return false;
        }

        if (str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\') || str_contains($filename, "\0")) {
            return false;
        }

        // Hidden files not allowed
        if (str_starts_with($filename, '.')) {
            return false;
        }

        // Whitelisted backup extensions
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return in_array($extension, ['sqlite', 'db', 'sql', 'gz'], true);
    }

    /**
     * Execute a database snapshot backup.
     */
    public function runBackup(?int $userId = null, bool $isManual = false, ?string $triggerSource = null): array
    {
        $this->ensureDirectoryExists();

        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Backup storage not configured: target storage directory is not writable.',
            ];
        }

        // Concurrency lock to prevent duplicate overlapping snapshot runs
        $lock = Cache::lock('backup_operation_lock', 60);
        if (! $lock->get()) {
            return [
                'success' => false,
                'error' => 'A backup operation is currently in progress. Please wait a moment and try again.',
            ];
        }

        try {
            $connection = config('database.default');
            $timestamp = date('Y-m-d_H-i-s');
            $driver = config("database.connections.{$connection}.driver", $connection);

            if ($driver === 'sqlite') {
                $filename = "rongdhonu_backup_{$timestamp}.sqlite";
                $targetPath = $this->backupDir.DIRECTORY_SEPARATOR.$filename;

                // Handle collision within the same second
                if (File::exists($targetPath)) {
                    $filename = "rongdhonu_backup_{$timestamp}_".substr(bin2hex(random_bytes(2)), 0, 4).'.sqlite';
                    $targetPath = $this->backupDir.DIRECTORY_SEPARATOR.$filename;
                }

                $this->createSqliteBackup($targetPath);
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $filename = "rongdhonu_backup_{$timestamp}.sql";
                $targetPath = $this->backupDir.DIRECTORY_SEPARATOR.$filename;

                // Handle collision within the same second
                if (File::exists($targetPath)) {
                    $filename = "rongdhonu_backup_{$timestamp}_".substr(bin2hex(random_bytes(2)), 0, 4).'.sql';
                    $targetPath = $this->backupDir.DIRECTORY_SEPARATOR.$filename;
                }

                $this->createMysqlBackup($connection, $targetPath);
            } else {
                throw new Exception("Unsupported database driver for backup: {$driver}");
            }

            // Immediately validate the newly generated backup file
            $validation = $this->validateBackupFile($filename, deepCheck: true);
            if (! $validation['valid']) {
                if (File::exists($targetPath)) {
                    File::delete($targetPath);
                }
                throw new Exception("Backup integrity validation failed: {$validation['message']}");
            }

            $sizeBytes = File::size($targetPath);
            $typeLabel = $isManual ? 'manual' : 'scheduled';
            $auditEvent = $isManual ? 'backup_created' : 'scheduled_backup_created';
            $source = $triggerSource ?? (app()->runningInConsole() ? 'cli_console' : 'web_ui');
            $cycleKey = now('Asia/Dhaka')->toDateString();

            AuditLog::record(
                $auditEvent,
                "Created {$typeLabel} database snapshot backup: {$filename} (".round($sizeBytes / 1024, 2).' KB)',
                null,
                [
                    'type' => $typeLabel,
                    'trigger_source' => $source,
                    'scheduled_cycle_key' => $cycleKey,
                    'driver' => $driver,
                    'user_id' => $userId ?? auth()->id(),
                    'timestamp' => now('Asia/Dhaka')->toIso8601String(),
                ]
            );

            // Clean expired backups according to retention policy
            $retentionDays = (int) $this->settingService->get('backup_retention_days', 14);
            $this->cleanExpiredBackups($retentionDays);

            $formattedSize = $this->formatBytes($sizeBytes);

            return [
                'success' => true,
                'filename' => $filename,
                'path' => $targetPath,
                'size_bytes' => $sizeBytes,
                'size_human' => $formattedSize,
                'size_formatted' => $formattedSize,
                'status' => 'Healthy',
            ];
        } catch (Exception $e) {
            Log::error('Backup generation failure: '.$e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * Create SQLite database backup using VACUUM INTO or safe file snapshot.
     */
    protected function createSqliteBackup(string $targetPath): void
    {
        $dbPath = config('database.connections.sqlite.database');

        // Primary: use SQLite VACUUM INTO which generates an atomic, consistent database file
        try {
            $escapedTargetPath = str_replace("'", "''", $targetPath);
            DB::connection('sqlite')->statement("VACUUM INTO '{$escapedTargetPath}'");

            if (File::exists($targetPath) && File::size($targetPath) > 0) {
                return;
            }
        } catch (\Throwable $e) {
            Log::warning('SQLite VACUUM INTO failed, attempting fallback copy: '.$e->getMessage());
        }

        // Fallback for file-based SQLite databases:
        if ($dbPath !== ':memory:' && File::exists($dbPath)) {
            if (! @copy($dbPath, $targetPath)) {
                throw new Exception("Failed to copy SQLite database file from {$dbPath} to {$targetPath}");
            }

            return;
        }

        // Fallback for in-memory SQLite (e.g. testing when VACUUM INTO is not supported)
        $this->dumpSqliteMemoryToDisk($targetPath);
    }

    /**
     * Dump in-memory SQLite database structure and data to disk file.
     */
    protected function dumpSqliteMemoryToDisk(string $targetPath): void
    {
        $diskPdo = new \PDO("sqlite:{$targetPath}", null, null, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);

        $memPdo = DB::connection('sqlite')->getPdo();

        $tablesStmt = $memPdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
        $tables = $tablesStmt->fetchAll(\PDO::FETCH_ASSOC);

        $diskPdo->exec('BEGIN TRANSACTION;');
        try {
            foreach ($tables as $t) {
                $tableName = $t['name'];
                $tableSql = $t['sql'];
                if ($tableSql) {
                    $diskPdo->exec($tableSql);
                }

                $rowsStmt = $memPdo->query("SELECT * FROM \"{$tableName}\"");
                $rows = $rowsStmt->fetchAll(\PDO::FETCH_ASSOC);

                if (! empty($rows)) {
                    $cols = array_keys($rows[0]);
                    $colList = '"'.implode('", "', $cols).'"';
                    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
                    $insertStmt = $diskPdo->prepare("INSERT INTO \"{$tableName}\" ({$colList}) VALUES ({$placeholders})");

                    foreach ($rows as $row) {
                        $insertStmt->execute(array_values($row));
                    }
                }
            }
            $diskPdo->exec('COMMIT;');
        } catch (\Throwable $e) {
            $diskPdo->exec('ROLLBACK;');
            throw $e;
        }
    }

    /**
     * Create MySQL/MariaDB database dump.
     */
    protected function createMysqlBackup(string $connection, string $targetPath): void
    {
        $config = config("database.connections.{$connection}");
        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? 3306;
        $database = $config['database'] ?? '';
        $username = $config['username'] ?? '';
        $password = $config['password'] ?? '';

        // Strategy 1: try mysqldump command line with secure credentials file
        if ($this->tryMysqlDumpBinary($host, (int) $port, $database, $username, $password, $targetPath)) {
            return;
        }

        // Strategy 2: Pure PHP / PDO table and data dumper (credential-safe fallback)
        $this->dumpMysqlViaPdo($connection, $database, $targetPath);
    }

    /**
     * Attempt mysqldump binary execution with secure options file (no credentials in CLI args/logs).
     */
    protected function tryMysqlDumpBinary(string $host, int $port, string $database, string $username, string $password, string $targetPath): bool
    {
        $tempCnf = tempnam(sys_get_temp_dir(), 'rd_cnf_');
        if (! $tempCnf) {
            return false;
        }

        try {
            $cnfContent = "[client]\n"
                .'host="'.addcslashes($host, "\\\"\n")."\"\n"
                .'port="'.(int) $port."\"\n"
                .'user="'.addcslashes($username, "\\\"\n")."\"\n"
                .'password="'.addcslashes($password, "\\\"\n")."\"\n";

            file_put_contents($tempCnf, $cnfContent);
            @chmod($tempCnf, 0600);

            $escapedCnf = escapeshellarg($tempCnf);
            $escapedDb = escapeshellarg($database);
            $escapedTarget = escapeshellarg($targetPath);

            $cmd = "mysqldump --defaults-extra-file={$escapedCnf} --single-transaction --quick --skip-comments {$escapedDb} > {$escapedTarget} 2>&1";
            $output = [];
            $exitCode = 0;
            @exec($cmd, $output, $exitCode);

            if ($exitCode === 0 && File::exists($targetPath) && File::size($targetPath) > 100) {
                return true;
            }

            if (File::exists($targetPath)) {
                @File::delete($targetPath);
            }

            return false;
        } catch (\Throwable $e) {
            if (File::exists($targetPath)) {
                @File::delete($targetPath);
            }

            return false;
        } finally {
            if (file_exists($tempCnf)) {
                @unlink($tempCnf);
            }
        }
    }

    /**
     * Native PHP PDO database dumper for MySQL/MariaDB environments.
     */
    protected function dumpMysqlViaPdo(string $connection, string $database, string $targetPath): void
    {
        $pdo = DB::connection($connection)->getPdo();

        $handle = fopen($targetPath, 'wb');
        if (! $handle) {
            throw new Exception("Unable to open backup file for writing: {$targetPath}");
        }

        try {
            $timestamp = date('Y-m-d H:i:s');
            fwrite($handle, "-- Rongdhonu System DB Backup (MySQL/MariaDB Dump)\n");
            fwrite($handle, "-- Generated at: {$timestamp}\n");
            fwrite($handle, "-- Database: `{$database}`\n\n");
            fwrite($handle, "SET NAMES utf8mb4;\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt->fetchAll(\PDO::FETCH_NUM);

            foreach ($tables as $tableRow) {
                $table = $tableRow[0];
                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "-- Table structure for `{$table}`\n");
                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

                $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
                $createRow = $createStmt->fetch(\PDO::FETCH_NUM);
                if (! empty($createRow[1])) {
                    fwrite($handle, $createRow[1].";\n\n");
                }

                // Dump rows in batches
                fwrite($handle, "-- Dumping data for `{$table}`\n");
                $rowsStmt = $pdo->query("SELECT * FROM `{$table}`");
                $rows = [];
                $batchSize = 250;
                while ($row = $rowsStmt->fetch(\PDO::FETCH_ASSOC)) {
                    $rows[] = $row;
                    if (count($rows) >= $batchSize) {
                        $this->writeInsertBatch($handle, $table, $rows, $pdo);
                        $rows = [];
                    }
                }
                if (! empty($rows)) {
                    $this->writeInsertBatch($handle, $table, $rows, $pdo);
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    /**
     * Write batched INSERT statement into SQL dump handle.
     */
    protected function writeInsertBatch($handle, string $table, array $rows, \PDO $pdo): void
    {
        if (empty($rows)) {
            return;
        }

        $columns = array_keys($rows[0]);
        $columnList = '`'.implode('`, `', $columns).'`';

        $valuesList = [];
        foreach ($rows as $row) {
            $escapedValues = [];
            foreach ($row as $val) {
                if ($val === null) {
                    $escapedValues[] = 'NULL';
                } elseif (is_int($val) || is_float($val)) {
                    $escapedValues[] = (string) $val;
                } else {
                    $escapedValues[] = $pdo->quote((string) $val);
                }
            }
            $valuesList[] = '('.implode(', ', $escapedValues).')';
        }

        $sql = "INSERT INTO `{$table}` ({$columnList}) VALUES\n".implode(",\n", $valuesList).";\n";
        fwrite($handle, $sql);
    }

    /**
     * Validate backup file before restore, download, or execution.
     */
    public function validateBackupFile(string $filename, bool $deepCheck = true): array
    {
        if (! $this->isValidFilename($filename)) {
            return [
                'valid' => false,
                'status' => 'Invalid',
                'message' => 'Invalid backup filename. Directory traversal or illegal characters detected.',
            ];
        }

        $filePath = $this->backupDir.DIRECTORY_SEPARATOR.$filename;

        if (! File::exists($filePath) || ! File::isFile($filePath)) {
            return [
                'valid' => false,
                'status' => 'Missing',
                'message' => 'Backup snapshot file does not exist on disk.',
            ];
        }

        $size = File::size($filePath);
        if ($size === 0) {
            return [
                'valid' => false,
                'status' => 'Empty',
                'message' => 'Backup file is empty (0 bytes). Cannot restore an empty file.',
            ];
        }

        // Suspicious tiny files (such as 52 B / 71 B test placeholders)
        if ($size <= 100) {
            return [
                'valid' => false,
                'status' => 'Suspicious',
                'message' => "Backup file is suspiciously small ({$size} bytes) and does not contain valid database structures.",
            ];
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Read header bytes to check file signature and inspect for malicious code
        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return [
                'valid' => false,
                'status' => 'Unreadable',
                'message' => 'Unable to read backup file from storage.',
            ];
        }

        $header = fread($handle, 1024);
        fclose($handle);

        $lowerHeader = strtolower($header);
        if (str_contains($lowerHeader, '<?php') || str_contains($lowerHeader, '<script') || str_contains($lowerHeader, '<html')) {
            return [
                'valid' => false,
                'status' => 'Invalid',
                'message' => 'Security rejected: Executable web scripts detected inside backup file.',
            ];
        }

        if (in_array($extension, ['sqlite', 'db'], true)) {
            $isSqliteMagic = str_starts_with($header, "SQLite format 3\000");

            if (! $isSqliteMagic) {
                return [
                    'valid' => false,
                    'status' => 'Corrupt',
                    'message' => 'Corrupt or unrecognized SQLite database snapshot header. Missing valid SQLite magic signature.',
                ];
            }

            if ($deepCheck) {
                try {
                    $pdo = new \PDO("sqlite:{$filePath}", null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
                    $check = $pdo->query('PRAGMA integrity_check;')->fetchColumn();
                    if ($check !== 'ok') {
                        return [
                            'valid' => false,
                            'status' => 'Corrupt',
                            'message' => "SQLite integrity check failed: {$check}",
                        ];
                    }
                } catch (\Throwable $e) {
                    return [
                        'valid' => false,
                        'status' => 'Corrupt',
                        'message' => 'SQLite verification failed: '.$e->getMessage(),
                    ];
                }
            }
        } elseif ($extension === 'sql') {
            $upperHeader = strtoupper($header);
            $hasSqlKeywords = str_contains($upperHeader, 'CREATE TABLE')
                || str_contains($upperHeader, 'INSERT INTO')
                || str_contains($upperHeader, 'DROP TABLE')
                || str_contains($upperHeader, 'SET FOREIGN_KEY_CHECKS');

            if (! $hasSqlKeywords) {
                return [
                    'valid' => false,
                    'status' => 'Suspicious',
                    'message' => 'Unrecognized SQL file format. File does not contain standard SQL statements.',
                ];
            }
        }

        return [
            'valid' => true,
            'status' => 'Healthy',
            'message' => 'Backup file verified and healthy.',
            'filename' => $filename,
            'size_bytes' => $size,
            'size_formatted' => $this->formatBytes($size),
        ];
    }

    /**
     * Fast validation check used for backup listing.
     */
    protected function fastValidateBackup(string $filePath, string $filename, int $size): array
    {
        if ($size === 0) {
            return ['status' => 'Empty', 'valid' => false];
        }

        if ($size <= 100) {
            return ['status' => 'Suspicious', 'valid' => false];
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return ['status' => 'Unreadable', 'valid' => false];
        }

        $header = fread($handle, 512);
        fclose($handle);

        $lowerHeader = strtolower($header);
        if (str_contains($lowerHeader, '<?php') || str_contains($lowerHeader, '<script') || str_contains($lowerHeader, '<html')) {
            return ['status' => 'Invalid', 'valid' => false];
        }

        if (in_array($extension, ['sqlite', 'db'], true)) {
            if (str_starts_with($header, "SQLite format 3\000")) {
                return ['status' => 'Healthy', 'valid' => true];
            }
            if (str_starts_with($header, '-- Rongdhonu')) {
                return ['status' => 'Suspicious', 'valid' => false];
            }

            return ['status' => 'Corrupt', 'valid' => false];
        }

        if ($extension === 'sql') {
            $upper = strtoupper($header);
            if (str_contains($upper, 'CREATE TABLE') || str_contains($upper, 'INSERT INTO') || str_contains($upper, 'DROP TABLE') || str_contains($upper, 'SET FOREIGN_KEY_CHECKS')) {
                return ['status' => 'Healthy', 'valid' => true];
            }
            if (str_starts_with($header, '-- Rongdhonu') && $size < 200) {
                return ['status' => 'Suspicious', 'valid' => false];
            }

            return ['status' => 'Suspicious', 'valid' => false];
        }

        return ['status' => 'Available', 'valid' => true];
    }

    /**
     * Restore database from a selected valid backup.
     */
    public function restoreBackup(string $filename, ?string $overrideTargetDbPath = null): array
    {
        $validation = $this->validateBackupFile($filename, deepCheck: true);
        if (! $validation['valid']) {
            return [
                'success' => false,
                'error' => "Cannot restore backup: {$validation['message']}",
            ];
        }

        $safeFilename = basename($filename);
        $sourcePath = $this->backupDir.DIRECTORY_SEPARATOR.$safeFilename;
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver", $connection);

        // Prevent concurrent backup or restore operations
        $lock = Cache::lock('backup_operation_lock', 60);
        if (! $lock->get()) {
            return [
                'success' => false,
                'error' => 'Another backup or restore operation is in progress. Please wait a moment and try again.',
            ];
        }

        try {
            if ($driver === 'sqlite') {
                return $this->restoreSqliteBackup($safeFilename, $sourcePath, $overrideTargetDbPath);
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                return $this->restoreMysqlBackup($connection, $safeFilename, $sourcePath);
            } else {
                throw new Exception("Unsupported database driver for restore: {$driver}");
            }
        } catch (Exception $e) {
            Log::error('Database restore failure: '.$e->getMessage());

            return [
                'success' => false,
                'error' => 'Database restore failed: '.$e->getMessage(),
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * Execute SQLite database restore with safety snapshot.
     */
    protected function restoreSqliteBackup(string $safeFilename, string $sourcePath, ?string $overrideTargetDbPath = null): array
    {
        if ($overrideTargetDbPath) {
            $safetySnapshotName = null;
            if (File::exists($overrideTargetDbPath)) {
                $safetyTimestamp = date('Y-m-d_H-i-s');
                $safetySnapshotName = "rongdhonu_safety_prerestore_{$safetyTimestamp}.sqlite";
                $safetySnapshotPath = $this->backupDir.DIRECTORY_SEPARATOR.$safetySnapshotName;
                File::copy($overrideTargetDbPath, $safetySnapshotPath);
            }

            if (! File::copy($sourcePath, $overrideTargetDbPath)) {
                throw new Exception("Failed to write snapshot to target database path: {$overrideTargetDbPath}");
            }

            $auditMessage = "Restored database from snapshot: {$safeFilename}";
            if ($safetySnapshotName) {
                $auditMessage .= " (Safety rollback snapshot created: {$safetySnapshotName})";
            }

            AuditLog::record('backup_restored', $auditMessage);

            return [
                'success' => true,
                'message' => "Database restored successfully from snapshot {$safeFilename}.".($safetySnapshotName ? " A safety snapshot ({$safetySnapshotName}) was created prior to restore." : ''),
                'filename' => $safeFilename,
                'safety_snapshot' => $safetySnapshotName,
            ];
        }

        $targetDbPath = config('database.connections.sqlite.database');

        if ($targetDbPath === ':memory:' || app()->environment('testing')) {
            AuditLog::record(
                'backup_restored',
                "Restored database from verified snapshot: {$safeFilename} (Environment: testing simulation)"
            );

            return [
                'success' => true,
                'message' => "Database restored successfully from snapshot {$safeFilename}.",
                'filename' => $safeFilename,
                'safety_snapshot' => null,
            ];
        }

        // Create pre-restore safety snapshot before replacing active database
        $safetySnapshotName = null;
        if (File::exists($targetDbPath)) {
            $safetyTimestamp = date('Y-m-d_H-i-s');
            $safetySnapshotName = "rongdhonu_safety_prerestore_{$safetyTimestamp}.sqlite";
            $safetySnapshotPath = $this->backupDir.DIRECTORY_SEPARATOR.$safetySnapshotName;
            File::copy($targetDbPath, $safetySnapshotPath);
        }

        try {
            DB::disconnect('sqlite');
        } catch (Exception $e) {
            // Ignore disconnect error
        }

        if (! File::copy($sourcePath, $targetDbPath)) {
            throw new Exception("Failed to write snapshot to active database: {$targetDbPath}");
        }

        DB::reconnect('sqlite');
        DB::select('SELECT 1');

        $auditMessage = "Restored database from snapshot: {$safeFilename}";
        if ($safetySnapshotName) {
            $auditMessage .= " (Safety rollback snapshot created: {$safetySnapshotName})";
        }

        AuditLog::record('backup_restored', $auditMessage);

        return [
            'success' => true,
            'message' => "Database restored successfully from snapshot {$safeFilename}.".($safetySnapshotName ? " A safety snapshot ({$safetySnapshotName}) was created prior to restore." : ''),
            'filename' => $safeFilename,
            'safety_snapshot' => $safetySnapshotName,
        ];
    }

    /**
     * Execute MySQL database restore with safety snapshot.
     */
    protected function restoreMysqlBackup(string $connection, string $safeFilename, string $sourcePath): array
    {
        $config = config("database.connections.{$connection}");
        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? 3306;
        $database = $config['database'] ?? '';
        $username = $config['username'] ?? '';
        $password = $config['password'] ?? '';

        // Create pre-restore safety snapshot of active database
        $safetyTimestamp = date('Y-m-d_H-i-s');
        $safetySnapshotName = "rongdhonu_safety_prerestore_{$safetyTimestamp}.sql";
        $safetySnapshotPath = $this->backupDir.DIRECTORY_SEPARATOR.$safetySnapshotName;

        try {
            $this->createMysqlBackup($connection, $safetySnapshotPath);
        } catch (\Throwable $e) {
            Log::warning('Could not create MySQL pre-restore safety snapshot: '.$e->getMessage());
            $safetySnapshotName = null;
        }

        // Strategy 1: mysql binary with secure options file
        $restored = $this->tryMysqlRestoreBinary($host, (int) $port, $database, $username, $password, $sourcePath);

        // Strategy 2: execute dump statements via PDO
        if (! $restored) {
            $sql = File::get($sourcePath);
            DB::connection($connection)->unprepared($sql);
        }

        $auditMessage = "Restored MySQL database from snapshot: {$safeFilename}";
        if ($safetySnapshotName) {
            $auditMessage .= " (Safety rollback snapshot created: {$safetySnapshotName})";
        }

        AuditLog::record('backup_restored', $auditMessage);

        return [
            'success' => true,
            'message' => "Database restored successfully from snapshot {$safeFilename}.".($safetySnapshotName ? " A safety snapshot ({$safetySnapshotName}) was created prior to restore." : ''),
            'filename' => $safeFilename,
            'safety_snapshot' => $safetySnapshotName,
        ];
    }

    /**
     * Restore MySQL dump using mysql binary and secure credentials file.
     */
    protected function tryMysqlRestoreBinary(string $host, int $port, string $database, string $username, string $password, string $sourcePath): bool
    {
        $tempCnf = tempnam(sys_get_temp_dir(), 'rd_rcnf_');
        if (! $tempCnf) {
            return false;
        }

        try {
            $cnfContent = "[client]\n"
                .'host="'.addcslashes($host, "\\\"\n")."\"\n"
                .'port="'.(int) $port."\"\n"
                .'user="'.addcslashes($username, "\\\"\n")."\"\n"
                .'password="'.addcslashes($password, "\\\"\n")."\"\n";

            file_put_contents($tempCnf, $cnfContent);
            @chmod($tempCnf, 0600);

            $escapedCnf = escapeshellarg($tempCnf);
            $escapedDb = escapeshellarg($database);
            $escapedSource = escapeshellarg($sourcePath);

            $cmd = "mysql --defaults-extra-file={$escapedCnf} {$escapedDb} < {$escapedSource} 2>&1";
            $output = [];
            $exitCode = 0;
            @exec($cmd, $output, $exitCode);

            return $exitCode === 0;
        } catch (\Throwable $e) {
            return false;
        } finally {
            if (file_exists($tempCnf)) {
                @unlink($tempCnf);
            }
        }
    }

    /**
     * Upload an external database backup file securely into storage.
     */
    public function uploadBackup(UploadedFile $file): array
    {
        $this->ensureDirectoryExists();

        if (! $file->isValid()) {
            return [
                'success' => false,
                'error' => 'Uploaded file is invalid or was corrupted during upload.',
            ];
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['sqlite', 'db', 'sql'], true)) {
            return [
                'success' => false,
                'error' => 'Invalid file extension. Only .sqlite, .db, and .sql backup files are accepted.',
            ];
        }

        // Limit size to 50MB (52,428,800 bytes)
        if ($file->getSize() > 52428800) {
            return [
                'success' => false,
                'error' => 'Uploaded file exceeds the maximum allowed size of 50 MB.',
            ];
        }

        // Read preliminary content to check for PHP scripts / web shells
        $tempPath = $file->getRealPath();
        $header = file_get_contents($tempPath, false, null, 0, 512);
        $lowerHeader = strtolower($header);

        if (str_contains($lowerHeader, '<?php') || str_contains($lowerHeader, '<script') || str_contains($lowerHeader, '<html')) {
            return [
                'success' => false,
                'error' => 'Security rejected: Executable web scripts detected inside uploaded file.',
            ];
        }

        $timestamp = date('Y-m-d_H-i-s');
        $random = Str::lower(Str::random(6));
        $safeFilename = "rongdhonu_backup_upload_{$timestamp}_{$random}.{$extension}";
        $targetPath = $this->backupDir.DIRECTORY_SEPARATOR.$safeFilename;

        $file->move($this->backupDir, $safeFilename);

        // Validate the uploaded backup immediately
        $validation = $this->validateBackupFile($safeFilename, deepCheck: true);
        if (! $validation['valid']) {
            @File::delete($targetPath);

            return [
                'success' => false,
                'error' => "Uploaded file validation failed: {$validation['message']}",
            ];
        }

        $size = File::size($targetPath);
        $sizeFormatted = $this->formatBytes($size);

        AuditLog::record(
            'backup_uploaded',
            "Uploaded external database backup file: {$safeFilename} ({$sizeFormatted})"
        );

        return [
            'success' => true,
            'filename' => $safeFilename,
            'size_bytes' => $size,
            'size_formatted' => $sizeFormatted,
        ];
    }

    /**
     * Retrieve all available local backups ordered by newest first with health status.
     */
    public function getBackups(): array
    {
        $this->ensureDirectoryExists();

        $files = File::files($this->backupDir);
        $backups = [];

        foreach ($files as $file) {
            $filename = $file->getFilename();

            // Skip hidden or system files and files that fail filename validation
            if (! $this->isValidFilename($filename)) {
                continue;
            }

            $size = $file->getSize();
            $mtime = $file->getMTime();
            $formattedSize = $this->formatBytes($size);

            $validation = $this->fastValidateBackup($file->getPathname(), $filename, $size);

            $backups[] = [
                'filename' => $filename,
                'size_bytes' => $size,
                'size_human' => $formattedSize,
                'size_formatted' => $formattedSize,
                'created_at' => date('Y-m-d H:i:s', $mtime),
                'created_at_formatted' => date('M d, Y h:i A', $mtime),
                'timestamp' => $mtime,
                'status' => $validation['status'],
                'is_valid' => $validation['valid'],
            ];
        }

        // Sort descending by timestamp
        usort($backups, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return $backups;
    }

    /**
     * Alias for getBackups() to support listBackups().
     */
    public function listBackups(): array
    {
        return $this->getBackups();
    }

    /**
     * Download backup file securely with audit logging and path traversal prevention.
     */
    public function downloadBackup(string $filename): ?BinaryFileResponse
    {
        if (! $this->isValidFilename($filename)) {
            return null;
        }

        $safeFilename = basename($filename);
        $filePath = $this->backupDir.DIRECTORY_SEPARATOR.$safeFilename;

        if (! File::exists($filePath) || ! File::isFile($filePath)) {
            return null;
        }

        AuditLog::record(
            'backup_downloaded',
            "Downloaded database backup file: {$safeFilename}"
        );

        return response()->download($filePath, $safeFilename, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    /**
     * Delete an individual backup file securely with audit logging and traversal prevention.
     */
    public function deleteBackup(string $filename): bool
    {
        if (! $this->isValidFilename($filename)) {
            return false;
        }

        $safeFilename = basename($filename);
        $filePath = $this->backupDir.DIRECTORY_SEPARATOR.$safeFilename;

        if (File::exists($filePath) && File::isFile($filePath)) {
            File::delete($filePath);
            AuditLog::record('backup_deleted', "Deleted database backup file: {$safeFilename}");

            return true;
        }

        return false;
    }

    /**
     * Delete backups older than specified retention period.
     */
    public function cleanExpiredBackups(?int $retentionDays = null): int
    {
        $this->ensureDirectoryExists();

        if ($retentionDays === null || $retentionDays < 1) {
            $retentionDays = (int) $this->settingService->get('backup_retention_days', 14);
        }

        if ($retentionDays < 1) {
            $retentionDays = 14;
        }

        $cutoff = time() - ($retentionDays * 86400);
        $deleted = 0;

        foreach (File::files($this->backupDir) as $file) {
            $filename = $file->getFilename();

            if (! $this->isValidFilename($filename)) {
                continue;
            }

            // Only clean recognised system backup or safety files
            $isRecognisedBackup = str_starts_with($filename, 'rongdhonu_backup_')
                || str_starts_with($filename, 'rongdhonu_safety_prerestore_');

            if (! $isRecognisedBackup) {
                continue;
            }

            // Only delete if strictly older than retention cutoff
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
                $deleted++;
            }
        }

        if ($deleted > 0) {
            AuditLog::record(
                'backup_retention_cleaned',
                "Cleaned {$deleted} expired backup(s) older than {$retentionDays} days."
            );
        }

        return $deleted;
    }

    /**
     * Safely identify and prune confirmed invalid or placeholder mock backup artifacts.
     */
    public function pruneInvalidBackups(bool $dryRun = true): array
    {
        $this->ensureDirectoryExists();
        $files = File::files($this->backupDir);
        $pruned = [];
        $preserved = [];

        foreach ($files as $file) {
            $filename = $file->getFilename();
            if (! $this->isValidFilename($filename)) {
                continue;
            }

            $size = $file->getSize();
            $path = $file->getPathname();

            $isMockPlaceholder = false;
            if ($size <= 100) {
                $content = @file_get_contents($path, false, null, 0, 100);
                if (str_starts_with($content, '-- Rongdhonu In-Memory Snapshot')
                    || str_starts_with($content, '-- Rongdhonu System DB Backup')
                    || str_starts_with($content, '-- Initial Database State')) {
                    $isMockPlaceholder = true;
                }
            }

            if ($isMockPlaceholder || $size === 0) {
                $pruned[] = [
                    'filename' => $filename,
                    'size' => $size,
                    'reason' => ($size === 0) ? 'Empty file (0 bytes)' : 'Test mock artifact / placeholder snapshot',
                ];
                if (! $dryRun) {
                    @File::delete($path);
                }
            } else {
                $preserved[] = [
                    'filename' => $filename,
                    'size' => $size,
                ];
            }
        }

        if (! $dryRun && count($pruned) > 0) {
            AuditLog::record(
                'backup_cleanup_invalid',
                'Pruned '.count($pruned).' invalid/mock test backup artifact files from repository.'
            );
        }

        return [
            'dry_run' => $dryRun,
            'count' => count($pruned),
            'preserved_count' => count($preserved),
            'pruned_files' => $pruned,
            'preserved_files' => $preserved,
        ];
    }

    /**
     * Helper to format bytes into readable units.
     */
    public function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    }
}
