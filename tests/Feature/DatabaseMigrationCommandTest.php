<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseMigrationCommandTest extends TestCase
{
    use RefreshDatabase;

    protected string $testDbPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->testDbPath = database_path('test_migration_dest.sqlite');
        if (File::exists($this->testDbPath)) {
            File::delete($this->testDbPath);
        }
        File::put($this->testDbPath, '');

        Config::set('database.connections.dest_test', [
            'driver' => 'sqlite',
            'database' => $this->testDbPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }

    protected function tearDown(): void
    {
        if (File::exists($this->testDbPath)) {
            File::delete($this->testDbPath);
        }

        parent::tearDown();
    }

    /**
     * Test command rejects identical source and destination.
     */
    public function test_rejects_identical_source_and_destination(): void
    {
        $exitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'sqlite',
        ]);

        $this->assertEquals(1, $exitCode);
        $output = Artisan::output();
        $this->assertStringContainsString('CRITICAL SAFETY ERROR', $output);
    }

    /**
     * Test command rejects when destination schema is not migrated yet.
     */
    public function test_rejects_unmigrated_destination(): void
    {
        $exitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
        ]);

        $this->assertEquals(1, $exitCode);
        $output = Artisan::output();
        $this->assertStringContainsString('Destination database does not have required tables yet', $output);
    }

    /**
     * Test fresh migration creates all critical columns including is_active on areas and routers.
     */
    public function test_fresh_migration_schema_includes_is_active_on_areas_and_routers(): void
    {
        Artisan::call('migrate', [
            '--database' => 'dest_test',
            '--force' => true,
        ]);

        $this->assertTrue(Schema::connection('dest_test')->hasColumn('areas', 'is_active'));
        $this->assertTrue(Schema::connection('dest_test')->hasColumn('areas', 'status'));
        $this->assertTrue(Schema::connection('dest_test')->hasColumn('routers', 'is_active'));
        $this->assertTrue(Schema::connection('dest_test')->hasColumn('routers', 'status'));
        $this->assertTrue(Schema::connection('dest_test')->hasColumn('olts', 'is_active'));
        $this->assertTrue(Schema::connection('dest_test')->hasColumn('packages', 'is_active'));
        $this->assertTrue(Schema::connection('dest_test')->hasColumn('complaint_categories', 'is_active'));
    }

    /**
     * Test full migration and verification into destination database.
     */
    public function test_full_migration_and_verification_pipeline(): void
    {
        // 1. Run migrations on destination database
        Artisan::call('migrate', [
            '--database' => 'dest_test',
            '--force' => true,
        ]);

        // Seed sample customer, bill, and payment to test relational data transfer
        $area = DB::connection('sqlite')->table('areas')->first();
        $package = DB::connection('sqlite')->table('packages')->first();
        $user = DB::connection('sqlite')->table('users')->first();

        $customerId = DB::connection('sqlite')->table('customers')->insertGetId([
            'user_id' => $user->id,
            'customer_code' => 'TEST-001',
            'full_name' => 'Test Customer',
            'phone' => '01700000000',
            'email' => 'testcust@example.com',
            'area_id' => $area->id,
            'package_id' => $package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'testuser001',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => 0.00,
            'credit_balance' => 0.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $billId = DB::connection('sqlite')->table('bills')->insertGetId([
            'bill_number' => 'BILL-2026-TEST',
            'customer_id' => $customerId,
            'package_id' => $package->id,
            'billing_month' => '2026-09',
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'expiry_date' => now()->addDays(30)->toDateString(),
            'current_bill' => 500.00,
            'payable_amount' => 500.00,
            'paid_amount' => 500.00,
            'due_amount' => 0.00,
            'status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::connection('sqlite')->table('payments')->insert([
            'payment_number' => 'PAY-2026-TEST',
            'customer_id' => $customerId,
            'bill_id' => $billId,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'status' => 'verified',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $category = DB::connection('sqlite')->table('financial_categories')->first();
        DB::connection('sqlite')->table('financial_transactions')->insert([
            'transaction_number' => 'FT-2026-TEST',
            'category_id' => $category->id,
            'type' => 'income',
            'customer_id' => $customerId,
            'amount' => 500.00,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Perform live data transfer
        $exitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
            '--chunk' => 100,
        ]);

        $output = Artisan::output();
        $this->assertEquals(0, $exitCode, $output);
        $this->assertStringContainsString('MIGRATION COMPLETED', $output);

        // 3. Verify row counts between source and destination for key business tables
        $tablesToVerify = ['users', 'areas', 'packages', 'customers', 'bills', 'payments', 'financial_transactions'];
        foreach ($tablesToVerify as $table) {
            $sourceCount = DB::connection('sqlite')->table($table)->count();
            $destCount = DB::connection('dest_test')->table($table)->count();
            $this->assertEquals($sourceCount, $destCount, "Count mismatch on table {$table}");
            $this->assertGreaterThan(0, $destCount, "Table {$table} should have records");
        }

        // 4. Verify primary IDs and passwords are preserved
        $sourceAdmin = DB::connection('sqlite')->table('users')->where('email', 'admin@rongdhonu.net')->first();
        $destAdmin = DB::connection('dest_test')->table('users')->where('email', 'admin@rongdhonu.net')->first();
        $this->assertNotNull($destAdmin);
        $this->assertEquals($sourceAdmin->id, $destAdmin->id);
        $this->assertEquals($sourceAdmin->password, $destAdmin->password);

        // 5. Verify financial totals
        $sourceBills = (float) DB::connection('sqlite')->table('bills')->sum('payable_amount');
        $destBills = (float) DB::connection('dest_test')->table('bills')->sum('payable_amount');
        $this->assertEquals($sourceBills, $destBills);

        $sourcePayments = (float) DB::connection('sqlite')->table('payments')->sum('amount');
        $destPayments = (float) DB::connection('dest_test')->table('payments')->sum('amount');
        $this->assertEquals($sourcePayments, $destPayments);

        // 6. Test verification command passes
        $verifyExitCode = Artisan::call('isp:verify-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
        ]);
        $verifyOutput = Artisan::output();
        $this->assertEquals(0, $verifyExitCode, $verifyOutput);
        $this->assertStringContainsString('ALL CHECKS PASSED', $verifyOutput);
    }

    /**
     * Test command prevents duplicates when accidentally executed more than once.
     */
    public function test_prevents_duplicate_records_on_subsequent_runs(): void
    {
        // 1. Run migrations and initial data migration
        Artisan::call('migrate', [
            '--database' => 'dest_test',
            '--force' => true,
        ]);

        $exitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
            '--chunk' => 100,
        ]);
        $this->assertEquals(0, $exitCode);

        $usersCountInitial = DB::connection('dest_test')->table('users')->count();
        $areasCountInitial = DB::connection('dest_test')->table('areas')->count();
        $packagesCountInitial = DB::connection('dest_test')->table('packages')->count();
        $billsCountInitial = DB::connection('dest_test')->table('bills')->count();
        $paymentsCountInitial = DB::connection('dest_test')->table('payments')->count();

        // 2. Re-run migration with --mode=upsert (safe sync)
        $reRunExitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
            '--mode' => 'upsert',
            '--chunk' => 100,
        ]);
        $this->assertEquals(0, $reRunExitCode);

        // 3. Assert counts did NOT duplicate
        $this->assertEquals($usersCountInitial, DB::connection('dest_test')->table('users')->count());
        $this->assertEquals($areasCountInitial, DB::connection('dest_test')->table('areas')->count());
        $this->assertEquals($packagesCountInitial, DB::connection('dest_test')->table('packages')->count());
        $this->assertEquals($billsCountInitial, DB::connection('dest_test')->table('bills')->count());
        $this->assertEquals($paymentsCountInitial, DB::connection('dest_test')->table('payments')->count());

        // 4. Re-run migration with --mode=skip
        $skipExitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
            '--mode' => 'skip',
            '--chunk' => 100,
        ]);
        $this->assertEquals(0, $skipExitCode);

        $this->assertEquals($usersCountInitial, DB::connection('dest_test')->table('users')->count());
        $this->assertEquals($areasCountInitial, DB::connection('dest_test')->table('areas')->count());
        $this->assertEquals($packagesCountInitial, DB::connection('dest_test')->table('packages')->count());
        $this->assertEquals($billsCountInitial, DB::connection('dest_test')->table('bills')->count());
        $this->assertEquals($paymentsCountInitial, DB::connection('dest_test')->table('payments')->count());
    }

    /**
     * Test runtime / ephemeral tables (cache, sessions) are excluded from transfer.
     */
    public function test_runtime_tables_are_excluded_from_migration(): void
    {
        Artisan::call('migrate', [
            '--database' => 'dest_test',
            '--force' => true,
        ]);

        // Insert dummy session & cache entry into source
        DB::connection('sqlite')->table('sessions')->insert([
            'id' => 'sess_test_dummy_123',
            'payload' => 'dummy',
            'last_activity' => time(),
        ]);

        DB::connection('sqlite')->table('cache')->insert([
            'key' => 'cache_test_key_abc',
            'value' => 'dummy_val',
            'expiration' => time() + 3600,
        ]);

        $exitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
        ]);
        $this->assertEquals(0, $exitCode);

        // Destination sessions and cache should NOT have these source records
        $destSession = DB::connection('dest_test')->table('sessions')->where('id', 'sess_test_dummy_123')->first();
        $destCache = DB::connection('dest_test')->table('cache')->where('key', 'cache_test_key_abc')->first();

        $this->assertNull($destSession, 'Sessions should not be copied to destination');
        $this->assertNull($destCache, 'Cache should not be copied to destination');

        // Cleanup dummy entries
        DB::connection('sqlite')->table('sessions')->where('id', 'sess_test_dummy_123')->delete();
        DB::connection('sqlite')->table('cache')->where('key', 'cache_test_key_abc')->delete();
    }

    /**
     * Test command refuses to overwrite without --force when destination already has data.
     */
    public function test_refuses_overwrite_without_force_flag(): void
    {
        // Migrate and seed 1 user in destination
        Artisan::call('migrate', [
            '--database' => 'dest_test',
            '--force' => true,
        ]);

        DB::connection('dest_test')->table('users')->insert([
            'name' => 'Existing User',
            'email' => 'existing@test.com',
            'password' => 'secret',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Attempt transfer without --force
        $exitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
        ]);

        $this->assertEquals(1, $exitCode);
        $output = Artisan::output();
        $this->assertStringContainsString('Destination database already contains business data', $output);
        $this->assertStringContainsString('pass the --force flag', $output);

        // Now run with --force
        $forceExitCode = Artisan::call('isp:migrate-sqlite-to-mysql', [
            '--source' => 'sqlite',
            '--destination' => 'dest_test',
            '--force' => true,
        ]);

        $this->assertEquals(0, $forceExitCode, Artisan::output());
    }
}
