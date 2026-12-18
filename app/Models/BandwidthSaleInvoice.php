<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BandwidthSaleInvoice extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'invoice_number',
        'bandwidth_customer_id',
        'billing_period_start',
        'billing_period_end',
        'invoice_date',
        'due_date',
        'service_details',
        'capacity_mbps',
        'rate_per_mbps',
        'subtotal',
        'vat_tax',
        'discount',
        'total_amount',
        'paid_amount',
        'due_amount',
        'status',
        'payment_method',
        'payment_date',
        'financial_transaction_id',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'billing_period_start' => 'date',
        'billing_period_end' => 'date',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'payment_date' => 'date',
        'capacity_mbps' => 'integer',
        'rate_per_mbps' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'vat_tax' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
    ];

    public static function generateInvoiceNumber(): string
    {
        $prefix = 'BWS-'.date('Ym').'-';
        $lastInv = self::where('invoice_number', 'like', "{$prefix}%")->orderByDesc('id')->first();
        $nextSeq = 1;
        if ($lastInv && preg_match('/-(\d+)$/', $lastInv->invoice_number, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(BandwidthCustomer::class, 'bandwidth_customer_id');
    }

    public function financialTransaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class);
    }

    public function getBillingPeriodAttribute(): string
    {
        if ($this->billing_period_start && $this->billing_period_end) {
            return $this->billing_period_start->format('d M, Y').' - '.$this->billing_period_end->format('d M, Y');
        }

        if ($this->billing_period_start) {
            return $this->billing_period_start->format('M Y');
        }

        return '—';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
