<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManagerBalance extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'current_balance',
        'total_allocated',
        'total_collected',
    ];

    protected function casts(): array
    {
        return [
            'current_balance' => 'decimal:2',
            'total_allocated' => 'decimal:2',
            'total_collected' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(ManagerBalanceTransaction::class, 'manager_id', 'user_id');
    }
}
