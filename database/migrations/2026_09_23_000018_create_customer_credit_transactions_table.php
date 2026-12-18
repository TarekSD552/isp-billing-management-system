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
        // 1. Add credit_balance to customers table
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'credit_balance')) {
                $table->decimal('credit_balance', 10, 2)->default(0.00)->after('balance');
            }
        });

        // 2. Create customer_credit_transactions table (Subscriber Credit Ledger)
        if (! Schema::hasTable('customer_credit_transactions')) {
            Schema::create('customer_credit_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('transaction_number', 50)->unique();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $table->foreignId('bill_id')->nullable()->constrained('bills')->nullOnDelete();
                $table->string('type', 20)->index(); // 'credit' (add), 'debit' (use/apply)
                $table->decimal('amount', 10, 2);
                $table->decimal('balance_before', 10, 2)->default(0.00);
                $table->decimal('balance_after', 10, 2)->default(0.00);
                $table->string('reference', 100)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_credit_transactions');

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'credit_balance')) {
                $table->dropColumn('credit_balance');
            }
        });
    }
};
