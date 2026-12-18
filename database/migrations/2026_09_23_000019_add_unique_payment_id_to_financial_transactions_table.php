<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Clean up duplicate financial transactions created before idempotency enforcement
        $duplicatePaymentIds = DB::table('financial_transactions')
            ->select('payment_id')
            ->whereNotNull('payment_id')
            ->groupBy('payment_id')
            ->havingRaw('count(*) > 1')
            ->pluck('payment_id');

        foreach ($duplicatePaymentIds as $paymentId) {
            $keepId = DB::table('financial_transactions')
                ->where('payment_id', $paymentId)
                ->orderBy('id', 'asc')
                ->value('id');

            DB::table('financial_transactions')
                ->where('payment_id', $paymentId)
                ->where('id', '!=', $keepId)
                ->delete();
        }

        // 2. Add unique index to permanently guarantee 1-to-1 payment to financial income mapping
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->unique('payment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->dropUnique(['payment_id']);
        });
    }
};
