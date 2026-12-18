<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'recipient_phone',
        'masked_phone',
        'event_type',
        'message',
        'status',
        'provider',
        'response_code',
        'response_body',
        'error_message',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Mask a phone number for privacy display (e.g. 01712345678 -> 017****5678).
     */
    public static function mask(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 6) {
            return $phone;
        }

        $prefixLen = 3;
        $suffixLen = 4;
        $maskLen = max(2, $len - $prefixLen - $suffixLen);

        return substr($phone, 0, $prefixLen).str_repeat('*', $maskLen).substr($phone, -$suffixLen);
    }

    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
