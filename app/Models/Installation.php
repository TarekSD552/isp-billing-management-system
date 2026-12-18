<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Installation extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'installation_code',
        'customer_id',
        'area_id',
        'package_id',
        'technician_id',
        'assigned_by',
        'status',
        'scheduled_date',
        'installation_date',
        'completion_date',
        'installation_charge',
        'is_charge_collected',
        'materials_used',
        'notes',
        'cancel_reason',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'installation_date' => 'date',
        'completion_date' => 'datetime',
        'installation_charge' => 'decimal:2',
        'is_charge_collected' => 'boolean',
    ];

    public static function generateCode(): string
    {
        $last = self::orderByDesc('id')->first();
        $next = $last ? ($last->id + 1001) : 1001;

        return 'INST-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function equipmentAssignments(): MorphMany
    {
        return $this->morphMany(EquipmentAssignment::class, 'assignee');
    }
}
