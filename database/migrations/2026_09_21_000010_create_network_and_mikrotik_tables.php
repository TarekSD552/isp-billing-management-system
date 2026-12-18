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
        // 1. Routers table
        Schema::create('routers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('ip_address', 100);
            $table->unsignedSmallInteger('api_port')->default(8728);
            $table->unsignedSmallInteger('api_ssl_port')->default(8729);
            $table->boolean('use_ssl')->default(false);
            $table->string('username', 100);
            $table->text('password'); // encrypted with Crypt::encryptString
            $table->text('description')->nullable();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->string('status', 30)->default('unknown')->index(); // online, offline, error, unknown
            $table->string('identity', 100)->nullable();
            $table->string('ros_version', 50)->nullable();
            $table->string('board_name', 100)->nullable();
            $table->unsignedTinyInteger('cpu_load')->nullable();
            $table->unsignedBigInteger('free_memory')->nullable();
            $table->unsignedBigInteger('total_memory')->nullable();
            $table->string('uptime', 50)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_connected_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        // 2. Add router_id to customers table
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('router_id')->nullable()->after('area_id')->constrained('routers')->nullOnDelete();
        });

        // 3. Router Traffic Snapshots table (for real historical monitoring graphs)
        Schema::create('router_traffic_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('interface_name', 100);
            $table->unsignedBigInteger('rx_bps')->default(0);
            $table->unsignedBigInteger('tx_bps')->default(0);
            $table->unsignedBigInteger('rx_bytes')->default(0);
            $table->unsignedBigInteger('tx_bytes')->default(0);
            $table->unsignedInteger('active_pppoe')->default(0);
            $table->unsignedInteger('active_hotspot')->default(0);
            $table->timestamp('recorded_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_traffic_snapshots');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('router_id');
        });

        Schema::dropIfExists('routers');
    }
};
