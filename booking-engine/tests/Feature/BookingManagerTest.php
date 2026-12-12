<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\SuiteType;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingManagerTest extends TestCase
{
    use RefreshDatabase;

    private Property $property;
    private SuiteType $suite;
    private Room $room;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->property = Property::create([
            'name' => 'Test Resort',
            'slug' => 'test-resort',
            'type' => 'cabana_resort',
            'currency' => 'USD',
            'tax_percent' => 10,
            'api_key' => 'test_key_123',
        ]);

        $this->suite = SuiteType::create([
            'property_id' => $this->property->id,
            'name' => 'Ocean Cabana',
            'slug' => 'ocean-cabana',
            'category' => 'Cabana',
            'base_rate' => 100,
            'max_adults' => 2,
            'max_children' => 1,
        ]);

        $this->room = Room::create([
            'property_id' => $this->property->id,
            'suite_type_id' => $this->suite->id,
            'room_number' => 'CAB-01',
            'name' => 'Cabana 01',
            'housekeeping_status' => 'clean',
            'is_active' => true,
        ]);
    }

    public function test_prevents_overlapping_reservations_and_allows_same_day_turnover(): void
    {
        $service = app(BookingService::class);

        $first = $service->createBooking($this->property, [
            'suite_type_id' => $this->suite->id,
            'room_id' => $this->room->id,
            'guest_name' => 'Guest One',
            'check_in' => '2026-12-10',
            'check_out' => '2026-12-12',
            'adults' => 2,
            'source' => 'direct',
            'status' => 'confirmed',
        ], $this->admin->id);

        $this->assertEquals(2, $first->nights);

        // Overlapping stay (11 -> 13) must be rejected
        try {
            $service->createBooking($this->property, [
                'suite_type_id' => $this->suite->id,
                'room_id' => $this->room->id,
                'guest_name' => 'Guest Two',
                'check_in' => '2026-12-11',
                'check_out' => '2026-12-13',
                'adults' => 2,
                'source' => 'direct',
                'status' => 'confirmed',
            ], $this->admin->id);
            $this->fail('Expected ValidationException for overlapping reservation');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('room_id', $e->errors());
        }

        // Same-day turnover (check-in on 12th when previous checks out on 12th) must succeed
        $turnover = $service->createBooking($this->property, [
            'suite_type_id' => $this->suite->id,
            'room_id' => $this->room->id,
            'guest_name' => 'Guest Turnover',
            'check_in' => '2026-12-12',
            'check_out' => '2026-12-14',
            'adults' => 2,
            'source' => 'direct',
            'status' => 'confirmed',
        ], $this->admin->id);

        $this->assertDatabaseHas('bookings', ['id' => $turnover->id, 'status' => 'confirmed']);
    }

    public function test_cancellation_releases_inventory_and_maintenance_block_prevents_booking(): void
    {
        $service = app(BookingService::class);

        $booking = $service->createBooking($this->property, [
            'suite_type_id' => $this->suite->id,
            'room_id' => $this->room->id,
            'guest_name' => 'Cancel Guest',
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-17',
            'adults' => 2,
            'source' => 'booking_com',
            'external_reference' => 'BDC-999',
            'status' => 'confirmed',
        ], $this->admin->id);

        $this->assertTrue($booking->is_manual_external);

        // Cancel releases inventory
        $service->transitionStatus($booking, 'cancelled', null, $this->admin->id);
        $this->assertTrue($this->room->isAvailableFor('2026-12-15', '2026-12-17'));

        // Maintenance block prevents booking
        RoomBlock::create([
            'property_id' => $this->property->id,
            'room_id' => $this->room->id,
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-18',
            'reason' => 'Plumbing repair',
            'is_active' => true,
        ]);

        $this->assertFalse($this->room->isAvailableFor('2026-12-15', '2026-12-17'));
    }

    public function test_payments_refunds_and_booking_editing_recalculate_accurately(): void
    {
        $service = app(BookingService::class);

        $booking = $service->createBooking($this->property, [
            'suite_type_id' => $this->suite->id,
            'room_id' => $this->room->id,
            'guest_name' => 'Pay Guest',
            'check_in' => '2026-12-20',
            'check_out' => '2026-12-22', // 2 nights * 100 + 10% tax = 220
            'adults' => 2,
            'source' => 'direct',
            'status' => 'confirmed',
            'paid_amount' => 100,
        ], $this->admin->id);

        $this->assertEquals(220.0, (float) $booking->total_amount);
        $this->assertEquals(100.0, (float) $booking->paid_amount);
        $this->assertEquals(120.0, $booking->balanceDue());
        $this->assertEquals('deposit', $booking->payment_status);

        // Record remaining 120
        $service->recordPayment($booking, ['amount' => 120, 'type' => 'full', 'method' => 'card'], $this->admin->id);
        $booking->refresh();
        $this->assertEquals('paid', $booking->payment_status);
        $this->assertEquals(0.0, $booking->balanceDue());

        // Edit to 3 nights (300 + 10% = 330)
        $service->updateBooking($booking, [
            'suite_type_id' => $this->suite->id,
            'room_id' => $this->room->id,
            'check_in' => '2026-12-20',
            'check_out' => '2026-12-23',
            'adults' => 2,
            'nightly_rate' => 100,
        ], $this->admin->id);

        $booking->refresh();
        $this->assertEquals(330.0, (float) $booking->total_amount);
        $this->assertEquals(110.0, $booking->balanceDue());
    }

    public function test_backend_role_permissions_are_enforced(): void
    {
        $hk = User::create([
            'name' => 'HK Staff',
            'email' => 'hk@test.com',
            'password' => bcrypt('password'),
            'role' => 'housekeeping',
        ]);

        $this->actingAs($hk)->get('/rooms')->assertStatus(200);
        $this->actingAs($hk)->get('/payments')->assertStatus(403);
        $this->actingAs($hk)->get('/reports')->assertStatus(403);
        $this->actingAs($hk)->get('/settings')->assertStatus(403);
    }
}
