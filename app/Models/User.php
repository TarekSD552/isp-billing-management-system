<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'tenant_id',
        'name',
        'username',
        'email',
        'phone',
        'user_type',
        'status',
        'avatar',
        'password',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function technicianProfile(): HasOne
    {
        return $this->hasOne(TechnicianProfile::class);
    }

    public function assignedInstallations(): HasMany
    {
        return $this->hasMany(Installation::class, 'technician_id');
    }

    public function assignedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'technician_id');
    }

    public function systemNotifications(): HasMany
    {
        return $this->hasMany(SystemNotification::class);
    }

    public function isTechnician(): bool
    {
        return $this->hasRole('technician') || $this->technicianProfile()->exists();
    }

    public function isStaff(): bool
    {
        return ($this->user_type === 'staff' || $this->hasRole('staff'))
            && ! $this->isSuperAdmin()
            && ! $this->isTenantOwner()
            && ! $this->isTechnician();
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return $this->roles->whereIn('slug', $roles)->isNotEmpty();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->user_type === 'super_admin' || $this->isTenantOwner()) {
            return true;
        }

        if ($this->isStaff()) {
            // Staff is strictly View Only: no create, edit, delete, approve, reject, or control actions
            if (! str_ends_with($permissionSlug, '.view')) {
                return false;
            }
        }

        foreach ($this->roles as $role) {
            if ($role->hasPermission($permissionSlug)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->user_type === 'super_admin' || $this->isTenantOwner();
    }

    public function isTenantOwner(): bool
    {
        return in_array($this->user_type, ['tenant_owner', 'isp_owner']);
    }

    public function isAdmin(): bool
    {
        return in_array($this->user_type, ['super_admin', 'admin', 'staff', 'technician', 'tenant_owner', 'isp_owner']);
    }

    public function isAccountant(): bool
    {
        return $this->hasRole(['accountant', 'billing-officer']);
    }

    public function isSupport(): bool
    {
        return $this->hasRole(['support', 'support-agent']);
    }

    public function isCustomer(): bool
    {
        return $this->user_type === 'customer';
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(SystemNotification::class)->orderByDesc('id');
    }

    public function unreadNotificationsCount(): int
    {
        return $this->hasMany(SystemNotification::class)->where('is_read', false)->count();
    }
}
