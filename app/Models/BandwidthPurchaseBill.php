<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BandwidthPurchaseBill extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'bill_number',
        'bandwidth_provider_id',
        'bandwidth_purchase_service_id',
        'billing_month',
        'bill_date',
        'due_date',
        'amount',
        'paid_amount',
        'due_amount',
        'status',
        'payment_method',
        'payment_date',
        'reference_no',
        'financial_transaction_id',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'bill_date' => 'date',
        'due_date' => 'date',
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
    ];

    public static function generateBillNumber(): string
    {
        $prefix = 'BPB-'.date('Ym').'-';
        $lastBill = self::where('bill_number', 'like', "{$prefix}%")->orderByDesc('id')->first();
        $nextSeq = 1;
        if ($lastBill && preg_match('/-(\d+)$/', $lastBill->bill_number, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(BandwidthProvider::class, 'bandwidth_provider_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(BandwidthPurchaseService::class, 'bandwidth_purchase_service_id');
    }

    public function financialTransaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
