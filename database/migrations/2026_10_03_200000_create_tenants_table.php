<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('owner_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('status')->default('active'); // active, suspended, pending, expired
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('timezone')->default('Asia/Dhaka');
            $table->string('currency')->default('BDT');

            // Future subscription readiness fields
            $table->string('plan')->nullable()->default('enterprise');
            $table->decimal('subscription_price', 10, 2)->nullable();
            $table->string('billing_interval')->nullable()->default('lifetime');
            $table->dateTime('subscription_starts_at')->nullable();
            $table->dateTime('subscription_expires_at')->nullable();
            $table->dateTime('trial_ends_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });

        // Seed initial default tenant representing the existing Rongdhonu.net ISP installation safely
        DB::table('tenants')->insert([
            'uuid' => (string) Str::uuid(),
            'name' => 'Rongdhonu.net',
            'slug' => 'rongdhonu',
            'owner_name' => 'Tarek Rahaman',
            'email' => 'info@rongdhonu.net',
            'phone' => '+880 1700-000000',
            'address' => 'Dhaka, Bangladesh',
            'status' => 'active',
            'timezone' => 'Asia/Dhaka',
            'currency' => 'BDT',
            'plan' => 'enterprise',
            'subscription_price' => 0.00,
            'billing_interval' => 'lifetime',
            'subscription_starts_at' => now(),
            'notes' => 'Initial canonical tenant preserving existing Rongdhonu.net installation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
