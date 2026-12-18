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
        // 1. Upstream Bandwidth Providers (Bandwidth Buy)
        Schema::create('bandwidth_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('provider_code', 50)->unique();
            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('upstream_type', 50)->default('IIG'); // IIG, NTTN, ITC, IP Transit, IX
            $table->string('status', 30)->default('active'); // active, inactive
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Purchased Upstream Services (Bandwidth Buy)
        Schema::create('bandwidth_purchase_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bandwidth_provider_id')->constrained('bandwidth_providers')->cascadeOnDelete();
            $table->string('service_name', 150);
            $table->unsignedInteger('capacity_mbps')->default(100);
            $table->decimal('monthly_cost', 12, 2)->default(0.00);
            $table->string('billing_cycle', 30)->default('monthly'); // monthly, quarterly, yearly
            $table->foreignId('delivery_pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->string('status', 30)->default('active'); // active, inactive
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Upstream Purchase Bills (Bandwidth Buy)
        Schema::create('bandwidth_purchase_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number', 50)->unique();
            $table->foreignId('bandwidth_provider_id')->constrained('bandwidth_providers')->cascadeOnDelete();
            $table->foreignId('bandwidth_purchase_service_id')->nullable()->constrained('bandwidth_purchase_services')->nullOnDelete();
            $table->string('billing_month', 20); // YYYY-MM
            $table->date('bill_date');
            $table->date('due_date')->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0.00);
            $table->decimal('due_amount', 12, 2);
            $table->string('status', 30)->default('unpaid'); // unpaid, partial, paid
            $table->string('payment_method', 50)->nullable();
            $table->date('payment_date')->nullable();
            $table->string('reference_no', 100)->nullable();
            $table->foreignId('financial_transaction_id')->nullable()->constrained('financial_transactions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 4. Bandwidth Wholesale / Corporate Clients (Bandwidth Sale)
        Schema::create('bandwidth_customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 50)->unique();
            $table->string('company_name', 150);
            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 30);
            $table->string('email', 100)->nullable();
            $table->text('address')->nullable();
            $table->unsignedInteger('allocated_bandwidth_mbps')->default(0);
            $table->decimal('rate_per_mbps', 10, 2)->default(0.00);
            $table->string('status', 30)->default('active'); // active, suspended, inactive
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. Bandwidth Sale Invoices (Bandwidth Sale)
        Schema::create('bandwidth_sale_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('bandwidth_customer_id')->constrained('bandwidth_customers')->cascadeOnDelete();
            $table->date('billing_period_start');
            $table->date('billing_period_end');
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->string('service_details', 255)->default('Dedicated Bandwidth Lease');
            $table->unsignedInteger('capacity_mbps');
            $table->decimal('rate_per_mbps', 10, 2);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('vat_tax', 10, 2)->default(0.00);
            $table->decimal('discount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0.00);
            $table->decimal('due_amount', 12, 2);
            $table->string('status', 30)->default('unpaid'); // unpaid, partial, paid
            $table->string('payment_method', 50)->nullable();
            $table->date('payment_date')->nullable();
            $table->foreignId('financial_transaction_id')->nullable()->constrained('financial_transactions')->nullOnDelete();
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
        Schema::dropIfExists('bandwidth_sale_invoices');
        Schema::dropIfExists('bandwidth_customers');
        Schema::dropIfExists('bandwidth_purchase_bills');
        Schema::dropIfExists('bandwidth_purchase_services');
        Schema::dropIfExists('bandwidth_providers');
    }
};
