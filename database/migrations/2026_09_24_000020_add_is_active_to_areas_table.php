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
        if (Schema::hasTable('areas') && ! Schema::hasColumn('areas', 'is_active')) {
            Schema::table('areas', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('status')->index();
            });

            // Backfill existing areas based on status column
            DB::table('areas')->where('status', 'active')->update(['is_active' => true]);
            DB::table('areas')->where('status', '!=', 'active')->update(['is_active' => false]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('areas') && Schema::hasColumn('areas', 'is_active')) {
            Schema::table('areas', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
