<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Backup\BackupService;
use App\Services\SettingService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseBackupRestoreWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminWithSettings;

    protected User $adminWithBackup;

    protected User $plainStaff;

    protected User $accountant;

    protected User $customer;

    protected BackupService $backupService;

    protected string $testBackupDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->backupService = app(BackupService::class);
        $this->testBackupDir = storage_path('framework/testing/backups');

        if (! File::exists($this->testBackupDir)) {
            File::makeDirectory($this->testBackupDir, 0755, true);
        }

        $this->backupService->setBackupDir($this->testBackupDir);

        // 1. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin_backup@rongdhonu.net',
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);

        // 2. Admin with settings.manage
        $this->adminWithSettings = User::factory()->create([
            'name' => 'Settings Admin',
            'email' => 'admin_settings@rongdhonu.net',
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $settingsRole = Role::firstOrCreate(['slug' => 'settings-admin'], ['name' => 'Settings Admin']);
        $settingsPerm = Permission::firstOrCreate(['slug' => 'settings.manage'], ['name' => 'Manage Settings']);
        $settingsRole->permissions()->syncWithoutDetaching([$settingsPerm->id]);
        $this->adminWithSettings->roles()->sync([$settingsRole->id]);

        // 3. Admin with backup.manage
        $this->adminWithBackup = User::factory()->create([
            'name' => 'Backup Admin',
            'email' => 'admin_backup@rongdhonu.net',
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $backupRole = Role::firstOrCreate(['slug' => 'backup-admin'], ['name' => 'Backup Admin']);
        $backupPerm = Permission::firstOrCreate(['slug' => 'backup.manage'], ['name' => 'Manage Backups']);
        $backupRole->permissions()->syncWithoutDetaching([$backupPerm->id]);
        $this->adminWithBackup->roles()->sync([$backupRole->id]);

        // 4. Plain Staff (no settings or backup permissions)
        $this->plainStaff = User::factory()->create([
            'name' => 'Plain Staff Member',
            'email' => 'plain_staff@rongdhonu.net',
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        // 5. Accountant
        $this->accountant = User::factory()->create([
            'name' => 'Billing Accountant',
            'email' => 'accountant_backup@rongdhonu.net',
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $accountantRole = Role::firstOrCreate(['slug' => 'accountant'], ['name' => 'Accountant']);
        $billingPerm = Permission::firstOrCreate(['slug' => 'billing.view'], ['name' => 'View Billing']);
        $accountantRole->permissions()->syncWithoutDetaching([$billingPerm->id]);
        $this->accountant->roles()->sync([$accountantRole->id]);

        // 6. Customer User
        $this->customer = User::factory()->create([
            'name' => 'Subscriber User',
            'email' => 'customer_backup@rongdhonu.net',
            'user_type' => 'customer',
            'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        if (File::exists($this->testBackupDir)) {
            File::cleanDirectory($this->testBackupDir);
        }

        parent::tearDown();
    }

    /**
     * 1. Authorization: Only authorized Super Admin / settings.manage / backup.manage can access.
     */
    public function test_backup_authorization_controls(): void
    {
        // Guests redirected to login
        $this->get(route('admin.settings.backup'))->assertRedirect(route('login'));

        // Plain staff aborted with 403
        $this->actingAs($this->plainStaff)->get(route('admin.settings.backup'))->assertStatus(403);
        $this->actingAs($this->plainStaff)->post(route('admin.settings.backup.run'))->assertStatus(403);

        // Accountant aborted with 403
        $this->actingAs($this->accountant)->get(route('admin.settings.backup'))->assertStatus(403);

        // Customer aborted with 403
        $this->actingAs($this->customer)->get(route('admin.settings.backup'))->assertStatus(403);

        // Super Admin allowed
        $this->actingAs($this->superAdmin)->get(route('admin.settings.backup'))->assertStatus(200);

        // Admin with settings.manage allowed
        $this->actingAs($this->adminWithSettings)->get(route('admin.settings.backup'))->assertStatus(200);

        // Admin with backup.manage allowed
        $this->actingAs($this->adminWithBackup)->get(route('admin.settings.backup'))->assertStatus(200);
    }

    /**
     * 2. Manual Backup Creation & Audit Logging: produces a real, valid SQLite database.
     */
    public function test_manual_backup_creation_and_audit_log(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.backup.run'));
        $response->assertRedirect(route('admin.settings.backup'));
        $response->assertSessionHas('success');

        $backups = $this->backupService->listBackups();
        $this->assertNotEmpty($backups);

        $latest = $backups[0];
        $this->assertStringStartsWith('rongdhonu_backup_', $latest['filename']);
        $this->assertStringEndsWith('.sqlite', $latest['filename']);
        $this->assertGreaterThan(512, $latest['size_bytes']);
        $this->assertEquals('Healthy', $latest['status']);
        $this->assertTrue($latest['is_valid']);

        // Check file on disk has SQLite magic bytes
        $content = File::get($this->testBackupDir.'/'.$latest['filename']);
        $this->assertStringStartsWith("SQLite format 3\000", $content);

        // Check Audit Log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'backup_created',
        ]);
    }

    /**
     * 3. Listing Backups in Admin View.
     */
    public function test_backup_listing_view(): void
    {
        $result = $this->backupService->runBackup();
        $this->assertTrue($result['success']);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.backup'));
        $response->assertStatus(200);
        $response->assertSee($result['filename']);
        $response->assertSee('Healthy');
        $response->assertSee('Restore');
        $response->assertSee('Download');
        $response->assertSee('Delete');
    }

    /**
     * 4. Secure Download & Audit Logging.
     */
    public function test_secure_backup_download_and_audit_logging(): void
    {
        $result = $this->backupService->runBackup();
        $this->assertTrue($result['success']);
        $filename = $result['filename'];

        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.backup.download', $filename));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/octet-stream');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'backup_downloaded',
        ]);
    }

    /**
     * 5. Path Traversal Download Protection.
     */
    public function test_path_traversal_download_protection(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin/settings/backup/download/..%2F..%2F.env');
        $this->assertTrue(in_array($response->status(), [302, 404]));

        $response2 = $this->actingAs($this->superAdmin)->get(route('admin.settings.backup.download', 'non_existent_file.sqlite'));
        $response2->assertRedirect(route('admin.settings.backup'));
        $response2->assertSessionHas('error');
    }

    /**
     * 6. Secure Backup Deletion & Audit Logging.
     */
    public function test_secure_backup_deletion(): void
    {
        $result = $this->backupService->runBackup();
        $this->assertTrue($result['success']);
        $filename = $result['filename'];

        $filePath = $this->testBackupDir.'/'.$filename;
        $this->assertFileExists($filePath);

        $response = $this->actingAs($this->superAdmin)->delete(route('admin.settings.backup.destroy', $filename));
        $response->assertRedirect(route('admin.settings.backup'));
        $response->assertSessionHas('success');

        $this->assertFileDoesNotExist($filePath);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'backup_deleted',
        ]);
    }

    /**
     * 7. Path Traversal Deletion Protection.
     */
    public function test_path_traversal_deletion_protection(): void
    {
        $response = $this->actingAs($this->superAdmin)->delete('/admin/settings/backup/..%2F..%2Fapp%2Fhelpers.php');
        $this->assertTrue(in_array($response->status(), [302, 404]));

        $this->assertFileExists(app_path('helpers.php'));
    }

    /**
     * 8. Backup File Validation Engine: detects healthy, suspicious, corrupt, and empty files.
     */
    public function test_backup_file_validation_engine(): void
    {
        // 1. Valid SQLite snapshot
        $validFile = 'test_valid_snapshot.sqlite';
        $validPath = $this->testBackupDir.'/'.$validFile;
        $pdo = new \PDO("sqlite:{$validPath}");
        $pdo->exec('CREATE TABLE test (id INT); INSERT INTO test VALUES (1);');
        unset($pdo);

        $validation1 = $this->backupService->validateBackupFile($validFile);
        $this->assertTrue($validation1['valid']);
        $this->assertEquals('Healthy', $validation1['status']);

        // 2. Suspicious tiny file (e.g. 52 B mock marker)
        $tinyFile = 'test_tiny_snapshot.sqlite';
        File::put($this->testBackupDir.'/'.$tinyFile, "-- Rongdhonu In-Memory Snapshot 2026-10-01\n");
        $validation2 = $this->backupService->validateBackupFile($tinyFile);
        $this->assertFalse($validation2['valid']);
        $this->assertEquals('Suspicious', $validation2['status']);

        // 3. Empty file (0 bytes)
        $emptyFile = 'test_empty_snapshot.sqlite';
        File::put($this->testBackupDir.'/'.$emptyFile, '');
        $validation3 = $this->backupService->validateBackupFile($emptyFile);
        $this->assertFalse($validation3['valid']);
        $this->assertEquals('Empty', $validation3['status']);

        // 4. Malicious PHP web script
        $maliciousFile = 'test_malicious_script.sqlite';
        File::put($this->testBackupDir.'/'.$maliciousFile, str_repeat('X', 200)."<?php system(\$_GET['cmd']); ?>");
        $validation4 = $this->backupService->validateBackupFile($maliciousFile);
        $this->assertFalse($validation4['valid']);
        $this->assertEquals('Invalid', $validation4['status']);

        // 5. Valid SQL dump
        $validSqlFile = 'test_valid_dump.sql';
        $validSqlContent = "-- Rongdhonu System DB Backup\nSET FOREIGN_KEY_CHECKS=0;\nCREATE TABLE users (id INT);\nINSERT INTO users VALUES (1);\nSET FOREIGN_KEY_CHECKS=1;\n";
        File::put($this->testBackupDir.'/'.$validSqlFile, $validSqlContent);
        $validation5 = $this->backupService->validateBackupFile($validSqlFile);
        $this->assertTrue($validation5['valid']);
        $this->assertEquals('Healthy', $validation5['status']);

        // 6. Suspicious SQL file without table statements
        $suspiciousSqlFile = 'test_suspicious_dump.sql';
        File::put($this->testBackupDir.'/'.$suspiciousSqlFile, str_repeat("-- Rongdhonu SQL Comment Line\n", 10));
        $validation6 = $this->backupService->validateBackupFile($suspiciousSqlFile);
        $this->assertFalse($validation6['valid']);
        $this->assertEquals('Suspicious', $validation6['status']);
    }

    /**
     * 9. Backup Upload with Validation & Anti-Malware Protection.
     */
    public function test_backup_upload_and_verification(): void
    {
        // Valid SQL dump upload
        $validContent = "-- Rongdhonu System DB Backup\nSET FOREIGN_KEY_CHECKS=0;\nCREATE TABLE custom_data (id INT);\nINSERT INTO custom_data VALUES (100);\nSET FOREIGN_KEY_CHECKS=1;\n";
        $validUpload = UploadedFile::fake()->createWithContent('external_backup.sql', $validContent);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.backup.upload'), [
            'backup_file' => $validUpload,
        ]);

        $response->assertRedirect(route('admin.settings.backup'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'backup_uploaded',
        ]);

        // Malicious upload rejection
        $maliciousContent = "<?php system('ls'); ?>";
        $maliciousUpload = UploadedFile::fake()->createWithContent('bad_backup.sqlite', $maliciousContent);

        $responseBad = $this->actingAs($this->superAdmin)->post(route('admin.settings.backup.upload'), [
            'backup_file' => $maliciousUpload,
        ]);

        $responseBad->assertRedirect(route('admin.settings.backup'));
        $responseBad->assertSessionHas('error');
    }

    /**
     * 10. Restore Confirmation Validation: Aborts without explicit confirmation.
     */
    public function test_restore_requires_explicit_confirmation(): void
    {
        $result = $this->backupService->runBackup();
        $filename = $result['filename'];

        // Missing confirmation
        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.backup.restore', $filename), [
            'confirm_restore' => 'wrong_text',
        ]);

        $response->assertRedirect(route('admin.settings.backup'));
        $response->assertSessionHas('error');
    }

    /**
     * 11. Restore Rejection for Invalid or Corrupted Files.
     */
    public function test_restore_rejects_invalid_or_suspicious_files(): void
    {
        $corruptFile = 'corrupt_backup.sqlite';
        File::put($this->testBackupDir.'/'.$corruptFile, "-- Corrupt Mock Backup\n");

        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.backup.restore', $corruptFile), [
            'confirm_restore' => 'RESTORE',
        ]);

        $response->assertRedirect(route('admin.settings.backup'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('invalid or suspicious', session('error'));
    }

    /**
     * 12. Isolated Database Restore with Pre-Restore Safety Snapshot.
     */
    public function test_isolated_database_restore_with_safety_snapshot(): void
    {
        // Create an isolated dummy target DB with SQLite schema
        $isolatedTargetDb = $this->testBackupDir.'/isolated_target_test_db.sqlite';
        $targetPdo = new \PDO("sqlite:{$isolatedTargetDb}");
        $targetPdo->exec("CREATE TABLE state (version TEXT); INSERT INTO state VALUES ('Version 1.0');");
        unset($targetPdo);

        // Create an isolated valid source backup file with new version
        $isolatedSourceBackup = 'isolated_source_backup.sqlite';
        $sourcePath = $this->testBackupDir.'/'.$isolatedSourceBackup;
        $sourcePdo = new \PDO("sqlite:{$sourcePath}");
        $sourcePdo->exec("CREATE TABLE state (version TEXT); INSERT INTO state VALUES ('Version 2.0');");
        unset($sourcePdo);

        // Execute restore to isolated target
        $restoreResult = $this->backupService->restoreBackup($isolatedSourceBackup, $isolatedTargetDb);
        $this->assertTrue($restoreResult['success']);

        if (! empty($restoreResult['safety_snapshot'])) {
            $this->assertFileExists($this->testBackupDir.'/'.$restoreResult['safety_snapshot']);
            $safetyPdo = new \PDO("sqlite:{$this->testBackupDir}/{$restoreResult['safety_snapshot']}");
            $this->assertEquals('Version 1.0', $safetyPdo->query('SELECT version FROM state')->fetchColumn());
            unset($safetyPdo);
        }

        // Target DB should now contain Version 2.0
        $resultPdo = new \PDO("sqlite:{$isolatedTargetDb}");
        $this->assertEquals('Version 2.0', $resultPdo->query('SELECT version FROM state')->fetchColumn());
        unset($resultPdo);

        // Verify Audit Log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'backup_restored',
        ]);
    }

    /**
     * 13. Restore Controller Endpoint Execution with Valid Confirmation.
     */
    public function test_restore_controller_action_with_valid_confirmation(): void
    {
        $result = $this->backupService->runBackup();
        $filename = $result['filename'];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.backup.restore', $filename), [
            'confirm_restore' => 'RESTORE',
        ]);

        $response->assertRedirect(route('admin.settings.backup'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'backup_restored',
        ]);
    }

    /**
     * 14. Update Automated Backup Policy & Retention Settings.
     */
    public function test_backup_policy_settings_update(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.settings.backup.update'), [
            'backup_enabled' => 1,
            'backup_frequency' => 'weekly',
            'backup_retention_days' => 45,
        ]);

        $response->assertRedirect(route('admin.settings.backup'));
        $response->assertSessionHas('success');

        $settingService = app(SettingService::class);
        $this->assertTrue((bool) $settingService->get('backup_enabled'));
        $this->assertEquals('weekly', $settingService->get('backup_frequency'));
        $this->assertEquals(45, (int) $settingService->get('backup_retention_days'));

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'update_backup_settings',
        ]);
    }

    /**
     * 15. Scheduler Console Command Idempotency and Duplicate Prevention:
     * First run -> created.
     * Second run -> skipped.
     * Third run -> skipped.
     * Manual run (Web UI & CLI --manual) -> created independently.
     */
    public function test_scheduled_backup_is_idempotent_and_prevents_duplicates(): void
    {
        Cache::forget('system_backup_last_scheduled_date');
        $settingService = app(SettingService::class);
        $settingService->set('backup_last_scheduled_date', null);

        // 1. First scheduled run creates backup
        $this->artisan('system:backup --scheduled')
            ->expectsOutputToContain('Starting Rongdhonu.net system backup...')
            ->assertExitCode(0);

        $firstCount = count(File::files($this->testBackupDir));
        $this->assertGreaterThan(0, $firstCount);

        // 2. Second scheduled run on the same daily cycle skips
        $this->artisan('system:backup --scheduled')
            ->expectsOutputToContain('Skipping duplicate run')
            ->assertExitCode(0);

        $secondCount = count(File::files($this->testBackupDir));
        $this->assertEquals($firstCount, $secondCount, 'Second scheduled run must not create duplicate file.');

        // 3. Third scheduled run (even without flags) also skips because automated runs are guarded by default
        $this->artisan('system:backup')
            ->expectsOutputToContain('Skipping duplicate run')
            ->assertExitCode(0);

        $thirdCount = count(File::files($this->testBackupDir));
        $this->assertEquals($firstCount, $thirdCount, 'Third scheduled run must not create duplicate file.');

        // 4. Manual Create Backup Now from Web UI runs independently
        $webResponse = $this->actingAs($this->superAdmin)->post(route('admin.settings.backup.run'));
        $webResponse->assertRedirect(route('admin.settings.backup'));
        $webResponse->assertSessionHas('success');

        $fourthCount = count(File::files($this->testBackupDir));
        $this->assertEquals($firstCount + 1, $fourthCount, 'Manual web backup must run independently.');

        // 5. Manual CLI backup (--manual) runs independently
        $this->artisan('system:backup --manual')
            ->expectsOutputToContain('Starting Rongdhonu.net system backup...')
            ->assertExitCode(0);

        $fifthCount = count(File::files($this->testBackupDir));
        $this->assertEquals($firstCount + 2, $fifthCount, 'Manual CLI backup must run independently.');
    }

    /**
     * 16. Persistent daily execution guard survives cache clear.
     */
    public function test_persistent_guard_survives_cache_clear(): void
    {
        Cache::forget('system_backup_last_scheduled_date');
        $settingService = app(SettingService::class);
        $settingService->set('backup_last_scheduled_date', null);

        // First run creates scheduled backup and saves to database setting
        $this->artisan('system:backup --scheduled')
            ->expectsOutputToContain('Starting Rongdhonu.net system backup...')
            ->assertExitCode(0);

        $countBefore = count(File::files($this->testBackupDir));

        // Simulate complete cache clear / Redis flush / restart
        Cache::flush();

        // Run scheduled backup again: database setting and audit log still guard against duplicate
        $this->artisan('system:backup --scheduled')
            ->expectsOutputToContain('Skipping duplicate run')
            ->assertExitCode(0);

        $countAfter = count(File::files($this->testBackupDir));
        $this->assertEquals($countBefore, $countAfter, 'Persistent database guard must prevent duplicates even if cache is cleared.');
    }

    /**
     * 17. Verify Laravel scheduler registration, Asia/Dhaka timezone, and 02:00 AM time.
     */
    public function test_scheduler_configuration_matches_asia_dhaka_and_time(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $backupEvent = $events->first(function ($event) {
            return str_contains($event->command ?? '', 'system:backup');
        });

        $this->assertNotNull($backupEvent, 'system:backup must be registered in Laravel scheduler.');
        $this->assertEquals('0 2 * * *', $backupEvent->expression, 'Scheduled backup must be configured for 02:00 AM daily.');
        $this->assertEquals('Asia/Dhaka', (string) $backupEvent->timezone, 'Scheduled backup must use Asia/Dhaka timezone.');
    }

    /**
     * 18. Scheduled backup skips when disabled in settings.
     */
    public function test_scheduled_backup_skips_when_disabled_in_settings(): void
    {
        $settingService = app(SettingService::class);
        $settingService->set('backup_enabled', 0);

        $this->artisan('system:backup --scheduled')
            ->expectsOutputToContain('Scheduled system backup is disabled in settings')
            ->assertExitCode(0);
    }

    /**
     * 17. Retention policy automatically deletes expired backups and preserves valid ones.
     */
    public function test_retention_policy_cleans_expired_backups(): void
    {
        // 1. Expired backup: 20 days old
        $expiredFilename = 'rongdhonu_backup_2026-09-01_00-00-00.sqlite';
        $expiredPath = $this->testBackupDir.'/'.$expiredFilename;
        File::put($expiredPath, "SQLite format 3\000".str_repeat('A', 500));
        touch($expiredPath, time() - (20 * 86400));

        // 2. Fresh backup: 2 days old
        $freshFilename = 'rongdhonu_backup_2026-09-29_00-00-00.sqlite';
        $freshPath = $this->testBackupDir.'/'.$freshFilename;
        File::put($freshPath, "SQLite format 3\000".str_repeat('B', 500));
        touch($freshPath, time() - (2 * 86400));

        // 3. Unrelated file in backup directory
        $unrelatedPath = $this->testBackupDir.'/.gitignore';
        File::put($unrelatedPath, "*\n!.gitignore\n");
        touch($unrelatedPath, time() - (30 * 86400));

        // Execute retention cleanup with 14-day window
        $cleaned = $this->backupService->cleanExpiredBackups(14);

        $this->assertEquals(1, $cleaned);
        $this->assertFileDoesNotExist($expiredPath, 'Expired backup must be deleted.');
        $this->assertFileExists($freshPath, 'Fresh backup within retention window must be preserved.');
        $this->assertFileExists($unrelatedPath, 'Unrelated file must never be deleted by backup retention.');
    }

    /**
     * 18. Safe pruning of invalid and mock test artifacts.
     */
    public function test_safe_pruning_of_mock_test_artifacts(): void
    {
        // Mock placeholder file
        $mockFile = $this->testBackupDir.'/rongdhonu_backup_mock.sqlite';
        File::put($mockFile, "-- Rongdhonu In-Memory Snapshot 2026-10-01\n");

        // Genuine backup file
        $genuineFile = $this->testBackupDir.'/rongdhonu_backup_genuine.sqlite';
        $pdo = new \PDO("sqlite:{$genuineFile}");
        $pdo->exec('CREATE TABLE sample (id INT);');
        unset($pdo);

        $this->artisan('system:backup --clean-invalid')
            ->expectsOutputToContain('Safely pruned 1 invalid/test placeholder file(s)')
            ->assertExitCode(0);

        $this->assertFileDoesNotExist($mockFile);
        $this->assertFileExists($genuineFile);
    }
}
