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
        if (! Schema::hasTable('inventory_devices')) {
            Schema::create('inventory_devices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
                $table->string('serial_number', 100);
                $table->string('mac_address', 50)->nullable();
                $table->string('status', 30)->default('in_stock')->index(); // in_stock, assigned, damaged, stocked_out
                $table->unsignedBigInteger('current_assignment_id')->nullable()->index();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'serial_number']);
                $table->index(['tenant_id', 'mac_address']);
                $table->index(['inventory_item_id', 'status']);
            });
        }

        if (Schema::hasTable('equipment_assignments') && ! Schema::hasColumn('equipment_assignments', 'inventory_device_id')) {
            Schema::table('equipment_assignments', function (Blueprint $table) {
                $table->foreignId('inventory_device_id')
                    ->nullable()
                    ->after('inventory_item_id')
                    ->constrained('inventory_devices')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('equipment_assignments') && Schema::hasColumn('equipment_assignments', 'inventory_device_id')) {
            Schema::table('equipment_assignments', function (Blueprint $table) {
                $table->dropForeign(['inventory_device_id']);
                $table->dropColumn('inventory_device_id');
            });
        }

        Schema::dropIfExists('inventory_devices');
    }
};
