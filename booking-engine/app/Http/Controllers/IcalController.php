<?php

namespace App\Http\Controllers;

use App\Models\IcalFeed;
use App\Models\Property;
use App\Models\Room;
use App\Services\IcalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class IcalController extends Controller
{
    public function exportRoom(string $token, IcalService $icalService): Response
    {
        $room = Room::where('ical_token', $token)->where('is_active', true)->firstOrFail();
        $ics = $icalService->generateRoomIcs($room);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="' . $room->room_number . '.ics"',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    public function index(): View
    {
        $property = Property::firstOrFail();
        $rooms = Room::with('suiteType')->where('property_id', $property->id)->orderBy('room_number')->get();
        $feeds = IcalFeed::with('room')->where('property_id', $property->id)->latest()->get();

        return view('channels.index', compact('property', 'rooms', 'feeds'));
    }

    public function store(Request $request, IcalService $icalService): RedirectResponse
    {
        $property = Property::firstOrFail();

        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'channel' => ['required', 'in:booking_com,airbnb,agoda,other'],
            'label' => ['nullable', 'string', 'max:120'],
            'import_url' => ['required', 'url', 'max:1000'],
        ]);

        $feed = IcalFeed::create([
            'property_id' => $property->id,
            'room_id' => $data['room_id'],
            'channel' => $data['channel'],
            'label' => $data['label'] ?? null,
            'import_url' => $data['import_url'],
            'is_active' => true,
        ]);

        $res = $icalService->syncFeed($feed);

        if ($res['ok']) {
            return back()->with('success', "iCal feed connected and synced ({$res['count']} events imported).");
        }

        return back()->with('success', 'iCal feed saved, but initial sync returned: ' . $res['error']);
    }

    public function sync(IcalFeed $feed, IcalService $icalService): RedirectResponse
    {
        $res = $icalService->syncFeed($feed);

        if ($res['ok']) {
            return back()->with('success', "Synced {$feed->room->room_number} ({$res['count']} events).");
        }

        return back()->withErrors(['sync' => "Sync failed: {$res['error']}"]);
    }

    public function syncAll(IcalService $icalService): RedirectResponse
    {
        $property = Property::firstOrFail();
        $feeds = IcalFeed::where('property_id', $property->id)->where('is_active', true)->get();

        $okCount = 0;
        foreach ($feeds as $feed) {
            if ($icalService->syncFeed($feed)['ok']) {
                $okCount++;
            }
        }

        return back()->with('success', "Synced {$okCount} of {$feeds->count()} active iCal feeds.");
    }

    public function destroy(IcalFeed $feed): RedirectResponse
    {
        $feed->delete();
        return back()->with('success', 'iCal feed removed and its synced blocks cleared.');
    }
}
