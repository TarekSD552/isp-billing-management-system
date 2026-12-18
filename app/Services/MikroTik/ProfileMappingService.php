<?php

namespace App\Services\MikroTik;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterProfileMapping;
use App\Services\Billing\SubscriptionDateService;

class ProfileMappingService
{
    public function __construct(
        protected RouterConnectionService $connectionService,
        protected PPPoEService $pppoeService
    ) {}

    /**
     * Normalize profile name for consistent matching.
     */
    public static function normalizeProfileName(string $name): string
    {
        return strtolower(trim($name));
    }

    /**
     * Fetch all RouterOS PPP profiles for a router and merge with local database mappings.
     * All RouterOS interaction is STRICTLY READ-ONLY (/ppp/profile/print).
     *
     * @return array<int, array{
     *     profile_name: string,
     *     rate_limit: ?string,
     *     mapping: ?RouterProfileMapping,
     *     package: ?Package,
     *     status: string,
     *     status_label: string,
     *     badge_class: string
     * }>
     */
    public function getProfilesWithMappings(Router $router): array
    {
        // 1. Fetch raw profiles from router if online (read-only)
        $rawProfiles = [];
        $client = $this->connectionService->getClient($router);
        if ($client) {
            try {
                $res = $client->comm('/ppp/profile/print');
                $rawProfiles = $res['data'] ?? [];
            } catch (\Throwable $e) {
                $rawProfiles = [];
            }
        }

        // Fallback to PPPoEService getProfiles if empty or offline
        if (empty($rawProfiles)) {
            $fallbackNames = $this->pppoeService->getProfiles($router);
            foreach ($fallbackNames as $name) {
                $rawProfiles[] = ['name' => $name];
            }
        }

        // 2. Load all existing database mappings for this router
        $mappings = RouterProfileMapping::with('package')
            ->where('router_id', $router->id)
            ->get();

        $mappingByNormProfile = [];
        foreach ($mappings as $m) {
            $mappingByNormProfile[self::normalizeProfileName($m->routeros_profile)] = $m;
        }

        // 3. Build merged list
        $result = [];
        $processedNormProfiles = [];

        foreach ($rawProfiles as $p) {
            $name = trim($p['name'] ?? '');
            if (empty($name)) {
                continue;
            }

            $norm = self::normalizeProfileName($name);
            $processedNormProfiles[$norm] = true;

            /** @var ?RouterProfileMapping $mapping */
            $mapping = $mappingByNormProfile[$norm] ?? null;
            $package = $mapping?->package;

            $status = 'unmapped';
            $statusLabel = 'Unmapped';
            $badgeClass = 'badge-neutral';

            if ($mapping) {
                $status = $mapping->getStatus();
                $statusLabel = $mapping->getStatusLabel();
                $badgeClass = $mapping->getStatusBadgeClass();
            }

            $result[] = [
                'profile_name' => $name,
                'rate_limit' => $p['rate-limit'] ?? null,
                'mapping' => $mapping,
                'package' => $package,
                'status' => $status,
                'status_label' => $statusLabel,
                'badge_class' => $badgeClass,
            ];
        }

        // Include any mappings in local DB that were not returned by RouterOS (e.g. router offline or profile deleted on router)
        foreach ($mappings as $m) {
            $norm = self::normalizeProfileName($m->routeros_profile);
            if (! isset($processedNormProfiles[$norm])) {
                $result[] = [
                    'profile_name' => $m->routeros_profile,
                    'rate_limit' => null,
                    'mapping' => $m,
                    'package' => $m->package,
                    'status' => $m->getStatus(),
                    'status_label' => $m->getStatusLabel(),
                    'badge_class' => $m->getStatusBadgeClass(),
                ];
            }
        }

        return $result;
    }

    /**
     * Find a profile mapping for a specific router and profile name.
     */
    public function findMapping(Router|int $router, string $profile): ?RouterProfileMapping
    {
        $routerId = $router instanceof Router ? $router->id : $router;

        return RouterProfileMapping::forRouterAndProfile($routerId, $profile)
            ->with(['package', 'router'])
            ->first();
    }

