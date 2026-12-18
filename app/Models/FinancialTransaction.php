<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialTransaction extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'transaction_number',
        'category_id',
        'type',
        'customer_id',
        'payment_id',
        'amount',
        'transaction_date',
        'payment_method',
        'reference',
        'description',
        'receipt_path',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    public static function generateTransactionNumber(string $type = 'income'): string
    {
        $prefix = ($type === 'income') ? 'INC-' : 'EXP-';
        $period = date('Ym');
        $lastTxn = self::where('transaction_number', 'like', "{$prefix}{$period}%")
            ->orderByDesc('id')
            ->first();

        $nextNum = 1;
        if ($lastTxn && preg_match('/-(\d+)$/', $lastTxn->transaction_number, $matches)) {
            $nextNum = (int) $matches[1] + 1;
        }

        return sprintf('%s%s-%04d', $prefix, $period, $nextNum);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class, 'category_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getVendorAttribute(): ?string
    {
        if ($this->description && preg_match('/(?:Payee|Vendor):\s*([^|;\n]+)/i', $this->description, $m)) {
            return trim($m[1]);
        }

        return $this->attributes['vendor'] ?? null;
    }

    public function scopeIncome($query)
    {
        return $query->where($this->qualifyColumn('type'), 'income');
    }

    public function scopeExpense($query)
    {
        return $query->where($this->qualifyColumn('type'), 'expense');
    }
}
