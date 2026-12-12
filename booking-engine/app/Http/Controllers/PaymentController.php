<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $property = Property::firstOrFail();

        $query = Payment::with(['booking.guest', 'receivedBy'])
            ->where('property_id', $property->id);

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }
        if ($method = $request->input('method')) {
            $query->where('method', $method);
        }

        $payments = $query->latest('payment_date')->latest('id')->paginate(20)->withQueryString();

        $totalCollected = Payment::where('property_id', $property->id)
            ->whereIn('type', ['deposit', 'partial', 'full'])
            ->where('is_ota_collected', false)
            ->sum('amount');

        $totalOtaCollected = Payment::where('property_id', $property->id)
            ->whereIn('type', ['deposit', 'partial', 'full'])
            ->where('is_ota_collected', true)
            ->sum('amount');

        $totalRefunds = Payment::where('property_id', $property->id)
            ->where('type', 'refund')
            ->sum('amount');

        $outstandingBookings = Booking::with('guest')
            ->where('property_id', $property->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->whereColumn('paid_amount', '<', 'total_amount')
            ->orderBy('check_in')
            ->limit(10)
            ->get();

        return view('payments.index', compact(
            'property',
            'payments',
            'totalCollected',
            'totalOtaCollected',
            'totalRefunds',
            'outstandingBookings'
        ));
    }

    public function store(Request $request, BookingService $bookingService): RedirectResponse
    {
        $data = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'type' => ['required', 'in:deposit,partial,full,refund,additional_charge'],
            'method' => ['required', 'in:cash,bank_transfer,card,online,ota_virtual_card,other'],
            'payment_date' => ['nullable', 'date'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'is_ota_collected' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $booking = Booking::findOrFail($data['booking_id']);
        $bookingService->recordPayment($booking, $data, auth()->id());

        return back()->with('success', 'Payment entry recorded in ledger.');
    }
}
