<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'item_code',
        'name',
        'category',
        'brand',
        'model',
        'is_serialized',
        'unit',
        'purchase_price',
        'selling_price',
        'quantity',
        'available_quantity',
        'assigned_quantity',
        'damaged_quantity',
        'supplier',
        'purchase_date',
        'warranty_months',
        'status',
        'notes',
    ];

    protected $casts = [
        'is_serialized' => 'boolean',
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'quantity' => 'integer',
        'available_quantity' => 'integer',
        'assigned_quantity' => 'integer',
        'damaged_quantity' => 'integer',
        'warranty_months' => 'integer',
        'purchase_date' => 'date',
    ];

    public static function generateCode(): string
    {
        $last = self::orderByDesc('id')->first();
        $next = $last ? ($last->id + 101) : 101;

        return 'ITEM-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class)->latest();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EquipmentAssignment::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(InventoryDevice::class);
    }

    public function inStockDevices(): HasMany
    {
        return $this->devices()->where('status', 'in_stock');
    }

    public function assignedDevices(): HasMany
    {
        return $this->devices()->where('status', 'assigned');
    }

    public function damagedDevices(): HasMany
    {
        return $this->devices()->where('status', 'damaged');
    }

    public function getUnregisteredCountAttribute(): int
    {
        if (! $this->is_serialized) {
            return 0;
        }

        $activeDeviceCount = $this->devices()->whereIn('status', ['in_stock', 'assigned'])->count();

        return max(0, ($this->available_quantity + $this->assigned_quantity) - $activeDeviceCount);
    }
}
