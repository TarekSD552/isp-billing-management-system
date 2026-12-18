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
        // 1. Subscription Reminders for Idempotent Reminder Deduplication
        if (! Schema::hasTable('subscription_reminders')) {
            Schema::create('subscription_reminders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
                $table->unsignedInteger('threshold_days'); // 30, 15, 7, 3, 1, 0 (expired)
                $table->dateTime('cycle_expires_at')->nullable();
                $table->dateTime('sent_at');
                $table->string('channel')->default('in_app');
                $table->timestamps();

                // Unique index guarantees zero duplicates per threshold per subscription expiration cycle
                $table->unique(
                    ['subscription_id', 'threshold_days', 'cycle_expires_at'],
                    'sub_reminder_unique'
                );
            });
        }

        // 2. Platform Owner In-App Notifications
        if (! Schema::hasTable('platform_notifications')) {
            Schema::create('platform_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('platform_user_id')->nullable()->constrained('platform_users')->nullOnDelete();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
                $table->string('title');
                $table->text('message');
                $table->string('type')->default('general')->index(); // subscription_expiring, subscription_expired, subscription_renewed, subscription_activated
                $table->boolean('is_read')->default(false)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_notifications');
        Schema::dropIfExists('subscription_reminders');
    }
};
