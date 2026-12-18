<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BandwidthCustomer extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'customer_code',
        'company_name',
        'contact_person',
        'phone',
        'email',
        'address',
        'allocated_bandwidth_mbps',
        'rate_per_mbps',
        'status',
        'notes',
    ];

    protected $casts = [
        'allocated_bandwidth_mbps' => 'integer',
        'rate_per_mbps' => 'decimal:2',
    ];

    public static function generateCustomerCode(): string
    {
        $lastCust = self::orderByDesc('id')->first();
        $nextNum = $lastCust ? ($lastCust->id + 1001) : 1001;

        return 'BWC-'.str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(BandwidthSaleInvoice::class);
    }
}
