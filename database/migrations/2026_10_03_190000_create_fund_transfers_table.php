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
        // 1. Fund Transfers table for internal account/balance re-allocation
        Schema::create('fund_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_number', 50)->unique();
            $table->string('from_account', 30)->index();
            $table->string('to_account', 30)->index();
            $table->decimal('amount', 12, 2);
            $table->date('transfer_date')->index();
            $table->string('reference_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. Add receipt_path to financial_transactions if not present
        if (! Schema::hasColumn('financial_transactions', 'receipt_path')) {
            Schema::table('financial_transactions', function (Blueprint $table) {
                $table->string('receipt_path')->nullable()->after('description');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fund_transfers');

        if (Schema::hasColumn('financial_transactions', 'receipt_path')) {
            Schema::table('financial_transactions', function (Blueprint $table) {
                $table->dropColumn('receipt_path');
            });
        }
    }
};
