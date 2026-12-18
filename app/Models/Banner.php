<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'title',
        'image_path',
        'link_url',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Scope a query to only include active promotional banners sorted correctly.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderByDesc('id');
    }

    /**
     * Get the browser-accessible public URL for the banner image.
     */
    public function getImageUrlAttribute(): string
    {
        if (empty($this->image_path)) {
            return '';
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $this->image_path), '/');

        return asset('storage/'.$cleanPath);
    }

    /**
     * Determine if the physical image file exists in public storage.
     */
    public function imageExists(): bool
    {
        if (empty($this->image_path)) {
            return false;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return true;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $this->image_path), '/');

        return Storage::disk('public')->exists($cleanPath);
    }

    /**
     * Determine if this banner has a valid clickable link.
     */
    public function hasLink(): bool
    {
        return ! empty($this->link_url) && filter_var($this->link_url, FILTER_VALIDATE_URL) !== false;
    }
}
