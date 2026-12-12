<?php

namespace Tests\Feature;

use App\Models\IcalFeed;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\SuiteType;
use App\Services\BookingService;
use App\Services\IcalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IcalSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_outbound_ical_feed_exports_active_bookings_and_excludes_external_blocks(): void
    {
        $property = Property::create([
            'name' => 'Nexa Cabanas',
            'slug' => 'nexa-cabanas',
            'type' => 'cabana_resort',
            'currency' => 'LKR',
            'tax_percent' => 0,
            'api_key' => 'k_123',
        ]);

        $suite = SuiteType::create([
            'property_id' => $property->id,
            'name' => 'Beach Cabana',
            'slug' => 'beach-cabana',
            'category' => 'Cabana',
            'base_rate' => 30000,
            'max_adults' => 2,
            'max_children' => 1,
        ]);

        $room = Room::create([
            'property_id' => $property->id,
            'suite_type_id' => $suite->id,
            'room_number' => 'CAB-01',
            'name' => 'Cabana 01',
            'is_active' => true,
        ]);

        $bookingService = app(BookingService::class);
        $booking = $bookingService->createBooking($property, [
            'suite_type_id' => $suite->id,
            'room_id' => $room->id,
            'guest_name' => 'Maya',
            'check_in' => now()->addDays(2)->toDateString(),
            'check_out' => now()->addDays(5)->toDateString(),
            'adults' => 2,
            'source' => 'direct',
            'status' => 'confirmed',
        ]);

        // External iCal block should NOT be echoed back out
        $feed = IcalFeed::create([
            'property_id' => $property->id,
            'room_id' => $room->id,
            'channel' => 'airbnb',
            'import_url' => 'https://example.com/airbnb.ics',
        ]);
        RoomBlock::create([
            'property_id' => $property->id,
            'ical_feed_id' => $feed->id,
            'external_uid' => 'airbnb-evt-1',
            'room_id' => $room->id,
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(),
            'reason' => 'Airbnb: Reserved',
            'is_active' => true,
        ]);

        $response = $this->get(route('ical.room', $room->ical_token));
        $response->assertStatus(200);
        $body = $response->getContent();

        $this->assertStringContainsString('BEGIN:VCALENDAR', $body);
        $this->assertStringContainsString($booking->reference, $body);
        $this->assertStringNotContainsString('Airbnb: Reserved', $body);
    }

    public function test_inbound_ical_sync_blocks_dates_and_deactivates_removed_events(): void
    {
        $property = Property::create([
            'name' => 'Nexa Cabanas',
            'slug' => 'nexa-cabanas',
            'type' => 'cabana_resort',
            'currency' => 'LKR',
            'tax_percent' => 0,
            'api_key' => 'k_456',
        ]);

        $suite = SuiteType::create([
            'property_id' => $property->id,
            'name' => 'Beach Cabana',
            'slug' => 'beach-cabana',
            'category' => 'Cabana',
            'base_rate' => 30000,
            'max_adults' => 2,
            'max_children' => 1,
        ]);

        $room = Room::create([
            'property_id' => $property->id,
            'suite_type_id' => $suite->id,
            'room_number' => 'CAB-02',
            'name' => 'Cabana 02',
            'is_active' => true,
        ]);

        $feed = IcalFeed::create([
            'property_id' => $property->id,
            'room_id' => $room->id,
            'channel' => 'booking_com',
            'import_url' => 'https://example.com/booking.ics',
        ]);

        $icsInitial = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:bdc-1001\r\nDTSTART;VALUE=DATE:20261220\r\nDTEND;VALUE=DATE:20261223\r\nSUMMARY:CLOSED - Not available\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";

        $icalService = app(IcalService::class);
        $res = $icalService->syncFeed($feed, $icsInitial);

        $this->assertTrue($res['ok']);
        $this->assertEquals(1, $res['count']);
        $this->assertFalse($room->isAvailableFor('2026-12-20', '2026-12-22'));
        $this->assertTrue($room->isAvailableFor('2026-12-23', '2026-12-25'));

        // Simulate OTA reservation cancelled (event removed from feed)
        $icsCleared = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nEND:VCALENDAR\r\n";
        $res2 = $icalService->syncFeed($feed, $icsCleared);

        $this->assertTrue($res2['ok']);
        $this->assertEquals(0, $res2['count']);
        $this->assertTrue($room->isAvailableFor('2026-12-20', '2026-12-22'));
    }
}
