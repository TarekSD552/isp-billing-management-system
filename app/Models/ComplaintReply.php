<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintReply extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'complaint_id',
        'user_id',
        'message',
        'is_internal',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
