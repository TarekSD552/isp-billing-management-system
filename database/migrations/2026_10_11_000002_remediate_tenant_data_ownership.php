<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safely remediate historical unscoped or misassigned records.
     */
    public function up(): void
    {
        $rongdhonuTenantId = DB::table('tenants')->where('slug', 'rongdhonu')->value('id') ?? 1;

        // 1. Reassign Customer 6 (Tarek Rahaman, RNG-1001) to Rongdhonu.net (Tenant 1)
        if (Schema::hasTable('customers')) {
            DB::table('customers')
                ->where('customer_code', 'RNG-1001')
                ->update(['tenant_id' => $rongdhonuTenantId]);
        }

        // 2. Reassign associated bills for Customer 6 to Rongdhonu.net (resolve bill_number collision)
        if (Schema::hasTable('bills')) {
            $billsToMove = DB::table('bills')->where('customer_id', 6)->where('tenant_id', '!=', $rongdhonuTenantId)->get();
            foreach ($billsToMove as $b) {
                $billNumber = $b->bill_number;
                while (DB::table('bills')->where('tenant_id', $rongdhonuTenantId)->where('bill_number', $billNumber)->exists()) {
                    $billNumber = 'BILL-202610-'.str_pad((string) (DB::table('bills')->where('tenant_id', $rongdhonuTenantId)->count() + 10), 4, '0', STR_PAD_LEFT);
                }
                DB::table('bills')->where('id', $b->id)->update([
                    'bill_number' => $billNumber,
                    'tenant_id' => $rongdhonuTenantId,
                ]);
            }
        }

        // 3. Reassign associated payments for Customer 6 to Rongdhonu.net (resolve payment_number collision)
        if (Schema::hasTable('payments')) {
            $paymentsToMove = DB::table('payments')->where('customer_id', 6)->where('tenant_id', '!=', $rongdhonuTenantId)->get();
            foreach ($paymentsToMove as $p) {
                $payNumber = $p->payment_number;
                while (DB::table('payments')->where('tenant_id', $rongdhonuTenantId)->where('payment_number', $payNumber)->exists()) {
                    $payNumber = 'PAY-202610-'.str_pad((string) (DB::table('payments')->where('tenant_id', $rongdhonuTenantId)->count() + 10), 4, '0', STR_PAD_LEFT);
                }
                DB::table('payments')->where('id', $p->id)->update([
                    'payment_number' => $payNumber,
                    'tenant_id' => $rongdhonuTenantId,
                ]);
            }
        }

        // 4. Reassign associated recharges for Customer 6 to Rongdhonu.net (resolve recharge_number collision)
        if (Schema::hasTable('recharges')) {
            $rechargesToMove = DB::table('recharges')->where('customer_id', 6)->where('tenant_id', '!=', $rongdhonuTenantId)->get();
            foreach ($rechargesToMove as $r) {
                $rchNumber = $r->recharge_number;
                while (DB::table('recharges')->where('tenant_id', $rongdhonuTenantId)->where('recharge_number', $rchNumber)->exists()) {
                    $rchNumber = 'RCH-202610-'.str_pad((string) (DB::table('recharges')->where('tenant_id', $rongdhonuTenantId)->count() + 10), 4, '0', STR_PAD_LEFT);
                }
                DB::table('recharges')->where('id', $r->id)->update([
                    'recharge_number' => $rchNumber,
                    'tenant_id' => $rongdhonuTenantId,
                ]);
            }
        }

        // 5. Reassign associated financial transactions for Customer 6 to Rongdhonu.net (resolve transaction_number collision)
        if (Schema::hasTable('financial_transactions')) {
            $ftsToMove = DB::table('financial_transactions')->where('customer_id', 6)->where('tenant_id', '!=', $rongdhonuTenantId)->get();
            foreach ($ftsToMove as $ft) {
                $txNumber = $ft->transaction_number;
                while (DB::table('financial_transactions')->where('tenant_id', $rongdhonuTenantId)->where('transaction_number', $txNumber)->exists()) {
                    $txNumber = 'INC-202610-'.str_pad((string) (DB::table('financial_transactions')->where('tenant_id', $rongdhonuTenantId)->count() + 10), 4, '0', STR_PAD_LEFT);
                }
                DB::table('financial_transactions')->where('id', $ft->id)->update([
                    'transaction_number' => $txNumber,
                    'tenant_id' => $rongdhonuTenantId,
                ]);
            }
        }

        // 6. Ensure Rongdhonu users (User 14: rng1001, User 15: test_technician) are assigned to Rongdhonu.net
        if (Schema::hasTable('users')) {
            DB::table('users')
                ->whereIn('username', ['rng1001', 'test_technician'])
                ->whereNull('tenant_id')
                ->update(['tenant_id' => $rongdhonuTenantId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op to preserve production data integrity
    }
};
