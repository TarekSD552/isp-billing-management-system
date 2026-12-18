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
        Schema::create('olts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('vendor', 50)->default('VSOL'); // VSOL, Huawei, ZTE, BDCOM, Generic
            $table->string('model', 100)->nullable();
            $table->string('ip_address', 100);
            $table->unsignedSmallInteger('management_port')->default(23); // Telnet, SSH or Web port
            $table->string('protocol', 30)->default('snmp'); // snmp, api, telnet, ssh
            $table->text('snmp_community')->nullable(); // encrypted
            $table->unsignedSmallInteger('snmp_port')->default(161);
            $table->string('snmp_version', 10)->default('v2c'); // v1, v2c, v3
            $table->string('username', 100)->nullable();
            $table->text('password')->nullable(); // encrypted
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->string('status', 30)->default('unconfigured')->index(); // online, offline, error, unconfigured
            $table->unsignedTinyInteger('total_pons')->default(8);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('olt_pon_ports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->constrained('olts')->cascadeOnDelete();
            $table->string('port_name', 50); // e.g. PON 1, EPON0/1, GPON0/1
            $table->unsignedTinyInteger('port_index')->default(1);
            $table->string('status', 30)->default('up'); // up, down, disabled
            $table->unsignedSmallInteger('max_onus')->default(64);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['olt_id', 'port_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('olt_pon_ports');
        Schema::dropIfExists('olts');
    }
};
