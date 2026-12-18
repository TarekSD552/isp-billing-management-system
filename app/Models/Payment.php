<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'payment_number',
        'customer_id',
        'bill_id',
        'amount',
        'payment_method',
        'method',
        'transaction_id',
        'sender_number',
        'screenshot_path',
        'payment_date',
        'billing_month',
        'notes',
        'rejection_reason',
        'status',
        'verified_by',
        'verified_at',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function ($payment) {
            if (empty($payment->payment_number)) {
                $payment->payment_number = self::generatePaymentNumber();
            }
        });
    }

    public function getMethodAttribute(): ?string
    {
        return $this->payment_method;
    }

    public function setMethodAttribute(?string $value): void
    {
        $this->attributes['payment_method'] = $value;
    }

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'verified_at' => 'datetime',
    ];

    public static function generatePaymentNumber(): string
    {
        $period = date('Ym');
        $lastPayment = self::where('payment_number', 'like', "PAY-{$period}%")
            ->orderByDesc('id')
            ->first();

        $nextNum = 1;
        if ($lastPayment && preg_match('/-(\d+)$/', $lastPayment->payment_number, $matches)) {
            $nextNum = (int) $matches[1] + 1;
        }

        return sprintf('PAY-%s-%04d', $period, $nextNum);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function financialTransaction(): HasOne
    {
        return $this->hasOne(FinancialTransaction::class);
    }

    public function recharge(): HasOne
    {
        return $this->hasOne(Recharge::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope to subscriber money collections (approved external payments excluding internal credit usage).
     */
    public function scopeCollections($query)
    {
        return $query->where('status', 'approved')->where('payment_method', '!=', 'account_credit');
    }
}
