<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $property = Property::firstOrFail();
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->endOfMonth()->toDateString());

        $bookings = Booking::with(['guest', 'suiteType', 'room'])
            ->where('property_id', $property->id)
            ->where('check_in', '<=', $to)
            ->where('check_out', '>=', $from)
            ->orderBy('check_in')
            ->get();

        $activeBookings = $bookings->whereNotIn('status', ['cancelled', 'no_show']);

        $bookedRevenue = (float) $activeBookings->sum('total_amount');
        $expectedOtaPayout = (float) $activeBookings->where('is_manual_external', true)->sum('expected_payout');
        $outstandingBalance = (float) $activeBookings->sum(fn ($b) => $b->balanceDue());

        $collectedPayments = (float) Payment::where('property_id', $property->id)
            ->whereBetween('payment_date', [$from, $to])
            ->whereIn('type', ['deposit', 'partial', 'full'])
            ->sum('amount');

        $refundsTotal = (float) Payment::where('property_id', $property->id)
            ->whereBetween('payment_date', [$from, $to])
            ->where('type', 'refund')
            ->sum('amount');

        $daysInRange = max(1, Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1);
        $activeRoomsCount = Room::where('property_id', $property->id)->where('is_active', true)->count();
        $availableRoomNights = max(1, $activeRoomsCount * $daysInRange);
        $soldRoomNights = (int) $activeBookings->sum('nights');
        $occupancyRate = min(100, round(($soldRoomNights / $availableRoomNights) * 100, 1));

        $bySource = $activeBookings->groupBy('source')->map(function ($group, $source) {
            return [
                'source' => $source,
                'count' => $group->count(),
                'nights' => $group->sum('nights'),
                'booked_revenue' => $group->sum('total_amount'),
            ];
        })->values();

        $cancelledCount = $bookings->where('status', 'cancelled')->count();
        $noShowCount = $bookings->where('status', 'no_show')->count();

        return view('reports.index', compact(
            'property',
            'from',
            'to',
            'bookings',
            'bookedRevenue',
            'collectedPayments',
            'refundsTotal',
            'expectedOtaPayout',
            'outstandingBalance',
            'occupancyRate',
            'soldRoomNights',
            'availableRoomNights',
            'bySource',
            'cancelledCount',
            'noShowCount'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $property = Property::firstOrFail();
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->endOfMonth()->toDateString());

        $bookings = Booking::with(['guest', 'suiteType', 'room'])
            ->where('property_id', $property->id)
            ->where('check_in', '<=', $to)
            ->where('check_out', '>=', $from)
            ->orderBy('check_in')
            ->get();

        $filename = "nexa-bookings-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($bookings, $property) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Guest', 'Suite', 'Unit', 'Check-in', 'Check-out', 'Nights', 'Source', 'Ext Ref', 'Status', 'Currency', 'Total', 'Paid', 'Balance']);
            foreach ($bookings as $b) {
                fputcsv($out, [
                    $b->reference,
                    $b->guest->full_name,
                    $b->suiteType->name,
                    $b->room?->room_number ?? 'Unallocated',
                    $b->check_in->toDateString(),
                    $b->check_out->toDateString(),
                    $b->nights,
                    $b->source,
                    $b->external_reference ?? '',
                    $b->status,
                    $property->currency,
                    $b->total_amount,
                    $b->paid_amount,
                    $b->balanceDue(),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
