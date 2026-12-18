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
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('item_code', 50)->unique();
            $table->string('name');
            $table->string('category', 50)->index(); // ONU, Router, Fiber Cable, LAN Cable, Splitter, Connector, Adapter, Power Supply, Other
            $table->string('brand', 50)->nullable();
            $table->string('model', 50)->nullable();
            $table->boolean('is_serialized')->default(false)->index();
            $table->string('unit', 30)->default('pcs'); // pcs, meters, boxes
            $table->decimal('purchase_price', 10, 2)->default(0.00);
            $table->decimal('selling_price', 10, 2)->default(0.00);
            $table->integer('quantity')->default(0);
            $table->integer('available_quantity')->default(0);
            $table->integer('assigned_quantity')->default(0);
            $table->integer('damaged_quantity')->default(0);
            $table->string('supplier')->nullable();
            $table->date('purchase_date')->nullable();
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->string('status', 30)->default('in_stock')->index(); // in_stock, low_stock, out_of_stock
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('transaction_type', 30)->index(); // stock_in, stock_out, assigned, returned, damaged, adjustment
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2)->nullable();
            $table->decimal('total_price', 10, 2)->nullable();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('equipment_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('serial_number', 100)->nullable()->index();
            $table->string('mac_address', 50)->nullable()->index();
            $table->string('assignee_type', 50)->index(); // customer, technician, installation, area
            $table->unsignedBigInteger('assignee_id')->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('assigned_at');
            $table->dateTime('returned_at')->nullable();
            $table->string('status', 30)->default('active')->index(); // active, returned, damaged, lost
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_assignments');
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('inventory_items');
    }
};
