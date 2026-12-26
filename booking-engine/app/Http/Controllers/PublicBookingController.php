<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\Property;
use App\Models\SuiteType;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        $property = Property::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $checkIn = $request->input('check_in', now()->addDay()->toDateString());
        $checkOut = $request->input('check_out', now()->addDays(3)->toDateString());
        $adults = max(1, (int) $request->input('adults', 2));

        if (Carbon::parse($checkOut)->lte(Carbon::parse($checkIn))) {
            $checkOut = Carbon::parse($checkIn)->addDay()->toDateString();
        }

        $nights = max(1, Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)));

        $suites = SuiteType::where('property_id', $property->id)
            ->where('is_active', true)
            ->where('max_adults', '>=', $adults)
            ->orderBy('sort_order')
            ->get()
            ->map(function (SuiteType $suite) use ($checkIn, $checkOut) {
                $suite->available_count = $suite->availableUnitsCount($checkIn, $checkOut);
                return $suite;
            });

        return view('public.book', compact('property', 'suites', 'checkIn', 'checkOut', 'adults', 'nights'));
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $property = Property::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $data = $request->validate([
            'suite_type_id' => ['required', 'exists:suite_types,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:10'],
            'children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'id_type' => ['nullable', 'in:passport,national_id,driving_license,other'],
            'id_number' => ['nullable', 'string', 'max:100'],
            'preferences' => ['nullable', 'string', 'max:255'],
            'include_breakfast' => ['nullable', 'boolean'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ]);

        $suite = SuiteType::where('property_id', $property->id)->findOrFail($data['suite_type_id']);
        $available = $suite->availableUnitsCount($data['check_in'], $data['check_out']);

        if ($available < 1) {
            return back()->withInput()->withErrors(['suite_type_id' => 'Sorry, that suite/cabana is fully booked for those dates.']);
        }

        $guest = Guest::updateOrCreate(
            ['email' => $data['email']],
            [
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'whatsapp' => $data['whatsapp'] ?: $data['phone'],
                'country' => $data['country'] ?? null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'id_type' => $data['id_type'] ?? null,
                'id_number' => $data['id_number'] ?? null,
                'preferences' => $data['preferences'] ?? null,
            ]
        );

        $includeBreakfast = $request->boolean('include_breakfast', true);
        $nightlyRate = (float) $suite->base_rate + ($includeBreakfast ? 3.00 : 0.00);
        $nights = max(1, Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out'])));
        $subtotal = $nightlyRate * $nights;
        $tax = round($subtotal * ($property->tax_percent / 100), 2);
        $total = $subtotal + $tax;

        $mealNote = $includeBreakfast ? '[Breakfast Included (+$3/night)]' : '[Room Only (No Breakfast)]';
        $reqNotes = trim($mealNote . (! empty($data['special_requests']) ? "\n" . $data['special_requests'] : ''));

        $booking = Booking::create([
            'reference' => Booking::generateReference(),
            'property_id' => $property->id,
            'suite_type_id' => $suite->id,
            'room_id' => null,
            'guest_id' => $guest->id,
            'check_in' => $data['check_in'],
            'check_out' => $data['check_out'],
            'nights' => $nights,
            'adults' => $data['adults'],
            'children' => $data['children'] ?? 0,
            'status' => 'pending',
            'source' => 'website',
            'nightly_rate' => $nightlyRate,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'special_requests' => $reqNotes,
        ]);

        $booking->logAction('created', 'Submitted via public website booking form');

        AppNotification::notifyProperty(
            $property->id,
            'booking_new',
            "Website Booking Request: {$booking->reference}",
            "{$guest->full_name} · {$suite->name} ({$data['check_in']} to {$data['check_out']})",
            route('bookings.show', $booking),
            'warning'
        );

        return redirect()->route('public.confirmation', [$property->slug, $booking->reference]);
    }

    public function confirmation(string $slug, string $reference): View
    {
        $property = Property::where('slug', $slug)->firstOrFail();
        $booking = Booking::with(['suiteType', 'guest', 'room'])
            ->where('property_id', $property->id)
            ->where('reference', $reference)
            ->firstOrFail();

        return view('public.confirmation', compact('property', 'booking'));
    }
}
