<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'bill_number',
        'customer_id',
        'package_id',
        'billing_month',
        'billing_date',
        'due_date',
        'expiry_date',
        'previous_due',
        'current_bill',
        'discount',
        'payable_amount',
        'paid_amount',
        'due_amount',
        'status',
        'notes',
        'generated_by',
    ];

    protected static function booted(): void
    {
        static::creating(function ($bill) {
            if (empty($bill->bill_number)) {
                $month = $bill->billing_month ?: date('Y-m');
                $bill->bill_number = self::generateBillNumber($month);
            }
            if (empty($bill->billing_date)) {
                $bill->billing_date = now()->toDateString();
            }
            if (empty($bill->due_date)) {
                $bill->due_date = now()->addDays(7)->toDateString();
            }
        });
    }

    protected $casts = [
        'billing_date' => 'date',
        'due_date' => 'date',
        'expiry_date' => 'date',
        'previous_due' => 'decimal:2',
        'current_bill' => 'decimal:2',
        'discount' => 'decimal:2',
        'payable_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
    ];

    public static function generateBillNumber(string $billingMonth): string
    {
        $cleanMonth = str_replace('-', '', $billingMonth);
        $lastBill = self::where('bill_number', 'like', "BILL-{$cleanMonth}-%")
            ->orderByDesc('id')
            ->first();

        $nextNum = 1;
        if ($lastBill && preg_match('/-(\d+)$/', $lastBill->bill_number, $matches)) {
            $nextNum = (int) $matches[1] + 1;
        }

        return sprintf('BILL-%s-%04d', $cleanMonth, $nextNum);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', ['unpaid', 'partial', 'overdue']);
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue');
    }
}
