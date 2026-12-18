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
        Schema::table('tenants', function (Blueprint $table) {
            $table->timestamp('onboarding_completed_at')->nullable()->after('notes');
            $table->unsignedTinyInteger('onboarding_step')->default(1)->after('onboarding_completed_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });

        // Mark existing canonical Rongdhonu.net tenant as onboarding completed
        DB::table('tenants')
            ->where('slug', 'rongdhonu')
            ->update([
                'onboarding_completed_at' => now(),
                'onboarding_step' => 4,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['onboarding_completed_at', 'onboarding_step']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['must_change_password']);
        });
    }
};
