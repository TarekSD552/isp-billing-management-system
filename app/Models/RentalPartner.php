<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalPartner extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'company_name',
        'phone',
        'email',
        'service_type',
        'cores_or_ports',
        'monthly_charge',
        'billing_cycle',
        'status',
        'agreement_start',
        'agreement_end',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'monthly_charge' => 'decimal:2',
            'cores_or_ports' => 'integer',
            'agreement_start' => 'date',
            'agreement_end' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(RentalBill::class, 'partner_id');
    }

    public function totalBilled(): float
    {
        return (float) $this->bills()->sum('amount');
    }

    public function totalPaid(): float
    {
        return (float) $this->bills()->sum('paid_amount');
    }

    public function totalDue(): float
    {
        return (float) $this->bills()->whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->sum('due_amount');
    }
}
