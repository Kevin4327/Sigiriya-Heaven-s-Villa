<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'type',
        'email',
        'phone',
        'whatsapp',
        'address',
        'timezone',
        'currency',
        'usd_to_lkr_rate',
        'check_in_time',
        'check_out_time',
        'tax_percent',
        'cancellation_policy',
        'pending_hold_hours',
        'api_key',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tax_percent' => 'decimal:2',
            'usd_to_lkr_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function suiteTypes(): HasMany
    {
        return $this->hasMany(SuiteType::class)->orderBy('sort_order');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('room_number');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function roomBlocks(): HasMany
    {
        return $this->hasMany(RoomBlock::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function formatMoney(float|int|string $amount): string
    {
        return $this->currency . ' ' . number_format((float) $amount, 0);
    }
}
