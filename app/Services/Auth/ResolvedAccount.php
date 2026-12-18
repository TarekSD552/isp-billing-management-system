<?php

namespace App\Services\Auth;

use App\Models\PlatformUser;
use App\Models\User;

class ResolvedAccount
{
    public function __construct(
        public readonly string $guard,
        public readonly User|PlatformUser $user,
        public readonly ?int $tenantId = null
    ) {}

    public static function platform(PlatformUser $user): self
    {
        return new self('platform', $user, null);
    }

    public static function web(User $user, ?int $tenantId = null): self
    {
        return new self('web', $user, $tenantId ?? $user->tenant_id);
    }

    public function isPlatform(): bool
    {
        return $this->guard === 'platform';
    }

    public function isWeb(): bool
    {
        return $this->guard === 'web';
    }

    public function getPlatformUser(): ?PlatformUser
    {
        return $this->user instanceof PlatformUser ? $this->user : null;
    }

    public function getWebUser(): ?User
    {
        return $this->user instanceof User ? $this->user : null;
    }
}
