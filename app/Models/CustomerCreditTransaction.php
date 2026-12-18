<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCreditTransaction extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'transaction_number',
        'customer_id',
        'payment_id',
        'bill_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'reference',
        'notes',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function ($txn) {
            if (empty($txn->transaction_number)) {
                $txn->transaction_number = self::generateTransactionNumber();
            }
        });
    }

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public static function generateTransactionNumber(): string
    {
        $period = date('Ym');
        $lastTxn = self::where('transaction_number', 'like', "CRD-{$period}-%")
            ->orderByDesc('id')
            ->first();

        $nextNum = 1;
        if ($lastTxn && preg_match('/-(\d+)$/', $lastTxn->transaction_number, $matches)) {
            $nextNum = (int) $matches[1] + 1;
        }

        return sprintf('CRD-%s-%04d', $period, $nextNum);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCredit(): bool
    {
        return $this->type === 'credit';
    }

    public function isDebit(): bool
    {
        return $this->type === 'debit';
    }
}
