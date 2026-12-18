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
        if (! Schema::hasTable('recharges')) {
            Schema::create('recharges', function (Blueprint $table) {
                $table->id();
                $table->string('recharge_number', 50)->unique();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
                $table->foreignId('bill_id')->nullable()->constrained('bills')->nullOnDelete();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $table->unsignedInteger('duration_days'); // 1 to 30
                $table->decimal('package_price', 10, 2);
                $table->decimal('daily_rate', 10, 2);
                $table->decimal('calculated_charge', 10, 2);
                $table->decimal('actual_charge', 10, 2);
                $table->decimal('amount_received', 10, 2)->default(0.00);
                $table->decimal('credit_used', 10, 2)->default(0.00);
                $table->decimal('previous_due', 10, 2)->default(0.00);
                $table->decimal('remaining_due', 10, 2)->default(0.00);
                $table->date('previous_expiry')->nullable();
                $table->date('new_expiry');
                $table->string('payment_method', 30)->default('cash');
                $table->string('transaction_id', 100)->nullable();
                $table->string('sender_number', 50)->nullable();
                $table->boolean('sms_requested')->default(true);
                $table->string('sms_status', 30)->default('disabled'); // sent, failed, disabled, skipped
                $table->foreignId('sms_log_id')->nullable()->constrained('sms_logs')->nullOnDelete();
                $table->string('network_sync_status', 30)->default('not_applicable'); // synced, failed, pending, not_applicable
                $table->boolean('is_overridden')->default(false);
                $table->string('override_reason')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['customer_id', 'created_at']);
                $table->index('recharge_number');
                $table->index('payment_method');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recharges');
    }
};
