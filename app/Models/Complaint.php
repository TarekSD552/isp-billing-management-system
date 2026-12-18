<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'ticket_number',
        'customer_id',
        'category_id',
        'technician_id',
        'assigned_by',
        'subject',
        'description',
        'priority',
        'status',
        'internal_notes',
        'resolution_notes',
        'resolved_at',
        'closed_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public static function generateTicketNumber(): string
    {
        $maxId = (int) (self::withoutGlobalScopes()->max('id') ?? 0);
        $next = $maxId + 1001;

        while (self::withoutGlobalScopes()->where('ticket_number', 'TKT-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT))->exists()) {
            $next++;
        }

        return 'TKT-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'category_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ComplaintReply::class)->oldest();
    }
}
