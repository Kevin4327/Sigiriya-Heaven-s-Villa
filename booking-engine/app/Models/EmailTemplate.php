<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailTemplate extends Model
{
    protected $fillable = [
        'property_id',
        'name',
        'subject',
        'body',
        'is_active',
    ];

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

    public function renderForBooking(Booking $booking): array
    {
        $booking->loadMissing(['property', 'guest', 'suiteType', 'room']);

        $vars = [
            '{guest_name}' => $booking->guest->full_name,
            '{reference}' => $booking->reference,
            '{property_name}' => $booking->property->name,
            '{suite_name}' => $booking->suiteType->name,
            '{unit_number}' => $booking->room?->room_number ?? 'Assigned on arrival',
            '{check_in}' => $booking->check_in->format('D, M j, Y'),
            '{check_out}' => $booking->check_out->format('D, M j, Y'),
            '{nights}' => (string) $booking->nights,
            '{total_amount}' => $booking->property->formatMoney($booking->total_amount),
            '{balance_due}' => $booking->property->formatMoney($booking->balanceDue()),
        ];

        return [
            'subject' => strtr($this->subject, $vars),
            'body' => strtr($this->body, $vars),
        ];
    }
}
