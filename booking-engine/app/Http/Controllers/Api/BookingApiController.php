<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SiteImageController;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\GalleryPhoto;
use App\Models\Guest;
use App\Models\Property;
use App\Models\SiteImage;
use App\Models\SuiteType;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingApiController extends Controller
{
    public function bootstrap(string $slug): JsonResponse
    {
        $property = Property::where('slug', $slug)->where('is_active', true)->firstOrFail();
        SiteImageController::ensureDefaults($property);

        $suites = SuiteType::where('property_id', $property->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (SuiteType $suite) use ($property) {
                return [
                    'id' => $suite->id,
                    'name' => $suite->name,
                    'slug' => $suite->slug,
                    'category' => $suite->category,
                    'description' => $suite->description,
                    'image_url' => $suite->imageUrl(),
                    'bed_config' => $suite->bed_config,
                    'size_sqm' => $suite->size_sqm,
                    'max_adults' => $suite->max_adults,
                    'max_children' => $suite->max_children,
                    'amenities' => $suite->amenities ?? [],
                    'nightly_rate' => (float) $suite->base_rate,
                    'original_rate' => $suite->original_rate !== null ? (float) $suite->original_rate : null,
                    'nightly_rate_lkr' => $suite->effectiveLkrRate($property),
                    'original_rate_lkr' => $suite->effectiveOriginalLkrRate($property),
                    'discount_percent' => $suite->discountPercent(),
                    'discount_label' => $suite->discount_label,
                ];
            });

        $pageImages = [];
        foreach (SiteImage::where('property_id', $property->id)->orderBy('sort_order')->get() as $img) {
            $pageImages["{$img->page_key}:{$img->slot_key}"] = [
                'url' => $img->resolvedUrl(),
                'alt' => $img->alt_text,
            ];
        }

        $gallery = GalleryPhoto::where('property_id', $property->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (GalleryPhoto $gp) => [
                'category' => $gp->category,
                'title' => $gp->title,
                'caption' => $gp->caption ?: $gp->category,
                'alt_text' => $gp->alt_text ?: $gp->title,
                'image_url' => $gp->resolvedUrl(),
            ])
            ->values();

        return response()->json([
            'property' => [
                'name' => $property->name,
                'slug' => $property->slug,
                'currency' => $property->currency,
                'usd_to_lkr_rate' => (float) ($property->usd_to_lkr_rate ?? 300),
                'check_in_time' => $property->check_in_time,
                'check_out_time' => $property->check_out_time,
            ],
            'villas' => $suites,
            'page_images' => $pageImages,
            'gallery' => $gallery,
        ]);
    }

    public function availability(Request $request, string $slug): JsonResponse
    {
        $property = Property::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $data = $request->validate([
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['nullable', 'integer', 'min:1'],
        ]);

        $adults = (int) ($data['adults'] ?? 1);
        $nights = max(1, Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out'])));

        $suites = SuiteType::where('property_id', $property->id)
            ->where('is_active', true)
            ->where('max_adults', '>=', $adults)
            ->orderBy('sort_order')
            ->get()
            ->map(function (SuiteType $suite) use ($data, $nights, $property) {
                $available = $suite->availableUnitsCount($data['check_in'], $data['check_out']);
                $subtotal = (float) $suite->base_rate * $nights;
                $tax = round($subtotal * ($property->tax_percent / 100), 2);

                return [
                    'id' => $suite->id,
                    'name' => $suite->name,
                    'slug' => $suite->slug,
                    'category' => $suite->category,
                    'description' => $suite->description,
                    'image_url' => $suite->imageUrl(),
                    'bed_config' => $suite->bed_config,
                    'size_sqm' => $suite->size_sqm,
                    'max_adults' => $suite->max_adults,
                    'max_children' => $suite->max_children,
                    'amenities' => $suite->amenities ?? [],
                    'nightly_rate' => (float) $suite->base_rate,
                    'original_rate' => $suite->original_rate !== null ? (float) $suite->original_rate : null,
                    'nightly_rate_lkr' => $suite->effectiveLkrRate($property),
                    'original_rate_lkr' => $suite->effectiveOriginalLkrRate($property),
                    'discount_percent' => $suite->discountPercent(),
                    'discount_label' => $suite->discount_label,
                    'nights' => $nights,
                    'tax_amount' => $tax,
                    'total_amount' => $subtotal + $tax,
                    'available_units' => $available,
                    'is_available' => $available > 0,
                ];
            });

        return response()->json([
            'property' => [
                'name' => $property->name,
                'slug' => $property->slug,
                'currency' => $property->currency,
                'check_in_time' => $property->check_in_time,
                'check_out_time' => $property->check_out_time,
            ],
            'check_in' => $data['check_in'],
            'check_out' => $data['check_out'],
            'nights' => $nights,
            'suites' => $suites,
        ]);
    }

    public function store(Request $request, string $slug): JsonResponse
    {
        $property = Property::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $apiKey = $request->header('X-API-Key') ?? $request->input('api_key');
        if ($apiKey !== $property->api_key) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        $data = $request->validate([
            'suite_type_id' => ['required', 'exists:suite_types,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:10'],
            'children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'guest.full_name' => ['required', 'string', 'max:255'],
            'guest.email' => ['required', 'email', 'max:255'],
            'guest.phone' => ['required', 'string', 'max:50'],
            'guest.country' => ['nullable', 'string', 'max:100'],
            'include_breakfast' => ['nullable', 'boolean'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ]);

        $suite = SuiteType::where('property_id', $property->id)->findOrFail($data['suite_type_id']);
        if ($suite->availableUnitsCount($data['check_in'], $data['check_out']) < 1) {
            return response()->json(['message' => 'Selected suite is no longer available for those dates.'], 422);
        }

        $guestData = $data['guest'];
        $guest = Guest::firstOrCreate(
            ['email' => $guestData['email']],
            [
                'full_name' => $guestData['full_name'],
                'phone' => $guestData['phone'],
                'whatsapp' => $guestData['phone'],
                'country' => $guestData['country'] ?? null,
            ]
        );

        $includeBreakfast = array_key_exists('include_breakfast', $data) ? (bool) $data['include_breakfast'] : true;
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

        $booking->logAction('created', 'Submitted via External Frontend API');

        AppNotification::notifyProperty(
            $property->id,
            'booking_new',
            "Website API Booking: {$booking->reference}",
            "{$guest->full_name} · {$suite->name} ({$data['check_in']} to {$data['check_out']})",
            route('bookings.show', $booking),
            'warning'
        );

        return response()->json([
            'message' => 'Booking request received and awaiting confirmation.',
            'booking' => [
                'reference' => $booking->reference,
                'status' => $booking->status,
                'suite' => $suite->name,
                'check_in' => $booking->check_in->toDateString(),
                'check_out' => $booking->check_out->toDateString(),
                'nights' => $booking->nights,
                'currency' => $property->currency,
                'total_amount' => (float) $booking->total_amount,
            ],
        ], 201);
    }

    public function show(string $reference): JsonResponse
    {
        $booking = Booking::with(['property', 'suiteType', 'room', 'guest'])
            ->where('reference', $reference)
            ->firstOrFail();

        return response()->json([
            'reference' => $booking->reference,
            'status' => $booking->status,
            'payment_status' => $booking->payment_status,
            'property' => $booking->property->name,
            'suite' => $booking->suiteType->name,
            'allocated_unit' => $booking->room?->room_number,
            'check_in' => $booking->check_in->toDateString(),
            'check_out' => $booking->check_out->toDateString(),
            'nights' => $booking->nights,
            'currency' => $booking->property->currency,
            'total_amount' => (float) $booking->total_amount,
            'paid_amount' => (float) $booking->paid_amount,
        ]);
    }
}
