<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IcalFeed extends Model
{
    protected $fillable = [
        'property_id',
        'room_id',
        'channel',
        'label',
        'import_url',
        'is_active',
        'last_synced_at',
        'last_status',
        'last_message',
        'events_imported',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(RoomBlock::class, 'ical_feed_id');
    }
}
