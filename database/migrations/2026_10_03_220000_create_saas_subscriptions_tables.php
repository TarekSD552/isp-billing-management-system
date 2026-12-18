<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Reusable Plan Templates
        if (! Schema::hasTable('subscription_plans')) {
            Schema::create('subscription_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 100)->unique();
                $table->string('duration_type', 20)->default('months'); // months, years, lifetime
                $table->unsignedInteger('duration_value')->nullable();   // e.g. 1, 3, 6, 12, null for lifetime
                $table->decimal('price', 10, 2)->default(0.00);
                $table->string('currency', 10)->default('BDT');
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Active & Historical Subscriptions
        if (! Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
                $table->string('plan_name', 150)->default('Custom Rental');
                $table->string('status', 30)->default('active'); // active, pending, scheduled, expired, suspended, cancelled
                $table->string('duration_type', 20)->default('months'); // months, years, lifetime
                $table->unsignedInteger('duration_value')->nullable();   // any custom number: 1..36, 1..5, etc.
                $table->dateTime('starts_at');
                $table->dateTime('expires_at')->nullable(); // null for lifetime
                $table->decimal('amount', 10, 2)->default(0.00);
                $table->string('currency', 10)->default('BDT');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('platform_users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['status', 'expires_at']);
            });
        }

        // 3. Subscription Lifecycle History
        if (! Schema::hasTable('subscription_histories')) {
            Schema::create('subscription_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
                $table->string('action', 50); // created, activated, renewed, extended, expired, suspended, resumed, cancelled, converted_to_lifetime
                $table->string('duration_type', 20)->nullable();
                $table->unsignedInteger('duration_value')->nullable();
                $table->dateTime('previous_expires_at')->nullable();
                $table->dateTime('new_expires_at')->nullable();
                $table->decimal('amount', 10, 2)->nullable();
                $table->foreignId('performed_by')->nullable()->constrained('platform_users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['tenant_id', 'created_at']);
            });
        }

        // 4. SaaS Rental Payments Record
        if (! Schema::hasTable('subscription_payments')) {
            Schema::create('subscription_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
                $table->decimal('amount', 10, 2);
                $table->string('currency', 10)->default('BDT');
                $table->date('payment_date');
                $table->string('payment_method', 30)->default('cash'); // cash, bkash, nagad, rocket, bank, other
                $table->string('transaction_reference', 100)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('platform_users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'payment_date']);
            });
        }

        // 5. Seed Predefined Standard Plan Templates for Convenience
        $now = now();
        $templates = [
            ['name' => 'Monthly Standard', 'slug' => 'monthly-standard', 'duration_type' => 'months', 'duration_value' => 1, 'price' => 3000.00, 'description' => 'Standard monthly commercial ISP rental plan'],
            ['name' => 'Quarterly 3 Months', 'slug' => 'quarterly-3-months', 'duration_type' => 'months', 'duration_value' => 3, 'price' => 8500.00, 'description' => 'Quarterly 3-month rental package with discount'],
            ['name' => 'Half-Year 6 Months', 'slug' => 'half-year-6-months', 'duration_type' => 'months', 'duration_value' => 6, 'price' => 16000.00, 'description' => 'Semi-annual rental package'],
            ['name' => 'Yearly 12 Months', 'slug' => 'yearly-12-months', 'duration_type' => 'months', 'duration_value' => 12, 'price' => 30000.00, 'description' => 'Annual full-year commercial SaaS license'],
            ['name' => 'Enterprise 2-Year', 'slug' => 'enterprise-2-year', 'duration_type' => 'years', 'duration_value' => 2, 'price' => 55000.00, 'description' => 'Multi-year enterprise commitment tier'],
            ['name' => 'Lifetime Access', 'slug' => 'lifetime-access', 'duration_type' => 'lifetime', 'duration_value' => null, 'price' => 120000.00, 'description' => 'Perpetual lifetime rental with no expiration'],
        ];

        foreach ($templates as $t) {
            DB::table('subscription_plans')->updateOrInsert(
                ['slug' => $t['slug']],
                array_merge($t, ['currency' => 'BDT', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now])
            );
        }

        // 6. Backward Compatibility: Grant Existing Rongdhonu.net Initial Grandfathered Lifetime Subscription
        $initialTenant = DB::table('tenants')->where('slug', 'rongdhonu')->first() ?? DB::table('tenants')->first();

        if ($initialTenant) {
            $hasExistingSub = DB::table('subscriptions')->where('tenant_id', $initialTenant->id)->exists();

            if (! $hasExistingSub) {
                $subId = DB::table('subscriptions')->insertGetId([
                    'tenant_id' => $initialTenant->id,
                    'plan_id' => DB::table('subscription_plans')->where('slug', 'lifetime-access')->value('id'),
                    'plan_name' => 'Grandfathered Lifetime Access',
                    'status' => 'active',
                    'duration_type' => 'lifetime',
                    'duration_value' => null,
                    'starts_at' => $now,
                    'expires_at' => null,
                    'amount' => 0.00,
                    'currency' => 'BDT',
                    'notes' => 'Initial operational Rongdhonu.net tenant grandfathered with lifetime subscription',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('subscription_histories')->insert([
                    'tenant_id' => $initialTenant->id,
                    'subscription_id' => $subId,
                    'action' => 'converted_to_lifetime',
                    'duration_type' => 'lifetime',
                    'duration_value' => null,
                    'previous_expires_at' => null,
                    'new_expires_at' => null,
                    'amount' => 0.00,
                    'notes' => 'Initial Rongdhonu.net platform deployment lifetime license',
                    'created_at' => $now,
                ]);

                DB::table('tenants')->where('id', $initialTenant->id)->update([
                    'status' => 'active',
                    'plan' => 'lifetime',
                    'billing_interval' => 'lifetime',
                    'subscription_starts_at' => $now,
                    'subscription_expires_at' => null,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_histories');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
    }
};
