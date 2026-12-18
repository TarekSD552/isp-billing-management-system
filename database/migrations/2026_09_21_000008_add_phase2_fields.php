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
        Schema::table('packages', function (Blueprint $table) {
            $table->unsignedInteger('upload_speed_mbps')->nullable()->after('speed_mbps');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('monthly_bill', 10, 2)->nullable()->after('package_id');
            $table->date('connection_date')->nullable()->after('billing_cycle_day');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('upload_speed_mbps');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['monthly_bill', 'connection_date']);
        });
    }
};
