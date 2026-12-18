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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_code', 50)->unique();
            $table->string('full_name')->index();
            $table->string('phone', 30)->index();
            $table->string('alt_phone', 30)->nullable();
            $table->string('email')->nullable()->index();
            $table->string('nid_number', 50)->nullable();
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('connection_type', 30)->default('pppoe'); // pppoe, hotspot, static
            $table->string('pppoe_username')->nullable()->unique();
            $table->text('pppoe_password')->nullable(); // encrypted
            $table->string('ip_address', 45)->nullable();
            $table->string('mac_address', 50)->nullable();
            $table->text('installation_address')->nullable();
            $table->unsignedTinyInteger('billing_cycle_day')->default(1);
            $table->string('status', 30)->default('active')->index(); // active, expired, suspended, pending
            $table->decimal('balance', 10, 2)->default(0.00);
            $table->date('expiry_date')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
