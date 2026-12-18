<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('recharges') && ! Schema::hasColumn('recharges', 'payment_status')) {
            Schema::table('recharges', function (Blueprint $table) {
                $table->string('payment_status', 20)->default('paid')->after('payment_method');
                $table->index('payment_status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('recharges') && Schema::hasColumn('recharges', 'payment_status')) {
            Schema::table('recharges', function (Blueprint $table) {
                $table->dropIndex(['payment_status']);
                $table->dropColumn('payment_status');
            });
        }
    }
};
