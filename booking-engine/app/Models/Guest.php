<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'whatsapp',
        'country',
        'id_type',
        'id_number',
        'city',
        'address',
        'date_of_birth',
        'company_name',
        'emergency_contact_name',
        'emergency_contact_phone',
        'preferences',
        'is_vip',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_vip' => 'boolean',
            'date_of_birth' => 'date',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->latest('check_in');
    }

    public function whatsappNumber(): ?string
    {
        $raw = $this->whatsapp ?: $this->phone;
        if (! $raw) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $raw);
        return strlen($digits) >= 7 ? $digits : null;
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $digits = $this->whatsappNumber();
        if (! $digits) {
            return null;
        }

        $url = 'https://wa.me/' . $digits;
        if ($message) {
            $url .= '?text=' . rawurlencode($message);
        }

        return $url;
    }
}
