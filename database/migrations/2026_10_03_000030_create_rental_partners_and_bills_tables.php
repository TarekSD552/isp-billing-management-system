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
        Schema::create('rental_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('service_type')->default('fiber_core'); // fiber_core, olt_port, bandwidth_sharing, rack_space
            $table->integer('cores_or_ports')->default(1);
            $table->decimal('monthly_charge', 12, 2)->default(0.00);
            $table->string('billing_cycle')->default('monthly'); // monthly, quarterly, yearly
            $table->string('status')->default('active'); // active, inactive, suspended
            $table->date('agreement_start')->nullable();
            $table->date('agreement_end')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('rental_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('rental_partners')->cascadeOnDelete();
            $table->string('bill_number')->unique();
            $table->string('billing_period'); // e.g. 2026-10
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0.00);
            $table->decimal('due_amount', 12, 2)->default(0.00);
            $table->string('status')->default('unpaid'); // unpaid, partially_paid, paid, overdue
            $table->date('due_date');
            $table->dateTime('paid_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_bills');
        Schema::dropIfExists('rental_partners');
    }
};
