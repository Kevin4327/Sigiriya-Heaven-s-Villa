<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $fillable = [
        'property_id',
        'type',
        'severity',
        'title',
        'message',
        'link_url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public static function notifyProperty(int $propertyId, string $type, string $title, ?string $message = null, ?string $linkUrl = null, string $severity = 'info'): self
    {
        return static::create([
            'property_id' => $propertyId,
            'type' => $type,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'link_url' => $linkUrl,
        ]);
    }
}
