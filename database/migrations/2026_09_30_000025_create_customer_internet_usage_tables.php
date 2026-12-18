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
        // 1. Raw Periodic Usage Snapshots / Poll Audit Records
        Schema::create('customer_usage_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->foreignId('router_id')->nullable()->constrained('routers')->nullOnDelete();
            $table->string('pppoe_username', 100)->index();
            $table->string('interface_name', 100)->nullable();
            $table->timestamp('recorded_at')->index();
            $table->unsignedBigInteger('raw_rx_bytes')->default(0)->comment('RouterOS rx-byte: client upload counter');
            $table->unsignedBigInteger('raw_tx_bytes')->default(0)->comment('RouterOS tx-byte: client download counter');
            $table->unsignedBigInteger('download_delta')->default(0)->comment('Calculated download bytes added');
            $table->unsignedBigInteger('upload_delta')->default(0)->comment('Calculated upload bytes added');
            $table->string('session_uptime', 50)->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'recorded_at']);
        });

        // 2. High-Performance Daily Usage Aggregations
        Schema::create('customer_daily_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->foreignId('router_id')->nullable()->constrained('routers')->nullOnDelete();
            $table->date('usage_date')->index();
            $table->unsignedBigInteger('download_bytes')->default(0);
            $table->unsignedBigInteger('upload_bytes')->default(0);
            $table->unsignedBigInteger('total_bytes')->default(0);
            $table->timestamps();

            $table->unique(['customer_id', 'usage_date']);
            $table->index(['customer_id', 'usage_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_daily_usages');
        Schema::dropIfExists('customer_usage_records');
    }
};
