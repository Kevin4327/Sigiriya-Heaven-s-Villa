<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Property;
use App\Models\RoomBlock;
use App\Models\SuiteType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $property = Property::firstOrFail();
        $daysCount = in_array((int) $request->input('days'), [7, 14, 21, 30]) ? (int) $request->input('days') : 14;
        $start = $request->filled('start')
            ? Carbon::parse($request->input('start'))->startOfDay()
            : now()->subDays(2)->startOfDay();
        $end = $start->copy()->addDays($daysCount);

        $dates = [];
        for ($i = 0; $i < $daysCount; $i++) {
            $dates[] = $start->copy()->addDays($i);
        }

        $filterSuiteId = $request->input('suite_type_id');
        $filterStatus = $request->input('status');
        $filterSource = $request->input('source');

        $allSuiteTypes = SuiteType::where('property_id', $property->id)->orderBy('sort_order')->get();

        $suiteTypes = SuiteType::with(['rooms' => fn ($q) => $q->orderBy('room_number')])
            ->where('property_id', $property->id)
            ->when($filterSuiteId, fn ($q) => $q->where('id', $filterSuiteId))
            ->orderBy('sort_order')
            ->get();

        $bookings = Booking::with(['guest', 'suiteType', 'room'])
            ->where('property_id', $property->id)
            ->when($filterStatus, fn ($q) => $q->where('status', $filterStatus), fn ($q) => $q->whereIn('status', ['pending', 'confirmed', 'checked_in', 'checked_out']))
            ->when($filterSource, fn ($q) => $q->where('source', $filterSource))
            ->where('check_in', '<', $end->toDateString())
            ->where('check_out', '>', $start->toDateString())
            ->get();

        $blocks = RoomBlock::where('property_id', $property->id)
            ->where('is_active', true)
            ->where('start_date', '<', $end->toDateString())
            ->where('end_date', '>', $start->toDateString())
            ->get()
            ->groupBy('room_id');

        $unallocated = $bookings->whereNull('room_id');
        $byRoom = $bookings->whereNotNull('room_id')->groupBy('room_id');
        $sources = BookingController::SOURCES;

        return view('calendar.index', compact(
            'property',
            'dates',
            'daysCount',
            'start',
            'end',
            'allSuiteTypes',
            'suiteTypes',
            'byRoom',
            'blocks',
            'unallocated',
            'sources'
        ));
    }
}
