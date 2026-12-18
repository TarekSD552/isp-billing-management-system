<?php

namespace App\Services\Auth;

use App\Models\Customer;
use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UnifiedAccountResolver
{
    /**
     * Resolve and verify credentials across Platform and Tenant user accounts.
     *
     * Handles:
     * 1. Tenant-qualified identifiers (e.g. "rongdhonu:tarek", "rongdhonu/tarek", "tarek@rongdhonu")
     * 2. Platform-qualified identifiers (e.g. "platform:RongdhonuSaas", "saas:RongdhonuSaas")
     * 3. Unqualified identifiers (e.g. "RongdhonuSaas", "tarek", "rng1005", "admin01")
     * 4. Multi-tenant duplicate username collision protection:
     *    - If an unqualified username matches multiple accounts across different tenants/guards,
     *      ambiguous resolution is strictly rejected to prevent authenticating the wrong account.
     *    - The user must qualify their login using their tenant slug identifier (e.g. "tenant:username").
     */
    public function resolve(string $rawLogin, string $password): ?ResolvedAccount
    {
        $trimmedLogin = trim($rawLogin);
        if ($trimmedLogin === '' || $password === '') {
            return null;
        }

        // 1. Check for explicit qualification prefix/suffix
        $parsed = $this->parseQualifiedIdentifier($trimmedLogin);

        if ($parsed['is_platform']) {
            return $this->resolvePlatformAccount($parsed['identifier'], $password);
        }

        if ($parsed['tenant_slug'] !== null) {
            return $this->resolveTenantScopedAccount($parsed['tenant_slug'], $parsed['identifier'], $password);
        }

        // 2. Unqualified identifier resolution with strict collision detection
        return $this->resolveUnqualifiedAccount($trimmedLogin, $password);
    }

    /**
     * Parse identifier to detect tenant or platform qualification.
     *
     * @return array{is_platform: bool, tenant_slug: ?string, identifier: string}
     */
    protected function parseQualifiedIdentifier(string $login): array
    {
        // Platform prefix: platform:xxx, saas:xxx, platform/xxx, saas/xxx
        if (preg_match('/^(platform|saas)[:\/](.+)$/i', $login, $matches)) {
            return [
                'is_platform' => true,
                'tenant_slug' => null,
                'identifier' => trim($matches[2]),
            ];
        }

        // Tenant prefix: slug:username or slug/username
        if (preg_match('/^([a-zA-Z0-9_-]+)[:\/](.+)$/', $login, $matches)) {
            $slugCandidate = strtolower($matches[1]);
            if (Tenant::where('slug', $slugCandidate)->exists()) {
                return [
                    'is_platform' => false,
                    'tenant_slug' => $slugCandidate,
                    'identifier' => trim($matches[2]),
                ];
            }
        }

        // Suffix: username@tenant_slug (only if not an existing email)
        if (str_contains($login, '@') && ! filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $parts = explode('@', $login, 2);
            $slugCandidate = strtolower(trim($parts[1]));
            if (Tenant::where('slug', $slugCandidate)->exists()) {
                return [
                    'is_platform' => false,
                    'tenant_slug' => $slugCandidate,
                    'identifier' => trim($parts[0]),
                ];
            }
        }

        return [
            'is_platform' => false,
            'tenant_slug' => null,
            'identifier' => $login,
        ];
    }

    /**
     * Resolve account specifically for Platform Owner guard.
     */
    protected function resolvePlatformAccount(string $identifier, string $password): ?ResolvedAccount
    {
        $lower = strtolower($identifier);

        $platformUser = PlatformUser::where('username', $identifier)
            ->orWhereRaw('LOWER(username) = ?', [$lower])
            ->orWhere('email', $identifier)
            ->orWhereRaw('LOWER(email) = ?', [$lower])
            ->first();

        if ($platformUser && Hash::check($password, $platformUser->password)) {
            return ResolvedAccount::platform($platformUser);
        }

        return null;
    }

    /**
     * Resolve account scoped specifically to a tenant slug.
     */
    protected function resolveTenantScopedAccount(string $tenantSlug, string $identifier, string $password): ?ResolvedAccount
    {
        $tenant = Tenant::where('slug', $tenantSlug)->first();
        if (! $tenant) {
            return null;
        }

        $lower = strtolower($identifier);
        $alphanumeric = preg_replace('/[^a-zA-Z0-9]/', '', $lower);
        $normalizedPhone = $this->normalizePhone($identifier);

        // 1. Direct User lookup in this tenant
        $user = User::where('tenant_id', $tenant->id)
            ->where(function ($query) use ($identifier, $lower, $normalizedPhone) {
                $query->where('username', $identifier)
                    ->orWhereRaw('LOWER(username) = ?', [$lower])
                    ->orWhere('email', $identifier)
                    ->orWhereRaw('LOWER(email) = ?', [$lower]);

                if ($normalizedPhone !== null) {
                    $query->orWhere('phone', $normalizedPhone);
                }
            })
            ->first();

        if ($user && Hash::check($password, $user->password)) {
            return ResolvedAccount::web($user, $tenant->id);
        }

        // 2. Customer lookup in this tenant
        $customer = Customer::withoutTenant()
            ->where('tenant_id', $tenant->id)
            ->where(function ($query) use ($identifier, $lower, $alphanumeric, $normalizedPhone) {
                $query->where('customer_code', $identifier)
                    ->orWhereRaw('LOWER(customer_code) = ?', [$lower])
                    ->orWhere('pppoe_username', $identifier)
                    ->orWhereRaw('LOWER(pppoe_username) = ?', [$lower])
                    ->orWhere('phone', $identifier);

                if ($alphanumeric !== '') {
                    $query->orWhereRaw("LOWER(REPLACE(REPLACE(customer_code, '-', ''), ' ', '')) = ?", [$alphanumeric])
                        ->orWhereRaw("LOWER(REPLACE(REPLACE(pppoe_username, '-', ''), ' ', '')) = ?", [$alphanumeric]);
                }

                if ($normalizedPhone !== null) {
                    $query->orWhere('phone', $normalizedPhone);
                }
            })
            ->first();

        if ($customer && $customer->user && Hash::check($password, $customer->user->password)) {
            return ResolvedAccount::web($customer->user, $tenant->id);
        }

        return null;
    }

    /**
     * Resolve account when no explicit qualifier is provided.
     * Enforces collision protection across all tenants.
     */
    protected function resolveUnqualifiedAccount(string $login, string $password): ?ResolvedAccount
    {
        $lower = strtolower($login);
        $alphanumeric = preg_replace('/[^a-zA-Z0-9]/', '', $lower);
        $normalizedPhone = $this->normalizePhone($login);

        /** @var array<string, array{type: string, model: User|PlatformUser, guard: string, tenant_id: ?int}> $candidates */
        $candidates = [];

        // 1. Check PlatformUser candidates
        $platformMatches = PlatformUser::where('username', $login)
            ->orWhereRaw('LOWER(username) = ?', [$lower])
            ->orWhere('email', $login)
            ->orWhereRaw('LOWER(email) = ?', [$lower])
            ->get();

        foreach ($platformMatches as $pu) {
            $candidates['platform_'.$pu->id] = [
                'type' => 'platform',
                'model' => $pu,
                'guard' => 'platform',
                'tenant_id' => null,
            ];
        }

        // 2. Check User candidates across all tenants
        $userMatches = User::where('username', $login)
            ->orWhereRaw('LOWER(username) = ?', [$lower])
            ->orWhere('email', $login)
            ->orWhereRaw('LOWER(email) = ?', [$lower])
            ->get();

        foreach ($userMatches as $u) {
            $candidates['tenant_'.($u->tenant_id ?? 0).'_user_'.$u->id] = [
                'type' => 'user',
                'model' => $u,
                'guard' => 'web',
                'tenant_id' => $u->tenant_id,
            ];
        }

        // 3. Check Customer candidates across all tenants (without tenant isolation scope)
        $customerMatches = Customer::withoutTenant()
            ->where(function ($query) use ($login, $lower, $alphanumeric, $normalizedPhone) {
                $query->where('customer_code', $login)
                    ->orWhereRaw('LOWER(customer_code) = ?', [$lower])
                    ->orWhere('pppoe_username', $login)
                    ->orWhereRaw('LOWER(pppoe_username) = ?', [$lower])
                    ->orWhere('phone', $login);

                if ($alphanumeric !== '') {
                    $query->orWhereRaw("LOWER(REPLACE(REPLACE(customer_code, '-', ''), ' ', '')) = ?", [$alphanumeric])
                        ->orWhereRaw("LOWER(REPLACE(REPLACE(pppoe_username, '-', ''), ' ', '')) = ?", [$alphanumeric]);
                }

                if ($normalizedPhone !== null) {
                    $query->orWhere('phone', $normalizedPhone);
                }
            })
            ->with('user')
            ->get();

        foreach ($customerMatches as $c) {
            if ($c->user) {
                $candidates['tenant_'.($c->tenant_id ?? 0).'_user_'.$c->user->id] = [
                    'type' => 'user',
                    'model' => $c->user,
                    'guard' => 'web',
                    'tenant_id' => $c->tenant_id,
                ];
            }
        }

        // COLLISION PROTECTION:
        // If 0 candidates, cannot authenticate
        if (count($candidates) === 0) {
            return null;
        }

        // If multiple distinct accounts match across different tenants or between platform and tenants:
        // Ambiguous login without qualifier is rejected to prevent authenticating the wrong account.
        if (count($candidates) > 1) {
            return null;
        }

        // Exactly one globally unique candidate matches
        $singleCandidate = reset($candidates);

        if (Hash::check($password, $singleCandidate['model']->password)) {
            if ($singleCandidate['type'] === 'platform') {
                /** @var PlatformUser $platformModel */
                $platformModel = $singleCandidate['model'];

                return ResolvedAccount::platform($platformModel);
            }

            /** @var User $userModel */
            $userModel = $singleCandidate['model'];

            return ResolvedAccount::web($userModel, $singleCandidate['tenant_id']);
        }

        return null;
    }

    /**
     * Normalize Bangladesh phone numbers (+880, 880, or standard 11 digits).
     */
    protected function normalizePhone(string $input): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $input);
        if ($digits === null) {
            return null;
        }

        if (strlen($digits) === 13 && str_starts_with($digits, '880')) {
            return '0'.substr($digits, 3);
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '01')) {
            return $digits;
        }

        return null;
    }
}
