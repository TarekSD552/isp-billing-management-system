<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundTransfer extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'transfer_number',
        'from_account',
        'to_account',
        'amount',
        'transfer_date',
        'reference_no',
        'notes',
        'attachment_path',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transfer_date' => 'date',
    ];

    public static function generateTransferNumber(): string
    {
        $period = date('Ym');
        $lastTrf = self::where('transfer_number', 'like', "TRF-{$period}-%")
            ->orderByDesc('id')
            ->first();

        $nextNum = 1;
        if ($lastTrf && preg_match('/-(\d+)$/', $lastTrf->transfer_number, $matches)) {
            $nextNum = (int) $matches[1] + 1;
        }

        return sprintf('TRF-%s-%04d', $period, $nextNum);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function supportedAccounts(): array
    {
        return [
            'cash' => 'Cash in Hand',
            'bank' => 'Bank Account',
            'bkash' => 'bKash Merchant/Wallet',
            'nagad' => 'Nagad Wallet',
            'rocket' => 'Rocket Wallet',
        ];
    }
}
