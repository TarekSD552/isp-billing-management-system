<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * All ISP operational tables requiring tenant_id scoping.
     */
    protected array $tables = [
        'customers',
        'customer_credit_transactions',
        'customer_daily_usages',
        'customer_usage_records',
        'package_change_requests',
        'areas',
        'packages',
        'pops',
        'bills',
        'payments',
        'recharges',
        'financial_transactions',
        'financial_categories',
        'fund_transfers',
        'manager_balances',
        'manager_balance_transactions',
        'bandwidth_providers',
        'bandwidth_customers',
        'bandwidth_purchase_bills',
        'bandwidth_purchase_services',
        'bandwidth_sale_invoices',
        'rental_partners',
        'rental_bills',
        'routers',
        'router_profile_mappings',
        'router_traffic_snapshots',
        'olts',
        'olt_pon_ports',
        'onus',
        'technician_profiles',
        'installations',
        'inventory_items',
        'inventory_transactions',
        'equipment_assignments',
        'complaints',
        'complaint_categories',
        'complaint_replies',
        'sms_logs',
        'banners',
        'system_notifications',
        'audit_logs',
        'settings',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Resolve initial canonical tenant ID
        $initialTenantId = DB::table('tenants')->where('slug', 'rongdhonu')->value('id')
            ?? DB::table('tenants')->value('id')
            ?? 1;

        // 2. Add tenant_id to each table safely
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                if (! Schema::hasColumn($tableName, 'tenant_id')) {
                    Schema::table($tableName, function (Blueprint $table) {
                        $table->unsignedBigInteger('tenant_id')->nullable()->index();
                    });
                }

                // 3. Backfill existing records with initial Rongdhonu.net tenant ID
                DB::table($tableName)->whereNull('tenant_id')->update(['tenant_id' => $initialTenantId]);
            }
        }

        // 4. Safely transition global unique constraints to tenant-scoped composite unique constraints
        $uniqueTransitions = [
            ['table' => 'bills', 'old_index' => 'bills_bill_number_unique', 'col' => 'bill_number', 'new_index' => 'bills_tenant_bill_number_unique'],
            ['table' => 'payments', 'old_index' => 'payments_payment_number_unique', 'col' => 'payment_number', 'new_index' => 'payments_tenant_payment_number_unique'],
            ['table' => 'customers', 'old_index' => 'customers_customer_code_unique', 'col' => 'customer_code', 'new_index' => 'customers_tenant_customer_code_unique'],
            ['table' => 'customers', 'old_index' => 'customers_pppoe_username_unique', 'col' => 'pppoe_username', 'new_index' => 'customers_tenant_pppoe_username_unique'],
            ['table' => 'routers', 'old_index' => 'routers_name_unique', 'col' => 'name', 'new_index' => 'routers_tenant_name_unique'],
            ['table' => 'olts', 'old_index' => 'olts_name_unique', 'col' => 'name', 'new_index' => 'olts_tenant_name_unique'],
            ['table' => 'areas', 'old_index' => 'areas_code_unique', 'col' => 'code', 'new_index' => 'areas_tenant_code_unique'],
            ['table' => 'pops', 'old_index' => 'pops_code_unique', 'col' => 'code', 'new_index' => 'pops_tenant_code_unique'],
            ['table' => 'recharges', 'old_index' => 'recharges_recharge_number_unique', 'col' => 'recharge_number', 'new_index' => 'recharges_tenant_recharge_number_unique'],
            ['table' => 'financial_transactions', 'old_index' => 'financial_transactions_transaction_number_unique', 'col' => 'transaction_number', 'new_index' => 'ft_tenant_transaction_number_unique'],
            ['table' => 'customer_credit_transactions', 'old_index' => 'customer_credit_transactions_transaction_number_unique', 'col' => 'transaction_number', 'new_index' => 'cct_tenant_transaction_number_unique'],
            ['table' => 'complaints', 'old_index' => 'complaints_ticket_number_unique', 'col' => 'ticket_number', 'new_index' => 'complaints_tenant_ticket_number_unique'],
            ['table' => 'inventory_items', 'old_index' => 'inventory_items_item_code_unique', 'col' => 'item_code', 'new_index' => 'inventory_items_tenant_item_code_unique'],
            ['table' => 'installations', 'old_index' => 'installations_installation_code_unique', 'col' => 'installation_code', 'new_index' => 'installations_tenant_installation_code_unique'],
            ['table' => 'settings', 'old_index' => 'settings_key_unique', 'col' => 'key', 'new_index' => 'settings_tenant_key_unique'],
        ];

        foreach ($uniqueTransitions as $cfg) {
            $tbl = $cfg['table'];
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, $cfg['col'])) {
                try {
                    DB::statement("DROP INDEX IF EXISTS {$cfg['old_index']}");
                } catch (Throwable $e) {
                }

                try {
                    Schema::table($tbl, function (Blueprint $table) use ($cfg) {
                        $table->unique(['tenant_id', $cfg['col']], $cfg['new_index']);
                    });
                } catch (Throwable $e) {
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('tenant_id');
                });
            }
        }
    }
};
