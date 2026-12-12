<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\SuiteType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const EXTERNAL_SOURCES = ['booking_com', 'airbnb', 'agoda', 'travel_agent'];

    public function createBooking(Property $property, array $data, ?int $userId = null): Booking
    {
        return DB::transaction(function () use ($property, $data, $userId) {
            $suite = SuiteType::where('property_id', $property->id)
                ->where('is_active', true)
                ->findOrFail($data['suite_type_id']);

            $checkIn = Carbon::parse($data['check_in'])->toDateString();
            $checkOut = Carbon::parse($data['check_out'])->toDateString();

            if ($checkOut <= $checkIn) {
                throw ValidationException::withMessages(['check_out' => 'Check-out date must be after check-in date.']);
            }

            $adults = (int) $data['adults'];
            $children = (int) ($data['children'] ?? 0);
            if ($adults > $suite->max_adults || ($adults + $children) > ($suite->max_adults + $suite->max_children)) {
                throw ValidationException::withMessages([
                    'adults' => "Guest count exceeds {$suite->name} capacity (max {$suite->max_adults} adults, {$suite->max_children} children).",
                ]);
            }

            $room = null;
            if (! empty($data['room_id'])) {
                $room = Room::where('property_id', $property->id)->lockForUpdate()->findOrFail($data['room_id']);
                if (! $room->isAvailableFor($checkIn, $checkOut)) {
                    throw ValidationException::withMessages([
                        'room_id' => "Unit {$room->room_number} is unavailable or blocked for {$checkIn} to {$checkOut}.",
                    ]);
                }
                $suite = $room->suiteType;
            } else {
                // Lock suite rooms to prevent concurrent overselling of unallocated inventory
                $suite->rooms()->lockForUpdate()->get();
                if ($suite->availableUnitsCount($checkIn, $checkOut) < 1) {
                    throw ValidationException::withMessages([
                        'suite_type_id' => "No available units left in {$suite->name} for {$checkIn} to {$checkOut}.",
                    ]);
                }
            }

            if (! empty($data['guest_id'])) {
                $guest = Guest::findOrFail($data['guest_id']);
            } else {
                $guest = Guest::create([
                    'full_name' => $data['guest_name'],
                    'email' => $data['guest_email'] ?? null,
                    'phone' => $data['guest_phone'] ?? null,
                    'whatsapp' => $data['guest_phone'] ?? null,
                    'country' => $data['guest_country'] ?? null,
                    'notes' => $data['guest_notes'] ?? null,
                ]);
            }

            $nights = max(1, Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)));
            $rate = isset($data['nightly_rate']) && $data['nightly_rate'] !== '' && $data['nightly_rate'] !== null
                ? (float) $data['nightly_rate']
                : (float) $suite->base_rate;
            $discount = (float) ($data['discount_amount'] ?? 0);
            $extras = (float) ($data['extras_total'] ?? 0);
            $subtotal = max(0, ($rate * $nights) + $extras - $discount);
            $tax = round($subtotal * ((float) $property->tax_percent / 100), 2);
            $total = $subtotal + $tax;

            $source = $data['source'] ?? 'direct';
            $isManualExternal = in_array($source, self::EXTERNAL_SOURCES, true);
            $commission = (float) ($data['commission_amount'] ?? 0);
            $expectedPayout = $isManualExternal
                ? (isset($data['expected_payout']) && $data['expected_payout'] !== '' ? (float) $data['expected_payout'] : max(0, $total - $commission))
                : null;

            $status = $data['status'] ?? 'confirmed';

            $booking = Booking::create([
                'reference' => Booking::generateReference(),
                'property_id' => $property->id,
                'suite_type_id' => $suite->id,
                'room_id' => $room?->id,
                'guest_id' => $guest->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'adults' => $adults,
                'children' => $children,
                'status' => $status,
                'source' => $source,
                'external_reference' => $data['external_reference'] ?? null,
                'nightly_rate' => $rate,
                'extras_total' => $extras,
                'commission_amount' => $commission,
                'expected_payout' => $expectedPayout,
                'is_manual_external' => $isManualExternal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'paid_amount' => 0,
                'payment_status' => 'unpaid',
                'special_requests' => $data['special_requests'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'confirmed_at' => in_array($status, ['confirmed', 'checked_in'], true) ? now() : null,
                'checked_in_at' => $status === 'checked_in' ? now() : null,
                'created_by' => $userId,
            ]);

            $booking->logAction('created', "Created via {$source} ({$status})" . ($booking->external_reference ? " · Ext Ref: {$booking->external_reference}" : ''), $userId);

            AppNotification::notifyProperty(
                $property->id,
                'booking_new',
                "New booking {$booking->reference} ({$guest->full_name})",
                "{$suite->name} · {$checkIn} to {$checkOut} via {$source}",
                route('bookings.show', $booking),
                $status === 'pending' ? 'warning' : 'info'
            );

            $initialPaid = (float) ($data['paid_amount'] ?? 0);
            if ($initialPaid > 0) {
                $this->recordPayment($booking, [
                    'amount' => $initialPaid,
                    'method' => $isManualExternal ? 'ota_virtual_card' : ($data['payment_method'] ?? 'cash'),
                    'type' => $initialPaid >= $total ? 'full' : 'deposit',
                    'is_ota_collected' => $isManualExternal,
                    'notes' => 'Initial payment at booking creation',
                ], $userId);
            }

            return $booking->fresh();
        });
    }

    public function updateBooking(Booking $booking, array $data, ?int $userId = null): Booking
    {
        return DB::transaction(function () use ($booking, $data, $userId) {
            $property = $booking->property;
            $checkIn = Carbon::parse($data['check_in'])->toDateString();
            $checkOut = Carbon::parse($data['check_out'])->toDateString();

            if ($checkOut <= $checkIn) {
                throw ValidationException::withMessages(['check_out' => 'Check-out date must be after check-in date.']);
            }

            $suite = SuiteType::where('property_id', $property->id)->findOrFail($data['suite_type_id']);
            $roomId = ! empty($data['room_id']) ? (int) $data['room_id'] : null;

            if ($roomId) {
                $room = Room::where('property_id', $property->id)->lockForUpdate()->findOrFail($roomId);
                if (! $room->isAvailableFor($checkIn, $checkOut, $booking->id)) {
                    throw ValidationException::withMessages([
                        'room_id' => "Unit {$room->room_number} is unavailable or blocked for {$checkIn} to {$checkOut}.",
                    ]);
                }
                $suite = $room->suiteType;
            } else {
                $suite->rooms()->lockForUpdate()->get();
                if ($suite->availableUnitsCount($checkIn, $checkOut, $booking->id) < 1) {
                    throw ValidationException::withMessages([
                        'suite_type_id' => "No available units left in {$suite->name} for {$checkIn} to {$checkOut}.",
                    ]);
                }
            }

            $nights = max(1, Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)));
            $rate = (float) ($data['nightly_rate'] ?? $suite->base_rate);
            $discount = (float) ($data['discount_amount'] ?? 0);
            $extras = (float) ($data['extras_total'] ?? 0);
            $subtotal = max(0, ($rate * $nights) + $extras - $discount);
            $tax = round($subtotal * ((float) $property->tax_percent / 100), 2);
            $total = $subtotal + $tax;

            $changes = [];
            if ($booking->check_in->toDateString() !== $checkIn || $booking->check_out->toDateString() !== $checkOut) {
                $changes[] = "Dates: {$booking->check_in->toDateString()}..{$booking->check_out->toDateString()} -> {$checkIn}..{$checkOut}";
            }
            if ((int) $booking->room_id !== (int) $roomId) {
                $changes[] = "Room ID: " . ($booking->room_id ?? 'unassigned') . " -> " . ($roomId ?? 'unassigned');
            }
            if ((float) $booking->total_amount !== (float) $total) {
                $changes[] = "Total: {$booking->total_amount} -> {$total}";
            }

            $booking->update([
                'suite_type_id' => $suite->id,
                'room_id' => $roomId,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'adults' => (int) $data['adults'],
                'children' => (int) ($data['children'] ?? 0),
                'nightly_rate' => $rate,
                'extras_total' => $extras,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'special_requests' => $data['special_requests'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'external_reference' => $data['external_reference'] ?? $booking->external_reference,
            ]);

            $booking->recalculatePayments();
            $booking->logAction('modified', empty($changes) ? 'Reservation details updated' : implode(' | ', $changes), $userId);

            return $booking->fresh();
        });
    }

    public function transitionStatus(Booking $booking, string $newStatus, ?int $roomId = null, ?int $userId = null): Booking
    {
        return DB::transaction(function () use ($booking, $newStatus, $roomId, $userId) {
            $oldStatus = $booking->status;

            if (in_array($oldStatus, ['cancelled', 'no_show'], true) && $newStatus === 'checked_in') {
                throw ValidationException::withMessages([
                    'status' => 'Cancelled or no-show reservations must be restored to Confirmed before checking in.',
                ]);
            }

            if ($roomId) {
                $room = Room::where('property_id', $booking->property_id)->lockForUpdate()->findOrFail($roomId);
                if (! $room->isAvailableFor($booking->check_in->toDateString(), $booking->check_out->toDateString(), $booking->id)) {
                    throw ValidationException::withMessages(['room_id' => "Unit {$room->room_number} is not available."]);
                }
                $booking->room_id = $room->id;
            }

            if ($newStatus === 'checked_in' && ! $booking->room_id) {
                $autoRoom = $booking->suiteType->availableRooms(
                    $booking->check_in->toDateString(),
                    $booking->check_out->toDateString(),
                    $booking->id
                )->first();

                if (! $autoRoom) {
                    throw ValidationException::withMessages(['status' => 'Please allocate a clean, available unit before checking in.']);
                }
                $booking->room_id = $autoRoom->id;
            }

            $booking->status = $newStatus;
            if ($newStatus === 'confirmed' && ! $booking->confirmed_at) {
                $booking->confirmed_at = now();
            } elseif ($newStatus === 'checked_in') {
                $booking->confirmed_at ??= now();
                $booking->checked_in_at = now();
            } elseif ($newStatus === 'checked_out') {
                $booking->checked_out_at = now();
                if ($booking->room) {
                    $booking->room->update(['housekeeping_status' => 'dirty']);
                }
            } elseif ($newStatus === 'cancelled') {
                $booking->cancelled_at = now();
                AppNotification::notifyProperty(
                    $booking->property_id,
                    'booking_cancelled',
                    "Booking {$booking->reference} cancelled",
                    "{$booking->guest->full_name} · {$booking->suiteType->name}",
                    route('bookings.show', $booking),
                    'danger'
                );
            }

            $booking->save();
            $booking->logAction('status_changed', "Status changed from {$oldStatus} to {$newStatus}", $userId);

            return $booking->fresh();
        });
    }

    public function recordPayment(Booking $booking, array $data, ?int $userId = null): Payment
    {
        return DB::transaction(function () use ($booking, $data, $userId) {
            $type = $data['type'] ?? 'partial';
            $amount = (float) $data['amount'];

            if ($type === 'additional_charge') {
                $booking->extras_total = (float) $booking->extras_total + $amount;
                $subtotal = max(0, ((float) $booking->nightly_rate * $booking->nights) + (float) $booking->extras_total - (float) $booking->discount_amount);
                $booking->tax_amount = round($subtotal * ((float) $booking->property->tax_percent / 100), 2);
                $booking->total_amount = $subtotal + (float) $booking->tax_amount;
                $booking->save();
            }

            $payment = Payment::create([
                'property_id' => $booking->property_id,
                'booking_id' => $booking->id,
                'user_id' => $userId,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'currency' => $booking->property->currency,
                'method' => $data['method'] ?? 'cash',
                'type' => $type,
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'is_ota_collected' => (bool) ($data['is_ota_collected'] ?? false),
                'notes' => $data['notes'] ?? null,
            ]);

            $booking->recalculatePayments();
            $booking->logAction(
                $type === 'refund' ? 'refund_recorded' : 'payment_added',
                "{$type}: {$booking->property->currency} " . number_format($amount, 0) . " via {$payment->method}" . ($payment->notes ? " ({$payment->notes})" : ''),
                $userId
            );

            return $payment;
        });
    }
}
