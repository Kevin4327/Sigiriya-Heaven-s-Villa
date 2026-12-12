<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\SuiteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $property = Property::firstOrFail();
        $today = now()->toDateString();

        $suiteTypes = SuiteType::where('property_id', $property->id)->orderBy('sort_order')->get();
        $rooms = Room::with('suiteType')
            ->where('property_id', $property->id)
            ->when($request->filled('suite_type_id'), fn ($q) => $q->where('suite_type_id', $request->input('suite_type_id')))
            ->when($request->filled('hk'), fn ($q) => $q->where('housekeeping_status', $request->input('hk')))
            ->orderBy('room_number')
            ->get();

        $activeBookingsByRoom = Booking::with('guest')
            ->where('property_id', $property->id)
            ->whereNotNull('room_id')
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->where('check_in', '<=', $today)
            ->where('check_out', '>', $today)
            ->get()
            ->keyBy('room_id');

        $roomBlocks = RoomBlock::with(['room', 'creator'])
            ->where('property_id', $property->id)
            ->where('is_active', true)
            ->orderBy('start_date')
            ->get();

        return view('rooms.index', compact('property', 'suiteTypes', 'rooms', 'activeBookingsByRoom', 'roomBlocks'));
    }

    public function store(Request $request): RedirectResponse
    {
        $property = Property::firstOrFail();

        $data = $request->validate([
            'suite_type_id' => ['required', 'exists:suite_types,id'],
            'room_number' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:120'],
            'floor_or_zone' => ['nullable', 'string', 'max:80'],
        ]);

        Room::create([
            'property_id' => $property->id,
            'suite_type_id' => $data['suite_type_id'],
            'room_number' => $data['room_number'],
            'name' => $data['name'],
            'floor_or_zone' => $data['floor_or_zone'] ?? null,
            'housekeeping_status' => 'clean',
            'is_active' => true,
        ]);

        return back()->with('success', "Unit {$data['room_number']} added.");
    }

    public function updateHousekeeping(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'housekeeping_status' => ['required', 'in:clean,dirty,inspecting,maintenance'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $room->update([
            'housekeeping_status' => $data['housekeeping_status'],
            'notes' => $data['notes'] ?? $room->notes,
        ]);

        return back()->with('success', "{$room->room_number} marked {$data['housekeeping_status']}.");
    }

    public function storeBlock(Request $request): RedirectResponse
    {
        $property = Property::firstOrFail();

        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'reason' => ['required', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $block = RoomBlock::create([
            'property_id' => $property->id,
            'room_id' => $data['room_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'],
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
            'is_active' => true,
        ]);

        AppNotification::notifyProperty(
            $property->id,
            'room_block',
            "Maintenance block: {$block->room->room_number}",
            "{$data['reason']} ({$data['start_date']} to {$data['end_date']})",
            route('rooms.index'),
            'warning'
        );

        return back()->with('success', 'Maintenance / out-of-service block added.');
    }

    public function destroyBlock(RoomBlock $block): RedirectResponse
    {
        $block->update(['is_active' => false]);
        return back()->with('success', 'Maintenance block removed.');
    }
}
