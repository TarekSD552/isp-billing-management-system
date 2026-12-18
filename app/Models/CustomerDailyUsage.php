<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerDailyUsage extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'router_id',
        'usage_date',
        'download_bytes',
        'upload_bytes',
        'total_bytes',
    ];

    protected $casts = [
        'usage_date' => 'string',
        'download_bytes' => 'integer',
        'upload_bytes' => 'integer',
        'total_bytes' => 'integer',
    ];

    public function setUsageDateAttribute($value): void
    {
        $this->attributes['usage_date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : (is_string($value) ? substr($value, 0, 10) : $value);
    }

    public function getUsageDateAttribute($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return is_string($value) ? substr($value, 0, 10) : (string) $value;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
