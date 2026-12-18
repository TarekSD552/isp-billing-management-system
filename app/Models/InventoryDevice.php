<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryDevice extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'inventory_item_id',
        'serial_number',
        'mac_address',
        'status',
        'current_assignment_id',
        'notes',
    ];

    /**
     * Normalize a MAC address into uppercase XX:XX:XX:XX:XX:XX format.
     */
    public static function normalizeMac(?string $mac): ?string
    {
        if (empty($mac)) {
            return null;
        }

        $clean = preg_replace('/[^0-9A-Fa-f]/', '', $mac);
        if (strlen($clean) === 12) {
            return strtoupper(implode(':', str_split($clean, 2)));
        }

        return strtoupper(trim($mac));
    }

    /**
     * Validate if a string represents a legitimate 12-hex-character MAC address.
     */
    public static function isValidMac(?string $mac): bool
    {
        if (empty($mac)) {
            return true;
        }

        $clean = preg_replace('/[^0-9A-Fa-f]/', '', $mac);

        return strlen($clean) === 12;
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function currentAssignment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAssignment::class, 'current_assignment_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EquipmentAssignment::class, 'inventory_device_id');
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('status', 'in_stock');
    }

    public function scopeAssigned(Builder $query): Builder
    {
        return $query->where('status', 'assigned');
    }

    public function scopeDamaged(Builder $query): Builder
    {
        return $query->where('status', 'damaged');
    }

    public function scopeStockedOut(Builder $query): Builder
    {
        return $query->where('status', 'stocked_out');
    }

    public function isInStock(): bool
    {
        return $this->status === 'in_stock';
    }

    public function isAssigned(): bool
    {
        return $this->status === 'assigned';
    }

    public function isDamaged(): bool
    {
        return $this->status === 'damaged';
    }

    public function isStockedOut(): bool
    {
        return $this->status === 'stocked_out';
    }
}
