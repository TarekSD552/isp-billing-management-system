<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('platform_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('platform_owner'); // platform_owner, platform_admin, platform_support
            $table->string('status')->default('active'); // active, suspended, inactive
            $table->rememberToken();
            $table->dateTime('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamps();
        });

        // Seed default Platform Owner account
        DB::table('platform_users')->insert([
            'name' => 'Platform Super Owner',
            'email' => 'owner@platform.rongdhonu.net',
            'password' => Hash::make('PlatformOwner2026!'),
            'role' => 'platform_owner',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_users');
    }
};
