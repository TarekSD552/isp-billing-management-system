<?php

namespace App\Models;

use App\Services\MikroTik\CustomerNetworkService;
use App\Services\Tenancy\TenantContext;
use App\Traits\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class Customer extends Model
{
    use BelongsToTenant;

    /**
     * Dynamic MikroTik PPPoE configuration status (not persisted to database).
     */
    public ?bool $pppoe_configured = null;

    /**
     * Dynamic MikroTik PPPoE secret record from router (not persisted to database).
     */
    public ?array $pppoe_secret = null;

    /**
     * Dynamic MikroTik live session and internet status data (not persisted to database).
     */
    public ?array $internet_status = null;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'customer_code',
        'full_name',
        'name',
        'phone',
        'alt_phone',
        'alternative_phone',
        'email',
        'nid_number',
        'area_id',
        'router_id',
        'olt_id',
        'onu_id',
        'pon_port',
        'package_id',
        'monthly_bill',
        'connection_type',
        'pppoe_username',
        'mikrotik_profile',
        'pppoe_password',
        'ip_address',
        'mac_address',
        'installation_address',
        'billing_address',
        'billing_cycle_day',
        'connection_date',
        'status',
        'is_connection_enabled',
        'balance',
        'credit_balance',
        'expiry_date',
        'created_by',
        'notes',
    ];

    /**
     * The attributes that should be hidden for serialization to prevent credential leaks.
     */
    protected $hidden = [
        'pppoe_password',
    ];

    protected $casts = [
        'is_connection_enabled' => 'boolean',
        'monthly_bill' => 'decimal:2',
        'billing_cycle_day' => 'integer',
        'connection_date' => 'date',
        'balance' => 'decimal:2',
        'credit_balance' => 'decimal:2',
        'expiry_date' => 'date',
    ];

    /**
     * Determine whether the customer's expiry date is logically valid.
     * Expiry date cannot be earlier than connection date.
     */
    public function isExpiryValid(): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        if ($this->connection_date && $this->expiry_date->toDateString() < $this->connection_date->toDateString()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether subscriber's internet connection account is enabled (ON).
     * Connection status is tracked independently from CRM account lifecycle status.
     */
    public function isConnectionEnabled(): bool
    {
        if (array_key_exists('is_connection_enabled', $this->attributes) && $this->attributes['is_connection_enabled'] !== null) {
            return (bool) $this->attributes['is_connection_enabled'];
        }

        return ! in_array($this->status, ['suspended', 'disabled', 'inactive', 'closed', 'left']);
    }

    /**
     * Get safe expiry date, returning null if the stored date is invalid/corrupted (earlier than connection date).
     */
    public function getSafeExpiryDateAttribute(): ?Carbon
    {
        if (! $this->isExpiryValid()) {
            return null;
        }

        return $this->expiry_date;
    }

    /**
     * Set pre-resolved internet connection status array on model.
     */
    public function setInternetStatusAttribute(array $value): void
    {
        $this->attributes['internet_status'] = $value;
    }

    /**
     * Get live MikroTik internet connection status.
     * Returns pre-resolved status if batch-loaded, otherwise lazily resolves from CustomerNetworkService.
     *
     * @return array{state: string, label: string, tooltip: string, ip: ?string, uptime: ?string, mac: ?string, router_name: ?string, pppoe_username: ?string}
     */
    public function getInternetStatusAttribute(): array
    {
        if (isset($this->attributes['internet_status']) && is_array($this->attributes['internet_status'])) {
            return $this->attributes['internet_status'];
        }

        return app(CustomerNetworkService::class)->getSubscriberSessionStatus($this);
    }

    /**
     * Get advance / account credit balance alias.
     */
    public function getAdvanceBalanceAttribute(): float
    {
        return (float) ($this->credit_balance ?? 0.00);
    }

    public function getAccountCreditAttribute(): float
    {
        return (float) ($this->credit_balance ?? 0.00);
    }

    /**
     * Get the effective monthly bill (custom customer rate or package rate).
     */
    public function getEffectiveMonthlyBillAttribute(): float
    {
        if ($this->monthly_bill !== null && (float) $this->monthly_bill > 0) {
            return (float) $this->monthly_bill;
        }

        return (float) ($this->package?->price ?? 0.00);
    }

    /**
     * Alias name attribute to full_name column.
     */
    public function getNameAttribute(): ?string
    {
        return $this->full_name;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['full_name'] = $value;
    }

    /**
     * Alias mobile attribute to phone column.
     */
    public function getMobileAttribute(): ?string
    {
        return $this->phone;
    }

    public function setMobileAttribute(?string $value): void
    {
        $this->attributes['phone'] = $value;
    }

    /**
     * Alias alternative_phone attribute to alt_phone column.
     */
    public function getAlternativePhoneAttribute(): ?string
    {
        return $this->alt_phone;
    }

    public function setAlternativePhoneAttribute(?string $value): void
    {
        $this->attributes['alt_phone'] = $value;
    }

    /**
     * Alias billing_address attribute to installation_address column.
     */
    public function getBillingAddressAttribute(): ?string
    {
        return $this->installation_address;
    }

    public function setBillingAddressAttribute(?string $value): void
    {
        $this->attributes['installation_address'] = $value;
    }

    /**
     * Generate the next unique customer code scoped to the active tenant.
     */
    public static function generateCustomerCode(?int $tenantId = null): string
    {
        $tenantId = $tenantId ?? app(TenantContext::class)->id() ?? auth('web')->user()?->tenant_id;
        $contextTenant = $tenantId ? Tenant::find($tenantId) : tenant();

        $prefix = 'CUST';
        if ($contextTenant) {
            if ($contextTenant->slug === 'rongdhonu' || strtolower($contextTenant->name) === 'rongdhonu.net') {
                $prefix = 'RNG';
            } else {
                $words = preg_split('/[\s_-]+/', trim($contextTenant->name));
                if (count($words) >= 2) {
                    $prefix = strtoupper(substr($words[0], 0, 1).substr($words[1], 0, 1));
                } else {
                    $prefix = strtoupper(substr($contextTenant->slug ?: $contextTenant->name, 0, 3));
                }
            }
        }

        $query = self::query();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $lastCustomer = $query->orderByDesc('id')->first();
        $nextNum = $lastCustomer ? ($lastCustomer->id + 1001) : 1001;

        $code = "{$prefix}-".str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        $counter = $nextNum;
        while (DB::table('customers')->where('tenant_id', $tenantId)->where('customer_code', $code)->exists()) {
            $counter++;
            $code = "{$prefix}-".str_pad((string) $counter, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /**
     * Mutator to encrypt PPPoE password.
     */
    public function setPppoePasswordAttribute(?string $value): void
    {
        $this->attributes['pppoe_password'] = ($value !== null && $value !== '') ? Crypt::encryptString($value) : null;
    }

    /**
     * Accessor to safely decrypt PPPoE password.
     */
    public function getDecryptedPppoePasswordAttribute(): string
    {
        try {
            return Crypt::decryptString($this->attributes['pppoe_password'] ?? '');
        } catch (\Throwable) {
            return $this->attributes['pppoe_password'] ?? '';
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function onu(): BelongsTo
    {
        return $this->belongsTo(Onu::class);
    }

    /**
     * Retrieve the assigned ONU model (via direct relation or reverse customer_id).
     */
    public function getAssignedOnuAttribute(): ?Onu
    {
        return $this->onu ?: Onu::where('customer_id', $this->id)->first();
    }

    public function installations(): HasMany
    {
        return $this->hasMany(Installation::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function equipmentAssignments(): MorphMany
    {
        return $this->morphMany(EquipmentAssignment::class, 'assignee');
    }

    /**
     * Retrieve the customer's assigned CPE / Router equipment assignment, if configured.
     */
    public function getAssignedCustomerRouterAttribute(): ?EquipmentAssignment
    {
        $direct = $this->equipmentAssignments()
            ->whereIn('status', ['active', 'assigned'])
            ->whereHas('item', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereRaw('LOWER(category) LIKE ?', ['%router%'])
                        ->orWhereRaw('LOWER(category) LIKE ?', ['%cpe%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%router%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%cpe%']);
                });
            })
            ->with(['item', 'device'])
            ->latest('id')
            ->first();

        if ($direct) {
            return $direct;
        }

        $installationIds = $this->installations()->pluck('id');
        if ($installationIds->isEmpty()) {
            return null;
        }

        return EquipmentAssignment::where('assignee_type', Installation::class)
            ->whereIn('assignee_id', $installationIds)
            ->whereIn('status', ['active', 'assigned'])
            ->whereHas('item', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereRaw('LOWER(category) LIKE ?', ['%router%'])
                        ->orWhereRaw('LOWER(category) LIKE ?', ['%cpe%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%router%'])
                        ->orWhereRaw('LOWER(name) LIKE ?', ['%cpe%']);
                });
            })
            ->with(['item', 'device'])
            ->latest('id')
            ->first();
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Custom monthly bill accessor: returns customer monthly_bill if explicitly set.
     */
    public function getCustomMonthlyBillAttribute(): ?float
    {
        return $this->monthly_bill !== null ? (float) $this->monthly_bill : null;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function packageChangeRequests(): HasMany
    {
        return $this->hasMany(PackageChangeRequest::class);
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CustomerCreditTransaction::class)->orderByDesc('id');
    }

    public function recharges(): HasMany
    {
        return $this->hasMany(Recharge::class)->orderByDesc('id');
    }

    public function latestRecharge(): HasOne
    {
        return $this->hasOne(Recharge::class)->latestOfMany();
    }

    /**
     * Calculate current total outstanding due from customer bills.
     */
    public function calculateTotalDue(): float
    {
        $unpaidBills = $this->bills()->unpaid()->orderBy('billing_month', 'asc')->get();
        if ($unpaidBills->isEmpty()) {
            return 0.00;
        }

        if ($unpaidBills->count() === 1) {
            return (float) $unpaidBills->first()->due_amount;
        }

        $latestUnpaid = $unpaidBills->last();
        if ((float) $latestUnpaid->previous_due > 0) {
            $priorUnpaidTotal = (float) $unpaidBills->slice(0, -1)->sum('due_amount');
            $overlap = min((float) $latestUnpaid->previous_due, $priorUnpaidTotal);

            return max(0.00, (float) ($unpaidBills->sum('due_amount') - $overlap));
        }

        return (float) $unpaidBills->sum('due_amount');
    }

    /**
     * Synchronize customer's balance column with real bills calculation.
     */
    public function syncBalance(): float
    {
        $totalDue = $this->calculateTotalDue();
        $this->update(['balance' => $totalDue]);

        return $totalDue;
    }

    public function usageRecords(): HasMany
    {
        return $this->hasMany(CustomerUsageRecord::class);
    }

    public function dailyUsages(): HasMany
    {
        return $this->hasMany(CustomerDailyUsage::class);
    }
}
