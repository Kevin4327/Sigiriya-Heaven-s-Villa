<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\EmailTemplate;
use App\Models\Guest;
use App\Models\Property;
use App\Models\Room;
use App\Models\SuiteType;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class BookingController extends Controller
{
    public const SOURCES = [
        'direct' => 'Direct',
        'website' => 'Direct Website',
        'booking_com' => 'Booking.com',
        'airbnb' => 'Airbnb',
        'agoda' => 'Agoda',
        'phone' => 'Phone',
        'whatsapp' => 'WhatsApp',
        'walk_in' => 'Walk-in',
        'travel_agent' => 'Travel Agent',
        'other' => 'Other',
    ];

    public function index(Request $request): View
    {
        $property = Property::firstOrFail();

        $query = Booking::with(['guest', 'suiteType', 'room'])
            ->where('property_id', $property->id);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($source = $request->input('source')) {
            $query->where('source', $source);
        }
        if ($paymentStatus = $request->input('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }
        if ($from = $request->input('from')) {
            $query->whereDate('check_in', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->whereDate('check_out', '<=', $to);
        }
        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhere('external_reference', 'like', "%{$search}%")
                  ->orWhereHas('guest', fn ($gq) => $gq->where('full_name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->latest('check_in')->paginate(15)->withQueryString();

        $counts = [
            'all' => Booking::where('property_id', $property->id)->count(),
            'pending' => Booking::where('property_id', $property->id)->where('status', 'pending')->count(),
            'confirmed' => Booking::where('property_id', $property->id)->where('status', 'confirmed')->count(),
            'checked_in' => Booking::where('property_id', $property->id)->where('status', 'checked_in')->count(),
        ];

        $sources = self::SOURCES;

        return view('bookings.index', compact('property', 'bookings', 'counts', 'sources'));
    }

    public function create(Request $request): View
    {
        $property = Property::firstOrFail();
        $suiteTypes = SuiteType::with('rooms')->where('property_id', $property->id)->where('is_active', true)->get();
        $guests = Guest::orderBy('full_name')->get();
        $sources = self::SOURCES;

        $prefill = [
            'check_in' => $request->input('check_in', now()->toDateString()),
            'check_out' => $request->input('check_out', now()->addDays(2)->toDateString()),
            'room_id' => $request->input('room_id'),
            'suite_type_id' => $request->input('suite_type_id'),
        ];

        return view('bookings.create', compact('property', 'suiteTypes', 'guests', 'prefill', 'sources'));
    }

    public function store(Request $request, BookingService $bookingService): RedirectResponse
    {
        $property = Property::firstOrFail();

        $data = $request->validate([
            'suite_type_id' => ['required', 'exists:suite_types,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'guest_id' => ['nullable', 'exists:guests,id'],
            'guest_name' => ['required_without:guest_id', 'nullable', 'string', 'max:255'],
            'guest_email' => ['nullable', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:50'],
            'guest_country' => ['nullable', 'string', 'max:100'],
            'guest_notes' => ['nullable', 'string'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:12'],
            'children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'source' => ['required', 'string', 'in:' . implode(',', array_keys(self::SOURCES))],
            'external_reference' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'string', 'in:pending,confirmed,checked_in'],
            'nightly_rate' => ['nullable', 'numeric', 'min:0'],
            'extras_total' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'expected_payout' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'in:cash,bank_transfer,card,online,ota_virtual_card,other'],
            'special_requests' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],
        ]);

        $booking = $bookingService->createBooking($property, $data, auth()->id());

        return redirect()->route('bookings.show', $booking)->with('success', "Booking {$booking->reference} created.");
    }

    public function show(Booking $booking): View
    {
        $booking->load(['property', 'suiteType', 'room', 'guest', 'logs.user', 'payments.receivedBy']);

        $allAvailableRooms = Room::with('suiteType')
            ->where('property_id', $booking->property_id)
            ->where('is_active', true)
            ->get()
            ->filter(fn ($r) => $r->isAvailableFor($booking->check_in->toDateString(), $booking->check_out->toDateString(), $booking->id));

        $emailTemplates = EmailTemplate::where('property_id', $booking->property_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (EmailTemplate $t) => [
                'id' => $t->id,
                'name' => $t->name,
                ...$t->renderForBooking($booking),
            ]);

        return view('bookings.show', compact('booking', 'allAvailableRooms', 'emailTemplates'));
    }

    public function sendEmail(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:8000'],
        ]);

        Mail::raw($data['body'], function ($message) use ($data, $booking) {
            $message->to($data['to'], $booking->guest->full_name)
                ->subject($data['subject']);
        });

        $booking->logAction('email_sent', "Sent email to {$data['to']} · Subject: {$data['subject']}");

        return back()->with('success', "Email sent to {$data['to']}.");
    }

    public function edit(Booking $booking): View
    {
        $booking->load(['property', 'suiteType', 'room', 'guest']);
        $property = $booking->property;
        $suiteTypes = SuiteType::with('rooms')->where('property_id', $property->id)->where('is_active', true)->get();

        return view('bookings.edit', compact('booking', 'property', 'suiteTypes'));
    }

    public function update(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $data = $request->validate([
            'suite_type_id' => ['required', 'exists:suite_types,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:12'],
            'children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'nightly_rate' => ['required', 'numeric', 'min:0'],
            'extras_total' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'external_reference' => ['nullable', 'string', 'max:120'],
            'special_requests' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],
        ]);

        $bookingService->updateBooking($booking, $data, auth()->id());

        return redirect()->route('bookings.show', $booking)->with('success', "Booking {$booking->reference} updated and availability revalidated.");
    }

    public function printSummary(Booking $booking): View
    {
        $booking->load(['property', 'suiteType', 'room', 'guest', 'payments']);
        return view('bookings.print', compact('booking'));
    }

    public function addNote(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $booking->update([
            'internal_notes' => trim(($booking->internal_notes ? $booking->internal_notes . "\n" : '') . '[' . now()->format('M j H:i') . '] ' . $data['note']),
        ]);
        $booking->logAction('note_added', $data['note']);

        return back()->with('success', 'Internal note added.');
    }

    public function allocate(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
        ]);

        $room = Room::findOrFail($data['room_id']);
        if (! $room->isAvailableFor($booking->check_in->toDateString(), $booking->check_out->toDateString(), $booking->id)) {
            return back()->withErrors(['room_id' => "Unit {$room->room_number} is not available or blocked for these dates."]);
        }

        $oldRoom = $booking->room?->room_number ?? 'Unallocated';
        $booking->update([
            'room_id' => $room->id,
            'suite_type_id' => $room->suite_type_id,
        ]);
        $booking->logAction('room_allocated', "Unit changed: {$oldRoom} -> {$room->room_number} ({$room->name})");

        return back()->with('success', "Allocated to {$room->room_number}.");
    }

    public function updateStatus(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,checked_in,checked_out,cancelled,no_show'],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ]);

        $bookingService->transitionStatus($booking, $data['status'], $data['room_id'] ?? null, auth()->id());

        return back()->with('success', 'Booking marked as ' . str_replace('_', ' ', $data['status']) . '.');
    }

    public function recordPayment(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'type' => ['nullable', 'in:deposit,partial,full,refund,additional_charge'],
            'method' => ['nullable', 'in:cash,bank_transfer,card,online,ota_virtual_card,other'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'is_ota_collected' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $bookingService->recordPayment($booking, [
            'amount' => $data['amount'],
            'type' => $data['type'] ?? 'partial',
            'method' => $data['method'] ?? 'cash',
            'transaction_ref' => $data['transaction_ref'] ?? null,
            'is_ota_collected' => $request->boolean('is_ota_collected'),
            'notes' => $data['note'] ?? null,
        ], auth()->id());

        return back()->with('success', 'Ledger entry recorded.');
    }
}
