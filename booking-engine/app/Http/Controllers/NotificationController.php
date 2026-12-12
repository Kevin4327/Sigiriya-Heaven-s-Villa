<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $property = Property::firstOrFail();
        $today = now()->toDateString();

        $alerts = [];

        $pendingCount = Booking::where('property_id', $property->id)->where('status', 'pending')->count();
        if ($pendingCount > 0) {
            $alerts[] = [
                'severity' => 'warning',
                'title' => "{$pendingCount} booking request(s) awaiting confirmation",
                'url' => route('bookings.index', ['status' => 'pending']),
            ];
        }

        $arrivalsToday = Booking::where('property_id', $property->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('check_in', $today)
            ->count();
        if ($arrivalsToday > 0) {
            $alerts[] = [
                'severity' => 'info',
                'title' => "{$arrivalsToday} arrival(s) expected today",
                'url' => route('dashboard'),
            ];
        }

        $departuresToday = Booking::where('property_id', $property->id)
            ->where('status', 'checked_in')
            ->whereDate('check_out', $today)
            ->count();
        if ($departuresToday > 0) {
            $alerts[] = [
                'severity' => 'info',
                'title' => "{$departuresToday} departure(s) due today",
                'url' => route('dashboard'),
            ];
        }

        $unallocated = Booking::where('property_id', $property->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereNull('room_id')
            ->count();
        if ($unallocated > 0) {
            $alerts[] = [
                'severity' => 'warning',
                'title' => "{$unallocated} upcoming booking(s) need a room/cabana allocated",
                'url' => route('calendar.index'),
            ];
        }

        $dirtyRooms = Room::where('property_id', $property->id)
            ->whereIn('housekeeping_status', ['dirty', 'inspecting'])
            ->count();
        if ($dirtyRooms > 0) {
            $alerts[] = [
                'severity' => 'warning',
                'title' => "{$dirtyRooms} unit(s) require housekeeping attention",
                'url' => route('rooms.index'),
            ];
        }

        $notifications = AppNotification::where('property_id', $property->id)
            ->latest()
            ->paginate(20);

        return view('notifications.index', compact('property', 'alerts', 'notifications'));
    }

    public function markRead(AppNotification $notification): RedirectResponse
    {
        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->link_url
            ? redirect($notification->link_url)
            : back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(): RedirectResponse
    {
        $property = Property::first();
        if ($property) {
            AppNotification::where('property_id', $property->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function poll(): JsonResponse
    {
        $property = Property::first();
        if (! $property) {
            return response()->json(['unread_count' => 0, 'latest_id' => 0]);
        }

        $unreadQuery = AppNotification::where('property_id', $property->id)->whereNull('read_at');
        $latest = (clone $unreadQuery)->latest('id')->first();

        return response()->json([
            'unread_count' => $unreadQuery->count(),
            'latest_id' => $latest?->id ?? 0,
            'latest_title' => $latest?->title,
        ]);
    }
}
