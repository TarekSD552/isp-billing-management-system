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
        if (! Schema::hasColumn('customers', 'is_connection_enabled')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->boolean('is_connection_enabled')->default(true)->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('customers', 'is_connection_enabled')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('is_connection_enabled');
            });
        }
    }
};
