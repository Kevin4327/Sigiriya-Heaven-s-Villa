<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $property = Property::firstOrFail();
        $today = now()->toDateString();

        $totalRooms = Room::where('property_id', $property->id)
            ->where('is_active', true)
            ->where('housekeeping_status', '!=', 'maintenance')
            ->count();

        $occupiedToday = Booking::where('property_id', $property->id)
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->where('check_in', '<=', $today)
            ->where('check_out', '>', $today)
            ->count();

        $occupancyRate = $totalRooms > 0 ? min(100, round(($occupiedToday / $totalRooms) * 100)) : 0;

        $arrivalsToday = Booking::with(['guest', 'suiteType', 'room'])
            ->where('property_id', $property->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('check_in', $today)
            ->orderBy('status')
            ->get();

        $departuresToday = Booking::with(['guest', 'suiteType', 'room'])
            ->where('property_id', $property->id)
            ->where('status', 'checked_in')
            ->whereDate('check_out', $today)
            ->get();

        $inHouseCount = Booking::where('property_id', $property->id)
            ->where('status', 'checked_in')
            ->count();

        $pendingBookings = Booking::with(['guest', 'suiteType', 'room'])
            ->where('property_id', $property->id)
            ->where('status', 'pending')
            ->orderBy('check_in')
            ->get();

        $unallocatedConfirmed = Booking::with(['guest', 'suiteType'])
            ->where('property_id', $property->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereNull('room_id')
            ->orderBy('check_in')
            ->get();

        $monthlyRevenue = Booking::where('property_id', $property->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->whereMonth('check_in', now()->month)
            ->whereYear('check_in', now()->year)
            ->sum('total_amount');

        $dirtyRooms = Room::with('suiteType')
            ->where('property_id', $property->id)
            ->whereIn('housekeeping_status', ['dirty', 'inspecting'])
            ->get();

        return view('dashboard', compact(
            'property',
            'totalRooms',
            'occupiedToday',
            'occupancyRate',
            'arrivalsToday',
            'departuresToday',
            'inHouseCount',
            'pendingBookings',
            'unallocatedConfirmed',
            'monthlyRevenue',
            'dirtyRooms'
        ));
    }
}
