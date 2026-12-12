<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'property_id',
        'suite_type_id',
        'room_number',
        'name',
        'floor_or_zone',
        'housekeeping_status',
        'notes',
        'is_active',
        'ical_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (Room $room) {
            if (! $room->ical_token) {
                $room->ical_token = \Illuminate\Support\Str::random(32);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function suiteType(): BelongsTo
    {
        return $this->belongsTo(SuiteType::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(RoomBlock::class);
    }

    public function icalFeeds(): HasMany
    {
        return $this->hasMany(IcalFeed::class);
    }

    public function isAvailableFor(string $checkIn, string $checkOut, ?int $ignoreBookingId = null): bool
    {
        if (! $this->is_active || $this->housekeeping_status === 'maintenance') {
            return false;
        }

        $hasBlock = $this->blocks()
            ->where('is_active', true)
            ->whereDate('start_date', '<', $checkOut)
            ->whereDate('end_date', '>', $checkIn)
            ->exists();

        if ($hasBlock) {
            return false;
        }

        return ! $this->bookings()
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->whereDate('check_in', '<', $checkOut)
            ->whereDate('check_out', '>', $checkIn)
            ->exists();
    }
}
