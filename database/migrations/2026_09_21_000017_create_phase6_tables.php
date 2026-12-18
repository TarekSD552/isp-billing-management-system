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
        // 1. Package Change Requests Table
        Schema::create('package_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('current_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->foreignId('requested_package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('status', 30)->default('pending')->index(); // pending, approved, rejected, cancelled
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // 2. SMS Delivery & Audit Logs Table
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('recipient_phone', 30)->index();
            $table->string('masked_phone', 30)->index();
            $table->string('event_type', 50)->index(); // registration, bill, payment_approved, due_reminder, etc.
            $table->text('message');
            $table->string('status', 30)->default('pending')->index(); // sent, failed, disabled, not_configured
            $table->string('provider', 50)->nullable();
            $table->string('response_code', 50)->nullable();
            $table->text('response_body')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('package_change_requests');
    }
};
