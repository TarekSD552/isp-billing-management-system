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
        // 1. Bills table
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('billing_month', 7)->index(); // 'YYYY-MM'
            $table->date('billing_date');
            $table->date('due_date');
            $table->date('expiry_date')->nullable();
            $table->decimal('previous_due', 10, 2)->default(0.00);
            $table->decimal('current_bill', 10, 2)->default(0.00);
            $table->decimal('discount', 10, 2)->default(0.00);
            $table->decimal('payable_amount', 10, 2)->default(0.00);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('due_amount', 10, 2)->default(0.00);
            $table->string('status', 30)->default('unpaid')->index(); // unpaid, partial, paid, overdue, cancelled, pending
            $table->text('notes')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Prevent duplicate bills for the same customer in the same billing cycle
            $table->unique(['customer_id', 'billing_month']);
        });

        // 2. Payments table
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('bill_id')->nullable()->constrained('bills')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 30); // bkash, nagad, rocket, bank, cash
            $table->string('transaction_id', 100)->nullable()->index();
            $table->string('sender_number', 50)->nullable();
            $table->string('screenshot_path')->nullable(); // stored in private disk
            $table->date('payment_date');
            $table->string('billing_month', 7)->nullable(); // 'YYYY-MM'
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Financial Categories table
        Schema::create('financial_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 20)->index(); // income, expense
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        // 4. Financial Transactions table (Income & Expense Ledger)
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 50)->unique();
            $table->foreignId('category_id')->constrained('financial_categories')->restrictOnDelete();
            $table->string('type', 20)->index(); // income, expense
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('transaction_date')->index();
            $table->string('payment_method', 30)->default('cash'); // bkash, nagad, rocket, bank, cash
            $table->string('reference', 100)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('financial_categories');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bills');
    }
};
