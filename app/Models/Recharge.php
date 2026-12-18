<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recharge extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'recharge_number',
        'customer_id',
        'package_id',
        'bill_id',
        'payment_id',
        'duration_days',
        'package_price',
        'daily_rate',
        'calculated_charge',
        'actual_charge',
        'amount_received',
        'credit_used',
        'previous_due',
        'remaining_due',
        'previous_expiry',
        'new_expiry',
        'payment_method',
        'payment_status',
        'transaction_id',
        'sender_number',
        'sms_requested',
        'sms_status',
        'sms_log_id',
        'network_sync_status',
        'is_overridden',
        'override_reason',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'duration_days' => 'integer',
        'package_price' => 'decimal:2',
        'daily_rate' => 'decimal:2',
        'calculated_charge' => 'decimal:2',
        'actual_charge' => 'decimal:2',
        'amount_received' => 'decimal:2',
        'credit_used' => 'decimal:2',
        'previous_due' => 'decimal:2',
        'remaining_due' => 'decimal:2',
        'previous_expiry' => 'date',
        'new_expiry' => 'date',
        'payment_status' => 'string',
        'sms_requested' => 'boolean',
        'is_overridden' => 'boolean',
    ];

    public function getPaymentStatusAttribute(?string $value): string
    {
        if (! empty($value)) {
            return $value;
        }

        if ($this->amount_received <= 0 && $this->credit_used <= 0) {
            return 'due';
        }

        if (($this->amount_received + $this->credit_used) >= $this->actual_charge) {
            return 'paid';
        }

        return 'partial';
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->payment_status === 'paid' || (float) $this->remaining_due <= 0.00;
    }

    protected static function booted(): void
    {
        static::creating(function ($recharge) {
            if (empty($recharge->recharge_number)) {
                $recharge->recharge_number = self::generateRechargeNumber();
            }
        });
    }

    public static function generateRechargeNumber(): string
    {
        $period = date('Ym');
        $lastRecharge = self::where('recharge_number', 'like', "RCH-{$period}-%")
            ->orderByDesc('id')
            ->first();

        $nextNum = 1;
        if ($lastRecharge && preg_match('/-(\d+)$/', $lastRecharge->recharge_number, $matches)) {
            $nextNum = (int) $matches[1] + 1;
        }

        return sprintf('RCH-%s-%04d', $period, $nextNum);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function smsLog(): BelongsTo
    {
        return $this->belongsTo(SmsLog::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
