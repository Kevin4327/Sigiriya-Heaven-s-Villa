<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class SuiteType extends Model
{
    protected $fillable = [
        'property_id',
        'name',
        'slug',
        'category',
        'description',
        'image_path',
        'base_rate',
        'original_rate',
        'base_rate_lkr',
        'original_rate_lkr',
        'discount_label',
        'max_adults',
        'max_children',
        'bed_config',
        'size_sqm',
        'amenities',
        'accent_color',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_rate' => 'decimal:2',
            'original_rate' => 'decimal:2',
            'base_rate_lkr' => 'decimal:2',
            'original_rate_lkr' => 'decimal:2',
            'amenities' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function effectiveLkrRate(?Property $property = null): float
    {
        if ($this->base_rate_lkr !== null && (float) $this->base_rate_lkr > 0) {
            return round((float) $this->base_rate_lkr, 0);
        }
        $fx = (float) (($property ?? $this->property)?->usd_to_lkr_rate ?? 300);
        return round((float) $this->base_rate * $fx, 0);
    }

    public function effectiveOriginalLkrRate(?Property $property = null): ?float
    {
        if ($this->original_rate_lkr !== null && (float) $this->original_rate_lkr > 0) {
            return round((float) $this->original_rate_lkr, 0);
        }
        if ($this->original_rate !== null && (float) $this->original_rate > 0) {
            $fx = (float) (($property ?? $this->property)?->usd_to_lkr_rate ?? 300);
            return round((float) $this->original_rate * $fx, 0);
        }
        return null;
    }

    public function discountPercent(): ?int
    {
        if ($this->original_rate !== null && (float) $this->original_rate > (float) $this->base_rate && (float) $this->base_rate > 0) {
            return (int) round((1 - ((float) $this->base_rate / (float) $this->original_rate)) * 100);
        }
        return null;
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('room_number');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return asset($this->image_path);
    }

    /**
     * Return physical rooms of this suite type available for [checkIn, checkOut).
     */
    public function availableRooms(string $checkIn, string $checkOut, ?int $ignoreBookingId = null): Collection
    {
        $occupiedRoomIds = Booking::query()
            ->where('suite_type_id', $this->id)
            ->whereNotNull('room_id')
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->whereDate('check_in', '<', $checkOut)
            ->whereDate('check_out', '>', $checkIn)
            ->pluck('room_id');

        $blockedRoomIds = RoomBlock::query()
            ->where('is_active', true)
            ->whereDate('start_date', '<', $checkOut)
            ->whereDate('end_date', '>', $checkIn)
            ->pluck('room_id');

        return $this->rooms()
            ->where('is_active', true)
            ->where('housekeeping_status', '!=', 'maintenance')
            ->whereNotIn('id', $occupiedRoomIds)
            ->whereNotIn('id', $blockedRoomIds)
            ->get();
    }

    /**
     * Count remaining bookable units including unallocated confirmed/pending bookings and maintenance blocks.
     */
    public function availableUnitsCount(string $checkIn, string $checkOut, ?int $ignoreBookingId = null): int
    {
        $blockedRoomIds = RoomBlock::query()
            ->where('is_active', true)
            ->whereDate('start_date', '<', $checkOut)
            ->whereDate('end_date', '>', $checkIn)
            ->pluck('room_id');

        $totalActiveRooms = $this->rooms()
            ->where('is_active', true)
            ->where('housekeeping_status', '!=', 'maintenance')
            ->whereNotIn('id', $blockedRoomIds)
            ->count();

        $overlappingBookings = Booking::query()
            ->where('suite_type_id', $this->id)
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->whereDate('check_in', '<', $checkOut)
            ->whereDate('check_out', '>', $checkIn)
            ->count();

        return max(0, $totalActiveRooms - $overlappingBookings);
    }
}