    /**
     * Create or update a router-specific profile mapping in the local database.
     * ZERO commands are sent to RouterOS.
     */
    public function createOrUpdateMapping(
        Router|int $router,
        string $profile,
        ?int $packageId,
        ?int $userId = null,
        ?string $notes = null
    ): RouterProfileMapping {
        $routerId = $router instanceof Router ? $router->id : $router;
        $routerModel = $router instanceof Router ? $router : Router::findOrFail($routerId);
        $normProfile = self::normalizeProfileName($profile);

        // Find existing mapping by normalized profile name
        $mapping = RouterProfileMapping::forRouterAndProfile($routerId, $normProfile)->first();
        $isNew = ! $mapping;

        $package = $packageId ? Package::find($packageId) : null;
        $oldValues = $mapping ? $mapping->only(['router_id', 'routeros_profile', 'package_id', 'notes']) : null;

        if ($isNew) {
            $mapping = new RouterProfileMapping;
            $mapping->router_id = $routerId;
            $mapping->routeros_profile = trim($profile);
            $mapping->created_by = $userId ?? auth()->id();
        }

        $mapping->package_id = $package?->id;
        $mapping->notes = $notes ?? $mapping->notes;
        $mapping->save();

        $event = $isNew ? 'mikrotik_profile_mapping_created' : 'mikrotik_profile_mapping_updated';
        $descAction = $isNew ? 'Created' : 'Updated';
        $packageName = $package ? $package->name : 'Unmapped';

        AuditLog::record(
            $event,
            $mapping,
            $oldValues,
            [
                'router_id' => $routerId,
                'router_name' => $routerModel->name,
                'routeros_profile' => $mapping->routeros_profile,
                'package_id' => $mapping->package_id,
                'package_name' => $packageName,
                'notes' => $mapping->notes,
                'description' => "{$descAction} mapping for router '{$routerModel->name}' profile '{$mapping->routeros_profile}' to package '{$packageName}'",
            ]
        );

        return $mapping;
    }

    /**
     * Remove a local profile mapping record.
     * CRITICAL: Does NOT delete or alter the RouterOS PPP profile on the router!
     */
    public function deleteMapping(RouterProfileMapping $mapping, ?int $userId = null): bool
    {
        $router = $mapping->router;
        $routerName = $router?->name ?? 'Router #'.$mapping->router_id;
        $profile = $mapping->routeros_profile;
        $packageName = $mapping->package?->name ?? 'None';

        AuditLog::record(
            'mikrotik_profile_mapping_removed',
            $mapping,
            [
                'router_id' => $mapping->router_id,
                'router_name' => $routerName,
                'routeros_profile' => $profile,
                'package_id' => $mapping->package_id,
                'package_name' => $packageName,
            ],
            [
                'description' => "Removed local mapping for router '{$routerName}' profile '{$profile}'. RouterOS was not modified.",
            ]
        );

        return $mapping->delete();
    }

    /**
     * Safely apply a mapped local package to an existing customer.
     *
     * SAFETY GUARANTEES:
     * - No historical bills/invoices are generated or changed.
     * - No payments or credits are modified.
     * - Zero commands are sent to RouterOS.
     */
    public function applyMappingToCustomer(Customer $customer, ?int $userId = null): array
    {
        if (! $customer->router_id || empty($customer->mikrotik_profile)) {
            return [
                'success' => false,
                'error' => 'Customer is not linked to a MikroTik router or lacks a RouterOS profile.',
            ];
        }

        $mapping = $this->findMapping($customer->router_id, $customer->mikrotik_profile);

        if (! $mapping || ! $mapping->package) {
            return [
                'success' => false,
                'error' => "No local package mapping found for profile '{$customer->mikrotik_profile}' on this router.",
            ];
        }

        if (! $mapping->package->is_active) {
            return [
                'success' => false,
                'error' => "The mapped package '{$mapping->package->name}' is currently inactive.",
            ];
        }

        $package = $mapping->package;
        $oldPackageId = $customer->package_id;
        $oldBill = $customer->monthly_bill;

        // Apply package
        $customer->package_id = $package->id;

        // If monthly_bill is empty or 0.00, update to package default price
        if ($customer->monthly_bill === null || (float) $customer->monthly_bill == 0.00) {
            $customer->monthly_bill = $package->price;
        }

        // If customer has no expiry date or has an invalid date earlier than connection date, initialize it safely
        if (empty($customer->expiry_date) || ($customer->connection_date && $customer->expiry_date->toDateString() < $customer->connection_date->toDateString())) {
            $subService = app(SubscriptionDateService::class);
            $customer->expiry_date = $subService->calculateInitialExpiry($customer, $package)->toDateString();
        }

        $customer->save();

        AuditLog::record(
            'customer_mapped_package_applied',
            $customer,
            [
                'package_id' => $oldPackageId,
                'monthly_bill' => $oldBill,
            ],
            [
                'customer_code' => $customer->customer_code,
                'full_name' => $customer->full_name,
                'router_id' => $customer->router_id,
                'mikrotik_profile' => $customer->mikrotik_profile,
                'new_package_id' => $package->id,
                'new_package_name' => $package->name,
                'monthly_bill' => $customer->monthly_bill,
                'description' => "Applied mapped package '{$package->name}' to subscriber {$customer->full_name} ({$customer->customer_code}). Local billing record updated. RouterOS secret untouched.",
            ]
        );

        return [
            'success' => true,
            'message' => "Mapped package '{$package->name}' successfully applied to {$customer->full_name}!",
            'package' => $package,
        ];
    }
}
