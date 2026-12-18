<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getSubjectUrlAttribute(): ?string
    {
        if (! $this->auditable_type || ! $this->auditable_id) {
            return null;
        }

        try {
            return match ($this->auditable_type) {
                Customer::class => route('admin.customers.show', $this->auditable_id),
                Bill::class => route('admin.bills.show', $this->auditable_id),
                Payment::class => route('admin.payments.show', $this->auditable_id),
                Package::class => route('admin.packages.show', $this->auditable_id),
                Area::class => route('admin.areas.show', $this->auditable_id),
                Router::class => route('admin.routers.show', $this->auditable_id),
                Olt::class => route('admin.olt.show', $this->auditable_id),
                Complaint::class => route('admin.tickets.show', $this->auditable_id),
                Installation::class => route('admin.installations.show', $this->auditable_id),
                InventoryItem::class => route('admin.inventory.show', $this->auditable_id),
                RouterProfileMapping::class => route('admin.routers.show', $this->auditable?->router_id ?? ($this->new_values['router_id'] ?? ($this->old_values['router_id'] ?? 1))),
                Banner::class => route('admin.banners.index'),
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    public function getActionAttribute(): string
    {
        return $this->attributes['action'] ?? $this->event ?? '';
    }

    public function getSubjectTypeAttribute(): ?string
    {
        return $this->attributes['subject_type'] ?? $this->auditable_type;
    }

    public function getSubjectIdAttribute()
    {
        return $this->attributes['subject_id'] ?? $this->auditable_id;
    }

    public function getDescriptionAttribute(): ?string
    {
        if (isset($this->attributes['description'])) {
            return $this->attributes['description'];
        }
        if (is_array($this->new_values) && isset($this->new_values['description'])) {
            return $this->new_values['description'];
        }

        return $this->event;
    }

    public function getPropertiesAttribute(): array
    {
        $props = [];
        if (! empty($this->old_values)) {
            $props['old'] = $this->old_values;
        }
        if (! empty($this->new_values)) {
            $props['new'] = $this->new_values;
        }

        return $props;
    }

    /**
     * Sanitize array values to prevent persisting sensitive credentials in the audit trail.
     */
    protected static function sanitizePayload(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $sensitivePatterns = [
            'password',
            'password_confirmation',
            'remember_token',
            'snmp_community',
            'sms_api_key',
            'api_key',
            'secret',
            'token',
            'pppoe_password',
            'router_password',
            'auth_token',
            'credential',
            'pin',
            'cvv',
        ];

        foreach ($values as $key => $val) {
            if (is_array($val)) {
                $values[$key] = self::sanitizePayload($val);
            } else {
                $lowerKey = strtolower((string) $key);
                foreach ($sensitivePatterns as $pattern) {
                    if (str_contains($lowerKey, $pattern)) {
                        $values[$key] = '********';
                        break;
                    }
                }
            }
        }

        return $values;
    }

    /**
     * Helper to log an event.
     * Supports both:
     * - (string $event, ?Model $model = null, ?array $old = null, ?array $new = null)
     * - (string $event, string $description, ?Model $model = null, ?array $extra = null)
     */
    public static function record(string $event, Model|string|null $modelOrDescription = null, Model|array|null $oldOrModel = null, ?array $newOrExtra = null): self
    {
        $model = null;
        $old = null;
        $new = null;

        if (is_string($modelOrDescription)) {
            // Signature: record($event, $description, $model = null, $extra = null)
            $model = $oldOrModel instanceof Model ? $oldOrModel : null;
            $new = array_merge(
                ['description' => $modelOrDescription],
                is_array($newOrExtra) ? $newOrExtra : []
            );
        } else {
            // Signature: record($event, $model = null, $old = null, $new = null)
            $model = $modelOrDescription instanceof Model ? $modelOrDescription : null;
            $old = is_array($oldOrModel) ? $oldOrModel : null;
            $new = $newOrExtra;
        }

        return self::create([
            'user_id' => auth()->id(),
            'event' => $event,
            'auditable_type' => $model ? get_class($model) : null,
            'auditable_id' => $model?->getKey(),
            'old_values' => self::sanitizePayload($old),
            'new_values' => self::sanitizePayload($new),
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'user_agent' => request()->userAgent() ?? 'CLI/System',
            'created_at' => now(),
        ]);
    }

    /**
     * Helper to log an event with explicit type and ID.
     */
    public static function log(
        string $event,
        ?string $auditableType = null,
        ?int $auditableId = null,
        ?array $old = null,
        ?array $new = null,
        ?string $description = null,
        ?int $userId = null
    ): self {
        $newPayload = $new ?? [];
        if ($description) {
            $newPayload['description'] = $description;
        }

        return self::create([
            'user_id' => $userId ?: auth()->id(),
            'event' => $event,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => self::sanitizePayload($old),
            'new_values' => self::sanitizePayload($newPayload),
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'user_agent' => request()->userAgent() ?? 'CLI/System',
            'created_at' => now(),
        ]);
    }
}
