<?php

namespace App\Services\Subscription;

use App\Models\PlatformNotification;
use App\Models\PlatformUser;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionReminder;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public const TIMEZONE = 'Asia/Dhaka';

    /**
     * Create and activate a new subscription for a tenant.
     * Supports custom months, custom years, or lifetime access.
     */
    public function createSubscription(Tenant $tenant, array $data, PlatformUser|int|null $actor = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $data, $actor) {
            $actorId = $actor instanceof PlatformUser ? $actor->id : ($actor ?? $data['created_by'] ?? $data['performed_by'] ?? null);
            $durationType = $data['duration_type'] ?? 'months'; // months, years, lifetime
            $durationValue = ($durationType === 'lifetime') ? null : (int) ($data['duration_value'] ?? 1);
            $amount = isset($data['amount']) ? (float) $data['amount'] : 0.00;
            $currency = $data['currency'] ?? ($tenant->currency ?? 'BDT');

            // Determine start date
            $startsAt = ! empty($data['starts_at'])
                ? Carbon::parse($data['starts_at'], self::TIMEZONE)
                : Carbon::now(self::TIMEZONE);

            // Calculate calendar date expiry
            $expiresAt = Subscription::calculateExpiry($startsAt, $durationType, $durationValue);

            // Determine initial status
            $status = $startsAt->isFuture() ? 'scheduled' : 'active';
            if ($durationType === 'lifetime') {
                $status = 'active';
            }

            // Plan template reference if any
            $planId = ! empty($data['plan_id']) ? (int) $data['plan_id'] : null;
            $planName = $data['plan_name'] ?? null;
            if (! $planName && $planId) {
                $plan = SubscriptionPlan::find($planId);
                $planName = $plan?->name;
            }
            if (! $planName) {
                if ($durationType === 'lifetime') {
                    $planName = 'Lifetime Access';
                } elseif ($durationType === 'years') {
                    $planName = $durationValue === 1 ? '1 Year Custom Rental' : "{$durationValue} Years Custom Rental";
                } else {
                    $planName = $durationValue === 1 ? '1 Month Custom Rental' : "{$durationValue} Months Custom Rental";
                }
            }

            // Archive any currently active subscription
            $tenant->subscriptions()
                ->whereIn('status', ['active', 'scheduled'])
                ->update(['status' => 'cancelled']);

            // Create new subscription record
            $subscription = Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $planId,
                'plan_name' => $planName,
                'status' => $status,
                'duration_type' => $durationType,
                'duration_value' => $durationValue,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'amount' => $amount,
                'currency' => $currency,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actorId,
            ]);

            // Synchronize tenant profile fields
            $tenant->update([
                'status' => ($status === 'active') ? 'active' : $tenant->status,
                'plan' => ($durationType === 'lifetime') ? 'lifetime' : 'pro',
                'subscription_price' => $amount,
                'billing_interval' => ($durationType === 'lifetime') ? 'lifetime' : ($durationType === 'years' ? 'yearly' : 'monthly'),
                'subscription_starts_at' => $startsAt,
                'subscription_expires_at' => $expiresAt,
            ]);

            // Record in audit history
            SubscriptionHistory::create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'action' => $durationType === 'lifetime' ? 'converted_to_lifetime' : 'created',
                'duration_type' => $durationType,
                'duration_value' => $durationValue,
                'previous_expires_at' => null,
                'new_expires_at' => $expiresAt,
                'amount' => $amount,
                'performed_by' => $actorId,
                'notes' => $data['notes'] ?? ($durationType === 'lifetime' ? 'Granted lifetime access' : "Created {$subscription->formattedDuration()} subscription"),
            ]);

            // Record SaaS rental payment if requested
            if (! empty($data['record_payment']) && $amount > 0) {
                SubscriptionPayment::create([
                    'tenant_id' => $tenant->id,
                    'subscription_id' => $subscription->id,
                    'amount' => $amount,
                    'currency' => $currency,
                    'payment_date' => Carbon::now(self::TIMEZONE)->toDateString(),
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'notes' => 'Recorded during subscription activation',
                    'recorded_by' => $actorId,
                ]);
            }

            return $subscription;
        });
    }

    /**
     * Renew or extend a tenant's subscription.
     * Rule:
     * - If currently active and unexpired, extension begins from the current expires_at.
     * - If expired, extension begins from now (or custom start date).
     */
    public function renewOrExtendSubscription(Tenant|Subscription $target, array $data, PlatformUser|int|null $actor = null): Subscription
    {
        $tenant = $target instanceof Tenant ? $target : $target->tenant;
        $currentSub = $target instanceof Subscription ? $target : $tenant->currentSubscription();

        return DB::transaction(function () use ($tenant, $currentSub, $data, $actor) {
            $actorId = $actor instanceof PlatformUser ? $actor->id : ($actor ?? $data['performed_by'] ?? $data['created_by'] ?? null);
            $durationType = $data['duration_type'] ?? 'months';
            $durationValue = ($durationType === 'lifetime') ? null : (int) ($data['duration_value'] ?? 1);
            $amount = isset($data['amount']) ? (float) $data['amount'] : 0.00;
            $currency = $data['currency'] ?? ($tenant->currency ?? 'BDT');
            $now = Carbon::now(self::TIMEZONE);

            $previousExpiresAt = $currentSub?->expires_at;

            // Determine base start date for extension
            if ($durationType === 'lifetime') {
                $newExpiresAt = null;
                $startsAt = $now;
            } elseif ($currentSub && in_array($currentSub->status, ['active', 'scheduled']) && $currentSub->expires_at && $currentSub->expires_at->isFuture()) {
                // Active/future extension starts from current expiry
                $startsAt = $currentSub->expires_at;
                $newExpiresAt = Subscription::calculateExpiry($startsAt, $durationType, $durationValue);
            } else {
                // Expired or new renewal: starts from now or custom date
                $startsAt = ! empty($data['custom_start_date'])
                    ? Carbon::parse($data['custom_start_date'], self::TIMEZONE)
                    : $now;
                $newExpiresAt = Subscription::calculateExpiry($startsAt, $durationType, $durationValue);
            }

            if ($currentSub) {
                // Update existing subscription
                $updateFields = [
                    'status' => 'active',
                    'duration_type' => $durationType,
                    'duration_value' => ($currentSub->duration_type === $durationType && $durationType !== 'lifetime')
                        ? ($currentSub->duration_value + $durationValue)
                        : $durationValue,
                    'expires_at' => $newExpiresAt,
                    'amount' => $currentSub->amount + $amount,
                    'notes' => $data['notes'] ?? $currentSub->notes,
                ];

                // If renewing an expired subscription with custom start date or now, update starts_at
                if (! $currentSub->expires_at || $currentSub->expires_at->isPast() || ! empty($data['custom_start_date'])) {
                    $updateFields['starts_at'] = $startsAt;
                }

                $currentSub->update($updateFields);
                $subscription = $currentSub;
            } else {
                $subscription = Subscription::create([
                    'tenant_id' => $tenant->id,
                    'plan_name' => $durationType === 'lifetime' ? 'Lifetime Access' : "{$durationValue} ".ucfirst($durationType).' Renewal',
                    'status' => 'active',
                    'duration_type' => $durationType,
                    'duration_value' => $durationValue,
                    'starts_at' => $startsAt,
                    'expires_at' => $newExpiresAt,
                    'amount' => $amount,
                    'currency' => $currency,
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $actorId,
                ]);
            }

            // Restore tenant to active status
            $tenant->update([
                'status' => 'active',
                'subscription_expires_at' => $newExpiresAt,
            ]);

            // Record audit trail
            SubscriptionHistory::create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription->id,
                'action' => ($previousExpiresAt && $previousExpiresAt->isPast()) ? 'renewed' : 'extended',
                'duration_type' => $durationType,
                'duration_value' => $durationValue,
                'previous_expires_at' => $previousExpiresAt,
                'new_expires_at' => $newExpiresAt,
                'amount' => $amount,
                'performed_by' => $actorId,
                'notes' => $data['notes'] ?? "Renewed/extended by {$durationValue} {$durationType}",
            ]);

            // Record payment if requested
            if (! empty($data['record_payment']) && $amount > 0) {
                SubscriptionPayment::create([
                    'tenant_id' => $tenant->id,
                    'subscription_id' => $subscription->id,
                    'amount' => $amount,
                    'currency' => $currency,
                    'payment_date' => $now->toDateString(),
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'notes' => 'Recorded during subscription renewal/extension',
                    'recorded_by' => $actorId,
                ]);
            }

            return $subscription;
        });
    }

    /**
     * Suspend a tenant's subscription.
     */
    public function suspendSubscription(Subscription|Tenant $target, PlatformUser|int|string|null $actor = null, ?string $reason = null): Subscription
    {
        $subscription = $target instanceof Subscription ? $target : $target->currentSubscription();
        $actorId = $actor instanceof PlatformUser ? $actor->id : (is_numeric($actor) ? (int) $actor : null);
        if (is_string($actor) && ! is_numeric($actor) && $reason === null) {
            $reason = $actor;
            $actorId = null;
        }

        return DB::transaction(function () use ($subscription, $reason, $actorId) {
            $subscription->update(['status' => 'suspended']);
            $subscription->tenant->suspend();

            SubscriptionHistory::create([
                'tenant_id' => $subscription->tenant_id,
                'subscription_id' => $subscription->id,
                'action' => 'suspended',
                'performed_by' => $actorId,
                'notes' => $reason ?? 'Platform Owner manually suspended subscription',
            ]);

            return $subscription;
        });
    }

    /**
     * Resume a suspended subscription.
     */
    public function resumeSubscription(Subscription|Tenant $target, PlatformUser|int|string|null $actor = null, ?string $reason = null): Subscription
    {
        $subscription = $target instanceof Subscription ? $target : $target->currentSubscription();
        $actorId = $actor instanceof PlatformUser ? $actor->id : (is_numeric($actor) ? (int) $actor : null);
        if (is_string($actor) && ! is_numeric($actor) && $reason === null) {
            $reason = $actor;
            $actorId = null;
        }

        return DB::transaction(function () use ($subscription, $actorId, $reason) {
            // If subscription had already expired while suspended, mark expired, else active
            $newStatus = ($subscription->expires_at && $subscription->expires_at->isPast()) ? 'expired' : 'active';
            $subscription->update(['status' => $newStatus]);

            $subscription->tenant->update(['status' => $newStatus]);

            SubscriptionHistory::create([
                'tenant_id' => $subscription->tenant_id,
                'subscription_id' => $subscription->id,
                'action' => 'resumed',
                'performed_by' => $actorId,
                'notes' => $reason ?? "Platform Owner resumed subscription (status: {$newStatus})",
            ]);

            return $subscription;
        });
    }

    /**
     * Cancel a subscription.
     */
    public function cancelSubscription(Subscription|Tenant $target, PlatformUser|int|string|null $actor = null, ?string $reason = null): Subscription
    {
        $subscription = $target instanceof Subscription ? $target : $target->currentSubscription();
        $actorId = $actor instanceof PlatformUser ? $actor->id : (is_numeric($actor) ? (int) $actor : null);
        if (is_string($actor) && ! is_numeric($actor) && $reason === null) {
            $reason = $actor;
            $actorId = null;
        }

        return DB::transaction(function () use ($subscription, $reason, $actorId) {
            $subscription->update(['status' => 'cancelled']);
            $subscription->tenant->update(['status' => 'expired']);

            SubscriptionHistory::create([
                'tenant_id' => $subscription->tenant_id,
                'subscription_id' => $subscription->id,
                'action' => 'cancelled',
                'performed_by' => $actorId,
                'notes' => $reason ?? 'Platform Owner cancelled subscription',
            ]);

            return $subscription;
        });
    }

    /**
     * Convert an existing subscription to Lifetime perpetual access.
     */
    public function convertToLifetime(Subscription|Tenant $target, PlatformUser|int|null $actor = null, ?float $amount = null, ?string $notes = null): Subscription
    {
        $subscription = $target instanceof Subscription ? $target : $target->currentSubscription();
        $actorId = $actor instanceof PlatformUser ? $actor->id : (is_numeric($actor) ? (int) $actor : null);

        return DB::transaction(function () use ($subscription, $actorId, $amount, $notes) {
            $prevExpiry = $subscription->expires_at;

            $updateData = [
                'status' => 'active',
                'duration_type' => 'lifetime',
                'duration_value' => null,
                'expires_at' => null,
                'plan_name' => 'Lifetime Access',
            ];

            if ($amount !== null) {
                $updateData['amount'] = $amount;
            }

            $subscription->update($updateData);

            $subscription->tenant->update([
                'status' => 'active',
                'plan' => 'lifetime',
                'billing_interval' => 'lifetime',
                'subscription_expires_at' => null,
            ]);

            SubscriptionHistory::create([
                'tenant_id' => $subscription->tenant_id,
                'subscription_id' => $subscription->id,
                'action' => 'converted_to_lifetime',
                'duration_type' => 'lifetime',
                'duration_value' => null,
                'previous_expires_at' => $prevExpiry,
                'new_expires_at' => null,
                'amount' => $amount ?? $subscription->amount,
                'performed_by' => $actorId,
                'notes' => $notes ?? 'Subscription converted to perpetual Lifetime access',
            ]);

            return $subscription;
        });
    }

    /**
     * Record a manual SaaS rental payment received by Platform Owner.
     */
    public function recordPayment(Tenant|Subscription $target, array $data, PlatformUser|int|null $actor = null): SubscriptionPayment
    {
        $tenant = $target instanceof Tenant ? $target : $target->tenant;
        $subscriptionId = $target instanceof Subscription ? $target->id : ($data['subscription_id'] ?? $tenant->currentSubscription()?->id);
        $actorId = $actor instanceof PlatformUser ? $actor->id : ($actor ?? $data['recorded_by'] ?? null);

        return SubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'subscription_id' => $subscriptionId,
            'amount' => (float) $data['amount'],
            'currency' => $data['currency'] ?? ($tenant->currency ?? 'BDT'),
            'payment_date' => $data['payment_date'] ?? Carbon::now(self::TIMEZONE)->toDateString(),
            'payment_method' => $data['payment_method'] ?? 'cash',
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => $actorId,
        ]);
    }

    /**
     * Idempotent scheduled process to detect expired subscriptions and activate scheduled ones.
     */
    public function processAutomaticExpiries(): array
    {
        $now = Carbon::now(self::TIMEZONE);
        $expiredCount = 0;
        $activatedCount = 0;

        // 1. Process Expired Subscriptions
        $expiredSubscriptions = Subscription::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('duration_type', '!=', 'lifetime')
            ->where('expires_at', '<=', $now)
            ->with('tenant')
            ->get();

        foreach ($expiredSubscriptions as $sub) {
            DB::transaction(function () use ($sub, &$expiredCount) {
                $sub->update(['status' => 'expired']);

                if ($sub->tenant && $sub->tenant->status !== 'suspended') {
                    $sub->tenant->update(['status' => 'expired']);
                }

                // Avoid duplicate history record if already logged within last 12 hours
                $recentLog = SubscriptionHistory::where('subscription_id', $sub->id)
                    ->where('action', 'expired')
                    ->where('created_at', '>=', now()->subHours(12))
                    ->exists();

                if (! $recentLog) {
                    SubscriptionHistory::create([
                        'tenant_id' => $sub->tenant_id,
                        'subscription_id' => $sub->id,
                        'action' => 'expired',
                        'previous_expires_at' => $sub->expires_at,
                        'new_expires_at' => $sub->expires_at,
                        'notes' => 'Automatic system detection: subscription validity period elapsed',
                    ]);

                    // Notify Platform Owner
                    $tenantName = $sub->tenant?->name ?? "Tenant #{$sub->tenant_id}";
                    $this->createPlatformNotification(
                        title: "🔴 Subscription Expired: {$tenantName}",
                        message: "{$tenantName}'s SaaS subscription has expired. ISP tenant access is now blocked until renewal.",
                        type: 'subscription_expired',
                        tenantId: $sub->tenant_id,
                    );
                }

                $expiredCount++;
            });
        }

        // 2. Process Scheduled Subscriptions whose start date has arrived
        $scheduledSubscriptions = Subscription::where('status', 'scheduled')
            ->where('starts_at', '<=', $now)
            ->with('tenant')
            ->get();

        foreach ($scheduledSubscriptions as $sub) {
            DB::transaction(function () use ($sub, &$activatedCount) {
                $sub->update(['status' => 'active']);

                if ($sub->tenant && $sub->tenant->status !== 'suspended') {
                    $sub->tenant->update(['status' => 'active']);
                }

                SubscriptionHistory::create([
                    'tenant_id' => $sub->tenant_id,
                    'subscription_id' => $sub->id,
                    'action' => 'activated',
                    'previous_expires_at' => null,
                    'new_expires_at' => $sub->expires_at,
                    'notes' => 'Automatic system activation: subscription start date reached',
                ]);

                // Notify Platform Owner
                $tenantName = $sub->tenant?->name ?? "Tenant #{$sub->tenant_id}";
                $expiryStr = $sub->expires_at
                    ? $sub->expires_at->timezone(self::TIMEZONE)->format('d M Y')
                    : 'N/A';
                $this->createPlatformNotification(
                    title: "✅ Subscription Activated: {$tenantName}",
                    message: "{$tenantName}'s scheduled SaaS subscription has been automatically activated. Valid until {$expiryStr}.",
                    type: 'subscription_activated',
                    tenantId: $sub->tenant_id,
                );

                $activatedCount++;
            });
        }

        return [
            'expired_count' => $expiredCount,
            'activated_count' => $activatedCount,
        ];
    }

    /**
     * Idempotent SaaS expiry reminder engine.
     *
     * Scans all active, non-lifetime subscriptions and fires in-app reminders
     * at 30, 15, 7, 3, and 1 day(s) before expiry. Each threshold per subscription
     * per expiry-cycle can only ever be recorded ONCE (unique DB constraint +
     * pre-check guard). No emails/SMS are sent — Platform Owner sees reminders
     * as in-app PlatformNotifications; ISP tenants see them as SystemNotifications.
     *
     * SAFETY: This method never touches PPPoE / MikroTik / ISP billing data.
     */
    public function processExpiryReminders(): array
    {
        $now = Carbon::now(self::TIMEZONE);

        /**
         * Thresholds in ASCENDING order (most urgent first).
         *
         * For a subscription with 7 days left, the engine iterates:
         *   1 → daysLeft (7) > 1  ✓ eligible, not fired before → FIRE threshold=1? No, 7 > 1 still.
         *
         * Wait — logic: fire the threshold whose value is the SMALLEST number
         * that is still >= daysLeft. I.e., pick the first threshold (smallest)
         * that "brackets" the remaining days from below.
         *
         * Correct rule: fire threshold T when daysLeft <= T AND
         * no smaller fired threshold covers this window.
         * Achieved by iterating smallest→largest and breaking on first eligible+unsent.
         *
         * Example: daysLeft=7
         *   T=1  → 7 > 1  → skip (7 is NOT within the 1-day window)
         *   T=3  → 7 > 3  → skip
         *   T=7  → 7 <= 7 → eligible! Fire T=7.  ← correct
         *
         * Example: daysLeft=2
         *   T=1  → 2 > 1  → skip
         *   T=3  → 2 <= 3 → eligible! Fire T=3.  ← correct
         *
         * @var int[] Thresholds ascending
         */
        $thresholds = [1, 3, 7, 15, 30];
        $remindersFired = 0;

        // Fetch all active non-lifetime subscriptions with an upcoming expiry
        $subscriptions = Subscription::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('duration_type', '!=', 'lifetime')
            ->where('expires_at', '>', $now) // still in the future — not yet expired
            ->with('tenant')
            ->get();

        foreach ($subscriptions as $sub) {
            $daysLeft = (int) ceil($now->diffInDays($sub->expires_at, false));

            // Determine which threshold applies: find the smallest T where daysLeft <= T
            $applicableThreshold = null;
            foreach ($thresholds as $threshold) {
                if ($daysLeft <= $threshold) {
                    $applicableThreshold = $threshold;
                    break; // smallest matching threshold found
                }
            }

            if ($applicableThreshold === null) {
                // daysLeft > 30: no reminder needed yet
                continue;
            }

            // Idempotency: skip if this threshold+cycle was already recorded
            $alreadySent = SubscriptionReminder::where('subscription_id', $sub->id)
                ->where('threshold_days', $applicableThreshold)
                ->where('cycle_expires_at', $sub->expires_at)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            DB::transaction(function () use ($sub, $applicableThreshold, $now, &$remindersFired) {
                // 1. Record reminder (unique constraint is a second safety net)
                SubscriptionReminder::create([
                    'tenant_id' => $sub->tenant_id,
                    'subscription_id' => $sub->id,
                    'threshold_days' => $applicableThreshold,
                    'cycle_expires_at' => $sub->expires_at,
                    'sent_at' => $now,
                    'channel' => 'in_app',
                ]);

                // 2. Create Platform Owner in-app notification
                $tenantName = $sub->tenant?->name ?? "Tenant #{$sub->tenant_id}";
                $expiryStr = $sub->expires_at->timezone(self::TIMEZONE)->format('d M Y');

                $this->createPlatformNotification(
                    title: "⚠️ Subscription Expiring in {$applicableThreshold} Day".($applicableThreshold === 1 ? '' : 's'),
                    message: "{$tenantName}'s SaaS subscription expires on {$expiryStr} "
                              ."({$applicableThreshold} day".($applicableThreshold === 1 ? '' : 's').' remaining). '
                              .'Please arrange renewal to avoid service interruption.',
                    type: 'subscription_expiring',
                    tenantId: $sub->tenant_id,
                );

                $remindersFired++;
            });
        }

        return ['reminders_fired' => $remindersFired];
    }

    /**
     * Create a Platform Owner in-app notification.
     *
     * Broadcasts to ALL active platform_owner users if $platformUserId is null.
     * Strictly safe: never touches ISP tenant operational data.
     */
    public function createPlatformNotification(
        string $title,
        string $message,
        string $type = 'general',
        ?int $tenantId = null,
        ?int $platformUserId = null,
    ): void {
        if ($platformUserId !== null) {
            PlatformNotification::create([
                'platform_user_id' => $platformUserId,
                'tenant_id' => $tenantId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => false,
            ]);

            return;
        }

        // Broadcast to all active platform owners
        $owners = PlatformUser::where('status', 'active')->get();

        foreach ($owners as $owner) {
            PlatformNotification::create([
                'platform_user_id' => $owner->id,
                'tenant_id' => $tenantId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => false,
            ]);
        }
    }

    /**
     * Get real SaaS subscription and revenue metrics for Platform Owner dashboard.
     */
    public function getPlatformMetrics(): array
    {
        $now = Carbon::now(self::TIMEZONE);

        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('status', 'active')->count();
        $suspendedTenants = Tenant::where('status', 'suspended')->count();
        $expiredTenants = Tenant::where('status', 'expired')->count();
        $pendingTenants = Tenant::where('status', 'pending')->count();

        $lifetimeTenants = Subscription::where('status', 'active')
            ->where(function ($q) {
                $q->where('duration_type', 'lifetime')->orWhereNull('expires_at');
            })
            ->distinct('tenant_id')
            ->count('tenant_id');

        // Also check if any active tenants have lifetime plan but no subscription record
        $lifetimeTenantsPlanOnly = Tenant::where('status', 'active')
            ->where('plan', 'lifetime')
            ->whereNotIn('id', function ($query) {
                $query->select('tenant_id')
                    ->from('subscriptions')
                    ->where('status', 'active')
                    ->where(function ($q) {
                        $q->where('duration_type', 'lifetime')->orWhereNull('expires_at');
                    });
            })
            ->count();
        $lifetimeTenants += $lifetimeTenantsPlanOnly;

        $expiringIn7Days = Subscription::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('duration_type', '!=', 'lifetime')
            ->whereBetween('expires_at', [$now, $now->copy()->addDays(7)])
            ->count();

        $expiringIn15Days = Subscription::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('duration_type', '!=', 'lifetime')
            ->whereBetween('expires_at', [$now, $now->copy()->addDays(15)])
            ->count();

        $expiringIn30Days = Subscription::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('duration_type', '!=', 'lifetime')
            ->whereBetween('expires_at', [$now, $now->copy()->addDays(30)])
            ->count();

        $totalRevenue = (float) SubscriptionPayment::sum('amount');
        $monthlyRevenue = (float) SubscriptionPayment::whereYear('payment_date', $now->year)
            ->whereMonth('payment_date', $now->month)
            ->sum('amount');
        $yearlyRevenue = (float) SubscriptionPayment::whereYear('payment_date', $now->year)
            ->sum('amount');

        $newTenantsThisMonth = Tenant::whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->count();

        $renewalsThisMonth = SubscriptionHistory::where('action', 'renewed')
            ->whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->count();

        $activeSubscriptions = Subscription::where('status', 'active')->count();
        $expiredSubscriptions = Subscription::where('status', 'expired')->count();
        $suspendedSubscriptions = Subscription::where('status', 'suspended')->count();

        return [
            'total_tenants' => $totalTenants,
            'active_tenants' => $activeTenants,
            'suspended_tenants' => $suspendedTenants,
            'expired_tenants' => $expiredTenants,
            'pending_tenants' => $pendingTenants,
            'active_subscriptions' => $activeSubscriptions,
            'expired_subscriptions' => $expiredSubscriptions,
            'suspended_subscriptions' => $suspendedSubscriptions,
            'lifetime_tenants' => $lifetimeTenants,
            'expiring_7_days' => $expiringIn7Days,
            'expiring_15_days' => $expiringIn15Days,
            'expiring_30_days' => $expiringIn30Days,
            'expiring_soon_7d' => $expiringIn7Days,
            'expiring_soon_15d' => $expiringIn15Days,
            'expiring_soon_30d' => $expiringIn30Days,
            'total_revenue' => $totalRevenue,
            'monthly_revenue' => $monthlyRevenue,
            'yearly_revenue' => $yearlyRevenue,
            'saas_total_revenue' => $totalRevenue,
            'saas_monthly_revenue' => $monthlyRevenue,
            'new_tenants_this_month' => $newTenantsThisMonth,
            'renewals_this_month' => $renewalsThisMonth,
        ];
    }

    /**
     * Get chart statistics backed by real SaaS database records.
     */
    public function getDashboardChartsData(): array
    {
        $now = Carbon::now(self::TIMEZONE);
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->subMonths($i);
            $months[] = [
                'key' => $date->format('Y-m'),
                'label' => $date->format('M Y'),
                'short' => $date->format('M'),
                'year' => $date->year,
                'month' => $date->month,
            ];
        }

        // 1. SaaS Revenue by Month
        $revenueData = [];
        foreach ($months as $m) {
            $sum = (float) SubscriptionPayment::whereYear('payment_date', $m['year'])
                ->whereMonth('payment_date', $m['month'])
                ->sum('amount');
            $revenueData[] = [
                'label' => $m['short'],
                'full_label' => $m['label'],
                'amount' => $sum,
            ];
        }

        // 2. Tenant Growth by Month
        $growthData = [];
        foreach ($months as $m) {
            $count = Tenant::whereYear('created_at', $m['year'])
                ->whereMonth('created_at', $m['month'])
                ->count();
            $growthData[] = [
                'label' => $m['short'],
                'full_label' => $m['label'],
                'count' => $count,
            ];
        }

        // 3. Status Distribution
        $statusDistribution = [
            'active' => Tenant::where('status', 'active')->count(),
            'expired' => Tenant::where('status', 'expired')->count(),
            'suspended' => Tenant::where('status', 'suspended')->count(),
            'pending' => Tenant::where('status', 'pending')->count(),
        ];

        return [
            'revenue_by_month' => $revenueData,
            'tenant_growth_by_month' => $growthData,
            'status_distribution' => $statusDistribution,
        ];
    }

    /**
     * Get real recent SaaS activity stream for Platform Owner.
     */
    public function getRecentActivities(int $limit = 10): array
    {
        $activities = [];

        // 1. Subscription histories
        $histories = SubscriptionHistory::with('tenant')
            ->latest('id')
            ->take($limit)
            ->get();

        foreach ($histories as $history) {
            $actionLabel = match ($history->action) {
                'created' => 'Subscription Created',
                'activated' => 'Subscription Activated',
                'renewed' => 'Subscription Renewed',
                'extended' => 'Subscription Extended',
                'expired' => 'Subscription Expired',
                'suspended' => 'Subscription Suspended',
                'resumed' => 'Subscription Resumed',
                'cancelled' => 'Subscription Cancelled',
                'converted_to_lifetime' => 'Converted to Lifetime Access',
                default => ucfirst(str_replace('_', ' ', $history->action)),
            };

            $badgeColor = match ($history->action) {
                'created', 'activated', 'resumed' => 'success',
                'renewed', 'extended', 'converted_to_lifetime' => 'info',
                'suspended' => 'warning',
                'expired', 'cancelled' => 'danger',
                default => 'neutral',
            };

            $activities[] = [
                'type' => 'subscription_history',
                'action' => $history->action,
                'title' => $actionLabel,
                'tenant_name' => $history->tenant?->name ?? 'Unknown ISP',
                'tenant_id' => $history->tenant_id,
                'details' => $history->notes ?? ($history->duration_value ? "{$history->duration_value} {$history->duration_type}" : null),
                'amount' => $history->amount,
                'timestamp' => $history->created_at,
            ];
        }

        // 2. Rental payments
        $payments = SubscriptionPayment::with('tenant')
            ->latest('id')
            ->take($limit)
            ->get();

        foreach ($payments as $payment) {
            $activities[] = [
                'type' => 'rental_payment',
                'action' => 'payment_received',
                'title' => 'SaaS Rental Payment Received',
                'tenant_name' => $payment->tenant?->name ?? 'Unknown ISP',
                'tenant_id' => $payment->tenant_id,
                'details' => strtoupper($payment->payment_method).($payment->transaction_reference ? " (Ref: {$payment->transaction_reference})" : ''),
                'amount' => $payment->amount,
                'timestamp' => $payment->created_at,
            ];
        }

        // 3. New Tenant creation
        $tenants = Tenant::latest('id')->take($limit)->get();
        foreach ($tenants as $tenant) {
            $activities[] = [
                'type' => 'tenant_registered',
                'action' => 'registered',
                'title' => 'New ISP Tenant Registered',
                'tenant_name' => $tenant->name,
                'tenant_id' => $tenant->id,
                'details' => "Owner: {$tenant->owner_name} &bull; Slug: {$tenant->slug}",
                'amount' => null,
                'timestamp' => $tenant->created_at,
            ];
        }

        // Sort all real activities by timestamp descending
        usort($activities, function ($a, $b) {
            $timeA = $a['timestamp'] ? Carbon::parse($a['timestamp'])->timestamp : 0;
            $timeB = $b['timestamp'] ? Carbon::parse($b['timestamp'])->timestamp : 0;

            return $timeB <=> $timeA;
        });

        return array_slice($activities, 0, $limit);
    }
}
