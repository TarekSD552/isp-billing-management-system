<?php

namespace App\Services\Tenancy;

use App\Models\PlatformUser;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SettingService;
use App\Services\Subscription\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SettingService $settingService,
        protected SubscriptionService $subscriptionService
    ) {}

    /**
     * Safely and transactionally provision a new ISP Tenant with its Owner Account and optional Phase 3 subscription.
     *
     * @param  array<string, mixed>  $data
     * @return array{tenant: Tenant, owner: User, subscription: ?Subscription}
     */
    public function provision(array $data, ?PlatformUser $actor = null): array
    {
        return DB::transaction(function () use ($data, $actor) {
            // 1. Generate or validate unique slug
            $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']);
            $originalSlug = $slug;
            $count = 1;
            while (Tenant::where('slug', $slug)->exists()) {
                $slug = "{$originalSlug}-{$count}";
                $count++;
            }

            // 2. Create the Tenant model
            $tenant = Tenant::create([
                'uuid' => (string) Str::uuid(),
                'name' => $data['name'],
                'slug' => $slug,
                'owner_name' => $data['owner_name'],
                'email' => $data['email'] ?? $data['owner_email'],
                'phone' => $data['phone'] ?? $data['owner_phone'] ?? null,
                'address' => $data['address'] ?? null,
                'timezone' => $data['timezone'] ?? 'Asia/Dhaka',
                'currency' => $data['currency'] ?? 'BDT',
                'status' => $data['status'] ?? 'active',
                'plan' => $data['plan'] ?? 'pro',
                'billing_interval' => $data['billing_interval'] ?? 'monthly',
                'subscription_price' => $data['subscription_price'] ?? null,
                'notes' => $data['notes'] ?? null,
                'onboarding_completed_at' => null, // Pending first-login onboarding
                'onboarding_step' => 1,
            ]);

            // 3. Create the initial ISP Owner account with unique username
            $ownerUsername = ! empty($data['owner_username'])
                ? strtolower(preg_replace('/[^a-zA-Z0-9_.-]/', '', $data['owner_username']))
                : strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', Str::slug($data['owner_name'] ?? $tenant->slug, '_')));

            if (strlen($ownerUsername) < 3) {
                $ownerUsername = 'owner_'.$ownerUsername;
            }

            $originalUsername = $ownerUsername;
            $userCount = 2;
            while (User::where('username', $ownerUsername)->exists()) {
                $ownerUsername = "{$originalUsername}{$userCount}";
                $userCount++;
            }

            $owner = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['owner_name'],
                'username' => $ownerUsername,
                'email' => $data['owner_email'] ?? null,
                'phone' => $data['owner_phone'] ?? $data['phone'] ?? null,
                'user_type' => 'isp_owner',
                'status' => 'active',
                'password' => $data['owner_password'],
                'must_change_password' => ! empty($data['must_change_password']),
            ]);

            // Assign Admin / Super Admin role if available
            $adminRole = Role::whereIn('slug', ['super-admin', 'admin'])->first();
            if ($adminRole) {
                $owner->roles()->syncWithoutDetaching([$adminRole->id]);
            }

            // 4. Initialize baseline tenant settings in tenant isolation
            $this->tenantContext->runInTenantContext($tenant, function () use ($tenant, $data) {
                $initialSettings = [
                    'system_name' => $tenant->name,
                    'isp_name' => $tenant->name,
                    'tagline' => 'High Speed Optical Fiber Internet',
                    'email' => $tenant->email ?? $data['owner_email'],
                    'phone' => $tenant->phone ?? $data['owner_phone'] ?? '',
                    'address' => $tenant->address ?? '',
                    'timezone' => $tenant->timezone,
                    'currency_code' => $tenant->currency,
                    'currency_symbol' => $tenant->currency === 'USD' ? '$' : '৳',
                    'date_format' => 'd M, Y',
                    'time_format' => 'h:i A',
                    'billing_cycle' => 'monthly',
                    'auto_invoice_day' => 1,
                    'billing_due_days' => 7,
                    'billing_grace_days' => 3,
                    'auto_suspend_unpaid' => true,
                    'bkash_enabled' => true,
                    'nagad_enabled' => true,
                    'rocket_enabled' => true,
                    'bank_enabled' => true,
                    'cash_enabled' => true,
                    'mikrotik_auto_sync' => false,
                    'sms_notifications_enabled' => false,
                ];

                $this->settingService->updateMany($initialSettings, 'general');
            });

            // 5. Optionally assign Phase 3 Subscription
            $subscription = null;
            if (! empty($data['assign_subscription'])) {
                $subscriptionData = [
                    'plan_id' => $data['subscription_plan_id'] ?? null,
                    'duration_type' => $data['subscription_duration_type'] ?? 'months', // months, years, lifetime
                    'duration_value' => $data['subscription_duration_value'] ?? 1,
                    'amount' => $data['subscription_amount'] ?? ($data['subscription_price'] ?? 0.00),
                    'currency' => $tenant->currency,
                    'starts_at' => $data['subscription_starts_at'] ?? Carbon::now('Asia/Dhaka')->toDateString(),
                    'notes' => 'Initial subscription granted during tenant provisioning.',
                    'record_payment' => ! empty($data['subscription_record_payment']),
                    'payment_method' => $data['subscription_payment_method'] ?? 'cash',
                    'transaction_reference' => $data['subscription_payment_reference'] ?? null,
                ];

                $subscription = $this->subscriptionService->createSubscription($tenant, $subscriptionData, $actor);
            }

            return [
                'tenant' => $tenant,
                'owner' => $owner,
                'subscription' => $subscription,
            ];
        });
    }
}
