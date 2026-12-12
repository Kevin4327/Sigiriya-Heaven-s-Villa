<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'reference',
        'property_id',
        'suite_type_id',
        'room_id',
        'guest_id',
        'check_in',
        'check_out',
        'nights',
        'adults',
        'children',
        'status',
        'source',
        'external_reference',
        'nightly_rate',
        'extras_total',
        'commission_amount',
        'expected_payout',
        'is_manual_external',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'payment_status',
        'special_requests',
        'internal_notes',
        'confirmed_at',
        'checked_in_at',
        'checked_out_at',
        'cancelled_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'nightly_rate' => 'decimal:2',
            'extras_total' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'expected_payout' => 'decimal:2',
            'is_manual_external' => 'boolean',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BookingLog::class)->latest('created_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('payment_date')->latest('id');
    }

    public function recalculatePayments(): void
    {
        $received = (float) $this->payments()
            ->whereIn('type', ['deposit', 'partial', 'full'])
            ->sum('amount');
        $refunded = (float) $this->payments()
            ->where('type', 'refund')
            ->sum('amount');
        $netPaid = max(0, $received - $refunded);

        $status = 'unpaid';
        if ($refunded > 0 && $netPaid <= 0) {
            $status = 'refunded';
        } elseif ($netPaid >= (float) $this->total_amount && (float) $this->total_amount > 0) {
            $status = 'paid';
        } elseif ($netPaid > 0) {
            $status = 'deposit';
        }

        $this->update([
            'paid_amount' => $netPaid,
            'payment_status' => $status,
        ]);
    }

    public function balanceDue(): float
    {
        return max(0, (float) $this->total_amount - (float) $this->paid_amount);
    }

    public static function generateReference(): string
    {
        $year = now()->format('Y');
        $lastId = (int) (static::max('id') ?? 0) + 1;
        return sprintf('NXB-%s-%04d', $year, $lastId);
    }

    public function logAction(string $action, ?string $details = null, ?int $userId = null): void
    {
        $this->logs()->create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'details' => $details,
        ]);
    }
}
