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
        Schema::create('onus', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('serial_number', 100)->unique();
            $table->string('mac_address', 50)->nullable()->index();
            $table->foreignId('olt_id')->nullable()->constrained('olts')->nullOnDelete();
            $table->foreignId('olt_pon_port_id')->nullable()->constrained('olt_pon_ports')->nullOnDelete();
            $table->string('pon_port_name', 50)->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('brand', 50)->nullable();
            $table->string('model', 50)->nullable();
            $table->decimal('rx_power', 6, 2)->nullable(); // in dBm
            $table->decimal('tx_power', 6, 2)->nullable(); // in dBm
            $table->decimal('temperature', 5, 2)->nullable(); // in Celsius
            $table->decimal('voltage', 5, 2)->nullable(); // in Volts
            $table->unsignedInteger('distance_meters')->nullable();
            $table->string('status', 30)->default('offline')->index(); // online, offline, active, disabled, pending
            $table->timestamp('last_seen_at')->nullable();
            $table->string('uptime', 50)->nullable();
            $table->string('firmware_version', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('olt_id')->nullable()->after('router_id')->constrained('olts')->nullOnDelete();
            $table->foreignId('onu_id')->nullable()->after('olt_id')->constrained('onus')->nullOnDelete();
            $table->string('pon_port', 50)->nullable()->after('onu_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('onu_id');
            $table->dropConstrainedForeignId('olt_id');
            $table->dropColumn('pon_port');
        });

        Schema::dropIfExists('onus');
    }
};
