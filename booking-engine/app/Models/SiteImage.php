<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteImage extends Model
{
    protected $fillable = [
        'property_id',
        'page_key',
        'slot_key',
        'label',
        'image_url',
        'alt_text',
        'sort_order',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function resolvedUrl(): string
    {
        if (str_starts_with($this->image_url, 'http://') || str_starts_with($this->image_url, 'https://')) {
            return $this->image_url;
        }
        if (str_starts_with($this->image_url, 'uploads/')) {
            return asset($this->image_url);
        }
        return 'https://sigiriheavenvilla.com/' . ltrim($this->image_url, '/');
    }
}
