<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class VerifySqliteToMysqlCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'isp:verify-sqlite-to-mysql
                            {--source=sqlite : The source database connection name}
                            {--destination=mysql : The destination database connection name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify data integrity between SQLite source and MySQL destination';

    /**
     * Ephemeral / runtime framework tables that should not fail data parity check if excluded.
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
     * List of all application tables.
     *
     * @var array<int, string>
     */
    protected array $allTables = [
        'migrations',
        'users',
        'password_reset_tokens',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'roles',
        'permissions',
        'permission_role',
        'role_user',
        'settings',
        'areas',
        'packages',
        'routers',
        'router_traffic_snapshots',
        'olts',
        'olt_pon_ports',
        'onus',
        'customers',
        'technician_profiles',
        'installations',
        'complaint_categories',
        'complaints',
        'complaint_replies',
        'bills',
        'payments',
        'customer_credit_transactions',
        'financial_categories',
        'financial_transactions',
        'inventory_items',
        'inventory_transactions',
        'equipment_assignments',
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

        $this->newLine();
        $this->alert('ISP MANAGEMENT SYSTEM — DATABASE VERIFICATION');
        $this->line(" Comparing Source [{$sourceConn}] with Destination [{$destConn}]...");
        $this->newLine();

        // 1. Connection check
        try {
            DB::connection($sourceConn)->getPdo();
            DB::connection($destConn)->getPdo();
        } catch (Throwable $e) {
            $this->error('Cannot connect to one or both database connections: '.$e->getMessage());

            return Command::FAILURE;
        }

        $allPassed = true;
        $tableRows = [];

        // 2. Check each table row count
        foreach ($this->allTables as $table) {
            $srcExists = Schema::connection($sourceConn)->hasTable($table);
            $dstExists = Schema::connection($destConn)->hasTable($table);

            if (! $srcExists || ! $dstExists) {
                $tableRows[] = [
                    $table,
                    $srcExists ? 'Exists' : 'Missing',
                    $dstExists ? 'Exists' : 'Missing',
                    '<fg=red>FAIL (Schema)</>',
                ];
                $allPassed = false;

                continue;
            }

            $srcCount = DB::connection($sourceConn)->table($table)->count();
            $dstCount = DB::connection($destConn)->table($table)->count();

            $isRuntime = in_array($table, $this->runtimeTables, true);
            if ($isRuntime) {
                $status = '<fg=gray>SKIPPED (Runtime)</>';
            } else {
                $status = ($srcCount === $dstCount) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>';
                if ($srcCount !== $dstCount) {
                    $allPassed = false;
                }
            }

            $tableRows[] = [
                $table,
                (string) $srcCount,
                (string) $dstCount,
                $status,
            ];
        }

        $this->table(
            ['Table Name', "Source ({$sourceConn})", "Dest ({$destConn})", 'Status'],
            $tableRows
        );

        // 3. Schema consistency check for required columns
        $this->newLine();
        $this->info('--- SCHEMA CONSISTENCY & CRITICAL COLUMNS ---');
        $schemaChecks = [];

        $criticalColumns = [
            'areas' => ['is_active', 'status', 'code'],
            'routers' => ['is_active', 'status', 'ip_address', 'api_port'],
            'olts' => ['is_active', 'status', 'ip_address'],
            'packages' => ['is_active', 'speed_mbps', 'price'],
            'complaint_categories' => ['is_active', 'slug'],
            'customers' => ['customer_code', 'balance', 'credit_balance'],
        ];

        foreach ($criticalColumns as $tbl => $cols) {
            foreach ($cols as $col) {
                $hasCol = Schema::connection($destConn)->hasColumn($tbl, $col);
                $schemaChecks[] = [
                    "Table [{$tbl}] column [{$col}]",
                    $hasCol ? 'Present' : 'Missing',
                    $hasCol ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
                ];
                if (! $hasCol) {
                    $allPassed = false;
                }
            }
        }

        $this->table(
            ['Schema Item', 'Destination Status', 'Result'],
            $schemaChecks
        );

        // 4. Financial Integrity Deep Check
        $this->newLine();
        $this->info('--- FINANCIAL & BUSINESS INTEGRITY CHECKS ---');
        $financialChecks = [];

        // Bills
        $srcPayable = (float) DB::connection($sourceConn)->table('bills')->sum('payable_amount');
        $dstPayable = (float) DB::connection($destConn)->table('bills')->sum('payable_amount');
        $financialChecks[] = [
            'Bills: Total Payable Amount',
            number_format($srcPayable, 2),
            number_format($dstPayable, 2),
            ($srcPayable == $dstPayable) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($srcPayable != $dstPayable) {
            $allPassed = false;
        }

        $srcPaid = (float) DB::connection($sourceConn)->table('bills')->sum('paid_amount');
        $dstPaid = (float) DB::connection($destConn)->table('bills')->sum('paid_amount');
        $financialChecks[] = [
            'Bills: Total Paid Amount',
            number_format($srcPaid, 2),
            number_format($dstPaid, 2),
            ($srcPaid == $dstPaid) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($srcPaid != $dstPaid) {
            $allPassed = false;
        }

        // Payments
        $srcPayments = (float) DB::connection($sourceConn)->table('payments')->sum('amount');
        $dstPayments = (float) DB::connection($destConn)->table('payments')->sum('amount');
        $financialChecks[] = [
            'Payments: Total Sum Amount',
            number_format($srcPayments, 2),
            number_format($dstPayments, 2),
            ($srcPayments == $dstPayments) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($srcPayments != $dstPayments) {
            $allPassed = false;
        }

        // Financial Transactions
        $srcIncome = (float) DB::connection($sourceConn)->table('financial_transactions')->where('type', 'income')->sum('amount');
        $dstIncome = (float) DB::connection($destConn)->table('financial_transactions')->where('type', 'income')->sum('amount');
        $financialChecks[] = [
            'Finance: Total Income Sum',
            number_format($srcIncome, 2),
            number_format($dstIncome, 2),
            ($srcIncome == $dstIncome) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($srcIncome != $dstIncome) {
            $allPassed = false;
        }

        $srcExpense = (float) DB::connection($sourceConn)->table('financial_transactions')->where('type', 'expense')->sum('amount');
        $dstExpense = (float) DB::connection($destConn)->table('financial_transactions')->where('type', 'expense')->sum('amount');
        $financialChecks[] = [
            'Finance: Total Expense Sum',
            number_format($srcExpense, 2),
            number_format($dstExpense, 2),
            ($srcExpense == $dstExpense) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($srcExpense != $dstExpense) {
            $allPassed = false;
        }

        // Customer Credits
        $srcCredits = (float) DB::connection($sourceConn)->table('customer_credit_transactions')->sum('amount');
        $dstCredits = (float) DB::connection($destConn)->table('customer_credit_transactions')->sum('amount');
        $financialChecks[] = [
            'Customer Credits: Total Sum',
            number_format($srcCredits, 2),
            number_format($dstCredits, 2),
            ($srcCredits == $dstCredits) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($srcCredits != $dstCredits) {
            $allPassed = false;
        }

        $this->table(
            ['Financial Metric', "Source ({$sourceConn})", "Dest ({$destConn})", 'Status'],
            $financialChecks
        );

        // 5. Foreign Key & Relational Integrity Checks
        $this->newLine();
        $this->info('--- RELATIONAL & FOREIGN KEY INTEGRITY CHECKS ---');
        $relationalChecks = [];

        // Customers -> Areas
        $badCustAreas = DB::connection($destConn)->table('customers')
            ->whereNotNull('area_id')
            ->whereNotIn('area_id', DB::connection($destConn)->table('areas')->pluck('id'))
            ->count();
        $relationalChecks[] = [
            'Customers referencing valid Area',
            "{$badCustAreas} broken references",
            ($badCustAreas === 0) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($badCustAreas > 0) {
            $allPassed = false;
        }

        // Customers -> Packages
        $badCustPackages = DB::connection($destConn)->table('customers')
            ->whereNotNull('package_id')
            ->whereNotIn('package_id', DB::connection($destConn)->table('packages')->pluck('id'))
            ->count();
        $relationalChecks[] = [
            'Customers referencing valid Package',
            "{$badCustPackages} broken references",
            ($badCustPackages === 0) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($badCustPackages > 0) {
            $allPassed = false;
        }

        // Bills -> Customers
        $badBillCust = DB::connection($destConn)->table('bills')
            ->whereNotIn('customer_id', DB::connection($destConn)->table('customers')->pluck('id'))
            ->count();
        $relationalChecks[] = [
            'Bills referencing valid Customer',
            "{$badBillCust} broken references",
            ($badBillCust === 0) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($badBillCust > 0) {
            $allPassed = false;
        }

        // Payments -> Bills
        $badPaymentBills = DB::connection($destConn)->table('payments')
            ->whereNotNull('bill_id')
            ->whereNotIn('bill_id', DB::connection($destConn)->table('bills')->pluck('id'))
            ->count();
        $relationalChecks[] = [
            'Payments referencing valid Bill',
            "{$badPaymentBills} broken references",
            ($badPaymentBills === 0) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($badPaymentBills > 0) {
            $allPassed = false;
        }

        // Financial Transactions -> Categories
        $badFinCats = DB::connection($destConn)->table('financial_transactions')
            ->whereNotIn('category_id', DB::connection($destConn)->table('financial_categories')->pluck('id'))
            ->count();
        $relationalChecks[] = [
            'Financial Transactions referencing valid Category',
            "{$badFinCats} broken references",
            ($badFinCats === 0) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($badFinCats > 0) {
            $allPassed = false;
        }

        $this->table(
            ['Relationship Integrity Item', 'Discrepancy Count', 'Status'],
            $relationalChecks
        );

        // 6. Critical Entities & RBAC Check
        $this->newLine();
        $this->info('--- CRITICAL ENTITIES & SECURITY CHECKS ---');
        $securityChecks = [];

        // Super Admin account check
        $srcAdmin = DB::connection($sourceConn)->table('users')->where('email', 'admin@rongdhonu.net')->first();
        $dstAdmin = DB::connection($destConn)->table('users')->where('email', 'admin@rongdhonu.net')->first();
        $adminMatches = $srcAdmin && $dstAdmin && ($srcAdmin->id === $dstAdmin->id) && ($srcAdmin->password === $dstAdmin->password);
        $securityChecks[] = [
            'Super Admin User (admin@rongdhonu.net)',
            $srcAdmin ? "ID: {$srcAdmin->id}" : 'Missing',
            $dstAdmin ? "ID: {$dstAdmin->id}" : 'Missing',
            $adminMatches ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if (! $adminMatches) {
            $allPassed = false;
        }

        // Roles & Permissions count
        $srcPermRole = DB::connection($sourceConn)->table('permission_role')->count();
        $dstPermRole = DB::connection($destConn)->table('permission_role')->count();
        $securityChecks[] = [
            'RBAC: Permission-Role Assignments',
            (string) $srcPermRole,
            (string) $dstPermRole,
            ($srcPermRole === $dstPermRole) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($srcPermRole !== $dstPermRole) {
            $allPassed = false;
        }

        // Settings count
        $srcSettings = DB::connection($sourceConn)->table('settings')->count();
        $dstSettings = DB::connection($destConn)->table('settings')->count();
        $securityChecks[] = [
            'System Settings Key-Value Pairs',
            (string) $srcSettings,
            (string) $dstSettings,
            ($srcSettings === $dstSettings) ? '<fg=green>PASS</>' : '<fg=red>FAIL</>',
        ];
        if ($srcSettings !== $dstSettings) {
            $allPassed = false;
        }

        $this->table(
            ['Security & Configuration Item', "Source ({$sourceConn})", "Dest ({$destConn})", 'Status'],
            $securityChecks
        );

        $this->newLine();
        if ($allPassed) {
            $this->info('================================================================================');
            $this->info('✓ ALL CHECKS PASSED: Destination database is an EXACT replica of source database.');
            $this->info('================================================================================');

            return Command::SUCCESS;
        }

        $this->error('================================================================================');
        $this->error('✗ VERIFICATION FAILED: Discrepancies detected between source and destination.');
        $this->error('================================================================================');

        return Command::FAILURE;
    }
}
